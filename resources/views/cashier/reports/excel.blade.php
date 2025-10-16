<!doctype html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Gün Sonu Raporu (Excel)</title>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cccccc; padding: 6px 8px; }
        th { background: #efefef; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    @php
        $r = is_array($report ?? null) ? $report : [];
        $methodMap = ['cash' => 'nakit', 'card' => 'kart', 'meal' => 'yemek kartı', 'qr' => 'qr'];
        $statusMap = [
            'pending' => 'Bekliyor',
            'preparing' => 'Hazırlanıyor',
            'ready' => 'Hazır',
            'delivered' => 'Teslim edildi',
            'paid' => 'Ödendi',
            'cancelled' => 'İptal edildi',
            'refunded' => 'İade edildi',
        ];
    @endphp

    <h3>Özet</h3>
    <table>
        <tbody>
            <tr>
                <th>Toplam Satış</th>
                <td class="text-right">{{ number_format((float) ($r['total_sales'] ?? 0), 2, ',', '.') }}</td>
            </tr>
            <tr>
                <th>Kasadaki Nakit</th>
                <td class="text-right">{{ number_format((float) ($r['cash_total'] ?? 0), 2, ',', '.') }}</td>
            </tr>
            <tr>
                <th>Açık Masa</th>
                <td class="text-right">{{ (int) ($r['open_tables_count'] ?? 0) }}</td>
            </tr>
            <tr>
                <th>Toplam Sipariş (bugün)</th>
                <td class="text-right">{{ (int) ($r['total_orders_today'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <h3>Ödeme Türleri Dağılımı</h3>
    <table>
        <thead>
            <tr>
                <th>Ödeme Türü</th>
                <th class="text-right">Tutar</th>
            </tr>
        </thead>
        <tbody>
        @foreach(($r['by_method'] ?? []) as $method => $amount)
            <tr>
                <td>{{ $methodMap[$method] ?? $method }}</td>
                <td class="text-right">{{ number_format((float) $amount, 2, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h3>En Çok Satan Ürünler</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Ürün</th>
                <th class="text-center">Adet</th>
                <th class="text-right">Gelir</th>
            </tr>
        </thead>
        <tbody>
        @foreach(($r['product_stats'] ?? []) as $i => $p)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $p['name'] ?? '-' }}</td>
                <td class="text-center">{{ (int) ($p['qty'] ?? 0) }}</td>
                <td class="text-right">{{ number_format((float) ($p['revenue'] ?? 0), 2, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h3>Açık Siparişler</h3>
    <table>
        <thead>
            <tr>
                <th>Masa</th>
                <th>Müşteri</th>
                <th>Durum</th>
                <th class="text-right">Toplam</th>
            </tr>
        </thead>
        <tbody>
        @foreach(($r['open_orders'] ?? []) as $o)
            <tr>
                <td>{{ $o['table_name'] ?? '-' }}</td>
                <td>{{ $o['customer_name'] ?? '-' }}</td>
                <td>{{ $statusMap[strtolower((string)($o['status'] ?? ''))] ?? '—' }}</td>
                <td class="text-right">{{ number_format((float) ($o['total_amount'] ?? 0), 2, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h3>Geçmiş Siparişler (Detay)</h3>
    @foreach(($r['past_orders'] ?? []) as $po)
        <h4 style="margin:8px 0 4px 0;">{{ $po['table_name'] ?? '-' }} | {{ $po['customer_name'] ?: '-' }} | {{ $po['waiter_name'] ?: '-' }}</h4>
        <table>
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th class="text-center">Adet</th>
                    <th class="text-right">Birim</th>
                    <th class="text-right">Ara Toplam</th>
                    <th class="text-right">İndirim</th>
                    <th class="text-right">Kalem Toplam</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
            @foreach(($po['items'] ?? []) as $it)
                <tr>
                    <td>{{ $it['product_name'] ?? '-' }}</td>
                    <td class="text-center">{{ (int) ($it['quantity'] ?? 0) }}</td>
                    <td class="text-right">{{ number_format((float) ($it['price'] ?? 0), 2, ',', '.') }}</td>
                    <td class="text-right">{{ number_format((float) ($it['pre_total'] ?? 0), 2, ',', '.') }}</td>
                    <td class="text-right">{{ number_format((float) ($it['discount_amount'] ?? 0), 2, ',', '.') }}</td>
                    <td class="text-right">{{ number_format((float) ($it['line_total'] ?? 0), 2, ',', '.') }}</td>
                    <td>{{ $statusMap[strtolower((string)($it['status'] ?? ''))] ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <table>
            <thead>
                <tr>
                    <th>Ödeme Türü</th>
                    <th>Ref</th>
                    <th class="text-right">Tutar</th>
                    <th>Tarih</th>
                </tr>
            </thead>
            <tbody>
            @foreach(($po['payments'] ?? []) as $p)
                <tr>
                    <td>{{ $methodMap[$p['method'] ?? ''] ?? ($p['method'] ?? '-') }}</td>
                    <td>{{ $p['ref_no'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float) ($p['amount'] ?? 0), 2, ',', '.') }}</td>
                    <td>{{ $p['created_at'] ?? '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endforeach
</body>
</html>
