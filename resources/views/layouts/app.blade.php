<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'File Sharing') · Divisi Operational Control</title>
    <link
        rel="stylesheet"
        href="{{ asset('css/app.css').'?v='.md5_file(public_path('css/app.css')) }}"
    >
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('files.index') }}">
                <span class="brand-mark">R</span>
                <span class="brand-copy">
                    <strong>File Sharing</strong>
                    <small>Divisi Operational Control</small>
                </span>
            </a>

            <div class="workspace-label">WORKSPACE</div>
            <a @class(['nav-link', 'active' => request()->routeIs('files.*')]) href="{{ route('files.index') }}">
                <span class="nav-icon">▤</span>
                Semua file
                <span class="nav-count">{{ $fileCount ?? 0 }}</span>
            </a>
            @if (auth()->user()->is_admin)
                <a @class(['nav-link', 'active' => request()->routeIs('admin.users.*')]) href="{{ route('admin.users.index') }}">
                    <span class="nav-icon">♙</span>
                    Kelola anggota
                </a>
                <a @class(['nav-link', 'active' => request()->routeIs('admin.storage.*')]) href="{{ route('admin.storage.index') }}">
                    <span class="nav-icon">▥</span>
                    Penyimpanan
                </a>
            @endif

            <div class="sidebar-note">
                <div class="note-icon">↗</div>
                <strong>Ruang kerja bersama</strong>
                <p>File yang diunggah bisa ditemukan oleh semua anggota divisi.</p>
            </div>

            <div class="sidebar-footer">
                <div class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="user-meta">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->is_admin ? 'Administrator' : 'Anggota divisi' }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button" type="submit" aria-label="Keluar" title="Keluar">↪</button>
                </form>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <span class="breadcrumb">Workspace <span>/</span> @yield('breadcrumb', 'Berkas')</span>
                    <h1>@yield('heading', 'Semua file')</h1>
                </div>
                <div class="topbar-badge"><span></span> Ruang privat divisi</div>
            </header>

            @if (session('status'))
                <div class="flash success toast" role="status" aria-live="polite" data-toast>
                    <span class="toast-icon" aria-hidden="true">✓</span>
                    <span>{{ session('status') }}</span>
                    <button class="toast-close" type="button" aria-label="Tutup notifikasi" data-toast-close>×</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="flash error toast" role="alert" data-toast>
                    <span class="toast-icon" aria-hidden="true">!</span>
                    <div>
                        <strong>Ada yang perlu diperiksa:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button class="toast-close" type="button" aria-label="Tutup notifikasi" data-toast-close>×</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-toast]').forEach((toast) => {
            const closeToast = () => {
                toast.classList.add('toast-leaving');
                window.setTimeout(() => toast.remove(), 180);
            };

            toast.querySelector('[data-toast-close]')?.addEventListener('click', closeToast);
            window.setTimeout(closeToast, toast.classList.contains('error') ? 8000 : 5000);
        });
    </script>
</body>
</html>
