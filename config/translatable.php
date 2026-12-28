<?php

use PictaStudio\Translatable\Translation;

return [
    /*
    |--------------------------------------------------------------------------
    | Available Locales
    |--------------------------------------------------------------------------
    |
    | Flat locales: ['en', 'it']
    | Country-based locales: ['en' => ['GB', 'US']]
    |
    */
    'locales' => [
        'it',
        'en',
    ],

    /*
    |--------------------------------------------------------------------------
    | Locale Separator
    |--------------------------------------------------------------------------
    */
    'locale_separator' => '-',

    /*
    |--------------------------------------------------------------------------
    | Forced Locale
    |--------------------------------------------------------------------------
    |
    | If null, the app locale is used.
    |
    */
    'locale' => null,

    /*
    |--------------------------------------------------------------------------
    | Fallback Locale
    |--------------------------------------------------------------------------
    |
    | If null, no fixed fallback locale is used.
    |
    */
    'fallback_locale' => 'it',

    /*
    |--------------------------------------------------------------------------
    | Fallback Behavior
    |--------------------------------------------------------------------------
    */
    'use_fallback' => true,
    'use_property_fallback' => true,

    /*
    |--------------------------------------------------------------------------
    | Translation Storage
    |--------------------------------------------------------------------------
    */
    'translation_model' => Translation::class,
    'locale_key' => 'locale',
    'translations_wrapper' => null,
    'sync_base_attributes' => true,
    'to_array_always_loads_translations' => true,
    'delete_translations_on_delete' => true,

    /*
    |--------------------------------------------------------------------------
    | Model Column Cache
    |--------------------------------------------------------------------------
    |
    | The base table columns of translatable models are needed to sync and
    | fall back to base attributes. They are cached in the given store (null
    | uses the default one) for `ttl` seconds (null caches them forever) and
    | invalidated whenever migrations run.
    |
    */
    'column_cache' => [
        'enabled' => env('TRANSLATABLE_COLUMN_CACHE_ENABLED', true),
        'store' => env('TRANSLATABLE_COLUMN_CACHE_STORE'),
        'ttl' => env('TRANSLATABLE_COLUMN_CACHE_TTL', 86400),
    ],

    /*
    |--------------------------------------------------------------------------
    | Locale Header Middleware
    |--------------------------------------------------------------------------
    |
    | When enabled, the middleware is prepended to the HTTP kernel and
    | sets the application locale from the configured header when valid.
    |
    */
    'register_locale_middleware' => true,
    'locale_header' => 'Locale',

    /*
    |--------------------------------------------------------------------------
    | AI Translation
    |--------------------------------------------------------------------------
    |
    | These options power model translation through the Laravel AI SDK.
    |
    */
    'ai' => [
        'source_locale' => null,
        'provider' => null,
        'model' => null,
        'batch_size' => 25,
        'queue' => [
            'connection' => env('TRANSLATABLE_AI_QUEUE_CONNECTION'),
            'name' => env('TRANSLATABLE_AI_QUEUE_NAME', 'default'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Requests are authorized by the first rule configured under `authorization`:
    | `using`, then `token`, then `ability`. Without any rule guests are always
    | rejected. Authenticated users are accepted with a warning in the log, but
    | will be rejected in the next major version: configure a rule even when
    | the routes are already protected by a middleware.
    |
    */
    'routes' => [
        'api' => [
            'enable' => true,
            'v1' => [
                'prefix' => 'api/translatable/v1',
                'name' => 'api.translatable.v1',
                'middleware' => ['api'],
                'authorization' => [
                    'header' => 'X-Translatable-Token',
                    'token' => env('TRANSLATABLE_AI_ROUTE_TOKEN'),
                    'ability' => null,
                    'using' => null,
                ],
                'translate' => [
                    // Rate limit of the translate endpoint, null to disable it.
                    'throttle' => 'throttle:30,1,translatable-translate',
                    // Maximum number of model ids accepted by a single request.
                    'max_ids' => 100,
                    // Providers and models a request may choose, null accepts any of them.
                    'allowed_providers' => null,
                    'allowed_models' => null,
                    // Whether a request may overwrite existing translations.
                    'allow_force' => true,
                ],
            ],
        ],
    ],

    'commands' => [
        'translate_missing' => [
            'enabled' => env('TRANSLATABLE_TRANSLATE_MISSING_ENABLED', false),
            'schedule' => env('TRANSLATABLE_TRANSLATE_MISSING_SCHEDULE', '0 * * * *'),
        ],
    ],
];
