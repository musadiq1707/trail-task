<?php

use App\Http\Controllers\Api\HoldController;
use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/quote', [QuoteController::class, 'index']);
Route::post('/holds', [HoldController::class, 'store']);
Route::post('/holds/{id}/confirm', [HoldController::class, 'confirm'])->whereNumber('id');
