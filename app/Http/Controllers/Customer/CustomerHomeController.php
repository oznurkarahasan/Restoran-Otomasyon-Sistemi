<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerHomeController extends Controller
{
    public function index(Request $request)
    {
        $customer = Auth::guard('customer')->user();

        // Örnek: son siparişler
        $orders = $customer?->orders()
            ->latest()
            ->take(10)
            ->get();

        return view('customer.home.index', [
            'customer' => $customer,
            'orders'   => $orders,
        ]);
    }
}
