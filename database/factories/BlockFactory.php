<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Construction\Models\Block;
use App\Domain\Construction\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Construction\Models\Block>
 */
class BlockFactory extends Factory
{
    protected $model = Block::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = [
            Block::STATUS_PLANNING,
            Block::STATUS_FOUNDATION,
            Block::STATUS_CONSTRUCTION,
            Block::STATUS_FINISHING,
            Block::STATUS_COMPLETED,
            Block::STATUS_DELIVERED,
        ];

        $floors = $this->faker->numberBetween(5, 25);
        $apartmentsPerFloor = $this->faker->numberBetween(2, 8);
        $totalApartments = $floors * $apartmentsPerFloor;
        $soldApartments = $this->faker->numberBetween(0, $totalApartments);

        $amenities = $this->faker->randomElements([
            'elevator',
            'parking',
            'concierge',
            'gym',
            'playground',
            'garden',
            'security',
            'cctv',
            'intercom',
            'balcony',
        ], $this->faker->numberBetween(2, 6));

        return [
            Block::FIELD_EXTERNAL_ID => 'BLK_' . $this->faker->unique()->numerify('####'),
            Block::FIELD_PROJECT_ID => Project::factory(),
            Block::FIELD_NAME => 'Корпус ' . $this->faker->randomLetter() . $this->faker->numberBetween(1, 10),
            Block::FIELD_IDENTIFIER => 'BLK-' . $this->faker->unique()->numerify('###'),
            Block::FIELD_FLOORS => $floors,
            Block::FIELD_APARTMENTS_PER_FLOOR => $apartmentsPerFloor,
            Block::FIELD_TOTAL_APARTMENTS => $totalApartments,
            Block::FIELD_SOLD_APARTMENTS => $soldApartments,
            Block::FIELD_CONSTRUCTION_STATUS => $this->faker->randomElement($statuses),
            Block::FIELD_AMENITIES => $amenities,
            Block::FIELD_DESCRIPTION => $this->faker->optional()->paragraph(),
            Block::FIELD_CEILING_HEIGHT => $this->faker->randomFloat(1, 2.5, 3.5),
            Block::FIELD_HAS_ELEVATOR => $this->faker->boolean(80),
            Block::FIELD_HAS_PARKING => $this->faker->boolean(70),
        ];
    }

    /**
     * Indicate that the block is in planning status.
     */
    public function planning(): static
    {
        return $this->state(fn (array $attributes) => [
            Block::FIELD_CONSTRUCTION_STATUS => Block::STATUS_PLANNING,
            Block::FIELD_SOLD_APARTMENTS => 0,
        ]);
    }

    /**
     * Indicate that the block is in construction.
     */
    public function inConstruction(): static
    {
        return $this->state(fn (array $attributes) => [
            Block::FIELD_CONSTRUCTION_STATUS => $this->faker->randomElement([
                Block::STATUS_FOUNDATION,
                Block::STATUS_CONSTRUCTION,
                Block::STATUS_FINISHING,
            ]),
        ]);
    }

    /**
     * Indicate that the block is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            Block::FIELD_CONSTRUCTION_STATUS => Block::STATUS_COMPLETED,
        ]);
    }

    /**
     * Indicate that the block is delivered.
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            Block::FIELD_CONSTRUCTION_STATUS => Block::STATUS_DELIVERED,
        ]);
    }

    /**
     * Create a block with high sales.
     */
    public function highSales(): static
    {
        return $this->state(function (array $attributes) {
            $totalApartments = $attributes[Block::FIELD_TOTAL_APARTMENTS] ?? 20;
            $soldApartments = $this->faker->numberBetween(
                (int) ($totalApartments * 0.7),
                $totalApartments
            );

            return [
                Block::FIELD_SOLD_APARTMENTS => $soldApartments,
            ];
        });
    }

    /**
     * Create a block with low sales.
     */
    public function lowSales(): static
    {
        return $this->state(function (array $attributes) {
            $totalApartments = $attributes[Block::FIELD_TOTAL_APARTMENTS] ?? 20;
            $soldApartments = $this->faker->numberBetween(0, (int) ($totalApartments * 0.3));

            return [
                Block::FIELD_SOLD_APARTMENTS => $soldApartments,
            ];
        });
    }
}
