<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('katalog', function (Blueprint $table) {
            $table->string('sku', 20)->primary();
            $table->string('nama_produk', 150);
            $table->string('kategori', 50);
            $table->string('bahan', 50);
            $table->string('warna', 30);
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('harga');
            $table->string('foto', 255)->nullable();
            $table->enum('status', ['tampil', 'disembunyikan'])->default('tampil');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('katalog');
    }
};
