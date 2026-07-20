<?php

use App\Http\Controllers\PricingController;
use Illuminate\Support\Facades\Route;

// GET /aws/pricelist/api?service=AmazonEC2&region=us-west-2&limit=5
Route::get('/aws/pricelist/api', [PricingController::class, 'index']);

// GET /aws/pricelist/api/services
Route::get('/aws/pricelist/api/services', [PricingController::class, 'services']);

// GET /aws/pricelist/api/{sku}?service=AmazonEC2
Route::get('/aws/pricelist/api/{sku}', [PricingController::class, 'show']);
