<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Table;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CustomerCartController extends Controller
{
    // Tam sayfa sepet görünümü
    public function view(string $token)
    {
        $table = Table::where('token', $token)->firstOrFail();

        return view('customer.cart', [
            'table' => $table,
        ]);
    }

    // Sepeti JSON döndür (yalnızca oturum/cart içeriği)
    public function items(Request $request, string $token)
    {
        $table = Table::where('token', $token)->firstOrFail();
        $uuid  = (string) ($request->attributes->get('customer_uuid') ?? $request->header('X-Device-Id') ?? $request->cookie('customer_uuid') ?? '');

        $items = [];
        $total = 0.0;

        // 1) SESSION/CACHE: yalnızca henüz siparişe dönmemiş sepet verisi
        $itemsRaw = [];
        $uuid = trim($uuid);
        $uuidKey = $uuid !== '' ? "cart:{$token}:{$uuid}" : null;

        // Öncelik: UUID’li session key
        if ($uuidKey && session()->has($uuidKey)) {
            $itemsRaw = session($uuidKey, []);
        }

        // Cache yedeği (yalnızca UUID’li anahtar için)
        if ($uuidKey && empty($itemsRaw)) {
            try { $itemsRaw = Cache::get($uuidKey, []); } catch (\Throwable $e) { /* ignore */ }
        }

        // Geriye uyumluluk: sadece SESSION’dan, UUID’siz eski anahtarları bir defaya mahsus oku
        if (empty($itemsRaw)) {
            foreach (["cart:{$token}", "customer_cart_{$token}", "customer_cart_{$table->id}"] as $legacyKey) {
                if (session()->has($legacyKey)) {
                    $val = session($legacyKey, []);
                    if (!empty($val)) { $itemsRaw = $val; break; }
                }
            }
        }

        if (!empty($itemsRaw)) {
            foreach ($itemsRaw as $row) {
                $pid = $row['product_id'] ?? null;
                $qty = (int) ($row['quantity'] ?? $row['qty'] ?? 1);
                if (!$pid || $qty < 1)
                    continue;

                $p = Product::find($pid);
                if (!$p)
                    continue;

                $price = (float) ($p->price ?? 0);
                $line = $qty * $price;
                $total += $line;

                $items[] = [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => $price,
                    'quantity' => $qty,
                    'image' => $p->image_url ?? asset('images/placeholder.jpg'),
                    'description' => $p->description ?? '',
                ];
            }
        }

        // Aktif (paid/cancelled dışındaki) siparişlerde SADECE BU CİHAZIN kalemlerini ekle
        $activeOrders = Order::with(['items' => function ($q) use ($uuid) {
                if ($uuid) { $q->where('customer_uuid', $uuid); }
            }, 'items.product'])
            ->where('table_id', $table->id)
            ->whereNotIn('status', ['paid','cancelled'])
            ->orderBy('created_at','asc')
            ->get();
        $activeCustomerName = null;
        foreach ($activeOrders as $ord) {
            $activeCustomerName = $activeCustomerName ?: (string)($ord->customer_name ?? '');
            foreach ($ord->items as $it) {
                $p = $it->product; if (!$p) continue;
                $items[] = [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => (float)$it->price,
                    'quantity' => (int)$it->quantity,
                    'image' => $p->image_url ?? asset('images/placeholder.jpg'),
                    'description' => $p->description ?? '',
                    'submitted' => true,
                    'status' => (string)$ord->status,
                    'order_id' => $ord->id,
                    'customer_name' => (string)($ord->customer_name ?? ''),
                ];
                $total += (float)$it->line_total;
            }
        }

        $customerName = $activeCustomerName ?: session('order_customer_name:'.$token);
        return response()->json([
            'table' => ['name' => $table->name, 'token' => $table->token],
            'items' => $items,
            'total' => round($total, 2),
            'customer_name' => $customerName,
            'order_status' => $activeOrders->last()->status ?? null,
            'has_active_orders' => $activeOrders->count() > 0,
        ]);
    }
}
