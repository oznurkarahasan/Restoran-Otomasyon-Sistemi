{{-- resources/views/waiter/table.blade.php --}}
@extends('layouts.waiter')

@section('title', 'Masa Yönetimi')

@push('styles')
<style>
  /* === Genel geçişler ve tablo görünümü === */
  .order-row {
    transition: all 0.3s ease;
    border-left: 0.3vw solid transparent;
  }
  .order-row:hover { background-color: #f8f9fa !important; }
  .order-row.table-primary { background-color: #cce7ff !important; border-left-color:#007bff; }

  .status-pending{border-left-color:#6c757d;}
  .status-preparing{border-left-color:#ffc107;}
  .status-delivered{border-left-color:#28a745;}
  .status-ready {
    border-left-color: #ff9800;
    background-color: #fff8e5 !important;
  }
  .status-paid{border-left-color:#28a745;}
  .status-cancelled{border-left-color:#dc3545;}

  /* === Hazırlandı rozeti için turuncu arka plan === */
  .bg-orange { background-color: #fd7e14 !important; }
  .badge.bg-orange { color: #212529 !important; }

  /* === Aksiyon paneli === */
  .action-panel {
    position: sticky;
    bottom: 0;
    background: #fff;
    border-top: 0.15vw solid #e9ecef;
    box-shadow: 0 -0.5vw 2vw rgba(0,0,0,.1);
    z-index: 100;
  }

  .btn-action {
    min-height: 4vh;
    font-weight: 600;
    border-radius: 1vw;
    transition: all .3s ease;
    font-size: clamp(0.8rem, 1vw, 1rem);
  }

  .btn-action:disabled{opacity:.4;cursor:not-allowed;}

  .selected-count{
    background:linear-gradient(45deg,#007bff,#0056b3);
    color:#fff;
    border-radius:2vw;
    padding:0.8vh 1.6vh;
    font-weight:600;
    box-shadow:0 0.3vw 1vw rgba(0,123,255,.3);
  }

  .table-summary{
    background:linear-gradient(135deg,#f8f9fa,#e9ecef);
    border-radius:1vw;
    padding:2vh;
    margin-bottom:2vh;
  }

  /* === Kategori kartları === */
  .catCard{
    position:relative;
    border-radius:1.2vw;
    overflow:hidden;
    height:14vh;
    background:#eee;
    cursor:pointer;
  }
  .catCard__bg{
    position:absolute;
    inset:0;
    background-size:cover;
    background-position:center;
    filter:grayscale(8%) brightness(.65);
    transform:scale(1.02);
  }
  .catCard__overlay{
    position:absolute;
    inset:0;
    background:linear-gradient(180deg,rgba(0,0,0,0) 0%,rgba(0,0,0,.45) 60%,rgba(0,0,0,.6) 100%);
  }
  .catCard__content{position:absolute;left:1vw;bottom:1vh;color:#fff;}
  .catCard__title{font-weight:700;font-size:clamp(0.9rem,1vw,1.1rem);}
  .catCard__meta{font-size:clamp(0.8rem,0.9vw,1rem);opacity:.9;}

  /* === Eklenen Ürünler kutusu === */
#addedItemsBox {
  position: absolute;
  right: 1.3vw;
  top: 0;
  width: clamp(220px, 22vw, 280px);
  max-height: calc(4 * 75px + 20px); /* 🔹 4 ürün sonra scroll */
  overflow-y: auto;        /* sadece dikey scroll */
  background: #fff;
  border: 0.1vw solid #dee2e6;
  border-radius: 1vw;
  box-shadow: 0 0.6vw 2.4vw rgba(0, 0, 0, 0.08);
  padding: 1vw;
  display: none;
  z-index: 1085;
  pointer-events: auto; /* 🔹 scroll ve tıklama aynı anda aktif */
}

/* Scrollbar tasarımı */
#addedItemsBox::-webkit-scrollbar {
  width: 6px;
}
#addedItemsBox::-webkit-scrollbar-thumb {
  background: rgba(0, 0, 0, 0.25);
  border-radius: 4px;
}

/* === Ürün kutusu === */
.added-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  padding: 8px 10px;
  margin-bottom: 8px;
  border-radius: 10px;
  background: #f8f9fa;
  border: 1px solid #e5e7eb;
  transition: background 0.2s ease;
  box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}

.added-item:hover {
  background: #eef3ff;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

/* Adet kısmı */
.added-item .qty {
  font-weight: 700;
  color: #0d6efd;
  font-size: clamp(0.9rem, 1vw, 1rem);
  flex-shrink: 0;
  white-space: nowrap;
}

/* Ürün ismi (tek satır ama daha esnek) */
.added-item .name {
  flex: 1;
  font-weight: 600;
  color: #212529;
  white-space: nowrap;        /* tek satırda kalsın */
  text-overflow: ellipsis;    /* uzun isimleri kısalt */
  overflow: hidden;           /* taşanı gizle */
  min-width: 0;               /* flex shrink düzgün çalışsın */
  font-size: clamp(0.9rem, 1vw, 1rem);
}

/* Artı-eksi ve çöp butonları */
.added-item .actions {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-shrink: 0;
  pointer-events: auto; /* 🔹 ikonlar tıklanabilir */
}

.added-item button {
  border: none;
  background: none;
  cursor: pointer;
  font-size: 1rem;
  padding: 0;
  transition: color 0.2s;
  user-select: none;
  pointer-events: auto; /* 🔹 butonlar tıklanabilir */
}

/* Renk geçişleri */
.added-item .add-btn { color: #0d6efd; }
.added-item .add-btn:hover { color: #0a58ca; }

.added-item .remove-btn { color: #ffc107; }
.added-item .remove-btn:hover { color: #e0a800; }

.added-item .delete-btn { color: #dc3545; }
.added-item .delete-btn:hover { color: #a71d2a; }

  /* === Mobil uyum === */
  @media (max-width: 992px) {
    .modal-dialog[style*="display:flex"] { flex-direction: column !important; }
    #addedItemsBox {
      position: static;
      width: 100% !important;
      margin-top: 1vh;
      max-height: none !important;
      box-shadow: none;
    }
  }
  /* === Modal içeriğini üçe böl (başlık, içerik, alt panel) === */
.modal-content {
  max-height: 300px;       /* toplam kutu boyu */
  overflow-y: auto;        /* içerik taştığında kaydırma çıksın */
}

/* Kaydırılabilir gövde (kategori ve ürün listesi) */
.modal-body {
  flex: 1; /* boşluğu doldurur */
  overflow-y: auto; /* sadece içerik kayar */
  padding-right: 8px;
  scroll-behavior: smooth;
}

/* Scrollbar görünümü - modern */
.modal-body::-webkit-scrollbar {
  width: 6px;
}
.modal-body::-webkit-scrollbar-thumb {
  background-color: rgba(0, 0, 0, 0.2);
  border-radius: 3px;
}

/* Alt sabit panel (Sepeti Gönder + Eklenen Ürünler kutusu) */
.modal-footer {
  position: sticky;
  bottom: 0;
  background: #fff;
  z-index: 1100;
  border-top: 1px solid #dee2e6;
  padding: 10px 16px;
}

/* Ürün listesinde sadece 4 ürün gözüksün */
.product-list > div {
  max-height: calc(4 * 60px); /* her satır ~60px */
  overflow-y: auto;
}

/* Mobil görünüm (kutucuk alta iner) */
@media (max-width: 992px) {
  #addedItemsBox {
    position: static;
    width: 100% !important;
    max-height: none !important;
    margin-top: 10px;
    box-shadow: none;
  }
}
/* === KATEGORİLER (3 satır göster, fazlasını kaydır) === */
.category-list {
  max-height: calc(3 * 160px); /* her kart yaklaşık 160px yüksekliğinde */
  overflow-y: auto;
  padding-right: 8px;
  scroll-behavior: smooth;
}

/* === ÜRÜNLER (3 satır göster, fazlasını kaydır) === */
.product-list {
  max-height: calc(3 * 80px); /* her ürün satırı yaklaşık 80px yüksekliğinde */
  overflow-y: auto;
  padding-right: 8px;
  scroll-behavior: smooth;
}

/* === Scrollbar görünümü === */
.category-list::-webkit-scrollbar,
.product-list::-webkit-scrollbar {
  width: 6px;
}

.category-list::-webkit-scrollbar-thumb,
.product-list::-webkit-scrollbar-thumb {
  background-color: rgba(0, 0, 0, 0.2);
  border-radius: 3px;
}

/* === Mobilde yüksekliği daha kısa tut === */
@media (max-width: 768px) {
  .category-list {
    max-height: calc(3 * 120px);
  }
  .product-list {
    max-height: calc(3 * 70px);
  }
}

/* === Mobil cihazlarda yükseklik biraz kısalsın === */
@media (max-width: 768px) {
  #catGrid {
    max-height: calc(3 * 120px);
  }
  #prodList {
    max-height: calc(3 * 70px);
  }
}

/* === Eklenen Ürünler: sadece listeye scroll ekle === */
#addedItemsBox ul {
  max-height: calc(2.6 * 75px); /* 🔹 4 ürün sonra scroll */
  overflow-y: auto;
  overflow-x: hidden;
  padding-right: 6px;
  scroll-behavior: smooth;
  margin-bottom: 0;
}

/* Scrollbar görünümü */
#addedItemsBox ul::-webkit-scrollbar {
  width: 6px;
}
#addedItemsBox ul::-webkit-scrollbar-thumb {
  background: rgba(0, 0, 0, 0.25);
  border-radius: 4px;
}
#addedItemsBox ul::-webkit-scrollbar-track {
  background: transparent;
}
</style>
@endpush

@section('content')
{{-- waiter item-actions endpoints --}}
<div id="waiterItemEndpoints" style="display:none"
     data-items-status="{{ route('waiter.orders.items.status') }}"
     data-cancel-items="{{ route('waiter.orders.cancel-items') }}"
     data-order-status-base="{{ url('/waiter/orders') }}"
     data-menu-url="{{ route('waiter.table.menu', $table->id) }}"
     data-add-url="{{ route('waiter.table.items.add', $table->id) }}"
     data-table-id="{{ $table->id }}"
     data-total="{{ number_format(($flatTotal ?? 0), 2, '.', '') }}"
     data-close-url="{{ route('waiter.table.close', $table->id) }}">
</div>

{{-- table auto-refresh meta --}}
<div id="tableDigestMeta" style="display:none"
     data-digest="{{ md5( ((isset($flatActiveCount) ? $flatActiveCount : (($flatItems ?? collect())->where('status','!=','cancelled')->count() ?? 0)).'|'.($flatTotal ?? 0).'|'.(optional(($flatItems ?? collect())->max('updated_at'))?->timestamp ?? 0)) ) }}"
     data-url="{{ route('waiter.table.data', ['table' => $table->id]) }}?only=digest">
</div>

<div class="container-fluid py-3">
  {{-- Masa Bilgisi ve Özet --}}
  <div class="table-summary">
    <div class="row align-items-center">
      <div class="col-md-6">
        <h4 class="mb-1 fw-bold"><i class="bi bi-table me-2"></i>{{ $table->name ?? ('#'.$table->id) }}</h4>
        <p class="text-muted mb-0 small">Aktif sipariş yönetimi</p>
      </div>
      <div class="col-md-6 mt-2 mt-md-0">
        <div class="d-flex align-items-center flex-wrap gap-3">
          <span class="text-muted small"><i class="bi bi-circle me-1"></i> Bekleyenler</span>
          <span class="text-muted small"><i class="bi bi-hourglass-split me-1"></i> Hazırlanıyor</span>
          <span class="text-muted small"><i class="bi bi-truck me-1"></i> Teslim Edildi</span>
        </div>
        <div class="row g-2">
          <div class="col-6 col-md-4">
            <div class="text-center">
              <div class="fs-4 fw-bold text-primary">{{ $flatItems->count() ?? 0 }}</div>
              <small class="text-muted">Toplam Kalem</small>
            </div>
          </div>
          <div class="col-6 col-md-4">
            <div class="text-center">
              <div class="fs-4 fw-bold text-success">{{ number_format(($flatTotal ?? 0), 2, ',', '.') }} ₺</div>
              <small class="text-muted">Genel Toplam</small>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="text-center"><span id="selectedCount" class="selected-count">0 Seçili</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Tümünü Seç + Ürün Ekle --}}
<div class="d-flex align-items-center gap-2 mb-3">
  @if(($flatItems ?? collect())->count())
    <div class="form-check me-auto">
      <input class="form-check-input custom-checkbox" type="checkbox" id="selectAll">
      <label class="form-check-label fw-semibold" for="selectAll">Tümünü Seç</label>
    </div>
  @else
    <div class="me-auto"></div>
  @endif

  <button id="btnOpenAdd" type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
    <i class="bi bi-plus-lg me-1"></i> Ürün Ekle
  </button>

  @if(($flatItems ?? collect())->count())
    <div class="btn-group btn-group-sm me-2">
      <button class="btn btn-outline-secondary" onclick="selectByStatus('pending')">
        <i class="bi bi-clock me-1"></i>Bekleyenler
      </button>
      <button class="btn btn-outline-success" onclick="selectByStatus('delivered')">
        <i class="bi bi-truck me-1"></i>Teslim Edildi
      </button>
    </div>
  @endif
</div>

  {{-- Sipariş Listesi --}}
  <div class="table-responsive" id="ordersContainer">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th style="width:40px"></th>
          <th style="width:90px">Saat</th>
          <th>Ürün</th>
          <th style="width:150px" class="text-center">Adet × Fiyat</th>
          <th style="width:120px" class="text-end">Tutar</th>
          <th style="width:160px">Siparişi Veren</th>
          <th style="width:140px">Durum</th>
        </tr>
      </thead>
      <tbody>
        @forelse(($flatItems ?? collect()) as $i => $item)
          @php
            $order = $item->order;
            $product = $item->product;
            $unit = $item->price ?? ($product->price ?? 0);
            $qty = $item->quantity ?? 1;
            $total = $unit * $qty;
            $name = trim($order->customer_name ?? '') !== '' ? $order->customer_name : 'Misafir';
            $created = $item->created_at ?? $order->created_at;
            $status = (string) ($item->status ?? 'pending');

  $statusIcons = [
  'pending'   => 'clock',
  'preparing' => 'hourglass-split',
  'ready'     => 'egg-fried', 
  'delivered' => 'truck',
  'paid'      => 'credit-card',
  'cancelled' => 'x-circle'
];

$statusLabels = [
  'pending'   => 'Bekliyor',
  'preparing' => 'Hazırlanıyor',
  'ready'     => 'Hazırlandı',
  'delivered' => 'Teslim Edildi',
  'paid'      => 'Ödendi',
  'cancelled' => 'İptal Edildi'
];
          @endphp
          <tr class="order-row status-{{ $status }}"
              data-order-id="{{ $order->id }}"
              data-item-id="{{ $item->id }}"
              data-status="{{ $status }}">
            <td>
              <input class="form-check-input order-checkbox custom-checkbox" type="checkbox"
                     value="{{ $item->id }}"
                     id="item_{{ $item->id }}"
                     data-status="{{ $status }}"
                     data-order-id="{{ $order->id }}">
            </td>
            <td><small class="text-muted"><i class="bi bi-clock me-1"></i>{{ optional($created)->format('H:i') }}</small></td>
            <td>
              <div class="fw-semibold">{{ $product->name ?? ('Ürün #'.$item->product_id) }}</div>
              @if(!empty($item->note))
                <div class="small text-muted"><i class="bi bi-sticky me-1"></i>{{ $item->note }}</div>
              @endif
            </td>
            <td class="text-center">
              <span class="badge bg-light text-dark">{{ $qty }}</span>
              <span class="text-muted">× {{ number_format($unit, 2, ',', '.') }} ₺</span>
            </td>
            <td class="text-end fw-bold text-success">{{ number_format($total, 2, ',', '.') }} ₺</td>
            <td><span class="badge bg-dark-subtle text-dark">{{ $name }}</span></td>
            <td>
              <span class="badge px-3 py-2 bg-{{ [
  'pending'   => 'secondary',
  'preparing' => 'warning',
  'ready'     => 'orange text-dark',   
  'delivered' => 'success',
  'paid'      => 'success',
  'cancelled' => 'danger'
][$status] ?? 'secondary' }}">
  <i class="bi bi-{{ [
    'pending'   => 'clock',
    'preparing' => 'hourglass-split',
    'ready'     => 'egg-fried',  
    'delivered' => 'truck',
    'paid'      => 'credit-card',
    'cancelled' => 'x-circle'
  ][$status] ?? 'question' }} me-1"></i>
  {{ [
    'pending'   => 'Bekliyor',
    'preparing' => 'Hazırlanıyor',
    'ready'     => 'Hazırlandı',
    'delivered' => 'Teslim Edildi',
    'paid'      => 'Ödendi',
    'cancelled' => 'İptal Edildi'
  ][$status] ?? strtoupper($status) }}
