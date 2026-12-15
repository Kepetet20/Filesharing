@extends('layouts.app')

@section('title', $currentFolder?->name ?? 'Semua file')
@section('heading', $currentFolder?->name ?? 'Semua file')
@section('breadcrumb', $currentFolder?->name ?? 'Berkas')

@section('content')
    <section class="welcome-row">
        <div>
            <p class="welcome-title">{{ $currentFolder ? 'Berkas dalam folder' : 'Semua berkas, satu ruang.' }}</p>
            <p class="welcome-subtitle">Temukan dokumen yang dibagikan oleh tim divisi.</p>
        </div>
        <span class="updated-pill"><span></span> Sinkron untuk seluruh tim</span>
    </section>

    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon files-icon">▤</div>
            <div><span class="stat-label">Total berkas</span><strong>{{ number_format($fileCount) }}</strong></div>
            <span class="stat-caption">di workspace</span>
        </div>
        <div class="stat-card">
            <div class="stat-icon team-icon">◎</div>
            <div><span class="stat-label">Ruang akses</span><strong>Divisi</strong></div>
            <span class="stat-caption">anggota terdaftar</span>
        </div>
        <div class="stat-card upload-stat">
            <div class="stat-icon upload-icon">↑</div>
            <div><span class="stat-label">Berbagi file</span><strong>Praktis & aman</strong></div>
            <span class="stat-caption">maks. 20 MB / berkas</span>
        </div>
    </section>

    @if ($currentFolder)
    <section class="upload-panel">
        <div class="upload-intro">
            <div class="upload-symbol">↑</div>
            <div>
                <h2>Tambahkan berkas ke workspace</h2>
                <p>Bagikan dokumen dengan seluruh anggota divisi.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('files.store') }}" enctype="multipart/form-data" class="upload-form">
            @csrf
            @if ($currentFolder)
                <input type="hidden" name="folder_id" value="{{ $currentFolder->id }}">
            @endif
            <label class="file-dropzone" for="files" data-file-dropzone>
                <input id="files" name="files[]" type="file" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.zip">
                <span class="dropzone-symbol" aria-hidden="true">↑</span>
                <span class="dropzone-copy">
                    <strong>Seret berkas atau folder ke sini</strong>
                    <small>atau pilih berkas/folder dari perangkat</small>
                </span>
            </label>
            <input id="folder-files" class="folder-files-input" type="file" webkitdirectory directory multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.zip">

            <div id="upload-queue-wrapper" style="display: none; margin-top: 12px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 10px 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-size: 0.85rem; color: #475569;">
                    <strong id="upload-queue-summary">Antrean berkas</strong>
                    <button
                        type="button"
                        id="clear-queue-button"
                        style="background: none; border: none; color: #dc2626; font-size: 0.8rem; font-weight: 600; cursor: pointer; padding: 2px 6px;"
                    >
                        Hapus semua pilihan
                    </button>
                </div>
                <ul id="upload-queue-list" style="list-style: none; margin: 0; padding: 0; max-height: 210px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px;"></ul>
            </div>

            <div
                class="upload-progress"
                id="upload-progress"
                role="progressbar"
                aria-label="Progres unggah"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="0"
                hidden
            >
                <span id="upload-progress-bar"></span>
            </div>
            <div class="upload-form-footer">
                <div>
                    <span class="file-selection" id="file-selection" aria-live="polite">Tanpa batas jumlah berkas · dikirim bertahap · 20 MB per berkas.</span>
                    <span class="file-hint">Subfolder dipertahankan. ZIP diunggah sebagai arsip, tidak diekstrak.</span>
                </div>
                <div class="upload-form-actions">
                    <button
                        class="button button-secondary"
                        id="cancel-all-button"
                        type="button"
                        style="display: none; border-color: #dc2626; color: #dc2626;"
                    >
                        ✕ Batalkan semua
                    </button>
                    <label class="button button-secondary folder-picker" id="folder-picker-label" for="folder-files">
                        <span aria-hidden="true">▰</span> Pilih folder
                    </label>
                    <button class="button button-primary" id="submit-upload-button" type="submit">Unggah berkas <span>↑</span></button>
                </div>
            </div>
        </form>
    </section>
    @endif

    <section class="folder-toolbar">
        <div>
            <strong>Folder</strong>
            <span>Kelompokkan berkas agar lebih mudah ditemukan.</span>
            @if ($currentFolder && $folders->isNotEmpty() && !$search)
                <nav class="folder-navigation" aria-label="Navigasi folder" style="margin-top: 10px;">
                    <a
                        class="folder-back-button"
                        href="{{ $currentFolder->parent_id ? route('files.index', ['folder' => $currentFolder->parent_id]) : route('files.index') }}"
                        aria-label="Kembali ke folder sebelumnya"
                    >
                        <span aria-hidden="true">←</span> Kembali
                    </a>
                    <div class="folder-breadcrumbs" aria-label="Lokasi folder">
                        <a href="{{ route('files.index') }}">Semua file</a>
                        @foreach ($folderPath as $folderItem)
                            <span>›</span>
                            @if ($folderItem->id === $currentFolder->id)
                                <strong>{{ $folderItem->name }}</strong>
                            @else
                                <a href="{{ route('files.index', ['folder' => $folderItem->id]) }}">{{ $folderItem->name }}</a>
                            @endif
                        @endforeach
                    </div>
                </nav>
            @endif
        </div>
        <form method="POST" action="{{ route('folders.store') }}" class="folder-create-form">
            @csrf
            @if ($currentFolder)
                <input type="hidden" name="parent_id" value="{{ $currentFolder->id }}">
            @endif
            <input name="name" type="text" maxlength="120" placeholder="Nama folder baru" aria-label="Nama folder baru" required>
            <button class="button button-secondary" type="submit">＋ Buat folder</button>
        </form>
    </section>

    @if ($folders->isNotEmpty())
        <section class="folder-grid" aria-label="Folder">
            @foreach ($folders as $folder)
                <article class="folder-card">
                    <a href="{{ route('files.index', ['folder' => $folder->id]) }}" class="folder-open">
                        <span class="folder-icon">▰</span>
                        <span class="folder-card-copy">
                            <strong>{{ $folder->name }}</strong>
                            <small>{{ $folder->children_count }} folder · {{ $folder->files_count }} file</small>
                        </span>
                    </a>
                    @if ($folder->user_id === auth()->id() || auth()->user()->is_admin)
                        <div class="folder-actions">
                            <button
                                class="folder-menu-toggle"
                                type="button"
                                aria-label="Aksi folder {{ $folder->name }}"
                                aria-expanded="false"
                                aria-controls="folder-menu-{{ $folder->id }}"
                                data-folder-menu-toggle
                            >⋯</button>
                            <div class="folder-action-menu" id="folder-menu-{{ $folder->id }}" hidden>
                                <button class="folder-menu-rename" type="button" data-folder-rename-trigger>Ubah nama folder</button>
                                <button class="folder-menu-delete" type="button" data-folder-delete-trigger>Hapus folder</button>
                            </div>
                        </div>
                        <dialog class="folder-delete-dialog" aria-labelledby="folder-rename-title-{{ $folder->id }}" data-folder-rename-dialog>
                            <form method="POST" action="{{ route('folders.update', $folder) }}" class="folder-delete-form">
                                @csrf
                                @method('PUT')
                                <div class="folder-delete-icon" aria-hidden="true">✎</div>
                                <h2 id="folder-rename-title-{{ $folder->id }}">Ubah nama folder</h2>
                                <label for="folder-name-{{ $folder->id }}">Nama folder</label>
                                <input
                                    id="folder-name-{{ $folder->id }}"
                                    class="folder-confirmation-input"
                                    type="text"
                                    name="name"
                                    value="{{ $folder->name }}"
                                    maxlength="120"
                                    autocomplete="off"
                                    required
                                    data-folder-rename-input
                                >
                                <div class="folder-delete-actions">
                                    <button class="button button-secondary" type="button" data-folder-dialog-close>Batal</button>
                                    <button class="button button-primary" type="submit">Simpan nama</button>
                                </div>
                            </form>
                        </dialog>
                        <dialog class="folder-delete-dialog" aria-labelledby="folder-delete-title-{{ $folder->id }}" data-folder-delete-dialog>
                            <form method="POST" action="{{ route('folders.destroy', $folder) }}" class="folder-delete-form">
                                @csrf
                                @method('DELETE')
                                <div class="folder-delete-icon" aria-hidden="true">!</div>
                                <h2 id="folder-delete-title-{{ $folder->id }}">Hapus folder?</h2>
                                <p>
                                    Folder <strong>{{ $folder->name }}</strong> memiliki
                                    {{ $folder->children_count }} subfolder dan {{ $folder->files_count }} file langsung.
                                    Semua isi di dalam subfolder juga akan terhapus permanen.
                                </p>
                                @if ($folder->children_count > 0 || $folder->files_count > 0)
                                    <label for="folder-confirmation-{{ $folder->id }}">
                                        Ketik <strong>{{ $folder->name }}</strong> untuk mengonfirmasi
                                    </label>
                                    <input
                                        id="folder-confirmation-{{ $folder->id }}"
                                        class="folder-confirmation-input"
                                        type="text"
                                        name="confirmation"
                                        value="{{ old('confirmation') }}"
                                        autocomplete="off"
                                        required
                                        data-folder-confirmation="{{ $folder->name }}"
                                    >
                                @endif
                                <div class="folder-delete-actions">
                                    <button class="button button-secondary" type="button" data-folder-dialog-close>Batal</button>
                                    <button
                                        class="button folder-delete-confirm"
                                        type="submit"
                                        @if ($folder->children_count > 0 || $folder->files_count > 0) disabled @endif
                                    >Hapus permanen</button>
                                </div>
                            </form>
                        </dialog>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    <section class="files-section">
        <div class="section-heading">
            <div>
                <h2>{{ $currentFolder && !$search ? 'Berkas dalam folder' : 'Search dokumen' }}</h2>
                <p>{{ $search ? 'Menampilkan hasil pencarian dari seluruh workspace.' : ($currentFolder ? 'File yang tersedia di dalam folder ini.' : 'Ketik nama dokumen, folder, atau pengunggah untuk mencari di seluruh workspace.') }}</p>
                @if ($currentFolder && ($folders->isEmpty() || $search))
                    <nav class="folder-navigation" aria-label="Navigasi folder" style="margin-top: 10px;">
                        <a
                            class="folder-back-button"
                            href="{{ $currentFolder->parent_id ? route('files.index', ['folder' => $currentFolder->parent_id]) : route('files.index') }}"
                            aria-label="Kembali ke folder sebelumnya"
                        >
                            <span aria-hidden="true">←</span> Kembali
                        </a>
                        <div class="folder-breadcrumbs" aria-label="Lokasi folder">
                            <a href="{{ route('files.index') }}">Semua file</a>
                            @foreach ($folderPath as $folderItem)
                                <span>›</span>
                                @if ($folderItem->id === $currentFolder->id)
                                    <strong>{{ $folderItem->name }}</strong>
                                @else
                                    <a href="{{ route('files.index', ['folder' => $folderItem->id]) }}">{{ $folderItem->name }}</a>
                                @endif
                            @endforeach
                        </div>
                    </nav>
                @endif
            </div>
            <form method="GET" action="{{ route('files.index') }}" class="search-form" id="live-search-form">
                <span aria-hidden="true">⌕</span>
                <input
                    type="search"
                    name="search"
                    id="live-search-input"
                    value="{{ $search }}"
                    placeholder="Cari nama file, folder, atau anggota..."
                    aria-label="Cari file"
                    autocomplete="off"
                >
                @if ($currentFolder)
                    <input type="hidden" name="folder" value="{{ $currentFolder->id }}">
                @endif
                @if ($search)
                    <a class="clear-search" href="{{ route('files.index', ['folder' => $currentFolder?->id]) }}" aria-label="Hapus pencarian">×</a>
                @endif
            </form>
        </div>

        <div id="live-search-results">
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
                            @forelse ($files as $file)
                                <tr>
                                    <td>
                                        <div class="file-name-cell">
                                            <span class="file-type">{{ strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                                            <div style="min-width: 0;">
                                                <span class="file-name-text" title="{{ $file->original_name }}">{{ $file->original_name }}</span>
                                                @if ($search)
                                                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                                        Lokasi:
                                                        @if ($file->folder)
                                                            <a href="{{ route('files.index', ['folder' => $file->folder->id]) }}" style="color: #0284c7; text-decoration: none; font-weight: 500;">
                                                                ▰ {{ $file->folder->name }}
                                                            </a>
                                                        @else
                                                            <span>Semua file (Utama)</span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="member-cell">
                                            <span class="member-avatar">{{ mb_strtoupper(mb_substr($file->user->name, 0, 1)) }}</span>
                                            {{ $file->user->name }}
                                        </div>
                                    </td>
                                    <td class="muted-cell">
                                        {{ $file->size >= 1048576 ? number_format($file->size / 1048576, 1).' MB' : number_format($file->size / 1024, 0).' KB' }}
                                    </td>
                                    <td class="muted-cell">{{ $file->created_at->format('d M Y') }}</td>
                                    <td>
                                        <div class="file-actions">
                                            @if ($file->isPreviewable())
                                                <a
                                                    class="action-button preview-action"
                                                    href="{{ route('files.preview', ['sharedFile' => $file] + ($currentFolder ? ['folder' => $currentFolder->id] : [])) }}"
                                                >Lihat</a>
                                            @endif
                                            <a class="action-button download-action" href="{{ route('files.download', $file) }}">Unduh <span>↓</span></a>
                                            @if ($file->user_id === auth()->id() || auth()->user()->is_admin)
                                                <a class="action-button" href="{{ route('files.share', $file) }}">Bagikan</a>
                                            @endif
                                            @if ($file->user_id === auth()->id() || auth()->user()->is_admin)
                                                <form method="POST" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm('Hapus berkas ini dari workspace?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="action-button delete-action" type="submit" aria-label="Hapus {{ $file->original_name }}">Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <div class="empty-icon">▤</div>
                                            <strong>{{ $search ? 'Dokumen tidak ditemukan' : 'Belum ada berkas' }}</strong>
                                            <p>{{ $search ? 'Coba kata kunci lain.' : 'Unggah berkas pertama untuk mulai berbagi dengan tim.' }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($files->hasPages())
                    <div class="pagination-wrap">{{ $files->links() }}</div>
                @endif
        </div>
    </section>

    <footer class="page-footer">
        <span>File Sharing <span>·</span> Divisi Operational Control</span>
        <span>File disimpan secara privat dan hanya bisa diakses setelah masuk.</span>
    </footer>

    <script>
        (() => {
            const searchForm = document.getElementById('live-search-form');
            const searchInput = document.getElementById('live-search-input');

            if (!searchForm || !searchInput) {
                return;
            }

            let debounceTimer = null;
            let activeSearchController = null;

            const performLiveSearch = async () => {
                if (activeSearchController) {
                    activeSearchController.abort();
                }

                activeSearchController = new AbortController();
                const formData = new FormData(searchForm);
                const params = new URLSearchParams();

                for (const [key, value] of formData.entries()) {
                    if (String(value).trim() !== '') {
                        params.append(key, String(value));
                    }
                }

                const queryString = params.toString();
                const targetUrl = queryString ? `${searchForm.action}?${queryString}` : searchForm.action;

                try {
                    const response = await fetch(targetUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeSearchController.signal,
                    });

                    if (!response.ok) {
                        return;
                    }

                    const htmlText = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(htmlText, 'text/html');

                    const newResults = doc.getElementById('live-search-results');
                    const currentResults = document.getElementById('live-search-results');
                    if (newResults && currentResults) {
                        currentResults.innerHTML = newResults.innerHTML;
                    }

                    const newHeading = doc.querySelector('.files-section .section-heading > div');
                    const currentHeading = document.querySelector('.files-section .section-heading > div');
                    if (newHeading && currentHeading) {
                        currentHeading.innerHTML = newHeading.innerHTML;
                    }

                    const newFolderGrid = doc.querySelector('.folder-grid');
                    const currentFolderGrid = document.querySelector('.folder-grid');
                    const folderToolbar = document.querySelector('.folder-toolbar');

                    if (newFolderGrid) {
                        if (currentFolderGrid) {
                            currentFolderGrid.innerHTML = newFolderGrid.innerHTML;
                        } else if (folderToolbar) {
                            folderToolbar.insertAdjacentElement('afterend', newFolderGrid);
                        }
                    } else if (currentFolderGrid) {
                        currentFolderGrid.remove();
                    }

                    const newClearBtn = doc.querySelector('#live-search-form .clear-search');
                    const currentClearBtn = searchForm.querySelector('.clear-search');
                    if (newClearBtn && !currentClearBtn) {
                        searchForm.appendChild(newClearBtn);
                    } else if (!newClearBtn && currentClearBtn) {
                        currentClearBtn.remove();
                    }

                    window.history.replaceState({}, '', targetUrl);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        // Abaikan jika dibatalkan saat mengetik cepat
                    }
                }
            };

            searchInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(performLiveSearch, 300);
            });

            searchForm.addEventListener('submit', (event) => {
                event.preventDefault();
                clearTimeout(debounceTimer);
                performLiveSearch();
            });
        })();
    </script>

    <script>
        (() => {
            const closeFolderMenus = () => {
                document.querySelectorAll('[data-folder-menu-toggle]').forEach((toggle) => {
                    toggle.setAttribute('aria-expanded', 'false');
                    document.getElementById(toggle.getAttribute('aria-controls')).hidden = true;
                });
            };

            document.addEventListener('click', (event) => {
                const toggle = event.target.closest('[data-folder-menu-toggle]');
                if (toggle) {
                    const menu = document.getElementById(toggle.getAttribute('aria-controls'));
                    const shouldOpen = menu.hidden;
                    closeFolderMenus();
                    menu.hidden = !shouldOpen;
                    toggle.setAttribute('aria-expanded', String(shouldOpen));

                    return;
                }

                const deleteTrigger = event.target.closest('[data-folder-delete-trigger]');
                if (deleteTrigger) {
                    const card = deleteTrigger.closest('.folder-card');
                    const dialog = card.querySelector('[data-folder-delete-dialog]');
                    const confirmation = dialog.querySelector('[data-folder-confirmation]');
                    closeFolderMenus();
                    dialog.showModal();
                    if (confirmation) {
                        confirmation.value = '';
                        dialog.querySelector('button[type="submit"]').disabled = true;
                    }
                    dialog.querySelector('[data-folder-dialog-close]').focus();

                    return;
                }

                const renameTrigger = event.target.closest('[data-folder-rename-trigger]');
                if (renameTrigger) {
                    const card = renameTrigger.closest('.folder-card');
                    const dialog = card.querySelector('[data-folder-rename-dialog]');
                    const input = dialog.querySelector('[data-folder-rename-input]');
                    closeFolderMenus();
                    dialog.showModal();
                    input.focus();
                    input.select();

                    return;
                }

                const closeButton = event.target.closest('[data-folder-dialog-close]');
                if (closeButton) {
                    closeButton.closest('dialog').close();

                    return;
                }

                if (!event.target.closest('.folder-actions')) {
                    closeFolderMenus();
                }
            });

            document.addEventListener('input', (event) => {
                const confirmation = event.target.closest('[data-folder-confirmation]');
                if (!confirmation) {
                    return;
                }

                confirmation.form.querySelector('button[type="submit"]').disabled =
                    confirmation.value !== confirmation.dataset.folderConfirmation;
            });

            document.querySelectorAll('[data-folder-delete-dialog]').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });

            document.querySelectorAll('[data-folder-rename-dialog]').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });
        })();
    </script>

    <script>
        (() => {
            const dropzone = document.querySelector('[data-file-dropzone]');
            const input = document.getElementById('files');
            const folderInput = document.getElementById('folder-files');
            const selection = document.getElementById('file-selection');
            const form = dropzone?.closest('form');
            const submitButton = document.getElementById('submit-upload-button');
            const cancelAllButton = document.getElementById('cancel-all-button');
            const clearQueueButton = document.getElementById('clear-queue-button');
            const folderPickerLabel = document.getElementById('folder-picker-label');
            const progress = document.getElementById('upload-progress');
            const progressBar = document.getElementById('upload-progress-bar');
            const queueWrapper = document.getElementById('upload-queue-wrapper');
            const queueList = document.getElementById('upload-queue-list');
            const queueSummary = document.getElementById('upload-queue-summary');

            if (!dropzone || !input || !folderInput || !selection || !form || !submitButton || !cancelAllButton || !progress || !progressBar || !queueWrapper || !queueList) {
                return;
            }

            const maxFileSize = 20 * 1024 * 1024;
            const defaultSelectionText = 'Tanpa batas jumlah berkas · dikirim bertahap · 20 MB per berkas.';
            const recoveryKey = 'shared-file-upload-recovery';
            let queueItems = [];
            let activeItem = null;
            let activeRequest = null;
            let isUploading = false;
            let lastRedirectUrl = null;
            let itemIdCounter = 1;

            const formatSize = (bytes) => {
                if (bytes >= 1048576) {
                    return `${(bytes / 1048576).toFixed(1)} MB`;
                }

                return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            };

            const syncInputFiles = () => {
                const transfer = new DataTransfer();
                queueItems.forEach((item) => transfer.items.add(item.file));
                input.files = transfer.files;
            };

            const setUploadingState = (uploading) => {
                isUploading = uploading;
                submitButton.disabled = uploading;
                submitButton.style.display = uploading ? 'none' : '';
                input.disabled = uploading;
                folderInput.disabled = uploading;
                cancelAllButton.style.display = uploading ? 'inline-flex' : 'none';
                clearQueueButton.style.display = uploading ? 'none' : '';
                if (folderPickerLabel) {
                    folderPickerLabel.style.display = uploading ? 'none' : '';
                }
            };

            if (sessionStorage.getItem(recoveryKey) === '1') {
                sessionStorage.removeItem(recoveryKey);

                if (!document.querySelector('.flash.success')) {
                    selection.classList.add('upload-error');
                    selection.textContent = 'Koneksi unggah terputus. Periksa daftar berkas sebelum mencoba lagi.';
                }
            }

            const renderQueue = () => {
                queueList.innerHTML = '';

                if (queueItems.length === 0) {
                    queueWrapper.style.display = 'none';
                    return;
                }

                queueWrapper.style.display = 'block';
                const activeCount = queueItems.filter((i) => i.status !== 'cancelled').length;
                queueSummary.textContent = `Daftar berkas (${activeCount} berkas)`;

                queueItems.forEach((item) => {
                    const li = document.createElement('li');
                    li.style.cssText = 'display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 10px; font-size: 0.85rem;';

                    const infoWrap = document.createElement('div');
                    infoWrap.style.cssText = 'min-width: 0; flex: 1;';

                    const nameEl = document.createElement('div');
                    nameEl.style.cssText = 'font-weight: 500; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;';
                    if (item.status === 'cancelled') {
                        nameEl.style.textDecoration = 'line-through';
                        nameEl.style.color = '#94a3b8';
                    }
                    nameEl.title = item.path;
                    nameEl.textContent = item.path;

                    const statusEl = document.createElement('div');
                    statusEl.style.cssText = 'font-size: 0.78rem; margin-top: 2px;';

                    if (item.status === 'pending') {
                        statusEl.style.color = '#64748b';
                        statusEl.textContent = `${formatSize(item.file.size)} · Menunggu`;
                    } else if (item.status === 'uploading') {
                        statusEl.style.color = '#0284c7';
                        statusEl.style.fontWeight = '600';
                        statusEl.textContent = `Mengunggah ${item.progress}% (${formatSize(item.loaded)} / ${formatSize(item.file.size)})`;
                    } else if (item.status === 'done') {
                        statusEl.style.color = '#16a34a';
                        statusEl.style.fontWeight = '600';
                        statusEl.textContent = `✓ Selesai (${formatSize(item.file.size)})`;
                    } else if (item.status === 'cancelled') {
                        statusEl.style.color = '#dc2626';
                        statusEl.textContent = '✕ Dibatalkan';
                    } else if (item.status === 'error') {
                        statusEl.style.color = '#dc2626';
                        statusEl.textContent = `Gagal: ${item.errorMessage || 'Terjadi kesalahan'}`;
                    }

                    infoWrap.appendChild(nameEl);
                    infoWrap.appendChild(statusEl);
                    li.appendChild(infoWrap);

                    if (item.status === 'pending' || item.status === 'uploading' || item.status === 'error') {
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.title = item.status === 'uploading' ? 'Batalkan berkas ini' : 'Hapus dari antrean';
                        removeBtn.textContent = '✕';
                        removeBtn.style.cssText = 'background: #fee2e2; border: none; color: #dc2626; border-radius: 6px; width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 0.78rem; font-weight: 700; flex-shrink: 0;';

                        removeBtn.addEventListener('click', () => {
                            if (!isUploading) {
                                queueItems = queueItems.filter((i) => i.id !== item.id);
                                syncInputFiles();
                                updateSelection();
                            } else if (item.status === 'uploading' && activeItem && activeItem.id === item.id) {
                                item.status = 'cancelled';
                                renderQueue();
                                if (activeRequest) {
                                    activeRequest.abort();
                                }
                            } else if (item.status === 'pending') {
                                item.status = 'cancelled';
                                renderQueue();
                                updateOverallProgress();
                            }
                        });

                        li.appendChild(removeBtn);
                    }

                    queueList.appendChild(li);
                });
            };

            const updateSelection = () => {
                const count = queueItems.length;
                const oversizedFile = queueItems.find((item) => item.file.size > maxFileSize);
                const error = oversizedFile ? `${oversizedFile.file.name} melebihi batas 20 MB.` : '';
                const totalBytes = queueItems.reduce((sum, item) => sum + item.file.size, 0);

                input.setCustomValidity(error);
                selection.classList.toggle('upload-error', Boolean(error));
                selection.textContent = error || (count === 0
                    ? defaultSelectionText
                    : count === 1
                        ? `${queueItems[0].file.name} (${formatSize(queueItems[0].file.size)})`
                        : `${count} berkas siap diunggah · Total ${formatSize(totalBytes)}`);

                renderQueue();
            };

            const addFilesToQueue = (files, relativePaths, replace = false) => {
                const newItems = files.map((file, index) => ({
                    id: itemIdCounter++,
                    file,
                    path: relativePaths[index] || file.webkitRelativePath || file.name,
                    status: 'pending',
                    progress: 0,
                    loaded: 0,
                    errorMessage: '',
                }));

                queueItems = replace ? newItems : [...queueItems, ...newItems];
                syncInputFiles();
                updateSelection();
            };

            clearQueueButton.addEventListener('click', () => {
                if (isUploading) {
                    return;
                }
                queueItems = [];
                input.value = '';
                folderInput.value = '';
                updateSelection();
            });

            input.addEventListener('change', () => {
                const files = Array.from(input.files);
                if (files.length === 0) {
                    return;
                }
                addFilesToQueue(
                    files,
                    files.map((file) => file.webkitRelativePath || file.name),
                    true,
                );
            });

            folderInput.addEventListener('change', () => {
                const files = Array.from(folderInput.files);
                if (files.length === 0) {
                    return;
                }
                addFilesToQueue(
                    files,
                    files.map((file) => file.webkitRelativePath || file.name),
                    true,
                );
            });

            const readDirectoryEntries = (directory) => new Promise((resolve, reject) => {
                const reader = directory.createReader();
                const entries = [];
                const readNext = () => reader.readEntries((batch) => {
                    if (batch.length === 0) {
                        resolve(entries);

                        return;
                    }

                    entries.push(...batch);
                    readNext();
                }, reject);

                readNext();
            });

            const readDroppedEntry = async (entry, parentPath = '') => {
                if (entry.isFile) {
                    const file = await new Promise((resolve, reject) => entry.file(resolve, reject));

                    return [{ file, path: `${parentPath}${entry.name}` }];
                }

                if (entry.isDirectory) {
                    const entries = await readDirectoryEntries(entry);
                    const nestedFiles = [];
                    const directoryPath = `${parentPath}${entry.name}/`;

                    for (const child of entries) {
                        nestedFiles.push(...await readDroppedEntry(child, directoryPath));
                    }

                    return nestedFiles;
                }

                return [];
            };

            dropzone.addEventListener('dragover', (event) => {
                event.preventDefault();
                if (!isUploading) {
                    dropzone.classList.add('is-dragging');
                }
            });

            dropzone.addEventListener('dragleave', (event) => {
                if (!dropzone.contains(event.relatedTarget)) {
                    dropzone.classList.remove('is-dragging');
                }
            });

            dropzone.addEventListener('drop', async (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');

                if (isUploading) {
                    return;
                }

                const entries = Array.from(event.dataTransfer.items || [])
                    .map((item) => item.webkitGetAsEntry?.())
                    .filter(Boolean);

                if (entries.some((entry) => entry.isDirectory)) {
                    selection.classList.remove('upload-error');
                    selection.textContent = 'Membaca isi folder...';

                    try {
                        const droppedFiles = [];

                        for (const entry of entries) {
                            droppedFiles.push(...await readDroppedEntry(entry));
                        }

                        addFilesToQueue(
                            droppedFiles.map((item) => item.file),
                            droppedFiles.map((item) => item.path),
                            true,
                        );
                    } catch {
                        selection.classList.add('upload-error');
                        selection.textContent = 'Folder tidak dapat dibaca. Coba pilih lewat tombol Pilih folder.';
                    }

                    return;
                }

                if (event.dataTransfer.files.length > 0) {
                    const files = Array.from(event.dataTransfer.files);
                    addFilesToQueue(
                        files,
                        files.map((file) => file.webkitRelativePath || file.name),
                        true,
                    );
                }
            });

            const updateOverallProgress = () => {
                const validItems = queueItems.filter((i) => i.status !== 'cancelled');
                const totalBytes = validItems.reduce((sum, i) => sum + i.file.size, 0);
                const uploadedBytes = validItems.reduce((sum, i) => {
                    if (i.status === 'done') {
                        return sum + i.file.size;
                    }
                    if (i.status === 'uploading') {
                        return sum + i.loaded;
                    }
                    return sum;
                }, 0);

                const percent = totalBytes === 0 ? 100 : Math.min(100, Math.round((uploadedBytes / totalBytes) * 100));
                progress.setAttribute('aria-valuenow', String(percent));
                progressBar.style.width = `${percent}%`;
                selection.textContent = `Mengunggah antrean · ${percent}% (${formatSize(uploadedBytes)} / ${formatSize(totalBytes)})`;
            };

            cancelAllButton.addEventListener('click', () => {
                if (!isUploading) {
                    return;
                }

                queueItems.forEach((item) => {
                    if (item.status === 'pending' || item.status === 'uploading') {
                        item.status = 'cancelled';
                    }
                });
                renderQueue();

                if (activeRequest) {
                    activeRequest.abort();
                }
            });

            form.addEventListener('submit', (event) => {
                updateSelection();

                if (!form.checkValidity() || queueItems.length === 0) {
                    event.preventDefault();
                    form.reportValidity();

                    return;
                }

                event.preventDefault();
                setUploadingState(true);
                progress.hidden = false;
                progress.setAttribute('aria-valuenow', '0');
                progressBar.style.width = '0%';
                selection.classList.remove('upload-error');
                lastRedirectUrl = null;

                const processNextItem = () => {
                    const nextItem = queueItems.find((i) => i.status === 'pending');

                    if (!nextItem) {
                        activeItem = null;
                        activeRequest = null;
                        setUploadingState(false);

                        const doneCount = queueItems.filter((i) => i.status === 'done').length;
                        const cancelledCount = queueItems.filter((i) => i.status === 'cancelled').length;
                        const errorCount = queueItems.filter((i) => i.status === 'error').length;

                        if (doneCount > 0 && cancelledCount === 0 && errorCount === 0 && lastRedirectUrl) {
                            selection.textContent = `${doneCount} berkas selesai diunggah. Memuat ulang...`;
                            progress.setAttribute('aria-valuenow', '100');
                            progressBar.style.width = '100%';
                            window.location.assign(lastRedirectUrl);
                            return;
                        }

                        progress.hidden = true;
                        if (doneCount > 0) {
                            selection.classList.remove('upload-error');
                            selection.textContent = `${doneCount} berkas tersimpan${cancelledCount > 0 ? `, ${cancelledCount} dibatalkan` : ''}. Memperbarui daftar...`;
                            window.setTimeout(() => window.location.reload(), 1200);
                        } else {
                            selection.classList.add('upload-error');
                            selection.textContent = cancelledCount > 0
                                ? 'Semua unggahan dibatalkan.'
                                : 'Unggahan gagal. Periksa daftar berkas di atas.';
                        }
                        return;
                    }

                    activeItem = nextItem;
                    nextItem.status = 'uploading';
                    nextItem.progress = 0;
                    nextItem.loaded = 0;
                    renderQueue();
                    updateOverallProgress();

                    const request = new XMLHttpRequest();
                    activeRequest = request;
                    request.open('POST', form.action);
                    request.setRequestHeader('Accept', 'application/json');

                    request.upload.addEventListener('progress', (progressEvent) => {
                        if (nextItem.status !== 'uploading' || !progressEvent.lengthComputable) {
                            return;
                        }

                        nextItem.loaded = Math.min(progressEvent.loaded, nextItem.file.size);
                        nextItem.progress = Math.min(100, Math.round((progressEvent.loaded / progressEvent.total) * 100));
                        renderQueue();
                        updateOverallProgress();
                    });

                    request.addEventListener('abort', () => {
                        activeRequest = null;
                        activeItem = null;
                        nextItem.status = 'cancelled';
                        renderQueue();
                        processNextItem();
                    });

                    request.addEventListener('load', () => {
                        activeRequest = null;
                        activeItem = null;

                        if (nextItem.status === 'cancelled') {
                            processNextItem();
                            return;
                        }

                        if (request.status >= 200 && request.status < 300) {
                            const response = JSON.parse(request.responseText);
                            if (response.redirect) {
                                lastRedirectUrl = response.redirect;
                            }
                            nextItem.status = 'done';
                            nextItem.progress = 100;
                            nextItem.loaded = nextItem.file.size;
                            renderQueue();
                            updateOverallProgress();
                            processNextItem();
                            return;
                        }

                        nextItem.status = 'error';
                        if (request.status === 422) {
                            const response = JSON.parse(request.responseText);
                            nextItem.errorMessage = Object.values(response.errors || {}).flat()[0] || 'Tidak valid';
                        } else {
                            nextItem.errorMessage = `HTTP ${request.status}`;
                        }
                        renderQueue();
                        processNextItem();
                    });

                    request.addEventListener('error', () => {
                        activeRequest = null;
                        activeItem = null;

                        if (nextItem.status === 'cancelled') {
                            processNextItem();
                            return;
                        }

                        nextItem.status = 'error';
                        nextItem.errorMessage = 'Koneksi terputus';
                        renderQueue();
                        processNextItem();
                    });

                    const formData = new FormData(form);
                    formData.delete('files[]');
                    formData.append('files[]', nextItem.file, nextItem.file.name);
                    formData.append('relative_paths[]', nextItem.path);
                    request.send(formData);
                };

                processNextItem();
            });
        })();
    </script>
@endsection
