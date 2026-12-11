
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Makaronié!! | Camilan Lezat</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">

<header>
    <div class="logo">Makaronié!!</div>

    <nav>
        <a href="#home">Dashboard</a>
        <a href="#menu">Menu</a>
        <a href="#tentang">Tentang Kami</a>

        @auth
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="nav-history">
                    Dashboard Admin
                </a>
            @else
                <a href="{{ route('orders.index') }}" class="nav-history">
                    Riwayat Pesanan
                </a>
            @endif

            <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                @csrf
                <button type="submit" style="background:none; border:none; color:inherit; cursor:pointer; font:inherit;">
                    Logout
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="nav-login">
                Login
            </a>
        @endauth

        <a href="#keranjang" class="nav-cart">
            🛒 Keranjang (<span id="cart-count">0</span>)
        </a>
    </nav>
</header>

<!-- HERO -->
<section class="hero" id="home">
    <div class="hero-text">
        <h1>
            Temukan Camilan <span>Lezat</span> di Setiap Gigitan!
        </h1>

        <p>
            Nikmati makaroni renyah dengan berbagai pilihan rasa,
            gurih, pedas, dan bikin ketagihan. Teman terbaik untuk
            setiap suasana bersama Makaronie.
        </p>

        <a href="#menu" class="btn">Lihat Menu</a>
    </div>

    <img src="{{ asset('images/3makaronie.png') }}" alt="Makaronie">
</section>


<!-- MENU PRODUK -->
<section class="section" id="menu">

    <h2>Menu Favorit Kami</h2>

    <p class="subtitle">
        Pilih makaroni favoritmu dan nikmati kelezatannya!
    </p>

    <div class="category-tabs">
        <button class="category-tab active" onclick="showCategory('Bantet', this)">
            Makaroni Bantet
        </button>

        <button class="category-tab" onclick="showCategory('Cikruh', this)">
            Makaroni Cikruh
        </button>

        <button class="category-tab" onclick="showCategory('Spiral', this)">
            Makaroni Spiral
        </button>
    </div>

    @php
        $productImages = [
            'Bantet' => [
                'Original (Gurih)' => 'images/bantet/bantet ori.png',
                'Pedas' => 'images/bantet/bantet pedas-daunjeruk.png',
                'Extra Pedas' => 'images/bantet/bantet extra pedas.png',
            ],

            'Cikruh' => [
                'Asin Gurih' => 'images/cikruh/Cikruh Original.png',
                'Pedas' => 'images/cikruh/cikruh Pedas Daun Jeruk.png',
                'Extra Pedas' => 'images/cikruh/Cikruh Extra Pedas Daun Jeruk.png',
            ],

            'Spiral' => [
                'Asin Gurih' => 'images/spiral/Asin Gurih spiral.png',
                'Pedas' => 'images/spiral/pedas spiral.png',
                'Extra Pedas' => 'images/spiral/spiarl extra.png',
                'Jagung Bakar' => 'images/spiral/spiral jagugbakar.png',
                'BBQ' => 'images/spiral/bbq spiral.png',
                'Rumput Laut' => 'images/spiral/rumputlaut spri.png',
            ],
        ];

        $productDescriptions = [
            'Bantet' => [
                'Original (Gurih)' => 'Makaroni bantet dengan cita rasa gurih klasik, renyah, dan nikmat untuk teman ngemil kapan saja.',
                'Pedas' => 'Makaroni bantet renyah dengan balutan bumbu pedas yang menggugah selera.',
                'Extra Pedas' => 'Sensasi makaroni bantet dengan rasa pedas ekstra untuk pencinta camilan pedas.',
            ],

            'Cikruh' => [
                'Asin Gurih' => 'Makaroni cikruh renyah dengan perpaduan rasa asin dan gurih yang pas di setiap gigitan.',
                'Pedas' => 'Makaroni cikruh dengan bumbu pedas yang lezat dan bikin ketagihan.',
                'Extra Pedas' => 'Makaroni cikruh dengan sensasi pedas lebih kuat untuk kamu yang suka tantangan.',
            ],

            'Spiral' => [
                'Asin Gurih' => 'Makaroni spiral renyah dengan rasa asin gurih yang cocok menemani waktu santai.',
                'Pedas' => 'Makaroni spiral dengan balutan bumbu pedas yang nikmat.',
                'Extra Pedas' => 'Makaroni spiral renyah dengan sensasi pedas ekstra.',
                'Jagung Bakar' => 'Makaroni spiral dengan cita rasa jagung bakar yang gurih dan khas.',
                'BBQ' => 'Makaroni spiral dengan bumbu BBQ yang gurih dan menggugah selera.',
                'Rumput Laut' => 'Makaroni spiral dengan perpaduan rasa rumput laut yang gurih dan lezat.',
            ],
        ];
    @endphp

    <div class="products">

        @forelse ($products as $product)

            @php
                $image = $productImages[$product->category][$product->variant] ?? null;

                $description = $productDescriptions[$product->category][$product->variant]
                    ?? 'Makaroni renyah dengan rasa yang lezat untuk menemani waktu santaimu.';
            @endphp

            <div class="product-card" data-category="{{ $product->category }}">

                @if ($image)
                    <img
                        class="product-image"
                        src="{{ asset($image) }}"
                        alt="{{ $product->name }} {{ $product->variant }}"
                    >
                @endif

                <div class="product-info">

                   <h3>{{ $product->category }} {{ $product->variant }}</h3>

                    <p>Varian: {{ $product->variant }}</p>

                    <p>{{ $description }}</p>

                    <div class="price">
                        Rp{{ number_format($product->price, 0, ',', '.') }}
                    </div>

                    <p>Stok tersedia: {{ $product->stock }} buah</p>

                    @if ($product->category === 'Bantet' || $product->category === 'Cikruh')
                        <label class="addon-option">
                            <input
                                type="checkbox"
                                id="daun-jeruk-{{ $product->id }}"
                            >
                            Tambahan Daun Jeruk (+Rp1.000)
                        </label>
                    @endif

                    @if ($product->stock > 0)

                        <button
                            class="small-btn"
                            onclick="addProductToCart(
                                @js($product->name . ' - ' . $product->variant),
                                {{ $product->price }},
                                {{ $product->id }},
                                {{ $product->category === 'Bantet' || $product->category === 'Cikruh' ? 'true' : 'false' }}
                            )"
                        >
                            Tambah ke Keranjang
                        </button>

                    @else

                        <button class="small-btn" disabled>
                            Stok Habis
                        </button>

                    @endif

                    <button
                        class="detail-btn"
                        onclick="showDetail(
                            @js($product->name . ' - ' . $product->variant),
                            {{ $product->price }},
                            @js($description)
                        )"
                    >
                        Lihat Detail
                    </button>

                </div>
            </div>

        @empty

            <p>Belum ada produk tersedia.</p>

        @endforelse

    </div>
