<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Http\Middleware\LegacyConvertEmptyStringsToNull;
use App\Http\Middleware\LegacyTrimStrings;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An IR endpoint that runs one of the old API's routes unchanged (LegacyRoutes): the old path's
 * parameters bound as the old router bound them, its middleware in the old order, its controller
 * action, and its errors in the old Laravel shape the web app reads ({message, errors}), not
 * Strapi's. Each endpoint's handler in app/Hooks is this class under the endpoint's name.
 */
abstract class LegacyRoute
{
    public function handle(Request $request): mixed
    {
        $name = (new \ReflectionClass($this))->getShortName();
        [$uri, $action, $middleware, $wheres] = LegacyRoutes::ENDPOINTS[$name];

        return self::run($request, $request->method(), $uri, $action, $middleware, $wheres);
    }

    /**
     * @param list<string> $middleware
     * @param array<string, string> $wheres
     */
    public static function run(Request $request, string $method, string $uri, string $action, array $middleware, array $wheres): mixed
    {
        $router = app(Router::class);
        // An invokable controller is listed by its class alone.
        $action = str_contains($action, '@') ? $action : $action.'@__invoke';
        $route = (new Route([$method], $uri, ['uses' => $action, 'controller' => $action]))
            ->where($wheres)
            ->setRouter($router)
            ->setContainer(app());
        if (! $route->matches($request, false)) {
            $missing = new NotFoundHttpException;

            return self::wantsPage($request) ? self::page($missing) : self::render($missing);
        }
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        // The old routes that serve guests too read $request->user() through the default guard,
        // which the old site's session filled. Here a signed-in visitor brings camis's bearer
        // token, which the sanctum guard reads: the default guard is given that account for this
        // request (never a session login).
        if ($request->bearerToken() !== null && ($user = Auth::guard('sanctum')->user()) !== null) {
            Auth::setUser($user);
        }

        try {
            return (new Pipeline(app()))
                ->send($request)
                // The old app trimmed strings and emptied blank ones for every route; camis leaves the
                // Strapi routes as sent.
                ->through([LegacyTrimStrings::class, LegacyConvertEmptyStringsToNull::class, ...$middleware])
                ->then(fn (Request $request) => Router::toResponse($request, $route->run()));
        } catch (\Throwable $e) {
            return self::wantsPage($request) ? self::page($e) : self::render($e);
        }
    }

    /**
     * Whether the caller asked for a page, as the client sent it: camis's Strapi group rewrites the
     * Accept header to JSON for its own error body, so read the original.
     */
    private static function wantsPage(Request $request): bool
    {
        $accept = (string) $request->server->get('HTTP_ACCEPT', '');

        return str_contains($accept, 'text/html') && ! str_contains($accept, 'json');
    }

    /**
     * A browser that asked for a page (a signed file link opened in a tab) gets a plain error page
     * with only the status in it, as Laravel's own was: the same for every refusal, so no oracle.
     */
    public static function page(\Throwable $e): Response
    {
        $json = self::render($e);
        $status = $json->getStatusCode();
        $text = htmlspecialchars(Response::$statusTexts[$status] ?? 'Error');

        return new Response("<!DOCTYPE html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>$status $text</title></head><body><h1>$status $text</h1></body></html>\n",
            $status, ['Content-Type' => 'text/html; charset=UTF-8'] + array_intersect_key($json->headers->all(), array_flip(['retry-after'])));
    }

    /** The old app's JSON answer for an error it answered itself; anything else is camis's to report. */
    public static function render(\Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => new JsonResponse(
                ['message' => $e->getMessage(), 'errors' => $e->errors()], $e->status),
            $e instanceof AuthenticationException => new JsonResponse(['message' => 'Unauthenticated.'], 401),
            $e instanceof AuthorizationException => new JsonResponse(
                ['message' => $e->getMessage() ?: 'This action is unauthorized.'], $e->status() ?? 403),
            // One body for every 404, so a hidden record and a missing one read the same (old bootstrap/app.php).
            $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => new JsonResponse(['message' => 'Not found.'], 404),
            $e instanceof HttpExceptionInterface => new JsonResponse(
                ['message' => $e->getMessage() ?: (JsonResponse::$statusTexts[$e->getStatusCode()] ?? 'Error')],
                $e->getStatusCode(), $e->getHeaders()),
            default => throw $e,
        };
    }
}
