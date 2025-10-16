<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    /**
     * Liste + Arama + Sayfalama
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q'));

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    /**
     * Kategori ekle
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5MB
        ]);

        if ($request->hasFile('image')) {
            // public diskine kaydet -> 'categories/xxxx.jpg'
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        Category::create($data);

        return back()->with('success', 'Kategori eklendi');
    }

    /**
     * Silme uyarısı ve modal doldurma için sade JSON
     */
    public function show($id)
    {
        try {
            $category = Category::withCount('products')->findOrFail($id);

            return response()->json([
                'id'              => $category->id,
                'name'            => $category->name,
                'products_count'  => $category->products_count,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Kategori bulunamadı'], 404);
        }
    }

    /**
     * Kategori güncelle (isim + opsiyonel resim)
     */
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5MB
        ]);

        // İsim
        $category->name = $data['name'];

        // Yeni görsel geldiyse yükle
        if ($request->hasFile('image')) {
            // Eski dosyayı sil (varsa ve gerçekten mevcutsa)
            if (!empty($category->image) && Storage::disk('public')->exists($category->image)) {
                Storage::disk('public')->delete($category->image);
            }

            // Yeni dosyayı kaydet ve alanı güncelle
            $path = $request->file('image')->store('categories', 'public');
            $category->image = $path;
        }

        $category->save();

        return back()->with('success', 'Kategori güncellendi');
    }

    /**
     * Kategori ve bağlı kayıtları sil
     */
    public function destroy($id)
    {
        $category     = Category::withCount('products')->findOrFail($id);
        $productCount = $category->products_count;

        try {
            DB::transaction(function () use ($category, $id) {
                // SQLite için FK kısıtlarını geçici kapat (diğer sürücüleri etkilemez)
                try { DB::statement('PRAGMA foreign_keys = OFF'); } catch (\Throwable $e) {}

                // Ürün görsellerini sil
                $products = DB::table('products')
                    ->where('category_id', $id)
                    ->whereNotNull('image')
                    ->pluck('image');

                foreach ($products as $imagePath) {
                    if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                        Storage::disk('public')->delete($imagePath);
                    }
                }

                // Bağımlı order_items temizliği
                DB::statement(
                    'DELETE FROM order_items WHERE product_id IN (SELECT id FROM products WHERE category_id = ?)',
                    [$id]
                );

                // Ürünleri sil
                DB::table('products')->where('category_id', $id)->delete();

                // Kategori resmi
                if (!empty($category->image) && Storage::disk('public')->exists($category->image)) {
                    Storage::disk('public')->delete($category->image);
                }

                // Kategori
                $category->delete();

                // FK tekrar aç
                try { DB::statement('PRAGMA foreign_keys = ON'); } catch (\Throwable $e) {}
            });

            $message = $productCount > 0
                ? "Kategori ve {$productCount} adet ürün silindi"
                : 'Kategori silindi';

            return back()->with('success', $message);

        } catch (\Throwable $e) {
            try { DB::statement('PRAGMA foreign_keys = ON'); } catch (\Throwable $ex) {}
            return back()->with('error', 'Kategori silinirken hata oluştu: ' . $e->getMessage());
        }
    }
}
