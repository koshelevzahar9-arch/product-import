<?php

declare(strict_types=1);

namespace App;

use App\Controller\AuthController;
use App\Controller\HealthController;
use App\Controller\ImportController;
use App\Controller\ProductController;
use App\Middleware\CorsMiddleware;
use App\Middleware\JsonErrorMiddleware;
use App\Middleware\JwtMiddleware;
use DI\Container;
use DI\ContainerBuilder;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

final class Kernel
{
    public static function container(): Container
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions(__DIR__ . '/../config/container.php');

        return $builder->build();
    }

    public static function register(App $app): void
    {
        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();
        $app->add(CorsMiddleware::class);
        $app->add(JsonErrorMiddleware::class);

        $app->options('/{routes:.+}', static fn ($request, $response) => $response);

        $app->get('/api/health', [HealthController::class, 'health']);
        $app->get('/api/docs', [HealthController::class, 'docs']);
        $app->get('/api/openapi.yaml', [HealthController::class, 'openapi']);

        $app->post('/api/auth/login', [AuthController::class, 'login']);

        $app->group('/api', function (RouteCollectorProxy $group): void {
            $group->get('/auth/me', [AuthController::class, 'me']);
            $group->get('/products', [ProductController::class, 'index']);
            $group->post('/products', [ProductController::class, 'create']);
            $group->get('/products/{id}', [ProductController::class, 'show']);
            $group->put('/products/{id}', [ProductController::class, 'update']);
            $group->delete('/products/{id}', [ProductController::class, 'delete']);
            $group->post('/import', [ImportController::class, 'upload']);
            $group->get('/import/latest', [ImportController::class, 'latest']);
            $group->get('/import/{id}', [ImportController::class, 'status']);
        })->add(JwtMiddleware::class);
    }
}
