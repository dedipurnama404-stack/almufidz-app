@extends('layouts.admin')

@section('title', 'Buat Pesanan')

@section('content')
<div>
    <h1 style="font-size:28px">Buat pesanan</h1>
    <p class="muted" style="margin-top:4px;font-size:14px">Untuk pembeli yang datang langsung ke toko atau memesan lewat admin.</p>
</div>

<form method="POST" action="{{ route('admin.pesanan.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="order-layout">
        <div style="display:flex;flex-direction:column;gap:18px;min-width:0">
            {{-- Pelanggan --}}
            <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:14px">
                <h2 style="font-size:17px">Pelanggan</h2>

                <div style="display:flex;flex-wrap:wrap;gap:16px">
                    <label class="opt-row">
                        <input type="radio" name="mode_pelanggan" value="terdaftar" {{ old('mode_pelanggan', 'terdaftar') === 'terdaftar' ? 'checked' : '' }} onchange="toggleModePelanggan()">
                        <span>Pilih pelanggan terdaftar</span>
                    </label>
                    <label class="opt-row">
                        <input type="radio" name="mode_pelanggan" value="baru" {{ old('mode_pelanggan') === 'baru' ? 'checked' : '' }} onchange="toggleModePelanggan()">
                        <span>Daftarkan pelanggan baru</span>
                    </label>
                </div>

                <div id="box-plg-terdaftar">
                    <label for="plg-picker-trigger">Pelanggan terdaftar</label>
                    <input type="hidden" id="id_pelanggan" name="id_pelanggan" value="{{ old('id_pelanggan') }}">
                    <button type="button" id="plg-picker-trigger" class="prod-picker-trigger" aria-label="Cari dan pilih pelanggan terdaftar"></button>
                </div>

                <div id="box-plg-baru" style="display:none">
                    <div class="form-grid-2">
                        <div>
                            <label for="nama_baru">Nama pelanggan baru *</label>
                            <input id="nama_baru" name="nama_baru" type="text" value="{{ old('nama_baru') }}" placeholder="Nama pelanggan">
                        </div>
                        <div>
                            <label for="no_hp_baru">Nomor HP * (format 08)</label>
                            <input id="no_hp_baru" name="no_hp_baru" type="tel" value="{{ old('no_hp_baru') }}" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    <p class="muted" style="margin-top:8px;font-size:12px">
                        Pelanggan baru otomatis mendapat kata sandi sementara (tampil sekali) yang wajib diganti saat pertama kali masuk.
                    </p>
                </div>
            </section>

            {{-- Item Pesanan (Multi-Produk dengan Preview Gambar) --}}
            <section class="card" style="overflow:hidden">
                <div style="padding:16px 20px;border-bottom:1px solid #E3E6EB">
                    <h2 style="font-size:17px">Item pesanan (multi-produk)</h2>
                </div>
                <div class="table-wrap">
                    <table class="data-table" style="min-width:680px">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th style="width:135px">Ukuran</th>
                                <th style="width:95px">Jumlah</th>
                                <th style="width:120px">Subtotal</th>
                                <th style="width:56px"></th>
                            </tr>
                        </thead>
                        <tbody id="admin-items-body"></tbody>
                    </table>
                </div>
                <div style="padding:14px 20px;border-top:1px solid #E3E6EB;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px">
                    <button type="button" id="btn-add-admin-item" class="btn btn-s btn-sm">+ Tambah item</button>
                    <span class="muted" style="font-size:12px">Klik produk untuk melihat preview gambar saat memilih. Jumlah tidak boleh melebihi stok tersedia.</span>
                </div>
            </section>

            {{-- Desain & Catatan --}}
            <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:14px">
                <h2 style="font-size:17px">Desain &amp; catatan</h2>
                <div>
                    <label for="file_desain">File desain sablon (opsional · PNG, JPG, PDF · maks 10 MB)</label>
                    <input id="file_desain" name="file_desain" type="file" accept=".png,.jpg,.jpeg,.pdf">
                    <p class="muted" style="margin-top:4px;font-size:12px">Boleh dikosongkan untuk pesanan polos.</p>
                </div>
                <div>
                    <label for="catatan">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="2" placeholder="Contoh: logo di dada kiri, tulisan di punggung">{{ old('catatan') }}</textarea>
                </div>
            </section>

            {{-- Pembayaran --}}
            <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:8px">
                <h2 style="font-size:17px;margin-bottom:4px">Pembayaran</h2>
                <label class="opt-row">
                    <input type="radio" name="metode" value="tunai" {{ old('metode', 'tunai') === 'tunai' ? 'checked' : '' }} onchange="updateMetodeInfo()">
                    <span><strong>Tunai</strong>, dibayar langsung di toko</span>
                </label>
                <label class="opt-row">
                    <input type="radio" name="metode" value="transfer" {{ old('metode') === 'transfer' ? 'checked' : '' }} onchange="updateMetodeInfo()">
                    <span><strong>Transfer</strong>, pelanggan mengunggah bukti bayar nanti</span>
                </label>
                <label class="opt-row" id="wrap-konfirmasi-sekarang" style="margin-top:4px;color:#0B3B37">
                    <input type="checkbox" name="konfirmasi_sekarang" value="1" id="chk-konfirmasi" {{ old('konfirmasi_sekarang', '1') ? 'checked' : '' }} onchange="updateMetodeInfo()">
                    <span><strong>Konfirmasi pembayaran sekarang</strong> (stok langsung berkurang &amp; status menjadi Diverifikasi)</span>
                </label>
            </section>
        </div>

        {{-- Ringkasan Kanan --}}
        <aside class="card" style="padding:20px;display:flex;flex-direction:column;gap:16px;position:sticky;top:24px">
            <h2 style="font-size:18px">Ringkasan</h2>
            <div id="admin-ringkasan" style="display:flex;flex-direction:column;gap:12px;font-size:14px"></div>
            <div class="divider"></div>
            <div style="display:flex;justify-content:space-between;align-items:center">
                <span style="font-size:16px;font-weight:700">Total</span>
                <span id="admin-total" style="font-size:18px;font-weight:700;color:#0B3B37">Rp0</span>
            </div>
            <div id="box-info-metode" style="background:#E6F4F1;border-radius:8px;padding:12px 14px;font-size:13px;line-height:1.5;color:#0B3B37">
                Metode tunai dikonfirmasi sekarang, jadi status awal pesanan langsung Diverifikasi dan stok berkurang.
            </div>
            <button type="submit" class="btn btn-p btn-full">Simpan pesanan</button>
            <a href="{{ route('admin.pesanan.index') }}" class="btn btn-s btn-full">Batal</a>
        </aside>
    </div>
