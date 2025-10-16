<?php

namespace App\Http\Controllers;
use App\Models\OrderStatusLog;

use Illuminate\Http\Request;
use App\Models\Table;
use App\Models\Order;
use App\Models\WaiterCall;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;   // <= BUNU EKLE
use App\Services\StockService;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Str;

class WaiterController extends Controller
{
    protected $stockService;

    // Cache süreleri (dakika)
    protected const CACHE_SHORT = 2;    // 2 dakika - sık değişen veriler
    protected const CACHE_MEDIUM = 10;  // 10 dakika - orta sıklıkta değişen veriler

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    /**
     * Cache'li sorgu çalıştırma
     */
    protected function cacheQuery(string $key, callable $callback, int $minutes = self::CACHE_SHORT)
    {
        return Cache::remember($key, now()->addMinutes($minutes), $callback);
    }
    // Garson ana sayfa: masa listesi
    public function index(Request $request)
    {
        $user = Auth::user();

        // Filtreleme parametreleri
        $query = request('q');
        $statusFilter = request('status');

        // Cache anahtarı oluştur (filtreler ve garson ID dahil)
        $cacheKey = 'waiter_dashboard_' . $user->id . '_' . md5($query . '_' . $statusFilter);

        // Cache'i devre dışı bırak - her zaman güncel veri getir
        $data = (function () use ($query, $statusFilter, $user) {
            // Sadece bu garsona atanan masaları getir
            $tablesQuery = Table::query()
                ->select(['id', 'name', 'status', 'capacity', 'waiter_id'])
                ->where('waiter_id', $user->id)
                ->with([
                    'active_order' => function ($q) {
                        $q->select(['id', 'table_id', 'status', 'total_amount', 'customer_name', 'created_at'])
                            ->whereNotIn('status', ['paid', 'cancelled']); // <<<<<< changed
                    }
                ]);

            // Arama filtresi
            if ($query) {
                $tablesQuery->where('name', 'like', '%' . $query . '%');
            }

            // Durum filtresi (aktif siparişe göre)
            if ($statusFilter) {
                $tablesQuery->whereHas('active_order', function ($q) use ($statusFilter) {
                    $q->where('status', $statusFilter);
                });
            }

            $tables = $tablesQuery->get();

            // Her masa için aktif (ödenmemiş) toplam
     foreach ($tables as $t) {
    $unpaidItems = \App\Models\OrderItem::with('product:id,price')
        ->whereNotIn('status', ['paid', 'cancelled'])     // <- iptal edilenler sayılmasın
        ->whereHas('order', function ($q) use ($t) {
            $q->where('table_id', $t->id)
              ->whereNotIn('status', ['paid','cancelled']);
        })
        ->get();

    $t->active_total_amount = $unpaidItems->sum(function ($i) {
        $unit = $i->price ?? optional($i->product)->price ?? 0;
        $qty  = $i->quantity ?? 1;
        return $unit * $qty;
    });
}

            // Tüm aktif siparişler ve kalemleri (tek tabloda göstermek için)
            $activeOrders = Order::query()
    ->select(['id','table_id','customer_name','status','total_amount','created_at'])
    ->with([
        'table:id,name,waiter_id',
        'items' => function ($q) {
            $q->select([
                'id','order_id','product_id','quantity','price','line_total','status' // <- status eklendi
            ]);
            // Eğer dashboard’da iptal edilenler hiç görünmesin dersen bu satırı aç:
            // $q->where('status','!=','cancelled');
        },
        'items.product:id,name'
    ])
    ->whereHas('table', fn($q) => $q->where('waiter_id', $user->id))
    ->whereNotIn('status', ['paid','cancelled'])
    ->latest('id')
    ->get();

            // Sadece bu garsona atanan masalardan gelen çağrılar
            $activeCalls = WaiterCall::query()
                ->select(['id', 'table_id', 'status', 'created_at'])
                ->with(['table:id,name'])
                ->whereHas('table', function ($q) use ($user) {
                    $q->where('waiter_id', $user->id);
                })
                ->where('status', 'new')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            return compact('tables', 'activeCalls', 'activeOrders');
        })();

        $tables = $data['tables'];
        $activeCalls = $data['activeCalls'];
        $activeOrders = $data['activeOrders'];

        return view('waiter.dashboard', compact('tables', 'activeCalls', 'activeOrders'));
    }

// === Dashboard için değişim özeti (polling) ===
public function dashboardDigest(Request $request)
{
    $user = Auth::user();
    abort_unless($user && $user->role === 'waiter', 403);

    $ordersQ = Order::query()
        ->whereHas('table', fn($q) => $q->where('waiter_id', $user->id))
        ->whereNotIn('status', ['paid','cancelled']);

    $activeCount = (clone $ordersQ)->count();
    $pending     = (clone $ordersQ)->where('status','pending')->count();
    $preparing   = (clone $ordersQ)->where('status','preparing')->count();
    $lastChange  = (clone $ordersQ)->max('updated_at');

    $digest = md5($activeCount.'|'.$pending.'|'.$preparing.'|'.($lastChange ?? ''));

    return response()->json([
        'digest'        => $digest,
        'active_orders' => $activeCount,
        'pending'       => $pending,
        'preparing'     => $preparing,
        'last_change'   => $lastChange,
    ]);
}

