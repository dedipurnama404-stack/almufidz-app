@extends('layouts.admin')

@section('title', $produk ? 'Ubah Produk ' . $produk->sku : 'Tambah Produk')

@section('content')
@php
    $isEdit = $produk !== null;
    $kategoriLama = old('kategori', $produk?->kategori ?? ($kategoriPilihan[0] ?? ''));
    $kategoriAdaDiPilihan = $kategoriLama !== '' && in_array($kategoriLama, $kategoriPilihan, true);
    $modeKategoriBaru = ($kategoriLama !== '' && ! $kategoriAdaDiPilihan) || count($kategoriPilihan) === 0;

    $hargaAwal = old('harga', $produk?->harga ?? 75000);
    $hargaAwalDigit = preg_replace('/[^0-9]/', '', (string) $hargaAwal);
    $hargaAwalFormatted = $hargaAwalDigit !== '' && $hargaAwalDigit !== null
        ? number_format((int) $hargaAwalDigit, 0, ',', '.')
        : '';

    $oldStokItems = old('stok_items');
    if (is_array($oldStokItems)) {
        $barisStokAwal = array_values($oldStokItems);
    } elseif ($isEdit && count($stokMap) > 0) {
        $barisStokAwal = [];
        foreach ($stokMap as $uk => $qty) {
            $barisStokAwal[] = ['ukuran' => $uk, 'stok' => $qty];
        }
    } else {
        $barisStokAwal = [];
    }
@endphp

<div>
    <a href="{{ route('admin.katalog.index') }}" style="display:inline-flex;align-items:center;min-height:36px;font-size:14px;font-weight:600">← Kembali ke katalog dan stok</a>
    <h1 style="font-size:28px;margin-top:4px">{{ $isEdit ? 'Ubah produk katalog' : 'Tambah produk katalog' }}</h1>
    <p class="muted" style="margin-top:4px;font-size:14px">Isi SKU, kategori (pilih yang sudah ada atau tambah baru), harga satuan berformat ribuan, foto, serta ukuran stok sesuai kebutuhan.</p>
</div>

<form
    method="POST"
    action="{{ $isEdit ? route('admin.katalog.update', $produk->sku) : route('admin.katalog.store') }}"
    enctype="multipart/form-data"
    class="card"
    style="padding:24px;display:flex;flex-direction:column;gap:18px"
    id="form-produk-katalog"