</form>
@endsection

@push('scripts')
<script>
const pelangganAdmin = @json($pelangganJson);
const katalogAdmin = @json($katalogJson);
const oldAdminItems = @json(old('items'));

const pelangganMap = {};
pelangganAdmin.forEach(plg => { pelangganMap[plg.id_pelanggan] = plg; });

const katalogMap = {};
katalogAdmin.forEach(p => { katalogMap[p.sku] = p; });

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function fmtRp(n) {
    return 'Rp' + Number(n || 0).toLocaleString('id-ID');
}

function renderThumbProdukHtml(p, boxPx, svgW, svgH) {
    const size = boxPx || 46;
    if (p && p.foto_url) {
        return `
            <div class="thumb-sm" style="width:${size}px;height:${size}px;border:1px solid #E3E6EB">
                <img src="${escHtml(p.foto_url)}" alt="${escHtml(p.nama_produk)}">
            </div>
        `;
    }

    const kat = String((p && p.kategori) || '').toLowerCase();
    const warnaRaw = String((p && p.warna) || '').toLowerCase();
    let fill = '#1F2937';
    let stroke = 'none';

    if (warnaRaw.includes('putih') || warnaRaw.includes('white')) {
        fill = '#FFFFFF';
        stroke = '#CBD0D8';
    } else if (warnaRaw.includes('navy') || warnaRaw.includes('biru')) {
        fill = '#1E3A5F';
    } else if (warnaRaw.includes('abu') || warnaRaw.includes('grey') || warnaRaw.includes('gray')) {
        fill = '#9CA3AF';
    } else if (warnaRaw.includes('merah') || warnaRaw.includes('maroon')) {
        fill = '#B91C1C';
    } else if (warnaRaw.includes('hijau') || warnaRaw.includes('army')) {
        fill = '#0F766E';
    } else if (warnaRaw.includes('kuning') || warnaRaw.includes('cream')) {
        fill = '#D97706';
    }

    let pathD = 'M40 8 L16 20 L4 44 L24 52 L30 44 V92 H90 V44 L96 52 L116 44 L104 20 L80 8 Q60 24 40 8Z';
    if (kat.includes('hoodie') || kat.includes('jaket')) {
        pathD = 'M38 6 L12 22 L4 70 L22 74 L28 44 V92 H92 V44 L98 74 L116 70 L108 22 L82 6 Q60 30 38 6Z';
    } else if (kat.includes('polo')) {
        pathD = 'M40 8 L16 20 L4 44 L24 52 L30 44 V92 H90 V44 L96 52 L116 44 L104 20 L80 8 L60 28 Z';
    }

    return `
        <div class="thumb-sm" style="width:${size}px;height:${size}px;border:1px solid #E3E6EB">
            <svg aria-hidden="true" width="${svgW || 30}" height="${svgH || 26}" viewBox="0 0 120 100">
                <path d="${pathD}" fill="${fill}" stroke="${stroke}" stroke-width="2"></path>
            </svg>
        </div>
    `;
}

