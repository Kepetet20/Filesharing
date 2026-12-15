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
        <header class="mobile-header">
            <button
                class="mobile-menu-toggle"
                type="button"
                aria-label="Buka menu navigasi"
                aria-expanded="false"
                aria-controls="app-sidebar"
                data-mobile-menu-open
            >
                <span aria-hidden="true">☰</span>
            </button>
            <a class="brand" href="{{ route('files.index') }}">
                <span class="brand-mark">R</span>
                <span class="brand-copy">
                    <strong>File Sharing</strong>
                    <small>Divisi Operational Control</small>
                </span>
            </a>
            <div class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
        </header>

        <div class="sidebar-backdrop" data-mobile-menu-backdrop hidden></div>

        <aside class="sidebar" id="app-sidebar">
            <div class="sidebar-header">
                <a class="brand" href="{{ route('files.index') }}">
                    <span class="brand-mark">R</span>
                    <span class="brand-copy">
                        <strong>File Sharing</strong>
                        <small>Divisi Operational Control</small>
                    </span>
                </a>
                <button
                    class="sidebar-close-button"
                    type="button"
                    aria-label="Tutup menu navigasi"
                    data-mobile-menu-close
                >×</button>
            </div>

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

    <div class="flash success toast background-upload-toast" role="status" aria-live="polite" data-background-upload-toast hidden>
        <span class="toast-icon" aria-hidden="true">↑</span>
        <span data-background-upload-text>Unggahan berjalan di latar belakang.</span>
        <button class="toast-close" type="button" aria-label="Tutup notifikasi" data-background-upload-close>×</button>
    </div>

    <script>
        (() => {
            if (!('serviceWorker' in navigator)) {
                return;
            }

            navigator.serviceWorker.register('/sw.js').catch(() => {});

            const toast = document.querySelector('[data-background-upload-toast]');
            const text = document.querySelector('[data-background-upload-text]');
            const close = document.querySelector('[data-background-upload-close]');
            let hideTimer = null;

            if (!toast || !text || !close) {
                return;
            }

            const show = (message, state = 'success') => {
                window.clearTimeout(hideTimer);
                text.textContent = message;
                toast.classList.toggle('error', state === 'error');
                toast.hidden = false;
            };

            close.addEventListener('click', () => {
                toast.hidden = true;
            });

            navigator.serviceWorker.addEventListener('message', (event) => {
                const message = event.data;

                if (message?.type === 'UPLOAD_STARTED') {
                    show('Mengunggah berkas di latar belakang...');
                } else if (message?.type === 'UPLOAD_DONE') {
                    show('Berkas berhasil disimpan.');
                } else if (message?.type === 'UPLOAD_RETRYING') {
                    show(`Koneksi upload belum stabil. Mencoba lagi (${message.attempt})...`);
                    console.warn('Upload retry:', message.errorName || 'server-response');
                } else if (message?.type === 'UPLOAD_ERROR') {
                    show(message.errorMessage || 'Unggahan gagal.', 'error');
                } else if (message?.type === 'UPLOAD_FINISHED') {
                    if (message.errorCount > 0) {
                        show(`${message.errorCount} berkas gagal diunggah.`, 'error');
                    } else if (message.doneCount > 0) {
                        show(`${message.doneCount} berkas selesai diunggah.`);
                    } else {
                        show('Unggahan dibatalkan.');
                    }

                    hideTimer = window.setTimeout(() => {
                        toast.hidden = true;
                    }, 5000);
                }
            });
        })();

        document.querySelectorAll('[data-toast]').forEach((toast) => {
            const closeToast = () => {
                toast.classList.add('toast-leaving');
                window.setTimeout(() => toast.remove(), 180);
            };

            toast.querySelector('[data-toast-close]')?.addEventListener('click', closeToast);
            window.setTimeout(closeToast, toast.classList.contains('error') ? 8000 : 5000);
        });

        (() => {
            const sidebar = document.getElementById('app-sidebar');
            const openBtn = document.querySelector('[data-mobile-menu-open]');
            const closeBtn = document.querySelector('[data-mobile-menu-close]');
            const backdrop = document.querySelector('[data-mobile-menu-backdrop]');

            if (!sidebar || !openBtn || !closeBtn || !backdrop) {
                return;
            }

            const setMenuOpen = (isOpen) => {
                sidebar.classList.toggle('is-open', isOpen);
                backdrop.hidden = !isOpen;
                openBtn.setAttribute('aria-expanded', String(isOpen));
                document.body.style.overflow = isOpen ? 'hidden' : '';
            };

            openBtn.addEventListener('click', () => setMenuOpen(true));
            closeBtn.addEventListener('click', () => setMenuOpen(false));
            backdrop.addEventListener('click', () => setMenuOpen(false));

            sidebar.querySelectorAll('.nav-link').forEach((link) => {
                link.addEventListener('click', () => setMenuOpen(false));
            });

            window.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                    setMenuOpen(false);
                }
            });
        })();
    </script>
</body>
</html>
