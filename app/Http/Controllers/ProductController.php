<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // Katalog: hanya produk aktif, bisa dicari (?search=) dan difilter (?category_id=)
    public function index(Request $request)
    {
        $products = Product::with(['category', 'variants'])
            ->withSum('variants as total_stock', 'stock')
            ->where('is_active', true)
            ->when($request->query('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhereHas('variants', fn ($v) => $v->where('flavor', 'like', "%{$search}%"));
                });
            })
            ->when($request->query('category_id'), function ($query, $categoryId) {
                $query->where('category_id', $categoryId);
            })
            ->orderBy('name')
            ->paginate(12);

        return response()->json($products);
    }

    // Detail satu produk
    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['category', 'variants']);
        $product->total_stock = $product->variants->sum('stock');

        return response()->json($product);
    }

    // Daftar kategori
    public function categories()
    {
        return response()->json(Category::orderBy('name')->get());
    }
}