</span>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center py-5">
              <i class="bi bi-inbox display-1 text-muted"></i>
              <div class="text-muted mt-3">Bu masada aktif sipariş bulunmuyor</div>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Alt İşlem Paneli --}}
  @if(($flatItems ?? collect())->count())
  <div class="action-panel">
  <div class="container-fluid">
    <div class="row g-2">
      <div class="col-6 col-md-4">
        <button class="btn btn-success w-100 btn-action" id="btnDelivered" disabled>
          <i class="bi bi-truck me-1"></i><span class="d-none d-sm-inline">Teslim Edildi</span><span class="d-sm-none">Teslim</span>
        </button>
      </div>
      <div class="col-6 col-md-4">
        <button class="btn btn-primary w-100 btn-action" id="btnPaid" disabled>
          <i class="bi bi-credit-card me-1"></i><span class="d-none d-sm-inline">Ödendi</span><span class="d-sm-none">Öde</span>
        </button>
      </div>
      <div class="col-6 col-md-4">
        <button class="btn btn-danger w-100 btn-action" id="btnCancelled" disabled>
          <i class="bi bi-x-circle me-1"></i><span class="d-none d-sm-inline">İptal edildi</span><span class="d-sm-none">İptal</span>
        </button>
      </div>
    </div>

      <div class="text-center mt-3">
        <button class="btn btn-outline-danger" id="btnCloseTable" disabled>
          <i class="bi bi-door-closed me-1"></i>Masayı Kapat
        </button>
      </div>
    </div>
  </div>
  @endif
