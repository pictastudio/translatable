# Upgrade guide

## Upgrading to v1.0.0 from v0.x

The translation API is now closed until you open it. Nothing changes if you only use the package from code or from Artisan commands.

1. **Enable the routes if you use them.** `routes.api.enable` is `false` by default. If you published `config/translatable.php`, your value is kept: set it to `false` when you do not use the API.

2. **Configure an authorization rule.** Requests are rejected with `403` until `routes.api.v1.authorization` has an `ability`, a `token` or a custom authorizer. This also applies to routes already protected by middleware such as `auth:sanctum`:

    ```php
    // AppServiceProvider::boot()
    Gate::define('manage-translations', fn (User $user): bool => $user->isAdmin());

    // config/translatable.php
    'authorization' => [
        'header' => 'X-Translatable-Token',
        'token' => env('TRANSLATABLE_AI_ROUTE_TOKEN'),
        'ability' => 'manage-translations',
        'using' => null,
    ],
    ```

    `using` wins over `token`, which wins over `ability`.

3. **Authorize callers of `GET /locales`.** The endpoint now follows the same rule as the others. If a public page needs the list of languages, expose it from your application with `app('translatable.locales')->all()`.

4. **Allow the providers and models your clients choose.** `routes.api.v1.translate.allowed_providers` and `allowed_models` are empty by default, so `provider` and `model_name` are rejected with `422`. List the accepted values, or use `null` to accept any of them.

5. **Update the version constraint.** Composer does not install this version with `^0`: require `^1.0`.
