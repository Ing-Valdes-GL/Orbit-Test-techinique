<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // apiResource : PATCH accepté par défaut avec PUT, pas de create/edit (routes de formulaire
    // web sans objet ici).
    Route::apiResource('projects', ProjectController::class);
});
