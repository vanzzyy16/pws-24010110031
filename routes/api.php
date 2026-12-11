<?php

use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

Route::get('provinces/{province}/cities', [CityController::class, 'byProvince']);
Route::apiResource('provinces', ProvinceController::class);

Route::apiResource('cities', CityController::class);
