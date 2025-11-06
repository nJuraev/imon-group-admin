<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\User\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Сброс кеша разрешений
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Создание разрешений
        $permissions = [
            // Dashboard
            'dashboard.view',
            
            // Пользователи
            'users.view',
            'users.create',
            'users.edit', 
            'users.delete',
            
            // Проекты
            'projects.view',
            'projects.create',
            'projects.edit',
            'projects.delete',
            'projects.view_own',
            
            // Задачи
            'tasks.view',
            'tasks.create',
            'tasks.edit',
            'tasks.delete',
            
            // Материалы
            'materials.view',
            'materials.create',
            'materials.edit',
            'materials.delete',
            
            // Финансы
            'finances.view',
            'finances.create',
            'finances.edit',
            'finances.delete',
            'finances.view_own',
            
            // Сметы
            'estimates.view',
            'estimates.create',
            'estimates.edit',
            'estimates.delete',
            
            // Клиенты
            'clients.view',
            'clients.create',
            'clients.edit',
            'clients.delete',
            
            // Камеры
            'cameras.view',
            'cameras.manage',
            
            // Интеграции
            'integrations.view',
            'integrations.manage',
            
            // Подключения 1С
            'onec_connections.view',
            'onec_connections.create',
            'onec_connections.edit',
            'onec_connections.delete',
            'onec_connections.test',
            'onec_connections.sync',
            
            // Настройки
            'settings.view',
            'settings.edit',
            
            // Роли и разрешения
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            'permissions.view',
            
            // Новости
            'news.view',
            'news.create',
            'news.edit',
            'news.delete',
            
            // Офис продаж
            'sales_offices.view',
            'sales_offices.create',
            'sales_offices.edit',
            'sales_offices.delete',
            
            // Справочники
            'directories.view',
            'directories.create',
            'directories.edit',
            'directories.delete',

            
            // Лиды/Заявки (новый раздел)
            'leads.view',
            'leads.create',
            'leads.edit',
            'leads.delete',
            'leads.assign',
            'leads.convert',
            'leads.view_all', // Просмотр всех заявок
            'leads.view_own', // Просмотр только своих заявок
            
            // Продажи и рассрочки
            'sales.view',
            'sales.create',
            'sales.edit',
            'sales.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'sanctum'
            ]);
        }

        // Создание ролей
        $adminRole = Role::firstOrCreate([
            'name' => UserRole::ADMIN->value,
            'guard_name' => 'sanctum'
        ]);
        $directorRole = Role::firstOrCreate([
            'name' => UserRole::DIRECTOR->value,
            'guard_name' => 'sanctum'
        ]);
        $salesManagerRole = Role::firstOrCreate([
            'name' => UserRole::SALES_MANAGER->value,
            'guard_name' => 'sanctum'
        ]);

        // Назначение разрешений ролям
        $adminRole->givePermissionTo(Permission::where('guard_name', 'sanctum')->get());
        
        $directorRole->givePermissionTo([
            'users.view', 'users.edit',
            'projects.view', 'projects.create', 'projects.edit', 'projects.delete',
            'applications.view', 'applications.create', 'applications.edit',
            'leads.view', 'leads.create', 'leads.edit', 'leads.delete', 'leads.assign', 'leads.convert', 'leads.view_all',
            'finances.view', 'finances.edit',
            'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
            'settings.view',
            'news.view', 'news.create', 'news.edit',
            'sales_offices.view', 'sales_offices.create', 'sales_offices.edit',
            'directories.view',
            'sales.view', 'sales.create', 'sales.edit', 'sales.delete',
        ]);
        
        $salesManagerRole->givePermissionTo([
            'projects.view', 'projects.edit',
            'applications.view', 'applications.create', 'applications.edit',
            'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.convert', 'leads.view_own',
            'finances.view',
            'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
            'news.view', 'news.create', 'news.edit',
            'sales_offices.view', 'sales_offices.create', 'sales_offices.edit',
            'directories.view',
            'sales.view', 'sales.create', 'sales.edit',
        ]);
           
    }
}
