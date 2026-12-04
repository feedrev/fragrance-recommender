<?php

use App\Http\Controllers\FragranceController;
use Illuminate\Support\Facades\Route;

Route::get('/fragrances', [FragranceController::class, 'index']);
Route::get('/fragrances/{id}/similar', [FragranceController::class, 'similar']);
Route::get('/fragrances/{id}', [FragranceController::class, 'show']);
