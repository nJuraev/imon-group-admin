# 🎯 План реализации административной панели

## 📋 Обзор проекта

Создание административной панели для CRM системы строительной компании на базе:
- **Laravel 12.3** с Domain-Driven Design (DDD) архитектурой
- **Vue.js 3 + Inertia.js** для интерфейса
- **Tailwind CSS 4** для стилизации
- **Spatie пакеты** для ролей и разрешений
- **Saloon** для интеграции с 1С

---

## 🏗️ Этап 1: Подготовка инфраструктуры

### 1.1 Установка зависимостей

```bash
# Spatie пакеты для ролей и разрешений
composer require spatie/laravel-permission

# Медиа библиотека для файлов и изображений
composer require spatie/laravel-medialibrary

# Настройки приложения
composer require spatie/laravel-settings

# Дополнительные медиа пакеты
composer require intervention/image

# Saloon для HTTP клиентов (интеграция с 1С)  
composer require saloonphp/saloon

# Дополнительные Vue пакеты
npm install @headlessui/vue @heroicons/vue
npm install vue-router pinia
npm install @vueuse/core
```

### 1.2 Создание DDD структуры

```
app/
├── Domain/
│   ├── Construction/         # Домен строительства
│   │   ├── Models/          # Project, Task, Material
│   │   ├── Services/        # ProjectService, TaskService
│   │   ├── DTO/            # ProjectDTO, TaskDTO
│   │   ├── Enums/          # ProjectStatus, TaskStatus
│   │   ├── Policies/       # ProjectPolicy
│   │   └── Interfaces/     # ProjectServiceInterface
│   ├── Client/              # Домен клиентов
│   │   ├── Models/         # Client, Contact
│   │   ├── Services/       # ClientService
│   │   ├── DTO/           # ClientDTO
│   │   └── Enums/         # ClientType, ClientStatus
│   ├── Financial/           # Домен финансов
│   │   ├── Models/         # Estimate, Payment, Invoice
│   │   ├── Services/       # PaymentService, EstimateService
│   │   └── Enums/         # PaymentStatus, InvoiceStatus
│   ├── User/               # Домен пользователей
│   │   ├── Models/         # User, Role, Permission
│   │   ├── Services/       # UserService, AuthService
│   │   └── Enums/         # UserRole, UserStatus
│   └── Integration/        # Домен интеграций
│       ├── OneC/          # Интеграция с 1С
│       │   ├── Client/    # Saloon клиент
│       │   ├── Requests/  # API запросы
│       │   ├── Responses/ # API ответы
│       │   └── Services/  # OneCService
│       └── Video/         # Видеонаблюдение
└── Http/
    ├── Controllers/
    │   └── Admin/          # Админ контроллеры
    ├── Requests/           # Form Requests
    └── Resources/          # API Resources
```

---

## 🎨 Этап 2: Система аутентификации и ролей

### 2.1 Расширение модели User

```php
// app/Domain/User/Models/User.php
use Spatie\Permission\Traits\HasRoles;
use Spatie\MediaLibrary\HasMedia;

class User extends Authenticatable implements HasMedia
{
    use HasRoles, HasFactory, Notifiable, InteractsWithMedia;

    public const FIELD_ID = 'id';
    public const FIELD_NAME = 'name';
    public const FIELD_EMAIL = 'email';
    public const FIELD_ROLE = 'role';
    public const FIELD_IS_ACTIVE = 'is_active';

    protected $fillable = [
        self::FIELD_NAME,
        self::FIELD_EMAIL,
        'password',
        self::FIELD_IS_ACTIVE,
        'phone',
        'position',
        'department'
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        self::FIELD_IS_ACTIVE => 'boolean',
    ];
}
```

### 2.2 Система ролей и разрешений

```php
// app/Domain/User/Enums/UserRole.php
enum UserRole: string
{
    case ADMIN = 'admin';
    case MANAGER = 'manager';
    case FOREMAN = 'foreman';
    case ACCOUNTANT = 'accountant';
    case CLIENT = 'client';

    public function permissions(): array
    {
        return match($this) {
            self::ADMIN => [
                'users.view', 'users.create', 'users.edit', 'users.delete',
                'projects.view', 'projects.create', 'projects.edit', 'projects.delete',
                'finances.view', 'finances.create', 'finances.edit', 'finances.delete',
                'integrations.view', 'integrations.manage',
                'settings.view', 'settings.edit'
            ],
            self::MANAGER => [
                'users.view', 'projects.view', 'projects.create', 'projects.edit',
                'finances.view', 'clients.view', 'clients.create', 'clients.edit'
            ],
            self::FOREMAN => [
                'projects.view', 'tasks.view', 'tasks.edit', 'materials.view'
            ],
            self::ACCOUNTANT => [
                'finances.view', 'finances.create', 'finances.edit',
                'estimates.view', 'estimates.create', 'estimates.edit'
            ],
            self::CLIENT => [
                'projects.view_own', 'finances.view_own'
            ]
        };
    }
}
```