    // Masa detay sayfası
    public function showTable($id)
{
    $user = Auth::user();

    // Garson yetki kontrolü - sadece kendi masalarına erişebilir
    if (!$user || $user->role !== 'waiter') {
            abort(403, 'Bu sayfaya erişim yetkiniz yok.');
        }

        // Masanın bu garsona atanıp atanmadığını kontrol et
        $table = Table::select(['id', 'name', 'status', 'capacity', 'waiter_id'])
            ->where('id', $id)
            ->where('waiter_id', $user->id)
            ->first();

        if (!$table) {
            abort(403, 'Bu masaya erişim yetkiniz yok.');
        }

        $data = (function () use ($table) {
            // Aktif tüm siparişler (ödenmemiş) - en yenisi ilk
            $activeOrders = Order::query()
                ->select(['id', 'table_id', 'status', 'total_amount', 'customer_name', 'created_at', 'updated_at'])
                ->where('table_id', $table->id)
                ->whereNotIn('status', ['paid', 'cancelled']) // <<<<<< changed
                ->orderByDesc('id')
                ->with([
                    'items' => function ($q) {
                        $q->select(['id', 'order_id', 'product_id', 'quantity', 'price', 'line_total']);
                    },
                    'items.product:id,name,price'
                ])
                ->get();

            $currentOrder = $activeOrders->first();

            // Geçmiş siparişler (ödenmiş) - optimize edilmiş
            $pastOrders = Order::query()
                ->select(['id', 'table_id', 'status', 'total_amount', 'created_at'])
                ->where('table_id', $table->id)
                ->where('status', 'paid')
                ->with([
                    'items' => function ($q) {
                        $q->select(['id', 'order_id', 'product_id', 'quantity', 'price', 'line_total']);
                    },
                    'items.product:id,name'
                ])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            return compact('table', 'currentOrder', 'activeOrders', 'pastOrders');
        })();

        $table = $data['table'];
        $currentOrder = $data['currentOrder'];
        $activeOrders = $data['activeOrders'];
        $pastOrders = $data['pastOrders'];

        // Bu masaya ait, aktif sipariş KALEMLERİ (paid hariç; cancelled GÖRÜNSÜN)
        $flatItems = OrderItem::with([
            'product:id,name,price',
            'order:id,table_id,status,customer_name,created_at'
        ])
    ->where('status','!=','paid') // ödenmiş kalemleri gösterme
    ->whereHas('order', function ($q) use ($table) {
        $q->where('table_id', $table->id)
          // Masa kapanması için 'paid' ve 'cancelled' siparişleri hariç tut
          ->whereNotIn('status', ['paid', 'cancelled']);
    })
    ->orderByDesc('id')
    ->get();

        // Toplam: İPTAL edilenler toplam fiyata DAHİL EDİLMEZ
        $flatTotal = $flatItems->filter(function ($i) {
            return ($i->status ?: 'pending') !== 'cancelled';
        })->sum(function ($i) {
            $unit = $i->price ?? optional($i->product)->price ?? 0;
            $qty = $i->quantity ?? 1;
            return $unit * $qty;
        });

        // Digest ve diğer hesaplar için aktif (iptal edilmeyen) kalem sayısı
        $flatActiveCount = $flatItems->filter(function ($i) {
            return ($i->status ?: 'pending') !== 'cancelled';
        })->count();

        return view('waiter.table', [
            'table' => $table,
            'activeOrders' => $activeOrders,
            'pastOrders' => $pastOrders,
            // yeni eklenenler:
            'flatItems' => $flatItems,
            'flatTotal' => $flatTotal,
            'flatActiveCount' => $flatActiveCount,
        ]);
    }

