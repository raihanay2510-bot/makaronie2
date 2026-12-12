// ==================================
// PENGATURAN DASAR
// ==================================
const API = "/api";

let token = localStorage.getItem("makaronie_token");
let currentUser = JSON.parse(localStorage.getItem("makaronie_user") || "null");
let cartData = { items: [], total_quantity: 0, total_price: 0 };
let shippingOptions = [];
let pendingVariantId = null;
let authMode = "login";
let toastTimer;

const rp = (n) => "Rp" + Number(n || 0).toLocaleString("id-ID");
const $ = (id) => document.getElementById(id);

function esc(text) {
    const div = document.createElement("div");
    div.textContent = text ?? "";
    return div.innerHTML;
}

function toast(message, isError = false) {
    const el = $("mk-toast");
    el.textContent = message;
    el.className = isError ? "error" : "";
    el.style.display = "block";
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => (el.style.display = "none"), 3500);
}

// ==================================
// PEMANGGIL API
// ==================================
function firstError(data) {
    if (data && data.errors) {
        const first = Object.values(data.errors)[0];
        return Array.isArray(first) ? first[0] : null;
    }
    return null;
}

// silent = true: dipakai untuk pemuatan otomatis saat halaman dibuka (tanpa memunculkan popup login)
async function api(path, method = "GET", body = null, silent = false) {
    const headers = { Accept: "application/json" };
    if (body) headers["Content-Type"] = "application/json";
    if (token) headers["Authorization"] = "Bearer " + token;

    const response = await fetch(API + path, {
        method,
        headers,
        body: body ? JSON.stringify(body) : null,
    });

    let data = {};
    try {
        data = await response.json();
    } catch (e) {}

    if (response.status === 401 && token) {
        clearAuth();
        if (!silent) openAuth("login");
    }

    if (!response.ok) {
        throw new Error(data.message || firstError(data) || "Terjadi kesalahan.");
    }

    return data;
}

// ==================================
// LOGIN, DAFTAR, LUPA PASSWORD, LOGOUT
// ==================================
function saveAuth(data) {
    token = data.token;
    currentUser = data.user;
    localStorage.setItem("makaronie_token", token);
    localStorage.setItem("makaronie_user", JSON.stringify(currentUser));
    renderNav();
}

function clearAuth() {
    token = null;
    currentUser = null;
    localStorage.removeItem("makaronie_token");
    localStorage.removeItem("makaronie_user");
    cartData = { items: [], total_quantity: 0, total_price: 0 };
    renderNav();
    renderCart();
    renderOrders(null);
}

function renderNav() {
    const nav = $("nav-auth");

    if (token && currentUser) {
        // Tombol menuju dashboard admin, hanya muncul untuk akun admin
        const adminLink =
            currentUser.role === "admin"
                ? '<a href="/admin" class="mk-link nav-admin">Dashboard Admin</a>'
                : "";

        nav.innerHTML =
            '<span class="nav-hello">Halo, ' + esc(currentUser.name) + "</span>" +
            adminLink +
            '<button class="mk-link nav-pw" onclick="openPw()">Ganti Password</button>' +
            '<button class="mk-link nav-logout" onclick="logout()">Logout</button>';
    } else {
        nav.innerHTML = '<button class="mk-link nav-login-btn" onclick="openAuth(\'login\')">Login</button>';
    }
}

// mode: "login" | "register" | "forgot" | "reset"
function openAuth(mode) {
    authMode = mode;
    const isLogin = mode === "login";
    const isRegister = mode === "register";
    const isForgot = mode === "forgot";
    const isReset = mode === "reset";

    $("auth-title").textContent = isRegister
        ? "Daftar Akun"
        : isForgot
        ? "Lupa Password"
        : isReset
        ? "Reset Password"
        : "Masuk";

    $("auth-submit").textContent = isRegister
        ? "Daftar"
        : isForgot
        ? "Kirim Kode Reset"
        : isReset
        ? "Simpan Password Baru"
        : "Masuk";

    $("auth-register-fields").style.display = isRegister ? "block" : "none";
    $("auth-confirm-box").style.display = isReset ? "block" : "none";
    $("auth-password-label").textContent = isReset ? "Password baru" : "Password";
    $("auth-info").textContent = "";
    $("auth-password-box").style.display = isForgot ? "none" : "block";
    $("auth-forgot-row").style.display = isLogin ? "block" : "none";

    $("auth-password").placeholder = isReset ? "Password baru (minimal 8 karakter)" : "Minimal 8 karakter";
    $("auth-password").autocomplete = isLogin ? "current-password" : "new-password";

    $("auth-switch-text").textContent = isRegister
        ? "Sudah punya akun?"
        : isForgot || isReset
        ? "Ingat password?"
        : "Belum punya akun?";
    $("auth-switch").textContent = isLogin ? "Daftar" : "Masuk";

    $("auth-error").textContent = "";
    $("auth-modal").classList.add("show");
}

