@verbatim
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin - Makaronié</title>
<style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#fff8f2;margin:0;padding:30px 20px;color:#493126}
.container{max-width:1100px;margin:auto}
.header{background:#d64e25;color:#fff;padding:25px;border-radius:18px;margin-bottom:20px}
.header h1{margin:0 0 8px}.header p{margin:0}
.top{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px}
.back{background:#fff;color:#d64e25;border:1px solid #d64e25;padding:10px 18px;border-radius:25px;text-decoration:none;font:inherit;cursor:pointer}
.layout{display:flex;gap:24px;align-items:flex-start}
.tabs{display:flex;flex-direction:column;gap:10px;width:220px;flex-shrink:0;position:sticky;top:20px}
.tab{background:#fff;color:#d64e25;border:2px solid #d64e25;padding:12px 20px;border-radius:25px;font-weight:bold;cursor:pointer;text-align:left;width:100%}
#pane{flex:1;min-width:0}
@media (max-width:760px){
  .layout{flex-direction:column}
  .tabs{flex-direction:row;flex-wrap:wrap;width:100%;position:static}
  .tab{width:auto}
}
.tab.active,.tab:hover{background:#d64e25;color:#fff}
.card{background:#fff;padding:22px;margin-bottom:18px;border-radius:15px;box-shadow:0 3px 12px rgba(0,0,0,.06)}
.card h3{color:#d64e25;margin-top:0}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
.stat b{display:block;font-size:26px;color:#d64e25}
.badge{display:inline-block;background:#fff0cf;color:#946200;padding:6px 14px;border-radius:20px;font-size:13px}
.badge.off{background:#fdecea;color:#c0392b}
.badge.on{background:#dff5e5;color:#1e7a3a}
.total{font-size:19px;font-weight:bold;color:#d64e25}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid #eee}
.row.plain{border-top:none;padding-top:0}
input,select,textarea{padding:10px;border:1px solid #e8cfc1;border-radius:10px;font:inherit}
textarea{width:100%}
label{display:block;font-weight:bold;font-size:13px;margin:10px 0 4px}
.btn{background:linear-gradient(135deg,#d64e25,#f07845);color:#fff;border:none;padding:11px 22px;border-radius:10px;cursor:pointer;font-weight:bold}
.btn:disabled{opacity:.6}
.ghost:disabled{opacity:.45;cursor:not-allowed}
.ghost{background:#fff;color:#d64e25;border:1.5px solid #d64e25;padding:10px 18px;border-radius:10px;cursor:pointer;font-weight:bold}
.prod-head{display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap}
.thumb{width:90px;height:90px;object-fit:cover;border-radius:12px;background:#f5e6dc}
.prod-head h3{margin:0 0 6px}
.prod-head p{margin:2px 0}
.grow{flex:1;min-width:200px}
.qty{display:flex;align-items:center;gap:6px}
.qty button{width:36px;height:36px;border-radius:50%;border:1.5px solid #d64e25;background:#fff;color:#d64e25;font-size:20px;font-weight:bold;cursor:pointer;line-height:1;padding:0}
.qty button:hover{background:#d64e25;color:#fff}
.qty input{width:70px;text-align:center}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #eee}
th{color:#d64e25}
.scroll{overflow-x:auto}
#msg{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#333;color:#fff;padding:12px 20px;border-radius:999px;display:none;z-index:9}
#msg.err{background:#c0392b}
.login{max-width:380px;margin:60px auto}.login input{width:100%;margin-bottom:12px}
#lerr{color:#c0392b;margin-bottom:10px}
</style>
</head>
<body>
<div class="container">

<div id="login-view" class="card login" style="display:none">
  <h3>Masuk Admin</h3>
  <input type="email" id="le" placeholder="Email admin">
  <input type="password" id="lp" placeholder="Password">
  <div id="lerr"></div>
  <button class="btn" style="width:100%" onclick="login()">Masuk</button>
</div>

<div id="app-view" style="display:none">
  <div class="header">
    <h1>Dashboard Admin Makaronié</h1>
    <p id="welcome"></p>
  </div>
  <div class="top">
    <a href="/" class="back">← Kembali ke Toko</a>
    <button class="back" onclick="logout()">Logout</button>
  </div>
  <div class="layout">
    <div class="tabs">
      <button class="tab" data-t="ringkasan" onclick="show('ringkasan')">Ringkasan</button>
      <button class="tab" data-t="pesanan" onclick="show('pesanan')">Pesanan</button>
      <button class="tab" data-t="produk" onclick="show('produk')">Produk &amp; Stok</button>
      <button class="tab" data-t="kategori" onclick="show('kategori')">Kategori</button>
      <button class="tab" data-t="pembayaran" onclick="show('pembayaran')">Pembayaran</button>
      <button class="tab" data-t="kurir" onclick="show('kurir')">Kurir</button>
    </div>
    <div id="pane"></div>
  </div>
</div>

</div>
<div id="msg"></div>

<script>
const API = "/api";
let token = localStorage.getItem("makaronie_token");
let user = JSON.parse(localStorage.getItem("makaronie_user") || "null");
const $ = (id) => document.getElementById(id);
const rp = (n) => "Rp" + Number(n || 0).toLocaleString("id-ID");
const esc = (t) => { const d = document.createElement("div"); d.textContent = t ?? ""; return d.innerHTML.replace(/"/g, "&quot;"); };
const list = (d) => Array.isArray(d) ? d : (d.data || d.orders || d.products || []);
const tgl = (s) => s ? new Date(s).toLocaleString("id-ID", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" }) : "-";

// Nilai status pengiriman harus sama dengan validasi backend: not_shipped, packed, shipped, delivered
const SHIP = { not_shipped: "Belum dikirim", packed: "Disiapkan", shipped: "Sedang dikirim", delivered: "Sudah tiba" };

// Label status pesanan/pembayaran
const PAY = {
  pending: "Menunggu pembayaran", paid: "Sudah dibayar", cancelled: "Dibatalkan",
  expired: "Kedaluwarsa", refund_pending: "Menunggu pengembalian dana", refunded: "Dana dikembalikan"
};

// Nama label untuk tab Ringkasan
const LABEL = {
  total_orders: "Total pesanan",
  pending_orders: "Menunggu pembayaran",
  paid_orders: "Sudah dibayar",
  to_ship: "Perlu dikirim",
  revenue: "Pendapatan",
  low_stock: "Stok menipis (≤5)",
  total_customers: "Pelanggan"
};

let cats = [];
let prods = [];
let flt = { status: "", search: "" };

function say(t, err) {
  const m = $("msg"); m.textContent = t; m.className = err ? "err" : ""; m.style.display = "block";
  clearTimeout(say.t); say.t = setTimeout(() => (m.style.display = "none"), 3500);
}

function clearSession() {
  localStorage.removeItem("makaronie_token");
  localStorage.removeItem("makaronie_user");
  token = null; user = null;
}

async function api(path, method = "GET", body = null) {
  const isForm = body instanceof FormData;
  const h = { Accept: "application/json" };
  if (body && !isForm) h["Content-Type"] = "application/json";
  if (token) h.Authorization = "Bearer " + token;
  const r = await fetch(API + path, { method, headers: h, body: body ? (isForm ? body : JSON.stringify(body)) : null });
  let d = {}; try { d = await r.json(); } catch (e) {}

  // Token kedaluwarsa atau tidak valid: kembali ke halaman login
  if (r.status === 401 && token && path !== "/login" && path !== "/logout") {
    clearSession();
    start();
    throw new Error("Sesi berakhir, silakan login lagi.");
  }

  if (!r.ok) {
    const f = d.errors ? Object.values(d.errors)[0][0] : null;
    throw new Error(d.message || f || "Terjadi kesalahan.");
  }
  return d;
}

async function login() {
  $("lerr").textContent = "";
  try {
    const d = await api("/login", "POST", { email: $("le").value.trim(), password: $("lp").value });
    if (!d.user || d.user.role !== "admin") {
      token = d.token; try { await api("/logout", "POST"); } catch (e) {}
      token = null; $("lerr").textContent = "Akun ini bukan admin."; return;
    }
    token = d.token; user = d.user;
    localStorage.setItem("makaronie_token", token);
    localStorage.setItem("makaronie_user", JSON.stringify(user));
    start();
  } catch (e) { $("lerr").textContent = e.message; }
}

async function logout() {
  try { await api("/logout", "POST"); } catch (e) {}
  clearSession();
  start();
}

function start() {
  const ok = token && user && user.role === "admin";
  $("login-view").style.display = ok ? "none" : "block";
  $("app-view").style.display = ok ? "block" : "none";
  if (ok) { $("welcome").textContent = "Selamat datang, " + user.name + " ❤️"; show("ringkasan"); }
}

async function show(name) {
  document.querySelectorAll(".tab").forEach((t) => t.classList.toggle("active", t.dataset.t === name));
  $("pane").innerHTML = '<div class="card">Memuat...</div>';
  try {
    await ({ ringkasan: loadSummary, pesanan: loadOrders, produk: loadProducts, kategori: loadCategories, pembayaran: loadPayments, kurir: loadCouriers })[name]();
  } catch (e) { $("pane").innerHTML = '<div class="card">' + esc(e.message) + "</div>"; }
}

const flat = (o, p = "") => Object.entries(o).flatMap(([k, v]) =>
  v && typeof v === "object" && !Array.isArray(v) ? flat(v, k + " ") : [[p + k, v]]);

// ===== RINGKASAN =====
async function loadSummary() {
  const d = await api("/admin/summary");
  const items = flat(d.data || d).filter(([k, v]) => ["number", "string"].includes(typeof v));
  $("pane").innerHTML = '<div class="grid">' + items.map(([k, v]) =>
    '<div class="card stat"><b>' + (/total_?(revenue|sales|amount)|revenue|omzet|pendapatan/i.test(k) ? rp(v) : esc(v)) +
    "</b>" + esc(LABEL[k] || k.replace(/_/g, " ")) + "</div>").join("") + "</div>";
}

// ===== PESANAN =====
async function loadOrders() {
  const qs = new URLSearchParams();
  if (flt.status) qs.set("status", flt.status);
  if (flt.search) qs.set("search", flt.search);
  const orders = list(await api("/admin/orders" + (qs.toString() ? "?" + qs.toString() : "")));

  const statusOpts = [["", "Semua status"], ["pending", "Menunggu pembayaran"], ["paid", "Sudah dibayar"], ["cancelled", "Dibatalkan"], ["expired", "Kedaluwarsa"], ["refund_pending", "Menunggu pengembalian dana"], ["refunded", "Dikembalikan"]]
    .map(([v, l]) => '<option value="' + v + '"' + (flt.status === v ? " selected" : "") + ">" + l + "</option>").join("");

  const bar = '<div class="card"><div class="row plain">' +
    '<input id="f-search" placeholder="Cari nomor pesanan / nama penerima" value="' + esc(flt.search) + '" style="flex:1;min-width:220px">' +
    '<select id="f-status">' + statusOpts + "</select>" +
    '<button class="btn" onclick="applyFilter()">Cari</button></div></div>';

  $("pane").innerHTML = bar + (orders.length ? orders.map((o) => {
    const items = (o.items || []).map((i) => "<p>" + esc(i.product_name) + " (" + esc(i.flavor) + ") &times; " + i.quantity + "</p>").join("");
    const opts = Object.entries(SHIP).map(([s, l]) => '<option value="' + s + '"' + (o.shipping_status === s ? " selected" : "") + ">" + l + "</option>").join("");

    // Admin hanya bisa membatalkan pesanan yang sudah dibayar dan belum dikirim
    const canCancel = o.status === "paid" && !["shipped", "delivered"].includes(o.shipping_status);
    const cancel = canCancel ? '<button class="ghost" onclick="cancelOrder(' + o.id + ')">Batalkan &amp; Refund</button>' : "";

    let actions = "";
    if (o.status === "paid") {
      actions = '<div class="row"><select id="ss-' + o.id + '">' + opts + "</select>" +
        '<input id="rs-' + o.id + '" placeholder="Nomor resi" value="' + esc(o.tracking_number || "") + '">' +
        '<button class="btn" onclick="saveShip(' + o.id + ')">Simpan Pengiriman</button>' + cancel + "</div>";
    } else if (o.status === "refund_pending") {
      actions = '<div class="row"><span>Dana harus dikembalikan ke pelanggan secara manual, lalu klik tombol ini:</span>' +
        '<button class="btn" onclick="refundOrder(' + o.id + ')">Tandai dana sudah dikembalikan</button></div>';
    } else if (o.status === "pending") {
      actions = '<div class="row"><em>Menunggu pelanggan membayar. Pengiriman belum bisa diproses.</em></div>';
    }

    return '<div class="card"><h3>' + esc(o.order_number || "Pesanan #" + o.id) + "</h3>" +
      "<p><strong>Penerima:</strong> " + esc(o.recipient_name) + " &middot; " + esc(o.phone) + "</p>" +
      "<p><strong>Alamat:</strong> " + esc([o.address, o.city, o.province, o.postal_code].filter(Boolean).join(", ")) + "</p>" +
      "<p><strong>Kurir:</strong> " + esc(o.courier) + "</p>" + items +
      (o.cancel_reason ? "<p><strong>Alasan pembatalan:</strong> " + esc(o.cancel_reason) + "</p>" : "") +
      '<p class="total">Total: ' + rp(o.total) + "</p>" +
      '<span class="badge">Pembayaran: ' + esc(PAY[o.status] || o.status) + '</span> <span class="badge">Pengiriman: ' + esc(SHIP[o.shipping_status] || o.shipping_status || "-") + "</span>" +
      actions + "</div>";
  }).join("") : '<div class="card">Belum ada pesanan.</div>');
}

function applyFilter() {
  flt.status = $("f-status").value;
  flt.search = $("f-search").value.trim();
  loadOrders();
}

async function saveShip(id) {
  try {
    await api("/admin/orders/" + id + "/shipping", "PUT", {
      shipping_status: $("ss-" + id).value, tracking_number: $("rs-" + id).value.trim() || null,
    });
    say("Pengiriman diperbarui."); loadOrders();
  } catch (e) { say(e.message, true); }
}

async function cancelOrder(id) {
  if (!confirm("Batalkan pesanan yang sudah dibayar ini? Stok akan dikembalikan, dan kamu harus mengembalikan uang pelanggan secara manual.")) return;
  try { await api("/admin/orders/" + id + "/cancel", "POST"); say("Pesanan dibatalkan. Menunggu pengembalian dana."); loadOrders(); }
  catch (e) { say(e.message, true); }
}

async function refundOrder(id) {
  if (!confirm("Pastikan uang sudah benar-benar dikembalikan ke pelanggan. Lanjutkan?")) return;
  try { await api("/admin/orders/" + id + "/refund", "POST"); say("Pesanan ditandai sudah dikembalikan."); loadOrders(); }
  catch (e) { say(e.message, true); }
}

// ===== PRODUK & STOK =====
async function loadProducts() {
  const [pd, cd] = await Promise.all([api("/admin/products"), api("/admin/categories")]);
  prods = list(pd);
  cats = list(cd);
  renderProducts();
}

function renderProducts() {
  $("pane").innerHTML =
    '<div class="top"><button class="btn" onclick="productForm()">+ Tambah Produk</button></div>' +
    '<div id="pform"></div>' +
    (prods.length ? prods.map(productCard).join("") : '<div class="card">Belum ada produk.</div>');
}

function productCard(p) {
  const img = p.image_url ? '<img class="thumb" src="' + esc(p.image_url) + '" alt="">' : '<div class="thumb"></div>';
  const active = p.is_active ? '<span class="badge on">Aktif</span>' : '<span class="badge off">Nonaktif</span>';
  const vars = (p.variants || []).map((v) =>
    '<div class="row">' +
    (v.image_url ? '<img class="thumb" style="width:50px;height:50px" src="' + esc(v.image_url) + '" alt="">' : '<div class="thumb" style="width:50px;height:50px"></div>') +
    '<input id="vf-' + v.id + '" value="' + esc(v.flavor) + '" style="width:160px">' +
    '<input type="number" min="0" id="vp-' + v.id + '" value="' + (v.price ?? "") + '" placeholder="Rp ' + (p.price ?? 0) + '" style="width:130px" title="Harga rasa ini (Rp). Kosongkan untuk memakai harga dasar produk">' +
    '<div class="qty"><button type="button" onclick="stepStock(' + v.id + ', -1)">−</button>' +
    '<input type="number" min="0" id="st-' + v.id + '" value="' + v.stock + '">' +
    '<button type="button" onclick="stepStock(' + v.id + ', 1)">+</button></div>' +
    '<input type="file" id="vi-' + v.id + '" accept="image/*" style="width:210px" title="Foto rasa (opsional)">' +
    '<button class="btn" onclick="saveVariant(' + v.id + ')">Simpan</button>' +
    (v.image ? '<button class="ghost" onclick="removeVariantImage(' + v.id + ')">Hapus Foto</button>' : "") +
    '<button class="ghost" onclick="delVariant(' + v.id + ')">Hapus</button></div>').join("");

  return '<div class="card"><div class="prod-head">' + img +
    '<div class="grow"><h3>' + esc(p.name) + "</h3>" +
    "<p>Kategori: " + esc(p.category ? p.category.name : "-") + " &middot; Berat: " + esc(p.weight || "-") + " gr</p>" +
    '<p class="total">Harga dasar: ' + rp(p.price) + "</p>" + active + "</div>" +
    '<div><button class="ghost" onclick="productForm(' + p.id + ')">Ubah</button> ' +
    '<button class="ghost" onclick="delProduct(' + p.id + ')">Hapus</button></div></div>' +
    "<p><strong>Rasa dan stok:</strong></p>" + vars +
    '<div class="row"><input id="nf-' + p.id + '" placeholder="Rasa baru" style="width:180px">' +
    '<input type="number" min="0" id="np-' + p.id + '" placeholder="Harga rasa (opsional)" style="width:170px" title="Kosongkan untuk memakai harga dasar produk">' +
    '<input type="number" min="0" id="ns-' + p.id + '" placeholder="Stok" style="width:110px">' +
    '<input type="file" id="ni-' + p.id + '" accept="image/*" style="width:210px" title="Foto rasa (opsional)">' +
    '<button class="btn" onclick="addVariant(' + p.id + ')">+ Tambah Rasa</button></div></div>';
}

function productForm(id) {
  const p = id ? (prods.find((x) => x.id === id) || {}) : {};
  const opts = cats.map((c) => '<option value="' + c.id + '"' + (p.category_id === c.id ? " selected" : "") + ">" + esc(c.name) + "</option>").join("");
  const checked = id ? (p.is_active ? " checked" : "") : " checked";
  $("pform").innerHTML = '<div class="card"><h3>' + (id ? "Ubah Produk" : "Tambah Produk") + "</h3>" +
    '<label>Kategori</label><select id="pf-cat">' + opts + "</select>" +
    '<label>Nama produk</label><input id="pf-name" style="width:100%" value="' + esc(p.name || "") + '">' +
    '<label>Deskripsi</label><textarea id="pf-desc" rows="3">' + esc(p.description || "") + "</textarea>" +
    '<label>Harga dasar (Rp) - dipakai rasa yang harganya tidak diisi</label><input type="number" min="0" id="pf-price" value="' + esc(p.price ?? "") + '">' +
    '<label>Berat (gram)</label><input type="number" min="1" id="pf-weight" value="' + esc(p.weight ?? "") + '">' +
    '<label>Gambar (jpg/png/webp, maks 2 MB)' + (id ? " - kosongkan kalau tidak diganti" : "") + '</label><input type="file" id="pf-img" accept="image/*">' +
    '<label><input type="checkbox" id="pf-active"' + checked + "> Tampilkan di toko (aktif)</label>" +
    '<div class="row"><button class="btn" id="pf-save" onclick="saveProduct(' + (id || 0) + ')">Simpan</button>' +
    '<button class="ghost" onclick="closeForm()">Batal</button></div></div>';
  $("pform").scrollIntoView({ behavior: "smooth", block: "start" });
}

function closeForm() { $("pform").innerHTML = ""; }

async function saveProduct(id) {
  const fd = new FormData();
  fd.append("category_id", $("pf-cat").value);
  fd.append("name", $("pf-name").value.trim());
  fd.append("description", $("pf-desc").value.trim());
  fd.append("price", $("pf-price").value);
  if ($("pf-weight").value) fd.append("weight", $("pf-weight").value);
  fd.append("is_active", $("pf-active").checked ? 1 : 0);
  const f = $("pf-img").files[0];
  if (f) fd.append("image", f);

  const btn = $("pf-save"); btn.disabled = true;
  try {
    await api(id ? "/admin/products/" + id : "/admin/products", "POST", fd);
    say(id ? "Produk diperbarui." : "Produk ditambahkan.");
    loadProducts();
  } catch (e) { say(e.message, true); btn.disabled = false; }
}

async function delProduct(id) {
  if (!confirm("Hapus produk ini beserta semua rasanya?")) return;
  try { await api("/admin/products/" + id, "DELETE"); say("Produk dihapus."); loadProducts(); }
  catch (e) { say(e.message, true); }
}

async function saveVariant(id) {
  const fd = new FormData();
  fd.append("flavor", $("vf-" + id).value.trim());
  fd.append("stock", Number($("st-" + id).value));
  fd.append("price", $("vp-" + id).value); // kosong = pakai harga dasar produk
  const f = $("vi-" + id).files[0];
  if (f) fd.append("image", f);
  try {
    await api("/admin/variants/" + id, "POST", fd);
    say("Rasa dan stok diperbarui.");
    if (f) loadProducts(); // muat ulang supaya foto baru tampil
  } catch (e) { say(e.message, true); }
}

async function removeVariantImage(id) {
  if (!confirm("Hapus foto rasa ini? Katalog akan memakai foto produk.")) return;
  const fd = new FormData();
  fd.append("remove_image", 1);
  try { await api("/admin/variants/" + id, "POST", fd); say("Foto rasa dihapus."); loadProducts(); }
  catch (e) { say(e.message, true); }
}

// Tombol − dan +: ubah stok 1 per klik dan langsung tersimpan
async function stepStock(id, delta) {
  const input = $("st-" + id);
  const next = Math.max(0, Number(input.value || 0) + delta);
  input.value = next;
  await saveVariant(id);
}

async function delVariant(id) {
  if (!confirm("Hapus rasa ini?")) return;
  try { await api("/admin/variants/" + id, "DELETE"); say("Rasa dihapus."); loadProducts(); }
  catch (e) { say(e.message, true); }
}

async function addVariant(pid) {
  const fd = new FormData();
  fd.append("flavor", $("nf-" + pid).value.trim());
  fd.append("stock", Number($("ns-" + pid).value || 0));
  if ($("np-" + pid).value !== "") fd.append("price", $("np-" + pid).value);
  const f = $("ni-" + pid).files[0];
  if (f) fd.append("image", f);
  try {
    await api("/admin/products/" + pid + "/variants", "POST", fd);
    say("Rasa ditambahkan."); loadProducts();
  } catch (e) { say(e.message, true); }
}

// ===== KATEGORI =====
async function loadCategories() {
  const [cd, pd] = await Promise.all([api("/admin/categories"), api("/admin/products")]);
  cats = list(cd);
  prods = list(pd);
  // Hitung jumlah rasa (varian) per kategori
  const rasa = {};
  prods.forEach((p) => { rasa[p.category_id] = (rasa[p.category_id] || 0) + (p.variants || []).length; });
  $("pane").innerHTML =
    '<div class="card"><h3>Tambah Kategori</h3><div class="row plain">' +
    '<input id="nc" placeholder="Nama kategori, contoh: Makaroni Bantet" style="flex:1;min-width:220px">' +
    '<button class="btn" onclick="addCategory()">Tambah</button></div></div>' +
    (cats.length ? cats.map((c) =>
      '<div class="card"><div class="prod-head"><div class="grow"><h3>' + esc(c.name) + "</h3><p>" + (c.products_count || 0) + " produk &middot; " + (rasa[c.id] || 0) + " rasa</p></div>" +
      '<div><button class="ghost" onclick="renameCategory(' + c.id + ')">Ubah Nama</button> ' +
      '<button class="ghost" onclick="delCategory(' + c.id + ')">Hapus</button></div></div></div>').join("")
      : '<div class="card">Belum ada kategori.</div>');
}

async function addCategory() {
  try {
    await api("/admin/categories", "POST", { name: $("nc").value.trim() });
    say("Kategori ditambahkan."); loadCategories();
  } catch (e) { say(e.message, true); }
}

async function renameCategory(id) {
  const c = cats.find((x) => x.id === id);
  const name = prompt("Nama kategori baru:", c ? c.name : "");
  if (!name || !name.trim()) return;
  try {
    await api("/admin/categories/" + id, "PUT", { name: name.trim() });
    say("Kategori diperbarui."); loadCategories();
  } catch (e) { say(e.message, true); }
}

async function delCategory(id) {
  if (!confirm("Hapus kategori ini?")) return;
  try { await api("/admin/categories/" + id, "DELETE"); say("Kategori dihapus."); loadCategories(); }
  catch (e) { say(e.message, true); }
}

// ===== PEMBAYARAN =====
let payPage = 1;

async function loadPayments(page = payPage) {
  const data = await api("/admin/payments?page=" + page);
  payPage = data.current_page || page;
  const last = data.last_page || 1;
  const ps = list(data);
  const pager = last > 1
    ? '<div class="row plain" style="justify-content:center;margin-bottom:18px">' +
      '<button class="ghost"' + (payPage <= 1 ? " disabled" : "") + ' onclick="loadPayments(' + (payPage - 1) + ')">&larr; Sebelumnya</button>' +
      "<span>Halaman " + payPage + " dari " + last + "</span>" +
      '<button class="ghost"' + (payPage >= last ? " disabled" : "") + ' onclick="loadPayments(' + (payPage + 1) + ')">Berikutnya &rarr;</button></div>'
    : "";
  $("pane").innerHTML = '<div class="card scroll">' + (ps.length ?
    "<table><thead><tr><th>Pesanan</th><th>Penerima</th><th>Metode</th><th>Status</th><th>Jumlah</th><th>Waktu bayar</th></tr></thead><tbody>" +
    ps.map((p) => "<tr><td>" + esc(p.order ? p.order.order_number : "-") + "</td><td>" + esc(p.order ? p.order.recipient_name : "-") +
      "</td><td>" + esc(p.payment_type || "-") + "</td><td>" + esc(p.transaction_status || "-") +
      "</td><td>" + rp(p.gross_amount) + "</td><td>" + tgl(p.paid_at || p.created_at) + "</td></tr>").join("") +
    "</tbody></table>" : "Belum ada pembayaran.") + "</div>" + pager;
}

// ===== KURIR & TARIF ONGKIR =====
// Ongkir = tarif dasar + (tarif per kg x berat pesanan)
async function loadCouriers() {
  const cs = list(await api("/admin/couriers"));
  $("pane").innerHTML =
    '<div class="card"><h3>Tambah Kurir</h3><div class="row plain">' +
    '<input id="kn" placeholder="Nama kurir, contoh: JNE" style="flex:1;min-width:160px">' +
    '<input type="number" min="0" id="kb" placeholder="Tarif dasar (Rp)" style="width:160px">' +
    '<input type="number" min="0" id="kk" placeholder="Tarif per kg (Rp)" style="width:160px">' +
    '<button class="btn" onclick="addCourier()">Tambah</button></div>' +
    '<p style="margin:10px 0 0;font-size:13px;color:#8a6f5e">Ongkir = tarif dasar + (tarif per kg &times; berat pesanan). Kurir nonaktif tidak muncul di halaman checkout pelanggan.</p></div>' +
    (cs.length ? cs.map((c) =>
      '<div class="card"><div class="prod-head"><div class="grow"><h3>' + esc(c.name) + "</h3> " +
      (c.is_active ? '<span class="badge on">Aktif</span>' : '<span class="badge off">Nonaktif</span>') + "</div></div>" +
      '<div class="row"><input id="cn-' + c.id + '" value="' + esc(c.name) + '" style="width:160px">' +
      '<input type="number" min="0" id="cb-' + c.id + '" value="' + esc(c.base_cost) + '" style="width:130px" title="Tarif dasar">' +
      '<input type="number" min="0" id="ck-' + c.id + '" value="' + esc(c.cost_per_kg) + '" style="width:130px" title="Tarif per kg">' +
      '<label style="margin:0;display:flex;align-items:center;gap:6px"><input type="checkbox" id="ca-' + c.id + '"' + (c.is_active ? " checked" : "") + "> Aktif</label>" +
      '<button class="btn" onclick="saveCourier(' + c.id + ')">Simpan</button>' +
      '<button class="ghost" onclick="delCourier(' + c.id + ')">Hapus</button></div></div>').join("")
      : '<div class="card">Belum ada kurir.</div>');
}

async function addCourier() {
  try {
    await api("/admin/couriers", "POST", {
      name: $("kn").value.trim(),
      base_cost: Number($("kb").value || 0),
      cost_per_kg: Number($("kk").value || 0),
      is_active: true,
    });
    say("Kurir ditambahkan."); loadCouriers();
  } catch (e) { say(e.message, true); }
}

async function saveCourier(id) {
  try {
    await api("/admin/couriers/" + id, "PUT", {
      name: $("cn-" + id).value.trim(),
      base_cost: Number($("cb-" + id).value || 0),
      cost_per_kg: Number($("ck-" + id).value || 0),
      is_active: $("ca-" + id).checked,
    });
    say("Kurir diperbarui."); loadCouriers();
  } catch (e) { say(e.message, true); }
}

async function delCourier(id) {
  if (!confirm("Hapus kurir ini? (Riwayat pesanan lama tetap aman. Kalau hanya ingin menyembunyikan, cukup nonaktifkan.)")) return;
  try { await api("/admin/couriers/" + id, "DELETE"); say("Kurir dihapus."); loadCouriers(); }
  catch (e) { say(e.message, true); }
}

start();
</script>
</body>
</html>
@endverbatim