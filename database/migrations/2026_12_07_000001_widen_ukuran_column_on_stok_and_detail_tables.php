<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_katalog', function (Blueprint $table): void {
            $table->string('ukuran', 20)->change();
        });

        Schema::table('detail_pesanan', function (Blueprint $table): void {
            $table->string('ukuran', 20)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stok_katalog', function (Blueprint $table): void {
            $table->string('ukuran', 5)->change();
        });

        Schema::table('detail_pesanan', function (Blueprint $table): void {
            $table->string('ukuran', 5)->change();
        });
    }
};
