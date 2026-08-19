<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\ProductImageDownloader;
use PHPUnit\Framework\TestCase;

final class ProductImageDownloaderAttackTest extends TestCase
{
    public function testImageDownloaderFetchesLoopbackHttp(): void
    {
        $docRoot = sys_get_temp_dir() . '/ssrf-doc-' . bin2hex(random_bytes(4));
        $uploadDir = sys_get_temp_dir() . '/ssrf-up-' . bin2hex(random_bytes(4));
        mkdir($docRoot, 0777, true);
        mkdir($uploadDir, 0777, true);
        $token = 'SSRF_MARK_' . bin2hex(random_bytes(6));
        file_put_contents($docRoot . '/pic.jpg', $token);

        $port = $this->reservePort();
        $cmd = sprintf(
            '%s -S 127.0.0.1:%d -t %s',
            escapeshellarg(PHP_BINARY),
            $port,
            escapeshellarg($docRoot),
        );
        $stdout = sys_get_temp_dir() . '/ssrf-out-' . $port . '.txt';
        $stderr = sys_get_temp_dir() . '/ssrf-err-' . $port . '.txt';
        $process = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['file', $stdout, 'w'],
            2 => ['file', $stderr, 'w'],
        ], $pipes);
        $this->assertIsResource($process);
        usleep(400000);

        try {
            $saved = (new ProductImageDownloader($uploadDir))->downloadOne(
                7,
                'http://127.0.0.1:' . $port . '/pic.jpg',
            );
            $this->assertNull($saved, 'Loopback HTTP image download must be rejected (SSRF)');
        } finally {
            if (isset($pipes[0]) && is_resource($pipes[0])) {
                fclose($pipes[0]);
            }
            proc_terminate($process);
            proc_close($process);
        }
    }

    public function testImageDownloaderStoresPhpExtensionFromUrl(): void
    {
        $docRoot = sys_get_temp_dir() . '/ssrf-php-' . bin2hex(random_bytes(4));
        $uploadDir = sys_get_temp_dir() . '/ssrf-up-php-' . bin2hex(random_bytes(4));
        mkdir($docRoot, 0777, true);
        mkdir($uploadDir, 0777, true);
        file_put_contents($docRoot . '/payload.php', "<?php echo 'x';");

        $port = $this->reservePort();
        $cmd = sprintf(
            '%s -S 127.0.0.1:%d -t %s',
            escapeshellarg(PHP_BINARY),
            $port,
            escapeshellarg($docRoot),
        );
        $stdout = sys_get_temp_dir() . '/ssrf-php-out-' . $port . '.txt';
        $stderr = sys_get_temp_dir() . '/ssrf-php-err-' . $port . '.txt';
        $process = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['file', $stdout, 'w'],
            2 => ['file', $stderr, 'w'],
        ], $pipes);
        $this->assertIsResource($process);
        usleep(400000);

        try {
            $saved = (new ProductImageDownloader($uploadDir))->downloadOne(
                8,
                'http://127.0.0.1:' . $port . '/payload.php',
            );
            if ($saved === null) {
                $this->assertNull($saved, 'Loopback PHP download must be rejected (SSRF)');
            } else {
                $this->assertStringEndsNotWith(
                    '.php',
                    $saved,
                    'Downloaded image path must not preserve a .php extension',
                );
            }
        } finally {
            if (isset($pipes[0]) && is_resource($pipes[0])) {
                fclose($pipes[0]);
            }
            proc_terminate($process);
            proc_close($process);
        }
    }

    private function reservePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertIsResource($socket);
        $name = stream_socket_get_name($socket, false);
        $this->assertIsString($name);
        fclose($socket);
        $parts = explode(':', $name);

        return (int) end($parts);
    }
}
