<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\User\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckAdminAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        if (!Auth::check()) {
            // Если это AJAX запрос, возвращаем JSON
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            
            // Для обычных запросов редиректим на страницу логина
            return redirect('/build/login');
        }

        $user = Auth::user();

        // Проверяем может ли пользователь заходить в админку
        if (!$user->canAccessAdmin()) {
            // Если это AJAX запрос, возвращаем JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'У вас нет доступа к административной панели.'
                ], Response::HTTP_FORBIDDEN);
            }
            
            // Для обычных запросов показываем ошибку
            abort(Response::HTTP_FORBIDDEN, 'У вас нет доступа к административной панели.');
        }

        return $next($request);
    }
}