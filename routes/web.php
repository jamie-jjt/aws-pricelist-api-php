<?php

use App\Http\Controllers\PricingController;
use Illuminate\Support\Facades\Route;

// Health check
Route::get('/', fn() => response()->json(['status' => 'ok', 'message' => 'AWS Pricelist API (PHP)']));

// Pricing API endpoints
Route::get('/aws/pricelist/api/services', [PricingController::class, 'services']);
Route::get('/aws/pricelist/api/{sku}', [PricingController::class, 'show']);
Route::get('/aws/pricelist/api', [PricingController::class, 'index']);
