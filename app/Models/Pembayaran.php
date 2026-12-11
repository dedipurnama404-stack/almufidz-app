<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    public const METODE_TRANSFER = 'transfer';

    public const METODE_TUNAI = 'tunai';

    public const VERIFIKASI_MENUNGGU = 'menunggu';

    public const VERIFIKASI_DITERIMA = 'diterima';

    public const VERIFIKASI_DITOLAK = 'ditolak';

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_pesanan',
        'id_admin',
        'nominal',
        'metode',
        'bukti_bayar',
        'status_verifikasi',
        'catatan_admin',
        'tanggal_bayar',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'tanggal_bayar' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }
}
