@extends('layouts.cashier')

@section('title', 'Kasa Paneli')

@section('content')
<div class="container-fluid py-4">

    {{-- Arama ve Filtreleme --}}
    <div class="row g-3 mb-4 search-filter-row">
        <div class="col-12 col-md-6">
            <form method="GET" action="{{ route('cashier.dashboard') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Masa ara (numara/isim)"
                    value="{{ $search }}">
                <button type="submit" class="btn btn-dark">
                    <i class="bi bi-search"></i>
                </button>
            </form>
        </div>
        <div class="col-12 col-md-6">
            <form method="GET" action="{{ route('cashier.dashboard') }}" class="d-flex gap-2">
                <input type="hidden" name="search" value="{{ $search }}">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Tüm Durumlar</option>
                    <option value="empty" {{ $statusFilter === 'empty' ? 'selected' : '' }}>Boş</option>
                    <option value="open" {{ $statusFilter === 'open' ? 'selected' : '' }}>Dolu</option>
                    <option value="closed" {{ $statusFilter === 'closed' ? 'selected' : '' }}>Kapandı</option>
                </select>
            </form>
        </div>
    </div>

    {{-- İki kolon düzen: Sol masalar, sağ gün sonu özet --}}
    <div class="row g-3">
        <div class="col-12 col-lg-9">
            <div class="row g-3">
                @forelse($tables as $table)
                    <div class="col-12 col-sm-6 col-md-4">
                        <div class="card h-100 shadow-sm table-card position-relative"
                            style="min-height: 200px; cursor: pointer;">
                            <a href="{{ route('cashier.table', $table->id) }}" class="stretched-link"
                                aria-label="{{ $table->name }} detay"></a>
                            <div class="card-body d-flex flex-column">
                                {{-- Kart üst başlığı: Masa adı + durum/kalem rozetleri --}}
                                <div class="d-flex flex-wrap justify-content-between align-items-start mb-3 gap-2">
                                    <h5 class="card-title mb-0 text-truncate" title="{{ $table->name }}">{{ $table->name }}
                                    </h5>

                                    @php
                                        // Durum önceliği: Kapalı > Kapanıyor > Açık > Boş
                                        $statusText = 'Boş';
                                        $statusBadge = 'text-bg-success';
                                        $statusIcon = 'bi-check-circle';

                                        if ($table->is_closed) {
                                            $statusText = 'Kapalı';
                                            $statusBadge = 'text-bg-secondary';
                                            $statusIcon = 'bi-lock-fill';
                                        } elseif ($table->is_closing) {
                                            $statusText = 'Kapanıyor';
                                            $statusBadge = 'text-bg-warning';
                                            $statusIcon = 'bi-hourglass-split';
                                        } elseif ($table->is_open) {
                                            $statusText = 'Dolu';
                                            $statusBadge = 'text-bg-primary';
                                            $statusIcon = 'bi-door-open';
                                        } else {
                                            $statusText = 'Boş';
                                            $statusBadge = 'text-bg-success';
                                            $statusIcon = 'bi-check-circle';
                                        }
                                    @endphp
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge {{ $statusBadge }} d-inline-flex align-items-center gap-1">
                                            <i class="bi {{ $statusIcon }}"></i> {{ $statusText }}
                                        </span>
                                        @if(($table->remaining_amount ?? 0) > 0)
                                            <span class="badge text-bg-danger d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-cash-coin"></i> Kalan
                                                ₺{{ number_format((float) $table->remaining_amount, 2, ',', '.') }}
                                            </span>
                                        @endif
                                        @if(!is_null($table->wait_minutes))
                                            <span
                                                class="badge text-bg-light text-muted border d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-stopwatch"></i> {{ (int) $table->wait_minutes }} dk
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Kart gövdesi ilk satır: Garson / Kişi / Sipariş adedi --}}
                                <div class="small text-muted mb-2 d-flex flex-wrap align-items-center gap-3">
                                    @if($table->waiter)
                                        <span><i class="bi bi-person-badge me-1"></i>Garson: <span
                                                class="text-dark">{{ $table->waiter->name }}</span></span>
                                    @endif
                                    @if(!empty($table->guest_count))
                                        <span><i class="bi bi-people me-1"></i>Kişi: <span
                                                class="text-dark">{{ (int) $table->guest_count }}</span></span>
                                    @endif
                                    @if(($table->item_count ?? 0) > 0)
                                        <span><i class="bi bi-list-check me-1"></i>Sipariş: <span
                                                class="text-dark">{{ (int) $table->item_count }} kalem</span></span>
                                    @endif
                                </div>

                                {{-- Hızlı görsel ipuçları --}}
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    @if($table->is_partial_paid)
                                        <span
                                            class="badge rounded-pill text-bg-light border text-danger d-inline-flex align-items-center gap-1"
                                            title="Ödeme alındı (kısmi)">
                                            <i class="bi bi-receipt-cutoff"></i> Kısmi Ödeme
                                        </span>
                                    @endif
                                    @if(!is_null($table->wait_minutes) && $table->wait_minutes >= 20)
                                        <span class="badge rounded-pill text-bg-warning d-inline-flex align-items-center gap-1"
                                            title="Uzun bekleme">
                                            <i class="bi bi-clock-history"></i> >20 dk
                                        </span>
                                    @endif
                                    @if(optional($table->active_order)->kitchen_printed ?? false)
                                        <span class="badge rounded-pill text-bg-info d-inline-flex align-items-center gap-1"
                                            title="Mutfak fişi basıldı">
                                            <i class="bi bi-printer"></i> Mutfak
                                        </span>
                                    @endif
                                </div>

                                {{-- Alt bilgi --}}
                                <div class="mt-auto small text-muted">
                                    @if($table->active_order)
                                        <span class="me-2"><i class="bi bi-clock me-1"></i>Sipariş:
                                            {{ optional($table->active_order->created_at)->format('H:i') }}</span>
                                        <span class="me-2"><i class="bi bi-wallet2 me-1"></i>Toplam:
                                            ₺{{ number_format((float) ($table->total_amount ?? 0), 2, ',', '.') }}</span>
                                    @else
                                        <span><i class="bi bi-check2-circle me-1"></i>Masa boş</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle me-2"></i>
                            @if($search || $statusFilter !== 'all')
                                Arama kriterlerinize uygun masa bulunamadı.
                            @else
                                Henüz masa eklenmemiş.
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="col-12 col-lg-3">
            <div class="position-sticky" style="top: 1rem;">
                <div class="card shadow-sm mb-3">
                    <div class="card-header fw-semibold d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-graph-up-arrow me-1"></i>Gün Sonu Özet</span>
                        
                    </div>
                    <div class="card-body">
                        @php($ds = $daySummary ?? [])
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex justify-content-between">
                                <span>Toplam Satış</span>
                                <span
                                    class="fw-semibold">₺{{ number_format((float) ($ds['total_sales'] ?? 0), 2, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Kasadaki Nakit</span>
                                <span
                                    class="fw-semibold">₺{{ number_format((float) ($ds['cash_in_drawer'] ?? 0), 2, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Sipariş Sayısı</span>
                                <span class="fw-semibold">{{ (int) ($ds['total_orders_today'] ?? 0) }}
                            </div>
                            <div class="border-top pt-2 mt-1">
                                <div class="fw-semibold mb-1">En Çok Satanlar</div>
                                <div class="small">
                                    @forelse(($ds['top_products'] ?? []) as $p)
                                        <div class="d-flex justify-content-between">
                                            <span class="text-truncate" title="{{ $p->name }}">{{ $p->name }}</span>
                                            <span class="ms-2">{{ (int) $p->qty }} adet</span>
                                        </div>
                                    @empty
                                        <div class="text-muted">Kayıt yok</div>
                                    @endforelse
                                </div>
                            </div>
                            <div class="border-top pt-2 mt-1">
                                <div class="fw-semibold mb-1">Ödeme Yöntemleri</div>
                                <div class="small">
                                    @php($pd = $ds['payment_distribution'] ?? [])
                                    @forelse($pd as $row)
                                        <div class="d-flex justify-content-between">
                                            <span class="text-capitalize">{{ $row['method'] }}</span>
                                            <span
                                                class="ms-2">%{{ number_format((float) $row['percent'], 1, ',', '.') }}</span>
                                        </div>
                                    @empty
                                        <div class="text-muted">Kayıt yok</div>
                                    @endforelse
                                </div>
                            </div>
                            <div class="pt-2">
                                <a href="{{ route('cashier.reports.day') }}"
                                    class="btn btn-sm btn-outline-primary w-100">Ayrıntıya Git</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
    <script>
        (function () {
            // 60 saniyede bir; sekme görünürse sayfayı yenile
            const INTERVAL_MS = 60000;

            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    // İstersen odaklı input varsa yenilemeyi erteleyebilirsin:
                    // if (document.activeElement && ['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) return;

                    window.location.reload();
                    // Alternatif (cache’i bypass etmeyi zorlamak istersen):
                    // window.location.replace(window.location.pathname + window.location.search + '#autorefresh=' + Date.now());
                }
            }, INTERVAL_MS);
        })();
    </script>
@endpush

@endsection