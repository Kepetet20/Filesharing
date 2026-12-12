<?php

namespace App\Http\Controllers;

use App\Models\SharedFile;
use App\Models\SharedLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SharedLinkController extends Controller
{
    public function manage(Request $request, SharedFile $sharedFile): View
    {
        $this->authorizeManagement($request, $sharedFile);

        return view('files.share', [
            'sharedFile' => $sharedFile,
            'shareLinks' => $sharedFile->shareLinks()->latest()->get(),
            'fileCount' => SharedFile::count(),
        ]);
    }

    public function store(Request $request, SharedFile $sharedFile): RedirectResponse
    {
        $this->authorizeManagement($request, $sharedFile);

        $validated = $request->validate([
            'expires_in_days' => ['required', 'integer', 'in:1,7,30'],
        ]);

        $link = $sharedFile->shareLinks()->create([
            'user_id' => $request->user()->id,
            'token' => Str::random(64),
            'expires_at' => now()->addDays((int) $validated['expires_in_days']),
        ]);

        return redirect()->route('files.share', $sharedFile)
            ->with('createdShareUrl', route('shares.show', $link->token))
            ->with('status', 'Tautan berbagi berhasil dibuat.');
    }

    public function destroy(Request $request, SharedFile $sharedFile, SharedLink $sharedLink): RedirectResponse
    {
        $this->authorizeManagement($request, $sharedFile);
        abort_unless($sharedLink->shared_file_id === $sharedFile->id, 404);

        $sharedLink->delete();

        return redirect()->route('files.share', $sharedFile)
            ->with('status', 'Tautan berbagi berhasil dicabut.');
    }

    public function show(string $token): View
    {
        $shareLink = $this->activeLink($token);

        return view('shares.show', [
            'shareLink' => $shareLink,
        ]);
    }

    public function download(string $token): StreamedResponse
    {
        $shareLink = $this->activeLink($token);
        $sharedFile = $shareLink->sharedFile;

        abort_unless(Storage::disk('local')->exists($sharedFile->path), 404);

        return Storage::disk('local')->download($sharedFile->path, $sharedFile->original_name);
    }

    private function activeLink(string $token): SharedLink
    {
        $shareLink = SharedLink::query()->with('sharedFile.user')->where('token', $token)->firstOrFail();

        abort_if($shareLink->isExpired(), 410, 'Tautan berbagi ini sudah kedaluwarsa.');
        abort_unless(Storage::disk('local')->exists($shareLink->sharedFile->path), 404);

        return $shareLink;
    }

    private function authorizeManagement(Request $request, SharedFile $sharedFile): void
    {
        abort_unless(
            $sharedFile->user_id === $request->user()->id || $request->user()->is_admin,
            403,
        );
    }
}
