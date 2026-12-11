<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Support\FormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function edit(): View
    {
        return view('pelanggan.edit-akun', [
            'pelanggan' => Auth::guard('pelanggan')->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $noHpNormal = FormatHelper::normalisasiNoHp((string) $request->input('no_hp', ''));
        $emailNormal = trim((string) $request->input('email', ''));

        $request->merge([
            'no_hp' => $noHpNormal,
            'email' => $emailNormal !== '' ? strtolower($emailNormal) : null,
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => [
                'required',
                'string',
                'regex:/^08[0-9]{8,13}$/',
                Rule::unique('pelanggan', 'no_hp')->ignore($pelanggan->id_pelanggan, 'id_pelanggan'),
            ],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('pelanggan', 'email')->ignore($pelanggan->id_pelanggan, 'id_pelanggan'),
            ],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'no_hp.required' => 'Nomor telepon/WhatsApp wajib diisi.',
            'no_hp.regex' => 'Nomor telepon/WhatsApp harus berawalan 08 (10–15 digit angka).',
            'no_hp.unique' => 'Nomor telepon/WhatsApp tersebut sudah digunakan akun lain.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan akun lain.',
        ]);

        $pelanggan->update([
            'nama' => trim($validated['nama']),
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'],
        ]);

        return redirect()
            ->route('pelanggan.akun.edit')
            ->with('success', 'Data akun berhasil diperbarui.');
    }
}
