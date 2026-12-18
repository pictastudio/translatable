<?php

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Database\Events\{MigrationsEnded, MigrationsStarted};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use PictaStudio\Translatable\Support\ModelColumns;
use PictaStudio\Translatable\Tests\Models\{Post, Product};

beforeEach(function (): void {
    config()->set('cache.default', 'array');
    config()->set('translatable.column_cache.enabled', true);
    config()->set('translatable.column_cache.store', null);
    config()->set('translatable.column_cache.ttl', 86400);

    app()->forgetInstance(ModelColumns::class);
});

function countSchemaQueries(callable $callback): int
{
    $count = 0;

    DB::listen(function ($query) use (&$count): void {
        if (str_contains(mb_strtolower($query->sql), 'pragma_table_xinfo')) {
            $count++;
        }
    });

    $callback();

    return $count;
}

function freshModelColumns(): ModelColumns
{
    return new ModelColumns(app(CacheFactory::class));
}

it('detects base columns of translatable models', function (): void {
    $columns = app(ModelColumns::class);

    expect($columns->has(new Product, 'name'))->toBeTrue()
        ->and($columns->has(new Product, 'NAME'))->toBeTrue()
        ->and($columns->has(new Post, 'title'))->toBeFalse();
});

it('reuses cached columns across processes instead of querying the schema again', function (): void {
    $queries = countSchemaQueries(function (): void {
        freshModelColumns()->has(new Product, 'name');
        freshModelColumns()->has(new Product, 'stock');
        freshModelColumns()->has(new Product, 'name');
    });

    expect($queries)->toBe(1);
});

it('reads translated attributes in a new process without querying the schema once columns are cached', function (): void {
    $post = Post::query()->create(['slug' => 'untranslated']);

    expect($post->title)->toBeNull();

    app()->forgetInstance(ModelColumns::class);

    $queries = countSchemaQueries(function () use ($post): void {
        expect(Post::query()->findOrFail($post->id)->title)->toBeNull();
    });

    expect($queries)->toBe(0);
});

it('invalidates cached columns when migrations end', function (): void {
    expect(freshModelColumns()->has(new Post, 'subtitle'))->toBeFalse();

    Schema::table('posts', function (Blueprint $table): void {
        $table->string('subtitle')->nullable();
    });

    expect(freshModelColumns()->has(new Post, 'subtitle'))->toBeFalse();

    event(new MigrationsEnded('up'));

    expect(freshModelColumns()->has(new Post, 'subtitle'))->toBeTrue();
});

it('bypasses the persistent cache while migrations are running', function (): void {
    expect(app(ModelColumns::class)->has(new Post, 'subtitle'))->toBeFalse();

    event(new MigrationsStarted('up'));

    Schema::table('posts', function (Blueprint $table): void {
        $table->string('subtitle')->nullable();
    });

    expect(app(ModelColumns::class)->has(new Post, 'subtitle'))->toBeTrue();
});

it('falls back to the schema when the cache store fails', function (): void {
    $failingCache = new class implements CacheFactory
    {
        public function store($name = null)
        {
            throw new RuntimeException('Cache unavailable');
        }
    };

    expect((new ModelColumns($failingCache))->has(new Product, 'name'))->toBeTrue();
});

it('queries the schema on every process when the column cache is disabled', function (): void {
    config()->set('translatable.column_cache.enabled', false);

    $queries = countSchemaQueries(function (): void {
        freshModelColumns()->has(new Product, 'name');
        freshModelColumns()->has(new Product, 'name');
    });

    expect($queries)->toBe(2);
});
