# ✅ Управление офисами продаж - ЗАВЕРШЕНО

## Что было реализовано

### 1️⃣ Структура папок переноса
- Папка `admin/resources/js/pages/apps/sales-offices/` → `admin/resources/js/sales-offices/`
- Создана правильная структура с подпапками: `list/`, `add/`, `edit/`, `preview/`, `components/`

### 2️⃣ Frontend компоненты (Vue3)

#### Страницы
- **`list/index.vue`** - Список всех офисов с:
  - Поиском по названию и адресу
  - Фильтрацией по типу (главный/филиал)
  - Пагинацией и сортировкой
  - Статистикой (всего, главных, менеджеры)
  - Кнопками действий (редактировать, просмотреть, удалить)

- **`add/index.vue`** - Страница создания офиса с:
  - Формой для заполнения всех полей
  - Валидацией обязательных полей
  - Кнопками "Создать" и "Отмена"

- **`edit/[id].vue`** - Страница редактирования офиса с:
  - Загрузкой существующих данных
  - Обновлением всех полей
  - Информацией о создании/обновлении
  - Индикатором загрузки и обработкой ошибок

- **`preview/[id].vue`** - Страница просмотра офиса с:
  - Полной информацией в режиме только для чтения
  - Отображением карты Google Maps
  - Информацией о режиме работы
  - Системными данными (дата создания/обновления)

#### Редактируемые компоненты
- **`SalesOfficeEditable.vue`** - Главный компонент формы с полями:
  - Название офиса (обязательно)
  - Адрес (обязательно)
  - Телефон
  - Email
  - Интерактивная карта Google Maps
  - Количество менеджеров
  - Статус (главный офис/филиал)
  - Поддерживаемые языки
  - Редактор режима работы

#### Вспомогательные компоненты
- **`components/SalesOfficeMap.vue`** - Интерактивная карта Google Maps:
  - Выбор координат кликом на карту
  - Перетаскивание маркера
  - Отображение текущих координат
  - Кнопка очистки
  - Обработка ошибок загрузки API

- **`components/WorkingHoursEditor.vue`** - Редактор режима работы:
  - Таблица с 7 днями недели
  - Поля времени открытия/закрытия
  - Кнопки переключения дня как выходной
  - Валидация времени

### 3️⃣ Backend контроллер

**`admin/app/Http/Controllers/Api/Admin/SalesOfficeController.php`**

Методы CRUD:
- `index()` - Список офисов с поиском, фильтрацией, сортировкой и пагинацией
- `store()` - Создание нового офиса
- `show()` - Получение офиса по ID
- `update()` - Обновление офиса
- `destroy()` - Удаление офиса

Валидация всех входящих данных

### 4️⃣ API маршруты

Добавлены в `admin/routes/api.php`:
```php
Route::get('/sales-offices', [SalesOfficeController::class, 'index']);
Route::post('/sales-offices', [SalesOfficeController::class, 'store']);
Route::get('/sales-offices/{salesOffice}', [SalesOfficeController::class, 'show']);
Route::put('/sales-offices/{salesOffice}', [SalesOfficeController::class, 'update']);
Route::delete('/sales-offices/{salesOffice}', [SalesOfficeController::class, 'destroy']);
```

### 5️⃣ База данных

Уже существует правильная миграция:
**`admin/database/migrations/2025_08_31_071745_create_sales_offices_table.php`**

Таблица включает все необходимые поля

### 6️⃣ Документация

Создана подробная документация:
**`admin/docs/sales-offices.md`** - Полное руководство использования, примеры API, валидация

## 🗺️ Технический стек

- **Frontend**: Vue 3 с Composition API
- **Карты**: Google Maps API (для консистентности с компонентом ProjectNearbyObjects)
- **UI**: Vuetify 3
- **Backend**: Laravel 12
- **Database**: PostgreSQL

## 📋 Чек-лист последних действий

- ✅ Перенесена папка из `pages/apps/sales-offices/` в `admin/resources/js/sales-offices/`
- ✅ Создан SalesOfficeController с полным CRUD
- ✅ Добавлены маршруты API
- ✅ Реализована интерактивная карта Google Maps (вместо Leaflet для консистентности)
- ✅ Компонент редактирования режима работы
- ✅ Список с поиском, фильтрацией и пагинацией
- ✅ Страница просмотра деталей
- ✅ Обработка ошибок и уведомления пользователю
- ✅ Документация

## 🚀 Что делать дальше

### Если используется Docker:
```bash
# В контейнере app
docker-compose exec app php artisan migrate
docker-compose exec app npm install  # если нужен npm
```

### Если используется локально:
```bash
# В папке admin
php artisan migrate
npm install  # если добавлены новые зависимости
npm run dev
```

### Важно!
Убедитесь, что переменная окружения `VITE_GOOGLE_MAPS_API_KEY` установлена в `.env` файле админ панели для работы карты!

## 🔧 Поля модели SalesOffice

| Поле | Тип | Валидация |
|------|-----|-----------|
| name | string | required, max:255 |
| address | string | required, max:255 |
| phone | string | nullable, max:20 |
| email | email | nullable |
| coordinates | json | nullable, lat/lng как числа |
| is_main | boolean | nullable |
| manager_count | integer | nullable, min:0 |
| languages | json | nullable, массив |
| working_hours | json | nullable, объект дней |

## 📝 Примеры использования

### Создание офиса
```bash
POST /api/admin/sales-offices
{
  "name": "Главный офис",
  "address": "ул. Центральная, 1",
  "phone": "+7-999-123-45-67",
  "email": "main@office.com",
  "is_main": true,
  "manager_count": 10,
  "languages": ["ru", "en"],
  "coordinates": {
    "lat": 55.7558,
    "lng": 37.6173
  }
}
```

### Список офисов с фильтром
```
GET /api/admin/sales-offices?q=Москва&is_main=true&page=1&itemsPerPage=10
```

## ✨ Особенности реализации

1. **Google Maps интеграция** - Используется Google Maps API для консистентности с другими компонентами проекта
2. **Интерактивная карта** - Полная поддержка выбора координат кликом, перетаскиванием и масштабированием
3. **Полнофункциональный CRUD** - Все операции поддерживаются
4. **Продвинутая фильтрация** - Поиск, фильтр по типу, сортировка
5. **Пагинация** - Эффективная работа с большим количеством офисов
6. **Валидация** - На уровне backend и frontend
7. **UX/UI** - Интуитивный интерфейс с уведомлениями

## 📞 Контактная информация компонентов

- **Frontend**: `/admin/resources/js/sales-offices/`
- **Backend**: `/admin/app/Http/Controllers/Api/Admin/SalesOfficeController.php`
- **Model**: `/admin/app/Domain/Financial/Models/SalesOffice.php`
- **Database**: `/admin/database/migrations/2025_08_31_071745_create_sales_offices_table.php`
- **Docs**: `/admin/docs/sales-offices.md`
