@extends('layouts.cashier')

@section('title', ($table->name ?? 'Masa') . ' | Kasa')

@section('content')
    @php
        if (!function_exists('safeUtf')) {
            function safeUtf($s) {
                if ($s === null) return '';
                return mb_check_encoding($s, 'UTF-8') ? $s : @iconv('Windows-1254', 'UTF-8//IGNORE', $s);
            }
        }
    @endphp
    
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

    <!-- Extra Payment Reason Modal -->
<div class="modal fade" id="extraReasonModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content shadow-lg">
      <div class="modal-header py-2">
        <h6 class="modal-title d-flex align-items-center">
          <i class="bi bi-chat-dots me-2 text-primary"></i>
          Ek Ödeme Nedeni
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>

      <div class="modal-body">
        <label for="extraReasonInput" class="form-label small mb-1">Sebep / Açıklama <span class="text-danger">*</span></label>
        <textarea id="extraReasonInput" class="form-control" rows="4" maxlength="200"
          placeholder="Örn: Servis ücreti, paket ücreti, vb."></textarea>
        <div class="form-text mt-1">En fazla 200 karakter.</div>
      </div>

      <div class="modal-footer py-2">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button>
        <button type="button" class="btn btn-primary" id="extraReasonConfirm">Onayla</button>
      </div>
    </div>
  </div>
