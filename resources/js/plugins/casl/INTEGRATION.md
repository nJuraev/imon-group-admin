# 🚀 Быстрая интеграция CASL с существующей системой разрешений

## ⚡ Шаги для интеграции

### 1. **Запуск существующих сидеров**
```bash
# В корне Laravel проекта (ваши существующие сидеры)
php artisan db:seed --class=RoleAndPermissionSeeder
php artisan db:seed --class=AdminUserSeeder
```

### 2. **Обновление API контроллера для ваших разрешений**
```php
// app/Http/Controllers/Api/AuthController.php

public function login(Request $request): JsonResponse
{
    // ... аутентификация

    $user = auth()->user();
    
    // Получаем разрешения в формате CASL (ваш формат: entity.action)
    $userAbilityRules = $user->getAllPermissions()->map(function ($permission) {
        $parts = explode('.', $permission->name, 2);
        $entity = $parts[0] ?? 'unknown';
        $action = $parts[1] ?? 'view';
        
        // Маппинг entity -> Subject
        $entityMapping = [
            'users' => 'User',
            'projects' => 'Project',
            'clients' => 'Client', 
            'dashboard' => 'Dashboard',
            'finances' => 'Report',
            'news' => 'News',
            'roles' => 'Role',
            'permissions' => 'Permission',
            'settings' => 'Setting',
        ];
        
        // Обработка специальных случаев
        if ($action === 'view_own') {
            $action = 'view';
        }
        
        return [
            'action' => $action,
            'subject' => $entityMapping[$entity] ?? 'Unknown',
        ];
    })->toArray();

    return response()->json([
        'accessToken' => $token,
        'userData' => [
            'id' => $user->id,
            'fullName' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value, // Используем UserRole enum
        ],
        'userAbilityRules' => $userAbilityRules,
    ]);
}
```

### 3. **Обновление User модели**
```php
// app/Models/User.php

use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    public function canAccessAdmin(): bool
    {
        return $this->hasAnyRole(['admin', 'director', 'sales_manager']);
    }
}
```

### 4. **Тестовые пользователи уже созданы**
Ваш `AdminUserSeeder` уже создаёт тестовых пользователей:
- **admin@crm.local / password** (роль: admin)
- **manager@crm.local / password** (роль: manager)

## ✅ Проверка работы

### 1. **Проверка разрешений в tinker**
```bash
php artisan tinker

# Проверка ролей и разрешений
>>> \Spatie\Permission\Models\Role::with('permissions')->get()
>>> \App\Models\User::with('roles.permissions')->find(1)

# Проверка конкретного пользователя
>>> $user = \App\Models\User::where('email', 'admin@demo.com')->first()
>>> $user->getAllPermissions()->pluck('name')
>>> $user->can('manage User')
```

### 2. **Тестирование фронтенда**
Войдите в админку под разными аккаунтами и проверьте видимость пунктов меню:

- **admin@crm.local / password** - видны все пункты (полный доступ)
- **manager@crm.local / password** - проекты, пользователи, клиенты (ограниченный доступ)
- **director@demo.com / director** - проекты (управление), остальное (просмотр) 
- **sales@demo.com / sales** - проекты (просмотр), клиенты (управление)
- **client@demo.com / client** - только собственные проекты и финансы

## 🔧 Middleware для API роутов

```php
// routes/api.php

Route::middleware(['auth:sanctum', 'permission:view Project'])->group(function () {
    Route::get('/projects', [ProjectController::class, 'index']);
});

Route::middleware(['auth:sanctum', 'permission:manage Project'])->group(function () {
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::put('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
});
```

## 🎯 Готово!
Система разрешений полностью интегрирована и готова к использованию. CASL на фронтенде автоматически синхронизируется с Spatie Permission на бэкенде.