</section>

<!-- KERANJANG -->
<section class="section" id="keranjang">

    <h2>Keranjang Belanja 🛒</h2>

    <p class="subtitle">
        Periksa pesananmu sebelum checkout.
    </p>

    <div id="cart-items">
        <p>Keranjang masih kosong.</p>
    </div>

    <h3 id="total-harga">Total: Rp0</h3>

    <br>

    <button class="btn" onclick="checkout()">
        Checkout
    </button>

    <!-- FORM CHECKOUT -->
    <div class="checkout-box" id="checkout-form">

        <h2>Form Checkout</h2>

        <form id="form-pesanan">

            <label>Nama Lengkap</label>

            <input
                type="text"
                id="nama-pelanggan"
                placeholder="Masukkan nama lengkap"
                required
            >

            <small id="error-nama" class="error-message"></small>

            <label>Nomor HP</label>

            <input
                type="tel"
                id="nomor-hp"
                placeholder="Masukkan nomor HP"
                required
            >

            <small id="error-hp" class="error-message"></small>

            <label>Alamat Lengkap</label>

            <textarea
                id="alamat-pelanggan"
                placeholder="Masukkan alamat pengiriman"
                required
            ></textarea>

            <small id="error-alamat" class="error-message"></small>

            <label>Metode Pembayaran</label>

            <div class="payment-online">

                <input
                    type="hidden"
                    id="metode-pembayaran"
                    value="Midtrans"
                >

                <div class="payment-info">

                    <strong>💳 Pembayaran Online</strong>

                    <p>
                        Pembayaran melalui Midtrans.
                    </p>

                    <span>
                        Bank Transfer • QRIS • E-Wallet
                    </span>

                </div>

            </div>

            <small id="error-pembayaran" class="error-message"></small>

            <button
                type="button"
                class="btn"
                onclick="placeOrder()"
            >
                Buat Pesanan
            </button>

        </form>

    </div>

    <div id="pesan-sukses" class="success-message"></div>

</section>

<!-- TENTANG KAMI -->
<section class="section about" id="tentang">

    <h2>Tentang Makaronie</h2>

    <p>
        Makaronie hadir sebagai teman camilan di setiap momen.
        Kami menyediakan pilihan makaroni dengan rasa yang lezat,
        harga terjangkau, dan kualitas yang selalu kami jaga.
        Yuk, temukan rasa favoritmu bersama Makaronie!
    </p>

</section>

<!-- FOOTER -->
<footer>

    <p>© 2026 Makaronie. Semua Hak Dilindungi.</p>

    <p>Camilan Lezat, Teman Setiap Saat ❤️</p>

</footer>

<!-- POPUP DETAIL PRODUK -->
<div class="detail-overlay" id="detail-popup">

    <div class="detail-box">

        <h2 id="detail-name">Nama Produk</h2>

        <p id="detail-price">Harga Produk</p>

        <p id="detail-description">
            Deskripsi Produk
        </p>

        <button class="close-detail" onclick="closeDetail()">
            Tutup
        </button>

    </div>

</div>

<!-- NOTIFIKASI KERANJANG -->
<div id="cart-notification" class="cart-notification">

    <span class="notification-icon">✓</span>

    <div>
        <strong>Berhasil ditambahkan!</strong>

        <p id="notification-message"></p>
    </div>

</div>

<!-- JAVASCRIPT -->
<script src="{{ asset('js/app.js') }}"></script>

</body>
</html>
