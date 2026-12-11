@extends('layouts.pelanggan')

@section('title', 'Order')

@section('content')
@php
    use App\Support\FormatHelper;
@endphp

<div>
    <h1 style="font-size:30px">Order</h1>
    <p class="muted" style="margin-top:6px;font-size:14px">Pilih produk dari katalog, tentukan ukuran dan jumlah untuk langsung membuat pesanan.</p>
</div>

<form method="GET" action="{{ route('pelanggan.katalog') }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end">
    <div style="flex:2 1 260px">
        <label for="q">Cari produk</label>
        <input id="q" name="q" type="text" value="{{ $cari }}" placeholder="Nama produk atau SKU">
    </div>

    <div style="flex:1 1 200px">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($kategoriList as $kat)
                <option value="{{ $kat }}" {{ $kategoriAktif === $kat ? 'selected' : '' }}>{{ $kat }}</option>
            @endforeach
        </select>
    </div>

    <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-p">Cari</button>
        @if ($cari !== '' || $kategoriAktif !== '')
            <a href="{{ route('pelanggan.katalog') }}" class="btn btn-s">Reset</a>
        @endif
    </div>
</form>

@if ($produkList->isEmpty())
    <div class="card" style="padding:36px;text-align:center">
        <p style="font-size:16px;font-weight:600">Produk tidak ditemukan</p>
        <p class="muted" style="margin-top:6px;font-size:14px">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
    </div>
@else
    <div class="catalog-grid">
        @foreach ($produkList as $produk)
            @php
                $stokMap = $produk->stokPerUkuran();
                $tersedia = [];
                $habis = [];
                foreach ($stokMap as $uk => $qty) {
                    if ($qty > 0) {
                        $tersedia[] = $uk;
                    } else {
                        $habis[] = $uk;
                    }
                }
                $semuaHabis = count($tersedia) === 0;
            @endphp

            <article class="card product-card">
                <div class="product-thumb">
                    @include('partials.produk-svg', ['produk' => $produk])
                </div>

                <div class="product-body">
                    <h2 style="font-size:17px">{{ $produk->nama_produk }}</h2>
                    <p class="muted" style="font-size:13px">{{ $produk->bahan }} · {{ $produk->warna }}</p>
                    <p style="font-weight:700;font-size:18px;margin-top:2px">{{ FormatHelper::rupiah($produk->harga) }}</p>

                    <p class="muted" style="font-size:12px;line-height:1.45">
                        @if ($semuaHabis)
                            <span style="color:#B42318;font-weight:600">Semua ukuran sedang habis</span>
                        @else
                            Ukuran: {{ implode(', ', $tersedia) }}
                            @if (count($habis) > 0)
                                · <span style="color:#B42318">{{ implode(', ', $habis) }} habis</span>
                            @endif
                        @endif
                    </p>

                    @if ($semuaHabis)
                        <button type="button" class="btn btn-s btn-full" disabled style="margin-top:auto">Stok habis</button>
                    @else
                        @php
                            $stokTersedia = array_filter($stokMap, fn ($qty) => $qty > 0);
                        @endphp
                        <button
                            type="button"
                            class="btn btn-p btn-full btn-pesan"
                            style="margin-top:auto"
                            data-sku="{{ $produk->sku }}"
                            data-nama="{{ $produk->nama_produk }}"
                            data-harga="{{ (int) $produk->harga }}"
                            data-info="{{ $produk->bahan }} · {{ $produk->warna }}"
                            data-stok='@json($stokTersedia)'
                        >Pesan</button>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif

<div id="modal-pesan" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-pesan-judul">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
            <div>
                <h2 id="modal-pesan-judul" style="font-size:20px">Buat Pesanan</h2>
                <p id="modal-pesan-sub" class="muted" style="font-size:13px;margin-top:4px"></p>
            </div>
            <button type="button" id="modal-pesan-close" class="modal-close" aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="{{ route('pelanggan.pesanan.store') }}" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px">
            @csrf
            <input type="hidden" id="modal-sku" name="items[0][sku]" value="">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label for="modal-ukuran">Ukuran</label>
                    <select id="modal-ukuran" required></select>
                </div>
                <div>
                    <label for="modal-qty">Jumlah (qty)</label>
                    <input id="modal-qty" type="number" min="1" placeholder="0" required>
                </div>
            </div>

            <div>
                <label for="modal-desain">Desain sablon <span class="muted" style="font-weight:400">(opsional, PNG/JPG/PDF)</span></label>
                <input id="modal-desain" name="file_desain" type="file" accept=".png,.jpg,.jpeg,.pdf">
            </div>

            <div>
                <label for="modal-catatan">Catatan <span class="muted" style="font-weight:400">(opsional)</span></label>
                <textarea id="modal-catatan" name="catatan" rows="2" placeholder="Catatan sablon, posisi, atau keterangan lain"></textarea>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:10px;background:var(--off-bg)">
                <span class="muted" style="font-size:13px">Estimasi total</span>
                <strong id="modal-total" style="font-size:17px">Rp 0</strong>
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:4px">
                <button type="button" id="modal-pesan-batal" class="btn btn-s">Batal</button>
                <button type="submit" class="btn btn-p">Kirim Pesanan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-pesan');
    const judulEl = document.getElementById('modal-pesan-judul');
    const subEl = document.getElementById('modal-pesan-sub');
    const skuEl = document.getElementById('modal-sku');
    const ukuranEl = document.getElementById('modal-ukuran');
    const qtyEl = document.getElementById('modal-qty');
    const totalEl = document.getElementById('modal-total');
    const closeBtn = document.getElementById('modal-pesan-close');
    const batalBtn = document.getElementById('modal-pesan-batal');

    let hargaSatuan = 0;
    let stokMap = {};

    const formatRupiah = (angka) => 'Rp ' + Number(angka || 0).toLocaleString('id-ID');

    function sinkronUkuran() {
        const uk = ukuranEl.value;
        const maxStok = stokMap[uk] || 1;
        qtyEl.name = 'items[0][jumlah][' + uk + ']';
        qtyEl.max = String(maxStok);
        updateTotal();
    }

    function updateTotal() {
        const qty = parseInt(qtyEl.value, 10);
        totalEl.textContent = formatRupiah((qty > 0 ? qty : 0) * hargaSatuan);
    }

    function bukaModal(btn) {
        hargaSatuan = parseInt(btn.dataset.harga || '0', 10);
        stokMap = JSON.parse(btn.dataset.stok || '{}');

        judulEl.textContent = btn.dataset.nama || 'Buat Pesanan';
        subEl.textContent = (btn.dataset.info || '') + ' · ' + formatRupiah(hargaSatuan) + '/pcs';
        skuEl.value = btn.dataset.sku || '';

        ukuranEl.innerHTML = '';
        Object.entries(stokMap).forEach(([uk, stok]) => {
            const opt = document.createElement('option');
            opt.value = uk;
            opt.textContent = uk + ' (Stok: ' + stok + ')';
            ukuranEl.appendChild(opt);
        });

        qtyEl.value = '';
        sinkronUkuran();
        modal.hidden = false;
        qtyEl.focus();
    }

    function tutupModal() {
        modal.hidden = true;
    }

    document.querySelectorAll('.btn-pesan').forEach((btn) => {
        btn.addEventListener('click', () => bukaModal(btn));
    });

    ukuranEl.addEventListener('change', sinkronUkuran);
    qtyEl.addEventListener('input', updateTotal);
    closeBtn.addEventListener('click', tutupModal);
    batalBtn.addEventListener('click', tutupModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) tutupModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) tutupModal();
    });
})();
</script>
@endpush
