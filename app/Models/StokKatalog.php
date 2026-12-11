<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokKatalog extends Model
{
    protected $table = 'stok_katalog';

    protected $primaryKey = 'id_stok';

    protected $fillable = [
        'sku',
        'ukuran',
        'stok',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
        ];
    }

    public function katalog(): BelongsTo
    {
        return $this->belongsTo(Katalog::class, 'sku', 'sku');
    }
}
