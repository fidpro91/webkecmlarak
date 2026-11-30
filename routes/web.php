<?php

use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DownloadCategoryController as AdminDownloadCategoryController;
use App\Http\Controllers\Admin\DownloadController as AdminDownloadController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\OfficialController as AdminOfficialController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\SliderController as AdminSliderController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VillageController as AdminVillageController;
use App\Http\Controllers\Frontend\ArticleController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\DownloadController;
use App\Http\Controllers\Frontend\GalleryController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\MenuPageController;
use App\Http\Controllers\Frontend\ProfileController;
use App\Http\Controllers\Frontend\ServiceController;
use App\Http\Controllers\Frontend\SimpelController;
use App\Http\Controllers\Frontend\SimpelDispensasiController;
use App\Http\Controllers\Frontend\SimpelKelahiranController;
use App\Http\Controllers\Frontend\SimpelKematianController;
use App\Http\Controllers\Frontend\SimpelKkController;
use App\Http\Controllers\Frontend\SimpelLegalisasiController;
use App\Http\Controllers\Frontend\SimpelPindahController;
use App\Http\Controllers\Frontend\SimpelSktmController;
use App\Http\Controllers\Frontend\StatisticController;
use App\Http\Controllers\Frontend\VillageController;
use App\Http\Controllers\SimpelAdmin\AuthController as SimpelAdminAuthController;
use App\Http\Controllers\SimpelAdmin\AuditLogController as SimpelAdminAuditController;
use App\Http\Controllers\SimpelAdmin\ExecutiveDashboardController as SimpelAdminExecutiveController;
use App\Http\Controllers\SimpelAdmin\JadwalController as SimpelAdminJadwalController;
use App\Http\Controllers\SimpelAdmin\LoketController as SimpelAdminLoketController;
use App\Http\Controllers\SimpelAdmin\PengaduanController as SimpelAdminPengaduanController;
use App\Http\Controllers\SimpelAdmin\SkmController as SimpelAdminSkmController;
use App\Http\Controllers\SimpelAdmin\SystemAdminController as SimpelAdminSystemController;
use App\Http\Controllers\SimpelAdmin\TindakLanjutController as SimpelAdminTindakLanjutController;
use App\Http\Controllers\SimpelAdmin\VerificationController as SimpelVerificationController;
use App\Http\Controllers\SimpelAdmin\WaTemplateAndTrackerController as SimpelAdminWaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Publik (Frontend)
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/profil', [ProfileController::class, 'index'])->name('profile');
Route::redirect('/visi-dan-misi', '/profil#visimisi')->name('visi-dan-misi');
Route::redirect('/sejarah-kecamatan', '/profil#sejarah')->name('sejarah-kecamatan');
Route::redirect('/struktur-organisasi', '/profil#struktur')->name('struktur-organisasi');
Route::get('/berita', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/berita/{slug}', [ArticleController::class, 'show'])->name('articles.show');
Route::get('/data-desa', [VillageController::class, 'index'])->name('villages.index');
Route::get('/data-desa/{slug}', [VillageController::class, 'show'])->name('villages.show');
Route::get('/layanan', [ServiceController::class, 'index'])->name('services.index');
Route::get('/layanan/simpel', [SimpelController::class, 'index'])->name('simpel.index');
Route::post('/layanan/simpel/lacak', [SimpelController::class, 'track'])->name('simpel.track');
Route::post('/layanan/simpel/lacak/{kodeLacak}/perbaiki', [SimpelController::class, 'resubmitDocuments'])->name('simpel.track.resubmit');
Route::post('/layanan/simpel/pengaduan', [SimpelController::class, 'kirimPengaduan'])->name('simpel.pengaduan.store');
Route::post('/layanan/simpel/pengaduan/lacak', [SimpelController::class, 'lacakPengaduan'])->name('simpel.pengaduan.track');
Route::post('/layanan/simpel/kelahiran/{kodeLacak}/perbaiki', [SimpelController::class, 'resubmitDocuments'])->name('simpel.kelahiran.resubmit');
Route::get('/layanan/simpel/kelahiran', [SimpelKelahiranController::class, 'create'])->name('simpel.kelahiran.create');
Route::post('/layanan/simpel/kelahiran', [SimpelKelahiranController::class, 'store'])->name('simpel.kelahiran.store');
Route::get('/layanan/simpel/kelahiran/{kodeLacak}/f201', [SimpelKelahiranController::class, 'printF201'])->name('simpel.kelahiran.f201');
Route::get('/layanan/simpel/kartu-keluarga', [SimpelKkController::class, 'create'])->name('simpel.kk.create');
Route::post('/layanan/simpel/kartu-keluarga', [SimpelKkController::class, 'store'])->name('simpel.kk.store');
Route::get('/layanan/simpel/pindah', [SimpelPindahController::class, 'create'])->name('simpel.pindah.create');
Route::post('/layanan/simpel/pindah', [SimpelPindahController::class, 'store'])->name('simpel.pindah.store');
Route::get('/layanan/simpel/pindah/{kodeLacak}/f103', [SimpelPindahController::class, 'printF103'])->name('simpel.pindah.f103');
Route::get('/layanan/simpel/kematian', [SimpelKematianController::class, 'create'])->name('simpel.kematian.create');
Route::post('/layanan/simpel/kematian', [SimpelKematianController::class, 'store'])->name('simpel.kematian.store');
Route::get('/layanan/simpel/dispensasi-nikah', [SimpelDispensasiController::class, 'create'])->name('simpel.dispensasi.create');
Route::post('/layanan/simpel/dispensasi-nikah', [SimpelDispensasiController::class, 'store'])->name('simpel.dispensasi.store');
Route::get('/layanan/simpel/sktm', [SimpelSktmController::class, 'create'])->name('simpel.sktm.create');
Route::post('/layanan/simpel/sktm', [SimpelSktmController::class, 'store'])->name('simpel.sktm.store');
Route::get('/layanan/simpel/legalisasi', [SimpelLegalisasiController::class, 'create'])->name('simpel.legalisasi.create');
Route::post('/layanan/simpel/legalisasi', [SimpelLegalisasiController::class, 'store'])->name('simpel.legalisasi.store');
Route::redirect('/simpel', '/layanan/simpel')->name('simpel.redirect');
Route::redirect('/pelayanan/simpel', '/layanan/simpel');
Route::get('/galeri', [GalleryController::class, 'index'])->name('galleries.index');

// Download routes
Route::get('/download', [DownloadController::class, 'index'])->name('downloads.index');
Route::get('/download/{id}/preview', [DownloadController::class, 'preview'])->name('downloads.preview');
Route::get('/download/{id}/unduh', [DownloadController::class, 'download'])->name('downloads.download');

// Contact routes (with rate limiting)
Route::get('/kontak', [ContactController::class, 'index'])->name('contact.index');
Route::post('/kontak', [ContactController::class, 'store'])->middleware('throttle:6,1')->name('contact.store');

// Statistics
Route::get('/statistik', [StatisticController::class, 'index'])->name('statistics.index');

// Redirect /dashboard Breeze to /admin/dashboard
Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware('auth')->name('dashboard');

/*
|--------------------------------------------------------------------------
| Web Routes - Administrator
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);

    // Sliders
    Route::resource('sliders', AdminSliderController::class)->except(['show']);

    // Dynamic Menus
    Route::resource('menus', AdminMenuController::class)->except(['show']);

    // News Categories & Articles
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::post('articles/generate-ai', [AdminArticleController::class, 'generateAi'])->name('articles.generate-ai');
    Route::post('articles/upload-image', [AdminArticleController::class, 'uploadImage'])->name('articles.upload-image');
    Route::resource('articles', AdminArticleController::class)->except(['show']);

    // Villages
    Route::resource('villages', AdminVillageController::class)->except(['show']);

    // Public Services
    Route::resource('services', AdminServiceController::class)->except(['show']);

    // Galleries
    Route::resource('galleries', AdminGalleryController::class)->except(['show']);

    // Officials & Bagan Struktur Organisasi
    Route::post('/officials/bagan', [AdminOfficialController::class, 'updateBagan'])->name('officials.update-bagan');
    Route::delete('/officials/bagan', [AdminOfficialController::class, 'deleteBagan'])->name('officials.delete-bagan');
    Route::post('/officials/bagan/sync', [AdminOfficialController::class, 'syncBagan'])->name('officials.sync-bagan');
    Route::get('/officials/bagan/template', [AdminOfficialController::class, 'downloadTemplate'])->name('officials.download-template');
    Route::resource('officials', AdminOfficialController::class)->except(['show']);

    // Downloads
    Route::resource('download-categories', AdminDownloadCategoryController::class)->except(['show']);
    Route::resource('downloads', AdminDownloadController::class)->except(['show']);

    // Messages
    Route::get('/messages', [AdminMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{message}', [AdminMessageController::class, 'show'])->name('messages.show');
    Route::patch('/messages/{message}/toggle-status', [AdminMessageController::class, 'updateStatus'])->name('messages.toggle-status');
    Route::delete('/messages/{message}', [AdminMessageController::class, 'destroy'])->name('messages.destroy');

    // General Settings
    Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');

    // Profile & Social Media Accounts
    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/social-accounts', [AdminProfileController::class, 'storeSocialAccount'])->name('profile.social-accounts.store');
    Route::put('/profile/social-accounts/{socialAccount}', [AdminProfileController::class, 'updateSocialAccount'])->name('profile.social-accounts.update');
    Route::delete('/profile/social-accounts/{socialAccount}', [AdminProfileController::class, 'destroySocialAccount'])->name('profile.social-accounts.destroy');
    Route::post('/profile/social-accounts/{socialAccount}/toggle', [AdminProfileController::class, 'toggleSocialAccount'])->name('profile.social-accounts.toggle');
    Route::post('/profile/social-accounts/{socialAccount}/test', [AdminProfileController::class, 'testSocialAccount'])->name('profile.social-accounts.test');

    // Users Management (Super Admin only)
    Route::middleware('super_admin')->group(function () {
        Route::resource('users', AdminUserController::class)->except(['show']);
    });
});

/*
|--------------------------------------------------------------------------
| Web Routes - Admin Verifikasi Aplikasi Simpel (Terpisah dari Admin Website)
|--------------------------------------------------------------------------
*/

Route::prefix('simpel-admin')->name('simpel.admin.')->group(function () {
    Route::get('/login', [SimpelAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SimpelAdminAuthController::class, 'login'])->name('login.store');
    Route::post('/logout', [SimpelAdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'simpel_verifier'])->group(function () {
        // Modul F: Dasbor Eksekutif Camat, Sekcam, & Kasi Pelayanan
        Route::middleware('simpel_role:camat,sekcam,kasi_pelayanan')->group(function () {
            Route::get('/eksekutif', [SimpelAdminExecutiveController::class, 'index'])->name('eksekutif');
        });

        // Modul B & C: Antrean, Verifikasi, & Penandatanganan Berkas (Tidak dapat diakses oleh Pengelola Sistem & Pengelola Pengaduan)
        Route::middleware('simpel_role:petugas_loket,kasi_pelayanan,camat,sekcam')->group(function () {
            Route::get('/', [SimpelVerificationController::class, 'index'])->name('dashboard');
            Route::get('/dashboard', [SimpelVerificationController::class, 'index']);
            Route::get('/permohonan/{permohonan}', [SimpelVerificationController::class, 'show'])->name('permohonan.show');
            Route::post('/permohonan/{permohonan}/status', [SimpelVerificationController::class, 'updateStatus'])->name('permohonan.status');
            Route::get('/permohonan/{permohonan}/cetak-f201', [SimpelVerificationController::class, 'printF201'])->name('permohonan.f201');
            Route::get('/permohonan/{permohonan}/cetak-f103', [SimpelVerificationController::class, 'printF103'])->name('permohonan.f103');
            Route::get('/dokumen/{dokumen}/preview', [SimpelVerificationController::class, 'previewDocument'])->name('dokumen.preview');
        });

        // Verifikasi Checklist Dokumen & Pendaftaran Langsung Loket PATEN (Khusus Petugas Loket & Kasi Pelayanan)
        Route::middleware('simpel_role:petugas_loket,kasi_pelayanan')->group(function () {
            Route::post('/dokumen/{dokumen}/verifikasi', [SimpelVerificationController::class, 'verifyDocument'])->name('dokumen.verify');
            Route::get('/loket/buat', [SimpelAdminLoketController::class, 'create'])->name('loket.create');
            Route::post('/loket', [SimpelAdminLoketController::class, 'store'])->name('loket.store');
        });

        // Modul D: Jadwal Petugas & Hari Libur
        Route::middleware('simpel_role:petugas_loket,kasi_pelayanan,camat,sekcam,admin')->group(function () {
            Route::get('/jadwal', [SimpelAdminJadwalController::class, 'index'])->name('jadwal.index');
            Route::post('/jadwal/{jadwal}/status', [SimpelAdminJadwalController::class, 'updateStatus'])->name('jadwal.status');
        });

        Route::middleware('simpel_role:kasi_pelayanan,admin')->group(function () {
            Route::post('/jadwal', [SimpelAdminJadwalController::class, 'storeJadwal'])->name('jadwal.store');
            Route::delete('/jadwal/{jadwal}', [SimpelAdminJadwalController::class, 'destroyJadwal'])->name('jadwal.destroy');
            Route::post('/hari-libur', [SimpelAdminJadwalController::class, 'storeHariLibur'])->name('hari-libur.store');
            Route::delete('/hari-libur/{hariLibur}', [SimpelAdminJadwalController::class, 'destroyHariLibur'])->name('hari-libur.destroy');
            Route::post('/pengaturan-jam', [SimpelAdminJadwalController::class, 'updatePengaturanJam'])->name('pengaturan-jam.store');
        });

        // Modul E: Pengaduan, Tindak Lanjut SKM/FKP, & Nilai SKM
        Route::middleware('simpel_role:pengelola_pengaduan,kasi_pelayanan,camat,sekcam,petugas_loket')->group(function () {
            Route::get('/pengaduan', [SimpelAdminPengaduanController::class, 'index'])->name('pengaduan.index');
            Route::get('/pengaduan/{pengaduan}', [SimpelAdminPengaduanController::class, 'show'])->name('pengaduan.show');
            Route::get('/pengaduan/{pengaduan}/lampiran', [SimpelAdminPengaduanController::class, 'downloadLampiran'])->name('pengaduan.lampiran');
            Route::get('/tindak-lanjut', [SimpelAdminTindakLanjutController::class, 'index'])->name('tindak-lanjut.index');
            Route::get('/tindak-lanjut/{tindakLanjut}/bukti', [SimpelAdminTindakLanjutController::class, 'downloadBukti'])->name('tindak-lanjut.bukti');
            Route::get('/skm', [SimpelAdminSkmController::class, 'index'])->name('skm.index');
        });

        Route::middleware('simpel_role:pengelola_pengaduan,kasi_pelayanan,petugas_loket')->group(function () {
            Route::post('/pengaduan', [SimpelAdminPengaduanController::class, 'store'])->name('pengaduan.store');
            Route::post('/tindak-lanjut/{tindakLanjut}/realisasi', [SimpelAdminTindakLanjutController::class, 'updateRealisasi'])->name('tindak-lanjut.realisasi');
        });

        Route::middleware('simpel_role:pengelola_pengaduan,kasi_pelayanan')->group(function () {
            Route::post('/pengaduan/{pengaduan}/tanggapan', [SimpelAdminPengaduanController::class, 'tanggapi'])->name('pengaduan.tanggapan');
            Route::post('/tindak-lanjut', [SimpelAdminTindakLanjutController::class, 'store'])->name('tindak-lanjut.store');
            Route::post('/skm', [SimpelAdminSkmController::class, 'store'])->name('skm.store');
        });

        // Master Template WA & Tracker Pengiriman Pesan WA (WARA Ponorogo API)
        Route::middleware('simpel_role:admin,kasi_pelayanan,petugas_loket,camat,sekcam')->group(function () {
            Route::get('/notifikasi-log', [SimpelAdminWaController::class, 'tracker'])->name('notifikasi.index');
            Route::get('/template-wa', [SimpelAdminWaController::class, 'templates'])->name('template-wa.index');
        });

        Route::middleware('simpel_role:admin,kasi_pelayanan,petugas_loket')->group(function () {
            Route::post('/notifikasi-log/{notifikasiLog}/retry', [SimpelAdminWaController::class, 'retrySend'])->name('notifikasi.retry');
        });

        Route::middleware('simpel_role:admin,kasi_pelayanan')->group(function () {
            Route::put('/template-wa/{template}', [SimpelAdminWaController::class, 'updateTemplate'])->name('template-wa.update');
            Route::post('/template-wa/gateway', [SimpelAdminWaController::class, 'updateGatewayConfig'])->name('template-wa.gateway');
            Route::post('/template-wa/test-send', [SimpelAdminWaController::class, 'testSend'])->name('template-wa.test');
        });

        // Jejak Audit (Pengelola Sistem, Kasi Pelayanan, & Pimpinan)
        Route::middleware('simpel_role:admin,kasi_pelayanan,camat,sekcam')->group(function () {
            Route::get('/audit-log', [SimpelAdminAuditController::class, 'index'])->name('audit.index');
        });

        // Modul G: Administrasi Sistem (Khusus Pengelola Sistem Simpel / roles.kode = 'admin')
        Route::middleware('simpel_role:admin')->prefix('sistem')->name('sistem.')->group(function () {
            Route::get('/', [SimpelAdminSystemController::class, 'index'])->name('index');
            Route::post('/akun', [SimpelAdminSystemController::class, 'storeUser'])->name('akun.store');
            Route::put('/akun/{user}', [SimpelAdminSystemController::class, 'updateUser'])->name('akun.update');
            Route::put('/layanan/{layanan}', [SimpelAdminSystemController::class, 'updateLayanan'])->name('layanan.update');
            Route::post('/persyaratan', [SimpelAdminSystemController::class, 'storePersyaratan'])->name('persyaratan.store');
            Route::put('/persyaratan/{persyaratan}', [SimpelAdminSystemController::class, 'updatePersyaratan'])->name('persyaratan.update');
            Route::post('/desa', [SimpelAdminSystemController::class, 'storeDesa'])->name('desa.store');
            Route::post('/parameter', [SimpelAdminSystemController::class, 'updateParameter'])->name('parameter.update');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Authentication Routes (Breeze)
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Fallback Route for Dynamic Menu Pages (MUST BE LAST)
|--------------------------------------------------------------------------
*/
Route::get('/{slug}', [MenuPageController::class, 'show'])->name('page.show');
