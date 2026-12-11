
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Makaronié</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff8f2;
            margin: 0;
            padding: 35px 20px;
            color: #493126;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            color: #d64e25;
            font-size: 30px;
            font-weight: bold;
        }

        h1 {
            color: #493126;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #927b6d;
        }

        .back-button {
            display: inline-block;
            background: #d64e25;
            color: white;
            padding: 12px 22px;
            border-radius: 25px;
            text-decoration: none;
            margin-bottom: 20px;
            transition: .3s;
        }

        .back-button:hover {
            background: #a93c1d;
        }

        .order-card {
            background: white;
            padding: 25px;
            margin: 20px 0;
            border-radius: 18px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
            border-left: 5px solid #d64e25;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 1px solid #f1e5dc;
            padding-bottom: 15px;
        }

        .order-header h3 {
            color: #d64e25;
            margin: 0;
        }

      .status {
    display: inline-block;
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
}

.status-pending {
    background: #fff0cf;
    color: #946200;
}

.status-diproses {
    background: #e3efff;
    color: #245b9e;
}

.status-dikirim {
    background: #f0e5ff;
    color: #7040a0;
}

.status-selesai {
    background: #e1f7e8;
    color: #216b35;
}

        .order-info {
            line-height: 1.8;
            margin-top: 15px;
        }

        .product-list {
            background: #fff8f2;
            padding: 15px;
            border-radius: 12px;
            margin-top: 15px;
        }

        .product-list h4 {
            margin-top: 0;
            color: #d64e25;
        }

        .product-list p {
            margin: 8px 0;
        }

        .total {
            color: #d64e25;
            font-weight: bold;
            font-size: 21px;
            text-align: right;
            margin-top: 20px;
        }

        .empty {
            text-align: center;
            background: white;
            padding: 35px;
            border-radius: 15px;
            color: #927b6d;
        }

        footer {
            text-align: center;
            margin-top: 40px;
            color: #927b6d;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            body {
                padding: 25px 15px;
            }

            .order-card {
                padding: 18px;
            }

            .total {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>
    <div class="container">

        <div class="header">
            <div class="logo">Makaronié!!</div>
            <h1>Riwayat Pesanan Saya</h1>
            <p class="subtitle">
                Terima kasih sudah berbelanja bersama kami ❤️
            </p>
        </div>

        <a href="/" class="back-button">← Kembali ke Beranda</a>

        @forelse ($orders as $order)
            <div class="order-card">

                <div class="order-header">
                    <h3>Pesanan #{{ $order->id }}</h3>

                   <span class="status status-{{ $order->status }}">
    {{ [
        'pending' => 'Menunggu',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai'
    ][$order->status] ?? ucfirst($order->status) }}
</span>
                </div>

                <div class="order-info">
                    <p>
                        <strong>Tanggal:</strong>
                        {{ $order->created_at->format('d-m-Y H:i') }}
                    </p>

                    <p>
                        <strong>Nama:</strong>
                        {{ $order->customer_name }}
                    </p>

                    <p>
                        <strong>Nomor HP:</strong>
                        {{ $order->phone }}
                    </p>

                    <p>
                        <strong>Alamat:</strong>
                        {{ $order->address }}
                    </p>
                </div>

                <div class="product-list">
                    <h4>🛒 Detail Produk</h4>

                    @foreach ($order->items as $item)
                        <p>
                            {{ $item['name'] }}
                            — {{ $item['quantity'] }} buah
                        </p>
                    @endforeach
                </div>

                <p class="total">
                    Total: Rp{{ number_format($order->total_price, 0, ',', '.') }}
                </p>

            </div>
        @empty
            <div class="empty">
                <h2>Belum Ada Pesanan 🛍️</h2>
                <p>Yuk, pilih camilan favoritmu di Makaronié!</p>
                <a href="/" class="back-button">Lihat Menu</a>
            </div>
        @endforelse

        <footer>
            © 2026 Makaronié. Camilan Lezat, Teman Setiap Saat ❤️
        </footer>

    </div>
</body>
</html>
