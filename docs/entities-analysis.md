# Анализ сущностей CRM системы недвижимости

**Анализ на основе сайта конкурента:** https://tojsokhtmon.tj/  
**Дата анализа:** 30 декабря 2024  
**Компания-конкурент:** ООО СК «Точ Сохтмон»  

## 🏗️ Полиморфная архитектура недвижимости

### 1. Properties (Промежуточная таблица недвижимости) 🔗
**Описание:** Единая таблица для всех типов недвижимости с полиморфной связью

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | 1 |
| `external_id` | uuid | GUID из 1С (unique) | "550e8400-e29b-41d4-a716-446655440001" |
| `project_id` | foreign_key | ID жилого комплекса | |
| `property_type` | enum | Тип недвижимости | apartment, commercial, parking, storage, penthouse |
| `block` | string | Блок/корпус | "Блок А" |
| `area` | decimal | Площадь (м²) | 65.5 |
| `floor` | int | Этаж | 5 |
| `price_per_sqm` | decimal | Цена за м² | 687.02 |
| `status` | enum | Общий статус | available, reserved, sold |
| `propertyable_id` | int | ID в специфичной таблице | 123 |
| `propertyable_type` | string | Класс модели | "App\\Models\\Apartment" |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 2. Projects (Жилые комплексы)
**Описание:** Основная сущность - жилые комплексы/проекты компании

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | 1 |
| `external_id` | uuid | GUID из 1С (unique) | "550e8400-e29b-41d4-a716-446655440000" |
| `name` | string | Название жилого комплекса | "ЖК Тавхид Молл" |
| `class_type` | enum | Класс жилья | Комфорт, Комфорт+, Бизнес класс |
| `finishing_type` | enum | Тип отделки | White box, Без отделки, Дом сдан |
| `address` | string | Адрес объекта | "Пр. Исмоили Сомони" |
| `governing_body_order` | string | Приказ/разрешение управляющего органа | "Приказ №123 от 01.01.2024" |
| `city_id` | foreign_key | ID города | |
| `contractor_id` | foreign_key | ID подрядчика | |
| `apartments_count` | int | Количество квартир | 359 |
| `price_from` | decimal | Цена от (USD) | 900.00 |
| `delivery_quarter` | date | Срок сдачи | "Q4 2025" |
| `status` | enum | Статус проекта | В строительстве, Сдан, Распродано |
| `logo` | string | Путь к логотипу проекта | "/images/projects/logo.png" |
| `description` | text | Описание проекта | |
| `location_coordinates` | json | GPS координаты | {"lat": 40.2831, "lng": 69.6317} |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 3. Apartment Details (Детали квартир)
**Описание:** Специфичные поля для квартир (связь через Properties)

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `room_count` | int | Количество комнат | 1, 2, 3, 4+ |
| `layout_image` | string | Изображение планировки | "/layouts/apt123.jpg" |
| `apartment_number` | string | Номер квартиры | "5-45" |
| `has_balcony` | boolean | Наличие балкона | true |
| `view_type` | enum | Тип вида | Двор, Улица, Парк |
| `finishing_status` | enum | Статус отделки | Черновая, Чистовая, Дизайнерская |
| `entrance_number` | int | Номер подъезда | 2 |
| `ceiling_height` | decimal | Высота потолков (м) | 2.7 |

### 4. Commercial Details (Детали коммерческих помещений) - 🚧 ОТЛОЖЕНО
**Описание:** Специфичные поля для коммерческой недвижимости  
**Статус:** Функционал отложен на более поздние этапы разработки

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `commercial_type` | enum | Тип помещения | shop, office, restaurant, warehouse |
| `rental_yield` | decimal | Потенциальная доходность (%) | 12.5 |
| `ceiling_height` | decimal | Высота потолков (м) | 3.2 |
| `has_separate_entrance` | boolean | Отдельный вход | true |
| `has_parking_included` | boolean | Включенная парковка | true |
| `utilities_included` | json | Включенные коммунальные услуги | ["electricity", "water"] |
| `loading_dock` | boolean | Погрузочная зона | false |
| `security_system` | boolean | Система безопасности | true |

