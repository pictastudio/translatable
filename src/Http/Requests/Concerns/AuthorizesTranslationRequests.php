<?php

namespace PictaStudio\Translatable\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use PictaStudio\Translatable\Contracts\Translatable as TranslatableContract;
use PictaStudio\Translatable\Http\RouteRequestAuthorizer;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Runs the route authorization before validation, so that unauthorized callers cannot
 * use validation messages to discover models, locales or providers.
 */
trait AuthorizesTranslationRequests
{
    public function authorize(RouteRequestAuthorizer $authorizer): bool
    {
        $requestedModel = $this->input('model');
        $modelClass = is_string($requestedModel) && $requestedModel !== ''
            ? $this->resolveTranslatableModelClass($requestedModel)
            : null;

        return $modelClass === null
            ? $authorizer->authorizeAny($this)
            : $authorizer->authorize($this, $modelClass);
    }

    protected function failedAuthorization(): void
    {
        throw new AccessDeniedHttpException('Unauthorized translation request.');
    }

    /**
     * @return class-string<Model&TranslatableContract>|null
     */
    protected function resolveTranslatableModelClass(string $requestedModel): ?string
    {
        $modelClass = Relation::getMorphedModel($requestedModel) ?? $requestedModel;

        if (
            $modelClass === ''
            || !class_exists($modelClass)
            || !is_subclass_of($modelClass, Model::class)
            || !is_subclass_of($modelClass, TranslatableContract::class)
        ) {
            return null;
        }

        return $modelClass;
    }
}
