# Marzipano Tour Import - Ready for Testing ✅

## 📋 Что было реализовано

### Backend (Laravel)
- ✅ MarzipanoParserService - парсинг data.js
- ✅ MarzipanoImporterService - импорт ZIP и сохранение в БД
- ✅ ProjectTourController - HTTP endpoint
- ✅ ImportVirtualTourRequest - валидация
- ✅ Custom Exceptions - обработка ошибок
- ✅ Database Models - VirtualTour, TourScene, TourHotspot
- ✅ Migration - добавлены поля tour_path, level_count, face_size, tile_size
- ✅ API Route - POST /admin/projects/{project_id}/virtual-tours/import

### Frontend (Vue 3)
- ✅ Project360Tour.vue - компонент загрузки
- ✅ ProjectEditIndex.vue - интеграция с родителем
- ✅ FormData handling - используется `apiRequest` напрямую
- ✅ Error handling - отображение ошибок
- ✅ Real-time statuses - processing, ready, error

### Documentation
- ✅ MARZIPANO_IMPORT_FLOW.md - подробное описание
- ✅ IMPLEMENTATION_SUMMARY.md - обзор фаз
- ✅ READY_FOR_TESTING.md - гайд по тестированию

---

## 🚀 Инструкция по тестированию

### Шаг 1: Подготовка Marzipano тура

1. Откройте https://www.marzipano.net/tool/
2. Загрузите 360° изображение (equirectangular формат)
3. Добавьте несколько сцен с разными панорамами (опционально)
4. Добавьте hotspots:
   - **Навигационные** (linkHotspots) - стрелки между сценами
   - **Информационные** (infoHotspots) - метки с текстом
5. Экспортируйте в ZIP (кнопка "Export")
6. Распакуйте и проверьте структуру:
   ```
   tour.zip
   ├── index.html
   ├── index.js
   ├── data.js       ← Главный файл конфигурации
   ├── style.css
   ├── vendor/       ← Marzipano библиотеки
   ├── tiles/        ← Панорамные плитки
   └── img/          ← Иконки интерфейса
   ```

### Шаг 2: Подготовка БД

```bash
# Run this command in: D:\OpenServer\domains\imon-group\admin
php artisan migrate
```

Должна запуститься миграция `2025_10_18_create_tour_path_migration.php`

### Шаг 3: Тестирование в админ-панели

1. Откройте Admin Panel: `http://localhost:8000/admin`
2. Авторизуйтесь
3. Перейдите в Projects → Edit project
4. Найдите секцию "360° виртуальный тур"
5. Нажмите "Загрузить Marzipano тур"
6. Выберите ZIP файл тура

### Шаг 4: Проверка загрузки

**Должно произойти:**
- ✅ Файл начнёт загружаться (статус "Обработка")
- ✅ Показывается прогресс с иконкой loader
- ✅ После завершения статус меняется на "Готов" ✓
- ✅ Отображается количество сцен
- ✅ Первый тур автоматически становится активным

**При ошибке:**
- ✅ Статус "Ошибка" 
- ✅ Отображается сообщение об ошибке красным текстом
- ✅ Можно удалить файл и попробовать заново

### Шаг 5: Проверка файлов на диске

```bash
# Files should be in:
ls -la storage/tours/1/project-title/
```

Должны быть файлы:
```
index.html
index.js
data.js
style.css
vendor/
tiles/
img/
```

### Шаг 6: Проверка БД

```bash
# Check tour was created
SELECT * FROM virtual_tours WHERE project_id = 1;

# Check scenes
SELECT * FROM tour_scenes WHERE tour_id = 1;

# Check hotspots
SELECT * FROM tour_hotspots WHERE scene_id IN (SELECT id FROM tour_scenes WHERE tour_id = 1);
```

---

## 🔍 Отладка при проблемах

### Проблема: "Файл тура обязателен"

**Решение:**
1. Проверьте консоль браузера (F12 → Network)
2. Посмотрите Content-Type:
   - ✅ Правильно: `multipart/form-data; boundary=...`
   - ❌ Неправильно: `application/json`
3. Проверьте payload - должны быть `tour_file` и `project_id`

