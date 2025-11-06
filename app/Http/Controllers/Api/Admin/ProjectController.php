<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Construction\Services\ProjectListService;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProjectRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectListService $projectListService
    ) {}

    /**
     * Получает список проектов с пагинацией и фильтрами
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Логируем запрос для отладки
            Log::debug(__METHOD__ . ' - Getting projects list', [
                'params' => $request->all(),
                'user_id' => Auth::user()?->id,
            ]);

            $result = $this->projectListService->getProjectsList($request);
            
            return response()->json($result);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error in projects list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_params' => $request->all(),
                'user_id' => Auth::user()?->id,
            ]);

            return response()->json([
                'error' => 'Произошла ошибка при получении списка проектов',
                'message' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Получает статистику проектов для дашборда
     */
    public function statistics(): JsonResponse
    {
        try {
            Log::debug(__METHOD__ . ' - Getting projects statistics', [
                'user_id' => Auth::user()?->id,
            ]);

            $statistics = $this->projectListService->getProjectsStatistics();
            
            return response()->json($statistics);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error in projects statistics', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => Auth::user()?->id,
            ]);

            return response()->json([
                'error' => 'Произошла ошибка при получении статистики проектов',
                'message' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Получает данные одного проекта для редактирования
     */
    public function show(int $id): JsonResponse
    {
        try {
            Log::debug(__METHOD__ . ' - Getting project data', [
                'project_id' => $id,
                'user_id' => Auth::user()?->id,
            ]);

            $project = $this->projectListService->getProjectById($id);
            
            if (!$project) {
                return response()->json([
                    'error' => 'Проект не найден',
                ], 404);
            }
            
            return response()->json($project);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error getting project data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'project_id' => $id,
                'user_id' => Auth::user()?->id,
            ]);

            return response()->json([
                'error' => 'Произошла ошибка при получении данных проекта',
                'message' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Обновляет данные проекта
     */
    public function update(UpdateProjectRequest $request, int $id): JsonResponse
    {
        try {
            Log::debug(__METHOD__ . ' - Updating project', [
                'project_id' => $id,
                'user_id' => Auth::user()?->id,
                'data' => $request->validated(),
            ]);

            $result = $this->projectListService->updateProject($id, $request->validated());
            
            return response()->json($result);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error updating project', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'project_id' => $id,
                'user_id' => Auth::user()?->id,
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Произошла ошибка при обновлении проекта',
                'message' => app()->environment('local') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
