<?php

use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\EmployeePhotoController;
use App\Http\Controllers\InspectorQuestionAnswerController;
use App\Http\Controllers\InspectorVisitController;
use App\Http\Controllers\InspectorReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'loginInspector'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);
    Route::get('/abdo', function () {
        return response()->json(['message' => 'Hello, abdo!'], 200);
    });
});

Route::middleware(['auth:sanctum', 'role:inspector'])->group(function () {
    // open even before the password is changed
    Route::get('/me', [UserController::class, 'me']);
    Route::put('/me/password', [UserController::class, 'changePassword'])->middleware('throttle:5,1');
});

Route::middleware(['auth:sanctum', 'role:inspector', 'password.changed'])->group(function () {
    // the inspector's own visits only
    Route::get('/visits', [InspectorVisitController::class, 'index']);
    Route::get('/visits/{visit}', [InspectorVisitController::class, 'show']);
    Route::post('/visits/{visit}/start', [InspectorVisitController::class, 'start']);
    Route::post('/visits/{visit}/request-review', [InspectorVisitController::class, 'requestReview']);
    Route::post('/visits/{visit}/resume', [InspectorVisitController::class, 'resume']);
    Route::get('/visits/{visit}/report', [InspectorVisitController::class, 'report']);
    Route::post('/visits/{visit}/report', [InspectorVisitController::class, 'storeReport']);

    // the questions of the visit, and the inspector's answers
    Route::get('/visits/{visit}/questions', [InspectorQuestionAnswerController::class, 'index']);
    Route::patch('/visits/{visit}/questions', [InspectorQuestionAnswerController::class, 'saveAnswers']);

    // Inspector report evidence.
    Route::post('/visits/{visit}/report/photos', [InspectorReportController::class, 'addPhoto']);
    Route::post('/visits/{visit}/report/documents', [InspectorReportController::class, 'addDocument']);
    Route::get('/visits/{visit}/report/photos/{report_photo}/file', [InspectorReportController::class, 'photoFile']);
    Route::get('/visits/{visit}/report/documents/{report_document}/file', [InspectorReportController::class, 'documentFile']);

    // changes made by others to the inspector's visits
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead']);

    // the phone that gets the push notifications
    Route::put('/device-token', [DeviceTokenController::class, 'store']);

    // the inspector's own photo
    Route::get('/me/photo', [EmployeePhotoController::class, 'mine']);
});

