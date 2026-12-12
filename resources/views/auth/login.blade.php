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
            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@perusahaan.co.id" required autofocus autocomplete="username">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">

            @if ($errors->any())
                <p class="login-error">{{ $errors->first() }}</p>
            @endif

            <label class="remember-option">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="button button-primary login-submit">Masuk <span>→</span></button>
        </form>
        <p class="login-footnote">Akun dikelola oleh administrator divisi.</p>
    </main>
</body>
</html>
