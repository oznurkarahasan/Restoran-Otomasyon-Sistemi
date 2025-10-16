<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SoftFood - Dijital Menü</title>

  {{-- Tailwind & Icons --}}
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

  {{-- Fonts --}}
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

  {{-- Global (kurumsal) --}}
  <link rel="stylesheet" href="{{ asset('css/public.css') }}">

  {{-- Sayfaya özgü CSS --}}
    <link rel="stylesheet" href="{{ asset('css/qr_customer.css') }}?v={{ filemtime(public_path('css/qr_customer.css')) }}">

    <style id="fix-header-gap">
  /* 1) Hero açıkken sayfada üst padding olmasın */
  body.page-home{ padding-top: 0 !important; }
  body.page-home.has-hero{ padding-top: 0 !important; }

  /* 2) Header’ın alt çizgisi/gölgesi kalksın (şerit buydu) */
  #header.header,
  #header.header.scrolled{
    border-bottom: 0 !important;
    box-shadow: none !important;
  }

  /* 3) Hero ve ilk içerik bloğunda olası margin’leri sıfırla */
  .page-home .hero{ margin-top: 0 !important; }
  #header + .hero{ margin-top: 0 !important; }

  /* (İsteğe bağlı) İnce ayar: retina/alt piksel kaynaklı saç teli gibi çizgiyi yok etmek için */
  .page-home .hero{ margin-top: -1px; } /* istersen kaldırabilirsin */
</style>




    <style id="header-dark-like-footer">
  /* Aynı palet */
  :root{
    --brand-300:#93c5fd; --brand-400:#60a5fa; --brand-500:#3b82f6;
    --brand-600:#2563eb; --brand-700:#1d4ed8;
    --header-bg:#0b1220; /* footer-bg ile aynı */
  }

  /* HEADER: her durumda koyu zemin (hero üstünde de) */
  #header.header{
    background: var(--header-bg) !important;
    box-shadow: 0 1px 0 rgba(148,163,184,.12);
    backdrop-filter: blur(6px);
  }
  /* Scroll sonrası da aynı kalsın */
  #header.header.scrolled{
    background: var(--header-bg) !important;
    box-shadow: 0 1px 0 rgba(148,163,184,.12);
  }

  /* Logo ve link renkleri (mavi tema) */
  #header .logo{ color: var(--brand-500) !important; }
  #header .nav-menu a{
    color:#dbeafe !important;               /* açık mavi */
    text-decoration:none !important;
    position:relative; padding-bottom:6px;
  }

  /* Mavi underline (hover/aktif) – turuncuyu ezer */
  #header .nav-menu a::after{
    content:""; position:absolute; left:0; right:0; bottom:-2px; height:3px;
    border-radius:999px;
    background: linear-gradient(90deg, var(--brand-400), var(--brand-600));
    transform: scaleX(0); transform-origin:center;
    transition: transform .18s ease;
  }
  #header .nav-menu a:hover::after,
  #header .nav-menu a.is-active::after,
  #header .nav-menu a[aria-current="page"]::after{ transform: scaleX(1); }

  /* Sağdaki ikon/metinler – koyu zeminde görünür kalsın */
  #header .mobile-menu-toggle i,
  #header .nav-buttons .text-gray-400{ color:#bfd6ff !important; }

  /* Önceki “hero'da beyaz/transparent header” kurallarını etkisiz bırakır */
  .page-home.has-hero .header{ background: var(--header-bg) !important; }
