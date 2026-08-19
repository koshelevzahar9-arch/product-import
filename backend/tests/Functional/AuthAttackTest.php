<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Kernel;
use App\Security\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Firebase\JWT\JWT;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\UploadedFile;

final class AuthAttackTest extends TestCase
{
    private App $app;
    private EntityManagerInterface $em;
    private string $token;

    protected function setUp(): void
    {
        $uploadDir = sys_get_temp_dir() . '/product-import-uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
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

    public function testImportWithoutAuthorization(): void
    {
        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['AUTH-1', 'Item', '', '10,00', '5,00'],
        ]);
        $file = new UploadedFile(
            $path,
            'catalog.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (int) filesize($path),
            UPLOAD_ERR_OK,
            false,
        );
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/import')
            ->withUploadedFiles(['file' => $file]);
        $response = $this->app->handle($request);
        $this->assertSame(401, $response->getStatusCode());
    }

    public function testJwtAlgNoneIsRejected(): void
    {
        $b64 = static function (array $data): string {
            return rtrim(strtr(base64_encode((string) json_encode($data, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        };
        $token = $b64(['alg' => 'none', 'typ' => 'JWT']) . '.' . $b64([
            'sub' => 1,
            'email' => 'admin@local.test',
            'iat' => time(),
            'exp' => time() + 3600,
        ]) . '.';

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/products')
            ->withHeader('Authorization', 'Bearer ' . $token);
        $response = $this->app->handle($request);
        $this->assertSame(401, $response->getStatusCode(), 'alg=none JWT must be rejected');
    }

    public function testExpiredJwtIsRejected(): void
    {
        $token = JWT::encode([
            'sub' => 1,
            'email' => 'admin@local.test',
            'iat' => time() - 7200,
            'exp' => time() - 3600,
        ], 'test-secret-test-secret-test-secret', 'HS256');

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/api/products')
            ->withHeader('Authorization', 'Bearer ' . $token);
        $response = $this->app->handle($request);
        $this->assertSame(401, $response->getStatusCode(), 'Expired JWT must be rejected');
    }

    public function testProductCreateWithoutAuthorization(): void
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/products')
            ->withHeader('Content-Type', 'application/json')
            ->withParsedBody([
                'externalCode' => 'NOAUTH',
                'name' => 'No auth',
                'price' => 10,
            ]);
        $response = $this->app->handle($request);
        $this->assertSame(401, $response->getStatusCode());
    }

    /**
     * @param list<list<string>> $rows
     */
    private function xlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = sys_get_temp_dir() . '/attack-auth-' . bin2hex(random_bytes(4)) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
