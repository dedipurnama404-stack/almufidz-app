{{--
    Diagram batang penjualan.
    Parameter: $grafik (hasil GrafikPenjualan::buat), $modeOpsi (array mode => label),
    $routeGrafik (nama route), $queryGrafik (query string lain yang dipertahankan), $idGrafik (id unik).
--}}
@php
    use App\Support\FormatHelper;
    use App\Support\GrafikPenjualan;

    $idGrafik = $idGrafik ?? 'grafik-penjualan';
    $queryGrafik = $queryGrafik ?? [];
    $jumlahBatang = count($grafik['items']);
    $langkahLabel = max(1, (int) ceil($jumlahBatang / 12));
    $padat = $jumlahBatang > 16;
    $kosong = $grafik['total_pesanan'] === 0;
@endphp

<div class="chart-card" id="{{ $idGrafik }}">
    <div class="chart-head">
        <div>
            <h2 style="font-size:17px">Grafik penjualan {{ $grafik['judul_periode'] }}</h2>
            <p class="muted" style="font-size:12.5px;margin-top:3px">
                Total <strong style="color:#0B3B37">{{ FormatHelper::rupiah($grafik['total_pendapatan']) }}</strong>
                dari <strong>{{ $grafik['total_pesanan'] }}</strong> pesanan terbayar ·
                <strong>{{ number_format($grafik['total_pcs'], 0, ',', '.') }}</strong> pcs.
                Arahkan kursor ke batang untuk melihat detailnya.
            </p>
        </div>

        <div class="chart-controls no-print">
            <div class="seg-group" role="group" aria-label="Pilih data grafik">
                <button type="button" class="seg-btn is-on" data-chart-target="{{ $idGrafik }}" data-metrik="pendapatan">Pendapatan</button>
                <button type="button" class="seg-btn" data-chart-target="{{ $idGrafik }}" data-metrik="pesanan">Jumlah pesanan</button>
            </div>

            <div class="seg-group" role="group" aria-label="Pilih periode grafik">
                @foreach ($modeOpsi as $modeKey => $modeLabel)
                    <a
                        class="seg-btn {{ $grafik['mode'] === $modeKey ? 'is-on' : '' }}"
                        href="{{ route($routeGrafik, array_merge($queryGrafik, ['grafik' => $modeKey])) }}#{{ $idGrafik }}"
                    >{{ $modeLabel }}</a>
                @endforeach
            </div>
        </div>
    </div>

    @foreach (['pendapatan', 'pesanan'] as $metrik)
        @php
            $maks = $metrik === 'pendapatan' ? $grafik['maks_pendapatan'] : $grafik['maks_pesanan'];
        @endphp
        <div class="bar-chart {{ $padat ? 'is-padat' : '' }}" data-chart-id="{{ $idGrafik }}" data-metrik="{{ $metrik }}" @if ($metrik !== 'pendapatan') hidden @endif>
            <div class="bar-plot">
                @foreach ($grafik['items'] as $i => $item)
                    @php
                        $nilai = $item[$metrik];
                        $tinggi = $maks > 0 && $nilai > 0 ? max(3, (int) round(($nilai / $maks) * 100)) : 0;
                        $teksNilai = $metrik === 'pendapatan' ? GrafikPenjualan::rupiahSingkat($nilai) : (string) $nilai;
                        $tooltip = $item['keterangan'].' — '.FormatHelper::rupiah($item['pendapatan']).' · '.$item['pesanan'].' pesanan · '.$item['pcs'].' pcs';
                    @endphp
                    <div class="bar-col" title="{{ $tooltip }}">
                        <div class="bar-track">
                            @if ($nilai > 0)
                                <span class="bar-value">{{ $teksNilai }}</span>
                            @endif
                            <div class="bar-fill" style="height:{{ $tinggi }}%"></div>
                        </div>
                        <div class="bar-label" style="{{ $i % $langkahLabel !== 0 ? 'visibility:hidden' : '' }}">{{ $item['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    @if ($kosong)
        <p class="muted" style="font-size:13px;text-align:center;margin-top:-4px">
            Belum ada pesanan yang sudah dibayar pada rentang waktu ini.
        </p>
    @endif
</div>

@once
    @push('scripts')
        <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-chart-target][data-metrik]');
            if (!btn) return;
            const id = btn.dataset.chartTarget;
            const metrik = btn.dataset.metrik;

            document.querySelectorAll('[data-chart-target="' + id + '"][data-metrik]').forEach(b => {
                b.classList.toggle('is-on', b.dataset.metrik === metrik);
            });
            document.querySelectorAll('.bar-chart[data-chart-id="' + id + '"]').forEach(c => {
                c.hidden = c.dataset.metrik !== metrik;
            });
        });
        </script>
    @endpush
@endonce
