<?php

use App\Http\Controllers\PricingController;
use Illuminate\Support\Facades\Route;

// ─── HEALTH ──────────────────────────────────────────────────────────────────
Route::get('/', [PricingController::class, 'health']);

// ─── NEW API (v2) ────────────────────────────────────────────────────────────

// Reference data
Route::get('/api/services', [PricingController::class, 'services']);
Route::get('/api/regions', [PricingController::class, 'regions']);
Route::get('/api/categories', [PricingController::class, 'categories']);
Route::get('/api/attributes', [PricingController::class, 'attributes']);

// Products (On-Demand + Reserved)
Route::get('/api/products/{sku}', [PricingController::class, 'productBySku']);
Route::get('/api/products', [PricingController::class, 'products']);

// Savings Plans
Route::get('/api/savings-plans/offerings', [PricingController::class, 'savingsPlansOfferings']);
Route::get('/api/savings-plans/rates', [PricingController::class, 'savingsPlansRates']);

// ─── LEGACY (v1 - backward compatible) ──────────────────────────────────────
Route::get('/aws/pricelist/api/services', [PricingController::class, 'services']);
Route::get('/aws/pricelist/api/{sku}', [PricingController::class, 'legacyShow']);
Route::get('/aws/pricelist/api', [PricingController::class, 'legacyIndex']);
