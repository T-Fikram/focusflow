@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="auth-logo-icon">🌿</span>
            <div class="auth-logo-title">FocusFlow</div>
            <div class="auth-logo-sub">Produktif setiap sesi, satu pomodoro dalam satu waktu</div>
        </div>

        <h2 class="auth-title">Masuk ke Akun</h2>
        <p class="auth-sub">Selamat datang kembali!</p>

        @if($errors->any())
            <div class="form-error mb-4" style="background:var(--red-pale);padding:10px 14px;border-radius:var(--r-md);margin-bottom:16px;">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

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
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-input"
                    placeholder="••••••••"
                    required
                >
            </div>

            <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" id="remember" name="remember" style="accent-color:var(--mint);width:15px;height:15px;">
                <label for="remember" style="font-size:0.875rem;color:var(--ink-muted);cursor:pointer;">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:8px;">
                Masuk
            </button>
        </form>

        <div class="auth-footer">
            Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a>
        </div>
    </div>
</div>
@endsection