<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Construction\Enums\PropertyStatus;
use App\Domain\Construction\Enums\PropertyType;
use App\Domain\Construction\Models\Block;
use App\Domain\Construction\Models\Property;
use App\Domain\Construction\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Construction\Models\Property>
 */
class PropertyFactory extends Factory
{
    protected $model = Property::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $propertyTypes = [
            PropertyType::APARTMENT,
            PropertyType::COMMERCIAL,
            PropertyType::PARKING,
            PropertyType::STORAGE,
            PropertyType::PENTHOUSE,
        ];

        $statuses = [
            PropertyStatus::AVAILABLE,
            PropertyStatus::RESERVED,
            PropertyStatus::SOLD,
        ];

        $propertyType = $this->faker->randomElement($propertyTypes);
        $area = $this->getAreaByType($propertyType);
        $pricePerSqm = $this->getPricePerSqmByType($propertyType);

        return [
            Property::FIELD_EXTERNAL_ID => 'PROP_' . $this->faker->unique()->numerify('####'),
            Property::FIELD_PROJECT_ID => Project::factory(),
            Property::FIELD_PROPERTY_TYPE => $propertyType,
            Property::FIELD_BLOCK_ID => Block::factory(),
            Property::FIELD_AREA => $area,
            Property::FIELD_FLOOR => $this->getFloorByType($propertyType),
            Property::FIELD_PRICE_PER_SQM => $pricePerSqm,
            Property::FIELD_STATUS => $this->faker->randomElement($statuses),
            Property::FIELD_PROPERTYABLE_ID => 1,
            Property::FIELD_PROPERTYABLE_TYPE => 'App\\Domain\\Construction\\Models\\Apartment',
        ];
    }

    /**
     * Get area based on property type.
     */
    private function getAreaByType(PropertyType $type): float
    {
        return match ($type) {
            PropertyType::APARTMENT => $this->faker->randomFloat(2, 30, 120),
            PropertyType::PENTHOUSE => $this->faker->randomFloat(2, 150, 300),
            PropertyType::COMMERCIAL => $this->faker->randomFloat(2, 50, 500),
            PropertyType::PARKING => $this->faker->randomFloat(2, 12, 18),
            PropertyType::STORAGE => $this->faker->randomFloat(2, 3, 15),
        };
    }

    /**
     * Get price per square meter based on property type.
     */
    private function getPricePerSqmByType(PropertyType $type): float
    {
        return match ($type) {
            PropertyType::APARTMENT => $this->faker->randomFloat(2, 80000, 200000),
            PropertyType::PENTHOUSE => $this->faker->randomFloat(2, 200000, 400000),
            PropertyType::COMMERCIAL => $this->faker->randomFloat(2, 100000, 300000),
            PropertyType::PARKING => $this->faker->randomFloat(2, 200000, 500000),
            PropertyType::STORAGE => $this->faker->randomFloat(2, 100000, 200000),
        };
    }

    /**
     * Get floor based on property type.
     */
    private function getFloorByType(PropertyType $type): ?int
    {
        return match ($type) {
            PropertyType::APARTMENT, PropertyType::PENTHOUSE => $this->faker->numberBetween(1, 25),
            PropertyType::COMMERCIAL => $this->faker->numberBetween(1, 5),
            PropertyType::PARKING => $this->faker->numberBetween(-3, 0), // Underground floors
            PropertyType::STORAGE => $this->faker->numberBetween(-2, 2),
        };
    }

    /**
     * Indicate that the property is an apartment.
     */
    public function apartment(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_PROPERTY_TYPE => PropertyType::APARTMENT,
            Property::FIELD_AREA => $this->faker->randomFloat(2, 30, 120),
            Property::FIELD_PRICE_PER_SQM => $this->faker->randomFloat(2, 80000, 200000),
            Property::FIELD_FLOOR => $this->faker->numberBetween(1, 25),
            Property::FIELD_PROPERTYABLE_TYPE => 'App\\Domain\\Construction\\Models\\Apartment',
        ]);
    }

    /**
     * Indicate that the property is a penthouse.
     */
    public function penthouse(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_PROPERTY_TYPE => PropertyType::PENTHOUSE,
            Property::FIELD_AREA => $this->faker->randomFloat(2, 150, 300),
            Property::FIELD_PRICE_PER_SQM => $this->faker->randomFloat(2, 200000, 400000),
            Property::FIELD_FLOOR => $this->faker->numberBetween(20, 25),
            Property::FIELD_PROPERTYABLE_TYPE => 'App\\Domain\\Construction\\Models\\Penthouse',
        ]);
    }

    /**
     * Indicate that the property is commercial.
     */
    public function commercial(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_PROPERTY_TYPE => PropertyType::COMMERCIAL,
            Property::FIELD_AREA => $this->faker->randomFloat(2, 50, 500),
            Property::FIELD_PRICE_PER_SQM => $this->faker->randomFloat(2, 100000, 300000),
            Property::FIELD_FLOOR => $this->faker->numberBetween(1, 5),
            Property::FIELD_PROPERTYABLE_TYPE => 'App\\Domain\\Construction\\Models\\Commercial',
        ]);
    }

    /**
     * Indicate that the property is a parking space.
     */
    public function parking(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_PROPERTY_TYPE => PropertyType::PARKING,
            Property::FIELD_AREA => $this->faker->randomFloat(2, 12, 18),
            Property::FIELD_PRICE_PER_SQM => $this->faker->randomFloat(2, 200000, 500000),
            Property::FIELD_FLOOR => $this->faker->numberBetween(-3, 0),
            Property::FIELD_PROPERTYABLE_TYPE => 'App\\Domain\\Construction\\Models\\Parking',
        ]);
    }

    /**
     * Indicate that the property is available.
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_STATUS => PropertyStatus::AVAILABLE,
        ]);
    }

    /**
     * Indicate that the property is reserved.
     */
    public function reserved(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_STATUS => PropertyStatus::RESERVED,
        ]);
    }

    /**
     * Indicate that the property is sold.
     */
    public function sold(): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_STATUS => PropertyStatus::SOLD,
        ]);
    }

    /**
     * Create properties for a specific block.
     */
    public function forBlock(Block $block): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_PROJECT_ID => $block->project_id,
            Property::FIELD_BLOCK_ID => $block->id,
        ]);
    }

    /**
     * Create properties for a specific project.
     */
    public function forProject(Project $project): static
    {
        return $this->state(fn (array $attributes) => [
            Property::FIELD_PROJECT_ID => $project->id,
        ]);
    }
}