### 5. Parking Details (Детали машиномест)
**Описание:** Специфичные поля для парковочных мест

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `level` | enum | Уровень парковки | underground, ground, roof |
| `space_number` | string | Номер места | "P1-045" |
| `parking_type` | enum | Тип места | standard, disabled, electric |
| `dimensions` | json | Размеры места | {"width": 2.5, "length": 5.0} |
| `has_charging_station` | boolean | Зарядная станция | false |
| `access_card_required` | boolean | Нужна карта доступа | true |
| `covered` | boolean | Крытое место | true |

### 6. Storage Details (Детали кладовых) - 🚧 ОТЛОЖЕНО
**Описание:** Специфичные поля для кладовых помещений  
**Статус:** Функционал отложен на более поздние этапы разработки

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `storage_number` | string | Номер кладовой | "S-102" |
| `security_level` | enum | Уровень безопасности | basic, enhanced, premium |
| `climate_control` | boolean | Климат-контроль | false |
| `has_shelving` | boolean | Наличие стеллажей | true |
| `access_hours` | json | Часы доступа | {"start": "08:00", "end": "22:00"} |
| `power_outlet` | boolean | Электрическая розетка | false |

### 7. Penthouse Details (Детали пентхаусов)
**Описание:** Специфичные поля для пентхаусов

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `terrace_area` | decimal | Площадь террасы (м²) | 45.0 |
| `room_count` | int | Количество комнат | 4 |
| `amenities` | json | Удобства | ["jacuzzi", "fireplace", "bbq"] |
| `private_elevator` | boolean | Частный лифт | true |
| `rooftop_access` | boolean | Доступ на крышу | true |
| `panoramic_windows` | boolean | Панорамные окна | true |
| `smart_home` | boolean | Умный дом | true |
| `wine_cellar` | boolean | Винный погреб | false |

---

## 🔗 Архитектура полиморфной связи

### Принцип работы:

```php
// 1. Общие данные в Properties (промежуточная таблица)
Property {
    id: 1,
    external_id: "guid-from-1c",
    property_type: "apartment",
    area: 85.5,
    price: 65000,
    propertyable_id: 123,           // -> apartments_details.id
    propertyable_type: "Apartment"  // Laravel морфинг
}

// 2. Специфичные данные в деталях
ApartmentDetails {
    id: 123,
    room_count: 3,
    has_balcony: true,
    apartment_number: "5-45"
}

// 3. Связь через Laravel полиморфизм
$property = Property::find(1);
$apartment = $property->propertyable; // Автоматически получаем ApartmentDetails
```

### Преимущества:
- ✅ **Единая точка для всех запросов** по недвижимости
- ✅ **Простые связи** с бронированиями, турами, аналитикой  
- ✅ **Упрощенная интеграция с 1С** через единую таблицу
- ✅ **Строгая типизация** специфичных полей
- ✅ **Производительность** благодаря индексам на общих полях

## 📢 Контент и маркетинг

### 8. News (Новости) - пока не делаем
**Описание:** Новостной контент компании

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `title` | string | Заголовок новости | "Старт продаж в ЖК «Ободи»" |
| `slug` | string | URL-slug | "start-prodazh-zhk-obodi" |
| `content` | text | Полный текст новости | |
| `excerpt` | text | Краткое описание | |
| `featured_image` | string | Главное изображение | |
| `category` | enum | Категория | Новости компании, Акции, События |
| `is_featured` | boolean | Рекомендуемая новость | true |
| `views_count` | int | Количество просмотров | 1250 |
| `published_at` | timestamp | Дата публикации | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 9. Promotions (Акции) - пока не делаем
**Описание:** Специальные предложения и акции

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `title` | string | Название акции | "3 года без процентов" |
| `description` | text | Описание акции | |
| `discount_percent` | decimal | Процент скидки | 15.0 |
| `start_date` | date | Дата начала | 2024-01-01 |
| `end_date` | date | Дата окончания | 2024-12-31 |
| `applicable_projects` | json | Применимые проекты | [1, 3, 5] |
| `terms_and_conditions` | text | Условия акции | |
| `is_active` | boolean | Активная акция | true |
| `featured_image` | string | Изображение акции | |
| `max_discount_amount` | decimal | Максимальная сумма скидки | 50000.00 |

## 🏢 Компания и продажи

