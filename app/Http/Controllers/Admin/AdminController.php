<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    /**
     * Отдает HTML для Vue.js админ панели
     * 
     * @return Response
     */
    public function index(): Response
    {
        // КРИТИЧНО: Дополнительная проверка авторизации
        // Middleware уже проверил, но дублируем для надежности
        if (!Auth::check()) {
            Log::warning(__METHOD__ . ' - Unauthorized access attempt', [
                'ip' => request()->ip(),
                'url' => request()->fullUrl(),
            ]);
            
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (!$user->canAccessAdmin()) {
            Log::warning(__METHOD__ . ' - Access denied for user without admin rights', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'ip' => request()->ip(),
            ]);
            
            abort(403, 'У вас нет доступа к административной панели.');
        }

        try {
            $htmlPath = base_path('admin/dist/index.html');
            
            if (!file_exists($htmlPath)) {
                Log::error(__METHOD__ . ' - Admin HTML file not found', [
                    'path' => $htmlPath,
                    'user_id' => Auth::id(),
                ]);
                
                abort(500, 'Файлы админ панели не найдены. Выполните сборку админки.');
            }
            
            $html = file_get_contents($htmlPath);
            
            if ($html === false) {
                Log::error(__METHOD__ . ' - Failed to read admin HTML file', [
                    'path' => $htmlPath,
                    'user_id' => Auth::id(),
                ]);
                
                abort(500, 'Не удалось загрузить админ панель.');
            }
            
            // Логируем успешный доступ к админке
            Log::info(__METHOD__ . ' - Admin panel accessed successfully', [
                'user_id' => Auth::id(),
                'user_email' => Auth::user()?->email,
                'user_role' => Auth::user()?->role->value,
                'ip' => request()->ip(),
            ]);
            
            return response($html, 200, [
                'Content-Type' => 'text/html; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Exception while serving admin panel', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            abort(500, 'Ошибка при загрузке админ панели.');
        }
    }
}
