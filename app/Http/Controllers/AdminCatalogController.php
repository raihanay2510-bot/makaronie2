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
            ->paginate(100);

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

        // Foto rasa unggahan admin ikut dihapus dari storage
        foreach ($product->variants as $variant) {
            $this->deleteVariantImage($variant);
        }

        // Rasa ikut terhapus. Riwayat pesanan tetap utuh karena nama dan harganya sudah disalin.
        $product->delete();

        return response()->json(['message' => 'Produk dihapus']);
    }

    // ===== Rasa dan stok =====

    // Dikirim sebagai multipart/form-data (FormData) kalau ada foto
    public function storeVariant(Request $request, Product $product)
    {
        $data = $request->validate([
            'flavor' => [
                'required', 'string', 'max:100',
                Rule::unique('product_variants', 'flavor')->where('product_id', $product->id),
            ],
            'price' => 'nullable|integer|min:0',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $attributes = [
            'flavor' => $data['flavor'],
            'price'  => $data['price'] ?? null,
            'stock'  => $data['stock'] ?? 0,
        ];

        if ($request->hasFile('image')) {
            $attributes['image'] = $request->file('image')->store('variants', 'public');
        }

        $variant = $product->variants()->create($attributes);

        return response()->json($variant, 201);
    }

    // Diubah lewat POST (bukan PUT) supaya unggahan foto terbaca.
    // Kirim remove_image=1 untuk menghapus foto rasa.
    public function updateVariant(Request $request, ProductVariant $variant)
    {
        $data = $request->validate([
            'flavor' => [
                'sometimes', 'required', 'string', 'max:100',
                Rule::unique('product_variants', 'flavor')
                    ->where('product_id', $variant->product_id)
                    ->ignore($variant->id),
            ],
            'price'        => 'sometimes|nullable|integer|min:0',
            'stock'        => 'sometimes|required|integer|min:0',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_image' => 'nullable|boolean',
        ]);

        // price kosong = kembali memakai harga dasar produk
        $attributes = collect($data)->only(['flavor', 'price', 'stock'])->all();

        if ($request->hasFile('image')) {
            $this->deleteVariantImage($variant);
            $attributes['image'] = $request->file('image')->store('variants', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteVariantImage($variant);
            $attributes['image'] = null;
        }

        $variant->update($attributes);

        return response()->json($variant->fresh());
    }

    public function destroyVariant(ProductVariant $variant)
    {
        $this->deleteVariantImage($variant);

        $variant->delete();

        return response()->json(['message' => 'Rasa dihapus']);
    }

    // Hapus file foto rasa, hanya kalau itu unggahan admin (folder storage "variants/").
    // Foto lama di folder public/images tidak disentuh.
    private function deleteVariantImage(ProductVariant $variant): void
    {
        if ($variant->image && str_starts_with($variant->image, 'variants/')) {
            Storage::disk('public')->delete($variant->image);
        }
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