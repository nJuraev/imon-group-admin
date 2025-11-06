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

class SyncOneCProjectsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600; // 1 час
    public int $tries = 3;

    public function __construct(
        private readonly ?string $projectCode = null
    ) {
        $this->onQueue('sync');
        $this->afterCommit();
    }

    public function handle(): void
    {
        Log::info(__METHOD__ . ' - Starting OneC projects sync job', [
            'project_code' => $this->projectCode,
        ]);

        try {
            $command = 'onec:sync-projects';
            $parameters = [];

            if ($this->projectCode) {
                $parameters['--project-code'] = $this->projectCode;
            }

            $exitCode = Artisan::call($command, $parameters);

            if ($exitCode === 0) {
                Log::info(__METHOD__ . ' - OneC projects sync job completed successfully');
            } else {
                Log::error(__METHOD__ . ' - OneC projects sync job failed', [
                    'exit_code' => $exitCode,
                    'output' => Artisan::output(),
                ]);
                
                $this->fail('OneC sync command failed with exit code: ' . $exitCode);
            }

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - OneC projects sync job exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error(__METHOD__ . ' - OneC projects sync job failed permanently', [
            'project_code' => $this->projectCode,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);
    }

    /**
     * Определить теги для job
     */
    public function tags(): array
    {
        $tags = ['onec-sync', 'projects'];
        
        if ($this->projectCode) {
            $tags[] = "project:{$this->projectCode}";
        }

        return $tags;
    }
}
