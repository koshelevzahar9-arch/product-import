<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\ImportJob;
use App\Middleware\RateLimitMiddleware;
use App\Repository\ImportJobRepository;
use App\Service\ImportDispatcher;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Psr7\Response;

final class ImportController
{
    /** @param array<string, mixed> $settings */
    public function __construct(
        private readonly ImportJobRepository $jobs,
        private readonly ImportDispatcher $dispatcher,
        private readonly RateLimitMiddleware $rateLimit,
        private readonly array $settings,
    ) {
    }

    public function upload(ServerRequestInterface $request): ResponseInterface
    {
        $limited = $this->rateLimit->assert($request, 8, 60);
        if ($limited !== null) {
            return $limited;
        }
        $files = $request->getUploadedFiles();
        $file = $files['file'] ?? null;
        if (!$file instanceof UploadedFileInterface) {
            return $this->json(['error' => 'Файл не передан (field=file)'], 400);
        }
        $error = $this->validate($file);
        if ($error !== null) {
            return $this->json(['error' => $error], 400);
        }
        $dir = rtrim((string) $this->settings['upload_dir'], '/\\') . '/imports';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $stored = $dir . '/' . bin2hex(random_bytes(8)) . '.xlsx';
        $file->moveTo($stored);
        $job = new ImportJob();
        $job->setFilename((string) $file->getClientFilename());
        $job->setStoredPath($stored);
        $this->jobs->save($job);
        $this->dispatcher->dispatch((int) $job->getId());

        return $this->json($job->toArray(), 202);
    }

    public function status(ServerRequestInterface $request): ResponseInterface
    {
        $job = $this->jobs->find((int) $request->getAttribute('id'));
        if ($job === null) {
            return $this->json(['error' => 'Not found'], 404);
        }

        return $this->json($job->toArray());
    }

    public function latest(): ResponseInterface
    {
        $job = $this->jobs->latest();
        if ($job === null) {
            return $this->json(['job' => null]);
        }

        return $this->json(['job' => $job->toArray()]);
    }

    private function validate(UploadedFileInterface $file): ?string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            return 'Ошибка загрузки файла';
        }
        if ($file->getSize() > (int) $this->settings['import_max_bytes']) {
            return 'Файл слишком большой';
        }
        $name = strtolower((string) $file->getClientFilename());
        if (!str_ends_with($name, '.xlsx')) {
            return 'Нужен файл .xlsx';
        }
        $mime = (string) $file->getClientMediaType();
        $allowed = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/octet-stream',
            'application/zip',
        ];
        if ($mime !== '' && !in_array($mime, $allowed, true)) {
            return 'Неверный MIME-тип файла';
        }
        if (!$this->isXlsxWorkbook($file)) {
            return 'Файл не является книгой .xlsx';
        }

        return null;
    }

    private function isXlsxWorkbook(UploadedFileInterface $file): bool
    {
        $stream = $file->getStream();
        $stream->rewind();
        $bytes = (string) $stream->getContents();
        $stream->rewind();
        if (!str_starts_with($bytes, "PK\x03\x04") && !str_starts_with($bytes, "PK\x05\x06")) {
            return false;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($tmp === false) {
            return false;
        }
        file_put_contents($tmp, $bytes);
        $zip = new \ZipArchive();
        $opened = $zip->open($tmp);
        $ok = $opened === true && $zip->locateName('xl/workbook.xml') !== false;
        if ($opened === true) {
            $zip->close();
        }
        @unlink($tmp);

        return $ok;
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): ResponseInterface
    {
        $response = new Response();
        $response->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
