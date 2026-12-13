<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Makaronié!! | Camilan Lezat</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ @filemtime(public_path('css/style.css')) }}">

    <style>
        .mk-overlay{display:none;position:fixed;inset:0;background:rgba(60,28,10,.55);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center;padding:16px}
        .mk-overlay.show{display:flex}
        .mk-modal{position:relative;background:#fffaf5;border-radius:24px;padding:32px 28px 26px;width:100%;max-width:400px;max-height:92vh;overflow:auto;box-shadow:0 24px 60px rgba(0,0,0,.28);animation:mkPop .22s ease-out}
        @@keyframes mkPop{from{opacity:0;transform:translateY(14px) scale(.97)}to{opacity:1;transform:none}}
        .mk-close{position:absolute;top:14px;right:14px;width:34px;height:34px;border:none;border-radius:50%;background:#ffe9dc;color:#d9531e;font-size:22px;line-height:1;cursor:pointer}
        .mk-close:hover{background:#ffd6bf}
        .mk-brand{text-align:center;font-size:26px;font-weight:800;color:#d9531e;letter-spacing:-.5px}
        .mk-modal h3{text-align:center;margin:6px 0 4px;font-size:22px;color:#3b2316}
        .mk-sub{text-align:center;margin:0 0 20px;font-size:14px;color:#8a6f5e}
        .mk-modal label{display:block;font-size:13px;font-weight:700;color:#5a3d2b;margin:0 0 5px}
        .mk-modal input,.mk-modal select,.mk-modal textarea{width:100%;padding:12px 14px;margin:0 0 14px;border:1.5px solid #ecdccf;border-radius:12px;background:#fff;font:inherit;font-size:15px;color:#3b2316;box-sizing:border-box;outline:none;transition:border-color .15s,box-shadow .15s}
        .mk-modal input:focus{border-color:#d9531e;box-shadow:0 0 0 4px rgba(217,83,30,.15)}
        .mk-pass{position:relative}
        .mk-pass input{padding-right:78px}
        .mk-eye{position:absolute;right:8px;top:7px;border:none;background:#ffe9dc;color:#d9531e;font:inherit;font-size:12px;font-weight:700;padding:6px 10px;border-radius:8px;cursor:pointer}
        .mk-error{color:#c0392b;background:#fdecea;border-radius:10px;font-size:14px;padding:0 12px;max-height:0;overflow:hidden;margin-bottom:0}
        .mk-error:not(:empty){padding:9px 12px;max-height:80px;margin-bottom:14px}
        .mk-info{color:#1e7a3a;background:#e8f7ec;border-radius:10px;font-size:14px;padding:0 12px;max-height:0;overflow:hidden;margin-bottom:0}
        .mk-info:not(:empty){padding:9px 12px;max-height:120px;margin-bottom:14px}
        .mk-submit{display:block;width:100%;border:none;cursor:pointer;font-size:16px;padding:13px}
        .mk-submit:disabled{opacity:.6;cursor:wait}
        .mk-switch{text-align:center;margin:18px 0 0;font-size:14px;color:#8a6f5e}
        .mk-link{background:none;border:none;color:#d9531e;cursor:pointer;font:inherit;font-weight:700;padding:0}
        .mk-link:hover{text-decoration:underline}
        .mk-row{display:flex;gap:8px;flex-wrap:wrap}
        .mk-row .btn{flex:1}
        #mk-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#333;color:#fff;padding:12px 20px;border-radius:999px;z-index:1100;display:none;max-width:90%;text-align:center}
        #mk-toast.error{background:#c0392b}
        #checkout-form{display:none;max-width:520px;margin:24px auto 0;text-align:left;background:#fff;border-radius:16px;padding:20px}
        #checkout-form input,#checkout-form select,#checkout-form textarea{width:100%;padding:10px;margin:4px 0 10px;border:1px solid #ddd;border-radius:8px;font:inherit;box-sizing:border-box}
        .mk-summary p{display:flex;justify-content:space-between;margin:4px 0}
        .mk-order{background:#fff;border-radius:16px;padding:16px;margin:0 auto 14px;max-width:560px;text-align:left;box-shadow:0 2px 10px rgba(0,0,0,.06)}
        .mk-order-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
        .mk-order ul{margin:10px 0;padding-left:18px}
        .mk-order p{margin:4px 0}
        .mk-badge{font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;background:#eee;color:#555}
        .mk-pending{background:#fff1d6;color:#a86400}
        .mk-paid,.mk-completed,.mk-processing{background:#dff5e5;color:#1e7a3a}
        .mk-cancelled,.mk-canceled,.mk-expired,.mk-refunded{background:#fdecea;color:#c0392b}
        .mk-ghost{flex:1;border:1.5px solid #d9531e;background:#fff;color:#d9531e;border-radius:999px;padding:10px 14px;font:inherit;font-weight:700;cursor:pointer}
        .mk-ghost:disabled{opacity:.45;cursor:not-allowed}
        #order-result{display:none;max-width:520px;margin:24px auto 0;background:#e8f7ec;border-radius:16px;padding:16px}
        .mk-search{max-width:420px;margin:0 auto 18px}
        .mk-search input{width:100%;padding:12px 18px;border:2px solid #f0d9c4;border-radius:999px;font-size:15px;background:#fffaf5;outline:none;box-sizing:border-box}
        .mk-search input:focus{border-color:#e8924a}
    </style>
</head>

<body>

<header>
    <div class="logo">Makaronié!!</div>

    <nav>
        <a href="#home">Beranda</a>
        <a href="#menu">Menu</a>
        <a href="#pesanan">Pesanan</a>
        <a href="#tentang">Tentang Kami</a>

        <span id="nav-auth"></span>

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

    <div class="mk-search">
        <input type="text" id="product-search" name="cari-produk" placeholder="🔍 Cari produk atau rasa..." oninput="applyProductFilter()" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')">
    </div>

    @php
        // Tab dibuat otomatis dari kategori yang punya produk aktif
        $categories = $products->pluck('category')->filter()->unique('id')->sortBy('name')->values();
    @endphp

    <div class="category-tabs">
        @foreach ($categories as $category)
            @php
                // "Makaroni Spiral" -> "Spiral" (dipakai untuk mencocokkan tab dengan kartu produk)
                $short = trim(str_replace('Makaroni', '', $category->name)) ?: $category->name;
            @endphp

            <button class="category-tab{{ $loop->first ? ' active' : '' }}"
                    data-category="{{ $short }}"
                    onclick="showCategory(this.dataset.category, this)">
                {{ $category->name }}
            </button>
        @endforeach
    </div>

    <div class="products">

        @forelse ($products as $product)

            @foreach ($product->variants as $variant)

                @php
                    // Sama dengan nama pada tab: "Makaroni Spiral" -> "Spiral"
                    $fullName     = $product->category->name ?? '';
                    $categoryName = trim(str_replace('Makaroni', '', $fullName)) ?: $fullName;

                    // Prioritas gambar: foto varian -> foto produk -> gambar default
                    $image = $variant->image_url
                        ?: ($product->image_url ?: asset('images/3makaronie.png'));
                @endphp

                <div class="product-card" data-category="{{ $categoryName }}" data-search="{{ strtolower($product->name . ' ' . $variant->flavor . ' ' . $product->description . ' ' . $categoryName) }}">

                    <img class="product-image" src="{{ $image }}" alt="{{ $product->name }}">

                    <div class="product-info">

                        <h3>{{ $product->name }}</h3>

                        <p>Varian: {{ $variant->flavor }}</p>

                        <p class="product-desc">{{ $product->description }}</p>

                        <div class="price">
                            Rp{{ number_format($variant->price ?? $product->price, 0, ',', '.') }}
                        </div>

                        <p>Stok tersedia: {{ $variant->stock }} buah</p>

                        @if ($variant->stock > 0)
                            <button class="small-btn" onclick="addToCart({{ $variant->id }})">
                                Tambah ke Keranjang
                            </button>
                        @else
                            <button class="small-btn" disabled>Stok Habis</button>
                        @endif

                    </div>
                </div>

            @endforeach

        @empty
            <p>Belum ada produk tersedia.</p>
        @endforelse

    </div>

    <p id="product-empty" style="display:none;text-align:center;margin-top:18px">Produk tidak ditemukan.</p>
</section>

<!-- KERANJANG -->
<section class="section" id="keranjang">

    <h2>Keranjang Belanja 🛒</h2>

    <p class="subtitle">Periksa pesananmu sebelum checkout.</p>

    <div id="cart-items">
        <p>Keranjang masih kosong.</p>
    </div>

    <h3 id="total-harga">Total: Rp0</h3>

    <button class="btn" id="checkout-btn" onclick="openCheckout()">Checkout</button>

    <!-- FORM CHECKOUT -->
    <div id="checkout-form">
        <h3>Data Pengiriman</h3>

        <label>Nama penerima</label>
        <input type="text" id="co-name">

        <label>Nomor HP</label>
        <input type="text" id="co-phone" placeholder="08xxxxxxxxxx">

        <label>Alamat lengkap</label>
        <textarea id="co-address" rows="3"></textarea>

        <label>Kota</label>
        <input type="text" id="co-city">

        <label>Provinsi</label>
        <input type="text" id="co-province">

        <label>Kode pos</label>
        <input type="text" id="co-postal">

        <label>Kurir</label>
        <select id="co-courier" onchange="updateSummary()"></select>

        <div class="mk-summary">
            <p><span>Subtotal</span><span id="sum-subtotal">Rp0</span></p>
            <p><span>Ongkir</span><span id="sum-shipping">Rp0</span></p>
            <p><strong>Total</strong><strong id="sum-total">Rp0</strong></p>
        </div>

        <div class="mk-error" id="co-error"></div>

        <button class="btn" id="co-submit" onclick="submitOrder()">Buat Pesanan</button>
    </div>

    <div id="order-result"></div>

</section>

<!-- PESANAN SAYA -->
<section class="section" id="pesanan">

    <h2>Pesanan Saya 📦</h2>

    <p class="subtitle">Lihat status pesanan dan selesaikan pembayaranmu. Pilih metode pembayaran di jendela yang muncul, misalnya QRIS, e-wallet, atau transfer bank.</p>

    <div id="orders-list">
        <p>Login untuk melihat pesananmu.</p>
    </div>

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

    <a class="btn ig-btn" href="https://www.instagram.com/bymakaronie/" target="_blank" rel="noopener noreferrer">
        Ikuti kami di Instagram @bymakaronie
    </a>

</section>

<!-- FOOTER -->
<footer>
    <p>© 2026 Makaronie. Semua Hak Dilindungi.</p>
    <p>Camilan Lezat, Teman Setiap Saat ❤️</p>
    <p>Instagram: <a class="footer-link" href="https://www.instagram.com/bymakaronie/" target="_blank" rel="noopener noreferrer">@bymakaronie</a></p>
</footer>

<!-- POPUP LOGIN / DAFTAR / LUPA PASSWORD -->
<div class="mk-overlay" id="auth-modal"
     onclick="if(event.target===this)closeAuth()"
     onkeydown="if(event.key==='Enter')submitAuth()">
    <div class="mk-modal">
        <button class="mk-close" onclick="closeAuth()" aria-label="Tutup">&times;</button>

        <div class="mk-brand">Makaronié!!</div>
        <h3 id="auth-title">Masuk</h3>
        <p class="mk-sub">Camilan lezat, teman setiap saat 🧡</p>

        <div id="auth-register-fields" style="display:none">
            <label for="auth-name">Nama lengkap</label>
            <input type="text" id="auth-name" placeholder="Contoh: Raihana" autocomplete="name">

            <label for="auth-phone">Nomor HP <span style="font-weight:400;color:#a58b7a">(opsional)</span></label>
            <input type="text" id="auth-phone" placeholder="08xxxxxxxxxx" autocomplete="tel">
        </div>

        <label for="auth-email">Email</label>
        <input type="email" id="auth-email" placeholder="nama@email.com" autocomplete="email">

        <input type="hidden" id="auth-token">

        <div id="auth-password-box">
            <label for="auth-password" id="auth-password-label">Password</label>
            <div class="mk-pass">
                <input type="password" id="auth-password" placeholder="Minimal 8 karakter" autocomplete="current-password">
                <button type="button" class="mk-eye"
                    onclick="const i=document.getElementById('auth-password');const s=i.type==='password';i.type=s?'text':'password';this.textContent=s?'Sembunyi':'Lihat'">Lihat</button>
            </div>
        </div>

        <div id="auth-confirm-box" style="display:none">
            <label for="auth-password2">Ulangi password baru</label>
            <input type="password" id="auth-password2" placeholder="Ketik ulang password baru" autocomplete="new-password">
        </div>

        <div id="auth-forgot-row" style="text-align:right;margin:-6px 0 12px">
            <button class="mk-link" onclick="openAuth('forgot')">Lupa password?</button>
        </div>

        <div class="mk-info" id="auth-info"></div>
        <div class="mk-error" id="auth-error"></div>

        <button class="btn mk-submit" id="auth-submit" onclick="submitAuth()">Masuk</button>

        <p class="mk-switch">
            <span id="auth-switch-text">Belum punya akun?</span>
            <button class="mk-link" id="auth-switch" onclick="switchAuth()">Daftar</button>
        </p>
    </div>
</div>

<!-- POPUP GANTI PASSWORD -->
<div class="mk-overlay" id="pw-modal"
     onclick="if(event.target===this)closePw()"
     onkeydown="if(event.key==='Enter')submitPw()">
    <div class="mk-modal">
        <button class="mk-close" onclick="closePw()" aria-label="Tutup">&times;</button>

        <div class="mk-brand">Makaronié!!</div>
        <h3>Ganti Password</h3>
        <p class="mk-sub">Masukkan password lama dan password barumu.</p>

        <label for="pw-current">Password saat ini</label>
        <input type="password" id="pw-current" autocomplete="current-password">

        <label for="pw-new">Password baru</label>
        <input type="password" id="pw-new" placeholder="Minimal 8 karakter" autocomplete="new-password">

        <label for="pw-new2">Ulangi password baru</label>
        <input type="password" id="pw-new2" placeholder="Ketik ulang password baru" autocomplete="new-password">

        <div class="mk-error" id="pw-error"></div>

        <button class="btn mk-submit" id="pw-submit" onclick="submitPw()">Simpan Password</button>
    </div>
</div>

<!-- POPUP PILIH METODE PEMBAYARAN -->
<div class="mk-overlay" id="pay-modal" onclick="if(event.target===this)closePayment()">
    <div class="mk-modal">
        <button class="mk-close" onclick="closePayment()" aria-label="Tutup">&times;</button>

        <div class="mk-brand">Makaronié!!</div>
        <h3>Pembayaran</h3>

        <div class="mk-error" id="pay-error"></div>

        <div id="pay-choose">
            <p class="mk-sub">Pilih metode pembayaran.</p>

            <div class="pay-grid">
                <button class="pay-method" onclick="choosePayMethod('gopay')">GoPay<small>Bayar dengan aplikasi GoPay</small></button>
                <button class="pay-method" onclick="choosePayMethod('dana')">DANA<small>Bayar dengan aplikasi DANA</small></button>
                <button class="pay-method" onclick="choosePayMethod('ovo')">OVO<small>Bayar dengan aplikasi OVO</small></button>
                <button class="pay-method" onclick="choosePayMethod('qris')">QRIS<small>Scan dengan e-wallet atau mobile banking</small></button>
                <button class="pay-method" onclick="choosePayMethod('card')">Kartu &amp; Bank<small>Kartu kredit, BCA, Mandiri, BNI, BRI, dan bank lain</small></button>
            </div>

            <button class="mk-link" style="display:block;margin:16px auto 0" onclick="payWithSnap()">Metode lain (jendela Midtrans)</button>
        </div>

        <div id="pay-detail" style="display:none">
            <div id="pay-detail-body"></div>
            <button class="mk-ghost" style="width:100%;margin-top:14px" onclick="pollPayOnce()">Cek Status Sekarang</button>
        </div>
    </div>
</div>

<!-- POPUP BATALKAN PESANAN -->
<div class="mk-overlay" id="cancel-modal" onclick="if(event.target===this)closeCancel()">
    <div class="mk-modal">
        <button class="mk-close" onclick="closeCancel()" aria-label="Tutup">&times;</button>

        <div class="mk-brand">Makaronié!!</div>
        <h3>Batalkan Pesanan</h3>
        <p class="mk-sub">Pilih alasan pembatalan. Pesanan yang sudah dikirim tidak bisa dibatalkan.</p>

        <label for="cancel-reason">Alasan pembatalan</label>
        <select id="cancel-reason" onchange="onCancelReasonChange()">
            <option value="">Pilih alasan...</option>
            <option value="salah_pesan">Salah memilih produk atau rasa</option>
            <option value="ubah_alamat">Ingin mengubah alamat atau kurir</option>
            <option value="ganti_metode">Ingin mengganti metode pembayaran</option>
            <option value="tidak_jadi">Tidak jadi membeli</option>
            <option value="lainnya">Lainnya</option>
        </select>

        <div id="cancel-note-box" style="display:none">
            <label for="cancel-note">Jelaskan alasanmu</label>
            <textarea id="cancel-note" rows="3" maxlength="255" placeholder="Minimal 10 karakter"></textarea>
        </div>

        <div class="mk-info" id="cancel-info"></div>
        <div class="mk-error" id="cancel-error"></div>

        <button class="btn mk-submit" id="cancel-submit" onclick="submitCancel()">Batalkan Pesanan</button>
    </div>
</div>

<!-- POPUP EDIT PROFIL -->
<div class="mk-overlay" id="profile-modal"
     onclick="if(event.target===this)closeProfile()"
     onkeydown="if(event.key==='Enter')submitProfile()">
    <div class="mk-modal">
        <button class="mk-close" onclick="closeProfile()" aria-label="Tutup">&times;</button>

        <div class="mk-brand">Makaronié!!</div>
        <h3>Profilku</h3>
        <p class="mk-sub">Ubah nama dan nomor HP-mu.</p>

        <label for="pr-name">Nama lengkap</label>
        <input type="text" id="pr-name" autocomplete="name">

        <label for="pr-phone">Nomor HP <span style="font-weight:400;color:#a58b7a">(opsional)</span></label>
        <input type="text" id="pr-phone" placeholder="08xxxxxxxxxx" autocomplete="tel">

        <label for="pr-email">Email <span style="font-weight:400;color:#a58b7a">(tidak bisa diubah)</span></label>
        <input type="email" id="pr-email" disabled>

        <div class="mk-error" id="pr-error"></div>

        <button class="btn mk-submit" id="pr-submit" onclick="submitProfile()">Simpan Profil</button>
    </div>
</div>

<div id="mk-toast"></div>

<script src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>

</body>
</html>