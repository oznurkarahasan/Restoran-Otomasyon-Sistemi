<section class="grid gap-6 lg:grid-cols-3">
    {{-- Sol: Sepet kalemleri --}}
    <div class="lg:col-span-2 space-y-3">
        <div id="cartList" class="space-y-3">
            {{-- JS dolduruyor (renderCart) --}}
        </div>
    </div>

    {{-- Sağ: Özet / Aksiyonlar (sticky) --}}
    <aside class="lg:col-span-1">
        <div class="bg-[var(--bg-card)] border border-[var(--border)] rounded-2xl p-5 lg:sticky lg:top-24 shadow">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-lg">Toplam</h2>
                <div id="sumTotal" class="text-2xl font-bold text-[var(--primary)]">0.00 ₺</div>
            </div>

            {{-- Ödeme yöntemi --}}
            <div class="space-y-2 mb-5">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="radio" name="payment_method" value="online" checked>
                    <span>Online ödeme</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="radio" name="payment_method" value="cashier">
                    <span>Kasada öde</span>
                </label>
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="radio" name="payment_method" value="waiter">
                    <span>Garson ile öde</span>
                </label>
            </div>

            {{-- Aksiyonlar --}}
            <div class="grid gap-3">
                <div class="flex gap-3">
                    <button id="clearBtn"
                            class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-[var(--border)] text-gray-300 hover:text-white hover:bg-white/5 transition">
                        <i class="fa-solid fa-trash-can"></i>
                        Temizle
                    </button>

                    <button id="callBtn"
                            class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-[var(--border)] text-gray-300 hover:text-white hover:bg-white/5 transition"
                            title="Garson çağır">
                        <i class="fa-solid fa-bell"></i>
                        <span class="hidden sm:inline">Garson</span>
                    </button>
                </div>

                <button id="orderBtn"
                        class="inline-flex items-center justify-center gap-3 px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold transition disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-check"></i>
                    SİPARİŞİ TAMAMLA
                </button>

                <button id="payBtn"
                        class="inline-flex items-center justify-center gap-3 px-4 py-4 rounded-xl bg-[var(--primary)] hover:bg-[var(--primary-dark)] text-white font-semibold transition disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-credit-card"></i>
                    Ödemeye Geç
                </button>
            </div>
        </div>
    </aside>
</section>
