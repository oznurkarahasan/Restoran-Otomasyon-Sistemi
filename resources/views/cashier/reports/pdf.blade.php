{{-- resources/views/cashier/reports/pdf.blade.php --}}
<!doctype html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Gün Sonu Raporu - {{ date('d.m.Y') }}</title>
  <style>
    body{font-family: DejaVu Sans, Arial, Helvetica, sans-serif;font-size:12px;color:#111}
    h1,h2,h3{margin:0 0 6px}
    .muted{color:#666}
    .section{margin-bottom:16px}
    table{width:100%;border-collapse:collapse}
    th,td{border:1px solid #ddd;padding:6px 8px}
    th{background:#f5f5f5;text-align:left}
    .text-right{text-align:right}
    .text-center{text-align:center}
    .small{font-size:11px}
    .mb-6{margin-bottom:6px}
    .text-capitalize{text-transform:capitalize}
  </style>
</head>
<body>
  <h2>Gün Sonu Raporu</h2>
  <div class="muted mb-6">Tarih: {{ date('d.m.Y H:i') }}</div>

  @php
    $r = is_array($report ?? null) ? $report : [];
    $methodMap = ['cash'=>'nakit','card'=>'kart','meal'=>'yemek kartı','qr'=>'qr'];
    $statusMap = [
      'pending'=>'Bekliyor','preparing'=>'Hazırlanıyor','ready'=>'Hazır','delivered'=>'Teslim edildi',
      'paid'=>'Ödendi','cancelled'=>'İptal edildi','refunded'=>'İade edildi'
    ];
  @endphp

  <div class="section">
    <h3>Özet</h3>
    <table>
      <tbody>
        <tr><th>Toplam Satış</th><td class="text-right">₺{{ number_format((float)($r['total_sales'] ?? 0),2,',','.') }}</td></tr>
        <tr><th>Kasadaki Nakit</th><td class="text-right">₺{{ number_format((float)($r['cash_total'] ?? 0),2,',','.') }}</td></tr>
        <tr><th>Açık Masa</th><td class="text-right">{{ (int)($r['open_tables_count'] ?? 0) }}</td></tr>
        <tr><th>Toplam Sipariş (bugün)</th><td class="text-right">{{ (int)($r['total_orders_today'] ?? 0) }}</td></tr>
      </tbody>
    </table>
  </div>

  <div class="section">
    <h3>Ödeme Türleri Dağılımı</h3>
    <table>
      <thead><tr><th>Ödeme Türü</th><th class="text-right">Tutar</th></tr></thead>
      <tbody>
        @forelse(($r['by_method'] ?? []) as $method => $amount)
          <tr>
            <td class="text-capitalize">{{ $methodMap[$method] ?? $method }}</td>
            <td class="text-right">₺{{ number_format((float)$amount,2,',','.') }}</td>
          </tr>
        @empty
          <tr><td colspan="2" class="text-center muted small">Kayıt yok</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="section">
    <h3>En Çok Satan Ürünler</h3>
    <table>
      <thead><tr><th>#</th><th>Ürün</th><th class="text-center">Adet</th><th class="text-right">Gelir</th></tr></thead>
      <tbody>
        @forelse(($r['product_stats'] ?? []) as $i => $p)
          <tr>
            <td class="text-center">{{ $i + 1 }}</td>
            <td>{{ $p['name'] ?? '-' }}</td>
            <td class="text-center">{{ (int)($p['qty'] ?? 0) }}</td>
            <td class="text-right">₺{{ number_format((float)($p['revenue'] ?? 0),2,',','.') }}</td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center muted small">Kayıt yok</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="section">
    <h3>Açık Siparişler</h3>
    <table>
      <thead><tr><th>Masa</th><th>Müşteri</th><th>Durum</th><th class="text-right">Toplam</th></tr></thead>
      <tbody>
        @forelse(($r['open_orders'] ?? []) as $o)
          <tr>
            <td>{{ $o['table_name'] ?? '-' }}</td>
            <td>{{ $o['customer_name'] ?? '-' }}</td>
            <td>{{ $statusMap[strtolower((string)($o['status'] ?? ''))] ?? '—' }}</td>
            <td class="text-right">₺{{ number_format((float)($o['total_amount'] ?? 0),2,',','.') }}</td>
          </tr>
        @empty
          <tr><td colspan="4" class="text-center muted small">Kayıt yok</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="section">
    <h3>Geçmiş Siparişler (Detaylı)</h3>
    @forelse(($r['past_orders'] ?? []) as $po)
      <div style="margin-bottom:10px;">
        <strong>{{ $po['table_name'] ?? '-' }}</strong>
        <span class="muted small"> | {{ $po['customer_name'] ?? '-' }} | {{ $po['waiter_name'] ?? '-' }}</span>
      </div>

      <table class="small" style="margin-bottom:6px;">
        <thead>
          <tr>
            <th>Ürün</th><th class="text-center">Adet</th><th class="text-right">Birim</th>
            <th class="text-right">Ara Toplam</th><th class="text-right">İndirim</th>
            <th class="text-right">Kalem Toplam</th><th>Durum</th>
          </tr>
        </thead>
        <tbody>
          @php $items = $po['items'] ?? []; @endphp
          @forelse($items as $it)
            @php $dAmt = (float)($it['discount_amount'] ?? 0); @endphp
            <tr>
              <td>{{ $it['product_name'] ?? '-' }}</td>
              <td class="text-center">{{ (int)($it['quantity'] ?? 0) }}</td>
              <td class="text-right">₺{{ number_format((float)($it['price'] ?? 0),2,',','.') }}</td>
              <td class="text-right">₺{{ number_format((float)($it['pre_total'] ?? 0),2,',','.') }}</td>
              <td class="text-right">-₺{{ number_format($dAmt,2,',','.') }}</td>
              <td class="text-right">₺{{ number_format((float)($it['line_total'] ?? 0),2,',','.') }}</td>
              <td>{{ $statusMap[strtolower((string)($it['status'] ?? ''))] ?? '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center muted small">Kalem yok</td></tr>
          @endforelse
        </tbody>
        <tfoot>
          <tr>
            <td colspan="4"></td>
            <td class="text-right"><strong>Sipariş İndirimi</strong></td>
            <td class="text-right">-₺{{ number_format((float)($po['order_discount'] ?? 0),2,',','.') }}</td>
            <td></td>
          </tr>
        </tfoot>
      </table>

      <table class="small" style="margin-bottom:16px;">
        <thead><tr><th>Ödeme Türü</th><th>Ref</th><th class="text-right">Tutar</th><th>Tarih</th></tr></thead>
        <tbody>
          @php $pays = $po['payments'] ?? []; @endphp
          @forelse($pays as $p)
            <tr>
              <td class="text-capitalize">{{ $methodMap[$p['method'] ?? ''] ?? ($p['method'] ?? '-') }}</td>
              <td>{{ $p['ref_no'] ?? '' }}</td>
              <td class="text-right">₺{{ number_format((float)($p['amount'] ?? 0),2,',','.') }}</td>
              <td>{{ $p['created_at'] ?? '' }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center muted small">Ödeme yok</td></tr>
          @endforelse
        </tbody>
      </table>
    @empty
      <div class="muted small">Kayıt yok.</div>
    @endforelse
  </div>
</body>
</html>
