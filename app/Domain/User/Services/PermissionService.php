<?php

declare(strict_types=1);

namespace App\Domain\User\Services;

class PermissionService
{
    /**
     * Получить отображаемое имя для разрешения
     * 
     * @param string $permission
     * @return string
     */
    public function getDisplayName(string $permission): string
    {
        $displayNames = [
            // Пользователи
            'users.view' => 'Просмотр пользователей',
            'users.create' => 'Создание пользователей',
            'users.edit' => 'Редактирование пользователей',
            'users.delete' => 'Удаление пользователей',

            // Проекты
            'projects.view' => 'Просмотр проектов',
            'projects.create' => 'Создание проектов',
            'projects.edit' => 'Редактирование проектов',
            'projects.delete' => 'Удаление проектов',
            'projects.view_own' => 'Просмотр собственных проектов',

            // Заявки
            'applications.view' => 'Просмотр заявок',
            'applications.create' => 'Создание заявок',
            'applications.edit' => 'Редактирование заявок',
            'applications.delete' => 'Удаление заявок',

            // Финансы
            'finances.view' => 'Просмотр финансов',
            'finances.create' => 'Создание финансовых записей',
            'finances.edit' => 'Редактирование финансов',
            'finances.delete' => 'Удаление финансовых записей',
            'finances.view_own' => 'Просмотр собственных финансов',

            // Клиенты
            'clients.view' => 'Просмотр клиентов',
            'clients.create' => 'Создание клиентов',
            'clients.edit' => 'Редактирование клиентов',
            'clients.delete' => 'Удаление клиентов',

            // Новости
            'news.view' => 'Просмотр новостей',
            'news.create' => 'Создание новостей',
            'news.edit' => 'Редактирование новостей',
            'news.delete' => 'Удаление новостей',

            // Офис продаж
            'sales_offices.view' => 'Просмотр офисов продаж',
            'sales_offices.create' => 'Создание офисов продаж',
            'sales_offices.edit' => 'Редактирование офисов продаж',
            'sales_offices.delete' => 'Удаление офисов продаж',

            // Справочники
            'directories.view' => 'Просмотр справочников',
            'directories.create' => 'Создание справочников',
            'directories.edit' => 'Редактирование справочников',
            'directories.delete' => 'Удаление справочников',

            // Задачи
            'tasks.view' => 'Просмотр задач',
            'tasks.create' => 'Создание задач',
            'tasks.edit' => 'Редактирование задач',
            'tasks.delete' => 'Удаление задач',

            // Материалы
            'materials.view' => 'Просмотр материалов',
            'materials.create' => 'Создание материалов',
            'materials.edit' => 'Редактирование материалов',
            'materials.delete' => 'Удаление материалов',

            // Сметы
            'estimates.view' => 'Просмотр смет',
            'estimates.create' => 'Создание смет',
            'estimates.edit' => 'Редактирование смет',
            'estimates.delete' => 'Удаление смет',

            // Подключения 1С
            'onec_connections.view' => 'Просмотр подключений 1С',
            'onec_connections.create' => 'Создание подключений 1С',
            'onec_connections.edit' => 'Редактирование подключений 1С',
            'onec_connections.delete' => 'Удаление подключений 1С',
            'onec_connections.test' => 'Тестирование подключений 1С',
            'onec_connections.sync' => 'Синхронизация с 1С',

            // Роли и разрешения
            'roles.view' => 'Просмотр ролей',
            'roles.create' => 'Создание ролей',
            'roles.edit' => 'Редактирование ролей',
            'roles.delete' => 'Удаление ролей',
            'permissions.view' => 'Просмотр разрешений',

            // Настройки
            'settings.view' => 'Просмотр настроек',
            'settings.edit' => 'Редактирование настроек',

            // Интеграции
            'integrations.view' => 'Просмотр интеграций',
            'integrations.manage' => 'Управление интеграциями',

            // Камеры
            'cameras.view' => 'Просмотр камер',
            'cameras.manage' => 'Управление камерами',
        ];

        return $displayNames[$permission] ?? $permission;
    }

    /**
     * Получить отображаемые имена для массива разрешений
     * 
     * @param array $permissions
     * @return array
     */
    public function getDisplayNames(array $permissions): array
    {
        return array_map(
            fn(string $permission) => $this->getDisplayName($permission),
            $permissions
        );
    }

