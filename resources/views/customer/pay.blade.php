<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Ã–deme | SoftFood</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    {{-- Global --}}
    <link rel="stylesheet" href="{{ asset('css/public.css') }}">

    {{-- Sayfaya Ã¶zgÃ¼ CSS --}}
    <link rel="stylesheet" href="{{ asset('css/qr_customer.css') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        /* === Genel dÃ¼zen ve Ã¼st boÅŸluk === */
        body.page-pay {
            /* Safe area + Ã¼st boÅŸluk */
            padding-top: calc(env(safe-area-inset-top, 0px) + 16px);
            background: rgb(0, 0, 0);
        }

        /* KÃ¼Ã§Ã¼k ekranlarda Ã¼st boÅŸluÄŸu biraz arttÄ±r */
        @media (max-width: 640px) {
            body.page-pay {
                padding-top: calc(env(safe-area-inset-top, 0px) + 24px);
            }
        }

        .page-container {
            /* Ãœst + alt nefes alanÄ± */
            margin-top: clamp(12px, 3vh, 32px);
            margin-bottom: clamp(32px, 8vh, 96px);
            /* â¬…ï¸ footerâ€™dan Ã¶nce boÅŸluk */
        }

        .cart-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .cart-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
        }

        .item-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .item-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #f97316, #fb923c);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .item-card:hover {
            border-color: #f97316;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.2);
        }

        .item-card.selected {
            border-color: #f97316;
            background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
        }

        .item-card.selected::before {
            transform: scaleY(1);
        }

        .item-card.paid {
            opacity: 0.6;
            background: #f3f4f6;
        }

        .divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, #e5e7eb, transparent);
            margin: 1.5rem 0;
        }

        .add-btn {
            background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
            color: white;
            padding: 1rem;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.4);
            width: 100%;
        }

        .add-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.5);
        }

        .add-btn:disabled {
            background: #d1d5db;
            cursor: not-allowed;
            box-shadow: none;
        }

        .back-btn {
            background: white;
            color: #6b7280;
            padding: 1rem;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            border-color: #f97316;
            color: #f97316;
            transform: translateY(-2px);
        }

        .mine-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            border: none;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .mine-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .checkbox-custom {
            appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #d1d5db;
            border-radius: 6px;
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .checkbox-custom:checked {
            background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
            border-color: #f97316;
        }

        .checkbox-custom:checked::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 12px;
        }

        .checkbox-custom:indeterminate {
            background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
            border-color: #f97316;
        }

        .checkbox-custom:indeterminate::after {
            content: '\f068';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 12px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 0.75rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .total-display {
            background: linear-gradient(135deg, #f97316 0%, #fb923c 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            box-shadow: 0 8px 25px rgba(249, 115, 22, 0.3);
        }

        .toolbar {
            background: #f9fafb;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            border: 1px solid #e5e7eb;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #9ca3af;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .5
            }
        }

        .pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* === Responsive iyileÅŸtirmeler === */
        @media (max-width: 768px) {

            /* BaÅŸlÄ±k ve geri dÃ¶n butonu alt alta gelsin */
            .header-row {
                flex-direction: column;
                align-items: stretch;
                gap: .75rem;
            }

            .back-btn {
                width: 100%;
            }
        }

        @media (max-width: 640px) {
            .cart-card {
                padding: 1rem;
            }

            .item-card {
                padding: 0.75rem;
            }

            .toolbar {
                padding: .75rem;
            }

            .toolbar .actions {
                width: 100%;
                gap: .5rem;
            }

            .toolbar .actions>* {
                flex: 1 1 auto;
            }

            .mine-btn {
                width: 100%;
            }

            .total-display {
                padding: 1rem;
            }

            h1.font-playfair {
                font-size: 1.5rem;
            }
        }

        /* Print */
        @media print {
            body {
                background: white;
                padding-top: 0;
            }

            .back-btn,
            .add-btn,
            .mine-btn,
            .toolbar {
                display: none;
            }
        }


        /* === STEP 1: Turuncu â†’ Mavi tema geÃ§iÅŸi (yalnÄ±zca Ã¶deme sayfasÄ±) === */

        /* Arka plan: koyu lacivert */
        body.page-pay{
        background:
            radial-gradient(1200px 600px at 10% -10%, rgba(37,99,235,.25), transparent),
            linear-gradient(180deg,#0b1324 0%, #0a1020 100%) !important;
        }

        /* Bu sayfadaki turuncu utility sÄ±nÄ±flarÄ±nÄ± mavileÅŸtir */
        body.page-pay .text-orange-500{ color:#2563eb !important; }      /* ikonlar, toplam yazÄ±sÄ± */
        body.page-pay .bg-orange-500{ background-color:#2563eb !important; }

        /* SeÃ§ili tutar kartÄ± */
        .total-display{
        background: linear-gradient(135deg,#2563eb 0%, #3b82f6 100%) !important;
        box-shadow: 0 8px 25px rgba(37,99,235,.35) !important;
        }

        /* Ã–demeye geÃ§ (primary) butonu */
        .add-btn{
        background: linear-gradient(135deg,#2563eb 0%, #3b82f6 100%) !important;
        box-shadow: 0 4px 15px rgba(37,99,235,.40) !important;
        color:#fff !important;
        }
        .add-btn:hover:not(:disabled){
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(37,99,235,.50) !important;
        }

        /* Geri dÃ¶n butonu hover */
        .back-btn:hover{
        border-color:#2563eb !important;
        color:#2563eb !important;
        }

        /* Liste kartlarÄ±: turuncu vurgu â†’ mavi */
        .item-card:hover{
        border-color:#2563eb !important;
        box-shadow: 0 4px 12px rgba(37,99,235,.25) !important;
        }
        .item-card::before{
        background: linear-gradient(180deg,#2563eb, #3b82f6) !important;
        }
        .item-card.selected{
        border-color:#2563eb !important;
        background: linear-gradient(135deg,#eff6ff 0%, #dbeafe 100%) !important; /* mavi-50 â†’ mavi-100 */
        }
        /* Fiyat yazÄ±larÄ± turuncudan maviye */
        .item-card .text-orange-500{ color:#2563eb !important; }

        /* Toolbarâ€™daki â€œToplamâ€ deÄŸeri */
        .toolbar .text-orange-500{ color:#2563eb !important; }

        /* Checkbox: mavi gradyan */
        .checkbox-custom:checked,
        .checkbox-custom:indeterminate{
        background: linear-gradient(135deg,#2563eb, #3b82f6) !important;
        border-color:#2563eb !important;
        }

        /* BoÅŸ durum ikonu: temaya uyumlu */
        .empty-state i{
        color:#60a5fa !important;
        opacity:.6 !important;
        }

        /* === STEP 2: Mine button, gÃ¶lgeler ve eriÅŸilebilir focus stilleri === */

        /* 1) 'SipariÅŸlerimi seÃ§' (ghost-primary) */
        body.page-pay .mine-btn{
        background: rgba(37,99,235,.10) !important;          /* brand 500 %10 */
        color:#2563eb !important;
        border:1.5px solid rgba(37,99,235,.35) !important;
        border-radius:10px !important;
        box-shadow: 0 2px 8px rgba(2,6,23,.12) !important;
        backdrop-filter:saturate(120%) blur(2px);
        }
        body.page-pay .mine-btn:hover{
        background: rgba(37,99,235,.14) !important;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(2,6,23,.22) !important;
        }

        /* 2) Kart gÃ¶lgeleri ve divider uyumu */
        body.page-pay .cart-card{
        box-shadow: 0 18px 50px rgba(2,6,23,.35) !important; /* koyu arka planla uyumlu */
        }
        body.page-pay .item-card{
        box-shadow: 0 1px 0 rgba(2,6,23,.06);
        border-color: transparent;
        }
        body.page-pay .item-card:hover{
        box-shadow: 0 8px 24px rgba(2,6,23,.18) !important;  /* mavi kenar + koyu gÃ¶lge */
        }
        body.page-pay .divider{
        background: linear-gradient(90deg, transparent, rgba(37,99,235,.25), transparent) !important;
        }

        /* 3) EriÅŸilebilir focus (klavye kullanÄ±cÄ±larÄ± iÃ§in belirgin mavi halka) */
        :where(.add-btn,.back-btn,.mine-btn,.checkbox-custom){ outline: none; }

        :where(.add-btn,.back-btn,.mine-btn):focus-visible{
        box-shadow:
            0 0 0 3px rgba(59,130,246,.55),
            0 0 0 6px rgba(59,130,246,.20) !important;   /* Ã§ift halka */
        }

        body.page-pay .checkbox-custom:focus-visible{
        box-shadow: 0 0 0 3px rgba(59,130,246,.45) !important;
        border-color:#3b82f6 !important;
        }

        body.page-pay .item-card:focus-within{
        border-color:#3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59,130,246,.20) !important;
        }

        /* 4) Toolbar cam efekti: koyu zeminde okunaklÄ± */
        body.page-pay .toolbar{
        background: rgba(255,255,255,.78) !important;
        border-color: rgba(2,6,23,.08) !important;
        backdrop-filter: blur(8px);
        }

        /* 5) Disabled primary butonun tonu (daha nÃ¶tr) */
        body.page-pay .add-btn:disabled{
        background: #c7d2fe !important; /* indigo-200 gibi soluk mavi */
        color:#ffffff !important;
        box-shadow:none !important;
        cursor:not-allowed;
        }
        /* === STEP 3: Mikro gÃ¶rsel iyileÅŸtirmeler (pay sayfasÄ±) === */

        /* 1) BaÅŸlÄ±k ve aÃ§Ä±klama kontrastÄ± */
        body.page-pay h1.font-playfair{ color:#e5e7eb !important; }
        body.page-pay .header-row p{ color:#94a3b8 !important; }

        /* 2) SeÃ§ili Tutar kartÄ±: ikon ve sayÄ±nÄ±n hiyerarÅŸisi */
        body.page-pay .total-display .fa-receipt{
        opacity:.28 !important;
        filter: drop-shadow(0 2px 6px rgba(0,0,0,.15));
        }
        body.page-pay #selectedTotal{
        letter-spacing:.2px;
        text-shadow:0 1px 0 rgba(0,0,0,.08);
        }

        /* 3) Fiyat ve baÅŸlÄ±k okunurluÄŸu (kart iÃ§i) */
        body.page-pay .item-card h3{ color:#0f172a !important; }           /* slate-900 */
        body.page-pay .item-card .text-gray-500{ color:#64748b !important; } /* slate-500 */
        body.page-pay .item-card.selected h3{ color:#0b1324 !important; }   /* seÃ§ilince hafif koyulaÅŸsÄ±n */

        /* 4) Rozet/etiket (status-badge) temasÄ± */
        body.page-pay .status-badge{
        background: rgba(37,99,235,.08) !important;
        color:#2563eb !important;
        border:1px solid rgba(37,99,235,.18) !important;
        }
        body.page-pay .status-badge.is-paid{
        background: rgba(16,185,129,.10) !important;
        color:#059669 !important;
        border-color: rgba(16,185,129,.25) !important;
        }
        body.page-pay .status-badge.is-pending{
        background: rgba(234,179,8,.10) !important;
        color:#a16207 !important;
        border-color: rgba(234,179,8,.25) !important;
        }

        /* 5) â€œÃ–demeye GeÃ§â€ rozetinin (seÃ§ili adet) gÃ¶rÃ¼nÃ¼rlÃ¼ÄŸÃ¼ */
        body.page-pay #selectedCount{
        background: rgba(255,255,255,.22) !important;
        border:1px solid rgba(255,255,255,.25);
        }

        /* 6) BoÅŸ durum metinleri: tema uyumu */
        body.page-pay .empty-state p{ color:#a5b4fc !important; } /* yumuÅŸak mavi */
        body.page-pay .empty-state .text-sm{ color:#c7d2fe !important; }

        /* 7) Mobil aralÄ±k ve kart iÃ§i sÄ±kÄ±ÅŸma azaltma */
        @media (max-width:640px){
        body.page-pay .header-row{ margin-bottom: .5rem !important; }
        body.page-pay .cart-card{ border-radius:14px !important; }
        body.page-pay .item-card{ border-radius:10px !important; }
        }

        /* 8) Scrollbar temasÄ± (yalnÄ±zca bu sayfa) */
        body.page-pay ::-webkit-scrollbar{ height:10px; width:10px; }
        body.page-pay ::-webkit-scrollbar-thumb{
        background: linear-gradient(180deg,#2563eb,#3b82f6);
        border-radius:8px; border:2px solid rgba(11,19,36,.6);
        }
        body.page-pay ::-webkit-scrollbar-track{
        background: rgba(11,19,36,.35);
        border-radius:8px;
        }


        /* === STEP 4: BoÅŸ durum, buton geÃ§iÅŸleri, 'paid' kalem stili === */

        /* A) BoÅŸ durum hizasÄ± ve tonlarÄ± */
        body.page-pay .empty-state{
        display:grid; place-items:center; gap:.25rem;
        }
        body.page-pay .empty-state i{
        font-size:3.25rem !important;
        color:#60a5fa !important; opacity:.55 !important;
        margin-bottom:.25rem !important;
        }
        body.page-pay .empty-state .text-lg{ color:#dbeafe !important; }
        body.page-pay .empty-state .text-sm{ color:#c7d2fe !important; }

        /* B) ButonlarÄ±n disabled / loading halleri */
        body.page-pay .add-btn, body.page-pay .back-btn{
        transition: box-shadow .25s ease, transform .2s ease, opacity .2s ease;
        }
        body.page-pay .add-btn[disabled], body.page-pay .back-btn[disabled]{
        opacity:.75; pointer-events:none;
        }
        body.page-pay .add-btn i.fa-spinner{ margin-right:.5rem; } /* JS spinner iÃ§in */
        @@supports(selector(:has(*))){
        /* Ä°Ã§inde spinner varsa hafif yÃ¼kleniyor gÃ¶rÃ¼nÃ¼mÃ¼ */
        body.page-pay .add-btn:has(i.fa-spinner){
            transform:none !important;
            box-shadow: 0 2px 10px rgba(37,99,235,.30) !important;
        }
        }

        /* C) Ã–dendi/Pasif kalem gÃ¶rÃ¼nÃ¼mÃ¼ */
        body.page-pay .item-card.paid{
        background:#f1f5f9 !important;        /* slate-100 */
        border-color:rgba(2,6,23,.06) !important;
        filter: grayscale(.12);
        opacity:.85;
        }
        body.page-pay .item-card.paid::before{
        background: linear-gradient(180deg,#94a3b8,#cbd5e1) !important; /* gri ÅŸerit */
        transform: scaleY(1) !important; opacity:.9;
        }
        body.page-pay .item-card.paid::after{
        content:'\f023'; /* lock */
        font-family:'Font Awesome 6 Free'; font-weight:900;
        position:absolute; top:.65rem; right:.65rem;
        font-size:14px; color:#64748b; opacity:.8;
        }
        body.page-pay .item-card.paid h3{ color:#334155 !important; }        /* slate-700 */
        body.page-pay .item-card.paid .text-orange-500{ color:#64748b !important; } /* fiyatÄ± gri yap */

        /* Ã–denmiÅŸ kalemin checkbox'Ä± bariz pasif gÃ¶rÃ¼nsÃ¼n */
        body.page-pay .item-card.paid .checkbox-custom{
        background:#e2e8f0 !important; border-color:#cbd5e1 !important;
        box-shadow:none !important; cursor:not-allowed;
        }

        /* === Empty-state CONTRAST BOOST === */
        body.page-pay .empty-state{
        gap:.5rem;               /* biraz nefes */
        }

        body.page-pay .empty-state i{
        font-size:3.5rem !important;
        color:#3b82f6 !important;     /* mavi-500 */
        opacity:.88 !important;       /* Ã¶nce .55â€™ti */
        text-shadow:0 2px 8px rgba(2,6,23,.12);
        position:relative;
        }
        body.page-pay .empty-state i::after{
        content:"";
        position:absolute; inset:-10px;
        border-radius:50%;
        box-shadow:0 0 0 10px rgba(59,130,246,.08); /* hafif halo */
        }

        body.page-pay .empty-state .text-lg{
        color:#2563eb !important;     /* baÅŸlÄ±k: mavi-600 */
        font-weight:700;
        letter-spacing:.2px;
        }
        body.page-pay .empty-state .text-sm{
        color:#3b82f6 !important;     /* alt metin: mavi-500 */
        }

        @media (max-width:420px){
        body.page-pay .empty-state .text-lg{ font-size:1.05rem !important; }
        }

        /* === Empty-state: Sepet ikonu ve metin arasÄ±ndaki boÅŸluk === */
        body.page-pay .empty-state{
        gap:1.5rem !important;          /* Ã¶nceki .5rem yerine 1rem */
        }

        body.page-pay .empty-state i{
            margin-bottom: .5rem;         /* ikon ile yazÄ± arasÄ±na ekstra mesafe */
        }

    </style>
</head>

<body class="font-inter page-pay">
    @include('layouts.partials.device-context', ['tableToken' => $table->token ?? null])

    <main class="page-container max-w-4xl mx-auto px-4">
        <div class="header-row flex items-center justify-between mb-6">
            <div>
                <h1 class="font-playfair text-3xl font-bold">
                    <i class="fas fa-credit-card text-orange-500"></i> Ã–deme
                </h1>
                <p class="text-gray-400">AÅŸaÄŸÄ±daki listeden Ã¶demek istediÄŸiniz kalemleri seÃ§in ve Ã¶demeye geÃ§in.</p>
            </div>
            <a href="{{ route('customer.cart.view', ['token' => $table->token]) }}"
                class="back-btn inline-flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Sepete DÃ¶n
            </a>
        </div>

        <div class="cart-card">
            <!-- Total Display (ARTIK SEÃ‡Ä°LÄ° TUTAR) -->
            <div class="total-display">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-medium opacity-90 mb-1">SeÃ§ili Tutar</div>
                        <div id="selectedTotal" class="text-3xl font-bold">0,00 â‚º</div>
                    </div>
                    <div class="text-5xl opacity-20">
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
            </div>

            @if(!empty($orders) && count($orders))
                <!-- Toolbar -->
                <div class="toolbar">
                    <div class="flex flex-wrap items-center justify-between gap-3">

                        <div class="flex items-center gap-4">
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input id="checkAll" type="checkbox" class="checkbox-custom">
                                <span class="text-sm font-medium text-gray-700">TÃ¼mÃ¼nÃ¼ seÃ§</span>
                            </label>

                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input id="checkMine" type="checkbox" class="checkbox-custom">
                                <span class="text-sm font-medium text-gray-700">SipariÅŸlerimi seÃ§</span>
                            </label>
                        </div>

                        <div class="actions flex flex-wrap items-center gap-3">
                            <div class="text-sm">
                                <span class="text-gray-500">Toplam:</span>
                                <span class="font-bold text-orange-500 ml-1">
                                    {{ number_format($total ?? 0, 2) }} â‚º
                                </span>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Orders List -->
                <div id="ordersList" class="space-y-3 mb-4">
                    @foreach($orders as $order)
                        @foreach($order->items as $it)
                            <div class="item-card" data-status="{{ $order->status }}">
                                <div class="flex items-start gap-3">
                                    <input type="checkbox" class="item-check checkbox-custom" data-item-id="{{ $it->id }}"
                                        data-price="{{ $it->price }}" data-status="{{ $order->status }}"
                                        data-uuid="{{ $it->customer_uuid ?? $order->customer_uuid ?? '' }}"
                                        data-guest="{{ $it->guest_name ?? $order->customer_name ?? '' }}" />

                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-semibold text-gray-800 mb-1">
                                            {{ $it->product->name ?? 'ÃœrÃ¼n' }}
                                        </h3>
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="text-orange-500 font-bold text-lg">
                                                {{ number_format($it->price, 2) }} â‚º
                                            </span>
                                        </div>
                                        @if(!empty($order->customer_name))
                                            <div class="flex items-center gap-1 text-xs text-gray-500">
                                                <i class="fas fa-user"></i>
                                                <span>{{ $order->customer_name }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>

                <div class="divider"></div>
            @else
                <div class="empty-state">
                    <i class="fas fa-shopping-basket"></i>
                    <p class="text-lg font-medium">Aktif sipariÅŸ bulunmuyor</p>
                    <p class="text-sm mt-2">HenÃ¼z Ã¶deme yapÄ±lacak bir kalem yok.</p>
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="grid grid-cols-1 gap-3">
                <button id="paySelectedBtn" class="add-btn" type="button" disabled>
                    <i class="fas fa-credit-card"></i>
                    <span>Ã–demeye GeÃ§</span>
                    <span id="selectedCount"
                        class="ml-2 px-2 py-0.5 bg-white bg-opacity-20 rounded-full text-sm hidden">0</span>
                </button>
            </div>
        </div>
    </main>

    @include('layouts.partials.public-footer')

    <script>
        (function () {
            const token = @json($table->token);
            const uuidKey = 'customer_uuid_' + token;
            const nameKey = 'customer_name_' + token;

            const wrap = document.getElementById('ordersList');
            const chkAll = document.getElementById('checkAll');
            const chkMine = document.getElementById('checkMine');
            const paySelectedBtn = document.getElementById('paySelectedBtn');
            const selectedTotalEl = document.getElementById('selectedTotal');
            const selectedCountEl = document.getElementById('selectedCount');

            if (!wrap) { return; }

            const fmt = (n) => {
                try { return new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n); }
                catch (_) { return (Math.round(n * 100) / 100).toFixed(2); }
            };

            const getItems = () => Array.from(wrap.querySelectorAll('.item-check'));
            const isPayable = (el) => {
                const st = (el.dataset.status || '').toLowerCase();
                return st !== 'paid' && st !== 'closed' && !el.disabled;
            };

            const getUuid = () => localStorage.getItem(uuidKey) || '';
            const getName = () => localStorage.getItem(nameKey) || '';

            function refreshState() {
                const items = getItems().filter(isPayable);
                const hasActive = items.length > 0;

                // toplam ve seÃ§ili sayÄ±lar
                let sum = 0;
                const selected = items.filter(i => i.checked);
                for (const el of selected) {
                    const price = parseFloat(el.dataset.price || '0') || 0;
                    sum += price;
                    el.closest('.item-card').classList.add('selected');
                }
                items.filter(i => !i.checked).forEach(el => {
                    el.closest('.item-card').classList.remove('selected');
                });

                // paid olanlarÄ± pasifle
                items.forEach(el => {
                    const st = (el.dataset.status || '').toLowerCase();
                    if (st === 'paid') {
                        el.closest('.item-card').classList.add('paid');
                        el.disabled = true;
                    }
                });

                // SeÃ§ili tutarÄ± turuncu kartta gÃ¶ster
                selectedTotalEl && (selectedTotalEl.textContent = fmt(sum) + ' â‚º');

                // SeÃ§ili adet rozeti
                if (selectedCountEl) {
                    if (selected.length > 0) {
                        selectedCountEl.textContent = selected.length;
                        selectedCountEl.classList.remove('hidden');
                    } else {
                        selectedCountEl.classList.add('hidden');
                    }
                }

                // Ã–demeye geÃ§ butonu
                if (paySelectedBtn) {
                    if (hasActive && selected.length > 0) {
                        paySelectedBtn.disabled = false;
                    } else {
                        paySelectedBtn.disabled = true;
                    }
                }

                // "SipariÅŸlerimi seÃ§" checkbox'Ä±nÄ± yÃ¶net
                if (chkMine) {
                    const u = getUuid();
                    const n = (getName() || '').trim().toLowerCase();
                    const mineExists = items.some(el => {
                        const du = (el.dataset.uuid || '').trim();
                        const dg = (el.dataset.guest || '').trim().toLowerCase();
                        return (u && du && du === u) || (n && dg && dg === n);
                    });
                    chkMine.disabled = !mineExists;
                    if (!mineExists) { chkMine.checked = false; }
                }

                // "TÃ¼mÃ¼nÃ¼ seÃ§" kontrolÃ¼
                if (chkAll) {
                    if (!hasActive) {
                        chkAll.checked = false;
                        chkAll.indeterminate = false;
                        chkAll.disabled = true;
                    } else {
                        chkAll.disabled = false;
                        const selCount = selected.length;
                        if (selCount === 0) { chkAll.checked = false; chkAll.indeterminate = false; }
                        else if (selCount === items.length) { chkAll.checked = true; chkAll.indeterminate = false; }
                        else { chkAll.checked = false; chkAll.indeterminate = true; }
                    }
                }
            }

            // TÃ¼mÃ¼nÃ¼ seÃ§
            chkAll && chkAll.addEventListener('change', () => {
                const items = getItems().filter(isPayable);
                for (const el of items) { el.checked = chkAll.checked; }
                refreshState();
            });

            // SipariÅŸlerimi seÃ§
            chkMine && chkMine.addEventListener('change', () => {
                const items = getItems().filter(isPayable);
                const u = getUuid();
                const n = (getName() || '').trim().toLowerCase();

                let foundAny = false;
                for (const el of items) {
                    const du = (el.dataset.uuid || '').trim();
                    const dg = (el.dataset.guest || '').trim().toLowerCase();
                    const mine = (u && du && du === u) || (n && dg && dg === n);

                    if (mine) {
                        el.checked = chkMine.checked;   // iÅŸaretliyse seÃ§, deÄŸilse kaldÄ±r
                        foundAny = true;
                    }
                }

                if (chkMine.checked && !foundAny) {
                    chkMine.checked = false;
                    alert('Bu masada size ait iÅŸaretlenebilir kalem bulunamadÄ±.');
                }
                refreshState();
            });

            // Liste iÃ§i deÄŸiÅŸim dinleyicisi
            wrap.addEventListener('change', (e) => {
                const t = e.target;
                if (t && t.classList.contains('item-check')) {
                    refreshState();
                }
            });

            // Ã–deme butonu
            paySelectedBtn && paySelectedBtn.addEventListener('click', () => {
                const selected = getItems().filter(isPayable).filter(i => i.checked).map(i => i.dataset.itemId);
                if (!selected.length) { return; }
                // YÃ¼kleniyor durumu
                paySelectedBtn.disabled = true;
                paySelectedBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> YÃ¶nlendiriliyor...';
                // TODO: gerÃ§ek yÃ¶nlendirme/POST
                setTimeout(() => {
                    alert('SeÃ§ilen kalemler: ' + selected.join(', ') + '\nÃ–deme saÄŸlayÄ±cÄ±sÄ±na yÃ¶nlendirileceksiniz.');
                    paySelectedBtn.disabled = false;
                    paySelectedBtn.innerHTML = '<i class="fas fa-credit-card"></i><span>Ã–demeye GeÃ§</span>';
                }, 1000);
            });

            // ilk durum
            refreshState();
        })();

        // (Opsiyonel) Mobil menÃ¼ toggle
        (function () {
            const toggle = document.getElementById('mobileToggle');
            const menu = document.getElementById('navMenu');
            if (toggle && menu) {
                toggle.addEventListener('click', () => menu.classList.toggle('active'));
                menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => menu.classList.remove('active')));
            }
        })();
    </script>
</body>

</html>
