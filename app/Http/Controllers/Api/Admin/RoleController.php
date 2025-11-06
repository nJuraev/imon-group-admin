<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\User\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Domain\User\Models\User;

class RoleController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    /**
     * Получить список всех ролей с их разрешениями
     */
    public function index(): JsonResponse
    {
        try {
            $roles = Role::with(['permissions', 'users'])
                ->where('guard_name', 'sanctum')
                ->get()
                ->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'guard_name' => $role->guard_name,
                        'users_count' => $role->users->count(),
                        'users' => $role->users->take(4)->map(function ($user) {
                            return [
                                'id' => $user->id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'avatar' => $user->avatar?->getFullUrl(),
                            ];
                        }),
                        'permissions' => $role->permissions->pluck('name'),
                        'created_at' => $role->created_at,
                        'updated_at' => $role->updated_at,
                    ];
                });

            return response()->json([
                'data' => $roles,
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to fetch roles', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка при получении ролей',
            ], 500);
        }
    }

    /**
     * Получить список всех разрешений
     */
    public function permissions(): JsonResponse
    {
        try {
            $permissions = Permission::where('guard_name', 'sanctum')
                ->orderBy('name')
                ->get()
                ->groupBy(function ($permission) {
                    // Группируем по первой части до точки (subject)
                    return explode('.', $permission->name)[0] ?? 'other';
                })
                ->map(function ($group, $subject) {
                    return [
                        'subject' => $subject,
                        'permissions' => $group->map(function ($permission) {
                            $parts = explode('.', $permission->name, 2);
                            return [
                                'id' => $permission->id,
                                'name' => $permission->name,
                                'action' => $parts[1] ?? 'view',
                                'display_name' => $this->permissionService->getDisplayName($permission->name),
                            ];
                        })->values(),
                    ];
                })
                ->values();

            return response()->json([
                'data' => $permissions,
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to fetch permissions', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка при получении разрешений',
            ], 500);
        }
    }

    /**
     * Создать новую роль
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        try {
            $role = Role::create([
                'name' => $request->name,
                'guard_name' => 'sanctum',
            ]);

            if ($request->permissions) {
                $role->givePermissionTo($request->permissions);
            }

            return response()->json([
                'message' => 'Роль успешно создана',
                'data' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions->pluck('name'),
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to create role', [
                'name' => $request->name,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка при создании роли',
            ], 500);
        }
    }

    /**
     * Обновить роль и её разрешения
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        try {
            $role->update([
                'name' => $request->name,
            ]);

            // Синхронизируем разрешения
            if ($request->has('permissions')) {
                $role->syncPermissions($request->permissions);
            }

            return response()->json([
                'message' => 'Роль успешно обновлена',
                'data' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => $role->permissions->pluck('name'),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to update role', [
                'role_id' => $role->id,
                'name' => $request->name,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка при обновлении роли',
            ], 500);
        }
    }

    /**
     * Удалить роль
     */
    public function destroy(Role $role): JsonResponse
    {
        try {
            // Проверяем, что у роли нет пользователей
            if ($role->users()->count() > 0) {
                return response()->json([
                    'message' => 'Нельзя удалить роль, к которой привязаны пользователи',
                ], 400);
            }

            $role->delete();

            return response()->json([
                'message' => 'Роль успешно удалена',
            ]);

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Failed to delete role', [
                'role_id' => $role->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Ошибка при удалении роли',
            ], 500);
        }
    }

}
