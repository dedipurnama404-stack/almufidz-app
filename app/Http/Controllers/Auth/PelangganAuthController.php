<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Support\FormatHelper;
use App\Support\KodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PelangganAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('pelanggan')->check()) {
            $pelanggan = Auth::guard('pelanggan')->user();

            return $pelanggan->wajib_ganti_password
                ? redirect()->route('pelanggan.ganti-password')
                : redirect()->route('pelanggan.katalog');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identitas' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'identitas.required' => 'Email atau nomor HP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identitas = trim($validated['identitas']);

        if (str_contains($identitas, '@')) {
            $pelanggan = Pelanggan::where('email', strtolower($identitas))->first();
        } else {
            $noHp = FormatHelper::normalisasiNoHp($identitas);
            $pelanggan = $noHp !== ''
                ? Pelanggan::where('no_hp', $noHp)->first()
                : null;
        }

        if (! $pelanggan || ! Hash::check($validated['password'], $pelanggan->password)) {
            return back()
                ->withInput($request->only('identitas', 'remember'))
                ->withErrors(['identitas' => 'Email/nomor HP atau kata sandi tidak cocok.']);
        }

        if (! $pelanggan->isAktif()) {
            return back()
                ->withInput($request->only('identitas'))
                ->withErrors(['identitas' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin toko.']);
        }

        Auth::guard('pelanggan')->login($pelanggan, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($pelanggan->wajib_ganti_password) {
            return redirect()->route('pelanggan.ganti-password');
        }

        return redirect()->intended(route('pelanggan.katalog'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('pelanggan')->check()) {
            return redirect()->route('pelanggan.katalog');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'no_hp.required' => 'Nomor HP wajib diisi.',
            'no_hp.regex' => 'Nomor HP harus berawalan 08 (10–15 digit angka).',
            'no_hp.unique' => 'Nomor HP tersebut sudah terdaftar.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $pelanggan = DB::transaction(function () use ($validated) {
            return Pelanggan::create([
                'id_pelanggan' => KodeGenerator::nextPelangganId(),
                'nama' => trim($validated['nama']),
                'no_hp' => $validated['no_hp'],
                'email' => $validated['email'],
                'alamat' => isset($validated['alamat']) && trim((string) $validated['alamat']) !== ''
                    ? trim((string) $validated['alamat'])
                    : null,
                'password' => $validated['password'],
                'wajib_ganti_password' => false,
                'status' => 'aktif',
            ]);
        });

        Auth::guard('pelanggan')->login($pelanggan);
        $request->session()->regenerate();

        return redirect()
            ->route('pelanggan.katalog')
            ->with('success', "Selamat datang, {$pelanggan->nama}! Akun Anda berhasil dibuat dengan ID {$pelanggan->id_pelanggan}.");
    }

    public function showGantiPassword(): View|RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        if (! $pelanggan->wajib_ganti_password) {
            return redirect()->route('pelanggan.katalog');
        }

        return view('auth.ganti-password', compact('pelanggan'));
    }

    public function updateGantiPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        /** @var Pelanggan $pelanggan */
        $pelanggan = Auth::guard('pelanggan')->user();
        $pelanggan->password = $validated['password'];
        $pelanggan->wajib_ganti_password = false;
        $pelanggan->save();

        return redirect()
            ->route('pelanggan.katalog')
            ->with('success', 'Kata sandi baru berhasil disimpan. Anda kini bisa mengakses katalog dan pesanan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('pelanggan')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari akun pelanggan.');
    }
}
