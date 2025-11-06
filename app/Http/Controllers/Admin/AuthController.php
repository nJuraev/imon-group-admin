<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Отдает HTML для Vue.js админ панели (работает и в dev и в production)
     * 
     * @return Response
     */
    public function showLoginForm(): Response
    {
        try {
            // В dev режиме используем существующий blade шаблон с Vite
            // В production можно будет добавить логику для dist файлов
            return response()->view('application', [], 200, [
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
            
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Exception while serving admin page', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            abort(500, 'Ошибка при загрузке админ панели.');
        }
    }
}