function totalStokProduk(p) {
    return Object.values((p && p.stok) || {}).reduce((acc, v) => acc + Number(v || 0), 0);
}

function toggleModePelanggan() {
    const mode = document.querySelector('input[name="mode_pelanggan"]:checked')?.value || 'terdaftar';
    document.getElementById('box-plg-terdaftar').style.display = mode === 'terdaftar' ? 'block' : 'none';
    document.getElementById('box-plg-baru').style.display = mode === 'baru' ? 'block' : 'none';
    if (mode !== 'terdaftar' && typeof tutupPickerPelanggan === 'function') {
        tutupPickerPelanggan();
    }
}

function inisialNama(nama) {
    return String(nama || 'P')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map(w => (w[0] || '').toUpperCase())
        .join('') || 'P';
}

// Searchable Pelanggan Picker
const inpIdPelanggan = document.getElementById('id_pelanggan');
const plgTriggerBtn = document.getElementById('plg-picker-trigger');

const plgPickerMenu = document.createElement('div');
plgPickerMenu.className = 'prod-picker-popover';
plgPickerMenu.hidden = true;
plgPickerMenu.innerHTML = `
    <div style="padding:10px 10px 8px;border-bottom:1px solid #EEF0F3">
        <input type="text" id="plg-picker-search" placeholder="Cari nama, ID pelanggan, nomor HP, atau email..." style="height:36px;font-size:13px">
    </div>
    <div id="plg-picker-list" class="prod-picker-list"></div>
`;
document.body.appendChild(plgPickerMenu);

const plgSearchInp = plgPickerMenu.querySelector('#plg-picker-search');
const plgListEl = plgPickerMenu.querySelector('#plg-picker-list');

function renderSelectedPelanggan() {
    if (!plgTriggerBtn) return;
    const plg = pelangganMap[inpIdPelanggan.value];

    if (!plg) {
        plgTriggerBtn.innerHTML = `
            <div class="admin-avatar" style="width:38px;height:38px;background:#F3F4F6;border-color:#E3E6EB;color:#6B7280">?</div>
            <div style="flex:1;min-width:0;text-align:left">
                <div style="font-weight:500;font-size:13.5px;color:#4B5563">Cari &amp; pilih pelanggan terdaftar</div>
                <div class="muted" style="font-size:11.5px">Ketik nama, nomor HP, ID pelanggan, atau email</div>
            </div>
            <span class="muted" style="font-size:13px;padding:0 4px">▾</span>
        `;
        return;
    }

    const detailKontak = [plg.id_pelanggan, plg.no_hp, plg.email].filter(Boolean).join(' · ');
    plgTriggerBtn.innerHTML = `
        <div class="admin-avatar" style="width:40px;height:40px">${escHtml(inisialNama(plg.nama))}</div>
        <div style="flex:1;min-width:0;text-align:left">
            <div style="font-weight:600;font-size:13.5px;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                ${escHtml(plg.nama)}
            </div>
            <div class="muted" style="font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                ${escHtml(detailKontak)}
            </div>
        </div>
        <span class="muted" style="font-size:13px;padding:0 4px">▾</span>
    `;
}

