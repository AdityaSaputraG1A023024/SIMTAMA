<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UsulanDokumenController;
use App\Http\Controllers\BimbinganDokumenController;
use App\Http\Controllers\BerkasMahasiswaDokumenController;
use App\Http\Controllers\KompreDokumenController;
use App\Http\Controllers\Admin\KompreController as AdminKompreController;
use App\Http\Controllers\Dosen\KompreController as DosenKompreController;
use App\Http\Controllers\Mahasiswa\KompreController as MahasiswaKompreController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\EligibilityController;
use App\Http\Controllers\Mahasiswa\EnrollmentProcessController;
use App\Http\Controllers\Koordinator\DashboardController as KoordinatorDashboardController;
use App\Http\Controllers\Mahasiswa\JalurController;
use App\Http\Controllers\Mahasiswa\PindahJalurRequestController as MahasiswaPindahJalurRequestController;
use App\Http\Controllers\Mahasiswa\ResetUsulanRequestController as MahasiswaResetUsulanRequestController;
use App\Http\Controllers\Mahasiswa\UsulanSkripsiController;
use App\Http\Controllers\Mahasiswa\PendaftaranSemproController as MahasiswaPendaftaranSemproController;
use App\Http\Controllers\Mahasiswa\PendaftaranSemhasController as MahasiswaPendaftaranSemhasController;
use App\Http\Controllers\Mahasiswa\PendaftaranSidangController as MahasiswaPendaftaranSidangController;
use App\Http\Controllers\Mahasiswa\PendaftaranEvaluasiPublikasiController as MahasiswaPendaftaranEvaluasiPublikasiController;
use App\Http\Controllers\Mahasiswa\JadwalController as MahasiswaJadwalController;
use App\Http\Controllers\Mahasiswa\InformasiController as MahasiswaInformasiController;
use App\Http\Controllers\Mahasiswa\HasilTahapController as MahasiswaHasilTahapController;
use App\Http\Controllers\Koordinator\UsulanReviewController as KoordinatorUsulanReviewController;
use App\Http\Controllers\Koordinator\PindahJalurRequestController as KoordinatorPindahJalurRequestController;
use App\Http\Controllers\Koordinator\ResetUsulanRequestController as KoordinatorResetUsulanRequestController;
use App\Http\Controllers\Koordinator\DosenController as KoordinatorDosenController;
use App\Http\Controllers\Koordinator\MahasiswaController as KoordinatorMahasiswaController;
use App\Http\Controllers\Dosen\UsulanReviewController as DosenUsulanReviewController;
use App\Http\Controllers\Dosen\JadwalController as DosenJadwalController;
use App\Http\Controllers\Dosen\PenilaianTahapController as DosenPenilaianTahapController;
use App\Http\Controllers\Dosen\HasilTahapController as DosenHasilTahapController;
use App\Http\Controllers\Dosen\TahapBimbinganController as DosenTahapBimbinganController;
use App\Http\Controllers\Admin\PeriodeController;
use App\Http\Controllers\Admin\PendaftaranSemproController as AdminPendaftaranSemproController;
use App\Http\Controllers\Admin\PendaftaranSemhasController as AdminPendaftaranSemhasController;
use App\Http\Controllers\Admin\PendaftaranSidangController as AdminPendaftaranSidangController;
use App\Http\Controllers\Admin\PendaftaranEvaluasiPublikasiController as AdminPendaftaranEvaluasiPublikasiController;
use App\Http\Controllers\Admin\PenjadwalanSemproController as AdminPenjadwalanSemproController;
use App\Http\Controllers\Admin\PenjadwalanSemhasController as AdminPenjadwalanSemhasController;
use App\Http\Controllers\Admin\PenjadwalanSidangController as AdminPenjadwalanSidangController;
use App\Http\Controllers\Admin\PenjadwalanEvaluasiPublikasiController as AdminPenjadwalanEvaluasiPublikasiController;
use App\Http\Controllers\Admin\PenjadwalanController as AdminPenjadwalanController;
use App\Http\Controllers\Admin\KBKController as AdminKBKController;
use App\Http\Controllers\Admin\MahasiswaController as AdminMahasiswaController;
use App\Http\Controllers\Admin\DosenKoordinatorController as AdminDosenKoordinatorController;
use App\Http\Controllers\Admin\AdminUserController as AdminUserController;
use App\Http\Controllers\Admin\PengumumanController as AdminPengumumanController;
use App\Http\Controllers\Admin\InformasiController as AdminInformasiController;
use App\Http\Controllers\Admin\ManajemenBerkasController as AdminManajemenBerkasController;
use App\Http\Controllers\Admin\MonitoringTahapController as AdminMonitoringTahapController;
use App\Http\Controllers\Koordinator\TahapController as KoordinatorTahapController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PublicInformasiController;
use App\Http\Controllers\PublicPengumumanController;
use App\Http\Controllers\RevisiDokumenController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('landing');
Route::get('/info-syarat', [PublicInformasiController::class, 'index'])->name('public.informasi.index');
Route::get('/info-syarat/{informasi}', [PublicInformasiController::class, 'show'])->name('public.informasi.show');
Route::get('/info-syarat/{informasi}/download-file', [PublicInformasiController::class, 'downloadFile'])->name('public.informasi.download-file');
Route::get('/pengumuman-publik', [PublicPengumumanController::class, 'index'])->name('public.pengumuman.index');
Route::get('/pengumuman-publik/{pengumuman}', [PublicPengumumanController::class, 'show'])->name('public.pengumuman.show');
Route::get('/pengumuman-publik/{pengumuman}/preview-file', [PublicPengumumanController::class, 'previewFile'])->name('public.pengumuman.preview-file');
Route::get('/pengumuman-publik/{pengumuman}/download-file', [PublicPengumumanController::class, 'downloadFile'])->name('public.pengumuman.download-file');

