<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Transaction;

class OrderStatusService
{
    public function configureMidtrans(): void
    {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    // Status transaksi dari Midtrans. Hasilnya null kalau belum ada transaksinya.
    public function fetchMidtransStatus(string $orderNumber): ?array
    {
        $this->configureMidtrans();

        try {
            return (array) Transaction::status($orderNumber);
        } catch (Exception $e) {
            if ($e->getCode() === 404) {
                return null;
            }

            throw $e;
        }
    }

    // Membatalkan transaksi yang masih menunggu pembayaran di sisi Midtrans
    public function cancelAtMidtrans(string $orderNumber): void
    {
        $this->configureMidtrans();

        Transaction::cancel($orderNumber);
    }

    // Terapkan status dari Midtrans ke pesanan. Aman dijalankan berulang kali.
    public function applyMidtrans(Order $order, array $payload): Order
    {
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus       = $payload['fraud_status'] ?? null;

        $newStatus = match (true) {
            $transactionStatus === 'capture' && $fraudStatus === 'challenge' => 'pending',
            in_array($transactionStatus, ['capture', 'settlement'], true)    => 'paid',
            in_array($transactionStatus, ['deny', 'cancel', 'failure'], true) => 'cancelled',
            $transactionStatus === 'expire'                                  => 'expired',
            default                                                          => 'pending',
        };

        return DB::transaction(function () use ($order, $payload, $newStatus, $transactionStatus, $fraudStatus) {
            $order = Order::lockForUpdate()->find($order->id);

            $existing = Payment::where('order_id', $order->id)->first();

            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'transaction_id'     => $payload['transaction_id'] ?? null,
                    'payment_type'       => $payload['payment_type'] ?? null,
                    'transaction_status' => $transactionStatus ?? 'pending',
                    'fraud_status'       => $fraudStatus,
                    'gross_amount'       => $order->total,
                    'paid_at'            => $newStatus === 'paid' ? now() : null,
                    // digabung dengan data lama supaya redirect_url tidak hilang
                    'payload'            => array_merge($existing?->payload ?? [], $payload),
                ]
            );

            // Status pesanan hanya boleh berubah dari "pending"
            if ($order->status === 'pending' && $newStatus !== 'pending') {
                $this->moveFromPending($order, $newStatus);
            }

            return $order->fresh();
        });
    }

    // Pembatalan oleh pelanggan (stok dikembalikan)
    public function cancelLocally(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->find($order->id);

            if ($order->status === 'pending') {
                $this->moveFromPending($order, 'cancelled');

                Payment::where('order_id', $order->id)->update(['transaction_status' => 'cancel']);
            }

            return $order->fresh();
        });
    }

        // Pesanan tidak dibayar sampai batas waktu (stok dikembalikan)
    public function expireLocally(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->find($order->id);

            if ($order->status === 'pending') {
                $this->moveFromPending($order, 'expired');

                Payment::where('order_id', $order->id)->update(['transaction_status' => 'expire']);
            }

            return $order->fresh();
        });
    }
    
        // Pesanan sudah dibayar tapi dibatalkan admin sebelum dikirim: stok kembali, dana menunggu dikembalikan
    public function cancelPaid(Order $order): ?Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->find($order->id);

            if ($order->status !== 'paid' || in_array($order->shipping_status, ['shipped', 'delivered'], true)) {
                return null;
            }

            $order->update(['status' => 'refund_pending']);
            $this->restoreStock($order);

            return $order->fresh();
        });
    }
    
    // Pindahkan pesanan dari "pending" ke status akhir. Kalau batal atau kedaluwarsa, stok kembali.
    public function moveFromPending(Order $order, string $newStatus): void
    {
        $order->update(['status' => $newStatus]);

        if (in_array($newStatus, ['cancelled', 'expired'], true)) {
            $this->restoreStock($order);
        }
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product_variant_id) {
                $item->variant()->increment('stock', $item->quantity);
            }
        }
    }
}