function tutupPickerPelanggan() {
    plgPickerMenu.hidden = true;
}

function posisikanPickerPelanggan() {
    if (!plgTriggerBtn || plgPickerMenu.hidden) return;
    const rect = plgTriggerBtn.getBoundingClientRect();
    const width = Math.max(rect.width, 340);
    const maxLeft = Math.max(12, window.innerWidth - width - 12);
    const left = Math.min(Math.max(12, rect.left), maxLeft);

    plgPickerMenu.style.width = Math.min(width, window.innerWidth - 24) + 'px';
    plgPickerMenu.style.left = left + 'px';

    const spaceBelow = window.innerHeight - rect.bottom - 12;
    if (spaceBelow < 220 && rect.top > 240) {
        plgPickerMenu.style.top = 'auto';
        plgPickerMenu.style.bottom = (window.innerHeight - rect.top + 6) + 'px';
    } else {
        plgPickerMenu.style.bottom = 'auto';
        plgPickerMenu.style.top = (rect.bottom + 6) + 'px';
    }
}

function renderDaftarPickerPelanggan(keyword) {
    const q = String(keyword || '').trim().toLowerCase();
    const hasil = pelangganAdmin.filter(plg => {
        if (!q) return true;
        return plg.nama.toLowerCase().includes(q)
            || plg.id_pelanggan.toLowerCase().includes(q)
            || String(plg.no_hp || '').toLowerCase().includes(q)
            || String(plg.email || '').toLowerCase().includes(q);
    });

    if (hasil.length === 0) {
        plgListEl.innerHTML = `<div class="muted" style="padding:16px;text-align:center;font-size:13px">Pelanggan tidak ditemukan.</div>`;
        return;
    }

    plgListEl.innerHTML = hasil.map(plg => {
        const isCurrent = plg.id_pelanggan === inpIdPelanggan.value;
        const subInfo = [plg.id_pelanggan, plg.no_hp, plg.email].filter(Boolean).join(' · ');

        return `
            <button type="button" class="prod-picker-option ${isCurrent ? 'is-selected' : ''}" data-id="${escHtml(plg.id_pelanggan)}">
                <div class="admin-avatar" style="width:38px;height:38px">${escHtml(inisialNama(plg.nama))}</div>
                <div style="flex:1;min-width:0;text-align:left">
                    <div style="font-weight:600;font-size:13.5px;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        ${escHtml(plg.nama)}
                    </div>
                    <div class="muted" style="font-size:11.5px;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        ${escHtml(subInfo)}
                    </div>
                </div>
                ${isCurrent ? '<div style="font-size:11.5px;color:#0F766E;font-weight:600;flex:none">Dipilih ✓</div>' : ''}
            </button>
        `;
    }).join('');

    plgListEl.querySelectorAll('.prod-picker-option').forEach(btn => {
        btn.addEventListener('click', () => {
            inpIdPelanggan.value = btn.dataset.id;
            renderSelectedPelanggan();
            tutupPickerPelanggan();
        });
    });
}

if (plgTriggerBtn) {
    plgTriggerBtn.addEventListener('click', () => {
        if (!plgPickerMenu.hidden) {
            tutupPickerPelanggan();
            return;
        }
        tutupPickerProduk();
        plgSearchInp.value = '';
        renderDaftarPickerPelanggan('');
        plgPickerMenu.hidden = false;
        posisikanPickerPelanggan();
        plgSearchInp.focus();
    });
}

plgSearchInp.addEventListener('input', () => renderDaftarPickerPelanggan(plgSearchInp.value));

document.addEventListener('click', (e) => {
    if (plgPickerMenu.hidden) return;
    if (plgPickerMenu.contains(e.target)) return;
    if (plgTriggerBtn && plgTriggerBtn.contains(e.target)) return;
    tutupPickerPelanggan();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !plgPickerMenu.hidden) {
        tutupPickerPelanggan();
    }
});

window.addEventListener('scroll', posisikanPickerPelanggan, true);
window.addEventListener('resize', posisikanPickerPelanggan);
renderSelectedPelanggan();

