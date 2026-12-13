<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\PersonController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->post('/auth/login', [AuthController::class, 'login']);
Route::middleware('throttle:3,1')->post('/auth/forgot-password', [AuthController::class, 'forgot']);
Route::middleware('throttle:5,1')->post('/auth/reset-password', [AuthController::class, 'reset']);
Route::middleware(['auth', 'single.session', 'password.changed'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::put('/auth/password', [AuthController::class, 'changePassword']);
    Route::get('/auth/profile', [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'profile']);
    Route::middleware(['admin', 'permission:dashboard.view'])->get('/dashboard', DashboardController::class);
    Route::middleware('permission:people.view')->group(function () {
        Route::get('/people', [PersonController::class, 'index']);
        Route::get('/people/{person}', [PersonController::class, 'show']);
    });
    Route::middleware('permission:people.create')->post('/people', [PersonController::class, 'store']);
    Route::middleware('permission:people.update')->put('/people/{person}', [PersonController::class, 'update']);
    Route::middleware('permission:people.delete')->delete('/people/{person}', [PersonController::class, 'destroy']);
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/roles', [UserController::class, 'roles']);
    });
    Route::middleware(['admin', 'permission:users.create'])->post('/users', [UserController::class, 'store']);
    Route::middleware(['admin', 'permission:users.update'])->put('/users/{user}', [UserController::class, 'update']);
    Route::middleware(['admin', 'permission:users.update'])->post('/users/{user}/unlock', [UserController::class, 'unlock']);
    Route::middleware(['admin', 'permission:users.delete'])->delete('/users/{user}', [UserController::class, 'destroy']);
    Route::middleware(['admin', 'permission:imports.create'])->post('/imports/people', [ImportController::class, 'store']);
    Route::middleware(['admin', 'permission:roles.manage'])->group(function () {
        Route::get('/permissions', [RoleController::class, 'permissions']);
        Route::post('/roles', [RoleController::class, 'store']);
        Route::put('/roles/{role}', [RoleController::class, 'update']);
        Route::delete('/roles/{role}', [RoleController::class, 'destroy']);
    });
    Route::middleware('permission:audit.view')->get('/audit', [AuditController::class, 'index']);
});
