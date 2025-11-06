<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Client;

use App\Domain\Integration\OneC\DTO\OneCConfigurationDTO;
use App\Domain\Integration\OneC\Interfaces\OneCClientInterface;
use App\Domain\Integration\OneC\Requests\AuthRequest;
use App\Domain\Integration\OneC\Requests\GetProjectsRequest;
use App\Domain\Integration\OneC\Requests\GetProjectRequest;
use App\Domain\Integration\OneC\Requests\GetProjectBlockRequest;
use App\Domain\Integration\OneC\Requests\GetPropertyRequest;
use App\Domain\Integration\OneC\Requests\CreateCounterpartyRequest;
use App\Domain\Integration\OneC\Requests\GetCounterpartyByPassportRequest;
use App\Domain\Integration\OneC\Requests\SubmitPurchaseRequest;
use App\Domain\Integration\OneC\Requests\SubmitBookingRequest;
use App\Domain\Integration\OneC\Requests\TestConnectionRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Saloon\Http\Connector;
use Saloon\Http\Auth\BasicAuthenticator;
use Saloon\Http\Response;
use Saloon\Traits\Plugins\AcceptsJson;

class OneCClient extends Connector implements OneCClientInterface
{
    use AcceptsJson;

    public function __construct(
        private readonly OneCConfigurationDTO $oneCConfig
    ) {}

    public function resolveBaseUrl(): string
    {
        return rtrim($this->oneCConfig->baseUrl, '/');
    }

    protected function defaultAuth(): BasicAuthenticator
    {
        return new BasicAuthenticator($this->oneCConfig->username, $this->oneCConfig->password);
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    protected function defaultConfig(): array
    {
        return [
            'timeout' => $this->oneCConfig->timeout,
        ];
    }

    public function authenticateUser(): bool
    {
        try {
            $response = $this->send(new AuthRequest());
            
            Log::info(__METHOD__ . ' - 1C authentication test', [
                'status' => $response->status(),
                'success' => $response->successful(),
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - 1C authentication failed', [
                'error' => $e->getMessage(),
                'base_url' => $this->oneCConfig->baseUrl,
            ]);

            return false;
        }
    }

    public function testConnection(): bool
    {
        // Deprecated method - use authenticateUser instead
        return $this->authenticateUser();
    }

    public function getProjects(): Collection
    {
        try {
            $response = $this->send(new GetProjectsRequest());
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, 'Failed to get projects', $response);
                return collect();
            }

            return collect($response->json());
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get projects from 1C', [
                'error' => $e->getMessage(),
            ]);

            return collect();
        }
    }

    public function getProject(string $projectId): ?array
    {
        try {
            $response = $this->send(new GetProjectRequest($projectId));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, "Failed to get project {$projectId}", $response);
                return null;
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get project from 1C', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function getProjectBlock(string $projectId, string $blockId): ?array
    {
        try {
            $response = $this->send(new GetProjectBlockRequest($projectId, $blockId));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, "Failed to get project block {$projectId}/{$blockId}", $response);
                return null;
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get project block from 1C', [
                'project_id' => $projectId,
                'block_id' => $blockId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function getProperty(string $propertyId): ?array
    {
        try {
            $response = $this->send(new GetPropertyRequest($propertyId));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, "Failed to get property {$propertyId}", $response);
                return null;
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get property from 1C', [
                'property_id' => $propertyId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function createCounterparty(array $data): array
    {
        try {
            $response = $this->send(new CreateCounterpartyRequest($data));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, 'Failed to create counterparty', $response);
                return ['success' => false, 'error' => 'Request failed'];
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to create counterparty in 1C', [
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getCounterpartyByPassport(string $passport): ?array
    {
        try {
            $response = $this->send(new GetCounterpartyByPassportRequest($passport));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, "Failed to get counterparty by passport {$passport}", $response);
                return null;
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to get counterparty by passport from 1C', [
                'passport' => $passport,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function submitPurchaseRequest(string $propertyId, array $data): array
    {
        try {
            $response = $this->send(new SubmitPurchaseRequest($propertyId, $data));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, "Failed to submit purchase request for property {$propertyId}", $response);
                return ['success' => false, 'error' => 'Request failed'];
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to submit purchase request to 1C', [
                'property_id' => $propertyId,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function submitBookingRequest(string $propertyId, array $data): array
    {
        try {
            $response = $this->send(new SubmitBookingRequest($propertyId, $data));
            
            if (!$response->successful()) {
                $this->logError(__METHOD__, "Failed to submit booking request for property {$propertyId}", $response);
                return ['success' => false, 'error' => 'Request failed'];
            }

            return $response->json();
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to submit booking request to 1C', [
                'property_id' => $propertyId,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function logError(string $method, string $message, Response $response): void
    {
        Log::error($method . ' - ' . $message, [
            'status' => $response->status(),
            'body' => $response->body(),
            'headers' => $response->headers(),
        ]);
    }
}
