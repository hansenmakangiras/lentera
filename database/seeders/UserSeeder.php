<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make((string) config('app.default_user.password', 'password'));

        $defaultAdmin = User::query()->updateOrCreate(
            ['email' => (string) config('app.default_user.email', 'admin@lentera.com')],
            [
                'name' => (string) config('app.default_user.name', 'Superadmin'),
                'identity_number' => '198001012005011001',
                'phone' => '08114100001',
                'rank_or_unit' => 'Pusat Teknologi Informasi & Pangkalan Data Poltekpel Barombong',
                'email_verified_at' => now(),
                'password' => $password,
            ]
        );
        $defaultAdmin->syncRoles([UserRole::Superadmin->value]);

        $users = [
            [
                'email' => 'akademik@lentera.com',
                'name' => 'Hj. Rahmawati, S.Si.T., M.M.',
                'identity_number' => '198205142008012002',
                'phone' => '08114100002',
                'rank_or_unit' => 'Subbagian Administrasi Akademik & Ketarunaan',
                'role' => UserRole::AdminAkademik,
            ],
            [
                'email' => 'dosen.pst@lentera.com',
                'name' => 'Capt. Andi Makkasau, M.Mar.',
                'identity_number' => '197608172002121001',
                'phone' => '08114100011',
                'rank_or_unit' => 'Dosen Nautika & Keselamatan Dasar (PST / PSSR / MLC)',
                'role' => UserRole::Dosen,
            ],
            [
                'email' => 'dosen.fpff@lentera.com',
                'name' => 'Hendra Wijaya, S.S.T.Pel., M.Si.',
                'identity_number' => '197903222005011003',
                'phone' => '08114100012',
                'rank_or_unit' => 'Instruktur Pemadaman Kebakaran (FPFF / AFF)',
                'role' => UserRole::Dosen,
            ],
            [
                'email' => 'dosen.medis@lentera.com',
                'name' => 'dr. Sri Wahyuni, M.Kes.',
                'identity_number' => '198411092010122001',
                'phone' => '08114100013',
                'rank_or_unit' => 'Dosen Kesehatan Pelayaran (EFA / MFA / MC)',
                'role' => UserRole::Dosen,
            ],
            [
                'email' => 'dosen.nautika@lentera.com',
                'name' => 'Capt. Baharuddin, M.Mar.',
                'identity_number' => '197504102001121002',
                'phone' => '08114100014',
                'rank_or_unit' => 'Dosen Simulator Jembatan (RADAR / ECDIS / BRM / GMDSS)',
                'role' => UserRole::Dosen,
            ],
            [
                'email' => 'dosen.teknika@lentera.com',
                'name' => 'Ir. Muh. Yusuf, M.T., C.Eng.',
                'identity_number' => '197806192003121004',
                'phone' => '08114100015',
                'rank_or_unit' => 'Dosen Teknika & Kapal Tanker (ERM / ERS / Tanker)',
                'role' => UserRole::Dosen,
            ],
            [
                'email' => 'taruna@lentera.com',
                'name' => 'Ahmad Fauzan Al-Bahri',
                'identity_number' => '2026.DKP.001',
                'phone' => '082190000001',
                'rank_or_unit' => 'Peserta DKP BST Gelombang XI',
                'role' => UserRole::Taruna,
            ],
            [
                'email' => 'taruni.siti@lentera.com',
                'name' => 'Siti Nurhaliza Daeng Ngai',
                'identity_number' => '2026.DKP.002',
                'phone' => '082190000002',
                'rank_or_unit' => 'Peserta DKP BST Gelombang XI',
                'role' => UserRole::Taruna,
            ],
            [
                'email' => 'taruna.rizky@lentera.com',
                'name' => 'Muh. Rizky Pratama',
                'identity_number' => '2026.DKP.003',
                'phone' => '082190000003',
                'rank_or_unit' => 'Peserta DKP BST Gelombang XI',
                'role' => UserRole::Taruna,
            ],
        ];

        foreach ($users as $data) {
            /** @var UserRole $role */
            $role = $data['role'];
            unset($data['role']);

            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    ...$data,
                    'email_verified_at' => now(),
                    'password' => $password,
                ]
            );

            $user->syncRoles([$role->value]);
        }
    }
}
