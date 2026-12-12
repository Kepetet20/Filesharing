@extends('layouts.app')

@section('title', 'Bagikan file')
@section('heading', 'Bagikan file')
@section('breadcrumb', 'Bagikan')

@section('content')
    <section class="share-file-heading">
        <span class="file-type">{{ strtoupper(pathinfo($sharedFile->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
        <div>
            <h2>{{ $sharedFile->original_name }}</h2>
            <p>Kelola tautan untuk berbagi file ini dengan orang di luar workspace.</p>
        </div>
        <a class="action-button" href="{{ route('files.index', ['folder' => $sharedFile->folder_id]) }}">← Kembali ke file</a>
    </section>

    @if (session('createdShareUrl'))
        <section class="share-created-panel">
            <strong>Tautan siap dibagikan</strong>
            <p>Siapa pun yang memiliki tautan dapat mengunduh file sampai tanggal kedaluwarsa.</p>
            <input type="text" value="{{ session('createdShareUrl') }}" readonly onclick="this.select()" aria-label="Tautan berbagi">
            <small>Klik tautan, lalu tekan Ctrl+C untuk menyalin.</small>
        </section>
    @endif

    <section class="share-create-panel">
        <div>
            <h2>Buat tautan berbagi</h2>
            <p>Tautan tidak memerlukan akun. Atur masa berlaku untuk membatasi akses.</p>
        </div>
        <form method="POST" action="{{ route('files.share.store', $sharedFile) }}" class="share-create-form">
            @csrf
            <label for="expires_in_days">Berlaku selama</label>
            <select id="expires_in_days" name="expires_in_days" required>
                <option value="1">1 hari</option>
                <option value="7" selected>7 hari</option>
                <option value="30">30 hari</option>
            </select>
            <button class="button button-primary" type="submit">Buat tautan <span>↗</span></button>
        </form>
    </section>

    <section class="files-section share-links-section">
        <div class="section-heading">
            <div>
                <h2>Tautan aktif dan sebelumnya</h2>
                <p>Cabut tautan kapan saja untuk menghentikan akses.</p>
            </div>
        </div>

        <div class="file-table-wrap">
            <table class="file-table">
                <thead>
                    <tr>
                        <th>Tautan</th>
                        <th>Dibuat</th>
                        <th>Kedaluwarsa</th>
                        <th><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shareLinks as $shareLink)
                        <tr>
                            <td>
                                <a class="share-url" href="{{ route('shares.show', $shareLink->token) }}">
                                    {{ route('shares.show', $shareLink->token) }}
                                </a>
                            </td>
                            <td class="muted-cell">{{ $shareLink->created_at->format('d M Y H:i') }}</td>
                            <td class="muted-cell">
                                @if ($shareLink->isExpired())
                                    Kedaluwarsa
                                @else
                                    {{ $shareLink->expires_at->format('d M Y H:i') }}
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('files.share-links.destroy', [$sharedFile, $shareLink]) }}" onsubmit="return confirm('Cabut tautan berbagi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="action-button delete-action" type="submit">Cabut</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <strong>Belum ada tautan berbagi</strong>
                                    <p>Buat tautan untuk memberi akses unduh ke orang lain.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
