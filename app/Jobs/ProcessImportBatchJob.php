<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\ImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessImportBatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public ImportBatch $batch
    ) {}

    public function handle(ImportService $importService): void
    {
        $importService->processBatch($this->batch);
    }
}