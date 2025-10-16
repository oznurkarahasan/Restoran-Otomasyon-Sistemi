<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        // Kanal: takeaway | delivery (default: takeaway)
        $channel = $request->query('channel', 'takeaway');
        if (! in_array($channel, ['takeaway','delivery','dine_in'], true)) {
            $channel = 'takeaway';
        }

        // QR simülasyonu: oturumda seçili kanal
        Session::put('order_channel', $channel);

        // Burada menü öğelerini DB'den çekip gönderebilirsin
        // $products = Product::active()->get();

        return view('customer.menu.index', [
            'channel' => $channel,
            // 'products' => $products,
        ]);
    }
}
