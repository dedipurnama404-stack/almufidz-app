<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Katalog extends Model
{
    protected $table = 'katalog';

    protected $primaryKey = 'sku';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'sku',
        'nama_produk',
        'kategori',
        'bahan',
        'warna',
        'deskripsi',
        'harga',
        'foto',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
        ];
    }

    public function stok(): HasMany
    {
        return $this->hasMany(StokKatalog::class, 'sku', 'sku');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'sku', 'sku');
    }

    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('status', 'tampil');
    }

    public function sudahPernahDipesan(): bool
    {
        return $this->detailPesanan()->exists();
    }

    /**
     * Return stock keyed by this product's actual registered sizes in natural clothing order.
     *
     * @return array<string, int>
     */
    public function stokPerUkuran(): array
    {
        $urutanStandar = [
            'XS' => 1,
            'S' => 2,
            'M' => 3,
            'L' => 4,
            'XL' => 5,
            'XXL' => 6,
            '2XL' => 7,
            'XXXL' => 8,
            '3XL' => 9,
            '4XL' => 10,
            '5XL' => 11,
            'ALL SIZE' => 12,
            'ALLSIZE' => 13,
        ];

        $items = $this->relationLoaded('stok') ? $this->stok : $this->stok()->get();

        $sorted = $items->sort(function (StokKatalog $a, StokKatalog $b) use ($urutanStandar): int {
            $rankA = $urutanStandar[strtoupper($a->ukuran)] ?? 999;
            $rankB = $urutanStandar[strtoupper($b->ukuran)] ?? 999;

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            return strnatcasecmp($a->ukuran, $b->ukuran);
        });

        $map = [];
        foreach ($sorted as $item) {
            $map[$item->ukuran] = (int) $item->stok;
        }

        return $map;
    }
}
