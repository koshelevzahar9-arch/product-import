<?php

declare(strict_types=1);

namespace App\Service;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ImportParser
{
    /**
     * @return list<array{
     *   row: int,
     *   externalCode: string,
     *   name: string,
     *   description: ?string,
     *   price: ?float,
     *   purchasePrice: ?float,
     *   discount: float,
     *   attributes: array<string, string>,
     *   imageUrls: list<string>
     * }>
     */
    public function parse(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $headers = $this->headers($sheet);
        $rows = [];
        $highest = $sheet->getHighestRow();
        for ($row = 2; $row <= $highest; ++$row) {
            $map = [];
            foreach ($headers as $col => $header) {
                $map[$header] = trim((string) ($sheet->getCell($col . $row)->getFormattedValue() ?: ''));
            }
            if ($this->isBlank($map)) {
                continue;
            }
            $rows[] = $this->normalize($row, $map);
        }

        return $rows;
    }

    /** @return array<string, string> column => header */
    private function headers(Worksheet $sheet): array
    {
        $headers = [];
        $highestColumn = $sheet->getHighestColumn();
        $range = $sheet->rangeToArray('A1:' . $highestColumn . '1', null, true, true, true)[1] ?? [];
        foreach ($range as $col => $value) {
            $header = trim((string) $value);
            if ($header !== '') {
                $headers[(string) $col] = $header;
            }
        }

        return $headers;
    }

    /**
     * @param array<string, string> $map
     */
    private function isBlank(array $map): bool
    {
        foreach ($map as $value) {
            if ($value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, string> $map
     * @return array{
     *   row: int,
     *   externalCode: string,
     *   name: string,
     *   description: ?string,
     *   price: ?float,
     *   purchasePrice: ?float,
     *   discount: float,
     *   attributes: array<string, string>,
     *   imageUrls: list<string>
     * }
     */
    private function normalize(int $row, array $map): array
    {
        $name = $map['Наименование'] ?? '';
        $external = ($map['Внешний код'] ?? '') !== '' ? $map['Внешний код'] : ($map['Код'] ?? '');
        $price = array_key_exists('Цена: Цена продажи', $map)
            ? $this->money($map['Цена: Цена продажи'])
            : null;
        $purchase = array_key_exists('Закупочная цена', $map)
            ? $this->money($map['Закупочная цена'])
            : null;
        $discount = 0.0;
        if ($price !== null && $price > 0 && $purchase !== null) {
            $discount = max(0.0, round(($price - $purchase) / $price * 100, 2));
        }
        $attributes = [];
        $images = [];
        foreach ($map as $header => $value) {
            if ($value === '' || !str_starts_with($header, 'Доп. поле')) {
                continue;
            }
            $key = trim(preg_replace('/^Доп\. поле:\s*/u', '', $header) ?? $header);
            if (mb_strtolower($key) === 'ссылки на фото') {
                $images = $this->urls($value);
                continue;
            }
            $attributes[$key] = $value;
        }
        foreach (['Группы', 'Тип', 'Артикул', 'Единица измерения', 'Страна', 'НДС', 'Поставщик', 'Штрихкод EAN13'] as $extra) {
            if (!empty($map[$extra])) {
                $attributes[$extra] = $map[$extra];
            }
        }

        return [
            'row' => $row,
            'externalCode' => $external,
            'name' => $name,
            'description' => ($map['Описание'] ?? '') !== '' ? $map['Описание'] : null,
            'price' => $price,
            'purchasePrice' => $purchase,
            'discount' => $discount,
            'attributes' => $attributes,
            'imageUrls' => $images,
        ];
    }

    private function money(string $raw): ?float
    {
        $clean = str_replace([' ', "\u{00A0}", '₽'], '', $raw);
        $clean = trim($clean);
        if ($clean === '') {
            return null;
        }
        $negative = str_starts_with($clean, '-');
        $clean = ltrim($clean, '+-');
        $clean = preg_replace('/[^0-9.,]/', '', $clean) ?? '';
        if ($clean === '') {
            return null;
        }
        $lastComma = strrpos($clean, ',');
        $lastDot = strrpos($clean, '.');
        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($lastComma !== false) {
            $parts = explode(',', $clean);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $clean = $parts[0] . '.' . $parts[1];
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (substr_count($clean, '.') > 1) {
            $clean = str_replace('.', '', $clean);
        }

        $value = (float) $clean;

        return $negative ? -$value : $value;
    }

    /** @return list<string> */
    private function urls(string $value): array
    {
        $parts = preg_split('/[,;\n]+/', $value) ?: [];
        $urls = [];
        foreach ($parts as $part) {
            $url = trim($part);
            if (SafeRemoteUrl::isPublicHttp($url)) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }
}
