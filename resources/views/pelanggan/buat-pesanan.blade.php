@extends('layouts.pelanggan')

@section('title', 'Buat Pesanan')

@section('content')
<div>
    <a href="{{ route('pelanggan.katalog') }}" style="display:inline-flex;align-items:center;min-height:36px;font-size:14px;font-weight:600">← Kembali ke katalog</a>
    <h1 style="font-size:30px;margin-top:4px">Buat pesanan</h1>
    <p class="muted" style="margin-top:4px;font-size:14px">Anda dapat memesan lebih dari satu produk dan berbagai ukuran dalam satu pesanan.</p>
</div>

@if ($produkList->isEmpty())
    <div class="card" style="padding:32px;text-align:center">
        <p style="font-weight:600">Belum ada produk tersedia di katalog.</p>
        <a href="{{ route('pelanggan.katalog') }}" class="btn btn-s" style="margin-top:16px">Kembali ke katalog</a>
    </div>
@else
<form method="POST" action="{{ route('pelanggan.pesanan.store') }}" enctype="multipart/form-data" id="form-buat-pesanan">
    @csrf

    <div class="order-layout">
        <div style="display:flex;flex-direction:column;gap:18px;min-width:0">
            <div id="daftar-produk" style="display:flex;flex-direction:column;gap:18px"></div>

            <button type="button" id="btn-tambah-produk" class="btn btn-soft btn-full">
                + Tambah produk lain ke pesanan ini
            </button>

            <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:16px">
                <div>
                    <h2 style="font-size:18px">Desain sablon &amp; catatan</h2>
                    <p class="muted" style="margin-top:4px;font-size:13px">Satu file desain untuk seluruh pesanan (PNG, JPG, atau PDF). Boleh dikosongkan jika polos.</p>
                </div>

                <div>
                    <label for="file_desain">File desain sablon (opsional · PNG, JPG, PDF · maks 10 MB)</label>
                    <input id="file_desain" name="file_desain" type="file" accept=".png,.jpg,.jpeg,.pdf">
                </div>

                <div>
                    <label for="catatan">Catatan sablon (opsional)</label>
                    <textarea id="catatan" name="catatan" rows="3" placeholder="Contoh: logo di dada kiri ukuran 8cm, tulisan besar di punggung">{{ old('catatan') }}</textarea>
                </div>
            </section>
        </div>

        <aside class="card" style="padding:20px;display:flex;flex-direction:column;gap:16px;position:sticky;top:92px">
            <h2 style="font-size:18px">Ringkasan pesanan</h2>

            <div id="ringkasan-items" style="display:flex;flex-direction:column;gap:12px;font-size:14px">
                <p class="muted" style="font-size:13px">Isi jumlah minimal pada satu ukuran untuk melihat ringkasan.</p>
            </div>

            <div class="divider"></div>

            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
                <span style="font-size:16px;font-weight:700" id="ringkasan-qty-label">Total (0 pcs)</span>
                <span style="font-size:18px;font-weight:700;color:#0B3B37" id="ringkasan-total">Rp0</span>
            </div>

            <div style="background:#F8F9FB;border-radius:8px;padding:12px 14px;font-size:13px;line-height:1.55;color:#374151">
                Pembayaran lunas lewat transfer ke
                <strong>{{ config('toko.pembayaran.bank') }} {{ config('toko.pembayaran.rekening') }}</strong>
                a.n. <strong>{{ config('toko.pembayaran.atas_nama') }}</strong>.
                Setelah pesanan dibuat, unggah bukti bayar di halaman Pesanan saya.
            </div>

            <button type="submit" class="btn btn-p btn-full" id="btn-submit-pesanan">Buat pesanan</button>
            <a href="{{ route('pelanggan.katalog') }}" class="btn btn-s btn-full">Batal</a>
        </aside>
    </div>
</form>
@endif
@endsection

