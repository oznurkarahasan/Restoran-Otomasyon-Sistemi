<!doctype html>
<html lang="tr">

<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Kasa Paneli')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Vendor CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    {{-- Ortak header stilleri --}}
    <link rel="stylesheet" href="{{ asset('css/app-header.css') }}">
    <link rel="stylesheet" href="{{ asset('css/public.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cashier.css') }}">

    {{-- CSRF Handler --}}
    <script src="{{ asset('js/csrf-handler.js') }}" defer></script>

    @stack('styles')
</head>

<body class="has-app-header" style="background:#fff;">
    @php
        $user = auth()->guard('cashier')->user();
        $role = $user->role ?? null;
        $isCashier = $role === 'cashier';
        $brandHref = $isCashier ? route('cashier.dashboard') : url('/');
        $brandText = $isCashier ? 'Kasa Paneli' : 'Panel';
    @endphp

    {{-- NAVBAR (sidebar kaldırıldı) --}}
    <nav class="app-navbar cashier-navbar">
        <div class="app-nav-inner container-fluid">
            <div class="app-brand-section">
                <a href="{{ $brandHref }}" class="app-brand">
                    <i class="bi bi-cash-coin"></i>
                    <span>{{ $brandText }}</span>
                </a>
            </div>

            <div class="app-actions">
                @auth('cashier')
                    <div class="connection-status me-3">
                        <span class="badge bg-success" id="connectionStatus">
                            <i class="bi bi-wifi"></i> Bağlı
                        </span>
                    </div>
                    <button type="button" class="btn btn-sm btn-ghost me-2" onclick="location.reload()">
                        <i class="bi bi-arrow-clockwise me-1"></i> Yenile
                    </button>

                    <div class="dropdown">
                        <a class="d-flex align-items-center text-decoration-none dropdown-toggle" href="#"
                            id="cashierUserMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar-chip me-2">
                                {{ mb_strtoupper(mb_substr($user->name ?? 'K', 0, 1)) }}
                            </span>
                            <span class="d-none d-sm-inline text-white-50">{{ $user->name }}</span>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="cashierUserMenu">
                            <li>
                                <a class="dropdown-item" href="{{ route('cashier.dashboard') }}">
                                    <i class="bi bi-grid me-2"></i> Masalar
                                </a>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <a href="{{ route('cashier.logout') }}" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i> Çıkış Yap
                                </a>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ url('/') }}" class="btn btn-sm btn-ghost">
                        <i class="bi bi-house me-1"></i> Ana Sayfa
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- İÇERİK: Tam genişlik, sidebar yok --}}
    <main class="container-fluid py-3">
        @yield('content')
    </main>

    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function checkConnection() {
            const statusElement = document.getElementById('connectionStatus');
            if (!statusElement) return;
            if (navigator.onLine) {
                statusElement.className = 'badge bg-success';
                statusElement.innerHTML = '<i class="bi bi-wifi"></i> Bağlı';
            } else {
                statusElement.className = 'badge bg-warning';
                statusElement.innerHTML = '<i class="bi bi-wifi-off"></i> Bağlantı Yok';
            }
        }
        document.addEventListener('DOMContentLoaded', function () {
            checkConnection();
            setInterval(checkConnection, 30000);
            window.addEventListener('online', checkConnection);
            window.addEventListener('offline', checkConnection);
        });
    </script>
@once
@php
    if (!function_exists('safeUtf')) {
        function safeUtf($s){
            if ($s === null) return '';
            return mb_check_encoding($s, 'UTF-8')
                ? $s
                : @iconv('Windows-1254','UTF-8//IGNORE', $s);
        }
    }
@endphp
@endonce
<script>
(function () {
  const INTERVAL_MS = 60000;

  function shouldRun() {
    return document.body.classList.contains('cashier-auto-refresh');
  }

  function reloadIfVisible() {
    if (document.visibilityState !== 'visible') return;
    const u = new URL(window.location.href);
    u.searchParams.set('r', Date.now().toString()); // cache-bust
    window.location.replace(u.toString());
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!shouldRun()) return;
    setInterval(reloadIfVisible, INTERVAL_MS);
    document.addEventListener('visibilitychange', reloadIfVisible);
    console.debug('[cashier-auto-refresh] armed (layout):', { interval: INTERVAL_MS });
  });
})();
</script>

    @stack('scripts')
</body>

</html>