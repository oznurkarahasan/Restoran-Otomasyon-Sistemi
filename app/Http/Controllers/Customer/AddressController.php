<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AddressController extends Controller
{
    public function index()
    {
        $addresses = Auth::guard('customer')->user()
            ->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return view('customer.address.index', compact('addresses'));
    }

    public function create()
    {
        return view('customer.address.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'     => ['required','string','max:80'],
            'full_name' => ['required','string','max:120'],
            'phone'     => ['required','string','max:30'],
            'line1'     => ['required','string','max:255'],
            'line2'     => ['nullable','string','max:255'],
            'district'  => ['required','string','max:120'],
            'city'      => ['required','string','max:120'],
            'postcode'  => ['nullable','string','max:20'],
            'is_default'=> ['nullable','boolean'],
        ]);

        $customer = Auth::guard('customer')->user();

        if (!empty($data['is_default'])) {
            // Önce mevcut default’u kaldır
            $customer->addresses()->update(['is_default' => false]);
        }

        $customer->addresses()->create($data);

        return redirect()->route('customer.address.index')
            ->with('success','Adres kaydedildi.');
    }

    public function edit(CustomerAddress $address)
    {
        $this->authorizeAddress($address);

        return view('customer.address.edit', compact('address'));
    }

    public function update(Request $request, CustomerAddress $address)
    {
        $this->authorizeAddress($address);

        $data = $request->validate([
            'title'     => ['required','string','max:80'],
            'full_name' => ['required','string','max:120'],
            'phone'     => ['required','string','max:30'],
            'line1'     => ['required','string','max:255'],
            'line2'     => ['nullable','string','max:255'],
            'district'  => ['required','string','max:120'],
            'city'      => ['required','string','max:120'],
            'postcode'  => ['nullable','string','max:20'],
            'is_default'=> ['nullable','boolean'],
        ]);

        if (!empty($data['is_default'])) {
            $address->customer->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
        } else {
            $data['is_default'] = $address->is_default; // değişmeyecekse koru
        }

        $address->update($data);

        return redirect()->route('customer.address.index')
            ->with('success','Adres güncellendi.');
    }

    public function destroy(CustomerAddress $address)
    {
        $this->authorizeAddress($address);

        $address->delete();

        return redirect()->route('customer.address.index')
            ->with('success','Adres silindi.');
    }

    public function makeDefault(CustomerAddress $address)
    {
        $this->authorizeAddress($address);

        $customer = $address->customer;
        $customer->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return redirect()->route('customer.address.index')
            ->with('success','Varsayılan adres olarak ayarlandı.');
    }

    protected function authorizeAddress(CustomerAddress $address): void
    {
        $customerId = Auth::guard('customer')->id();
        abort_if($address->customer_id !== $customerId, 403, 'Bu adrese erişim izniniz yok.');
    }
}
