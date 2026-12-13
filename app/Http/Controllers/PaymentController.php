<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Midtrans\CoreApi;
use Midtrans\Snap;

class PaymentController extends Controller
{
    // Alasan pembatalan yang bisa dipilih pelanggan
    private const CANCEL_REASONS = [
        'salah_pesan'   => 'Salah memilih produk atau rasa',
        'ubah_alamat'   => 'Ingin mengubah alamat atau kurir',
        'ganti_metode'  => 'Ingin mengganti metode pembayaran',
        'tidak_jadi'    => 'Tidak jadi membeli',
        'lainnya'       => 'Lainnya',
    ];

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

        $data = $request->validate([
            'method' => 'nullable|in:gopay,dana,ovo,card',
        ]);

        $method = $data['method'] ?? null;

        // Metode yang ditawarkan di jendela Midtrans. Tanpa pilihan (null) = semua metode yang aktif.
        $enabledPayments = [
            'gopay' => ['gopay'],
            'dana'  => ['dana'],
            'ovo'   => ['ovo'],
            'card'  => ['credit_card', 'bca_va', 'bni_va', 'bri_va', 'permata_va', 'cimb_va', 'echannel', 'other_va'],
        ][$method] ?? null;

        $existing = $order->payment;

        // QRIS di dalam web sudah dipilih sebelumnya: pesanan ini memakai metode itu
        if ($existing && ($existing->payload['direct'] ?? null)) {
            return response()->json([
                'message' => 'Pesanan ini sudah memakai pembayaran QRIS. Selesaikan dengan QRIS, atau batalkan pesanan lalu buat ulang.',
            ], 422);
        }

        // Kalau token untuk metode yang sama sudah dibuat, pakai lagi (tidak membuat transaksi ganda)
        if ($existing && $existing->snap_token && ($existing->payload['snap_method'] ?? null) === $method) {
            return response()->json([
                'order_number' => $order->order_number,
                'snap_token'   => $existing->snap_token,
                'redirect_url' => $existing->payload['redirect_url'] ?? $this->redirectUrl($existing->snap_token),
                'client_key'   => config('midtrans.client_key'),
            ]);
        }

        $this->statuses->configureMidtrans();

        $order->load('items');