### 10. Company Info (Информация о компании) - пока не делаем
**Описание:** Корпоративная информация

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (unique) | "550e8400-e29b-41d4-a716-446655440009" |
| `name` | string | Название компании | "Точ Сохтмон" |
| `legal_name` | string | Полное юридическое название | "ООО СК «Точ Сохтмон»" |
| `founded_year` | int | Год основания | 2018 |
| `license_number` | string | Номер лицензии | "№0005795" |
| `license_date` | date | Дата выдачи лицензии | 2022-12-06 |
| `description` | text | Описание компании | |
| `mission` | text | Миссия компании | |
| `video_url` | string | Корпоративное видео | |
| `achievements` | json | Достижения компании | |
| `certifications` | json | Сертификаты и награды | |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |

### 11. Sales Offices (Офисы продаж)
**Описание:** Офисы продаж компании

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `name` | string | Название офиса | "Центральный офис продаж" |
| `address` | string | Адрес офиса | "г. Худжанд, 13 мкр, д.9А" |
| `phone` | string | Телефон | "5060" |
| `email` | string | Email | "sales@tojsokhtmon.tj" |
| `working_hours` | json | Часы работы | {"mon-fri": "9:00-18:00"} |
| `coordinates` | json | GPS координаты | {"lat": 40.2831, "lng": 69.6317} |
| `is_main` | boolean | Главный офис | true |
| `manager_count` | int | Количество менеджеров | 8 |
| `languages` | json | Языки обслуживания | ["tj", "ru", "en"] |

### 12. Lead Forms (Заявки/Лиды) - пока не делаем
**Описание:** Заявки потенциальных клиентов

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (nullable) | "550e8400-e29b-41d4-a716-446655440011" |
| `name` | string | Имя клиента | "Алиджон Назаров" |
| `phone` | string | Номер телефона | "+992 92 123 4567" |
| `email` | string | Email (optional) | "client@example.com" |
| `interest_type` | enum | Тип интереса | Квартира, Коммерция, Паркинг, Кладовая |
| `project_id` | foreign_key | Интересующий проект | 3 |
| `property_id` | foreign_key | Конкретная недвижимость (optional) | 123 |
| `budget_range` | json | Бюджетный диапазон | {"min": 50000, "max": 80000} |
| `message` | text | Дополнительное сообщение | |
| `source` | string | Источник заявки | "сайт", "реклама", "соцсети" |
| `status` | enum | Статус обработки | Новая, В обработке, Связались, Закрыта |
| `manager_id` | foreign_key | Ответственный менеджер | |
| `follow_up_date` | datetime | Дата следующего контакта | |
| `created_at` | timestamp | Дата создания заявки | |

### 13. Payment Plans (Планы рассрочки)
**Описание:** Схемы оплаты и рассрочки

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (unique) | "550e8400-e29b-41d4-a716-446655440012" |
| `name` | string | Название плана | "3 года без процентов" |
| `duration_months` | int | Срок рассрочки (месяцы) | 36 |
| `down_payment_percent` | decimal | Первоначальный взнос (%) | 0.0 |
| `interest_rate` | decimal | Процентная ставка (%) | 0.0 |
| `applicable_property_types` | json | Применимые типы недвижимости | ["apartment", "commercial"] |
| `terms` | text | Условия плана | |
| `is_active` | boolean | Активный план | true |
| `min_property_price` | decimal | Минимальная стоимость объекта | 30000.00 |
| `max_property_price` | decimal | Максимальная стоимость объекта | 150000.00 |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |

### 14. Client Bookings (Бронирования)
**Описание:** Бронирования недвижимости клиентами

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (nullable) | "550e8400-e29b-41d4-a716-446655440013" |
| `client_id` | foreign_key | ID клиента | |
| `property_id` | foreign_key | ID из Properties (полиморфная связь) | 123 |
| `booking_date` | timestamp | Дата бронирования | |
| `reservation_fee` | decimal | Сумма брони | 5000.00 |
| `payment_plan_id` | foreign_key | План оплаты | |
| `total_price` | decimal | Общая стоимость | 65000.00 |
| `status` | enum | Статус бронирования | Забронировано, Оплачено, Отменено |
| `expires_at` | timestamp | Срок действия брони | |
| `contract_number` | string | Номер договора | "DOG-2024-001" |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |

## 🎥 ИННОВАЦИОННЫЕ ФИШКИ

