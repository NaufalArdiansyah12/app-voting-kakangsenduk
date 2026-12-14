<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateVotingAdmin extends Command
{
    protected $signature = 'voting:create-admin';

    protected $description = 'Membuat akun administrator voting secara interaktif';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan perintah secara interaktif.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'nama' => $this->ask('Nama lengkap'),
            'email' => Str::lower(trim((string) $this->ask('Email'))),
            'no_hp' => $this->ask('Nomor HP'),
            'password' => $this->secret('Kata sandi', fallback: false),
            'password_confirmation' => $this->secret('Ulangi kata sandi', fallback: false),
        ], [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($validator): void {
            $user = new User($validator->validated());
            $user->role = 'admin';
            $user->save();
        });
        $this->info('Akun administrator berhasil dibuat.');

        return self::SUCCESS;
    }
}