### 2.3 Аутентификация через Inertia

```php
// app/Http/Controllers/Admin/AuthController.php
class AuthController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('Auth/Login');
    }

    public function login(LoginRequest $request)
    {
        if (Auth::attempt($request->validated())) {
            $request->session()->regenerate();
            
            return redirect()->intended('/admin/dashboard');
        }

        return back()->withErrors(['email' => 'Неверные учетные данные']);
    }
}
```

---

## 🚀 Этап 3: Vue.js админка

### 3.1 Структура Vue компонентов

```
resources/js/
├── app.js                   # Главный файл приложения
├── Layouts/                 # Лейауты
│   ├── AdminLayout.vue     # Основной лейаут админки
│   ├── AuthLayout.vue      # Лейаут авторизации
│   └── GuestLayout.vue     # Гостевой лейаут
├── Pages/                   # Страницы (Inertia)
│   ├── Auth/               # Авторизация
│   │   ├── Login.vue
│   │   └── ForgotPassword.vue
│   ├── Dashboard/          # Дашборд
│   │   └── Index.vue
│   ├── Users/              # Управление пользователями
│   │   ├── Index.vue
│   │   ├── Create.vue
│   │   ├── Edit.vue
│   │   └── Show.vue
│   ├── Projects/           # Управление проектами
│   ├── Clients/            # Управление клиентами
│   ├── Finances/           # Финансы
│   ├── Integrations/       # Интеграции
│   └── Settings/           # Настройки
├── Components/             # Переиспользуемые компоненты
│   ├── UI/                # UI компоненты
│   │   ├── Button.vue
│   │   ├── Input.vue
│   │   ├── Table.vue
│   │   ├── Card.vue
│   │   ├── Modal.vue
│   │   └── Dropdown.vue
│   ├── Navigation/        # Навигация
│   │   ├── Sidebar.vue
│   │   ├── TopBar.vue
│   │   └── Breadcrumbs.vue
│   └── Charts/           # Графики
│       ├── LineChart.vue
│       ├── BarChart.vue
│       └── PieChart.vue
├── Composables/          # Vue композаблы
│   ├── useAuth.js
│   ├── usePermissions.js
│   ├── useApi.js
│   └── useNotifications.js
└── Utils/               # Утилиты
    ├── constants.js
    ├── helpers.js
    └── api.js
```

### 3.2 Основной app.js

```javascript
// resources/js/app.js
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { createPinia } from 'pinia'
import axios from 'axios'

// Настройка axios
window.axios = axios
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest'

const pinia = createPinia()

createInertiaApp({
    title: (title) => `${title} - CRM Админка`,
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })
        return pages[`./Pages/${name}.vue`]
    },
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(pinia)
            .mount(el)
    },
})
```

### 3.3 Главный лейаут

```vue
<!-- resources/js/Layouts/AdminLayout.vue -->
<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Сайдбар -->
        <Sidebar :is-open="sidebarOpen" @close="sidebarOpen = false" />
        
        <!-- Основная область -->
        <div class="lg:pl-64">
            <!-- Топбар -->
            <TopBar @toggle-sidebar="sidebarOpen = !sidebarOpen" />
            
            <!-- Breadcrumbs -->
            <Breadcrumbs :items="breadcrumbs" />
            
            <!-- Контент -->
            <main class="py-6">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <slot />
                </div>
            </main>
        </div>
        
        <!-- Уведомления -->
        <Notifications />
    </div>
</template>
```

---

## 📊 Этап 4: Основные модули админки

### 4.1 Дашборд

