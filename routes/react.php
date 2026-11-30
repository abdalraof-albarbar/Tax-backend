<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [UserController::class, 'login']);

Route::middleware(['auth:sanctum', 'role:supervisor,admin'])->group(function () {
    Route::post('/logout', [UserController::class, 'logout']);
    Route::post('/register-inspector', [UserController::class, 'registerInspector']);
    Route::post('/register-supervisor', [UserController::class, 'registerSupervisor'])
        ->middleware('role:admin');
    Route::apiResource('users', UserController::class)->except('store');
});
