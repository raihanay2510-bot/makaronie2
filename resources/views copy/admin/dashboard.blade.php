
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Makaronié</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #fff8f2;
            margin: 0;
            padding: 30px 20px;
            color: #493126;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            background: #d64e25;
            color: white;
            padding: 25px;
            border-radius: 18px;
            margin-bottom: 25px;
        }

        .header h1 {
            margin: 0 0 10px;
        }

        .header p {
            margin: 0;
        }

        .summary {
            background: white;
            padding: 22px;
            border-radius: 15px;
            box-shadow: 0 3px 12px rgba(0,0,0,.06);
            margin-bottom: 25px;
        }

        .summary h2 {
            color: #d64e25;
            margin-top: 0;
        }

        .order-card {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 15px;
            box-shadow: 0 3px 12px rgba(0,0,0,.06);
        }

        .order-card h3 {
            color: #d64e25;
        }

        .total {
            font-size: 19px;
            font-weight: bold;
            color: #d64e25;
        }

        .status {
            display: inline-block;
            background: #fff0cf;
            color: #946200;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 13px;
        }

        .status-form {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .status-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .status-form select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-right: 8px;
            margin-bottom: 10px;
        }

        .status-form button {
            background: #d64e25;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
        }

        .status-form button:hover {
            background: #b83e1c;
        }

        .success {
            background: #e1f7e8;
            color: #216b35;
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .empty {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 15px;
        }

        .back {
            display: inline-block;
            background: white;
            color: #d64e25;
            border: 1px solid #d64e25;
            padding: 10px 18px;
            border-radius: 25px;
            text-decoration: none;
            margin-bottom: 20px;
        }

        @media(max-width: 600px) {
            body {
                padding: 20px 12px;
            }
        }

        /* MANAJEMEN STOK PRODUK */
.stock-section {
    margin: 30px 0;
}

.stock-section h2 {
    color: #d64e25;
}

.stock-card {
    background: white;
    padding: 20px;
    margin-bottom: 15px;
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(0,0,0,.06);
}

.stock-card h3 {
    color: #d64e25;
    margin-top: 0;
    font-size: 21px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f3e2d7;
}

.stock-info {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin: 18px 0;
}

.stock-info p {
    margin: 0;
    color: #654b3d;
    font-size: 14px;
}
.stock-info {
    display: flex;
    gap: 25px;
    flex-wrap: wrap;
    margin: 15px 0;
}

.stock-info p {
    margin: 5px 0;
}

.stock-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 15px;
}

.stock-form input {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    width: 130px;
}

.stock-form button {
    background: linear-gradient(135deg, #d64e25, #f07845);
    color: white;
    border: none;
    padding: 11px 22px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.3s;
}

.stock-form button:hover {
    background: #b83e1c;
    transform: scale(1.03);
}

.stock-form input {
    padding: 11px;
    border: 1px solid #e8cfc1;
    border-radius: 10px;
    width: 130px;
    outline: none;
}

.stock-form button:hover {
    background: #b83e1c;
}
.category-tabs {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin: 20px 0;
}

.category-tab {
    background: white;
    color: #d64e25;
    border: 2px solid #d64e25;
    padding: 12px 25px;
    border-radius: 25px;
    font-weight: bold;
    cursor: pointer;
}

.category-tab.active,
.category-tab:hover {
    background: #d64e25;
    color: white;
}

.category-content {
    display: none;
}

.category-content.active {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 18px;
    margin-top: 20px;
}

.stock-card {
    background: white;
    padding: 24px;
    margin-bottom: 0;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(73, 49, 38, 0.08);
    border: 1px solid #f3e2d7;
    transition: 0.3s;
}

.stock-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(73, 49, 38, 0.12);
}
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <h1>Dashboard Admin Makaronié</h1>
        <p>Selamat datang, {{ auth()->user()->name }} ❤️</p>
        <p>Kelola pesanan pelanggan Makaronié di sini.</p>
    </div>

    <a href="/" class="back">← Kembali ke Beranda</a>

    @if (session('success'))
        <div class="success">
            {{ session('success') }}
        </div>
    @endif

    <div class="summary">
        <h2>Ringkasan Pesanan</h2>
        <h3>Total Pesanan: {{ $orders->count() }}</h3>
        <p>Pesanan menunggu: {{ $orders->where('status', 'pending')->count() }}</p>
        <p>Pesanan diproses: {{ $orders->where('status', 'diproses')->count() }}</p>
        <p>Pesanan dikirim: {{ $orders->where('status', 'dikirim')->count() }}</p>
        <p>Pesanan selesai: {{ $orders->where('status', 'selesai')->count() }}</p>
    </div>

        <!-- MANAJEMEN STOK PRODUK -->
