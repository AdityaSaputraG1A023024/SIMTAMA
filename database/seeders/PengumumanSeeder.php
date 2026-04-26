<?php

namespace Database\Seeders;

use App\Models\Pengumuman;
use App\Models\PengumumanRecipient;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengumumanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get admin user untuk created_by
        $admin = User::where('role', 'admin')->first();
        
        if (!$admin) {
            $this->command->warn('Tidak ada admin user di database. Silakan buat admin user terlebih dahulu.');
            return;
        }

        // Buat pengumuman 1 - untuk semua mahasiswa
        $pengumuman1 = Pengumuman::create([
            'judul' => 'Periode Pengajuan Usulan Skripsi Dibuka',
            'isi' => 'Assalamu\'alaikum para mahasiswa,

Dengan ini kami sampaikan bahwa periode pengajuan usulan skripsi untuk tahun akademik ini telah dibuka. 

Syarat dan ketentuan:
- Sudah lulus minimum 100 SKS
- IPK minimal 2.00
- Tidak ada matakuliah yang belum diselesaikan

Pengajuan harus dilakukan melalui sistem SIMTAMA sebelum deadline yang telah ditentukan.

Terima kasih.',
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'is_public' => true,
            'created_by' => $admin->id,
        ]);

        // Tambah recipient untuk pengumuman 1 - role mahasiswa
        PengumumanRecipient::create([
            'pengumuman_id' => $pengumuman1->id,
            'recipient_type' => 'role',
            'recipient_value' => 'mahasiswa',
        ]);

        // Buat pengumuman 2 - untuk dosen dan koordinator
        $pengumuman2 = Pengumuman::create([
            'judul' => 'Jadwal Rapat Koordinasi Pembimbing Skripsi',
            'isi' => 'Kepada semua dosen pembimbing dan koordinator,

Kami mengundang Anda untuk menghadiri rapat koordinasi pembimbing skripsi yang akan dilaksanakan:

Tanggal: [sesuaikan dengan jadwal]
Waktu: [sesuaikan dengan jadwal]
Tempat: Ruang Meeting FTI

Agenda:
- Review kebijakan pembimbingan
- Diskusi tentang permasalahan yang dihadapi mahasiswa  
- Pembaharuan pedoman penulisan skripsi

Mohon untuk mengkonfirmasi kehadiran Anda.',
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'is_public' => false,
            'created_by' => $admin->id,
        ]);

        // Tambah recipient untuk pengumuman 2 - role dosen dan koordinator
        PengumumanRecipient::create([
            'pengumuman_id' => $pengumuman2->id,
            'recipient_type' => 'role',
            'recipient_value' => 'dosen',
        ]);

        PengumumanRecipient::create([
            'pengumuman_id' => $pengumuman2->id,
            'recipient_type' => 'role',
            'recipient_value' => 'koordinator',
        ]);

        // Buat pengumuman 3 - untuk semua user
        $pengumuman3 = Pengumuman::create([
            'judul' => 'Pemeliharaan Sistem SIMTAMA',
            'isi' => 'Kepada pengguna SIMTAMA,

Sistem SIMTAMA akan mengalami pemeliharaan berkala pada:

Tanggal: [sesuaikan dengan jadwal]
Waktu: 23:00 - 02:00 (waktu server)

Selama periode pemeliharaan, sistem akan tidak dapat diakses. Mohon selesaikan pekerjaan Anda sebelum waktu pemeliharaan dimulai.

Terima kasih atas pengertian dan kerjasama Anda.',
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'is_public' => true,
            'created_by' => $admin->id,
        ]);

        // Tambah recipient untuk pengumuman 3 - semua role
        foreach (['mahasiswa', 'dosen', 'koordinator'] as $role) {
            PengumumanRecipient::create([
                'pengumuman_id' => $pengumuman3->id,
                'recipient_type' => 'role',
                'recipient_value' => $role,
            ]);
        }
    }
}
