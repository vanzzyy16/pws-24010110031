<?php

use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DistrictController;
use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

Route::get('provinces/{province}/cities', [CityController::class, 'byProvince']);
Route::apiResource('provinces', ProvinceController::class);

Route::get('cities/{city}/districts', [DistrictController::class, 'byCity']);
Route::apiResource('cities', CityController::class);

Route::apiResource('districts', DistrictController::class);
