<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    public const STATUS_MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';

    public const STATUS_DIVERIFIKASI = 'diverifikasi';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id_pesanan',
        'id_pelanggan',
        'id_admin',
        'tanggal_pesan',
        'file_desain',
        'catatan',
        'total_harga',
        'status',
        'catatan_pembatalan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'datetime',
            'total_harga' => 'integer',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pesanan', 'id_pesanan')
            ->orderByDesc('id_pembayaran');
    }

    public function pembayaranTerbaru(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_pesanan', 'id_pesanan')
            ->latestOfMany('id_pembayaran');
    }

    public function bisaDibatalkanPelanggan(): bool
    {
        return $this->status === self::STATUS_MENUNGGU_PEMBAYARAN;
    }

    public function bisaDibatalkanAdmin(): bool
    {
        return in_array($this->status, [
            self::STATUS_MENUNGGU_PEMBAYARAN,
            self::STATUS_DIVERIFIKASI,
            self::STATUS_DIPROSES,
        ], true);
    }

    public function sudahKurangiStok(): bool
    {
        return in_array($this->status, [
            self::STATUS_DIVERIFIKASI,
            self::STATUS_DIPROSES,
            self::STATUS_SELESAI,
        ], true);
    }
}
