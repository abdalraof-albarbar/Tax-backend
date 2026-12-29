<?php

use App\Http\Controllers\ActivityTypeController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeePhotoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportDocumentController;
use App\Http\Controllers\ReportPhotoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\VisitQuestionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'loginSupervisor'])->middleware('throttle:5,1');

// مفتوحة حتى قبل تغيير كلمة السر
Route::middleware(['auth:sanctum', 'role:supervisor,admin'])->group(function () {
    Route::get('/me', [UserController::class, 'me']);
    Route::put('/me/password', [UserController::class, 'changePassword'])->middleware('throttle:5,1');
    Route::post('/logout', [UserController::class, 'logout']);
});

// المشاهدة: المشرف (المفتشين بس) والأدمن. المشرف لازم يغير كلمة سره المؤقتة قبل
Route::middleware(['auth:sanctum', 'role:supervisor,admin', 'password.changed'])->group(function () {
    Route::apiResource('users', UserController::class)->only(['index', 'show']);

    // الموظفين: المشرف يشوف بس، والتعديل للأدمن (تحت)
    Route::apiResource('employees', EmployeeController::class)->only(['index', 'show']);
    Route::get('/employees/{employee}/photo', [EmployeePhotoController::class, 'show']);
    Route::get('/me/photo', [EmployeePhotoController::class, 'mine']);

    // باقي الجداول: المشرف يقرا بس، والإضافة والتعديل والمسح للأدمن (تحت)
    // إلا صور ووثائق التقرير: مسح المشرف soft delete، ومسح الأدمن نهائي، والمفتش لا
    Route::apiResource('regions', RegionController::class)->only(['index', 'show']);
    Route::apiResource('activity-types', ActivityTypeController::class)->only(['index', 'show']);
    Route::get('/activity-types/{activity_type}/questions', [QuestionController::class, 'index']);
    Route::apiResource('businesses', BusinessController::class)->only(['index', 'show']);
    Route::apiResource('reports', ReportController::class)->only(['index', 'show']);
    Route::apiResource('report-photos', ReportPhotoController::class)->only(['index', 'show', 'destroy']);
    Route::apiResource('report-documents', ReportDocumentController::class)->only(['index', 'show', 'destroy']);

    // الزيارات: المشرف يضيف ويعدل ويعين المفتش ويلغي ويقبل أو يرجع التقرير، والمسح للأدمن (تحت)
    Route::apiResource('visits', VisitController::class)->except('destroy');
    Route::post('/visits/{visit}/assign', [VisitController::class, 'assign']);
    Route::post('/visits/{visit}/cancel', [VisitController::class, 'cancel']);
    Route::post('/visits/{visit}/approve', [VisitController::class, 'approve']);
    Route::post('/visits/{visit}/reject', [VisitController::class, 'reject']);

    // الإشعارات: تغييرات الزيارة اللي دارها حد ثاني
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead']);

    // أسئلة الزيارة: تتنسخ من القالب، والمشرف يعدلها قبل ما تبدا الزيارة
    Route::get('/visits/{visit}/questions', [VisitQuestionController::class, 'index']);
    Route::post('/visits/{visit}/questions', [VisitQuestionController::class, 'store']);
    Route::patch('/visits/{visit}/questions/{visit_question}', [VisitQuestionController::class, 'update']);
    Route::delete('/visits/{visit}/questions/{visit_question}', [VisitQuestionController::class, 'destroy']);

    // the file itself: private, so it is only served after the token and visibleTo checks
    Route::get('/report-photos/{report_photo}/file', [ReportPhotoController::class, 'file']);
    Route::get('/report-documents/{report_document}/file', [ReportDocumentController::class, 'file']);
});

// الإضافة والتعديل والمسح: الأدمن بس
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/registerSupervisor', [UserController::class, 'registerSupervisor']);
    Route::post('/registerInspector', [UserController::class, 'registerInspector']);
    Route::apiResource('users', UserController::class)->only(['update', 'destroy']);

    Route::apiResource('employees', EmployeeController::class)->only(['store', 'update', 'destroy']);
    Route::post('/employees/{employee}/photo', [EmployeePhotoController::class, 'store']);
    Route::apiResource('regions', RegionController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('activity-types', ActivityTypeController::class)->only(['store', 'update', 'destroy']);
    // أسئلة القالب: السؤال يتوقف بـ is_active وما ينمسحش
    Route::post('/activity-types/{activity_type}/questions', [QuestionController::class, 'store']);
    Route::patch('/questions/{question}', [QuestionController::class, 'update']);
    Route::apiResource('businesses', BusinessController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('report-photos', ReportPhotoController::class)->only(['store', 'update']);
    Route::apiResource('report-documents', ReportDocumentController::class)->only(['store', 'update']);
    Route::apiResource('reports', ReportController::class)->only(['store', 'destroy']);

    // زيارة تستنى المراجعة أو مقبولة ما تنمسحش (409 في destroy)
    Route::apiResource('visits', VisitController::class)->only('destroy');
});
