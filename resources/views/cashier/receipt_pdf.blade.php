<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fis</title>
    <style>
        @page {
            margin: 10mm;
        }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            color: #000;
        }

        .title {
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 6px;
        }

        .meta {
            margin-bottom: 10px;
        }

        .meta div {
            line-height: 1.2;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 6px 4px;
        }

        th {
            text-align: left;
            border-bottom: 1px solid #000;
            font-weight: 700;
        }

        td.num,
        th.num {
            text-align: right;
        }

        tr.sep td {
            border-top: 1px solid #000;
        }

        .total-row td {
            font-weight: 700;
        }

        .small {
            font-size: 11px;
            color: #444;
        }
    </style>
</head>

<body>
    <div class="title">Fiş Önizleme — Masa {{ data_get($d, 'table.name', '') }}</div>
    <div class="meta">
        <div>Tarih: {{ data_get($d, 'datetime', '') }}</div>
        <div>Masa No: {{ data_get($d, 'table.name', '') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Ürün</th>
                <th class="num">Adet</th>
                <th class="num">Birim</th>
                <th class="num">Ara Toplam</th>
            </tr>
        </thead>
        <tbody>
            @foreach((array) data_get($d, 'items', []) as $it)
                <tr>
                    <td>{{ $it['product'] }}</td>
                    <td class="num">{{ number_format((float) $it['qty'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) $it['unit'], 2, ',', '.') }}</td>
                    <td class="num">{{ number_format((float) $it['subtotal'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="sep">
                <td colspan="4"></td>
            </tr>
            @php $extras = (array) data_get($d, 'extras', []); @endphp
            @if(count($extras) > 0)
                <tr>
                    <td colspan="4"><strong>Ek Ödemeler</strong></td>
                </tr>
                @foreach($extras as $ex)
                    <tr>
                        <td colspan="3">{{ $ex['reason'] ?: 'Açıklama yok' }} @if(!empty($ex['created_at']))<span
                        class="small">• {{ $ex['created_at'] }}</span>@endif</td>
                        <td class="num">{{ number_format((float) $ex['amount'], 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="sep">
                    <td colspan="4"></td>
                </tr>
            @endif
            <tr>
                <td colspan="3" class="num">Ek Ödemeler</td>
                <td class="num">{{ number_format((float) data_get($d, 'extra_payments', 0), 2, ',', '.') }}</td>
            </tr>
            <tr>
                <td colspan="3" class="num">Yapılan İndirim</td>
                <td class="num">{{ number_format((float) data_get($d, 'discount_total', 0), 2, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="3" class="num">Genel Toplam</td>
                <td class="num">{{ number_format((float) data_get($d, 'grand_total', 0), 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="small" style="margin-top:8px;">ZeroServe •
        Fis_Masa_{{ Str::slug(data_get($d, 'table.name', 'masa'), '_') }}</div>
</body>

</html>