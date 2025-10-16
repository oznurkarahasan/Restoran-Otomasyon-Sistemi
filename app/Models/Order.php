<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;


class Order extends Model
{
    // ====== Channel sabitleri ======
    public const CHANNEL_DINE_IN  = 'dine_in';
    public const CHANNEL_TAKEAWAY = 'takeaway';
    public const CHANNEL_DELIVERY = 'delivery';

    public const CHANNELS = [
        self::CHANNEL_DINE_IN,
        self::CHANNEL_TAKEAWAY,
        self::CHANNEL_DELIVERY,
    ];

    // ====== Status sabitlerin (sendeki hâl korunuyor) ======
    public const STATUS_PENDING   = 'pending';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_PAID      = 'paid';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED  = 'refunded';

    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PREPARING,
        self::STATUS_READY,
        self::STATUS_DELIVERED,
        self::STATUS_PAID,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    protected $fillable = ['table_id', 'customer_name', 'status', 'payment_status', 'total_amount'];

    // Dışarıdan (ör. controller loglarında) okunabilmesi için public
    public static array $TRANSITIONS = [
        'waiter' => [
            self::STATUS_PENDING   => [self::STATUS_PREPARING, self::STATUS_CANCELLED],
            self::STATUS_PREPARING => [self::STATUS_DELIVERED, self::STATUS_CANCELLED],
            self::STATUS_DELIVERED => [self::STATUS_PAID],
            self::STATUS_PAID      => [],
            self::STATUS_CANCELLED => [],
            self::STATUS_REFUNDED  => [],
        ],
        'admin' => [
            self::STATUS_PENDING   => [self::STATUS_PREPARING, self::STATUS_CANCELLED],
            self::STATUS_PREPARING => [self::STATUS_DELIVERED, self::STATUS_CANCELLED],
            self::STATUS_DELIVERED => [self::STATUS_PAID, self::STATUS_REFUNDED, self::STATUS_CANCELLED],
            self::STATUS_PAID      => [self::STATUS_REFUNDED],
            self::STATUS_CANCELLED => [],
            self::STATUS_REFUNDED  => [],
        ],
        'kitchen' => [
           self::STATUS_PENDING    => [self::STATUS_PREPARING],
           self::STATUS_PREPARING  => [self::STATUS_READY],
           self::STATUS_PREPARING  => [self::STATUS_DELIVERED],
           self::STATUS_DELIVERED  => [],
           self::STATUS_PAID       => [],
           self::STATUS_CANCELLED  => [],
           self::STATUS_REFUNDED   => [],
        ],
    ];

    public function canTransitionTo(string $to, string $role): bool
    {
        $from = (string) $this->status;
        $map = static::$TRANSITIONS[$role] ?? [];
        return in_array($to, $map[$from] ?? [], true);
    }

    // ====== İlişkiler ======
    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class, 'table_id', 'id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function deliveryAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class, 'delivery_address_id', 'id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    public function orderItems(): HasMany
    {
        return $this->items(); // alias
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id', 'id');
    }
}
