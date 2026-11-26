<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;

class OrderActionController extends Controller
{
    public function __construct(private OrderStatusService $statuses) {}

    // Pelanggan: konfirmasi pesanan sudah diterima
    public function received(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== 'paid' || $order->shipping_status !== 'shipped') {
            return response()->json(['message' => 'Pesanan belum dikirim, belum bisa dikonfirmasi diterima'], 422);
        }

        $order->update(['shipping_status' => 'delivered']);

        return response()->json($order->fresh()->load('items'));
    }

    // Admin: batalkan pesanan yang sudah dibayar tapi belum dikirim
    public function adminCancel(Order $order)
    {
        if ($order->status === 'pending') {
            return response()->json([
                'message' => 'Pesanan belum dibayar. Biarkan pelanggan membatalkan atau menunggu kedaluwarsa otomatis',
            ], 422);
        }

        $result = $this->statuses->cancelPaid($order);

        if ($result === null) {
            return response()->json([
                'message' => 'Hanya pesanan yang sudah dibayar dan belum dikirim yang bisa dibatalkan',
            ], 422);
        }

        return response()->json($result->load('items', 'payment'));
    }

    // Admin: tandai dana sudah dikembalikan ke pelanggan (uangnya dikembalikan manual di luar sistem)
    public function adminRefund(Order $order)
    {
        if ($order->status !== 'refund_pending') {
            return response()->json(['message' => 'Pesanan ini tidak menunggu pengembalian dana'], 422);
        }

        $order->update(['status' => 'refunded']);

        Payment::where('order_id', $order->id)->update(['transaction_status' => 'refund']);

        return response()->json($order->fresh()->load('items', 'payment'));
    }
}