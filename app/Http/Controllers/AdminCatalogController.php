<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminCatalogController extends Controller
{
    // ===== Kategori =====

    public function categories()
    {
        return response()->json(
            Category::withCount('products')->orderBy('name')->get()
        );
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
        ]);

        return response()->json(Category::create($data), 201);
    }

    public function updateCategory(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        $category->update($data);

        return response()->json($category);
    }

    public function destroyCategory(Category $category)
    {
        if ($category->products()->exists()) {
            return response()->json(['message' => 'Kategori masih memiliki produk, tidak bisa dihapus'], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Kategori dihapus']);
    }

    // ===== Produk =====

    // Semua produk, termasuk yang nonaktif
    public function products(Request $request)
    {
        $products = Product::with(['category', 'variants'])
            ->withSum('variants as total_stock', 'stock')
            ->when($request->query('search'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->query('category_id'), fn ($q, $id) => $q->where('category_id', $id))
            ->orderBy('name')
            ->paginate(15);

        return response()->json($products);
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|integer|exists:categories,id',
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'price'       => 'required|integer|min:0',
            'weight'      => 'nullable|integer|min:1',
            'is_active'   => 'nullable|boolean',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $this->withoutNulls($data, ['weight', 'is_active']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);

        return response()->json($product->load(['category', 'variants']), 201);
    }

    public function updateProduct(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'sometimes|required|integer|exists:categories,id',
            'name'        => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'price'       => 'sometimes|required|integer|min:0',
            'weight'      => 'sometimes|nullable|integer|min:1',
            'is_active'   => 'sometimes|nullable|boolean',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $this->withoutNulls($data, ['weight', 'is_active']);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        return response()->json($product->fresh()->load(['category', 'variants']));
    }

    public function destroyProduct(Product $product)
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        // Rasa ikut terhapus. Riwayat pesanan tetap utuh karena nama dan harganya sudah disalin.
        $product->delete();

        return response()->json(['message' => 'Produk dihapus']);
    }

    // ===== Rasa dan stok =====

    public function storeVariant(Request $request, Product $product)
    {
        $data = $request->validate([
            'flavor' => [
                'required', 'string', 'max:100',
                Rule::unique('product_variants', 'flavor')->where('product_id', $product->id),
            ],
            'stock' => 'nullable|integer|min:0',
        ]);

        $variant = $product->variants()->create([
            'flavor' => $data['flavor'],
            'stock'  => $data['stock'] ?? 0,
        ]);

        return response()->json($variant, 201);
    }

    public function updateVariant(Request $request, ProductVariant $variant)
    {
        $data = $request->validate([
            'flavor' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('product_variants', 'flavor')
                    ->where('product_id', $variant->product_id)
                    ->ignore($variant->id),
            ],
            'stock' => 'sometimes|required|integer|min:0',
        ]);

        $variant->update($data);

        return response()->json($variant);
    }

    public function destroyVariant(ProductVariant $variant)
    {
        $variant->delete();

        return response()->json(['message' => 'Rasa dihapus']);
    }

    // Buang kolom yang tidak boleh kosong supaya memakai nilai bawaan database
    private function withoutNulls(array $data, array $keys): array
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] === null) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}