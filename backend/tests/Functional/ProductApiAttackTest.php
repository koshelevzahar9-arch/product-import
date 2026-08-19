<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Kernel;
use App\Security\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ProductApiAttackTest extends TestCase
{
    private App $app;
    private EntityManagerInterface $em;
    private string $token;

    protected function setUp(): void
    {
        $container = Kernel::container();
        $this->em = $container->get(EntityManagerInterface::class);
        $tool = new SchemaTool($this->em);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($meta);
        $tool->createSchema($meta);

        $user = new User();
        $user->setEmail('admin@local.test');
        $user->setPasswordHash(password_hash('admin123', PASSWORD_DEFAULT));
        $this->em->persist($user);
        $this->em->flush();
        $this->token = $container->get(JwtService::class)->issue((int) $user->getId(), $user->getEmail());

        AppFactory::setContainer($container);
        $this->app = AppFactory::create();
        Kernel::register($this->app);
    }

    public function testCreateProductAllowsNegativePrice(): void
    {
        $create = (new ServerRequestFactory())->createServerRequest('POST', '/api/products')
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody([
                'externalCode' => 'NEG-PRICE',
                'name' => 'Negative price',
                'price' => -25,
            ]);
        $created = $this->app->handle($create);

        $this->assertSame(400, $created->getStatusCode(), 'Negative product price must be rejected');
    }

    public function testCreateProductWithoutPriceDefaultsToZero(): void
    {
        $create = (new ServerRequestFactory())->createServerRequest('POST', '/api/products')
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody([
                'externalCode' => 'NO-PRICE',
                'name' => 'Missing price',
            ]);
        $created = $this->app->handle($create);

        $this->assertSame(400, $created->getStatusCode(), 'Creating a product without price must be rejected');
    }

    public function testCreateProductAllowsNegativeDiscount(): void
    {
        $create = (new ServerRequestFactory())->createServerRequest('POST', '/api/products')
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody([
                'externalCode' => 'NEG-DISC',
                'name' => 'Negative discount',
                'price' => 100,
                'discount' => -15,
            ]);
        $created = $this->app->handle($create);

        $this->assertSame(400, $created->getStatusCode(), 'Negative discount must be rejected');
    }
}