</div>

{{-- ========= ÜRÜN EKLE MODALI ========= --}}
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog" style="max-width:900px;width:100%;display:flex;gap:20px;align-items:flex-start;position:relative;max-height:300px;">
    
    <!-- Sol taraf: modal içerik -->
    <div class="modal-content flex-grow-1">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <i class="bi bi-bag-plus me-1"></i>Ürün Ekle
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <!-- Kategori Grid -->
          <div class="col-12">
  <div id="catGridWrapper">
    <div id="catGrid" class="row g-3"></div>
  </div>
</div>

          <!-- Ürün Listesi -->
          <div class="col-12 d-none" id="prodWrap">
            <div class="d-flex align-items-center mb-2">
              <button id="btnBackCats" type="button" class="btn btn-link p-0">
                <i class="bi bi-arrow-left"></i> Kategorilere dön
              </button>
              <div class="ms-auto fw-semibold" id="prodCatTitle"></div>
            </div>
            <div id="prodList" class="list-group"></div>
          </div>
        </div>
      </div>
      <div class="text-end px-1 pb3">
  <button id="btnSubmitAdded" type="button" class="btn btn-success">
    <i class="bi bi-check2-circle me-1"></i> Sepeti Gönder
  </button>
</div>
    </div> <!-- modal-content bitiş -->

    <!-- Sağ taraf: Eklenen Ürünler kutusu -->
    <div id="addedItemsBox"
     style="width:360px; max-height:500px; overflow-y:auto;
            background:#fff; border:1px solid #dee2e6; border-radius:12px;
            box-shadow:0 6px 24px rgba(0,0,0,0.08); padding:12px; display:none; position:relative;">
      <h6 class="text-primary fw-semibold mb-2 d-flex align-items-center justify-content-between">
  <span><i class="bi bi-clipboard-check me-1"></i> Eklenen Ürünler</span>
  <span id="addedCount" class="badge bg-secondary">0</span>
