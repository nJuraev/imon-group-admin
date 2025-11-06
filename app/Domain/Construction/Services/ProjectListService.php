<?php

declare(strict_types=1);

namespace App\Domain\Construction\Services;

use App\Domain\Construction\Models\Project;
use App\Domain\Construction\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class ProjectListService
{
    /**
     * Получает список проектов с фильтрацией, поиском и пагинацией
     */
    public function getProjectsList(Request $request): array
    {
        try {
            $query = $this->buildQuery($request);
            
            // Применяем пагинацию
            $itemsPerPage = $this->getItemsPerPage($request);
            $page = (int) ($request->get('page', 1));
            
            $projects = $query->paginate($itemsPerPage, ['*'], 'page', $page);
            
            // Форматируем данные для фронтенда
            $formattedProjects = $this->formatProjectsForFrontend($projects->items());
            
            return [
                'projects' => $formattedProjects,
                'totalProjects' => $projects->total(),
                'currentPage' => $projects->currentPage(),
                'lastPage' => $projects->lastPage(),
                'perPage' => $projects->perPage(),
                'from' => $projects->firstItem(),
                'to' => $projects->lastItem(),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting projects list', [
                'error' => $e->getMessage(),
                'request_params' => $request->all(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Получает статистику проектов для виджетов
     */
    public function getProjectsStatistics(): array
    {
        try {
            $totalProjects = Project::count();
            
            $statisticsByStatus = Project::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            return [
                'total' => $totalProjects,
                'in_progress' => $statisticsByStatus[ProjectStatus::IN_PROGRESS->value]->count ?? 0,
                'completed' => $statisticsByStatus[ProjectStatus::COMPLETED->value]->count ?? 0,
                'planning' => $statisticsByStatus[ProjectStatus::PLANNING->value]->count ?? 0,
                'paused' => $statisticsByStatus[ProjectStatus::ON_HOLD->value]->count ?? 0,
                'cancelled' => $statisticsByStatus[ProjectStatus::CANCELLED->value]->count ?? 0,
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting projects statistics', [
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Строит запрос с фильтрами и поиском
     */
    private function buildQuery(Request $request): Builder
    {
        $query = Project::query()
            ->with(['city'])
            ->select([
                'id',
                'title', 
                'description',
                'city_id',
                'status',
                'budget',
                'delivery_quarter',
                'created_at',
                'updated_at'
            ]);

        // Поиск
        $searchQuery = $request->get('q');
        if (!empty($searchQuery)) {
            $query->where(function (Builder $q) use ($searchQuery) {
                $q->where('title', 'ILIKE', "%{$searchQuery}%")
                  ->orWhere('description', 'ILIKE', "%{$searchQuery}%")
                  ->orWhere('address', 'ILIKE', "%{$searchQuery}%");
            });
        }

        // Фильтр по статусу
        $status = $request->get('status');
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Фильтр по кварталу сдачи
        $quarter = $request->get('quarter');
        if (!empty($quarter)) {
            $query->where('delivery_quarter', $quarter);
        }

        // Сортировка
        $sortBy = $request->get('sortBy', 'created_at');
        $orderBy = $request->get('orderBy', 'desc');
        
        if (in_array($sortBy, ['id', 'title', 'status', 'budget', 'created_at'], true)) {
            $query->orderBy($sortBy, $orderBy === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query;
    }

    /**
     * Форматирует проекты для фронтенда
     */
    private function formatProjectsForFrontend(array $projects): array
    {
        return collect($projects)->map(function (Project $project) {
            // Вычисляем количество квартир по статусам
            $sold = $project->properties()->where('status', 'sold')->count();
            $reserved = $project->properties()->where('status', 'reserved')->count();
            $free = $project->properties()->where('status', 'available')->count();
            $total = $sold + $reserved + $free;
            
            return [
                'id' => $project->id,
                'name' => $project->title,
                'description' => $project->description,
                'status' => $this->getStatusLabel($project->status),
                'sold' => $sold,
                'reserved' => $reserved,
                'free' => $free,
                'total_apartments' => $total,
                'city' => $project->city?->name,
                'deliveryQuarter' => $project->delivery_quarter,
                'budget' => $this->formatBudget($project->budget),
                'created_at' => $project->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $project->updated_at?->format('Y-m-d H:i:s'),
            ];
        })->toArray();
    }

    /**
     * Получает локализованную метку статуса
     */
    private function getStatusLabel(ProjectStatus $status): string
    {
        return match ($status) {
            ProjectStatus::PLANNING => 'Планирование',
            ProjectStatus::IN_PROGRESS => 'В работе',
            ProjectStatus::COMPLETED => 'Завершен',
            ProjectStatus::ON_HOLD => 'Приостановлен',
            ProjectStatus::CANCELLED => 'Отменен',
        };
    }

    /**
     * Форматирует бюджет для отображения
     */
    private function formatBudget(string|float|null $budget): ?string
    {
        if ($budget === null || $budget === '') {
            return null;
        }

        // Преобразуем строку в float для вычислений
        $budgetValue = is_string($budget) ? (float) $budget : $budget;

        return number_format($budgetValue, 0, ',', ' ') . ' сомони';
    }

    /**
     * Получает количество элементов на странице
     */
    private function getItemsPerPage(Request $request): int
    {
        $itemsPerPage = (int) $request->get('itemsPerPage', 10);
        
        // Ограничиваем максимальное количество элементов
        if ($itemsPerPage === -1) {
            return 1000; // Максимум для "показать все"
        }

        return in_array($itemsPerPage, [10, 25, 50, 100], true) ? $itemsPerPage : 10;
    }


    /**
     * Получает данные одного проекта по ID
     */
    public function getProjectById(int $id): ?array
    {
        try {
            $project = Project::with(['city'])->find($id);
            
            if (!$project) {
                return null;
            }

            // Вычисляем количество квартир по статусам
            $sold = $project->sold ?? $project->properties()->where('status', 'sold')->count();
            $reserved = $project->reserved ?? $project->properties()->where('status', 'reserved')->count();
            $free = $project->free ?? $project->properties()->where('status', 'available')->count();
            $total = $sold + $reserved + $free;

            // Получаем логотип проекта
            $logo = $project->getFirstMediaUrl(Project::MEDIA_COLLECTION_LOGO);

            return [
                'id' => $project->id,
                'name' => $project->title,
                'externalId' => $project->external_id,
                'description' => $project->description,
                'address' => $project->address,
                'status' => $this->getStatusLabel($project->status),
                'sold' => $sold,
                'reserved' => $reserved,
                'free' => $free,
                'total_apartments' => $total,
                'city_id' => $project->city_id,
                'city' => $project->city?->name,
                'deliveryQuarter' => $project->delivery_quarter,
                'budget' => $project->budget,
                'price_from' => $project->price_from,
                'class_type' => $project->class_type,
                'building_type' => $project->building_type,
                'ceiling_height' => $project->ceiling_height,
                'apartments_count' => $project->apartments_count,
                'start_date' => $project->start_date?->format('Y-m-d'),
                'planned_end_date' => $project->planned_end_date?->format('Y-m-d'),
                'lat' => $project->location_coordinates['lat'] ?? null,
                'lng' => $project->location_coordinates['lng'] ?? null,
                'logo' => $logo ?: null,
                'syncedAt' => $project->last_sync_at?->format('Y-m-d H:i:s'),
                'created_at' => $project->created_at?->format('Y-m-d H:i:s'),
                'updated_at' => $project->updated_at?->format('Y-m-d H:i:s'),
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting project by ID', [
                'project_id' => $id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Обновляет данные проекта
     */
    public function updateProject(int $id, array $validatedData): array
    {
        try {
            $project = Project::find($id);
            
            if (!$project) {
                return [
                    'success' => false,
                    'message' => 'Проект не найден',
                ];
            }

            // Обновляем данные проекта
            $updateData = [];

            // Обновляем только те поля, которые пришли в запросе
            if (array_key_exists('description', $validatedData)) {
                $updateData[Project::FIELD_DESCRIPTION] = $validatedData['description'];
            }

            if (array_key_exists('address', $validatedData)) {
                $updateData[Project::FIELD_ADDRESS] = $validatedData['address'];
            }

            if (array_key_exists('delivery_quarter', $validatedData)) {
                $updateData[Project::FIELD_DELIVERY_QUARTER] = $validatedData['delivery_quarter'];
            }

            if (array_key_exists('price_from', $validatedData)) {
                $updateData[Project::FIELD_PRICE_FROM] = $validatedData['price_from'];
            }

            if (array_key_exists('budget', $validatedData)) {
                $updateData[Project::FIELD_BUDGET] = $validatedData['budget'];
            }

            if (array_key_exists('class_type', $validatedData)) {
                $updateData[Project::FIELD_CLASS_TYPE] = $validatedData['class_type'];
            }

            if (array_key_exists('building_type', $validatedData)) {
                $updateData[Project::FIELD_BUILDING_TYPE] = $validatedData['building_type'];
            }

            if (array_key_exists('ceiling_height', $validatedData)) {
                $updateData[Project::FIELD_CEILING_HEIGHT] = $validatedData['ceiling_height'];
            }

            if (array_key_exists('apartments_count', $validatedData)) {
                $updateData[Project::FIELD_APARTMENTS_COUNT] = $validatedData['apartments_count'];
            }

            if (array_key_exists('start_date', $validatedData)) {
                $updateData[Project::FIELD_START_DATE] = $validatedData['start_date'];
            }

            if (array_key_exists('planned_end_date', $validatedData)) {
                $updateData[Project::FIELD_PLANNED_END_DATE] = $validatedData['planned_end_date'];
            }

            if (array_key_exists('city_id', $validatedData)) {
                $updateData[Project::FIELD_CITY_ID] = $validatedData['city_id'];
            }

            // Обрабатываем координаты отдельно
            if (array_key_exists('location_coordinates', $validatedData)) {
                $updateData[Project::FIELD_LOCATION_COORDINATES] = $validatedData['location_coordinates'];
            }

            // Обновляем проект
            if (!empty($updateData)) {
                $project->update($updateData);
            }

            Log::info(__METHOD__ . ' - Project updated successfully', [
                'project_id' => $id,
                'updated_fields' => array_keys($updateData),
            ]);

            return [
                'success' => true,
                'message' => 'Проект обновлен успешно',
                'project_id' => $id,
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error updating project', [
                'project_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
