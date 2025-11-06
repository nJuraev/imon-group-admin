# 🔗 Взаимодействие с 1С в CRM проекте

## 📋 Обзор

Документ описывает архитектуру и методы интеграции CRM системы с 1С:Предприятие с акцентом на использование **HTTP REST API** как основного метода взаимодействия.

---

## 🛠 Технологии интеграции с 1С

### Основные протоколы

| Протокол | Сложность настройки | Гибкость | Производительность | Рекомендация |
|----------|-------------------|----------|-------------------|--------------|
| **HTTP REST** | 🟢 Низкая | 🟢 Высокая | 🟢 Высокая | ⭐ **Выбран** |
| OData | 🟡 Средняя | 🟡 Средняя | 🟢 Высокая | Альтернатива |
| SOAP | 🟡 Средняя | 🟡 Средняя | 🟡 Средняя | Устаревший |
| COM | 🔴 Высокая | 🟢 Высокая | 🟢 Высокая | Windows only |
| Файловый обмен | 🟢 Низкая | 🔴 Низкая | 🔴 Низкая | Batch only |

### HTTP REST API в 1С:Предприятие

**Версии поддержки:** 1С:Предприятие 8.3.10+

**Реализованные эндпоинты:**
```http
GET /auth                        # Проверка аутентификации
GET /projects                    # Список всех проектов
GET /project/:id                 # Детали проекта
GET /project/:id/block/:block    # Блок в проекте
GET /room/:id                    # Информация о помещении/недвижимости
POST /counterparty              # Создание контрагента
GET /counterparty/:passport     # Поиск по паспорту
```

**Планируемые к добавлению:**
```http
POST /room/:id/purchase         # Заявка на покупку
POST /room/:id/booking          # Заявка на бронирование
```

**Особенности запросов:**
```http
# Аутентификация через Basic Auth
Authorization: Basic base64(username:password)

# Создание контрагента
POST /counterparty
Content-Type: application/json
{
  "full_name": "Иванов Иван Иванович",
  "address": "г. Душанбе, ул. Ленина, 10",
  "passport": "А1234567",
  "date_of_issue": "2024-01-01",
  "place_of_issue": "МВД Душанбе",
  "phone": "+992900000000"
}
```

---

## ⚙️ Настройка на стороне 1С

### Обязательные действия в 1С

**1. Создание HTTP-сервисов:**
- Конфигуратор → Общие → HTTP-сервисы → Создать
- Указать корневой URL (например: `/api/v1`)
- Создать шаблоны URL для каждого эндпоинта

**2. Реализация методов обработки:**
```1c
// Пример обработчика для получения проектов
Функция ПолучитьПроекты(Запрос)
    Результат = Новый Структура;
    
    Запрос = Новый Запрос;
    Запрос.Текст = "
    |ВЫБРАТЬ
    |    Проекты.Ссылка КАК id,
    |    Проекты.Наименование КАК title,
    |    Проекты.Статус КАК status
    |ИЗ
    |    Справочник.Проекты КАК Проекты";
    
    Результат.Вставить("data", Запрос.Выполнить().Выгрузить());
    
    Возврат Результат;
КонецФункции
```

**3. Создание пользователя для API:**
- Создать отдельного пользователя "crm_api_user"
- Назначить минимальные права доступа к справочникам
- Настроить Basic-аутентификацию

