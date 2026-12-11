<?php

namespace App\Support;

use Carbon\CarbonInterface;

class FormatHelper
{
    /**
     * Normalisasi nomor HP ke satu format digit bersih berawalan 08.
     */
    public static function normalisasiNoHp(string $input): string
    {
        $digits = preg_replace('/[^0-9+]/', '', trim($input)) ?? '';

        if (str_starts_with($digits, '+62')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '0'.$digits;
        }

        return preg_replace('/[^0-9]/', '', $digits) ?? '';
    }

    public static function rupiah(int|float $nominal): string
    {
        return 'Rp'.number_format((float) $nominal, 0, ',', '.');
    }

    public static function tanggal(?CarbonInterface $tanggal, bool $denganJam = false): string
    {
        if (! $tanggal) {
            return '—';
        }

        $bulan = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $teks = $tanggal->day.' '.$bulan[$tanggal->month].' '.$tanggal->year;

        if ($denganJam) {
            $teks .= ', '.$tanggal->format('H.i');
        }

        return $teks;
    }
}