</h6>
      <ul id="addedItemsList" class="list-unstyled mb-0 small text-dark"></ul>
    </div>

  </div> <!-- modal-dialog bitiş -->
</div>

{{-- TOAST: alt-orta --}}
<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x p-3" style="z-index:1080">
  <div id="addToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="polite" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="addToastBody">Ürün eklendi.</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Kapat"></button>
    </div>
  </div>
</div>

{{-- Değişiklik bildirimi (otomatik yenilemeyi ertele) --}}
<div id="changeNotice" class="position-fixed bottom-0 end-0 m-3 d-none" style="z-index:1081">
  <button id="applyChangesBtn" type="button" class="btn btn-outline-primary btn-sm">
    Yeni değişiklik var — Yenile
  </button>
  <span id="modalChangeBadge" class="badge bg-warning text-dark d-none ms-2">Güncelleme hazır</span>
</div>

<!-- İPTAL SEBEBİ MODAL -->
<div class="modal fade" id="cancelReasonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>İptal sebebi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label for="cancelReasonInput" class="form-label">Lütfen iptal sebebini yazın</label>
        <textarea id="cancelReasonInput" class="form-control" rows="3" placeholder="Örn: Müşteri vazgeçti"></textarea>
        <div class="invalid-feedback">Sebep en az 3 karakter olmalı.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Vazgeç</button>
        <button type="button" class="btn btn-danger" id="cancelReasonContinue">Devam et</button>
      </div>
    </div>
  </div>