        $params = [
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => $order->total,
            ],
            'item_details'     => $this->itemDetails($order),
            'customer_details' => [
                'first_name' => $order->recipient_name,
                'email'      => $request->user()->email,
                'phone'      => $order->phone,
            ],
            'expiry' => ['unit' => 'hour', 'duration' => 24],
        ];

        if ($enabledPayments) {
            $params['enabled_payments'] = $enabledPayments;
        }

        try {
            $transaction = Snap::createTransaction($params);
        } catch (Exception $e) {
            // Order yang sudah punya transaksi di Midtrans tidak bisa berganti metode
            if (str_contains(strtolower($e->getMessage()), 'already')) {
                return response()->json([
                    'message' => 'Pesanan ini sudah punya transaksi dengan metode lain. Selesaikan dulu pembayarannya, atau batalkan pesanan lalu buat ulang.',
                ], 422);
            }

            return response()->json(['message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 502);
        }

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'snap_token'         => $transaction->token,
                'gross_amount'       => $order->total,
                'transaction_status' => 'pending',
                'payload'            => array_merge($existing?->payload ?? [], [
                    'redirect_url' => $transaction->redirect_url,
                    'snap_method'  => $method,
                ]),
            ]
        );

        return response()->json([
            'order_number' => $order->order_number,
            'snap_token'   => $transaction->token,
            'redirect_url' => $transaction->redirect_url,
            'client_key'   => config('midtrans.client_key'),
        ]);
    }

    // Pembayaran langsung di dalam web (Midtrans Core API): QRIS atau Virtual Account BCA, BNI, BRI.
    // Kode QR atau nomor VA ditampilkan oleh halaman toko, tanpa jendela Midtrans.
    public function payDirect(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'method' => 'required|in:qris,bca,bni,bri',
        ]);

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Pesanan ini tidak sedang menunggu pembayaran'], 422);
        }

        if (! config('midtrans.server_key')) {
            return response()->json(['message' => 'Kunci Midtrans belum diatur di .env'], 500);
        }

        // Kalau pembayaran langsung sudah pernah dibuat, tampilkan lagi (tidak membuat transaksi ganda)
        $saved = $order->payment?->payload['direct'] ?? null;

        if ($saved) {
            if (($saved['method'] ?? null) !== $data['method']) {
                return response()->json([
                    'message' => 'Pesanan ini sudah memakai metode pembayaran lain. Selesaikan dengan metode itu, atau batalkan pesanan lalu buat ulang.',
                ], 422);
            }

            return response()->json($this->directResponse($order, $saved));
        }

        $this->statuses->configureMidtrans();

        $order->load('items');

        $isQris = $data['method'] === 'qris';

        $params = [
            'payment_type'        => $isQris ? 'qris' : 'bank_transfer',
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => $order->total,
            ],
            'item_details'     => $this->itemDetails($order),
            'customer_details' => [
                'first_name' => $order->recipient_name,
                'email'      => $request->user()->email,
                'phone'      => $order->phone,
            ],
        ];

        if ($isQris) {
            $params['qris']          = ['acquirer' => 'gopay'];
            $params['custom_expiry'] = ['expiry_duration' => 60, 'unit' => 'minute'];
        } else {
            $params['bank_transfer'] = ['bank' => $data['method']];
            $params['custom_expiry'] = ['expiry_duration' => 24, 'unit' => 'hour'];
        }

        try {
            // Diubah ke array biasa, termasuk isi di dalamnya
            $result = json_decode(json_encode(CoreApi::charge($params)), true) ?: [];
        } catch (Exception $e) {
            return response()->json(['message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 502);
        }

        if (! in_array((string) ($result['status_code'] ?? ''), ['200', '201'], true)) {
            return response()->json([
                'message' => 'Midtrans menolak transaksi: ' . ($result['status_message'] ?? 'alasan tidak diketahui'),
            ], 422);
        }

        // Alamat gambar kode QR (hanya untuk QRIS)
        $qrUrl = null;
        foreach (($result['actions'] ?? []) as $action) {
            if (str_starts_with($action['name'] ?? '', 'generate-qr-code')) {
                $qrUrl = $action['url'] ?? null;
                break;
            }
        }

        $direct = [
            'method'      => $data['method'],
            'bank'        => $isQris ? null : $data['method'],
            'va_number'   => $result['va_numbers'][0]['va_number'] ?? null,
            'qr_url'      => $qrUrl,
            'qr_string'   => $result['qr_string'] ?? null,
            'expiry_time' => $result['expiry_time'] ?? null,
        ];

        if ($isQris && ! $direct['qr_url']) {
            return response()->json(['message' => 'Midtrans tidak mengirim kode QR. Coba metode lain.'], 502);
        }

        if (! $isQris && ! $direct['va_number']) {
            return response()->json(['message' => 'Midtrans tidak mengirim nomor Virtual Account. Coba metode lain.'], 502);
        }

        $existing = $order->payment;

        Payment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'transaction_id'     => $result['transaction_id'] ?? null,
                'payment_type'       => $result['payment_type'] ?? null,
                'gross_amount'       => $order->total,
                'transaction_status' => 'pending',
                // digabung dengan data lama supaya tidak ada yang hilang
                'payload'            => array_merge($existing?->payload ?? [], ['direct' => $direct]),
            ]
        );

        return response()->json($this->directResponse($order, $direct));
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

    // Pelanggan membatalkan pesanan dengan alasan.
    // Selama belum dikirim: pesanan yang belum dibayar menjadi "cancelled", pesanan yang sudah dibayar
    // menjadi "refund_pending" (dana dikembalikan admin). Pesanan yang sudah dikirim tidak bisa dibatalkan.
    public function cancel(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'reason' => 'required|in:' . implode(',', array_keys(self::CANCEL_REASONS)),
            'note'   => ['nullable', 'string', 'min:10', 'max:255', 'required_if:reason,lainnya'],
        ], [
            'reason.required'   => 'Pilih alasan pembatalan',
            'reason.in'         => 'Alasan pembatalan tidak valid',
            'note.required_if'  => 'Jelaskan alasan pembatalanmu',
            'note.min'          => 'Penjelasan alasan minimal 10 karakter',
        ]);

        $reason = self::CANCEL_REASONS[$data['reason']];
        if (! empty($data['note'])) {
            $reason .= ': ' . $data['note'];
        }

        $mark = ['cancel_reason' => $reason, 'cancelled_at' => now()];

        if ($order->status === 'pending') {
            // Kalau sudah pernah membuat transaksi di Midtrans, periksa dulu statusnya di sana
            if ($order->payment && config('midtrans.server_key')) {
                try {
                    $remote = $this->statuses->fetchMidtransStatus($order->order_number);

                    if ($remote !== null) {
                        $remoteStatus = $remote['transaction_status'] ?? null;

                        if (in_array($remoteStatus, ['capture', 'settlement'], true)) {
                            // Ternyata sudah dibayar: perbarui jadi paid, lalu lanjut ke pembatalan pesanan yang sudah dibayar
                            $this->statuses->applyMidtrans($order, $remote);
                            $order = $order->fresh();
                        } elseif (in_array($remoteStatus, ['expire', 'cancel', 'deny', 'failure'], true)) {
                            // Sudah batal atau kedaluwarsa di Midtrans: samakan saja
                            $this->statuses->applyMidtrans($order, $remote);

                            return response()->json($order->fresh()->load('items', 'payment'));
                        } elseif ($remoteStatus === 'pending') {
                            // Masih menunggu pembayaran: batalkan juga di Midtrans supaya tidak bisa dibayar lagi
                            $this->statuses->cancelAtMidtrans($order->order_number);
                        }
                    }
                } catch (Exception $e) {
                    return response()->json(['message' => 'Gagal menghubungi Midtrans: ' . $e->getMessage()], 502);
                }
            }

            if ($order->status === 'pending') {
                $order = $this->statuses->cancelLocally($order);
                $order->update($mark);

                return response()->json($order->load('items', 'payment'));
            }
        }

        if ($order->status === 'paid') {
            if (in_array($order->shipping_status, ['shipped', 'delivered'], true)) {
                return response()->json(['message' => 'Pesanan sudah dalam pengiriman, tidak bisa dibatalkan'], 422);
            }

            $result = $this->statuses->cancelPaid($order);

            if ($result === null) {
                return response()->json(['message' => 'Pesanan sudah dalam pengiriman, tidak bisa dibatalkan'], 422);
            }

            $result->update($mark);

            return response()->json($result->load('items', 'payment'));
        }

        return response()->json(['message' => 'Pesanan ini tidak bisa dibatalkan'], 422);
    }

    // Rincian barang untuk Midtrans (barang + ongkir, jumlahnya harus sama dengan total pesanan)
    private function itemDetails(Order $order): array
    {
        $items = $order->items->map(fn ($item) => [
            'id'       => (string) ($item->product_variant_id ?? $item->id),
            'price'    => $item->price,
            'quantity' => $item->quantity,
            'name'     => Str::limit($item->product_name . ' - ' . $item->flavor, 50, ''),
        ])->all();

        $items[] = [
            'id'       => 'ONGKIR',
            'price'    => $order->shipping_cost,
            'quantity' => 1,
            'name'     => 'Ongkir ' . $order->courier,
        ];

        return $items;
    }

    // Bentuk balasan pembayaran langsung untuk halaman toko
    private function directResponse(Order $order, array $direct): array
    {
        return array_merge($direct, [
            'order_number' => $order->order_number,
            'total'        => (int) $order->total,
            'sandbox'      => ! config('midtrans.is_production'),
        ]);
    }

    // Alamat halaman bayar dari token (dipakai kalau alamat aslinya belum tersimpan)
    private function redirectUrl(string $token): string
    {
        $host = config('midtrans.is_production') ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';

        return "https://{$host}/snap/v4/redirection/{$token}";
    }
}