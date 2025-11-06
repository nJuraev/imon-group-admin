# Реализация Marzipano Tour Import System

## ✅ Завершённые этапы

### Phase 1: Парсинг данных Marzipano ✓

**Файлы:**
- `admin/app/Domain/Integration/Video/DTOs/MarzipanoSceneDTO.php` - DTO для сцен
- `admin/app/Domain/Integration/Video/DTOs/MarzipanoHotspotDTO.php` - DTO для hotspots
- `admin/app/Domain/Integration/Video/Services/MarzipanoParserService.php` - Парсер data.js

**Возможности:**
- Извлечение APP_DATA из JavaScript
- Валидация структуры сцен
- Валидация hotspot координат
- Проверка ссылок между сценами
- Конвертация в DTO

---

### Phase 2: Файловая структура и БД ✓

**Файлы:**
- `admin/app/Domain/Integration/Video/Services/MarzipanoImporterService.php` - Основной импортер
- `admin/database/migrations/2025_10_18_create_tour_path_migration.php` - Миграция полей
- `admin/app/Domain/Integration/Video/Models/VirtualTour.php` - Обновлена модель (tour_path)
- `front/app/Domain/Integration/Video/Models/TourScene.php` - Обновлена модель (metadata)

**Структура хранения:**
```
storage/tours/{project_id}/{tour_id}/
├── index.html
├── index.js
├── data.js
├── style.css
├── vendor/
├── tiles/
└── img/
```

**Процесс:**
1. Распаковка ZIP в `/tmp`
2. Парсинг data.js
3. Создание директории в storage
4. Копирование всех файлов
5. Сохранение в БД (транзакция)
6. Очистка временных файлов

---

### Phase 3: Laravel Integration ✓

**Backend компоненты:**

1. **Исключения** 
   - `admin/app/Domain/Integration/Video/Exceptions/InvalidMarzipanoTourException.php`
   - `admin/app/Domain/Integration/Video/Exceptions/MarzipanoImportException.php`

2. **Form Request**
   - `admin/app/Http/Requests/ImportVirtualTourRequest.php`
   - Валидация: ZIP файл max 512MB
   - Проверка существования проекта

3. **Controller**
   - `admin/app/Http/Controllers/ProjectTourController.php`
   - Метод: `store(ImportVirtualTourRequest $request)`
   - Endpoint: `POST /admin/projects/{project_id}/virtual-tours/import`

4. **Route**
   - Добавлен в `admin/routes/api.php`
   - Защищён токеном и проверкой разрешений

---

### Phase 4: Фронт-енд интеграция ✓

**Компоненты:**

1. **Project360Tour.vue** (полностью переписан)
   - Props: `projectId` (required), `tourFiles`
   - Emits: `update:tour-files`, `tour-imported`
   - Загрузка файлов с реальной отправкой на API
   - Обработка статусов: `processing`, `ready`, `error`
   - Отображение ошибок
   - Информация о количестве сцен

2. **ProjectEditIndex.vue** (обновлён)
   - Передача `projectId` в компонент
   - Обработка события `tour-imported`
   - Перезагрузка данных проекта

**Процесс на фронте:**

```
1. Пользователь выбирает файл
2. Создается временный объект со статусом "processing"
3. FormData отправляется POST запросом
4. Во время загрузки показывается loader
5. При успехе:
   - Обновляется объект с tour_id, tour_name, tour_path, scenes_count
   - Статус меняется на "ready"
   - Первый тур становится активным
   - Emits tour-imported
6. При ошибке:
   - Статус "error"
   - Отображается сообщение об ошибке
```

---

## 📋 Что осталось (Phase 4 в /front)

Нужно реализовать на фронте:

### 1. Компонент TourViewer.vue
- Отображение Marzipano viewer
- Использование `/storage/tours/{project_id}/{tour_id}/index.html`
- Инициализация Marzipano.js
- Обработка hotspots

### 2. Публичная страница тура
- Route: `/projects/{id}/tour`
- Layout: Мазинапано вьюер + кнопка возврата
- Загрузка данных тура через API

