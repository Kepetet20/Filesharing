<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>File dibagikan · File Sharing</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="public-share-page">
    <main class="public-share-card">
        <div class="public-share-brand">
            <span class="brand-mark">F</span>
            <span>File Sharing <small>Operational Control</small></span>
        </div>
        <span class="share-status"><span></span> File dibagikan dengan Anda</span>
        <h1>{{ $shareLink->sharedFile->original_name }}</h1>
        <p class="public-share-description">
            Dibagikan oleh {{ $shareLink->sharedFile->user->name }} ·
            {{ $shareLink->sharedFile->size >= 1048576
                ? number_format($shareLink->sharedFile->size / 1048576, 1).' MB'
                : number_format($shareLink->sharedFile->size / 1024, 0).' KB' }}
        </p>
        <a class="button button-primary public-download-button" href="{{ route('shares.download', $shareLink->token) }}">
            Unduh file <span>↓</span>
        </a>
        <p class="public-share-expiry">Tautan ini berlaku sampai {{ $shareLink->expires_at->format('d M Y H:i') }}.</p>
    </main>
</body>
</html>
