<?php
use App\Http\Controllers\StudentController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\FeeVoucherController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
 * Legacy JSON API endpoints.
 * These are prototype routes kept for backward compatibility.
 * They are secured with auth:sanctum. All requests must include a valid Sanctum token.
 * These endpoints are NOT used by the AI assistant.
 */
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/students', [StudentController::class, 'index']);
    Route::get('/students/{id}', [StudentController::class, 'show']);
    Route::post('/students/{id}/promote', [StudentController::class, 'promote']);
    Route::post('/students/bulk-promote', [StudentController::class, 'bulkPromote']);
    Route::post('/students', [StudentController::class, 'store']);
    // Fee Structure
    Route::post('/fee-structures', [FeeStructureController::class, 'store']);
    Route::get('/fee-structures', [FeeStructureController::class, 'index']);
    Route::post('/fee-vouchers/generate', [FeeVoucherController::class, 'generate']);
    Route::post('/payments', [PaymentController::class, 'store']);
});