### 15. Live Cameras (Live-камеры)
**Описание:** Камеры для просмотра строительства в реальном времени

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `project_id` | foreign_key | ID проекта | |
| `camera_name` | string | Название камеры | "Фасад - Восточная сторона" |
| `rtmp_url` | string | RTMP поток | "rtmp://stream.server.com/live/cam1" |
| `hls_url` | string | HLS поток для веб | "https://stream.server.com/cam1.m3u8" |
| `position` | enum | Позиция камеры | Фасад, Двор, Стройплощадка, Общий_вид |
| `is_active` | boolean | Активна ли камера | true |
| `quality` | enum | Качество видео | HD, FullHD, 4K |

### 17. Virtual Tours (360° туры)
**Описание:** Виртуальные туры по объектам

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `project_id` | foreign_key | ID проекта | |
| `property_id` | foreign_key | ID недвижимости из Properties (optional) | 123 |
| `tour_name` | string | Название тура | "3-комнатная квартира 85м²" |
| `tour_url` | string | URL тура | "https://tours.site.com/tour1" |
| `preview_image` | string | Превью изображение | |
| `hotspots_count` | int | Количество интерактивных точек | 12 |
| `room_sequence` | json | Порядок обхода комнат | |
| `tour_type` | enum | Тип тура | Квартира, Лобби, Двор, Крыша |
| `creation_date` | date | Дата создания тура | |
| `is_featured` | boolean | Рекомендуемый тур | false |
| `device_compatibility` | json | Совместимость с устройствами | ["VR", "mobile", "desktop"] |
| `duration_minutes` | int | Примерная длительность (мин) | 8 |

### 18. Tour Scenes (Сцены виртуальных туров)
**Описание:** Отдельные сцены/комнаты в турах

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `tour_id` | foreign_key | ID тура | |
| `scene_name` | string | Название сцены | "Гостиная" |
| `panorama_image` | string | 360° изображение | "/tours/scene1.jpg" |
| `scene_order` | int | Порядок в туре | 1 |
| `initial_view` | json | Начальные углы обзора | {"yaw": 0, "pitch": 0} |
| `scene_type` | enum | Тип сцены | Room, Exterior, Common_Area |
| `room_area` | decimal | Площадь комнаты (м²) | 25.5 |

### 19. Tour Hotspots (Интерактивные точки)
**Описание:** Интерактивные элементы в турах

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `scene_id` | foreign_key | ID сцены | |
| `hotspot_type` | enum | Тип точки | Navigation, Info, Media, Link |
| `position_x` | decimal | X координата на панораме | 0.5 |
| `position_y` | decimal | Y координата на панораме | 0.3 |
| `title` | string | Заголовок точки | "Перейти в спальню" |
| `description` | text | Описание (optional) | |
| `target_scene_id` | foreign_key | Целевая сцена для навигации | |
| `media_url` | string | Медиа файл (optional) | |
| `external_link` | string | Внешняя ссылка (optional) | |
| `icon_type` | enum | Тип иконки | Arrow, Info, Play, Link |
| `animation_type` | enum | Тип анимации | Pulse, Rotate, Fade |

---

## 💡 Ключевые особенности вашего проекта

### 🔥 **Конкурентные преимущества:**

1. **Live-мониторинг строительства** - уникальная возможность наблюдать за прогрессом в реальном времени
2. **Интерактивные 360° туры** - полное погружение в будущую недвижимость

---

## 🔗 Интеграция с 1С:Предприятие

### Поля external_id для синхронизации

Во всех основных бизнес-сущностях добавлено поле `external_id` типа UUID для связи с данными из 1С:

#### ✅ **Сущности с обязательной связью с 1С:**
- **Properties** - основная таблица недвижимости (промежуточная)
- **Projects** - проекты как объекты строительства в 1С
- **Payment Plans** - как справочник условий оплаты в 1С
- **Company Info** - как организация в 1С

#### 🔄 **Сущности с опциональной связью с 1С:**
- **Lead Forms** - заявки могут создаваться как документы в 1С
- **Client Bookings** - бронирования могут быть документами продаж в 1С

#### 🏠 **Локальные сущности (без связи с 1С):**
- **Apartment/Commercial/Parking/Storage/Penthouse Details** - специфичные поля типов
- **Live Cameras** - уникальный функционал CRM
- **Virtual Tours** - инновационная фишка
- **Analytics/Statistics** - метрики веб-платформы
- **Media Storage** - техническая инфраструктура

### Стратегия синхронизации

