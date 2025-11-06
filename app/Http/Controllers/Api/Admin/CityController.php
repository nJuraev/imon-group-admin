<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Shared\Models\City;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class CityController extends Controller
{
    /**
     * Получает список городов для выбора
     */
    public function index(): JsonResponse
    {
        try {
            $cities = City::where(City::FIELD_IS_ACTIVE, true)
                ->orderBy(City::FIELD_SORT_ORDER)
                ->orderBy(City::FIELD_NAME)
                ->get([
                    City::FIELD_ID,
                    City::FIELD_NAME,
                    City::FIELD_REGION,
                ]);

            return response()->json([
                'cities' => $cities->map(fn(City $city) => [
                    'value' => $city->id,
                    'title' => $city->name,
                ]),
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting cities list', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'error' => 'Произошла ошибка при получении списка городов',
                'message' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }
}