function updateMetodeInfo() {
    const metode = document.querySelector('input[name="metode"]:checked')?.value || 'tunai';
    const wrap = document.getElementById('wrap-konfirmasi-sekarang');
    const chk = document.getElementById('chk-konfirmasi');
    const box = document.getElementById('box-info-metode');

    if (metode === 'tunai') {
        wrap.style.display = 'flex';
        if (chk.checked) {
            box.style.background = '#E6F4F1';
            box.style.color = '#0B3B37';
            box.textContent = 'Metode tunai dikonfirmasi sekarang, jadi status awal pesanan langsung Diverifikasi dan stok berkurang.';
        } else {
            box.style.background = '#F8F9FB';
            box.style.color = '#374151';
            box.textContent = 'Pembayaran tunai belum dikonfirmasi sekarang. Status awal pesanan adalah Menunggu pembayaran.';
        }
    } else {
        wrap.style.display = 'none';
        chk.checked = false;
        box.style.background = '#F8F9FB';
        box.style.color = '#374151';
        box.textContent = 'Metode transfer: status awal Menunggu pembayaran. Pelanggan dapat mengunggah bukti bayar di halaman Pesanan saya.';
    }
}

// Floating Visual Product Picker (menampilkan preview gambar saat memilih)
const pickerMenu = document.createElement('div');
pickerMenu.className = 'prod-picker-popover';
pickerMenu.hidden = true;
pickerMenu.innerHTML = `
    <div style="padding:10px 10px 8px;border-bottom:1px solid #EEF0F3">
        <input type="text" id="prod-picker-search" placeholder="Cari produk atau SKU..." style="height:36px;font-size:13px">
    </div>
    <div id="prod-picker-list" class="prod-picker-list"></div>
`;
document.body.appendChild(pickerMenu);

const pickerSearch = pickerMenu.querySelector('#prod-picker-search');
const pickerList = pickerMenu.querySelector('#prod-picker-list');
let activePickerCallback = null;
let activeTriggerBtn = null;
let activeSelectedSku = '';

function tutupPickerProduk() {
    pickerMenu.hidden = true;
    activePickerCallback = null;
    activeTriggerBtn = null;
}

function renderDaftarPickerProduk(keyword) {
    const q = String(keyword || '').trim().toLowerCase();
    const hasil = katalogAdmin.filter(p => {
        if (!q) return true;
        return p.nama_produk.toLowerCase().includes(q)
            || p.sku.toLowerCase().includes(q)
            || String(p.kategori || '').toLowerCase().includes(q)
            || String(p.warna || '').toLowerCase().includes(q);
    });

    if (hasil.length === 0) {
        pickerList.innerHTML = `<div class="muted" style="padding:16px;text-align:center;font-size:13px">Produk tidak ditemukan.</div>`;
        return;
    }

    pickerList.innerHTML = hasil.map(p => {
        const isCurrent = p.sku === activeSelectedSku;
        const totStok = totalStokProduk(p);
        const infoUkuran = Object.entries(p.stok || {})
            .filter(([, s]) => Number(s) > 0)
            .map(([u, s]) => `${u}:${s}`)
            .join(' · ');

        return `
            <button type="button" class="prod-picker-option ${isCurrent ? 'is-selected' : ''}" data-sku="${escHtml(p.sku)}">
                ${renderThumbProdukHtml(p, 46, 30, 26)}
                <div style="flex:1;min-width:0;text-align:left">
                    <div style="font-weight:600;font-size:13.5px;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        ${escHtml(p.nama_produk)}
                    </div>
                    <div class="muted" style="font-size:11.5px;margin-top:1px">
                        ${escHtml(p.sku)} · ${escHtml(p.kategori || '')} · ${escHtml(p.warna || '')}
                    </div>
                    <div style="font-size:11px;margin-top:2px;color:${totStok > 0 ? '#0F766E' : '#B42318'}">
                        ${totStok > 0 ? 'Stok: ' + escHtml(infoUkuran) : 'Stok habis'}
                    </div>
                </div>
                <div style="text-align:right;flex:none">
                    <div style="font-weight:700;font-size:13px;color:#0B3B37">${fmtRp(p.harga)}</div>
                    ${isCurrent ? '<div style="font-size:11px;color:#0F766E;font-weight:600">Dipilih ✓</div>' : ''}
                </div>
            </button>
        `;
    }).join('');

    pickerList.querySelectorAll('.prod-picker-option').forEach(optBtn => {
        optBtn.addEventListener('click', () => {
            const chosenSku = optBtn.dataset.sku;
            if (activePickerCallback) {
                activePickerCallback(chosenSku);
            }
            tutupPickerProduk();
        });
    });
}

