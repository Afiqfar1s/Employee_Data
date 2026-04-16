<?php

use App\Http\Controllers\Api\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/staff', [StaffController::class, 'index']);
Route::get('/staff/{staff}', [StaffController::class, 'show']);
Route::post('/staff', [StaffController::class, 'store']);
Route::put('/staff/{staff}', [StaffController::class, 'update']);
Route::delete('/staff/{staff}', [StaffController::class, 'destroy']);
