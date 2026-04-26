<?php

namespace Database\Seeders;

use App\Models\KBK;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $kbkKcds = KBK::where('kode', 'KCDS')->first();
        $kbkKsj = KBK::where('kode', 'KSJ')->first();
        $kbkRpl = KBK::where('kode', 'RPL')->first();
        $kbkPcd = KBK::where('kode', 'PCD')->first();

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin SIMTAMA',
                'email' => 'admin.simtama@gmail.com',
                'phone' => '081234567890',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'profile_completed' => true,
            ]
        );

        $staffUsers = collect([
            [
                'username' => '197812072005012001',
                'name' => 'Desi Andreswari, S.T., M.Cs.',
                'email' => 'desi.andreswari@Gmail.com',
                'phone' => '081270000001',
                'role' => 'dosen',
                'kbk_id' => $kbkKcds?->id,
            ],
            [
                'username' => '198101122005011002',
                'name' => 'Rusdi Efendi, S.T., M. Kom.',
                'email' => 'rusdi.efendi@Gmail.com',
                'phone' => '081270000002',
                'role' => 'dosen',
                'kbk_id' => $kbkKcds?->id,
            ],
            [
                'username' => '197308142006042001',
                'name' => 'Ernawati, S.T., M.Cs.',
                'email' => 'ernawati@Gmail.com',
                'phone' => '081270000003',
                'role' => 'dosen',
                'kbk_id' => $kbkKcds?->id,
            ],
            [
                'username' => '198205172008121004',
                'name' => 'Funny Farady Coastera, S.T., M.T.',
                'email' => 'funny.farady@Gmail.com',
                'phone' => '081270000004',
                'role' => 'dosen',
                'kbk_id' => $kbkKsj?->id,
            ],
            [
                'username' => '198502042008122002',
                'name' => 'Ir. Arie Vatresia, S.T., M.T.I., Ph.D.',
                'email' => 'arie.vatresia@Gmail.com',
                'phone' => '081270000005',
                'role' => 'koordinator',
                'kbk_id' => $kbkKcds?->id,
            ],
            [
                'username' => '198411292008122003',
                'name' => 'Ruvita Faurina, S.T., M.Eng',
                'email' => 'ruvita.faurina@Gmail.com',
                'phone' => '081270000006',
                'role' => 'dosen',
                'kbk_id' => $kbkRpl?->id,
            ],
            [
                'username' => '199201042019031015',
                'name' => 'Mochammad Yusa, S.Kom., M.Kom.',
                'email' => 'mochammad.yusa@Gmail.com',
                'phone' => '081270000007',
                'role' => 'dosen',
                'kbk_id' => $kbkKcds?->id,
            ],
            [
                'username' => '199010182020122012',
                'name' => 'Widhia Oktoberza Kz, S.T., M.Eng.',
                'email' => 'widhia.oktoberza@Gmail.com',
                'phone' => '081270000008',
                'role' => 'dosen',
                'kbk_id' => $kbkPcd?->id,
            ],
            [
                'username' => '198608282022031006',
                'name' => 'Ir. Agus Susanto, S.T., M.Kom.',
                'email' => 'agus.susanto@Gmail.com',
                'phone' => '081270000009',
                'role' => 'dosen',
                'kbk_id' => $kbkKsj?->id,
            ],
            [
                'username' => '198901182015042004',
                'name' => 'Ir. Kurnia Anggriani, S.T., M.T., Ph.D',
                'email' => 'kurnia.anggriani@Gmail.com',
                'phone' => '081270000010',
                'role' => 'dosen',
                'kbk_id' => $kbkKsj?->id,
            ],
        ])->mapWithKeys(function (array $staff) {
            $user = User::updateOrCreate(
                ['username' => $staff['username']],
                [
                    'name' => $staff['name'],
                    'email' => $staff['email'],
                    'phone' => $staff['phone'],
                    'role' => $staff['role'],
                    'kbk_id' => $staff['kbk_id'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                    'profile_completed' => true,
                ]
            );

            return [$staff['name'] => $user];
        });

        $desi = $staffUsers['Desi Andreswari, S.T., M.Cs.'];
        $rusdi = $staffUsers['Rusdi Efendi, S.T., M. Kom.'];
        $ernawati = $staffUsers['Ernawati, S.T., M.Cs.'];
        $funny = $staffUsers['Funny Farady Coastera, S.T., M.T.'];
        $arie = $staffUsers['Ir. Arie Vatresia, S.T., M.T.I., Ph.D.'];

        $this->seedMahasiswa(
            'G1A021001',
            'Budi Santoso',
            'budi.santoso@gmail.com',
            '082234567001',
            true,
            [
                'angkatan' => '2021',
                'dosen_pa_id' => $desi->id,
                'alamat' => 'Jl. Merdeka No. 123, Bengkulu',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-01-15',
                'jenis_kelamin' => 'L',
            ]
        );

        $this->seedMahasiswa(
            'G1A021002',
            'Ani Lestari',
            'ani.lestari@gmail.com',
            null,
            false,
            [
                'angkatan' => '2021',
                'dosen_pa_id' => $rusdi->id,
            ]
        );

        $this->seedMahasiswa(
            'G1A021003',
            'Citra Dewi',
            'citra.dewi@gmail.com',
            '082234567003',
            true,
            [
                'angkatan' => '2021',
                'dosen_pa_id' => $ernawati->id,
                'alamat' => 'Jl. Sudirman No. 45, Bengkulu',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-03-20',
                'jenis_kelamin' => 'P',
            ]
        );

        $this->seedMahasiswa(
            'G1A021004',
            'Dedi Kurnia',
            'dedi.kurnia@gmail.com',
            '082234567004',
            true,
            [
                'angkatan' => '2021',
                'dosen_pa_id' => $funny->id,
                'alamat' => 'Jl. Ahmad Yani No. 78, Bengkulu',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-05-10',
                'jenis_kelamin' => 'L',
            ]
        );

        $this->seedMahasiswa(
            'G1A021005',
            'Eka Putri',
            'eka.putri@gmail.com',
            '082234567005',
            true,
            [
                'angkatan' => '2021',
                'dosen_pa_id' => $arie->id,
                'alamat' => 'Jl. Gatot Subroto No. 90, Bengkulu',
                'tempat_lahir' => 'Bengkulu',
                'tanggal_lahir' => '2003-07-25',
                'jenis_kelamin' => 'P',
            ]
        );
    }

    private function seedMahasiswa(
        string $npm,
        string $name,
        string $email,
        ?string $phone,
        bool $profileCompleted,
        array $mahasiswaAttributes
    ): void {
        $user = User::updateOrCreate(
            ['username' => $npm],
            [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'role' => 'mahasiswa',
                'password' => Hash::make('password'),
                'is_active' => true,
                'profile_completed' => $profileCompleted,
            ]
        );

        Mahasiswa::updateOrCreate(
            ['user_id' => $user->id],
            array_merge(
                [
                    'npm' => $npm,
                ],
                $mahasiswaAttributes
            )
        );
    }
}
