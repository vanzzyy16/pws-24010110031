<?php

use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

Route::apiResource('provinces', ProvinceController::class);
