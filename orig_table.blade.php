{{-- resources/views/waiter/table.blade.php --}}
@extends('layouts.waiter')

@section('title', 'Masa Y├Ânetimi')

@push('styles')
<style>
  .order-row { transition: all .3s ease; border-left: 4px solid transparent; }
  .order-row:hover { background-color: #f8f9fa !important; }
  .order-row.table-primary { background-color: #cce7ff !important; border-left-color:#007bff; }

  .status-pending{border-left-color:#6c757d;}
  .status-preparing{border-left-color:#ffc107;}
  .status-delivered{border-left-color:#28a745;}
  .status-paid{border-left-color:#28a745;}
  .status-cancelled{border-left-color:#dc3545;}

  .action-panel{position:sticky;bottom:0;background:#fff;border-top:2px solid #e9ecef;box-shadow:0 -4px 20px rgba(0,0,0,.1);z-index:100;}
  .btn-action{min-height:45px;font-weight:600;border-radius:8px;transition:all .3s ease;}
  .btn-action:disabled{opacity:.4;cursor:not-allowed;}
  .selected-count{background:linear-gradient(45deg,#007bff,#0056b3);color:#fff;border-radius:20px;padding:8px 16px;font-weight:600;box-shadow:0 2px 10px rgba(0,123,255,.3);}
  .table-summary{background:linear-gradient(135deg,#f8f9fa,#e9ecef);border-radius:12px;padding:20px;margin-bottom:20px;}
  .custom-checkbox{width:20px;height:20px;cursor:pointer;}
  .table thead th{border-bottom:2px solid #dee2e6;font-weight:600;}
  @media (max-width:768px){.btn-action{font-size:14px;padding:12px}.action-panel{padding:15px 10px}.table-responsive{font-size:.9rem}}

  /* Kategori kartlar─▒ (modal) */
  .catCard{position:relative;border-radius:14px;overflow:hidden;height:140px;background:#eee;cursor:pointer}
  .catCard__bg{position:absolute;inset:0;background-size:cover;background-position:center;filter:grayscale(8%) brightness(.65);transform:scale(1.02)}
  .catCard__overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(0,0,0,0) 0%,rgba(0,0,0,.45) 60%,rgba(0,0,0,.6) 100%)}
  .catCard__content{position:absolute;left:14px;bottom:10px;color:#fff}
  .catCard__title{font-weight:700}
  .catCard__meta{font-size:.875rem;opacity:.9}
</style>
@endpush

@section('content')
{{-- waiter item-actions endpoints --}}
<div id="waiterItemEndpoints" style="display:none"
     data-items-status="{{ route('waiter.orders.items.status') }}"
     data-cancel-items="{{ route('waiter.orders.cancel-items') }}"
     data-order-status-base="{{ url('/waiter/orders') }}"
     data-menu-url="{{ route('waiter.table.menu', $table->id) }}"
     data-add-url="{{ route('waiter.table.items.add', $table->id) }}">
</div>

{{-- table auto-refresh meta --}}
<div id="tableDigestMeta" style="display:none"
     data-digest="{{ md5( (($flatItems ?? collect())->count() ?? 0).'|'.($flatTotal ?? 0).'|'.(optional(($flatItems ?? collect())->max('updated_at'))?->timestamp ?? 0) ) }}"
     data-url="{{ route('waiter.table.data', ['table' => $table->id]) }}?only=digest">
</div>

<div class="container-fluid py-3">
  {{-- Masa Bilgisi ve ├ûzet --}}
  <div class="table-summary">
    <div class="row align-items-center">
      <div class="col-md-6">
        <h4 class="mb-1 fw-bold"><i class="bi bi-table me-2"></i>{{ $table->name ?? ('#'.$table->id) }}</h4>
        <p class="text-muted mb-0 small">Aktif sipari┼ş y├Ânetimi</p>
      </div>
      <div class="col-md-6 mt-2 mt-md-0">
        <div class="d-flex align-items-center flex-wrap gap-3">
          <span class="text-muted small"><i class="bi bi-circle me-1"></i> Bekleyenler</span>
          <span class="text-muted small"><i class="bi bi-hourglass-split me-1"></i> Haz─▒rlan─▒yor</span>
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
              <div class="fs-4 fw-bold text-success">{{ number_format(($flatTotal ?? 0), 2, ',', '.') }} Ôé║</div>
              <small class="text-muted">Genel Toplam</small>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="text-center"><span id="selectedCount" class="selected-count">0 Se├ğili</span></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- T├╝m├╝n├╝ Se├ğ + ├£r├╝n Ekle --}}
  @if(($flatItems ?? collect())->count())
  <div class="d-flex align-items-center gap-2 mb-3">
    <div class="form-check me-auto">
      <input class="form-check-input custom-checkbox" type="checkbox" id="selectAll">
      <label class="form-check-label fw-semibold" for="selectAll">T├╝m├╝n├╝ Se├ğ</label>
    </div>
    <button id="btnOpenAdd" type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
      <i class="bi bi-plus-lg me-1"></i> ├£r├╝n Ekle
    </button>
    <div class="btn-group btn-group-sm me-2">
  <button class="btn btn-outline-secondary" onclick="selectByStatus('pending')">
    <i class="bi bi-clock me-1"></i>Bekleyenler
  </button>
  <button class="btn btn-outline-success" onclick="selectByStatus('delivered')">
    <i class="bi bi-truck me-1"></i>Teslim Edildi
  </button>
</div>
  </div>
  @endif

  {{-- Sipari┼ş Listesi --}}
  <div class="table-responsive" id="ordersContainer">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th style="width:40px"></th>
          <th style="width:90px">Saat</th>
          <th>├£r├╝n</th>
          <th style="width:150px" class="text-center">Adet ├ù Fiyat</th>
          <th style="width:120px" class="text-end">Tutar</th>
          <th style="width:160px">Sipari┼şi Veren</th>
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
            $statusIcons = ['pending'=>'clock','preparing'=>'hourglass-split','delivered'=>'truck','paid'=>'credit-card','cancelled'=>'x-circle'];
            $statusLabels= ['pending'=>'Bekliyor','preparing'=>'Haz─▒rlan─▒yor','delivered'=>'Teslim Edildi','paid'=>'├ûdendi','cancelled'=>'─░ptal'];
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
              <div class="fw-semibold">{{ $product->name ?? ('├£r├╝n #'.$item->product_id) }}</div>
              @if(!empty($item->note))
                <div class="small text-muted"><i class="bi bi-sticky me-1"></i>{{ $item->note }}</div>
              @endif
            </td>
            <td class="text-center">
              <span class="badge bg-light text-dark">{{ $qty }}</span>
              <span class="text-muted">├ù {{ number_format($unit, 2, ',', '.') }} Ôé║</span>
            </td>
            <td class="text-end fw-bold text-success">{{ number_format($total, 2, ',', '.') }} Ôé║</td>
            <td><span class="badge bg-dark-subtle text-dark">{{ $name }}</span></td>
            <td>
              <span class="badge px-3 py-2 bg-{{ ['pending'=>'secondary','preparing'=>'warning','delivered'=>'success','paid'=>'success','cancelled'=>'danger'][$status] ?? 'secondary' }}">
                <i class="bi bi-{{ $statusIcons[$status] ?? 'question' }} me-1"></i>
                {{ $statusLabels[$status] ?? strtoupper($status) }}
              </span>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center py-5">
              <i class="bi bi-inbox display-1 text-muted"></i>
              <div class="text-muted mt-3">Bu masada aktif sipari┼ş bulunmuyor</div>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Alt ─░┼şlem Paneli --}}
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
          <i class="bi bi-credit-card me-1"></i><span class="d-none d-sm-inline">├ûdendi</span><span class="d-sm-none">├ûde</span>
        </button>
      </div>
      <div class="col-6 col-md-4">
        <button class="btn btn-danger w-100 btn-action" id="btnCancelled" disabled>
          <i class="bi bi-x-circle me-1"></i><span class="d-none d-sm-inline">─░ptal edildi</span><span class="d-sm-none">─░ptal</span>
        </button>
      </div>
    </div>

      <div class="text-center mt-3">
        <button class="btn btn-outline-danger" id="btnCloseTable" disabled>
          <i class="bi bi-door-closed me-1"></i>Masay─▒ Kapat
        </button>
      </div>
    </div>
  </div>
  @endif
</div>

{{-- ========= ├£R├£N EKLE MODALI ========= --}}
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title d-flex align-items-center gap-2">
          <i class="bi bi-bag-plus me-1"></i>├£r├╝n Ekle
          <span id="modalChangeBadge" class="badge bg-warning text-dark d-none">Yeni de─şi┼şiklik var</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <!-- Kategori Grid -->
          <div class="col-12">
            <div id="catGrid" class="row g-3"></div>
          </div>
          <!-- ├£r├╝n Listesi -->
          <div class="col-12 d-none" id="prodWrap">
            <div class="d-flex align-items-center mb-2">
              <button id="btnBackCats" type="button" class="btn btn-link p-0">
                <i class="bi bi-arrow-left"></i> Kategorilere d├Ân
              </button>
              <div class="ms-auto fw-semibold" id="prodCatTitle"></div>
            </div>
            <div id="prodList" class="list-group"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <small class="text-muted me-auto">Miktar─▒ - / + ile ayarlay─▒p ÔÇ£EkleÔÇØye bas.</small>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
      </div>
    </div>
  </div>
</div>

{{-- TOAST: alt-orta --}}
<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x p-3" style="z-index:1080">
  <div id="addToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="polite" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="addToastBody">├£r├╝n eklendi.</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Kapat"></button>
    </div>
  </div>
</div>

<!-- ─░PTAL SEBEB─░ MODAL -->
<div class="modal fade" id="cancelReasonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>─░ptal sebebi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label for="cancelReasonInput" class="form-label">L├╝tfen iptal sebebini yaz─▒n</label>
        <textarea id="cancelReasonInput" class="form-control" rows="3" placeholder="├ûrn: M├╝┼şteri vazge├ğti"></textarea>
        <div class="invalid-feedback">Sebep en az 3 karakter olmal─▒.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Vazge├ğ</button>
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
document.addEventListener('DOMContentLoaded', function () {
  const selectAllCheckbox = document.getElementById('selectAll');
  const selectedCountEl   = document.getElementById('selectedCount');

  const btnDelivered = document.getElementById('btnDelivered');
  const btnPaid      = document.getElementById('btnPaid');
  const btnCancelled = document.getElementById('btnCancelled');
  const btnCloseTable= document.getElementById('btnCloseTable');

  // ─░ptal sebebi modal─▒
  const reasonModalEl  = document.getElementById('cancelReasonModal');
  const reasonTextarea = document.getElementById('cancelReasonInput');
  const reasonContinue = document.getElementById('cancelReasonContinue');
  const bsReasonModal  = reasonModalEl ? new bootstrap.Modal(reasonModalEl) : null;
  let pendingCancelIds = [];

  // ­şö┤ "Devam et" listener'─▒n─▒ SADECE B─░R KEZ ba─şla (updateButtonStates'in d─▒┼ş─▒na ald─▒k)
  if (reasonContinue) {
    reasonContinue.addEventListener('click', function () {
      const reason = (reasonTextarea.value || '').trim();
      if (reason.length < 3) {
        reasonTextarea.classList.add('is-invalid');
        return;
      }
      reasonTextarea.classList.remove('is-invalid');
      bsReasonModal?.hide();                // ikinci bir onay a├ğm─▒yoruz
      doCancel(pendingCancelIds, reason);   // do─şrudan iptal iste─şi
    });
  }

  // Helper'lar
  const getOrderCheckboxes = () => Array.from(document.querySelectorAll('.order-checkbox'));
  const getSelected        = () => Array.from(document.querySelectorAll('.order-checkbox:checked'));
  const getStatus          = (cb) => cb.dataset.status || cb.closest('tr.order-row')?.dataset.status || '';

  function updateSelection() {
    const selected = getSelected();
    const selectedCount = selected.length;
    if (selectedCountEl) selectedCountEl.textContent = selectedCount + ' Se├ğili';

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

    if (btnDelivered) { const dis = !hasPreparing; btnDelivered.disabled = dis; btnDelivered.toggleAttribute('disabled', dis); }
    if (btnPaid)      { const dis = !hasDelivered; btnPaid.disabled = dis;      btnPaid.toggleAttribute('disabled', dis); }
    if (btnCancelled) {
      const hasCancellable = hasPending || hasPreparing;
      const dis = !hasCancellable || hasPaid || hasCancelled;
      btnCancelled.disabled = dis; btnCancelled.toggleAttribute('disabled', dis);
    }

    const all = getOrderCheckboxes();
    const closable = all.length > 0 && all.every(cb => ['paid','cancelled'].includes(getStatus(cb)));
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

  // Endpoint referanslar─▒
  const epEl = document.getElementById('waiterItemEndpoints');
  const ITEMS_STATUS_URL = epEl?.getAttribute('data-items-status') || '';
  const CANCEL_ITEMS_URL = epEl?.getAttribute('data-cancel-items') || '';

  async function updateItemStatuses(itemIds, status) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    await fetch(ITEMS_STATUS_URL, {
      method:'POST',
      credentials:'same-origin',
      headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},
      body: JSON.stringify({ item_ids: Array.from(new Set(itemIds)), status })
    }).finally(()=> location.reload());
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

      if (res.status === 419) { alert('Oturum zaman a┼ş─▒m─▒. Sayfay─▒ yenileyip tekrar deneyin.'); return; }

      if (!res.ok) {
        let msg = '─░ptal i┼şlemi ba┼şar─▒s─▒z.';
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

      // ba┼şar─▒l─▒
      location.reload();
    } catch (e) {
      alert('A─ş hatas─▒.');
    }
  }

  // Teslim / ├ûdeme / ─░ptal butonlar─▒
  [{ btn: btnDelivered, from:'preparing', to:'delivered' }].forEach(({btn,from,to})=>{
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
        .filter(cb => ['pending','preparing'].includes(getStatus(cb)))
        .map(cb => cb.value);

      if (!ids.length) { alert('─░ptal edilecek uygun kalem bulunamad─▒.'); return; }

      pendingCancelIds = Array.from(new Set(ids));
      if (bsReasonModal) {
        reasonTextarea.value = '';
        reasonTextarea.classList.remove('is-invalid');
        bsReasonModal.show();
      } else {
        // modal yoksa direkt iptal (sebebi bo┼ş)
        doCancel(pendingCancelIds, '');
      }
    });
  }
});

// === De─şi┼şim oldu─şunda otomatik yenile ÔÇö modal a├ğ─▒kken yenileme yapma (aynen b─▒rak─▒ld─▒)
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
          document.getElementById('modalChangeBadge')?.classList.remove('d-none');
        } else {
          location.reload();
        }
      }
    } catch(e){}
  }
  setInterval(function(){ if (!document.hidden) pollTable(); }, 6000);

  function computeReloadBlock() {
    reloadBlocked = document.querySelectorAll('.modal.show').length > 0;
  }
  document.addEventListener('shown.bs.modal', computeReloadBlock);
  document.addEventListener('hidden.bs.modal', computeReloadBlock);
})();

// === ├£R├£N EKLE MODAL (aynen b─▒rak─▒ld─▒)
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
      grid.innerHTML = '<div class="text-muted">Kategori bulunamad─▒.</div>';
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
            <div class="catCard__meta">${c.product_count} ├╝r├╝n</div>
          </div>
        </div>`;
      col.querySelector('.catCard').onclick = ()=> openCat(c);
      grid.appendChild(col);
    });
  }

  function openCat(c){
    grid.classList.add('d-none');
    wrap.classList.remove('d-none');
    titleEl.textContent = c.name + (c.product_count ? ` ÔÇó ${c.product_count} ├╝r├╝n` : '');
    list.innerHTML = '';

    (c.products||[]).forEach(p=>{
      const row = document.createElement('div');
      row.className = 'list-group-item d-flex align-items-center justify-content-between';
      row.innerHTML = `
        <div class="me-3">
          <div class="fw-semibold">${p.name}</div>
          <div class="text-muted small">${Number(p.price).toFixed(2)} Ôé║</div>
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

  async function addSingle(productId, quantity, productName, triggerBtn, qtyInput){
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    try{
      triggerBtn.disabled = true;
      triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
      const res = await fetch(ADD_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type':'application/json',
          'X-Requested-With':'XMLHttpRequest',
          'X-CSRF-TOKEN': csrf,
        },
        body: JSON.stringify({ items:[{ product_id: productId, quantity }] })
      });
      if (res.ok) {
        showToast(`${quantity} ├ù ${productName} eklendi.`);
        qtyInput.value = 1;
        document.getElementById('modalChangeBadge')?.classList.remove('d-none');
        addedSinceOpen = true;
      } else {
        showToast('├£r├╝n eklenemedi.','error');
      }
    }catch(e){
      showToast('A─ş hatas─▒.','error');
    }finally{
      triggerBtn.disabled = false;
      triggerBtn.innerHTML = '<i class="bi bi-plus-lg me-1"></i>Ekle';
    }
  }

  backBtn?.addEventListener('click', showCats);
  modalEl.addEventListener('show.bs.modal', ()=>{
    addedSinceOpen = false;
    ensureData();
    showCats();
  });
  modalEl.addEventListener('hidden.bs.modal', ()=>{
    if (addedSinceOpen) location.reload();
  });
})();

// ---- Status'a g├Âre se├ğim (Bekleyenler / Teslim Edildi) ----
window.selectByStatus = function (status) {
  const boxes = document.querySelectorAll('.order-checkbox');
  let any = false;
  boxes.forEach(cb => {
    const match = (cb.dataset.status === status);
    cb.checked = match;
    if (match) any = true;
  });
  // Se├ğim ve buton durumlar─▒n─▒ g├╝ncelle
  document.querySelectorAll('.order-checkbox').forEach(cb=>{
    cb.dispatchEvent(new Event('change', { bubbles: true }));
  });
};
</script>
@endpush