>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div style="display:grid;grid-template-columns:minmax(220px,300px) minmax(0,1fr);gap:16px">
        <div>
            <label for="sku">SKU * (kategori-bahan-warna)</label>
            <input
                id="sku"
                name="sku"
                type="text"
                value="{{ old('sku', $produk?->sku) }}"
                placeholder="KAOS-CTN30-HJU"
                style="text-transform:uppercase;font-weight:600"
                {{ $terkunciSku ? 'readonly' : '' }}
                required
            >
            @if ($terkunciSku)
                <p class="muted" style="margin-top:4px;font-size:12px">SKU dikunci karena produk sudah pernah dipesan.</p>
            @endif
        </div>

        <div>
            <label for="nama_produk">Nama produk *</label>
            <input id="nama_produk" name="nama_produk" type="text" value="{{ old('nama_produk', $produk?->nama_produk) }}" placeholder="Kaos Cotton 30s Hijau Botol" required>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px">
        <div>
            <label for="pilihan_kategori">Kategori *</label>
            <select id="pilihan_kategori" name="kategori" onchange="syncKategoriInput()">
                @foreach ($kategoriPilihan as $kat)
                    <option value="{{ $kat }}" {{ (! $modeKategoriBaru && $kategoriLama === $kat) ? 'selected' : '' }}>
                        {{ $kat }}
                    </option>
                @endforeach
                <option value="__baru__" {{ $modeKategoriBaru ? 'selected' : '' }}>+ Tambah kategori baru...</option>
            </select>
            <div id="wrap-kategori-baru" style="margin-top:8px;display:{{ $modeKategoriBaru ? 'block' : 'none' }}">
                <input
                    id="kategori_baru"
                    name="kategori_baru"
                    type="text"
                    value="{{ $modeKategoriBaru ? $kategoriLama : old('kategori_baru') }}"
                    placeholder="Ketik nama kategori baru (contoh: Jersey)"
                    maxlength="50"
                >
            </div>
        </div>

        <div>
            <label for="bahan">Bahan *</label>
            <input id="bahan" name="bahan" type="text" value="{{ old('bahan', $produk?->bahan) }}" placeholder="Cotton combed 30s" required>
        </div>

        <div>
            <label for="warna">Warna *</label>
            <input id="warna" name="warna" type="text" value="{{ old('warna', $produk?->warna) }}" placeholder="Hitam / Putih / Navy" required>
        </div>
    </div>

    <div class="form-grid-2">
        <div>
            <label for="harga_tampil">Harga satuan (sama semua ukuran) *</label>
            <div class="rp-input-wrap">
                <span class="rp-prefix">Rp.</span>
                <input
                    id="harga_tampil"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    value="{{ $hargaAwalFormatted }}"
                    placeholder="75.000"
                    required
                >
                <input id="harga" name="harga" type="hidden" value="{{ $hargaAwalDigit }}">
            </div>
        </div>

        <div>
            <label for="status">Status katalog *</label>
            <select id="status" name="status" required>
                <option value="tampil" {{ old('status', $produk?->status ?? 'tampil') === 'tampil' ? 'selected' : '' }}>Tampil di katalog pelanggan</option>
                <option value="disembunyikan" {{ old('status', $produk?->status) === 'disembunyikan' ? 'selected' : '' }}>Disembunyikan</option>
            </select>
        </div>
    </div>

    <div>
        <label for="foto">Foto produk (JPG, PNG, WebP · maks 10 MB)</label>
        <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp">
        @if ($produk?->foto)
            <p class="muted" style="margin-top:6px;font-size:12px">
                Foto saat ini: <a href="{{ asset('storage/' . $produk->foto) }}" target="_blank">{{ basename($produk->foto) }}</a> (kosongkan jika tidak ingin mengganti).
            </p>
        @endif
    </div>

    <div>
        <label for="deskripsi">Deskripsi (opsional)</label>
        <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Bahan adem, cocok untuk sablon plastisol maupun DTF.">{{ old('deskripsi', $produk?->deskripsi) }}</textarea>
    </div>

    <div class="divider"></div>

    <div style="display:flex;flex-direction:column;gap:12px">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px">
            <div>
                <h2 style="font-size:16px">Ukuran &amp; stok produk</h2>
                <p class="muted" style="font-size:12px;margin-top:2px">Tambahkan hanya ukuran yang tersedia untuk produk ini (misal: S, M, L, XL, 3XL, atau All Size).</p>
            </div>
            <button type="button" id="btn-tambah-baris-ukuran" class="btn btn-soft btn-sm">+ Tambah ukuran</button>
        </div>

        <datalist id="daftar-saran-ukuran">
            @foreach ($ukuranSaran as $uk)
                <option value="{{ $uk }}">
            @endforeach
            <option value="3XL">
            <option value="ALL SIZE">
        </datalist>

        <input type="hidden" name="stok_items_mode" value="1">
        <div id="daftar-ukuran-stok" style="display:flex;flex-direction:column;gap:10px"></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:4px">
        <button type="submit" class="btn btn-p">{{ $isEdit ? 'Simpan perubahan' : 'Simpan produk' }}</button>
        <a href="{{ route('admin.katalog.index') }}" class="btn btn-s">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