### 3. API endpoints для фронта (опционально)
- `GET /tours/{tour_id}` - Получение данных тура
- `GET /tours/{tour_id}/scenes` - Список сцен
- `GET /tours/{tour_id}/scenes/{scene_id}` - Данные сцены

---

## 🧪 Тестирование

### 1. Миграция
```bash
# Run this command in: D:\OpenServer\domains\imon-group\admin
php artisan migrate
```

### 2. Импорт тура
- Откройте админ-панель
- Перейдите на страницу редактирования проекта
- В секции "360° виртуальный тур" нажмите "Загрузить Marzipano тур"
- Выберите ZIP с туром
- Дождитесь завершения (статус "Готов")

### 3. Проверка данных
```sql
-- Check virtual_tours
SELECT * FROM virtual_tours;

-- Check tour_scenes
SELECT * FROM tour_scenes;

-- Check tour_hotspots
SELECT * FROM tour_hotspots;
```

### 4. Проверка файлов
```bash
# Files should be in:
storage/tours/1/project-title/
├── index.html
├── data.js
└── tiles/...
```

---

## 🔗 API Reference

### Импорт тура

```http
POST /admin/projects/{project_id}/virtual-tours/import
Content-Type: multipart/form-data

tour_file: <binary>
project_id: 1
```

**Success Response (201):**
```json
{
  "success": true,
  "message": "Тур успешно импортирован",
  "data": {
    "tour_id": 1,
    "tour_name": "Project Title",
    "scenes_count": 3,
    "tour_path": "tours/123/project-title"
  }
}
```

**Error Response (400/409/500):**
```json
{
  "success": false,
  "message": "Error description"
}
```

---

## 📁 Структура проекта

### Admin backend структура
```
admin/app/Domain/Integration/Video/
├── DTOs/
│   ├── MarzipanoSceneDTO.php
│   └── MarzipanoHotspotDTO.php
├── Enums/
│   ├── HotspotType.php
│   └── SceneType.php
├── Exceptions/
│   ├── InvalidMarzipanoTourException.php
│   └── MarzipanoImportException.php
├── Models/
│   ├── VirtualTour.php (обновлена)
│   ├── TourScene.php
│   └── TourHotspot.php
└── Services/
    ├── MarzipanoParserService.php
    └── MarzipanoImporterService.php
```

### Frontend компоненты
```
admin/resources/js/
├── views/project/edit/
│   ├── Project360Tour.vue (полностью переписана)
│   └── ProjectEditIndex.vue (обновлена)
```

### Конфигурация
```
admin/
├── routes/api.php (добавлен маршрут)
├── database/migrations/2025_10_18_create_tour_path_migration.php
├── .gitignore (обновлена)
└── MARZIPANO_IMPORT_FLOW.md (новая)
```

---

## 🚀 Следующие шаги

1. ✅ Запустить миграцию
2. ⏳ Тестировать импорт туров через админ-панель
3. ⏳ Реализовать TourViewer компонент в `/front`
4. ⏳ Создать публичную страницу просмотра тура
5. ⏳ Добавить API endpoints для получения данных туров в `/front`

---

## 📚 Документация

- `MARZIPANO_IMPORT_FLOW.md` - Подробное описание потока импорта
- Inline comments в коде (PHPDoc)
- Vue props и emits документированы

---

## ✨ Ключевые особенности

✅ **DDD архитектура** - Все в доменном пространстве `Integration\Video`
✅ **Типизация** - PHP 8.1+ typed properties и return types
✅ **Валидация** - На уровне FormRequest и парсера
✅ **Транзакции** - БД операции в транзакции для безопасности
✅ **Обработка ошибок** - Пользовательские исключения с понятными сообщениями
✅ **Логирование** - Все операции логируются
✅ **Очистка** - Автоматическое удаление временных файлов при ошибке
✅ **Реактивность** - Vue компонент с real-time статусами
✅ **UX** - Интуитивный интерфейс с подробной информацией
