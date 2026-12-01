<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Administrator Sistem BPMP',
                'nip' => '198501012010011001',
                'email' => 'admin@bpmp.go.id',
                'role' => 'admin',
                'unit_kerja' => 'Subbagian Umum',
                'jabatan' => 'Pengelola Sistem Informasi',
            ],
            [
                'name' => 'Kepala BPMP',
                'nip' => '197205121998031002',
                'email' => 'kepala@bpmp.go.id',
                'role' => 'kepala_bpmp',
                'unit_kerja' => 'Pimpinan BPMP',
                'jabatan' => 'Kepala Balai Penjaminan Mutu Pendidikan',
            ],
            [
                'name' => 'Kepala Subbagian Umum',
                'nip' => '197908172005012003',
                'email' => 'kasubag@bpmp.go.id',
                'role' => 'kasubag',
                'unit_kerja' => 'Subbagian Umum',
                'jabatan' => 'Kepala Subbagian Umum',
            ],
            [
                'name' => 'Tim Pemeriksa SPI',
                'nip' => '198304212009021004',
                'email' => 'spi@bpmp.go.id',
                'role' => 'spi',
                'unit_kerja' => 'Satuan Pengawas Internal',
                'jabatan' => 'Auditor / Pemeriksa Internal',
            ],
            [
                'name' => 'Staf Pembuat Laporan',
                'nip' => '199109142019032005',
                'email' => 'staf@bpmp.go.id',
                'role' => 'pembuat',
                'unit_kerja' => 'Tim Kerja Penjaminan Mutu',
                'jabatan' => 'Analis Kebijakan Ahli Pertama',
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'nip' => $account['nip'],
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'unit_kerja' => $account['unit_kerja'],
                    'jabatan' => $account['jabatan'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
