@extends('layouts.admin')

@section('title', 'Satış Raporu Detayı')

@section('page-header')
<div class="d-flex justify-content-between align-items-center">
  <div>
    <h1 class="page-title mb-1">Satış Raporu Detayı</h1>
    <p class="text-muted mb-0">
      Tarih: <strong>{{ \Carbon\Carbon::parse($dailyReport->date)->format('d.m.Y') }}</strong>
    </p>
  </div>
  <div>
    <div class="btn-group btn-group-sm" role="group">
      <a href="{{ route('admin.reports.sales') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Geri
      </a>
      <a href="{{ route('admin.reports.sales.export', [$dailyReport->id, 'pdf']) }}" class="btn btn-outline-danger" title="PDF">
        <i class="bi bi-file-pdf"></i>
      </a>
      <a href="{{ route('admin.reports.sales.export', [$dailyReport->id, 'csv']) }}" class="btn btn-outline-success" title="CSV">
        <i class="bi bi-filetype-csv"></i>
      </a>
    </div>
  </div>
</div>
@endsection

@section('content')
@php
  $totalSales = (float)($report['total_sales'] ?? 0);
  $byMethod = (array)($report['by_method'] ?? []);
  $cash = (float)($byMethod['cash'] ?? 0);
  $card = (float)($byMethod['card'] ?? 0);
@endphp

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small">Toplam Satış</div>
        <div class="fs-4 fw-bold">₺{{ number_format($totalSales, 2, ',', '.') }}</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small">Nakit</div>
        <div class="fs-5 fw-semibold">₺{{ number_format($cash, 2, ',', '.') }}</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small">Kart</div>
        <div class="fs-5 fw-semibold">₺{{ number_format($card, 2, ',', '.') }}</div>
      </div>
    </div>
  </div>
</div>

<div class="action-card">
  <h5 class="mb-3"><i class="bi bi-list-check me-2"></i>Geçmiş Siparişler</h5>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Masa</th>
          <th>Müşteri</th>
          <th>Durum</th>
          <th class="text-end">Toplam</th>
          <th class="text-end">Ödenen</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse(($report['past_orders'] ?? []) as $po)
          <tr>
            <td>{{ $po['table_name'] ?? '-' }}</td>
            <td>{{ $po['customer_name'] ?? '-' }}</td>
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
              @endphp
              <span class="status-text status-{{ $st ?: 'muted' }}">{{ $tr }}</span>
            </td>
            <td class="text-end">₺{{ number_format((float)($po['total_amount'] ?? 0), 2, ',', '.') }}</td>
            <td class="text-end">₺{{ number_format((float)($po['paid_total'] ?? 0), 2, ',', '.') }}</td>
            <td class="text-end">
              <details>
                <summary class="btn btn-sm btn-outline-primary">Detay</summary>
                <div class="mt-2">
                  <div class="small text-muted mb-1">Ödemeler</div>
                  <ul>
                    @foreach(($po['payments'] ?? []) as $p)
                      <li>
                        {{ $p['method'] === 'cash' ? 'nakit' : ($p['method'] === 'card' ? 'kart' : ($p['method'] ?? '-')) }}
                        - ₺{{ number_format((float)($p['amount'] ?? 0), 2, ',', '.') }}
                      </li>
                    @endforeach
                  </ul>
                </div>
              </details>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center text-muted py-4">Kayıt bulunamadı</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