<div class="stock-section">

    <h2>📦 Manajemen Stok Produk</h2>
    <p>Pilih kategori untuk mengatur stok produk.</p>

    <div class="category-tabs">
        <button type="button" class="category-tab active"
                onclick="showCategory('Bantet', this)">
            Makaroni Bantet
        </button>

        <button type="button" class="category-tab"
                onclick="showCategory('Cikruh', this)">
            Makaroni Cikruh
        </button>

        <button type="button" class="category-tab"
                onclick="showCategory('Spiral', this)">
            Makaroni Spiral
        </button>
    </div>

    <!-- KATEGORI BANTET -->
    <div id="Bantet" class="category-content active">

        @foreach ($products->where('category', 'Bantet') as $product)
            @include('admin.partials.stock-card', ['product' => $product])
        @endforeach

    </div>

    <!-- KATEGORI CIKRUH -->
    <div id="Cikruh" class="category-content">

        @foreach ($products->where('category', 'Cikruh') as $product)
            @include('admin.partials.stock-card', ['product' => $product])
        @endforeach

    </div>

    <!-- KATEGORI SPIRAL -->
    <div id="Spiral" class="category-content">

        @foreach ($products->where('category', 'Spiral') as $product)
            @include('admin.partials.stock-card', ['product' => $product])
        @endforeach

    </div>

</div>

    <h2>Daftar Semua Pesanan</h2>

    @forelse ($orders as $order)

        <div class="order-card">

            <h3>Pesanan #{{ $order->id }}</h3>

            <p>
                <strong>Tanggal:</strong>
                {{ $order->created_at->format('d-m-Y H:i') }}
            </p>

            <p><strong>Nama:</strong> {{ $order->customer_name }}</p>
            <p><strong>Nomor HP:</strong> {{ $order->phone }}</p>
            <p><strong>Alamat:</strong> {{ $order->address }}</p>

            <h4>Produk:</h4>

            @foreach ($order->items as $item)
                <p>
                    {{ $item['name'] }}
                    ({{ $item['quantity'] }} buah)
                </p>
            @endforeach

            <p class="total">
                Total: Rp{{ number_format($order->total_price, 0, ',', '.') }}
            </p>

            <span class="status">
                Status: {{ ucfirst($order->status) }}
            </span>

            <form class="status-form"
                  action="{{ route('admin.orders.updateStatus', $order->id) }}"
                  method="POST">

                @csrf
                @method('PATCH')

                <label for="status-{{ $order->id }}">
                    Ubah Status Pesanan:
                </label>

                <select name="status" id="status-{{ $order->id }}">
                    <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>
                        Menunggu
                    </option>

                    <option value="diproses" {{ $order->status == 'diproses' ? 'selected' : '' }}>
                        Diproses
                    </option>

                    <option value="dikirim" {{ $order->status == 'dikirim' ? 'selected' : '' }}>
                        Dikirim
                    </option>

                    <option value="selesai" {{ $order->status == 'selesai' ? 'selected' : '' }}>
                        Selesai
                    </option>
                </select>

                <button type="submit">Simpan Status</button>

            </form>

        </div>

    @empty

        <div class="empty">
            <h3>Belum Ada Pesanan</h3>
            <p>Pesanan pelanggan akan muncul di sini.</p>
        </div>

    @endforelse

</div>
<script>
    function showCategory(category, button) {
        document.querySelectorAll('.category-content').forEach(el => {
            el.classList.remove('active');
        });

        document.querySelectorAll('.category-tab').forEach(el => {
            el.classList.remove('active');
        });

        document.getElementById(category).classList.add('active');
        button.classList.add('active');
    }
</script>
</body>
</html>
