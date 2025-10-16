<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'cashier_id',
        'cashier_name',
        'total_sales',
        'cash_total',
        'total_discounts',
        'payment_methods',
        'product_stats',
        'report_data',
        'open_orders_count',
        'completed_orders_count',
        'cancelled_orders_count',
        'status',
        'closed_at',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'total_sales' => 'decimal:2',
        'cash_total' => 'decimal:2',
        'total_discounts' => 'decimal:2',
        'payment_methods' => 'array',
        'product_stats' => 'array',
        'report_data' => 'array',
        'open_orders_count' => 'integer',
        'completed_orders_count' => 'integer',
        'cancelled_orders_count' => 'integer',
        'closed_at' => 'datetime',
    ];

    /**
     * Kasiyer ilişkisi
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Formatlı toplam satış
     */
    public function getFormattedTotalSalesAttribute(): string
    {
        return '₺' . number_format($this->total_sales, 2, ',', '.');
    }

    /**
     * Formatlı nakit toplam
     */
    public function getFormattedCashTotalAttribute(): string
    {
        return '₺' . number_format($this->cash_total, 2, ',', '.');
    }

    /**
     * Formatlı toplam indirim
     */
    public function getFormattedTotalDiscountsAttribute(): string
    {
        return '₺' . number_format($this->total_discounts, 2, ',', '.');
    }

    /**
     * En çok satan ürün
     */
    public function getTopProductAttribute()
    {
        if (empty($this->product_stats)) {
            return null;
        }

        $products = collect($this->product_stats)->sortByDesc('qty');

        return $products->first();
    }

    /**
     * Ödeme türü yüzdeleri
     */
    public function getPaymentPercentagesAttribute(): array
    {
        if (empty($this->payment_methods)) {
            return [];
        }

        $total = array_sum($this->payment_methods);

        if ($total == 0) {
            return [];
        }

        $percentages = [];
        foreach ($this->payment_methods as $method => $amount) {
            $percentages[$method] = [
                'amount' => $amount,
                'percentage' => round(($amount / $total) * 100, 1),
                'formatted_amount' => '₺' . number_format($amount, 2, ',', '.'),
            ];
        }

        return $percentages;
    }

    /**
     * Rapor durumu badge rengi
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'open' => 'bg-warning',
            'closed' => 'bg-success',
            default => 'bg-secondary',
        };
    }

    /**
     * Rapor durumu metni
     */
    public function getStatusTextAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Açık',
            'closed' => 'Kapalı',
            default => 'Bilinmiyor',
        };
    }

    /**
     * Scope: Belirli tarih aralığı
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    /**
     * Scope: Kapalı raporlar
     */
    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    /**
     * Scope: Açık raporlar
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope: Belirli kasiyer
     */
    public function scopeForCashier($query, $cashierId)
    {
        return $query->where('cashier_id', $cashierId);
    }

    /**
     * Toplam gelir hesapla (tüm raporlar için)
     */
    public static function totalRevenue($startDate = null, $endDate = null)
    {
        $query = static::query()->where('status', 'closed');

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return $query->sum('total_sales');
    }

    /**
     * En başarılı günü bul
     */
    public static function bestDay($startDate = null, $endDate = null)
    {
        $query = static::query()->where('status', 'closed');

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return $query->orderByDesc('total_sales')->first();
    }

    /**
     * Ortalama günlük satış
     */
    public static function averageDailySales($startDate = null, $endDate = null)
    {
        $query = static::query()->where('status', 'closed');

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return $query->avg('total_sales') ?? 0;
    }

    /**
     * Aylık özet rapor
     */
    public static function monthlySummary($year, $month)
    {
        $reports = static::query()
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->where('status', 'closed')
            ->get();

        return [
            'total_sales' => $reports->sum('total_sales'),
            'total_cash' => $reports->sum('cash_total'),
            'total_discounts' => $reports->sum('total_discounts'),
            'days_count' => $reports->count(),
            'average_daily' => $reports->avg('total_sales') ?? 0,
            'best_day' => $reports->sortByDesc('total_sales')->first(),
            'worst_day' => $reports->sortBy('total_sales')->first(),
        ];
    }
}