function posisikanPickerMenu() {
    if (!activeTriggerBtn || pickerMenu.hidden) return;
    const rect = activeTriggerBtn.getBoundingClientRect();
    const width = Math.max(rect.width, 360);
    const maxLeft = Math.max(12, window.innerWidth - width - 12);
    const left = Math.min(Math.max(12, rect.left), maxLeft);

    pickerMenu.style.width = Math.min(width, window.innerWidth - 24) + 'px';
    pickerMenu.style.left = left + 'px';

    const spaceBelow = window.innerHeight - rect.bottom - 12;
    if (spaceBelow < 240 && rect.top > 260) {
        pickerMenu.style.top = 'auto';
        pickerMenu.style.bottom = (window.innerHeight - rect.top + 6) + 'px';
    } else {
        pickerMenu.style.bottom = 'auto';
        pickerMenu.style.top = (rect.bottom + 6) + 'px';
    }
}

function bukaPickerProduk(triggerBtn, currentSku, onSelect) {
    if (!pickerMenu.hidden && activeTriggerBtn === triggerBtn) {
        tutupPickerProduk();
        return;
    }

    activeTriggerBtn = triggerBtn;
    activeSelectedSku = currentSku;
    activePickerCallback = onSelect;
    pickerSearch.value = '';
    renderDaftarPickerProduk('');
    pickerMenu.hidden = false;
    posisikanPickerMenu();
    pickerSearch.focus();
}

pickerSearch.addEventListener('input', () => renderDaftarPickerProduk(pickerSearch.value));

document.addEventListener('click', (e) => {
    if (pickerMenu.hidden) return;
    if (pickerMenu.contains(e.target)) return;
    if (activeTriggerBtn && activeTriggerBtn.contains(e.target)) return;
    tutupPickerProduk();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !pickerMenu.hidden) {
        tutupPickerProduk();
    }
});

window.addEventListener('scroll', posisikanPickerMenu, true);
window.addEventListener('resize', posisikanPickerMenu);

// Baris Item Pesanan
const tbody = document.getElementById('admin-items-body');
const ringkasanEl = document.getElementById('admin-ringkasan');
const totalEl = document.getElementById('admin-total');
let idxCounter = 0;

