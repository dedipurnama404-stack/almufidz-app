<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Support\FormatHelper;
use App\Support\KodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PelangganAdminController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Pelanggan::query()
            ->withCount('pesanan')
            ->orderBy('id_pelanggan');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhere('no_hp', 'like', "%{$cari}%")
                    ->orWhere('id_pelanggan', 'like', "%{$cari}%");
            });
        }

        if (in_array($statusFilter, ['aktif', 'nonaktif'], true)) {
            $query->where('status', $statusFilter);
        }

        $pelangganList = $query->get();
        $totalSemua = Pelanggan::count();

        return view('admin.pelanggan.index', [
            'pelangganList' => $pelangganList,
            'totalSemua' => $totalSemua,
            'cari' => $cari,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $noHpNormal = FormatHelper::normalisasiNoHp((string) $request->input('no_hp', ''));
        $emailNormal = trim((string) $request->input('email', ''));

        $request->merge([
            'no_hp' => $noHpNormal,
            'email' => $emailNormal !== '' ? strtolower($emailNormal) : null,
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/', 'unique:pelanggan,no_hp'],
            'email' => ['nullable', 'email', 'max:150', 'unique:pelanggan,email'],
            'alamat' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Nama lengkap pelanggan wajib diisi.',
            'no_hp.required' => 'Nomor HP pelanggan wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus berawalan 08 (10–15 digit).',
            'no_hp.unique' => 'Nomor HP tersebut sudah terdaftar.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
        ]);

        $tempPw = KodeGenerator::passwordSementara();

        $pelanggan = DB::transaction(function () use ($validated, $tempPw) {
            return Pelanggan::create([
                'id_pelanggan' => KodeGenerator::nextPelangganId(),
                'nama' => trim($validated['nama']),
                'no_hp' => $validated['no_hp'],
                'email' => $validated['email'],
                'alamat' => isset($validated['alamat']) && trim((string) $validated['alamat']) !== ''
                    ? trim((string) $validated['alamat'])
                    : null,
                'password' => $tempPw,
                'wajib_ganti_password' => true,
                'status' => 'aktif',
            ]);
        });

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('temp_password', [
                'id' => $pelanggan->id_pelanggan,
                'nama' => $pelanggan->nama,
                'no_hp' => $pelanggan->no_hp,
                'password' => $tempPw,
            ])
            ->with('success', "Pelanggan {$pelanggan->nama} ({$pelanggan->id_pelanggan}) berhasil ditambahkan.");
    }

    public function resetPassword(string $id_pelanggan): RedirectResponse
    {
        $pelanggan = Pelanggan::findOrFail($id_pelanggan);
        $tempPw = KodeGenerator::passwordSementara();

        $pelanggan->password = $tempPw;
        $pelanggan->wajib_ganti_password = true;
        $pelanggan->save();

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('temp_password', [
                'id' => $pelanggan->id_pelanggan,
                'nama' => $pelanggan->nama,
                'no_hp' => $pelanggan->no_hp,
                'password' => $tempPw,
            ]);
    }

    public function toggleStatus(string $id_pelanggan): RedirectResponse
    {
        $pelanggan = Pelanggan::findOrFail($id_pelanggan);
        $pelanggan->status = $pelanggan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $pelanggan->save();

        $teks = $pelanggan->status === 'aktif' ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', "Akun {$pelanggan->nama} ({$pelanggan->id_pelanggan}) berhasil {$teks}.");
    }
}
