<?php

namespace App\Support;

use App\Models\Pesanan;
use Illuminate\Support\Carbon;

class GrafikPenjualan
{
    public const MODE_HARIAN = 'harian';

    public const MODE_MINGGUAN = 'mingguan';

    public const MODE_BULANAN = 'bulanan';

    private const MAKS_BATANG = 60;

    private const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Build bar-chart series of confirmed revenue, order count, and pieces sold per period bucket.
     *
     * @return array{
     *     mode: string,
     *     judul_periode: string,
     *     items: list<array{label: string, keterangan: string, pendapatan: int, pesanan: int, pcs: int}>,
     *     maks_pendapatan: int,
     *     maks_pesanan: int,
     *     total_pendapatan: int,
     *     total_pesanan: int,
     *     total_pcs: int
     * }
     */
    public static function buat(string $mode, ?Carbon $awal = null, ?Carbon $akhir = null): array
    {
        $mode = in_array($mode, [self::MODE_HARIAN, self::MODE_MINGGUAN, self::MODE_BULANAN], true)
            ? $mode
            : self::MODE_MINGGUAN;

        $akhir = ($akhir ?? now())->copy();
        $awal = ($awal ?? self::awalBawaan($mode, $akhir))->copy();

        $awal = self::awalBucket($mode, $awal);
        $akhirBucket = self::awalBucket($mode, $akhir);

        $jumlahBucket = self::selisihBucket($mode, $awal, $akhirBucket) + 1;
        if ($jumlahBucket > self::MAKS_BATANG) {
            $awal = self::geserBucket($mode, $akhirBucket->copy(), -(self::MAKS_BATANG - 1));
        }

        $buckets = [];
        $kursor = $awal->copy();
        while ($kursor->lte($akhirBucket)) {
            $buckets[self::kunciBucket($mode, $kursor)] = [
                'label' => self::labelBucket($mode, $kursor),
                'keterangan' => self::keteranganBucket($mode, $kursor),
                'pendapatan' => 0,
                'pesanan' => 0,
                'pcs' => 0,
            ];
            $kursor = self::geserBucket($mode, $kursor, 1);
        }

        $pesananList = Pesanan::query()
            ->whereIn('status', [
                Pesanan::STATUS_DIVERIFIKASI,
                Pesanan::STATUS_DIPROSES,
                Pesanan::STATUS_SELESAI,
            ])
            ->whereBetween('tanggal_pesan', [$awal, $akhir->copy()->endOfDay()])
            ->withSum('detail as total_pcs', 'jumlah')
            ->get();

        foreach ($pesananList as $pesanan) {
            $kunci = self::kunciBucket($mode, self::awalBucket($mode, $pesanan->tanggal_pesan->copy()));
            if (! isset($buckets[$kunci])) {
                continue;
            }
            $buckets[$kunci]['pendapatan'] += (int) $pesanan->total_harga;
            $buckets[$kunci]['pesanan']++;
            $buckets[$kunci]['pcs'] += (int) ($pesanan->total_pcs ?? 0);
        }

        $items = array_values($buckets);

        return [
            'mode' => $mode,
            'judul_periode' => match ($mode) {
                self::MODE_HARIAN => 'per hari',
                self::MODE_BULANAN => 'per bulan',
                default => 'per minggu',
            },
            'items' => $items,
            'maks_pendapatan' => (int) max(array_column($items, 'pendapatan') ?: [0]),
            'maks_pesanan' => (int) max(array_column($items, 'pesanan') ?: [0]),
            'total_pendapatan' => (int) array_sum(array_column($items, 'pendapatan')),
            'total_pesanan' => (int) array_sum(array_column($items, 'pesanan')),
            'total_pcs' => (int) array_sum(array_column($items, 'pcs')),
        ];
    }

    /**
     * Shorten a rupiah amount for bar labels, e.g. 1.250.000 becomes "1,3 jt".
     */
    public static function rupiahSingkat(int $nominal): string
    {
        if ($nominal >= 1_000_000_000) {
            return rtrim(rtrim(number_format($nominal / 1_000_000_000, 1, ',', '.'), '0'), ',').' M';
        }

        if ($nominal >= 1_000_000) {
            return rtrim(rtrim(number_format($nominal / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }

        if ($nominal >= 1_000) {
            return number_format($nominal / 1_000, 0, ',', '.').' rb';
        }

        return (string) $nominal;
    }

    private static function awalBawaan(string $mode, Carbon $akhir): Carbon
    {
        return match ($mode) {
            self::MODE_HARIAN => $akhir->copy()->subDays(13),
            self::MODE_BULANAN => $akhir->copy()->subMonthsNoOverflow(11),
            default => $akhir->copy()->subWeeks(7),
        };
    }

    private static function awalBucket(string $mode, Carbon $tanggal): Carbon
    {
        return match ($mode) {
            self::MODE_HARIAN => $tanggal->copy()->startOfDay(),
            self::MODE_BULANAN => $tanggal->copy()->startOfMonth(),
            default => $tanggal->copy()->startOfWeek(Carbon::MONDAY),
        };
    }

    private static function geserBucket(string $mode, Carbon $tanggal, int $langkah): Carbon
    {
        return match ($mode) {
            self::MODE_HARIAN => $tanggal->copy()->addDays($langkah),
            self::MODE_BULANAN => $tanggal->copy()->addMonthsNoOverflow($langkah),
            default => $tanggal->copy()->addWeeks($langkah),
        };
    }

    private static function selisihBucket(string $mode, Carbon $awal, Carbon $akhir): int
    {
        return match ($mode) {
            self::MODE_HARIAN => (int) $awal->diffInDays($akhir),
            self::MODE_BULANAN => (($akhir->year - $awal->year) * 12) + ($akhir->month - $awal->month),
            default => (int) floor($awal->diffInDays($akhir) / 7),
        };
    }

    private static function kunciBucket(string $mode, Carbon $tanggal): string
    {
        return $mode === self::MODE_BULANAN ? $tanggal->format('Y-m') : $tanggal->format('Y-m-d');
    }

    private static function labelBucket(string $mode, Carbon $tanggal): string
    {
        return match ($mode) {
            self::MODE_BULANAN => self::BULAN[$tanggal->month].' '.$tanggal->format('y'),
            default => $tanggal->day.' '.self::BULAN[$tanggal->month],
        };
    }

    private static function keteranganBucket(string $mode, Carbon $tanggal): string
    {
        return match ($mode) {
            self::MODE_HARIAN => $tanggal->day.' '.self::BULAN[$tanggal->month].' '.$tanggal->year,
            self::MODE_BULANAN => self::BULAN[$tanggal->month].' '.$tanggal->year,
            default => 'Minggu '.$tanggal->day.' '.self::BULAN[$tanggal->month]
                .' – '.$tanggal->copy()->endOfWeek(Carbon::SUNDAY)->day.' '.self::BULAN[$tanggal->copy()->endOfWeek(Carbon::SUNDAY)->month]
                .' '.$tanggal->copy()->endOfWeek(Carbon::SUNDAY)->year,
        };
    }
}