    /**
     * Получить все доступные разрешения с их отображаемыми именами
     * 
     * @return array
     */
    public function getAllPermissionsWithDisplayNames(): array
    {
        $permissions = [
            // Пользователи
            'users.view', 'users.create', 'users.edit', 'users.delete',
            
            // Проекты
            'projects.view', 'projects.create', 'projects.edit', 'projects.delete', 'projects.view_own',
            
            // Заявки
            'applications.view', 'applications.create', 'applications.edit', 'applications.delete',
            
            // Финансы
            'finances.view', 'finances.create', 'finances.edit', 'finances.delete', 'finances.view_own',
            
            // Клиенты
            'clients.view', 'clients.create', 'clients.edit', 'clients.delete',
            
            // Новости
            'news.view', 'news.create', 'news.edit', 'news.delete',
            
            // Офис продаж
            'sales_offices.view', 'sales_offices.create', 'sales_offices.edit', 'sales_offices.delete',
            
            // Справочники
            'directories.view', 'directories.create', 'directories.edit', 'directories.delete',
            
            // Задачи
            'tasks.view', 'tasks.create', 'tasks.edit', 'tasks.delete',
            
            // Материалы
            'materials.view', 'materials.create', 'materials.edit', 'materials.delete',
            
            // Сметы
            'estimates.view', 'estimates.create', 'estimates.edit', 'estimates.delete',
            
            // Подключения 1С
            'onec_connections.view', 'onec_connections.create', 'onec_connections.edit', 
            'onec_connections.delete', 'onec_connections.test', 'onec_connections.sync',
            
            // Роли и разрешения
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'permissions.view',
            
            // Настройки
            'settings.view', 'settings.edit',
            
            // Интеграции
            'integrations.view', 'integrations.manage',
            
            // Камеры
            'cameras.view', 'cameras.manage',
        ];

        $result = [];
        foreach ($permissions as $permission) {
            $result[$permission] = $this->getDisplayName($permission);
        }

        return $result;
    }

    /**
     * Получить категории разрешений с их отображаемыми именами
     * 
     * @return array
     */
    public function getPermissionCategories(): array
    {
        return [
            'users' => [
                'name' => 'Пользователи',
                'permissions' => ['users.view', 'users.create', 'users.edit', 'users.delete'],
            ],
            'projects' => [
                'name' => 'Проекты',
                'permissions' => ['projects.view', 'projects.create', 'projects.edit', 'projects.delete', 'projects.view_own'],
            ],
            'applications' => [
                'name' => 'Заявки',
                'permissions' => ['applications.view', 'applications.create', 'applications.edit', 'applications.delete'],
            ],
            'finances' => [
                'name' => 'Финансы',
                'permissions' => ['finances.view', 'finances.create', 'finances.edit', 'finances.delete', 'finances.view_own'],
            ],
            'clients' => [
                'name' => 'Клиенты',
                'permissions' => ['clients.view', 'clients.create', 'clients.edit', 'clients.delete'],
            ],
            'news' => [
                'name' => 'Новости',
                'permissions' => ['news.view', 'news.create', 'news.edit', 'news.delete'],
            ],
            'sales_offices' => [
                'name' => 'Офис продаж',
                'permissions' => ['sales_offices.view', 'sales_offices.create', 'sales_offices.edit', 'sales_offices.delete'],
            ],
            'directories' => [
                'name' => 'Справочники',
                'permissions' => ['directories.view', 'directories.create', 'directories.edit', 'directories.delete'],
            ],
            'tasks' => [
                'name' => 'Задачи',
                'permissions' => ['tasks.view', 'tasks.create', 'tasks.edit', 'tasks.delete'],
            ],
            'materials' => [
                'name' => 'Материалы',
                'permissions' => ['materials.view', 'materials.create', 'materials.edit', 'materials.delete'],
            ],
            'estimates' => [
                'name' => 'Сметы',
                'permissions' => ['estimates.view', 'estimates.create', 'estimates.edit', 'estimates.delete'],
            ],
            'onec_connections' => [
                'name' => 'Подключения 1С',
                'permissions' => ['onec_connections.view', 'onec_connections.create', 'onec_connections.edit', 'onec_connections.delete', 'onec_connections.test', 'onec_connections.sync'],
            ],
            'roles' => [
                'name' => 'Роли и разрешения',
                'permissions' => ['roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'permissions.view'],
            ],
            'settings' => [
                'name' => 'Настройки',
                'permissions' => ['settings.view', 'settings.edit'],
            ],
            'integrations' => [
                'name' => 'Интеграции',
                'permissions' => ['integrations.view', 'integrations.manage'],
            ],
            'cameras' => [
                'name' => 'Камеры',
                'permissions' => ['cameras.view', 'cameras.manage'],
            ],
        ];
    }
}
