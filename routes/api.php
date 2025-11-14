<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BusinessAnalyticsController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\AuditController;
use App\Http\Middleware\JWTAuth;

//// Auth routes
// Route::get('/auth/test', [AuthController::class, 'test'])->middleware(JWTAuth::class);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware(JWTAuth::class);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);
Route::post('/auth/request-new-password', [AuthController::class, 'requestNewPassword']);
Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

// User data routes
Route::get('/users/me', [UserController::class, 'getUserData'])->middleware(JWTAuth::class);

Route::group(['middleware' => [JWTAuth::class]], function () {
    Route::group(['prefix' => 'users'], function () {
        Route::get('/', [UserController::class, 'getUsers']);
        Route::post('/', [UserController::class, 'addUser']);
        Route::put('/{user_id}', [UserController::class, 'editUser']);
        Route::delete('/{user_id}', [UserController::class, 'deleteUser']);
        Route::get('/{user_id}', [UserController::class, 'getUserDetails']);
    });

    // Business Analytics routes
    Route::group(['prefix' => 'analytics'], function () {
        Route::get('/net-sales', [BusinessAnalyticsController::class, 'getNetSales']);
        Route::get('/total-orders', [BusinessAnalyticsController::class, 'getTotalOrders']);
        Route::get('/total-customers', [BusinessAnalyticsController::class, 'getTotalCustomers']);
        Route::get('/avg-ticket-size', [BusinessAnalyticsController::class, 'getAvgTicketSize']);
        Route::get('/sales-graph', [BusinessAnalyticsController::class, 'getSalesGraph']);
        Route::get('/orders-graph', [BusinessAnalyticsController::class, 'getOrdersGraph']);
        Route::get('/top-branches', [BusinessAnalyticsController::class, 'getTopBranches']);
        Route::get('/most-selling-items', [BusinessAnalyticsController::class, 'getMostSellingItems']);
        Route::get('/feedback', [BusinessAnalyticsController::class, 'getStoreFeedback']);
    });
    

    Route::group(['prefix' => 'store'], function() {
        Route::get('{store_id}', [StoreController::class, 'getStoreData']);
        Route::get('{store_id}/branches', [StoreController::class, 'getStoreBranches']);
    });

    // Audit routes
    Route::group(['prefix' => 'activity-logs'], function () {
        Route::get('/', [AuditController::class, 'getAuditEvents']);
        Route::get('/resource-types', [AuditController::class, 'getAuditResourceTypes']);
    });
});