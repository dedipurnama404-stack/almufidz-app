<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->string('id_pesanan', 15)->primary();
            $table->char('id_pelanggan', 8);
            $table->char('id_admin', 6)->nullable();
            $table->dateTime('tanggal_pesan');
            $table->string('file_desain', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedInteger('total_harga');
            $table->enum('status', [
                'menunggu_pembayaran',
                'diverifikasi',
                'diproses',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_pembayaran');
            $table->text('catatan_pembatalan')->nullable();
            $table->timestamps();

            $table->foreign('id_pelanggan')
                ->references('id_pelanggan')
                ->on('pelanggan')
                ->onDelete('restrict');

            $table->foreign('id_admin')
                ->references('id_admin')
                ->on('admin')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
