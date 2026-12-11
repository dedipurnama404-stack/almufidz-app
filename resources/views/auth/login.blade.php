@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<div class="auth-split">
    <section class="auth-brand">
        <div class="auth-brand-logo">Almufidz Sablon</div>

        <div style="display:flex;flex-direction:column;gap:24px;max-width:440px">
            <p class="auth-brand-headline">Pesan, bayar, dan pantau pesanan sablon dalam satu tempat.</p>
            <ul class="auth-brand-list">
                <li>• Pilih satu atau beberapa produk dan ukuran dari katalog</li>
                <li>• Unggah desain sablon saat memesan</li>
                <li>• Pantau status dari pembayaran sampai selesai</li>
            </ul>
        </div>

        <div class="auth-brand-footer">Sistem informasi pemesanan pakaian · Almufidz Sablon</div>
    </section>

    <section class="auth-form-panel">
        <form class="auth-form-box" method="POST" action="{{ route('login.submit') }}">
            @csrf

            <div>
                <h1 style="font-size:32px">Masuk</h1>
                <p class="muted" style="margin-top:6px;font-size:14px">Gunakan email atau nomor HP yang terdaftar.</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            <div style="display:flex;flex-direction:column;gap:16px">
                <div>
                    <label for="identitas">Email atau nomor HP</label>
                    <input
                        id="identitas"
                        name="identitas"
                        type="text"
                        value="{{ old('identitas') }}"
                        placeholder="Contoh: 081234567803 atau email@contoh.com"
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
                        placeholder="Masukkan kata sandi"
                        required
                    >
                </div>

                <label style="display:flex;align-items:center;gap:10px;margin:0;font-weight:500;cursor:pointer">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} style="width:18px;height:18px;accent-color:#0F766E">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="btn btn-p btn-full">Masuk</button>

            <p class="muted" style="font-size:13px;line-height:1.55">
                Lupa kata sandi? Minta admin toko mereset kata sandi Anda. Admin akan memberi kata sandi sementara yang wajib diganti saat masuk.
            </p>

            <div class="divider"></div>

            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px 16px;font-size:14px;font-weight:600">
                <a href="{{ route('register') }}">Daftar akun baru</a>
                <a href="{{ route('admin.login') }}">Masuk sebagai admin</a>
            </div>
        </form>
    </section>
</div>
@endsection