function closeAuth() {
    $("auth-modal").classList.remove("show");
    pendingVariantId = null;
}

function switchAuth() {
    openAuth(authMode === "login" ? "register" : "login");
}

async function submitAuth() {
    const button = $("auth-submit");
    $("auth-error").textContent = "";
    button.disabled = true;

    try {
        let data;

        // Minta kode reset lewat email
        if (authMode === "forgot") {
            const res = await api("/forgot-password", "POST", {
                email: $("auth-email").value.trim(),
            });
            // Mode pengujian lokal: backend ikut mengirim tautan reset, jadi form langsung dibuka
            if (res.dev_reset_url) {
                const link = new URL(res.dev_reset_url);
                const emailFromLink = link.searchParams.get("email") || $("auth-email").value;
                openAuth("reset");
                $("auth-token").value = link.searchParams.get("token") || "";
                $("auth-email").value = emailFromLink;
                return;
            }

            $("auth-info").textContent =
                "Tautan reset sudah dikirim ke emailmu. Buka tautan itu untuk membuat password baru.";
            $("auth-submit").textContent = "Kirim Ulang";
            return;
        }

        // Simpan password baru memakai kode reset
        if (authMode === "reset") {
            const pass = $("auth-password").value;
            if (pass !== $("auth-password2").value) {
                throw new Error("Konfirmasi password tidak sama.");
            }
            const res = await api("/reset-password", "POST", {
                email: $("auth-email").value.trim(),
                token: $("auth-token").value,
                password: pass,
                password_confirmation: $("auth-password2").value,
            });
            toast(res.message || "Password berhasil diubah. Silakan masuk.");
            $("auth-password").value = "";
            $("auth-token").value = "";
            $("auth-password2").value = "";
            openAuth("login");
            return;
        }

        if (authMode === "register") {
            data = await api("/register", "POST", {
                name: $("auth-name").value.trim(),
                phone: $("auth-phone").value.trim() || null,
                email: $("auth-email").value.trim(),
                password: $("auth-password").value,
            });
        } else {
            data = await api("/login", "POST", {
                email: $("auth-email").value.trim(),
                password: $("auth-password").value,
            });
        }

        saveAuth(data);
        $("auth-password").value = "";
        $("auth-modal").classList.remove("show");
        toast(data.message || "Berhasil masuk.");

        await loadCart();
        loadOrders();

        // Lanjutkan produk yang tadi mau ditambahkan
        if (pendingVariantId) {
            const id = pendingVariantId;
            pendingVariantId = null;
            addToCart(id);
        }
    } catch (error) {
        $("auth-error").textContent = error.message;
    } finally {
        button.disabled = false;
    }
}

async function logout() {
    try {
        await api("/logout", "POST");
    } catch (e) {}
    clearAuth();
    $("checkout-form").style.display = "none";
    toast("Kamu sudah keluar.");
}

// ==================================
// KERANJANG
// ==================================
async function loadCart() {
    if (!token) return;
    try {
        cartData = await api("/cart", "GET", null, true);
        renderCart();
    } catch (e) {}
}

async function addToCart(variantId) {
    if (!token) {
        pendingVariantId = variantId;
        openAuth("login");
        return;
    }

    try {
        cartData = await api("/cart", "POST", { variant_id: variantId, quantity: 1 });
        renderCart();
        toast("Berhasil ditambahkan ke keranjang.");
    } catch (error) {
        toast(error.message, true);
    }
}

async function changeQty(itemId, delta) {
    const item = cartData.items.find((i) => i.id === itemId);
    if (!item) return;

    const newQty = item.quantity + delta;

    if (newQty < 1) {
        removeItem(itemId);
        return;
    }

    try {
        cartData = await api("/cart/" + itemId, "PUT", { quantity: newQty });
        renderCart();
    } catch (error) {
        toast(error.message, true);
    }
}

async function removeItem(itemId) {
    try {
        cartData = await api("/cart/" + itemId, "DELETE");
        renderCart();
    } catch (error) {
        toast(error.message, true);
    }
}

