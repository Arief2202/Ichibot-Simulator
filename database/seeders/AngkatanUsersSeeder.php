<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AngkatanUsersSeeder extends Seeder
{
    public function run(): void
    {
        $rows = require __DIR__.'/data/anggota_ang_7_18.php';
        $now = now();

        DB::transaction(function () use ($rows, $now) {
            foreach ($rows as $row) {
                $passwordHash = Hash::make((string) $row['password_plain']);

                User::query()->updateOrCreate(
                    ['username' => $row['username']],
                    [
                        'id_angkatan' => $row['id_angkatan'],
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'password' => $passwordHash,
                        'role' => $row['role'],
                        'team_name' => $row['team_name'],
                        'is_active' => $row['is_active'],
                        'remember_token' => $row['remember_token'],
                        'tempat_lahir' => $row['tempat_lahir'],
                        'tanggal_lahir' => $row['tanggal_lahir'],
                        'nis' => $row['nis'],
                        'nisn' => $row['nisn'],
                        'alamat' => $row['alamat'],
                        'updated_at' => $now,
                    ]
                );
            }
        });
    }
}
