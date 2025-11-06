<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Construction\Enums\ProjectStatus;
use App\Domain\Construction\Models\Project;
use App\Domain\Shared\Models\City;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Construction\Models\Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $classTypes = [
            Project::CLASS_ECONOMY,
            Project::CLASS_COMFORT,
            Project::CLASS_COMFORT_PLUS,
            Project::CLASS_BUSINESS,
            Project::CLASS_PREMIUM,
        ];

        $buildingTypes = [
            Project::BUILDING_TYPE_PANEL,
            Project::BUILDING_TYPE_BRICK,
            Project::BUILDING_TYPE_MONOLITH,
            Project::BUILDING_TYPE_FRAME,
        ];

        $statuses = [
            ProjectStatus::PLANNING,
            ProjectStatus::IN_PROGRESS,
            ProjectStatus::COMPLETED,
        ];

        $startDate = $this->faker->dateTimeBetween('-2 years', 'now');
        $plannedEndDate = $this->faker->dateTimeBetween($startDate, '+2 years');

        return [
            Project::FIELD_TITLE => $this->faker->company . ' ' . $this->faker->randomElement(['ЖК', 'Квартал', 'Парк', 'Град']),
            Project::FIELD_DESCRIPTION => $this->faker->paragraphs(3, true),
            Project::FIELD_CITY_ID => City::factory(),
            Project::FIELD_STATUS => $this->faker->randomElement($statuses),
            Project::FIELD_ADDRESS => $this->faker->address,
            Project::FIELD_APARTMENTS_COUNT => $this->faker->numberBetween(50, 500),
            Project::FIELD_PRICE_FROM => $this->faker->randomFloat(2, 50000, 200000),
            Project::FIELD_DELIVERY_QUARTER => $this->faker->randomElement(['Q1', 'Q2', 'Q3', 'Q4']) . ' ' . $this->faker->year('+2 years'),
            Project::FIELD_CLASS_TYPE => $this->faker->randomElement($classTypes),
            Project::FIELD_BUILDING_TYPE => $this->faker->randomElement($buildingTypes),
            Project::FIELD_CEILING_HEIGHT => $this->faker->randomFloat(1, 2.5, 3.5),
            Project::FIELD_BUDGET => $this->faker->randomFloat(2, 100000000, 1000000000),
            Project::FIELD_START_DATE => $startDate,
            Project::FIELD_PLANNED_END_DATE => $plannedEndDate,
            Project::FIELD_COMPLETION_PERCENTAGE => $this->faker->numberBetween(0, 100),
            Project::FIELD_LOCATION_COORDINATES => [
                'lat' => $this->faker->latitude(55.5, 56.0),
                'lng' => $this->faker->longitude(37.0, 38.0),
            ],
        ];
    }

    /**
     * Indicate that the project is in planning status.
     */
    public function planning(): static
    {
        return $this->state(fn (array $attributes) => [
            Project::FIELD_STATUS => ProjectStatus::PLANNING,
            Project::FIELD_COMPLETION_PERCENTAGE => 0,
            Project::FIELD_ACTUAL_END_DATE => null,
        ]);
    }

    /**
     * Indicate that the project is in construction.
     */
    public function inConstruction(): static
    {
        return $this->state(fn (array $attributes) => [
            Project::FIELD_STATUS => ProjectStatus::IN_PROGRESS,
            Project::FIELD_COMPLETION_PERCENTAGE => $this->faker->numberBetween(10, 80),
            Project::FIELD_ACTUAL_END_DATE => null,
        ]);
    }

    /**
     * Indicate that the project is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            Project::FIELD_STATUS => ProjectStatus::COMPLETED,
            Project::FIELD_COMPLETION_PERCENTAGE => 100,
            Project::FIELD_ACTUAL_END_DATE => $this->faker->dateTimeBetween('-1 year', 'now'),
        ]);
    }

    /**
     * Indicate that the project is luxury class.
     */
    public function luxury(): static
    {
        return $this->state(fn (array $attributes) => [
            Project::FIELD_CLASS_TYPE => $this->faker->randomElement([
                Project::CLASS_BUSINESS,
                Project::CLASS_PREMIUM,
            ]),
            Project::FIELD_PRICE_FROM => $this->faker->randomFloat(2, 150000, 300000),
            Project::FIELD_CEILING_HEIGHT => $this->faker->randomFloat(1, 3.0, 3.5),
        ]);
    }
}
