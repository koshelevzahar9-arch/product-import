<?php

declare(strict_types=1);

namespace App\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

final class ProductImageDownloader
{
    private const SAFE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];

    private Client $http;

    public function __construct(private readonly string $uploadDir)
    {
        $this->http = new Client(['timeout' => 12, 'http_errors' => false, 'allow_redirects' => false]);
    }

    /**
     * @param list<string> $urls
     * @return list<array{url: string, path: string}>
     */
    public function downloadMany(int $productKey, array $urls): array
    {
        $saved = [];
        foreach ($urls as $url) {
            $path = $this->downloadOne($productKey, $url);
            if ($path !== null) {
                $saved[] = ['url' => $url, 'path' => $path];
            }
        }

        return $saved;
    }

    public function downloadOne(int $productKey, string $url): ?string
    {
        if (!SafeRemoteUrl::isPublicHttp($url)) {
            return null;
        }
        try {
            $response = $this->http->get($url);
        } catch (GuzzleException) {
            return null;
        }
        if ($response->getStatusCode() >= 400) {
            return null;
        }
        $body = (string) $response->getBody();
        if ($body === '') {
            return null;
        }
        $ext = strtolower((string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?? '';
        if (!in_array($ext, self::SAFE_EXTENSIONS, true)) {
            $ext = 'jpg';
        }
        $dir = rtrim($this->uploadDir, '/\\') . '/' . $productKey;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $filename = sha1($url) . '.' . $ext;
        $full = $dir . '/' . $filename;
        file_put_contents($full, $body);

        return '/uploads/' . $productKey . '/' . $filename;
    }
}
