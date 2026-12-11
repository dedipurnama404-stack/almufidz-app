<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function desain(string $id_pesanan): StreamedResponse
    {
        $pesanan = Pesanan::findOrFail($id_pesanan);

        $this->authorizeOwnerOrAdmin($pesanan->id_pelanggan);

        abort_if(! $pesanan->file_desain || ! Storage::disk('local')->exists($pesanan->file_desain), 404);

        if (request()->boolean('unduh')) {
            return Storage::disk('local')->download($pesanan->file_desain);
        }

        return Storage::disk('local')->response($pesanan->file_desain);
    }

    public function bukti(int $id_pembayaran): StreamedResponse
    {
        $pembayaran = Pembayaran::with('pesanan')->findOrFail($id_pembayaran);

        abort_if(! $pembayaran->pesanan, 404);
        $this->authorizeOwnerOrAdmin($pembayaran->pesanan->id_pelanggan);

        abort_if(! $pembayaran->bukti_bayar || ! Storage::disk('local')->exists($pembayaran->bukti_bayar), 404);

        if (request()->boolean('unduh')) {
            return Storage::disk('local')->download($pembayaran->bukti_bayar);
        }

        return Storage::disk('local')->response($pembayaran->bukti_bayar);
    }

    private function authorizeOwnerOrAdmin(string $idPelanggan): void
    {
        if (Auth::guard('admin')->check()) {
            return;
        }

        $pelanggan = Auth::guard('pelanggan')->user();

        abort_unless($pelanggan && $pelanggan->id_pelanggan === $idPelanggan, 403);
    }
}