Route::get('/dashboard', function () {
    // Redirect berdasarkan role
    if (auth()->user()->isMahasiswa()) {
        return redirect()->route('mahasiswa.dashboard');
    } elseif (auth()->user()->isDosen() || auth()->user()->isKoordinator()) {
        if (auth()->user()->isKoordinator()) {
            return redirect()->route('koordinator.dashboard');
        }
        return redirect()->route('dosen.dashboard');
    } elseif (auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/usulan-documents/{document}/preview', [UsulanDokumenController::class, 'preview'])->name('usulan-documents.preview');
    Route::get('/usulan-documents/{document}/download', [UsulanDokumenController::class, 'download'])->name('usulan-documents.download');
    Route::get('/bimbingan-files/{bimbingan}/preview', [BimbinganDokumenController::class, 'preview'])->name('bimbingan.preview');
    Route::get('/bimbingan-files/{bimbingan}/download', [BimbinganDokumenController::class, 'download'])->name('bimbingan.download');
    Route::get('/berkas-mahasiswa/{berkas}/preview', [BerkasMahasiswaDokumenController::class, 'preview'])->name('berkas-mahasiswa.preview');
    Route::get('/kompre-files/{kompre}/{jenis}', KompreDokumenController::class)->whereIn('jenis', ['formulir', 'transkrip'])->name('kompre.dokumen');
    Route::get('/berkas-akhir-files/{berkasAkhir}', \App\Http\Controllers\BerkasAkhirDokumenController::class)->name('berkas-akhir.dokumen');
    Route::get('/revisi-files/{revisi}', RevisiDokumenController::class)->name('revisi.dokumen');
    Route::get('/berkas-mahasiswa/{berkas}/download', [BerkasMahasiswaDokumenController::class, 'download'])->name('berkas-mahasiswa.download');
});

// Routes untuk Mahasiswa
Route::middleware(['auth', 'verified', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    
    // Dashboard - SELALU bisa diakses
    Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');

    // Enrollment Process (Eligibility + Jalur) - SELALU bisa diakses - ROUTE UTAMA YANG BARU
    Route::get('/enrollment-process', [EnrollmentProcessController::class, 'show'])->name('enrollment-process.show');
    Route::post('/enrollment-process/check-eligibility', [EnrollmentProcessController::class, 'checkEligibility'])->name('enrollment-process.check-eligibility');
    Route::post('/enrollment-process/select-jalur', [EnrollmentProcessController::class, 'selectJalur'])->name('enrollment-process.select-jalur');

    // Eligibility - Masih disediakan untuk backward compatibility
    Route::get('/eligibility', [EligibilityController::class, 'index'])->name('eligibility.index');
    Route::post('/eligibility', [EligibilityController::class, 'store'])->name('eligibility.store');
    
    // Pilih Jalur - Masih disediakan untuk backward compatibility
    Route::middleware(['checkEligibility'])->group(function () {
        Route::get('/pilih-jalur', [JalurController::class, 'pilih'])->name('jalur.pilih');
        Route::post('/pilih-jalur', [JalurController::class, 'simpan'])->name('jalur.simpan');
    });
    Route::post('/pindah-jalur-requests', [MahasiswaPindahJalurRequestController::class, 'store'])->name('pindah-jalur-requests.store');
    Route::post('/reset-usulan-requests', [MahasiswaResetUsulanRequestController::class, 'store'])->name('reset-usulan-requests.store');
    
    // Ujian Komprehensif - paralel dengan skripsi, tidak memerlukan jalur
    Route::get('/kompre', [MahasiswaKompreController::class, 'index'])->name('kompre.index');
    Route::post('/kompre', [MahasiswaKompreController::class, 'store'])->name('kompre.store');

    // Informasi & Syarat - SELALU bisa diakses
    Route::get('/informasi', [MahasiswaInformasiController::class, 'index'])->name('informasi.index');
    Route::get('/informasi/{informasi}', [MahasiswaInformasiController::class, 'show'])->name('informasi.show');
    Route::get('/informasi/{informasi}/download-file', [MahasiswaInformasiController::class, 'downloadFile'])->name('informasi.download-file');
    
    // FITUR LAINNYA - Butuh jalur sudah dipilih
    Route::middleware(['jalur'])->group(function () {
        Route::get('/usulan/ajukan', [UsulanSkripsiController::class, 'create'])->name('usulan.create');
        Route::post('/usulan', [UsulanSkripsiController::class, 'store'])->name('usulan.store');
        Route::post('/usulan/restart', [UsulanSkripsiController::class, 'restart'])->name('usulan.restart');
        Route::get('/usulan/status', [UsulanSkripsiController::class, 'index'])->name('usulan.index');

        Route::post('/usulan/ganti-judul', [\App\Http\Controllers\Mahasiswa\GantiJudulController::class, 'store'])->name('ganti-judul.store');

        // Bimbingan Mahasiswa
        Route::get('/bimbingan', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'index'])->name('bimbingan.index');
        Route::get('/bimbingan/create', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'create'])->name('bimbingan.create');
        Route::post('/bimbingan', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'store'])->name('bimbingan.store');
        Route::get('/bimbingan/{bimbingan}/edit', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'edit'])->name('bimbingan.edit');
        Route::put('/bimbingan/{bimbingan}', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'update'])->name('bimbingan.update');
        Route::delete('/bimbingan/{bimbingan}', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'destroy'])->name('bimbingan.destroy');
        Route::get('/bimbingan/{bimbingan}', [\App\Http\Controllers\Mahasiswa\BimbinganController::class, 'show'])->name('bimbingan.show');

        // Pendaftaran Sempro
        Route::get('/pendaftaran/sempro', [MahasiswaPendaftaranSemproController::class, 'status'])->name('pendaftaran.sempro.status');
        Route::get('/pendaftaran/sempro/ajukan', [MahasiswaPendaftaranSemproController::class, 'create'])->name('pendaftaran.sempro.create');
        Route::post('/pendaftaran/sempro', [MahasiswaPendaftaranSemproController::class, 'store'])->name('pendaftaran.sempro.store');
        // Pendaftaran Semhas
        Route::get('/pendaftaran/semhas', [MahasiswaPendaftaranSemhasController::class, 'status'])->name('pendaftaran.semhas.status');
        Route::get('/pendaftaran/semhas/ajukan', [MahasiswaPendaftaranSemhasController::class, 'create'])->name('pendaftaran.semhas.create');
        Route::post('/pendaftaran/semhas', [MahasiswaPendaftaranSemhasController::class, 'store'])->name('pendaftaran.semhas.store');
        // Pendaftaran Sidang
        Route::get('/pendaftaran/sidang', [MahasiswaPendaftaranSidangController::class, 'status'])->name('pendaftaran.sidang.status');
        Route::get('/pendaftaran/sidang/ajukan', [MahasiswaPendaftaranSidangController::class, 'create'])->name('pendaftaran.sidang.create');
        Route::post('/pendaftaran/sidang', [MahasiswaPendaftaranSidangController::class, 'store'])->name('pendaftaran.sidang.store');
        // Evaluasi Publikasi
        Route::get('/pendaftaran/evaluasi-publikasi', [MahasiswaPendaftaranEvaluasiPublikasiController::class, 'status'])->name('pendaftaran.evaluasi-publikasi.status');
        Route::get('/pendaftaran/evaluasi-publikasi/ajukan', [MahasiswaPendaftaranEvaluasiPublikasiController::class, 'create'])->name('pendaftaran.evaluasi-publikasi.create');
        Route::post('/pendaftaran/evaluasi-publikasi', [MahasiswaPendaftaranEvaluasiPublikasiController::class, 'store'])->name('pendaftaran.evaluasi-publikasi.store');

        // Jadwal Mahasiswa
        Route::get('/jadwal', [MahasiswaJadwalController::class, 'index'])->name('jadwal.index');
        Route::get('/jadwal/{jadwal}', [MahasiswaJadwalController::class, 'show'])->name('jadwal.show');
        Route::get('/administrasi-akhir', [\App\Http\Controllers\Mahasiswa\AdministrasiAkhirController::class, 'index'])->name('administrasi-akhir.index');
        Route::post('/administrasi-akhir/{jenis}', [\App\Http\Controllers\Mahasiswa\AdministrasiAkhirController::class, 'store'])->name('administrasi-akhir.store');
        Route::get('/hasil-tahap', [MahasiswaHasilTahapController::class, 'index'])->name('hasil-tahap.index');
        Route::get('/hasil-tahap/{hasilTahap}', [MahasiswaHasilTahapController::class, 'show'])->name('hasil-tahap.show');
        Route::post('/hasil-tahap/{hasilTahap}/revisi', [\App\Http\Controllers\Mahasiswa\RevisiTahapController::class, 'store'])->name('revisi.store');

        // Topik Skripsi Mahasiswa
        Route::get('/topik-skripsi', [\App\Http\Controllers\Mahasiswa\TopikSkripsiController::class, 'index'])->name('topik-skripsi.index');
        Route::get('/topik-skripsi/{topikSkripsi}', [\App\Http\Controllers\Mahasiswa\TopikSkripsiController::class, 'show'])->name('topik-skripsi.show');
    });
});