</div>

{{-- Inline fallback veri (AJAX olmasa da modal dolsun) --}}
@php
  $__menuCatsInline = \App\Models\Category::with([
      'products' => function($q){ $q->select('id','name','price','category_id'); }
  ])->get(['id','name','image']);
@endphp
<script id="inlineMenu" type="application/json">
{!! $__menuCatsInline->toJson(JSON_UNESCAPED_UNICODE) !!}
</script>
@endsection

@push('scripts')
<script>
// Global helper: persist current selections, then reload (used by poller)
if (typeof window.persistSelectionThenReload !== 'function') {
  window.persistSelectionThenReload = function(){
    try {
      const ep = document.getElementById('waiterItemEndpoints');
      const tableId = ep?.dataset.tableId || '';
      const key = 'waiter_sel_'+tableId;
      const ids = Array.from(document.querySelectorAll('.order-checkbox:checked')).map(cb => cb.value);
      localStorage.setItem(key, JSON.stringify(ids));
    } catch (_) { }
    location.reload();
  };
}
document.addEventListener('DOMContentLoaded', function () {
  const selectAllCheckbox = document.getElementById('selectAll');
  const selectedCountEl   = document.getElementById('selectedCount');

  const btnDelivered = document.getElementById('btnDelivered');
  const btnPaid      = document.getElementById('btnPaid');
  const btnCancelled = document.getElementById('btnCancelled');
  const btnCloseTable= document.getElementById('btnCloseTable');

  // İptal sebebi modalı
  const reasonModalEl  = document.getElementById('cancelReasonModal');
  const reasonTextarea = document.getElementById('cancelReasonInput');
  const reasonContinue = document.getElementById('cancelReasonContinue');
  const bsReasonModal  = reasonModalEl ? new bootstrap.Modal(reasonModalEl) : null;
  let pendingCancelIds = [];

  // 🔴 "Devam et" listener'ını SADECE BİR KEZ bağla (updateButtonStates'in dışına aldık)
  if (reasonContinue) {
    reasonContinue.addEventListener('click', function () {
      const reason = (reasonTextarea.value || '').trim();
      if (reason.length < 3) {
        reasonTextarea.classList.add('is-invalid');
        return;
      }
      reasonTextarea.classList.remove('is-invalid');
      bsReasonModal?.hide();                // ikinci bir onay açmıyoruz
      doCancel(pendingCancelIds, reason);   // doğrudan iptal isteği
    });
  }

  // Helper'lar
  const getOrderCheckboxes = () => Array.from(document.querySelectorAll('.order-checkbox'));
  const getSelected        = () => Array.from(document.querySelectorAll('.order-checkbox:checked'));
  const getStatus          = (cb) => cb.dataset.status || cb.closest('tr.order-row')?.dataset.status || '';

  function updateSelection() {
    const selected = getSelected();
    const selectedCount = selected.length;
    if (selectedCountEl) selectedCountEl.textContent = selectedCount + ' Seçili';

    getOrderCheckboxes().forEach(cb => {
      const row = cb.closest('tr.order-row');
      if (row) row.classList.toggle('table-primary', cb.checked);
    });

    updateButtonStates(selected);

    if (selectAllCheckbox) {
      const all = getOrderCheckboxes();
      selectAllCheckbox.checked = selectedCount > 0 && selectedCount === all.length;
      selectAllCheckbox.indeterminate = selectedCount > 0 && selectedCount < all.length;
    }
  }

  function updateButtonStates(selected) {
    const nodes = [btnDelivered, btnPaid, btnCancelled].filter(Boolean);

    if (selected.length === 0) {
      nodes.forEach(btn => btn.disabled = true);
      if (btnCloseTable) btnCloseTable.disabled = true;
      return;
    }

    const statuses = selected.map(getStatus);
    const hasPending   = statuses.includes('pending');
    const hasPreparing = statuses.includes('preparing');
    const hasDelivered = statuses.includes('delivered');
    const hasPaid      = statuses.includes('paid');
    const hasCancelled = statuses.includes('cancelled');

    if (btnDelivered) {
  const dis = !(hasPreparing || statuses.includes('ready')); // ✅ HAZIRLANDI da dahil
  btnDelivered.disabled = dis;
}
    if (btnPaid)      { const dis = !hasDelivered; btnPaid.disabled = dis;      btnPaid.toggleAttribute('disabled', dis); }
    if (btnCancelled) {
      // Ödendi hariç tüm durumlarda iptal edilebilir (cancelled hariç)
      const hasNonPaid = statuses.some(s => !['paid','cancelled'].includes(s));
      const dis = !hasNonPaid;
      btnCancelled.disabled = dis; btnCancelled.toggleAttribute('disabled', dis);
    }

    const totalStr = epEl?.getAttribute('data-total') || '0';
    const closable = (parseFloat(totalStr) || 0) <= 0.00001;
    if (btnCloseTable) btnCloseTable.disabled = !closable;
  }

  if (selectAllCheckbox) {
    selectAllCheckbox.addEventListener('change', function () {
      getOrderCheckboxes().forEach(cb => cb.checked = this.checked);
      updateSelection();
    });
  }
  getOrderCheckboxes().forEach(cb => cb.addEventListener('change', updateSelection));
  updateSelection();

  // Sayfa yenilenirse seçimleri geri yükle
  try {
    const tableId = epEl?.dataset.tableId || '{{ $table->id }}';
    const key = 'waiter_sel_'+tableId;
    const raw = localStorage.getItem(key);
    if (raw) {
      const ids = JSON.parse(raw);
      localStorage.removeItem(key);
      if (Array.isArray(ids) && ids.length) {
        getOrderCheckboxes().forEach(cb => { if (ids.includes(cb.value)) cb.checked = true; });
        updateSelection();
      }
    }
  } catch(_){}

  // Endpoint referansları
  const epEl = document.getElementById('waiterItemEndpoints');
  const ITEMS_STATUS_URL = epEl?.getAttribute('data-items-status') || '';
  const CANCEL_ITEMS_URL = epEl?.getAttribute('data-cancel-items') || '';

  // Seçimleri koruyup yenileme yapan yardımcı
  window.persistSelectionThenReload = function(){
    try{
      const tableId = epEl?.dataset.tableId || '{{ $table->id }}';
      const key = 'waiter_sel_'+tableId;
      const ids = getSelected().map(cb => cb.value);
      localStorage.setItem(key, JSON.stringify(ids));
    }catch(_){ }
    location.reload();
  }

  async function updateItemStatuses(itemIds, status) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    await fetch(ITEMS_STATUS_URL, {
      method:'POST',
      credentials:'same-origin',
      headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({ item_ids: Array.from(new Set(itemIds)), status })
    }).finally(()=> window.persistSelectionThenReload());
  }

  async function doCancel(ids, reason) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const cleanIds = Array.from(new Set(ids)).map(n => Number(n)).filter(n => Number.isFinite(n));

    try {
      const res = await fetch(CANCEL_ITEMS_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrf
        },
        body: JSON.stringify({
          item_ids: cleanIds,
          ids:      cleanIds,               // yedek alan
          reason:   (reason || '').trim()
        })
      });

      if (res.status === 419) { alert('Oturum zaman aşımı. Sayfayı yenileyip tekrar deneyin.'); return; }

      if (!res.ok) {
        let msg = 'İptal işlemi başarısız.';
        try {
          const data = await res.json();
          if (data?.message) msg = data.message;
          if (data?.errors) {
            const firstErr = Object.values(data.errors)[0];
            if (firstErr && firstErr[0]) msg = firstErr[0];
          }
        } catch (_) {
          const text = await res.text().catch(()=> '');
          if (text) msg = text;
        }
        alert(msg);
        return;
      }

      // başarılı
      window.persistSelectionThenReload();
    } catch (e) {
      alert('Ağ hatası.');
    }
  }

  // Teslim / Ödeme / İptal butonları
  [
  { btn: btnDelivered, from:'preparing', to:'delivered' },
  { btn: btnDelivered, from:'ready', to:'delivered' } // ✅ HAZIRLANDI → TESLİM EDİLDİ ekledik
].forEach(({btn,from,to})=>{
    if (!btn) return;
    btn.addEventListener('click', function(){
      const ids = getSelected().filter(cb => getStatus(cb) === from).map(cb => cb.value);
      if (ids.length) updateItemStatuses(ids, to);
    });
  });

  if (btnPaid) {
    btnPaid.addEventListener('click', function(){
      const ids = getSelected().filter(cb => getStatus(cb) === 'delivered').map(cb => cb.value);
      if (ids.length) updateItemStatuses(ids,'paid');
    });
  }

  if (btnCancelled) {
    btnCancelled.addEventListener('click', function(){
      const ids = getSelected()
        .filter(cb => !['paid','cancelled'].includes(getStatus(cb)))
        .map(cb => cb.value);

      if (!ids.length) { alert('İptal edilecek uygun kalem bulunamadı.'); return; }

      pendingCancelIds = Array.from(new Set(ids));
      if (bsReasonModal) {
        reasonTextarea.value = '';
        reasonTextarea.classList.remove('is-invalid');
        bsReasonModal.show();
      } else {
        // modal yoksa direkt iptal (sebebi boş)
        doCancel(pendingCancelIds, '');
      }
    });
  }

  // Masayı Kapat
  if (btnCloseTable) {
    btnCloseTable.addEventListener('click', async function(){
      const totalStr = epEl?.getAttribute('data-total') || '0';
      const total = parseFloat(totalStr) || 0;
      if (total > 0.00001) { alert('Genel toplam 0 TL olmalı.'); return; }
      const CLOSE_TABLE_URL  = epEl?.getAttribute('data-close-url') || '';
      if (!CLOSE_TABLE_URL) return;
      try{
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
        btnCloseTable.disabled = true;
        const res = await fetch(CLOSE_TABLE_URL, {
          method:'POST', credentials:'same-origin',
          headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'}
        });
        if (!res.ok) { const t = await res.text().catch(()=> ''); throw new Error(t||('HTTP '+res.status)); }
        window.location.href = '{{ route('waiter.dashboard') }}';
      }catch(e){ alert('Masa kapatılamadı: ' + (e.message||e)); btnCloseTable.disabled = false; }
    });
  }
});

