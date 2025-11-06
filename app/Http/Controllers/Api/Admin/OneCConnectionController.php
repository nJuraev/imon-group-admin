<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Integration\OneC\Models\OneCConnection;
use App\Domain\Integration\OneC\Services\OneCProjectService;
use App\Http\Controllers\Controller;
use App\Jobs\SyncOneCProjectJob;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Контроллер для управления подключениями к 1С через админ-панель
 */
class OneCConnectionController extends Controller
{
    public function __construct(
        private readonly OneCProjectService $oneCService
    ) {}

    /**
     * API метод для получения списка подключений
     */
    public function index(Request $request): JsonResponse
    {
        $query = OneCConnection::query();

        // Поиск
        if ($request->has('q') && !empty($request->q)) {
            $searchTerm = $request->q;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('project_code', 'like', "%{$searchTerm}%")
                  ->orWhere('project_name', 'like', "%{$searchTerm}%")
                  ->orWhere('base_url', 'like', "%{$searchTerm}%")
                  ->orWhere('username', 'like', "%{$searchTerm}%");
            });
        }

        // Фильтр по статусу
        if ($request->has('status') && $request->status !== null) {
            $query->where('is_active', (bool)$request->status);
        }

        // Сортировка
        if ($request->has('sortBy') && !empty($request->sortBy)) {
            $order = $request->has('orderBy') ? $request->orderBy : 'asc';
            $query->orderBy($request->sortBy, $order);
        } else {
            $query->orderBy('project_code');
        }

        // Пагинация
        $itemsPerPage = $request->itemsPerPage ?? 10;
        if ($itemsPerPage == -1) {
            $connections = $query->get();
            $totalConnections = $connections->count();
        } else {
            $page = $request->page ?? 1;
            $connections = $query->skip(($page - 1) * $itemsPerPage)
                                ->take($itemsPerPage)
                                ->get();
            $totalConnections = OneCConnection::count();
        }

        $connectionsData = $connections->map(function (OneCConnection $connection) {
            return [
                'id' => $connection->id,
                'project_code' => $connection->project_code,
                'project_name' => $connection->project_name,
                'base_url' => $connection->base_url,
                'username' => $connection->username,
                'timeout' => $connection->timeout,
                'is_active' => $connection->is_active,
                'last_successful_connection' => $connection->last_successful_connection?->format('Y-m-d H:i:s'),
                'created_at' => $connection->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $connection->updated_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'connections' => $connectionsData,
            'totalConnections' => $totalConnections,
        ]);
    }

    /**
     * Получение конкретного подключения
     */
    public function show(OneCConnection $connection): JsonResponse
    {
        return response()->json([
            'id' => $connection->id,
            'project_code' => $connection->project_code,
            'project_name' => $connection->project_name,
            'base_url' => $connection->base_url,
            'username' => $connection->username,
            'timeout' => $connection->timeout,
            'is_active' => $connection->is_active,
            'last_successful_connection' => $connection->last_successful_connection?->format('Y-m-d H:i:s'),
            'created_at' => $connection->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $connection->updated_at->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Сохранение нового подключения
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_code' => 'required|string|max:50|unique:onec_connections,project_code',
            'project_name' => 'required|string|max:255',
            'base_url' => 'required|url|max:500',
            'username' => 'required|string|max:100',
            'password' => 'required|string|min:6',
            'timeout' => 'integer|min:5|max:300',
            'is_active' => 'boolean',
        ]);

        try {
            $connection = OneCConnection::create([
                'project_code' => $validated['project_code'],
                'project_name' => $validated['project_name'],
                'base_url' => $validated['base_url'],
                'username' => $validated['username'],
                'password_encrypted' => $validated['password'], // Автоматически шифруется
                'timeout' => $validated['timeout'] ?? 30,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Подключение создано успешно',
                'connection' => $connection,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка создания подключения: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Обновление подключения
     */
    public function update(Request $request, OneCConnection $connection): JsonResponse
    {
        $validated = $request->validate([
            'project_name' => 'required|string|max:255',
            'base_url' => 'required|url|max:500',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string|min:6', // Можно не менять
            'timeout' => 'integer|min:5|max:300',
            'is_active' => 'boolean',
        ]);

        try {
            $updateData = [
                'project_name' => $validated['project_name'],
                'base_url' => $validated['base_url'],
                'username' => $validated['username'],
                'timeout' => $validated['timeout'] ?? 30,
                'is_active' => $validated['is_active'] ?? true,
            ];

            // Обновляем пароль только если указан
            if (!empty($validated['password'])) {
                $updateData['password'] = $validated['password'];
            }

            $connection->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Подключение обновлено успешно',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка обновления: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Удаление подключения
     */
    public function destroy(OneCConnection $connection): JsonResponse
    {
        try {
            $connection->delete();

            return response()->json([
                'success' => true,
                'message' => 'Подключение удалено успешно',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка удаления: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Тестирование подключения
     */
    public function testConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_code' => 'required|string',
            'project_name' => 'required|string',
            'base_url' => 'required|url',
            'username' => 'required|string',
            'password' => 'required|string',
            'timeout' => 'integer|min:5|max:300',
        ]);

        try {
            // Передаем параметры подключения напрямую в сервис
            // без создания временной записи в БД
            $result = $this->oneCService->testConnectionWithParams([
                'project_code' => $validated['project_code'],
                'base_url' => $validated['base_url'],
                'username' => $validated['username'],
                'password' => $validated['password'],
                'timeout' => $validated['timeout'] ?? 30,
            ]);

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка тестирования подключения: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Тестирование конкретного подключения по ID
     */
    public function testConnectionById(OneCConnection $connection): JsonResponse
    {
        try {
            $result = $this->oneCService->testConnection($connection->project_code);

            // Если тест успешен, обновляем время последнего подключения
            if ($result['success'] ?? false) {
                $connection->updateLastConnection();
            }

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка тестирования подключения: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Синхронизация данных для конкретного подключения
     */
    public function syncConnectionById(OneCConnection $connection): JsonResponse
    {
        try {
            // Проверяем, что подключение активно
            if (!$connection->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Подключение неактивно. Активируйте его перед синхронизацией.',
                ], 422);
            }

            // Сначала тестируем подключение
            $testResult = $this->oneCService->testConnection($connection->project_code);
            
            if (!($testResult['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Не удается подключиться к 1С. Проверьте настройки подключения.',
                    'test_result' => $testResult,
                ], 422);
            }

            // Запускаем Job для синхронизации проектов
            SyncOneCProjectJob::dispatch($connection->project_code);

            // Обновляем время последнего подключения
            $connection->updateLastConnection();

            return response()->json([
                'success' => true,
                'message' => 'Синхронизация запущена в фоне. Проверьте логи для отслеживания прогресса.',
                'project_code' => $connection->project_code,
                'timestamp' => now()->toISOString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка синхронизации: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Тестирование всех подключений
     */
    public function testAllConnections(): JsonResponse
    {
        $results = $this->oneCService->testAllConnections();

        return response()->json([
            'success' => true,
            'data' => $results,
        ]);
    }

    /**
     * Переключение активности подключения
     */
    public function toggleActive(OneCConnection $connection): JsonResponse
    {
        try {
            $connection->update(['is_active' => !$connection->is_active]);

            return response()->json([
                'success' => true,
                'is_active' => $connection->is_active,
                'message' => $connection->is_active ? 'Подключение активировано' : 'Подключение деактивировано',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка изменения статуса: ' . $e->getMessage(),
            ], 422);
        }
    }
}
