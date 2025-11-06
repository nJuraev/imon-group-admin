<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Services;

use App\Domain\Integration\OneC\Interfaces\OneCProjectClientInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class OneCProjectService
{
    public function __construct(
        private readonly OneCProjectClientInterface $client
    ) {}

    /**
     * Тестирование подключения к конкретному проекту 1С
     */
    public function testConnection(string $projectCode): array
    {
        try {
            $startTime = microtime(true);
            $isConnected = $this->client->testConnection($projectCode);
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);

            Log::info(__METHOD__ . ' - 1C project connection test result', [
                'project_code' => $projectCode,
                'connected' => $isConnected,
                'response_time_ms' => $responseTime,
            ]);

            return [
                'success' => $isConnected,
                'project_code' => $projectCode,
                'response_time_ms' => $responseTime,
                'timestamp' => now()->toISOString(),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 1C project connection test failed', [
                'project_code' => $projectCode,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'project_code' => $projectCode,
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }

    /**
     * Тестирование подключения ко всем проектам
     */
    public function testAllConnections(): array
    {
        $projects = $this->client->getAvailableProjects();
        $results = [];

        foreach ($projects as $project) {
            $results[] = $this->testConnection($project['code']);
        }

        return [
            'total_projects' => count($projects),
            'successful_connections' => count(array_filter($results, fn($r) => $r['success'])),
            'results' => $results,
        ];
    }

    /**
     * Получение проектов из конкретной 1С
     */
    public function getProjectsFromOneC(string $projectCode): Collection
    {
        try {
            $projects = $this->client->getProjects($projectCode);
            
            Log::info(__METHOD__ . ' - Retrieved projects from 1C', [
                'project_code' => $projectCode,
                'count' => $projects->count(),
            ]);

            return $projects;
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get projects from 1C', [
                'project_code' => $projectCode,
                'error' => $e->getMessage(),
            ]);

            return collect();
        }
    }

    /**
     * Получение информации о конкретном проекте
     */
    public function getProjectDetails(string $projectCode, string $projectId): ?array
    {
        try {
            $project = $this->client->getProject($projectCode, $projectId);
            
            Log::info(__METHOD__ . ' - Retrieved project details from 1C', [
                'project_code' => $projectCode,
                'project_id' => $projectId,
                'success' => $project !== null,
            ]);

            return $project;
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get project details from 1C', [
                'project_code' => $projectCode,
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Создание контрагента в конкретной 1С
     */
    public function createCounterparty(string $projectCode, array $data): array
    {
        try {
            $result = $this->client->createCounterparty($projectCode, $data);
            
            Log::info(__METHOD__ . ' - Created counterparty in 1C', [
                'project_code' => $projectCode,
                'success' => $result['success'] ?? false,
                'counterparty_id' => $result['id'] ?? null,
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to create counterparty in 1C', [
                'project_code' => $projectCode,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получение списка всех доступных проектов
     */
    public function getAvailableProjects(): array
    {
        try {
            return $this->client->getAvailableProjects();
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get available projects', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Тестирование подключения с передачей параметров напрямую
     * Не создает временную запись в БД
     */
    public function testConnectionWithParams(array $connectionParams): array
    {
        try {
            $startTime = microtime(true);
            
            // Тестируем подключение с переданными параметрами
            // Здесь можно использовать HTTP клиент для прямого тестирования
            $isConnected = $this->client->testConnectionWithParams(
                $connectionParams['base_url'],
                $connectionParams['username'], 
                $connectionParams['password'],
                $connectionParams['timeout'] ?? 30
            );
            
            $responseTime = round((microtime(true) - $startTime) * 1000, 2);

            Log::info(__METHOD__ . ' - 1C connection test with params', [
                'project_code' => $connectionParams['project_code'],
                'base_url' => $connectionParams['base_url'],
                'connected' => $isConnected,
                'response_time_ms' => $responseTime,
            ]);

            return [
                'success' => $isConnected,
                'project_code' => $connectionParams['project_code'],
                'response_time_ms' => $responseTime,
                'timestamp' => now()->toISOString(),
                'message' => $isConnected ? 'Подключение успешно!' : 'Не удалось подключиться к 1С',
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 1C connection test with params failed', [
                'project_code' => $connectionParams['project_code'] ?? 'unknown',
                'base_url' => $connectionParams['base_url'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'project_code' => $connectionParams['project_code'] ?? 'unknown',
                'error' => $e->getMessage(),
                'message' => 'Ошибка подключения: ' . $e->getMessage(),
                'timestamp' => now()->toISOString(),
            ];
        }
    }
}
