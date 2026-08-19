<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\ImportProductsMessage;
use App\Service\ImportService;

final class ImportProductsHandler
{
    public function __construct(private readonly ImportService $import)
    {
    }

    public function __invoke(ImportProductsMessage $message): void
    {
        $this->import->run($message->jobId);
    }
}
