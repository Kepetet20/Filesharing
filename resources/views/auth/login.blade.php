<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>File Sharing · Divisi Operational Control</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-brand">
            <h1>File Sharing</h1>
            <img class="login-logo" src="{{ asset('images/logo_sampoerna.png') }}" alt="Sampoerna Kayoe">
            <p class="login-department">OPERATIONAL CONTROL</p>
        </div>
        <p class="login-description">Masuk untuk mengakses berkas divisi.</p>

        <form method="POST" action="{{ route('login.store') }}" class="login-form">
            @csrf
            <label for="email">Email</label>
            <input id="email" class="login-input" name="email" type="email" value="{{ old('email') }}" placeholder="nama@perusahaan.co.id" required autofocus autocomplete="username">

            <label for="password">Password</label>
            <div class="login-password-group">
                <input id="password" class="login-input login-input--password" name="password" type="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                <button type="button" class="password-toggle" id="togglePassword" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
                    <svg id="eyeOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <svg id="eyeClosed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display: none;">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                        <line x1="1" y1="1" x2="23" y2="23"></line>
                    </svg>
                </button>
            </div>

            @if ($errors->any())
                <p class="login-error">{{ $errors->first() }}</p>
            @endif

            <label class="remember-option">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="button button-primary login-submit">Masuk <span>→</span></button>
        </form>
        <p class="login-footnote">Akun dikelola oleh Gabriel Nih.</p>
    </main>

    <script>
        (function () {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.getElementById('togglePassword');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');

            if (!passwordInput || !toggleButton || !eyeOpen || !eyeClosed) return;

            toggleButton.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeOpen.style.display = isHidden ? 'none' : 'block';
                eyeClosed.style.display = isHidden ? 'block' : 'none';
                toggleButton.setAttribute('aria-pressed', String(isHidden));
            });
        })();
    </script>
</body>
</html>