<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $sekretariat = Bidang::where('kode_singkat', 'SEK')->first();
        $prl = Bidang::where('kode_singkat', 'PRL')->first();

        $accounts = [
            [
                'name' => 'Administrator Sistem',
                'email' => 'admin@dkp.test',
                'role' => 'admin',
                'bidang_id' => $sekretariat?->id,
            ],
            [
                'name' => 'Arsiparis Umum',
                'email' => 'arsiparis.umum@dkp.test',
                'role' => 'arsiparis_umum',
                'bidang_id' => $sekretariat?->id,
            ],
            [
                'name' => 'Ajudan Pimpinan',
                'email' => 'ajudan@dkp.test',
                'role' => 'ajudan',
                'bidang_id' => $sekretariat?->id,
            ],
            [
                'name' => 'Kepala Dinas',
                'email' => 'pimpinan@dkp.test',
                'role' => 'pimpinan',
                'bidang_id' => null,
            ],
            [
                'name' => 'Kabid PRL & PSDKP',
                'email' => 'kabid.prl@dkp.test',
                'role' => 'kabid',
                'bidang_id' => $prl?->id,
            ],
            [
                'name' => 'Arsiparis Bidang PRL',
                'email' => 'arsiparis.prl@dkp.test',
                'role' => 'arsiparis_bidang',
                'bidang_id' => $prl?->id,
            ],
            [
                'name' => 'Kasi PRL',
                'email' => 'kasi.prl@dkp.test',
                'role' => 'kasi',
                'bidang_id' => $prl?->id,
            ],
            [
                'name' => 'Staff PRL',
                'email' => 'staff.prl@dkp.test',
                'role' => 'staff',
                'bidang_id' => $prl?->id,
            ],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'bidang_id' => $account['bidang_id'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
