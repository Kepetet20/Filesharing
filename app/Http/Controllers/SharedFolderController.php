<?php

namespace App\Http\Controllers;

use App\Models\SharedFile;
use App\Models\SharedFolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Illuminate\Validation\ValidationException;

class SharedFolderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $parentId = $request->input('parent_id');
        $validated = Validator::make([
            'name' => $request->input('name'),
            'parent_id' => $parentId,
        ], [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('shared_folders', 'name')->where(
                    fn ($query) => $query->where('parent_id', $parentId),
                ),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:shared_folders,id'],
        ])->validate();

        $folder = $request->user()->sharedFolders()->create([
            'name' => $validated['name'],
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        return redirect()->route('files.index', [
            'folder' => $folder->parent_id,
        ])->with('status', 'Folder berhasil dibuat.');
    }

    public function update(Request $request, SharedFolder $sharedFolder): RedirectResponse
    {
        abort_unless(
            $sharedFolder->user_id === $request->user()->id || $request->user()->is_admin,
            403,
        );

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('shared_folders', 'name')
                    ->ignore($sharedFolder->id)
                    ->where(fn ($query) => $query->where('parent_id', $sharedFolder->parent_id)),
            ],
        ]);

        $sharedFolder->update(['name' => $validated['name']]);

        return redirect()->route('files.index', ['folder' => $sharedFolder->parent_id])
            ->with('status', 'Nama folder berhasil diubah.');
    }

    public function destroy(Request $request, SharedFolder $sharedFolder): RedirectResponse
    {
        abort_unless(
            $sharedFolder->user_id === $request->user()->id || $request->user()->is_admin,
            403,
        );

        if (
            ($sharedFolder->children()->exists() || $sharedFolder->files()->exists())
            && ! hash_equals($sharedFolder->name, (string) $request->input('confirmation'))
        ) {
            throw ValidationException::withMessages([
                'confirmation' => 'Ketik nama folder dengan benar untuk menghapus folder beserta isinya.',
            ]);
        }

        $folderIds = [$sharedFolder->id];
        $parentIds = [$sharedFolder->id];

        while ($parentIds !== []) {
            $parentIds = SharedFolder::query()
                ->whereIn('parent_id', $parentIds)
                ->pluck('id')
                ->all();
            $folderIds = array_merge($folderIds, $parentIds);
        }

        $parentId = $sharedFolder->parent_id;
        $files = SharedFile::query()->whereIn('folder_id', $folderIds)->get();
        $paths = $files->pluck('path')->all();

        if ($paths !== [] && ! Storage::disk('local')->delete($paths)) {
            throw new RuntimeException('One or more files in the folder could not be deleted from storage.');
        }

        DB::transaction(function () use ($folderIds): void {
            SharedFile::query()->whereIn('folder_id', $folderIds)->delete();
            SharedFolder::query()->whereIn('id', $folderIds)->delete();
        });

        return redirect()->route('files.index', ['folder' => $parentId])
            ->with('status', 'Folder beserta seluruh isi di dalamnya berhasil dihapus.');
    }
}
