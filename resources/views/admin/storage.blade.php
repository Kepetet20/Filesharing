@extends('layouts.app')

@section('title', 'Penyimpanan')
@section('heading', 'Penyimpanan')
@section('breadcrumb', 'Penyimpanan')

@section('content')
    <section class="welcome-row">
        <div>
            <p class="welcome-title">Ringkasan penyimpanan</p>
            <p class="welcome-subtitle">Pantau ruang file workspace dan kapasitas disk server.</p>
        </div>
        <span class="updated-pill"><span></span> Khusus administrator</span>
    </section>

    <section class="stats-grid storage-stats">
        <div class="stat-card">
            <div class="stat-icon files-icon">▤</div>
            <div>
                <span class="stat-label">File workspace</span>
                <strong>{{ \Illuminate\Support\Number::fileSize($workspaceBytes, 1) }}</strong>
            </div>
            <span class="stat-caption">{{ number_format($fileCount) }} file</span>
        </div>
        <div class="stat-card">
            <div class="stat-icon team-icon">◫</div>
            <div>
                <span class="stat-label">Ruang kosong di disk</span>
                <strong>{{ \Illuminate\Support\Number::fileSize($diskFreeBytes, 1) }}</strong>
            </div>
            <span class="stat-caption">server</span>
        </div>
        <div class="stat-card">
            <div class="stat-icon upload-icon">▥</div>
            <div>
                <span class="stat-label">Kapasitas disk server</span>
                <strong>{{ \Illuminate\Support\Number::fileSize($diskTotalBytes, 1) }}</strong>
            </div>
            <span class="stat-caption">total</span>
        </div>
    </section>

    <section class="storage-meter-panel" aria-label="Penggunaan disk server">
        <div class="storage-meter-heading">
            <div>
                <strong>Penggunaan disk server</strong>
                <p>Menampilkan pemakaian seluruh disk, bukan hanya file workspace.</p>
            </div>
            <span>{{ $diskUsagePercent }}%</span>
        </div>
        <div class="storage-progress" role="progressbar" aria-label="Penggunaan disk server" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $diskUsagePercent }}">
            <span style="width: {{ $diskUsagePercent }}%"></span>
        </div>
    </section>

    <section class="storage-panel">
        <div class="section-heading">
            <div>
                <h2>Pemakaian per anggota</h2>
                <p>Akumulasi ukuran file yang diunggah setiap anggota.</p>
            </div>
        </div>
        <div class="file-table-wrap">
            <table class="file-table">
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Jumlah file</th>
                        <th>Total penyimpanan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr>
                            <td>
                                <div class="member-cell">
                                    <span class="member-avatar">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                                    <div class="storage-member-name">
                                        <strong>{{ $member->name }}</strong>
                                        <small>{{ $member->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="muted-cell">{{ number_format($member->shared_files_count) }}</td>
                            <td class="muted-cell">{{ \Illuminate\Support\Number::fileSize((int) $member->storage_bytes, 1) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="storage-panel">
        <div class="section-heading">
            <div>
                <h2>File terbesar</h2>
                <p>10 file terbesar di workspace.</p>
            </div>
        </div>
        <div class="file-table-wrap">
            <table class="file-table">
                <thead>
                    <tr>
                        <th>Nama berkas</th>
                        <th>Diunggah oleh</th>
                        <th>Ukuran</th>
                        <th>Tanggal</th>
                        <th><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($largestFiles as $file)
                        <tr>
                            <td>
                                <div class="file-name-cell">
                                    <span class="file-type">{{ strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                                    <span class="file-name-text" title="{{ $file->original_name }}">{{ $file->original_name }}</span>
                                </div>
                            </td>
                            <td class="muted-cell">{{ $file->user->name }}</td>
                            <td class="muted-cell">{{ \Illuminate\Support\Number::fileSize($file->size, 1) }}</td>
                            <td class="muted-cell">{{ $file->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="file-actions">
                                    @if ($file->isPreviewable())
                                        <a class="action-button preview-action" href="{{ route('files.preview', $file) }}">Lihat</a>
                                    @endif
                                    <a class="action-button download-action" href="{{ route('files.download', $file) }}">Unduh <span>↓</span></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-icon">▤</div>
                                    <strong>Belum ada file</strong>
                                    <p>File yang diunggah akan muncul di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