### Проблема: "Project not found"

**Решение:**
1. Убедитесь что projectId передается правильно
2. Проверьте что проект существует: `SELECT * FROM projects WHERE id = 1;`
3. Проверьте что у пользователя есть разрешение `edit_projects`

### Проблема: "Failed to extract ZIP"

**Решение:**
1. Убедитесь что это валидный ZIP файл
2. Проверьте что архив не повреждён
3. Посмотрите server logs: `tail -f storage/logs/laravel.log`

### Проблема: Файлы не видны в storage

**Решение:**
1. Проверьте права доступа: `chmod -R 755 storage/`
2. Убедитесь что symlink создан: `ln -s storage/app/public public/storage`
3. Проверьте путь в БД: `SELECT tour_path FROM virtual_tours WHERE id = 1;`

---

## 🌐 Network Debug

### 1. Откройте F12 → Network tab
2. Загрузите тур
3. Найдите POST запрос на `/admin/projects/1/virtual-tours/import`
4. Проверьте:

**Request:**
```
POST /api/admin/projects/1/virtual-tours/import HTTP/1.1
Content-Type: multipart/form-data; boundary=----WebKitFormBoundary...
Authorization: Bearer TOKEN

------WebKitFormBoundary...
Content-Disposition: form-data; name="tour_file"; filename="tour.zip"
Content-Type: application/zip

[ZIP binary data]
------WebKitFormBoundary...
Content-Disposition: form-data; name="project_id"

1
------WebKitFormBoundary...--
```

**Response (успех):**
```json
{
  "success": true,
  "message": "Тур успешно импортирован",
  "data": {
    "tour_id": 1,
    "tour_name": "Project Title",
    "scenes_count": 3,
    "tour_path": "tours/1/project-title"
  }
}
```

**Response (ошибка):**
```json
{
  "success": false,
  "message": "Error description"
}
```

---

## 📊 Проверка логов

```bash
# Watch Laravel logs
tail -f storage/logs/laravel.log

# Grep для tour импорта
grep -i "tour\|marzipano" storage/logs/laravel.log
```

**Должны быть логи:**
```
[2024-10-20] Tour parsing started...
[2024-10-20] Creating tour directory...
[2024-10-20] Copying tour files...
[2024-10-20] Saving to database...
[2024-10-20] Marzipano tour imported successfully (tour_id: 1, scenes_count: 3)
```

---

## ✅ Финальный чек-лист перед production

- [ ] Миграция запущена
- [ ] Тестовый тур загружен без ошибок
- [ ] Файлы видны в `storage/tours/`
- [ ] БД записи созданы корректно
- [ ] Hotspots сохранены в tour_hotspots
- [ ] Ошибки обрабатываются красиво
- [ ] Логи содержат нужную информацию
- [ ] FormData отправляется правильно (multipart/form-data)
- [ ] Response обрабатывается правильно

---

## 🎯 Что дальше (Phase 4 - Frontend Tour Viewer)

После успешного импорта нужно:

1. **Создать TourViewer компонент** в `/front`:
   ```javascript
   // front/resources/js/components/TourViewer.vue
   - Использует Marzipano.js
   - Загружает /storage/tours/{project_id}/{tour_id}/index.html
   - Отображает на странице проекта
   ```

2. **Создать публичный route**:
   ```
   /projects/{id}/tour
   - Показывает тур в полноэкранном режиме
   - Кнопка "Вернуться на страницу проекта"
   ```

3. **API endpoints** (опционально):
   ```
   GET /tours/{tour_id} - получить данные тура
   GET /tours/{tour_id}/scenes - список сцен
   GET /tours/{tour_id}/scenes/{scene_id} - данные сцены
   ```

---

## 📞 Контакты по ошибкам

Если возникла ошибка, проверьте:

1. **Laravel logs**: `storage/logs/laravel.log`
2. **Browser console**: F12 → Console
3. **Network tab**: F12 → Network
4. **Database**: `php artisan tinker` → `VirtualTour::all()`

---

**Статус:** ✅ ГОТОВО К ТЕСТИРОВАНИЮ

Все компоненты реализованы и готовы к работе. Начните с Шага 1!
