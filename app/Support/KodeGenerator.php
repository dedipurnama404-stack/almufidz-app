<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class KodeGenerator
{
    public static function nextAdminId(): string
    {
        $last = Admin::query()
            ->where('id_admin', 'like', 'ADM%')
            ->lockForUpdate()
            ->orderByDesc('id_admin')
            ->value('id_admin');

        $nextNumber = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'ADM'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public static function nextPelangganId(): string
    {
        $last = Pelanggan::query()
            ->where('id_pelanggan', 'like', 'PLG%')
            ->lockForUpdate()
            ->orderByDesc('id_pelanggan')
            ->value('id_pelanggan');

        $nextNumber = $last ? ((int) substr($last, 3)) + 1 : 1;

        return 'PLG'.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
    }

    public static function nextPesananId(?CarbonInterface $tanggal = null): string
    {
        $waktu = $tanggal ?? Carbon::now();
        $prefix = 'PSN-'.$waktu->format('ym').'-';

        $last = Pesanan::query()
            ->where('id_pesanan', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id_pesanan')
            ->value('id_pesanan');

        $nextNumber = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public static function passwordSementara(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $part1 = '';
        $part2 = '';
        $max = strlen($chars) - 1;

        for ($i = 0; $i < 4; $i++) {
            $part1 .= $chars[random_int(0, $max)];
            $part2 .= $chars[random_int(0, $max)];
        }

        return $part1.'-'.$part2;
    }
}
