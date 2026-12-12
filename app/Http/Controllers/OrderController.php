<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Courier;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrderController extends Controller
{
    // Pilihan kurir dan ongkir untuk isi keranjang saat ini
    public function shippingOptions(Request $request)
    {
        $weight = $this->cartWeight($request->user()->id);

        if ($weight === 0) {
            return response()->json(['message' => 'Keranjang masih kosong'], 422);
        }

        $options = Courier::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($courier) => [
                'id'   => $courier->id,
                'name' => $courier->name,
                'cost' => $courier->costFor($weight),
            ]);

        return response()->json([
            'total_weight' => $weight,
            'options'      => $options,
        ]);
    }

    // Buat pesanan dari isi keranjang
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'recipient_name' => 'required|string|max:255',
            'phone'          => 'required|string|max:20',
            'address'        => 'required|string|max:1000',
            'city'           => 'required|string|max:100',
            'province'       => 'required|string|max:100',
            'postal_code'    => 'required|string|max:10',
            'courier_id'     => 'required|integer|exists:couriers,id',
        ]);

        $courier = Courier::where('is_active', true)->find($data['courier_id']);

        if (! $courier) {
            return response()->json(['message' => 'Kurir tidak tersedia'], 422);
        }

        $userId = $request->user()->id;

        try {
            $order = DB::transaction(function () use ($data, $courier, $userId) {
                $cartItems = CartItem::where('user_id', $userId)->get();

                if ($cartItems->isEmpty()) {
                    throw new RuntimeException('Keranjang masih kosong');
                }

                $subtotal = 0;
                $weight   = 0;
                $lines    = [];

                foreach ($cartItems as $cartItem) {
                    // lockForUpdate: kunci baris varian supaya stok tidak diambil dua pembeli sekaligus
                    $variant = ProductVariant::with('product')
                        ->lockForUpdate()
                        ->find($cartItem->product_variant_id);

                    if (! $variant || ! $variant->product->is_active) {
                        throw new RuntimeException('Ada produk di keranjang yang sudah tidak tersedia');
                    }

                    if ($cartItem->quantity > $variant->stock) {
                        throw new RuntimeException("Stok rasa {$variant->flavor} hanya tersisa {$variant->stock}");
                    }

                    // Harga selalu dari database (harga rasa, atau harga produk kalau harga rasa kosong),
                    // bukan dari kiriman frontend
                    $unitPrice    = $variant->unitPrice();
                    $lineSubtotal = $unitPrice * $cartItem->quantity;

                    $subtotal += $lineSubtotal;
                    $weight   += $variant->product->weight * $cartItem->quantity;

                    $lines[] = [
                        'variant'    => $variant,
                        'quantity'   => $cartItem->quantity,
                        'unit_price' => $unitPrice,
                        'subtotal'   => $lineSubtotal,
                    ];
                }

                $shippingCost = $courier->costFor($weight);

                $order = Order::create([
                    'order_number'    => 'MKR-' . now()->format('ymd') . '-' . strtoupper(Str::random(5)),
                    'user_id'         => $userId,
                    'recipient_name'  => $data['recipient_name'],
                    'phone'           => $data['phone'],
                    'address'         => $data['address'],
                    'city'            => $data['city'],
                    'province'        => $data['province'],
                    'postal_code'     => $data['postal_code'],
                    'courier'         => $courier->name,
                    'shipping_cost'   => $shippingCost,
                    'subtotal'        => $subtotal,
                    'total'           => $subtotal + $shippingCost,
                    'status'          => 'pending',
                    'shipping_status' => 'not_shipped',
                ]);

                foreach ($lines as $line) {
                    $order->items()->create([
                        'product_variant_id' => $line['variant']->id,
                        'product_name'       => $line['variant']->product->name,
                        'flavor'             => $line['variant']->flavor,
                        'price'              => $line['unit_price'],
                        'quantity'           => $line['quantity'],
                        'subtotal'           => $line['subtotal'],
                    ]);

                    $line['variant']->decrement('stock', $line['quantity']);
                }

                CartItem::where('user_id', $userId)->delete();

                return $order;
            });
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($order->load('items'), 201);
    }

    // Riwayat pesanan milik pelanggan yang login
    public function index(Request $request)
    {
        $orders = Order::with('items')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return response()->json($orders);
    }

    // Detail satu pesanan (hanya milik sendiri)
    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return response()->json($order->load('items'));
    }

    // Berat total isi keranjang (gram)
    private function cartWeight(int $userId): int
    {
        return (int) CartItem::with('variant.product')
            ->where('user_id', $userId)
            ->get()
            ->sum(fn ($item) => $item->variant->product->weight * $item->quantity);
    }
}