function addItemRow(initSku, initUkuran, initJumlah) {
    if (katalogAdmin.length === 0) return;
    const idx = idxCounter++;
    const skuAwal = initSku && katalogMap[initSku] ? initSku : katalogAdmin[0].sku;

    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <input type="hidden" name="items[${idx}][sku]" class="a-sku" value="${escHtml(skuAwal)}">
            <button type="button" class="prod-picker-trigger" aria-label="Pilih produk"></button>
        </td>
        <td>
            <select name="items[${idx}][ukuran]" class="a-uk"></select>
            <div class="muted a-stok-hint" style="font-size:11px;margin-top:4px"></div>
        </td>
        <td><input type="number" name="items[${idx}][jumlah]" class="a-qty" min="1" value="${initJumlah || 1}"></td>
        <td class="a-sub" style="font-weight:600;white-space:nowrap">Rp0</td>
        <td><button type="button" class="btn btn-d btn-sm a-del">&times;</button></td>
    `;

    const inpSku = tr.querySelector('.a-sku');
    const triggerBtn = tr.querySelector('.prod-picker-trigger');
    const selUk = tr.querySelector('.a-uk');
    const hint = tr.querySelector('.a-stok-hint');
    const inpQty = tr.querySelector('.a-qty');
    const subTd = tr.querySelector('.a-sub');
    const btnDel = tr.querySelector('.a-del');

    function renderSelectedPreview() {
        const p = katalogMap[inpSku.value];
        if (!p) return;
        triggerBtn.innerHTML = `
            ${renderThumbProdukHtml(p, 46, 30, 26)}
            <div style="flex:1;min-width:0;text-align:left">
                <div style="font-weight:600;font-size:13.5px;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    ${escHtml(p.nama_produk)}
                </div>
                <div class="muted" style="font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    ${escHtml(p.sku)} · ${escHtml(p.warna || '')} · ${fmtRp(p.harga)}
                </div>
            </div>
            <span class="muted" style="font-size:13px;padding:0 4px">▾</span>
        `;
    }

    function populateSizes(preferUk) {
        const p = katalogMap[inpSku.value];
        selUk.innerHTML = '';
        let firstAvail = null;
        const daftarUkuran = Object.keys((p && p.stok) || {});

        if (daftarUkuran.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Belum ada stok';
            opt.disabled = true;
            selUk.appendChild(opt);
            syncRow();
            return;
        }

        daftarUkuran.forEach(uk => {
            const st = Number(p.stok[uk] || 0);
            const opt = document.createElement('option');
            opt.value = uk;
            opt.textContent = st > 0 ? `${uk} (${st})` : `${uk} (habis)`;
            opt.disabled = st <= 0;
            if (st > 0 && !firstAvail) firstAvail = uk;
            selUk.appendChild(opt);
        });

        if (preferUk && Number(p.stok[preferUk] || 0) > 0) {
            selUk.value = preferUk;
        } else if (firstAvail) {
            selUk.value = firstAvail;
        }
        syncRow();
    }

    function syncRow() {
        const p = katalogMap[inpSku.value];
        const uk = selUk.value;
        const st = uk ? Number((p.stok && p.stok[uk]) || 0) : 0;
        inpQty.max = st > 0 ? st : 1;
        let q = parseInt(inpQty.value, 10) || 1;
        if (st > 0 && q > st) {
            q = st;
            inpQty.value = st;
        }
        hint.textContent = uk ? `Stok ${uk}: ${st}` : 'Ukuran belum diatur';
        subTd.textContent = fmtRp(q * p.harga);
        refreshSummary();
    }

    triggerBtn.addEventListener('click', () => {
        bukaPickerProduk(triggerBtn, inpSku.value, (newSku) => {
            inpSku.value = newSku;
            renderSelectedPreview();
            populateSizes(null);
        });
    });

    selUk.addEventListener('change', syncRow);
    inpQty.addEventListener('input', syncRow);
    btnDel.addEventListener('click', () => {
        if (tbody.querySelectorAll('tr').length <= 1) return;
        tr.remove();
        refreshSummary();
    });

    tbody.appendChild(tr);
    renderSelectedPreview();
    populateSizes(initUkuran || null);
}

function refreshSummary() {
    const rows = Array.from(tbody.querySelectorAll('tr'));
    let total = 0;
    const html = [];

    rows.forEach(tr => {
        const p = katalogMap[tr.querySelector('.a-sku').value];
        if (!p) return;
        const uk = tr.querySelector('.a-uk').value || '-';
        const q = parseInt(tr.querySelector('.a-qty').value, 10) || 0;
        const sub = q * p.harga;
        total += sub;
        html.push(`
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                <div style="display:flex;align-items:center;gap:10px;min-width:0">
                    ${renderThumbProdukHtml(p, 38, 24, 21)}
                    <div style="min-width:0">
                        <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${escHtml(p.nama_produk)}</div>
                        <div class="muted" style="font-size:12px">${escHtml(uk)} × ${q} · ${fmtRp(p.harga)}</div>
                    </div>
                </div>
                <div style="font-weight:600;white-space:nowrap">${fmtRp(sub)}</div>
            </div>
        `);
        tr.querySelector('.a-del').style.visibility = rows.length > 1 ? 'visible' : 'hidden';
    });

    ringkasanEl.innerHTML = html.join('');
    totalEl.textContent = fmtRp(total);
}

document.getElementById('btn-add-admin-item').addEventListener('click', () => addItemRow(null, null, 1));

toggleModePelanggan();
updateMetodeInfo();

if (Array.isArray(oldAdminItems) && oldAdminItems.length > 0) {
    oldAdminItems.forEach(it => addItemRow(it.sku, it.ukuran, it.jumlah));
} else {
    addItemRow(null, null, 1);
}
</script>
@endpush