</style>


    <style id="nav-underline-and-scrollbar-blue">
  /* ==== Marka Mavisi Palet ==== */
  :root{
    --brand-300:#93c5fd; --brand-400:#60a5fa; --brand-500:#3b82f6;
    --brand-600:#2563eb; --brand-700:#1d4ed8;
  }

  /* ==== NAVBAR link rengi + mavi underline ==== */
  /* Eski turuncu underline/text-decoration varsa etkisiz bırak */
  #header .nav-menu a{
    position: relative;
    color: var(--brand-700) !important;
    text-decoration: none !important;
    border-bottom: 0 !important;
    padding-bottom: 6px; /* underline için nefes */
  }
  /* Mavi underline (hover + aktif) */
  #header .nav-menu a::after{
    content:"";
    position:absolute; left:0; right:0; bottom:-2px;
    height:3px; border-radius:999px;
    background: linear-gradient(90deg, var(--brand-400), var(--brand-600));
    transform: scaleX(0);
    transform-origin: center;
    transition: transform .18s ease;
  }
  #header .nav-menu a:hover::after,
  #header .nav-menu a.is-active::after,
  #header .nav-menu a[aria-current="page"]::after{
    transform: scaleX(1);
  }

  /* Logo ve sağ ikona mavi ton */
  #header .logo{ color: var(--brand-600) !important; }
  #header .mobile-menu-toggle i,
  #header .nav-buttons .text-gray-400{ color: var(--brand-700) !important; }

  /* ==== Scrollbar (TÜM SAYFA) ==== */
  html { scrollbar-color: var(--brand-400) #eef3ff; scrollbar-width: thin; } /* Firefox */
  /* Chrome/Edge/WebKit */
  body::-webkit-scrollbar{ width: 10px; height:10px; }
  body::-webkit-scrollbar-track{ background:#eef3ff; border-radius:999px; }
  body::-webkit-scrollbar-thumb{
    background: linear-gradient(180deg, var(--brand-400), var(--brand-600));
    border-radius:999px; border:2px solid #eef3ff;
  }
  body::-webkit-scrollbar-thumb:hover{ background: var(--brand-600); }

  /* Yatay kaydırılan şeritlerde (örn. #categoryPills) aynı tema */
  #categoryPills::-webkit-scrollbar{ height:8px; }
  #categoryPills::-webkit-scrollbar-track{ background:#eef3ff; border-radius:999px; }
  #categoryPills::-webkit-scrollbar-thumb{
    background: var(--brand-500); border-radius:999px; border:2px solid #eef3ff;
  }
</style>



    <style id="nav-link-blue">
      /* Marka mavisi */
      :root{
        --brand-600:#2563eb;  /* primary */
        --brand-700:#1d4ed8;  /* link rengi */
      }

      /* NAVBAR: linkleri her durumda MAVİ yap */
      #header .nav-menu a{ color: var(--brand-700) !important; }
      #header.scrolled .nav-menu a{ color: var(--brand-700) !important; }

      /* Logo ve sağ ikon/metinler */
      #header .logo{ color: var(--brand-600) !important; }
      #header .mobile-menu-toggle i,
      #header .nav-buttons .text-gray-400{ color: var(--brand-700) !important; }
    </style>


    <style id="home-light-overrides">
      /* Bu sayfa için (page-home) koyu token'ları beyaza çevir */
      body.page-home{
        --bg-dark: #ffffff;
        --bg-card: #ffffff;
        --text: #0f172a;         /* slate-900 */
        --text-muted: #64748b;   /* slate-500 */
        --border: rgba(2,6,23,.08);
        background:#fff !important;
        /* color:var(--text) !important; */
      }

      body.page-home:not(.has-hero){
        padding-top: calc(var(--headerH, 64px) + 12px);
      }

      /* Header: hero ÜZERİNDEYKEN transparan + beyaz metin, scroll’da beyaz/koyu */
    .page-home.has-hero .header{ background:transparent !important; box-shadow:none; }
    /* .page-home.has-hero .header .nav-menu a,
    .page-home.has-hero .header .mobile-menu-toggle i,
    .page-home.has-hero .header .nav-buttons .text-gray-400{ color:#fff !important; } */


      body.page-home{
        padding-top: calc(var(--headerH, 64px) + 12px); /* header + biraz nefes */
      }

      /* Header’ı tamamen beyaz yap */
      .page-home .header,
      .page-home .header.scrolled{
        background: rgba(255,255,255,.96) !important;
        box-shadow: 0 1px 0 rgba(2,6,23,.06);
        backdrop-filter: blur(8px);
      }

      .page-home .nav-menu a,
      .page-home .nav .text-gray-400,
      .page-home .nav-buttons .back-btn,
      .page-home .mobile-menu-toggle i{
        color:#0f172a !important;
      }

      /* Kategori kartları beyaz sayfada daha yumuşak görünsün */
      .page-home .category-card{ border:1px solid rgba(2,6,23,.06); }
      .page-home .category-card .absolute.inset-0{
        background: linear-gradient(to top, rgba(0,0,0,.25), rgba(0,0,0,0));
      }

      /* Modal/btn’lerin metinleri koyu temaya göre kalmasın */
      .page-home .modal .modal-content{ background:#fff; color:#0f172a; }
      .page-home .back-btn{ color:#0f172a; border-color: rgba(2,6,23,.15); }
    </style>

    <style>
      .page-home .hero{ position:relative; min-height:clamp(520px,76vh,820px); color:#fff; }
      .page-home .hero::before{
        content:""; position:absolute; inset:0;
        background:linear-gradient(180deg,rgba(15,23,42,.55),rgba(15,23,42,.35) 50%,rgba(15,23,42,.6));
        pointer-events:none;
      }
      .page-home .hero-content{ position:relative; z-index:1; max-width:1100px; margin:0 auto; padding:clamp(16px,5vw,40px) 16px; text-align:center; }
      .page-home .hero h1{ font-family:"Playfair Display",serif; font-weight:800; line-height:1.05; letter-spacing:-.01em; font-size:clamp(32px,6vw,96px); text-shadow:0 6px 30px rgba(0,0,0,.35);}
      .page-home .hero-subtitle{ font-size:clamp(14px,2.1vw,22px); color:rgba(255,255,255,.92); text-shadow:0 2px 12px rgba(0,0,0,.4);}
      .page-home .hero-buttons{ display:flex; gap:12px; justify-content:center; margin-top:clamp(16px,3vw,24px); flex-wrap:wrap; }
      .page-home .btn-menu{ background:linear-gradient(180deg,#ff7a4a,#ff6b35); color:#fff; border:0; padding:.75rem 1.25rem; border-radius:14px; font-weight:700; box-shadow:0 10px 24px rgba(255,107,53,.35); transition:transform .15s, box-shadow .15s;}
      .page-home .btn-menu:hover{ transform:translateY(-1px); box-shadow:0 14px 30px rgba(255,107,53,.45);}
      .page-home .btn-secondary{ background:rgba(255,255,255,.12); color:#fff; border:1px solid rgba(255,255,255,.35); padding:.75rem 1.25rem; border-radius:14px; font-weight:600; backdrop-filter:blur(6px); transition:background .15s, border-color .15s;}
      .page-home .btn-secondary:hover{ background:rgba(255,255,255,.18); border-color:rgba(255,255,255,.55);}
    </style>

    <style id="brand-blue-overrides">
        /* ====== Marka Mavi Paleti ====== */
        :root{
          --brand-50:#eff6ff; --brand-100:#dbeafe; --brand-200:#bfdbfe;
          --brand-300:#93c5fd; --brand-400:#60a5fa; --brand-500:#3b82f6;
          --brand-600:#2563eb; --brand-700:#1d4ed8; --brand-800:#1e40af; --brand-900:#1e3a8a;
          --brand: var(--brand-500);
        }

        /* ====== NAVBAR HER ZAMAN MAVİ ====== */
        .page-home .logo{ color: var(--brand-600) !important; }
        .page-home .header .nav-menu a{ color: var(--brand-700) !important; }
        .page-home .header .mobile-menu-toggle i,
        .page-home .header .nav-buttons .text-gray-400{ color: var(--brand-700) !important; }

        /* Hero üzerindeyken de mavi kalsın (istenen davranış) */
        .page-home.has-hero .header{ background: transparent !important; box-shadow:none; }
        .page-home .header.scrolled{ background: rgba(255,255,255,.96) !important; box-shadow:0 1px 0 rgba(2,6,23,.06); }

        /* ====== Turuncu Tailwind sınıflarını maviye MAPLE ====== */
        /* text-*, bg-*, ring-*, border-* (sadece bu sayfada) */
        .page-home .text-orange-400{ color: var(--brand-500) !important; }
        .page-home .text-orange-500{ color: var(--brand-600) !important; }
        .page-home .text-orange-600{ color: var(--brand-700) !important; }

        .page-home .bg-orange-500{ background-color: var(--brand) !important; }
        .page-home .bg-orange-500\/90{ background-color: color-mix(in srgb, var(--brand) 90%, transparent) !important; }
        .page-home .bg-orange-600{ background-color: var(--brand-600) !important; }
        .page-home .hover\:bg-orange-500:hover{ background-color: var(--brand) !important; }

        .page-home .ring-orange-400{ --tw-ring-opacity:1; --tw-ring-color: var(--brand-400) !important; }
        .page-home .focus\:ring-orange-400:focus{ --tw-ring-opacity:1; --tw-ring-color: var(--brand-400) !important; box-shadow:0 0 0 2px var(--brand-400) !important; }

        .page-home .border-orange-500{ border-color: var(--brand) !important; }

        /* ====== Bileşen düzeltmeleri ====== */
        /* Kategori “pill” butonları */
        .page-home .cat-pill{
          background: var(--brand-600) !important; color:#fff !important; border:0 !important;
        }
        .page-home .cat-pill:hover{ background: var(--brand-700) !important; }
        .page-home .cat-pill:focus{ outline: none; box-shadow:0 0 0 3px var(--brand-300) !important; }

        /* Fiyat rengi önce turuncuydu */
        .page-home .price, .page-home .product-card .text-orange-500{ color: var(--brand-600) !important; }

        /* Birincil CTA (MENÜYÜ GÖR) — turuncu gradient yerine mavi */
        .page-home .btn-menu{
          background: linear-gradient(180deg, var(--brand-400), var(--brand-600)) !important;
          color:#fff !important; box-shadow:0 10px 24px color-mix(in srgb, var(--brand-600) 40%, transparent) !important;
        }
        .page-home .btn-menu:hover{
          transform: translateY(-1px);
          box-shadow:0 14px 30px color-mix(in srgb, var(--brand-600) 55%, transparent) !important;
        }

        /* “Garson Çağır” ikincil CTA için daha açık mavi */
        .page-home .btn-secondary{
          background: rgba(255,255,255,.12) !important;  /* hero üzerinde cam efekti kalsın */
          border-color: color-mix(in srgb, var(--brand-300) 60%, #fff) !important;
        }

        /* Kategori kart overlay’ini biraz aydınlat */
        .page-home .category-card .absolute.inset-0{
          background: linear-gradient(to top, rgba(0,0,0,.18), rgba(0,0,0,0));
        }
    </style>


<style id="footer-blue-theme">
  /* === Marka mavisi === */
  :root{
    --brand-300:#93c5fd; --brand-400:#60a5fa; --brand-500:#3b82f6;
    --brand-600:#2563eb; --brand-700:#1d4ed8;
    --footer-bg:#0b1220;             /* koyu lacivert zemin */
    --footer-muted:#9aa4b2;          /* açıklama yazıları */
  }

  /* === Footer genel === */
  body.page-home footer,
  body.page-home .public-footer{
    background: var(--footer-bg) !important;
    color:#e5e7eb;
    border-top: 1px solid rgba(148,163,184,.12);
  }

  /* Başlıklar ve logo mavi */
  body.page-home footer h3,
  body.page-home footer h4,
  body.page-home footer .section-title{ color: var(--brand-400) !important; }
  body.page-home footer .logo{ color: var(--brand-600) !important; }

  /* Metinler */
  body.page-home footer p{ color:#cbd5e1; }
  body.page-home footer .muted,
  body.page-home footer .desc{ color: var(--footer-muted); }

  /* Bootstrap/Font Awesome ikonlarını mavi yap */
  body.page-home footer .bi,
  body.page-home footer .fa-solid,
  body.page-home footer .fa-regular{ color: var(--brand-500); }

  /* === Hızlı Linkler (hover turuncu yerine mavi) === */
  /* Linklerin normal rengi */
  body.page-home footer .footer-links a,
  body.page-home footer nav a{
    color:#dbeafe; text-decoration:none; position:relative; padding-bottom:3px;
    transition: color .15s ease;
  }
  /* Mavi underline animasyonu */
  body.page-home footer .footer-links a::after,
  body.page-home footer nav a::after{
    content:""; position:absolute; left:0; bottom:-2px; width:100%; height:2px;
    background: linear-gradient(90deg, var(--brand-400), var(--brand-600));
    border-radius:999px; transform:scaleX(0); transform-origin:left;
    transition: transform .18s ease;
  }
  body.page-home footer .footer-links a:hover,
  body.page-home footer nav a:hover{ color: var(--brand-300); }
  body.page-home footer .footer-links a:hover::after,
  body.page-home footer nav a:hover::after{ transform:scaleX(1); }

  /* Turuncu kalmış sınıfları maviye zorla (footer içinde) */
  body.page-home footer .text-orange-400{ color: var(--brand-400) !important; }
  body.page-home footer .text-orange-500{ color: var(--brand-600) !important; }
  body.page-home footer .text-orange-600{ color: var(--brand-700) !important; }
  body.page-home footer .bg-orange-500,
  body.page-home footer .bg-orange-600{ background: var(--brand-600) !important; }
  body.page-home footer .border-orange-500{ border-color: var(--brand-600) !important; }

  /* === Sosyal ikon yuvarlakları (turuncu → mavi) === */
  body.page-home footer .social a,
  body.page-home footer .social-icons a{
    display:inline-flex; align-items:center; justify-content:center;
    width:48px; height:48px; border-radius:999px;
    background: var(--brand-600) !important; color:#fff !important;
    box-shadow: 0 8px 20px rgba(37,99,235,.35);
    transition: transform .15s ease, background .15s ease, box-shadow .15s ease;
  }
  body.page-home footer .social a:hover,
  body.page-home footer .social-icons a:hover{
    background: var(--brand-700) !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(29,78,216,.45);
  }

  /* Alt telif şeridi */
  body.page-home footer .legal{
    color: var(--footer-muted);
    border-top: 1px solid rgba(148,163,184,.12);
  }
  body.page-home footer .legal a{ color: var(--brand-400) !important; }
  body.page-home footer .legal a:hover{ color: var(--brand-300) !important; }
</style>

<style id="footer-orange-to-blue-fix">
  /* Marka mavisi (varsa mevcut paletini kullanır) */
  :root{
    --brand-300:#93c5fd; --brand-400:#60a5fa; --brand-500:#3b82f6;
    --brand-600:#2563eb; --brand-700:#1d4ed8;
  }

  /* 1) Footer’daki turuncu ikon/metinleri maviye çevir */
  /* Hard-coded turuncu sınıflar + inline style’lar */
  body.page-home footer .text-orange-400,
  body.page-home footer .text-orange-500,
  body.page-home footer .text-orange-600,
  body.page-home footer [style*="#ff6b35"],
  body.page-home footer [style*="#e55a2b"]{
    color: var(--brand-500) !important;
  }

  /* 2) Çalışma saatleri sütunundaki ikonlar (saat/telefon/zarf vs.) */
  body.page-home footer i,
  body.page-home footer svg{
    color: var(--brand-500) !important;
    fill:  var(--brand-500) !important;
    stroke: var(--brand-500) !important;
  }

  /* 3) Sosyal butonların iç ikonları beyaz kalsın (mavi zeminde) */
  body.page-home footer .social a i,
  body.page-home footer .social-icons a i{
    color:#fff !important;
  }

  /* 4) Alt telif satırındaki “Zerosoft” ve benzeri linkler */
  body.page-home footer .legal a,
  body.page-home footer .copyright a,
  body.page-home footer a[href*="zerosoft"]{
    color: var(--brand-400) !important;
  }
  body.page-home footer a[href*="zerosoft"]:hover{
    color: var(--brand-300) !important;
  }
</style>



  {{-- CSRF --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <!-- Affix (fixed) moduna özel minik CSS -->
  <!-- <style>
    /* Kategori pill bar fixed moda geçtiğinde */
    #categoryPills.is-fixed{
      position: fixed;
      top: var(--pillsTop, 64px);
      left: var(--pillsLeft, 0px);
      width: var(--pillsWidth, 100%);
      right: auto;
      box-shadow: 0 8px 18px rgba(0,0,0,.25);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
    }
  </style> -->
</head>

<body class="font-inter page-home has-hero bg-white text-gray-900">
  @include('layouts.partials.device-context', ['tableToken' => $table->token ?? null])
  {{-- Header --}}
  <header id="header" class="header">
    <nav class="nav container">
      <a href="#anasayfa" class="logo" onclick="return scrollToAnasayfa(event);">
  SoftFood
</a>

      <ul id="navMenu" class="nav-menu">
        <li><a href="#menu">Menü</a></li>
        <li><a href="{{ route('customer.cart.view', ['token' => $table->token]) }}">Sepetim</a></li>
        <li><a href="{{ route('customer.table.token', ['token' => $table->token, 'view' => 'orders']) }}">Siparişlerim</a></li>
      </ul>

      <div class="nav-buttons">
        <button id="backBtn" class="back-btn hidden">
          <i class="fas fa-arrow-left"></i> Geri
        </button>
        <div class="text-sm text-gray-400 ml-4">
          <i class="fas fa-qrcode mr-2"></i>
          {{ $table->name ?? 'Dijital Menü' }}
        </div>
      </div>

      <button class="mobile-menu-toggle" id="mobileToggle" aria-label="Menü">
        <i class="fas fa-bars"></i>
      </button>
    </nav>
  </header>

  {{-- Hero --}}
  <section id="home" class="hero">
    <div class="hero-content">
      <h1>Lezzet Yolculuğunuz Başlıyor</h1>
      <p class="hero-subtitle">
        QR kod ile kolayca menümüzü keşfedin, favorilerinizi seçin ve sipariş verin.
        Modern teknoloji ile geleneksel lezzetlerin buluştuğu nokta.
      </p>
      <div class="hero-buttons">
        <a href="#menu" class="btn-menu" id="heroMenuBtn">
          <i class="fas fa-utensils"></i> Menüyü Gör
        </a>
        <button id="callWaiterBtn" class="btn-secondary">
          <i class="fa-solid fa-bell-concierge"></i> Garson Çağır
        </button>
      </div>
    </div>
  </section>

  <!-- Kategori Görünümü (TEK main) -->
  <!-- === KATEGORİ GÖRÜNÜMÜ (TEK TASARIM: mobil + desktop) === -->
  <main id="categoryView" class="px-4 py-6 mt-6 md:mt-8">
    <div class="max-w-[1200px] mx-auto">
      <div class="bg-white rounded-3xl shadow-xl p-4 md:p-6">
        <!-- Üst: arama + Garson Çağır -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
          <div class="flex items-center gap-3 flex-1">
            <button class="shrink-0 w-11 h-11 rounded-xl border flex items-center justify-center text-gray-600">
              <i class="fa-solid fa-grid-2"></i>
            </button>
            <input id="searchCategories"
                  type="text"
                  class="w-full bg-gray-100 rounded-xl px-4 py-2 text-sm placeholder:text-gray-400"
                  placeholder="Ara">
          </div>

          <button id="callWaiterBtn"
                  class="shrink-0 px-4 py-2 rounded-xl bg-sky-200 text-sky-900 font-semibold text-sm">
            Garson Çağır
          </button>
        </div>

        <!-- Başlık (Menü) — nav'daki #menu linki için -->
        <div id="menu" class="text-center mt-6 mb-4">
          <h2 class="font-playfair text-2xl md:text-3xl font-bold text-gray-900">Menümüzü Keşfedin</h2>
          <p class="text-gray-500">Kategori seçerek ürünleri görüntüleyebilir ve sipariş verebilirsiniz</p>
        </div>

        <!-- Promo kart (ilk bulunan ürün) -->
        @php 
          $promo = null; 
          foreach($categories as $c){ if(count($c->products)){ $promo = $c->products[0]; break; } }
        @endphp
        @if($promo)
        <div class="relative rounded-2xl overflow-hidden bg-slate-800 text-white p-5 flex items-center gap-4 mb-6">
          <div class="min-w-0">
            <div class="text-[12px]/4 opacity-70">Promosyonlar</div>
            <div class="text-lg md:text-xl font-semibold truncate">{{ $promo->name }}</div>
            <div class="text-xl md:text-2xl font-extrabold mt-1">
              {{ number_format((float)($promo->price ?? 0), 2, ',', '.') }} TL
            </div>
          </div>
          <img src="{{ $promo->image_url ?? asset('images/placeholder-product.png') }}"
              alt=""
              class="w-20 h-20 md:w-24 md:h-24 rounded-full ml-auto object-cover ring-4 ring-white/10">
        </div>
        @endif

        <!-- Kategori grid (aspect-square kutucuklar) -->
        @php
          $fallbacks = [
            asset('images/menu/anayemek.jpg'),
            asset('images/menu/salata.jpg'),
            asset('images/menu/kahvalti.jpg'),
            asset('images/menu/icecek.jpg'),
            asset('images/menu/kahve.jpg'),
            asset('images/menu/tatli.jpg'),
          ];
        @endphp

        <div id="categoryGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 md:gap-4">
          @foreach($categories as $cat)
            @php
              $img  = !empty($cat->image) ? asset('storage/'.$cat->image) : $fallbacks[$loop->index % count($fallbacks)];
              $slug = $cat->slug ?? \Illuminate\Support\Str::slug($cat->name);
            @endphp
            <a href="javascript:void(0)"
              data-category="{{ $slug }}"
              class="category-card group rounded-2xl overflow-hidden bg-white shadow relative flex items-end aspect-square">
              <img src="{{ $img }}" alt="{{ $cat->name }}" class="absolute inset-0 w-full h-full object-cover">
              <div class="absolute inset-0 bg-black/20 group-hover:bg-black/10 transition-colors"></div>
              <div class="relative text-white font-semibold px-3 pb-3 drop-shadow">{{ $cat->name }}</div>
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </main>


  {{-- Ürün Listesi (SECTION) --}}
  <section id="productView" class="mx-auto px-4 py-6 hidden max-w-2xl w-full">
    <div class="mb-6">
      <!-- PILL’LER AFFIX (fixed) -->
      <div id="pillsSpacer" style="height:0"></div>

      <div id="categoryPills"
     class="z-40 bg-white/90 backdrop-blur -mx-4 px-4 py-2 flex items-center gap-2 mb-3 overflow-x-auto no-scrollbar border-b border-slate-200">
        @foreach($categories as $c)
          @php $slug = $c->slug ?? \Illuminate\Support\Str::slug($c->name); @endphp
          <button
            class="cat-pill shrink-0 px-3 py-1.5 rounded-full text-sm font-semibold bg-orange-500/90 text-white hover:bg-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-400 transition"
            data-category="{{ $slug }}">
            {{ $c->name }}
          </button>
        @endforeach
      </div>

      <div class="flex items-center gap-3">
        <button id="categoryBackBtn" class="back-btn">
          <i class="fas fa-arrow-left"></i> Geri
        </button>
        <h2 id="categoryTitle" class="font-playfair text-2xl font-bold"></h2>
      </div>

      <p class="text-gray-400 mt-2">Ürün seçerek sepetinize ekleyebilirsiniz</p>
    </div>

    <div id="productGrid" class="space-y-4"><!-- JS dolduracak --></div>
  </section>

  {{-- Sepet FAB --}}
  <div id="cartFab" class="cart-fab hidden">
    <i class="fas fa-shopping-bag"></i>
    <span id="cartBadge" class="cart-badge">0</span>
  </div>

  {{-- Sepet Modal --}}
  <div id="cartModal" class="modal">
    <div class="modal-content">
      <div class="flex items-center justify-between mb-6">
        <h3 class="font-playfair text-xl font-bold">Sepetim</h3>
        <button id="closeCart" class="text-gray-400 hover:text-white transition-colors">
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>
      <div id="cartItems" class="space-y-4 mb-6"><!-- JS dolduracak --></div>
      <div class="border-t border-gray-700 pt-4">
        <div class="flex items-center justify-between mb-4">
          <span class="font-bold text-lg">Toplam:</span>
          <span id="cartTotal" class="font-bold text-xl text-orange-500">0.00 ₺</span>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <button id="clearCartBtn" class="back-btn justify-center"><i class="fa-solid fa-trash-can"></i> Temizle</button>
          <button id="orderBtn" class="order-btn"><i class="fas fa-check mr-2"></i> Sipariş Ver</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Basit toast bildirimi -->
  <div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-green-600 text-white px-4 py-2 rounded-md hidden">
    Siparişiniz başarıyla iletildi.
  </div>

  <!-- İsim alma modalı -->
  <div id="nameModal" class="modal">
    <div class="modal-content">
      <h3 class="font-playfair text-xl font-bold mb-2">Sipariş için adınızı giriniz</h3>
      <p class="text-gray-400 text-sm mb-3">
        Aynı masada birden fazla kişi sipariş verebilir. Hazırlık ve servis için isminize ihtiyaç duyuyoruz.
      </p>
      <input id="nameInput" type="text" class="w-full bg-gray-800 border border-gray-700 rounded-lg p-2 mb-3" placeholder="Örn: Mehmet" maxlength="100" />
      <div class="grid grid-cols-2 gap-3">
        <button id="nameCancel" class="back-btn justify-center">İptal</button>
        <button id="nameConfirm" class="add-btn justify-center">Devam Et</button>
      </div>
    </div>
  </div>

  {{-- Backend’den gelen veriler --}}
  @php
    $normalized = collect($categories)->mapWithKeys(function ($c) {
      $slug = $c->slug ?? \Illuminate\Support\Str::slug($c->name);
      return [
        $slug => [
          'name' => $c->name,
          'products' => collect($c->products)->map(function ($p) {
            return [
              'id' => $p->id,
              'name' => $p->name,
              'price' => (float) ($p->price ?? 0),
              'description' => $p->description ?? '',
              'image' => $p->image_url ?? asset('images/placeholder.jpg'),
            ];
          })->values()
        ]
      ];
    });
  @endphp
  @php
    $fallbacks = [
      asset('images/menu/anayemek.jpg'),
      asset('images/menu/salata.jpg'),
      asset('images/menu/kahvalti.jpg'),
      asset('images/menu/icecek.jpg'),
      asset('images/menu/kahve.jpg'),
      asset('images/menu/tatli.jpg'),
    ];
  @endphp

  @include('layouts.partials.public-footer')

  {{-- Sabitler & Uygulama JS --}}
  <script>
    /* =======================
       Yardımcı Buton Durumları
       ======================= */
    function btnMarkBusy(btn, html) {
      if (!btn) return;
      if (!btn.dataset._oldHtml) btn.dataset._oldHtml = btn.innerHTML;
      btn.classList.add('is-busy');
      btn.setAttribute('aria-disabled', 'true');
      btn.disabled = true;
      if (html) btn.innerHTML = html;
    }
    function btnClearBusy(btn) {
      if (!btn) return;
      btn.disabled = false;
      btn.removeAttribute('aria-disabled');
      btn.classList.remove('is-busy', 'is-success');
      if (btn.dataset._oldHtml) {
        btn.innerHTML = btn.dataset._oldHtml;
        delete btn.dataset._oldHtml;
      }
    }
    function flashAddSuccess(btn, duration = 2000) {
      btnMarkBusy(btn, '<i class="fas fa-check"></i> Eklendi');
      btn.classList.add('is-success');
      setTimeout(() => btnClearBusy(btn), duration);
    }

    const TOKEN = @json($table->token);
    const ROUTES = {
      add: @json(route('customer.cart.add', ['token' => $table->token])),
      remove: @json(route('customer.cart.remove', ['token' => $table->token, 'productId' => '__ID__'])),
      clear: @json(route('customer.cart.clear', ['token' => $table->token])),
      checkout: @json(route('customer.checkout', ['token' => $table->token])),
      call: @json(route('customer.call', ['token' => $table->token])),
      pay: @json(route('customer.pay', ['token' => $table->token])),
      items: @json(route('customer.cart.items', ['token' => $table->token])),
    };
    const CATEGORIES = @json($normalized, JSON_UNESCAPED_UNICODE);

    // ---- ÜRÜN BAŞINA DELTA KUYRUĞU (gecikmesiz & bozulmasız) ----
const __pendingDelta = new Map(); // id -> sayısal delta (örn. +3, -2)
const __lock = new Set();         // işlemde olan id'ler

function _incPending(id, d) {
  __pendingDelta.set(id, ( __pendingDelta.get(id) || 0 ) + d);
}

async function _flush(id) {
  if (__lock.has(id)) return;
  const delta = __pendingDelta.get(id) || 0;
  if (!delta) return;

  __lock.add(id);
  __pendingDelta.set(id, 0);

  try {
    if (delta > 0) {
      // tek istekte +delta adet ekle
      await fetch(ROUTES.add, {
        method: 'POST',
        headers: csrfHeader(),
        body: JSON.stringify({ product_id: id, qty: delta })
      });
    } else {
      // remove endpoint'i adet desteklemiyorsa döngü
      for (let i = 0; i < Math.abs(delta); i++) {
        await fetch(ROUTES.remove.replace('__ID__', id), {
          method: 'POST',
          headers: csrfHeader()
        });
      }
    }
  } catch (_) {
    // hata olursa bir sonraki flush'ta tekrar deneriz
  } finally {
    __lock.delete(id);
    // bu ürün için yeni delta oluştuysa hemen devam et
    if ((__pendingDelta.get(id) || 0) !== 0) { _flush(id); return; }
    // senkronizasyonu bir kez yap
    await loadCartFromServer().catch(()=>{});
    updateCartUI();
  }
}

/**
 * UI'ı anında günceller, server'a delta'yı kuyruğa koyar.
 * qtySpan: miktarı gösteren <span> (ürün kartında)
 * addBtn, box: "Ekle" butonu ve qty kutusu (ürün kartında)
 * Bu ikisi yoksa null geçebilirsin (örn. sepet modalında)
 */
function queueDelta(id, delta, qtySpan=null, addBtn=null, box=null) {
  // --- 1) Optimistic UI ---
  if (qtySpan) {
    const cur = parseInt(qtySpan.textContent || '0', 10);
    const next = Math.max(0, cur + delta);
    qtySpan.textContent = String(next);
    if (addBtn && box) {
      if (next > 0) { box.classList.remove('hidden'); addBtn.classList.add('hidden'); }
      else { box.classList.add('hidden'); addBtn.classList.remove('hidden'); }
    }
  }

  // --- 2) Kuyruğa yaz ve flush et ---
  _incPending(id, delta);
  _flush(id);
}

    // ====== CSRF header helper ======
    function csrfHeader() {
      const meta = document.querySelector('meta[name="csrf-token"]');
      const token = meta ? meta.getAttribute('content') : '';
      return { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json' };
    }

    // ====== UI elementleri ======
    const headerEl     = document.getElementById('header');
    const categoryView = document.getElementById('categoryView');
    const productView  = document.getElementById('productView');
    const categoryTitle= document.getElementById('categoryTitle');
    const productGrid  = document.getElementById('productGrid');
    const cartFab      = document.getElementById('cartFab');
    const cartBadge    = document.getElementById('cartBadge');
    const cartModal    = document.getElementById('cartModal');
    const cartItems    = document.getElementById('cartItems');
    const cartTotal    = document.getElementById('cartTotal');

    // ====== State ======
    let cart = [];
    let io = null; // IntersectionObserver

    // === Pill bar top değeri (header yüksekliğine göre) ===
    function updatePillsTop() {
      const header = document.getElementById('header');
      const h = header ? Math.round(header.getBoundingClientRect().height) : 64;
      document.documentElement.style.setProperty('--pillsTop', `${h}px`);
      document.documentElement.style.setProperty('--headerH', `${h}px`);
    }
    // debounce
    let __pillsTimer;
    function debouncedUpdatePillsTop() {
      clearTimeout(__pillsTimer);
      __pillsTimer = setTimeout(updatePillsTop, 60);
    }

    // ====== Header & nav ======
    window.addEventListener("scroll", () => {
      if (headerEl) headerEl.classList.toggle("scrolled", window.scrollY > 50);
      debouncedUpdatePillsTop();
    }, { passive: true });

   // --- Menüye header yüksekliği kadar offset'le kaydır ---
function scrollToMenuWithOffset(extra = 12) {
  const menu = document.getElementById('menu');           // başlığın olduğu blok
  if (!menu) return;
  const header = document.getElementById('header');
  const headerH = header ? Math.round(header.getBoundingClientRect().height) : 64;
  const targetY = menu.getBoundingClientRect().top + window.scrollY - headerH - extra;
  window.scrollTo({ top: targetY, behavior: 'smooth' });
}

// Hero'daki "Menüyü Gör" butonu
const heroBtn = document.getElementById('heroMenuBtn');
if (heroBtn) {
  heroBtn.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopImmediatePropagation();
    scrollToMenuWithOffset();
  });
}

// Navbar'daki "Menü" linki: kategori detayındaysak listeye dön, sonra #menu'ya kaydır
document.querySelectorAll('a[href="#menu"]').forEach(a => {
  a.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopImmediatePropagation();

    // mobil menüyü kapat
    const navMenu = document.getElementById('navMenu');
    if (navMenu) navMenu.classList.remove('active');

    // Eğer ürün görünümündeysek (kategori detay)
    if (!productView.classList.contains('hidden')) {
      // Liste görünümüne dön
      productView.classList.add('hidden');
      categoryView.classList.remove('hidden');

      // Observer/affix resetle (geri butonundakiyle aynı mantık)
      if (io) io.disconnect();
      const pills  = document.getElementById('categoryPills');
      const spacer = document.getElementById('pillsSpacer');
      if (pills)  pills.classList.remove('is-fixed');
      if (spacer) spacer.style.height = '0px';

      // Reflow sonrası başlığa kaydır
      requestAnimationFrame(() => scrollToMenuWithOffset());
      return false;
    }

    // Zaten kategori listesindeysek sadece başlığa kaydır
    scrollToMenuWithOffset();
    return false;
  });
});


    const mobileToggle = document.getElementById("mobileToggle");
    const navMenu = document.getElementById("navMenu");
    if (mobileToggle && navMenu) {
      mobileToggle.addEventListener("click", () => navMenu.classList.toggle("active"));
      document.querySelectorAll('#navMenu a').forEach(a =>
        a.addEventListener('click', () => navMenu.classList.remove('active'))
      );
    }

    // --- Pill vurgulama ---
    function setActivePill(key) {
      document.querySelectorAll('.cat-pill').forEach(btn => {
        const isActive = (btn.dataset.category || '') === key;
        btn.classList.toggle('ring-2', isActive);
        btn.classList.toggle('ring-orange-400', isActive);
        btn.classList.toggle('bg-orange-600', isActive);
        btn.classList.toggle('shadow', isActive);
      });
    }

   // --- Ürün satırı oluşturucu (güncel) ---
function createProductRow(p) {
  const div = document.createElement('div');
  div.className = 'product-card fade-in';

  // Açıklamayı kısalt (önce tanımla, sonra innerHTML'de kullan)
  const fullDesc  = ((p.description || '').replace(/\s+/g, ' ')).trim();
  const MAX_DESC  = 140; // istersen 100/120/160 yap
  const shortDesc = fullDesc.length > MAX_DESC
    ? fullDesc.slice(0, MAX_DESC).trimEnd() + '…'
    : fullDesc;

  div.innerHTML = `
  <div class="card-body text-center">
    <!-- ÜST GÖRSEL (yuvarlak) -->
    <div class="thumb-circle mx-auto mt-2">
      <img
        src="${p.image}"
        alt="${p.name}"
        class="w-full h-full object-cover"
        loading="lazy"
        decoding="async"
        onerror="this.src='{{ asset('images/placeholder-product.png') }}'">
    </div>

    <!-- BAŞLIK -->
    <h3 class="title mt-3">${p.name}</h3>

    <!-- (İsteğe bağlı) rozetler -->
    ${
      (() => {
        const t = p.time || p.prep_time || p.duration;
        const kcal = p.kcal || p.calorie || p.calories;
        const parts = [];
        if (t) parts.push(`<span class="mini-badge"><i class="fa-solid fa-star"></i> ${t}</span>`);
        if (kcal) parts.push(`<span class="mini-badge"><i class="fa-solid fa-fire-flame-curved"></i> ${kcal} Kcal</span>`);
        return parts.length ? `<div class="badges mt-1">${parts.join('')}</div>` : '';
      })()
    }

    <!-- ALT SATIR: fiyat + aksiyon -->
    <div class="price-row">
      <span class="price">${Number(p.price).toFixed(2)} ₺</span>

      <div class="product-actions" data-id="${p.id}">
        <button class="add-btn" data-id="${p.id}" aria-label="Sepete ekle">
          <i class="fas fa-plus"></i>
        </button>
        <div class="quantity-control hidden">
          <button class="quantity-btn minus" data-id="${p.id}" aria-label="1 azalt">−</button>
          <span class="px-3 font-bold qty-val" data-id="${p.id}">0</span>
          <button class="quantity-btn plus" data-id="${p.id}" aria-label="1 artır">+</button>
        </div>
      </div>
    </div>
  </div>
`;



  const actions = div.querySelector('.product-actions');
  const addBtn  = actions.querySelector('.add-btn');
  const box     = actions.querySelector('.quantity-control');
  const qtySpan = actions.querySelector('.qty-val');

  // İlk Ekle (optimistic + kuyruk)
addBtn.addEventListener('click', (ev) => {
  ev.preventDefault();
  ev.stopImmediatePropagation();
  if (addBtn.classList.contains('is-busy')) return;

  flashAddSuccess(addBtn, 300);
  queueDelta(p.id, +1, qtySpan, addBtn, box);
});


  // + Butonu
  actions.querySelector('.plus').addEventListener('click', (ev) => {
  ev.preventDefault();
  ev.stopImmediatePropagation();
  queueDelta(p.id, +1, qtySpan, addBtn, box);
});

  // − Butonu
  actions.querySelector('.minus').addEventListener('click', (ev) => {
  ev.preventDefault();
  ev.stopImmediatePropagation();
  queueDelta(p.id, -1, qtySpan, addBtn, box);
});


  // Açıklama "Daha fazla / Daha az" toggling
const descEl   = div.querySelector('.desc');
const toggleEl = div.querySelector('.desc-toggle');

if (toggleEl && descEl) {
  toggleEl.addEventListener('click', (ev) => {
    ev.preventDefault();
    ev.stopImmediatePropagation();

    const expanded = descEl.classList.toggle('expanded');
    if (expanded) {
      // Tam metin göster
      descEl.textContent = fullDesc;
      descEl.classList.remove('desc-clamp');
      toggleEl.textContent = 'Daha az';
    } else {
      // Kısaltılmış metne geri dön
      descEl.textContent = shortDesc;
      descEl.classList.add('desc-clamp');
      toggleEl.textContent = 'Daha fazla';
    }
  });
}

  return div;
}


    /* ===== Aktif kategori takibi (IntersectionObserver) ===== */
    function getStickyOffsetPx() {
      const header = document.getElementById('header');
      const pills  = document.getElementById('categoryPills');
      const h = header ? header.getBoundingClientRect().height : 64;
      const p = pills  ? pills.getBoundingClientRect().height  : 44;
      return Math.round(h + p);
    }

    function observeCategorySections() {
      if (io && typeof io.disconnect === 'function') io.disconnect();
      const offset = getStickyOffsetPx();
      io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const key = entry.target.dataset.category;
            if (key) {
              setActivePill(key);
              const titleEl = document.getElementById('categoryTitle');
              if (titleEl && CATEGORIES[key]?.name) {
                titleEl.textContent = CATEGORIES[key].name;
              }
            }
          }
        });
      }, {
        root: null,
        threshold: 0.25,
        rootMargin: `-${offset}px 0px -50% 0px`
      });
      document.querySelectorAll('.category-section').forEach(sec => io.observe(sec));
    }

    function scrollToCategory(slug) {
      const sec = document.getElementById(`sec-${slug}`);
      if (!sec) return;
      const offset = getStickyOffsetPx() + 8;
      const top = sec.getBoundingClientRect().top + window.scrollY - offset;
      window.scrollTo({ top, behavior: 'smooth' });
    }

    /* ===== Pill Bar AFFIX (fixed'e geçiş) ===== */
    let __pillsAffix = { top: 0, left: 0, width: 0, height: 0, threshold: 0 };

    function setupPillsAffix() {
      const pills = document.getElementById('categoryPills');
      const wrap  = document.getElementById('productView');
      if (!pills || !wrap) return;

      // fixed değilken ölç
      pills.classList.remove('is-fixed');
      pills.style.left = '';
      pills.style.width = '';

      const rectP = pills.getBoundingClientRect();
      const rectW = wrap.getBoundingClientRect();
      const scrollY = window.scrollY || document.documentElement.scrollTop || 0;
      const headerH = Math.round((document.getElementById('header')?.getBoundingClientRect().height) || 64);

      __pillsAffix = {
        top: rectP.top + scrollY,
        left: rectW.left,
        width: rectW.width,
        height: rectP.height,
        threshold: rectP.top + scrollY - headerH
      };

      document.documentElement.style.setProperty('--pillsLeft', `${__pillsAffix.left}px`);
      document.documentElement.style.setProperty('--pillsWidth', `${Math.round(__pillsAffix.width)}px`);

      const spacer = document.getElementById('pillsSpacer');
      if (spacer) spacer.style.height = '0px';
    }

    function updatePillsAffix() {
      const pills = document.getElementById('categoryPills');
      const spacer = document.getElementById('pillsSpacer');
      if (!pills) return;

      const scrollY = window.scrollY || document.documentElement.scrollTop || 0;

      if (scrollY >= __pillsAffix.threshold) {
        if (!pills.classList.contains('is-fixed')) {
          pills.classList.add('is-fixed');
          if (spacer) spacer.style.height = `${__pillsAffix.height}px`;
        }
      } else {
        if (pills.classList.contains('is-fixed')) {
          pills.classList.remove('is-fixed');
          if (spacer) spacer.style.height = '0px';
        }
      }
    }

    // ==== KAYDIRMAYA GÖRE AKTİF KATEGORİ (CANLI ÖLÇÜM) ====
    function updateActiveByScroll() {
      const sections = document.querySelectorAll('.category-section');
      if (!sections.length) return;

      const refY = getStickyOffsetPx() + 12;

      let activeSlug = sections[0].dataset.category;
      let bestTop = -Infinity;
      sections.forEach(sec => {
        const top = sec.getBoundingClientRect().top;
        if (top <= refY && top > bestTop) {
          bestTop = top;
          activeSlug = sec.dataset.category;
        }
      });

      setActivePill(activeSlug);
      const titleEl = document.getElementById('categoryTitle');
      if (titleEl && CATEGORIES[activeSlug]?.name) {
        titleEl.textContent = CATEGORIES[activeSlug].name;
      }

      const pills = document.getElementById('categoryPills');
      if (pills) {
        const btn = pills.querySelector(`.cat-pill[data-category="${activeSlug}"]`);
        if (btn) {
          const br = btn.getBoundingClientRect();
          const pr = pills.getBoundingClientRect();
          const outLeft  = br.left  < pr.left + 8;
          const outRight = br.right > pr.right - 8;
          if (outLeft || outRight) {
            btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
          }
        }
      }
    }

    // Tek sefer bağla
    let __trackingBound = false;
    function startActiveTracking() {
      updateActiveByScroll(); // ilk durum
      if (!__trackingBound) {
        __trackingBound = true;
        window.addEventListener('scroll', () => {
          if (!productView.classList.contains('hidden')) updateActiveByScroll();
        }, { passive: true });
        window.addEventListener('resize', () => {
          if (!productView.classList.contains('hidden')) updateActiveByScroll();
        }, { passive: true });
      }
    }

    // ===== Çoklu kategori render =====
    function renderAllCategories(startKey) {
      const keys = Object.keys(CATEGORIES);
      const startIdx = keys.indexOf(startKey);
      const order = startIdx >= 0 ? [...keys.slice(startIdx), ...keys.slice(0, startIdx)] : keys;

      productGrid.innerHTML = '';
      const firstName = CATEGORIES[startKey]?.name || '';
      if (categoryTitle) categoryTitle.textContent = firstName;

      order.forEach((slug, secIndex) => {
        const cat = CATEGORIES[slug];
        if (!cat || !Array.isArray(cat.products) || cat.products.length === 0) return;

        const sec = document.createElement('section');
        sec.id = `sec-${slug}`;
        sec.dataset.category = slug;
        sec.className = 'category-section space-y-4 pt-6';

        const h = document.createElement('h3');
        h.className = 'font-playfair text-xl md:text-2xl font-bold mb-2';
        h.textContent = cat.name;
        sec.appendChild(h);

        cat.products.forEach((p, i) => {
          const row = createProductRow(p);
          sec.appendChild(row);
          setTimeout(() => row.classList.add('visible'), (secIndex * 5 + i) * 80);
        });

        productGrid.appendChild(sec);
      });

      // Takip & vurgulama
      observeCategorySections();
      setActivePill(startKey);

      // Affix kurulumları
      updatePillsTop();
      setupPillsAffix();
      updatePillsAffix();

      // Kaydırmaya göre aktif kategori takibi
      startActiveTracking();

      // Kartlardaki qty’leri sunucu sepetiyle senkronla
      syncQtyDisplays();
    }

    // ====== Sepet işlemleri (UI + Server) ======
    async function addToCart(productId, qty = 1) {
      await fetch(ROUTES.add, { method: 'POST', headers: csrfHeader(), body: JSON.stringify({ product_id: productId, qty }) }).catch(() => {});
      await loadCartFromServer();
      updateCartUI();
    }
    async function removeOne(productId) {
      await fetch(ROUTES.remove.replace('__ID__', productId), { method: 'POST', headers: csrfHeader() }).catch(() => {});
      await loadCartFromServer();
      updateCartUI();
    }
    async function clearCart() {
      await fetch(ROUTES.clear, { method: 'POST', headers: csrfHeader() }).catch(() => {});
      await loadCartFromServer();
      updateCartUI();
      if (cartModal) cartModal.classList.remove('active');
    }
    async function checkout() {
      if (cart.length === 0) return;
      const orderBtnEl = document.getElementById('orderBtn');
      btnMarkBusy(orderBtnEl, '<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...');

      try {
        const name = await askName();
        if (!name) return;

        const payload = {
          customer_name: name,
          items: cart.map(i => ({ product_id: i.id, quantity: i.quantity }))
        };

        const res = await fetch(ROUTES.checkout, { method: 'POST', headers: csrfHeader(), body: JSON.stringify(payload) });
        if (!res.ok) {
          const t = await res.text().catch(() => '');
          console.error('Checkout failed:', res.status, t);
          showToast('Sipariş gönderilemedi. Lütfen tekrar deneyin.');
          return;
        }

        await loadCartFromServer();
        updateCartUI();
        if (cartModal) cartModal.classList.remove('active');
        showToast('Siparişiniz başarıyla iletildi.');
      } finally {
        btnClearBusy(orderBtnEl);
      }
    }
    async function removeItemAll(productId) {
      const it = cart.find(i => String(i.id) === String(productId));
      if (!it) return;
      for (let k = 0; k < it.quantity; k++) {
        await fetch(ROUTES.remove.replace('__ID__', productId), { method: 'POST', headers: csrfHeader() }).catch(() => {});
      }
      await loadCartFromServer();
      updateCartUI();
    }

    // ====== Yardımcılar ======
    function updateCartUI() {
      const totalItems = cart.reduce((s, i) => s + i.quantity, 0);
      const totalPrice = cart.reduce((s, i) => s + i.quantity * Number(i.price || 0), 0);
      if (cartBadge) cartBadge.textContent = totalItems;
      if (cartTotal) cartTotal.textContent = totalPrice.toFixed(2) + ' ₺';

      if (cartItems) {
        cartItems.innerHTML = '';
        if (totalItems === 0) {
          cartItems.innerHTML = '<p class="text-gray-400 text-center py-8">Sepetiniz boş</p>';
        } else {
          cart.forEach(item => {
            const row = document.createElement('div');
            row.className = 'product-card cart-item';
            row.innerHTML = `
              <div class="p-4 flex items-center justify-between gap-4">
                <div>
                  <h4 class="font-playfair font-bold text-base md:text-lg mb-1">${item.name}</h4>
                  <p class="text-orange-500 font-bold">${Number(item.price).toFixed(2)} ₺</p>
                </div>
                <div class="flex items-center gap-3">
                  <button class="item-remove" data-id="${item.id}" aria-label="Ürünü kaldır">
                    <i class="fa-solid fa-trash-can"></i>
                  </button>
                  <div class="quantity-control">
                    <button class="quantity-btn" data-action="minus" data-id="${item.id}">−</button>
                    <span class="px-3 font-bold">${item.quantity}</span>
                    <button class="quantity-btn" data-action="plus" data-id="${item.id}">+</button>
                  </div>
                </div>
              </div>
            `;
            const qtySpanInModal = row.querySelector('.quantity-control span');

row.querySelector('[data-action="minus"]').addEventListener('click', (e) => {
  e.preventDefault();
  e.stopImmediatePropagation();
  const cur = parseInt(qtySpanInModal.textContent || '0', 10);
  if (cur > 0) {
    qtySpanInModal.textContent = String(cur - 1); // optimistic
    queueDelta(item.id, -1);
  }
});

row.querySelector('[data-action="plus"]').addEventListener('click', (e) => {
  e.preventDefault();
  e.stopImmediatePropagation();
  const cur = parseInt(qtySpanInModal.textContent || '0', 10);
  qtySpanInModal.textContent = String(cur + 1);   // optimistic
  queueDelta(item.id, +1);
});


            row.querySelector('.item-remove').addEventListener('click', () => removeItemAll(item.id));
            cartItems.appendChild(row);
          });
        }
      }

      // FAB görünürlüğü
      if (cartFab) {
        if (totalItems === 0) cartFab.classList.add('hidden');
        else cartFab.classList.remove('hidden');
      }

      // Ürün kartlarını sepete göre senkronla
      syncQtyDisplays();
    }

    // Ürün kartlarındaki qty görünümünü sepete göre eşitle
    function syncQtyDisplays() {
      const cards = document.querySelectorAll('.product-actions[data-id]');
      cards.forEach(card => {
        const id  = card.getAttribute('data-id');
        const add = card.querySelector('.add-btn');
        const box = card.querySelector('.quantity-control');
        const span= card.querySelector('.qty-val[data-id="' + id + '"]');

        const item = cart.find(i => String(i.id) === String(id));
        const q = item ? item.quantity : 0;

        if (span) span.textContent = String(q);

        if (q > 0) {
          add?.classList.add('hidden');
          box?.classList.remove('hidden');
        } else {
          box?.classList.add('hidden');
          add?.classList.remove('hidden');
        }
      });
    }

    async function loadCartFromServer() {
      try {
        const res = await fetch(ROUTES.items);
        const data = await res.json();
        const items = Array.isArray(data.items) ? data.items : [];
        const onlyCart = items.filter(x => !x.submitted);
        cart = onlyCart.map(x => ({ id: x.id, name: x.name, price: x.price, quantity: x.quantity }));
      } catch (_) {}
    }

    function showToast(message) {
      const t = document.getElementById('toast');
      if (!t) return;
      t.textContent = message || 'İşlem başarılı';
      t.classList.remove('hidden');
      setTimeout(() => t.classList.add('hidden'), 2000);
    }

    function openNameModal(resolve) {
      const modal = document.getElementById('nameModal');
      const input = document.getElementById('nameInput');
      if (!modal || !input) { resolve(null); return; }
      modal.classList.add('active');
      try { input.value = (localStorage.getItem('customer_name') || '').trim(); } catch (_) {}
      input.focus();
      const confirmBtn = document.getElementById('nameConfirm');
      const cancelBtn = document.getElementById('nameCancel');
      function cleanup() {
        confirmBtn.removeEventListener('click', onConfirm);
        cancelBtn.removeEventListener('click', onCancel);
        modal.removeEventListener('click', onBackdrop);
      }
      function onConfirm() {
        const name = (input.value || '').trim();
        if (name.length < 2) { input.focus(); input.select(); return; }
        try { localStorage.setItem('customer_name', name); } catch (_) {}
        modal.classList.remove('active'); cleanup(); resolve(name);
      }
      function onCancel() { modal.classList.remove('active'); cleanup(); resolve(null); }
      function onBackdrop(e) { if (e.target === modal) onCancel(); }
      confirmBtn.addEventListener('click', onConfirm);
      cancelBtn.addEventListener('click', onCancel);
      modal.addEventListener('click', onBackdrop);
    }
    function askName() { return new Promise((resolve) => openNameModal(resolve)); }

    // ====== Modal ve butonlar ======
    const clearBtn = document.getElementById('clearCartBtn');
    if (clearBtn) clearBtn.addEventListener('click', clearCart);
    const orderBtn = document.getElementById('orderBtn');
    if (orderBtn) orderBtn.addEventListener('click', checkout);
    const closeCart = document.getElementById('closeCart');
    if (closeCart && cartModal) closeCart.addEventListener('click', () => cartModal.classList.remove('active'));
    if (cartFab && cartModal) {
      cartFab.addEventListener('click', () => cartModal.classList.add('active'));
      cartModal.addEventListener('click', (e) => { if (e.target === cartModal) cartModal.classList.remove('active'); });
    }

    const categoryBackBtn = document.getElementById('categoryBackBtn');
    if (categoryBackBtn) {
      categoryBackBtn.addEventListener('click', () => {
        categoryView.classList.remove('hidden');
        productView.classList.add('hidden');
        setActivePill('');
        // Ürün görünümünden çıkınca observer ve affix'i sıfırla
        if (io) io.disconnect();
        const pills = document.getElementById('categoryPills');
        const spacer = document.getElementById('pillsSpacer');
        if (pills) pills.classList.remove('is-fixed');
        if (spacer) spacer.style.height = '0px';
      });
    }

    const callWaiterBtn = document.getElementById('callWaiterBtn');
    if (callWaiterBtn) {
      callWaiterBtn.addEventListener('click', async () => {
        await fetch(ROUTES.call, { method: 'POST', headers: csrfHeader() }).catch(() => {});
        showToast('Garson çağrınız iletildi. Lütfen bekleyiniz.');
      });
    }

    // ====== Fade-in gözlemci ======
    function observeFadeIns() {
      const opts = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
      const ioFade = new IntersectionObserver(entries => {
        entries.forEach(en => { if (en.isIntersecting) en.target.classList.add('visible'); });
      }, opts);
      document.querySelectorAll('.fade-in').forEach(el => ioFade.observe(el));
    }

    // ====== Sayfa yüklenince ======
    (function init() {
      observeFadeIns();
      updatePillsTop(); // ilk ölçüm

      loadCartFromServer()
        .then(async () => {
          updateCartUI();
          syncQtyDisplays();
          try {
            const res = await fetch(ROUTES.items);
            const data = await res.json();
            const hasActive = !!data.has_active_orders;
            if (!hasActive && cartFab) cartFab.classList.add('hidden');
          } catch(_) {}
        })
        .catch(() => {});

      window.addEventListener('pageshow', () => { loadCartFromServer().then(() => { updateCartUI(); syncQtyDisplays(); }).catch(() => {}); });
      window.addEventListener('focus', () => { loadCartFromServer().then(() => { updateCartUI(); syncQtyDisplays(); }).catch(() => {}); });
      document.addEventListener('visibilitychange', () => {
        if (!document.hidden) { loadCartFromServer().then(() => { updateCartUI(); syncQtyDisplays(); }).catch(() => {}); }
      });
    })();

    // ====== Tek dinleyici: pill + kategori kartı ======
    document.addEventListener('click', (e) => {
      // Piller
      const pill = e.target.closest('.cat-pill');
      if (pill) {
        e.preventDefault();
        const key = (pill.dataset.category || '').trim();
        if (!key) return;

        if (!productView.classList.contains('hidden') && document.getElementById(`sec-${key}`)) {
          setActivePill(key);
          scrollToCategory(key);
        } else {
          categoryView.classList.add('hidden');
          productView.classList.remove('hidden');
          renderAllCategories(key);
          requestAnimationFrame(() => scrollToCategory(key));
        }
        return;
      }

      // Kategori kartı (ana grid)
      const card = e.target.closest('.category-card');
      if (card) {
        e.preventDefault();
        const key = (card.dataset.category || '').trim();
        if (!key) return;
        categoryView.classList.add('hidden');
        productView.classList.remove('hidden');
        renderAllCategories(key);
        requestAnimationFrame(() => scrollToCategory(key));
      }
    });

    // Resize & Scroll: affix + aktif bölüm güncelle
    window.addEventListener('resize', () => {
      updatePillsTop();
      if (!productView.classList.contains('hidden')) {
        setupPillsAffix();
        updatePillsAffix();
        observeCategorySections();
        updateActiveByScroll();
      }
    }, { passive: true });

    window.addEventListener('scroll', () => {
      if (!productView.classList.contains('hidden')) {
        updatePillsAffix();
        updateActiveByScroll();
      }
    }, { passive: true });


    // Kategori arama filtresi (desktop + mobil aynı)
  const searchInput = document.getElementById('searchCategories');
  const categoryGrid = document.getElementById('categoryGrid');

  if (searchInput && categoryGrid) {
    searchInput.addEventListener('input', () => {
      const q = (searchInput.value || '').toLowerCase().trim();
      categoryGrid.querySelectorAll('[data-category]').forEach(el => {
        const txt = (el.textContent || '').toLowerCase();
        el.classList.toggle('hidden', q && !txt.includes(q));
      });
    });
  }

  </script>

  <script>
(function () {
  // Eğer URL '#anasayfa' ile gelmişse hash'i temizle (ilk tıklama "boşa" gitmesin)
  if (location.hash === '#anasayfa') {
    history.replaceState(null, '', location.pathname + location.search);
  }

  // Global fonksiyon: sabit header offset'iyle yumuşak kaydırma
  window.scrollToAnasayfa = function (e) {
    if (e) {
      e.preventDefault();
      e.stopPropagation();
      if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
    }
    var headerOffset = 64; // Header yüksekliğin 56–64px arasıysa 64 idealdir
    var el = document.getElementById('anasayfa');
    var y = el ? (el.getBoundingClientRect().top + window.pageYOffset - headerOffset) : 0;
    window.scrollTo({ top: y, behavior: 'smooth' });
    // Hash'i eklemeyelim ki bir sonraki tıklama da direkt çalışsın
    return false;
  };
})();
</script>

</body>
</html>
