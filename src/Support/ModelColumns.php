<?php

namespace PictaStudio\Translatable\Support;

use Illuminate\Contracts\Cache\{Factory as CacheFactory, Repository};
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * Resolves the base table columns of translatable models.
 *
 * Column listings are memoized for the current process and stored in the configured
 * cache store, so a PHP-FPM request does not query the database schema every time
 * a translated attribute is read. The persistent cache is bypassed while migrations
 * run and invalidated once they finish.
 */
class ModelColumns
{
    public const string VERSION_CACHE_KEY = 'translatable:model-columns:version';

    /**
     * @var array<string, array<int, string>>
     */
    protected array $columns = [];

    protected ?string $version = null;

    protected bool $migrationsRunning = false;

    public function __construct(
        protected CacheFactory $cache,
    ) {}

    public function has(Model $model, string $column): bool
    {
        return in_array(
            mb_strtolower($column),
            array_map(mb_strtolower(...), $this->for($model)),
            true
        );
    }

    /**
     * @return array<int, string>
     */
    public function for(Model $model): array
    {
        $connection = $model->getConnection();
        $table = $model->getTable();
        $memoKey = ($connection->getName() ?? 'default') . '|' . $table;

        return $this->columns[$memoKey] ??= $this->resolve($connection, $table);
    }

    /**
     * Forget the memoized listings of the current process.
     */
    public function forgetMemoized(): void
    {
        $this->columns = [];
        $this->version = null;
    }

    /**
     * Invalidate every cached column listing, for this process and for the shared cache store.
     */
    public function flush(): void
    {
        $this->forgetMemoized();

        if (!$this->persistentCacheEnabled()) {
            return;
        }

        try {
            $this->store()->forever(self::VERSION_CACHE_KEY, (string) Str::uuid());
        } catch (Throwable) {
            // The cache store may not be usable yet (e.g. the cache table is not migrated).
        }
    }

    public function migrationsStarted(): void
    {
        $this->migrationsRunning = true;
        $this->forgetMemoized();
    }

    public function migrationsEnded(): void
    {
        $this->migrationsRunning = false;
        $this->flush();
    }

    /**
     * @return array<int, string>
     */
    protected function resolve(ConnectionInterface $connection, string $table): array
    {
        $cacheKey = $this->cacheKey($connection, $table);

        if ($cacheKey !== null) {
            try {
                $cached = $this->store()->get($cacheKey);

                if (is_array($cached)) {
                    return $cached;
                }
            } catch (Throwable) {
                $cacheKey = null;
            }
        }

        $columns = $connection->getSchemaBuilder()->getColumnListing($table);

        if ($cacheKey !== null) {
            try {
                $this->putInStore($cacheKey, $columns);
            } catch (Throwable) {
                // Caching is an optimization: a failing store must not break model reads.
            }
        }

        return $columns;
    }

    protected function cacheKey(ConnectionInterface $connection, string $table): ?string
    {
        if (!$this->persistentCacheEnabled() || $this->migrationsRunning) {
            return null;
        }

        try {
            $this->version ??= (string) ($this->store()->get(self::VERSION_CACHE_KEY) ?? '0');
        } catch (Throwable) {
            return null;
        }

        return sprintf(
            'translatable:model-columns:%s:%s:%s',
            $this->version,
            $connection->getName() ?? 'default',
            $table
        );
    }

    /**
     * @param  array<int, string>  $columns
     */
    protected function putInStore(string $cacheKey, array $columns): void
    {
        $ttl = config('translatable.column_cache.ttl');

        if ($ttl === null || $ttl === '') {
            $this->store()->forever($cacheKey, $columns);

            return;
        }

        $this->store()->put($cacheKey, $columns, (int) $ttl);
    }

    protected function persistentCacheEnabled(): bool
    {
        return (bool) config('translatable.column_cache.enabled', true);
    }

    protected function store(): Repository
    {
        $store = config('translatable.column_cache.store');

        return $this->cache->store(is_string($store) && $store !== '' ? $store : null);
    }
}
