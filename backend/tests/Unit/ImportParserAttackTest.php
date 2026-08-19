<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\ImportParser;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

final class ImportParserAttackTest extends TestCase
{
    public function testDiscountWrongWhenPurchaseExceedsSale(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['D-1', 'Upside down', '', '100,00', '150,00'],
        ]);

        $this->assertCount(1, $rows);
        $this->assertGreaterThanOrEqual(
            0.0,
            $rows[0]['discount'],
            'Discount must not be negative when purchase exceeds sale',
        );
    }

    public function testEmptySalePriceParsedAsZero(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['E-1', 'No price', '', '', '10,00'],
        ]);

        $this->assertCount(1, $rows);
        $this->assertNotSame(
            0.0,
            $rows[0]['price'],
            'Empty sale price must not silently become 0',
        );
    }

    public function testEmptyPurchaseYieldsHundredPercentDiscount(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['E-2', 'No purchase', '', '200,00', ''],
        ]);

        $this->assertCount(1, $rows);
        $this->assertLessThan(
            100.0,
            $rows[0]['discount'],
            'Missing purchase price must not be treated as 0 (100% discount)',
        );
    }

    public function testDotThousandsEuropeanPriceParsedWrong(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['T-1', 'Thousands', '', '1.234,56', '1.000,00'],
        ]);

        $this->assertCount(1, $rows);
        $this->assertEqualsWithDelta(
            1234.56,
            $rows[0]['price'],
            0.011,
            'European thousands 1.234,56 must parse as 1234.56',
        );
    }

    public function testEmptyRowsAreReturnedAsProducts(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена'],
            ['R-1', 'First product', '', '10,00', '5,00'],
            ['', '', '', '', ''],
            ['R-2', 'Second product', '', '20,00', '10,00'],
        ]);

        $this->assertCount(2, $rows, 'Blank spreadsheet rows between products must not be parsed as products');
        $this->assertSame(['R-1', 'R-2'], array_column($rows, 'externalCode'));
    }

    public function testParserAcceptsLoopbackPhotoUrl(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Ссылки на фото'],
            ['S-1', 'SSRF loopback', '', '10,00', '5,00', 'http://127.0.0.1/secret.jpg'],
        ]);

        $this->assertSame(
            [],
            $rows[0]['imageUrls'],
            'Loopback photo URLs must be rejected (SSRF)',
        );
    }

    public function testParserAcceptsCloudMetadataPhotoUrl(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Ссылки на фото'],
            ['S-2', 'SSRF metadata', '', '10,00', '5,00', 'http://169.254.169.254/latest/meta-data/'],
        ]);

        $this->assertSame(
            [],
            $rows[0]['imageUrls'],
            'Link-local metadata photo URLs must be rejected (SSRF)',
        );
    }

    public function testParserAcceptsFileSchemePhotoUrl(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Цена: Цена продажи', 'Закупочная цена', 'Доп. поле: Ссылки на фото'],
            ['S-3', 'SSRF file', '', '10,00', '5,00', 'file://localhost/etc/passwd'],
        ]);

        $this->assertSame(
            [],
            $rows[0]['imageUrls'],
            'file:// photo URLs must be rejected (SSRF)',
        );
    }

    public function testMissingSalePriceColumnDefaultsToZero(): void
    {
        $rows = $this->parse([
            ['Внешний код', 'Наименование', 'Описание', 'Закупочная цена'],
            ['M-1', 'No price column', '', '80,00'],
        ]);

        $this->assertCount(1, $rows);
        $this->assertNotSame(
            0.0,
            $rows[0]['price'],
            'Missing «Цена: Цена продажи» must not default the product price to 0',
        );
    }

    /**
     * @param list<list<string>> $rows
     * @return list<array<string, mixed>>
     */
    private function parse(array $rows): array
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = sys_get_temp_dir() . '/attack-parser-' . bin2hex(random_bytes(4)) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        try {
            return (new ImportParser())->parse($path);
        } finally {
            @unlink($path);
        }
    }
}
