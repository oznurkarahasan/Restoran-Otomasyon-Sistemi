@extends('layouts.waiter')

@section('title', 'Masa Yönetimi')

@section('header_actions')
  <div class="d-flex gap-2">
    @if(isset($activeCalls) && $activeCalls->count() > 0)
      <a href="{{ route('waiter.calls') }}" class="btn btn-sm btn-danger position-relative">
        <i class="bi bi-bell me-1"></i> 
        <span class="d-none d-sm-inline">Çağrılar</span>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark">
          {{ $activeCalls->count() }}
        </span>
      </a>
    @else
      <a href="{{ route('waiter.calls') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-bell me-1"></i> 
        <span class="d-none d-sm-inline">Çağrılar</span>
      </a>
    @endif
    <button onclick="location.reload()" class="btn btn-sm btn-ghost">
      <i class="bi bi-arrow-clockwise me-1"></i> 
      <span class="d-none d-sm-inline">Yenile</span>
    </button>
  </div>
@endsection

@section('content')
  <style>
    /* Waiter dashboard: orange badge for "ready" */
    .bg-orange { background-color: #fd7e14 !important; }
    .badge.bg-orange { color: #212529 !important; }
  </style>
  @php
    $statusMap = [
      'pending'    => 'Sipariş Bekliyor',
      'preparing'  => 'Hazırlanıyor',
      'delivered'  => 'Teslim Edildi',
      'paid'       => 'Ödendi',
    ];
    
    // Hızlı istatistikler
    $totalTables = $tables ? count($tables) : 0;
    $activeTables = $tables ? collect($tables)->where('active_order')->count() : 0;
    $pendingOrders = $tables ? collect($tables)->where('active_order.status', 'pending')->count() : 0;
    $preparingOrders = $tables ? collect($tables)->where('active_order.status', 'preparing')->count() : 0;
  @endphp

  {{-- auto-refresh meta --}}
<div id="waiterDigestMeta" style="display:none"
     data-digest="{{ md5( ($activeOrders->count() ?? 0).'|'.($pendingOrders ?? 0).'|'.($preparingOrders ?? 0) ) }}"
     data-url="{{ route('waiter.dashboard.digest') }}">
</div>
  {{-- Hızlı İstatistikler (tek kutu) --}}
  <div class="stat-card stats-bar mb-4">
    <div class="stats-item">
      <div class="stat-number text-primary">{{ $totalTables }}</div>
      <div class="stat-label">Toplam Masa</div>
    </div>
    <div class="stats-divider"></div>
    <div class="stats-item">
      <div class="stat-number text-success">{{ $activeTables }}</div>
      <div class="stat-label">Aktif Masa</div>
    </div>
    <div class="stats-divider"></div>
    <div class="stats-item">
      <div class="stat-number text-danger">{{ $pendingOrders }}</div>
      <div class="stat-label">Bekleyen Sipariş</div>
    </div>
    <div class="stats-divider"></div>
    <div class="stats-item">
      <div class="stat-number text-warning">{{ $preparingOrders }}</div>
      <div class="stat-label">Hazırlanan Sipariş</div>
    </div>
  </div>

  {{-- Filtre / Arama --}}
  <div class="filter-bar">
  <form id="waiterFilterForm" method="GET" action="{{ route('waiter.dashboard') }}" class="row g-3 align-items-end">
      <div class="col-12 col-md-6">
        <label for="search" class="form-label fw-semibold">Masa Ara</label>
        <input type="text" id="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Masa adı veya numarası...">
      </div>
      <div class="col-6 col-md-3">
        <label for="status" class="form-label fw-semibold">Durum Filtresi</label>
        <select id="status" name="status" class="form-select">
          <option value="">Tüm Durumlar</option>
          <option value="pending" @selected(request('status')==='pending')>Sipariş Bekliyor</option>
          <option value="preparing" @selected(request('status')==='preparing')>Hazırlanıyor</option>
          <option value="delivered" @selected(request('status')==='delivered')>Teslim Edildi</option>
          <option value="paid" @selected(request('status')==='paid')>Ödendi</option>
        </select>
      </div>
      <!-- Filtrele butonu kaldırıldı; otomatik tetiklenecek -->
    </form>
  </div>

  @if(isset($tables) && count($tables))
    {{-- Masa Kartları Grid --}}
    <div class="table-grid row g-3">
      @foreach($tables as $table)
        @php
          $orderStatus = $table->active_order ? $table->active_order->status : 'empty';
          $statusClass = 'status-' . $orderStatus;
        @endphp
        
        <div class="col-6 col-md-4 col-lg-3">
          <div class="table-card {{ $statusClass }}" onclick="window.location.href='{{ url('/waiter/table/' . $table->id) }}'">
            
            {{-- Header --}}
            <div class="table-card-header">
              <div class="d-flex align-items-center">
                <span class="status-indicator {{ $orderStatus }}"></span>
                <h6 class="mb-0 fw-semibold text-truncate">{{ $table->name }}</h6>
              </div>
              <i class="bi bi-arrow-right text-muted"></i>
            </div>

            {{-- Body --}}
            <div class="table-card-body">
              @if($table->active_order)
                @php $order = $table->active_order; @endphp
                
                {{-- Durum Badge --}}
                @switch($order->status)
                  @case('pending')
                    <span class="badge bg-danger mb-2">
                      <i class="bi bi-exclamation-triangle me-1"></i>
                      {{ $statusMap[$order->status] }}
                    </span>
                    @break
                  @case('preparing')
                    <span class="badge bg-warning text-dark mb-2">
                      <i class="bi bi-hourglass-split me-1"></i>
                      {{ $statusMap[$order->status] }}
                    </span>
                    @break
                  @case('delivered')
                    <span class="badge bg-success mb-2">
                      <i class="bi bi-check-circle me-1"></i>
                      {{ $statusMap[$order->status] }}
                    </span>
                    @break
                  @case('paid')
                    <span class="badge bg-secondary mb-2">
                      <i class="bi bi-credit-card me-1"></i>
                      {{ $statusMap[$order->status] }}
                    </span>
                    @break
                @endswitch

                {{-- Sipariş Bilgileri --}}
                <div class="small text-muted mb-2">
                  <div class="d-flex align-items-center mb-1">
                    <i class="bi bi-person-badge me-1"></i>
                    <span class="fw-semibold">{{ $order->customer_name ?? ('Sipariş #' . $order->id) }}</span>
                  </div>
                  <div class="d-flex align-items-center mb-1">
                    <i class="bi bi-clock me-1"></i>
                    <span>{{ $order->created_at->diffForHumans() }}</span>
                  </div>
                  @php $sum = $table->active_total_amount ?? 0; @endphp
                  @if($sum > 0)
                  <div class="d-flex align-items-center">
                    <i class="bi bi-currency-exchange me-1"></i>
                    <span class="fw-semibold">Toplam: {{ number_format($sum, 2) }} ₺</span>
                  </div>
                  @endif
                </div>
                
              @else
                <span class="badge bg-light text-dark mb-2">
                  <i class="bi bi-circle me-1"></i>
                  Boş Masa
                </span>
                <div class="small text-muted">
                  Aktif sipariş bulunmuyor
                </div>
              @endif
            </div>

            {{-- Footer --}}
            <div class="table-card-footer">
              <div class="d-grid">
                <span class="btn btn-outline-primary btn-sm">
                  <i class="bi bi-arrow-right-circle me-1"></i>
                  Detayları Görüntüle
                </span>
              </div>
            </div>
            
          </div>
        </div>
      @endforeach
    </div>
  @else
    <div class="text-center py-5">
      <i class="bi bi-inbox display-1 text-muted mb-3"></i>
      <h5 class="text-muted">Kayıtlı masa bulunamadı</h5>
      <p class="text-muted">Henüz hiç masa eklenmemiş veya filtreleme kriterlerinize uygun masa yok.</p>
    </div>
  @endif

{{-- Tüm Aktif Siparişler (tek tablo) --}}
@if(isset($activeOrders) && $activeOrders->count())
  @php
    $statusMap = [
      'pending'   => 'Bekliyor',
      'preparing' => 'Hazırlanıyor',
      'ready'     => 'Hazır',
      'delivered' => 'Teslim Edildi',
      'paid'      => 'Ödendi',
      'canceled'  => 'İptal',
      'refunded'  => 'İade',
    ];
    $statusBadge = [
      'pending'   => 'secondary',
      'preparing' => 'warning text-dark',
      'ready'     => 'orange text-dark',
      'delivered' => 'success',
      'paid'      => 'primary',
      'canceled'  => 'danger',
      'refunded'  => 'dark',
    ];
    $statusIcon = [
      'pending'   => 'clock',
      'preparing' => 'hourglass-split',
      'ready'     => 'egg-fried',
      'delivered' => 'truck',
      'paid'      => 'credit-card',
      'canceled'  => 'x-circle',
      'refunded'  => 'arrow-counterclockwise',
    ];
  @endphp

  <div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-light border-0">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-list-ul text-muted"></i>
        <h5 class="mb-0 fw-semibold">Aktif Siparişler</h5>
      </div>
    </div>

    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 14rem">Masa</th>
              <th>Ürün</th>
              <th class="text-center" style="width: 7rem">Adet</th>
              <th class="text-end" style="width: 10rem">Tutar</th>
              <th style="width: 14rem">Siparişi Veren</th>
              <th style="width: 12rem">Durum</th>
              <th class="d-none d-md-table-cell" style="width: 8rem">Saat</th>
            </tr>
          </thead>
          <tbody>
@foreach ($activeOrders as $order)
  @foreach ($order->items as $item)
    @php
      $st    = (string) ($item->status ?? 'pending');
      $icons = ['pending'=>'clock','preparing'=>'hourglass-split','ready'=>'egg-fried','delivered'=>'truck','paid'=>'credit-card','cancelled'=>'x-circle'];
      $labels= ['pending'=>'Bekliyor','preparing'=>'Hazırlanıyor','ready'=>'Hazırlandı','delivered'=>'Teslim Edildi','paid'=>'Ödendi','cancelled'=>'İptal'];
      $badge = ['pending'=>'secondary','preparing'=>'warning','ready'=>'orange text-dark','delivered'=>'success','paid'=>'success','cancelled'=>'danger'];
    @endphp
    <tr class="{{ $st === 'cancelled' ? 'table-light' : '' }}">
      <td><span class="badge bg-light text-dark">#{{ $order->table?->id }}</span></td>
      <td>{{ $item->product?->name }}</td>
      <td>{{ $item->quantity }}</td>
      <td>{{ number_format(($item->line_total ?? (($item->price ?? 0) * ($item->quantity ?? 1))), 2, ',', '.') }} ₺</td>
      <td><span class="badge bg-dark-subtle text-dark">{{ $order->customer_name ?: 'Misafir' }}</span></td>
      <td>
        <span class="badge bg-{{ $badge[$st] ?? 'secondary' }}">
          <i class="bi bi-{{ $icons[$st] ?? 'question' }} me-1"></i>{{ $labels[$st] ?? strtoupper($st) }}
        </span>
      </td>
      <td>{{ optional($item->created_at ?? $order->created_at)->format('H:i') }}</td>
    </tr>
  @endforeach
@endforeach
</tbody>
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endif
@push('scripts')
<script>
(function () {
  var el = document.getElementById('waiterDigestMeta');
  if (!el) return;

  var CURRENT_DIGEST = el.getAttribute('data-digest') || '';
  var DIGEST_URL     = el.getAttribute('data-url') || '';

  async function poll() {
    try {
      var res = await fetch(DIGEST_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!res.ok) return;
      var data = await res.json();
      if (data && data.digest && data.digest !== CURRENT_DIGEST) {
        location.reload();
      }
    } catch (e) { /* sessiz geç */ }
  }

  setInterval(function(){ if (!document.hidden) poll(); }, 7000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) poll();
  });
})();

// Otomatik filtre (butonsuz): yazarken/değişirken gönder
document.addEventListener('DOMContentLoaded', function(){
  var form   = document.getElementById('waiterFilterForm');
  if (!form) return;
  var search = document.getElementById('search');
  var status = document.getElementById('status');
  var timer  = null;

  function submitSoon(){
    if (!form) return;
    if (timer) clearTimeout(timer);
    timer = setTimeout(function(){ form.requestSubmit ? form.requestSubmit() : form.submit(); }, 400);
  }

  if (search) {
    ['input','change'].forEach(function(evt){ search.addEventListener(evt, submitSoon); });
  }
  if (status) {
    status.addEventListener('change', submitSoon);
  }
});
</script>
@endpush
@endsection
