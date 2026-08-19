<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\HealthController;
use App\Controller\ImportController;
use App\Controller\ProductController;
use App\MessageHandler\ImportProductsHandler;
use App\Middleware\CorsMiddleware;
use App\Middleware\JsonErrorMiddleware;
use App\Middleware\JwtMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Repository\ImportJobRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Security\JwtService;
use App\Service\ImportDispatcher;
use App\Service\ImportParser;
use App\Service\ImportService;
use App\Service\ProductImageDownloader;
use App\Service\ProductService;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Doctrine\ORM\ORMSetup;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

return [
    'settings' => static function (): array {
        return [
            'env' => getenv('APP_ENV') ?: 'dev',
            'jwt_secret' => getenv('JWT_SECRET') ?: 'dev-secret-change-me-please-32ch',
            'jwt_ttl' => (int) (getenv('JWT_TTL') ?: 86400),
            'database_url' => getenv('DATABASE_URL') ?: 'pgsql://products:products@db:5432/products',
            'messenger_dsn' => getenv('MESSENGER_TRANSPORT_DSN') ?: 'amqp://guest:guest@rabbitmq:5672/%2f/product_imports',
            'upload_dir' => getenv('UPLOAD_DIR') ?: __DIR__ . '/../var/uploads',
            'import_max_bytes' => (int) (getenv('IMPORT_MAX_BYTES') ?: 20 * 1024 * 1024),
            'admin_email' => getenv('ADMIN_EMAIL') ?: 'admin@local.test',
            'admin_password' => getenv('ADMIN_PASSWORD') ?: 'admin123',
        ];
    },

    LoggerInterface::class => static function (): LoggerInterface {
        $logger = new Logger('app');
        $logger->pushHandler(new StreamHandler('php://stderr', Level::Info));

        return $logger;
    },

    EntityManagerInterface::class => static function ($c): EntityManagerInterface {
        $settings = $c->get('settings');
        $config = ORMSetup::createAttributeMetadataConfiguration(
            [__DIR__ . '/../src/Entity'],
            $settings['env'] !== 'prod',
        );
        $config->setNamingStrategy(new UnderscoreNamingStrategy(CASE_LOWER, true));
        $url = (string) $settings['database_url'];
        if (str_contains($url, ':memory:')) {
            $params = ['driver' => 'pdo_sqlite', 'memory' => true];
        } else {
            $parser = new DsnParser([
                'postgres' => 'pdo_pgsql',
                'postgresql' => 'pdo_pgsql',
                'pgsql' => 'pdo_pgsql',
                'sqlite' => 'pdo_sqlite',
                'mysql' => 'pdo_mysql',
            ]);
            $params = $parser->parse($url);
        }
        $connection = DriverManager::getConnection($params, $config);

        return new EntityManager($connection, $config);
    },

    ProductRepository::class => static fn ($c) => new ProductRepository($c->get(EntityManagerInterface::class)),
    UserRepository::class => static fn ($c) => new UserRepository($c->get(EntityManagerInterface::class)),
    ImportJobRepository::class => static fn ($c) => new ImportJobRepository($c->get(EntityManagerInterface::class)),
    JwtService::class => static fn ($c) => new JwtService($c->get('settings')),
    ImportParser::class => static fn () => new ImportParser(),
    ProductImageDownloader::class => static fn ($c) => new ProductImageDownloader($c->get('settings')['upload_dir']),
    ProductService::class => static fn ($c) => new ProductService(
        $c->get(EntityManagerInterface::class),
        $c->get(ProductRepository::class),
        $c->get(ProductImageDownloader::class),
    ),
    ImportService::class => static fn ($c) => new ImportService(
        $c->get(ImportParser::class),
        $c->get(ProductService::class),
        $c->get(ImportJobRepository::class),
        $c->get(LoggerInterface::class),
    ),
    ImportDispatcher::class => static fn ($c) => new ImportDispatcher(
        $c->get('settings'),
        $c->get(ImportProductsHandler::class),
    ),
    ImportProductsHandler::class => static fn ($c) => new ImportProductsHandler($c->get(ImportService::class)),
    JwtMiddleware::class => static fn ($c) => new JwtMiddleware($c->get(JwtService::class)),
    RateLimitMiddleware::class => static fn ($c) => new RateLimitMiddleware($c->get(EntityManagerInterface::class)),
    CorsMiddleware::class => static fn () => new CorsMiddleware(),
    JsonErrorMiddleware::class => static fn ($c) => new JsonErrorMiddleware($c->get(LoggerInterface::class)),
    AuthController::class => static fn ($c) => new AuthController($c->get(UserRepository::class), $c->get(JwtService::class)),
    HealthController::class => static fn ($c) => new HealthController($c->get(EntityManagerInterface::class)),
    ProductController::class => static fn ($c) => new ProductController($c->get(ProductService::class)),
    ImportController::class => static fn ($c) => new ImportController(
        $c->get(ImportJobRepository::class),
        $c->get(ImportDispatcher::class),
        $c->get(RateLimitMiddleware::class),
        $c->get('settings'),
    ),
];
