<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Product;
use App\Entity\User;
use App\Kernel;
use App\Security\JwtService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\UploadedFile;

final class ImportApiTest extends TestCase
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

    public function testImportUpsertsAndCollectsInvalidRows(): void
    {
        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Цвет'],
            ['IMP-1', 'Носки', 'Тёплые', '100,00', '80,00', 'Nero'],
            ['', '', '', '10,00', '1,00', ''],
        ]);

        $queued = $this->app->handle($this->importRequest($path));
        $this->assertSame(202, $queued->getStatusCode());
        $job = json_decode((string) $queued->getBody(), true);
        $this->assertSame('done', $job['status']);
        $this->assertSame(1, $job['imported']);
        $this->assertSame(1, $job['failed']);
        $this->assertNotEmpty($job['errors']);

        $product = $this->em->getRepository(Product::class)->findOneBy(['externalCode' => 'IMP-1']);
        $this->assertNotNull($product);
        $this->assertSame('Носки', $product->getName());
        $this->assertEqualsWithDelta(20.0, (float) $product->getDiscount(), 0.011);
        $this->assertCount(1, $product->getAttributes());

        $path2 = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Цвет'],
            ['IMP-1', 'Носки updated', 'Тёплые', '200,00', '100,00', 'Blue'],
        ]);
        $again = $this->app->handle($this->importRequest($path2));
        $this->assertSame(202, $again->getStatusCode());
        $this->em->clear();
        $products = $this->em->getRepository(Product::class)->findBy(['externalCode' => 'IMP-1']);
        $this->assertCount(1, $products);
        $this->assertSame('Носки updated', $products[0]->getName());
        $this->assertEqualsWithDelta(50.0, (float) $products[0]->getDiscount(), 0.011);
    }

    public function testImportRejectsNonXlsx(): void
    {
        $path = sys_get_temp_dir() . '/not-excel.txt';
        file_put_contents($path, 'nope');
        $response = $this->app->handle($this->importRequest($path, 'notes.txt', 'text/plain'));
        $this->assertSame(400, $response->getStatusCode());
    }

    /**
     * @param list<list<string>> $rows
     */
    private function xlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = sys_get_temp_dir() . '/import-' . bin2hex(random_bytes(4)) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    private function importRequest(string $path, string $name = 'catalog.xlsx', string $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'): \Psr\Http\Message\ServerRequestInterface
    {
        $file = new UploadedFile($path, $name, $mime, (int) filesize($path), UPLOAD_ERR_OK, false);

        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/import')
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withUploadedFiles(['file' => $file]);
    }
}
