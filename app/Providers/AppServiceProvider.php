<?php

namespace App\Providers;

use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Models\Property;
use App\Domain\News\Models\News;
use App\Domain\User\Interfaces\AbilityServiceInterface;
use App\Domain\User\Services\AbilityService;
use App\Domain\Integration\OneC\Interfaces\OneCProjectClientInterface;
use App\Domain\Integration\OneC\Client\OneCProjectClient;
use App\Domain\Integration\OneC\Client\MockedOneCProjectClient;
use App\Domain\Construction\Models\ApartmentDetail;
use App\Domain\Construction\Models\ParkingDetail;
use App\Domain\Construction\Models\PenthouseDetail;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Domain User Services
        $this->app->bind(
            abstract: AbilityServiceInterface::class,
            concrete: AbilityService::class
        );

        // Domain Integration OneC Services
        $this->app->bind(
            abstract: OneCProjectClientInterface::class,
            concrete: function () {
                return app()->environment('local')
                    ? new MockedOneCProjectClient()
                    : new OneCProjectClient();
            }
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            ApartmentDetail::OBJECT_TYPE => ApartmentDetail::class,
            ParkingDetail::OBJECT_TYPE => ParkingDetail::class,
            PenthouseDetail::OBJECT_TYPE => PenthouseDetail::class,
            Project::OBJECT_TYPE => Project::class,
            Property::OBJECT_TYPE => Property::class,
            News::OBJECT_TYPE => News::class,
        ]);
    }
}
