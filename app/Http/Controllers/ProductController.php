<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // Katalog: hanya produk aktif.
    // Parameter: search, category_id, min_price, max_price, sort (name, price_asc, price_desc, newest)
    public function index(Request $request)
    {
        $request->validate([
            'sort'      => 'nullable|in:name,price_asc,price_desc,newest',
            'min_price' => 'nullable|integer|min:0',
            'max_price' => 'nullable|integer|min:0',
        ]);

        $query = Product::with(['category', 'variants'])
            ->withSum('variants as total_stock', 'stock')
            ->where('is_active', true)
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%")
                      ->orWhereHas('variants', fn ($v) => $v->where('flavor', 'like', "%{$search}%"));
                });
            })
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('min_price'), fn ($q, $min) => $q->where('price', '>=', $min))
            ->when($request->query('max_price'), fn ($q, $max) => $q->where('price', '<=', $max));

        match ($request->query('sort')) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest'     => $query->latest(),
            default      => $query->orderBy('name'),
        };

        return response()->json($query->paginate(12)->withQueryString());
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