function syncKategoriInput() {
    const sel = document.getElementById('pilihan_kategori');
    const wrap = document.getElementById('wrap-kategori-baru');
    const inp = document.getElementById('kategori_baru');
    const isBaru = sel.value === '__baru__';

    wrap.style.display = isBaru ? 'block' : 'none';
    inp.required = isBaru;
    if (isBaru) {
        inp.focus();
    }
}

(function () {
    // 1. Format Harga Ribuan (Rp. x.xxx)
    const inpTampil = document.getElementById('harga_tampil');
    const inpHidden = document.getElementById('harga');

    function formatRibuan(str) {
        const digits = String(str || '').replace(/[^0-9]/g, '').replace(/^0+(?=\d)/, '');
        if (digits === '') return { digits: '', formatted: '' };
        const formatted = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return { digits, formatted };
    }

    inpTampil.addEventListener('input', () => {
        const { digits, formatted } = formatRibuan(inpTampil.value);
        inpTampil.value = formatted;
        inpHidden.value = digits;
    });

    // 2. Baris Ukuran & Stok Dinamis (tidak langsung muncul S–XXL sekaligus)
    const container = document.getElementById('daftar-ukuran-stok');
    const btnTambah = document.getElementById('btn-tambah-baris-ukuran');
    const barisAwal = @json($barisStokAwal);
    let rowIdx = 0;

    function tambahBarisUkuran(ukuranVal, stokVal, autoFocus) {
        const idx = rowIdx++;
        const row = document.createElement('div');
        row.className = 'ukuran-dyn-row';
        row.style.display = 'grid';
        row.style.gridTemplateColumns = 'minmax(0, 240px) minmax(0, 160px) auto';
        row.style.gap = '10px';
        row.style.alignItems = 'end';

        row.innerHTML = `
            <div>
                <label style="font-size:12px">Ukuran</label>
                <input
                    type="text"
                    name="stok_items[${idx}][ukuran]"
                    list="daftar-saran-ukuran"
                    value="${String(ukuranVal || '').replace(/"/g, '&quot;')}"
                    placeholder="Contoh: L / XL / All Size"
                    style="text-transform:uppercase"
                >
            </div>
            <div>
                <label style="font-size:12px">Jumlah stok</label>
                <input
                    type="number"
                    min="0"
                    name="stok_items[${idx}][stok]"
                    value="${stokVal !== undefined && stokVal !== null && stokVal !== '' ? Number(stokVal) : 0}"
                >
            </div>
            <div>
                <button type="button" class="btn btn-d btn-sm btn-hapus-ukuran" style="height:44px">Hapus</button>
            </div>
        `;

        row.querySelector('.btn-hapus-ukuran').addEventListener('click', () => {
            row.remove();
            renderEmptyHintIfNeeded();
        });

        const emptyHint = container.querySelector('.empty-ukuran-hint');
        if (emptyHint) emptyHint.remove();

        container.appendChild(row);

        if (autoFocus) {
            const inpUk = row.querySelector('input[type="text"]');
            if (inpUk) inpUk.focus();
        }
    }

    function renderEmptyHintIfNeeded() {
        if (container.querySelectorAll('.ukuran-dyn-row').length === 0 && !container.querySelector('.empty-ukuran-hint')) {
            const p = document.createElement('div');
            p.className = 'empty-ukuran-hint muted';
            p.style.cssText = 'font-size:13px;padding:12px 14px;background:#F8F9FB;border:1px dashed #CBD0D8;border-radius:8px';
            p.textContent = 'Belum ada ukuran ditambahkan. Klik "+ Tambah ukuran" untuk memasukkan ukuran dan stok produk.';
            container.appendChild(p);
        }
    }

    if (Array.isArray(barisAwal) && barisAwal.length > 0) {
        barisAwal.forEach(b => tambahBarisUkuran(b.ukuran, b.stok, false));
    } else {
        tambahBarisUkuran('', 0, false);
    }

    btnTambah.addEventListener('click', () => tambahBarisUkuran('', 0, true));
})();
</script>
@endpush