    // Kategoriler + ürünler (garson modalı)
// app/Http/Controllers/WaiterController.php

// Kategoriler + ürünler (garson modalı)
// Kategoriler + ürünler (garson modalı)
public function menu(Request $request, Table $table)
{
    $user = Auth::user();
    abort_unless($user && $user->role === 'waiter' && $table->waiter_id === $user->id, 403);

    // image alanını da seç, image_url accessor'unu ekle
    $cats = Category::with(['products' => function ($q) {
            $q->select('id', 'name', 'price', 'category_id');
        }])
        ->get(['id', 'name', 'image']);

    // JSON’da image_url yer alsın
    $cats->each->append('image_url');

    return response()->json(['categories' => $cats]);
}

// Seçilen ürünü/ürünleri aktif siparişe ekle
    public function addItems(Request $request, Table $table)
{
    $user = Auth::user();
    abort_unless($user && $user->role==='waiter' && $table->waiter_id===$user->id, 403);

    $data = $request->validate([
        'customer_name' => ['nullable','string','max:120'],
        'items' => ['required','array','min:1'],
        'items.*.product_id' => ['required','integer','exists:products,id'],
        'items.*.quantity'   => ['required','integer','min:1','max:99'],
        'items.*.guest_name' => ['nullable','string','max:120'],
    ]);

    DB::transaction(function () use ($data, $table) {
        $order = Order::where('table_id',$table->id)
                      ->whereNotIn('status',['paid','cancelled'])
                      ->latest('id')->first();

        if (!$order) {
            $order = Order::create([
                'table_id'      => $table->id,
                'status'        => 'pending',
                'total_amount'  => 0,
            ]);
        }

        // Eğer isim verildiyse, siparişe yaz (cashier gruplama için)
        if (!empty($data['customer_name'])) {
            $name = trim((string) $data['customer_name']);
            if ($name !== '' && (string) ($order->customer_name ?? '') !== $name) {
                $order->customer_name = $name;
                $order->save();
            }
        }

        $totalAdd = 0;
        foreach ($data['items'] as $row) {
            $p    = Product::select('id','price','name')->find($row['product_id']);
            $qty  = (int) $row['quantity'];
            $price= (float) ($p->price ?? 0);
            $line = $price * $qty;

            $payload = [
                'order_id'   => $order->id,
                'product_id' => $p->id,
                'quantity'   => $qty,
                'price'      => $price,
                'line_total' => $line,
                'status'     => 'pending',
            ];
            // Eğer item bazlı isim verildiyse kaydet
            if (!empty($row['guest_name'])) {
                $payload['guest_name'] = trim((string) $row['guest_name']);
            } elseif (!empty($data['customer_name'])) {
                // item-level name yoksa order-level name'i yazarak gruplamayı sağlam tut
                $payload['guest_name'] = trim((string) $data['customer_name']);
            }

            OrderItem::create($payload);

            $totalAdd += $line;
        }

        $order->increment('total_amount', $totalAdd);
        $order->touch();

        // Eğer sipariş daha önce 'ready' veya 'delivered' durumuna geçmişse,
        // yeni kalem eklendiğinde tekrar mutfakta görünsün diye 'preparing' yap.
        if (in_array((string)($order->status ?? 'pending'), ['ready','delivered'], true)) {
            $order->update(['status' => 'preparing']);
        } elseif (empty($order->status)) {
            $order->update(['status' => 'pending']);
        }
    });

    // Masa ve dashboard önbelleklerini temizle (varsa)
    try { $this->clearOrderCache($table->id); } catch (\Throwable $e) {}

    return response()->json(['ok' => true]);
}

