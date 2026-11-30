<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
Route::apiResource("/users",UserController::class);
Route::post('/login', [UserController::class, 'login']);
 Route::middleware('auth:sanctum')->group(function () {
   Route::post('/logout', [UserController::class, 'logout']);
 });
