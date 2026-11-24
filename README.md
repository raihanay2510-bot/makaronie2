# Makaronie!! (Backend API)

Backend website penjualan camilan makaroni siap makan. Pelanggan bisa melihat katalog,
memilih rasa, berbelanja lewat keranjang, checkout, membayar lewat Midtrans, dan melihat
riwayat serta status pesanan. Admin mengelola produk, kategori, rasa dan stok, pesanan,
pembayaran, serta pengiriman (kurir, nomor resi, status).

## Teknologi

- PHP 8.2 dan Laravel
- MySQL
- Laravel Sanctum (login berbasis token)
- Midtrans Snap (Sandbox)

## Fitur

1. Registrasi dan login pengguna
2. Katalog dan pencarian produk (foto, nama, harga, rasa, stok)
3. Keranjang belanja dan checkout (alamat, kurir, ongkir)
4. Pembayaran Midtrans
5. Riwayat dan status pesanan
6. Pengiriman: pilihan kurir, ongkir, nomor resi, status (dikelola admin)
7. Dashboard admin: produk, kategori, rasa dan stok, pesanan, pembayaran, pengiriman

## Cara menjalankan

Kebutuhan: PHP 8.2+, Composer, MySQL (misalnya lewat XAMPP).

1. Salin project, lalu pasang library:
   ```
   composer install
   ```
2. Salin file pengaturan:
   ```
   copy .env.example .env
   php artisan key:generate
   ```
3. Buat database kosong (misalnya `makaronie`) di MySQL, lalu sesuaikan `DB_DATABASE`,
   `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
4. Isi kunci Midtrans Sandbox di `.env` (lihat bagian Midtrans di bawah).
5. Buat tabel dan data contoh:
   ```
   php artisan migrate --seed
   ```
6. Hubungkan folder foto produk:
   ```
   php artisan storage:link
   ```
7. Jalankan server:
   ```
   php artisan serve
   ```
   Alamat API: `http://127.0.0.1:8000/api`

## Akun contoh

| Peran | Email | Password |
|---|---|---|
| Admin | admin@makaronie.test | admin12345 |

Akun pelanggan dibuat lewat endpoint registrasi. Ganti password admin sebelum dipakai
di luar percobaan.

## Midtrans (Sandbox)

1. Daftar di https://dashboard.sandbox.midtrans.com dan pastikan environment **Sandbox**.
2. Ambil kunci di **Settings, Access Keys**.
3. Isi di `.env`:
   ```
   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_IS_PRODUCTION=false
   ```
4. Kartu percobaan: `4811 1111 1111 1114`, CVV `123`, OTP `112233`.
   Untuk virtual account, gunakan https://simulator.sandbox.midtrans.com
5. Setelah membayar, panggil `POST /api/orders/{id}/sync` agar status pesanan diperbarui.

Jangan mengunggah file `.env` atau kunci Midtrans ke GitHub.

## Catatan saat dipasang online

Sebelum dipasang di server yang bisa diakses umum, ubah di `.env`:

```
APP_ENV=production
APP_DEBUG=false
```

`APP_DEBUG=true` menampilkan jejak kode lengkap saat terjadi error, dan itu tidak boleh
terlihat oleh pengguna. Ganti juga password admin bawaan dan gunakan HTTPS.

## Pesanan yang tidak dibayar

Pesanan yang tidak dibayar menahan stok, jadi ada perintah yang mengembalikannya:

```
php artisan orders:expire-pending
```

Perintah ini dijadwalkan tiap jam. Saat pengembangan, jalankan `php artisan schedule:work`.
Di server, tambahkan cron yang memanggil `php artisan schedule:run` setiap menit.

## Dokumentasi API

Daftar lengkap alamat dan contoh pemakaian ada di [docs/API.md](docs/API.md).

## Pengujian manual

File di folder `tes-api/` dipakai dengan ekstensi REST Client di VS Code. Klik **Send Request** di
atas tiap blok untuk mencoba endpoint.