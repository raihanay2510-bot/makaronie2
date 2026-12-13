# Dokumentasi API Makaronie!!

Alamat dasar: `http://127.0.0.1:8000/api`

## Aturan umum untuk frontend

- Semua permintaan mengirim header `Accept: application/json`.
- Permintaan berisi data (JSON) juga mengirim `Content-Type: application/json`.
- Setelah login, simpan `token`, lalu kirim di setiap permintaan yang butuh login:
  `Authorization: Bearer <token>`
- Token login berlaku 7 hari. Setelah itu balasannya 401 dan pengguna harus login lagi.
- Register, login, dan lupa password dibatasi per menit. Kalau terlampaui, balasannya 429.
- Uang selalu dalam rupiah bulat (tanpa desimal). Berat dalam gram.
- Status balasan: 401 belum login, 403 bukan admin, 404 tidak ditemukan,
  422 isian tidak valid atau aturan ditolak (pesan ada di `message` dan `errors`),
  429 terlalu banyak percobaan.

## 1. Akun

| Metode | Alamat | Login | Isi |
|---|---|---|---|
| POST | `/register` | tidak | `name`, `email`, `phone` (boleh kosong), `password` (min 8) |
| POST | `/login` | tidak | `email`, `password` |
| POST | `/logout` | ya | tanpa isi |
| GET | `/user` | ya | data akun yang sedang login (ada `role`) |
| PUT | `/profile` | ya | `name`, `phone` (isi yang diubah saja) |
| PUT | `/profile/password` | ya | `current_password`, `password`, `password_confirmation`. Token di perangkat lain dicabut |
| POST | `/forgot-password` | tidak | `email`. Balasannya selalu sama, apa pun emailnya |
| POST | `/reset-password` | tidak | `token`, `email`, `password`, `password_confirmation` |

Balasan register dan login: `{ "message", "user": {...}, "token": "..." }`

Lupa password: email berisi tautan ke
`FRONTEND_URL/reset-password?token=...&email=...`. Halaman itu mengirim `token`, `email`, dan
password baru ke `/reset-password`. Di lingkungan pengembangan email ditulis ke
`storage/logs/laravel.log`, bukan dikirim sungguhan.

## 2. Katalog (tanpa login)

| Metode | Alamat | Keterangan |
|---|---|---|
| GET | `/products` | Daftar produk aktif, 12 per halaman |
| GET | `/products/{id}` | Detail produk |
| GET | `/categories` | Daftar kategori |

Parameter `/products`: `search` (nama, deskripsi, rasa), `category_id`, `min_price`, `max_price`,
`sort` (`name`, `price_asc`, `price_desc`, `newest`), `page`. `sort` yang tidak dikenal ditolak 422.

Isi satu produk: `id`, `name`, `description`, `price` (harga dasar), `weight`, `image_url`
(null kalau belum ada foto), `category`, `variants`, dan `total_stock`.
Tiap rasa di `variants`: `id`, `flavor`, `price`, `stock`, `image`, `image_url`.

Harga rasa: kalau `price` pada rasa berisi angka, itu harga yang dipakai untuk rasa tersebut.
Kalau `null`, rasa memakai `price` milik produk. Keranjang dan pesanan selalu memakai harga yang
sudah ditentukan dengan aturan ini.

Daftar produk dibungkus paginasi: data ada di `data`,
informasi halaman di `current_page`, `last_page`, `total`.

## 3. Keranjang (login)

| Metode | Alamat | Isi |
|---|---|---|
| GET | `/cart` | isi keranjang |
| POST | `/cart` | `variant_id`, `quantity` (rasa yang sama otomatis ditambah) |
| PUT | `/cart/{item_id}` | `quantity` |
| DELETE | `/cart/{item_id}` | hapus item |

Balasan: `items` (tiap item: `id`, `variant_id`, `product_name`, `flavor`, `image`,
`price`, `quantity`, `stock`, `subtotal`), `total_quantity`, `total_weight`, `total_price`.
`price` adalah harga yang dipakai (harga rasa, atau harga produk kalau harga rasa kosong).
Jumlah melebihi stok ditolak dengan 422.

