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

async function api(path, method = "GET", body = null) {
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
        openAuth("login");
    }

    if (!response.ok) {
        throw new Error(data.message || firstError(data) || "Terjadi kesalahan.");
    }

    return data;
}

// ==================================
// LOGIN, DAFTAR, LOGOUT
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
        nav.innerHTML =
            "Halo, " + esc(currentUser.name) +
            ' <button class="mk-link" onclick="logout()">Logout</button>';
    } else {
        nav.innerHTML = '<button class="mk-link" onclick="openAuth(\'login\')">Login</button>';
    }
}

function openAuth(mode) {
    authMode = mode;
    const isRegister = mode === "register";

    $("auth-title").textContent = isRegister ? "Daftar Akun" : "Masuk";
    $("auth-submit").textContent = isRegister ? "Daftar" : "Masuk";
    $("auth-register-fields").style.display = isRegister ? "block" : "none";
    $("auth-switch-text").textContent = isRegister ? "Sudah punya akun?" : "Belum punya akun?";
    $("auth-switch").textContent = isRegister ? "Masuk" : "Daftar";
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
        cartData = await api("/cart");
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
            <div class="cart-product-info">
                <h3>${esc(item.product_name)} (${esc(item.flavor)})</h3>
                <p>Harga: ${rp(item.price)}</p>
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
function showCategory(category, button) {
    document.querySelectorAll(".product-card").forEach((card) => {
        card.style.display = card.dataset.category === category ? "" : "none";
    });

    document.querySelectorAll(".category-tab").forEach((tab) => tab.classList.remove("active"));
    button.classList.add("active");
}

// ==================================
// SAAT HALAMAN DIBUKA
// ==================================
document.addEventListener("DOMContentLoaded", function () {
    const firstTab = document.querySelector(".category-tab");
    if (firstTab) showCategory("Bantet", firstTab);

    renderNav();
    renderCart();
    loadCart();
    loadOrders();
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
    refunded: "Dikembalikan",
};

const SHIPPING_STATUS = {
    not_shipped: "Belum dikirim",
    processing: "Disiapkan",
    shipped: "Sedang dikirim",
    delivered: "Sudah tiba",
    received: "Diterima",
};

const label = (map, value) => map[value] || value || "-";

async function loadOrders() {
    if (!token) {
        renderOrders(null);
        return;
    }

    try {
        const data = await api("/orders");
        renderOrders(data.data || []);
    } catch (e) {}
}

function renderOrders(orders) {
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
        .join("");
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