// Routes untuk Dosen
Route::middleware(['auth', 'verified', 'role:dosen,koordinator'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/dashboard', [DosenDashboardController::class, 'index'])->name('dashboard');

    Route::get('/review-usulan', [DosenUsulanReviewController::class, 'index'])->name('review.index');
    Route::get('/review-usulan/riwayat', [DosenUsulanReviewController::class, 'history'])->name('review.history');
    Route::get('/review-usulan/{review}', [DosenUsulanReviewController::class, 'show'])->name('review.show');
    Route::post('/review-usulan/{review}', [DosenUsulanReviewController::class, 'submit'])->name('review.submit');

    // Jadwal Dosen
    Route::get('/jadwal', [DosenJadwalController::class, 'index'])->name('jadwal.index');
    Route::get('/jadwal/{jadwal}', [DosenJadwalController::class, 'show'])->name('jadwal.show');

    Route::get('/penilaian-tahap', [DosenPenilaianTahapController::class, 'index'])->name('penilaian-tahap.index');
    Route::get('/penilaian-tahap/{tahap}/{usulan}/edit', [DosenPenilaianTahapController::class, 'edit'])->name('penilaian-tahap.edit');
    Route::put('/penilaian-tahap/{tahap}/{usulan}', [DosenPenilaianTahapController::class, 'update'])->name('penilaian-tahap.update');
    Route::get('/hasil-tahap/{tahap}/{usulan}', [DosenHasilTahapController::class, 'show'])->name('hasil-tahap.show');
    Route::post('/hasil-tahap/{tahap}/{usulan}', [DosenHasilTahapController::class, 'store'])->name('hasil-tahap.store');

    // Ganti judul mahasiswa bimbingan
    Route::get('/ganti-judul', [\App\Http\Controllers\Dosen\GantiJudulController::class, 'index'])->name('ganti-judul.index');
    Route::post('/ganti-judul/{gantiJudul}', [\App\Http\Controllers\Dosen\GantiJudulController::class, 'update'])->name('ganti-judul.update');

    // Revisi setelah keputusan minor atau major
    Route::get('/revisi', [\App\Http\Controllers\Dosen\RevisiTahapController::class, 'index'])->name('revisi.index');
    Route::post('/revisi/{revisi}', [\App\Http\Controllers\Dosen\RevisiTahapController::class, 'update'])->name('revisi.update');

    // Ujian Komprehensif
    Route::get('/kompre', [DosenKompreController::class, 'index'])->name('kompre.index');
    Route::post('/kompre/{kompre}/nilai', [DosenKompreController::class, 'nilai'])->name('kompre.nilai');

    // Validasi Bimbingan
    Route::get('/bimbingan', [\App\Http\Controllers\Dosen\BimbinganValidasiController::class, 'index'])->name('bimbingan.index');
    Route::get('/bimbingan/mahasiswa/{mahasiswa}', [\App\Http\Controllers\Dosen\BimbinganValidasiController::class, 'showMahasiswa'])->name('bimbingan.mahasiswa.show');
    Route::get('/bimbingan/{bimbingan}', [\App\Http\Controllers\Dosen\BimbinganValidasiController::class, 'show'])->name('bimbingan.show');
    Route::post('/bimbingan/{bimbingan}/approve', [\App\Http\Controllers\Dosen\BimbinganValidasiController::class, 'approve'])->name('bimbingan.approve');
    Route::post('/bimbingan/{bimbingan}/reject', [\App\Http\Controllers\Dosen\BimbinganValidasiController::class, 'reject'])->name('bimbingan.reject');
    Route::get('/bimbingan/{usulan}/hasil-tahap', [DosenTahapBimbinganController::class, 'show'])->name('bimbingan.hasil-tahap.show');

    // Topik Skripsi Dosen (Full CRUD)
    Route::resource('topik-skripsi', \App\Http\Controllers\Dosen\TopikSkripsiController::class);
});

