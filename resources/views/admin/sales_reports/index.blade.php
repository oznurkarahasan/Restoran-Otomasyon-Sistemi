@extends('layouts.admin')

@section('title', 'Satış Raporları')

@section('page-header')
<div class="d-flex justify-content-between align-items-center">
  <div>
    <h1 class="page-title mb-1">Satış Raporları</h1>
    <p class="text-muted mb-0">Gün sonu raporlarının listesi</p>
  </div>
</div>
@endsection

@section('content')
<div class="row g-3 mb-3">
  <div class="col-12 col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <div class="text-muted small">Bugün (Canlı)</div>
          <div class="fs-4 fw-bold">₺{{ number_format((float)($liveReport['total_sales'] ?? 0), 2, ',', '.') }}</div>
          <div class="small text-muted mt-1">
            @php $bm=(array)($liveReport['by_method'] ?? []); @endphp
            Nakit: ₺{{ number_format((float)($bm['cash'] ?? 0), 2, ',', '.') }} · Kart: ₺{{ number_format((float)($bm['card'] ?? 0), 2, ',', '.') }}
          </div>
        </div>
        <div class="btn-group btn-group-sm" role="group">
          <a href="{{ route('admin.reports.sales.live.export', ['pdf']) }}" class="btn btn-outline-danger" title="PDF">
            <i class="bi bi-file-pdf"></i>
          </a>
          <a href="{{ route('admin.reports.sales.live.export', ['csv']) }}" class="btn btn-outline-success" title="CSV">
            <i class="bi bi-filetype-csv"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="action-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Gün Sonu Raporları</h5>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tarih</th>
          <th class="text-end">Toplam Satış</th>
          <th class="text-end">Nakit</th>
          <th class="text-end">Kart</th>
          <th class="text-end">İndirim</th>
          <th class="text-end">İşlemler</th>
        </tr>
      </thead>
      <tbody>
        @forelse($reports as $r)
          @php
            $report = json_decode($r->report_data, true) ?: [];
            $total = (float)($report['total_sales'] ?? 0);
            $byMethod = (array)($report['by_method'] ?? []);
            $cash = (float)($byMethod['cash'] ?? 0);
            $card = (float)($byMethod['card'] ?? 0);
            $orderDiscounts = 0.0;
            if (!empty($report['past_orders'])) {
              foreach ($report['past_orders'] as $po) {
                $orderDiscounts += (float)($po['order_discount'] ?? 0);
                foreach ((array)($po['items'] ?? []) as $_it) {
                  foreach ((array)($_it['discounts'] ?? []) as $_d) {
                    $orderDiscounts += (float) ($_d['amount'] ?? 0);
                  }
                }
              }
            }
          @endphp
          <tr>
            <td>
              <strong>{{ \Carbon\Carbon::parse($r->date)->format('d.m.Y') }}</strong>
              <div class="text-muted small">{{ \Carbon\Carbon::parse($r->created_at)->format('H:i') }}</div>
            </td>
            <td class="text-end fw-semibold">₺{{ number_format($total, 2, ',', '.') }}</td>
            <td class="text-end">₺{{ number_format($cash, 2, ',', '.') }}</td>
            <td class="text-end">₺{{ number_format($card, 2, ',', '.') }}</td>
            <td class="text-end text-danger">-₺{{ number_format($orderDiscounts, 2, ',', '.') }}</td>
            <td class="text-end">
              <div class="btn-group btn-group-sm" role="group">
                <a href="{{ route('admin.reports.sales.show', $r->id) }}" class="btn btn-outline-primary">Detay</a>
                <a href="{{ route('admin.reports.sales.export', [$r->id, 'pdf']) }}" class="btn btn-outline-danger" title="PDF">
                  <i class="bi bi-file-pdf"></i>
                </a>
                <a href="{{ route('admin.reports.sales.export', [$r->id, 'csv']) }}" class="btn btn-outline-success" title="CSV">
                  <i class="bi bi-filetype-csv"></i>
                </a>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-center text-muted py-4">
              <i class="bi bi-clipboard-data fs-1 opacity-25 d-block mb-2"></i>
              Kayıtlı rapor bulunamadı
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-3">
    {{ $reports->links() }}
  </div>
</div>
@endsection