## 4. Checkout dan ongkir (login)

| Metode | Alamat | Keterangan |
|---|---|---|
| GET | `/shipping/options` | Pilihan kurir dan ongkir untuk isi keranjang: `total_weight`, `options` (`id`, `name`, `cost`) |
| POST | `/checkout` | Membuat pesanan dari isi keranjang |

Isi `/checkout`: `recipient_name`, `phone`, `address`, `city`, `province`,
`postal_code`, `courier_id` (dari `/shipping/options`).
Balasan 201: pesanan (`id`, `order_number`, `subtotal`, `shipping_cost`, `total`,
`status`, `items`). Stok berkurang dan keranjang dikosongkan otomatis.
Harga tiap item dihitung ulang dari database saat checkout dan disalin ke pesanan.

Ongkir dihitung dari berat total: `base_cost` untuk kilogram pertama, ditambah
`cost_per_kg` untuk tiap kilogram berikutnya (berat dibulatkan ke atas ke kilogram).
Hanya kurir yang aktif yang muncul di pilihan.

## 5. Pembayaran Midtrans (login)

| Metode | Alamat | Keterangan |
|---|---|---|
| POST | `/orders/{id}/pay` | Mengembalikan `snap_token`, `redirect_url`, `client_key`. Isi opsional: `method` (`gopay`, `dana`, `ovo`, atau `card`) supaya jendela Midtrans langsung terbuka di metode itu. Tanpa `method`, semua metode aktif ditampilkan. Satu pesanan hanya bisa memakai satu metode |
| POST | `/orders/{id}/pay-direct` | Pembayaran langsung tanpa jendela Midtrans. Isi: `method` (`qris`, `bca`, `bni`, atau `bri`). Balasan: `method`, `bank`, `va_number` (untuk VA), `qr_url` (untuk QRIS), `expiry_time`, `order_number`, `total`, `sandbox`. Satu pesanan hanya bisa memakai satu metode langsung |
| POST | `/orders/{id}/sync` | Mengecek status ke Midtrans lalu memperbarui pesanan |
| POST | `/midtrans/notification` | Dipanggil Midtrans (tanpa login, dijaga tanda tangan) |

Cara pakai di halaman web:

```html
<script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="ISI_DENGAN_client_key_DARI_API"></script>
<script>
  // 1. panggil POST /orders/{id}/pay, ambil snap_token
  // 2. tampilkan jendela bayar
  snap.pay(snapToken, {
    onSuccess: () => { /* 3. panggil POST /orders/{id}/sync, lalu tampilkan status */ },
    onPending: () => { /* menunggu pembayaran */ },
    onClose:   () => { /* pelanggan menutup jendela */ }
  });
</script>
```

Alternatif tanpa snap.js: arahkan browser ke `redirect_url`, lalu panggil `/sync`
setelah pelanggan kembali.

Pembayaran berlaku 24 jam. Pesanan yang tidak dibayar lebih dari sekitar 25 jam
otomatis berstatus `expired`, dan stoknya dikembalikan.

## 6. Pesanan dan statusnya (login)

| Metode | Alamat | Keterangan |
|---|---|---|
| GET | `/orders` | Riwayat pesanan sendiri, 10 per halaman (`page`) |
| GET | `/orders/{id}` | Detail pesanan: `items`, `status`, `shipping_status`, `tracking_number` |
| POST | `/orders/{id}/cancel` | Pelanggan membatalkan pesanan selama belum dikirim. Isi: `reason` (`salah_pesan`, `ubah_alamat`, `ganti_metode`, `tidak_jadi`, atau `lainnya`) dan `note` (wajib minimal 10 karakter kalau `reason` = `lainnya`). Pesanan belum dibayar menjadi `cancelled`, pesanan sudah dibayar menjadi `refund_pending`. Stok dikembalikan. Pesanan yang sudah dikirim (`shipped` atau `delivered`) ditolak (422). Alasan tersimpan di `cancel_reason` |
| POST | `/orders/{id}/received` | Pelanggan mengonfirmasi pesanan diterima. Hanya untuk pesanan yang sudah dikirim (`shipped`). Hasilnya `delivered` |