```sql
-- Промежуточная таблица недвижимости
CREATE TABLE properties (
    id BIGSERIAL PRIMARY KEY,
    external_id UUID UNIQUE NOT NULL,     -- GUID из 1С
    project_id BIGINT NOT NULL,           -- Связь с проектом
    property_type VARCHAR(20) NOT NULL,   -- apartment, commercial, etc
    block VARCHAR(50),                    -- Блок/корпус
    area DECIMAL(8,2) NOT NULL,          -- Площадь
    floor INTEGER,                        -- Этаж
    price DECIMAL(12,2) NOT NULL,        -- Цена
    price_per_sqm DECIMAL(8,2),          -- Цена за м²
    status VARCHAR(20) DEFAULT 'available', -- Статус
    
    -- Полиморфная связь
    propertyable_id BIGINT NOT NULL,      -- ID детальной записи
    propertyable_type VARCHAR(100) NOT NULL, -- Класс модели
    
    last_sync_at TIMESTAMP,               -- Синхронизация с 1С
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (project_id) REFERENCES projects(id)
);

-- Детальные таблицы для каждого типа
CREATE TABLE apartment_details (
    id BIGSERIAL PRIMARY KEY,
    room_count INTEGER NOT NULL,
    apartment_number VARCHAR(20),
    has_balcony BOOLEAN DEFAULT false,
    view_type VARCHAR(20),
    finishing_status VARCHAR(30)
);

CREATE TABLE commercial_details (
    id BIGSERIAL PRIMARY KEY,
    commercial_type VARCHAR(30) NOT NULL,
    rental_yield DECIMAL(5,2),
    ceiling_height DECIMAL(3,1),
    has_separate_entrance BOOLEAN DEFAULT false
);

-- Индексы для производительности
CREATE INDEX idx_properties_external_id ON properties(external_id);
CREATE INDEX idx_properties_project_type ON properties(project_id, property_type);
CREATE INDEX idx_properties_polymorphic ON properties(propertyable_type, propertyable_id);
```

### Рекомендации по использованию:

1. **external_id** - всегда UUID формат для совместимости с 1С
2. **Unique constraints** - предотвращают дублирование при синхронизации  
3. **Полиморфная связь** - Properties как единая точка входа для всех типов
4. **Индексы** - для быстрого поиска при синхронизации
5. **last_sync_at** - отслеживание актуальности данных

### Laravel модели для полиморфной архитектуры:

```php
// Основная модель - промежуточная таблица
class Property extends Model
{
    protected $fillable = [
        'external_id', 'project_id', 'property_type', 
        'block', 'area', 'floor', 'price', 'status'
    ];
    
    // Полиморфная связь к деталям
    public function propertyable()
    {
        return $this->morphTo();
    }
    
    // Связь с проектом
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
    
    // Бронирования через Properties
    public function bookings()
    {
        return $this->hasMany(ClientBooking::class);
    }
    
    // Туры через Properties  
    public function virtualTours()
    {
        return $this->hasMany(VirtualTour::class);
    }
}

// Детальные модели
class ApartmentDetail extends Model
{
    protected $table = 'apartment_details';
    
    public function property()
    {
        return $this->morphOne(Property::class, 'propertyable');
    }
}

class CommercialDetail extends Model
{
    protected $table = 'commercial_details';
    
    public function property()
    {
        return $this->morphOne(Property::class, 'propertyable');
    }
}
```

Подробнее о стратегии интеграции см. в [docs/взаимодействие-с-1с.md](взаимодействие-с-1с.md)

---

## 👥 АДМИНИСТРИРОВАНИЕ И КЛИЕНТЫ

### 20. Clients (Клиенты)
**Описание:** Основная таблица клиентов с возможностью входа в ЛК и медиа-файлами

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (nullable) | "550e8400-e29b-41d4-a716-446655440020" |
| `user_id` | foreign_key | Связь с User для ЛК (nullable) | 45 |
| `first_name` | string | Имя | "Алиджон" |
| `last_name` | string | Фамилия | "Назаров" |
| `middle_name` | string | Отчество (nullable) | "Файзуллоевич" |
| `phone` | string | Номер телефона (unique) | "+992 92 123 4567" |
| `email` | string | Email (nullable) | "client@example.com" |
| `city_id` | foreign_key | ID города | |
| `passport_series` | string | Серия паспорта | "AB1234567" |
| `passport_authority` | string | Орган выдачи паспорта | "МВД Согдийской области" |
| `passport_issued_date` | date | Дата выдачи паспорта | 2020-05-15 |
| `tax_id` | string | ИНН (nullable) | "123456789012" |
| `gender` | enum | Пол | male, female |
| `birth_date` | date | Дата рождения | 1985-03-20 |
| `notes` | text | Примечание (nullable) | "VIP клиент" |
| `sms_notifications_enabled` | boolean | SMS уведомления включены | true |
| `status` | enum | Статус клиента | active, inactive, blocked |
| `source` | string | Источник привлечения | "сайт", "реклама", "рекомендация" |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