```vue
<!-- resources/js/Pages/Dashboard/Index.vue -->
<template>
    <AdminLayout>
        <Head title="Дашборд" />
        
        <div class="space-y-6">
            <!-- KPI карточки -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <StatsCard 
                    title="Активные проекты"
                    :value="dashboard.active_projects"
                    icon="BuildingOfficeIcon"
                    color="blue"
                />
                <StatsCard 
                    title="Новые клиенты"
                    :value="dashboard.new_clients"
                    icon="UsersIcon"
                    color="green"
                />
                <StatsCard 
                    title="Доходы за месяц"
                    :value="formatCurrency(dashboard.monthly_revenue)"
                    icon="CurrencyDollarIcon"
                    color="yellow"
                />
                <StatsCard 
                    title="Задач в работе"
                    :value="dashboard.tasks_in_progress"
                    icon="ClipboardDocumentListIcon"
                    color="purple"
                />
            </div>
            
            <!-- Графики -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Проекты по статусам">
                    <PieChart :data="dashboard.projects_by_status" />
                </Card>
                
                <Card title="Доходы по месяцам">
                    <LineChart :data="dashboard.monthly_revenue_chart" />
                </Card>
            </div>
            
            <!-- Таблицы -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <Card title="Последние проекты">
                    <ProjectsTable :projects="dashboard.recent_projects" />
                </Card>
                
                <Card title="Активные задачи">
                    <TasksTable :tasks="dashboard.active_tasks" />
                </Card>
            </div>
        </div>
    </AdminLayout>
</template>
```

### 4.2 Управление пользователями

```vue
<!-- resources/js/Pages/Users/Index.vue -->
<template>
    <AdminLayout>
        <Head title="Пользователи" />
        
        <div class="space-y-6">
            <!-- Заголовок и фильтры -->
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-semibold text-gray-900">Пользователи</h1>
                
                <div class="flex space-x-3">
                    <Button 
                        @click="showFilters = !showFilters"
                        variant="outline"
                    >
                        <FunnelIcon class="w-4 h-4" />
                        Фильтры
                    </Button>
                    
                    <Button 
                        @click="$inertia.visit('/admin/users/create')"
                        v-if="can('users.create')"
                    >
                        <PlusIcon class="w-4 h-4" />
                        Добавить пользователя
                    </Button>
                </div>
            </div>
            
            <!-- Фильтры -->
            <FiltersPanel v-show="showFilters" />
            
            <!-- Таблица -->
            <Card>
                <UsersTable 
                    :users="users.data"
                    :pagination="users"
                    @edit="editUser"
                    @delete="deleteUser"
                />
            </Card>
        </div>
    </AdminLayout>
</template>
```

---

## 🔗 Этап 5: Интеграция с 1С

### 5.1 Saloon клиент для 1С

```php
// app/Domain/Integration/OneC/Client/OneCClient.php
namespace App\Domain\Integration\OneC\Client;

use Saloon\Http\Connector;
use Saloon\Http\Auth\BasicAuthenticator;

class OneCClient extends Connector
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $username,
        private readonly string $password
    ) {}

    public function resolveBaseUrl(): string
    {
        return $this->baseUrl;
    }

    protected function defaultAuth(): BasicAuthenticator
    {
        return new BasicAuthenticator($this->username, $this->password);
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    // Методы для работы с данными
    public function getClients(): Collection
    {
        return $this->send(new GetClientsRequest())->collect();
    }

    public function getProjects(): Collection  
    {
        return $this->send(new GetProjectsRequest())->collect();
    }

    public function getEstimates(): Collection
    {
        return $this->send(new GetEstimatesRequest())->collect();
    }
}
```

### 5.2 Сервис синхронизации с 1С

```php
// app/Domain/Integration/OneC/Services/SyncService.php
class SyncService
{
    public function __construct(
        private OneCClient $oneCClient,
        private ClientService $clientService,
        private ProjectService $projectService
    ) {}

    public function syncClients(): void
    {
        try {
            $clients = $this->oneCClient->getClients();
            
            foreach ($clients as $clientData) {
                $this->clientService->syncFromOneC($clientData);
            }
            
            Log::info(__METHOD__ . ' - Clients synced successfully', [
                'count' => $clients->count()
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Sync failed', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
```

### 5.3 Админка для мониторинга интеграций

