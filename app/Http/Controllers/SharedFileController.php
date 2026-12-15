<?php

namespace App\Http\Controllers;

use App\Models\SharedFile;
use App\Models\SharedFolder;
use App\Services\DocxPdfPreview;
use App\Services\XlsxPreview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use RuntimeException;
use Throwable;

class SharedFileController extends Controller
{
    private const MAX_UPLOAD_FILES = 20;

    private const MAX_UPLOAD_BYTES = 104857600;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'folder' => ['nullable', 'integer'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $currentFolder = isset($filters['folder'])
            ? SharedFolder::findOrFail($filters['folder'])
            : null;
        $folderPath = [];
        $ancestor = $currentFolder;

        while ($ancestor !== null) {
            array_unshift($folderPath, $ancestor);
            $ancestor = $ancestor->parent;
        }

        $files = SharedFile::query()
            ->with(['user', 'folder'])
            ->when($search === '' && $currentFolder === null, function (Builder $query): void {
                $query->whereNull('folder_id');
            })
            ->when($search === '' && $currentFolder !== null, function (Builder $query) use ($currentFolder): void {
                $query->where('folder_id', $currentFolder->id);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('original_name', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('folder', function (Builder $query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $folders = SharedFolder::query()
            ->withCount(['children', 'files'])
            ->when($search === '', function (Builder $query) use ($currentFolder): void {
                $query->where('parent_id', $currentFolder?->id);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->get();

        return view('files.index', [
            'files' => $files,
            'search' => $search,
            'currentFolder' => $currentFolder,
            'folderPath' => $folderPath,
            'folders' => $folders,
            'fileCount' => SharedFile::count(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_UPLOAD_FILES],
            'files.*' => [
                'required',
                'file',
                'max:20480',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,png,jpg,jpeg,zip',
            ],
            'relative_paths' => ['sometimes', 'array', 'max:'.self::MAX_UPLOAD_FILES],
            'relative_paths.*' => ['required', 'string', 'max:1024'],
            'folder_id' => ['nullable', 'integer', 'exists:shared_folders,id'],
            'upload_id' => ['nullable', 'string', 'max:64'],
        ], [
            'files.required' => 'Pilih setidaknya satu berkas untuk diunggah.',
            'files.array' => 'Daftar berkas yang dipilih tidak valid.',
            'files.max' => 'Satu bagian unggahan maksimal 20 berkas; unggah pilihan besar secara bertahap.',
            'files.*.file' => 'Setiap pilihan harus berupa berkas yang valid.',
            'files.*.max' => 'Ukuran setiap berkas tidak boleh lebih dari 20 MB.',
            'files.*.mimes' => 'Salah satu berkas memiliki format yang tidak didukung.',
            'relative_paths.*.max' => 'Struktur folder yang diunggah terlalu dalam atau panjang.',
        ]);

        if ($validated['upload_id'] ?? null) {
            $existingUpload = SharedFile::query()
                ->where('user_id', $request->user()->id)
                ->where('upload_id', $validated['upload_id'])
                ->first();

            if ($existingUpload) {
                return $this->uploadResponse(
                    $request,
                    ['folder' => $validated['folder_id'] ?? null],
                    '1 berkas berhasil diunggah dan dibagikan.',
                );
            }
        }

        $relativePaths = $validated['relative_paths'] ?? [];
        if ($relativePaths !== [] && count($relativePaths) !== count($validated['files'])) {
            throw ValidationException::withMessages([
                'files' => 'Informasi struktur folder tidak sesuai dengan jumlah berkas.',
            ]);
        }

        $preparedUploads = [];
        $totalUploadBytes = 0;
        foreach ($validated['files'] as $index => $uploadedFile) {
            $totalUploadBytes += $uploadedFile->getSize();
            $relativePath = $relativePaths[$index] ?? basename(
                str_replace('\\', '/', $uploadedFile->getClientOriginalName()),
            );
            $segments = $this->validatedUploadPathSegments($relativePath);
            $originalName = array_pop($segments);

            if (mb_strlen($originalName) > 255) {
                throw ValidationException::withMessages([
                    'relative_paths' => 'Nama berkas terlalu panjang.',
                ]);
            }

            $preparedUploads[] = [
                'file' => $uploadedFile,
                'directories' => $segments,
                'original_name' => $originalName,
            ];
        }

        if ($totalUploadBytes > self::MAX_UPLOAD_BYTES) {
            throw ValidationException::withMessages([
                'files' => 'Total ukuran unggahan tidak boleh lebih dari 100 MB.',
            ]);
        }

        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $validated, $preparedUploads, &$storedPaths): void {
                foreach ($preparedUploads as $preparedUpload) {
                    $uploadedFile = $preparedUpload['file'];
                    $parentId = $validated['folder_id'] ?? null;

                    foreach ($preparedUpload['directories'] as $directoryName) {
                        $folder = SharedFolder::query()->firstOrCreate(
                            [
                                'parent_id' => $parentId,
                                'name' => $directoryName,
                            ],
                            ['user_id' => $request->user()->id],
                        );
                        $parentId = $folder->id;
                    }

                    $path = 'shared-files/'.Str::uuid().'.'.$uploadedFile->extension();
                    $storedPath = $uploadedFile->storeAs('shared-files', basename($path), 'local');

                    if ($storedPath === false) {
                        throw new RuntimeException('An uploaded file could not be saved.');
                    }

                    $storedPaths[] = $storedPath;
                    $request->user()->sharedFiles()->create([
                        'original_name' => $preparedUpload['original_name'],
                        'folder_id' => $parentId,
                        'path' => $storedPath,
                        'mime_type' => $uploadedFile->getMimeType() ?? 'application/octet-stream',
                        'size' => $uploadedFile->getSize(),
                        'upload_id' => $validated['upload_id'] ?? null,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            $failedCleanupPaths = [];

            foreach ($storedPaths as $storedPath) {
                if (! Storage::disk('local')->delete($storedPath)) {
                    $failedCleanupPaths[] = $storedPath;
                }
            }

            if ($failedCleanupPaths !== []) {
                Log::error('Failed to clean up files after a failed batch upload.', [
                    'paths' => $failedCleanupPaths,
                ]);
            }

            throw $exception;
        }

        $redirectParameters = [
            'folder' => $validated['folder_id'] ?? null,
        ];
        $status = count($preparedUploads).' berkas berhasil diunggah dan dibagikan.';

        return $this->uploadResponse($request, $redirectParameters, $status);
    }

    private function uploadResponse(
        Request $request,
        array $redirectParameters,
        string $status,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $request->session()->flash('status', $status);

            return response()->json([
                'redirect' => route('files.index', $redirectParameters),
            ]);
        }

        return redirect()->route('files.index', $redirectParameters)->with('status', $status);
    }

    private function validatedUploadPathSegments(string $relativePath): array
    {
        $relativePath = str_replace('\\', '/', $relativePath);

        if (
            $relativePath === ''
            || str_starts_with($relativePath, '/')
            || preg_match('/^[a-zA-Z]:/', $relativePath) === 1
            || str_contains($relativePath, "\0")
        ) {
            throw ValidationException::withMessages([
                'relative_paths' => 'Jalur folder yang diunggah tidak valid.',
            ]);
        }

        $segments = explode('/', $relativePath);
        foreach ($segments as $index => $segment) {
            $isFileName = $index === array_key_last($segments);
            $maxLength = $isFileName ? 255 : 120;

            if (
                $segment === ''
                || in_array($segment, ['.', '..'], true)
                || str_contains($segment, ':')
                || preg_match('/[\x00-\x1F]/', $segment) === 1
                || mb_strlen($segment) > $maxLength
            ) {
                throw ValidationException::withMessages([
                    'relative_paths' => 'Nama berkas atau folder dalam unggahan tidak valid.',
                ]);
            }
        }

        return $segments;
    }

    public function download(SharedFile $sharedFile)
    {
        abort_unless(Storage::disk('local')->exists($sharedFile->path), 404);

        return Storage::disk('local')->download($sharedFile->path, $sharedFile->original_name);
    }

    public function preview(
        Request $request,
        SharedFile $sharedFile,
        XlsxPreview $xlsxPreview,
    ): View
    {
        abort_unless($sharedFile->isPreviewable(), 415);
        abort_unless(Storage::disk('local')->exists($sharedFile->path), 404);

        $sheetNames = [];
        $spreadsheetPreview = null;
        $activeSheetIndex = 0;
        $folderId = filter_var($request->query('folder'), FILTER_VALIDATE_INT);
        $backFolderId = $folderId !== false && $folderId > 0 ? $folderId : null;

        if ($sharedFile->isSpreadsheet()) {
            $activeSheetIndex = filter_var($request->query('sheet', 0), FILTER_VALIDATE_INT);
            abort_unless($activeSheetIndex !== false && $activeSheetIndex >= 0, 404);
            $workbookPreview = $xlsxPreview->preview(
                Storage::disk('local')->path($sharedFile->path),
                $activeSheetIndex,
            );
            $sheetNames = $workbookPreview['sheetNames'];
            $spreadsheetPreview = $workbookPreview['sheet'];
        }

        return view('files.preview', [
            'sharedFile' => $sharedFile,
            'fileCount' => SharedFile::count(),
            'sheetNames' => $sheetNames,
            'spreadsheetPreview' => $spreadsheetPreview,
            'activeSheetIndex' => $activeSheetIndex,
            'backFolderId' => $backFolderId,
            'previewVersion' => $sharedFile->updated_at->timestamp,
        ]);
    }

    public function previewContent(
        SharedFile $sharedFile,
        DocxPdfPreview $docxPdfPreview,
    ): StreamedResponse
    {
        abort_unless(
            $sharedFile->isInlinePreviewable() || $sharedFile->isWordDocument(),
            415,
        );
        abort_unless(Storage::disk('local')->exists($sharedFile->path), 404);

        if ($sharedFile->isWordDocument()) {
            $pdf = $docxPdfPreview->preview(
                Storage::disk('local')->path($sharedFile->path),
            );

            return response()->stream(
                static function () use ($pdf): void {
                    echo $pdf;
                },
                200,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.basename($sharedFile->original_name, '.docx').'.pdf"',
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, no-store',
                ],
            );
        }

        return Storage::disk('local')->response(
            $sharedFile->path,
            $sharedFile->original_name,
            [
                'Content-Type' => $sharedFile->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            'inline',
        );
    }

    public function destroy(Request $request, SharedFile $sharedFile): RedirectResponse
    {
        abort_unless(
            $sharedFile->user_id === $request->user()->id || $request->user()->is_admin,
            403,
        );

        if (! Storage::disk('local')->delete($sharedFile->path)) {
            throw new RuntimeException('The shared file could not be deleted from storage.');
        }

        $sharedFile->delete();

        return redirect()->route('files.index', [
            'folder' => $sharedFile->folder_id,
        ])->with('status', 'File berhasil dihapus.');
    }
}
