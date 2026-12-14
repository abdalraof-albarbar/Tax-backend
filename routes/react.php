<?php

use App\Http\Controllers\ActivityTypeController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportDocumentController;
use App\Http\Controllers\ReportPhotoController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaxDeclarationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ViolationTypeController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'loginSupervisor'])->middleware('throttle:5,1');

// المشاهدة: المشرف (المفتشين بس) والأدمن
Route::middleware(['auth:sanctum', 'role:supervisor,admin'])->group(function () {
    Route::get('/me', [UserController::class, 'me']);
    Route::post('/logout', [UserController::class, 'logout']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // الموظفين: المشرف يشوف بس، والتعديل للأدمن (تحت)
    Route::apiResource('employees', EmployeeController::class)->only(['index', 'show']);

    // باقي الجداول: المشرف والأدمن يعملوا كل شي (index و store و show و update و destroy)
    Route::apiResource('regions', RegionController::class);
    Route::apiResource('activity-types', ActivityTypeController::class);
    Route::apiResource('businesses', BusinessController::class);
    Route::apiResource('tax-declarations', TaxDeclarationController::class);
    Route::apiResource('tasks', TaskController::class);
    Route::put('/visits/{visit}/tasks', [VisitController::class, 'syncTasks']);
    Route::apiResource('visits', VisitController::class);
    Route::apiResource('reports', ReportController::class);
    Route::apiResource('report-photos', ReportPhotoController::class);
    Route::apiResource('report-documents', ReportDocumentController::class);
    // the file itself: private, so it is only served after the token and visibleTo checks
    Route::get('/report-photos/{report_photo}/file', [ReportPhotoController::class, 'file']);
    Route::get('/report-documents/{report_document}/file', [ReportDocumentController::class, 'file']);
    Route::apiResource('violation-types', ViolationTypeController::class);
});

// الإضافة والتعديل والمسح: الأدمن بس
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/registerSupervisor', [UserController::class, 'registerSupervisor']);
    Route::post('/registerInspector', [UserController::class, 'registerInspector']);
    Route::apiResource('users', UserController::class)->only(['update', 'destroy']);

    Route::apiResource('employees', EmployeeController::class)->only(['store', 'update', 'destroy']);
});