```vue
<!-- resources/js/Pages/Integrations/OneC.vue -->
<template>
    <AdminLayout>
        <Head title="Интеграция с 1С" />
        
        <div class="space-y-6">
            <!-- Статус подключения -->
            <Card>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-medium">Статус подключения</h3>
                        <p class="text-sm text-gray-500">Последняя проверка: {{ lastCheck }}</p>
                    </div>
                    
                    <div class="flex items-center space-x-2">
                        <div :class="connectionStatusClass" class="w-3 h-3 rounded-full"></div>
                        <span class="text-sm font-medium">{{ connectionStatus }}</span>
                    </div>
                </div>
                
                <div class="mt-4 flex space-x-3">
                    <Button @click="testConnection" :loading="testing">
                        Проверить подключение
                    </Button>
                    
                    <Button @click="runSync" variant="outline" :loading="syncing">
                        Запустить синхронизацию
                    </Button>
                </div>
            </Card>
            
            <!-- История синхронизации -->
            <Card title="История синхронизации">
                <SyncHistoryTable :history="syncHistory" />
            </Card>
            
            <!-- Настройки -->
            <Card title="Настройки интеграции">
                <OneCSettingsForm :settings="settings" @save="saveSettings" />
            </Card>
        </div>
    </AdminLayout>
</template>
```

---

## 📹 Этап 6: Система видеонаблюдения

### 6.1 Модель камер

```php
// app/Domain/Construction/Models/Camera.php
class Camera extends Model
{
    public const FIELD_ID = 'id';
    public const FIELD_PROJECT_ID = 'project_id';
    public const FIELD_NAME = 'name';
    public const FIELD_STREAM_URL = 'stream_url';
    public const FIELD_IS_ACTIVE = 'is_active';

    protected $fillable = [
        self::FIELD_PROJECT_ID,
        self::FIELD_NAME,
        'description',
        self::FIELD_STREAM_URL,
        'recording_enabled',
        self::FIELD_IS_ACTIVE,
    ];

    protected $casts = [
        'recording_enabled' => 'boolean',
        self::FIELD_IS_ACTIVE => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, self::FIELD_PROJECT_ID);
    }
}
```

### 6.2 Админка для управления камерами

```vue
<!-- resources/js/Pages/Projects/Cameras.vue -->
<template>
    <AdminLayout>
        <Head title="Камеры проекта" />
        
        <div class="space-y-6">
            <!-- Список камер -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <CameraCard 
                    v-for="camera in cameras"
                    :key="camera.id"
                    :camera="camera"
                    @edit="editCamera"
                    @delete="deleteCamera"
                    @test-stream="testStream"
                />
            </div>
            
            <!-- Форма добавления -->
            <Card title="Добавить камеру">
                <CameraForm @save="addCamera" />
            </Card>
        </div>
    </AdminLayout>
</template>
```

---

## 🎯 План внедрения (по неделям)

### Неделя 1-2: Инфраструктура
- [x] Установка пакетов и настройка окружения
- [ ] Создание DDD структуры доменов
- [ ] Настройка базы данных и миграций
- [ ] Настройка Inertia.js и Vue.js

### Неделя 3-4: Аутентификация и роли
- [ ] Создание системы ролей и разрешений
- [ ] Форма входа и регистрации
- [ ] Middleware для проверки разрешений
- [ ] Базовый лейаут админки

### Неделя 5-6: Основные модули
- [ ] Управление пользователями
- [ ] Дашборд с аналитикой  
- [ ] Управление проектами
- [ ] Управление клиентами

### Неделя 7-8: Интеграции
- [ ] Настройка Saloon клиента для 1С
- [ ] Сервисы синхронизации данных
- [ ] Админка для мониторинга интеграций
- [ ] Обработка ошибок и логирование

### Неделя 9-10: Видеонаблюдение
- [ ] Модели и миграции для камер
- [ ] Админка для управления камерами
- [ ] Интеграция с видеопотоками
- [ ] Тестирование и оптимизация

### Неделя 11-12: Финализация
- [ ] Тестирование всей системы
- [ ] Документация и README
- [ ] Деплой и настройка продакшна
- [ ] Обучение пользователей

---

## 🔧 Дополнительные задачи

### Безопасность
- [ ] Rate limiting для API
- [ ] CSRF защита
- [ ] XSS фильтрация
- [ ] Audit логи действий

### Производительность  
- [ ] Кеширование запросов
- [ ] Оптимизация N+1 запросов
- [ ] Индексы базы данных
- [ ] Lazy loading компонентов

### Мониторинг
- [ ] Логирование ошибок
- [ ] Метрики производительности
- [ ] Health checks
- [ ] Уведомления об ошибках

---

## 📚 Документация

В процессе разработки будет создана:
- API документация (Swagger)
- Техническая документация архитектуры
- Руководство пользователя
- Инструкции по деплою

---

**Этот план обеспечивает создание полнофункциональной административной панели с учетом всех требований проекта и соблюдением принципов DDD архитектуры.**
