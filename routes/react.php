<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'loginSupervisor'])->middleware('throttle:5,1');

// المشاهدة: المشرف (المفتشين بس) والأدمن
Route::middleware(['auth:sanctum', 'role:supervisor,admin'])->group(function () {
    Route::get('/me', [UserController::class, 'me']);
    Route::post('/logout', [UserController::class, 'logout']);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);
});

// الإضافة والتعديل والمسح: الأدمن بس
Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/registerSupervisor', [UserController::class, 'registerSupervisor']);
    Route::post('/registerInspector', [UserController::class, 'registerInspector']);
    Route::apiResource('users', UserController::class)->only(['update', 'destroy']);
});
