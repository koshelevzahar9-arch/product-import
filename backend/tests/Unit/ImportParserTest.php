<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\ImportParser;
use PHPUnit\Framework\TestCase;

final class ImportParserTest extends TestCase
{
    public function testParsesSampleXlsx(): void
    {
        $path = dirname(__DIR__) . '/fixtures/products.xlsx';
        $this->assertFileExists($path);
        $rows = (new ImportParser())->parse($path);
        $this->assertGreaterThan(10, count($rows));
        $first = $rows[0];
        $this->assertNotSame('', $first['externalCode']);
        $this->assertNotSame('', $first['name']);
        $this->assertGreaterThan(0, $first['price']);
        $this->assertArrayHasKey('Размер', $first['attributes']);
        $this->assertNotEmpty($first['imageUrls']);
        $this->assertStringStartsWith('http', $first['imageUrls'][0]);
        $expectedDiscount = round(($first['price'] - $first['purchasePrice']) / $first['price'] * 100, 2);
        $this->assertEqualsWithDelta($expectedDiscount, $first['discount'], 0.011);
    }
}
