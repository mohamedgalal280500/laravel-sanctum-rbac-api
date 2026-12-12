<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\ArticleStatusController;
use App\Http\Controllers\Api\V1\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->whereNumber(['article', 'category', 'role', 'token', 'user'])->group(function (): void {
    Route::apiResource('articles', ArticleController::class);
    Route::controller(ArticleStatusController::class)->name('articles.')->group(function (): void {
        Route::post('articles/{article}/submit', 'submit')->can('submit', 'article')->name('submit');
        Route::post('articles/{article}/publish', 'publish')->can('review', 'article')->name('publish');
        Route::post('articles/{article}/reject', 'reject')->can('review', 'article')->name('reject');
        Route::post('articles/{article}/unpublish', 'unpublish')->can('review', 'article')->name('unpublish');
    });

    Route::apiResource('categories', CategoryController::class);
});
