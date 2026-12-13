<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    // Ringkasan untuk halaman utama dashboard
    public function summary()
    {
        return response()->json([
            'total_orders'    => Order::count(),
            'pending_orders'  => Order::where('status', 'pending')->count(),
            'paid_orders'     => Order::where('status', 'paid')->count(),
            'to_ship'         => Order::where('status', 'paid')->where('shipping_status', 'not_shipped')->count(),
            'revenue'         => (int) Order::where('status', 'paid')->sum('total'),
            'low_stock'       => ProductVariant::where('stock', '<=', 5)->count(),
            'total_customers' => User::where('role', 'customer')->count(),
        ]);
    }

    // Daftar pesanan (bisa difilter dan dicari)
    public function index(Request $request)
    {
        $orders = Order::with('items')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('shipping_status'), fn ($q, $s) => $q->where('shipping_status', $s))
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('order_number', 'like', "%{$search}%")
                      ->orWhere('recipient_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(100);

        return response()->json($orders);
    }

    // Detail satu pesanan
    public function show(Order $order)
    {
        $order->load([
            'items',
            'payment',
            'user:id,name,email,phone',
        ]);

        return response()->json($order);
    }

    // Input resi dan ubah status pengiriman
    public function updateShipping(Request $request, Order $order)
    {
        $data = $request->validate([
            'shipping_status' => 'required|in:not_shipped,packed,shipped,delivered',
            'tracking_number' => 'nullable|string|max:100|required_if:shipping_status,shipped,delivered',
        ], [
            'shipping_status.in'           => 'Status pengiriman tidak valid',
            'tracking_number.required_if'  => 'Nomor resi wajib diisi untuk status "Sedang dikirim" atau "Sudah tiba"',
        ]);

        if ($order->status !== 'paid') {
            return response()->json(['message' => 'Pesanan belum dibayar, pengiriman belum bisa diproses'], 422);
        }

        $order->update([
            'shipping_status' => $data['shipping_status'],
            'tracking_number' => $data['tracking_number'] ?? $order->tracking_number,
        ]);

        return response()->json($order->fresh()->load('items'));
    }

    // Daftar pembayaran (tanpa data mentah dari Midtrans)
    public function payments(Request $request)
    {
        $payments = Payment::query()
            ->select('id', 'order_id', 'transaction_id', 'payment_type', 'transaction_status', 'gross_amount', 'paid_at', 'created_at')
            ->with('order:id,order_number,recipient_name,total,status')
            ->when($request->query('transaction_status'), fn ($q, $s) => $q->where('transaction_status', $s))
            ->latest()
            ->paginate(15);

        return response()->json($payments);
    }
}