// === Değişim olduğunda otomatik yenile — modal açıkken yenileme yapma (aynen bırakıldı)
(function () {
  const el = document.getElementById('tableDigestMeta');
  if (!el) return;

  let reloadBlocked = false;
  const CURRENT_DIGEST = el.getAttribute('data-digest') || '';
  const DIGEST_URL     = el.getAttribute('data-url') || '';

  async function pollTable() {
    try {
      const res = await fetch(DIGEST_URL, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.digest && data.digest !== CURRENT_DIGEST) {
        if (reloadBlocked) {
          const notice = document.getElementById('changeNotice');
          const badge  = document.getElementById('modalChangeBadge');
          const btn    = document.getElementById('applyChangesBtn');
          notice?.classList.remove('d-none');
          badge?.classList.remove('d-none');
          if (btn && !btn._wired) {
            btn._wired = true;
            btn.addEventListener('click', () => window.persistSelectionThenReload());
          }
        } else {
          window.persistSelectionThenReload();
        }
      }
    } catch(e){}
  }
  setInterval(function(){ if (!document.hidden) pollTable(); }, 6000);

  function computeReloadBlock() {
    const anyChecked = document.querySelectorAll('.order-checkbox:checked').length > 0;
    reloadBlocked = anyChecked || document.querySelectorAll('.modal.show').length > 0;
  }
  document.addEventListener('shown.bs.modal', computeReloadBlock);
  document.addEventListener('hidden.bs.modal', computeReloadBlock);
  document.addEventListener('change', function(e){ if (e.target && e.target.classList && e.target.classList.contains('order-checkbox')) computeReloadBlock(); });
  })();

