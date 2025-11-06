<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Domain\User\Models\User;
use App\Domain\User\Enums\UserRole;
use App\Domain\User\Enums\UserStatus;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Создаем роли если их нет (но права назначаем в RoleAndPermissionSeeder)
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'sanctum']);
        $directorRole = Role::firstOrCreate(['name' => 'director', 'guard_name' => 'sanctum']);
        $salesManagerRole = Role::firstOrCreate(['name' => 'sales_manager', 'guard_name' => 'sanctum']);

        // Создаем тестового админа
        $admin = User::firstOrCreate(
            ['email' => 'admin@crm.local'],
            [
                'name' => 'Администратор',
                'password' => 'password',
                'role' => UserRole::ADMIN,
                'status' => UserStatus::ACTIVE,
                'is_active' => true,
                'position' => 'Системный администратор',
                'department' => 'IT',
            ]
        );

        $admin->assignRole('admin');

        // Создаем тестового директора
        $director = User::firstOrCreate(
            ['email' => 'director@crm.local'],
            [
                'name' => 'Тестовый Директор',
                'password' => 'password',
                'role' => UserRole::DIRECTOR,
                'status' => UserStatus::ACTIVE,
                'is_active' => true,
                'position' => 'Директор',
                'department' => 'Руководство',
            ]
        );

        $director->assignRole('director');

        // Создаем тестового менеджера по продажам
        $salesManager = User::firstOrCreate(
            ['email' => 'sales@crm.local'],
            [
                'name' => 'Тестовый Менеджер',
                'password' => 'password',
                'role' => UserRole::SALES_MANAGER,
                'status' => UserStatus::ACTIVE,
                'is_active' => true,
                'position' => 'Менеджер по продажам',
                'department' => 'Продажи',
            ]
        );

        $salesManager->assignRole('sales_manager');

        $this->command->info('Тестовые пользователи созданы:');
        $this->command->info('Админ: admin@crm.local / password');
        $this->command->info('Директор: director@crm.local / password'); 
        $this->command->info('Менеджер: sales@crm.local / password');
    }
}