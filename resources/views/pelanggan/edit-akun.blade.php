@extends('layouts.pelanggan')

@section('title', 'Edit Akun')

@section('content')
<div>
    <h1 style="font-size:30px">Edit Akun</h1>
    <p class="muted" style="margin-top:6px;font-size:14px">Perbarui nama, nomor telepon/WhatsApp, dan email akun Anda.</p>
</div>

<section class="card" style="padding:24px;max-width:560px">
    <form method="POST" action="{{ route('pelanggan.akun.update') }}" style="display:flex;flex-direction:column;gap:16px">
        @csrf
        @method('PUT')

        <div>
            <label for="nama">Nama Lengkap</label>
            <input id="nama" name="nama" type="text" value="{{ old('nama', $pelanggan->nama) }}" required maxlength="100" placeholder="Nama lengkap">
        </div>

        <div>
            <label for="no_hp">Nomor Telepon / WhatsApp</label>
            <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $pelanggan->no_hp) }}" required placeholder="08xxxxxxxxxx">
        </div>

        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $pelanggan->email) }}" maxlength="150" placeholder="email@contoh.com">
        </div>

        <div style="display:flex;gap:10px;padding-top:4px">
            <button type="submit" class="btn btn-p">Simpan Perubahan</button>
        </div>
    </form>
</section>
@endsection
