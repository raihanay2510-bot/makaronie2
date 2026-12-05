<?php

use Illuminate\Support\Facades\Route;
use App\Models\Product;

Route::get('/', function () {
    $products = Product::with(['category', 'variants'])
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return view('welcome', compact('products'));
});