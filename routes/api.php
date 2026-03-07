<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Register API endpoints for this project here.
|
*/

Route::post('/login', [AuthController::class, 'login']);
