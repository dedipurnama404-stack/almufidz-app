<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Order')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $pelanggan = Auth::guard('pelanggan')->user();
    $inisialPelanggan = collect(explode(' ', trim((string) ($pelanggan?->nama ?? 'P'))))
        ->filter()
        ->take(2)
        ->map(fn (string $kata): string => strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
@endphp

<div class="admin-mobile-bar">
    <div style="display:flex;align-items:center;gap:10px">
        <button type="button" id="btn-burger-mobile" class="burger-btn" aria-label="Buka menu navigasi">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <span class="font-display" style="font-size:18px;font-weight:700;color:#111827">Almufidz Sablon</span>
    </div>
    <div style="display:flex;align-items:center;gap:10px;font-size:13px">
        <span class="muted">{{ $pelanggan?->nama }}</span>
        <form method="POST" action="{{ route('pelanggan.logout') }}" style="margin:0">
            @csrf
            <button type="submit" style="border:0;background:transparent;padding:0;color:#0F766E;font-weight:600;cursor:pointer">Keluar</button>
        </form>
    </div>
</div>

<div id="admin-drawer-backdrop" class="admin-drawer-backdrop" hidden></div>

<div id="admin-shell" class="admin-shell">
    <script>
        if (window.innerWidth > 768 && localStorage.getItem('almufidz_pelanggan_sidebar_mini') === '1') {
            document.getElementById('admin-shell').classList.add('is-mini');
        }
    </script>

    <aside id="admin-sidebar" class="admin-sidebar" aria-label="Navigasi Pelanggan">
        <div class="admin-sidebar-head">
            <div class="sidebar-brand-text">
                <div class="font-display" style="font-size:19px;font-weight:700;color:#111827;white-space:nowrap">Almufidz Sablon</div>
                <div class="muted" style="font-size:12px;margin-top:2px">Area pelanggan</div>
            </div>
            <button
                type="button"
                id="btn-toggle-sidebar"
                class="burger-btn"
                title="Minimize / tampilkan menu samping"
                aria-label="Minimize atau tampilkan menu samping"
            >
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
        </div>

        <nav class="admin-sidebar-nav">
            <a
                class="admin-nav-link {{ request()->routeIs('pelanggan.katalog', 'pelanggan.pesanan.*') ? 'on' : '' }}"
                href="{{ route('pelanggan.katalog') }}"
                title="Order"
            >
                <svg class="nav-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                </svg>
                <span class="sidebar-label">Order</span>
            </a>

            <a
                class="admin-nav-link {{ request()->routeIs('pelanggan.pesanan.index') ? 'on' : '' }}"
                href="{{ route('pelanggan.pesanan.index') }}"
                title="Pesanan saya"
            >
                <svg class="nav-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"></path>
                    <rect x="9" y="3" width="6" height="4" rx="1"></rect>
                    <line x1="9" y1="12" x2="15" y2="12"></line>
                    <line x1="9" y1="16" x2="13" y2="16"></line>
                </svg>
                <span class="sidebar-label">Pesanan saya</span>
            </a>

            <a
                class="admin-nav-link {{ request()->routeIs('pelanggan.akun.*') ? 'on' : '' }}"
                href="{{ route('pelanggan.akun.edit') }}"
                title="Edit Akun"
            >
                <svg class="nav-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span class="sidebar-label">Edit Akun</span>
            </a>
        </nav>

        <div class="admin-account-float" title="{{ $pelanggan?->nama }} ({{ $pelanggan?->id_pelanggan }})">
            <div class="admin-avatar">{{ $inisialPelanggan ?: 'P' }}</div>
            <div class="admin-account-info">
                <div style="font-size:13.5px;font-weight:600;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    {{ $pelanggan?->nama }}
                </div>
                <div class="muted" style="font-size:11.5px">{{ $pelanggan?->no_hp }}</div>
                <form method="POST" action="{{ route('pelanggan.logout') }}" style="margin:4px 0 0">
                    @csrf
                    <button type="submit" class="admin-logout-link">Keluar</button>
                </form>
            </div>
            <form method="POST" action="{{ route('pelanggan.logout') }}" class="admin-logout-mini" style="margin:0">
                @csrf
                <button type="submit" class="burger-btn" title="Keluar ({{ $pelanggan?->nama }})" aria-label="Keluar">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </button>
            </form>
        </div>
    </aside>

    <main class="admin-main">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                @if ($errors->count() === 1)
                    {{ $errors->first() }}
                @else
                    <ul style="margin:0;padding-left:18px">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
(function () {
    const shell = document.getElementById('admin-shell');
    const btnToggle = document.getElementById('btn-toggle-sidebar');
    const btnMobile = document.getElementById('btn-burger-mobile');
    const backdrop = document.getElementById('admin-drawer-backdrop');

    function tutupDrawerMobile() {
        shell.classList.remove('drawer-open');
        backdrop.hidden = true;
    }

    if (btnToggle) {
        btnToggle.addEventListener('click', () => {
            if (window.innerWidth <= 768) {
                tutupDrawerMobile();
                return;
            }
            const mini = shell.classList.toggle('is-mini');
            localStorage.setItem('almufidz_pelanggan_sidebar_mini', mini ? '1' : '0');
        });
    }

    if (btnMobile) {
        btnMobile.addEventListener('click', () => {
            shell.classList.remove('is-mini');
            const opened = shell.classList.toggle('drawer-open');
            backdrop.hidden = !opened;
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', tutupDrawerMobile);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && shell.classList.contains('drawer-open')) {
            tutupDrawerMobile();
        }
    });
})();
</script>
@stack('scripts')
</body>
</html>
