<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Services;

use App\Domain\Integration\OneC\Interfaces\OneCClientInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class OneCService
{
    public function __construct(
        private readonly OneCClientInterface $client
    ) {}

    /**
     * Тестирование подключения к 1С
     */
    public function testConnection(): array
    {
        try {
            $startTime = microtime(true);
            $isConnected = $this->client->testConnection();
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);

            Log::info(__METHOD__ . ' - 1C connection test result', [
                'connected' => $isConnected,
                'response_time_ms' => $responseTime,
            ]);

            return [
                'success' => $isConnected,
                'response_time_ms' => $responseTime,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 1C connection test failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Синхронизация клиентов из 1С
     */
    public function syncClients(): array
    {
        try {
            $clients = $this->client->getClients();
            
            Log::info(__METHOD__ . ' - Starting clients sync', [
                'count' => $clients->count(),
            ]);

            $synced = 0;
            $errors = [];

            foreach ($clients as $clientData) {
                try {
                    // Здесь будет логика сохранения клиента в базу
                    // $this->saveClientFromOneC($clientData);
                    $synced++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'client_id' => $clientData['id'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ];
                }
            }

            Log::info(__METHOD__ . ' - Clients sync completed', [
                'total' => $clients->count(),
                'synced' => $synced,
                'errors' => count($errors),
            ]);

            return [
                'success' => true,
                'total' => $clients->count(),
                'synced' => $synced,
                'errors' => $errors,
                'timestamp' => now()->toISOString(),
            ];

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Clients sync failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Синхронизация проектов из 1С
     */
    public function syncProjects(): array
    {
        try {
            $projects = $this->client->getProjects();
            
            Log::info(__METHOD__ . ' - Starting projects sync', [
                'count' => $projects->count(),
            ]);

            $synced = 0;
            $errors = [];

            foreach ($projects as $projectData) {
                try {
                    // Здесь будет логика сохранения проекта в базу
                    // $this->saveProjectFromOneC($projectData);
                    $synced++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'project_id' => $projectData['id'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ];
                }
            }

            Log::info(__METHOD__ . ' - Projects sync completed', [
                'total' => $projects->count(),
                'synced' => $synced,
                'errors' => count($errors),
            ]);

            return [
                'success' => true,
                'total' => $projects->count(),
                'synced' => $synced,
                'errors' => $errors,
                'timestamp' => now()->toISOString(),
            ];

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Projects sync failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Синхронизация финансовых данных из 1С
     */
    public function syncFinancialData(array $filters = []): array
    {
        try {
            $financialData = $this->client->getFinancialData($filters);
            
            Log::info(__METHOD__ . ' - Starting financial data sync', [
                'count' => $financialData->count(),
                'filters' => $filters,
            ]);

            $synced = 0;
            $errors = [];

            foreach ($financialData as $data) {
                try {
                    // Здесь будет логика сохранения финансовых данных в базу
                    // $this->saveFinancialDataFromOneC($data);
                    $synced++;
                } catch (\Exception $e) {
                    $errors[] = [
                        'record_id' => $data['id'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ];
                }
            }

            Log::info(__METHOD__ . ' - Financial data sync completed', [
                'total' => $financialData->count(),
                'synced' => $synced,
                'errors' => count($errors),
            ]);

            return [
                'success' => true,
                'total' => $financialData->count(),
                'synced' => $synced,
                'errors' => $errors,
                'timestamp' => now()->toISOString(),
            ];

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Financial data sync failed', [
                'error' => $e->getMessage(),
                'filters' => $filters,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Полная синхронизация всех данных
     */
    public function fullSync(): array
    {
        Log::info(__METHOD__ . ' - Starting full sync');

        $results = [
            'clients' => $this->syncClients(),
            'projects' => $this->syncProjects(),
            'financial' => $this->syncFinancialData(),
        ];

        $totalErrors = collect($results)->sum(fn($result) => count($result['errors'] ?? []));
        $allSuccessful = collect($results)->every(fn($result) => $result['success']);

        Log::info(__METHOD__ . ' - Full sync completed', [
            'all_successful' => $allSuccessful,
            'total_errors' => $totalErrors,
        ]);

        return [
            'success' => $allSuccessful,
            'results' => $results,
            'total_errors' => $totalErrors,
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Получение статистики синхронизации
     */
    public function getSyncStats(): array
    {
        // Здесь можно добавить логику получения статистики из базы данных
        return [
            'last_sync' => null, // Последняя синхронизация
            'total_syncs' => 0,  // Общее количество синхронизаций
            'success_rate' => 100, // Процент успешных синхронизаций
            'average_duration' => 0, // Средняя продолжительность синхронизации
        ];
    }
}
