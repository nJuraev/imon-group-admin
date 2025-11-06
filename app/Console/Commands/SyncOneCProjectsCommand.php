<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Construction\Models\Block;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Property;
use App\Domain\Construction\Models\ApartmentDetail;
use App\Domain\Integration\OneC\Interfaces\OneCProjectClientInterface;
use App\Domain\Integration\OneC\Models\OneCConnection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SyncOneCProjectsCommand extends Command
{
    protected $signature = 'onec:sync-projects 
                            {--project-code= : Синхронизация конкретного проекта по коду}';

    protected $description = 'Синхронизация данных проектов, блоков и квартир из API 1С';

    public function __construct(
        private readonly OneCProjectClientInterface $oneCClient
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('🔄 Запуск синхронизации проектов из 1С...');
        
        $startTime = microtime(true);
        $isVerbose = $this->getOutput()->isVerbose();
        $projectCode = $this->option('project-code');

        try {
            // Получаем активные подключения
            $connections = $this->getActiveConnections($projectCode);
            
            if ($connections->isEmpty()) {
                $this->error('❌ Не найдено активных подключений к 1С');
                return Command::FAILURE;
            }

            $stats = [
                'projects_processed' => 0,
                'projects_created' => 0,
                'projects_updated' => 0,
                'blocks_processed' => 0,
                'blocks_created' => 0,
                'blocks_updated' => 0,
                'properties_processed' => 0,
                'properties_created' => 0,
                'properties_updated' => 0,
                'errors' => 0,
            ];

            // Обрабатываем каждое подключение
            foreach ($connections as $connection) {
                $this->info("📡 Обработка проекта: {$connection->project_name} ({$connection->project_code})");
                
                $projectStats = $this->syncProjectData($connection, $isVerbose);
                
                // Суммируем статистику
                foreach ($projectStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
            }

            $duration = round(microtime(true) - $startTime, 2);
            
            $this->displayStats($stats, $duration);
            
            Log::info(__METHOD__ . ' - OneC projects sync completed', [
                'stats' => $stats,
                'duration_seconds' => $duration,
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("❌ Ошибка синхронизации: {$e->getMessage()}");
            
            Log::error(__METHOD__ . ' - OneC projects sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }

    private function getActiveConnections(?string $projectCode)
    {
        $query = OneCConnection::where('is_active', true);
        
        if ($projectCode) {
            $query->where('project_code', $projectCode);
        }

        return $query->get();
    }

    private function syncProjectData(OneCConnection $connection, bool $isVerbose): array
    {
        $stats = [
            'projects_processed' => 0,
            'projects_created' => 0,
            'projects_updated' => 0,
            'blocks_processed' => 0,
            'blocks_created' => 0,
            'blocks_updated' => 0,
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        try {
            // Проверяем подключение
            if (!$this->oneCClient->testConnection($connection->project_code)) {
                $this->error("❌ Не удалось подключиться к проекту {$connection->project_code}");
                $stats['errors']++;
                return $stats;
            }

            // Получаем проекты из 1С
            $projects = $this->oneCClient->getProjects($connection->project_code);
            
            if ($projects->isEmpty()) {
                $this->warn("⚠️  Нет проектов в {$connection->project_code}");
                return $stats;
            }

            $this->info("📦 Найдено {$projects->count()} проектов в {$connection->project_code}");

            // Обрабатываем каждый проект
            foreach ($projects as $projectData) {
                $projectStats = $this->syncSingleProject($connection, $projectData, $isVerbose);
                
                foreach ($projectStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
            }

            // Обновляем время последнего подключения
            $connection->updateLastConnection();

        } catch (\Exception $e) {
            $this->error("❌ Ошибка при обработке проекта {$connection->project_code}: {$e->getMessage()}");
            $stats['errors']++;
            
            Log::error(__METHOD__ . ' - Project sync error', [
                'project_code' => $connection->project_code,
                'error' => $e->getMessage(),
            ]);
        }

        return $stats;
    }

    private function syncSingleProject(OneCConnection $connection, array $projectData, bool $isVerbose): array
    {
        $stats = [
            'projects_processed' => 0,
            'projects_created' => 0,
            'projects_updated' => 0,
            'blocks_processed' => 0,
            'blocks_created' => 0,
            'blocks_updated' => 0,
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        DB::beginTransaction();

        try {
            // Создаем/обновляем проект
            $project = $this->syncProject($connection, $projectData, $isVerbose);
            
            if ($project) {
                $stats['projects_processed']++;
                if ($project->wasRecentlyCreated) {
                    $stats['projects_created']++;
                } else {
                    $stats['projects_updated']++;
                }

                // Синхронизируем блоки проекта (передаем external ID проекта из 1С)
                $externalProjectId = $projectData['id']; // ID из 1С - это external_id
                $blockStats = $this->syncProjectBlocks($connection, $externalProjectId, $project, $isVerbose);
                
                foreach ($blockStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
            }

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            $projectId = $projectData['id'] ?? 'unknown';
            $this->error("❌ Ошибка при синхронизации проекта {$projectId}: {$e->getMessage()}");
            $stats['errors']++;
        }

        return $stats;
    }

    private function syncProject(OneCConnection $connection, array $projectData, bool $isVerbose): ?Project
    {
        try {
            $externalProjectId = $projectData['id']; // ID из 1С - это external_id в нашей БД
            $externalId = $connection->project_code . '_' . $externalProjectId;
            
            // Ищем существующий проект по external_id
            $project = Project::where('external_id', $externalId)->first();
            
            // Рассчитываем общее количество квартир
            $apartmentsCount = ($projectData['sold'] ?? 0) + ($projectData['reserved'] ?? 0) + ($projectData['free'] ?? 0);
            
            $projectAttributes = [
                'external_id' => $externalId,
                'title' => $projectData['title'] ?? 'Проект без названия',
                'description' => null, // В базовом ответе /projects нет описания
                'status' => 'planning', // В базовом ответе /projects нет статуса, устанавливаем по умолчанию
                'address' => null, // В базовом ответе /projects нет адреса
                'apartments_count' => $apartmentsCount,
                'sold' => (int) ($projectData['sold'] ?? 0),
                'reserved' => (int) ($projectData['reserved'] ?? 0),
                'free' => (int) ($projectData['free'] ?? 0),
                'budget' => null, // В базовом ответе /projects нет бюджета
                'start_date' => null, // В базовом ответе /projects нет даты начала
                'completion_percentage' => 0, // В базовом ответе /projects нет процента завершения
                'last_sync_at' => now(),
            ];

            if ($project) {
                // Проверяем, нужно ли обновление
                $needsUpdate = $this->projectNeedsUpdate($project, $projectAttributes);
                
                if ($needsUpdate) {
                    $project->update($projectAttributes);
                    
                    if ($isVerbose) {
                        $this->info("   ✏️  Обновлен проект: {$projectAttributes['title']}");
                    }
                }
            } else {
                // Создаем новый проект
                $project = Project::create($projectAttributes);
                
                if ($isVerbose) {
                    $this->info("   ➕ Создан новый проект: {$projectAttributes['title']}");
                }
            }

            // Сохраняем логотип в медиа, если он есть
            if ($project && !empty($projectData['logo'])) {
                $this->syncProjectLogo($project, $projectData['logo'], $isVerbose);
            }

            return $project;

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to sync project', [
                //'project_data' => $projectData,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function syncProjectBlocks(OneCConnection $connection, string $projectId, Project $project, bool $isVerbose): array
    {
        $stats = [
            'blocks_processed' => 0,
            'blocks_created' => 0,
            'blocks_updated' => 0,
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        try {
            // Получаем детали проекта из 1С для получения списка блоков
            $projectDetails = $this->oneCClient->getProject($connection->project_code, $projectId);
            
            if (!$projectDetails || !isset($projectDetails['blocks'])) {
                if ($isVerbose) {
                    $this->warn("   ⚠️  Блоки не найдены для проекта {$projectId}");
                }
                return $stats;
            }

            $blocks = is_array($projectDetails['blocks']) ? $projectDetails['blocks'] : [];
            
            if ($isVerbose && !empty($blocks)) {
                $this->info("   📋 Найдено " . count($blocks) . " блоков");
            }

            // Обрабатываем каждый блок
            foreach ($blocks as $block) {
                // Если блок - это строка (external ID из 1С), создаем минимальный объект
                // Если блок - это массив, используем его напрямую
                if (is_array($block)) {
                    $blockData = $block;
                    $externalBlockId = $block['id']; // ID из 1С - это external_id в нашей БД
                } else {
                    $externalBlockId = (string)$block; // ID из 1С - это external_id в нашей БД
                    $blockData = ['id' => $externalBlockId];
                }
                
                $blockStats = $this->syncProjectBlockDirect($connection, $projectId, $blockData, $project, $isVerbose);
                
                foreach ($blockStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
            }

        } catch (\Exception $e) {
            $this->error("   ❌ Ошибка при получении блоков проекта {$projectId}: {$e->getMessage()}");
            $stats['errors']++;
        }

        return $stats;
    }

    private function syncProjectBlockDirect(OneCConnection $connection, string $projectId, array $blockData, Project $project, bool $isVerbose): array
    {
        $stats = [
            'blocks_processed' => 0,
            'blocks_created' => 0,
            'blocks_updated' => 0,
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        try {
            $externalBlockId = $blockData['id']; // ID из 1С - это external_id в нашей БД

            // Получаем полные данные блока из 1С по реальному API
            $fullBlockData = $this->oneCClient->getProjectBlock($connection->project_code, $projectId, $externalBlockId);

            // Создаем/обновляем блок, используя реальные ключи API
            $actualBlockData = is_array($fullBlockData) ? $fullBlockData : $blockData;
            $block = $this->syncBlock($connection, $actualBlockData, $project, $projectId, $isVerbose);
            
            if ($block) {
                $stats['blocks_processed']++;
                if ($block->wasRecentlyCreated) {
                    $stats['blocks_created']++;
                } else {
                    $stats['blocks_updated']++;
                }

                // Синхронизируем квартиры в блоке, избегая повторного запроса к 1С
                $propertyStats = $this->syncBlockProperties($connection, $projectId, $externalBlockId, $block, $isVerbose, $actualBlockData);
                
                foreach ($propertyStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
                
                if ($isVerbose) {
                    $this->info("     ✅ Блок {$externalBlockId} обработан");
                }
            }

        } catch (\Exception $e) {
            $this->error("Ошибка при синхронизации блока " . $e->getMessage(), ['block_data' => $blockData]);
            $stats['errors']++;
        }

        return $stats;
    }

    private function syncProjectBlock(OneCConnection $connection, string $projectId, string $externalBlockId, Project $project, bool $isVerbose): array
    {
        $stats = [
            'blocks_processed' => 0,
            'blocks_created' => 0,
            'blocks_updated' => 0,
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        try {
            // Получаем данные блока из 1С (используем external ID из 1С)
            $blockData = $this->oneCClient->getProjectBlock($connection->project_code, $projectId, $externalBlockId);
            
            if (!$blockData) {
                if ($isVerbose) {
                    $this->warn("     ⚠️  Не удалось получить данные блока {$externalBlockId}");
                }
                return $stats;
            }

            // Создаем/обновляем блок
            $block = $this->syncBlock($connection, $blockData, $project, $projectId, $isVerbose);
            
            if ($block) {
                $stats['blocks_processed']++;
                if ($block->wasRecentlyCreated) {
                    $stats['blocks_created']++;
                } else {
                    $stats['blocks_updated']++;
                }

                // Синхронизируем квартиры в блоке (передаем external ID из 1С)
                $propertyStats = $this->syncBlockProperties($connection, $projectId, $externalBlockId, $block, $isVerbose);
                
                foreach ($propertyStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
            }

        } catch (\Exception $e) {
            $this->error("     ❌ Ошибка при синхронизации блока {$externalBlockId}: {$e->getMessage()}");
            $stats['errors']++;
        }

        return $stats;
    }

    private function syncBlock(OneCConnection $connection, array $blockData, Project $project, string $projectId, bool $isVerbose): ?Block
    {
        try {
            $externalBlockId = $blockData['block'] ?? $blockData['id'];
            $externalId = $connection->project_code . '_' . $projectId . '_' . $externalBlockId;
            
            // Ищем существующий блок
            $block = Block::where('external_id', $externalId)->first();
            
            $totalApartments = (int) ($blockData['free'] ?? 0) + (int) ($blockData['reserved'] ?? 0) + (int) ($blockData['sold'] ?? 0);
            $blockAttributes = [
                'external_id' => $externalId,
                'project_id' => $project->id,
                'name' => 'Блок ' . (string) $externalBlockId,
                'identifier' => (string) $externalBlockId,
                'floors' => (int) ($blockData['float_count'] ?? 1),
                'apartments_per_floor' => 0,
                'total_apartments' => $totalApartments,
                'sold_apartments' => (int) ($blockData['sold'] ?? 0),
                'construction_status' => Block::STATUS_PLANNING,
                'last_sync_at' => now(),
            ];

            if ($block) {
                // Проверяем, нужно ли обновление
                $needsUpdate = $this->blockNeedsUpdate($block, $blockAttributes);
                
                if ($needsUpdate) {
                    $block->update($blockAttributes);
                    
                    if ($isVerbose) {
                        $this->info("     ✏️  Обновлен блок: {$blockAttributes['name']}");
                    }
                }
            } else {
                // Создаем новый блок
                $block = Block::create($blockAttributes);
                
                if ($isVerbose) {
                    $this->info("     ➕ Создан новый блок: {$blockAttributes['name']}");
                }
            }

            return $block;

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to sync block', [
                'block_data' => $blockData,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function syncBlockProperties(OneCConnection $connection, string $projectId, string $externalBlockId, Block $block, bool $isVerbose, ?array $blockDataPrefetched = null): array
    {
        $stats = [
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        try {
            // Получаем данные блока: используем уже полученные данные, чтобы избежать лишнего запроса
            $blockData = $blockDataPrefetched ?? $this->oneCClient->getProjectBlock($connection->project_code, $projectId, $externalBlockId);
            
            if (!$blockData) {
                if ($isVerbose) {
                    $this->info("     🏠 Квартиры не найдены в блоке {$externalBlockId}");
                }
                return $stats;
            }

            // Реальный формат ответа API: places.room[]
            $roomsSource = $blockData['places']['room'] ?? [];
            $placesTitle = $blockData['places']['title'] ?? [];
            $rooms = is_array($roomsSource) ? $roomsSource : [];
            
            if ($isVerbose && !empty($rooms)) {
                $this->info("     🏠 Найдено " . count($rooms) . " квартир в блоке {$externalBlockId}");
            }

            // Обрабатываем каждую квартиру
            foreach ($rooms as $room) {
                // Ожидаем массив с ключом id
                $externalRoomId = is_array($room) ? ($room['id'] ?? null) : null;
                if (!$externalRoomId) {
                    continue;
                }
                
                $propertyStats = $this->syncProperty($connection, $externalRoomId, $block, $isVerbose, $placesTitle, $room);
                
                foreach ($propertyStats as $key => $value) {
                    $stats[$key] = ($stats[$key] ?? 0) + $value;
                }
            }

        } catch (\Exception $e) {
            $this->error("Ошибка при синхронизации квартир в блоке {$externalBlockId}: {$e->getMessage()}");
            $stats['errors']++;
        }

        return $stats;
    }

    private function syncProperty(OneCConnection $connection, string $externalRoomId, Block $block, bool $isVerbose, array $placesTitle = [], ?array $roomDataPrefetched = null): array
    {
        $stats = [
            'properties_processed' => 0,
            'properties_created' => 0,
            'properties_updated' => 0,
            'errors' => 0,
        ];

        try {
            // Получаем данные квартиры: используем уже полученные данные, если доступны
            $roomData = $roomDataPrefetched ?? $this->oneCClient->getProperty($connection->project_code, $externalRoomId);
            
            if (!$roomData) {
                if ($isVerbose) {
                    $this->warn("Не удалось получить данные квартиры {$externalRoomId}");
                }
                return $stats;
            }

            // Создаем/обновляем квартиру
            $property = $this->syncSingleProperty($connection, $roomData, $block, $isVerbose, $placesTitle);
            
            if ($property) {
                $stats['properties_processed']++;
                if ($property->wasRecentlyCreated) {
                    $stats['properties_created']++;
                } else {
                    $stats['properties_updated']++;
                }
            }

        } catch (\Exception $e) {
            $this->error("Ошибка при синхронизации квартиры {$externalRoomId}: {$e->getMessage()}");
            $stats['errors']++;
        }

        return $stats;
    }

    private function syncSingleProperty(OneCConnection $connection, array $roomData, Block $block, bool $isVerbose, array $placesTitle = []): ?Property
    {
        try {
            $externalRoomId = $roomData['id']; // ID из 1С - это external_id в нашей БД
            $externalId = $connection->project_code . '_' . $externalRoomId;
            
            // Ищем существующую квартиру по external_id
            $property = Property::where('external_id', $externalId)->first();
            
            // Парсим places.title для извлечения площади и количества комнат по room.name
            $matchedPlace = $this->matchPlaceByRoomName($roomData['name'] ?? '', $placesTitle);
            $derivedArea = $matchedPlace['square'] ?? null;
            $derivedRooms = $matchedPlace['rooms_count'] ?? null;

            $propertyAttributes = [
                'external_id' => $externalId,
                'project_id' => $block->project_id,
                'block_id' => $block->id,
                'property_type' => $this->mapPropertyType($roomData['type'] ?? 'apartment'),
                'area' => (float) ($roomData['square'] ?? $roomData['area'] ?? $derivedArea ?? 0),
                'floor' => (int) ($roomData['float'] ?? $roomData['floor'] ?? 1),
                'price_per_sqm' => $this->calculatePricePerSqm($roomData),
                'status' => $this->mapPropertyAvailabilityToStatus($roomData),
                'last_sync_at' => now(),
            ];

            if ($property) {
                // Проверяем, нужно ли обновление
                $needsUpdate = $this->propertyNeedsUpdate($property, $propertyAttributes);
                
                if ($needsUpdate) {
                    $property->update($propertyAttributes);
                    
                    if ($isVerbose) {
                        $this->info("Обновлена квартира: {$externalRoomId}");
                    }
                }
            } else {
                // Добавляем обязательные поля для создания новой квартиры
                $propertyAttributes['propertyable_type'] = ApartmentDetail::OBJECT_TYPE;
                
                // Создаем связанную модель ApartmentDetail при создании property
                $apartmentDetail = ApartmentDetail::create([
                    'room_count' => 0,
                    'apartment_number' => $roomData['room_number'] ?? null,
                    'has_balcony' => false,
                ]);
                $propertyAttributes['propertyable_id'] = $apartmentDetail->id;
                
                // Создаем новую квартиру
                $property = Property::create($propertyAttributes);
                
                if ($isVerbose) {
                    $this->info("Создана новая квартира: {$externalRoomId}");
                }
            }

            // Если тип квартира — создаем/обновляем ApartmentDetail
            if ($property && $this->isApartmentType($property, $propertyAttributes)) {
                $this->syncApartmentDetail($property, $roomData['room_number'] ?? null, $derivedRooms);
            }

            return $property;

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to sync property', [
                'room_data' => $roomData,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function propertyNeedsUpdate(Property $property, array $newAttributes): bool
    {
        $fieldsToCheck = ['area', 'floor', 'price_per_sqm', 'status'];
        
        foreach ($fieldsToCheck as $field) {
            if ($property->$field != $newAttributes[$field]) {
                return true;
            }
        }
        
        return false;
    }

    private function calculatePricePerSqm(array $roomData): float
    {
        $price = (float) ($roomData['price'] ?? 0);
        $area = (float) ($roomData['area'] ?? $roomData['square'] ?? 1);
        
        if ($area <= 0) {
            return 0.0;
        }
        
        return round($price / $area, 2);
    }

    private function normalizeTitle(string $title): string
    {
        return preg_replace('/[\s,]+/u', '', mb_strtolower($title));
    }

    private function matchPlaceByRoomName(string $roomName, array $placesTitle): array
    {
        if (empty($roomName) || empty($placesTitle)) {
            return [];
        }
        $normalizedName = $this->normalizeTitle($roomName);
        foreach ($placesTitle as $place) {
            $candidate = $this->normalizeTitle((string)($place['title'] ?? ''));
            if ($candidate && str_contains($normalizedName, $candidate)) {
                return [
                    'square' => $place['square'] ?? null,
                    'rooms_count' => $place['rooms_count'] ?? null,
                ];
            }
        }
        return [];
    }

    private function syncApartmentDetail(Property $property, ?int $roomNumber, ?int $roomsCount): void
    {
        /** @var ApartmentDetail $detail */
        $detail = ApartmentDetail::query()->whereHas('property', function ($q) use ($property) {
            $q->where('id', $property->id);
        })->first();

        $payload = [];
        if ($roomNumber !== null) {
            $payload[ApartmentDetail::FIELD_APARTMENT_NUMBER] = (string)$roomNumber;
        }
        if ($roomsCount !== null) {
            $payload[ApartmentDetail::FIELD_ROOM_COUNT] = (int)$roomsCount;
        }
        if (empty($payload)) {
            return;
        }

        if ($detail) {
            $detail->update($payload);
            // Убедимся, что привязка корректна и сохранен алиас morphMap
            if ($property->propertyable_id !== $detail->id) {
                $property->propertyable()->associate($detail);
                $property->save();
            }
        } else {
            $detail = new ApartmentDetail($payload);
            $detail->save();
            // Привязываем через morph, чтобы в БД сохранился алиас из morphMap
            $property->propertyable()->associate($detail);
            $property->save();
        }
    }

    private function mapPropertyType(string $type): string
    {
        return match ($type) {
            'apartment' => 'apartment',
            'penthouse' => 'penthouse',
            'studio' => 'studio',
            default => 'apartment',
        };
    }

    private function isApartmentType(Property $property, array $propertyAttributes): bool
    {
        $current = $property->property_type instanceof \BackedEnum
            ? $property->property_type->value
            : (string) $property->property_type;
        $incoming = (string) ($propertyAttributes['property_type'] ?? 'apartment');
        return $current === 'apartment' || $incoming === 'apartment';
    }

    private function mapPropertyStatus(string $status): string
    {
        return match ($status) {
            'available' => 'available',
            'reserved' => 'reserved',
            'sold' => 'sold',
            default => 'available',
        };
    }

    private function mapPropertyAvailabilityToStatus(array $roomData): string
    {
        // В 1С бронь может отражаться в reserved/broned
        $isReserved = (bool)($roomData['reserved'] ?? false) || (bool)($roomData['broned'] ?? false);
        if ($isReserved) {
            return 'reserved';
        }
        // Если явно присутствует статус, маппим его
        if (isset($roomData['status'])) {
            return $this->mapPropertyStatus((string)$roomData['status']);
        }
        return 'available';
    }

    private function projectNeedsUpdate(Project $project, array $newAttributes): bool
    {
        $fieldsToCheck = ['title', 'apartments_count', 'sold', 'reserved', 'free'];
        
        foreach ($fieldsToCheck as $field) {
            if ($project->$field != $newAttributes[$field]) {
                return true;
            }
        }
        
        return false;
    }

    private function blockNeedsUpdate(Block $block, array $newAttributes): bool
    {
        $fieldsToCheck = ['name', 'identifier', 'floors', 'total_apartments', 'construction_status'];
        
        foreach ($fieldsToCheck as $field) {
            if ($block->$field != $newAttributes[$field]) {
                return true;
            }
        }
        
        return false;
    }

    private function mapProjectStatus(string $status): string
    {
        return match ($status) {
            'planning' => 'planning',
            'in_progress' => 'in_progress',
            'completed' => 'completed',
            'on_hold' => 'on_hold',
            default => 'planning',
        };
    }

    private function mapBlockStatus(string $status): string
    {
        return match ($status) {
            'foundation' => Block::STATUS_FOUNDATION,
            'walls', 'construction' => Block::STATUS_CONSTRUCTION,
            'roofing', 'finishing' => Block::STATUS_FINISHING,
            'completed' => Block::STATUS_COMPLETED,
            default => Block::STATUS_PLANNING,
        };
    }

    private function syncProjectLogo(Project $project, string $logoBase64, bool $isVerbose): void
    {
        try {
            // Удаляем старый логотип
            $project->clearMediaCollection(Project::MEDIA_COLLECTION_LOGO);
            
            // Очищаем base64 от переносов строк и пробелов
            $cleanBase64 = preg_replace('/\s+/', '', $logoBase64);
            
            // Добавляем data URL префикс
            $dataUrl = "data:image/png;base64,{$cleanBase64}";
            
            // Создаем уникальное имя файла
            $filename = "project_{$project->id}_logo_" . time() . ".png";
            
            // Добавляем файл в медиа коллекцию напрямую из base64
            $project
                ->addMediaFromBase64($dataUrl)
                ->usingName($filename)
                ->usingFileName($filename)
                ->toMediaCollection(Project::MEDIA_COLLECTION_LOGO);
            
            if ($isVerbose) {
                $this->info("   🖼️  Логотип обновлен для проекта: {$project->title} (сохранен как PNG)");
            }
            
        } catch (\Exception $e) {
            $this->error("   ❌ Ошибка при сохранении логотипа для проекта {$project->title}: {$e->getMessage()}");
            
            Log::error(__METHOD__ . ' - Failed to sync project logo', [
                'project_id' => $project->id,
                'logo_preview' => substr($cleanBase64 ?? $logoBase64, 0, 100) . '...', // Логируем только начало base64
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function displayStats(array $stats, float $duration): void
    {
        $this->info('');
        $this->info('📊 Статистика синхронизации:');
        $this->info("⏱️  Время выполнения: {$duration}с");
        $this->info('');
        
        $this->info('📦 Проекты:');
        $this->info("   • Обработано: {$stats['projects_processed']}");
        $this->info("   • Создано: {$stats['projects_created']}");
        $this->info("   • Обновлено: {$stats['projects_updated']}");
        
        $this->info('🏗️  Блоки:');
        $this->info("   • Обработано: {$stats['blocks_processed']}");
        $this->info("   • Создано: {$stats['blocks_created']}");
        $this->info("   • Обновлено: {$stats['blocks_updated']}");
        
        $this->info('🏠 Квартиры:');
        $this->info("   • Обработано: {$stats['properties_processed']}");
        $this->info("   • Создано: {$stats['properties_created']}");
        $this->info("   • Обновлено: {$stats['properties_updated']}");
        
        if ($stats['errors'] > 0) {
            $this->error("❌ Ошибки: {$stats['errors']}");
        } else {
            $this->info('✅ Ошибок нет');
        }
    }
}
