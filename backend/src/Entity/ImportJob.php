<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'import_jobs')]
class ImportJob
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_DONE = 'done';
    public const STATUS_FAILED = 'failed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 32)]
    private string $status = self::STATUS_QUEUED;

    #[ORM\Column(length: 500)]
    private string $filename = '';

    #[ORM\Column(length: 700)]
    private string $storedPath = '';

    #[ORM\Column]
    private int $processed = 0;

    #[ORM\Column]
    private int $imported = 0;

    #[ORM\Column]
    private int $failed = 0;

    /** @var list<array{row: int, message: string}> */
    #[ORM\Column(type: Types::JSON)]
    private array $errors = [];

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getFilename(): string
    {
        return $this->filename;
    }

    public function setFilename(string $filename): void
    {
        $this->filename = $filename;
    }

    public function getStoredPath(): string
    {
        return $this->storedPath;
    }

    public function setStoredPath(string $storedPath): void
    {
        $this->storedPath = $storedPath;
    }

    public function getProcessed(): int
    {
        return $this->processed;
    }

    public function setCounts(int $processed, int $imported, int $failed): void
    {
        $this->processed = $processed;
        $this->imported = $imported;
        $this->failed = $failed;
    }

    public function getImported(): int
    {
        return $this->imported;
    }

    public function getFailed(): int
    {
        return $this->failed;
    }

    /** @return list<array{row: int, message: string}> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** @param list<array{row: int, message: string}> $errors */
    public function setErrors(array $errors): void
    {
        $this->errors = $errors;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'filename' => $this->filename,
            'processed' => $this->processed,
            'imported' => $this->imported,
            'failed' => $this->failed,
            'errors' => $this->errors,
            'createdAt' => $this->createdAt->format(DateTimeImmutable::ATOM),
        ];
    }
}
