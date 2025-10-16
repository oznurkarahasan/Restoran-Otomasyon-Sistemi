<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * GET /kitchen/api/orders
     * Aktif siparişleri döner: pending, preparing, ready
     */
    public function index(Request $request)
    {
        $hasOrderStatus     = Schema::hasColumn('orders', 'status');
        $hasPaymentStatus   = Schema::hasColumn('orders', 'payment_status');
        $hasOrderItemStatus = Schema::hasColumn('order_items', 'status');

        $q = Order::query();

        // Sadece aktif sipariş statüleri
        if ($hasOrderStatus) {
            $q->where(function ($q) {
    $q->whereNull('status')
      ->orWhereIn('status', ['pending', 'preparing', 'ready', 'delivered']);
});
        }

        // Ödenmiş siparişleri listeleme
        if ($hasPaymentStatus) {
            $q->where(function ($q) {
                $q->whereNull('payment_status')
                  ->orWhere('payment_status', '!=', 'paid');
            });
        }

        // İlişkiler
        $orders = $q->with([
                'table:id,name',
                'items' => function ($q) use ($hasOrderItemStatus) {
                    $cols = ['id', 'order_id', 'product_id', 'quantity', 'price', 'created_at', 'updated_at'];
                    if ($hasOrderItemStatus) {
                        $cols[] = 'status';
                    }
                    $q->select($cols)->with(['product:id,name']);
                },
            ])
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        $counters = [
    'pending'   => $orders->filter(fn ($o) => is_null($o->status) || $o->status === 'pending')->count(),
    'preparing' => $orders->filter(fn ($o) => $o->status === 'preparing')->count(),
    'ready'     => $orders->filter(fn ($o) => $o->status === 'ready')->count(),
];

        $data = $orders->map(function (Order $o) use ($hasOrderItemStatus) {
            return [
                'id'         => $o->id,
                'table'      => [
                    'id'   => $o->table_id,
                    'name' => optional($o->table)->name ?? ('Masa #' . $o->table_id),
                ],
                'status'     => $o->status ?: 'pending',
                'created_at' => optional($o->created_at)->toIso8601String(),
                'updated_at' => optional($o->updated_at)->toIso8601String(),
                'items'      => $o->items->map(function (OrderItem $it) use ($hasOrderItemStatus) {
                    return [
                        'id'         => $it->id,
                        'product'    => [
                            'id'   => $it->product_id,
                            'name' => optional($it->product)->name ?? ('Ürün #' . $it->product_id),
                        ],
                        'quantity'   => (int) $it->quantity,
                        'price'      => (string) $it->price,
                        'status'     => $hasOrderItemStatus ? ($it->status ?: 'pending') : 'pending',
                        'created_at' => optional($it->created_at)->toIso8601String(),
                        'updated_at' => optional($it->updated_at)->toIso8601String(),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'orders'   => $data,
            'counters' => $counters,
        ]);
    }

    /**
     * POST /kitchen/api/orders/{order}/status
     * Sadece pending → preparing → ready geçişleri
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:preparing,ready'],
        ]);
        $to = $validated['status'];

        $allowed = [
            'pending'   => ['preparing'],
            'preparing' => ['ready'],
            'ready'     => [],
        ];

        $from = $order->status ?? 'pending';
        if (!in_array($to, $allowed[$from] ?? [])) {
            throw ValidationException::withMessages([
                'status' => "Geçersiz geçiş: {$from} → {$to}",
            ]);
        }

        DB::transaction(function () use ($order, $to) {
            // İstek 'preparing' ise: bekleyenleri hazırlanmaya çek, sipariş durumunu 'preparing' yap
            if ($to === 'preparing') {
                if (Schema::hasColumn('order_items', 'status')) {
                    $order->items()
                        ->where(function ($q) {
                            $q->whereNull('status')->orWhere('status', 'pending');
                        })
                        ->update(['status' => 'preparing']);
                }
                $order->update(['status' => 'preparing']);
                return;
            }

            // İstek 'ready' ise: sadece 'preparing' kalemleri 'ready' yap, sonra GENEL DURUMU HESAPLA
            if ($to === 'ready') {
                if (Schema::hasColumn('order_items', 'status')) {
                    $order->items()
                        ->where('status', 'preparing')
                        ->update(['status' => 'ready']);
                }

                // Genel durum: iptal edilenleri hariç tutarak türet
                $order->loadMissing('items');
                $col = $order->items ?? collect();
                $nonCancelled = $col->filter(fn($i) => ($i->status ?: 'pending') !== 'cancelled');

                $allReady     = $nonCancelled->isNotEmpty() && $nonCancelled->every(fn($i) => ($i->status ?: 'pending') === 'ready');
                $anyPreparing = $nonCancelled->contains(fn($i) => ($i->status ?: 'pending') === 'preparing');
                $anyPending   = $nonCancelled->contains(fn($i) => ($i->status ?: 'pending') === 'pending');

                $new = $allReady ? 'ready'
                     : ($anyPreparing ? 'preparing'
                     : ($anyPending ? 'pending' : 'ready'));

                $order->update(['status' => $new]);
                return;
            }

            // Varsayılan: doğrudan yaz (beklenmeyen durumlar için)
            $order->update(['status' => $to]);
        });

        return response()->json([
            'ok'       => true,
            'order_id' => $order->id,
            'status'   => $order->fresh()->status,
        ]);
    }

    /**
     * POST /kitchen/api/orders/{order}/items/status
     * Mutfakta sadece preparing → ready geçişine izin verilir
     */
    public function updateItemsStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'item_ids'   => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'exists:order_items,id'],
            'status'     => ['required', 'in:preparing,ready'],
        ]);

        DB::transaction(function () use ($order, $validated) {
            $items = $order->items()->whereIn('id', $validated['item_ids'])->get();

            foreach ($items as $it) {
                $from = $it->status ?: 'pending';
                $to   = $validated['status'];

                $allowed = [
                    'pending'   => ['preparing'],
                    'preparing' => ['ready'],
                    'ready'     => [],
                ];

                if (in_array($to, $allowed[$from] ?? [], true)) {
                    $it->update(['status' => $to]);
                    Log::info('Kitchen item updated', ['id' => $it->id, 'from' => $from, 'to' => $to]);
                }
            }

            // Siparişin genel durumunu türet (İPTAL edilen kalemleri hariç tut)
            $order->loadMissing('items');

            $col = $order->items ?? collect();
            $nonCancelled = $col->filter(fn($i) => ($i->status ?: 'pending') !== 'cancelled');

            // Eğer tüm kalemler iptal ise mutfak açısından iş kalmadı -> 'ready' kabul edelim
            $allReady     = $nonCancelled->isEmpty() || $nonCancelled->every(fn($i) => ($i->status ?: 'pending') === 'ready');
            $anyPreparing = $nonCancelled->contains(fn($i) => ($i->status ?: 'pending') === 'preparing');
            $anyPending   = $nonCancelled->contains(fn($i) => ($i->status ?: 'pending') === 'pending');

            $new = $allReady ? 'ready'
                 : ($anyPreparing ? 'preparing'
                 : ($anyPending ? 'pending' : 'pending'));

            if ($order->status !== $new) {
                $order->update(['status' => $new]);
            }
        });

        return response()->json([
            'ok'       => true,
            'order_id' => $order->id,
            'status'   => $order->fresh()->status,
        ]);
    }
}
