@extends('layouts.cashier')

@section('title', 'Gün Sonu Raporu')

@section('content')
    <div class="container-fluid py-3 py-md-4">
        <!-- Header -->
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3 mb-md-4 gap-2">
                <h4 class="mb-0 fw-bold text-dark">
                    <i class="bi bi-clipboard-data me-2"></i>Detaylı Gün Sonu Raporu
                </h4>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <form action="{{ route('cashier.end-day') }}" method="POST" onsubmit="return confirm('Günü kapatmak istediğinize emin misiniz?');">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-check2-circle"></i> Günü Kapat
                        </button>
                    </form>
                    <a href="{{ route('cashier.reports.day', ['export' => 'pdf']) }}" class="btn btn-danger btn-sm">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <a href="{{ route('cashier.reports.day', ['export' => 'excel']) }}" class="btn btn-success btn-sm">
                        <i class="bi bi-file-excel"></i> Excel
                    </a>
                
                    <a href="{{ route('cashier.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Geri
                    </a>
                </div>
            </div>

            <!-- Özet Kartlar -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #667eea !important;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small">Toplam Satış</span>
                                <i class="bi bi-cash-stack text-primary fs-4"></i>
                            </div>
                            <h4 class="mb-0 fw-bold">₺{{ number_format((float) ($report['total_sales'] ?? 0), 2, ',', '.') }}</h4>
                            <small class="text-success"><i class="bi bi-graph-up"></i> Bugün</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #f5576c !important;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="text-muted small">Nakit Kasa</span>
                                <i class="bi bi-wallet2 text-danger fs-4"></i>
                            </div>
                            <h4 class="mb-0 fw-bold">₺{{ number_format((float) ($report['cash_total'] ?? 0), 2, ',', '.') }}</h4>
@php
    $totalSales = $report['total_sales'] ?? 0;
    $cashTotal = $report['cash_total'] ?? 0;
    $cashPercent = $totalSales > 0 ? round(($cashTotal / $totalSales) * 100) : 0;
@endphp

<small class="text-muted">{{ $cashPercent }}% Nakit</small>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #00f2fe !important;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small">Açık Masa</span>
<i class="bi bi-hourglass-split text-info fs-4"></i>
</div>

