@php
    $kat = strtolower((string) ($produk->kategori ?? ''));
    $warnaRaw = strtolower((string) ($produk->warna ?? ''));
    $fill = '#1F2937';
    $stroke = 'none';

    if (str_contains($warnaRaw, 'putih') || str_contains($warnaRaw, 'white')) {
        $fill = '#FFFFFF';
        $stroke = '#CBD0D8';
    } elseif (str_contains($warnaRaw, 'navy') || str_contains($warnaRaw, 'biru')) {
        $fill = '#1E3A5F';
    } elseif (str_contains($warnaRaw, 'abu') || str_contains($warnaRaw, 'grey') || str_contains($warnaRaw, 'gray')) {
        $fill = '#9CA3AF';
    } elseif (str_contains($warnaRaw, 'merah') || str_contains($warnaRaw, 'maroon')) {
        $fill = '#B91C1C';
    } elseif (str_contains($warnaRaw, 'hijau') || str_contains($warnaRaw, 'army')) {
        $fill = '#0F766E';
    } elseif (str_contains($warnaRaw, 'kuning') || str_contains($warnaRaw, 'cream')) {
        $fill = '#D97706';
    }
@endphp

@if ($produk->foto)
    <img src="{{ asset('storage/' . $produk->foto) }}" alt="{{ $produk->nama_produk }}">
@elseif (str_contains($kat, 'hoodie') || str_contains($kat, 'jaket'))
    <svg aria-hidden="true" width="{{ $w ?? 116 }}" height="{{ $h ?? 98 }}" viewBox="0 0 120 100">
        <path d="M38 6 L12 22 L4 70 L22 74 L28 44 V92 H92 V44 L98 74 L116 70 L108 22 L82 6 Q60 30 38 6Z" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2"></path>
    </svg>
@elseif (str_contains($kat, 'polo'))
    <svg aria-hidden="true" width="{{ $w ?? 116 }}" height="{{ $h ?? 98 }}" viewBox="0 0 120 100">
        <path d="M40 8 L16 20 L4 44 L24 52 L30 44 V92 H90 V44 L96 52 L116 44 L104 20 L80 8 L60 28 Z" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2"></path>
    </svg>
@else
    <svg aria-hidden="true" width="{{ $w ?? 116 }}" height="{{ $h ?? 98 }}" viewBox="0 0 120 100">
        <path d="M40 8 L16 20 L4 44 L24 52 L30 44 V92 H90 V44 L96 52 L116 44 L104 20 L80 8 Q60 24 40 8Z" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="2"></path>
    </svg>
@endif
