<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class OrderItem extends Model
{
    // Kalem durumları (mutfak akışı için)
    public const STATUS_PENDING   = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_DELIVERED = 'delivered';

    protected $fillable = [
    'order_id',
    'product_id',
    'quantity',
    'price',
    'line_total',
    'status',         // <- eklendi
    'cancel_reason',
    'customer_uuid',
    'guest_name',
    'note',           // varsa not gelsin, yoksa etkisi yok
];

    protected $casts = [
        'price'      => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

// create sırasında garanti altına al
// create sırasında garanti altına al (kolon VARSA set et)
protected static function booted()
{
    static::creating(function (self $m) {
        if (Schema::hasColumn($m->getTable(), 'status')) {
            $m->status = $m->status ?: self::STATUS_PENDING;
        } else {
            unset($m->status);
        }
    });
}

    /**
     * Bu kalem değiştiğinde ilgili Order.updated_at otomatik güncellensin.
     * (Dashboard'da updated_at'e göre sıralama için kritik)
     */
    protected $touches = ['order'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    public function product(): BelongsTo
    {
        // order_items.product_id -> products.id
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }
}
