# Marzipano Tour Import Flow

Документация взаимодействия между фронтенд админ-панели и бэкенд при импорте 360° туров.

## 1️⃣ Фронт-енд (Admin Vue)

### Компонент: `admin/resources/js/views/project/edit/Project360Tour.vue`

**Props:**
- `projectId` (number, required) - ID проекта для импорта
- `tourFiles` (array) - Список загруженных туров

**Emits:**
- `update:tour-files` - Обновление списка файлов
- `tour-imported` - Событие успешного импорта (отправляет данные тура)

**Процесс загрузки:**

```
1. Пользователь нажимает "Загрузить Marzipano тур"
2. Выбирает ZIP файл
3. Компонент создает временный объект файла со статусом "processing"
4. FormData отправляется на: POST /admin/projects/{projectId}/virtual-tours/import
   - tour_file: File
   - project_id: number

5. Во время загрузки показывается статус "Обработка" с иконкой loader

6. При успехе (200):
   - Объект файла обновляется со статусом "ready"
   - Сохраняются: tour_id, tour_name, tour_path, scenes_count
   - Первый тур автоматически становится активным
   - Emits 'tour-imported' событие

7. При ошибке:
   - Статус меняется на "error"
   - Отображается сообщение об ошибке
```

### Использование в родителе: `ProjectEditIndex.vue`

```vue
<Project360Tour
  :project-id="projectId"
  :tour-files="projectData.tour360?.tourFiles || []"
  @update:tour-files="(data) => saveBlock('tour-360', data)"
  @tour-imported="(data) => { projectData.tour360 = data; loadProject() }"
/>
```

---

## 2️⃣ Бэк-энд (Laravel)

### API Endpoint

```
POST /admin/projects/{project_id}/virtual-tours/import
```

**Маршрут:** `admin/routes/api.php`
```php
Route::post('/projects/{project_id}/virtual-tours/import', 
    [ProjectTourController::class, 'store']
)->name('admin.projects.virtual-tours.import');
```

### Валидация

**Form Request:** `admin/app/Http/Requests/ImportVirtualTourRequest.php`

```php
'tour_file' => 'required|file|mimes:zip|max:524288', // 512MB
'project_id' => 'required|integer|exists:projects,id'
```

### Контроллер

**File:** `admin/app/Http/Controllers/ProjectTourController.php`

```php
public function store(ImportVirtualTourRequest $request)
{
    // 1. Сохранить временно загруженный файл
    $tempPath = $tourFile->store('temp-tours', 'local');
    
    // 2. Вызвать MarzipanoImporterService
    $tour = $this->importer->importFromZip($fullPath, $projectId);
    
    // 3. Вернуть успешный ответ
    return response()->json([
        'success' => true,
        'data' => [
            'tour_id' => $tour->id,
            'tour_name' => $tour->tour_name,
            'scenes_count' => $tour->scenes()->count(),
            'tour_path' => $tour->tour_path,
        ],
    ], 201);
}
```

### Основной сервис

**File:** `admin/app/Domain/Integration/Video/Services/MarzipanoImporterService.php`

**Процесс:**

```
1. Валидация ZIP файла (ZipArchive)

2. Распаковка в временную директорию

3. Поиск и парсинг data.js:
   - Используется MarzipanoParserService
   - Парсится APP_DATA переменная
   - Валидируется структура сцен и hotspots

4. Создание директории для тура: storage/tours/{project_id}/{tour_id}/

5. Копирование распакованных файлов:
   - index.html
   - index.js
   - style.css
   - vendor/
   - tiles/
   - img/

6. Сохранение в БД (в транзакции):
   a) Создается VirtualTour запись
   b) Для каждой сцены создается TourScene
      - Сохраняются: level_count, face_size, tile_size
      - initial_view (yaw, pitch, fov)
   c) Для каждого hotspot создается TourHotspot
      - NAVIGATION hotspots (ссылки на другие сцены)
      - INFO hotspots (информационные метки)
      - Координаты (yaw, pitch)

7. Очистка:
   - Удаляется оригинальный ZIP файл
   - Удаляется временная директория

8. Логирование успешного импорта
```

---

## 3️⃣ Обработка ошибок

### Исключения

**InvalidMarzipanoTourException** - Ошибки данных:
- Отсутствует data.js
- Некорректный формат APP_DATA
- Нет сцен
- Невалидные hotspots
- Ссылки на несуществующие сцены

**MarzipanoImportException** - Ошибки файловых операций:
- ZIP не валиден
- Ошибка распаковки
- Ошибка копирования файлов
- Ошибка создания БД записей
- Проект не найден
- Тур уже существует

### Ответ при ошибке

```json
{
  "success": false,
  "message": "Marzipano tour archive must contain a data.js file"
}
```

HTTP статусы:
- `400` - Некорректные данные
- `404` - Проект не найден
- `409` - Тур уже существует
- `500` - Ошибка сервера

---

## 4️⃣ Структура на диске

```
storage/
├── app/
│   └── temp-tours/          # Временные файлы при загрузке
│       └── marzipano_XXXX/
│
└── tours/                   # Распакованные туры
    └── {project_id}/        # ID проекта
        └── {tour_id}/       # Slug из имени тура
            ├── index.html   # Главная страница
            ├── index.js     # Основной скрипт
            ├── data.js      # Данные сцен и hotspots
            ├── style.css    # Стили
            ├── vendor/      # Библиотеки (marzipano.js, screenfull.js)
            ├── tiles/       # Панорамные плитки по сценам
            │   ├── scene-id-1/
            │   ├── scene-id-2/
            │   └── ...
            └── img/         # Иконки интерфейса
```

**Доступ в /front:**
```
public/storage/tours/{project_id}/{tour_id}/index.html
```

---

## 5️⃣ Пример успешного ответа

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

---

## 6️⃣ Базовая данные в БД

### virtual_tours таблица

```
id: 1
project_id: 123
property_id: NULL
tour_name: "Project Title"
tour_url: ""
tour_path: "tours/123/project-title"
preview_image: NULL
tour_type: "apartment"
is_featured: 1
created_at: 2024-10-20 10:30:00
updated_at: 2024-10-20 10:30:00
```

### tour_scenes таблица

```
id: 1
tour_id: 1
scene_name: "pMa7u7t"
panorama_image: "pMa7u7t"
scene_order: 1
initial_view: {"yaw": 0, "pitch": 0, "fov": 1.57...}
scene_type: "INDOOR"
level_count: 4
face_size: 2048
tile_size: 512
```

### tour_hotspots таблица

```
id: 1
scene_id: 1
hotspot_type: "NAVIGATION"
position_x: -0.297...      # yaw
position_y: -0.315...      # pitch
title: ""
description: NULL
target_scene_id: 2         # Ссылка на другую сцену
media_url: NULL
external_link: NULL
```

---

## 🔧 Тестирование

### Используя Marzipano Tool

1. Откройте https://www.marzipano.net/tool/
2. Загрузите 360° изображения
3. Добавьте точки перехода (linkHotspots) и информационные метки
4. Экспортируйте в ZIP
5. Загрузите в админ-панель на странице редактирования проекта

### API тест (curl)

```bash
curl -X POST http://localhost:8000/admin/projects/1/virtual-tours/import \
  -H "Authorization: Bearer TOKEN" \
  -F "tour_file=@/path/to/tour.zip" \
  -F "project_id=1"
```
