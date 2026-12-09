<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Perintah artisan untuk membuat akun admin pertama.
 * PERMISSION-MATRIX §8 — akun admin tidak dibuat via seeder.
 *
 * Usage:
 *   php artisan sipadu:create-admin admin@example.com "Nama Admin"
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'sipadu:create-admin
                            {email : Alamat email akun admin}
                            {name : Nama tampilan akun admin}';

    protected $description = 'Buat akun administrator pertama SIPADU';

    public function handle(): int
    {
        $email = $this->argument('email');
        $name  = $this->argument('name');

        // Validasi email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');
            return self::FAILURE;
        }

        // DB-1c: role administrator WAJIB ada SEBELUM user dibuat.
        // Tanpa role, akun admin tidak berguna — jangan buat user setengah jadi.
        $roleId = DB::table('roles')->where('name', 'administrator')->value('id');
        if (!$roleId) {
            $this->error("Role 'administrator' tidak ditemukan. Jalankan `php artisan db:seed` terlebih dahulu. User TIDAK dibuat.");
            return self::FAILURE;
        }

        // Tolak email yang sudah ada
        $exists = DB::table('users')->where('email', $email)->exists();
        if ($exists) {
            $this->error("Email '{$email}' sudah digunakan. Gunakan email lain.");
            return self::FAILURE;
        }

        // Minta kata sandi tersembunyi
        $password = $this->secret('Kata sandi (minimal 12 karakter)');

        if (strlen($password) < 12) {
            $this->error('Kata sandi terlalu pendek. Minimal 12 karakter.');
            return self::FAILURE;
        }

        $confirmation = $this->secret('Konfirmasi kata sandi');

        if ($password !== $confirmation) {
            $this->error('Kata sandi tidak cocok.');
            return self::FAILURE;
        }

        // Buat user + assign role dalam SATU transaksi (DB-1c):
        // keduanya berhasil atau keduanya batal.
        $userId = DB::transaction(function () use ($email, $name, $password, $roleId) {
            $userId = DB::table('users')->insertGetId([
                'name'          => $name,
                'email'         => $email,
                'password'      => Hash::make($password),
                'employee_id'   => null,
                'is_active'     => 1,
                'last_login_at' => null,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            DB::table('role_user')->insertOrIgnore([
                'role_id' => $roleId,
                'user_id' => $userId,
            ]);

            return $userId;
        });

        // Jangan cetak atau log kata sandi
        $this->info("Akun administrator berhasil dibuat untuk '{$email}'.");
        $this->info('Kata sandi tidak dicetak dan tidak disimpan di log.');

        return self::SUCCESS;
    }
}
