<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Domain\User\Models\User;

class AuthController extends Controller
{
    /**
     * Авторизация пользователя
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();
        
        /** @var \App\Domain\User\Models\User $user */
        
        // Создаем токен с установленным временем жизни
        $token = $user->createToken('auth_token')->plainTextToken;
        
        // Вычисляем время истечения токена (1 час)
        $expiresAt = now()->addHours(1);

        // Получаем разрешения из spatie/laravel-permission
        $permissions = $user->getAllPermissions();
        
        // Конвертируем в CASL формат
        $userAbilityRules = $this->convertPermissionsToCASL($permissions);

        return response()->json([
            'accessToken' => $token,
            'userData' => [
                'id' => $user->id,
                'fullName' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value, // Используем UserRole enum
                'avatar' => $user->avatar ?? null,
            ],
            'userAbilityRules' => $userAbilityRules,
            'tokenExpiresAt' => $expiresAt->toISOString(),
        ]);
    }

    /**
     * Выход из системы
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var \App\Domain\User\Models\User $user */
        $user = $request->user();
        
        // Удаляем текущий токен
        $user->tokens()->where('id', $user->currentAccessToken()->id)->delete();

        return response()->json([
            'message' => 'Successfully logged out'
        ]);
    }

    /**
     * Получить данные текущего пользователя
     */
    public function me(Request $request): JsonResponse
    {
        /** @var \App\Domain\User\Models\User $user */
        $user = $request->user();
        $permissions = $user->getAllPermissions();
        $userAbilityRules = $this->convertPermissionsToCASL($permissions);

        // Проверяем время истечения текущего токена
        $currentToken = $user->currentAccessToken();
        $tokenExpiresAt = null;
        
        if ($currentToken && $currentToken->created_at) {
            $tokenExpiresAt = $currentToken->created_at->addHours(1);
        }

        return response()->json([
            'userData' => [
                'id' => $user->id,
                'fullName' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'avatar' => $user->avatar ?? null,
            ],
            'userAbilityRules' => $userAbilityRules,
            'tokenExpiresAt' => $tokenExpiresAt?->toISOString(),
        ]);
    }

    /**
     * Конвертация разрешений spatie/laravel-permission в формат CASL
     */
    private function convertPermissionsToCASL($permissions): array
    {
        $entityMapping = [
            'users' => 'User',
            'projects' => 'Project',
            'applications' => 'Application',
            'clients' => 'Client',
            'news' => 'News',
            'roles' => 'Role',
            'permissions' => 'Permission',
            'dashboard' => 'Dashboard',
            'finances' => 'Report',
            'settings' => 'Setting',
            'directories' => 'Directory',
            'cameras' => 'Camera',
            'estimates' => 'Estimate',
            'tasks' => 'Task',
            'materials' => 'Material',
            'integrations' => 'Integration',
        ];

        return $permissions->map(function ($permission) use ($entityMapping) {
            $parts = explode('.', $permission->name, 2);
            $entity = $parts[0] ?? 'unknown';
            $action = $parts[1] ?? 'view';

            // Специальные случаи
            if ($action === 'view_own') {
                $action = 'view';
            }

            return [
                'action' => $action,
                'subject' => $entityMapping[$entity] ?? 'Unknown',
            ];
        })->toArray();
    }
}