    // Masayı kapat (toplam 0 TL ise)
    public function closeTable(Request $request, Table $table)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'waiter' && $table->waiter_id === $user->id, 403);

        // Aktif (paid/cancelled değil) siparişleri ve kalemlerini çek
        $orders = Order::with(['items'])
            ->where('table_id', $table->id)
            ->whereNotIn('status', ['paid','cancelled'])
            ->get();

        // Toplam (iptal edilmeyen ve ödenmemiş kalemlerin toplamı)
        $total = 0.0;
        foreach ($orders as $ord) {
            foreach ($ord->items as $it) {
                $st = (string)($it->status ?: 'pending');
                if ($st !== 'paid' && $st !== 'cancelled') {
                    $price = $it->price ?? optional($it->product)->price ?? 0;
                    $qty   = $it->quantity ?? 1;
                    $total += $price * $qty;
                }
            }
        }

        if ($total > 0.00001) {
            return response()->json(['success' => false, 'message' => 'Masa kapatılamaz: Önce tüm kalemler ödenmeli/iptal olmalı.'], 422);
        }

        DB::transaction(function () use ($orders, $table) {
            foreach ($orders as $ord) {
                // Eğer tüm kalemler iptal ise siparişi iptal; aksi takdirde (ödenmiş kalemler varsa) paid kabul et
                $ord->loadMissing('items');
                $col = $ord->items ?? collect();
                $nonCancelled = $col->filter(fn($i)=> ($i->status ?: 'pending') !== 'cancelled');
                $newStatus = $nonCancelled->isEmpty() ? 'cancelled' : 'paid';
                $ord->update(['status' => $newStatus]);
            }

            // Masa durumunu güncelle
            try { $table->updateStatusBasedOnOrders(); } catch (\Throwable $e) {}
        });

        $this->clearOrderCache($table->id);

        return response()->json(['success' => true]);
    }

    //Sipariş iptal etme
    public function data(Request $request, Table $table)
{
    $user = Auth::user();
    abort_unless($user && $user->role === 'waiter' && $table->waiter_id === $user->id, 403);

    // Sadece özet istendiyse (lighter polling)
if ($request->get('only') === 'digest' || $request->boolean('digest_only')) {
    $ordersQ = Order::query()
        ->where('table_id', $table->id)
        ->whereNotIn('status', ['paid','cancelled']);

    // Kalem sorgusunu ortak kullan
    $itemsQ = OrderItem::query()
        ->with(['product:id,name,price'])
        ->whereNotIn('status', ['paid','cancelled'])
        ->whereHas('order', fn($q)=> $q->where('table_id',$table->id)
                                       ->whereNotIn('status',['paid','cancelled']));

    $items = (clone $itemsQ)
        ->orderBy('id','asc')
        ->get(['id','order_id','product_id','quantity','price','line_total','status','created_at']);

    $count  = $items->count();
    $amount = $items->sum(fn($i)=> ($i->price ?? optional($i->product)->price ?? 0) * ($i->quantity ?? 1));
    $last1     = (clone $ordersQ)->max('updated_at');
    $last2     = OrderItem::whereHas('order', fn($q)=> $q->where('table_id',$table->id))->max('updated_at');
    $lastChange= max(array_filter([$last1, $last2]));

    return response()->json([
        'digest'      => md5($count.'|'.$amount.'|'.($lastChange ?? '')),
        'item_count'  => $count,
        'amount'      => $amount,
        'last_change' => $lastChange,
    ]);
}

    // aktif siparişler
    $orders = Order::query()
        ->select(['id','table_id','status','total_amount','customer_name','created_at','updated_at'])
        ->where('table_id', $table->id)
        ->whereNotIn('status', ['paid','cancelled'])
        ->with(['items' => function($q){
            $q->select(['id','order_id','product_id','quantity','price','line_total','status','created_at'])
              ->with(['product:id,name,price']);
        }])
        ->orderBy('id','asc')
        ->get();

    // düz liste (seçimler için)
   $flatItems = OrderItem::with(['product:id,name,price'])
    ->where('status','!=','paid')
    ->whereHas('order', fn($q)=> $q->where('table_id',$table->id)
                                   ->whereNotIn('status',['paid','cancelled']))
    ->orderBy('id','asc')
    ->get(['id','order_id','product_id','quantity','price','line_total','status','created_at']);

    return response()->json([
        'orders'     => $orders,
        'flat_items' => $flatItems,
        'totals'     => [
            'count'  => $flatItems->count(),
            'amount' => $flatItems->sum(fn($i)=> ($i->price ?? optional($i->product)->price ?? 0) * ($i->quantity ?? 1)),
        ],
    ]);
}

    // === EKLE: seçili ürün(ler)in durumunu güncelle (garson) ===
