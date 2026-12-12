<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Http\Request;

class CartController extends Controller
{
    // Lihat isi keranjang
    public function index(Request $request)
    {
        return response()->json($this->payload($request->user()->id));
    }

    // Tambah item (kalau rasa itu sudah ada, jumlahnya ditambah)
    public function store(Request $request)
    {
        $data = $request->validate([
            'variant_id' => 'required|integer|exists:product_variants,id',
            'quantity'   => 'required|integer|min:1|max:100',
        ]);

        $userId  = $request->user()->id;
        $variant = ProductVariant::with('product')->findOrFail($data['variant_id']);

        if (! $variant->product->is_active) {
            return response()->json(['message' => 'Produk tidak tersedia'], 422);
        }

        $existing = CartItem::where('user_id', $userId)
            ->where('product_variant_id', $variant->id)
            ->first();

        $newQuantity = ($existing?->quantity ?? 0) + $data['quantity'];

        if ($newQuantity > $variant->stock) {
            return response()->json([
                'message' => "Stok rasa {$variant->flavor} hanya tersisa {$variant->stock}",
            ], 422);
        }

        CartItem::updateOrCreate(
            ['user_id' => $userId, 'product_variant_id' => $variant->id],
            ['quantity' => $newQuantity]
        );

        return response()->json($this->payload($userId), 201);
    }

    // Ubah jumlah item
    public function update(Request $request, CartItem $item)
    {
        $this->ensureOwner($request, $item);

        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:100',
        ]);

        $variant = $item->variant;

        if ($data['quantity'] > $variant->stock) {
            return response()->json([
                'message' => "Stok rasa {$variant->flavor} hanya tersisa {$variant->stock}",
            ], 422);
        }

        $item->update(['quantity' => $data['quantity']]);

        return response()->json($this->payload($request->user()->id));
    }

    // Hapus item
    public function destroy(Request $request, CartItem $item)
    {
        $this->ensureOwner($request, $item);

        $item->delete();

        return response()->json($this->payload($request->user()->id));
    }

    // Item keranjang hanya boleh diubah pemiliknya
    private function ensureOwner(Request $request, CartItem $item): void
    {
        abort_unless($item->user_id === $request->user()->id, 404);
    }

    // Bentuk isi keranjang beserta totalnya
    private function payload(int $userId): array
    {
        $items = CartItem::with('variant.product')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get()
            ->map(function ($item) {
                // Harga rasa kalau diisi, kalau tidak harga dasar produk
                $price = $item->variant->unitPrice();

                return [
                    'id'           => $item->id,
                    'variant_id'   => $item->product_variant_id,
                    'product_id'   => $item->variant->product->id,
                    'product_name' => $item->variant->product->name,
                    'flavor'       => $item->variant->flavor,
                    'image'        => $item->variant->image_url ?: $item->variant->product->image_url,
                    'price'        => $price,
                    'weight'       => $item->variant->product->weight,
                    'stock'        => $item->variant->stock,
                    'quantity'     => $item->quantity,
                    'subtotal'     => $price * $item->quantity,
                ];
            });

        return [
            'items'          => $items->values(),
            'total_quantity' => $items->sum('quantity'),
            'total_weight'   => $items->sum(fn ($i) => $i['weight'] * $i['quantity']),
            'total_price'    => $items->sum('subtotal'),
        ];
    }
}