**Медиа-файлы:** Используется Spatie Media Library для хранения документов клиента (паспорт, справки и т.д.)

### 21. Property Types (Типы недвижимости)
**Описание:** Справочник типов недвижимости для фильтрации и группировки

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (unique) | "550e8400-e29b-41d4-a716-446655440021" |
| `name` | string | Название типа | "Квартиры", "Коммерческая недвижимость" |
| `slug` | string | URL-slug | "apartments", "commercial" |
| `description` | text | Описание типа (nullable) | "Жилая недвижимость для проживания" |
| `icon` | string | Иконка типа (nullable) | "apartment.svg" |
| `sort_order` | int | Порядок сортировки | 1 |
| `is_active` | boolean | Активный тип | true |
| `properties_count` | int | Количество объектов (computed) | 359 |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 22. Cities (Города)
**Описание:** Справочник городов для клиентов и проектов

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `name` | string | Название города | "Худжанд", "Душанбе" |
| `region` | string | Область/регион | "Согдийская область" |
| `country_code` | string | Код страны | "TJ" |
| `timezone` | string | Часовой пояс | "Asia/Dushanbe" |
| `is_active` | boolean | Активный город | true |

---

## 💰 ПРОДАЖИ И ФИНАНСЫ

### 23. Sales (Продажи)
**Описание:** Основная таблица продаж недвижимости с полным циклом документооборота

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (nullable) | "550e8400-e29b-41d4-a716-446655440022" |
| `project_id` | foreign_key | ID проекта | |
| `property_id` | foreign_key | ID недвижимости (Properties) | 123 |
| `client_id` | foreign_key | ID клиента | |
| `manager_id` | foreign_key | ID менеджера (User) | |
| `contract_number` | int | Номер договора | 2024001 |
| `price_per_sqm` | decimal | Цена за м² на момент продажи | 687.02 |
| `total_price` | decimal | Итоговая цена | 65000.00 |
| `discount_amount` | decimal | Сумма скидки (nullable) | 5000.00 |
| `final_price` | decimal | Финальная цена после скидки | 60000.00 |
| `sale_date` | date | Дата продажи | 2024-01-15 |
| `payment_plan_id` | foreign_key | План рассрочки (nullable) | |
| `down_payment` | decimal | Первоначальный взнос | 20000.00 |
| `monthly_payment` | decimal | Ежемесячный платеж | 1111.11 |
| `remaining_balance` | decimal | Остаток к доплате (computed) | 40000.00 |
| `status` | enum | Статус продажи | draft, contract_signed, in_payment, completed, cancelled |
| `commission_rate` | decimal | Ставка комиссии (%) | 2.5 |
| `commission_amount` | decimal | Сумма комиссии | 1625.00 |
| `commission_paid` | boolean | Комиссия выплачена | false |
| `expected_completion_date` | date | Ожидаемая дата завершения | 2027-01-15 |
| `contract_signed_at` | timestamp | Дата подписания договора | |
| `notes` | text | Комментарий (nullable) | "Клиент запросил отсрочку" |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 24. Payment Schedules (График платежей)
**Описание:** Плановые платежи по продажам с детальной информацией

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатель | |
| `sale_id` | foreign_key | ID продажи | |
| `payment_number` | int | Номер платежа по порядку | 1 |
| `scheduled_date` | date | Плановая дата платежа | 2024-02-15 |
| `scheduled_amount` | decimal | Плановая сумма | 5000.00 |
| `description` | string | Описание платежа | "Ежемесячный платеж №1" |
| `payment_type` | enum | Тип платежа | down_payment, monthly, final, penalty |
| `due_date` | date | Крайний срок оплаты | 2024-02-20 |
| `penalty_rate` | decimal | Ставка пени за просрочку (%) | 0.1 |
| `status` | enum | Статус | pending, paid, overdue, cancelled, partial |
| `paid_amount` | decimal | Фактически оплачено | 0.00 |
| `remaining_amount` | decimal | Остаток к доплате | 5000.00 |
| `overdue_days` | int | Дней просрочки (computed) | 0 |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 25. Payments (Фактические платежи)
**Описание:** Реальные поступления денег от клиентов с детальным учетом

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (nullable) | "550e8400-e29b-41d4-a716-446655440023" |
| `sale_id` | foreign_key | ID продажи | |
| `payment_schedule_id` | foreign_key | ID планового платежа (nullable) | |
| `cash_order_id` | foreign_key | ID ПКО (nullable) | |
| `payment_date` | date | Дата фактического платежа | 2024-02-14 |
| `amount` | decimal | Сумма платежа | 5000.00 |
| `payment_method` | enum | Способ оплаты | cash, bank_transfer, card, crypto |
| `transaction_reference` | string | Номер транзакции (nullable) | "TXN123456789" |
| `bank_name` | string | Название банка (nullable) | "Амонатбонк" |
| `account_number` | string | Номер счета (nullable) | "1234567890" |
| `received_by` | foreign_key | Кто принял платеж (User) | |
| `currency` | string | Валюта | "USD", "TJS" |
| `exchange_rate` | decimal | Курс валют (nullable) | 10.85 |
| `amount_in_base_currency` | decimal | Сумма в базовой валюте | 54250.00 |
| `penalty_amount` | decimal | Сумма пени (nullable) | 0.00 |
| `is_penalty_payment` | boolean | Платеж пени | false |
| `receipt_number` | string | Номер квитанции (nullable) | "RECEIPT-001" |
| `notes` | text | Примечание (nullable) | |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 26. Documents (Документы)
**Описание:** Универсальная таблица для всех документов системы (договоры, справки, ПКО файлы)

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `documentable_id` | int | ID связанной сущности | 123 |
| `documentable_type` | string | Тип сущности | "App\\Models\\Sale" |
| `document_type` | enum | Тип документа | contract, certificate, invoice, agreement, receipt |
| `document_number` | string | Номер документа | "DOG-2024-001" |
| `title` | string | Название документа | "Договор купли-продажи квартиры" |
| `file_path` | string | Путь к файлу | "/documents/contracts/2024/001.docx" |
| `file_size` | int | Размер файла (bytes) | 2048576 |
| `mime_type` | string | MIME тип файла | "application/vnd.openxmlformats-officedocument.wordprocessingml.document" |
| `template_id` | foreign_key | ID шаблона (nullable) | |
| `generated_at` | timestamp | Дата генерации | |
| `signed_at` | timestamp | Дата подписания (nullable) | |
| `status` | enum | Статус документа | draft, generated, signed, archived, cancelled |
| `version` | int | Версия документа | 1 |
| `metadata` | json | Дополнительные данные | {"pages": 5, "signers": ["client", "manager"]} |
| `created_by` | foreign_key | Кто создал (User) | |
| `approved_by` | foreign_key | Кто утвердил (User, nullable) | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 27. Document Templates (Шаблоны документов)
**Описание:** Шаблоны для автоматической генерации документов

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `name` | string | Название шаблона | "Договор купли-продажи квартиры" |
| `document_type` | enum | Тип документа | contract, certificate, invoice, agreement |
| `template_path` | string | Путь к файлу шаблона | "/templates/contract_apartment.docx" |
| `variables` | json | Переменные для подстановки | ["client_name", "property_address", "total_price"] |
| `description` | text | Описание шаблона | |
| `is_active` | boolean | Активный шаблон | true |
| `version` | string | Версия шаблона | "v2.1" |
| `created_by` | foreign_key | Кто создал (User) | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

