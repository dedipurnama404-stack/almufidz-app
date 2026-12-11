@extends('layouts.auth')

@section('title', 'Wajib Ganti Kata Sandi')

@section('content')
<div style="min-height:100vh;display:flex;flex-direction:column">
    <header class="topbar">
        <div class="topbar-inner">
            <span class="font-display" style="font-size:20px;font-weight:700">Almufidz Sablon</span>
            <div style="display:flex;align-items:center;gap:14px;font-size:14px">
                <span class="muted">{{ $pelanggan->nama }} ({{ $pelanggan->id_pelanggan }})</span>
                <form method="POST" action="{{ route('pelanggan.logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="btn btn-s btn-sm">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <main style="flex:1;display:flex;align-items:center;justify-content:center;padding:40px 24px">
        <form class="card" method="POST" action="{{ route('pelanggan.ganti-password.update') }}" style="width:100%;max-width:480px;padding:32px;display:flex;flex-direction:column;gap:20px">
            @csrf

            <div>
                <span class="chip c-wait">Wajib ganti kata sandi</span>
            </div>

            <div>
                <h1 style="font-size:26px">Buat kata sandi baru</h1>
                <p class="muted" style="margin-top:8px;font-size:14px;line-height:1.55">
                    Anda masuk menggunakan kata sandi sementara dari admin. Demi keamanan akun, ganti kata sandi sebelum mengakses katalog dan pesanan.
                </p>
            </div>

            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            <div style="display:flex;flex-direction:column;gap:14px">
                <div>
                    <label for="password">Kata sandi baru</label>
                    <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" required autofocus>
                </div>

                <div>
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Masukkan kembali kata sandi baru" required>
                </div>
            </div>

            <button type="submit" class="btn btn-p btn-full">Simpan kata sandi &amp; lanjutkan</button>
        </form>
    </main>
</div>
@endsection
