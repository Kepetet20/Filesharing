@extends('layouts.app')

@section('title', 'Kelola anggota')
@section('heading', 'Kelola anggota')
@section('breadcrumb', 'Kelola anggota')

@section('content')
    <section class="welcome-row">
        <div>
            <p class="welcome-title">Anggota workspace</p>
            <p class="welcome-subtitle">Buat akun untuk rekan yang perlu mengakses berkas divisi.</p>
        </div>
        <span class="updated-pill"><span></span> Khusus administrator</span>
    </section>

    <section class="user-create-panel">
        <div class="user-create-heading">
            <div class="upload-symbol">ï¼‹</div>
            <div>
                <h2>Tambah anggota</h2>
                <p>Akun baru langsung bisa masuk dan mengakses berkas bersama.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.users.store') }}" class="user-create-form">
            @csrf
            <div class="user-form-field">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" placeholder="Nama rekan">
            </div>
            <div class="user-form-field">
                <label for="email">Email kerja</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="nama@perusahaan.co.id">
            </div>
            <div class="user-form-field">
                <label for="password">Kata sandi sementara</label>
                <input id="password" name="password" type="password" required minlength="9" autocomplete="new-password" placeholder="Minimal 12 karakter">
            </div>
            <div class="user-form-field">
                <label for="password_confirmation">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="9" autocomplete="new-password" placeholder="Ketik ulang kata sandi">
            </div>
            <div class="user-form-actions">
                <p>Berikan kata sandi sementara kepada rekan melalui kanal yang aman.</p>
                <button class="button button-primary" type="submit">Buat akun <span>&rarr;</span></button>
            </div>
        </form>
    </section>

    <section class="files-section">
        <div class="section-heading">
            <div>
                <h2>Daftar anggota</h2>
                <p>{{ $users->total() }} akun terdaftar di workspace.</p>
            </div>
        </div>

        <div class="file-table-wrap">
            <table class="file-table">
                <thead>
                    <tr>
                        <th>Nama anggota</th>
                        <th>Email</th>
                        <th>Akses</th>
                        <th>Bergabung</th>
                        <th><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>
                                <div class="member-cell">
                                    <span class="member-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                    <strong class="user-name">{{ $user->name }}</strong>
                                    @if ($user->is_admin)
                                        <span class="admin-tag">Admin</span>
                                    @endif
                                </div>
                            </td>
                            <td class="muted-cell">{{ $user->email }}</td>
                            <td class="muted-cell">{{ $user->is_admin ? 'Administrator' : 'Anggota' }}</td>
                            <td class="muted-cell">{{ $user->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="user-actions">
                                    <a class="action-button" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus akun ini beserta semua berkas yang diunggahnya secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="action-button delete-action" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="pagination-wrap">{{ $users->links() }}</div>
        @endif
    </section>
@endsection
