# Makaronié!! (Website Penjualan Camilan Makaroni)

Makaronié!! adalah website penjualan camilan makaroni siap makan. Pelanggan dapat melihat katalog
beserta pilihan rasa, berbelanja lewat keranjang, membayar melalui Midtrans, dan memantau status
pesanan serta pengirimannya. Admin mengelola produk, rasa, stok, harga, pesanan, pembayaran, dan
pengiriman dari dashboard.

Proyek ini satu aplikasi Laravel: halaman web (Blade, HTML, CSS, JavaScript) dan API (Laravel Sanctum)
berada dalam satu project.

## Teknologi

- PHP 8.2+ dan Laravel 12
- MySQL
- Laravel Sanctum (login dengan token)
- Midtrans Snap (Sandbox)
- HTML, CSS, JavaScript (tanpa framework tambahan)

## Fitur

**Pelanggan**
1. Registrasi, login, lupa dan reset password, ubah profil (nama dan nomor HP), ganti password.
2. Katalog produk dengan foto, harga, rasa, dan stok. Ada pencarian dan tab kategori.
3. Keranjang belanja dan checkout (jumlah, total, alamat pengiriman).
4. Pembayaran lewat Midtrans.
5. Riwayat pesanan dengan status, pembatalan pesanan dengan alasan (selama belum dikirim), dan konfirmasi pesanan diterima.
6. Pengiriman: pilihan kurir, ongkir, nomor resi, dan status pengiriman.

**Admin** (alamat `/admin`)
1. Ringkasan (pesanan, pendapatan, stok menipis, jumlah pelanggan).
2. Pesanan: ubah status pengiriman dan nomor resi, batalkan pesanan yang sudah dibayar (refund).
3. Produk, rasa, stok, harga per rasa, dan foto produk atau rasa.
4. Kategori, kurir beserta tarif ongkir, dan daftar pembayaran.

Harga: setiap rasa boleh punya harga sendiri. Kalau harga rasa dikosongkan, rasa memakai harga dasar produk.

## Cara menjalankan

Kebutuhan: PHP 8.2+, Composer, dan MySQL (misalnya lewat XAMPP).

1. Pasang pustaka:

   ```bash
   composer install
   ```

2. Salin pengaturan lalu buat kunci aplikasi:

   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

   (Di macOS atau Linux, gunakan `cp .env.example .env`.)

3. Buat database kosong bernama `makaronie` (misalnya lewat phpMyAdmin), lalu sesuaikan
   `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di file `.env`.

4. Buat tabel dan isi data awal (admin, kategori, produk, kurir):

   ```bash
   php artisan migrate --seed
   ```

5. Hubungkan folder foto unggahan:

   ```bash
   php artisan storage:link
   ```

6. Jalankan:

   ```bash
   php artisan serve
   ```

   Toko: `http://127.0.0.1:8000` dan dashboard admin: `http://127.0.0.1:8000/admin`.
   API: `http://127.0.0.1:8000/api`.

## Akun contoh

| Peran | Email | Password |
|---|---|---|
| Admin | `makaronieadmin@gmail.com` | `admin12345` |
| Pelanggan | daftar sendiri lewat tombol Login, lalu Daftar | |

Password admin di atas hanya untuk percobaan. Ganti sebelum website dipakai sungguhan.

Lupa password di komputer sendiri: email tidak dikirim sungguhan (`MAIL_MAILER=log`). Selama `.env`
berisi `APP_ENV=local` dan `DEV_SHOW_RESET_LINK=true` (sudah ada di `.env.example`), form sandi baru
langsung terbuka setelah pelanggan mengisi email yang terdaftar. Tautan reset juga ditulis ke
`storage/logs/laravel.log`. Di server sungguhan, hapus `DEV_SHOW_RESET_LINK` dan atur layanan email asli.

## Midtrans (Sandbox)

1. Daftar di <https://dashboard.sandbox.midtrans.com> lalu buka **Settings, Access Keys**.
2. Isi `.env`:

   ```dotenv
   MIDTRANS_SERVER_KEY=isi_server_key
   MIDTRANS_CLIENT_KEY=isi_client_key
   MIDTRANS_IS_PRODUCTION=false
   ```

3. Jalankan `php artisan config:clear` setelah mengubah `.env`.

Data kartu uji: nomor `4811 1111 1111 1114`, CVV `123`, OTP `112`, tanggal kedaluwarsa bebas selama belum lewat.

Metode pembayaran: saat menekan **Bayar Sekarang**, pelanggan memilih salah satu dari lima metode
langsung di halaman toko:

- **GoPay**, **DANA**, dan **OVO**: jendela Midtrans terbuka langsung di metode yang dipilih.
- **QRIS**: kode QR tampil di halaman toko (Midtrans Core API), dan status diperiksa otomatis tiap 5 detik.
- **Kartu & Bank**: kartu kredit dan transfer bank (BCA, Mandiri, BNI, BRI, Permata, CIMB, dan bank lain)
  dikumpulkan dalam satu pilihan di jendela Midtrans.

Pilihan **Metode lain** menampilkan semua metode yang aktif di akun Midtrans. Metode yang benar-benar
tersedia bergantung pada pengaturan dan aktivasi akun Midtrans (misalnya DANA dan OVO).

Di Sandbox, pembayaran selalu disimulasikan lewat simulator Midtrans
(<https://docs.midtrans.com/docs/testing-payment-on-sandbox>), jadi QR atau nomor VA yang tampil
dibayar lewat simulator tersebut, bukan lewat aplikasi bank atau e-wallet sungguhan.

Catatan: Midtrans mengirim notifikasi otomatis ke `/api/midtrans/notification`, tetapi alamat
`127.0.0.1` tidak bisa dijangkau dari luar. Saat dijalankan di komputer sendiri, pelanggan
menekan tombol **Cek Status** di halaman pesanan setelah membayar. Di server dengan alamat publik,
isi alamat notifikasi itu di pengaturan Midtrans.

## Pesanan yang tidak dibayar

Pesanan yang tidak dibayar akan kedaluwarsa dan stoknya dikembalikan lewat perintah:

```bash
php artisan orders:expire-pending
```

Perintah ini sudah dijadwalkan tiap jam. Agar jadwal berjalan:

- Di komputer sendiri: jalankan `php artisan schedule:work`.
- Di server: pasang cron `* * * * * php artisan schedule:run` pada folder project.

## Untuk server sungguhan

- Ubah `APP_ENV=production` dan `APP_DEBUG=false`, serta gunakan HTTPS.
- Samakan `FRONTEND_URL` dengan `APP_URL` (dipakai untuk tautan reset password).
- Atur `MAIL_MAILER` ke layanan email sungguhan. Saat ini bernilai `log`, sehingga email
  (misalnya tautan reset password) hanya ditulis ke `storage/logs/laravel.log`.
- Ganti password admin dan isi kunci Midtrans produksi (`MIDTRANS_IS_PRODUCTION=true`).

## Dokumentasi API

Daftar endpoint lengkap ada di [`docs/API.md`](docs/API.md).