<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    protected $fillable = ['name', 'image'];

    // API/JSON çıktısına image_url de eklensin
    protected $appends = ['image_url'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    // Her kategori için kullanılabilir bir görsel URL'i üret
    public function getImageUrlAttribute(): string
    {
        $img = $this->image;

        // Boşsa fallback (public/images/gallery/1..6.jpg)
        if (!$img) {
            $ix = ($this->id ?? 0) % 6 + 1;
            return asset("images/gallery/{$ix}.jpg");
        }

        // Tam URL geldiyse
        if (str_starts_with($img, 'http')) {
            return $img;
        }

        // Kökten başlayan bir path geldiyse
        if (str_starts_with($img, '/')) {
            return $img;
        }

        // Storage (public) içinde categories klasörüne kaydediyorsanız:
        if (Storage::disk('public')->exists("categories/{$img}")) {
            return Storage::url("categories/{$img}");
        }

        // Son çare public/images altı
        return asset("images/{$img}");
    }
}
