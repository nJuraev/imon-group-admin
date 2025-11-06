<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class SyncOneCProjectJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300; // 5 минут
    public int $tries = 3;

    public function __construct(
        private readonly string $projectCode
    ) {
        $this->onQueue('sync');
        $this->afterCommit();
    }

    public function handle(): void
    {
        Log::info(__METHOD__ . ' - Starting OneC project sync job', [
            'project_code' => $this->projectCode,
        ]);

        try {
            // Вызываем консольную команду синхронизации для конкретного проекта
            $exitCode = Artisan::call('onec:sync-projects', [
                '--project-code' => $this->projectCode,
                '--verbose' => true,
            ]);

            // Получаем вывод команды
            $output = Artisan::output();

            if ($exitCode === 0) {
                Log::info(__METHOD__ . ' - OneC project sync job completed successfully', [
                    'project_code' => $this->projectCode,
                    'output' => $output,
                ]);
            } else {
                Log::error(__METHOD__ . ' - OneC project sync job failed', [
                    'project_code' => $this->projectCode,
                    'exit_code' => $exitCode,
                    'output' => $output,
                ]);

                throw new \Exception("Sync command failed with exit code: {$exitCode}");
            }

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - OneC project sync job exception', [
                'project_code' => $this->projectCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error(__METHOD__ . ' - OneC project sync job failed permanently', [
            'project_code' => $this->projectCode,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }

    public function uniqueId(): string
    {
        return "sync_onec_project_{$this->projectCode}";
    }
}
