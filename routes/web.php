<?php

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $products = Product::with(['category', 'variants'])
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return view('welcome', compact('products'));
});

// Halaman dashboard admin (login dan datanya ditangani lewat API)
Route::view('/admin', 'admin');

// Tujuan tautan reset password dari email: arahkan ke halaman utama,
// lalu app.js membuka popup reset dengan token dan email yang sudah terisi
Route::get('/reset-password', function (Request $request) {
    return redirect('/?' . http_build_query([
        'reset_token' => $request->query('token'),
        'email'       => $request->query('email'),
    ]));
});