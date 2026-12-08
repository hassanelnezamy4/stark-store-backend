<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Api\InquiryController;

// ===== AUTH - أي حد يقدر يسجل ويدخل =====
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ===== PUBLIC - أي حد يقدر يشوف المنتجات =====
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);

// ===== 3 - الزبون يبعت استفسار من غير ما يسجل دخول =====
Route::post('/inquiries', [InquiryController::class, 'store']);

// ===== PROTECTED - لازم تكون مسجل دخول =====
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // ===== تعديل 1: طلباتي + حسابي للزبون =====
    Route::get('/my-orders', [OrderController::class, 'myOrders']);
    Route::get('/my-inquiries', [InquiryController::class, 'myInquiries']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    // ===== تعديل 2: الطلب لازم يكون مسجل دخول عشان يتحفظ باسمه =====
    Route::post('/orders', [OrderController::class, 'store']);

    // ===== ADMIN ONLY - هنحميها جوه الـ Controller بعد كده =====
    // Categories
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    // Products
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);

    // Sub Products ( Variants )
    Route::post('/products/{id}/variants', [ProductController::class, 'addVariant']);
    Route::put('/products/{productId}/variants/{variantId}', [ProductController::class, 'updateVariant']);
    Route::delete('/products/{productId}/variants/{variantId}', [ProductController::class, 'deleteVariant']);

    // Orders - الادمن بس اللي يشوف كل الطلبات ويغير حالتها
    Route::get('/orders', [OrderController::class, 'index']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);

    // ===== CRUD الطلبات - جديد: تعديل وحذف =====
    Route::put('/orders/{order}', [OrderController::class, 'update']);
    Route::delete('/orders/{order}', [OrderController::class, 'destroy']);

    // ===== 3 - إدارة الاستفسارات - الادمن بس =====
    Route::get('/inquiries', [InquiryController::class, 'index']);
    Route::put('/inquiries/{id}/reply', [InquiryController::class, 'reply']);
    Route::delete('/inquiries/{id}', [InquiryController::class, 'destroy']);
});
