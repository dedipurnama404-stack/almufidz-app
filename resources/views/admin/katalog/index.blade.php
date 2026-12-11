@extends('layouts.admin')

@section('title', 'Katalog dan Stok')

@section('content')
@php
    use App\Support\FormatHelper;

    $opsiSort = [
        'sku_asc'      => 'SKU (A–Z)',
        'sku_desc'     => 'SKU (Z–A)',
        'nama_asc'     => 'Nama produk (A–Z)',
        'nama_desc'    => 'Nama produk (Z–A)',
        'kategori_asc' => 'Kategori (A–Z)',
        'harga_asc'    => 'Harga termurah',
        'harga_desc'   => 'Harga termahal',
        'stok_desc'    => 'Total stok terbanyak',
        'stok_asc'     => 'Total stok paling sedikit',
        'terbaru'      => 'Terbaru ditambahkan',
    ];
@endphp

<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px">
    <div>
        <h1 style="font-size:28px">Katalog dan stok</h1>
        <p class="muted" style="margin-top:4px;font-size:14px">Kelola produk, kategori, harga, status tampil, dan stok ukuran dinamis.</p>
    </div>
    <a class="btn btn-p" href="{{ route('admin.katalog.create') }}">+ Tambah produk</a>
</div>

{{-- Filter Pencarian, Kategori & Sorting --}}
<form method="GET" action="{{ route('admin.katalog.index') }}" class="card" style="padding:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end">
    <div style="flex:2 1 240px">
        <label for="q">Cari produk</label>
        <input id="q" name="q" type="text" value="{{ $cari }}" placeholder="SKU, nama produk, bahan, atau warna">
    </div>

    <div style="flex:1 1 170px">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($kategoriList as $kat)
                <option value="{{ $kat }}" {{ $kategoriFilter === $kat ? 'selected' : '' }}>{{ $kat }}</option>
            @endforeach
        </select>
    </div>

    <div style="flex:1 1 190px">
        <label for="sort">Urutkan</label>
        <select id="sort" name="sort" onchange="this.form.submit()">
            @foreach ($opsiSort as $val => $label)
                <option value="{{ $val }}" {{ $sort === $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-p">Cari</button>
        @if ($cari !== '' || $kategoriFilter !== '' || $sort !== 'sku_asc')
            <a href="{{ route('admin.katalog.index') }}" class="btn btn-s">Reset</a>
        @endif
    </div>
</form>

{{-- Bar Aksi Massal (muncul saat ada produk yang dicentang) --}}
<form
    id="form-katalog-massal"
    method="POST"
    action="{{ route('admin.katalog.bulk') }}"
    class="bulk-bar"
    style="display:none"
>
    @csrf
    <div style="font-size:14px;color:#0B3B37">
        <strong id="jml-katalog-terpilih">0</strong> produk dipilih
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px">
        <select id="sel-aksi-massal" name="aksi" aria-label="Pilih aksi massal" style="width:auto;min-width:210px;height:38px;font-size:13px" required>
            <option value="">Pilih aksi massal</option>
            <option value="tampil">Tampilkan di katalog</option>
            <option value="disembunyikan">Sembunyikan dari katalog</option>
            <option value="hapus">Hapus produk terpilih</option>
        </select>
        <button type="submit" class="btn btn-p btn-sm" style="min-height:38px">Terapkan</button>
        <button type="button" id="btn-batal-pilih" class="btn btn-s btn-sm" style="min-height:38px">Batal pilih</button>
    </div>
</form>

<div class="card" style="overflow:hidden">
    <div class="table-wrap">
        <table class="data-table" style="min-width:880px">
            <thead>
                <tr>
                    <th style="width:40px;text-align:center">
                        @if ($produkList->isNotEmpty())
                            <input
                                type="checkbox"
                                id="chk-semua-katalog"
                                class="table-check"
                                aria-label="Pilih semua produk"
                            >
                        @endif
                    </th>
                    <th>Foto</th>
                    <th>SKU</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok per ukuran</th>
                    <th>Status</th>
                    <th style="text-align:center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($produkList as $produk)
                    @php
                        $stokMap = $produk->stokPerUkuran();
                    @endphp
                    <tr data-row-sku="{{ $produk->sku }}">
                        <td style="text-align:center">
                            <input
                                type="checkbox"
                                class="table-check chk-item-katalog"
                                name="skus[]"
                                value="{{ $produk->sku }}"
                                form="form-katalog-massal"
                                aria-label="Pilih {{ $produk->nama_produk }}"
                            >
                        </td>
                        <td>
                            <div class="thumb-sm">
                                @include('partials.produk-svg', ['produk' => $produk, 'w' => 30, 'h' => 26])
                            </div>
                        </td>
                        <td style="font-weight:600;white-space:nowrap;font-size:13px">{{ $produk->sku }}</td>
                        <td>
                            <div style="font-weight:600">{{ $produk->nama_produk }}</div>
                            <div class="muted" style="font-size:12px">{{ $produk->bahan }} · {{ $produk->warna }}</div>
                        </td>
                        <td>
                            <span class="chip c-off">{{ $produk->kategori }}</span>
                        </td>
                        <td style="white-space:nowrap;font-weight:600">{{ FormatHelper::rupiah($produk->harga) }}</td>
                        <td>
                            @if (count($stokMap) === 0)
                                <span class="muted" style="font-size:12px">Belum ada ukuran</span>
                            @else
                                <div style="display:flex;flex-wrap:wrap;gap:5px;min-width:200px">
                                    @foreach ($stokMap as $uk => $qty)
                                        <span class="chip {{ $qty <= 0 ? 'c-bad' : 'c-off' }}" style="height:24px;padding:0 8px;font-size:11px">
                                            {{ $uk }} {{ $qty }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="chip {{ $produk->status === 'tampil' ? 'c-done' : 'c-off' }}">
                                {{ $produk->status === 'tampil' ? 'Tampil' : 'Disembunyikan' }}
                            </span>
                        </td>
                        <td style="text-align:center;vertical-align:middle">
                            <div style="display:flex;flex-wrap:nowrap;align-items:center;justify-content:center;gap:6px">
                                <a class="btn btn-s btn-sm" href="{{ route('admin.katalog.edit', $produk->sku) }}">Ubah</a>
                                <button
                                    type="button"
                                    class="btn btn-s btn-sm btn-atur-stok"
                                    data-sku="{{ $produk->sku }}"
                                    data-nama="{{ $produk->nama_produk }}"
                                    data-action="{{ route('admin.katalog.update-stok', $produk->sku) }}"
                                    data-stok='@json($stokMap)'
                                >
                                    Atur stok
                                </button>
                                <form
                                    method="POST"
                                    action="{{ route('admin.katalog.destroy', $produk->sku) }}"
                                    style="margin:0;display:inline-flex"
                                    onsubmit="return confirm('Yakin ingin menghapus produk {{ addslashes($produk->nama_produk) }} ({{ $produk->sku }}) dari katalog?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-d btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;padding:36px" class="muted">
                            @if ($cari !== '' || $kategoriFilter !== '')
                                Tidak ada produk katalog yang cocok dengan pencarian/filter.
                            @else
                                Belum ada produk di katalog. Klik <strong>+ Tambah produk</strong> untuk mulai mengisi.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="muted" style="font-size:13px;padding:12px 16px;border-top:1px solid #EEF0F3">
        Menampilkan {{ $produkList->count() }} dari {{ $totalSemua }} produk
    </div>
</div>

{{-- Modal Atur Stok Dinamis (hanya muncul saat tombol Atur stok diklik) --}}
@php
    $stokAwalModal = $produkAturStok ? $produkAturStok->stokPerUkuran() : [];
    $bukaModalAwal = $produkAturStok !== null;
@endphp
<div id="modal-atur-stok" class="modal-backdrop" {{ $bukaModalAwal ? '' : 'hidden' }}>
    <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judul-modal-stok">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
            <div>
                <h2 id="judul-modal-stok" style="font-size:18px">
                    Atur stok: <span id="stok-modal-nama">{{ $produkAturStok?->nama_produk }}</span>
                </h2>
                <p class="muted" style="margin-top:4px;font-size:13px">
                    <span id="stok-modal-sku">{{ $produkAturStok?->sku }}</span> · tambah, ubah, atau hapus ukuran beserta stoknya.
                </p>
            </div>
            <button type="button" class="modal-close" id="btn-x-modal-stok" aria-label="Tutup">&times;</button>
        </div>

        <form
            id="form-modal-stok"
            method="POST"
            action="{{ $produkAturStok ? route('admin.katalog.update-stok', $produkAturStok->sku) : '' }}"
            style="display:flex;flex-direction:column;gap:14px"
        >
            @csrf
            <input type="hidden" name="tutup_modal" value="1">
            <input type="hidden" name="stok_items_present" value="1">

            <datalist id="saran-ukuran-modal">
                @foreach ($ukuranSaran as $uk)
                    <option value="{{ $uk }}">
                @endforeach
                <option value="3XL">
                <option value="ALL SIZE">
            </datalist>

            <div id="modal-stok-rows" style="display:flex;flex-direction:column;gap:10px"></div>

            <div>
                <button type="button" id="btn-tambah-ukuran-modal" class="btn btn-soft btn-sm">+ Tambah ukuran</button>
            </div>

            <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px;border-top:1px solid #EEF0F3;padding-top:14px">
                <button type="button" id="btn-batal-modal-stok" class="btn btn-s">Batal</button>
                <button type="submit" class="btn btn-p">Simpan stok</button>
            </div>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // 1. Multiple choice & Bar Aksi Massal
    const formMassal = document.getElementById('form-katalog-massal');
    const chkSemua = document.getElementById('chk-semua-katalog');
    const chkItems = Array.from(document.querySelectorAll('.chk-item-katalog'));
    const jmlEl = document.getElementById('jml-katalog-terpilih');
    const selAksi = document.getElementById('sel-aksi-massal');
    const btnBatalPilih = document.getElementById('btn-batal-pilih');

    function syncPilihanMassal() {
        const terpilih = chkItems.filter(c => c.checked);
        const count = terpilih.length;

        jmlEl.textContent = String(count);
        formMassal.style.display = count > 0 ? 'flex' : 'none';

        chkItems.forEach(c => {
            const tr = c.closest('tr');
            if (tr) {
                tr.classList.toggle('row-highlight', c.checked);
            }
        });

        if (chkSemua) {
            chkSemua.checked = chkItems.length > 0 && count === chkItems.length;
            chkSemua.indeterminate = count > 0 && count < chkItems.length;
        }
    }

    if (chkSemua) {
        chkSemua.addEventListener('change', () => {
            chkItems.forEach(c => { c.checked = chkSemua.checked; });
            syncPilihanMassal();
        });
    }

    chkItems.forEach(c => c.addEventListener('change', syncPilihanMassal));

    if (btnBatalPilih) {
        btnBatalPilih.addEventListener('click', () => {
            chkItems.forEach(c => { c.checked = false; });
            if (selAksi) selAksi.value = '';
            syncPilihanMassal();
        });
    }

    if (formMassal) {
        formMassal.addEventListener('submit', (e) => {
            const count = chkItems.filter(c => c.checked).length;
            if (count === 0) {
                e.preventDefault();
                return;
            }
            if (selAksi && selAksi.value === 'hapus') {
                if (!confirm(`Yakin ingin menghapus ${count} produk yang dipilih dari katalog?`)) {
                    e.preventDefault();
                }
            }
        });
    }

    // 2. Modal Atur Stok Dinamis
    const modalStok = document.getElementById('modal-atur-stok');
    const formStok = document.getElementById('form-modal-stok');
    const rowsContainer = document.getElementById('modal-stok-rows');
    const btnTambahUkModal = document.getElementById('btn-tambah-ukuran-modal');
    const spanNama = document.getElementById('stok-modal-nama');
    const spanSku = document.getElementById('stok-modal-sku');
    const btnXStok = document.getElementById('btn-x-modal-stok');
    const btnBatalStok = document.getElementById('btn-batal-modal-stok');
    let modalIdx = 0;

    function tambahBarisModal(ukuranVal, stokVal) {
        const idx = modalIdx++;
        const row = document.createElement('div');
        row.style.display = 'grid';
        row.style.gridTemplateColumns = 'minmax(0, 1fr) 130px 42px';
        row.style.gap = '10px';
        row.style.alignItems = 'end';

        row.innerHTML = `
            <div>
                <label style="font-size:12px">Ukuran</label>
                <input
                    type="text"
                    name="stok_items[${idx}][ukuran]"
                    list="saran-ukuran-modal"
                    value="${String(ukuranVal || '').replace(/"/g, '&quot;')}"
                    placeholder="Contoh: M, XL, All Size"
                    style="text-transform:uppercase"
                >
            </div>
            <div>
                <label style="font-size:12px">Stok</label>
                <input
                    type="number"
                    min="0"
                    name="stok_items[${idx}][stok]"
                    value="${Number(stokVal ?? 0)}"
                >
            </div>
            <button type="button" class="btn btn-d btn-sm btn-hapus-uk-modal" style="height:44px;padding:0" title="Hapus ukuran">&times;</button>
        `;

        row.querySelector('.btn-hapus-uk-modal').addEventListener('click', () => {
            row.remove();
            if (rowsContainer.children.length === 0) {
                tambahBarisModal('', 0);
            }
        });

        rowsContainer.appendChild(row);
    }

    function isiBarisModalDariMap(stokMap) {
        rowsContainer.innerHTML = '';
        modalIdx = 0;
        const entries = Object.entries(stokMap || {});
        if (entries.length === 0) {
            tambahBarisModal('', 0);
        } else {
            entries.forEach(([uk, qty]) => tambahBarisModal(uk, qty));
        }
    }

    // Isi awal bila dibuka via ?atur_stok=SKU
    isiBarisModalDariMap(@json($stokAwalModal));

    if (btnTambahUkModal) {
        btnTambahUkModal.addEventListener('click', () => {
            tambahBarisModal('', 0);
            const inputs = rowsContainer.querySelectorAll('input[type="text"]');
            if (inputs.length > 0) inputs[inputs.length - 1].focus();
        });
    }

    function bukaModalStok(btn) {
        let stok = {};
        try {
            stok = JSON.parse(btn.dataset.stok || '{}');
        } catch (_) {}

        spanNama.textContent = btn.dataset.nama;
        spanSku.textContent = btn.dataset.sku;
        formStok.action = btn.dataset.action;

        isiBarisModalDariMap(stok);
        modalStok.hidden = false;

        const firstInp = rowsContainer.querySelector('input[type="text"]');
        if (firstInp) firstInp.focus();
    }

    function tutupModalStok() {
        modalStok.hidden = true;
        if (window.location.search.includes('atur_stok=')) {
            const url = new URL(window.location.href);
            url.searchParams.delete('atur_stok');
            window.history.replaceState({}, '', url.toString());
        }
    }

    document.querySelectorAll('.btn-atur-stok').forEach(btn => {
        btn.addEventListener('click', () => bukaModalStok(btn));
    });

    if (btnXStok) btnXStok.addEventListener('click', tutupModalStok);
    if (btnBatalStok) btnBatalStok.addEventListener('click', tutupModalStok);
    if (modalStok) {
        modalStok.addEventListener('click', (e) => {
            if (e.target === modalStok) tutupModalStok();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modalStok && !modalStok.hidden) {
            tutupModalStok();
        }
    });
})();
</script>
@endpush