<h4 class="mb-0 fw-bold">{{ (int) ($report['open_tables_count'] ?? 0) }}</h4>

                        </div>
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ffc107 !important;">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small">Toplam Sipariş</span>
<i class="bi bi-receipt text-warning fs-4"></i>
</div>
<h4 class="mb-0 fw-bold">{{ (int) ($report['total_orders_today'] ?? 0) }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Toplam Satış ve Ödeme Türleri -->
                <div class="col-12 col-lg-6" id="total-sales">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white fw-semibold">
                            <i class="bi bi-cash-coin me-1"></i> Satış ve Ödeme Türleri Dağılımı
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold">Toplam Satış Tutarı</span>
                                    <span class="fs-4 fw-bold text-primary">₺{{ number_format((float) ($report['total_sales'] ?? 0), 2, ',', '.') }}</span>
                                </div>
                                <hr>
                                @foreach($report['by_method'] ?? [] as $method => $amount)
                                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                        <div>
                                            <i class="bi bi-{{ $method == 'cash' ? 'cash' : ($method == 'card' ? 'credit-card' : 'wallet2') }} me-2"></i>
                                            <span class="text-capitalize">
    {{ $method === 'cash' ? 'nakit'
        : ($method === 'card' ? 'kart'
        : ($method === 'meal' ? 'yemek kartı'
        : ($method === 'qr' ? 'qr' : $method))) }}
</span>                                        </div>
                                        <span class="fw-semibold">₺{{ number_format((float) $amount, 2, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div style="max-height: 300px;">
                                <canvas id="paymentChart"></canvas>
                            </div>
                        </div>
                    </div>
                    
                </div>
                <!-- Açık Siparişler -->
                <div class="col-12 col-lg-4" id="open-orders">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-list-check me-1"></i> Açık Siparişler</span>
@php $openOrders = $report['open_orders'] ?? []; @endphp
<span class="badge bg-white text-success">{{ count($openOrders) }}</span>

                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table align-middle table-hover mb-0 table-wide">
                                <thead class="table-light">
    <tr>
        <th class="ps-3">Masa</th>
        <th>Müşteri</th>
        <th class="text-end pe-3">Toplam</th>
        <th>Durum</th>
    </tr>
</thead>
<tbody>
    @forelse(($report['open_orders'] ?? []) as $o)
        <tr>
            <td class="ps-3">
                <span class="fw-semibold">{{ $o['table_name'] ?? '-' }}</span>
            </td>
            <td>{{ !empty($o['customer_name']) ? $o['customer_name'] : '-' }}</td>
            <td class="text-end pe-3 fw-semibold">
                ₺{{ number_format((float) ($o['total_amount'] ?? 0), 2, ',', '.') }}
            </td>
            <td>
                @php
                    $st = strtolower((string) ($o['status'] ?? ''));
                    $tr = match ($st) {
                        'pending' => 'Bekliyor',
                        'preparing' => 'Hazırlanıyor',
                        'ready' => 'Hazır',
                        'delivered' => 'Teslim edildi',
                        'paid' => 'Ödendi',
                        'cancelled' => 'İptal edildi',
                        'refunded' => 'İade edildi',
                        default => '—',
                    };
                    $cls = match ($st) {
                        'pending' => 'status-pending',
                        'preparing' => 'status-preparing',
                        'ready' => 'status-ready',
                        'delivered' => 'status-delivered',
                        'paid' => 'status-paid',
                        'cancelled' => 'status-cancelled',
                        'refunded' => 'status-refunded',
                        default => 'status-muted',
                    };
                @endphp
                <span class="status-text {{ $cls }}">{{ $tr }}</span>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="4" class="text-center text-muted py-4">
                <i class="bi bi-check-circle fs-1 text-success d-block mb-2"></i>
                Açık sipariş yok
            </td>
        </tr>
    @endforelse
</tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Satılan Ürünler -->
                <div class="col-12 col-lg-8" id="top-products">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-warning text-dark fw-semibold d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-list-ul me-1"></i> Satılan Ürünler</span>
                        <span class="badge bg-dark">{{ count($report['product_stats'] ?? []) }} Ürün</span>
                        </div>
                        <div class="card-body">
                            
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center">#</th>
                                            <th>Ürün Adı</th>
                                            <th class="text-center">Miktar</th>
                                            <th class="text-end">Toplam Gelir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($report['product_stats'] ?? [] as $index => $product)
                                            <tr>
                                                <td class="text-center">
                                                    @if($index < 3)
                                                        <i class="bi bi-trophy-fill text-warning"></i>
                                                    @else
                                                        {{ $index + 1 }}
                                                    @endif
                                                </td>
                                                <td class="fw-semibold">{{ $product['name'] ?? 'Ürün' }}</td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary">{{ $product['qty'] ?? 0 }} Adet</span>
                                                </td>
                                                <td class="text-end fw-semibold">₺{{ number_format((float) ($product['revenue'] ?? 0), 2, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">
                                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                                    Henüz satış yapılmamış
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
<!-- Geçmiş Siparişler -->
<div class="col-12" id="past-orders">
    <div class="card shadow-sm h-100">
        <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-1"></i> Geçmiş Siparişler</span>
            @php $pastOrders = $report['past_orders'] ?? []; @endphp
            <span class="badge bg-white text-secondary">{{ count($pastOrders) }}</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Masa</th>
                            <th>Müşteri</th>
                            <th>Garson</th>
                            <th>Durum</th>
                            <th class="text-end">Toplam</th>
                            <th class="text-end">Ödenen</th>
                            <th class="text-end pe-3">Sipariş Detay</th>
                            </tr>
                    </thead>
                    <tbody>
                        @forelse($pastOrders as $po)
                            <tr data-bs-toggle="collapse" data-bs-target="#po-{{ $po['id'] }}" style="cursor:pointer;">
                                <td>{{ $po['table_name'] ?? '-' }}</td>
                                <td>{{ $po['customer_name'] ?: '-' }}</td>
                                <td>{{ $po['waiter_name'] ?: '-' }}</td>
                                <td>
                                    @php
                                        $st = strtolower((string) ($po['status'] ?? ''));
                                        $tr = match ($st) {
                                            'paid' => 'Ödendi',
                                            'delivered' => 'Teslim edildi',
                                            'cancelled' => 'İptal edildi',
                                            'refunded' => 'İade edildi',
                                            'pending' => 'Bekliyor',
                                            'preparing' => 'Hazırlanıyor',
                                            'ready' => 'Hazır',
                                            default => '—',
                                        };
                                        $cls = match ($st) {
                                            'paid' => 'status-paid',
                                            'delivered' => 'status-delivered',
                                            'cancelled' => 'status-cancelled',
                                            'refunded' => 'status-refunded',
                                            'pending' => 'status-pending',
                                            'preparing' => 'status-preparing',
                                            'ready' => 'status-ready',
                                            default => 'status-muted',
                                        };
                                    @endphp
                                    <span class="status-text {{ $cls }}">{{ $tr }}</span>
                                </td>
                                <td class="text-end">₺{{ number_format((float) ($po['total_amount'] ?? 0), 2, ',', '.') }}</td>
                                <td class="text-end">₺{{ number_format((float) ($po['paid_total'] ?? 0), 2, ',', '.') }}</td>
                                <td class="text-end pe-3">
                                    <button class="btn btn-sm btn-outline-primary"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#po-{{ $po['id'] }}">
                                        Detay
                                    </button>
                                </td>
                            </tr>
                            <tr class="collapse bg-light" id="po-{{ $po['id'] }}">
                                <td colspan="8" class="p-3">
                                    <div class="row g-3">
                                        <div class="col-12 col-lg-7">
                                            <div class="fw-semibold mb-2"><i class="bi bi-basket me-1"></i> Ürünler</div>
                                            <div class="table-responsive">
                                                <table class="table mb-0 table-wide">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Ürün</th>
                                                            <th class="text-center">Adet</th>
                                                            <th class="text-end">Birim Fiyat</th>
                                                            <th class="text-end">Tutar</th>
                                                            <th class="text-end">İndirim</th>
                                                            <th class="text-end">Toplam Tutar</th>
                                                            <th>Durum</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse(($po['items'] ?? []) as $it)
                                                            <tr>
                                                                <td class="fw-semibold">{{ $it['product_name'] ?? '-' }}</td>
                                                                <td class="text-center">{{ (int) ($it['quantity'] ?? 0) }}</td>
                                                                <td class="text-end">₺{{ number_format((float) ($it['price'] ?? 0), 2, ',', '.') }}</td>
                                                                <td class="text-end">₺{{ number_format((float) ($it['pre_total'] ?? 0), 2, ',', '.') }}</td>
                                                                <td class="text-end">
                                                                    @php $dAmt = (float) ($it['discount_amount'] ?? 0); @endphp
                                                                    @if(!empty($it['discounts']) && is_array($it['discounts']))
                                                                        <div class="d-flex flex-column gap-1">
                                                                            @foreach($it['discounts'] as $d)
                                                                                <span class="text-danger small">-₺{{ number_format((float) ($d['amount'] ?? 0), 2, ',', '.') }}
                                                                                    @if(!empty($d['reason']))
                                                                                        <small class="text-muted">({{ $d['reason'] }})</small>
                                                                                    @endif
                                                                                </span>
                                                                            @endforeach
                                                                        </div>
                                                                    @else
                                                                        <span class="text-danger">-₺{{ number_format($dAmt, 2, ',', '.') }}</span>
                                                                    @endif
                                                                </td>
                                                                <td class="text-end fw-semibold">₺{{ number_format((float) ($it['line_total'] ?? 0), 2, ',', '.') }}</td>
                                                                <td>
                                                                    @php
                                                                        $ist = strtolower((string) ($it['status'] ?? ''));
                                                                        $orderSt = strtolower((string) ($po['status'] ?? ''));
                                                                        // Sipariş ödenmişse ve ürün iptal/iade değilse, ürün durumu Ödendi olarak göster
                                                                        if ($orderSt === 'paid' && !in_array($ist, ['cancelled','refunded'], true)) {
                                                                            $ist = 'paid';
                                                                        } elseif (!$ist && $orderSt === 'delivered') {
                                                                            // Alternatif: sipariş teslim edildiyse ve item status boşsa teslim edildi kabul et
                                                                            $ist = 'delivered';
                                                                        }
                                                                        $trItem = match ($ist) {
                                                                            'pending' => 'Bekliyor',
                                                                            'preparing' => 'Hazırlanıyor',
                                                                            'ready' => 'Hazır',
                                                                            'delivered' => 'Teslim edildi',
                                                                            'paid' => 'Ödendi',
                                                                            'cancelled' => 'İptal edildi',
                                                                            'refunded' => 'İade edildi',
                                                                            default => '—'
                                                                        };
                                                                        $clsItem = match ($ist) {
                                                                            'pending' => 'status-pending',
                                                                            'preparing' => 'status-preparing',
                                                                            'ready' => 'status-ready',
                                                                            'delivered' => 'status-delivered',
                                                                            'paid' => 'status-paid',
                                                                            'cancelled' => 'status-cancelled',
                                                                            'refunded' => 'status-refunded',
                                                                            default => 'status-muted',
                                                                        };
                                                                    @endphp
                                                                    <span class="status-text {{ $clsItem }}">{{ $trItem }}</span>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="6" class="text-muted text-center py-3">Ürün kaydı yok</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="3"></th>
                                                            <th class="text-end">Sipariş İndirimi</th>
                                                            <th class="text-end">-₺{{ number_format((float) ($po['order_discount'] ?? 0), 2, ',', '.') }}</th>
                                                            <th></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="col-12 col-lg-5">
                                            <div class="fw-semibold mb-2"><i class="bi bi-receipt me-1"></i> Ödemeler</div>
                                            <ul class="list-group list-group-flush">
                                                @forelse(($po['payments'] ?? []) as $p)
                                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <i class="bi bi-{{ $p['method'] === 'cash' ? 'cash' : ($p['method'] === 'card' ? 'credit-card' : 'wallet2') }} me-2"></i>
                                                            <span class="text-capitalize">
                                                                {{ $p['method'] === 'cash' ? 'nakit'
                                                                    : ($p['method'] === 'card' ? 'kart'
                                                                    : ($p['method'] === 'meal' ? 'yemek kartı'
                                                                    : ($p['method'] === 'qr' ? 'qr' : $p['method']))) }}
                                                            </span>
                                                            @if(!empty($p['is_tip'])) <span class="badge bg-warning ms-2">Bahşiş</span> @endif
                                                            <small class="text-muted ms-2">{{ $p['created_at'] }}</small>
                                                            @if(!empty($p['ref_no']))
                                                                <small class="text-muted d-block">Ref: {{ $p['ref_no'] }}</small>
                                                            @endif
                                                        </div>
                                                        <span class="fw-semibold">₺{{ number_format((float) ($p['amount'] ?? 0), 2, ',', '.') }}</span>
                                                    </li>
                                                @empty
                                                    <li class="list-group-item text-muted text-center">Ödeme bulunamadı</li>
                                                @endforelse
                                            </ul>
                                            @if(($po['table_extra_payments_count'] ?? 0) > 0)
                                                <div class="mt-3">
                                                    <div class="fw-semibold mb-2">
                                                        <i class="bi bi-receipt-cutoff me-1"></i> Masa Ek Ödemeleri
                                                        <span class="badge bg-secondary ms-1">{{ (int) $po['table_extra_payments_count'] }}</span>
                                                    </div>
                                                    <ul class="list-group list-group-flush">
                                                        @foreach(($po['table_extra_payments'] ?? []) as $tep)
                                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                                <div>
                                                                    <i class="bi bi-wallet2 me-2"></i>
                                                                    <span class="me-2 text-capitalize">
                                                                        {{ ($tep['method'] ?? '') === 'cash' ? 'nakit'
                                                                            : (($tep['method'] ?? '') === 'card' ? 'kart'
                                                                            : (($tep['method'] ?? '') === 'meal' ? 'yemek kartı'
                                                                            : (($tep['method'] ?? '') === 'qr' ? 'qr' : ($tep['method'] ?? '-')))) }}
                                                                    </span>
                                                                    @if(!empty($tep['ref_no']))
                                                                        <small class="text-muted">Sebep: {{ $tep['ref_no'] }}</small>
                                                                    @endif
                                                                    @if(!empty($tep['created_at']))
                                                                        <small class="text-muted ms-2">{{ $tep['created_at'] }}</small>
                                                                    @endif
                                                                </div>
                                                                <span class="fw-semibold">₺{{ number_format((float) ($tep['amount'] ?? 0), 2, ',', '.') }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            @php
                                                // Kalem bazlı indirimleri topla ve sebebe göre grupla
                                                $discountGroups = [];
                                                $discountsTotal = 0.0;
                                                foreach ((array)($po['items'] ?? []) as $_it) {
                                                    foreach ((array)($_it['discounts'] ?? []) as $_d) {
                                                        $amt = (float) ($_d['amount'] ?? 0);
                                                        $reason = trim((string) ($_d['reason'] ?? ''));
                                                        $key = $reason !== '' ? $reason : 'Genel indirim';
                                                        if (!isset($discountGroups[$key])) $discountGroups[$key] = 0.0;
                                                        $discountGroups[$key] += $amt;
                                                        $discountsTotal += $amt;
                                                    }
                                                }
                                                // Sipariş seviyesi indirim varsa ekle
                                                $orderDisc = (float) ($po['order_discount'] ?? 0);
                                                if ($orderDisc > 0) {
                                                    $discountGroups['Sipariş indirimi'] = ($discountGroups['Sipariş indirimi'] ?? 0) + $orderDisc;
                                                    $discountsTotal += $orderDisc;
                                                }
                                            @endphp
                                            @if($discountsTotal > 0)
                                                <div class="mt-3">
                                                    <div class="fw-semibold mb-2">
                                                        <i class="bi bi-percent me-1"></i> Sipariş İndirimleri
                                                        <span class="badge bg-danger ms-1">Toplam: -₺{{ number_format($discountsTotal, 2, ',', '.') }}</span>
                                                    </div>
                                                    <ul class="list-group list-group-flush">
                                                        @foreach($discountGroups as $label => $amt)
                                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                                <span class="text-muted">{{ $label }}</span>
                                                                <span class="text-danger fw-semibold">-₺{{ number_format((float)$amt, 2, ',', '.') }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            @if(($po['extra_payments_count'] ?? 0) > 0)
                                                <div class="mt-3">
                                                    <div class="fw-semibold mb-2">
                                                        <i class="bi bi-plus-circle me-1"></i> Ek Ödemeler
                                                        <span class="badge bg-secondary ms-1">{{ (int) $po['extra_payments_count'] }}</span>
                                                    </div>
                                                    <ul class="list-group list-group-flush">
                                                        @foreach(($po['extra_payments'] ?? []) as $ep)
                                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                                <div>
                                                                    <i class="bi bi-wallet2 me-2"></i>
                                                                    <span class="me-2 text-capitalize">
                                                                        {{ ($ep['method'] ?? '') === 'cash' ? 'nakit'
                                                                            : (($ep['method'] ?? '') === 'card' ? 'kart'
                                                                            : (($ep['method'] ?? '') === 'meal' ? 'yemek kartı'
                                                                            : (($ep['method'] ?? '') === 'qr' ? 'qr' : ($ep['method'] ?? '-')))) }}
                                                                    </span>
                                                                    <small class="text-muted">Sebep: {{ !empty($ep['ref_no']) ? $ep['ref_no'] : '—' }}</small>
                                                                </div>
                                                                <span class="fw-semibold">₺{{ number_format((float) ($ep['amount'] ?? 0), 2, ',', '.') }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            @if(($po['cancelled_items_count'] ?? 0) > 0)
                                                <div class="mt-3">
                                                    <div class="fw-semibold mb-2"><i class="bi bi-x-octagon me-1"></i> İptal Edilen Ürünler <span class="badge bg-danger ms-1">{{ (int) $po['cancelled_items_count'] }}</span></div>
                                                    <ul class="list-group list-group-flush">
                                                        @foreach(($po['cancelled_items'] ?? []) as $ci)
                                                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                                                <span>{{ $ci['product_name'] ?? '-' }} ({{ (int) ($ci['quantity'] ?? 0) }} adet)</span>
                                                                <span class="text-muted">₺{{ number_format((float) ($ci['pre_total'] ?? 0), 2, ',', '.') }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                            @if(($po['is_cancelled'] ?? false))
                                                <div class="alert alert-danger mt-3 mb-0 py-2">
                                                    <i class="bi bi-x-circle me-1"></i> Bu sipariş iptal edildi.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    Bugün kapatılmış sipariş bulunamadı
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
        <!-- Günü Kapat Modal -->
        <div class="modal fade" id="endDayModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Günü Kapat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning mb-3">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Dikkat!</strong> Bu işlem geri alınamaz.
                        </div>
                        <p>Günü kapatmak istediğinizden emin misiniz?</p>
                        <ul class="small text-muted">
                            <li>Tüm günlük veriler admin paneline kaydedilecek</li>
                            <li>Kasiyer paneli sıfırlanacak</li>
                            <li>Açık siparişler korunacak</li>
                        </ul>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <form action="{{ route('cashier.end-day') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i>Günü Kapat
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @push('scripts')
        <script>
  (function () {
    // Ödeme Türleri Grafiği
    const byMethod = @json($report['by_method'] ?? []);
    const rawLabels = Object.keys(byMethod);
    let dataVals = Object.values(byMethod).map(v => parseFloat(v));

    // Map raw method keys to display labels
    const mapLabel = (l) => (
      l === 'cash' ? 'Nakit'
      : l === 'card' ? 'Kart'
      : l === 'meal' ? 'Yemek Kartı'
      : l === 'qr' ? 'QR'
      : (l?.charAt(0).toUpperCase() + l?.slice(1))
    );

    // If no data today, show a placeholder chart with zeros
    let labels = rawLabels.map(mapLabel);
    if (rawLabels.length === 0) {
      labels = ['Nakit', 'Kart', 'Yemek Kartı', 'QR'];
      dataVals = [0, 0, 0, 0];
    }

    const ctxPay = document.getElementById('paymentChart');
    if (ctxPay) {
      new Chart(ctxPay, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [{
            data: dataVals,
            backgroundColor: ['#198754', '#0d6efd', '#0dcaf0', '#ffc107', '#dc3545'],
            borderWidth: 2,
            borderColor: '#fff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          plugins: {
            legend: {
              position: 'bottom',
              labels: { padding: 15, font: { size: 12 } }
            },
            tooltip: {
              callbacks: {
                label: function (context) {
                  let label = context.label || '';
                  if (label) { label += ': '; }
                  label += '₺' + context.parsed.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                  const total = context.dataset.data.reduce((a, b) => a + b, 0);
                  const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                  label += ' (' + percentage + '%)';
                  return label;
                }
              }
            }
          }
        }
      });
    }
  })();
</script>
        @endpush

        @push('styles')
            <style>
                .card {
                    transition: transform 0.2s, box-shadow 0.2s;
                }

                .card:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
                }

                .table-hover tbody tr:hover {
                    background-color: rgba(0,0,0,0.02);
                    cursor: pointer;
                }

                @media (max-width: 768px) {
                    .display-4 {
                        font-size: 2rem;
                    }

                    .display-5 {
                        font-size: 1.5rem;
                    }

                    h4 {
                        font-size: 1.25rem;
                    }

                    .card-body {
                        padding: 1rem;
                    }

                    .btn-sm {
                        padding: 0.25rem 0.5rem;
                        font-size: 0.8rem;
                    }
                }

                .progress {
                    background-color: #e9ecef;
                }

                .badge {
                    font-weight: 500;
                }

                canvas {
                    max-height: 300px;
                }

                /* Scroll to section smooth */
                html {
                    scroll-behavior: smooth;
                }

                /* Mobile table improvements */
                @media (max-width: 576px) {
                    .table-responsive {
                        font-size: 0.875rem;
                    }

                    .table th,
                    .table td {
                        padding: 0.5rem 0.25rem;
                    }
                }
            </style>
        @endpush
@endsection