// Routes untuk Koordinator
Route::middleware(['auth', 'verified', 'role:koordinator'])->prefix('koordinator')->name('koordinator.')->group(function () {
    Route::get('/dashboard', [KoordinatorDashboardController::class, 'index'])->name('dashboard');

    Route::get('/mahasiswa', [KoordinatorMahasiswaController::class, 'index'])->name('mahasiswa.index');
    Route::get('/mahasiswa/{mahasiswa}', [KoordinatorMahasiswaController::class, 'show'])->name('mahasiswa.show');
    Route::get('/dosen', [KoordinatorDosenController::class, 'index'])->name('dosen.index');
    Route::get('/dosen/{user}', [KoordinatorDosenController::class, 'show'])->name('dosen.show');

    Route::get('/usulan/pending', [KoordinatorUsulanReviewController::class, 'pending'])->name('usulan.pending');
    Route::get('/usulan/reassign', [KoordinatorUsulanReviewController::class, 'reassign'])->name('usulan.reassign');
    Route::get('/usulan/approved', [KoordinatorUsulanReviewController::class, 'approved'])->name('usulan.approved');
    Route::get('/usulan/{usulan}', [KoordinatorUsulanReviewController::class, 'show'])->name('usulan.show');
    Route::post('/usulan/{usulan}/assign-reviewer', [KoordinatorUsulanReviewController::class, 'assignReviewer'])->name('usulan.assign-reviewer');
    Route::post('/usulan/{usulan}/cancel-review', [KoordinatorUsulanReviewController::class, 'cancelReview'])->name('usulan.cancel-review');
    Route::post('/usulan/{usulan}/reject', [KoordinatorUsulanReviewController::class, 'reject'])->name('usulan.reject');
    Route::post('/usulan/{usulan}/approve', [KoordinatorUsulanReviewController::class, 'finalizeApproval'])->name('usulan.approve');
    Route::put('/usulan/{usulan}/team', [KoordinatorUsulanReviewController::class, 'updateTeam'])->name('usulan.update-team');
    Route::get('/tahap/{usulan}', [KoordinatorTahapController::class, 'show'])->name('tahap.show');
    Route::post('/pindah-jalur-requests/{pindahJalurRequest}/approve', [KoordinatorPindahJalurRequestController::class, 'approve'])->name('pindah-jalur-requests.approve');
    Route::post('/pindah-jalur-requests/{pindahJalurRequest}/reject', [KoordinatorPindahJalurRequestController::class, 'reject'])->name('pindah-jalur-requests.reject');
    Route::post('/reset-usulan-requests/{resetUsulanRequest}/approve', [KoordinatorResetUsulanRequestController::class, 'approve'])->name('reset-usulan-requests.approve');
    Route::post('/reset-usulan-requests/{resetUsulanRequest}/reject', [KoordinatorResetUsulanRequestController::class, 'reject'])->name('reset-usulan-requests.reject');
});

