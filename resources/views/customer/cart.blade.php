{{-- resources/views/customer/cart.blade.php --}}
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Sepetim | SoftFood</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    {{-- Global --}}
    <link rel="stylesheet" href="{{ asset('css/public.css') }}">

    {{-- Sayfaya özgü CSS --}}
    <link rel="stylesheet" href="{{ asset('css/qr_customer.css') }}?v={{ filemtime(public_path('css/qr_customer.css')) }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>

<body class="font-inter page-cart">
    @include('layouts.partials.device-context', ['tableToken' => $table->token ?? null])
    {{-- Header --}}
    <header class="header">
        <nav class="nav">
            <a href="{{ route('customer.table.token', $table->token) }}?view=dashboard" class="logo">SoftFood</a>
            <ul class="nav-menu" id="navMenu">
                <li><a
                        href="{{ route('customer.table.token', ['token' => $table->token, 'view' => 'dashboard']) }}">Menü</a>
                </li>
                <li><a href="{{ route('customer.cart.view', ['token' => $table->token]) }}">Sepetim</a></li>
                <li><a
                        href="{{ route('customer.table.token', ['token' => $table->token, 'view' => 'orders']) }}">Siparişlerim</a>
                </li>
            </ul>
            <div class="flex items-center gap-3 text-sm text-gray-300">
                <i class="fas fa-qrcode"></i>
                {{ $table->name ?? 'Dijital Menü' }}
            </div>

            <button class="mobile-menu-toggle" id="mobileToggle" aria-label="Menüyü Aç/Kapat">
                <i class="fas fa-bars"></i>
            </button>
        </nav>
    </header>

    {{-- Page --}}
    <main class="max-w-6xl mx-auto px-4">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="font-playfair text-3xl font-bold">Sepetim</h1>
                <p class="text-gray-400">Ürünlerinizi inceleyebilir, adetleri değiştirebilir ve sipariş verebilirsiniz.
                </p>
            </div>
            <a href="{{ url()->previous() }}" class="back-btn inline-flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Geri
            </a>
        </div>

        @include('customer.partials.cart-content')
    </main>

    @include('layouts.partials.public-footer')

    <div id="toast"
        class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-green-600 text-white px-4 py-2 rounded-md shadow-lg hidden">
        Siparişiniz başarıyla iletildi.
    </div>

    {{-- İsim Modalı --}}
    <div id="nameModal" class="name-modal" aria-modal="true" role="dialog">
        <div class="name-card">
            <h3 class="font-playfair text-xl">Sipariş için adınızı giriniz</h3>
            <p class="text-gray-400 text-sm mb-3">Hazırlık ve servis için isminize ihtiyaç duyuyoruz.</p>
            <input id="nameInput" type="text" class="name-input" placeholder="Örn: Mehmet" maxlength="100">
            <div class="name-actions">
                <button id="nameCancel" class="btn-light flex-1">İptal</button>
                <button id="nameConfirm" class="add-btn flex-1 justify-center">Devam Et</button>
            </div>
        </div>
    </div>

    <script>
        function btnMarkBusy(btn, html) {
            if (!btn) return;
            if (!btn.dataset._oldHtml) btn.dataset._oldHtml = btn.innerHTML;
            btn.classList.add('is-busy');
            btn.setAttribute('aria-disabled', 'true');
            btn.disabled = true;
            if (html) btn.innerHTML = html;
        }
        function btnClearBusy(btn) {
            if (!btn) return;
            btn.disabled = false;
            btn.removeAttribute('aria-disabled');
            btn.classList.remove('is-busy', 'is-success');
            if (btn.dataset._oldHtml) {
                btn.innerHTML = btn.dataset._oldHtml;
                delete btn.dataset._oldHtml;
            }
        }
        /* Ekle butonu için: 2 sn kilitle + ✓ göster, sonra geri al */
        function flashAddSuccess(btn, duration = 2000) {
            btnMarkBusy(btn, '<i class="fas fa-check"></i> Eklendi');
            btn.classList.add('is-success');
            setTimeout(() => btnClearBusy(btn), duration);
        }
        // ÜRÜNÜ TAMAMEN SİL (endpoint tek tek 1 azaltıyor; qty kadar çağırıyoruz)
        async function removeItemAll(productId, qty) {
            const count = Number(qty) || 1;
            for (let i = 0; i < count; i++) {
                await fetch(ROUTES.remove.replace('__ID__', productId), {
                    method: 'POST',
                    headers: csrfHeader()
                }).catch(() => { });
            }
            await loadCart();
        }

        // ===== Backend sabitleri =====
        const TOKEN = @json($table->token);
        const ROUTES = {
            items: @json(route('customer.cart.items', ['token' => $table->token])),
            add: @json(route('customer.cart.add', ['token' => $table->token])),
            remove: @json(route('customer.cart.remove', ['token' => $table->token, 'productId' => '__ID__'])),
            clear: @json(route('customer.cart.clear', ['token' => $table->token])),
            checkout: @json(route('customer.checkout', ['token' => $table->token])),
            call: @json(route('customer.call', ['token' => $table->token])),
        };

        function csrfHeader() {
            const t = document.querySelector('meta[name="csrf-token"]').content;
            return { 'X-CSRF-TOKEN': t, 'Accept': 'application/json', 'Content-Type': 'application/json' };
        }

        const cartList = document.getElementById('cartList');
        const sumTotal = document.getElementById('sumTotal');
        const clearBtn = document.getElementById('clearBtn');
        const orderBtn = document.getElementById('orderBtn');
        const payBtn = document.getElementById('payBtn');

        function toggleActionButtons(disabled) {
            [clearBtn, orderBtn, payBtn].forEach(btn => {
                btn.disabled = disabled;
                btn.classList.toggle('is-disabled', disabled);
            });
        }

        async function loadCart() {
            try {
                const res = await fetch(ROUTES.items);
                const data = await res.json();
                renderCart(data.items || [], data.total || 0, data.customer_name || null, data.order_status || null);
            } catch (e) {
                console.error(e);
                renderCart([], 0);
            }
        }

        function renderCart(items, total, customerName = null, orderStatus = null) {
            cartList.innerHTML = '';
            const hasActiveOrder = !!orderStatus;
            if (!items.length) {
                cartList.innerHTML = `<div class="cart-card p-6 text-center text-gray-400">
          Lütfen menüden ürün seçiniz.
        </div>`;
            } else {
                let hasSubmitted = false;
                let hasCart = false;
                items.forEach(it => {
                    const row = document.createElement('div');
                    row.className = 'cart-card p-3';
                    const isSubmitted = !!it.submitted;
                    hasSubmitted = hasSubmitted || isSubmitted;
                    hasCart = hasCart || !isSubmitted;
                    const statusBadge = isSubmitted ? renderStatusBadge(it.status) : '';
                    const whoName = isSubmitted ? (it.customer_name || '') : '';
                    const nameLine = (isSubmitted && whoName)
                      ? `<p class=\"text-xs text-gray-400 mt-1\">Siparişi veren: <span class=\"font-medium\">${whoName}</span></p>` : '';

                    row.innerHTML = `
                        <div class="cart-card group">
                            <div class="flex items-start gap-4">
                            <div class="flex-1">
                                <h3 class="cart-item-title">${it.name}</h3>
                                <p class="cart-item-price">${Number(it.price).toFixed(2)} ₺</p>
                                ${nameLine ? `<p class="cart-item-meta">${nameLine}</p>` : ''}
                            </div>

                            <div class="cart-item-right">
                                ${isSubmitted ? statusBadge : `
                                <button class="item-remove" aria-label="Ürünü kaldır" title="Ürünü kaldır">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>

                                <div class="qty-group" role="group" aria-label="Adet">
                                    <button class="qty-btn minus" aria-label="Azalt">−</button>
                                    <span class="qty-value" aria-live="polite">${it.quantity}</span>
                                    <button class="qty-btn plus" aria-label="Arttır">+</button>
                                </div>
                                `}
                            </div>
                            </div>
                        </div>
                    `;


                    // olaylar (yalnızca aktif sepet kalemlerinde)
                    if (!isSubmitted) {
                        row.querySelector('.minus').addEventListener('click', () => changeQty(it.id, -1));
                        row.querySelector('.plus').addEventListener('click', () => changeQty(it.id, +1));
                        row.querySelector('.item-remove').addEventListener('click', () => removeItemAll(it.id, it.quantity));
                    }

                    cartList.appendChild(row);
                });

                // Button states: clear -> enabled if hasCart; order -> enabled if hasCart (aktif sipariş olsa da); pay -> enabled if hasActiveOrder
                if (clearBtn) {
                    clearBtn.disabled = !hasCart;
                    clearBtn.classList.toggle('is-disabled', !hasCart);
                }
                if (orderBtn) {
                    const orderEnabled = hasCart; // aktif sipariş varken de yeni sipariş verilebilir
                    orderBtn.disabled = !orderEnabled;
                    orderBtn.classList.toggle('is-disabled', !orderEnabled);
                }
                if (payBtn) {
                    payBtn.disabled = !hasActiveOrder;
                    payBtn.classList.toggle('is-disabled', !hasActiveOrder);
                }
            }
            sumTotal.textContent = (Number(total).toFixed(2)) + ' ₺';
        }

        function renderStatusBadge(status) {
            const map = {
                pending:   { text: 'Gönderildi',   icon: 'fa-check',       cls: 'status-pending' },
                preparing: { text: 'Hazırlanıyor', icon: 'fa-kitchen-set', cls: 'status-preparing' },
                delivered: { text: 'Servis Edildi',icon: 'fa-bell',        cls: 'status-delivered' },
                paid:      { text: 'Ödendi',       icon: 'fa-credit-card', cls: 'status-paid' },
            };
            const s = map[String(status) || 'pending'];
            return `<span class="status-badge ${s.cls}">
                        <i class="fa-solid ${s.icon}"></i>${s.text}
                    </span>`;
        }


        async function changeQty(productId, delta) {
            if (delta > 0) {
                await fetch(ROUTES.add, {
                    method: 'POST', headers: csrfHeader(),
                    body: JSON.stringify({ product_id: productId, qty: 1 })
                }).catch(() => { });
            } else {
                await fetch(ROUTES.remove.replace('__ID__', productId), {
                    method: 'POST', headers: csrfHeader()
                }).catch(() => { });
            }
            loadCart();
        }

        clearBtn.addEventListener('click', async () => {
            if (clearBtn.disabled) return;
            try {
                await fetch(ROUTES.clear, { method: 'POST', headers: csrfHeader() });
            } catch (_) { }
            await loadCart();
        });

        document.getElementById('callBtn').addEventListener('click', async () => {
            await fetch(ROUTES.call, { method: 'POST', headers: csrfHeader() }).catch(() => { });
            showToast('Garson çağrınız iletildi. Lütfen bekleyiniz.');
        });

        // Ödemeye Geç (seçime göre yönlendir)
        payBtn?.addEventListener('click', () => {
            const selected = document.querySelector('input[name="payment_method"]:checked')?.value || 'online';
            if (selected === 'online') {
                window.location.href = @json(route('customer.pay.view', ['token' => $table->token]));
            } else if (selected === 'cashier') {
                showToast('Kasaya giderek ödemenizi tamamlayabilirsiniz.');
            } else if (selected === 'waiter') {
                // Garson çağrısını tetikle, ardından bilgilendir
                fetch(ROUTES.call, { method: 'POST', headers: csrfHeader() }).catch(() => { });
                showToast('Garson çağrınız iletildi. Lütfen bekleyiniz.');
            }
        });

        // İsim modal
        function openNameModal(resolve) {
            const modal = document.getElementById('nameModal');
            const input = document.getElementById('nameInput');
            modal.classList.add('active');
            input.value = (localStorage.getItem('customer_name') || '').trim();
            input.focus();
            const confirmBtn = document.getElementById('nameConfirm');
            const cancelBtn = document.getElementById('nameCancel');
            function cleanup() {
                confirmBtn.removeEventListener('click', onConfirm);
                cancelBtn.removeEventListener('click', onCancel);
                modal.removeEventListener('click', onBackdrop);
            }
            function onConfirm() {
                const name = (input.value || '').trim();
                if (name.length < 2) { input.focus(); input.select(); return; }
                localStorage.setItem('customer_name', name);
                modal.classList.remove('active');
                cleanup();
                resolve(name);
            }
            function onCancel() { modal.classList.remove('active'); cleanup(); resolve(null); }
            function onBackdrop(e) { if (e.target === modal) { onCancel(); } }
            confirmBtn.addEventListener('click', onConfirm);
            cancelBtn.addEventListener('click', onCancel);
            modal.addEventListener('click', onBackdrop);
        }
        function askName() { return new Promise((resolve) => { openNameModal(resolve); }); }

        orderBtn.addEventListener('click', async () => {
            if (orderBtn.disabled) return;
            btnMarkBusy(orderBtn, '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...');
            try {
                const name = await askName();
                if (!name) return;
                await fetch(ROUTES.checkout, {
                    method: 'POST', headers: csrfHeader(),
                    body: JSON.stringify({ customer_name: name, confirm: true })
                }).catch(() => null);
                await loadCart();
                showToast('Siparişiniz başarıyla iletildi.');
            } finally {
                btnClearBusy(orderBtn);
            }
        });


        function showToast(message) {
            const t = document.getElementById('toast');
            if (!t) return;
            t.textContent = message || 'İşlem başarılı';
            t.classList.remove('hidden');
            setTimeout(() => t.classList.add('hidden'), 2000);
        }

        // Mobil menü toggle
        (function () {
            const toggle = document.getElementById('mobileToggle');
            const menu = document.getElementById('navMenu');
            if (toggle && menu) {
                toggle.addEventListener('click', () => menu.classList.toggle('active'));
                menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => menu.classList.remove('active')));
            }
        })();

        // İlk yükleme
        loadCart();
        // 60 sn'de bir görünürse yenile
        setInterval(() => { if (document.visibilityState === 'visible') { window.location.reload(); } }, 60000);
    </script>
</body>

</html>