<?php

use App\Http\Controllers\Api\Admin\AuthController;
use App\Http\Controllers\Api\Admin\CityController;
use App\Http\Controllers\Api\Admin\LeadFormController;
use App\Http\Controllers\Api\Admin\OneCConnectionController;
use App\Http\Controllers\Api\Admin\PaymentPlanController;
use App\Http\Controllers\Api\Admin\ProjectController;
use App\Http\Controllers\Api\Admin\ProjectInfrastructureController;
use App\Http\Controllers\Api\Admin\ProjectPhotoController;
use App\Http\Controllers\Api\Admin\ProjectPropertiesController;
use App\Http\Controllers\Api\Admin\ProjectSalesController;
use App\Http\Controllers\Api\Admin\ProjectTourController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\SalesOfficeController;
use App\Http\Controllers\Api\Admin\NewsController;
use Illuminate\Support\Facades\Route;

// Публичные роуты (без авторизации)
Route::prefix('admin')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('admin.login');
});

// Защищенные роуты (с авторизацией Sanctum)
Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user'])->name('admin.user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('admin.logout');

    // API роуты для админ панели
    // Справочники
    Route::get('/cities', [CityController::class, 'index'])->name('admin.cities.index');
    
    // Проекты
    Route::get('/projects', [ProjectController::class, 'index'])->name('admin.projects.index');
    Route::get('/projects/statistics', [ProjectController::class, 'statistics'])->name('admin.projects.statistics');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('admin.projects.show');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('admin.projects.update');
    
    // Особенности проекта (features)
    Route::get('/projects/{project}/features', [\App\Http\Controllers\Api\Admin\ProjectFeatureController::class, 'index'])->name('admin.projects.features.index');
    Route::post('/projects/{project}/features', [\App\Http\Controllers\Api\Admin\ProjectFeatureController::class, 'store'])->name('admin.projects.features.store');
    Route::delete('/projects/{project}/features/{feature}', [\App\Http\Controllers\Api\Admin\ProjectFeatureController::class, 'destroy'])->name('admin.projects.features.destroy');

    // Фотографии проекта
    Route::get('/projects/{project}/photos', [ProjectPhotoController::class, 'index'])->name('admin.projects.photos.index');
    Route::post('/projects/{project}/photos', [ProjectPhotoController::class, 'store'])->name('admin.projects.photos.store');
    Route::patch('/projects/{project}/photos/{photo}', [ProjectPhotoController::class, 'update'])->name('admin.projects.photos.update');
    Route::delete('/projects/{project}/photos/{photo}', [ProjectPhotoController::class, 'destroy'])->name('admin.projects.photos.destroy');
    Route::post('/projects/{project}/photos/reorder', [ProjectPhotoController::class, 'reorder'])->name('admin.projects.photos.reorder');
    
    // Инфраструктура рядом с проектом
    Route::get('/projects/{project}/infrastructure', [ProjectInfrastructureController::class, 'index'])->name('admin.projects.infrastructure.index');
    Route::post('/projects/{project}/infrastructure', [ProjectInfrastructureController::class, 'store'])->name('admin.projects.infrastructure.store');
    Route::put('/projects/{project}/infrastructure/{infrastructure}', [ProjectInfrastructureController::class, 'update'])->name('admin.projects.infrastructure.update');
    Route::delete('/projects/{project}/infrastructure/{infrastructure}', [ProjectInfrastructureController::class, 'destroy'])->name('admin.projects.infrastructure.destroy');
    
    // Роли и разрешения
    Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles.index');
    Route::get('/permissions', [RoleController::class, 'permissions'])->name('admin.roles.permissions');
    Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('admin.roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('admin.roles.destroy');
    
    // Подключения к 1С
    Route::get('/onec-connections', [OneCConnectionController::class, 'index'])->name('admin.onec-connections.index');
    Route::post('/onec-connections', [OneCConnectionController::class, 'store'])->name('admin.onec-connections.store');
    Route::get('/onec-connections/{connection}', [OneCConnectionController::class, 'show'])->name('admin.onec-connections.show');
    Route::put('/onec-connections/{connection}', [OneCConnectionController::class, 'update'])->name('admin.onec-connections.update');
    Route::delete('/onec-connections/{connection}', [OneCConnectionController::class, 'destroy'])->name('admin.onec-connections.destroy');
    
    // Специальные действия с подключениями
    Route::post('/onec-connections/test', [OneCConnectionController::class, 'testConnection'])->name('admin.onec-connections.test');
    Route::post('/onec-connections/{connection}/test', [OneCConnectionController::class, 'testConnectionById'])->name('admin.onec-connections.test-by-id');
    Route::post('/onec-connections/{connection}/sync', [OneCConnectionController::class, 'syncConnectionById'])->name('admin.onec-connections.sync-by-id');
    Route::post('/onec-connections/{connection}/toggle-active', [OneCConnectionController::class, 'toggleActive'])->name('admin.onec-connections.toggle-active');
    
    // Офисы продаж
    Route::get('/sales-offices', [SalesOfficeController::class, 'index'])->name('admin.sales-offices.index');
    Route::post('/sales-offices', [SalesOfficeController::class, 'store'])->name('admin.sales-offices.store');
    Route::get('/sales-offices/{salesOffice}', [SalesOfficeController::class, 'show'])->name('admin.sales-offices.show');
    Route::put('/sales-offices/{salesOffice}', [SalesOfficeController::class, 'update'])->name('admin.sales-offices.update');
    Route::delete('/sales-offices/{salesOffice}', [SalesOfficeController::class, 'destroy'])->name('admin.sales-offices.destroy');
    
    // Генепланы
    Route::get('/projects/{project}/genplan', [\App\Http\Controllers\Api\Admin\ProjectGenplanController::class, 'show'])->name('admin.projects.genplan.show');
    Route::post('/projects/{project}/genplan/2d', [\App\Http\Controllers\Api\Admin\ProjectGenplanController::class, 'upload2d'])->name('admin.projects.genplan.upload2d');
    Route::post('/projects/{project}/genplan/3d', [\App\Http\Controllers\Api\Admin\ProjectGenplanController::class, 'upload3d'])->name('admin.projects.genplan.upload3d');
    Route::delete('/projects/{project}/genplan/2d', [\App\Http\Controllers\Api\Admin\ProjectGenplanController::class, 'delete2d'])->name('admin.projects.genplan.delete2d');
    Route::delete('/projects/{project}/genplan/3d', [\App\Http\Controllers\Api\Admin\ProjectGenplanController::class, 'delete3d'])->name('admin.projects.genplan.delete3d');

    // Свойства проекта (квартиры)
    Route::get('/projects/{project}/properties', [ProjectPropertiesController::class, 'index'])->name('admin.projects.properties.index');
    Route::get('/projects/{project}/properties/blocks', [ProjectPropertiesController::class, 'blocks'])->name('admin.projects.properties.blocks');
    Route::get('/projects/{project}/properties/{propertyId}', [ProjectPropertiesController::class, 'show'])->name('admin.projects.properties.show');
    Route::put('/projects/{project}/properties/{propertyId}', [ProjectPropertiesController::class, 'update'])->name('admin.projects.properties.update');
    Route::get('/projects/{project}/properties/{propertyId}/media', [ProjectPropertiesController::class, 'getMedia'])->name('admin.projects.properties.media');
    Route::post('/projects/{project}/properties/{propertyId}/media', [ProjectPropertiesController::class, 'uploadMedia'])->name('admin.projects.properties.media.upload');
    Route::delete('/projects/{project}/properties/{propertyId}/media/{mediaId}', [ProjectPropertiesController::class, 'deleteMedia'])->name('admin.projects.properties.media.delete');

    // Project Sales (Clients)
    Route::get('/projects/{project}/sales', [ProjectSalesController::class, 'index'])->name('admin.projects.sales.index');

    // Виртуальные туры
    Route::post('/projects/{project_id}/virtual-tours/import', [ProjectTourController::class, 'store'])->name('admin.projects.virtual-tours.import');
    Route::get('/projects/{project_id}/virtual-tours', [ProjectTourController::class, 'show'])->name('admin.projects.virtual-tours.show');

    // Планы рассрочки проекта
    Route::get('/projects/{project}/installment-plans', [\App\Http\Controllers\ProjectInstallmentPlanController::class, 'index'])->name('admin.projects.installment-plans.index');
    Route::post('/projects/{project}/installment-plans', [\App\Http\Controllers\ProjectInstallmentPlanController::class, 'store'])->name('admin.projects.installment-plans.store');
    Route::put('/projects/{project}/installment-plans/{plan}', [\App\Http\Controllers\ProjectInstallmentPlanController::class, 'update'])->name('admin.projects.installment-plans.update');
    Route::delete('/projects/{project}/installment-plans/{plan}', [\App\Http\Controllers\ProjectInstallmentPlanController::class, 'destroy'])->name('admin.projects.installment-plans.destroy');
    Route::post('/projects/{project}/installment-plans/reorder', [\App\Http\Controllers\ProjectInstallmentPlanController::class, 'reorder'])->name('admin.projects.installment-plans.reorder');

    // Планы рассрочки клиентов (Payment Plans)
    Route::get('/payment-plans', [PaymentPlanController::class, 'index'])->name('admin.payment-plans.index');
    Route::get('/payment-plans/{paymentPlan}', [PaymentPlanController::class, 'show'])->name('admin.payment-plans.show');

    // Новости
    Route::get('/news', [NewsController::class, 'index'])->name('admin.news.index');
    Route::post('/news', [NewsController::class, 'store'])->name('admin.news.store');
    Route::get('/news/{id}', [NewsController::class, 'show'])->name('admin.news.show');
    Route::post('/news/{id}', [NewsController::class, 'update'])->name('admin.news.update');
    Route::delete('/news/{id}', [NewsController::class, 'destroy'])->name('admin.news.destroy');

    // Лиды/Заявки
    Route::get('/leads', [LeadFormController::class, 'index'])->name('admin.leads.index');
    Route::post('/leads', [LeadFormController::class, 'store'])->name('admin.leads.store');
    Route::get('/leads/statistics', [LeadFormController::class, 'statistics'])->name('admin.leads.statistics');
    Route::get('/leads/{id}', [LeadFormController::class, 'show'])->name('admin.leads.show');
    Route::put('/leads/{id}', [LeadFormController::class, 'update'])->name('admin.leads.update');
    Route::delete('/leads/{id}', [LeadFormController::class, 'destroy'])->name('admin.leads.destroy');
    
    // Специальные действия с заявками
    Route::post('/leads/{id}/take-in-work', [LeadFormController::class, 'takeInWork'])->name('admin.leads.take-in-work');
    Route::post('/leads/{id}/put-on-hold', [LeadFormController::class, 'putOnHold'])->name('admin.leads.put-on-hold');
    Route::post('/leads/{id}/mark-qualified', [LeadFormController::class, 'markQualified'])->name('admin.leads.mark-qualified');
    Route::post('/leads/{id}/mark-sold', [LeadFormController::class, 'markSold'])->name('admin.leads.mark-sold');
    Route::post('/leads/{id}/assign', [LeadFormController::class, 'assign'])->name('admin.leads.assign');

    // TODO: Добавить остальные роуты когда будут созданы контроллеры
    // Route::apiResource('users', UserController::class);
    // Route::apiResource('clients', ClientController::class);
});