function renderCart() {
    const container = $("cart-items");
    $("cart-count").textContent = cartData.total_quantity || 0;
    $("total-harga").textContent = "Total: " + rp(cartData.total_price);

    if (!cartData.items.length) {
        container.innerHTML = "<p>Keranjang masih kosong.</p>";
        return;
    }

    container.innerHTML = cartData.items
        .map(
            (item) => `
        <div class="cart-card">
            ${item.image ? `<img class="cart-thumb" src="${esc(item.image).replace(/"/g, "&quot;")}" alt="">` : ""}
            <div class="cart-product-info">
                <h3>${esc(item.product_name)} (${esc(item.flavor)})</h3>
                <p>Harga: ${rp(item.price)}</p>
                <p>Stok tersisa: ${item.stock}</p>
                <p class="cart-subtotal">Subtotal: ${rp(item.subtotal)}</p>
            </div>

            <div class="cart-controls">
                <div class="quantity-control">
                    <button class="cart-action" onclick="changeQty(${item.id}, -1)">−</button>
                    <strong>${item.quantity}</strong>
                    <button class="cart-action" onclick="changeQty(${item.id}, 1)">+</button>
                </div>

                <button class="delete-btn" onclick="removeItem(${item.id})">Hapus Produk</button>
            </div>
        </div>`
        )
        .join("");
}

// ==================================
// CHECKOUT
// ==================================
async function openCheckout() {
    if (!token) {
        openAuth("login");
        return;
    }

    await loadCart();

    if (!cartData.items.length) {
        toast("Keranjang masih kosong.", true);
        return;
    }

    if (currentUser) {
        if (!$("co-name").value) $("co-name").value = currentUser.name || "";
        if (!$("co-phone").value) $("co-phone").value = currentUser.phone || "";
    }

    $("order-result").style.display = "none";
    $("co-error").textContent = "";

    try {
        const data = await api("/shipping/options");
        shippingOptions = data.options || [];
    } catch (error) {
        toast(error.message, true);
        return;
    }

    const select = $("co-courier");

    if (!shippingOptions.length) {
        select.innerHTML = '<option value="">Belum ada kurir aktif</option>';
    } else {
        select.innerHTML = shippingOptions
            .map((o) => `<option value="${o.id}">${esc(o.name)} - ${rp(o.cost)}</option>`)
            .join("");
    }

    updateSummary();

    const form = $("checkout-form");
    form.style.display = "block";
    form.scrollIntoView({ behavior: "smooth", block: "start" });
}

function updateSummary() {
    const selected = shippingOptions.find((o) => String(o.id) === $("co-courier").value);
    const shipping = selected ? selected.cost : 0;

    $("sum-subtotal").textContent = rp(cartData.total_price);
    $("sum-shipping").textContent = rp(shipping);
    $("sum-total").textContent = rp(cartData.total_price + shipping);
}

async function submitOrder() {
    const error = $("co-error");
    error.textContent = "";

    const courierId = $("co-courier").value;

    if (!courierId) {
        error.textContent = "Pilih kurir terlebih dahulu.";
        return;
    }

    const button = $("co-submit");
    button.disabled = true;

    try {
        const order = await api("/checkout", "POST", {
            recipient_name: $("co-name").value.trim(),
            phone: $("co-phone").value.trim(),
            address: $("co-address").value.trim(),
            city: $("co-city").value.trim(),
            province: $("co-province").value.trim(),
            postal_code: $("co-postal").value.trim(),
            courier_id: Number(courierId),
        });

        $("checkout-form").style.display = "none";

        const result = $("order-result");
        result.innerHTML =
            "<strong>Pesanan berhasil dibuat!</strong><br>" +
            "Nomor pesanan: " + esc(order.order_number) + "<br>" +
            "Total: " + rp(order.total) + "<br>" +
            "Status: menunggu pembayaran.<br><br>" +
            '<button class="btn" onclick="payOrder(' + order.id + ')">Bayar Sekarang</button> ' +
            '<a href="#pesanan" class="mk-link">Lihat pesanan saya</a>';
        result.style.display = "block";
        result.scrollIntoView({ behavior: "smooth", block: "center" });

        await loadCart();
        loadOrders();
    } catch (e) {
        error.textContent = e.message;
    } finally {
        button.disabled = false;
    }
}

// ==================================
// FILTER KATEGORI PRODUK
// ==================================
let currentCategory = "";

function showCategory(category, button) {
    currentCategory = category;
    document.querySelectorAll(".category-tab").forEach((tab) => tab.classList.remove("active"));
    if (button) button.classList.add("active");
    applyProductFilter();
}

// Kolom pencarian kosong -> tampilkan sesuai tab kategori.
// Kolom pencarian terisi -> cari di semua kategori.
function applyProductFilter() {
    const input = $("product-search");
    const keyword = input ? input.value.trim().toLowerCase() : "";
    let visible = 0;

    document.querySelectorAll(".product-card").forEach((card) => {
        const show = keyword
            ? (card.dataset.search || "").includes(keyword)
            : card.dataset.category === currentCategory;

        card.style.display = show ? "" : "none";
        if (show) visible++;
    });

    // Saat mencari, tab kategori tidak dipakai (sorotannya dilepas)
    document.querySelectorAll(".category-tab").forEach((tab) => {
        tab.classList.toggle("active", !keyword && tab.dataset.category === currentCategory);
    });

    const empty = $("product-empty");
    if (empty) empty.style.display = visible === 0 && document.querySelector(".product-card") ? "" : "none";
}

// ==================================
// SAAT HALAMAN DIBUKA
// ==================================
document.addEventListener("DOMContentLoaded", function () {
    // Jaga-jaga kalau browser mengisi kolom pencarian otomatis
    const searchBox = $("product-search");
    if (searchBox) searchBox.value = "";

    const firstTab = document.querySelector(".category-tab");
    if (firstTab) showCategory(firstTab.dataset.category, firstTab);

    renderNav();
    renderCart();
    loadCart();
    loadOrders();

    // Dibuka dari tautan reset password di email: isi token dan email otomatis
    const params = new URLSearchParams(window.location.search);
    if (params.get("reset_token")) {
        openAuth("reset");
        $("auth-token").value = params.get("reset_token");
        $("auth-email").value = params.get("email") || "";
        history.replaceState(null, "", window.location.pathname);
    }
});

// ==================================
// PESANAN & PEMBAYARAN
// ==================================
const ORDER_STATUS = {
    pending: "Menunggu pembayaran",
    paid: "Sudah dibayar",
    processing: "Diproses",
    completed: "Selesai",
    cancelled: "Dibatalkan",
    canceled: "Dibatalkan",
    expired: "Kedaluwarsa",
    refund_pending: "Menunggu pengembalian dana",
    refunded: "Dikembalikan",
};

// Nilai status pengiriman harus sama dengan backend: not_shipped, packed, shipped, delivered
const SHIPPING_STATUS = {
    not_shipped: "Belum dikirim",
    packed: "Disiapkan",
    processing: "Disiapkan",
    shipped: "Sedang dikirim",
    delivered: "Sudah tiba",
    received: "Diterima",
};

const label = (map, value) => map[value] || value || "-";

let ordersPage = 1;

async function loadOrders(page = ordersPage) {
    if (!token) {
        renderOrders(null);
        return;
    }

    try {
        const data = await api("/orders?page=" + page, "GET", null, true);

        // Kalau halaman ini kosong (misalnya pesanan terakhir di halaman itu sudah tidak ada), mundur satu halaman
        if (!(data.data || []).length && page > 1) {
            return loadOrders(page - 1);
        }

        ordersPage = data.current_page || page;
        renderOrders(data.data || [], data);
    } catch (e) {}
}

function renderOrders(orders, meta) {
    const box = $("orders-list");
    if (!box) return;

    if (orders === null || !token) {
        box.innerHTML = "<p>Login untuk melihat pesananmu.</p>";
        return;
    }

    if (!orders.length) {
        box.innerHTML = "<p>Belum ada pesanan.</p>";
        return;
    }

    const lastPage = meta && meta.last_page ? meta.last_page : 1;
    const pager =
        lastPage > 1
            ? `<div class="mk-row" style="justify-content:center;align-items:center;max-width:560px;margin:0 auto">
                <button class="mk-ghost" ${ordersPage <= 1 ? "disabled" : ""} onclick="loadOrders(${ordersPage - 1})">&larr; Sebelumnya</button>
                <span>Halaman ${ordersPage} dari ${lastPage}</span>
                <button class="mk-ghost" ${ordersPage >= lastPage ? "disabled" : ""} onclick="loadOrders(${ordersPage + 1})">Berikutnya &rarr;</button>
            </div>`
            : "";

    box.innerHTML = orders
        .map((o) => {
            const date = new Date(o.created_at).toLocaleDateString("id-ID", {
                day: "numeric", month: "long", year: "numeric",
            });

            const items = (o.items || [])
                .map((i) => `<li>${esc(i.product_name)} (${esc(i.flavor)}) &times; ${i.quantity} &mdash; ${rp(i.subtotal)}</li>`)
                .join("");

            const resi = o.tracking_number || o.resi || o.tracking_code;

            let buttons = "";
            if (o.status === "pending") {
                buttons =
                    `<button class="btn" onclick="payOrder(${o.id})">Bayar Sekarang</button>` +
                    `<button class="mk-ghost" onclick="checkStatus(${o.id})">Cek Status</button>` +
                    `<button class="mk-ghost" onclick="cancelOrder(${o.id})">Batalkan</button>`;
            } else if (o.shipping_status === "shipped") {
                buttons = `<button class="btn" onclick="receiveOrder(${o.id})">Pesanan Diterima</button>`;
            }

            return `
            <div class="mk-order">
                <div class="mk-order-head">
                    <strong>${esc(o.order_number)}</strong>
                    <span class="mk-badge mk-${esc(o.status)}">${esc(label(ORDER_STATUS, o.status))}</span>
                </div>
                <small>${date} &middot; Kurir: ${esc(o.courier)}</small>
                <ul>${items}</ul>
                <p>Ongkir ${rp(o.shipping_cost)} &middot; <strong>Total ${rp(o.total)}</strong></p>
                <p>Pengiriman: ${esc(label(SHIPPING_STATUS, o.shipping_status))}${resi ? " &middot; Resi: " + esc(resi) : ""}</p>
                ${buttons ? `<div class="mk-row">${buttons}</div>` : ""}
            </div>`;
        })
        .join("") + pager;
}

function loadSnap(clientKey, sandbox) {
    return new Promise((resolve, reject) => {
        if (window.snap) return resolve();

        const script = document.createElement("script");
        script.src = (sandbox ? "https://app.sandbox.midtrans.com" : "https://app.midtrans.com") + "/snap/snap.js";
        script.setAttribute("data-client-key", clientKey || "");
        script.onload = resolve;
        script.onerror = reject;
        document.head.appendChild(script);
    });
}

async function afterPay(orderId, message) {
    try {
        await api("/orders/" + orderId + "/sync", "POST");
    } catch (e) {}

    if (message) toast(message);
    loadOrders();
}

async function payOrder(orderId) {
    try {
        const data = await api("/orders/" + orderId + "/pay", "POST");
        const sandbox = (data.redirect_url || "").includes("sandbox");

        try {
            await loadSnap(data.client_key, sandbox);
        } catch (e) {
            window.open(data.redirect_url, "_blank");
            toast("Selesaikan pembayaran di tab baru, lalu klik Cek Status.");
            return;
        }

        window.snap.pay(data.snap_token, {
            onSuccess: () => afterPay(orderId, "Pembayaran berhasil!"),
            onPending: () => afterPay(orderId, "Menunggu pembayaran kamu."),
            onError: () => toast("Pembayaran gagal. Coba lagi.", true),
            onClose: () => afterPay(orderId, null),
        });
    } catch (error) {
        toast(error.message, true);
    }
}

async function checkStatus(orderId) {
    try {
        await api("/orders/" + orderId + "/sync", "POST");
        toast("Status pesanan diperbarui.");
        loadOrders();
    } catch (error) {
        toast(error.message, true);
    }
}

async function cancelOrder(orderId) {
    if (!confirm("Yakin ingin membatalkan pesanan ini?")) return;

    try {
        await api("/orders/" + orderId + "/cancel", "POST");
        toast("Pesanan dibatalkan.");
        loadOrders();
    } catch (error) {
        toast(error.message, true);
    }
}

async function receiveOrder(orderId) {
    try {
        await api("/orders/" + orderId + "/received", "POST");
        toast("Terima kasih! Pesanan ditandai diterima.");
        loadOrders();
    } catch (error) {
        toast(error.message, true);
    }
}

// ==================================
// GANTI PASSWORD (pengguna yang sudah login)
// ==================================
function openPw() {
    ["pw-current", "pw-new", "pw-new2"].forEach((id) => ($(id).value = ""));
    $("pw-error").textContent = "";
    $("pw-modal").classList.add("show");
}

function closePw() {
    $("pw-modal").classList.remove("show");
}

async function submitPw() {
    const error = $("pw-error");
    error.textContent = "";

    const newPass = $("pw-new").value;

    if (newPass !== $("pw-new2").value) {
        error.textContent = "Konfirmasi password tidak sama.";
        return;
    }

    const button = $("pw-submit");
    button.disabled = true;

    try {
        const res = await api("/profile/password", "PUT", {
            current_password: $("pw-current").value,
            password: newPass,
            password_confirmation: $("pw-new2").value,
        });

        closePw();
        toast(res.message || "Password berhasil diubah.");
    } catch (e) {
        error.textContent = e.message;
    } finally {
        button.disabled = false;
    }
}