public function updateItemsStatus(Request $request)
{
    $user = Auth::user();
    abort_unless($user && $user->role === 'waiter', 403);

    $data = $request->validate([
    'item_ids'   => ['required','array','min:1'],
    'item_ids.*' => ['integer','exists:order_items,id'],
    'status'     => ['required','in:preparing,delivered,paid'],
]);

    // sadece bu garsona ait masaların sipariş kalemleri
    $items = OrderItem::with(['order.table'])
        ->whereIn('id', $data['item_ids'])
        ->get()
        ->filter(fn($it)=> optional($it->order->table)->waiter_id === $user->id);

    $updated = 0;

    DB::transaction(function () use ($items, $data, &$updated) {
        foreach ($items as $it) {
            $from = $it->status ?: 'pending';
            $to   = $data['status'];

            // izinli geçişler
           // izinli geçişler (garson sadece teslim/ödeme aşamalarını yönetir)
$allowed = [
    'pending'    => ['preparing'],
    'preparing'  => ['ready'],     // mutfakta hazırlandı olarak işleniyor
    'ready'      => ['delivered'], // garson burada devreye giriyor
    'delivered'  => ['paid'],
    'paid'       => [],
    'cancelled'  => [],
];

            if (in_array($to, $allowed[$from] ?? [], true)) {
                if ($it->update(['status' => $to])) {
                    $updated++;
                }
            }
        }

        // Üst sipariş statüsünü türet
        $orders = $items->pluck('order')->filter()->unique('id');
foreach ($orders as $order) {
    $order->loadMissing('items');

    $col          = $order->items ?? collect();
    $allCancelled = $col->count() > 0 && $col->every(fn($i) => ($i->status ?: 'pending') === 'cancelled');

    $nonCancelled = $col->filter(fn($i) => ($i->status ?: 'pending') !== 'cancelled');
    $allPaid      = $nonCancelled->isNotEmpty() && $nonCancelled->every(fn($i) => ($i->status ?: 'pending') === 'paid');
    $allDelivered = $nonCancelled->isNotEmpty() && $nonCancelled->every(fn($i) => ($i->status ?: 'pending') === 'delivered');
    $anyPreparing = $nonCancelled->contains(fn($i) => ($i->status ?: 'pending') === 'preparing');
    $anyPending   = $nonCancelled->contains(fn($i) => ($i->status ?: 'pending') === 'pending');

    $new = $allCancelled ? 'cancelled'
         : ($allPaid ? 'paid'
         : ($allDelivered ? 'delivered'
         : ($anyPreparing ? 'preparing'
         : ($anyPending ? 'pending' : 'pending'))));

    // canTransitionTo engelliyorsa 'paid' için bypass et
    if ($order->status !== $new) {
        if ($new === 'paid' || $order->canTransitionTo($new, 'waiter')) {
            $order->update(['status' => $new]);
        }
    }

    // dashboard kartı senkron olsun
    if ($order->table_id) {
        $this->clearOrderCache($order->table_id);
    }
}
    });

    // debug için hafif log
    Log::info('waiter.items.status', [
        'waiter_id' => $user->id,
        'status'    => $data['status'],
        'requested' => $data['item_ids'],
        'updated'   => $updated,
    ]);

    return response()->json(['ok' => true, 'updated' => $updated]);
}