Status pesanan (`status`):

| Nilai | Arti |
|---|---|
| `pending` | Menunggu pembayaran |
| `paid` | Sudah dibayar |
| `cancelled` | Dibatalkan sebelum dibayar, stok dikembalikan |
| `expired` | Tidak dibayar sampai batas waktu, stok dikembalikan |
| `refund_pending` | Dibatalkan (oleh pelanggan atau admin) setelah dibayar, menunggu pengembalian dana |
| `refunded` | Dana sudah dikembalikan |

Status pengiriman (`shipping_status`): `not_shipped`, `packed`, `shipped`, `delivered`.
Nomor resi ada di `tracking_number`.

## 7. Admin (login sebagai admin)

Semua alamat diawali `/admin`.

| Metode | Alamat | Keterangan |
|---|---|---|
| GET | `/admin/summary` | `total_orders`, `pending_orders`, `paid_orders`, `to_ship`, `revenue`, `low_stock`, `total_customers` |
| GET | `/admin/orders` | Parameter: `status`, `shipping_status`, `search`, `page` |
| GET | `/admin/orders/{id}` | Detail: pelanggan, item, pembayaran |
| PUT | `/admin/orders/{id}/shipping` | `shipping_status`, `tracking_number` (wajib untuk `shipped` dan `delivered`; hanya pesanan lunas) |
| POST | `/admin/orders/{id}/cancel` | Membatalkan pesanan yang sudah dibayar tapi belum dikirim. Hasilnya `refund_pending`, stok kembali |
| POST | `/admin/orders/{id}/refund` | Menandai dana sudah dikembalikan (`refund_pending` menjadi `refunded`). Uangnya dikembalikan manual di luar sistem |
| GET | `/admin/payments` | Daftar pembayaran. Parameter: `transaction_status` |
| GET | `/admin/couriers` | Semua kurir beserta tarif (termasuk yang nonaktif) |
| POST | `/admin/couriers` | `name`, `base_cost`, `cost_per_kg`, `is_active` |
| PUT | `/admin/couriers/{id}` | Ubah nama, tarif, atau aktifkan dan nonaktifkan |
| DELETE | `/admin/couriers/{id}` | Hapus kurir |
| GET | `/admin/categories` | Kategori beserta `products_count` |
| POST | `/admin/categories` | `name` |
| PUT | `/admin/categories/{id}` | `name` |
| DELETE | `/admin/categories/{id}` | Ditolak kalau masih punya produk |
| GET | `/admin/products` | Semua produk termasuk nonaktif. Parameter: `search`, `category_id` |
| POST | `/admin/products` | `category_id`, `name`, `description`, `price` (harga dasar), `weight`, `is_active`, `image` |
| POST | `/admin/products/{id}` | Ubah produk (isi bagian yang diubah saja) |
| DELETE | `/admin/products/{id}` | Hapus produk |
| POST | `/admin/products/{id}/variants` | Tambah rasa: `flavor`, `stock`, `price` (opsional), `image` (opsional) |
| POST | `/admin/variants/{id}` | Ubah rasa: `flavor`, `stock`, `price`, `image`, `remove_image=1` (isi bagian yang diubah saja). Dipakai dashboard karena mendukung unggah foto |
| PUT | `/admin/variants/{id}` | Sama seperti di atas, tanpa unggah foto |
| DELETE | `/admin/variants/{id}` | Hapus rasa |

Catatan untuk form produk dan rasa:
- Kalau mengirim foto, pakai `multipart/form-data` (FormData). Foto: jpg, jpeg, png,
  atau webp, maksimal 2 MB.
- Mengubah produk dan mengubah rasa dengan foto memakai `POST` (bukan `PUT`) supaya
  unggahan foto terbaca.
- Nilai `is_active` dikirim sebagai `1` atau `0` kalau memakai FormData.
- `price` pada rasa: kirim angka untuk harga khusus rasa, atau kosongkan (string kosong)
  untuk kembali memakai harga dasar produk.