// === ÜRÜN EKLE MODAL (aynen bırakıldı)
(function(){
  const modalEl  = document.getElementById('addItemModal');
  if (!modalEl) return;

  const grid     = document.getElementById('catGrid');
  const wrap     = document.getElementById('prodWrap');
  const list     = document.getElementById('prodList');
  const titleEl  = document.getElementById('prodCatTitle');
  const backBtn  = document.getElementById('btnBackCats');

  const ep       = document.getElementById('waiterItemEndpoints');
  const ADD_URL  = ep?.dataset.addUrl;

  let categories = null;
  let addedSinceOpen = false;

  function imgUrl(c,ix){
    if (c.image_url) return c.image_url;
    if (c.image) {
      if (/^https?:|^\//.test(c.image)) return c.image;
      return '/storage/'+c.image;
    }
    return '/images/gallery/'+(((ix||0)%6)+1)+'.jpg';
  }

  function ensureData(){
    if (categories) return;
    try{
      const raw = document.getElementById('inlineMenu')?.textContent || '[]';
      const arr = JSON.parse(raw);
      categories = arr.map((c,i)=>({
        ...c,
        product_count:(c.products||[]).length,
        image_url: imgUrl(c,i),
      }));
    }catch(_){ categories = []; }
  }

  function showCats(){
    wrap.classList.add('d-none');
    grid.classList.remove('d-none');
    titleEl.textContent = '';
    grid.innerHTML = '';
    list.innerHTML = '';

    if (!categories.length){
      grid.innerHTML = '<div class="text-muted">Kategori bulunamadı.</div>';
      return;
    }

    categories.forEach(c=>{
      const col = document.createElement('div');
      col.className = 'col-12 col-md-4';
      col.innerHTML = `
        <div class="catCard" role="button" aria-label="${c.name}">
          <div class="catCard__bg" style="background-image:url('${c.image_url}')"></div>
          <div class="catCard__overlay"></div>
          <div class="catCard__content">
            <div class="catCard__title">${c.name}</div>
            <div class="catCard__meta">${c.product_count} ürün</div>
          </div>
        </div>`;
      col.querySelector('.catCard').onclick = ()=> openCat(c);
      grid.appendChild(col);
    });
  }

  function openCat(c){
    grid.classList.add('d-none');
    wrap.classList.remove('d-none');
    titleEl.textContent = c.name + (c.product_count ? ` • ${c.product_count} ürün` : '');
    list.innerHTML = '';

    (c.products||[]).forEach(p=>{
      const row = document.createElement('div');
      row.className = 'list-group-item d-flex align-items-center justify-content-between';
      row.innerHTML = `
        <div class="me-3">
          <div class="fw-semibold">${p.name}</div>
          <div class="text-muted small">${Number(p.price).toFixed(2)} ₺</div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="input-group input-group-sm" style="width:110px">
            <button class="btn btn-outline-secondary btnMinus" type="button">-</button>
            <input type="number" class="form-control text-center qty" value="1" min="1" max="99">
            <button class="btn btn-outline-secondary btnPlus" type="button">+</button>
          </div>
          <button class="btn btn-primary btn-sm btnAdd"><i class="bi bi-plus-lg me-1"></i>Ekle</button>
        </div>`;
      const qty=row.querySelector('.qty');
      const btn=row.querySelector('.btnAdd');
      row.querySelector('.btnMinus').onclick = ()=> qty.value = Math.max(1,(+qty.value||1)-1);
      row.querySelector('.btnPlus').onclick  = ()=> qty.value = Math.min(99,(+qty.value||1)+1);
      btn.onclick = ()=> addSingle(p.id,+qty.value||1,p.name,btn,qty);
      list.appendChild(row);
    });
  }

  function showToast(msg,variant='success'){
    const el   = document.getElementById('addToast');
    const body = document.getElementById('addToastBody');
    body.textContent = msg;
    el.classList.remove('bg-success','bg-danger');
    el.classList.add(variant==='success'?'bg-success':'bg-danger');
    new bootstrap.Toast(el,{delay:1600}).show();
  }

  function addSingle(productId, quantity, productName, triggerBtn, qtyInput) {
  // Sadece frontend listesine ekleyecek
  window.addedItem(productName, quantity, productId);
  showToast(`${quantity} × ${productName} listeye eklendi.`);
  
  // Miktarı sıfırla
  qtyInput.value = 1;

  // Görsel geri bildirim
  triggerBtn.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
  triggerBtn.disabled = true;

  setTimeout(() => {
    triggerBtn.innerHTML = '<i class="bi bi-plus-lg me-1"></i>Ekle';
    triggerBtn.disabled = false;
  }, 1000);
}

  backBtn?.addEventListener('click', showCats);
  modalEl.addEventListener('show.bs.modal', ()=>{
    addedSinceOpen = false;
    ensureData();
    showCats();
  });
  modalEl.addEventListener('hidden.bs.modal', ()=>{
    if (addedSinceOpen) window.persistSelectionThenReload();
  });
})();

// ---- Status'a göre seçim (Bekleyenler / Teslim Edildi) ----
window.selectByStatus = function (status) {
  const boxes = document.querySelectorAll('.order-checkbox');
  let any = false;
  boxes.forEach(cb => {
    const match = (cb.dataset.status === status);
    cb.checked = match;
    if (match) any = true;
  });
  // Seçim ve buton durumlarını güncelle
  document.querySelectorAll('.order-checkbox').forEach(cb=>{
    cb.dispatchEvent(new Event('change', { bubbles: true }));
  });
};

  document.addEventListener("DOMContentLoaded", () => {
  const addedBox = document.getElementById("addedItemsBox");
  const addedList = document.getElementById("addedItemsList");
  const modal = document.getElementById("addItemModal");
  const btnSubmitAdded = document.getElementById("btnSubmitAdded");
  const ep = document.getElementById("waiterItemEndpoints");
  const ADD_URL = ep?.dataset.addUrl;

  let addedItems = [];

  if (!modal || !addedBox || !addedList) return;

  modal.addEventListener("show.bs.modal", () => {
    addedBox.style.display = "block";
  });

  modal.addEventListener("hidden.bs.modal", () => {
    addedBox.style.display = "none";
    addedItems = [];
    addedList.innerHTML = "";
    updateCount();
  });

  function updateCount() {
    const addedCount = document.getElementById("addedCount");
    if (addedCount) addedCount.textContent = addedItems.length;
  }

  function renderAddedItems() {
    addedList.innerHTML = addedItems
      .map((i, idx) => `
      <li class="added-item" data-index="${idx}">
        <div class="qty">${i.qty}×</div>
        <div class="name">${i.name}</div>
        <div class="actions">
          <button class="remove-btn btn btn-sm btn-outline-secondary" title="Azalt">−</button>
          <button class="add-btn btn btn-sm btn-outline-primary" title="Artır">+</button>
          <button class="delete-btn btn btn-sm btn-outline-danger" title="Sil"><i class="bi bi-trash"></i></button>
        </div>
      </li>`)
      .join("");

    addedList.querySelectorAll(".remove-btn").forEach(btn =>
      btn.addEventListener("click", e => {
        e.stopPropagation();
        const idx = parseInt(btn.closest(".added-item").dataset.index);
        if (isNaN(idx)) return;
        if (addedItems[idx].qty > 1) addedItems[idx].qty -= 1;
        else addedItems.splice(idx, 1);
        updateCount();
        renderAddedItems();
      })
    );

    addedList.querySelectorAll(".add-btn").forEach(btn =>
      btn.addEventListener("click", e => {
        e.stopPropagation();
        const idx = parseInt(btn.closest(".added-item").dataset.index);
        if (isNaN(idx)) return;
        addedItems[idx].qty += 1;
        updateCount();
        renderAddedItems();
      })
    );

    addedList.querySelectorAll(".delete-btn").forEach(btn =>
      btn.addEventListener("click", e => {
        e.stopPropagation();
        const idx = parseInt(btn.closest(".added-item").dataset.index);
        if (isNaN(idx)) return;
        addedItems.splice(idx, 1);
        updateCount();
        renderAddedItems();
      })
    );
  }

  // 🔹 Ürün ekleme (listeye sadece ekler)
  window.addedItem = function (name, qty = 1, id = null) {
    const existing = addedItems.find(i => i.id === id);
    if (existing) existing.qty += qty;
    else addedItems.push({ id, name, qty });
    updateCount();
    renderAddedItems();
  };

  // 🔹 Sepeti backend’e gönder
  btnSubmitAdded?.addEventListener("click", async () => {
    if (addedItems.length === 0) {
      alert("Sepette ürün yok.");
      return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const payload = {
      items: addedItems.map(i => ({
        product_id: i.id,
        quantity: i.qty
      }))
    };

    btnSubmitAdded.disabled = true;
    btnSubmitAdded.innerHTML = `<span class="spinner-border spinner-border-sm"></span> Gönderiliyor...`;

    try {
      const res = await fetch(ADD_URL, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": csrf,
          "X-Requested-With": "XMLHttpRequest",
        },
        body: JSON.stringify(payload),
      });

      if (res.ok) {
        alert("Sipariş başarıyla gönderildi!");
        addedItems = [];
        renderAddedItems();
        updateCount();
        const bsModal = bootstrap.Modal.getInstance(modal);
        bsModal?.hide();
        window.persistSelectionThenReload();
      } else {
        alert("Sipariş gönderilemedi.");
      }
    } catch (err) {
      alert("Bağlantı hatası!");
    } finally {
      btnSubmitAdded.disabled = false;
      btnSubmitAdded.innerHTML = `<i class="bi bi-check2-circle me-1"></i> Sepeti Gönder`;
    }
  });
});
</script>
@endpush
