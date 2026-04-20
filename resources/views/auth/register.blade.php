@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="auth-logo-icon">🌿</span>
            <div class="auth-logo-title">FocusFlow</div>
            <div class="auth-logo-sub">Mulai perjalanan fokusmu hari ini</div>
        </div>

        <h2 class="auth-title">Buat Akun Baru</h2>
        <p class="auth-sub">Gratis selamanya. Tidak perlu kartu kredit.</p>

        @if($errors->any())
            <div style="background:var(--red-pale);padding:10px 14px;border-radius:var(--r-md);margin-bottom:16px;color:var(--red);font-size:0.875rem;">
                <strong>Perbaiki error berikut:</strong>
                <ul style="margin-top:6px;padding-left:16px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="name">Nama Lengkap</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                    value="{{ old('name') }}"
                    placeholder="John Doe"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                    value="{{ old('email') }}"
                    placeholder="nama@email.com"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    placeholder="Minimal 8 karakter"
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Password</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    class="form-input"
                    placeholder="Ulangi password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
                Buat Akun
            </button>
        </form>

        <div class="auth-footer">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection