@extends('layouts.app')

@section('title', 'Edit anggota')
@section('heading', 'Edit anggota')
@section('breadcrumb', 'Edit anggota')

@section('content')
    <section class="welcome-row">
        <div>
            <p class="welcome-title">Perbarui akun anggota</p>
            <p class="welcome-subtitle">Ubah informasi akun atau atur ulang kata sandi.</p>
        </div>
        <a class="action-button" href="{{ route('admin.users.index') }}">â† Kembali ke anggota</a>
    </section>

    <section class="user-create-panel edit-user-panel">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="user-create-form">
            @csrf
            @method('PUT')

            <div class="user-form-field">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
            </div>
            <div class="user-form-field">
                <label for="email">Email kerja</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
            </div>
            <div class="user-form-field">
                <label for="password">Kata sandi baru <span>(opsional)</span></label>
                <input id="password" name="password" type="password" minlength="9" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah">
            </div>
            <div class="user-form-field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="9" autocomplete="new-password" placeholder="Ketik ulang kata sandi baru">
            </div>

            <label class="admin-checkbox">
                <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $user->is_admin))>
                <span>
                    <strong>Akses administrator</strong>
                    <small>Dapat menambah, mengedit, dan menghapus akun anggota.</small>
                </span>
            </label>

            <div class="user-form-actions">
                <p>Jika kata sandi diubah, berikan kata sandi baru kepada anggota secara pribadi.</p>
                <button class="button button-primary" type="submit">Simpan perubahan <span>â†’</span></button>
            </div>
        </form>
    </section>
@endsection