**4. Настройка публикации на веб-сервере:**
- Включить публикацию HTTP-сервисов
- Указать порт и адрес (например: http://1c-server:8080)
- Проверить доступность эндпоинтов

### Подтверждающие источники

**Официальная документация:**
- [v8.1c.ru - REST-интерфейс](https://v8.1c.ru/platforma/rest-interfeys/)
- [1c.ru - Технологическая платформа](https://1c.ru)

**Технические статьи:**
- [Хабр - Интеграция с 1С](https://habr.com/ru/companies/otus/articles/738308/)
- [Koderline - Средства интеграции](https://www.koderline.ru/expert/narabotki/article-sredstva-integratsii-v-konfiguratsii-sistemy-1s-dokumentooborot-kholdinga/)

---

## 💾 Стратегия хранения данных

### Гибридный подход (рекомендуемый)

**Принцип:** Кэширование критичных для UX данных + связь через GUID

#### Что дублировать в CRM базе:

```sql
-- ✅ Кэшировать для производительности
CREATE TABLE clients (
    id BIGSERIAL PRIMARY KEY,
    oneC_guid UUID UNIQUE NOT NULL,    -- Связь с 1С
    name VARCHAR(255) NOT NULL,        -- Кэш из 1С
    inn VARCHAR(12),                   -- Кэш из 1С
    phone VARCHAR(20),                 -- Кэш из 1С
    email VARCHAR(100),                -- Кэш из 1С
    
    -- Метаданные синхронизации
    last_sync_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);

CREATE TABLE projects (
    id BIGSERIAL PRIMARY KEY,
    oneC_guid UUID UNIQUE NOT NULL,
    client_oneC_guid UUID,             -- Связь с клиентом
    
    -- Кэш основных данных из 1С
    title VARCHAR(255) NOT NULL,
    status VARCHAR(50),
    budget DECIMAL(15,2),
    start_date DATE,
    
    -- Локальные данные (только в CRM)
    images JSONB,                      -- Медиа контент
    videos JSONB,                      -- Видео материалы
    internal_notes TEXT,               -- Внутренние заметки
    assigned_users JSONB,              -- Назначенные пользователи
    
    last_sync_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### Что НЕ дублировать (подтягивать по API):

```php
// ❌ Не кэшировать - получать по требованию
- Детальные финансовые отчеты
- Подробные сметы с позициями
- Документооборот
- Real-time остатки материалов
- Операции и проводки
```

### Стратегия синхронизации

**1. Периодическая синхронизация (фоновая):**
```bash
# Каждые 15 минут - обновление основных данных
*/15 * * * * php artisan oneC:sync --incremental

# Раз в день - полная синхронизация
0 2 * * * php artisan oneC:sync --full
```

**2. Ленивая загрузка детальных данных:**
```php
class ProjectService 
{
    public function getProjectDetails(string $projectGuid): array
    {
        // Основные данные из локального кэша
        $project = Project::where('oneC_guid', $projectGuid)->first();
        
        // Детальные данные из 1С при необходимости
        if ($this->needsDetailedData()) {
            $details = $this->oneCClient->getProjectDetails($projectGuid);
            $project->detailed_data = $details;
        }
        
        return $project->toArray();
    }
}
```

**3. Мониторинг синхронизации:**
```sql
-- Таблица логов синхронизации
CREATE TABLE sync_logs (
    id BIGSERIAL PRIMARY KEY,
    entity_type VARCHAR(50),           -- clients, projects, materials
    entity_guid UUID,
    action VARCHAR(20),                -- create, update, delete  
    status VARCHAR(20),                -- success, failed, partial
    error_message TEXT,
    duration_ms INTEGER,
    synced_at TIMESTAMP
);
```

---

## 🏠 Локальная разработка

### Рекомендуемый подход: Мок данные ✅

**Почему НЕ Docker с 1С:**
- ❌ Лицензионные ограничения
- ❌ Нет официальных Docker образов
- ❌ Большой размер образа (3+ GB)
- ❌ Сложная настройка
- ❌ Требует Windows контейнеры для полной функциональности
- ❌ Проблемы с производительностью

**Почему мок данные лучше:**
- ✅ Быстрая разработка без зависимостей
- ✅ Предсказуемые тестовые данные
- ✅ Легкая имитация различных сценариев
- ✅ Независимость от внешних сервисов
- ✅ Простота отладки

### Конфигурация мок данных

**В вашем проекте реализовано (ОБНОВЛЕНО):**

### 🔄 Новая архитектура с поддержкой множественных проектов:

```php
// app/Providers/AppServiceProvider.php

// ✨ Новый клиент для работы с множественными проектами
$this->app->bind(
    OneCProjectClientInterface::class,
    function () {
        return app()->environment('local')
            ? new MockedOneCProjectClient()       // 🎭 Мок для разработки
            : new OneCProjectClient();            // 🔗 Клиент с БД конфигурациями
    }
);

// 🔒 Старый клиент (для совместимости)
$this->app->bind(
    OneCClientInterface::class,
    function () {
        $config = OneCConfigurationDTO::fromConfig();
        
        return app()->environment('local')
            ? new MockedOneCClient($config)
            : new OneCClient($config);
    }
);
```

### 🗃️ Хранение конфигураций в БД:

```sql
-- Таблица onec_connections
CREATE TABLE onec_connections (
    id BIGSERIAL PRIMARY KEY,
    project_code VARCHAR(50) UNIQUE NOT NULL,    -- "aurora_residence"
    project_name VARCHAR(255) NOT NULL,          -- "ЖК Аврора Резиденс"
    base_url VARCHAR(500) NOT NULL,              -- URL API проекта
    username VARCHAR(100) NOT NULL,              -- Логин
    password_encrypted TEXT NOT NULL,            -- Зашифрованный пароль
    timeout INTEGER DEFAULT 30,
    is_active BOOLEAN DEFAULT true,
    last_successful_connection TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### 🎯 Использование нового клиента:

```php
// Инъекция в контроллер/сервис
public function __construct(OneCProjectClientInterface $oneCClient) {}

// Получение проектов из конкретной 1С
$projects = $this->oneCClient->getProjects('aurora_residence');

// Создание контрагента в конкретном проекте
$result = $this->oneCClient->createCounterparty('green_park', $counterpartyData);

// Получение списка всех доступных проектов
$availableProjects = $this->oneCClient->getAvailableProjects();

// Тестирование подключения к конкретному проекту
$isConnected = $this->oneCClient->testConnection('downtown_plaza');
```

### Расширенные возможности моков

**1. Конфигурируемые сценарии:**
```bash
# .env для разработки
ONEC_MOCK_ENABLED=true
ONEC_MOCK_RESPONSE_DELAY=0        # Имитация медленного API
ONEC_MOCK_ERROR_RATE=0           # Процент ошибок (0-100)
ONEC_MOCK_DATA_SIZE=medium       # small/medium/large datasets
```

**2. Реалистичные данные:**
```php
// Генерация данных через Factory
class OneCClientFactory 
{
    public static function generateClients(int $count = 50): array
    {
        return collect(range(1, $count))->map(fn($i) => [
            'id' => "1c-client-{$i:03d}",
            'name' => fake()->company(),
            'inn' => fake()->numerify('##########'),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
            'address' => fake()->address(),
            'created_at' => fake()->dateTimeBetween('-2 years')->format('Y-m-d\TH:i:s\Z'),
        ])->toArray();
    }
}
```

**3. Тестирование различных сценариев:**
```php
// Имитация ошибок, медленных ответов, пустых данных
class MockedOneCClient 
{
    public function getClients(): Collection
    {
        // Имитация медленного API
        if (config('oneC.mock.response_delay') > 0) {
            usleep(config('oneC.mock.response_delay') * 1000);
        }
        
        // Имитация ошибок
        if (rand(1, 100) <= config('oneC.mock.error_rate', 0)) {
            throw new \Exception('Имитация ошибки подключения к 1С');
        }
        
        return collect(OneCClientFactory::generateClients());
    }
}
```

---

## 🎯 HTTP REST API специфика

### Структура запросов к 1С

**Базовые операции:**
```http
# Проверка аутентификации
GET /auth
Authorization: Basic Y3JtX2FwaV91c2VyOnBhc3N3b3Jk

# Получение всех проектов
GET /projects

# Получение конкретного проекта
GET /project/550e8400-e29b-41d4-a716-446655440000

# Получение блока в проекте
GET /project/550e8400-e29b-41d4-a716-446655440000/block/A

# Получение информации о помещении/недвижимости
GET /room/550e8400-e29b-41d4-a716-446655440001

# Создание контрагента
POST /counterparty
Content-Type: application/json
{
  "full_name": "Иванов Иван Иванович",
  "passport": "А1234567",
  "phone": "+992900000000"
}
```

### Адаптация PHP клиента под REST API

**Пример Request класса:**
```php
class GetProjectsRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/projects';
    }
    
    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }
}
```

**Обработка ответов:**
```php
public function getProjects(): Collection
{
    $response = $this->send(new GetProjectsRequest());
    
    if (!$response->successful()) {
        throw new Exception('Failed to get projects from 1C');
    }
    
    // REST API возвращает данные напрямую
    return collect($response->json());
}
```

---

## 🏗 Стратегия хранения данных

### Гибридный подход (кэширование + real-time)

#### Принципы разделения данных:

**🟢 Дублировать в CRM базе (кэш):**
- Основная информация о клиентах (название, ИНН, контакты)
- Список проектов (название, статус, бюджет, даты)
- Справочники (материалы, единицы измерения, статусы)
- Базовые финансовые показатели для дашбордов

**🔴 НЕ дублировать (получать через OData):**
- Детальная финансовая отчетность
- Подробные сметы с позициями
- Документооборот и операции
- Real-time остатки на складах

**🎯 Локальные данные (только в CRM):**
- Пользователи и роли системы
- Медиа файлы (изображения, видео объектов)
- Внутренние заметки и комментарии
- Настройки интерфейса

### Схема синхронизации

```mermaid
graph LR
    A[1С OData] -->|Периодическая синхронизация| B[CRM База]
    B -->|Быстрый доступ| C[UI Dashboard]
    A -->|По требованию| D[Детальные отчеты]
    E[Медиа файлы] -->|Только локально| B
    F[Пользователи] -->|Только локально| B
```

### Реализация синхронизации

**Периодическая синхронизация:**
```php
// app/Jobs/SyncOneCDataJob.php
class SyncOneCDataJob implements ShouldQueue
{
    public function handle(OneCService $oneCService): void
    {
        // Синхронизация основных данных каждые 15 минут
        $oneCService->syncClients();
        $oneCService->syncProjects(); 
        $oneCService->syncMaterials();
    }
}

// В TaskScheduler
Schedule::job(SyncOneCDataJob::class)->everyFifteenMinutes();
```

**Ленивая загрузка деталей:**
```php
class ProjectController 
{
    public function show(Project $project)
    {
        // Основные данные из локального кэша
        $projectData = $project->toArray();
        
        // Детальные данные из 1С по требованию
        $projectData['financial_details'] = Cache::remember(
            "project_financial_{$project->oneC_guid}",
            600, // 10 минут кэш
            fn() => $this->oneCService->getProjectFinancialData($project->oneC_guid)
        );
        
        return Inertia::render('Projects/Show', $projectData);
    }
}
```

---

## 🏠 Локальная разработка

### Использование мок данных (рекомендуемый подход)

**Текущая реализация:**
```php
// Автоматическое переключение через Service Provider
return app()->environment('local')
    ? new MockedOneCClient($config)    // 🎭 Мок для разработки
    : new OneCClient($config);         // 🔗 OData клиент для продакшена
```

### Преимущества мок подхода:

**Скорость разработки:**
- ⚡ Мгновенный отклик API
- 🚀 Независимость от внешних сервисов  
- 🎯 Фокус на UI/UX, а не на интеграции

**Гибкость тестирования:**
- 🧪 Предсказуемые данные
- 🎭 Имитация различных сценариев (ошибки, медленные ответы)
- 🔧 Быстрая адаптация под новые требования

### Улучшения мок данных

**Конфигурация через .env:**
```bash
# .env.local
ONEC_MOCK_ENABLED=true
ONEC_MOCK_RESPONSE_DELAY=0        # мс задержки
ONEC_MOCK_ERROR_RATE=0           # % ошибок (0-100)
ONEC_MOCK_DATA_SIZE=large        # small/medium/large
```

**Реалистичные тестовые данные:**
```php
class OneCMockDataGenerator
{
    public static function generateProjects(int $count = 20): array
    {
        return collect(range(1, $count))->map(function ($i) {
            return [
                'id' => "1c-project-{$i:03d}",
                'title' => fake()->sentence(3) . " (Объект {$i})",
                'client_guid' => "1c-client-" . str_pad((string)rand(1, 10), 3, '0', STR_PAD_LEFT),
                'status' => fake()->randomElement(['planning', 'in_progress', 'completed', 'on_hold']),
                'budget' => fake()->numberBetween(1000000, 50000000),
                'start_date' => fake()->dateTimeBetween('-1 year', '+6 months')->format('Y-m-d'),
                'address' => fake()->address(),
                'completion_percentage' => fake()->numberBetween(0, 100),
            ];
        })->toArray();
    }
}
```

---

## 🚀 Практические команды

### 🎨 Управление проектами 1С через админ-панель:

**Веб-интерфейс:** `/admin/onec/connections`

**Возможности:**
- ➕ Добавление новых подключений с валидацией
- 📊 Просмотр всех проектов в удобной таблице
- 🔍 Тестирование подключений с визуальными результатами  
- ⚡ Быстрая активация/деактивация проектов
- ✏️ Редактирование настроек подключений
- 🗑️ Безопасное удаление с подтверждением
- 📈 Мониторинг статусов и времени последних подключений

### 🏠 Разработка с моками:
```bash
# Запуск локального окружения
docker-compose up -d

# Запуск миграций для создания таблицы конфигураций
docker-compose exec app php artisan migrate

# Заполнение тестовых данных
docker-compose exec app php artisan db:seed --class=OneCConnectionsSeeder

# Тестирование мок данных через админ-панель
# Откройте /admin/onec/connections и нажмите "Тестировать все"
```

### 🔧 Настройка продакшен 1С:

**1. Подготовка данных подключений:**
```bash
# Environment variables (опционально для сидера):
ONEC_AURORA_URL=http://1c-aurora-server:8080
ONEC_AURORA_USERNAME=crm_api_user
ONEC_AURORA_PASSWORD=secure_password_123

ONEC_GREEN_PARK_URL=http://1c-greenpark-server:8080
ONEC_GREEN_PARK_USERNAME=crm_api_user
ONEC_GREEN_PARK_PASSWORD=secure_password_456
```

**2. Настройка через админ-панель:**
- Перейти в `/admin/onec/connections`
- Добавить подключения через форму
- Протестировать каждое подключение
- Активировать нужные проекты

**3. Синхронизация (если используется старый клиент):**
```bash
# Первичная синхронизация
php artisan oneC:sync --full

# Автоматическая синхронизация
php artisan schedule:work
```

---

## 🎯 Итоговые рекомендации

### Для вашего CRM проекта:

1. **Используйте HTTP REST API** как основной протокол интеграции
2. **Кэшируйте основные данные** для быстрого UI
3. **Используйте моки** для локальной разработки
4. **Храните медиа локально** в CRM системе
5. **Подтягивайте детали** по требованию через REST API

### План реализации (ОБНОВЛЕН):

1. **Этап 1:** ✅ HTTP-сервисы созданы в 1С (выполнено 1С программистом)
2. **Этап 2:** ✅ Адаптация PHP клиента под множественные проекты  
3. **Этап 3:** ✅ Реализация БД-хранения конфигураций с шифрованием
4. **Этап 4:** ✅ Создание админ-панели управления проектами
5. **Этап 5:** 🔄 Добавление методов для заявок (покупка/бронирование)
6. **Этап 6:** 🔄 Реализация гибридной схемы хранения 
7. **Этап 7:** 🔄 Настройка автоматической синхронизации
8. **Этап 8:** 🔄 Тестирование и оптимизация

### 🆕 Новые возможности:

**✅ Завершено:**
- Поддержка множественных 1С проектов
- Безопасное хранение паролей (шифрование)
- Админ-панель для управления проектами
- Мок-клиент для всех проектов
- Кэширование подключений
- Логирование последних успешных подключений

**🔄 В процессе:**
- Автоматическая синхронизация данных между проектами
- Расширенные метрики и мониторинг подключений
- Уведомления о проблемах с подключениями

### Текущие эндпоинты:

**Реализованные:**
- `GET /auth` - проверка аутентификации
- `GET /projects` - список проектов
- `GET /project/:id` - детали проекта
- `GET /project/:id/block/:block` - блок в проекте
- `GET /room/:id` - информация о помещении/недвижимости
- `POST /counterparty` - создание контрагента
- `GET /counterparty/:passport` - поиск по паспорту

**Требуется добавить:**
- `POST /room/:id/purchase` - заявка на покупку
- `POST /room/:id/booking` - заявка на бронирование

**Результат:** Быстрая CRM система с актуальными данными из 1С через простые REST API эндпоинты.


