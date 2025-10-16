<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;


class Product extends Model
{
    protected $fillable = [
        'name','price','category_id',
        'stock_quantity','min_stock_level','max_stock_level',
        'description','is_active','image_path'
    ];

    protected $appends = ['image_url']; // her serialize'da eklensin

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Stok durumu kontrolü
     */
    public function isLowStock()
    {
        return $this->stock_quantity <= $this->min_stock_level;
    }

    /**
     * Kritik stok durumu (stok bitti)
     */
    public function isOutOfStock()
    {
        return $this->stock_quantity <= 0;
    }

    /**
     * Stok azaltma
     */
    public function decreaseStock($quantity)
    {
        if ($this->stock_quantity >= $quantity) {
            $this->stock_quantity -= $quantity;
            $this->save();
            return true;
        }
        return false;
    }

    /**
     * Stok artırma
     */
    public function increaseStock($quantity)
    {
        $this->stock_quantity += $quantity;
        $this->save();
        return true;
    }

    /**
     * Düşük stoklu ürünleri getir
     */
    public static function getLowStockProducts()
    {
        return self::whereRaw('stock_quantity <= min_stock_level')
            ->where('is_active', true)
            ->get();
    }

    /**
     * Stok durumu badge rengi
     */
    public function getStockStatusAttribute()
    {
        if ($this->isOutOfStock()) {
            return 'danger';
        } elseif ($this->isLowStock()) {
            return 'warning';
        } else {
            return 'success';
        }
    }

    /**
     * Stok durumu metni
     */
    public function getStockStatusTextAttribute()
    {
        if ($this->isOutOfStock()) {
            return 'Stok Bitti';
        } elseif ($this->isLowStock()) {
            return 'Düşük Stok';
        } else {
            return 'Stokta';
        }
    }

    public function getImageUrlAttribute(): string
    {
        // 1) Veriden ham yol/URL oku (kolon adın farklıysa ekle)
        $raw = $this->image_path
            ?: $this->image
            ?: $this->photo_path
            ?: $this->photo;

        // 2) Hiç yoksa: placeholder
        if (!$raw) {
            return asset('images/placeholder-product.png');
        }

        // 3) Zaten tam URL ise direkt döndür
        if (preg_match('~^https?://~i', $raw)) {
            return $raw;
        }

        // 4) Başındaki eğik çizgileri temizle
        $raw = ltrim($raw, '/');

        // 5) "public/…" şeklinde kaydedilmişse storage/...’a çevir
        if (str_starts_with($raw, 'public/')) {
            $raw = preg_replace('#^public/#', 'storage/', $raw);
            return asset($raw); // asset('storage/…')
        }

        // 6) Zaten "storage/…" diye kaydedilmişse olduğu gibi ver
        if (str_starts_with($raw, 'storage/')) {
            return asset($raw);
        }

        // 7) Diğer tüm yerlerde: storage disk altı varsay
        return asset('storage/'.$raw);
    }


}
