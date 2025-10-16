<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    protected $fillable = [
        'name',
        'token',
        'qr_code_path',
        'status',
        'waiter_id'
    ];

    public function orders()
    {
        return $this->hasMany(\App\Models\Order::class);
    }
    public function active_order()
    {
        return $this->hasOne(Order::class, 'table_id', 'id')
            ->whereNotIn('status', ['paid', 'cancelled']) // ödenmiş ve iptal edilmiş siparişleri hariç tut
            ->latest();
    }

    /**
     * Masaya atanan garson
     */
    public function waiter()
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    /**
     * Masanın durumunu sipariş durumuna göre güncelle
     */
    public function updateStatusBasedOnOrders()
    {
        // Aktif siparişleri kontrol et (paid ve cancelled hariç)
        $hasActiveOrder = $this->orders()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->exists();
        
        if ($hasActiveOrder) {
            // Aktif sipariş varsa masa dolu
            $this->status = 'occupied';
        } else {
            // Aktif sipariş yoksa masa boş
            $this->status = 'empty';
        }
        
        $this->save();
        return $this->status;
    }

}
