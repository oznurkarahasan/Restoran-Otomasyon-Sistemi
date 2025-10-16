<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class PublicMenuController extends Controller
{
    public function index(Request $request)
    {
        // 0) URL’den kanal al, normalize et ve session’a yaz
        $raw = (string) $request->query('channel', '');
        if ($raw !== '') {
            $map = [
                'dine_in'  => 'dine_in',
                'dine-in'  => 'dine_in',
                'dinein'   => 'dine_in',
                'takeaway' => 'takeaway',
                'delivery' => 'delivery',
            ];
            $key = strtolower(trim($raw));
            if (isset($map[$key])) {
                Session::put('order_channel', $map[$key]);
            }
        }

        $currentChannel = Session::get('order_channel', 'dine_in');

        // 1) Takeaway/Delivery seçildiyse: sanal QR masasına (ONLINE) yönlendir
        if ($currentChannel === 'takeaway' || $currentChannel === 'delivery') {
            $virtualToken = config('order.virtual_table_token', 'ONLINE');
            return redirect()->route('customer.table.token', ['token' => $virtualToken]);
        }

        // 2) (Dine-in) Versiyon tohumu: en son değişiklik zamanları + sayılar
        $hasProductActiveCol  = schema()->hasColumn('products', 'is_active');
        $hasCategoryActiveCol = schema()->hasColumn('categories', 'is_active');

        $prodActiveCount = $hasProductActiveCol
            ? Product::where('is_active', 1)->count()
            : Product::count();

        $catActiveCount = $hasCategoryActiveCol
            ? Category::where('is_active', 1)->count()
            : Category::count();

        $verSeed = implode('|', [
            (string) Category::max('updated_at'),
            (string) Category::max('deleted_at'),
            (int) Category::count(),
            (int) $catActiveCount,
            (string) Product::max('updated_at'),
            (string) Product::max('deleted_at'),
            (int) Product::count(),
            (int) $prodActiveCount,
        ]);
        $verHash = substr(md5($verSeed), 0, 12);
        $cacheKey = "public_menu_categories_v1:{$verHash}";

        // 3) Cache (5 dk). Versiyon değişince otomatik yeni key ile tazelenir.
        $categories = Cache::remember($cacheKey, 300, function () use ($hasProductActiveCol, $hasCategoryActiveCol) {
            $query = Category::query()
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
                    schema()->hasColumn('categories', 'order_no'),
                    fn($q) => $q->orderBy('order_no')->orderBy('name'),
                    fn($q) => $q->orderBy('name')
                );

            return $query->get(['id', 'name', 'image']);
        });

        // 4) Response (istenirse view içinde $currentChannel kullanılabilir)
        return response()
            ->view('menu', compact('categories', 'currentChannel'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}

/**
 * Küçük helper: runtime'da kolon var mı?
 */
if (!function_exists('schema')) {
    function schema()
    {
        return app('db.schema');
    }
}
