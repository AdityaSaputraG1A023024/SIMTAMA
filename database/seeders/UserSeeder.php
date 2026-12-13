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
        $kbkIds = KBK::query()->pluck('id', 'kode');

        // Akun administrator.
        $adminAccounts = [
            [
                'role' => 'admin',
                'username' => 'admin',
                'name' => 'Admin SIMTAMA',
                'email' => 'admin.simtama@gmail.com',
                'password' => 'password',
                'phone' => '081234567890',
                'profile_completed' => true,
            ],
        ];

        // Akun dosen dan koordinator. Password akun demo: password.
        $staffAccounts = [
            [
                'role' => 'dosen',
                'username' => '197812072005012001',
                'name' => 'Desi Andreswari, S.T., M.Cs.',
                'email' => 'desi.andreswari@Gmail.com',
                'password' => 'password',
                'phone' => '081270000001',
                'kbk' => 'KCDS',
            ],
            [
                'role' => 'dosen',
                'username' => '198101122005011002',
                'name' => 'Rusdi Efendi, S.T., M. Kom.',
                'email' => 'rusdi.efendi@Gmail.com',
                'password' => 'password',
                'phone' => '081270000002',
                'kbk' => 'KCDS',
            ],
            [
                'role' => 'dosen',
                'username' => '197308142006042001',
                'name' => 'Ernawati, S.T., M.Cs.',
                'email' => 'ernawati@Gmail.com',
                'password' => 'password',
                'phone' => '081270000003',
                'kbk' => 'KCDS',
            ],
            [
                'role' => 'dosen',
                'username' => '198205172008121004',
                'name' => 'Funny Farady Coastera, S.T., M.T.',
                'email' => 'funny.farady@Gmail.com',
                'password' => 'password',
                'phone' => '081270000004',
                'kbk' => 'KSJ',
            ],
            [
                'role' => 'koordinator',
                'username' => '198502042008122002',
                'name' => 'Ir. Arie Vatresia, S.T., M.T.I., Ph.D.',
                'email' => 'arie.vatresia@Gmail.com',
                'password' => 'password',
                'phone' => '081270000005',
                'kbk' => 'KCDS',
            ],
            [
                'role' => 'dosen',
                'username' => '198411292008122003',
                'name' => 'Ruvita Faurina, S.T., M.Eng',
                'email' => 'ruvita.faurina@Gmail.com',
                'password' => 'password',
                'phone' => '081270000006',
                'kbk' => 'RPL',
            ],
            [
                'role' => 'dosen',
                'username' => '199201042019031015',
                'name' => 'Mochammad Yusa, S.Kom., M.Kom.',
                'email' => 'mochammad.yusa@Gmail.com',
                'password' => 'password',
                'phone' => '081270000007',
                'kbk' => 'KCDS',
            ],
            [
                'role' => 'dosen',
                'username' => '199010182020122012',
                'name' => 'Widhia Oktoberza Kz, S.T., M.Eng.',
                'email' => 'widhia.oktoberza@Gmail.com',
                'password' => 'password',
                'phone' => '081270000008',
                'kbk' => 'PCD',
            ],
            [
                'role' => 'dosen',
                'username' => '198608282022031006',
                'name' => 'Ir. Agus Susanto, S.T., M.Kom.',
                'email' => 'agus.susanto@Gmail.com',
                'password' => 'password',
                'phone' => '081270000009',
                'kbk' => 'KSJ',
            ],
            [
                'role' => 'dosen',
                'username' => '198901182015042004',
                'name' => 'Ir. Kurnia Anggriani, S.T., M.T., Ph.D',
                'email' => 'kurnia.anggriani@Gmail.com',
                'password' => 'password',
                'phone' => '081270000010',
                'kbk' => 'KSJ',
            ],
        ];

        // Akun mahasiswa. Password akun demo: password.
        $studentAccounts = [
            [
                'username' => 'G1A021001',
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@gmail.com',
                'password' => 'password',
                'phone' => '082234567001',
                'profile_completed' => true,
                'mahasiswa' => [
                    'angkatan' => '2021',
                    'dosen_pa_username' => '197812072005012001',
                    'alamat' => 'Jl. Merdeka No. 123, Bengkulu',
                    'tempat_lahir' => 'Bengkulu',
                    'tanggal_lahir' => '2003-01-15',
                    'jenis_kelamin' => 'L',
                ],
            ],
            [
                'username' => 'G1A021002',
                'name' => 'Ani Lestari',
                'email' => 'ani.lestari@gmail.com',
                'password' => 'password',
                'phone' => null,
                'profile_completed' => false,
                'mahasiswa' => [
                    'angkatan' => '2021',
                    'dosen_pa_username' => '198101122005011002',
                ],
            ],
            [
                'username' => 'G1A021003',
                'name' => 'Citra Dewi',
                'email' => 'citra.dewi@gmail.com',
                'password' => 'password',
                'phone' => '082234567003',
                'profile_completed' => true,
                'mahasiswa' => [
                    'angkatan' => '2021',
                    'dosen_pa_username' => '197308142006042001',
                    'alamat' => 'Jl. Sudirman No. 45, Bengkulu',
                    'tempat_lahir' => 'Bengkulu',
                    'tanggal_lahir' => '2003-03-20',
                    'jenis_kelamin' => 'P',
                ],
            ],
            [
                'username' => 'G1A021004',
                'name' => 'Dedi Kurnia',
                'email' => 'dedi.kurnia@gmail.com',
                'password' => 'password',
                'phone' => '082234567004',
                'profile_completed' => true,
                'mahasiswa' => [
                    'angkatan' => '2021',
                    'dosen_pa_username' => '198205172008121004',
                    'alamat' => 'Jl. Ahmad Yani No. 78, Bengkulu',
                    'tempat_lahir' => 'Bengkulu',
                    'tanggal_lahir' => '2003-05-10',
                    'jenis_kelamin' => 'L',
                ],
            ],
            [
                'username' => 'G1A021005',
                'name' => 'Eka Putri',
                'email' => 'eka.putri@gmail.com',
                'password' => 'password',
                'phone' => '082234567005',
                'profile_completed' => true,
                'mahasiswa' => [
                    'angkatan' => '2021',
                    'dosen_pa_username' => '198502042008122002',
                    'alamat' => 'Jl. Gatot Subroto No. 90, Bengkulu',
                    'tempat_lahir' => 'Bengkulu',
                    'tanggal_lahir' => '2003-07-25',
                    'jenis_kelamin' => 'P',
                ],
            ],
        ];

        $accounts = array_merge(
            array_map(fn (array $account) => array_merge(['role' => 'admin'], $account), $adminAccounts),
            $staffAccounts,
            array_map(fn (array $account) => array_merge(['role' => 'mahasiswa'], $account), $studentAccounts),
        );
        $userIdsByUsername = [];

        foreach ($accounts as $account) {
            $userAttributes = [
                'name' => $account['name'],
                'email' => $account['email'],
                'phone' => $account['phone'],
                'role' => $account['role'],
                'password' => Hash::make($account['password']),
                'is_active' => true,
                'profile_completed' => $account['profile_completed'] ?? true,
            ];

            if (in_array($account['role'], ['dosen', 'koordinator'], true)) {
                // Kualifikasi contoh, bukan data kepegawaian. Admin mengisi yang sebenarnya lewat Edit Dosen.
                $userAttributes['jabatan_akademik'] = 'lektor';
                $userAttributes['pendidikan_terakhir'] = str_contains($account['name'], 'Ph.D') ? 'S3' : 'S2';
                $userAttributes['homebase_informatika'] = true;
            }

            if (isset($account['kbk'])) {
                $userAttributes['kbk_id'] = $kbkIds->get($account['kbk']);
            }

            $user = User::updateOrCreate(
                ['username' => $account['username']],
                $userAttributes
            );

            $userIdsByUsername[$account['username']] = $user->id;

            if (! isset($account['mahasiswa'])) {
                continue;
            }

            $mahasiswaAttributes = $account['mahasiswa'];
            $dosenPaUsername = $mahasiswaAttributes['dosen_pa_username'];
            unset($mahasiswaAttributes['dosen_pa_username']);

            $mahasiswaAttributes['dosen_pa_id'] = $userIdsByUsername[$dosenPaUsername] ?? null;

            Mahasiswa::updateOrCreate(
                ['user_id' => $user->id],
                array_merge(
                    ['npm' => $account['username']],
                    $mahasiswaAttributes
                )
            );
        }
    }
}
