<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderStatusService;
use Exception;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending {--hours=25 : Umur pesanan (jam) sebelum diperiksa}';

    protected $description = 'Memeriksa pesanan yang tidak dibayar dan mengembalikan stoknya';

    public function handle(OrderStatusService $statuses): int
    {
        $hours = max(1, (int) $this->option('hours'));

        $expired = 0;
        $paid    = 0;
        $waiting = 0;
        $failed  = 0;

        $orders = Order::with('payment')
            ->where('status', 'pending')
            ->get()
            ->filter(function (Order $order) use ($hours) {
                // Umur dihitung dari token bayar dibuat, kalau ada (token berlaku 24 jam sejak dibuat)
                $reference = $order->payment?->created_at ?? $order->created_at;

                return $reference->lt(now()->subHours($hours));
            });

        foreach ($orders as $order) {
            try {
                if ($order->payment && config('midtrans.server_key')) {
                    $remote = $statuses->fetchMidtransStatus($order->order_number);

                    if ($remote !== null) {
                        $result = $statuses->applyMidtrans($order, $remote);

                        match ($result->status) {
                            'paid'                 => $paid++,
                            'expired', 'cancelled' => $expired++,
                            default                => $waiting++,
                        };

                        continue;
                    }
                }

                $statuses->expireLocally($order);
                $expired++;
            } catch (Exception $e) {
                $failed++;
                $this->warn("Pesanan {$order->order_number} dilewati: " . $e->getMessage());
            }
        }

        $this->info("Selesai. Kedaluwarsa atau batal: {$expired}, ternyata sudah dibayar: {$paid}, masih menunggu: {$waiting}, gagal: {$failed}");

        return self::SUCCESS;
    }
}