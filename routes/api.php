<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\UserController;

// Route Publik (Tidak butuh token)
Route::post('/login', [AuthController::class, 'login']);

// Route Terproteksi
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Master Data Routes
    Route::apiResource('storages', StorageController::class)->except(['destroy', 'show']);
    Route::apiResource('items', ItemController::class)->except(['destroy', 'show']);

    // Stock Routes
    Route::get('/stocks/export/excel', [StockController::class, 'exportExcel']); // Taruh di atas resource/id
    Route::get('/stocks', [StockController::class, 'index']);
    Route::post('/stocks', [StockController::class, 'store']);
    Route::get('/stocks/{id}/print', [StockController::class, 'printPdf']);
    Route::get('/stocks/incoming', [StockController::class, 'incoming']);
    Route::post('/stocks/receive', [StockController::class, 'receive']);
    Route::get('/stocks/branch', [StockController::class, 'branchStocks']);
    Route::post('/stocks/consume', [StockController::class, 'consume']);
    Route::post('/stocks/stock-out', [StockController::class, 'stockOut']);

    // Document / Receipt Routes
    Route::get('/receipts/export/excel', [ReceiptController::class, 'exportExcel']); // Taruh di atas resource/id
    Route::get('/receipts', [ReceiptController::class, 'index']);
    Route::post('/receipts', [ReceiptController::class, 'store']);
    Route::get('/receipts/{id}/print', [ReceiptController::class, 'printPdf']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Manajemen User
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
});