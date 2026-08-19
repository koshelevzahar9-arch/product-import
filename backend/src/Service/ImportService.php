<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\ImportJob;
use App\Repository\ImportJobRepository;
use Psr\Log\LoggerInterface;
use Throwable;

final class ImportService
{
    public function __construct(
        private readonly ImportParser $parser,
        private readonly ProductService $products,
        private readonly ImportJobRepository $jobs,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function run(int $jobId): ImportJob
    {
        $job = $this->jobs->find($jobId);
        if ($job === null) {
            throw new \RuntimeException('Import job not found');
        }
        $job->setStatus(ImportJob::STATUS_RUNNING);
        $this->jobs->save($job);

        $errors = [];
        $imported = 0;
        $failed = 0;
        try {
            $rows = $this->parser->parse($job->getStoredPath());
            foreach ($rows as $row) {
                $reason = $this->invalidReason($row);
                if ($reason !== null) {
                    $failed++;
                    $errors[] = ['row' => $row['row'], 'message' => $reason];
                    continue;
                }
                try {
                    $this->products->upsert($row);
                    $imported++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] = ['row' => $row['row'], 'message' => $e->getMessage()];
                    $this->logger->error('import row failed', ['row' => $row['row'], 'error' => $e->getMessage()]);
                }
            }
            $job->setCounts(count($rows), $imported, $failed);
            $job->setErrors($errors);
            $job->setStatus(ImportJob::STATUS_DONE);
            $this->jobs->save($job);
        } catch (Throwable $e) {
            $job->setStatus(ImportJob::STATUS_FAILED);
            $job->setErrors([['row' => 0, 'message' => $e->getMessage()]]);
            $this->jobs->save($job);
            throw $e;
        }

        return $job;
    }

    /**
     * @param array{
     *   row: int,
     *   externalCode: string,
     *   name: string,
     *   description: ?string,
     *   price: ?float,
     *   purchasePrice: ?float,
     *   discount: float,
     *   attributes: array<string, string>,
     *   imageUrls: list<string>
     * } $row
     */
    private function invalidReason(array $row): ?string
    {
        if ($row['externalCode'] === '' || $row['name'] === '') {
            return 'Пустой внешний код или наименование';
        }
        if ($row['price'] === null || $row['price'] <= 0) {
            return 'Некорректная цена продажи';
        }
        if ($row['purchasePrice'] !== null && $row['purchasePrice'] > $row['price']) {
            return 'Закупочная цена выше цены продажи';
        }

        return null;
    }
}
