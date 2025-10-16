<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;
use App\Models\Table;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\DailyReport;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\DailyReportExport;



class CashierController extends Controller
{
    /**
     * Kasa: Ödeme ekleme
     */
    public function addPayment(Request $request, $tableId)
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'method' => ['required', 'in:cash,card,meal,qr'],
            'ref_no' => ['nullable', 'string', 'max:190'],
            'selected_items' => ['sometimes', 'array'],
            'selected_items.*' => ['numeric'],
        ]);

        $table = Table::findOrFail($tableId);

        // Kapalı/ödenmiş olmayan tüm siparişler
        $orders = Order::where('table_id', $table->id)
            ->whereNotIn('status', ['closed', 'paid'])
            ->where(function ($q) {
                $q->whereNull('payment_status')
                    ->orWhere('payment_status', '!=', 'paid');
            })
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            // Tüm siparişler yok/kapalı: talep edilen ödeme yine de kayıt altına alınsın (masa düzeyi ödeme)
            if ($request->input('amount') > 0) {
                $reason = trim((string) $request->input('extra_reason', ''));
                Payment::create([
                    'order_id' => null,
                    'table_id' => $table->id,
                    'amount' => (float) $request->input('amount'),
                    'method' => (string) $request->input('method'),
                    'status' => 'completed',
                    'is_tip' => false,
                    'ref_no' => $reason !== '' ? $reason : (string) $request->input('ref_no', ''),
                ]);
                return redirect()->route('cashier.table', $table->id)
                    ->with('success', 'Ödeme eklendi.');
            }
            return redirect()->route('cashier.table', $table->id)
                ->with('info', 'Bu masada ödenecek açık sipariş bulunmuyor.');
        }


        $amount = (float) $request->input('amount');
        $method = (string) $request->input('method');
        $refNo = (string) $request->input('ref_no', '');
        $selectedItems = collect($request->input('selected_items', []))->filter()->map(fn($v) => (int) $v);
        // amount > 0 olmalı
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Lütfen geçerli bir tutar girin.');
        }

        DB::transaction(function () use ($orders, $table, &$amount, $method, $refNo, $selectedItems) {

            // Eğer tüm siparişlerin toplam kalan tutarı 0 ise (veya negatif değilse), yine de ödeme kaydı oluştur (masa düzeyi)
            $totalRemainingAll = 0.0;
            foreach ($orders as $__o) {
                $totalRemainingAll += $this->getOrderRemaining($__o);
            }
            if ($totalRemainingAll <= 0.00001) {
                Payment::create([
                    'order_id' => null,
                    'table_id' => $table->id,
                    'amount' => $amount,
                    'method' => $method,
                    'status' => 'completed',
                    'is_tip' => false,
                    'ref_no' => (string) (request()->input('extra_reason', '') ?: $refNo),
                ]);
                // Sipariş durumları zaten ödenik
                return; // erken çık
            }

            // Ödeme alokasyonu: seçili item'lar varsa sadece onlara
            $attemptItemLevel = $selectedItems->isNotEmpty();
            if ($attemptItemLevel) {
                // Tüm seçili item'ları yükle ve kalanlarını hesapla
                $items = \App\Models\OrderItem::with('order')
                    ->whereIn('id', $selectedItems->all())
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
                    })
                    ->get();

                // Session bazlı kalem indirimlerini hesaba kat
                $stack = session()->get($this->discountSessionKey($table->id), []);
                $perItemDisc = [];
                foreach ($stack as $entry) {
                    foreach ((array) ($entry['items'] ?? []) as $iid => $disc) {
                        if (!isset($perItemDisc[$iid]))
                            $perItemDisc[$iid] = 0.0;
                        $perItemDisc[$iid] += (float) $disc;
                    }
                }

                $itemsWithRemaining = $items->map(function ($it) use ($perItemDisc) {
                    $qty = (int) ($it->quantity ?? 1);
                    $line = (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
                    $disc = (float) ($perItemDisc[$it->id] ?? 0.0);
                    $effective = max(0.0, $line - min($line, $disc));
                    $paid = (float) ($it->paid_amount ?? 0);
                    $rem = max(0.0, $effective - $paid);
                    return [
                        'model' => $it,
                        'remaining' => $rem,
                        'order_id' => $it->order_id,
                        'effective' => $effective,
                    ];
                })->filter(fn($x) => $x['remaining'] > 0);

                $totalRemainingOnSelection = (float) $itemsWithRemaining->sum('remaining');
                if ($totalRemainingOnSelection > 0) {
                    $left = $amount;
                    // Oransal dağıtım
                    $allocByOrder = [];
                    $lastAllocIdx = null;
                    foreach ($itemsWithRemaining as $idx => $entry) {
                        $it = $entry['model'];
                        $itRemaining = (float) $entry['remaining'];
                        if ($left <= 0)
                            break;
                        $share = ($itRemaining / $totalRemainingOnSelection) * $amount;
                        // Son turda kalan tüm left'i ver, üst sınır olarak remaining_line
                        $payItem = min($itRemaining, round($share, 2));
                        if ($payItem > $left) {
                            $payItem = $left;
                        }
                        if ($payItem <= 0)
                            continue;

                        // Item paid_amount güncelle
                        $it->paid_amount = (float) ($it->paid_amount ?? 0) + $payItem;
                        $it->save();

                        // Order bazında biriktir
                        $oid = $entry['order_id'];
                        if (!isset($allocByOrder[$oid]))
                            $allocByOrder[$oid] = 0.0;
                        $allocByOrder[$oid] += $payItem;
                        $left = round($left - $payItem, 2);
                        $lastAllocIdx = $idx;
                    }

                    // Rounding kalıntısı kaldıysa, tek bir kaleme ekle (tercihen en çok kalanlı veya son tahsis edilen)
                    if ($left > 0.00001) {
                        // En çok kalanlı kalemi bul
                        $target = null;
                        $targetIdx = null;
                        foreach ($itemsWithRemaining as $idx => $entry) {
                            if (!$target || $entry['remaining'] > $target['remaining']) {
                                $target = $entry;
                                $targetIdx = $idx;
                            }
                        }
                        if ($lastAllocIdx !== null) {
                            $targetIdx = $lastAllocIdx;
                            $target = $itemsWithRemaining[$lastAllocIdx];
                        }
                        if ($target) {
                            $it = $target['model'];
                            // Kalemin güncel kalanını (indirimli) hesapla
                            $qty = (int) ($it->quantity ?? 1);
                            $line = (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
                            // Hedef için aynı indirim yaklaşımı: itemsWithRemaining'deki 'effective' değeri mevcutsa onu kullan
                            $effective = isset($target['effective']) ? (float) $target['effective'] : $line;
                            $paidNow = (float) ($it->paid_amount ?? 0);
                            $remainNow = max(0.0, $effective - $paidNow);
                            if ($remainNow > 0) {
                                $extra = min($left, $remainNow);
                                if ($extra > 0.00001) {
                                    $it->paid_amount = $paidNow + $extra;
                                    $it->save();
                                    $oid = $target['order_id'];
                                    if (!isset($allocByOrder[$oid]))
                                        $allocByOrder[$oid] = 0.0;
                                    $allocByOrder[$oid] += $extra;
                                    $left = round($left - $extra, 2);
                                }
                            }
                        }
                    }

                    // Sipariş başına Payment kaydı oluştur
                    foreach ($allocByOrder as $orderId => $payAmt) {
                        if ($payAmt <= 0)
                            continue;
                        Payment::create([
                            'order_id' => $orderId,
                            'table_id' => $table->id,
                            'amount' => $payAmt,
                            'method' => $method,
                            'status' => 'completed',
                            'is_tip' => false,
                            'ref_no' => $refNo,
                        ]);

                        // Sipariş durumu türetme
                        $order = $orders->firstWhere('id', $orderId) ?? Order::find($orderId);
                        $newRemaining = $this->getOrderRemaining($order);
                        if ($newRemaining <= 0.00001) {
                            $order->payment_status = 'paid';
                            $order->status = 'paid';
                            // Raporlar için kapanış zamanı işaretle
                            if (empty($order->completed_at)) {
                                $order->completed_at = now();
                            }
                        } else {
                            $order->payment_status = 'unpaid';
                            // Açık siparişte kapanış zamanı olmamalı
                            $order->completed_at = null;
                        }
                        $order->save();
                    }

                    return; // seçili kalemler işlendiyse çık
                }
            }

            // AUTO ITEM-LEVEL: seçili yoksa veya seçili kalan yoksa -> tüm uygun kalemlere item-level dağıtım dene
            // Not: Bu, "Kalanı Öde" kullanımında kullanıcı seçim yapmadan tüm kalanları kapatır.
            $allItems = \App\Models\OrderItem::with('order')
                ->whereIn('order_id', $orders->pluck('id')->all())
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
                })
                ->get();
            if ($allItems->isNotEmpty()) {
                $stack = session()->get($this->discountSessionKey($table->id), []);
                $perItemDisc = [];
                foreach ($stack as $entry) {
                    foreach ((array) ($entry['items'] ?? []) as $iid => $disc) {
                        if (!isset($perItemDisc[$iid]))
                            $perItemDisc[$iid] = 0.0;
                        $perItemDisc[$iid] += (float) $disc;
                    }
                }

                $pool = $allItems->map(function ($it) use ($perItemDisc) {
                    $qty = (int) ($it->quantity ?? 1);
                    $line = (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
                    $disc = (float) ($perItemDisc[$it->id] ?? 0.0);
                    $effective = max(0.0, $line - min($line, $disc));
                    $paid = (float) ($it->paid_amount ?? 0);
                    $rem = max(0.0, $effective - $paid);
                    return ['model' => $it, 'remaining' => $rem, 'order_id' => $it->order_id, 'effective' => $effective];
                })->filter(fn($x) => $x['remaining'] > 0)->values();

                $totalRem = (float) $pool->sum('remaining');
                if ($totalRem > 0) {
                    $left = $amount;
                    $allocByOrder = [];
                    $lastIdx = null;
                    foreach ($pool as $idx => $entry) {
                        if ($left <= 0)
                            break;
                        $share = ($entry['remaining'] / $totalRem) * $amount;
                        $payItem = min($entry['remaining'], round($share, 2));
                        if ($payItem > $left)
                            $payItem = $left;
                        if ($payItem <= 0)
                            continue;

                        $it = $entry['model'];
                        $it->paid_amount = (float) ($it->paid_amount ?? 0) + $payItem;
                        $it->save();
                        $oid = $entry['order_id'];
                        if (!isset($allocByOrder[$oid]))
                            $allocByOrder[$oid] = 0.0;
                        $allocByOrder[$oid] += $payItem;
                        $left = round($left - $payItem, 2);
                        $lastIdx = $idx;
                    }

                    if ($left > 0.00001 && $pool->isNotEmpty()) {
                        $target = $pool[$lastIdx] ?? $pool->sortByDesc('remaining')->first();
                        if ($target) {
                            $it = $target['model'];
                            $paidNow = (float) ($it->paid_amount ?? 0);
                            $remainNow = max(0.0, (float) $target['effective'] - $paidNow);
                            if ($remainNow > 0) {
                                $extra = min($left, $remainNow);
                                if ($extra > 0.00001) {
                                    $it->paid_amount = $paidNow + $extra;
                                    $it->save();
                                    $oid = $target['order_id'];
                                    if (!isset($allocByOrder[$oid]))
                                        $allocByOrder[$oid] = 0.0;
                                    $allocByOrder[$oid] += $extra;
                                    $left = round($left - $extra, 2);
                                }
                            }
                        }
                    }

                    foreach ($allocByOrder as $orderId => $payAmt) {
                        if ($payAmt <= 0)
                            continue;
                        Payment::create([
                            'order_id' => $orderId,
                            'table_id' => $table->id,
                            'amount' => $payAmt,
                            'method' => $method,
                            'status' => 'completed',
                            'is_tip' => false,
                            'ref_no' => $refNo,
                        ]);

                        $order = $orders->firstWhere('id', $orderId) ?? Order::find($orderId);
                        $newRemaining = $this->getOrderRemaining($order);
                        if ($newRemaining <= 0.00001) {
                            $order->payment_status = 'paid';
                            $order->status = 'paid';
                        } else {
                            $order->payment_status = 'unpaid';
                        }
                        $order->save();
                    }

                    return; // item-level auto dağıtım tamamlandı
                }
            }

            // FALLBACK: sipariş bazlı ödeme akışı
            foreach ($orders as $order) {
                if ($amount <= 0.0)
                    break;

                $remaining = $this->getOrderRemaining($order);
                if ($remaining <= 0.0)
                    continue;

                $pay = min($remaining, $amount);

                Payment::create([
                    'order_id' => $order->id,
                    'table_id' => $table->id,
                    'amount' => $pay,
                    'method' => $method,
                    'status' => 'completed',
                    'is_tip' => false,
                    'ref_no' => $refNo,
                ]);

                // Ödeme sonrası sipariş durumu
                $newRemaining = $this->getOrderRemaining($order);
                if ($newRemaining <= 0.00001) {
                    $order->payment_status = 'paid';
                    $order->status = 'paid';
                    if (empty($order->completed_at)) {
                        $order->completed_at = now();
                    }
                } else {
                    $order->payment_status = 'unpaid';
                    $order->completed_at = null;
                }
                $order->save();

                $amount -= $pay;
            }
        });

        return redirect()->route('cashier.table', $table->id)
            ->with('success', 'Ödeme eklendi.');
    }

    /**
     * Kasiyer: Gün sonu detay raporu
     */
    public function dayReport(Request $request)
    {
        $report = $this->getDailyReportData();

        // Export işlemleri
        if ($request->has('export')) {
            return $this->exportReport($request->export, $report);
        }

        return view('cashier.reports.day', compact('report'));
    }

    /**
     * Günlük rapor verilerini hazırla
     */
    private function getDailyReportData()
    {
        $today = Carbon::today();
        $userId = Auth::id();

        // Toplam satış tutarı (bugün tahsil edilen ödemeler) — non-tip completed payments today
        $totalSales = Payment::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->where(function($q){ $q->whereNull('is_tip')->orWhere('is_tip', false); })
            ->sum('amount');

        // Ödeme türlerine göre dağılım (bugün alınan ödemeler)
        $paymentsByMethod = Payment::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->pluck('total', 'method')
            ->toArray();

        // Kasadaki nakit (bugün yapılan nakit ödemeler)
        $cashTotal = $paymentsByMethod['cash'] ?? 0;
        $cashIn = $cashTotal;
        $cashOut = 0; // İleride cash_transactions tablosundan çekilebilir

        // Gün boyunca satılan tüm ürünler (iptal olmayan kalemler), net gelir: (qty*price - item_discount)
        $productStats = OrderItem::whereDate('order_items.created_at', $today)
            ->where(function($q){
                $q->whereNull('order_items.status')->orWhere('order_items.status', '!=', 'cancelled');
            })
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->select(
                'product_id',
                DB::raw('products.name as name'),
                DB::raw('SUM(order_items.quantity) as qty'),
                DB::raw('SUM( (order_items.quantity * order_items.price) - COALESCE(order_items.discount_amount,0) ) as revenue')
            )
            ->groupBy('product_id', 'products.name')
            ->orderByDesc('qty')
            ->get()
            ->toArray();

        // Açık siparişler
        $openOrders = Order::whereIn('status', ['pending', 'preparing', 'ready'])
            ->with(['payments', 'table'])
            ->get()
            ->map(function ($order) {
                $paid = (float) $order->payments->sum('amount');
                // total_amount sütunu varsa onu kullan, yoksa fallback 'total'
                $total = (float) (data_get($order, 'total_amount', data_get($order, 'total', 0)));
                $remaining = max(0.0, $total - $paid);

                return [
                    'id' => $order->id,
                    'table_name' => optional($order->table)->name,
                    'customer_name' => (string) data_get($order, 'customer_name', ''),
                    'total_amount' => $total,
                    'status' => (string) $order->status,
                ];
            })
            ->toArray();

        // İndirimler (sipariş bazlı)
        $orderDiscounts = Order::whereDate('completed_at', $today)
            ->whereIn('status', ['completed', 'paid'])
            ->sum('discount_amount');

        // Ürün bazlı indirimler (eğer OrderItem'da discount alanı varsa)
        $itemDiscounts = OrderItem::whereHas('order', function ($query) use ($today) {
            $query->whereDate('completed_at', $today)
                ->whereIn('status', ['completed', 'paid']);
        })
            ->sum('discount_amount');

        // Açık masa sayısı (dolu masalar)
        $openTablesCount = Table::where('status', 'occupied')->count();

        // Gün boyu verilen toplam sipariş adedi
        $totalOrdersToday = Order::whereDate('created_at', $today)->count();

        // Geçmiş (kapalı) siparişler: bugün oluşturulmuş, açık durumlar hariç
        $pastOrders = Order::whereDate('created_at', $today)
            ->whereNotIn('status', ['pending', 'preparing', 'ready'])
            ->with(['table.waiter', 'items.product', 'payments'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) use ($today) {
                $tableName = optional($order->table)->name;
                $tableId = (int) data_get($order, 'table_id');
                $waiterName = optional(optional($order->table)->waiter)->name;
                $customerName = (string) data_get($order, 'customer_name', '');
                $status = (string) $order->status;
                $total = (float) (data_get($order, 'total_amount', data_get($order, 'total', 0)));
                $orderDiscount = (float) data_get($order, 'discount_amount', 0);

                // Session stack for item-level discounts (multiple entries)
                $stack = [];
                try {
                    if ($tableId) {
                        $stack = session()->get($this->discountSessionKey($tableId), []);
                    }
                } catch (\Throwable $e) { $stack = []; }

                $items = $order->items->map(function ($it) use ($stack, $order) {
                    $price = (float) data_get($it, 'price', 0);
                    $qty = (int) data_get($it, 'quantity', 0);
                    $disc = (float) data_get($it, 'discount_amount', 0);
                    $preTotal = ($price * $qty);
                    $lineTotal = $preTotal - $disc;

                    // Build discount breakdown: DB discount + session entries (if any)
                    $discounts = [];
                    if ($disc > 0) {
                        $discounts[] = [
                            'amount' => $disc,
                            'reason' => null,
                            'source' => 'db',
                        ];
                    }
                    if (!empty($stack) && is_array($stack)) {
                        foreach ($stack as $entry) {
                            $itemsMap = (array) ($entry['items'] ?? []);
                            if (isset($itemsMap[$it->id])) {
                                $discounts[] = [
                                    'amount' => (float) $itemsMap[$it->id],
                                    'reason' => $entry['reason'] ?? null,
                                    'source' => 'session',
                                ];
                            }
                        }
                    }
                    // Kalem durumunu sipariş durumuna göre normalize et
                    $ist = strtolower((string) data_get($it, 'status', ''));
                    $orderSt = strtolower((string) ($order->status ?? ''));
                    if ($orderSt === 'paid' && !in_array($ist, ['cancelled','refunded'], true)) {
                        $ist = 'paid';
                    } elseif ($ist === '' && $orderSt === 'delivered') {
                        $ist = 'delivered';
                    }

                    return [
                        'product_name' => (string) optional($it->product)->name,
                        'quantity' => $qty,
                        'price' => $price,
                        'discount_amount' => $disc,
                        'status' => (string) $ist,
                        'pre_total' => $preTotal,
                        'line_total' => $lineTotal,
                        'discounts' => $discounts,
                    ];
                })->values()->all();

                $payments = $order->payments->map(function ($p) {
                    return [
                        'amount' => (float) data_get($p, 'amount', 0),
                        'method' => (string) data_get($p, 'method', 'cash'),
                        'status' => (string) data_get($p, 'status', ''),
                        'is_tip' => (bool) data_get($p, 'is_tip', false),
                        'ref_no' => (string) data_get($p, 'ref_no', ''),
                        'created_at' => optional($p->created_at)->toDateTimeString(),
                    ];
                })->values()->all();

                $tipsTotal = collect($payments)->where('is_tip', true)->sum('amount');
                $paidTotal = collect($payments)->sum('amount');

                // Ek ödemeler: tanınan yöntemlerin dışındakiler ve bahşiş olmayanlar
                $knownMethods = ['cash','card','meal','qr'];
                $extraPayments = collect($payments)
                    ->filter(function($pp) use ($knownMethods){
                        return !in_array(strtolower((string) ($pp['method'] ?? '')), $knownMethods, true)
                               && empty($pp['is_tip']);
                    })
                    ->values()
                    ->all();

                // İptal edilen ürünler
                $cancelledItems = collect($items)->filter(fn($it) => ($it['status'] ?? '') === 'cancelled')->values()->all();

                // Masa seviyesinde (order_id null) ek ödemeler: bugüne ait
                $tableExtras = [];
                if ($tableId) {
                    $tableExtras = Payment::where('table_id', $tableId)
                        ->whereNull('order_id')
                        ->whereDate('created_at', $today)
                        ->orderBy('created_at', 'asc')
                        ->get(['amount','ref_no','method','created_at'])
                        ->map(function($p){
                            return [
                                'amount' => (float) $p->amount,
                                'ref_no' => (string) ($p->ref_no ?? ''),
                                'method' => (string) ($p->method ?? ''),
                                'created_at' => optional($p->created_at)->toDateTimeString(),
                            ];
                        })->values()->all();
                }

                return [
                    'id' => $order->id,
                    'created_at' => optional($order->created_at)->toDateTimeString(),
                    'table_name' => $tableName,
                    'customer_name' => $customerName,
                    'waiter_name' => $waiterName,
                    'status' => $status,
                    'total_amount' => $total,
                    'order_discount' => $orderDiscount,
                    'items' => $items,
                    'payments' => $payments,
                    'tips_total' => (float) $tipsTotal,
                    'paid_total' => (float) $paidTotal,
                    'is_cancelled' => $status === 'cancelled',
                    'extra_payments' => $extraPayments,
                    'extra_payments_count' => count($extraPayments),
                    'cancelled_items' => $cancelledItems,
                    'cancelled_items_count' => count($cancelledItems),
                    'table_extra_payments' => $tableExtras,
                    'table_extra_payments_count' => count($tableExtras),
                ];
            })
            ->toArray();

        return [
            'total_sales' => $totalSales,
            'by_method' => $paymentsByMethod,
            'cash_total' => $cashTotal,
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'product_stats' => $productStats,
            'open_orders' => $openOrders,
            'order_discounts' => $orderDiscounts,
            'item_discounts' => $itemDiscounts,
            'open_tables_count' => $openTablesCount,
            'total_orders_today' => $totalOrdersToday,
            'past_orders' => $pastOrders,
        ];
    }

    /**
     * Raporu dışa aktar (CSV, PDF, Excel)
     */
    private function exportReport($format, $report)
    {
        $filename = 'gun-sonu-raporu-' . date('Y-m-d');

        switch ($format) {
            case 'csv':
                return $this->exportCSV($filename, $report);

            case 'pdf':
                return $this->exportPDF($filename, $report);

            case 'excel':
                return $this->exportExcel($filename, $report);

            default:
                return redirect()->back()->with('error', 'Geçersiz export formatı');
        }
    }

    /**
     * CSV Export
     */
    private function exportCSV($filename, $report)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function () use ($report) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM ekle (Excel için)
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Başlıklar
            fputcsv($file, ['GÜN SONU RAPORU - ' . date('d.m.Y')]);
            fputcsv($file, []);

            // Toplam Satış
            fputcsv($file, ['TOPLAM SATIŞ']);
            fputcsv($file, ['Toplam Tutarı', number_format($report['total_sales'], 2, ',', '.') . ' ₺']);
            fputcsv($file, []);

            // Ödeme Türleri
            fputcsv($file, ['ÖDEME TÜRLERİ']);
            fputcsv($file, ['Ödeme Türü', 'Tutar']);
            foreach ($report['by_method'] as $method => $amount) {
                fputcsv($file, [ucfirst($method), number_format($amount, 2, ',', '.') . ' ₺']);
            }
            fputcsv($file, []);

            // Kasadaki Nakit
            fputcsv($file, ['KASA DURUMU']);
            fputcsv($file, ['Nakit Toplam', number_format($report['cash_total'], 2, ',', '.') . ' ₺']);
            fputcsv($file, []);

            // En Çok Satanlar
            fputcsv($file, ['EN ÇOK SATAN ÜRÜNLER']);
            fputcsv($file, ['Ürün Adı', 'Adet', 'Gelir']);
            foreach ($report['product_stats'] as $product) {
                fputcsv($file, [
                    $product['name'],
                    $product['qty'],
                    number_format($product['revenue'], 2, ',', '.') . ' ₺'
                ]);
            }
            fputcsv($file, []);

            // Açık Siparişler
            fputcsv($file, ['AÇIK SİPARİŞLER']);
            fputcsv($file, ['Sipariş No', 'Durum', 'Toplam', 'Ödenen', 'Kalan']);
            foreach ($report['open_orders'] as $order) {
                fputcsv($file, [
                    '#' . $order['id'],
                    $order['status'],
                    number_format($order['total'], 2, ',', '.') . ' ₺',
                    number_format($order['paid'], 2, ',', '.') . ' ₺',
                    number_format($order['remaining'], 2, ',', '.') . ' ₺'
                ]);
            }
            fputcsv($file, []);

            // İndirimler
            fputcsv($file, ['İNDİRİMLER']);
            fputcsv($file, ['Sipariş İndirimleri', number_format($report['order_discounts'], 2, ',', '.') . ' ₺']);
            fputcsv($file, ['Ürün İndirimleri', number_format($report['item_discounts'], 2, ',', '.') . ' ₺']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * PDF Export (Laravel DomPDF kullanarak)
     */
    private function exportPDF($filename, $report)
    {
        // PDF kütüphanesi kurulu değilse basit HTML response döndür
        // composer require barryvdh/laravel-dompdf gerekli

        $pdf = app('dompdf.wrapper');
        $pdf->loadView('cashier.reports.pdf', compact('report'));

        return $pdf->download($filename . '.pdf');
    }

    /**
     * Excel Export (Laravel Excel kullanarak)
     */
    private function exportExcel($filename, $report)
    {
        // Excel kütüphanesi kurulu değilse CSV kullan
        // composer require maatwebsite/excel gerekli

        return Excel::download(new DailyReportExport($report), $filename . '.xlsx');
    }

    /**
     * Günü kapat - Verileri admin paneline kaydet ve kasiyer panelini sıfırla
     */
    public function endDay(Request $request)
    {
        DB::beginTransaction();

        try {
            $report = $this->getDailyReportData();
            $user = Auth::user();

            // Admin paneli için günlük raporu kaydet
            $dailyReport = DailyReport::create([
                'date' => Carbon::today(),
                'cashier_id' => $user->id,
                'cashier_name' => $user->name,
                'total_sales' => $report['total_sales'],
                'cash_total' => $report['cash_total'],
                'payment_methods' => json_encode($report['by_method']),
                'product_stats' => json_encode($report['product_stats']),
                'open_orders_count' => count($report['open_orders']),
                'total_discounts' => $report['order_discounts'] + $report['item_discounts'],
                'report_data' => json_encode($report), // Tam raporu sakla
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            // Kasiyer panelindeki günlük verileri temizle
            // Not: Siparişler silinmez, sadece "archived" olarak işaretlenir veya
            // completed_at tarihi önceki güne ait olanlar admin paneline taşınır

            // Opsiyonel: Tamamlanan siparişleri arşivle
            Order::whereDate('completed_at', Carbon::today())
                ->where('status', 'completed')
                ->update(['is_archived' => true]);

            DB::commit();

            return redirect()
                ->route('cashier.dashboard')
                ->with('success', 'Gün başarıyla kapatıldı. Rapor admin paneline kaydedildi.');

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()
                ->back()
                ->with('error', 'Gün kapatılırken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Önceki günlerin raporlarını görüntüle (sadece kendi raporları)
     */
    public function previousReports()
    {
        $reports = DailyReport::where('cashier_id', Auth::id())
            ->orderByDesc('date')
            ->paginate(10);

        return view('cashier.reports.history', compact('reports'));
    }

    /**
     * Belirli bir tarihin raporunu görüntüle
     */
    public function showReport($id)
    {
        $dailyReport = DailyReport::where('id', $id)
            ->where('cashier_id', Auth::id())
            ->firstOrFail();

        $report = json_decode($dailyReport->report_data, true);

        return view('cashier.reports.show', compact('dailyReport', 'report'));
    }

    /**
     * Gerçek zamanlı satış istatistikleri (AJAX için)
     */
    public function realtimeStats()
    {
        $report = $this->getDailyReportData();

        return response()->json([
            'success' => true,
            'data' => [
                'total_sales' => number_format($report['total_sales'], 2, ',', '.'),
                'cash_total' => number_format($report['cash_total'], 2, ',', '.'),
                'open_orders_count' => count($report['open_orders']),
                'top_product' => $report['product_stats'][0] ?? null,
            ]
        ]);
    }

    /**
     * Kasa: Ödemeyi geri al (void)
     */
    public function voidPayment(Request $request, $paymentId)
    {
        $payment = Payment::findOrFail($paymentId);
        $tableId = $payment->table_id;

        DB::transaction(function () use ($payment) {
            $order = $payment->order;
            $amount = (float) $payment->amount;
            $payment->delete();

            if ($order) {
                $order->loadMissing('items');
                if ($amount > 0) {
                    $this->reduceOrderItemsPaidAmount($order, $amount);
                    $order->refresh();
                }

                $remaining = $this->getOrderRemaining($order);
                if ($remaining <= 0.00001) {
                    $order->payment_status = 'paid';
                    $order->status = 'paid';
                    if (empty($order->completed_at)) {
                        $order->completed_at = now();
                    }
                } elseif ($remaining > 0) {
                    // Kısmi/ödenmemiş: 'partial' yazma. Ödeme kalmışsa 'unpaid', hiç ödeme yoksa 'unpaid' veya null.
                    $order->payment_status = $order->payments()->exists() ? 'unpaid' : 'unpaid';
                    if ($order->status === 'paid') {
                        // geri alındıysa tekrar paid olarak kalmasın
                        $order->status = 'delivered';
                    }
                    // Ödeme geri alındıysa kapanış zamanını temizle
                    $order->completed_at = null;
                }
                $order->save();
            }
        });

        // Masa durumu güvenliği: Ödeme geri alındıktan sonra masada ödenmemiş tutar kalmış olabilir.
        // Bu durumda masa 'empty' görünüyorsa 'occupied' yapalım ki detay görüntülenebilsin.
        if ($tableId) {
            try {
                $t = Table::find($tableId);
                if ($t && (string) ($t->status ?? '') === 'empty') {
                    $t->status = 'occupied';
                    $t->save();
                }
            } catch (\Throwable $e) { /* no-op */ }
        }

        return redirect()->route('cashier.table', $tableId)
            ->with('success', 'Ödeme geri alındı.');
    }

    /**
     * Kasa: Hesabı kapat (masadaki tüm açık siparişleri ödenmiş/kapalı yap)
     */
    public function closeTable(Request $request, $tableId)
    {
        $table = Table::findOrFail($tableId);

        $blocked = false;
        DB::transaction(function () use ($table, &$blocked) {
            // Kapanmamış tüm siparişler
            $orders = Order::where('table_id', $table->id)
                ->whereNotIn('status', ['closed'])
                ->get();

            // Kalan var mı kontrol et
            foreach ($orders as $order) {
                $remaining = $this->getOrderRemaining($order);
                if ($remaining > 0.00001) {
                    $blocked = true;
                    return; // transaction içinde çık
                }
            }

            if ($blocked) {
                return;
            }

            // Hepsi ödenmişse siparişleri 'paid' yap ve masayı boşalt (status enum kısıtına uygun)
            foreach ($orders as $order) {
                $order->payment_status = 'paid';
                $order->status = 'paid';
                if (empty($order->completed_at)) {
                    $order->completed_at = now();
                }
                $order->save();
            }

            if (property_exists($table, 'status') || isset($table->status)) {
                $table->status = 'empty';
                if (Schema::hasColumn('tables', 'last_closed_at')) {
                    $table->last_closed_at = now();
                }
                if (Schema::hasColumn('tables', 'session_tip')) {
                    $table->session_tip = 0;
                }
                if (Schema::hasColumn('tables', 'session_discount')) {
                    $table->session_discount = 0;
                }
                $table->save();
            }
        });

        if ($blocked) {
            return redirect()->back()->with('error', 'Hesap kapatılamaz: Önce tüm siparişlerin ödemesi tamamlanmalı.');
        }

        // Hesap kapandıktan sonra bu masaya ait kasiyer indirim yığını (session) temizlensin
        try {
            session()->forget($this->discountSessionKey($table->id));
        } catch (\Throwable $e) { /* no-op */
        }

        return redirect()->route('cashier.dashboard')->with('success', 'Hesap kapatıldı ve masa boşaltıldı.');
    }



    // Masa oturumu için İndirim ayarla
    public function setSessionDiscount(Request $request, $tableId)
    {
        $data = $request->validate([
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100']
        ]);
        $table = Table::findOrFail($tableId);
        if (!Schema::hasColumn('tables', 'session_discount')) {
            return back()->with('error', 'İndirim özelliği desteklenmiyor.');
        }
        // Yüzde verilmişse grandTotal üzerinden hesaplayalım (kalem indirimleri + bu indirim)
        $orders = Order::where('table_id', $table->id)->whereNotIn('status', ['closed'])->with('items')->get();
        $subtotal = 0.0;
        $discounts = 0.0;
        $grand = 0.0;
        foreach ($orders as $o) {
            $s = 0.0;
            foreach ($o->items as $it) {
                $qty = (int) ($it->quantity ?? 1);
                $s += (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
            }
            $oDisc = (float) (data_get($o, 'discount_total', data_get($o, 'discount_amount', 0)));
            $subtotal += $s;
            $discounts += max(0, $oDisc);
            $grand += ($s - $oDisc);
        }
        $sessionDiscount = (float) ($data['discount_amount'] ?? 0);
        $percent = (float) ($data['discount_percent'] ?? 0);
        if ($percent > 0) {
            $sessionDiscount = round(($grand) * ($percent / 100), 2);
        }
        $table->session_discount = max(0, $sessionDiscount);
        $table->save();
        return back()->with('success', 'İndirim güncellendi.');
    }

    public function index(Request $request)
    {
        // Arama ve filtreleme
        $search = $request->get('search', '');
        $statusFilter = $request->get('status', 'all');

        $query = Table::query();

        // Arama (masa adı veya numarası)
        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Durum filtresi
        if ($statusFilter !== 'all') {
            if ($statusFilter === 'empty') {
                $query->where('status', 'empty');
            } elseif ($statusFilter === 'open') {
                // SADECE aktif siparişleri olan masalar
                $query->where('status', 'occupied')
                    ->whereHas('active_order', function ($q) {
                        $q->whereNotIn('status', ['closed', 'paid'])
                            ->where(function ($qq) {
                                $qq->whereNull('payment_status')
                                    ->orWhere('payment_status', '!=', 'paid'); // << ÖDENDİ dışla
                            });
                    });
            } elseif ($statusFilter === 'closed') {
                $query->whereHas('active_order', function ($q) {
                    $q->where('status', 'closed');
                });
            }
        }

        // Gerekli ilişkileri yükle: aktif tek sipariş + tüm AÇIK siparişler
        $tables = $query
            ->with([
                'active_order' => function ($q) {
                    $q->whereNotIn('status', ['closed', 'paid'])
                        ->where(function ($qq) {
                            $qq->whereNull('payment_status')
                                ->orWhere('payment_status', '!=', 'paid');
                        })
                        ->with(['items', 'payments']);
                },
                'orders' => function ($q) {
                    $q->whereNotIn('status', ['closed', 'paid'])
                        ->where(function ($qq) {
                            $qq->whereNull('payment_status')
                                ->orWhere('payment_status', '!=', 'paid');
                        })
                        ->with(['items', 'payments']);
                },
                'waiter'
            ])
            ->get();

        $now = Carbon::now();

        // KPI metrikleri
        $openCount = 0;           // Açık masa sayısı
        $closingCount = 0;        // Kapanıyor rozetli masa sayısı
        $totalRemaining = 0.0;    // Toplam kalan
        $waitMinsList = [];       // Bekleme dakika listesi (açık masalar için)

        // Her masa için TOPLAMLAR (tüm açık siparişler üzerinden)
        foreach ($tables as $table) {
            $order = $table->active_order; // görselde saat için kullanılabilir
            $openOrders = collect($table->orders ?? []);

            $table->total_amount = 0.0;
            $table->total_paid = 0.0;
            $table->remaining_amount = 0.0;
            $table->wait_minutes = null;
            $table->is_partial_paid = false;
            $table->is_closing = false;
            $table->is_closed = false;
            $table->is_open = false;
            $table->item_count = 0;

            if ($openOrders->isNotEmpty()) {
                // Toplamlar ve kalem sayısı
                foreach ($openOrders as $ord) {
                    $table->total_amount += $this->getOrderTotal($ord);
                    $table->total_paid += (float) $ord->payments->sum('amount');
                    $table->item_count += (int) ($ord->items?->count() ?? 0);
                }
                $table->remaining_amount = max(0.0, $table->total_amount - $table->total_paid);

                // Bekleme süresi (ilk açık siparişin oluşturulma zamanına göre)
                $firstCreated = $openOrders->min('created_at');
                if ($firstCreated) {
                    $table->wait_minutes = max(0, (int) Carbon::parse($firstCreated)->diffInMinutes($now));
                    $waitMinsList[] = $table->wait_minutes;
                }

                // Durum belirleme (açık siparişler bazında)
                $hasPartial = $table->total_paid > 0 && $table->remaining_amount > 0;
                $table->is_closed = false;
                $table->is_closing = $hasPartial;
                $table->is_partial_paid = $hasPartial;
                $table->is_open = !$hasPartial;

                if ($table->is_open || $table->is_closing) {
                    $openCount++;
                }
                if ($table->is_closing) {
                    $closingCount++;
                }
                if ($table->remaining_amount > 0) {
                    $totalRemaining += (float) $table->remaining_amount;
                }
            }
        }

        // Ortalama bekleme (dakika)
        $avgWait = 0;
        if (!empty($waitMinsList)) {
            $avgWait = (int) floor(array_sum($waitMinsList) / max(1, count($waitMinsList)));
        }

        $summary = [
            'open_count' => $openCount,
            'closing_count' => $closingCount,
            'total_remaining' => round($totalRemaining, 2),
            'avg_wait_minutes' => $avgWait,
        ];

        // Gün sonu özet (bugün)
        $todayStart = Carbon::today();
        $todayEnd = Carbon::tomorrow();
        $paymentsQ = Payment::whereBetween('created_at', [$todayStart, $todayEnd])->where('is_tip', false);
        $totalSalesToday = (float) $paymentsQ->sum('amount');
        $cashInDrawerToday = (float) Payment::whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('method', 'cash')->where('is_tip', false)->sum('amount');

        $openOrders = Order::where(function ($q) {
            $q->whereNull('status')->orWhereNotIn('status', ['closed']);
        })
            ->get();
        $openOrderCount = $openOrders->count();
        $openOrderTotal = 0.0;
        foreach ($openOrders as $o) {
            $openOrderTotal += $this->getOrderRemaining($o);
        }

        $byMethod = Payment::select('method', DB::raw('SUM(amount) as total'))
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->where('is_tip', false)
            ->groupBy('method')->pluck('total', 'method');
        $paymentDistribution = [];
        $sumAll = array_sum($byMethod->toArray());
        foreach ($byMethod as $m => $t) {
            $paymentDistribution[] = [
                'method' => $m,
                'percent' => $sumAll > 0 ? round(((float) $t) * 100 / $sumAll, 1) : 0,
                'amount' => (float) $t,
            ];
        }

        $topProducts = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('products as p', 'p.id', '=', 'oi.product_id')
            ->whereBetween('o.created_at', [$todayStart, $todayEnd])
            ->where(function ($q) {
                $q->whereNull('oi.status')->orWhere('oi.status', '!=', 'cancelled');
            })
            ->select(DB::raw("COALESCE(p.name, 'Bilinmeyen Ürün') as name"), DB::raw('SUM(COALESCE(oi.quantity,1)) as qty'))
            ->groupBy('name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        // Gün boyu verilen toplam sipariş adedi (dashboard ile rapor sayfası aynı mantık)
        $totalOrdersToday = (int) Order::whereBetween('created_at', [$todayStart, $todayEnd])->count();

        $daySummary = [
            'total_sales' => $totalSalesToday,
            'cash_in_drawer' => $cashInDrawerToday,
            'open_orders_count' => $openOrderCount,
            'open_orders_total' => $openOrderTotal,
            'total_orders_today' => $totalOrdersToday,
            'payment_distribution' => $paymentDistribution,
            'top_products' => $topProducts,
        ];

        return view('cashier.dashboard', compact('tables', 'search', 'statusFilter', 'summary', 'daySummary'));
    }

    public function showTable($tableId)
    {
        $table = Table::with('waiter')->findOrFail($tableId);
        // Not: Yalnızca table.status'a bakarak masa detayını engellemeyelim.
        // Sipariş/ödeme durumları table.status ile tutarsız kalmış olabilir (ör: voidPayment sonrası).

        // ❶ Masaya ait KAPANMAMIŞ ve ÖDENMİŞ OLMAYAN tüm siparişler
        // Masa detayında: ÖDENMİŞ siparişler de görünür kalmalı. Sadece 'closed' olanlar hariç.
        $baseOrdersQuery = Order::where('table_id', $table->id)
            ->whereNotIn('status', ['closed']);
        // Kapanış sonrası yeni oturum: öncelik olarak last_closed_at'tan sonra oluşturulan siparişleri getir.
        // Eğer bu filtre yüzünden hiç sipariş gelmezse, geriye dönük siparişlere de bakarak kullanıcıyı engellemeyelim.
        if (!empty($table->last_closed_at)) {
            $filteredQuery = (clone $baseOrdersQuery)->where('created_at', '>', $table->last_closed_at);
            $orders = $filteredQuery
                ->with(['items.product', 'items.order', 'payments'])
                ->orderBy('id')
                ->get();
            if ($orders->isEmpty()) {
                // Fallback: Sadece masa 'empty' DEĞİLSE geçmiş oturum siparişlerini göster.
                // Masa kapatılmışsa (empty) geçmiş siparişler gizli kalmalı.
                if ((string) ($table->status ?? '') !== 'empty') {
                    $orders = $baseOrdersQuery
                        ->with(['items.product', 'items.order', 'payments'])
                        ->orderBy('id')
                        ->get();
                }
            }
        } else {
            $orders = $baseOrdersQuery
                ->with(['items.product', 'items.order', 'payments'])
                ->orderBy('id')
                ->get();
        }

        if ($orders->isEmpty()) {
            return redirect()->route('cashier.dashboard')
                ->with('info', 'Bu masada açık sipariş bulunmuyor.');
        }

        // ❷ Tüm kalemleri tek havuzda birleştir
        $allItems = $orders->flatMap->items;

        // ❸ Kişiye göre grupla (öncelik: item.guest_name -> order.customer_name -> aynı order içindeki herhangi bir kalemin guest_name'i -> Genel)
        $groups = [];
        $persons = [];
        // Ürün bazlı indirimler artık veritabanında tutuluyor
        $stackKey = $this->discountSessionKey($table->id);
        $appliedStack = session()->get($stackKey, []); // UI geçmişi için tutmaya devam
        // item_id => indirim (DB)
        $perItemDiscounts = [];
        foreach ($allItems as $it) {
            $perItemDiscounts[$it->id] = (float) ($it->discount_amount ?? 0.0);
        }

        // Sipariş bazında görünür isim haritası oluştur
        $orderDisplayName = [];
        foreach ($orders as $o) {
            $name = trim((string) ($o->customer_name ?? ''));
            if ($name === '') {
                // aynı sipariş içindeki herhangi bir kalemin guest_name'ini kullan
                foreach ($o->items as $oi) {
                    $gn = trim((string) ($oi->guest_name ?? ''));
                    if ($gn !== '') { $name = $gn; break; }
                }
            }
            $orderDisplayName[$o->id] = $name; // boş olabilir
        }

        foreach ($allItems as $it) {
            $order = $it->order ?? null;
            $guest = trim((string) ($it->guest_name ?? ''));
            $orderName = trim((string) ($order->customer_name ?? ''));

            // Öncelik: kalem ismi → sipariş ismi → siparişteki başka kalemin ismi → Genel
            if ($guest !== '') {
                $person = $guest;
            } elseif ($orderName !== '') {
                $person = $orderName;
            } elseif ($order && !empty($orderDisplayName[$order->id])) {
                $person = $orderDisplayName[$order->id];
            } else {
                $person = 'Genel';
            }

            if (!isset($groups[$person])) {
                $groups[$person] = ['name' => $person, 'count' => 0, 'subtotal' => 0.0, 'items' => []];
                $persons[] = $person;
            }

            $qty = (int) ($it->quantity ?? 1);
            $line = (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
            // İptal edilen kalemleri göster ama toplam/kalem sayısına dahil etme
            $isCancelled = (string) ($it->status ?? '') === 'cancelled';
            if (!$isCancelled) {
                $groups[$person]['count'] += 1;
                // Kalem bazlı uygulanan indirimleri düş
                $itemDisc = (float) ($perItemDiscounts[$it->id] ?? 0.0);
                $effective = max(0.0, $line - min($line, $itemDisc));
                $groups[$person]['subtotal'] += $effective;
            }
            $groups[$person]['items'][] = $it;
        }

        // ❹ Toplamlar (tüm siparişler için detaylı hesap)
        $subtotalAll = 0.0;    // Tüm kalemler (iptal dahil)
        $cancelTotal = 0.0;    // İptal toplamı
        $discountTotal = 0.0;  // Sipariş seviyesindeki indirim toplamı
        $appliedDiscountTotal = 0.0; // Ürün bazlı indirim toplamı (DB)
        foreach ($orders as $o) {
            $orderItemsAll = 0.0;
            $orderCancelled = 0.0;
            foreach ($o->items as $it) {
                $qty = (int) ($it->quantity ?? 1);
                $line = (float) ($it->line_total ?? ($qty * (float) ($it->price ?? 0)));
                $orderItemsAll += $line;
                if ((string) ($it->status ?? '') === 'cancelled') {
                    $orderCancelled += $line;
                }
                // Ürün bazlı indirimler (iptal olmayanlar için), DB'den
                if ((string) ($it->status ?? '') !== 'cancelled') {
                    $appliedDiscountTotal += min($line, (float) ($it->discount_amount ?? 0.0));
                }
            }
            $oDiscount = (float) (data_get($o, 'discount_total', data_get($o, 'discount_amount', 0)));
            $subtotalAll += $orderItemsAll;
            $cancelTotal += $orderCancelled;
            $discountTotal += max(0.0, $oDiscount);
        }

        // Genel toplam: Ara Toplam - İndirim - İptal - Uygulanan kalem indirimleri + Ek ödemeler
        // Not: Ek ödemeler toplamını biraz aşağıda hesaplıyoruz; önce baz toplamı çıkaralım
        $baseGrandTotal = max(0.0, $subtotalAll - $discountTotal - $cancelTotal - $appliedDiscountTotal);

        // Ödemeler: sipariş ödemeleri (bahşiş hariç) + masa seviyesindeki ek ödemeler
        $orderPaid = (float) $orders->flatMap->payments->where('is_tip', false)->sum('amount');
        $tableLevelPaysQ2 = Payment::where('table_id', $table->id)
            ->whereNull('order_id');
        if (!empty($table->last_closed_at)) {
            $tableLevelPaysQ2->where('created_at', '>', $table->last_closed_at);
        }
        $extraPaymentsTotal = (float) $tableLevelPaysQ2->sum('amount');
        // Ek ödemeleri genel toplama ekle
        $grandTotal = max(0.0, $baseGrandTotal + $extraPaymentsTotal);

        // Ek ödemeler listesi (is_tip=true veya order_id null)
        $extrasListQ = Payment::where('table_id', $table->id)
            ->where(function ($q) {
                $q->where('is_tip', true)->orWhereNull('order_id');
            });
        if (!empty($table->last_closed_at)) {
            $extrasListQ->where('created_at', '>', $table->last_closed_at);
        }
        $extraPayments = $extrasListQ->orderByDesc('created_at')->limit(50)->get(['amount', 'ref_no', 'created_at']);
        $totalPaid = $orderPaid + $extraPaymentsTotal;
        $remainingAmount = max(0, $grandTotal - $totalPaid);

        // ❺ Bekleme süresi: ilk siparişten beri geçen dakika
        $firstCreated = $orders->min('created_at');
        $waitMinutes = $firstCreated ? Carbon::parse($firstCreated)->diffInMinutes(now()) : null;

        // ❻ Son ödemeler (tüm siparişlerden) + masa seviyesindeki ödemeler (order_id null)
        $recentPayments = $orders->flatMap->payments;
        $tableLevelPaysQ = Payment::where('table_id', $table->id)
            ->whereNull('order_id');
        if (!empty($table->last_closed_at)) {
            $tableLevelPaysQ->where('created_at', '>', $table->last_closed_at);
        }
        $tableLevelPays = $tableLevelPaysQ->get();
        $recentPayments = $recentPayments->merge($tableLevelPays)->sortByDesc('created_at')->take(10)->values();

        return view('cashier.table', compact(
            'table',
            'orders',
            'groups',
            'persons',
            'grandTotal',
            'subtotalAll',
            'discountTotal',
            'cancelTotal',
            'totalPaid',
            'remainingAmount',
            'waitMinutes',
            'recentPayments',
            'appliedStack',
            'appliedDiscountTotal',
            'perItemDiscounts',
            'extraPaymentsTotal',
            'extraPayments'
        ));
    }

    /**
     * Kasa: Fiş verisi (yalnızca ödenmiş kalemler, iptaller hariç) – JSON
     */
    public function receiptPreview(Request $request, $tableId)
    {
        $table = Table::with('waiter')->findOrFail($tableId);
        // Açık/kapalı tüm (closed hariç) siparişlerden son oturuma ait olanları al
        $ordersQ = Order::where('table_id', $table->id)
            ->whereNotIn('status', ['closed']);
        if (!empty($table->last_closed_at)) {
            $ordersQ->where('created_at', '>', $table->last_closed_at);
        }
        $orders = $ordersQ->with(['items.product', 'payments'])->orderBy('id')->get();

        // Session item indirimleri haritası
        $stack = session()->get($this->discountSessionKey($table->id), []);
        $perItemDisc = [];
        foreach ($stack as $entry) {
            foreach ((array) ($entry['items'] ?? []) as $iid => $disc) {
                if (!isset($perItemDisc[$iid]))
                    $perItemDisc[$iid] = 0.0;
                $perItemDisc[$iid] += (float) $disc;
            }
        }

        $paidItems = [];
        $orderLinesSum = []; // order_id => toplam (iptal olmayan, orijinal line_total)
        $orderPaidLinesSum = []; // order_id => paid kalemlerin orijinal line toplamı

        foreach ($orders as $o) {
            $orderLinesSum[$o->id] = 0.0;
            $orderPaidLinesSum[$o->id] = 0.0;
            foreach ($o->items as $it) {
                if ((string) ($it->status ?? '') === 'cancelled' || (string) ($it->status ?? '') === 'refunded') {
                    continue;
                }
                $qty = (int) ($it->quantity ?? 1);
                $line = (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
                $orderLinesSum[$o->id] += $line;

                $disc = (float) ($perItemDisc[$it->id] ?? 0.0);
                $effective = max(0.0, $line - min($line, $disc));
                $paid = (float) ($it->paid_amount ?? 0);
                $remain = max(0.0, $effective - $paid);
                // Kalem bazında paid ise dahil et
                if ($remain <= 0.00001) {
                    $orderPaidLinesSum[$o->id] += $line; // oransal indirime esas orijinal satır
                    $paidItems[] = [
                        'product' => (string) data_get($it, 'product.name', 'Ürün #' . $it->product_id),
                        'qty' => $qty,
                        'unit' => (float) ($it->price ?? ($qty > 0 ? $line / $qty : $line)),
                        'subtotal' => round($effective, 2),
                        'order_id' => $o->id,
                    ];
                }
            }
        }

        if (empty($paidItems)) {
            return response()->json([
                'ok' => false,
                'message' => 'Bu masada yazdırılacak ödenmiş kalem bulunmuyor.'
            ], 200);
        }

        // Ek ödemeler: is_tip=true ve masa seviyesindeki (order_id null) ödemeler
        $extraQ = Payment::where('table_id', $table->id)
            ->where(function ($q) {
                $q->where('is_tip', true)->orWhereNull('order_id');
            });
        if (!empty($table->last_closed_at)) {
            $extraQ->where('created_at', '>', $table->last_closed_at);
        }
        $extraPayments = (float) $extraQ->sum('amount');
        $extrasList = Payment::where('table_id', $table->id)
            ->where(function ($q) {
                $q->where('is_tip', true)->orWhereNull('order_id');
            })
            ->when(!empty($table->last_closed_at), fn($q) => $q->where('created_at', '>', $table->last_closed_at))
            ->orderBy('created_at', 'asc')
            ->get(['amount', 'ref_no', 'created_at'])
            ->map(fn($p) => [
                'amount' => (float) $p->amount,
                'reason' => (string) ($p->ref_no ?? ''),
                'created_at' => $p->created_at ? $p->created_at->format('Y-m-d H:i') : null,
            ])->values()->all();

        // İndirimler: sipariş seviyesindeki indirimleri, paid kalemlerin oransal payı kadar yansıt
        $orderLevelDiscount = 0.0;
        foreach ($orders as $o) {
            $oDisc = (float) (data_get($o, 'discount_total', data_get($o, 'discount_amount', 0)));
            $oDisc = max(0.0, $oDisc);
            if ($oDisc <= 0)
                continue;
            $all = max(0.00001, (float) $orderLinesSum[$o->id]);
            $paidPart = (float) $orderPaidLinesSum[$o->id];
            $share = ($paidPart / $all) * $oDisc;
            $orderLevelDiscount += $share;
        }

        $itemsSubtotal = array_sum(array_column($paidItems, 'subtotal'));
        $discountTotal = -round($orderLevelDiscount, 2); // negatif gösterim için
        $grandTotal = max(0.0, round($itemsSubtotal + $extraPayments + $discountTotal, 2));

        return response()->json([
            'ok' => true,
            'table' => ['id' => $table->id, 'name' => (string) $table->name],
            'datetime' => now()->format('Y-m-d H:i'),
            'items' => $paidItems,
            'items_subtotal' => round($itemsSubtotal, 2),
            'extra_payments' => round($extraPayments, 2),
            'discount_total' => round($discountTotal, 2),
            'grand_total' => round($grandTotal, 2),
            'extras' => $extrasList,
        ]);
    }

    /**
     * Kasa: Fiş PDF
     */
    public function receiptPdf(Request $request, $tableId)
    {
        $preview = $this->receiptPreview($request, $tableId);
        $data = $preview->getData(true);
        if (empty($data['ok'])) {
            return redirect()->back()->with('error', $data['message'] ?? 'Fiş üretilemedi.');
        }
        $tableName = (string) data_get($data, 'table.name', 'Masa');
        $file = 'fis_masa_' . Str::slug($tableName, '_') . '_' . now()->format('Ymd_HHmm') . '.pdf';

        // Dompdf ile oluştur
        $pdf = \PDF::loadView('cashier.receipt_pdf', ['d' => $data])
            ->setPaper([0, 0, 226.77, 1000], 'portrait'); // ~80mm genişlik (226.77pt)

        return $pdf->download($file);
    }

    /**
     * Kasa: Seçili sipariş kalemlerini iptal et
     */
    public function cancelItems(Request $request, $tableId)
    {
        $data = $request->validate([
            'item_ids' => ['required', 'array'],
            'item_ids.*' => ['integer', 'exists:order_items,id']
        ]);

        $table = Table::findOrFail($tableId);

        DB::transaction(function () use ($data, $table) {
            $ids = collect($data['item_ids'])->unique()->values();
            $items = \App\Models\OrderItem::with('order')
                ->whereIn('id', $ids)
                ->get();

            foreach ($items as $item) {
                $order = $item->order;
                // Masa ve sipariş doğrulaması, zaten iptal olmayanı iptal et
                if (!$order || (int) $order->table_id !== (int) $table->id) {
                    continue;
                }
                if ((string) ($order->status ?? '') === 'paid' || (string) ($order->status ?? '') === 'closed') {
                    continue;
                }
                if ((string) ($item->status ?? '') === 'cancelled') {
                    continue;
                }

                $item->status = 'cancelled';
                $item->save();

                // Eğer siparişte iptal edilmeyen kalem kalmadıysa, siparişi de iptal et
                if ($order->items()->where('status', '!=', 'cancelled')->count() === 0) {
                    $order->status = 'cancelled';
                    $order->save();
                }
            }

            // Son iptali geri alabilmek için iptal edilen ID'leri oturuma yaz
            session()->put('last_cancel_items_table_' . $table->id, $ids->all());
        });

        // AJAX talepleri için JSON, normal istek için redirect
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('cashier.table', $tableId)->with('success', 'Seçili kalemler iptal edildi.');
    }

    /**
     * Kasa: Son iptali geri al (aynı masa için saklanan son iptal seti)
     */
    public function undoLastCancel(Request $request, $tableId)
    {
        $table = Table::findOrFail($tableId);
        $key = 'last_cancel_items_table_' . $table->id;
        $ids = (array) session()->pull($key, []);
        // Fallback: Oturum boş ise bu masa için en son iptal edilen batch'i yakala (updated_at en yeni)
        if (empty($ids)) {
            $latest = \App\Models\OrderItem::where('status', 'cancelled')
                ->whereHas('order', function ($q) use ($table) {
                    $q->where('table_id', $table->id)
                        ->whereNotIn('status', ['closed']);
                })
                ->when(!empty($table->last_closed_at), function ($q) use ($table) {
                    $q->where('updated_at', '>', $table->last_closed_at);
                })
                ->max('updated_at');
            if ($latest) {
                $ids = \App\Models\OrderItem::where('status', 'cancelled')
                    ->whereHas('order', function ($q) use ($table) {
                        $q->where('table_id', $table->id);
                    })
                    ->where('updated_at', $latest)
                    ->pluck('id')
                    ->all();
            }
        }
        if (empty($ids)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Geri alınacak iptal bulunamadı.']);
            }
            return redirect()->route('cashier.table', $table->id)->with('info', 'Geri alınacak iptal bulunamadı.');
        }

        DB::transaction(function () use ($ids, $table) {
            $items = \App\Models\OrderItem::with('order')
                ->whereIn('id', $ids)
                ->get();
            foreach ($items as $item) {
                $order = $item->order;
                if (!$order || (int) $order->table_id !== (int) $table->id) {
                    continue;
                }
                if ((string) ($item->status ?? '') !== 'cancelled') {
                    continue;
                }
                // İptali geri al
                $item->status = 'active'; // NOT NULL kolonları için geçerli bir değer kullan
                $item->save();

                // Sipariş tamamen iptal edilmişken bir kalem geri alındıysa sipariş durumunu da düzelt
                if ((string) ($order->status ?? '') === 'cancelled') {
                    $order->status = 'active';
                    $order->save();
                }
            }
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }
        return redirect()->route('cashier.table', $table->id)->with('success', 'Son iptal edilen kalemler geri alındı.');
    }

    /**
     * Kasa: İndirim uygula (kalem bazlı / eşit dağıtım). Undo için session stack kullanılır.
     */
    public function applyDiscount(Request $request, $tableId)
    {
        $data = $request->validate([
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'item_ids' => ['sometimes', 'array'],
            'item_ids.*' => ['integer'],
        ]);

        $table = Table::findOrFail($tableId);

        $amount = (float) ($data['discount_amount'] ?? 0);
        $percent = (float) ($data['discount_percent'] ?? 0);
        if ($amount <= 0 && $percent <= 0) {
            return back()->with('error', 'İndirim tutarı ya da yüzde girin.');
        }

        // Hedef kalemler: seçili item'lar varsa onlar; yoksa masadaki açık/iptal olmayan tüm kalemler
        $orders = Order::where('table_id', $table->id)
            ->whereNotIn('status', ['closed'])
            ->when(!empty($table->last_closed_at), function ($q) use ($table) {
                $q->where('created_at', '>', $table->last_closed_at);
            })
            ->with(['items'])
            ->orderBy('id')
            ->get();

        $allItems = $orders->flatMap->items;
        $candidate = collect();
        $selectedIds = collect($data['item_ids'] ?? [])->map(fn($v) => (int) $v)->filter();
        if ($selectedIds->isNotEmpty()) {
            $candidate = $allItems->whereIn('id', $selectedIds->all());
        } else {
            $candidate = $allItems;
        }
        // İptal edilenleri hariç tut
        $candidate = $candidate->filter(function ($it) {
            return (string) ($it->status ?? '') !== 'cancelled';
        });
        if ($candidate->isEmpty()) {
            return back()->with('error', 'İndirim uygulanacak uygun kalem bulunamadı.');
        }

        // Kalem başı line total listesi
        $itemsInfo = $candidate->map(function ($it) {
            $qty = (int) ($it->quantity ?? 1);
            $line = (float) ($it->line_total ?? $qty * (float) ($it->price ?? 0));
            return ['id' => (int) $it->id, 'line' => max(0.0, $line)];
        })->values();

        $perItem = [];
        if ($percent > 0) {
            // Yüzdesel indirim: sadece seçilen kalemlere uygulanır (veya seçim yoksa tümüne)
            $rate = min(100.0, max(0.0, $percent)) / 100.0;
            foreach ($itemsInfo as $inf) {
                $d = round($inf['line'] * $rate, 2);
                $d = min($d, $inf['line']);
                if ($d > 0) {
                    $perItem[$inf['id']] = $d;
                }
            }
        } else {
            // Tutar indirimi: seçim varsa eşit dağıt; yoksa tüm ürünlere eşit dağıt
            $totalLine = (float) array_sum(array_column($itemsInfo->all(), 'line'));
            $capAmt = min($amount, $totalLine);
            if ($capAmt <= 0) {
                return back()->with('info', 'İndirim tutarı ürün toplamını aşmıyor.');
            }
            $n = max(1, count($itemsInfo));
            $base = floor(($capAmt / $n) * 100) / 100; // iki ondalığa taban
            $rem = round($capAmt - $base * $n, 2);
            foreach ($itemsInfo as $idx => $inf) {
                $add = ($rem > 0) ? 0.01 : 0.0;
                if ($rem > 0) {
                    $rem = round($rem - 0.01, 2);
                }
                $d = round($base + $add, 2);
                $d = min($d, $inf['line']);
                if ($d > 0) {
                    $perItem[$inf['id']] = $d;
                }
            }
        }

        if (empty($perItem)) {
            return back()->with('error', 'Hesaplanan indirim 0 görünüyor.');
        }

        // 1) DB'ye kalem indirimlerini yaz (order_items.discount_amount)
        DB::transaction(function () use ($perItem) {
            foreach ($perItem as $itemId => $disc) {
                $oi = OrderItem::find($itemId);
                if ($oi) {
                    $current = (float) ($oi->discount_amount ?? 0);
                    $line = (float) ($oi->line_total ?? ( (int)($oi->quantity ?? 1) * (float)($oi->price ?? 0)) );
                    $oi->discount_amount = max(0.0, min($line, round($current + (float)$disc, 2)));
                    $oi->save();
                }
            }
        });

        // 2) Session stack'e ekle (UI için geçmiş tutulur)
        $entry = [
            'id' => (string) (microtime(true)),
            'type' => $percent > 0 ? 'percent' : 'amount',
            'value' => $percent > 0 ? $percent : $amount,
            'items' => $perItem,
            'applied_total' => array_sum($perItem),
            'created_at' => now()->toISOString(),
        ];
        $key = $this->discountSessionKey($table->id);
        $stack = session()->get($key, []);
        $stack[] = $entry;
        session()->put($key, $stack);

        return redirect()->route('cashier.table', $table->id)
            ->with('success', 'İndirim uygulandı. Toplam: ₺' . number_format($entry['applied_total'], 2, ',', '.'));
    }

    /**
     * Kasa: Son indirimi geri al
     */
    public function undoLastDiscount(Request $request, $tableId)
    {
        $table = Table::findOrFail($tableId);
        $key = $this->discountSessionKey($table->id);
        $stack = session()->get($key, []);
        if (empty($stack)) {
            return back()->with('info', 'Geri alınacak indirim bulunamadı.');
        }
        $last = array_pop($stack);
        session()->put($key, $stack);

        // 1) DB'deki item indirimlerini geri al
        if (is_array($last) && !empty($last['items'])) {
            DB::transaction(function () use ($last) {
                foreach ((array)$last['items'] as $itemId => $disc) {
                    $oi = OrderItem::find($itemId);
                    if ($oi) {
                        $current = (float) ($oi->discount_amount ?? 0);
                        $new = max(0.0, round($current - (float)$disc, 2));
                        $oi->discount_amount = $new;
                        $oi->save();
                    }
                }
            });
        }

        // 2) İndirim geri alındıktan sonra siparişlerin ödeme durumlarını yeniden değerlendir
        DB::transaction(function () use ($table) {
            $ordersQ = Order::where('table_id', $table->id)
                ->whereNotIn('status', ['closed']);
            if (!empty($table->last_closed_at)) {
                $ordersQ->where('created_at', '>', $table->last_closed_at);
            }
            $orders = $ordersQ->with(['items', 'payments'])->get();

            foreach ($orders as $order) {
                $remaining = $this->getOrderRemaining($order);
                if ($remaining <= 0.00001) {
                    // tamamen ödenik
                    $order->payment_status = 'paid';
                    $order->status = 'paid';
                } else {
                    // artık açık hale gelmeli ki ek ödeme alınabilsin
                    $order->payment_status = 'unpaid';
                    if ((string) ($order->status ?? '') === 'paid') {
                        // daha önce "paid" olmuşsa, tekrar açık bir duruma getir
                        $order->status = 'delivered';
                    }
                }
                $order->save();
            }
        });

        return redirect()->route('cashier.table', $table->id)
            ->with('success', 'Son indirim geri alındı. (₺' . number_format((float) ($last['applied_total'] ?? 0), 2, ',', '.') . ')');
    }

    private function reduceOrderItemsPaidAmount(Order $order, float $amount): void
    {
        if ($amount <= 0) {
            return;
        }

        $orderItems = collect($order->items ?? []);

        if ($orderItems->isEmpty()) {
            return;
        }

        $tableId = $order->table_id ?? optional($order->table)->id;
        $sessionDiscounts = $tableId ? $this->collectSessionItemDiscounts($tableId) : [];

        $items = $orderItems
            ->filter(function ($item) {
                $status = (string) ($item->status ?? '');
                return !in_array($status, ['cancelled', 'refunded'], true);
            })
            ->sort(function ($a, $b) {
                $paidA = (float) ($a->paid_amount ?? 0);
                $paidB = (float) ($b->paid_amount ?? 0);
                if (abs($paidA - $paidB) > 0.00001) {
                    return $paidB <=> $paidA;
                }
                return (int) ($a->id ?? 0) <=> (int) ($b->id ?? 0);
            })
            ->values();

        if ($items->isEmpty()) {
            return;
        }

        $remainingToRevert = round($amount, 2);

        foreach ($items as $item) {
            if ($remainingToRevert <= 0.00001) {
                break;
            }

            $paidAmount = (float) ($item->paid_amount ?? 0);
            if ($paidAmount <= 0.00001) {
                continue;
            }

            $qty = (int) ($item->quantity ?? 1);
            $lineTotal = (float) ($item->line_total ?? $qty * (float) ($item->price ?? 0));
            $discount = (float) ($item->discount_amount ?? 0) + (float) ($sessionDiscounts[$item->id] ?? 0);
            $effective = max(0.0, $lineTotal - min($lineTotal, $discount));
            $currentPaid = min($paidAmount, $effective);

            $decrement = min($currentPaid, $remainingToRevert);
            if ($decrement <= 0) {
                continue;
            }

            $item->paid_amount = max(0.0, $paidAmount - $decrement);
            if ($item->paid_amount < 0.00001) {
                $item->paid_amount = 0.0;
            }
            $item->save();

            $remainingToRevert = round($remainingToRevert - $decrement, 2);
        }

        if ($remainingToRevert > 0.00001) {
            $firstItem = $items->first();
            if ($firstItem) {
                $paidAmount = (float) ($firstItem->paid_amount ?? 0);
                $firstItem->paid_amount = max(0.0, $paidAmount - $remainingToRevert);
                if ($firstItem->paid_amount < 0.00001) {
                    $firstItem->paid_amount = 0.0;
                }
                $firstItem->save();
            }
        }
    }

    private function collectSessionItemDiscounts(int $tableId): array
    {
        $stack = session()->get($this->discountSessionKey($tableId), []);
        $map = [];
        foreach ($stack as $entry) {
            foreach ((array) ($entry['items'] ?? []) as $itemId => $discount) {
                if (!isset($map[$itemId])) {
                    $map[$itemId] = 0.0;
                }
                $map[$itemId] += (float) $discount;
            }
        }
        return $map;
    }

    private function discountSessionKey($tableId): string
    {
        return 'cashier_discount_stack_table_' . $tableId;
    }

    /**
     * Kasa çıkış
     */
    public function logout(Request $request)
    {
        try {
            \Auth::guard('cashier')->logout();
        } catch (\Throwable $e) {
            // no-op
        }

        // Sadece kasiyer guard oturum anahtarını temizle, tüm session'ı bozma
        $hash = sha1(config('app.key'));
        $cashierKey = 'login_cashier_' . $hash;
        $request->session()->forget($cashierKey);
        // CSRF token'ı tazele
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'Çıkış yapıldı.');
    }

    private function calculateRemainingAmount($order)
    {
        // Toplam ödenen tutarı hesapla
        $totalPaid = $order->payments()->sum('amount');
        // Kalan tutar = genel toplam - ödenen
        return max(0, $this->getOrderTotal($order) - $totalPaid);
    }

    /**
     * Sipariş toplamını belirle (grand_total > total_amount > items line_total)
     */
    private function getOrderTotal($order): float
    {
        // Sipariş iptal edildiyse toplamı 0 kabul et
        if ((string) ($order->status ?? '') === 'cancelled') {
            return 0.0;
        }

        // Her zaman kalemlerden hesapla ve iptal edilenleri hariç tut.
        // Böylece kalem iptalleri anında toplam ve kalan tutara yansır.
        $itemsSum = 0.0;
        $items = [];
        $dbItemDiscSum = 0.0;
        foreach ($order->items as $it) {
            if ((string) ($it->status ?? '') === 'cancelled') {
                continue;
            }
            $qty = (int) ($it->quantity ?? 1);
            $line = (float) ($it->line_total ?? ($qty * (float) ($it->price ?? 0)));
            $itemsSum += $line;
            // DB'de kayıtlı ürün indirimleri
            $dbDisc = (float) ($it->discount_amount ?? 0);
            $dbItemDiscSum += min($line, max(0.0, $dbDisc));
            $items[] = ['id' => (int) $it->id, 'line' => $line];
        }

        // Sipariş seviyesindeki indirim (varsa) düşülür.
        $orderDiscount = (float) (data_get($order, 'discount_total', data_get($order, 'discount_amount', 0)));
        $orderDiscount = max(0.0, $orderDiscount);

        // Session bazlı kalem indirimleri de düşülür (masa başına stack)
        $sessionItemDisc = 0.0;
        try {
            $tableId = (int) data_get($order, 'table_id');
            if ($tableId) {
                $stack = session()->get($this->discountSessionKey($tableId), []);
                if (!empty($stack)) {
                    $perItem = [];
                    foreach ($stack as $entry) {
                        foreach ((array) ($entry['items'] ?? []) as $iid => $disc) {
                            if (!isset($perItem[$iid]))
                                $perItem[$iid] = 0.0;
                            $perItem[$iid] += (float) $disc;
                        }
                    }
                    foreach ($items as $inf) {
                        $iid = $inf['id'];
                        $line = (float) $inf['line'];
                        $d = (float) ($perItem[$iid] ?? 0.0);
                        if ($d > 0)
                            $sessionItemDisc += min($line, $d);
                    }
                }
            }
        } catch (\Throwable $e) { /* ignore */
        }

        return max(0.0, (float) $itemsSum - $orderDiscount - $dbItemDiscSum - $sessionItemDisc);
    }

    /**
     * Sipariş kalan tutarı. DeltaPaid verildiğinde, sanki ödeme yapılmış gibi kalan hesaplar.
     */
    private function getOrderRemaining(Order $order, float $deltaPaid = 0.0): float
    {
        $paid = (float) $order->payments()->sum('amount');
        $paid += max(0.0, $deltaPaid);
        return max(0.0, $this->getOrderTotal($order) - $paid);
    }
}
