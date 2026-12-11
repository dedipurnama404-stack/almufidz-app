<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_katalog', function (Blueprint $table) {
            $table->id('id_stok');
            $table->string('sku', 20);
            $table->string('ukuran', 5);
            $table->unsignedInteger('stok')->default(0);
            $table->timestamps();

            $table->unique(['sku', 'ukuran']);
            $table->foreign('sku')
                ->references('sku')
                ->on('katalog')
                ->onUpdate('cascade')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_katalog');
    }
};
