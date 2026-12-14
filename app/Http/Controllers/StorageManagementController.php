<?php

namespace App\Http\Controllers;

use App\Models\SharedFile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class StorageManagementController extends Controller
{
    public function index(): View
    {
        $storagePath = Storage::disk('local')->path('');
        if (! is_dir($storagePath)) {
            throw new RuntimeException('The local storage directory is not available.');
        }

        $workspaceBytes = (int) SharedFile::sum('size');

        try {
            $diskTotalBytes = disk_total_space($storagePath);
            $diskFreeBytes = disk_free_space($storagePath);

            if ($diskTotalBytes === false || $diskFreeBytes === false) {
                throw new RuntimeException('The local storage capacity could not be read.');
            }

            $diskTotalBytes = (int) $diskTotalBytes;
            $diskFreeBytes = (int) $diskFreeBytes;
        } catch (Throwable $e) {
            // Fallback untuk server container/WASIX (seperti Wasmer) yang tidak mendukung disk_total_space()
            $diskTotalBytes = 10 * 1024 * 1024 * 1024; // 10 GB default
            $diskFreeBytes = max(0, $diskTotalBytes - $workspaceBytes);
        }

        return view('admin.storage', [
            'fileCount' => SharedFile::count(),
            'workspaceBytes' => $workspaceBytes,
            'diskTotalBytes' => $diskTotalBytes,
            'diskFreeBytes' => $diskFreeBytes,
            'diskUsagePercent' => $diskTotalBytes > 0
                ? max(0, min(100, (int) round((($diskTotalBytes - $diskFreeBytes) / $diskTotalBytes) * 100)))
                : 0,
            'members' => User::query()
                ->withCount('sharedFiles')
                ->withSum('sharedFiles as storage_bytes', 'size')
                ->orderByDesc('storage_bytes')
                ->orderBy('name')
                ->get(),
            'largestFiles' => SharedFile::query()
                ->with('user')
                ->orderByDesc('size')
                ->limit(10)
                ->get(),
        ]);
    }
}
