<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Client;

use App\Domain\Integration\OneC\Interfaces\OneCProjectClientInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MockedOneCProjectClient implements OneCProjectClientInterface
{
    /**
     * Доступные проекты для мока
     */
    private array $mockProjects = [
        'aurora_residence' => 'ЖК Аврора Резиденс',
        'green_park' => 'ЖК Грин Парк',
        'downtown_plaza' => 'ЖК Даунтаун Плаза',
    ];

    public function authenticateUser(string $projectCode): bool
    {
        $this->addDelay();

        Log::info(__METHOD__ . ' - Mock authentication test', [
            'project_code' => $projectCode,
            'success' => true,
        ]);

        return $this->isValidProject($projectCode);
    }

    public function getProjects(string $projectCode): Collection
    {
        $this->addDelay();

        if (!$this->isValidProject($projectCode)) {
            return collect();
        }

        return collect($this->generateMockProjects($projectCode));
    }

    public function getProject(string $projectCode, string $projectId): ?array
    {
        $this->addDelay();

        if (!$this->isValidProject($projectCode)) {
            return null;
        }

        return [
            'id' => $projectId,
            'project_code' => $projectCode,
            'title' => "Проект {$projectId} в {$this->mockProjects[$projectCode]}",
            'description' => fake()->paragraph(),
            'status' => fake()->randomElement(['planning', 'in_progress', 'completed']),
            'budget' => fake()->numberBetween(1000000, 50000000),
            'start_date' => fake()->dateTimeBetween('-1 year', '+6 months')->format('Y-m-d'),
            'address' => fake()->address(),
            'completion_percentage' => fake()->numberBetween(0, 100),
            'blocks' => ['A', 'B', 'C'],
        ];
    }

    public function getProjectBlock(string $projectCode, string $projectId, string $blockId): ?array
    {
        $this->addDelay();

        if (!$this->isValidProject($projectCode)) {
            return null;
        }

        $apartmentsCount = fake()->numberBetween(20, 80);
        $rooms = collect(range(1, $apartmentsCount))->map(function($i) use ($projectId, $blockId) {
            return sprintf("%s_%s_%02d", $projectId, $blockId, $i);
        })->toArray();

        return [
            'project_id' => $projectId,
            'project_code' => $projectCode,
            'block_id' => $blockId,
            'name' => "Блок {$blockId}",    
            'floors' => fake()->numberBetween(10, 25),
            'apartments_count' => $apartmentsCount,
            'status' => fake()->randomElement(['foundation', 'walls', 'roofing', 'finishing', 'completed']),
            'rooms' => $rooms, // Список ID квартир в блоке
        ];
    }

    public function getProperty(string $projectCode, string $propertyId): ?array
    {
        $this->addDelay();

        if (!$this->isValidProject($projectCode)) {
            return null;
        }

        $area = fake()->numberBetween(30, 150);
        $pricePerSqm = fake()->numberBetween(50000, 150000);
        $totalPrice = $area * $pricePerSqm;

        return [
            'id' => $propertyId,
            'project_code' => $projectCode,
            'type' => fake()->randomElement(['apartment', 'penthouse', 'studio']),
            'floor' => fake()->numberBetween(1, 20),
            'area' => $area,
            'rooms' => fake()->numberBetween(1, 4),
            'price' => $totalPrice,
            'price_per_sqm' => $pricePerSqm,
            'status' => fake()->randomElement(['available', 'reserved', 'sold']),
            'block' => fake()->randomElement(['A', 'B', 'C']),
        ];
    }

    public function createCounterparty(string $projectCode, array $data): array
    {
        $this->addDelay();

        if (!$this->isValidProject($projectCode)) {
            return ['success' => false, 'error' => 'Invalid project'];
        }

        Log::info(__METHOD__ . ' - Mock counterparty creation', [
            'project_code' => $projectCode,
            'data' => $data,
        ]);

        return [
            'success' => true,
            'id' => 'mock-counterparty-' . uniqid(),
            'project_code' => $projectCode,
            'message' => 'Контрагент успешно создан (мок)',
        ];
    }

    public function getCounterpartyByPassport(string $projectCode, string $passport): ?array
    {
        $this->addDelay();

        if (!$this->isValidProject($projectCode)) {
            return null;
        }

        // Для демонстрации возвращаем данные для определенных паспортов
        if (in_array($passport, ['А1234567', 'B7654321'])) {
            return [
                'id' => 'mock-counterparty-' . md5($passport),
                'project_code' => $projectCode,
                'full_name' => fake()->name(),
                'passport' => $passport,
                'phone' => fake()->phoneNumber(),
                'email' => fake()->email(),
            ];
        }

        return null;
    }

    public function getAvailableProjects(): array
    {
        return array_map(function ($code, $name) {
            return [
                'code' => $code,
                'name' => $name,
                'last_connection' => now()->subMinutes(rand(1, 60))->toISOString(),
            ];
        }, array_keys($this->mockProjects), $this->mockProjects);
    }

    public function testConnection(string $projectCode): bool
    {
        return $this->authenticateUser($projectCode);
    }

    public function testConnectionWithParams(string $baseUrl, string $username, string $password, int $timeout = 30): bool
    {
        $this->addDelay();

        Log::info(__METHOD__ . ' - Mock connection test with params', [
            'base_url' => $baseUrl,
            'username' => $username,
            'timeout' => $timeout,
            'result' => 'success',
        ]);

        // В моке всегда возвращаем true для тестирования
        return true;
    }

    private function isValidProject(string $projectCode): bool
    {
        return array_key_exists($projectCode, $this->mockProjects);
    }

    private function generateMockProjects(string $projectCode): array
    {
        $count = rand(5, 15);

        return collect(range(1, $count))->map(function ($i) use ($projectCode) {
            $total = fake()->numberBetween(50, 300);
            $sold = fake()->numberBetween(0, (int)($total * 0.8));
            $reserved = fake()->numberBetween(0, (int)(($total - $sold) * 0.3));
            $free = $total - $sold - $reserved;

            return [
                'id' => str_pad((string)$i, 3, '0', STR_PAD_LEFT),
                'title' => fake()->sentence(3) . " (Объект {$i})",
                'logo' => base64_encode(fake()->imageUrl(200, 200, 'buildings')),
                'sold' => $sold,
                'reserved' => $reserved,
                'free' => $free,
                'role' => fake()->randomElement(['Manager', 'Admin', 'Viewer']),
            ];
        })->toArray();
    }

    private function addDelay(): void
    {
        $delay = config('oneC.mock.response_delay', 0);
        if ($delay > 0) {
            usleep($delay * 1000);
        }
    }
}
