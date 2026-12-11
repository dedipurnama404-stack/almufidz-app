@extends('layouts.auth')

@section('title', 'Masuk Admin')

@section('content')
<div class="auth-split">
    <section class="auth-brand" style="max-width:560px">
        <div>
            <div class="auth-brand-logo">Almufidz Sablon</div>
            <div class="auth-brand-badge">PANEL ADMIN</div>
        </div>

        <div style="display:flex;flex-direction:column;gap:24px;max-width:440px">
            <p class="auth-brand-headline">Kelola pesanan, verifikasi pembayaran, stok katalog, dan akun pelanggan.</p>
            <ul class="auth-brand-list">
                <li>• Verifikasi bukti transfer &amp; pengurangan stok otomatis</li>
                <li>• Buat pesanan langsung untuk pembeli di toko (tunai/transfer)</li>
                <li>• Reset kata sandi pelanggan &amp; atur status akun</li>
            </ul>
        </div>

        <div class="auth-brand-footer">Akses internal toko · Almufidz Sablon</div>
    </section>

    <section class="auth-form-panel">
        <form class="auth-form-box" method="POST" action="{{ route('admin.login.submit') }}">
            @csrf

            <div>
                <h1 style="font-size:32px">Masuk admin</h1>
                <p class="muted" style="margin-top:6px;font-size:14px">Gunakan email dan kata sandi admin toko.</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            <div style="display:flex;flex-direction:column;gap:16px">
                <div>
                    <label for="email">Email admin</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="admin@almufidzsablon.local"
                        required
                        autofocus
                    >
                </div>

                <div>
                    <label for="password">Kata sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Masukkan kata sandi admin"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="btn btn-p btn-full">Masuk ke Panel Admin</button>

            <div style="background:#EEF1F4;border-radius:8px;padding:12px 14px;font-size:13px;line-height:1.5;color:#4B5563">
                Lupa kata sandi admin? Reset dilakukan langsung lewat terminal Laragon dengan perintah <code>php artisan admin:reset-password</code>.
            </div>

            <div class="divider"></div>

            <a href="{{ route('login') }}" style="font-size:14px;font-weight:600">← Kembali ke halaman masuk pelanggan</a>
        </form>
    </section>
</div>
@endsection
