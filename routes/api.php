<?php

use Illuminate\Support\Facades\Route;
use Stepanenko3\NovaHealth\Http\Controllers\HealthController;

/*
|--------------------------------------------------------------------------
| Tool API Routes
|--------------------------------------------------------------------------
|
| Protected by the tool's "Authorize" middleware (the tool's ->canSee()).
|
*/

Route::get('/', HealthController::class);
