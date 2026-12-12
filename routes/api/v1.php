<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\ArticleStatusController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserRoleController;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:password')->name('auth.login');

Route::middleware('auth')->whereNumber(['article', 'category', 'role', 'token', 'user'])->group(function (): void {
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    // Only a full-access token may change the password or manage tokens.
    // Otherwise a leaked read-only token could create itself a stronger one.
    Route::middleware('abilities:*')->group(function (): void {
        Route::put('auth/password', [PasswordController::class, 'update'])->middleware('throttle:password')->name('auth.password');
        Route::apiResource('auth/tokens', TokenController::class)->only(['index', 'store', 'destroy'])->names('tokens');
    });

    Route::apiResource('articles', ArticleController::class);
    Route::controller(ArticleStatusController::class)->name('articles.')->group(function (): void {
        Route::post('articles/{article}/submit', 'submit')->can('submit', 'article')->name('submit');
        Route::post('articles/{article}/publish', 'publish')->can('review', 'article')->name('publish');
        Route::post('articles/{article}/reject', 'reject')->can('review', 'article')->name('reject');
        Route::post('articles/{article}/unpublish', 'unpublish')->can('review', 'article')->name('unpublish');
    });

    Route::apiResource('categories', CategoryController::class);

    Route::apiResource('users', UserController::class)->except('destroy');
    Route::put('users/{user}/roles', [UserRoleController::class, 'update'])->can('assignRoles', 'user')->name('users.roles');

    Route::apiResource('roles', RoleController::class);
    Route::get('permissions', [PermissionController::class, 'index'])->can('viewAny', Role::class)->name('permissions.index');
});
