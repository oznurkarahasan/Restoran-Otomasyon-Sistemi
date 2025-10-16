<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function show(Request $request)
    {
        $channel = Session::get('order_channel', 'takeaway');

        // Delivery ise müşterinin adreslerini getir
        $addresses = [];
        if ($channel === 'delivery') {
            $addresses = Auth::guard('customer')->user()
                ->addresses()
                ->orderByDesc('is_default')
                ->get();
        }

        // Sepet bilgisi: örnek için session’dan varsayalım
        $cart = Session::get('cart', []); // kendi sepet yapına göre uyarlayın

        return view('customer.checkout.index', [
            'channel'   => $channel,
            'addresses' => $addresses,
            'cart'      => $cart,
        ]);
    }

    public function store(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        $channel  = Session::get('order_channel', 'takeaway');

        // Ortak kurallar
        $rules = [
            'payment_method' => ['required', Rule::in(['online','kapida_kart','kapida_nakit','kasada'])],
            'note'           => ['nullable','string','max:500'],
        ];

        // Kanal bazlı zorunluluklar
        if ($channel === 'delivery') {
            $rules['delivery_address_id'] = [
                'required',
                Rule::exists('customer_addresses', 'id')->where(fn($q) => $q->where('customer_id', $customer->id)),
            ];
        } elseif ($channel === 'takeaway') {
            // Teslim alma zamanı isteğe bağlı; varsa doğrula
            $rules['pickup_time'] = ['nullable','date','after_or_equal:now'];
        } else {
            // dine_in beklemiyoruz ama yine de guard
            $channel = 'takeaway';
        }

        $data = $request->validate($rules);

        // Sepeti örnek kabul: toplam tutar/kalemler vb. (kendi hesaplamanı koy)
        $cart = Session::get('cart', []);
        abort_if(empty($cart), 422, 'Sepet boş olamaz.');

        // Sipariş statüsü (kasa onayı bekleme)
        $status = match ($channel) {
            'delivery' => 'PENDING_DELIVERY_APPROVAL',
            'takeaway' => 'PENDING_TAKEAWAY_APPROVAL',
            default    => 'PENDING_APPROVAL',
        };

        // Örnek order oluşturma (kendi alanlarına göre uyarlayın)
        $order = Order::create([
            'customer_id'         => $customer->id,
            'channel'             => $channel,
            'delivery_address_id' => $data['delivery_address_id'] ?? null,
            'payment_method'      => $data['payment_method'],
            'is_paid'             => false,
            'status'              => $status,
            'note'                => $data['note'] ?? null,
            // 'total'            => $this->calculateTotal($cart),
            // 'items' JSON vb. alanlarınız varsa doldurun
        ]);

        // Sepet -> sipariş kalemleri (örnek)
        // foreach ($cart as $line) {
        //     $order->items()->create([...]);
        // }

        // Sepeti temizle
        Session::forget('cart');

        return redirect()->route('customer.orders.show', $order->id)
            ->with('success', 'Siparişiniz alındı. Kasa onayı bekliyor.');
    }

    // private function calculateTotal(array $cart): int|float { ... }
}
