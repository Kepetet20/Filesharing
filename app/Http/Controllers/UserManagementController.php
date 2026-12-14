<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SharedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class UserManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::query()->latest()->paginate(12),
            'fileCount' => SharedFile::count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:9', 'confirmed'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_admin' => false,
        ]);

        return redirect()->route('admin.users.index')->with('status', 'Akun anggota berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return view('admin.edit-user', [
            'user' => $user,
            'fileCount' => SharedFile::count(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'is_admin' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:9', 'confirmed'],
        ]);

        $willBeAdmin = $request->boolean('is_admin');

        if ($user->is_admin && ! $willBeAdmin && User::query()->where('is_admin', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'is_admin' => 'Workspace harus memiliki setidaknya satu administrator.',
            ]);
        }

        $isCurrentUser = $request->user()->is($user);
        $passwordChanged = ! empty($validated['password']);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->is_admin = $willBeAdmin;

        if ($passwordChanged) {
            $user->password = $validated['password'];
            $user->setRememberToken(Str::random(60));
        }

        $user->save();

        if ($passwordChanged) {
            $currentSessionId = $request->session()->getId();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->when($isCurrentUser, fn ($query) => $query->where('id', '!=', $currentSessionId))
                ->delete();

            if ($isCurrentUser) {
                Auth::login($user);
                $request->session()->regenerate();
            }
        }

        $destination = $isCurrentUser && ! $willBeAdmin
            ? 'files.index'
            : 'admin.users.index';

        return redirect()->route($destination)->with('status', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless(! $request->user()->is($user), 403);

        if ($user->is_admin && User::query()->where('is_admin', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'user' => 'Administrator terakhir tidak dapat dihapus.',
            ]);
        }

        $filePaths = $user->sharedFiles()->pluck('path');

        foreach ($filePaths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                throw new RuntimeException('An uploaded file could not be deleted from storage.');
            }
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun beserta berkas yang diunggah berhasil dihapus.');
    }
}
