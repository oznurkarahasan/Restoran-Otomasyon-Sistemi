<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Müşteri Kaydı</title>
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
            display:flex;
            align-items:center;
            justify-content:center;
            padding:24px;
            overflow-y:auto; /* uzun ekranlarda taşmayı önler */
        }

        /* KAPSAYICI */
        .auth-shell{
            width:100%;
            max-width:1100px;
            padding:0;
        }

        /* KART — belirginlik (gölge + çerçeve + radius) */
        .auth-card{
            position:relative;
            border-radius:22px;
            background:#fff;
            border:1px solid rgba(15,23,42,.06);
            box-shadow:
                0 20px 40px rgba(15,23,42,.10),
                0 2px 6px rgba(15,23,42,.06);
            overflow:hidden;
            display:flex;
            flex-direction:column;
        }

        /* İnce marka vurgusu (dış kontur) */
        .auth-card::after{
            content:"";
            position:absolute; inset:-1px;
            border-radius:22px;
            pointer-events:none;
            box-shadow:0 0 0 2px rgba(138,199,216,.20);
        }

        /* SOL GÖRSEL PANEL — daha net ayrım */
        .left-illust{
            background:linear-gradient(180deg,#f8fbfd 0%, #f2f6f9 100%);
            display:flex;
            align-items:center;
            justify-content:center;
            padding:24px;
            border-bottom:1px solid rgba(15,23,42,.06);
        }
        @media (min-width:992px){
            .auth-card{ flex-direction:row; }
            .left-illust{
                border-bottom:0;
                border-right:1px solid rgba(15,23,42,.06);
                padding:28px;
            }
        }
        .left-illust .illust-wrap{ width:100%; max-width:560px; aspect-ratio:4/3; display:grid; place-items:center; }
        .left-illust img{ max-width:100%; max-height:100%; object-fit:contain; filter:drop-shadow(0 8px 18px rgba(15,23,42,.08)); }

        /* FORM PANELİ */
        .form-pane{
            flex:1;
            background:#fff;
            padding:40px 32px;
            display:flex;
            align-items:center;
            justify-content:center;
        }
        .form-pane > div{ width:100%; max-width:420px; }

        .welcome-title{
            font-weight:800;
            font-size:clamp(28px, 3.4vw, 42px);
            letter-spacing:.2px;
            margin-bottom:22px;
            color:var(--ink);
        }

        /* ALANLAR — daha rahat okunur ve odaklı */
        .input-group .input-group-text{ background:#fff; border-right:0; }
        .input-group .form-control{ border-left:0; height:48px; font-size:15px; }
        .form-control:focus{
            border-color:var(--brand);
            box-shadow:0 0 0 .25rem rgba(138,199,216,.25);
        }

        /* BUTON — markaya uygun, belirgin */
        .btn-brand{
            background:var(--brand);
            border:0;
            color:#fff;
            height:48px;
            font-weight:600;
            letter-spacing:.2px;
            border-radius:12px;
            box-shadow:0 8px 16px rgba(138,199,216,.35);
        }
        .btn-brand:hover{ background:var(--brand-2); color:#fff; }

        /* İkincil linkler */
        .muted-link{ color:var(--brand-2); text-decoration:none; }
        .muted-link:hover{ color:var(--brand); text-decoration:underline; }

        /* AYIRICI ve Sosyal butonlar */
        .separator{ display:flex; align-items:center; gap:16px; margin:20px 0; }
        .separator .line{ height:1px; background:rgba(15,23,42,.08); flex:1 1 auto; }
        .separator .text{ color:#8b94a1; font-size:.92rem; white-space:nowrap; }

        .social-btn{
            background:#fff;
            border:1px solid rgba(15,23,42,.12);
            height:48px;
            border-radius:12px;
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
                <img src="{{ asset('images/admin1.png') }}" alt="Register Illustration">
            </div>
        </div>

        {{-- Sağ: Form --}}
        <div class="col-lg-6 form-pane">
            <div class="mx-auto" style="max-width: 460px;">
                <h1 class="welcome-title">Hesap Oluştur</h1>

                {{-- Hatalar --}}
                @if ($errors->any())
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="customer-register-form" method="POST" action="{{ route('customer.register.store') }}" novalidate>
                    @csrf
                    @if(request('next'))
                        <input type="hidden" name="next" value="{{ request('next') }}">
                    @endif

                    {{-- Ad Soyad --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="name" id="name" autocomplete="name"
                                   value="{{ old('name') }}"
                                   class="form-control @error('name') is-invalid @enderror"
                                   placeholder="Ad Soyad" required autofocus>
                        </div>
                        @error('name') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    {{-- E-posta --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-at"></i></span>
                            <input type="email" name="email" id="email" autocomplete="email"
                                   value="{{ old('email') }}"
                                   class="form-control @error('email') is-invalid @enderror"
                                   placeholder="E-posta" required>
                        </div>
                        @error('email') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    {{-- Telefon (opsiyonel) --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                            <input type="text" name="phone" id="phone"
                                   value="{{ old('phone') }}"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   placeholder="Telefon (opsiyonel)">
                        </div>
                        @error('phone') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    {{-- Şifre --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" id="password" autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Şifre" required>
                        </div>
                        @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>

                    {{-- Şifre tekrar --}}
                    <div class="mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password"
                                   class="form-control"
                                   placeholder="Şifre (tekrar)" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2 rounded-3">Kayıt Ol</button>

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
                        <small>Zaten hesabın var mı?
                            <a class="muted-link" href="{{ route('customer.login') }}">Giriş yap</a>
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
