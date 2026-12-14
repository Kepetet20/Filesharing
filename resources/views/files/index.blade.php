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

    @if ($currentFolder)
        <nav class="folder-navigation" aria-label="Navigasi folder">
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
                        id="cancel-upload-button"
                        type="button"
                        style="display: none; border-color: #dc2626; color: #dc2626;"
                    >
                        ✕ Batalkan
                    </button>
                    <label class="button button-secondary folder-picker" id="folder-picker-label" for="folder-files">
                        <span aria-hidden="true">▰</span> Pilih folder
                    </label>
                    <button class="button button-primary" id="submit-upload-button" type="submit">Unggah berkas <span>↑</span></button>
                </div>
            </div>
        </form>
    </section>

    <section class="folder-toolbar">
        <div>
            <strong>Folder</strong>
            <span>Kelompokkan berkas agar lebih mudah ditemukan.</span>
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
                                <button class="folder-menu-delete" type="button" data-folder-delete-trigger>Hapus folder</button>
                            </div>
                        </div>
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
                <h2>Berkas terbaru</h2>
                <p>File yang tersedia untuk anggota workspace.</p>
            </div>
            <form method="GET" action="{{ route('files.index') }}" class="search-form">
                <span aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama file atau anggota..." aria-label="Cari file">
                @if ($currentFolder)
                    <input type="hidden" name="folder" value="{{ $currentFolder->id }}">
                @endif
                @if ($search)
                    <a class="clear-search" href="{{ route('files.index', ['folder' => $currentFolder?->id]) }}" aria-label="Hapus pencarian">×</a>
                @endif
            </form>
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
                    @forelse ($files as $file)
                        <tr>
                            <td>
                                <div class="file-name-cell">
                                    <span class="file-type">{{ strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                                    <span class="file-name-text" title="{{ $file->original_name }}">{{ $file->original_name }}</span>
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
                                    <strong>{{ $search ? 'Berkas tidak ditemukan' : 'Belum ada berkas' }}</strong>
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
    </section>

    <footer class="page-footer">
        <span>File Sharing <span>·</span> Divisi Operational Control</span>
        <span>File disimpan secara privat dan hanya bisa diakses setelah masuk.</span>
    </footer>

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
            const cancelButton = document.getElementById('cancel-upload-button');
            const folderPickerLabel = document.getElementById('folder-picker-label');
            const progress = document.getElementById('upload-progress');
            const progressBar = document.getElementById('upload-progress-bar');

            if (!dropzone || !input || !folderInput || !selection || !form || !submitButton || !cancelButton || !progress || !progressBar) {
                return;
            }

            const maxFileSize = 20 * 1024 * 1024;
            const maxUploadSize = 100 * 1024 * 1024;
            const maxFilesPerBatch = 20;
            const defaultSelectionText = 'Tanpa batas jumlah berkas · dikirim bertahap · 20 MB per berkas.';
            const recoveryKey = 'shared-file-upload-recovery';
            let selectedRelativePaths = [];
            let activeRequest = null;
            let isUploading = false;
            let isCancelled = false;

            const formatSize = (bytes) => {
                if (bytes >= 1048576) {
                    return `${(bytes / 1048576).toFixed(1)} MB`;
                }

                return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            };

            const setUploadingState = (uploading) => {
                isUploading = uploading;
                submitButton.disabled = uploading;
                submitButton.style.display = uploading ? 'none' : '';
                input.disabled = uploading;
                folderInput.disabled = uploading;
                cancelButton.style.display = uploading ? 'inline-flex' : 'none';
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

            const updateSelection = () => {
                const files = Array.from(input.files);
                const count = files.length;
                const oversizedFile = files.find((file) => file.size > maxFileSize);
                const error = oversizedFile ? `${oversizedFile.name} melebihi batas 20 MB.` : '';
                const totalBytes = files.reduce((sum, file) => sum + file.size, 0);

                input.setCustomValidity(error);
                selection.classList.toggle('upload-error', Boolean(error));
                selection.textContent = error || (count === 0
                    ? defaultSelectionText
                    : count === 1
                        ? `${files[0].name} (${formatSize(files[0].size)})`
                        : `${count} berkas dipilih · Total ${formatSize(totalBytes)}`);
            };

            const buildUploadBatches = (files, relativePaths) => {
                const batches = [];
                let batch = { files: [], paths: [], size: 0 };

                files.forEach((file, index) => {
                    if (
                        batch.files.length === maxFilesPerBatch
                        || (batch.files.length > 0 && batch.size + file.size > maxUploadSize)
                    ) {
                        batches.push(batch);
                        batch = { files: [], paths: [], size: 0 };
                    }

                    batch.files.push(file);
                    batch.paths.push(relativePaths[index]);
                    batch.size += file.size;
                });

                if (batch.files.length > 0) {
                    batches.push(batch);
                }

                return batches;
            };

            const setSelectedFiles = (files, relativePaths) => {
                const transfer = new DataTransfer();

                files.forEach((file) => transfer.items.add(file));
                input.files = transfer.files;
                selectedRelativePaths = relativePaths;
                updateSelection();
            };

            input.addEventListener('change', () => {
                selectedRelativePaths = Array.from(input.files)
                    .map((file) => file.webkitRelativePath || file.name);
                updateSelection();
            });

            folderInput.addEventListener('change', () => {
                const files = Array.from(folderInput.files);

                setSelectedFiles(
                    files,
                    files.map((file) => file.webkitRelativePath || file.name),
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

                        setSelectedFiles(
                            droppedFiles.map((item) => item.file),
                            droppedFiles.map((item) => item.path),
                        );
                    } catch {
                        selection.classList.add('upload-error');
                        selection.textContent = 'Folder tidak dapat dibaca. Coba pilih lewat tombol Pilih folder.';
                    }

                    return;
                }

                if (event.dataTransfer.files.length > 0) {
                    const files = Array.from(event.dataTransfer.files);
                    setSelectedFiles(
                        files,
                        files.map((file) => file.webkitRelativePath || file.name),
                    );
                }
            });

            cancelButton.addEventListener('click', () => {
                if (!isUploading) {
                    return;
                }

                isCancelled = true;
                if (activeRequest) {
                    activeRequest.abort();
                    activeRequest = null;
                }
            });

            form.addEventListener('submit', (event) => {
                updateSelection();

                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();

                    return;
                }

                event.preventDefault();
                isCancelled = false;
                setUploadingState(true);
                progress.hidden = false;
                progress.setAttribute('aria-valuenow', '0');
                progressBar.style.width = '0%';
                selection.classList.remove('upload-error');

                const files = Array.from(input.files);
                const relativePaths = selectedRelativePaths.length === files.length
                    ? selectedRelativePaths
                    : files.map((file) => file.webkitRelativePath || file.name);
                const batches = buildUploadBatches(files, relativePaths);
                const totalSize = files.reduce((total, file) => total + file.size, 0);
                let completedSize = 0;
                let completedFiles = 0;
                let batchIndex = 0;

                const uploadNextBatch = () => {
                    if (isCancelled) {
                        return;
                    }

                    const batch = batches[batchIndex];
                    selection.textContent = `Menyiapkan bagian ${batchIndex + 1} dari ${batches.length}...`;

                    const request = new XMLHttpRequest();
                    activeRequest = request;
                    request.open('POST', form.action);
                    request.setRequestHeader('Accept', 'application/json');

                    request.upload.addEventListener('progress', (progressEvent) => {
                        if (isCancelled) {
                            return;
                        }

                        if (!progressEvent.lengthComputable) {
                            selection.textContent = `Mengunggah bagian ${batchIndex + 1} dari ${batches.length}...`;

                            return;
                        }

                        const batchProgress = Math.min(progressEvent.loaded / progressEvent.total, 1);
                        const uploadedSize = completedSize + (batch.size * batchProgress);
                        const percent = totalSize === 0
                            ? 100
                            : Math.round((uploadedSize / totalSize) * 100);
                        progress.setAttribute('aria-valuenow', String(percent));
                        progressBar.style.width = `${percent}%`;
                        selection.textContent = `Mengunggah (${batchIndex + 1}/${batches.length}) · ${percent}% (${formatSize(uploadedSize)} / ${formatSize(totalSize)})`;
                    });

                    request.addEventListener('abort', () => {
                        activeRequest = null;
                        setUploadingState(false);
                        progress.hidden = true;
                        progress.setAttribute('aria-valuenow', '0');
                        progressBar.style.width = '0%';
                        selection.classList.add('upload-error');
                        selection.textContent = completedFiles > 0
                            ? `Unggahan dibatalkan (${completedFiles} berkas dari bagian sebelumnya sudah tersimpan).`
                            : 'Unggahan dibatalkan.';
                    });

                    request.addEventListener('load', () => {
                        activeRequest = null;

                        if (isCancelled) {
                            return;
                        }

                        if (request.status >= 200 && request.status < 300) {
                            const response = JSON.parse(request.responseText);

                            if (!response.redirect) {
                                setUploadingState(false);
                                selection.classList.add('upload-error');
                                selection.textContent = 'Respons server tidak valid. Silakan coba lagi.';

                                return;
                            }

                            completedSize += batch.size;
                            completedFiles += batch.files.length;
                            batchIndex++;

                            if (batchIndex < batches.length) {
                                uploadNextBatch();

                                return;
                            }

                            cancelButton.style.display = 'none';
                            selection.textContent = `${completedFiles} berkas selesai diunggah. Membuka folder...`;
                            progress.setAttribute('aria-valuenow', '100');
                            progressBar.style.width = '100%';
                            window.location.assign(response.redirect);

                            return;
                        }

                        setUploadingState(false);
                        selection.classList.add('upload-error');
                        if (request.status === 422) {
                            const response = JSON.parse(request.responseText);
                            selection.textContent = Object.values(response.errors || {}).flat()[0]
                                || 'Berkas tidak memenuhi aturan unggah.';
                        } else {
                            selection.textContent = request.status === 413
                                ? 'Bagian unggahan terlalu besar untuk batas server.'
                                : `Unggah gagal pada bagian ${batchIndex + 1} (HTTP ${request.status}).`;
                        }
                    });

                    request.addEventListener('error', () => {
                        activeRequest = null;

                        if (isCancelled) {
                            return;
                        }

                        setUploadingState(false);
                        selection.classList.add('upload-error');
                        selection.textContent = 'Koneksi terputus. Memeriksa berkas yang sudah tersimpan...';
                        sessionStorage.setItem(recoveryKey, '1');
                        window.setTimeout(() => window.location.reload(), 1200);
                    });

                    const formData = new FormData(form);
                    formData.delete('files[]');
                    batch.files.forEach((file, index) => {
                        formData.append('files[]', file, file.name);
                        formData.append('relative_paths[]', batch.paths[index]);
                    });
                    request.send(formData);
                };

                uploadNextBatch();
            });
        })();
    </script>
@endsection
