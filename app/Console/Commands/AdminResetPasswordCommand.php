<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;

class AdminResetPasswordCommand extends Command
{
    protected $signature = 'admin:reset-password {email? : Email akun admin} {--password= : Kata sandi baru (minimal 8 karakter)}';

    protected $description = 'Reset kata sandi akun admin lewat terminal Laragon';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Masukkan email admin');

        $admin = Admin::where('email', strtolower(trim((string) $email)))->first();

        if (! $admin) {
            $this->error("Admin dengan email '{$email}' tidak ditemukan.");

            return self::FAILURE;
        }

        $password = $this->option('password');

        if (! $password) {
            $password = $this->secret('Kata sandi baru (minimal 8 karakter)');
            $konfirmasi = $this->secret('Ulangi kata sandi baru');

            if ($password !== $konfirmasi) {
                $this->error('Konfirmasi kata sandi tidak cocok.');

                return self::FAILURE;
            }
        }

        if (strlen((string) $password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        $admin->password = $password;
        $admin->save();

        $this->info("Kata sandi admin {$admin->nama} ({$admin->id_admin}) berhasil diperbarui.");

        return self::SUCCESS;
    }
}
