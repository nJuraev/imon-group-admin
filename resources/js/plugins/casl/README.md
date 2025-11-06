# 🔐 Система разрешений ImonGroup

## 🎯 Архитектура

Система построена на базе **CASL** (Code Access Security Layer) и интегрируется с Laravel Spatie Permission.

### Основные компоненты:
- **Actions** (Действия): `view`, `create`, `edit`, `delete`, `manage`
- **Subjects** (Сущности): `Project`, `Application`, `User`, `Role`, etc.
- **Roles** (Роли): Набор разрешений для типа пользователя

## 🧑‍💼 Роли системы (упрощенная структура)

### 1. **Администратор** (`admin`)
- **Email**: `admin@demo.com`
- **Password**: `admin`
- **Доступ**: Полный доступ к системе управления
- **Навигация**: Все разделы с полными правами

### 2. **Директор** (`director`)
- **Email**: `director@demo.com`
- **Password**: `director`
- **Доступ**: Аналитика и управление бизнес-процессами, управление проектами
- **Навигация**: Дашборд, Проекты (управление), остальные разделы (просмотр)

### 3. **Менеджер по продажам** (`sales_manager`)
- **Email**: `sales@demo.com`
- **Password**: `sales`
- **Доступ**: Работа с продажами и клиентами, управление заявками
- **Навигация**: Проекты (просмотр), Заявки (управление), Офис продаж (управление)

### 4. **Клиент** (`client`)
- **Email**: `client@demo.com`
- **Password**: `client`
- **Доступ**: Минимальный доступ для внешних клиентов
- **Навигация**: Только Проекты и Новости (просмотр)

## 🧪 Тестирование системы

### 1. **Тест разных ролей**
```bash
# Войдите последовательно под каждой ролью и проверьте:
# - Какие пункты меню видны
# - Какие страницы доступны
# - Какие действия разрешены
```

### 2. **Проверка навигации**
- Администратор должен видеть все пункты
- Менеджер не должен видеть полный доступ к "Роли и доступы"
- Клиент должен видеть только "Проекты" и "Новости"

### 3. **Проверка роутинга**
- Попробуйте прямой переход по URL к закрытым страницам
- Система должна блокировать доступ через router guards

## 🔧 Интеграция с бэкендом

### Laravel Migration Example:
```php
// Роли
Schema::create('roles', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->string('display_name');
    $table->text('description')->nullable();
    $table->integer('level')->default(0);
    $table->timestamps();
});

// Разрешения
Schema::create('permissions', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique(); // 'view:Project'
    $table->string('action'); // 'view'
    $table->string('subject'); // 'Projects'
    $table->string('display_name');
    $table->text('description')->nullable();
    $table->timestamps();
});

// Связь многие ко многим
Schema::create('role_permissions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('role_id')->constrained()->onDelete('cascade');
    $table->foreignId('permission_id')->constrained()->onDelete('cascade');
    $table->timestamps();
});
```

### Laravel Seeder Example:
```php
use App\Models\{Role, Permission};

// Создание ролей
$admin = Role::create([
    'name' => 'admin',
    'display_name' => 'Администратор',
    'level' => 90
]);

// Создание разрешений
$viewProject = Permission::create([
    'name' => 'view:Project',
    'action' => 'view',
    'subject' => 'Projects',
    'display_name' => 'Просмотр проектов'
]);

// Привязка разрешений к ролям  
$admin->permissions()->attach($viewProject);
```

### API Response Format (совместимо с Spatie Permission):
```json
{
  "accessToken": "...",
  "userData": {
    "id": 1,
    "fullName": "Администратор",
    "email": "admin@demo.com",
    "role": "admin"
  },
  "userAbilityRules": [
    { "action": "manage", "subject": "Users" },
    { "action": "view", "subject": "Projects" },
    { "action": "manage", "subject": "News" }
  ]
}
```

### Интеграция с Spatie Permission:
```javascript
import { convertSpatieToCASQL } from '@/plugins/casl/permissions'

// Конвертация из Spatie формата в CASL
const spatiePermissions = ["view Project", "manage Application"]
const caslPermissions = convertSpatieToCASQL(spatiePermissions)
// Результат: [{action: "view", subject: "Projects"}, {action: "manage", subject: "Applications"}]
```

## 📖 Использование в компонентах

### Проверка разрешений в шаблонах:
```vue
<template>
  <!-- Показать кнопку только если есть права на создание -->
  <VBtn v-if="$can('create', 'Projects')" @click="createProject">
    Создать проект
  </VBtn>
  
  <!-- Показать раздел только для определенной роли -->
  <VCard v-if="$can('manage', 'Users')">
    Управление пользователями
  </VCard>
</template>
```

### Проверка в коде:
```javascript
import { useAbility } from '@casl/vue'

const ability = useAbility()

// Проверка разрешения
if (ability.can('edit', 'Projects')) {
  // Разрешить редактирование
}

// Проверка роли (через composable)
import { canUserPerform } from '@/plugins/casl/permissions'

const userRole = userData.value?.role
if (canUserPerform(userRole, 'delete', 'Project')) {
  // Разрешить удаление
}
```

## 🚀 Расширение системы

### Добавление новой сущности:
1. Добавьте в `SUBJECTS` в `permissions.js`
2. Обновите `ROLE_PERMISSIONS` 
3. Добавьте в навигацию с `action/subject`
4. Создайте роуты с `meta: { action, subject }`

### Добавление новой роли:
1. Добавьте в `ROLES` и `ROLE_DESCRIPTIONS`
2. Определите разрешения в `ROLE_PERMISSIONS`
3. Обновите fake API или backend seeder

Система готова к продакшену! 🎉
