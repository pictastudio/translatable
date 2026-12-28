<?php

namespace PictaStudio\Translatable\Http\Controllers\Api\V1;

use Illuminate\Http\{JsonResponse, Request};
use PictaStudio\Translatable\Http\Controllers\Api\Controller;
use PictaStudio\Translatable\Http\RouteRequestAuthorizer;
use PictaStudio\Translatable\Locales;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class LocaleController extends Controller
{
    public function index(Request $request, Locales $locales, RouteRequestAuthorizer $authorizer): JsonResponse
    {
        if (!$authorizer->isConfigured() && !$authorizer->authorizeAny($request)) {
            throw new AccessDeniedHttpException('Unauthorized translation request.');
        }

        $defaultLocale = $locales->current();
        $data = array_map(
            static fn (string $locale): array => [
                'code' => $locale,
                'is_default' => $locale === $defaultLocale,
            ],
            $locales->all()
        );

        return response()->json([
            'data' => $data,
            'meta' => [
                'count' => count($data),
                'default_locale' => $defaultLocale,
            ],
        ]);
    }
}
