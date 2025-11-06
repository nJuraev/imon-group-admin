<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Construction\Enums\ProjectStatus;
use App\Domain\Construction\Models\Block;
use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Property;
use App\Domain\Shared\Models\City;
use App\Domain\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->createTestProject();
        });
    }

    /**
     * Create test project with blocks and properties.
     */
    private function createTestProject(): void
    {
        $khudjand = City::where('name', 'Худжанд')->first();

        if (!$khudjand ) {
            $this->command->error('Required city or user not found. Please run the seeder again.');
            return;
        }

        // Create main test project
        $project = Project::create([
            'title' => 'ЖК "Солнечный квартал"',
            'description' => 'Современный жилой комплекс в экологически чистом районе Москвы. Комплекс включает в себя 3 корпуса с квартирами различных планировок, подземный паркинг, детские площадки и зоны отдыха.',
            'city_id' => $khudjand->id,
            'status' => ProjectStatus::IN_PROGRESS,
            'address' => 'ул. Солнечная, д. 15, Худжанд',
            'apartments_count' => 120,
            'price_from' => 120000.00,
            'delivery_quarter' => 'Q3 2025',
            'class_type' => Project::CLASS_COMFORT,
            'building_type' => Project::BUILDING_TYPE_MONOLITH,
            'ceiling_height' => 3.0,
            'budget' => 500000000.00,
            'start_date' => '2023-06-01',
            'planned_end_date' => '2025-09-30',
            'completion_percentage' => 65,
            'location_coordinates' => [
                'lat' => 55.7558,
                'lng' => 37.6176,
            ],
        ]);

        $this->command->info("Created project: {$project->title}");

        // Create blocks for the project
        $blocks = [
            [
                'name' => 'Корпус А',
                'identifier' => 'BLK-A',
                'floors' => 20,
                'apartments_per_floor' => 4,
                'total_apartments' => 80,
                'sold_apartments' => 45,
                'construction_status' => Block::STATUS_FINISHING,
                'amenities' => ['elevator', 'parking', 'concierge', 'gym', 'playground'],
                'description' => 'Основной корпус комплекса с квартирами от 1 до 3 комнат',
                'ceiling_height' => 3.0,
                'has_elevator' => true,
                'has_parking' => true,
            ],
            [
                'name' => 'Корпус Б',
                'identifier' => 'BLK-B',
                'floors' => 15,
                'apartments_per_floor' => 3,
                'total_apartments' => 45,
                'sold_apartments' => 20,
                'construction_status' => Block::STATUS_CONSTRUCTION,
                'amenities' => ['elevator', 'parking', 'garden', 'security'],
                'description' => 'Корпус с улучшенными планировками и панорамными окнами',
                'ceiling_height' => 3.2,
                'has_elevator' => true,
                'has_parking' => true,
            ],
            [
                'name' => 'Корпус В',
                'identifier' => 'BLK-C',
                'floors' => 12,
                'apartments_per_floor' => 2,
                'total_apartments' => 24,
                'sold_apartments' => 8,
                'construction_status' => Block::STATUS_FOUNDATION,
                'amenities' => ['elevator', 'parking', 'balcony'],
                'description' => 'Элитный корпус с пентхаусами и дуплексами',
                'ceiling_height' => 3.5,
                'has_elevator' => true,
                'has_parking' => true,
            ],
        ];

        $createdBlocks = [];
        foreach ($blocks as $blockData) {
            $block = Block::create(array_merge($blockData, [
                'project_id' => $project->id,
                'external_id' => 'BLK_' . uniqid(),
            ]));
            $createdBlocks[] = $block;
            $this->command->info("Created block: {$block->name}");
        }

        // Create properties for each block
        $this->createPropertiesForBlocks($createdBlocks);

        $this->command->info('Test data created successfully!');
        $this->command->info("Project: {$project->title}");
        $this->command->info("Blocks: " . count($createdBlocks));
        $this->command->info("Total properties: " . Property::where('project_id', $project->id)->count());
    }

    /**
     * Create properties for blocks.
     */
    private function createPropertiesForBlocks(array $blocks): void
    {
        foreach ($blocks as $block) {
            $this->createPropertiesForBlock($block);
        }
    }

    /**
     * Create properties for a specific block.
     */
    private function createPropertiesForBlock(Block $block): void
    {
        $properties = [];

        // Create apartments
        for ($floor = 1; $floor <= $block->floors; $floor++) {
            for ($apt = 1; $apt <= $block->apartments_per_floor; $apt++) {
                $roomCount = $this->getRoomCountByFloor($floor, $block->floors);
                $area = $this->getAreaByRoomCount($roomCount);
                $pricePerSqm = $this->getPricePerSqmByFloor($floor, $block->floors);

                $properties[] = [
                    'external_id' => 'PROP_' . uniqid(),
                    'project_id' => $block->project_id,
                    'property_type' => 'apartment',
                    'block_id' => $block->id,
                    'area' => $area,
                    'floor' => $floor,
                    'price_per_sqm' => $pricePerSqm,
                    'status' => $this->getRandomStatus($block->sold_apartments, $block->total_apartments),
                    'propertyable_id' => 1,
                    'propertyable_type' => 'App\\Domain\\Construction\\Models\\Apartment',
                ];
            }
        }

        // Create some parking spaces
        for ($i = 1; $i <= 10; $i++) {
            $properties[] = [
                'external_id' => 'PARK_' . uniqid(),
                'project_id' => $block->project_id,
                'property_type' => 'parking',
                'block_id' => $block->id,
                'area' => 15.0,
                'floor' => -1,
                'price_per_sqm' => 300000.00,
                'status' => $this->getRandomStatus(3, 10),
                'propertyable_id' => 1,
                'propertyable_type' => 'App\\Domain\\Construction\\Models\\Parking',
            ];
        }

        // Create some storage rooms
        for ($i = 1; $i <= 5; $i++) {
            $properties[] = [
                'external_id' => 'STOR_' . uniqid(),
                'project_id' => $block->project_id,
                'property_type' => 'storage',
                'block_id' => $block->id,
                'area' => 8.0,
                'floor' => -1,
                'price_per_sqm' => 150000.00,
                'status' => $this->getRandomStatus(1, 5),
                'propertyable_id' => 1,
                'propertyable_type' => 'App\\Domain\\Construction\\Models\\Storage',
            ];
        }

        // Insert properties in batches
        foreach (array_chunk($properties, 50) as $chunk) {
            Property::insert($chunk);
        }

        $this->command->info("Created " . count($properties) . " properties for block: {$block->name}");
    }

    /**
     * Get room count based on floor.
     */
    private function getRoomCountByFloor(int $floor, int $totalFloors): int
    {
        if ($floor <= 3) {
            return 1; // Studios and 1-room apartments on lower floors
        } elseif ($floor <= 10) {
            return rand(1, 2); // 1-2 room apartments
        } elseif ($floor <= $totalFloors - 2) {
            return rand(2, 3); // 2-3 room apartments
        } else {
            return rand(3, 4); // 3-4 room apartments on upper floors
        }
    }

    /**
     * Get area based on room count.
     */
    private function getAreaByRoomCount(int $roomCount): float
    {
        return match ($roomCount) {
            1 => rand(30, 45),
            2 => rand(50, 70),
            3 => rand(75, 95),
            4 => rand(100, 120),
            default => rand(30, 45),
        };
    }

    /**
     * Get price per square meter based on floor.
     */
    private function getPricePerSqmByFloor(int $floor, int $totalFloors): float
    {
        $basePrice = 120000;
        $floorMultiplier = 1 + (($floor - 1) * 0.02); // 2% increase per floor
        $maxFloorBonus = 1 + (($totalFloors - 1) * 0.01); // Additional bonus for higher floors
        
        return round($basePrice * $floorMultiplier * $maxFloorBonus, 2);
    }

    /**
     * Get random status based on sold apartments ratio.
     */
    private function getRandomStatus(int $soldCount, int $totalCount): string
    {
        $soldRatio = $soldCount / $totalCount;
        $random = rand(1, 100) / 100;

        if ($random <= $soldRatio) {
            return 'sold';
        } elseif ($random <= $soldRatio + 0.1) { // 10% chance for reserved
            return 'reserved';
        } else {
            return 'available';
        }
    }
}