@push('scripts')
@if ($produkList->isNotEmpty())
<script>
(function () {
    const katalog = @json($katalogJson);
    const ukuranList = @json($ukuranList);
    const skuAwal = @json($skuAwal);
    const oldItems = @json(old('items'));

    const katalogBySku = {};
    katalog.forEach(p => { katalogBySku[p.sku] = p; });

    const container = document.getElementById('daftar-produk');
    const btnTambah = document.getElementById('btn-tambah-produk');
    const ringkasanEl = document.getElementById('ringkasan-items');
    const totalEl = document.getElementById('ringkasan-total');
    const qtyLabelEl = document.getElementById('ringkasan-qty-label');

    let rowCounter = 0;

    function formatRupiah(num) {
        return 'Rp' + Number(num || 0).toLocaleString('id-ID');
    }

    function pickNextAvailableSku() {
        const used = new Set(Array.from(container.querySelectorAll('.sku-select')).map(s => s.value));
        const unused = katalog.find(p => !used.has(p.sku));
        return unused ? unused.sku : katalog[0].sku;
    }

    function createRow(initialSku, initialJumlah) {
        const idx = rowCounter++;
        const sku = initialSku && katalogBySku[initialSku] ? initialSku : pickNextAvailableSku();

        const card = document.createElement('section');
        card.className = 'card produk-row';
        card.style.padding = '20px';
        card.style.display = 'flex';
        card.style.flexDirection = 'column';
        card.style.gap = '16px';
        card.dataset.index = idx;

        const optionsHtml = katalog.map(p => {
            const selected = p.sku === sku ? 'selected' : '';
            return `<option value="${p.sku}" ${selected}>${p.sku} · ${p.nama_produk} — ${formatRupiah(p.harga)}/pcs</option>`;
        }).join('');

        card.innerHTML = `
            <div style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px">
                <div style="flex:1 1 260px">
                    <label class="row-title">Produk</label>
                    <select name="items[${idx}][sku]" class="sku-select">${optionsHtml}</select>
                </div>
                <button type="button" class="btn btn-d btn-hapus-row" style="min-height:44px">Hapus</button>
            </div>
            <div class="size-grid"></div>
        `;

        const selectEl = card.querySelector('.sku-select');
        const sizeGrid = card.querySelector('.size-grid');
        const btnHapus = card.querySelector('.btn-hapus-row');

        function renderSizes(prefillMap) {
            const produk = katalogBySku[selectEl.value];
            sizeGrid.innerHTML = '';
            const daftarUkuranProduk = Object.keys((produk && produk.stok) || {});

            if (daftarUkuranProduk.length === 0) {
                sizeGrid.innerHTML = '<p class="muted" style="font-size:13px;grid-column:1 / -1">Produk ini belum memiliki stok ukuran yang tersedia.</p>';
                return;
            }

            daftarUkuranProduk.forEach(uk => {
                const stok = Number(produk.stok[uk] || 0);
                const disabled = stok <= 0;
                const val = disabled ? 0 : Math.min(Number((prefillMap && prefillMap[uk]) || 0), stok);

                const col = document.createElement('div');
                const labelColor = disabled ? '#B42318' : (val > 0 ? '#0B5A54' : '#4B5563');
                const stokText = disabled ? 'habis' : `stok ${stok}`;

                col.innerHTML = `
                    <label style="font-size:12px;color:${labelColor};margin-bottom:6px">${uk} · ${stokText}</label>
                    <input
                        type="number"
                        min="0"
                        max="${stok}"
                        value="${val}"
                        name="items[${idx}][jumlah][${uk}]"
                        class="qty-input ${val > 0 ? 'size-input-active' : ''}"
                        data-ukuran="${uk}"
                        ${disabled ? 'disabled' : ''}
                    >
                `;

                const input = col.querySelector('input');
                const lbl = col.querySelector('label');

                input.addEventListener('input', () => {
                    let num = parseInt(input.value, 10);
                    if (isNaN(num) || num < 0) num = 0;
                    if (num > stok) {
                        num = stok;
                        input.value = stok;
                    }
                    input.classList.toggle('size-input-active', num > 0);
                    lbl.style.color = num > 0 ? '#0B5A54' : '#4B5563';
                    updateSummary();
                });

                sizeGrid.appendChild(col);
            });

            updateSummary();
        }

        selectEl.addEventListener('change', () => renderSizes(null));

        btnHapus.addEventListener('click', () => {
            if (container.querySelectorAll('.produk-row').length <= 1) return;
            card.remove();
            refreshRowNumbers();
            updateSummary();
        });

        container.appendChild(card);
        renderSizes(initialJumlah || null);
        refreshRowNumbers();
    }

    function refreshRowNumbers() {
        const rows = container.querySelectorAll('.produk-row');
        rows.forEach((row, i) => {
            row.querySelector('.row-title').textContent = `Produk ${i + 1}`;
            const hapusBtn = row.querySelector('.btn-hapus-row');
            hapusBtn.style.display = rows.length > 1 ? 'inline-flex' : 'none';
        });
    }

    function updateSummary() {
        const rows = container.querySelectorAll('.produk-row');
        const lines = [];
        let totalQty = 0;
        let totalHarga = 0;

        rows.forEach(row => {
            const sku = row.querySelector('.sku-select').value;
            const produk = katalogBySku[sku];
            if (!produk) return;

            const parts = [];
            let subQty = 0;

            row.querySelectorAll('.qty-input').forEach(inp => {
                const q = parseInt(inp.value, 10) || 0;
                if (q > 0) {
                    parts.push(`${inp.dataset.ukuran} × ${q}`);
                    subQty += q;
                }
            });

            if (subQty > 0) {
                const subtotal = subQty * produk.harga;
                totalQty += subQty;
                totalHarga += subtotal;
                lines.push({
                    nama: produk.nama_produk,
                    detail: `${parts.join(', ')} · ${formatRupiah(produk.harga)}`,
                    subtotal: subtotal,
                });
            }
        });

        if (lines.length === 0) {
            ringkasanEl.innerHTML = '<p class="muted" style="font-size:13px">Isi jumlah minimal pada satu ukuran untuk melihat ringkasan.</p>';
        } else {
            ringkasanEl.innerHTML = lines.map(l => `
                <div style="display:flex;justify-content:space-between;gap:12px">
                    <div>
                        <div style="font-weight:600">${l.nama}</div>
                        <div class="muted" style="font-size:12px;margin-top:2px">${l.detail}</div>
                    </div>
                    <div style="font-weight:600;white-space:nowrap">${formatRupiah(l.subtotal)}</div>
                </div>
            `).join('');
        }

        qtyLabelEl.textContent = `Total (${totalQty} pcs)`;
        totalEl.textContent = formatRupiah(totalHarga);
    }

    btnTambah.addEventListener('click', () => createRow(null, null));

    if (Array.isArray(oldItems) && oldItems.length > 0) {
        oldItems.forEach(item => createRow(item.sku, item.jumlah || {}));
    } else {
        createRow(skuAwal, null);
    }
})();
</script>
@endif
@endpush
