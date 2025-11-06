# 🔗 Интеграция CASL с Spatie Laravel Permission

## 🎯 Архитектура интеграции

Система использует **Spatie Laravel Permission** на бэкенде и **CASL** на фронтенде с полной синхронизацией.

## 📊 Структура Spatie Permission

### Таблицы (уже созданы)
- `permissions` - разрешения
- `roles` - роли  
- `model_has_permissions` - прямые разрешения пользователей
- `model_has_roles` - роли пользователей
- `role_has_permissions` - разрешения ролей

### Модели
```php
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User; // с трейтом HasRoles
```

## 🔧 Ваши существующие Seeders уже готовы!

### ✅ RoleAndPermissionSeeder.php 
Уже создаёт все нужные роли и разрешения в правильном формате.

### ✅ AdminUserSeeder.php
Уже создаёт тестовых пользователей с нужными ролями.

### 2. PermissionsSeeder  
```php
<?php
// database/seeders/PermissionsSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Синхронизированы с frontend ACTIONS + SUBJECTS
        $permissions = [
            // Проекты
            ['name' => 'view Project', 'guard_name' => 'web'],
            ['name' => 'create Project', 'guard_name' => 'web'],
            ['name' => 'edit Project', 'guard_name' => 'web'],
            ['name' => 'delete Project', 'guard_name' => 'web'],
            ['name' => 'manage Project', 'guard_name' => 'web'],

            // Заявки
            ['name' => 'view Application', 'guard_name' => 'web'],
            ['name' => 'create Application', 'guard_name' => 'web'],
            ['name' => 'edit Application', 'guard_name' => 'web'],
            ['name' => 'delete Application', 'guard_name' => 'web'],
            ['name' => 'manage Application', 'guard_name' => 'web'],

            // Пользователи
            ['name' => 'view User', 'guard_name' => 'web'],
            ['name' => 'create User', 'guard_name' => 'web'],
            ['name' => 'edit User', 'guard_name' => 'web'],
            ['name' => 'delete User', 'guard_name' => 'web'],
            ['name' => 'manage User', 'guard_name' => 'web'],

            // Роли и разрешения
            ['name' => 'view Role', 'guard_name' => 'web'],
            ['name' => 'manage Role', 'guard_name' => 'web'],
            ['name' => 'view Permission', 'guard_name' => 'web'],
            ['name' => 'manage Permission', 'guard_name' => 'web'],

            // Контент
            ['name' => 'view News', 'guard_name' => 'web'],
            ['name' => 'manage News', 'guard_name' => 'web'],
            ['name' => 'view SalesOffice', 'guard_name' => 'web'],
            ['name' => 'manage SalesOffice', 'guard_name' => 'web'],
            ['name' => 'view Directory', 'guard_name' => 'web'],
            ['name' => 'manage Directory', 'guard_name' => 'web'],

            // Дашборд и отчеты
            ['name' => 'view Dashboard', 'guard_name' => 'web'],
            ['name' => 'view Report', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $permissionData) {
            Permission::firstOrCreate(
                ['name' => $permissionData['name'], 'guard_name' => $permissionData['guard_name']],
                $permissionData
            );
        }
    }
}
```

### 3. RolePermissionsSeeder
```php
<?php
// database/seeders/RolePermissionsSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Синхронизировано с frontend ROLE_PERMISSIONS
        $rolePermissions = [
            'admin' => [
                'manage User', 'manage Role', 'manage Permission',
                'manage Project', 'manage Application', 'manage News',
                'manage SalesOffice', 'manage Directory', 'view Dashboard'
            ],
            'director' => [
                'view Dashboard', 'view User', 'manage Project',
                'view Application', 'view News', 'view SalesOffice',
                'view Directory', 'view Report'
            ],
            'sales_manager' => [
                'view Project', 'manage Application', 'manage SalesOffice',
                'view User', 'view Directory', 'view News', 'view Dashboard'
            ],
            'client' => [
                'view Project', 'view News'
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) continue;

            foreach ($permissions as $permissionName) {
                $permission = Permission::where('name', $permissionName)->first();
                if ($permission) {
                    $role->givePermissionTo($permission);
                }
            }
        }
    }
}
```

