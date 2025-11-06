<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Client;

use App\Domain\Integration\OneC\DTO\OneCConfigurationDTO;
use App\Domain\Integration\OneC\Interfaces\OneCClientInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MockedOneCClient implements OneCClientInterface
{
    public function __construct(
        private readonly OneCConfigurationDTO $oneCConfig
    ) {}

    public function authenticateUser(): bool
    {
        Log::info(__METHOD__ . ' - Mocked 1C authentication test');
        return true;
    }

    public function testConnection(): bool
    {
        // Deprecated method - use authenticateUser instead
        return $this->authenticateUser();
    }



    public function getProjects(): Collection
    {
        Log::info(__METHOD__ . ' - Returning mocked projects');
        
        return collect([
            [
                'id' => '550e8400-e29b-41d4-a716-446655440000',
                'title' => 'ЖК "Макон Хиллс"',
                'status' => 'construction',
                'total_units' => 350,
                'sold_units' => 125,
                'address' => 'г. Душанбе, мкр. Макон, 15а',
                'completion_date' => '2025-12-31',
                'blocks' => ['A', 'B', 'C'],
                'created_at' => '2024-01-15T09:00:00Z',
                'updated_at' => '2025-01-20T14:30:00Z',
            ],
            [
                'id' => '550e8400-e29b-41d4-a716-446655440001', 
                'title' => 'Бизнес-центр "Плаза"',
                'status' => 'planning',
                'total_units' => 80,
                'sold_units' => 12,
                'address' => 'г. Душанбе, ул. Исмоила Сомони, 14',
                'completion_date' => '2026-06-30',
                'blocks' => ['North', 'South'],
                'created_at' => '2024-06-10T11:15:00Z',
                'updated_at' => '2025-01-18T16:45:00Z',
            ],
        ]);
    }

    public function getProject(string $projectId): ?array
    {
        Log::info(__METHOD__ . ' - Returning mocked project', ['project_id' => $projectId]);
        
        $projects = $this->getProjects();
        $project = $projects->firstWhere('id', $projectId);
        
        if (!$project) {
            return null;
        }
        
        // Добавляем детальную информацию
        $project['details'] = [
            'developer' => 'ООО "Имон Груп"',
            'description' => 'Современный жилой комплекс с развитой инфраструктурой',
            'amenities' => ['Паркинг', 'Коммерческие площади', 'Спортзал', 'Детская площадка'],
            'floors' => 25,
            'total_area' => '45000 м²',
        ];
        
        return $project;
    }

    public function getProjectBlock(string $projectId, string $blockId): ?array
    {
        Log::info(__METHOD__ . ' - Returning mocked project block', [
            'project_id' => $projectId,
            'block_id' => $blockId
        ]);
        
        // Проверяем, что проект существует
        $project = $this->getProject($projectId);
        if (!$project) {
            return null;
        }
        
        return [
            'id' => $blockId,
            'project_id' => $projectId,
            'name' => "Блок {$blockId}",
            'floors' => $blockId === 'A' ? 15 : 12,
            'apartments_per_floor' => 8,
            'total_apartments' => $blockId === 'A' ? 120 : 96,
            'sold_apartments' => $blockId === 'A' ? 45 : 28,
            'construction_status' => 'foundation_completed',
            'amenities' => ['Лифт', 'Мусоропровод', 'Колясочная'],
        ];
    }

    public function getProperty(string $propertyId): ?array
    {
        Log::info(__METHOD__ . ' - Returning mocked property', ['property_id' => $propertyId]);
        
        return [
            'id' => $propertyId,
            'project_id' => '550e8400-e29b-41d4-a716-446655440000',
            'block_id' => 'A',
            'floor' => 5,
            'apartment_number' => '5-12',
            'type' => 'apartment',
            'rooms_count' => 3,
            'total_area' => 85.5,
            'living_area' => 58.2,
            'price_per_sqm' => 1200,
            'total_price' => 102600,
            'status' => 'available',
            'features' => ['Балкон', 'Лоджия', 'Кладовка'],
            'parking_available' => true,
            'completion_date' => '2025-12-31',
        ];
    }

    public function createCounterparty(array $data): array
    {
        Log::info(__METHOD__ . ' - Mocked counterparty creation', ['data' => $data]);
        
        return [
            'success' => true,
            'id' => 'cpt-' . uniqid(),
            'message' => 'Контрагент успешно создан (мок)',
            'data' => array_merge($data, [
                'created_at' => now()->toISOString(),
                'verification_status' => 'pending',
            ]),
        ];
    }

    public function getCounterpartyByPassport(string $passport): ?array
    {
        Log::info(__METHOD__ . ' - Returning mocked counterparty by passport', ['passport' => $passport]);
        
        // Симулируем поиск по паспорту
        if ($passport === 'А1234567') {
            return [
                'id' => 'cpt-existing-001',
                'full_name' => 'Иванов Иван Иванович',
                'passport' => $passport,
                'address' => 'г. Душанбе, ул. Ленина, 10',
                'phone' => '+992900000000',
                'date_of_issue' => '2020-01-15',
                'place_of_issue' => 'МВД Душанбе',
                'verification_status' => 'verified',
                'created_at' => '2024-01-15T10:00:00Z',
            ];
        }
        
        return null; // Контрагент не найден
    }

    public function submitPurchaseRequest(string $propertyId, array $data): array
    {
        Log::info(__METHOD__ . ' - Mocked purchase request submission', [
            'property_id' => $propertyId,
            'data' => $data
        ]);
        
        return [
            'success' => true,
            'request_id' => 'purchase-' . uniqid(),
            'message' => 'Заявка на покупку успешно отправлена (мок)',
            'status' => 'pending_review',
            'estimated_processing_time' => '2-3 рабочих дня',
            'next_steps' => [
                'Проверка документов',
                'Оценка платежеспособности',
                'Подготовка договора'
            ]
        ];
    }

    public function submitBookingRequest(string $propertyId, array $data): array
    {
        Log::info(__METHOD__ . ' - Mocked booking request submission', [
            'property_id' => $propertyId,
            'data' => $data
        ]);
        
        return [
            'success' => true,
            'request_id' => 'booking-' . uniqid(),
            'message' => 'Заявка на бронирование успешно отправлена (мок)',
            'status' => 'confirmed',
            'booking_period' => '7 дней',
            'booking_fee' => 5000, // сомони
            'expiry_date' => now()->addDays(7)->toDateString(),
            'next_steps' => [
                'Оплата брони',
                'Подготовка документов для покупки'
            ]
        ];
    }
}
