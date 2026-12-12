@extends('layouts.app')

@section('title', 'Pratinjau berkas')
@section('heading', $sharedFile->original_name)
@section('breadcrumb', 'Pratinjau')

@section('content')
    <section class="preview-toolbar">
        <div class="preview-file-meta">
            <span class="file-type">{{ strtoupper(pathinfo($sharedFile->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
            <div>
                <strong>{{ $sharedFile->original_name }}</strong>
                <span>Diunggah oleh {{ $sharedFile->user->name }} · {{ $sharedFile->created_at->format('d M Y') }}</span>
            </div>
        </div>
        <div class="preview-actions">
            <a
                class="action-button"
                href="{{ route('files.index', $backFolderId ? ['folder' => $backFolderId] : []) }}"
            >← Kembali</a>
            <a class="button button-primary" href="{{ route('files.download', $sharedFile) }}">Unduh <span>↓</span></a>
        </div>
    </section>

    <section class="preview-canvas">
        @if ($sharedFile->isSpreadsheet())
            <div class="xlsx-viewer">
                <header class="xlsx-toolbar">
                    <span class="xlsx-menu-icon">▦</span>
                    <strong>{{ $sharedFile->original_name }}</strong>
                    <span class="xlsx-toolbar-spacer"></span>
                    <span class="xlsx-toolbar-label">{{ $spreadsheetPreview['name'] }}</span>
                    <span class="xlsx-toolbar-separator"></span>
                    <span class="xlsx-toolbar-label">100%</span>
                </header>

                <div class="xlsx-viewer-body">
                    <div class="xlsx-sheet-frame">
                        @if (count($spreadsheetPreview['rows']) === 0)
                            <p class="spreadsheet-empty">Lembar ini belum berisi data.</p>
                        @else
                            <div class="xlsx-grid-scroll">
                                <table class="xlsx-grid">
                                    <thead>
                                        <tr>
                                            <th class="xlsx-corner"></th>
                                            @foreach ($spreadsheetPreview['columns'] as $column)
                                                <th>{{ $column }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($spreadsheetPreview['rows'] as $rowIndex => $row)
                                            <tr>
                                                <th class="xlsx-row-number">{{ $rowIndex + 1 }}</th>
                                                @foreach ($row as $cell)
                                                    <td>{{ $cell }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <nav class="xlsx-sheet-tabs" aria-label="Lembar kerja">
                    @foreach ($sheetNames as $index => $sheetName)
                        <a
                            @class(['xlsx-sheet-tab', 'active' => $index === $activeSheetIndex])
                            href="{{ route('files.preview', ['sharedFile' => $sharedFile, 'sheet' => $index] + ($backFolderId ? ['folder' => $backFolderId] : [])) }}"
                        >
                            {{ $sheetName }}
                        </a>
                    @endforeach
                </nav>

                <footer class="xlsx-statusbar">
                    <span>▦ {{ $spreadsheetPreview['name'] }}</span>
                    <span>{{ count($spreadsheetPreview['rows']) }}{{ $spreadsheetPreview['truncatedRows'] ? '+' : '' }} baris · {{ count($sheetNames) }} lembar · hingga 40 kolom</span>
                </footer>
            </div>
        @elseif (str_starts_with($sharedFile->mime_type, 'image/'))
            <img class="preview-image" src="{{ route('files.preview-content', $sharedFile) }}" alt="{{ $sharedFile->original_name }}">
        @else
            <iframe
                class="preview-frame"
                src="{{ route('files.preview-content', ['sharedFile' => $sharedFile, 'v' => $previewVersion]) }}"
                title="Pratinjau {{ $sharedFile->original_name }}"
            ></iframe>
        @endif
    </section>
@endsection
