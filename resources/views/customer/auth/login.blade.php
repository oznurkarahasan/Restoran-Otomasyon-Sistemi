<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Müşteri Girişi</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Vendor --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root{
        --brand: #8ac7d8;
        --brand-2: #70b7cc;
        --ink: #0f172a;
        }

        /* SAYFA ZEMİNİ — paneli öne çıkaran yumuşak arka plan */
        body{
            min-height: 100vh;
            background:
                radial-gradient(1200px 600px at 10% -10%, rgba(138,199,216,.12), transparent 60%),
                radial-gradient(1000px 500px at 110% 110%, rgba(112,183,204,.10), transparent 60%),
                #f5f8fb;
            display:flex; align-items:center; justify-content:center;
        }

        /* KAPSAYICI */
        .auth-shell{ width:100%; max-width:1100px; padding:28px; }

        /* KART — belirginlik (gölge + çerçeve + radius) */
        .auth-card{
            position: relative;
            border-radius: 22px;
            background:#fff;
            border: 1px solid rgba(15,23,42,.06);               /* ince çerçeve */
            box-shadow:
                0 20px 40px rgba(15,23,42,.10),
                0 2px 6px rgba(15,23,42,.06);                   /* güçlü ama yumuşak gölge */
            overflow:hidden;
        }

        /* İnce marka vurgusu (dış kontur) */
        .auth-card::after{
            content:"";
            position:absolute; inset:-1px;
            border-radius:22px;
            pointer-events:none;
            box-shadow: 0 0 0 2px rgba(138,199,216,.20);        /* brand kontur */
        }

        /* SOL GÖRSEL PANEL — daha net ayrım */
        .left-illust{
            background: linear-gradient(180deg,#f8fbfd 0%, #f2f6f9 100%);
            display:flex; align-items:center; justify-content:center; padding:28px;
            border-right: 1px solid rgba(15,23,42,.06);
        }
        .left-illust .illust-wrap{ width:100%; max-width:560px; aspect-ratio:4/3; display:grid; place-items:center; }
        .left-illust img{ max-width:100%; max-height:100%; object-fit:contain; filter: drop-shadow(0 8px 18px rgba(15,23,42,.08)); }

        /* FORM PANELİ */
        .form-pane{ padding:56px 44px; background:#fff; }
        @media (min-width: 992px){ .form-pane{ border-left:1px solid rgba(15,23,42,.06);} }

        .welcome-title{
            font-weight:800;
            font-size: clamp(28px, 3.4vw, 42px);
            letter-spacing:.2px; margin-bottom:22px; color: var(--ink);
        }

        /* ALANLAR — daha rahat okunur ve odaklı */
        .input-group .input-group-text{ background:#fff; border-right:0; }
        .input-group .form-control{ border-left:0; height: 48px; font-size: 15px; }
        .form-control:focus{
            border-color: var(--brand);
            box-shadow: 0 0 0 .25rem rgba(138,199,216,.25);
        }

        /* BUTON — markaya uygun, belirgin */
        .btn-brand{
            background: var(--brand);
            border:0; color:#fff;
            height: 48px; font-weight: 600; letter-spacing:.2px;
            border-radius: 12px;
            box-shadow: 0 8px 16px rgba(138,199,216,.35);
        }
        .btn-brand:hover{ background: var(--brand-2); color:#fff; }

        /* İkincil linkler */
        .muted-link{ color: var(--brand-2); text-decoration: none; }
        .muted-link:hover{ color: var(--brand); text-decoration: underline; }

        /* AYIRICI ve Sosyal butonlar */
        .separator{ display:flex; align-items:center; gap:16px; margin:20px 0; }
        .separator .line{ height:1px; background: rgba(15,23,42,.08); flex:1 1 auto; }
        .separator .text{ color:#8b94a1; font-size:.92rem; white-space:nowrap; }

        .social-btn{
            background:#fff; border:1px solid rgba(15,23,42,.12); height:48px; border-radius:12px;
        }
        .social-btn:hover{ background:#f8fafc; }

    </style>
</head>

<body>
<div class="auth-shell">
    <div class="row g-0 auth-card">
        {{-- Sol: İllüstrasyon --}}
        <div class="col-lg-6 d-none d-lg-block left-illust">
            <div class="illust-wrap">
                {{-- Görseli /public/images/admin1.png olarak ekleyebilirsiniz --}}
                <img src="{{ asset('images/admin1.png') }}" alt="Giriş İllüstrasyonu">
            </div>
        </div>

        {{-- Sağ: Form --}}
        <div class="col-lg-6 form-pane">
            <div class="mx-auto" style="max-width: 460px;">
                <h1 class="welcome-title">Hoş geldin!</h1>

                {{-- Global/validation hataları --}}
                @if ($errors->any())
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- (opsiyonel) oturum kapandı mesajı vs. --}}
                @if (session('status'))
                    <div class="alert alert-info py-2">{{ session('status') }}</div>
                @endif

                <form id="customer-login-form" method="POST" action="{{ route('customer.login.store') }}" novalidate>
                    @csrf
                    @if(request('next'))
                        <input type="hidden" name="next" value="{{ request('next') }}">
                    @endif

                    {{-- Email --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-at"></i></span>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                autocomplete="email"
                                value="{{ old('email') }}"
                                class="form-control @error('email') is-invalid @enderror"
                                placeholder="E-posta adresi"
                                required
                                autofocus
                            >
                        </div>
                        @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    {{-- Password --}}
                    <div class="mb-1">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input
                                type="password"
                                name="password"
                                id="password"
                                autocomplete="current-password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Şifre"
                                required
                            >
                            <button type="button" class="btn btn-outline-secondary" onclick="const i=document.getElementById('password'); i.type=i.type==='password'?'text':'password'">
                                Göster
                            </button>
                        </div>
                        @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                            <label class="form-check-label" for="remember">Beni hatırla</label>
                        </div>
                        <a class="small muted-link" href="#">Şifremi Unuttum</a>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2 rounded-3">Giriş</button>

                    <div class="separator">
                        <div class="line"></div>
                        <div class="text">ya da</div>
                        <div class="line"></div>
                    </div>

                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <a href="#" class="btn social-btn w-100 py-2">
                                <i class="bi bi-google me-2"></i> Google
                            </a>
                        </div>
                        <div class="col-12 col-md-6">
                            <a href="#" class="btn social-btn w-100 py-2">
                                <i class="bi bi-facebook me-2"></i> Facebook
                            </a>
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <small>Hesabın yok mu?
                            <a class="muted-link" href="{{ route('customer.register') }}">Kayıt Ol</a>
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Vendor JS --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
