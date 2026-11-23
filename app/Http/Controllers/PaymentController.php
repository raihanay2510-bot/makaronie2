<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Midtrans\Snap;

class PaymentController extends Controller
{
    public function __construct(private OrderStatusService $statuses)
    {
    }

    // Minta token pembayaran (Snap) untuk satu pesanan
    public function pay(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Pesanan ini tidak sedang menunggu pembayaran'], 422);
        }

        if (! config('midtrans.server_key')) {
            return response()->json(['message' => 'Kunci Midtrans belum diatur di .env'], 500);
        }

        // Kalau token sudah pernah dibuat, pakai lagi (tidak membuat transaksi ganda)
        $existing = $order->payment;
        if ($existing && $existing->snap_token) {
            return response()->json([
                'order_number' => $order->order_number,
                'snap_token'   => $existing->snap_token,
                'redirect_url' => $existing->payload['redirect_url'] ?? $this->redirectUrl($existing->snap_token),
                'client_key'   => config('midtrans.client_key'),
            ]);
        }

        $this->statuses->configureMidtrans();

        $order->load('items');

        $itemDetails = $order->items->map(fn ($item) => [
            'id'       => (string) ($item->product_variant_id ?? $item->id),
            'price'    => $item->price,
            'quantity' => $item->quantity,
            'name'     => Str::limit($item->product_name . ' - ' . $item->flavor, 50, ''),
        ])->all();

        $itemDetails[] = [
            'id'       => 'ONGKIR',
            'price'    => $order->shipping_cost,
            'quantity' => 1,
            'name'     => 'Ongkir ' . $order->courier,
        ];

        $params = [
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => $order->total,
            ],
            'item_details'     => $itemDetails,
            'customer_details' => [
                'first_name' => $order->recipient_name,
                'email'      => $request->user()->email,
                'phone'      => $order->phone,
            ],
            'expiry' => ['unit' => 'hour', 'duration' => 24],
        ];

        try {
            $transaction = Snap::createTransaction($params);
        } catch (Exception $e) {
            return response()->json(['message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 502);
        }

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'snap_token'         => $transaction->token,
                'gross_amount'       => $order->total,
                'transaction_status' => 'pending',
                'payload'            => ['redirect_url' => $transaction->redirect_url],
            ]
        );

        return response()->json([
            'order_number' => $order->order_number,
            'snap_token'   => $transaction->token,
            'redirect_url' => $transaction->redirect_url,
            'client_key'   => config('midtrans.client_key'),
        ]);
    }

    // Notifikasi otomatis dari Midtrans (tanpa login, tapi dijaga tanda tangan)
    public function notification(Request $request)
    {
        $payload = $request->all();

        $orderId     = (string) ($payload['order_id'] ?? '');
        $statusCode  = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature   = (string) ($payload['signature_key'] ?? '');

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . config('midtrans.server_key'));

        if (! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Tanda tangan tidak valid'], 403);
        }

        $order = Order::where('order_number', $orderId)->first();

        if (! $order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        // Pastikan nominal dari Midtrans sama dengan total pesanan
        if ((int) round((float) $grossAmount) !== (int) $order->total) {
            return response()->json(['message' => 'Nominal tidak cocok'], 422);
        }

        $this->statuses->applyMidtrans($order, $payload);

        return response()->json(['message' => 'OK']);
    }

    // Tanya status langsung ke Midtrans, lalu perbarui pesanan
    public function sync(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if (! config('midtrans.server_key')) {
            return response()->json(['message' => 'Kunci Midtrans belum diatur di .env'], 500);
        }

        try {
            $status = $this->statuses->fetchMidtransStatus($order->order_number);
        } catch (Exception $e) {
            return response()->json(['message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 502);
        }

        if ($status === null) {
            return response()->json(['message' => 'Belum ada transaksi pembayaran untuk pesanan ini'], 422);
        }

        $this->statuses->applyMidtrans($order, $status);

        return response()->json($order->fresh()->load('items', 'payment'));
    }

    // Pelanggan membatalkan pesanan yang belum dibayar
    public function cancel(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Hanya pesanan yang menunggu pembayaran yang bisa dibatalkan'], 422);
        }

        // Kalau sudah pernah membuat transaksi di Midtrans, periksa dulu statusnya di sana
        if ($order->payment && config('midtrans.server_key')) {
            try {
                $remote = $this->statuses->fetchMidtransStatus($order->order_number);

                if ($remote !== null) {
                    $remoteStatus = $remote['transaction_status'] ?? null;

                    // Sudah dibayar: tidak boleh dibatalkan, status diperbarui jadi paid
                    if (in_array($remoteStatus, ['capture', 'settlement'], true)) {
                        $this->statuses->applyMidtrans($order, $remote);

                        return response()->json(['message' => 'Pesanan sudah dibayar, tidak bisa dibatalkan'], 422);
                    }

                    // Sudah batal atau kedaluwarsa di Midtrans: samakan saja
                    if (in_array($remoteStatus, ['expire', 'cancel', 'deny', 'failure'], true)) {
                        $this->statuses->applyMidtrans($order, $remote);

                        return response()->json($order->fresh()->load('items', 'payment'));
                    }

                    // Masih menunggu pembayaran: batalkan juga di Midtrans supaya tidak bisa dibayar lagi
                    if ($remoteStatus === 'pending') {
                        $this->statuses->cancelAtMidtrans($order->order_number);
                    }
                }
            } catch (Exception $e) {
                return response()->json(['message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 502);
            }
        }

        $order = $this->statuses->cancelLocally($order);

        return response()->json($order->load('items', 'payment'));
    }

    // Alamat halaman bayar dari token (dipakai kalau alamat aslinya belum tersimpan)
    private function redirectUrl(string $token): string
    {
        $host = config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';

        return "https://{$host}/snap/v4/redirection/{$token}";
    }
}