### 4. UsersRolesSeeder
```php
<?php
// database/seeders/UsersRolesSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UsersRolesSeeder extends Seeder
{
    public function run(): void
    {
        $usersRoles = [
            'admin@demo.com' => 'admin',
            'director@demo.com' => 'director', 
            'sales@demo.com' => 'sales_manager',
            'client@demo.com' => 'client',
        ];

        foreach ($usersRoles as $email => $roleName) {
            $user = User::where('email', $email)->first();
            $role = Role::where('name', $roleName)->first();
            
            if ($user && $role) {
                $user->assignRole($role);
            }
        }
    }
}
```

## 🔄 Laravel API Controller

```php
<?php
// app/Http/Controllers/Api/AuthController.php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        // ... аутентификация

        $user = auth()->user();
        
        // Получаем все разрешения пользователя (через роли + прямые)
        $permissions = $user->getAllPermissions();
        
        // Конвертируем в формат CASL
        $userAbilityRules = $permissions->map(function ($permission) {
            // Spatie format: "view Projects" -> CASL format: {action: "view", subject: "Projects"}
            $parts = explode(' ', $permission->name, 2);
            return [
                'action' => $parts[0] ?? 'view',
                'subject' => $parts[1] ?? 'all',
            ];
        })->toArray();

        return response()->json([
            'accessToken' => $token,
            'userData' => [
                'id' => $user->id,
                'fullName' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first(), // Основная роль
            ],
            'userAbilityRules' => $userAbilityRules,
        ]);
    }
}
```

## 🎯 User Model интеграция

```php
<?php
// app/Models/User.php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    // ... existing code

    /**
     * Получить правила доступа в формате CASL
     */
    public function getAbilityRulesAttribute(): array
    {
        return $this->getAllPermissions()->map(function ($permission) {
            $parts = explode(' ', $permission->name, 2);
            return [
                'action' => $parts[0] ?? 'view',
                'subject' => $parts[1] ?? 'all',
            ];
        })->toArray();
    }

    /**
     * Проверка доступа к админке
     */
    public function canAccessAdmin(): bool
    {
        return $this->hasAnyRole(['admin', 'director', 'sales_manager']);
    }
}
```

## 🚀 Команды для настройки

```bash
# 1. Очистка кеша разрешений
php artisan permission:cache-reset

# 2. Запуск сидеров
php artisan db:seed --class=RolesSeeder
php artisan db:seed --class=PermissionsSeeder  
php artisan db:seed --class=RolePermissionsSeeder
php artisan db:seed --class=UsersRolesSeeder

# 3. Проверка созданных разрешений
php artisan tinker
>>> \Spatie\Permission\Models\Role::with('permissions')->get()
>>> \App\Models\User::with('roles.permissions')->find(1)
```

## 🔍 Middleware для проверки разрешений

```php
<?php
// app/Http/Middleware/CheckPermission.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): mixed
    {
        if (!auth()->user()?->can($permission)) {
            abort(403, 'Access denied');
        }

        return $next($request);
    }
}

// Регистрация в app/Http/Kernel.php
protected $routeMiddleware = [
    // ...
    'permission' => \App\Http\Middleware\CheckPermission::class,
];

// Использование в routes
Route::get('/admin/projects', [ProjectController::class, 'index'])
    ->middleware('permission:view Project');
```

## 📝 Frontend Helper

```javascript
// Обновить plugins/casl/permissions.js
export const convertSpatieToCASQL = (spatiePermissions) => {
  return spatiePermissions.map(permission => {
    const parts = permission.split(' ', 2)
    return {
      action: parts[0] || 'view',
      subject: parts[1] || 'all'
    }
  })
}
```

Теперь система полностью интегрирована с Spatie Permission! 🎉
