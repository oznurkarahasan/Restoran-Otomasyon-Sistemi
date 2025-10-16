<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use App\Models\Category;
use App\Models\WaiterCall;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CustomerOrderController extends Controller
{
    /* ============================================================
       Yardımcılar: token’a özel cart anahtarı ve yükle/kaydet
       ============================================================ */

    /** İçeride map formatı tuttuğumuz session anahtarı (gizli) */
    private function cartMapKey(string $token): string
    {
        $uuid = $this->resolveUuid();
        return 'cart_map:'.$token.($uuid ? (':'.$uuid) : '');
    }

    /** JSON endpoint'in okuduğu satır formatı anahtarı (uyumluluk) */
    private function cartRowsKey(string $token): string
    {
        $uuid = $this->resolveUuid();
        return 'cart:'.$token.($uuid ? (':'.$uuid) : '');
    }

    /** İstemciden cihaz UUID değerini çöz (attribute -> header -> cookie) */
    private function resolveUuid(): string
    {
        try {
            $req = request();
            $uuid = (string) (
                $req->attributes->get('customer_uuid')
                ?? $req->header('X-Device-Id')
                ?? $req->cookie('customer_uuid')
                ?? ''
            );
            return trim($uuid);
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Token’a özel sepeti map formatında döndürür:
     * [ productId => ['name'=>..., 'price'=>float, 'qty'=>int], ... ]
     * Varsa eski ortak 'cart' anahtarını bir defaya mahsus taşır.
     */
    private function loadCartMap(string $token): array
    {
        // 1) Token + UUID’a özel map
        $map = session($this->cartMapKey($token), []);
        if (!empty($map) && is_array($map)) {
            return $map;
        }

        // 2) Bir defalık geriye uyumluluk: eski ortak 'cart' varsa taşı (aynı cihaz oturumu için)
        if (session()->has('cart')) {
            $legacy = session('cart', []);
            if (is_array($legacy) && !empty($legacy)) {
                session()->forget('cart'); // ortak olanı temizle
                // map formatına zaten uygun: [id => ['name','price','qty']]
                session([$this->cartMapKey($token) => $legacy]);
                // rows anahtarını da güncelle
                $this->syncRowsFromMap($token, $legacy);
                return $legacy;
            }
        }

        // 3) Bazı eski projeler: 'cart:{token}' (UUID’siz rows) → map'e çevir (yalnızca mevcut oturumdaki değer)
        // Not: Eski key, UUID içermediğinden yalnızca bu cihazdaki session’dan okunur, Cache’a bakmayız.
        $legacyRowsKeyWithoutUuid = 'cart:'.$token;
        $rows = session($legacyRowsKeyWithoutUuid, []);
        if (is_array($rows) && !empty($rows)) {
            $map = [];
            foreach ($rows as $row) {
                $pid = (int)($row['product_id'] ?? 0);
                $qty = (int)($row['qty'] ?? $row['quantity'] ?? 0);
                if ($pid > 0 && $qty > 0) {
                    if ($p = Product::find($pid)) {
                        $map[$pid] = [
                            'name'  => $p->name,
                            'price' => (float)$p->price,
                            'qty'   => $qty,
                        ];
                    }
                }
            }
            session([$this->cartMapKey($token) => $map]);
            // rows anahtarını da normalize ederek güncelle
            $this->syncRowsFromMap($token, $map);
            // Eski UUID’siz key’i bu cihazın oturumundan temizle
            session()->forget($legacyRowsKeyWithoutUuid);
            return $map;
        }
        return [];
    }


    /** Map’i session’a yazar ve rows anahtarını güncel tutar */
    private function saveCartMap(string $token, array $map): void
    {
        // negatif/0’ları sil
        $clean = [];
        foreach ($map as $pid => $row) {
            $pid = (int)$pid;
            $qty = (int)($row['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $clean[$pid] = [
                    'name'  => (string)($row['name'] ?? ''),
                    'price' => (float)($row['price'] ?? 0),
                    'qty'   => $qty,
                ];
            }
        }

        session([$this->cartMapKey($token) => $clean]);
        $this->syncRowsFromMap($token, $clean);
    }

    /** rows anahtarını (cart:{token}) map’ten üretir */
    private function syncRowsFromMap(string $token, array $map): void
    {
        $rows = [];
        foreach ($map as $pid => $row) {
            $rows[] = [
                'product_id' => (int)$pid,
                'qty'        => (int)($row['qty'] ?? 0),
            ];
        }
        session([$this->cartRowsKey($token) => $rows]);

        // İstersen 1 saat cache yedeği (isteğe bağlı)
        try {
            Cache::put($this->cartRowsKey($token), $rows, 3600);
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /* ============================================================
       Menü sayfaları
       ============================================================ */

    // Menü sayfası
    public function index(string $token)
    {
        \Log::debug('uuid', [request()->attributes->get('customer_uuid')]);
        $table = Table::where('token', $token)->firstOrFail();
        // Resolve device UUID with fallbacks: attribute -> header -> cookie
        $uuid  = $this->resolveUuid();
        $uuid = trim($uuid);

        $hasProdActive  = Schema::hasColumn('products', 'is_active');
        $hasCatActive   = Schema::hasColumn('categories', 'is_active');

        // Kategoriler: sadece aktif + içinde aktif ürün olanlar
        $categories = Category::query()
            ->when($hasCatActive, fn($q) => $q->where('is_active', 1))
            ->whereHas('products', function ($q) use ($hasProdActive) {
                $q->when($hasProdActive, fn($qq) => $qq->where('is_active', 1));
            })
            ->with(['products' => function ($q) use ($hasProdActive) {
                $q->when($hasProdActive, fn($qq) => $qq->where('is_active', 1));
            }])
            ->when(
                Schema::hasColumn('categories', 'order_no'),
                fn($q) => $q->orderBy('order_no')->orderBy('name'),
                fn($q) => $q->orderBy('name')
            )
            ->get(['id','name','slug','image']);

        // Hangi görünüm?
        $view = request('view', 'dashboard');

        // Bu masanın aktif siparişleri: TÜM müşteri sayfalarında SADECE BU CİHAZIN kalemleri
        $orders = Order::with([
                'items' => function ($q) use ($uuid) {
                    if ($uuid) { $q->where('customer_uuid', $uuid); }
                },
                'items.product',
            ])
            ->where('table_id', $table->id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('payment_status', '!=', 'paid')
            ->when($uuid, function ($q) use ($uuid) {
                $q->whereHas('items', function ($qq) use ($uuid) {
                    $qq->where('customer_uuid', $uuid);
                });
            })
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Menüde göstereceğimiz aktif kategori (ilk aktif kategori)
        $activeCat = $categories->first(); // ->with('products') zaten var, ürünler yüklü gelecek

        switch ($view) {
            case 'menu':
                return view('customer.menu', compact('categories','activeCat','table','orders'));
            case 'cart':
                return view('customer.cart', compact('categories','table','orders'));
            case 'orders':
                return view('customer.orders', compact('categories','table','orders'));
            default:
                return view('customer.dashboard', compact('categories','activeCat','table','orders'));
        }
    }

    public function category(string $token, string $category)
    {
        $table = Table::where('token', $token)->firstOrFail();

        $hasProductActiveCol  = Schema::hasColumn('products', 'is_active');
        $hasCategoryActiveCol = Schema::hasColumn('categories', 'is_active');

        $withProducts = function ($q) use ($hasProductActiveCol) {
            $q->when($hasProductActiveCol, fn($qq) => $qq->where('is_active', 1))
              ->orderBy('name');
        };

        // Önce birebir slug
        $query = Category::query()
            ->when($hasCategoryActiveCol, fn($q) => $q->where('is_active', 1));

        $activeCat = (clone $query)
            ->where('slug', $category)
            ->with(['products' => $withProducts])
            ->first();

        // Fallback: (slug ?? name) eşleştirme
        if (!$activeCat) {
            $candidates = (clone $query)
                ->with(['products' => $withProducts])
                ->get();

            $needle = Str::slug($category);
            $activeCat = $candidates->first(function ($c) use ($needle) {
                $base = !empty($c->slug) ? $c->slug : $c->name;
                return Str::slug($base) === $needle;
            });
        }

        if (!$activeCat) {
            abort(404);
        }

        // Sidebar için kategori listesi
        $categories = Category::query()
            ->when($hasCategoryActiveCol, fn($q) => $q->where('is_active', 1))
            ->whereHas('products', function ($q) use ($hasProductActiveCol) {
                $q->when($hasProductActiveCol, fn($qq) => $qq->where('is_active', 1));
            })
            ->with([
                'products' => function ($q) use ($hasProductActiveCol) {
                    $q->when($hasProductActiveCol, fn($qq) => $qq->where('is_active', 1))
                      ->orderBy('name');
                }
            ])
            ->when(
                Schema::hasColumn('categories', 'order_no'),
                fn($q) => $q->orderBy('order_no')->orderBy('name'),
                fn($q) => $q->orderBy('name')
            )
            ->get();

        return view('customer.menu', compact('activeCat', 'table', 'categories'));
    }

    /* ============================================================
       Sepet İşlemleri (TOKEN’A ÖZEL)
       ============================================================ */

    // Sepete ekle
    public function addToCart(Request $request, string $token)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'qty'        => 'nullable|integer|min:1'
        ]);

        $qty     = max(1, (int) $request->input('qty', 1));
        $product = Product::findOrFail($request->product_id);

        $cart = $this->loadCartMap($token);

        if (isset($cart[$product->id])) {
            $cart[$product->id]['qty'] += $qty;
        } else {
            $cart[$product->id] = [
                'name'  => $product->name,
                'price' => (float) $product->price,
                'qty'   => $qty,
            ];
        }

        $this->saveCartMap($token, $cart);

        return request()->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', 'Sepete eklendi');
    }

    // Sepetten çıkar (1 azalt; 1 ise ürünü kaldır)
    public function removeFromCart(string $token, int $productId)
    {
        $cart = $this->loadCartMap($token);

        if (isset($cart[$productId])) {
            $current = (int) ($cart[$productId]['qty'] ?? 1);
            if ($current > 1) {
                $cart[$productId]['qty'] = $current - 1; // sadece 1 azalt
            } else {
                unset($cart[$productId]); // 1 ise tamamen kaldır
            }
        }

        $this->saveCartMap($token, $cart);

        return response()->json(['ok' => true]);
    }

    // Sepeti boşalt
    public function clearCart(string $token)
    {
        session()->forget($this->cartMapKey($token));
        session()->forget($this->cartRowsKey($token));
        try { Cache::forget($this->cartRowsKey($token)); } catch (\Throwable $e) {}

        return response()->json(['ok' => true]);
    }

    // Siparişi oluştur
    public function checkout(Request $request, string $token)
    {
        $channel = (string) $request->session()->get('order_channel', 'dine_in');

        // 1) Sepet
        $cart = $this->detectCart($request, $token);
        if (empty($cart)) {
            return back()->withErrors(['cart' => 'Sepet boş görünüyor. Önce ürün ekleyiniz.']);
        }

        // 2) Validasyon
        $validated = $this->validateCheckoutPayload($request, $channel);

        // 3) Masa + Cihaz UUID (tek kez çöz)
        $table = Table::where('token', $token)->firstOrFail();
        $uuid  = trim($this->resolveUuid());

        DB::beginTransaction();
        try {
            // 4) Sipariş
            $orderAttrs = [
                'table_id'       => $table->id,
                'customer_name'  => $validated['name'] ?? ($validated['customer_name'] ?? null),
                'status'         => Order::STATUS_PENDING,
                'payment_status' => 'unpaid', // pay() ile uyumlu
                'total_amount'   => 0,
            ];
            if (auth('customer')->check()) {
                $orderAttrs['customer_id'] = auth('customer')->id();
            }
            $order = Order::create($orderAttrs);

            // 5) Ek alanlar
            $extras = [];
            if (Schema::hasColumn('orders', 'channel'))       $extras['channel'] = $channel;
            if (!empty($validated['order_note']) && Schema::hasColumn('orders', 'notes'))
                $extras['notes'] = $validated['order_note'];

            if ($channel === 'takeaway' && Schema::hasColumn('orders','pickup_time') && !empty($validated['pickup_time'])) {
                $extras['pickup_time'] = $validated['pickup_time'];
            }

            if ($channel === 'delivery') {
                if (Schema::hasColumn('orders','delivery_address_id') && class_exists(\App\Models\CustomerAddress::class)) {
                    $addr = \App\Models\CustomerAddress::create([
                        'customer_id'  => auth('customer')->id() ?: null,
                        'name'         => $validated['name'] ?? null,
                        'phone'        => $validated['phone'] ?? null,
                        'address_line' => $validated['address_line'] ?? null,
                        'district'     => $validated['district'] ?? null,
                        'city'         => $validated['city'] ?? null,
                        'notes'        => $validated['address_notes'] ?? null,
                    ]);
                    $extras['delivery_address_id'] = $addr->id;
                } elseif (Schema::hasColumn('orders','delivery_address')) {
                    $extras['delivery_address'] =
                        trim(($validated['address_line'] ?? '') . ' ' . ($validated['district'] ?? '') . ' ' . ($validated['city'] ?? ''));
                } elseif (Schema::hasColumn('orders','meta_json')) {
                    $extras['meta_json'] = json_encode([
                        'delivery' => [
                            'name' => $validated['name'] ?? null, 'phone' => $validated['phone'] ?? null,
                            'line' => $validated['address_line'] ?? null, 'district' => $validated['district'] ?? null,
                            'city' => $validated['city'] ?? null, 'notes' => $validated['address_notes'] ?? null,
                        ]
                    ]);
                }
            }
            if ($extras) {
                DB::table('orders')->where('id', $order->id)->update($extras);
            }

            // 6) Kalemler (tablodaki gerçek sütun adlarını otomatik kullan)
            $grandTotal = 0.0;
            $hasUnitPrice = Schema::hasColumn('order_items','unit_price');
            $hasPrice     = Schema::hasColumn('order_items','price');
            $hasLineTotal = Schema::hasColumn('order_items','line_total');
            $hasTotalCol  = Schema::hasColumn('order_items','total');
            $hasNotes     = Schema::hasColumn('order_items','notes');
            $hasCustomerU = Schema::hasColumn('order_items','customer_uuid');
            $hasGuestName = Schema::hasColumn('order_items','guest_name');

            // İsim çözümlemesi: formdaki name > DeviceContext guest_name > boş
            $guestName = '';
            try {
                $guestName = trim((string) (
                    $validated['name'] ??
                    request()->attributes->get('guest_name') ??
                    request()->input('guest_name') ??
                    request()->header('X-Guest-Name') ??
                    request()->cookie('guest_name') ??
                    ''
                ));
            } catch (\Throwable $e) { $guestName = ''; }

            // Order.customer_name set değilse ve guest name varsa yaz
            if ($guestName !== '' && empty($order->customer_name)) {
                $order->customer_name = $guestName;
                $order->save();
            }

            foreach ($cart as $row) {
                $productId = $row['product_id'] ?? $row['id'] ?? null;
                $qty       = (int) ($row['qty'] ?? $row['quantity'] ?? 1);
                $note      = $row['note'] ?? $row['notes'] ?? null;
                if (!$productId || $qty <= 0) continue;

                $product = Product::findOrFail($productId);
                // “Tablonun fiyat sütunu” vurgusu için önce 'price', sonra 'unit_price':
                $unit = null;
                if ($hasPrice)     { $unit = (float) ($product->price ?? $product->sale_price ?? $product->unit_price ?? 0); }
                if ($unit === null && $hasUnitPrice) { $unit = (float) ($product->unit_price ?? $product->price ?? 0); }
                if ($unit === null) { $unit = $this->productPrice($product); } // son çare

                $line = round($unit * $qty, 2);

                $itemData = [
                    'order_id'   => $order->id,
                    'product_id' => $product->id,
                    'quantity'   => $qty,
                ];
                if ($hasUnitPrice) $itemData['unit_price'] = $unit;
                if ($hasPrice)     $itemData['price']      = $unit;
                if ($hasLineTotal) $itemData['line_total'] = $line;
                if ($hasTotalCol)  $itemData['total']      = $line;
                if ($hasNotes && $note) $itemData['notes'] = $note;
                if ($hasCustomerU && $uuid) $itemData['customer_uuid'] = $uuid;
                if ($hasGuestName && $guestName !== '') $itemData['guest_name'] = $guestName;

                OrderItem::create($itemData);
                $grandTotal += $line;
            }

            $order->update(['total_amount' => round($grandTotal, 2)]);

            DB::commit();

            // 7) Sepeti temizle (UUID’li anahtarlar dahil)
            $this->forgetCart($token);

            return redirect()->route('customer.pay.view', ['token' => $token])
                ->with('success', 'Siparişiniz alındı. Ödeme adımına geçebilirsiniz.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->withErrors(['checkout' => 'Sipariş oluşturulamadı: '.$e->getMessage()]);
        }
    }





    /**
     * Sepeti request veya session’dan yakala.
     */
    private function detectCart(Request $request, string $token): array
    {
        // Request ile geldiyse
        if ($req = $request->input('cart')) {
            if (is_array($req)) {
                return array_values(array_filter($req, fn($r) =>
                    (int)($r['qty'] ?? $r['quantity'] ?? 0) > 0
                    && (($r['product_id'] ?? $r['id'] ?? null) !== null)
                ));
            }
        }

        // UUID kapsamlı rows anahtarı
        $rows = session($this->cartRowsKey($token), []);
        if (empty($rows)) {
            try { $rows = Cache::get($this->cartRowsKey($token), []); } catch (\Throwable $e) {}
        }
        if (is_array($rows) && !empty($rows)) {
            return array_values(array_filter($rows, fn($r) =>
                (int)($r['qty'] ?? $r['quantity'] ?? 0) > 0
                && (($r['product_id'] ?? $r['id'] ?? null) !== null)
            ));
        }

        // Map’ten satır oluştur (UUID’li map)
        $map = session($this->cartMapKey($token), []);
        if (is_array($map) && !empty($map)) {
            $rows = [];
            foreach ($map as $pid => $r) {
                $q = (int)($r['qty'] ?? $r['quantity'] ?? 0);
                if ($q > 0) $rows[] = ['product_id' => (int)$pid, 'qty' => $q];
            }
            if (!empty($rows)) return $rows;
        }

        // Legacy anahtarlar
        foreach (["cart.$token","cart:$token","customer_cart_$token",'cart'] as $k) {
            $c = session($k);
            if (is_array($c) && !empty($c)) {
                return array_values(array_filter($c, fn($r) =>
                    (int)($r['qty'] ?? $r['quantity'] ?? 0) > 0
                    && (($r['product_id'] ?? $r['id'] ?? null) !== null)
                ));
            }
        }

        return [];
    }

    /**
     * Kanala göre form doğrulama kuralları.
     */
    private function validateCheckoutPayload(Request $request, string $channel): array
    {
        // Ortak alanlar
        $base = [
            'order_note' => ['nullable', 'string', 'max:500'],
        ];

        if ($channel === 'delivery') {
            return $request->validate($base + [
                'name'          => ['required','string','max:120'],
                'phone'         => ['required','string','max:30'],
                'address_line'  => ['required','string','max:300'],
                'district'      => ['required','string','max:120'],
                'city'          => ['required','string','max:120'],
                'address_notes' => ['nullable','string','max:300'],
            ]);
        }

        if ($channel === 'takeaway') {
            return $request->validate($base + [
                'name'        => ['required','string','max:120'],
                'phone'       => ['required','string','max:30'],
                'pickup_time' => ['nullable','string','max:50'], // var ise
            ]);
        }

        // dine_in
        return $request->validate($base + [
            'name'  => ['nullable','string','max:120'],
            'phone' => ['nullable','string','max:30'],
        ]);
    }

    /**
     * Ürün birim fiyatını bul (farklı şema adlarına esnek).
     */
    private function productPrice(Product $p): float
    {
        $candidates = ['price', 'sale_price', 'unit_price', 'amount', 'list_price'];
        foreach ($candidates as $attr) {
            if (isset($p->$attr) && is_numeric($p->$attr)) {
                return (float) $p->$attr;
            }
        }
        return 0.0;
    }

    /**
     * Sepeti temizle (bilinen anahtarlar).
     */
    private function forgetCart(string $token): void
    {
        // UUID’li
        session()->forget($this->cartMapKey($token));
        session()->forget($this->cartRowsKey($token));
        try { Cache::forget($this->cartRowsKey($token)); } catch (\Throwable $e) {}

        // Legacy
        session()->forget("cart.$token");
        session()->forget("cart:$token");
        session()->forget("customer_cart_$token");
    }



    /* ============================================================
       Garson çağır / ödeme vb.
       ============================================================ */

    // Garson Çağır
    public function callWaiter(Request $request, string $token)
    {
        $table = Table::where('token', $token)->firstOrFail();

        WaiterCall::create([
            'table_id' => $table->id,
            'status'   => 'new',
        ]);

        // Yeni çağrıda cache temizle
        $this->clearWaiterCache($table->id);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', 'Garson çağrısı gönderildi.');
    }

    // Ödeme İsteği
    public function pay(Request $request, string $token)
    {
        $table = Table::where('token', $token)->firstOrFail();

        $payableStatuses = ['pending', 'preparing', 'delivered'];

        $total = Order::where('table_id', $table->id)
            ->where('payment_status', 'unpaid')
            ->whereIn('status', $payableStatuses)
            ->sum('total_amount');

        if ($total <= 0) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'Ödenecek sipariş bulunamadı.'], 422)
                : back()->with('error', 'Ödenecek sipariş bulunamadı.');
        }

        Payment::create([
            'table_id'     => $table->id,
            'total_amount' => $total,
            'method'       => 'cash',
            'status'       => 'pending',
        ]);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('success', 'Ödeme isteğiniz alındı, garson yanınıza gelecek.');
    }

    /**
     * Garson paneli cache'ini temizle
     */
    protected function clearWaiterCache(int $tableId): void
    {
        try {
            // Spesifik masa cache'i
            Cache::forget("waiter_table_{$tableId}");

            // Dashboard anahtarları
            $dashboardKeys = [
                'waiter_dashboard_' . md5('_'),
                'waiter_dashboard_' . md5('pending_'),
                'waiter_dashboard_' . md5('preparing_'),
                'waiter_dashboard_' . md5('delivered_'),
                'waiter_dashboard_' . md5('paid_'),
            ];
            foreach ($dashboardKeys as $key) {
                Cache::forget($key);
            }

            // Pattern bazlı temizleme (Redis ise)
            if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
                $redis = Cache::getStore()->getRedis();

                $keys = $redis->keys('*waiter_dashboard_*');
                if (!empty($keys)) {
                    $redis->del($keys);
                }

                $callKeys = $redis->keys('*waiter_calls_*');
                if (!empty($callKeys)) {
                    $redis->del($callKeys);
                }
            }
        } catch (\Exception $e) {
            \Log::warning('Waiter cache temizleme hatası: ' . $e->getMessage());
        }
    }
}