// Routes untuk Admin
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    
    // Kelola Periode
    Route::get('/periode', [PeriodeController::class, 'index'])->name('periode.index');
    Route::put('/periode/{periode}', [PeriodeController::class, 'update'])->name('periode.update');
    Route::post('/periode/{periode}/toggle', [PeriodeController::class, 'toggle'])->name('periode.toggle');

    // Pengumuman
    Route::get('/pengumuman', [AdminPengumumanController::class, 'index'])->name('pengumuman.index');
    Route::get('/pengumuman/create', [AdminPengumumanController::class, 'create'])->name('pengumuman.create');
    Route::post('/pengumuman', [AdminPengumumanController::class, 'store'])->name('pengumuman.store');
    Route::get('/pengumuman/{pengumuman}', [AdminPengumumanController::class, 'show'])->name('pengumuman.show');
    Route::get('/pengumuman/{pengumuman}/edit', [AdminPengumumanController::class, 'edit'])->name('pengumuman.edit');
    Route::put('/pengumuman/{pengumuman}', [AdminPengumumanController::class, 'update'])->name('pengumuman.update');
    Route::delete('/pengumuman/{pengumuman}', [AdminPengumumanController::class, 'destroy'])->name('pengumuman.destroy');
    Route::get('/pengumuman/{pengumuman}/preview-file', [AdminPengumumanController::class, 'previewFile'])->name('pengumuman.preview-file');
    Route::get('/pengumuman/{pengumuman}/download-file', [AdminPengumumanController::class, 'downloadFile'])->name('pengumuman.download-file');

    // Informasi & Syarat
    Route::get('/informasi', [AdminInformasiController::class, 'index'])->name('informasi.index');
    Route::get('/informasi/create', [AdminInformasiController::class, 'create'])->name('informasi.create');
    Route::post('/informasi', [AdminInformasiController::class, 'store'])->name('informasi.store');
    Route::get('/informasi/{informasi}', [AdminInformasiController::class, 'show'])->name('informasi.show');
    Route::get('/informasi/{informasi}/edit', [AdminInformasiController::class, 'edit'])->name('informasi.edit');
    Route::put('/informasi/{informasi}', [AdminInformasiController::class, 'update'])->name('informasi.update');
    Route::delete('/informasi/{informasi}', [AdminInformasiController::class, 'destroy'])->name('informasi.destroy');
    Route::get('/informasi/{informasi}/download-file', [AdminInformasiController::class, 'downloadFile'])->name('informasi.download-file');

    // Manajemen Berkas
    Route::get('/manajemen-berkas', [AdminManajemenBerkasController::class, 'index'])->name('manajemen-berkas.index');
    Route::post('/manajemen-berkas', [AdminManajemenBerkasController::class, 'store'])->name('manajemen-berkas.store');
    Route::put('/manajemen-berkas/{persyaratanBerkas}', [AdminManajemenBerkasController::class, 'update'])->name('manajemen-berkas.update');
    Route::post('/manajemen-berkas/{persyaratanBerkas}/toggle', [AdminManajemenBerkasController::class, 'toggle'])->name('manajemen-berkas.toggle');
    Route::delete('/manajemen-berkas/{persyaratanBerkas}', [AdminManajemenBerkasController::class, 'destroy'])->name('manajemen-berkas.destroy');

    // KBK
    Route::get('/kbk', [AdminKBKController::class, 'index'])->name('kbk.index');
    Route::get('/kbk/create', [AdminKBKController::class, 'create'])->name('kbk.create');
    Route::post('/kbk', [AdminKBKController::class, 'store'])->name('kbk.store');
    Route::get('/kbk/{kbk}', [AdminKBKController::class, 'show'])->name('kbk.show');
    Route::get('/kbk/{kbk}/edit', [AdminKBKController::class, 'edit'])->name('kbk.edit');
    Route::put('/kbk/{kbk}', [AdminKBKController::class, 'update'])->name('kbk.update');
    Route::delete('/kbk/{kbk}', [AdminKBKController::class, 'destroy'])->name('kbk.destroy');

    // Manajemen User - Mahasiswa
    // Ujian Komprehensif
    Route::get('/kompre', [AdminKompreController::class, 'index'])->name('kompre.index');
    Route::get('/kompre/{kompre}', [AdminKompreController::class, 'show'])->name('kompre.show');
    Route::post('/kompre/{kompre}/periksa', [AdminKompreController::class, 'periksa'])->name('kompre.periksa');
    Route::post('/kompre/{kompre}/jadwal', [AdminKompreController::class, 'jadwalkan'])->name('kompre.jadwal');
    Route::post('/kompre/{kompre}/nilai', [AdminKompreController::class, 'nilai'])->name('kompre.nilai');
    Route::post('/kompre/{kompre}/perbaikan', [AdminKompreController::class, 'perbaikan'])->name('kompre.perbaikan');

    Route::get('/mahasiswa', [AdminMahasiswaController::class, 'index'])->name('mahasiswa.index');
    Route::get('/mahasiswa/create', [AdminMahasiswaController::class, 'create'])->name('mahasiswa.create');
    Route::post('/mahasiswa', [AdminMahasiswaController::class, 'store'])->name('mahasiswa.store');
    Route::get('/mahasiswa/{mahasiswa}', [AdminMahasiswaController::class, 'show'])->name('mahasiswa.show');
    Route::post('/mahasiswa/{mahasiswa}/verify-eligibility', [AdminMahasiswaController::class, 'verifyEligibility'])->name('mahasiswa.verify-eligibility');
    Route::put('/mahasiswa/{mahasiswa}/data-akademik', [AdminMahasiswaController::class, 'simpanDataAkademik'])->name('mahasiswa.data-akademik');
    Route::get('/mahasiswa/{mahasiswa}/edit', [AdminMahasiswaController::class, 'edit'])->name('mahasiswa.edit');
    Route::put('/mahasiswa/{mahasiswa}', [AdminMahasiswaController::class, 'update'])->name('mahasiswa.update');
    Route::delete('/mahasiswa/{mahasiswa}', [AdminMahasiswaController::class, 'destroy'])->name('mahasiswa.destroy');
    Route::post('/mahasiswa/{mahasiswa}/toggle', [AdminMahasiswaController::class, 'toggle'])->name('mahasiswa.toggle');

    // Manajemen User - Dosen & Koordinator
    Route::get('/dosen', [AdminDosenKoordinatorController::class, 'index'])->name('dosen.index');
    Route::get('/dosen/create', [AdminDosenKoordinatorController::class, 'create'])->name('dosen.create');
    Route::post('/dosen', [AdminDosenKoordinatorController::class, 'store'])->name('dosen.store');
    Route::get('/dosen/{user}', [AdminDosenKoordinatorController::class, 'show'])->name('dosen.show');
    Route::get('/dosen/{user}/edit', [AdminDosenKoordinatorController::class, 'edit'])->name('dosen.edit');
    Route::put('/dosen/{user}', [AdminDosenKoordinatorController::class, 'update'])->name('dosen.update');
    Route::delete('/dosen/{user}', [AdminDosenKoordinatorController::class, 'destroy'])->name('dosen.destroy');
    Route::post('/dosen/{user}/toggle', [AdminDosenKoordinatorController::class, 'toggle'])->name('dosen.toggle');

    // Manajemen User - Admin
    Route::get('/admin-users', [AdminUserController::class, 'index'])->name('admin-users.index');
    Route::get('/admin-users/create', [AdminUserController::class, 'create'])->name('admin-users.create');
    Route::post('/admin-users', [AdminUserController::class, 'store'])->name('admin-users.store');
    Route::get('/admin-users/{user}', [AdminUserController::class, 'show'])->name('admin-users.show');
    Route::get('/admin-users/{user}/edit', [AdminUserController::class, 'edit'])->name('admin-users.edit');
    Route::put('/admin-users/{user}', [AdminUserController::class, 'update'])->name('admin-users.update');
    Route::delete('/admin-users/{user}', [AdminUserController::class, 'destroy'])->name('admin-users.destroy');
    Route::post('/admin-users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('admin-users.toggle');

    // Topik Skripsi Admin (View + Delete only)
    Route::get('/topik-skripsi', [\App\Http\Controllers\Admin\TopikSkripsiController::class, 'index'])->name('topik-skripsi.index');
    Route::get('/topik-skripsi/{topikSkripsi}', [\App\Http\Controllers\Admin\TopikSkripsiController::class, 'show'])->name('topik-skripsi.show');
    Route::delete('/topik-skripsi/{topikSkripsi}', [\App\Http\Controllers\Admin\TopikSkripsiController::class, 'destroy'])->name('topik-skripsi.destroy');

    // Validasi Sempro
    Route::get('/pendaftaran/sempro', [AdminPendaftaranSemproController::class, 'index'])->name('pendaftaran.sempro.index');
    Route::post('/pendaftaran/sempro/berkas/{berkas}', [AdminPendaftaranSemproController::class, 'updateBerkas'])->name('pendaftaran.sempro.update-berkas');
    Route::post('/pendaftaran/sempro/{mahasiswa}/validate-all', [AdminPendaftaranSemproController::class, 'validateAll'])->name('pendaftaran.sempro.validate-all');
    Route::get('/pendaftaran/sempro/{mahasiswa}', [AdminPendaftaranSemproController::class, 'show'])->name('pendaftaran.sempro.show');
    // Validasi Semhas
    Route::get('/pendaftaran/semhas', [AdminPendaftaranSemhasController::class, 'index'])->name('pendaftaran.semhas.index');
    Route::post('/pendaftaran/semhas/berkas/{berkas}', [AdminPendaftaranSemhasController::class, 'updateBerkas'])->name('pendaftaran.semhas.update-berkas');
    Route::post('/pendaftaran/semhas/{mahasiswa}/validate-all', [AdminPendaftaranSemhasController::class, 'validateAll'])->name('pendaftaran.semhas.validate-all');
    Route::get('/pendaftaran/semhas/{mahasiswa}', [AdminPendaftaranSemhasController::class, 'show'])->name('pendaftaran.semhas.show');
    // Validasi Sidang
    Route::get('/pendaftaran/sidang', [AdminPendaftaranSidangController::class, 'index'])->name('pendaftaran.sidang.index');
    Route::post('/pendaftaran/sidang/berkas/{berkas}', [AdminPendaftaranSidangController::class, 'updateBerkas'])->name('pendaftaran.sidang.update-berkas');
    Route::post('/pendaftaran/sidang/{mahasiswa}/validate-all', [AdminPendaftaranSidangController::class, 'validateAll'])->name('pendaftaran.sidang.validate-all');
    Route::get('/pendaftaran/sidang/{mahasiswa}', [AdminPendaftaranSidangController::class, 'show'])->name('pendaftaran.sidang.show');
    // Evaluasi Publikasi
    Route::get('/pendaftaran/evaluasi-publikasi', [AdminPendaftaranEvaluasiPublikasiController::class, 'index'])->name('pendaftaran.evaluasi-publikasi.index');
    Route::post('/pendaftaran/evaluasi-publikasi/berkas/{berkas}', [AdminPendaftaranEvaluasiPublikasiController::class, 'updateBerkas'])->name('pendaftaran.evaluasi-publikasi.update-berkas');
    Route::post('/pendaftaran/evaluasi-publikasi/{mahasiswa}/validate-all', [AdminPendaftaranEvaluasiPublikasiController::class, 'validateAll'])->name('pendaftaran.evaluasi-publikasi.validate-all');
    Route::get('/pendaftaran/evaluasi-publikasi/{mahasiswa}', [AdminPendaftaranEvaluasiPublikasiController::class, 'show'])->name('pendaftaran.evaluasi-publikasi.show');

    // Penjadwalan Sempro
    Route::get('/administrasi-akhir', [\App\Http\Controllers\Admin\AdministrasiAkhirController::class, 'index'])->name('administrasi-akhir.index');
    Route::get('/administrasi-akhir/{usulan}', [\App\Http\Controllers\Admin\AdministrasiAkhirController::class, 'show'])->name('administrasi-akhir.show');
    Route::post('/administrasi-akhir/{usulan}/selesai', [\App\Http\Controllers\Admin\AdministrasiAkhirController::class, 'selesai'])->name('administrasi-akhir.selesai');
    Route::post('/administrasi-akhir/berkas/{berkasAkhir}', [\App\Http\Controllers\Admin\AdministrasiAkhirController::class, 'update'])->name('administrasi-akhir.update');

    Route::get('/pelaksanaan/{jadwal}', [\App\Http\Controllers\Admin\PelaksanaanSeminarController::class, 'edit'])->name('pelaksanaan.edit');
    Route::post('/pelaksanaan/{jadwal}', [\App\Http\Controllers\Admin\PelaksanaanSeminarController::class, 'update'])->name('pelaksanaan.update');
    Route::get('/pelaksanaan/{jadwal}/foto/{posisi}', [\App\Http\Controllers\Admin\PelaksanaanSeminarController::class, 'foto'])->whereIn('posisi', ['depan', 'belakang'])->name('pelaksanaan.foto');

    Route::get('/penjadwalan', [AdminPenjadwalanController::class, 'index'])->name('penjadwalan.index');
    Route::get('/penjadwalan/print', [AdminPenjadwalanController::class, 'previewPrint'])->name('penjadwalan.print');
    Route::post('/penjadwalan/print', [AdminPenjadwalanController::class, 'print'])->name('penjadwalan.print.generate');
    Route::get('/penjadwalan/sempro', [AdminPenjadwalanSemproController::class, 'index'])->name('penjadwalan.sempro.index');
    Route::get('/penjadwalan/sempro/{mahasiswa}/edit', [AdminPenjadwalanSemproController::class, 'edit'])->name('penjadwalan.sempro.edit');
    Route::post('/penjadwalan/sempro/{mahasiswa}', [AdminPenjadwalanSemproController::class, 'update'])->name('penjadwalan.sempro.update');
    // Penjadwalan Semhas
    Route::get('/penjadwalan/semhas', [AdminPenjadwalanSemhasController::class, 'index'])->name('penjadwalan.semhas.index');
    Route::get('/penjadwalan/semhas/{mahasiswa}/edit', [AdminPenjadwalanSemhasController::class, 'edit'])->name('penjadwalan.semhas.edit');
    Route::post('/penjadwalan/semhas/{mahasiswa}', [AdminPenjadwalanSemhasController::class, 'update'])->name('penjadwalan.semhas.update');
    // Penjadwalan Sidang
    Route::get('/penjadwalan/sidang', [AdminPenjadwalanSidangController::class, 'index'])->name('penjadwalan.sidang.index');
    Route::get('/penjadwalan/sidang/{mahasiswa}/edit', [AdminPenjadwalanSidangController::class, 'edit'])->name('penjadwalan.sidang.edit');
    Route::post('/penjadwalan/sidang/{mahasiswa}', [AdminPenjadwalanSidangController::class, 'update'])->name('penjadwalan.sidang.update');
    // Penjadwalan Evaluasi Publikasi
    Route::get('/penjadwalan/evaluasi-publikasi', [AdminPenjadwalanEvaluasiPublikasiController::class, 'index'])->name('penjadwalan.evaluasi-publikasi.index');
    Route::get('/penjadwalan/evaluasi-publikasi/{mahasiswa}/edit', [AdminPenjadwalanEvaluasiPublikasiController::class, 'edit'])->name('penjadwalan.evaluasi-publikasi.edit');
    Route::post('/penjadwalan/evaluasi-publikasi/{mahasiswa}', [AdminPenjadwalanEvaluasiPublikasiController::class, 'update'])->name('penjadwalan.evaluasi-publikasi.update');

    Route::get('/monitoring-tahap', [AdminMonitoringTahapController::class, 'index'])->name('monitoring-tahap.index');
    Route::get('/monitoring-tahap/{hasilTahap}', [AdminMonitoringTahapController::class, 'show'])->name('monitoring-tahap.show');
});

// Routes untuk Pengumuman (semua user yang authenticated)
Route::middleware(['auth', 'verified'])->name('pengumuman.')->group(function () {
    Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('index');
    Route::get('/pengumuman/{pengumuman}', [PengumumanController::class, 'show'])->name('show');
    Route::get('/pengumuman/{pengumuman}/preview-file', [PengumumanController::class, 'previewFile'])->name('preview-file');
    Route::get('/pengumuman/{pengumuman}/download-file', [PengumumanController::class, 'downloadFile'])->name('download-file');
});

require __DIR__.'/auth.php';
