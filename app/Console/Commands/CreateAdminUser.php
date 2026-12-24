<?php

namespace App\Console\Commands;

use App\Domain\Admin\AuditLogger;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'nurtala:create-admin';
    protected $description = 'Membuat akun Super Admin secara interaktif tanpa menyimpan password di repository.';

    public function handle(AuditLogger $auditLogger): int
    {
        $role = Role::where('slug', 'super_admin')->first();
        if (! $role) {
            $this->error('Role super_admin belum ada. Jalankan php artisan db:seed --class=RbacSeeder terlebih dahulu.');
            return self::FAILURE;
        }

        $name = (string) $this->ask('Nama admin');
        $email = strtolower(trim((string) $this->ask('Email admin')));
        $password = (string) $this->secret('Password admin (minimal 10 karakter)');
        $confirm = (string) $this->secret('Ulangi password admin');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:180', 'unique:users,email'],
                'password' => ['required', 'string', 'min:10', 'confirmed'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password, $role, $auditLogger) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
            ]);
            $user->roles()->sync([$role->id]);
            $auditLogger->record(null, 'admin.created_cli', 'user', $user->id, null, [
                'email' => $user->email,
                'role' => $role->slug,
            ]);

            return $user;
        });

        $this->info("Akun Super Admin berhasil dibuat untuk {$user->email}.");
        return self::SUCCESS;
    }
}