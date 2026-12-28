<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate, Queue};
use PictaStudio\Translatable\Ai\Jobs\TranslateModelsJob;
use PictaStudio\Translatable\Http\RouteRequestAuthorizer;
use PictaStudio\Translatable\Tests\Models\Post;

use function Pest\Laravel\{actingAs, getJson, postJson, withHeader};

beforeEach(function (): void {
    Relation::morphMap(['post' => Post::class]);
    Queue::fake();
    $this->post = Post::create(['slug' => 'post', 'title:en' => 'Title']);
    $this->payload = [
        'model' => 'post',
        'ids' => [$this->post->getKey()],
        'source_locale' => 'en',
        'target_locales' => ['it'],
    ];
});

it('rejects guests on every endpoint when no rule is configured', function (): void {
    foreach (['locales', 'models', 'missing-translations'] as $endpoint) {
        getJson("/api/translatable/v1/{$endpoint}")->assertForbidden();
    }

    postJson('/api/translatable/v1/translate', $this->payload)->assertForbidden();

    Queue::assertNothingPushed();
});

it('rejects authenticated users when no rule is configured', function (): void {
    actingAs(new GenericUser(['id' => 7]));

    getJson('/api/translatable/v1/models')->assertForbidden();
    postJson('/api/translatable/v1/translate', $this->payload)->assertForbidden();

    Queue::assertNothingPushed();
});

it('authorizes before validating the payload', function (array $payload): void {
    postJson('/api/translatable/v1/translate', $payload)->assertForbidden();

    config()->set('translatable.routes.api.v1.authorization.token', 'secret-token');
    postJson('/api/translatable/v1/translate', $payload)->assertForbidden();
    withHeader('X-Translatable-Token', 'secret-token')
        ->postJson('/api/translatable/v1/translate', $payload)
        ->assertUnprocessable();
})->with([
    'unknown model' => [['model' => 'missing', 'ids' => [1]]],
    'ids without model' => [['ids' => [1]]],
    'unknown provider' => [['provider' => 'missing']],
]);

it('requires the configured ability for the requested model', function (): void {
    config()->set('translatable.routes.api.v1.authorization.ability', 'translate-model');
    Gate::define('translate-model', fn (GenericUser $user, string $model): bool => $user->id === 1 && $model === Post::class);

    postJson('/api/translatable/v1/translate', $this->payload)->assertForbidden();

    actingAs(new GenericUser(['id' => 2]));
    postJson('/api/translatable/v1/translate', $this->payload)->assertForbidden();

    actingAs(new GenericUser(['id' => 1]));
    postJson('/api/translatable/v1/translate', $this->payload)->assertAccepted();
});

it('evaluates custom authorizers for requests that do not target a model', function (): void {
    app(RouteRequestAuthorizer::class)->using(
        fn (Request $request, string $modelClass): bool => $request->hasHeader('X-Staff')
    );

    getJson('/api/translatable/v1/models')->assertForbidden();
    withHeader('X-Staff', '1')->getJson('/api/translatable/v1/models')->assertOk();
});

it('limits the options a translation request may choose', function (): void {
    config()->set('translatable.routes.api.v1.authorization.token', 'secret-token');
    config()->set('translatable.routes.api.v1.translate.max_ids', 2);
    config()->set('translatable.routes.api.v1.translate.allowed_providers', []);
    config()->set('translatable.routes.api.v1.translate.allowed_models', ['small']);
    config()->set('translatable.routes.api.v1.translate.allow_force', false);

    $translate = fn (array $options) => withHeader('X-Translatable-Token', 'secret-token')
        ->postJson('/api/translatable/v1/translate', [...$this->payload, ...$options]);

    $translate(['ids' => [1, 2, 3]])->assertJsonValidationErrorFor('ids');
    $translate(['provider' => 'openai'])->assertJsonValidationErrorFor('provider');
    $translate(['model_name' => 'large'])->assertJsonValidationErrorFor('model_name');
    $translate(['force' => true])->assertJsonValidationErrorFor('force');
    Queue::assertNothingPushed();

    $translate(['model_name' => 'small', 'force' => false])->assertAccepted();
    Queue::assertPushed(TranslateModelsJob::class, 1);
});

it('always uses the configured provider and model by default', function (): void {
    config()->set('translatable.routes.api.v1.authorization.token', 'secret-token');

    foreach (['provider' => 'openai', 'model_name' => 'large'] as $option => $value) {
        withHeader('X-Translatable-Token', 'secret-token')
            ->postJson('/api/translatable/v1/translate', [...$this->payload, $option => $value])
            ->assertJsonValidationErrorFor($option);
    }
});

it('rate limits the translate endpoint', function (): void {
    config()->set('translatable.routes.api.v1.authorization.token', 'secret-token');

    foreach (range(1, 30) as $attempt) {
        postJson('/api/translatable/v1/translate', $this->payload)->assertForbidden();
    }

    postJson('/api/translatable/v1/translate', $this->payload)->assertTooManyRequests();
});
