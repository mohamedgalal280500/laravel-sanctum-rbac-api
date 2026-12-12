<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->whereNumber(['article', 'category', 'role', 'token', 'user'])->group(function (): void {
    Route::apiResource('articles', ArticleController::class);

    Route::apiResource('categories', CategoryController::class);
});