### 28. Cash Orders (ПКО - Приходные кассовые ордера)
**Описание:** Кассовые ордера для учета поступлений с возможностью группировки платежей

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `external_id` | uuid | GUID из 1С (nullable) | "550e8400-e29b-41d4-a716-446655440024" |
| `pko_number` | string | Номер ПКО (unique) | "ПКО-2024-001" |
| `issue_date` | date | Дата составления | 2024-01-15 |
| `total_amount` | decimal | Общая сумма ПКО | 25000.00 |
| `currency` | string | Валюта | "USD", "TJS" |
| `payer_name` | string | Плательщик | "Назаров А.Ф." |
| `payer_passport` | string | Паспорт плательщика (nullable) | "AB1234567" |
| `purpose` | text | Назначение платежа | "Оплата по договору №2024001" |
| `cashier_id` | foreign_key | Кассир (User) | |
| `approved_by` | foreign_key | Утвердил (User) | |
| `sales_office_id` | foreign_key | Офис продаж | |
| `status` | enum | Статус ПКО | draft, issued, cancelled, archived |
| `file_path` | string | Путь к файлу ПКО (nullable) | "/documents/pko/2024/001.pdf" |
| `is_correction` | boolean | Исправительный ПКО | false |
| `corrects_pko_id` | foreign_key | Исправляет ПКО (nullable) | |
| `fiscal_receipt_number` | string | Номер фискального чека (nullable) | "FN123456789" |
| `notes` | text | Примечание (nullable) | |
| `last_sync_at` | timestamp | Последняя синхронизация с 1С | |
| `created_at` | timestamp | Дата создания | |
| `updated_at` | timestamp | Дата обновления | |