</div>


    {{-- Receipt Preview Modal --}}
    <div class="modal fade" id="receiptPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Fiş Önizleme — Masa {{ safeUtf($table->name ?? ('#'.$table->id)) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="r_meta"></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Ürün</th>
                                    <th class="text-end">Adet</th>
                                    <th class="text-end">Birim</th>
                                    <th class="text-end">Ara Toplam</th>
                                </tr>
                            </thead>
                            <tbody id="r_rows"></tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-end">Ek Ödemeler</th>
                                    <th class="text-end" id="r_extra">0,00</th>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Yapılan İndirim</th>
                                    <th class="text-end" id="r_disc">0,00</th>
                                </tr>
                                <tr>
                                    <th colspan="3" class="text-end">Genel Toplam</th>
                                    <th class="text-end" id="r_total">0,00</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="r_extras_wrap" class="mt-2" style="display:none;">
                        <div class="fw-semibold mb-1">Ek Ödemeler</div>
                        <div id="r_extras_list" class="list-group list-group-flush"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Reddet</button>
                    <button type="button" class="btn btn-success" id="r_confirm"><i class="bi bi-download"></i> Onayla ve PDF İndir</button>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid py-3 py-md-4">
        {{-- Üst başlık --}}
        <div class="page-header fade-in">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <a href="{{ route('cashier.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Geri
                    </a>
                    <h4 class="mb-0 fw-bold">{{ $table->name ?? ('Masa #' . ($table->id ?? '')) }}</h4>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @php
                        $statusText = 'Boş';
                        $statusBadge = 'text-bg-success status-badge';
                        if (!empty($order)) {
                            $isPaid = (($order->payment_status ?? null) === 'paid');
                            $remaining = isset($remainingAmount) ? (float) $remainingAmount : 0;
                            $isPartial = (($order->payment_status ?? null) === 'partial') || ($remaining > 0 && ($order->grand_total ?? 0) > 0 && $remaining < (float) $order->grand_total);
                            $isClosed = in_array(($order->status ?? ''), ['closed', 'paid'], true) || $isPaid;
                            if ($isClosed) {
                                $statusText = 'Kapalı';
                                $statusBadge = 'text-bg-secondary status-badge';
                            } elseif ($isPartial) {
                                $statusText = 'Kapanıyor';
                                $statusBadge = 'text-bg-warning status-badge';
                            } else {
                                $statusText = 'Dolu';
                                $statusBadge = 'text-bg-primary status-badge';
                            }
                        }
                    @endphp
                    <span class="badge {{ $statusBadge }}">{{ $statusText }}</span>
                    @if(($remainingAmount ?? 0) > 0)
                        <span class="badge text-bg-danger"><i class="bi bi-cash-coin me-1"></i>Kalan ₺{{ number_format((float) $remainingAmount, 2, ',', '.') }}</span>
                    @endif
                    @if(!empty($order?->created_at))
                        <span class="badge text-bg-light border text-muted"><i class="bi bi-clock me-1"></i>{{ $order->created_at->format('H:i') }}</span>
                    @endif
                    @if(isset($waitMinutes))
                        <span class="badge text-bg-light border text-muted"><i class="bi bi-stopwatch me-1"></i>{{ (int) $waitMinutes }} dk</span>
                    @endif
                    @php $peopleCount = isset($persons) ? count($persons) : null; @endphp
                    @if($peopleCount)
                        <span class="badge text-bg-info"><i class="bi bi-people me-1"></i>{{ $peopleCount }} kişi</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @once
            @php
                if (!function_exists('safeUtf')) {
                    function safeUtf($s)
                    {
                        if ($s === null)
                            return '';
                        return mb_check_encoding($s, 'UTF-8')
                            ? $s
                            : @iconv('Windows-1254',  'UTF-8//IGNORE', $s);
                    }
                }
            @endphp
        @endonce

    {{-- Özet kartı --}}
    <div class="summary-card fade-in">
        <div class="row g-2 g-md-3">
            <div class="col-6 col-md">
                <div class="summary-item">
                    <div class="label">Masa</div>
                    <div class="value">{{ safeUtf($table->name ?? ('#' . $table->id)) }}</div>
                </div>
            </div>
            <div class="col-6 col-md">
                <div class="summary-item">
                    <div class="label">Garson</div>
                    <div class="value">{{ safeUtf($table->waiter->name ?? '—') }}</div>
                </div>
            </div>
            <div class="col-4 col-md">
                <div class="summary-item">
                    <div class="label">Toplam</div>
                    <div class="value">₺{{ number_format((float) ($grandTotal ?? 0), 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-4 col-md">
                <div class="summary-item">
                    <div class="label">Ödenen</div>
                    <div class="value">₺{{ number_format((float) ($totalPaid ?? 0), 2, ',', '.') }}</div>
                </div>
            </div>
            <div class="col-4 col-md">
                <div class="summary-item">
                    <div class="label">Kalan</div>
                    <div class="value">₺{{ number_format((float) ($remainingAmount ?? 0), 2, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3 Panel --}}
    <div class="row g-3">
        {{-- Sol Panel: Sipariş Listesi --}}
        <div class="col-12 col-lg-4 fade-in">
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="fw-semibold"><i class="bi bi-funnel me-1"></i>Filtre</div>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary person-filter active" data-person="__all">Tümü</button>
                        @foreach(($persons ?? []) as $p)
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary person-filter"
                                    data-person="{{ $p }}">{{ safeUtf($p) }}</button>
                        @endforeach
                    </div>
                </div>



                
            </div>

            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span class="fw-semibold"><i class="bi bi-receipt me-1"></i>Siparişler</span>
                </div>
                <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                    @forelse(($groups ?? []) as $person => $grp)
                        <div class="group-block" data-person="{{ $person }}">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="fw-bold text-primary">{{ safeUtf($person) }} <span class="text-muted small">({{ $grp['count'] }} kalem)</span></div>
                                <div class="fw-bold">₺{{ number_format((float) $grp['subtotal'], 2, ',', '.') }}</div>
                            </div>
                            <div class="list-group list-group-flush">
                                @foreach($grp['items'] as $it)
                                    @php
                                        $qty = (int) ($it->quantity ?? 1);
                                        $line = (float) ($it->line_total ?? (($it->price ?? 0) * $qty));
                                        $paid = (float) ($it->paid_amount ?? 0);
                                        // Kalem bazlı uygulanmış indirim (session stack'ten), iptal olmayanlar için
                                        $itemDisc = 0.0;
                                        if ((string)($it->status ?? '') !== 'cancelled') {
                                            $itemDisc = (float) ($perItemDiscounts[$it->id] ?? 0.0);
                                            if ($itemDisc > $line) { $itemDisc = $line; }
                                        }
                                        $effective = max(0.0, $line - $itemDisc);
                                        $rem = max(0.0, $effective - $paid);
                                        $isPaidItem = $rem <= 0.00001;
                                        $isCancelledItem = (string)($it->status ?? '') === 'cancelled';
                                    @endphp
                                    <div class="list-group-item px-0 d-flex align-items-start justify-content-between {{ ($isPaidItem || $isCancelledItem) ? 'opacity-50' : '' }}">
                                        <div class="me-2 d-flex align-items-start gap-2">
                                            <input type="checkbox" class="form-check-input item-check mt-1" value="{{ $it->id }}" data-remaining="{{ number_format($rem, 2, '.', '') }}" {{ ($isPaidItem || $isCancelledItem) ? 'disabled' : '' }}>
                                            <div class="fw-semibold">{{ safeUtf($it->product->name ?? ('Ürün #' . $it->product_id)) }}</div>
                                            @php
                                                $guest = trim((string) ($it->guest_name ?? ''));
                                                $orderName = trim((string) ($it->order->customer_name ?? ''));
                                                $who = $guest !== '' ? $guest : ($orderName !== '' ? $orderName : null);
                                            @endphp
                                            @if($who)
                                                <div class="small text-muted"><i class="bi bi-person"></i> {{ safeUtf($who) }}</div>
                                            @endif
                                            @if(!empty($it->note))
                                                <div class="small text-muted"><i class="bi bi-chat-left-text"></i> {{ safeUtf($it->note) }}</div>
                                            @endif
                                        </div>
                                        <div class="text-end">
                                            <div class="small text-muted">x{{ (int) ($it->quantity ?? 1) }}</div>
                                            <div class="fw-semibold">₺{{ number_format($effective, 2, ',', '.') }}</div>
                                            @if($isCancelledItem)
                                                <div class="badge text-bg-secondary mt-1">İptal edildi</div>
                                            @elseif($isPaidItem)
                                                <div class="badge text-bg-success mt-1">Ödendi</div>
                                            @elseif($paid > 0)
                                                <div class="badge text-bg-warning mt-1">Kısmi: ₺{{ number_format($rem, 2, ',', '.') }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                            <p class="mt-2">Bu masada sipariş bulunamadı</p>
                        </div>
                    @endforelse


                    @if(!empty($groups))
                        <hr class="my-3">
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex justify-content-between"><span>Ara Toplam</span><span class="fw-semibold">₺{{ number_format((float) ($subtotalAll ?? 0), 2, ',', '.') }}</span></div>
                            <div class="d-flex justify-content-between"><span>İptal</span><span class="fw-semibold text-danger">-₺{{ number_format((float) ($cancelTotal ?? 0), 2, ',', '.') }}</span></div>
                            @if(!empty($appliedStack))
                                <div class="d-flex justify-content-between"><span>İndirimler</span><span class="fw-semibold text-danger">-₺{{ number_format((float) ($appliedDiscountTotal ?? 0), 2, ',', '.') }}</span></div>
                                <div class="small text-muted">
                                    @foreach($appliedStack as $d)
                                        @php $t = ($d['type'] ?? '') === 'percent' ? ('-%' . number_format((float)($d['value'] ?? 0), 0)) : ('-₺' . number_format((float)($d['value'] ?? 0), 2, ',', '.')); @endphp
                                        <div>İndirim: {{ $t }}</div>
                                    @endforeach
                                </div>
                            @endif
                            @php
    // Desteklenen dizi isimleri: $extraPaymentsStack veya $extraPayments
    $extraStack = $extraPaymentsStack ?? $extraPayments ?? [];
    $extraTotal = (float) ($extraPaymentsTotal ?? 0);
@endphp

@if(!empty($extraStack))
    <div class="d-flex justify-content-between mt-1">
        <span>Ek Ödemeler</span>
        <span class="fw-semibold text-success">+₺{{ number_format($extraTotal, 2, ',', '.') }}</span>
    </div>
    <div class="small text-muted">
        @foreach($extraStack as $e)
            @php
                $label = $e['label'] ?? 'Ek Ödeme';
                // type: 'percent' => +%X, aksi halde sabit tutar
                $type  = $e['type'] ?? (isset($e['percent']) ? 'percent' : 'fixed');
                $val   = $e['value'] ?? ($e['amount'] ?? 0);
                $t     = $type === 'percent'
                    ? ('+%' . number_format((float)$val, 0))
                    : ('+₺' . number_format((float)$val, 2, ',', '.'));
            @endphp
            <div>{{ $label }}: {{ $t }}</div>
        @endforeach
    </div>
@else
    {{-- Liste yoksa sadece toplamı tek satır göster --}}
    <div class="d-flex justify-content-between small py-1">
        <span>Ek Ödeme</span>
        <span class="text-success">+₺{{ number_format($extraTotal, 2, ',', '.') }}</span>
    </div>
@endif
                            <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                <span class="fw-bold">Genel Toplam</span>
                                <span class="fw-bold text-primary" id="grand-total" style="font-size: 1.25rem;">₺{{ number_format((float) ($grandTotal ?? 0), 2, ',', '.') }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            

        </div>

        {{-- Orta Panel: Ödeme Al --}}
        <div class="col-12 col-lg-5 fade-in" style="animation-delay: 0.1s;">
            <div class="card h-100">
                <div class="card-header">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge text-bg-dark">Ödenecek: ₺<span id="amt-due">{{ number_format((float) ($remainingAmount ?? 0), 2, ',', '.') }}</span></span>
                            <span class="badge text-bg-light text-dark">Ödenen: ₺<span id="amt-paid">{{ number_format((float) ($totalPaid ?? 0), 2, ',', '.') }}</span></span>
                            <span class="badge {{ ($remainingAmount ?? 0) > 0 ? 'text-bg-danger' : 'text-bg-success' }}">Kalan: ₺<span id="amt-left">{{ number_format((float) ($remainingAmount ?? 0), 2, ',', '.') }}</span></span>
                        </div>
                    </div>
                    {{-- Kişi seçim chipleri kaldırıldı; sol panel filtresi kullanılacak --}}
                </div>
                <div class="card-body">
                    {{-- Yöntem sekmeleri --}}
                    <ul class="nav nav-pills mb-3" id="payTabs">
                        <li class="nav-item"><button class="nav-link active" data-method="cash"><i class="bi bi-cash"></i> Nakit</button></li>
                        <li class="nav-item"><button class="nav-link" data-method="card"><i class="bi bi-credit-card"></i> Kart</button></li>
                        <li class="nav-item"><button class="nav-link" data-method="meal"><i class="bi bi-wallet2"></i> Y.Kartı</button></li>
                        <li class="nav-item"><button class="nav-link" data-method="qr"><i class="bi bi-qr-code"></i> QR</button></li>
                    </ul>

                    <div class="mb-3 d-flex flex-wrap gap-2" id="quickChips">
                        @foreach([5, 10, 20, 50, 100, 200] as $q)
                            <button type="button" class="btn btn-outline-secondary btn-sm quick-amt" data-amt="{{ $q }}">₺{{ $q }}</button>
                        @endforeach
                        <button type="button" class="btn btn-sm quick-amt" data-amt="__rest"><i class="bi bi-cash-stack"></i> Kalanı Öde</button>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-danger flex-fill" id="btnCancelSelected">
                                <i class="bi bi-x-octagon"></i> Seçili Siparişleri İptal Et
                            </button>
                            <form method="POST" action="{{ route('cashier.table.undo-cancel', $table->id) }}" class="m-0 p-0">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-counterclockwise"></i> İptali Geri Al
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-12 col-md-7">
                            <label class="form-label small fw-semibold">Tutar</label>
                            <input type="text" class="form-control form-control-lg" id="payAmount" value="0,00" placeholder="0,00">
                        </div>
                        <div class="col-12 col-md-5" id="refFields">
                            <label class="form-label small fw-semibold">Referans No</label>
                            <input type="text" class="form-control" id="refNo" placeholder="# Opsiyonel">
                        </div>
                    </div>

                    <style>
                        .keypad-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; }
                        .keypad-grid .pad-key { height: 60px; font-size: 1.1rem; font-weight: 700; border-radius: 12px; border: none; color: #fff; background: #1f2937; box-shadow: inset 0 0 0 2px rgba(255,255,255,0.06); }
                        .keypad-grid .pad-key:hover { filter: brightness(1.1); }
                        .keypad-grid .pad-key.light { background: #374151; }
                        .keypad-grid .pad-key.danger { background: #991b1b; }
                        .keypad-grid .pad-key.enter { background: linear-gradient(135deg,#10b981,#059669); grid-row: span 2; height: 100%; }
                        @media (max-width: 576px){ .keypad-grid .pad-key{ height: 52px; } }
                    </style>
                    <div class="mb-3">
                        <div class="keypad-grid" id="keypad">
                            <button type="button" class="pad-key" data-key="7">7</button>
                            <button type="button" class="pad-key light" data-key="8">8</button>
                            <button type="button" class="pad-key" data-key="9">9</button>
                            <button type="button" class="pad-key light" data-action="backspace" title="Sil"><i class="bi bi-backspace"></i></button>

                            <button type="button" class="pad-key light" data-key="4">4</button>
                            <button type="button" class="pad-key" data-key="5">5</button>
                            <button type="button" class="pad-key light" data-key="6">6</button>
                            <button type="button" class="pad-key danger" data-action="clear">C</button>

                            <button type="button" class="pad-key" data-key="1">1</button>
                            <button type="button" class="pad-key light" data-key="2">2</button>
                            <button type="button" class="pad-key" data-key="3">3</button>
                            <button type="button" class="pad-key enter" data-action="enter"><i class="bi bi-arrow-return-left"></i><br>ENTER</button>

                            <button type="button" class="pad-key light" data-key="00">00</button>
                            <button type="button" class="pad-key" data-key="0">0</button>
                            <button type="button" class="pad-key light" data-action="comma">,</button>
                        </div>
                    </div>

                    <!-- Ödeme Ekle butonu kaldırıldı -->

                    <hr>
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i>Son Ödemeler</span>
                        </div>
                        <div class="list-group list-group-flush" id="recentPayments" style="max-height: 200px; overflow-y: auto;">
                            @forelse(($recentPayments ?? []) as $p)
                                @php
                                    $amt = (float) (data_get($p, 'amount', data_get($p, 'total_amount', 0)));
                                    $method = (string) data_get($p, 'method', 'cash');
                                    $pid = data_get($p, 'id');
                                    $created = data_get($p, 'created_at');
                                    $isTip = (bool) data_get($p, 'is_tip', false);
                                    if ($created instanceof \Carbon\Carbon) {
                                        $createdStr = $created->format('H:i');
                                    } elseif (is_string($created)) {
                                        try {
                                            $createdStr = \Carbon\Carbon::parse($created)->format('H:i');
                                        } catch (Exception $e) {
                                            $createdStr = '';
                                        }
                                    } else {
                                        $createdStr = '';
                                    }
                                @endphp
                                <div class="list-group-item px-0 d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="fw-bold">₺{{ number_format($amt, 2, ',', '.') }}</div>
                                        <div class="small text-muted"><i class="bi bi-credit-card me-1"></i>{{ strtoupper($method) }} @if($createdStr) • {{ $createdStr }} @endif</div>
                                    </div>
                                    @if($pid)
                                        <form method="POST" action="{{ route('cashier.payments.void', $pid) }}" onsubmit="return confirm('Bu ödemeyi geri almak istediğinize emin misiniz?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Geri al"><i class="bi bi-arrow-counterclockwise"></i></button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <div class="text-center text-muted py-3">
                                    <i class="bi bi-receipt" style="font-size: 2rem;"></i>
                                    <p class="small mt-2 mb-0">Henüz ödeme yok</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Sağ Panel: Hızlı İşlemler --}}
            <div class="col-12 col-lg-3 fade-in" style="animation-delay: 0.2s;">
                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-percent me-1"></i>İndirim</div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-6"><input type="number" class="form-control" id="discountAmount" placeholder="Tutar (₺)"></div>
                            <div class="col-6"><input type="number" class="form-control" id="discountPercent" placeholder="% Oran"></div>
                            <div class="col-12"><input type="text" class="form-control" id="discountReason" placeholder="Sebep / Açıklama"></div>
                            <div class="col-12 d-grid gap-2">
                                <button type="button" class="btn btn-outline-success" id="btnApplyDiscount"><i class="bi bi-eye"></i> Önizle ve Uygula</button>
                                <form method="POST" action="{{ route('cashier.table.undo-discount', $table->id) }}" id="undoDiscountForm">
                                    @csrf
                                    <button type="button" class="btn btn-outline-danger w-100" id="btnUndoDiscount"><i class="bi bi-arrow-counterclockwise"></i> İndirimi Geri Al</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-wallet2 me-1"></i>Ek Ödemeler</div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            @forelse(($extraPayments ?? []) as $ep)
                                <div class="list-group-item px-0 d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="fw-semibold">{{ is_object($ep) && isset($ep->ref_no) ? $ep->ref_no : 'Açıklama yok' }}</div>
                                        <div class="small text-muted">{{ optional($ep->created_at)->format('Y-m-d H:i') }}</div>
                                    </div>
                                    <div class="fw-bold">₺{{ number_format((float)$ep->amount, 2, ',', '.') }}</div>
                                </div>
                            @empty
                                <div class="text-muted small">Ek ödeme yok.</div>
                            @endforelse
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <span class="fw-semibold">Toplam</span>
                            <span class="fw-bold">₺{{ number_format((float)($extraPaymentsTotal ?? 0), 2, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="autoPrintReceipt" checked>
                            <label class="form-check-label" for="autoPrintReceipt">
                                <i class="bi bi-receipt me-1"></i> Fiş yazdır
                            </label>
                        </div>
                    </div>
                </div>

                

                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            @if(($remainingAmount ?? 0) > 0)
                                <div class="alert alert-danger mb-0">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                    <strong>Kalan:</strong> ₺{{ number_format((float) $remainingAmount, 2, ',', '.') }}
                                </div>
                            @else
                                <div class="alert alert-success mb-0">
                                    <i class="bi bi-check2-circle me-2"></i>
                                    <strong>Ödeme Tamamlandı</strong>
                                </div>
                            @endif
                        </div>
                        <button class="btn btn-success w-100 btn-lg" id="btnClose" {{ ($remainingAmount ?? 0) > 0 ? 'disabled' : '' }}>
                            <i class="bi bi-door-closed-fill me-2"></i>Hesabı Kapat
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>



    {{-- Discount Preview Modal --}}
    <div class="modal fade" id="discountPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-percent me-2"></i>İndirim Önizleme</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Ürün</th>
                                    <th class="text-end">Orijinal</th>
                                    <th class="text-end text-danger">İndirim</th>
                                    <th class="text-end">Yeni</th>
                                </tr>
                            </thead>
                            <tbody id="discountPreviewBody"></tbody>
                            <tfoot>
                                <tr>
                                    <th>Toplam</th>
                                    <th class="text-end" id="prevOrigTotal">₺0,00</th>
                                    <th class="text-end text-danger" id="prevDiscTotal">-₺0,00</th>
                                    <th class="text-end" id="prevNewTotal">₺0,00</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="button" class="btn btn-success" id="confirmDiscountBtn"><i class="bi bi-check2"></i> Onayla ve Uygula</button>
                </div>
            </div>
        </div>
    </div>
    {{-- Undo Discount Confirmation Modal --}}
    <div class="modal fade" id="undoDiscountModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise me-2"></i>İndirimi Geri Al</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Son uygulanan indirimi geri almak istiyor musunuz?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="button" class="btn btn-danger" id="confirmUndoDiscountBtn">Evet, Geri Al</button>
                </div>
            </div>
        </div>
    </div>
    {{-- Cancel Confirmation Modal --}}
    <div class="modal fade" id="cancelConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-x-octagon me-2"></i>Kalem İptali</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Seçili kalemler iptal edilecek. Onaylıyor musunuz?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="button" class="btn btn-danger" id="confirmCancelBtn">Evet, İptal Et</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Close Table Confirmation Modal --}}
    <div class="modal fade" id="closeConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-door-closed-fill me-2"></i>Hesabı Kapat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Hesabı kapatmak ve masayı boşaltmak istiyor musunuz?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="button" class="btn btn-success" id="confirmCloseBtn">Evet, Kapat</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function(){
        // Kişi filtreleri (çoklu seçim/toggle)
        const personBtns = Array.from(document.querySelectorAll('.person-filter'));
        const groupBlocks = Array.from(document.querySelectorAll('.group-block'));
        const allBtn = document.querySelector('.person-filter[data-person="__all"]');

        function setGroupVisibility(personKey, visible){
            const grp = document.querySelector(`.group-block[data-person="${CSS.escape(personKey)}"]`);
            if (!grp) return;
            if (visible) {
                grp.classList.remove('d-none');
                grp.style.display = 'block';
            } else {
                grp.classList.add('d-none');
                grp.style.display = 'none';
            }
        }

        function setGroupChecked(personKey, checked){
            const grp = document.querySelector(`.group-block[data-person="${CSS.escape(personKey)}"]`);
            if (!grp) return;
            Array.from(grp.querySelectorAll('.item-check')).forEach(ch => { if (!ch.disabled) ch.checked = !!checked; });
        }

        function checkAll(val){
            Array.from(document.querySelectorAll('.item-check')).forEach(ch => { if (!ch.disabled) ch.checked = !!val; });
        }

        function showAll(val){
            groupBlocks.forEach(g => {
                if (val) {
                    g.classList.remove('d-none');
                    g.style.display = 'block';
                } else {
                    g.classList.add('d-none');
                    g.style.display = 'none';
                }
            });
        }

        // Undo Discount: modal ile onay ve form submit
        const btnUndoDiscount = document.getElementById('btnUndoDiscount');
        const confirmUndoDiscountBtn = document.getElementById('confirmUndoDiscountBtn');
        const undoDiscountModalEl = document.getElementById('undoDiscountModal');
        const undoDiscountForm = document.getElementById('undoDiscountForm');
        let undoSubmitting = false;
        if (btnUndoDiscount) {
            btnUndoDiscount.addEventListener('click', ()=>{
                if (window.bootstrap && undoDiscountModalEl) {
                    try {
                        const m = new window.bootstrap.Modal(undoDiscountModalEl);
                        m.show();
                        return;
                    } catch (_) { /* fall through */ }
                }
                // Fallback: native confirm
                if (confirm('Son uygulanan indirimi geri almak istiyor musunuz?')) {
                    if (!undoSubmitting && undoDiscountForm) { undoSubmitting = true; undoDiscountForm.submit(); }
                }
            });
        }
        if (confirmUndoDiscountBtn && undoDiscountForm) {
            confirmUndoDiscountBtn.addEventListener('click', ()=>{
                if (!undoSubmitting) { undoSubmitting = true; undoDiscountForm.submit(); }
            });
        }

        personBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const who = btn.dataset.person;

                if (who === '__all') {
                    // "Tümü" toggle davranışı
                    const willActivate = !btn.classList.contains('active');
                    // Reset diğerleri
                    personBtns.filter(b => b !== btn).forEach(b => b.classList.remove('active'));
                    if (willActivate) {
                        btn.classList.add('active');
                        showAll(true);
                        checkAll(true);
                    } else {
                        btn.classList.remove('active');
                        showAll(false);
                        checkAll(false);
                    }
                    if (typeof sumSelectedToInput === 'function') sumSelectedToInput();
                    return;
                }

                // Kişi butonu toggle
                const isActive = btn.classList.contains('active');
                // Eğer "Tümü" aktifse, önce onu kapat ve görünümü/sekimi sıfırla
                if (allBtn && allBtn.classList.contains('active')) {
                    allBtn.classList.remove('active');
                    showAll(false);
                    checkAll(false);
                }

                if (isActive) {
                    // Aktifse kapat → grubu gizle ve kalemleri uncheck
                    btn.classList.remove('active');
                    setGroupVisibility(who, false);
                    setGroupChecked(who, false);
                } else {
                    // Pasifse aç → grubu göster ve kalemleri check
                    btn.classList.add('active');
                    setGroupVisibility(who, true);
                    setGroupChecked(who, true);
                }

                if (typeof sumSelectedToInput === 'function') sumSelectedToInput();
            });
        });

        // İlk yüklemede "Tümü" açık kalsın (hepsi görünür ve seçili)
        if (allBtn) {
            allBtn.classList.add('active');
            showAll(true);
            checkAll(true);
        }
        // Seçili kalem toplamını input'a yazmayı render sonrasına bırak
        setTimeout(() => { if (typeof sumSelectedToInput === 'function') sumSelectedToInput(); }, 0);

        // Kişi chipleri kaldırıldı

        // Ödeme yöntemi sekmeleri
        const tabs = document.querySelectorAll('#payTabs .nav-link');
        const refFields = document.getElementById('refFields');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                const method = tab.dataset.method;
                // Nakit dışındaki yöntemler için referans alanını göster
                if (method === 'cash') {
                    refFields.style.display = 'none';
                } else {
                    refFields.style.display = 'block';
                }
            });
        });

        // Ödeme hesaplama fonksiyonları
        const amtDueEl = document.getElementById('amt-left');
        const paidEl = document.getElementById('amt-paid');
        const input = document.getElementById('payAmount');
        const refInput = document.getElementById('refNo');
        const quick = Array.from(document.querySelectorAll('.quick-amt'));
        const add = document.getElementById('btnAddPayment');

        function parseTR(val) {
            return parseFloat(String(val).replace(/\./g, '').replace(',', '.')) || 0;
        }

        function fmt(n) {
            try {
                return new Intl.NumberFormat('tr-TR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(n);
            } catch {
                return (Math.round(n * 100) / 100).toFixed(2).replace('.', ',');
            }
        }

        function setInput(n) {
            const el = document.getElementById('payAmount');
            if (el) { el.value = fmt(n); }
        }

        // Hızlı tutar butonları
        quick.forEach(q => {
            q.addEventListener('click', () => {
                const isRest = q.dataset.amt === '__rest';
                const v = isRest ?
                    parseTR(document.getElementById('amt-left')?.textContent || '0') :
                    parseFloat(q.dataset.amt || '0');
                setInput(v);
                input.focus();
            });
        });

        // Bahşiş ekleme akışı kaldırıldı

        // İndirim önizleme & uygulama
        const btnApplyDiscount = document.getElementById('btnApplyDiscount');
        const previewModalEl = document.getElementById('discountPreviewModal');
        const previewBody = document.getElementById('discountPreviewBody');
        const prevOrigTotal = document.getElementById('prevOrigTotal');
        const prevDiscTotal = document.getElementById('prevDiscTotal');
        const prevNewTotal = document.getElementById('prevNewTotal');
        const confirmDiscountBtn = document.getElementById('confirmDiscountBtn');

        function parsePriceText(txt){
            return parseTR(String(txt||'0').replace(/[^0-9,\.]/g,''));
        }

        function formatTRY(n){
            return new Intl.NumberFormat('tr-TR',{minimumFractionDigits:2,maximumFractionDigits:2}).format(n);
        }

        function collectCandidateItems() {
            // Seçili checkbox'lar varsa onları, yoksa tüm kalemleri (iptal olmayan) al
            const selected = Array.from(document.querySelectorAll('.item-check:checked'));
            let rows = [];
            const pickAll = selected.length === 0;
            const itemNodes = pickAll ? Array.from(document.querySelectorAll('.list-group-item'))
                                      : selected.map(ch => ch.closest('.list-group-item'));
            itemNodes.forEach(node => {
                if (!node || node.classList.contains('opacity-50')) return; // paid/cancelled
                const chk = node.querySelector('.item-check');
                if (!chk) return;
                const id = parseInt(chk.value,10);
                const right = node.querySelector('.text-end');
                const priceEl = right ? right.querySelector('.fw-semibold') : null;
                const p = parsePriceText(priceEl ? priceEl.textContent : '0');
                if (p <= 0) return;
                const nameEl = node.querySelector('.fw-semibold');
                const name = nameEl ? nameEl.textContent.trim() : ('#'+id);
                rows.push({id, name, line: p});
            });
            return rows;
        }

        function buildEqualSplit(amount, items){
            const total = items.reduce((s,it)=> s + it.line, 0);
            const cap = Math.min(amount, total);
            const n = Math.max(1, items.length);
            const base = Math.floor((cap / n) * 100) / 100;
            let rem = +(cap - base * n).toFixed(2);
            return items.map((it,idx)=>{
                let d = +(base + (rem > 0 ? 0.01 : 0)).toFixed(2);
                if (rem > 0) rem = +(rem - 0.01).toFixed(2);
                d = Math.min(d, it.line);
                return { ...it, disc: d };
            });
        }

        function buildPercentSplit(percent, items){
            const rate = Math.min(100, Math.max(0, percent)) / 100;
            return items.map(it=>{
                const d = Math.min(it.line, +(it.line * rate).toFixed(2));
                return { ...it, disc: d };
            });
        }

        function renderPreview(rows){
            previewBody.innerHTML = '';
            let orig=0, disc=0, news=0;
            rows.forEach(r=>{
                const newVal = Math.max(0, +(r.line - r.disc).toFixed(2));
                orig += r.line; disc += r.disc; news += newVal;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${r.name}</td>
                    <td class="text-end">₺${formatTRY(r.line)}</td>
                    <td class="text-end text-danger">-₺${formatTRY(r.disc)}</td>
                    <td class="text-end">₺${formatTRY(newVal)}</td>
                `;
                previewBody.appendChild(tr);
            });
            prevOrigTotal.textContent = '₺'+formatTRY(orig);
            prevDiscTotal.textContent = '-₺'+formatTRY(disc);
            prevNewTotal.textContent = '₺'+formatTRY(news);
        }

        let lastPlan = null;
        if (btnApplyDiscount) {
            btnApplyDiscount.addEventListener('click', (e)=>{
                e.preventDefault();
                const amtEl = document.getElementById('discountAmount');
                const pctEl = document.getElementById('discountPercent');
                const amount = parseFloat((amtEl?.value || '0').replace(',', '.')) || 0;
                const percent = parseFloat((pctEl?.value || '0').replace(',', '.')) || 0;
                if (amount <= 0 && percent <= 0) { alert('İndirim tutarı ya da yüzde girin'); return; }
                const items = collectCandidateItems();
                if (items.length === 0) { alert('İndirim uygulanacak kalem bulunamadı'); return; }
                const plan = percent > 0 ? buildPercentSplit(percent, items) : buildEqualSplit(amount, items);
                lastPlan = { plan, amount, percent };
                renderPreview(plan);
                if (window.bootstrap && previewModalEl) {
                    const m = new window.bootstrap.Modal(previewModalEl);
                    m.show();
                }
            });
        }

        if (confirmDiscountBtn) {
            confirmDiscountBtn.addEventListener('click', ()=>{
                if (!lastPlan) return;
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = "{{ route('cashier.table.apply-discount', $table->id) }}";
                form.innerHTML = `<input type="hidden" name="_token" value="${token}">`;
                if (lastPlan.percent > 0) {
                    const i = document.createElement('input'); i.type='hidden'; i.name='discount_percent'; i.value=String(lastPlan.percent); form.appendChild(i);
                } else {
                    const i = document.createElement('input'); i.type='hidden'; i.name='discount_amount'; i.value=String(lastPlan.amount); form.appendChild(i);
                }
                // Seçili item'lar varsa sadece onları gönder; yoksa hiç item gönderme -> server tümüne uygular
                const selected = Array.from(document.querySelectorAll('.item-check:checked'));
                if (selected.length > 0) {
                    selected.forEach(ch => {
                        const i = document.createElement('input'); i.type='hidden'; i.name='item_ids[]'; i.value=ch.value; form.appendChild(i);
                    });
                }
                document.body.appendChild(form);
                form.submit();
            });
        }

        // Eski tekli seçim tutar senkronizasyonu kaldırıldı; toplam tutar, seçili kalemlerden hesaplanıyor

        // Seçilen item'ların kalan toplamını tutara yaz
        function sumSelectedToInput() {
            const checks = Array.from(document.querySelectorAll('.item-check:checked'));
            let total = 0;
            checks.forEach(ch => {
                const rem = parseFloat(ch.dataset.remaining || '0') || 0;
                total += rem;
            });
            setInput(total);
        }
        const itemChecks = Array.from(document.querySelectorAll('.item-check'));
        itemChecks.forEach(ch => ch.addEventListener('change', sumSelectedToInput));

        // Seçili kalemleri iptal et (Bootstrap modal ile onay + klasik form POST)
        const btnCancelSelected = document.getElementById('btnCancelSelected');
        const cancelModalEl = document.getElementById('cancelConfirmModal');
        const confirmCancelBtn = document.getElementById('confirmCancelBtn');
        let pendingCancelIds = [];
        if (btnCancelSelected) {
            btnCancelSelected.addEventListener('click', function(){
                pendingCancelIds = Array.from(document.querySelectorAll('.item-check:checked')).map(el => el.value);
                if (pendingCancelIds.length === 0) {
                    alert('İptal için en az bir kalem seçin.');
                    return;
                }
                if (cancelModalEl && window.bootstrap && window.bootstrap.Modal) {
                    // Modal'ı body altına taşı (overflow/transform kırpmalarını önlemek için)
                    if (cancelModalEl.parentNode !== document.body) {
                        document.body.appendChild(cancelModalEl);
                    }
                    const modal = new window.bootstrap.Modal(cancelModalEl);
                    modal.show();
                } else {
                    // Fallback: direkt gönder
                    submitCancelItems(pendingCancelIds);
                }
            });
        }

        function submitCancelItems(ids){
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "{{ route('cashier.table.cancel-items', $table->id) }}";
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            form.innerHTML = `<input type="hidden" name="_token" value="${token}">`;
            ids.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'item_ids[]';
                input.value = id;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
        }

        if (confirmCancelBtn) {
            confirmCancelBtn.addEventListener('click', function(){
                if (!pendingCancelIds || pendingCancelIds.length === 0) return;
                confirmCancelBtn.disabled = true;
                confirmCancelBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>İşleniyor...';
                submitCancelItems(pendingCancelIds);
            });
        }

        // Yardımcılar: virgülden önce/sonra parçala
        let inputMode = 'int'; // 'int' or 'frac'
        let kBuf = ''; // cents buffer while editing frac
        function parts(){
            let val = (input.value || '0,00').trim();
            let [l,k] = val.split(',');
            l = (l||'0').replace(/\./g,'');
            k = (k||'').replace(/[^0-9]/g,'').slice(0,2);
            if(!/^[0-9]+$/.test(l)) l = '0';
            return {l,k};
        }
        function render(l,k){
            l = String(l).replace(/^0+(?=\d)/,'');
            if(l==='') l='0';
            const lFmt = new Intl.NumberFormat('tr-TR',{maximumFractionDigits:0}).format(parseInt(l,10));
            const cents = (inputMode==='frac') ? kBuf : (k || '');
            const kShown = (cents===''? '00' : cents.padEnd(2,'0').slice(0,2));
            input.value = lFmt + ',' + kShown;
        }

        // Keypad event delegation
        const keypad = document.getElementById('keypad');
        if (keypad){
            keypad.addEventListener('click', (e)=>{
                const btn = e.target.closest('.pad-key');
                if(!btn) return;
                const action = btn.dataset.action;
                const key = btn.dataset.key;
                let {l,k} = parts();
                if(action==='backspace'){
                    if(inputMode==='frac'){
                        if(kBuf.length>0){
                            kBuf = kBuf.slice(0,-1);
                        } else {
                            l = l.length>1 ? l.slice(0,-1) : '0';
                        }
                    } else {
                        l = l.length>1 ? l.slice(0,-1) : '0';
                    }
                    return render(l,k);
                }
                if(action==='clear'){
                    inputMode='int';
                    kBuf='';
                    return render('0','');
                }
                if(action==='enter'){
                    return submitPayment();
                }
                if(action==='comma'){
                    // Virgül: mod değiştir (int <-> frac). Frac'a geçerken kuruşu temizle.
                    if(inputMode==='frac'){
                        inputMode='int';
                        kBuf='';
                    } else {
                        inputMode='frac';
                        kBuf='';
                    }
                    return render(l,k);
                }
                if(typeof key !== 'undefined'){
                    if(inputMode==='frac'){
                        // Kuruşu doldur: iki hane buffer üzerinde yönetilir
                        const d = String(key).replace(/\D/g,'');
                        if(d){
                            kBuf = (kBuf + d).slice(0,2);
                        }
                        return render(l,k);
                    } else {
                        if(key==='00'){
                            if(l!=='0') l += '00';
                        } else {
                            l = (l==='0') ? String(key) : (l + String(key));
                        }
                        return render(l,k);
                    }
                }
            });
        }

        // Enter tuşu desteği
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitPayment();
            }
        });

        // Global Enter: input odakta değilken de ödeme yapılabilsin
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            const target = e.target;
            // İndirim alanlarında Enter devre dışı
            const excludedIds = new Set(['discountAmount','discountPercent','discountReason']);
            if (target && (excludedIds.has(target.id) || target.tagName === 'TEXTAREA')) return;
            const amount = parseTR(input.value);
            if (amount > 0) {
                e.preventDefault();
                submitPayment();
            }
        });

        // Backend'e ödeme gönderimi helperları
        function currentMethod(){
            const act = document.querySelector('#payTabs .nav-link.active');
            return act ? (act.dataset.method || 'cash') : 'cash';
        }
        function submitPayment(){
            const amount = parseTR(input.value);
            if (amount <= 0) {
                alert('Lütfen geçerli bir tutar girin');
                return;
            }
            // Optimistic UI: Add to recent payments immediately
            try {
                const paymentList = document.getElementById('recentPayments');
                if (paymentList) {
                    const emptyMsg = paymentList.querySelector('.text-center.text-muted');
                    if (emptyMsg) emptyMsg.remove();
                    const now = new Date();
                    const timeStr = now.getHours().toString().padStart(2, '0') + ':' + now.getMinutes().toString().padStart(2, '0');
                    const method = currentMethod();
                    const item = document.createElement('div');
                    item.className = 'list-group-item px-0 d-flex align-items-center justify-content-between fade-in';
                    item.innerHTML = `
                        <div>
                            <div class="fw-bold">₺${new Intl.NumberFormat('tr-TR',{minimumFractionDigits:2,maximumFractionDigits:2}).format(amount)}</div>
                            <div class="small text-muted"><i class="bi bi-credit-card me-1"></i>${method.toUpperCase()} • ${timeStr}</div>
                        </div>
                        <button class="btn btn-sm btn-outline-secondary" disabled title="Kaydediliyor..."><i class="bi bi-hourglass-split"></i></button>
                    `;
                    paymentList.prepend(item);
                    setTimeout(() => {
                        item.querySelector('button').remove();
                    }, 500);
                }
            } catch (e) { /* no-op */ }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "{{ route('cashier.payments.add', $table->id) }}";
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = token;
            form.appendChild(csrf);

            const amt = document.createElement('input');
            amt.type = 'hidden';
            amt.name = 'amount';
            amt.value = String(amount);
            form.appendChild(amt);

            const meth = document.createElement('input');
            meth.type = 'hidden';
            meth.name = 'method';
            meth.value = currentMethod();
            form.appendChild(meth);

            const ref = document.createElement('input');
            ref.type = 'hidden';
            ref.name = 'ref_no';
            ref.value = (document.getElementById('refNo')?.value || '').trim();
            form.appendChild(ref);

            // Seçilen ürünler: yalnızca kalan > 0 olanlar gönderilsin.
            // Eğer kullanıcı seçim yapmadıysa, otomatik olarak kalan > 0 olan tüm kalemleri gönder.
            let checks = Array.from(document.querySelectorAll('.item-check:checked'))
                .filter(ch => !ch.disabled && (parseFloat(ch.dataset.remaining || '0') > 0));
            const allRemain = Array.from(document.querySelectorAll('.item-check'))
                .filter(ch => !ch.disabled && (parseFloat(ch.dataset.remaining || '0') > 0));
            const isExtraPayment = (checks.length === 0 && allRemain.length === 0);

            if (!isExtraPayment) {
                if (checks.length === 0) {
                    checks = allRemain; // otomatik tüm kalanları ekle
                }
                checks.forEach(ch => {
                    const si = document.createElement('input');
                    si.type = 'hidden';
                    si.name = 'selected_items[]';
                    si.value = ch.value;
                    form.appendChild(si);
                });
            } else {
                // Ek ödeme: modal ile sebep iste
                const modalEl = document.getElementById('extraReasonModal');
                const inputEl = document.getElementById('extraReasonInput');
                const confirmBtn = document.getElementById('extraReasonConfirm');
                if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
                    alert('Ek ödeme nedeni girişi için modal açılamadı.');
                    return;
                }
                const m = new window.bootstrap.Modal(modalEl);
                inputEl.value = '';
                let handled = false;
                const onConfirm = () => {
                    if (handled) return; handled = true;
                    const val = (inputEl.value || '').trim();
                    if (!val) { alert('Sebep açıklama zorunludur.'); handled=false; return; }
                    const r = document.createElement('input'); r.type='hidden'; r.name='extra_reason'; r.value=val; form.appendChild(r);
                    // modal kapat ve formu gönder
                    m.hide();
                    setTimeout(()=>{ document.body.appendChild(form); form.submit(); }, 100);
                    // cleanup listener
                    confirmBtn.removeEventListener('click', onConfirm);
                };
                confirmBtn.addEventListener('click', onConfirm);
                m.show();
                return; // burada bekle, submit onaydan sonra yapılacak
            }

            // Bahşiş: aynı formda da gönderilebilir
            const tipEl = document.getElementById('tipAmount');
            if (tipEl) {
                const tipVal = parseFloat((tipEl.value || '0').replace(',', '.')) || 0;
                if (tipVal > 0) {
                    const tip = document.createElement('input');
                    tip.type = 'hidden';
                    tip.name = 'tip_amount';
                    tip.value = String(tipVal);
                    form.appendChild(tip);
                }
            }

            document.body.appendChild(form);
            form.submit();
        }
        if (add) { add.addEventListener('click', submitPayment); }

        // Hesabı kapat: modal ile onay + klasik POST
        const btnClose = document.getElementById('btnClose');
        const closeModalEl = document.getElementById('closeConfirmModal');
        const confirmCloseBtn = document.getElementById('confirmCloseBtn');
        if (btnClose) {
            btnClose.addEventListener('click', function(){
                if (closeModalEl && window.bootstrap && window.bootstrap.Modal) {
                    if (closeModalEl.parentNode !== document.body) {
                        document.body.appendChild(closeModalEl);
                    }
                    const modal = new window.bootstrap.Modal(closeModalEl);
                    modal.show();
                } else {
                    // Fallback: browser confirm
                    if(!confirm('Hesabı kapatmak ve masayı boşaltmak istiyor musunuz?')) return;
                    try {
                        const autoPrint = document.getElementById('autoPrintReceipt');
                        if (autoPrint && autoPrint.checked) {
                            // Fiş PDF'ini yeni sekmede aç (siparişler kapanmadan önce)
                            window.open("{{ route('cashier.table.receipt.pdf', $table->id) }}", '_blank');
                        }
                    } catch(e) { /* no-op */ }
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = "{{ route('cashier.table.close', $table->id) }}";
                    const token = document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content');
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = token;
                    form.appendChild(csrf);
                    // Gönderimde isteğe bağlı bilgi olarak auto_print bayrağını da iletelim (sunucu gerekirse kullanabilir)
                    const ap = document.createElement('input');
                    ap.type = 'hidden';
                    ap.name = 'auto_print';
                    ap.value = (document.getElementById('autoPrintReceipt')?.checked ? '1' : '0');
                    form.appendChild(ap);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
        if (confirmCloseBtn) {
            confirmCloseBtn.addEventListener('click', function(){
                confirmCloseBtn.disabled = true;
                confirmCloseBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>İşleniyor...';
                try {
                    const autoPrint = document.getElementById('autoPrintReceipt');
                    if (autoPrint && autoPrint.checked) {
                        // Fiş PDF'ini yeni sekmede aç (siparişler kapanmadan önce)
                        window.open("{{ route('cashier.table.receipt.pdf', $table->id) }}", '_blank');
                    }
                } catch(e) { /* no-op */ }
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = "{{ route('cashier.table.close', $table->id) }}";
                const token = document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content');
                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = token;
                form.appendChild(csrf);
                const ap = document.createElement('input');
                ap.type = 'hidden';
                ap.name = 'auto_print';
                ap.value = (document.getElementById('autoPrintReceipt')?.checked ? '1' : '0');
                form.appendChild(ap);
                document.body.appendChild(form);
                form.submit();
            });
        }

        // Bahşiş yüzde butonları
        document.querySelectorAll('.tip-chip').forEach(chip => {
            chip.addEventListener('click', () => {
                const percent = parseFloat(chip.dataset.tip);
                const total = parseTR(document.querySelector('.summary-item .value:nth-of-type(3)')?.textContent || '0');
                const tipAmount = (total * percent) / 100;
                const tipInput = chip.closest('.card-body').querySelector('input[type="number"]');
                if (tipInput) {
                    tipInput.value = fmt(tipAmount);
                }
            });
        });

        // Yenile butonu
        const refreshBtn = document.getElementById('btn-refresh');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                const icon = refreshBtn.querySelector('i');
                icon.style.animation = 'spin 0.5s linear';
                setTimeout(() => {
                    icon.style.animation = '';
                    location.reload();
                }, 500);
            });
        }

        // (duplicate closeBtn handler removed; using POST handler above)

        // Nakit için referans alanını gizle
        if (refFields) {
            refFields.style.display = 'none';
        }

        // Sayfa yüklendiğinde animasyonlar
        document.querySelectorAll('.fade-in').forEach((el, index) => {
            el.style.animationDelay = `${index * 0.1}s`;
        });

        // Fiş Önizleme & PDF
        const btnPrint = document.getElementById('btnPrintReceipt');
        if (btnPrint) {
            btnPrint.addEventListener('click', async ()=>{
                try {
                    const res = await fetch("{{ route('cashier.table.receipt.preview', $table->id) }}", { headers: { 'Accept': 'application/json' } });
                    const j = await res.json();
                    if (!j.ok) { alert(j.message || 'Bu masada yazdırılacak ödenmiş kalem bulunmuyor.'); return; }

                    // Modal içini doldur
                    const fmt = (n)=> new Intl.NumberFormat('tr-TR',{minimumFractionDigits:2,maximumFractionDigits:2}).format(n);
                    const rowsEl = document.getElementById('r_rows');
                    const metaEl = document.getElementById('r_meta');
                    const rExtra = document.getElementById('r_extra');
                    const rDisc = document.getElementById('r_disc');
                    const rTotal = document.getElementById('r_total');
                    const extrasWrap = document.getElementById('r_extras_wrap');
                    const extrasList = document.getElementById('r_extras_list');
                    rowsEl.innerHTML = '';
                    (j.items||[]).forEach(it=>{
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${it.product}</td>
                            <td class="text-end">${fmt(it.qty)}</td>
                            <td class="text-end">${fmt(it.unit)}</td>
                            <td class="text-end">${fmt(it.subtotal)}</td>
                        `;
                        rowsEl.appendChild(tr);
                    });
                    metaEl.textContent = `Tarih: ${j.datetime}`;
                    rExtra.textContent = fmt(j.extra_payments||0);
                    rDisc.textContent = fmt(j.discount_total||0);
                    rTotal.textContent = fmt(j.grand_total||0);

                    // Extras list
                    extrasList.innerHTML = '';
                    const extras = Array.isArray(j.extras) ? j.extras : [];
                    if (extras.length > 0) {
                        extras.forEach(ex => {
                            const div = document.createElement('div');
                            div.className = 'list-group-item px-0 d-flex align-items-center justify-content-between';
                            const reason = (ex.reason || 'Açıklama yok');
                            const when = ex.created_at ? `<div class="small text-muted">${ex.created_at}</div>` : '';
                            div.innerHTML = `
                                <div>
                                    <div class="fw-semibold">${reason}</div>
                                    ${when}
                                </div>
                                <div class="fw-bold">${fmt(ex.amount||0)}</div>
                            `;
                            extrasList.appendChild(div);
                        });
                        extrasWrap.style.display = '';
                    } else {
                        extrasWrap.style.display = 'none';
                    }

                    const modalEl = document.getElementById('receiptPreviewModal');
                    if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                        const m = new window.bootstrap.Modal(modalEl);
                        m.show();
                        const confirmBtn = document.getElementById('r_confirm');
                        if (confirmBtn) {
                            confirmBtn.onclick = ()=>{
                                confirmBtn.disabled = true;
                                confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>İndiriliyor...';
                                const pdfUrl = "{{ route('cashier.table.receipt.pdf', $table->id) }}";
                                const a = document.createElement('a'); a.href = pdfUrl; a.target = '_blank'; document.body.appendChild(a); a.click(); a.remove();
                                setTimeout(()=>{ confirmBtn.disabled = false; confirmBtn.innerHTML = '<i class="bi bi-download"></i> Onayla ve PDF İndir'; }, 1200);
                            };
                        }
                    }
                } catch (e) { alert('Fiş hazırlanırken hata oluştu'); }
            });
        }
    })();
    setInterval(() => { if (document.visibilityState === 'visible') { window.location.reload(); } }, 60000);

    </script>
@endsection