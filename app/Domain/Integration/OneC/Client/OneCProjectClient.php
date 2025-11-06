<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Client;

use App\Domain\Integration\OneC\DTO\OneCProjectConfigurationDTO;
use App\Domain\Integration\OneC\DTO\OneCConfigurationDTO;
use App\Domain\Integration\OneC\Interfaces\OneCProjectClientInterface;
use App\Domain\Integration\OneC\Models\OneCConnection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class OneCProjectClient implements OneCProjectClientInterface
{
    /**
     * Кэш созданных клиентов для проектов
     */
    private array $clients = [];

    /**
     * Получить клиента для конкретного проекта
     */
    private function getClientForProject(string $projectCode): ?OneCClient
    {
        // Проверяем кэш
        if (isset($this->clients[$projectCode])) {
            return $this->clients[$projectCode];
        }

        // Получаем конфигурацию проекта
        $projectConfig = OneCProjectConfigurationDTO::forProject($projectCode);
        
        if (!$projectConfig) {
            Log::warning(__METHOD__ . ' - Project configuration not found', [
                'project_code' => $projectCode,
            ]);
            return null;
        }

        // Создаем конфигурацию для основного клиента
        $clientConfig = new OneCConfigurationDTO(
            baseUrl: $projectConfig->baseUrl,
            username: $projectConfig->username,
            password: $projectConfig->password,
            timeout: $projectConfig->timeout
        );

        // Создаем и кэшируем клиента
        $this->clients[$projectCode] = new OneCClient($clientConfig);

        return $this->clients[$projectCode];
    }

    public function authenticateUser(string $projectCode): bool
    {
        $client = $this->getClientForProject($projectCode);
        
        if (!$client) {
            return false;
        }

        $result = $client->authenticateUser();

        // Обновляем время последнего подключения при успехе
        if ($result) {
            $connection = OneCConnection::getActiveByProjectCode($projectCode);
            $connection?->updateLastConnection();
        }

        return $result;
    }

    public function getProjects(string $projectCode): Collection
    {
        $client = $this->getClientForProject($projectCode);
        
        return $client ? $client->getProjects() : collect();
    }

    public function getProject(string $projectCode, string $projectId): ?array
    {
        $client = $this->getClientForProject($projectCode);
        
        return $client ? $client->getProject($projectId) : null;
    }

    public function getProjectBlock(string $projectCode, string $projectId, string $blockId): ?array
    {
        $client = $this->getClientForProject($projectCode);
        
        return $client ? $client->getProjectBlock($projectId, $blockId) : null;
    }

    public function getProperty(string $projectCode, string $propertyId): ?array
    {
        $client = $this->getClientForProject($projectCode);
        
        return $client ? $client->getProperty($propertyId) : null;
    }

    public function createCounterparty(string $projectCode, array $data): array
    {
        $client = $this->getClientForProject($projectCode);
        
        return $client ? $client->createCounterparty($data) : ['success' => false, 'error' => 'Project not found'];
    }

    public function getCounterpartyByPassport(string $projectCode, string $passport): ?array
    {
        $client = $this->getClientForProject($projectCode);
        
        return $client ? $client->getCounterpartyByPassport($passport) : null;
    }
    
    public function getAvailableProjects(): array
    {
        return Cache::remember('onec_available_projects', 300, function () {
            return OneCConnection::getAllActive()
                ->map(fn(OneCConnection $connection) => [
                    'code' => $connection->project_code,
                    'name' => $connection->project_name,
                    'last_connection' => $connection->last_successful_connection?->toISOString(),
                ])
                ->toArray();
        });
    }

    public function testConnection(string $projectCode): bool
    {
        return $this->authenticateUser($projectCode);
    }

    public function testConnectionWithParams(string $baseUrl, string $username, string $password, int $timeout = 30): bool
    {
        try {
            Log::info(__METHOD__ . ' - Testing 1C connection with params', [
                'base_url' => $baseUrl,
                'username' => $username,
                'timeout' => $timeout,
            ]);

            // Создаем временный клиент с переданными параметрами
            $client = new \GuzzleHttp\Client([
                'timeout' => $timeout,
                'verify' => false, // Отключаем проверку SSL для локальных серверов
            ]);

            // Делаем тестовый запрос к 1С
            $response = $client->get($baseUrl . '/ping', [
                'auth' => [$username, $password],
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ],
            ]);

            $isConnected = $response->getStatusCode() === 200;

            Log::info(__METHOD__ . ' - Connection test result', [
                'base_url' => $baseUrl,
                'connected' => $isConnected,
                'status_code' => $response->getStatusCode(),
            ]);

            return $isConnected;
        } catch (\Exception $e) {
            Log::warning(__METHOD__ . ' - Connection test failed', [
                'base_url' => $baseUrl,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
