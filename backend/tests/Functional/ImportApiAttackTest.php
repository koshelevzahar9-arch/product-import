<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Product;
use App\Entity\ProductImage;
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

final class ImportApiAttackTest extends TestCase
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

    public function testImportAcceptsNonSpreadsheetWithOctetStreamMime(): void
    {
        $path = sys_get_temp_dir() . '/attack-octet-' . bin2hex(random_bytes(4)) . '.xlsx';
        file_put_contents($path, 'this is not a spreadsheet');

        $response = $this->app->handle($this->importRequest(
            $path,
            'catalog.xlsx',
            'application/octet-stream',
        ));

        $this->assertSame(
            400,
            $response->getStatusCode(),
            'Non-xlsx bytes with application/octet-stream must be rejected at upload',
        );
    }

    public function testImportAcceptsNonSpreadsheetWithZipMime(): void
    {
        $path = sys_get_temp_dir() . '/attack-zip-' . bin2hex(random_bytes(4)) . '.xlsx';
        file_put_contents($path, "PK\x03\x04not-a-real-workbook");

        $response = $this->app->handle($this->importRequest(
            $path,
            'catalog.xlsx',
            'application/zip',
        ));

        $this->assertSame(
            400,
            $response->getStatusCode(),
            'Non-xlsx bytes with application/zip must be rejected at upload',
        );
    }

    public function testEmptyRowsCountedAsFailedProducts(): void
    {
        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['ER-1', 'First product', '', '10,00', '5,00'],
            ['', '', '', '', ''],
            ['ER-2', 'Second product', '', '20,00', '10,00'],
        ]);

        $response = $this->app->handle($this->importRequest($path));
        $this->assertSame(202, $response->getStatusCode());
        $job = json_decode((string) $response->getBody(), true);

        $this->assertSame(2, $job['processed'], 'Blank rows must not be counted as processed products');
        $this->assertSame(2, $job['imported']);
        $this->assertSame(0, $job['failed'], 'Blank rows must not be counted as failed products');
    }

    public function testImportAcceptsRowWhenPurchaseExceedsSale(): void
    {
        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['NEG-1', 'Negative discount', '', '100,00', '150,00'],
        ]);

        $response = $this->app->handle($this->importRequest($path));
        $this->assertSame(202, $response->getStatusCode());
        $job = json_decode((string) $response->getBody(), true);

        $this->assertSame(0, $job['imported'], 'Rows with purchase > sale must not be imported');
        $this->assertGreaterThan(0, $job['failed']);
        $product = $this->em->getRepository(Product::class)->findOneBy(['externalCode' => 'NEG-1']);
        $this->assertNull($product);
    }

    public function testEmptySalePriceIsImported(): void
    {
        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['ZERO-1', 'Zero price', '', '', '10,00'],
        ]);

        $response = $this->app->handle($this->importRequest($path));
        $this->assertSame(202, $response->getStatusCode());
        $job = json_decode((string) $response->getBody(), true);

        $this->assertSame(0, $job['imported'], 'Rows with empty sale price must not be imported');
        $product = $this->em->getRepository(Product::class)->findOneBy(['externalCode' => 'ZERO-1']);
        $this->assertNull($product);
    }

    public function testUpsertClearsExistingImagesWhenPhotoUrlsMissing(): void
    {
        $product = new Product();
        $product->setExternalCode('IMG-KEEP');
        $product->setName('Has photo');
        $product->setPrice('10.00');
        $product->setDiscount('50.00');
        $image = new ProductImage();
        $image->setUrl('https://example.com/kept.jpg');
        $image->setPath('/uploads/kept.jpg');
        $product->addImage($image);
        $this->em->persist($product);
        $this->em->flush();
        $id = (int) $product->getId();

        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['IMG-KEEP', 'Has photo updated', '', '12,00', '6,00'],
        ]);
        $response = $this->app->handle($this->importRequest($path));
        $this->assertSame(202, $response->getStatusCode());

        $this->em->clear();
        $fresh = $this->em->getRepository(Product::class)->find($id);
        $this->assertNotNull($fresh);
        $this->assertCount(
            1,
            $fresh->getImages(),
            'Re-import without photo column must not wipe previously stored images',
        );
    }

    public function testUpsertClearsImagesWhenPhotoDownloadFails(): void
    {
        $product = new Product();
        $product->setExternalCode('IMG-FAIL');
        $product->setName('Has photo');
        $product->setPrice('10.00');
        $product->setDiscount('50.00');
        $image = new ProductImage();
        $image->setUrl('https://example.com/kept.jpg');
        $image->setPath('/uploads/kept.jpg');
        $product->addImage($image);
        $this->em->persist($product);
        $this->em->flush();
        $id = (int) $product->getId();

        $path = $this->xlsx([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Ссылки на фото'],
            ['IMG-FAIL', 'Has photo', '', '10,00', '5,00', 'http://127.0.0.1:1/missing.jpg'],
        ]);
        $response = $this->app->handle($this->importRequest($path));
        $this->assertSame(202, $response->getStatusCode());

        $this->em->clear();
        $fresh = $this->em->getRepository(Product::class)->find($id);
        $this->assertNotNull($fresh);
        $this->assertCount(
            1,
            $fresh->getImages(),
            'Failed photo download must not wipe previously stored images',
        );
    }

    /**
     * @param list<list<string>> $rows
     */
    private function xlsx(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = sys_get_temp_dir() . '/attack-import-' . bin2hex(random_bytes(4)) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    private function importRequest(
        string $path,
        string $name = 'catalog.xlsx',
        string $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ): \Psr\Http\Message\ServerRequestInterface {
        $file = new UploadedFile($path, $name, $mime, (int) filesize($path), UPLOAD_ERR_OK, false);

        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/api/import')
            ->withHeader('Authorization', 'Bearer ' . $this->token)
            ->withUploadedFiles(['file' => $file]);
    }
}
