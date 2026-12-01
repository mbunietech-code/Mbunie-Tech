<?php

use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

Route::get('site', [PublicSiteController::class, 'content'])->middleware('throttle:120,1');
Route::post('contact', [PublicSiteController::class, 'contact'])->middleware('throttle:5,1');
