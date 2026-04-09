<?php

use App\Http\Controllers\Schema\BulkController;
use App\Http\Controllers\Schema\DepartmentController;
use App\Http\Controllers\Schema\EmployeeController;
use App\Http\Controllers\Schema\EmployeeImportController;
use App\Http\Controllers\Schema\OrganizationController;
use App\Http\Controllers\Schema\SchemaImportController;
use App\Http\Controllers\Schema\SchemaController;
use App\Http\Controllers\Schema\SnapshotController;
use App\Http\Controllers\Schema\VacancyController;
use App\Http\Controllers\Tariff\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {

    Route::get('/schemas/current', [SchemaController::class, 'getCurrent']);
    Route::get('/schemas/{schema}', [SchemaController::class, 'show']);

    Route::middleware('can:create_schema')->group(function () {
        Route::post('/schemas/create', [SchemaController::class, 'createDefault']);
        Route::apiResource('schemas', SchemaController::class)->except(['show']);
        Route::post('/schemas/import', [SchemaImportController::class, 'import']);
        Route::post('/schemas/{schema:hashid}/import', [SchemaImportController::class, 'import']);
    });

    Route::get('/schemas/{schema}', [SchemaController::class, 'show'])
        ->middleware('can:view_schema,schema');

    Route::prefix('schemas/{schema}')
        ->middleware('can:edit_schema,schema')
        ->group(function () {
            Route::post('/publish', [SchemaController::class, 'publish'])->middleware('can:publish_schema,schema');
            Route::post('/import', [SchemaController::class, 'import']);
            Route::delete('/clear', [SchemaController::class, 'clear']);

            Route::put('/organization/field', [OrganizationController::class, 'updateField']);
            Route::post('/organization/logo', [OrganizationController::class, 'uploadLogo']);

            Route::put('/employees/{employee}/field', [EmployeeController::class, 'updateField']);
            Route::post('/employees/{employee}/photo', [EmployeeController::class, 'uploadPhoto']);
            Route::post('/employees/order', [EmployeeController::class, 'updateOrder']);
            Route::post('/employees/import', [EmployeeImportController::class, 'import']);
            Route::get('/employees/template', [EmployeeImportController::class, 'template']);
            Route::post('/employees/{employee}/invite', [EmployeeController::class, 'invite']);

            Route::post('/departments', [DepartmentController::class, 'store']);
            Route::put('/departments/{department}/field', [DepartmentController::class, 'updateField']);
            Route::post('/departments/order', [DepartmentController::class, 'updateOrder']);
            Route::delete('/departments/{department}', [DepartmentController::class, 'destroy']);

            Route::post('/vacancies', [VacancyController::class, 'store']);
            Route::put('/vacancies/{vacancy}/field', [VacancyController::class, 'updateField']);
            Route::delete('/vacancies/{vacancy}', [VacancyController::class, 'destroy']);

            Route::get('snapshots', [SnapshotController::class, 'index']);
            Route::post('snapshots', [SnapshotController::class, 'store']);
            Route::post('restore/{snapshot}', [SnapshotController::class, 'restore']);
            Route::get('history', [SnapshotController::class, 'history']);

            Route::post('/bulk ', [BulkController::class, 'update']);
        });

    Route::post('/payment/promocode', [PaymentController::class, 'sendPromocode'])->name('payment.promocode');
    Route::post('/payment/document', [PaymentController::class, 'sendPaymentDocument'])->name('payment.document');

});
