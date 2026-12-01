<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TableController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

// Endpoint sinkronisasi data SFA
Route::get('/bootstrap', [TableController::class, 'bootstrap']);
Route::post('/import-seed', [TableController::class, 'importSeed']); // <-- Tambahkan ini
Route::post('/tables/{table}', [TableController::class, 'store']);
Route::put('/tables/{table}/{id}', [TableController::class, 'update']);
Route::delete('/tables/{table}/{id}', [TableController::class, 'destroy']);