// === Seçili kalem(ler)i iptal et ===
public function cancelItems(Request $request)
{
    $user = Auth::user();
    abort_unless($user && $user->role === 'waiter', 403);

    $data = $request->validate([
        'item_ids'   => ['required','array','min:1'],
        'item_ids.*' => ['integer','exists:order_items,id'],
        'reason'     => ['nullable','string','max:250'],
    ]);

    // Sadece bu garsonun masalarındaki kalemler
    $items = OrderItem::with('order.table')
        ->whereIn('id', $data['item_ids'])
        ->get()
        ->filter(fn($it) => optional($it->order->table)->waiter_id === $user->id);

    if ($items->isEmpty()) {
        return response()->json(['ok' => false, 'message' => 'Seçili kalem bulunamadı.'], 404);
    }

    DB::transaction(function () use ($items, $data) {
        // 1) Kalemleri iptal et ("paid" ve zaten "cancelled" olanlar hariç)
        foreach ($items as $it) {
            $st = (string)($it->status ?: 'pending');
            if (!in_array($st, ['paid','cancelled'], true)) {
                $it->status = 'cancelled';
                if (Schema::hasColumn('order_items','cancel_reason')) {
                    $it->cancel_reason = (string)($data['reason'] ?? '');
                }
                $it->save();
            }
        }

        // 2) İlgili siparişlerin statusünü türet
        $orders = $items->pluck('order')->filter()->unique('id');

        foreach ($orders as $order) {
            $order->loadMissing('items');
            $col = $order->items ?? collect();

            $allCancelled = $col->count() > 0 && $col->every(fn($i)=>($i->status ?: 'pending') === 'cancelled');
            $nonCancelled = $col->filter(fn($i)=>($i->status ?: 'pending') !== 'cancelled');

            $new = $allCancelled ? 'cancelled'
                 : ($nonCancelled->contains(fn($i)=>($i->status ?: 'pending') === 'preparing') ? 'preparing'
                 : ($nonCancelled->contains(fn($i)=>($i->status ?: 'pending') === 'pending') ? 'pending'
                 : ($nonCancelled->contains(fn($i)=>($i->status ?: 'pending') === 'delivered') ? 'delivered'
                 : $order->status)));

            if ($order->status !== $new) {
                // enum/CHECK kalktığı için doğrudan yazabiliriz
                $order->update(['status' => $new]);
            }

            // masa durumu senkron
            $order->table?->updateStatusBasedOnOrders();
        }
    });

    return response()->json(['ok' => true]);
}

    // Sipariş durumunu güncelle
    public function updateOrderStatus(Request $request, Order $order)
{
    $user = Auth::user();
    if (!$user || $user->role !== 'waiter') {
        return response()->json(['success' => false, 'message' => 'Yetkisiz erişim.'], 403);
    }

    if ($order->table && $order->table->waiter_id !== $user->id) {
        return response()->json(['success' => false, 'message' => 'Bu siparişe erişim yetkiniz yok.'], 403);
    }

    Log::info('WaiterController updateOrderStatus request:', [
        'all_data' => $request->all(),
        'order_current_status' => $order->status
    ]);

    $to = $request->input('status') ?? $request->input('to_status');
if (!$to) {
    return response()->json(['success' => false, 'message' => 'Status parametresi bulunamadı.'], 422);
}

if (!in_array($to, ['pending','preparing','delivered','paid','cancelled','refunded'])) {
    return response()->json(['success' => false, 'message' => 'Geçersiz status: '.$to], 422);
}

$from  = (string) $order->status;
$actor = 'waiter';

// Normal kural kontrolü
$can = $order->canTransitionTo($to, $actor);

// ÖZEL İZİN: Garson, tüm **iptal-dışı** kalemler "delivered" ise "paid" yapabilsin
if (!$can && $to === 'paid') {
    $order->loadMissing('items');
    $itemsCol     = $order->items ?? collect();
    $nonCancelled = $itemsCol->filter(fn($i) => ($i->status ?: 'pending') !== 'cancelled');
    $allPaid = $nonCancelled->isNotEmpty() && $nonCancelled->every(fn($i) => ($i->status ?: 'pending') === 'paid');

if ($allPaid) {
    $can = true; // tüm kalemler paid ise sipariş paid olabilir
}
}

if (!$can) {
    return response()->json([
        'success' => false,
        'message' => "Geçersiz geçiş: {$from} -> {$to}",
    ], 422);
}

    try {
        DB::transaction(function () use ($order, $from, $to, $user) {
            $order->update(['status' => $to]);

            if ($order->table) {
                $order->table->updateStatusBasedOnOrders();
            }

            // Log modeli yoksa uygulamayı kırma
            try {
                if (class_exists(\App\Models\OrderStatusLog::class)) {
                    \App\Models\OrderStatusLog::create([
                        'order_id'    => $order->id,
                        'from_status' => $from,
                        'to_status'   => $to,
                        'changed_by'  => $user?->id,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('OrderStatusLog create failed: '.$e->getMessage());
            }

            $this->clearOrderCache($order->table_id);
        });
    } catch (\Exception $e) {
        Log::error('WaiterController updateOrderStatus error:', ['err' => $e->getMessage()]);
        return response()->json(['success' => false, 'message' => 'Hata: '.$e->getMessage()], 500);
    }

    return response()->json(['success' => true, 'new_status' => $to]);
}

    /**
     * Cache temizleme metodları
     */
    protected function clearOrderCache(int $tableId): void
{
    try {
        $userId = Auth::id();

        // Masaya özel
        Cache::forget("waiter_table_{$userId}_{$tableId}");

        // Dashboard tarafı (senin kullandığın olası anahtarlar)
        Cache::forget("waiter_dashboard_{$userId}");
        Cache::forget("waiter_tables_{$userId}");
        Cache::forget("waiter_calls_{$userId}_page_1");

        Log::info('Cache temizlendi', [
            'user_id'  => $userId,
            'table_id' => $tableId,
        ]);
    } catch (\Throwable $e) {
        Log::warning('Cache temizleme hatası: '.$e->getMessage());
        // İstersen burada Cache::flush() atma; ağırdır.
    }
}

    // Garson çağrıları listesi
    // Garson çağrıları listesi — CACHE KALDIRILDI
public function calls()
{
    $user = Auth::user();

    $calls = WaiterCall::query()
        ->select(['id','table_id','status','message','created_at','responded_at','completed_at','responded_by'])
        ->with(['table:id,name'])
        ->whereHas('table', function ($q) use ($user) {
            $q->where('waiter_id', $user->id);
        })
        ->orderBy('created_at', 'desc')
        ->paginate(20);

    // sayfa ilk yüklenişi için hafif özet (poller kullanacak)
    $base     = WaiterCall::whereHas('table', fn($q) => $q->where('waiter_id', $user->id));
    $newCount = (clone $base)->where('status','new')->count();
    $latest   = (clone $base)->max('updated_at');
    $digest   = md5($newCount.'|'.(int)optional($latest)->timestamp);

    return view('waiter.calls', compact('calls','digest','newCount'));
}

// Hızlı kontrol: çağrılarda değişiklik var mı?
public function callsDigest()
{
    $user = Auth::user();
    abort_unless($user && $user->role === 'waiter', 403);

    $base     = WaiterCall::whereHas('table', fn($q) => $q->where('waiter_id', $user->id));
    $newCount = (clone $base)->where('status','new')->count();
    $total    = (clone $base)->count();
    $latest   = (clone $base)->max('updated_at');

    return response()->json([
        'ok'        => true,
        'count_new' => $newCount,
        'total'     => $total,
        'digest'    => md5($newCount.'|'.$total.'|'.(int)optional($latest)->timestamp),
    ]);
}

    // Garson çağrısını yanıtla
    public function respondToCall(Request $request, WaiterCall $call)
    {
        // Debug için request içeriğini logla
        Log::info('WaiterController respondToCall request:', [
            'all_data' => $request->all(),
            'call_id' => $call->id,
            'call_status' => $call->status,
            'method' => $request->method(),
            'headers' => $request->headers->all()
        ]);

        $action = $request->input('action');

        if (!$action) {
            return response()->json([
                'success' => false,
                'message' => 'Action parametresi bulunamadı.',
                'debug' => $request->all()
            ], 422);
        }

        if (!in_array($action, ['respond', 'complete'])) {
            return response()->json([
                'success' => false,
                'message' => 'Geçersiz action değeri: ' . $action
            ], 422);
        }

        if ($action === 'respond') {
            $call->update([
                'status' => 'responded',
                'responded_at' => now(),
                'responded_by' => Auth::id()
            ]);
            $message = 'Çağrıya yanıt verildi.';
        } else {
            $call->update([
                'status' => 'completed',
                'completed_at' => now(),
                'responded_by' => Auth::id()
            ]);
            $message = 'Çağrı tamamlandı.';
        }

        // Cache temizle
        $this->clearOrderCache($call->table_id ?? 0);

        // === EK: hızlı istatistikleri hazırla ===
        $stats = [
            'new' => WaiterCall::where('status', 'new')->count(),
            'responded' => WaiterCall::where('status', 'responded')->count(),
            'completed' => WaiterCall::where('status', 'completed')->count(),
            'total' => WaiterCall::count(),
        ];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'call' => [
                    'id' => $call->id,
                    'status' => $call->status,
                    'responded_at' => optional($call->responded_at)->format('H:i'),
                    'completed_at' => optional($call->completed_at)->format('H:i'),
                    'table_name' => $call->table?->name,
                ],
                'stats' => $stats, // <=== EKLEDİK
            ]);
        }

        return back()->with('success', $message);
    }

    // Garson çağrısını sil
    public function deleteCall(WaiterCall $call)
    {
        // Debug için log
        Log::info('WaiterController deleteCall:', [
            'call_id' => $call->id,
            'call_status' => $call->status,
            'table_id' => $call->table_id,
            'method' => request()->method(),
            'is_ajax' => request()->ajax(),
            'expects_json' => request()->expectsJson()
        ]);

        $call->delete();

        // Cache temizle
        $this->clearOrderCache($call->table_id ?? 0);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Çağrı silindi.'
            ]);
        }

        return back()->with('success', 'Çağrı silindi.');
    }

}
