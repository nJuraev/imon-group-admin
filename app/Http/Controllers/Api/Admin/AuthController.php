<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Domain\User\Models\User;
use App\Domain\User\Interfaces\AbilityServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(
        private readonly AbilityServiceInterface $abilityService
    ) {
    }
    /**
     * Аутентификация пользователя для админ панели
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['Неверные учетные данные.'],
                ]);
            }
            // Проверяем может ли пользователь заходить в админку
            if (!$user->canAccessAdmin()) {
                throw ValidationException::withMessages([
                    'email' => ['У вас нет доступа к административной панели.'],
                ]);
            }

            // Удаляем все старые токены для этого пользователя
            $user->tokens()->delete();

            // Создаем новый токен
            $token = $user->createToken('admin-token')->plainTextToken;

            // Формируем данные пользователя для фронтенда
            $userData = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'avatar' => $user->avatar?->getFullUrl(),
                'position' => $user->position,
                'department' => $user->department,
            ];

            // Формируем abilities для CASL (библиотека авторизации на фронтенде)
            $userAbilityRules = $this->abilityService->getUserAbilities($user);

            Log::info(__METHOD__ . ' - Successful admin login', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'accessToken' => $token,
                'userData' => $userData,
                'tokenExpiresAt' => now()->addHours(1)->toISOString(),
                'userAbilityRules' => $userAbilityRules,
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Login error', [
                'error' => $e->getMessage(),
                'email' => $request->email,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'errors' => [
                    'email' => ['Произошла ошибка при авторизации. Попробуйте позже.']
                ],
            ], 500);
        }
    }

    /**
     * Получение информации о текущем пользователе
     * 
     * @return JsonResponse
     */
    public function user(): JsonResponse
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'avatar' => $user->avatar?->getFullUrl(),
            'position' => $user->position,
            'department' => $user->department,
        ];

        return response()->json($userData);
    }

    /**
     * Выход из системы
     * 
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        $user = Auth::user();
        
        if ($user) {
            // Удаляем все токены пользователя для безопасности
            foreach ($user->tokens as $token) {
                $token->delete();
            }
            
            Log::info(__METHOD__ . ' - User logged out', [
                'user_id' => $user->id,
                'user_email' => $user->email,
            ]);
        }

        return response()->json(['message' => 'Successfully logged out']);
    }

}
