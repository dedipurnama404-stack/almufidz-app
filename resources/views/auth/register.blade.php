@extends('layouts.auth')

@section('title', 'Daftar Akun Baru')

@section('content')
<div class="auth-split">
    <section class="auth-brand" style="max-width:520px">
        <div class="auth-brand-logo">Almufidz Sablon</div>

        <div style="display:flex;flex-direction:column;gap:24px;max-width:420px">
            <p class="auth-brand-headline">Buat akun pelanggan baru dalam satu menit.</p>
            <ul class="auth-brand-list">
                <li>• ID pelanggan otomatis setelah terdaftar</li>
                <li>• Nomor HP disimpan dalam format 08 untuk masuk cepat</li>
                <li>• Email dan alamat bersifat opsional</li>
            </ul>
        </div>

        <div class="auth-brand-footer">Sistem informasi pemesanan pakaian · Almufidz Sablon</div>
    </section>

    <section class="auth-form-panel">
        <form class="auth-form-box wide" method="POST" action="{{ route('register.submit') }}">
            @csrf

            <div>
                <h1 style="font-size:30px">Daftar akun baru</h1>
                <p class="muted" style="margin-top:6px;font-size:14px">Isi data diri untuk mulai memesan pakaian sablon.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-error">
                    <ul style="margin:0;padding-left:18px">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div style="display:flex;flex-direction:column;gap:14px">
                <div>
                    <label for="nama">Nama lengkap *</label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama') }}" placeholder="Nama lengkap Anda" required autofocus>
                </div>

                <div class="form-grid-2">
                    <div>
                        <label for="no_hp">Nomor HP *</label>
                        <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div>
                        <label for="email">Email (opsional)</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@email.com">
                    </div>
                </div>

                <div>
                    <label for="alamat">Alamat (opsional)</label>
                    <textarea id="alamat" name="alamat" rows="2" placeholder="Alamat lengkap Anda">{{ old('alamat') }}</textarea>
                </div>

                <div class="form-grid-2">
                    <div>
                        <label for="password">Kata sandi *</label>
                        <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" required>
                    </div>
                    <div>
                        <label for="password_confirmation">Konfirmasi kata sandi *</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-p btn-full">Daftar akun</button>

            <div class="divider"></div>

            <p class="muted" style="font-size:14px">
                Sudah punya akun? <a href="{{ route('login') }}" style="font-weight:600">Masuk di sini</a>
            </p>
        </form>
    </section>
</div>
@endsection
