<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Product;
use App\Entity\User;
use App\Kernel;
use App\Security\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ProductApiTest extends TestCase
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

        $product = new Product();
        $product->setExternalCode('T-1');
        $product->setName('Test socks');
        $product->setDescription('Warm');
        $product->setPrice('500.00');
        $product->setDiscount('10.00');
        $this->em->persist($product);
        $this->em->flush();

        $this->token = $container->get(JwtService::class)->issue((int) $user->getId(), $user->getEmail());

        AppFactory::setContainer($container);
        $this->app = AppFactory::create();
        Kernel::register($this->app);
    }

    public function testHealth(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/health');
        $response = $this->app->handle($request);
        $this->assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        $this->assertSame('ok', $body['status']);
    }

    public function testLoginAndListProducts(): void
    {
        $login = (new ServerRequestFactory())->createServerRequest('POST', '/api/auth/login')
            ->withParsedBody(['email' => 'admin@local.test', 'password' => 'admin123']);
        $login = $login->withHeader('Content-Type', 'application/json');
        $response = $this->app->handle($login);
        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertArrayHasKey('token', $payload);

        $list = (new ServerRequestFactory())->createServerRequest('GET', '/api/products?page=1&limit=20&name=socks')
            ->withHeader('Authorization', 'Bearer ' . $this->token);
        $listed = $this->app->handle($list);
        $this->assertSame(200, $listed->getStatusCode());
        $data = json_decode((string) $listed->getBody(), true);
        $this->assertSame(1, $data['total']);
        $this->assertSame('Test socks', $data['items'][0]['name']);

        $one = (new ServerRequestFactory())->createServerRequest('GET', '/api/products/' . $data['items'][0]['id'])
            ->withHeader('Authorization', 'Bearer ' . $this->token);
        $card = $this->app->handle($one);
        $this->assertSame(200, $card->getStatusCode());
    }

    public function testProductCrud(): void
    {
        $create = (new ServerRequestFactory())->createServerRequest('POST', '/api/products')
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody([
                'externalCode' => 'CRUD-1',
                'name' => 'Created item',
                'description' => 'From test',
                'price' => 250,
                'discount' => 5,
            ]);
        $created = $this->app->handle($create);
        $this->assertSame(201, $created->getStatusCode());
        $item = json_decode((string) $created->getBody(), true);
        $this->assertSame('CRUD-1', $item['externalCode']);
        $id = $item['id'];

        $update = (new ServerRequestFactory())->createServerRequest('PUT', '/api/products/' . $id)
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody(['name' => 'Updated item', 'price' => 300]);
        $updated = $this->app->handle($update);
        $this->assertSame(200, $updated->getStatusCode());
        $this->assertSame('Updated item', json_decode((string) $updated->getBody(), true)['name']);

        $read = (new ServerRequestFactory())->createServerRequest('GET', '/api/products/' . $id)
            ->withHeader('Authorization', 'Bearer ' . $this->token);
        $shown = $this->app->handle($read);
        $this->assertSame(200, $shown->getStatusCode());

        $delete = (new ServerRequestFactory())->createServerRequest('DELETE', '/api/products/' . $id)
            ->withHeader('Authorization', 'Bearer ' . $this->token);
        $deleted = $this->app->handle($delete);
        $this->assertSame(200, $deleted->getStatusCode());

        $missing = $this->app->handle($read);
        $this->assertSame(404, $missing->getStatusCode());
    }

    public function testUnauthorizedList(): void
    {
        $list = (new ServerRequestFactory())->createServerRequest('GET', '/api/products');
        $response = $this->app->handle($list);
        $this->assertSame(401, $response->getStatusCode());
    }

    public function testLatestImportEmpty(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/api/import/latest')
            ->withHeader('Authorization', 'Bearer ' . $this->token);
        $response = $this->app->handle($request);
        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        $this->assertNull($data['job']);
    }
}
