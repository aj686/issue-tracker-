<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\IssueController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [IssueController::class, 'dashboard']);
    Route::get('/mechanics', [IssueController::class, 'mechanics']);

    Route::apiResource('issues', IssueController::class);
    Route::post('/issues/{id}/images', [IssueController::class, 'uploadImages']);
});