---

## 🔗 СВЯЗИ И ДОПОЛНИТЕЛЬНЫЕ ТАБЛИЦЫ

### 29. Cash Order Payments (Связь ПКО с платежами)
**Описание:** Many-to-many связь между ПКО и платежами (один ПКО может включать несколько платежей)

| Поле | Тип | Описание | Пример |
|------|-----|----------|--------|
| `id` | int | Уникальный идентификатор | |
| `cash_order_id` | foreign_key | ID ПКО | |
| `payment_id` | foreign_key | ID платежа | |
| `amount` | decimal | Сумма в рамках данного ПКО | 5000.00 |
| `created_at` | timestamp | Дата связи | |

---

## 🎯 КЛЮЧЕВЫЕ АРХИТЕКТУРНЫЕ РЕШЕНИЯ

### 💳 **Финансовая архитектура:**

```php
// Пример полного цикла продажи
Sale {
    id: 1,
    property_id: 123,        // -> Properties (полиморфная)
    client_id: 45,           // -> Clients
    contract_number: 2024001,
    total_price: 65000.00,
    status: "in_payment"
}

// График платежей (автогенерация)
PaymentSchedule {
    sale_id: 1,
    payment_number: 1,
    scheduled_date: "2024-02-15",
    scheduled_amount: 5000.00,
    status: "pending"
}

// Фактический платеж
Payment {
    sale_id: 1,
    payment_schedule_id: 1,  // Связь с графиком
    amount: 5000.00,
    payment_date: "2024-02-14",
    cash_order_id: 10       // Связь с ПКО
}

// ПКО (может объединять несколько платежей)
CashOrder {
    pko_number: "ПКО-2024-001",
    total_amount: 25000.00,  // Сумма всех платежей
    issue_date: "2024-02-14"
}
```

### 📄 **Документооборот:**

```php
// Договор через полиморфную связь
Document {
    documentable_type: "App\\Models\\Sale",
    documentable_id: 1,
    document_type: "contract",
    file_path: "/documents/contracts/2024/001.docx",
    status: "signed"
}

// Медиа клиента через Spatie
$client->addMediaFromRequest('passport_scan')
       ->toMediaCollection('passport_documents');
```

### 🔄 **Преимущества архитектуры:**

1. **Properties как единая точка** - все продажи идут через промежуточную таблицу
2. **Гибкие платежи** - поддержка любых схем рассрочки  
3. **Универсальные документы** - один подход для всех типов документов
4. **ПКО с группировкой** - один ПКО может включать несколько платежей
5. **Интеграция с 1С** - через external_id во всех ключевых таблицах
6. **Медиа-файлы** - Spatie для клиентских документов

### 🚀 **Дополнительные улучшения структуры продаж:**

**Добавленные поля в Sales:**
- `final_price` - цена после всех скидок
- `monthly_payment` - для удобства расчетов
- `remaining_balance` - остаток задолженности  
- `commission_paid` - отслеживание выплат комиссий
- `expected_completion_date` - планируемое завершение

**Улучшения Payment Schedules:**
- `payment_type` - разные типы платежей
- `due_date` - крайний срок с учетом grace period
- `penalty_rate` - индивидуальные ставки пени
- `paid_amount` / `remaining_amount` - для частичных платежей

**Финансовая аналитика:**
- Автоматический расчет остатков
- Отслеживание просрочек
- Комиссионные расчеты
- Валютные операции с курсами

