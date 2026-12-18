<?php

use App\Http\Controllers\Admin\AccountingController;
use App\Http\Controllers\Admin\AchievementController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AdvisorController;
use App\Http\Controllers\Admin\ArticleController as AdminArticleController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BackgroundMusicController;
use App\Http\Controllers\Admin\BloodDonationEventController;
use App\Http\Controllers\Admin\BloodDonorRegistrationController;
use App\Http\Controllers\Admin\BloodStockController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CompetitionBankAccountController;
use App\Http\Controllers\Admin\CompetitionBroadcastController;
use App\Http\Controllers\Admin\CompetitionCheckinController;
use App\Http\Controllers\Admin\CompetitionEventController;
use App\Http\Controllers\Admin\CompetitionFeeController;
use App\Http\Controllers\Admin\CompetitionGalleryController;
use App\Http\Controllers\Admin\CompetitionInfoMenuController;
use App\Http\Controllers\Admin\CompetitionJuryController;
use App\Http\Controllers\Admin\CompetitionLeaderboardController;
use App\Http\Controllers\Admin\CompetitionMascotController;
use App\Http\Controllers\Admin\CompetitionMutationController;
use App\Http\Controllers\Admin\CompetitionParticipantController;
use App\Http\Controllers\Admin\CompetitionQuotaController;
use App\Http\Controllers\Admin\CompetitionRegistrationController;
use App\Http\Controllers\Admin\CompetitionReportController;
use App\Http\Controllers\Admin\CompetitionScoreController;
use App\Http\Controllers\Admin\CompetitionSponsorController;
use App\Http\Controllers\Admin\ContentSetupController;
use App\Http\Controllers\Admin\CustomReceiptController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryCategoryController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\HeroSlideController;
use App\Http\Controllers\Admin\MediaManagerController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MemberRegistrationController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\OrganizationGuidelineController;
use App\Http\Controllers\Admin\ParkingManagementController;
use App\Http\Controllers\Admin\PopupBannerController;
use App\Http\Controllers\Admin\UksHotlineController;
use App\Http\Controllers\Admin\UserPermissionController;
use App\Http\Controllers\Admin\WiraAgentKnowledgeController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\Jury\JuryPortalController;
use App\Http\Controllers\MemberAreaController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ParkingOfficerController;
use App\Http\Controllers\ParticipantPortalController;
use App\Http\Controllers\WiraAgentController;
use App\Models\CompetitionInfoMenu;
use App\Services\OrganizationSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Front-Office PMR WIRA SMAN 1 CIAWI)
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/tentang-kami', [PageController::class, 'tentangKami'])->name('tentang-kami');
Route::get('/pedoman-organisasi', [PageController::class, 'pedomanOrganisasi'])->name('pedoman-organisasi');
Route::get('/tentang-kami/pedoman', fn () => redirect()->route('pedoman-organisasi'));
Route::get('/kegiatan', [PageController::class, 'kegiatan'])->name('kegiatan');
Route::get('/kegiatan/{slug}', [PageController::class, 'kegiatanShow'])->name('kegiatan.show');
Route::get('/galeri', [PageController::class, 'galeri'])->name('galeri');
Route::get('/donor-darah', [PageController::class, 'donorDarah'])->name('donor-darah');
Route::get('/kontak', [PageController::class, 'kontak'])->name('kontak');
Route::get('/prestasi', [AchievementController::class, 'publicIndex'])->name('prestasi.index');
Route::get('/popup-banner/{id}/click', [PageController::class, 'popupBannerClick'])->name('popup-banner.click');
Route::post('/popup-banner/{id}/impression', [PageController::class, 'popupBannerImpression'])->name('popup-banner.impression');
Route::get('/mars-pmi-audio', [BackgroundMusicController::class, 'streamAudio'])->name('mars-pmi.stream');
Route::post('/daftar-anggota', [PageController::class, 'storeRegistration'])->name('daftar-anggota.store');
Route::post('/donor-darah/daftar', [PageController::class, 'storeDonorRegistration'])->name('donor-darah.store');

// Artikel Publik
Route::get('/artikel', [ArticleController::class, 'index'])->name('artikel.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('artikel.show');

// Chatbot AI Wira Agent
Route::post('/api/wira-agent/chat', [WiraAgentController::class, 'chat'])->name('wira-agent.chat');

// Fallback redirect for auth middleware default login route
Route::get('/login', function () {
    return redirect()->route('admin.login');
})->name('login');

/*
|--------------------------------------------------------------------------
| Backoffice / Admin Routes (CMS Pengelola Artikel & Konten)
|--------------------------------------------------------------------------
*/
// Alias / Shortcut Akses URL /backoffice
Route::get('/backoffice', function () {
    if (auth()->check()) {
        return auth()->user()->canAccessBackoffice()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('member.profile');
    }

    return redirect()->route('admin.login');
})->name('backoffice');

Route::redirect('/backoffice/login', '/admin/login');
Route::redirect('/backoffice/dashboard', '/admin/dashboard');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    })->name('index');

    // Auth
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Aktivasi Akun Pertama Kali (Buat Password Baru)
    Route::get('/aktivasi-akun', [AuthController::class, 'showActivationForm'])->name('activate');
    Route::post('/aktivasi-akun', [AuthController::class, 'activateAccount'])->name('activate.submit');

    // Lupa Kata Sandi & Reset Password via Tautan Email
    Route::get('/lupa-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.forgot');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    // Protected Admin Routes with RBAC Middleware
    Route::middleware(['auth', 'backoffice.role'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Manajemen Artikel
        Route::resource('artikel', AdminArticleController::class)->names([
            'index' => 'articles.index',
            'create' => 'articles.create',
            'store' => 'articles.store',
            'edit' => 'articles.edit',
            'update' => 'articles.update',
            'destroy' => 'articles.destroy',
        ]);

        // Manajemen Kategori Artikel
        Route::resource('kategori-artikel', CategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names([
                'index' => 'categories.index',
                'store' => 'categories.store',
                'update' => 'categories.update',
                'destroy' => 'categories.destroy',
            ]);
        Route::post('kategori-artikel/quick-store', [CategoryController::class, 'quickStore'])->name('categories.quick-store');

        // Pusat Kelola Gambar & Media Web Terpadu
        Route::get('/media-manager', [MediaManagerController::class, 'index'])->name('media-manager.index');
        Route::post('/media-manager/section', [MediaManagerController::class, 'updateSection'])->name('media-manager.update-section');
        Route::post('/media-manager/section/reset', [MediaManagerController::class, 'resetSection'])->name('media-manager.reset-section');

        // Setup Konten Website (Beranda, Tentang Kami, dll)
        Route::prefix('setup-konten')->name('content-setup.')->group(function () {
            Route::get('/beranda', [ContentSetupController::class, 'home'])->name('home');
            Route::post('/beranda/profil', [ContentSetupController::class, 'updateHomeProfile'])->name('home.profile.update');
            Route::post('/beranda/profil/reset', [ContentSetupController::class, 'resetHomeProfile'])->name('home.profile.reset');
            Route::post('/beranda/pilar', [ContentSetupController::class, 'updateHomePillars'])->name('home.pillars.update');
            Route::post('/beranda/pilar/reset', [ContentSetupController::class, 'resetHomePillars'])->name('home.pillars.reset');

            // Setup Konten Halaman Tentang Kami
            Route::get('/tentang-kami', [ContentSetupController::class, 'about'])->name('about');
            Route::post('/tentang-kami/mengenal', [ContentSetupController::class, 'updateAboutIntro'])->name('about.intro.update');
            Route::post('/tentang-kami/mengenal/reset', [ContentSetupController::class, 'resetAboutIntro'])->name('about.intro.reset');
            Route::post('/tentang-kami/tri-bakti', [ContentSetupController::class, 'updateAboutTriBakti'])->name('about.tri-bakti.update');
            Route::post('/tentang-kami/tri-bakti/reset', [ContentSetupController::class, 'resetAboutTriBakti'])->name('about.tri-bakti.reset');
            Route::post('/tentang-kami/prinsip', [ContentSetupController::class, 'updateAboutPrinciples'])->name('about.principles.update');
            Route::post('/tentang-kami/prinsip/reset', [ContentSetupController::class, 'resetAboutPrinciples'])->name('about.principles.reset');
            Route::post('/tentang-kami/visi-misi', [ContentSetupController::class, 'updateAboutVisionMission'])->name('about.vision-mission.update');
            Route::post('/tentang-kami/visi-misi/reset', [ContentSetupController::class, 'resetAboutVisionMission'])->name('about.vision-mission.reset');
        });

        // Pengaturan Slider Hero Banner
        Route::resource('hero-slides', HeroSlideController::class)->names([
            'index' => 'hero-slides.index',
            'create' => 'hero-slides.create',
            'store' => 'hero-slides.store',
            'edit' => 'hero-slides.edit',
            'update' => 'hero-slides.update',
            'destroy' => 'hero-slides.destroy',
        ]);

        // Pengaturan Popup Banner Iklan & Pengumuman
        Route::get('/popup-banner', [PopupBannerController::class, 'index'])->name('popup-banner.index');
        Route::post('/popup-banner', [PopupBannerController::class, 'store'])->name('popup-banner.store');
        Route::post('/popup-banner/{id}/toggle', [PopupBannerController::class, 'toggle'])->name('popup-banner.toggle');
        Route::delete('/popup-banner/{id}', [PopupBannerController::class, 'destroy'])->name('popup-banner.destroy');

        // Pengaturan Musik Latar (Mars PMI)
        Route::get('/background-music', [BackgroundMusicController::class, 'index'])->name('background-music.index');
        Route::put('/background-music', [BackgroundMusicController::class, 'update'])->name('background-music.update');
        Route::post('/background-music/reset', [BackgroundMusicController::class, 'resetDefault'])->name('background-music.reset');

        // Pengaturan Hotline & Siaga UKS
        Route::get('/uks-hotline', [UksHotlineController::class, 'index'])->name('uks-hotline.index');
        Route::put('/uks-hotline', [UksHotlineController::class, 'update'])->name('uks-hotline.update');
        Route::match(['post', 'patch'], '/uks-hotline/toggle', [UksHotlineController::class, 'toggleStatus'])->name('uks-hotline.toggle');

        // Kelola Kegiatan & Agenda
        Route::resource('kegiatan', ActivityController::class)->names([
            'index' => 'activities.index',
            'create' => 'activities.create',
            'store' => 'activities.store',
            'edit' => 'activities.edit',
            'update' => 'activities.update',
            'destroy' => 'activities.destroy',
        ]);

        // Bagan Kepengurusan (Struktur Organisasi)
        Route::get('/bagan-kepengurusan', [OrganizationController::class, 'index'])->name('organization.index');
        Route::post('/bagan-kepengurusan/sync-from-members', [OrganizationController::class, 'syncFromMembers'])->name('organization.sync-from-members');
        Route::put('/bagan-kepengurusan/setting', [OrganizationController::class, 'updateSetting'])->name('organization.setting.update');
        Route::get('/bagan-kepengurusan/create', [OrganizationController::class, 'create'])->name('organization.create');
        Route::post('/bagan-kepengurusan', [OrganizationController::class, 'store'])->name('organization.store');
        Route::get('/bagan-kepengurusan/{member}/edit', [OrganizationController::class, 'edit'])->name('organization.edit');
        Route::put('/bagan-kepengurusan/{member}', [OrganizationController::class, 'update'])->name('organization.update');
        Route::delete('/bagan-kepengurusan/{member}', [OrganizationController::class, 'destroy'])->name('organization.destroy');

        // Pedoman Organisasi (GBHO & PPUO)
        Route::get('/pedoman-organisasi', [OrganizationGuidelineController::class, 'index'])->name('organization-guidelines.index');
        Route::put('/pedoman-organisasi/gbho', [OrganizationGuidelineController::class, 'updateGbho'])->name('organization-guidelines.update-gbho');
        Route::post('/pedoman-organisasi/strategy', [OrganizationGuidelineController::class, 'storeStrategy'])->name('organization-guidelines.store-strategy');
        Route::put('/pedoman-organisasi/strategy/{strategy}', [OrganizationGuidelineController::class, 'updateStrategy'])->name('organization-guidelines.update-strategy');
        Route::delete('/pedoman-organisasi/strategy/{strategy}', [OrganizationGuidelineController::class, 'destroyStrategy'])->name('organization-guidelines.destroy-strategy');
        Route::post('/pedoman-organisasi/chapter', [OrganizationGuidelineController::class, 'storeChapter'])->name('organization-guidelines.store-chapter');
        Route::put('/pedoman-organisasi/chapter/{chapter}', [OrganizationGuidelineController::class, 'updateChapter'])->name('organization-guidelines.update-chapter');
        Route::delete('/pedoman-organisasi/chapter/{chapter}', [OrganizationGuidelineController::class, 'destroyChapter'])->name('organization-guidelines.destroy-chapter');
        Route::put('/pedoman-organisasi/files', [OrganizationGuidelineController::class, 'updateFilesAndSigners'])->name('organization-guidelines.update-files');

        // Data Pembina
        Route::resource('advisors', AdvisorController::class);

        // Prestasi & Penghargaan Organisasi
        Route::resource('prestasi', AchievementController::class)->names('prestasi');
        Route::post('/prestasi/{id}/toggle-featured', [AchievementController::class, 'toggleFeatured'])->name('prestasi.toggle-featured');
        Route::delete('/prestasi/{prestasi}/gallery/{index}', [AchievementController::class, 'deleteGalleryImage'])->name('prestasi.delete-gallery-image');
        Route::delete('/prestasi/{prestasi}/trophy-image', [AchievementController::class, 'deleteTrophyImage'])->name('prestasi.delete-trophy-image');

        // Pendaftar Calon Anggota Baru
        Route::get('/member-registrations', [MemberRegistrationController::class, 'index'])->name('member-registrations.index');
        Route::get('/member-registrations/export', [MemberRegistrationController::class, 'export'])->name('member-registrations.export');
        Route::get('/calon-anggota', [MemberRegistrationController::class, 'index']);
        Route::delete('/member-registrations/destroy-multiple', [MemberRegistrationController::class, 'destroyMultiple'])->name('member-registrations.destroy-multiple');
        Route::patch('/member-registrations/{id}/status', [MemberRegistrationController::class, 'updateStatus'])->name('member-registrations.update-status');
        Route::delete('/member-registrations/{id}', [MemberRegistrationController::class, 'destroy'])->name('member-registrations.destroy');
        Route::post('/member-registrations/{id}/promote', [MemberRegistrationController::class, 'promoteToMember'])->name('member-registrations.promote');

        // Data Anggota
        Route::delete('/members/destroy-multiple', [MemberController::class, 'destroyMultiple'])->name('members.destroy-multiple');
        Route::get('/members/export', [MemberController::class, 'export'])->name('members.export');
        Route::get('/members/template', [MemberController::class, 'downloadTemplate'])->name('members.template');
        Route::post('/members/import', [MemberController::class, 'import'])->name('members.import');
        Route::get('/members/lookup', [MemberController::class, 'lookup'])->name('members.lookup');
        Route::resource('members', MemberController::class);

        // Manajemen Hak Akses Pengguna (Granular Permissions)
        Route::get('/user-permissions', [UserPermissionController::class, 'index'])->name('user-permissions.index');
        Route::get('/user-permissions/{id}/edit', [UserPermissionController::class, 'edit'])->name('user-permissions.edit');
        Route::put('/user-permissions/{id}', [UserPermissionController::class, 'update'])->name('user-permissions.update');
        Route::post('/user-permissions/{id}/reset', [UserPermissionController::class, 'reset'])->name('user-permissions.reset');

        // Donor Darah
        Route::resource('blood-stocks', BloodStockController::class)->only(['index', 'update']);
        Route::resource('blood-donation-events', BloodDonationEventController::class);
        Route::resource('blood-donor-registrations', BloodDonorRegistrationController::class)->only(['index', 'show', 'update', 'destroy']);

        // Galeri & Kategori Galeri
        Route::post('gallery/categories/quick-store', [GalleryCategoryController::class, 'quickStore'])->name('gallery-categories.quick-store');
        Route::resource('gallery/categories', GalleryCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('gallery-categories')
            ->parameters([
                'categories' => 'category',
            ]);
        Route::resource('gallery', GalleryController::class);

        // Manajemen Lomba (SUA BHAKTI BERKARYA)
        // Database & Riwayat Event Lomba (CRUD & History)
        Route::resource('competition-events', CompetitionEventController::class)->names([
            'index' => 'competition-event.index',
            'create' => 'competition-event.create',
            'store' => 'competition-event.store',
            'show' => 'competition-event.show',
            'edit' => 'competition-event.edit',
            'update' => 'competition-event.update',
            'destroy' => 'competition-event.destroy',
        ])->parameters([
            'competition-events' => 'event',
        ]);
        Route::post('/competition-events/{event}/activate', [CompetitionEventController::class, 'activate'])->name('competition-event.activate');
        Route::post('/competition-events/{event}/toggle-button', [CompetitionEventController::class, 'toggleActionButton'])->name('competition-event.toggle-button');
        Route::post('/competition-events/{event}/categories', [CompetitionEventController::class, 'storeCategory'])->name('competition-event.categories.store');
        Route::put('/competition-events/{event}/categories/{category}', [CompetitionEventController::class, 'updateCategory'])->name('competition-event.categories.update');
        Route::delete('/competition-events/{event}/categories/{category}', [CompetitionEventController::class, 'destroyCategory'])->name('competition-event.categories.destroy');
        Route::post('/competition-events/{event}/categories-preset', [CompetitionEventController::class, 'addPresetCategories'])->name('competition-event.categories.preset');
        Route::get('/competition-event', function () {
            return redirect()->route('admin.competition-event.index');
        });

        Route::delete('/competition-registrations/destroy-multiple', [CompetitionRegistrationController::class, 'destroyMultiple'])->name('competition-registrations.destroy-multiple');
        Route::post('/competition-registrations/verify-multiple', [CompetitionRegistrationController::class, 'verifyMultiple'])->name('competition-registrations.verify-multiple');

        Route::resource('competition-registrations', CompetitionRegistrationController::class)
            ->only(['index', 'show', 'update', 'destroy'])
            ->parameters([
                'competition-registrations' => 'registration',
            ]);
        Route::get('/competition-registrations/{registration}/proof', [CompetitionRegistrationController::class, 'proof'])->name('competition-registrations.proof');
        Route::post('/competition-registrations/{registration}/verify', [CompetitionRegistrationController::class, 'verify'])->name('competition-registrations.verify');
        Route::post('/competition-registrations/{registration}/verify-followup', [CompetitionRegistrationController::class, 'verifyFollowup'])->name('competition-registrations.verify-followup');
        Route::post('/competition-registrations/{registration}/reject', [CompetitionRegistrationController::class, 'reject'])->name('competition-registrations.reject');
        Route::post('/competition-registrations/{registration}/resend-email', [CompetitionRegistrationController::class, 'resendEmail'])->name('competition-registrations.resend-email');
        Route::post('/competition-registrations/{registration}/withdraw', [CompetitionRegistrationController::class, 'withdrawTeams'])->name('competition-registrations.withdraw');
        Route::patch('/competition-registrations/{registration}/teams/{team}/refund-status', [CompetitionRegistrationController::class, 'updateTeamRefundStatus'])->name('competition-registrations.refund-status');
        Route::post('/competition-registrations/{registration}/teams/{team}/restore', [CompetitionRegistrationController::class, 'restoreTeam'])->name('competition-registrations.restore-team');

        // Mutasi Cabang Lomba (Pindah Mata Lomba, Pembatalan Regu & Pencatatan Refund)
        Route::get('/competition-mutations', [CompetitionMutationController::class, 'index'])->name('competition-mutations.index');
        Route::post('/competition-mutations', [CompetitionMutationController::class, 'store'])->name('competition-mutations.store');
        Route::post('/competition-mutations/{mutation}/approve', [CompetitionMutationController::class, 'approve'])->name('competition-mutations.approve');
        Route::post('/competition-mutations/{mutation}/reject', [CompetitionMutationController::class, 'reject'])->name('competition-mutations.reject');
        Route::post('/competition-mutations/{mutation}/complete-refund', [CompetitionMutationController::class, 'completeRefund'])->name('competition-mutations.complete-refund');

        // Daftar Ulang / Check-In Peserta Lomba (Hari-H)
        Route::get('/competition-checkin', [CompetitionCheckinController::class, 'index'])->name('competition-checkin.index');
        Route::get('/competition-checkin/mobile', [CompetitionCheckinController::class, 'mobile'])->name('competition-checkin.mobile');
        Route::get('/competition-checkin/lookup', [CompetitionCheckinController::class, 'lookup'])->name('competition-checkin.lookup');
        Route::post('/competition-checkin/process', [CompetitionCheckinController::class, 'process'])->name('competition-checkin.process');
        Route::post('/competition-checkin/{id}/cancel', [CompetitionCheckinController::class, 'cancel'])->name('competition-checkin.cancel');

        // Daftar Peserta & Regu Lomba Terverifikasi
        Route::get('/competition-participants', [CompetitionParticipantController::class, 'index'])->name('competition-participants.index');
        Route::get('/competition-participants/export-excel', [CompetitionParticipantController::class, 'exportExcel'])->name('competition-participants.export-excel');
        Route::post('/competition-participants/{team}', [CompetitionParticipantController::class, 'update'])->name('competition-participants.update');
        Route::delete('/competition-participants/{team}/clear-members', [CompetitionParticipantController::class, 'clearMembers'])->name('competition-participants.clear-members');
        Route::post('/competition-participants-audit-reset-over-quota', [CompetitionParticipantController::class, 'resetOverQuotaMembers'])->name('competition-participants.audit-reset-over-quota');
        Route::get('/competition-participants-audit-export', [CompetitionParticipantController::class, 'exportAuditExcel'])->name('competition-participants.audit-export');
        Route::post('/competition-participants-bulk-orders', [CompetitionParticipantController::class, 'bulkUpdateOrders'])->name('competition-participants.bulk-update-orders');
        Route::post('/competition-participants-auto-orders', [CompetitionParticipantController::class, 'autoAssignOrders'])->name('competition-participants.auto-assign-orders');
        Route::get('/competition-participants-print', [CompetitionParticipantController::class, 'printSheet'])->name('competition-participants.print');

        // Laporan & Rekapitulasi Rinci Peserta Lomba (Pilah Tingkat Mula/Madya/Wira & Pecah Kategori)
        Route::get('/competition-reports/participants', [CompetitionReportController::class, 'participants'])->name('competition-reports.participants');
        Route::get('/competition-reports/participants/export-excel', [CompetitionReportController::class, 'exportExcel'])->name('competition-reports.export-excel');
        Route::get('/competition-reports/participants/print-pdf', [CompetitionReportController::class, 'printPdf'])->name('competition-reports.print-pdf');

        // Penilaian Lomba (Input Nilai Juri / Panitia)
        Route::get('/competition-scores', [CompetitionScoreController::class, 'index'])->name('competition-scores.index');
        Route::get('/competition-scores-master', [CompetitionScoreController::class, 'masterSheet'])->name('competition-scores.master-sheet');
        Route::get('/competition-scores-master/export-excel', [CompetitionScoreController::class, 'exportMasterSheetExcel'])->name('competition-scores.master-sheet.export-excel');
        Route::delete('/competition-scores-master/destroy-multiple', [CompetitionScoreController::class, 'destroyMultipleMasterTeams'])->name('competition-scores.master-sheet.destroy-multiple');
        Route::get('/competition-scores/{category}/input', [CompetitionScoreController::class, 'input'])->name('competition-scores.input');
        Route::get('/competition-scores/{category}/grid', [CompetitionScoreController::class, 'gridScore'])->name('competition-scores.grid');
        Route::post('/competition-scores/{category}/grid-save', [CompetitionScoreController::class, 'saveGridScore'])->name('competition-scores.grid-save');
        Route::get('/competition-scores/{category}/lct', [CompetitionScoreController::class, 'lctView'])->name('competition-scores.lct');
        Route::post('/competition-scores/{category}/lct-save-prelim', [CompetitionScoreController::class, 'lctSavePrelim'])->name('competition-scores.lct-save-prelim');
        Route::post('/competition-scores/{category}/lct-generate-semifinal', [CompetitionScoreController::class, 'lctGenerateSemifinal'])->name('competition-scores.lct-generate-semifinal');
        Route::post('/competition-scores/{category}/lct-save-semifinal', [CompetitionScoreController::class, 'lctSaveSemifinal'])->name('competition-scores.lct-save-semifinal');
        Route::post('/competition-scores/{category}/lct-save-final', [CompetitionScoreController::class, 'lctSaveFinal'])->name('competition-scores.lct-save-final');
        Route::post('/competition-scores/{category}/lct-reset-stage', [CompetitionScoreController::class, 'lctResetStage'])->name('competition-scores.lct-reset-stage');
        Route::post('/competition-scores/{category}/lct-seed-simulation', [CompetitionScoreController::class, 'lctSeedSimulation'])->name('competition-scores.lct-seed-simulation');
        Route::get('/competition-scores/{category}/lct-live', [CompetitionScoreController::class, 'lctLiveScreen'])->name('competition-scores.lct-live');
        Route::get('/competition-scores/{category}/lct-export-excel', [CompetitionScoreController::class, 'lctExportExcel'])->name('competition-scores.lct-export-excel');

        // Modul Penilaian Khusus Olimpiade Kepalangmerahan (OLIM)
        Route::get('/competition-scores/{category}/olimpiade', [CompetitionScoreController::class, 'olimpiadeView'])->name('competition-scores.olimpiade');
        Route::post('/competition-scores/{category}/olimpiade-save', [CompetitionScoreController::class, 'olimpiadeSave'])->name('competition-scores.olimpiade-save');
        Route::post('/competition-scores/{category}/olimpiade-generate-semifinal', [CompetitionScoreController::class, 'olimpiadeGenerateSemifinal'])->name('competition-scores.olimpiade-generate-semifinal');
        Route::post('/competition-scores/{category}/olimpiade-save-semifinal', [CompetitionScoreController::class, 'olimpiadeSaveSemifinal'])->name('competition-scores.olimpiade-save-semifinal');
        Route::post('/competition-scores/{category}/olimpiade-save-final', [CompetitionScoreController::class, 'olimpiadeSaveFinal'])->name('competition-scores.olimpiade-save-final');
        Route::post('/competition-scores/{category}/olimpiade-reset', [CompetitionScoreController::class, 'olimpiadeReset'])->name('competition-scores.olimpiade-reset');
        Route::post('/competition-scores/{category}/olimpiade-reset-stage', [CompetitionScoreController::class, 'olimpiadeResetStage'])->name('competition-scores.olimpiade-reset-stage');
        Route::post('/competition-scores/{category}/olimpiade-seed-simulation', [CompetitionScoreController::class, 'olimpiadeSeedSimulation'])->name('competition-scores.olimpiade-seed-simulation');
        Route::get('/competition-scores/{category}/olimpiade-live', [CompetitionScoreController::class, 'olimpiadeLiveScreen'])->name('competition-scores.olimpiade-live');
        Route::get('/competition-scores/{category}/olimpiade-export-excel', [CompetitionScoreController::class, 'olimpiadeExportExcel'])->name('competition-scores.olimpiade-export-excel');

        Route::get('/competition-scores/{category}/export-excel', [CompetitionScoreController::class, 'exportExcel'])->name('competition-scores.export-excel');
        Route::post('/competition-scores/{category}/save', [CompetitionScoreController::class, 'saveScores'])->name('competition-scores.save');
        Route::post('/competition-scores/{category}/reset', [CompetitionScoreController::class, 'resetScores'])->name('competition-scores.reset');
        Route::post('/competition-scores/{category}/assign-termins', [CompetitionScoreController::class, 'assignTermins'])->name('competition-scores.assign-termins');
        Route::post('/competition-scores/{category}/quick-add-team', [CompetitionScoreController::class, 'quickAddTeam'])->name('competition-scores.quick-add-team');
        Route::delete('/competition-scores/{category}/teams/{team}', [CompetitionScoreController::class, 'removeTeam'])->name('competition-scores.remove-team');

        // Dokumentasi Foto & Berkas Grid Nilai
        Route::post('/competition-scores/upload-photo', [CompetitionScoreController::class, 'uploadPhoto'])->name('competition-scores.upload-photo');
        Route::delete('/competition-scores/photo/{photo}', [CompetitionScoreController::class, 'deletePhoto'])->name('competition-scores.delete-photo');
        Route::get('/competition-scores/team-photos/{team}', [CompetitionScoreController::class, 'getTeamPhotos'])->name('competition-scores.team-photos');

        // Manajemen Gambar Maskot Lomba (Mula, Madya, Wira)
        Route::get('/competition-mascots', [CompetitionMascotController::class, 'index'])->name('competition-mascots.index');
        Route::post('/competition-mascots', [CompetitionMascotController::class, 'update'])->name('competition-mascots.update');
        Route::post('/competition-mascots/countdown', [CompetitionMascotController::class, 'updateCountdown'])->name('competition-mascots.update-countdown');

        // Manajemen Akun Juri & Pemetaan Lomba
        Route::resource('competition-juries', CompetitionJuryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['competition-juries' => 'jury'])
            ->names('competition-juries');

        // Setup Biaya Pendaftaran Lomba
        Route::get('/competition-fees', [CompetitionFeeController::class, 'index'])->name('competition-fees.index');
        Route::post('/competition-fees', [CompetitionFeeController::class, 'update'])->name('competition-fees.update');

        // Setup Tujuan Transfer Rekening Lomba Per Tingkat (Mula, Madya, Wira)
        Route::get('/competition-bank-accounts', [CompetitionBankAccountController::class, 'index'])->name('competition-bank-accounts.index');
        Route::post('/competition-bank-accounts', [CompetitionBankAccountController::class, 'update'])->name('competition-bank-accounts.update');
        Route::get('/competition-bank-account', fn () => redirect()->route('admin.competition-bank-accounts.index'));
        Route::get('/rekening-lomba', fn () => redirect()->route('admin.competition-bank-accounts.index'));

        // Pembuatan e-Kwitansi Custom (Khusus Super User & Pembina PMR)
        Route::get('/custom-receipts', [CustomReceiptController::class, 'index'])->name('custom-receipts.index');
        Route::post('/custom-receipts', [CustomReceiptController::class, 'store'])->name('custom-receipts.store');
        Route::put('/custom-receipts/{customReceipt}', [CustomReceiptController::class, 'update'])->name('custom-receipts.update');
        Route::delete('/custom-receipts/{customReceipt}', [CustomReceiptController::class, 'destroy'])->name('custom-receipts.destroy');
        Route::get('/custom-receipts/{customReceipt}/pdf', [CustomReceiptController::class, 'pdf'])->name('custom-receipts.pdf');

        // Dokumentasi & Galeri Momen Lomba Per Edisi (Potret Sportivitas & Aksi Relawan)
        Route::get('/competition-galleries', [CompetitionGalleryController::class, 'index'])->name('competition-galleries.index');
        Route::post('/competition-galleries', [CompetitionGalleryController::class, 'store'])->name('competition-galleries.store');
        Route::put('/competition-galleries/{gallery}', [CompetitionGalleryController::class, 'update'])->name('competition-galleries.update');
        Route::delete('/competition-galleries/{gallery}', [CompetitionGalleryController::class, 'destroy'])->name('competition-galleries.destroy');

        // Manajemen Logo Sponsor & Mitra Pendukung Kegiatan Lomba
        Route::get('/competition-sponsors', [CompetitionSponsorController::class, 'index'])->name('competition-sponsors.index');
        Route::post('/competition-sponsors', [CompetitionSponsorController::class, 'store'])->name('competition-sponsors.store');
        Route::put('/competition-sponsors/{sponsor}', [CompetitionSponsorController::class, 'update'])->name('competition-sponsors.update');
        Route::delete('/competition-sponsors/{sponsor}', [CompetitionSponsorController::class, 'destroy'])->name('competition-sponsors.destroy');

        // Pengaturan Kuota Regu & Batasan Kontingen Sekolah
        Route::get('/competition-quotas', [CompetitionQuotaController::class, 'index'])->name('competition-quotas.index');
        Route::post('/competition-quotas', [CompetitionQuotaController::class, 'update'])->name('competition-quotas.update');
        Route::post('/competition-quotas/quick-update/{category}', [CompetitionQuotaController::class, 'quickUpdate'])->name('competition-quotas.quick-update');
        Route::post('/competition-quotas/reset-defaults', [CompetitionQuotaController::class, 'resetDefaults'])->name('competition-quotas.reset-defaults');

        // Rekap Juara Umum & Klasemen
        Route::get('/competition-leaderboard', [CompetitionLeaderboardController::class, 'index'])->name('competition-leaderboard.index');
        Route::get('/competition-leaderboard/export-excel', [CompetitionLeaderboardController::class, 'exportExcel'])->name('competition-leaderboard.export-excel');
        Route::get('/competition-leaderboard/sk-pemenang', [CompetitionLeaderboardController::class, 'winnerDecreePreview'])->name('competition-leaderboard.winner-decree');
        Route::post('/competition-leaderboard/sk-pemenang/save-template', [CompetitionLeaderboardController::class, 'saveWinnerDecreeTemplate'])->name('competition-leaderboard.winner-decree.save');
        Route::post('/competition-leaderboard/sk-pemenang/copy-template', [CompetitionLeaderboardController::class, 'copyWinnerDecreeTemplate'])->name('competition-leaderboard.winner-decree.copy');
        Route::get('/competition-leaderboard/sk-pemenang/cetak', [CompetitionLeaderboardController::class, 'winnerDecreePrint'])->name('competition-leaderboard.winner-decree.print');
        Route::get('/competition-leaderboard/sk-pemenang/pdf', [CompetitionLeaderboardController::class, 'winnerDecreePdf'])->name('competition-leaderboard.winner-decree.pdf');
        Route::get('/competition-leaderboard/sk-pemenang/docx', [CompetitionLeaderboardController::class, 'winnerDecreeDocx'])->name('competition-leaderboard.winner-decree.docx');

        // Siaran Email / Informasi Kegiatan & Undangan Lomba
        Route::get('/competition-broadcast', [CompetitionBroadcastController::class, 'index'])->name('competition-broadcast.index');
        Route::get('/competition-broadcast/create', [CompetitionBroadcastController::class, 'create'])->name('competition-broadcast.create');
        Route::post('/competition-broadcast/send', [CompetitionBroadcastController::class, 'send'])->name('competition-broadcast.send');
        Route::post('/competition-broadcast/upload-image', [CompetitionBroadcastController::class, 'uploadImage'])->name('competition-broadcast.upload-image');
        Route::get('/competition-broadcast/{id}', [CompetitionBroadcastController::class, 'show'])->name('competition-broadcast.show');
        Route::delete('/competition-broadcast/{id}', [CompetitionBroadcastController::class, 'destroy'])->name('competition-broadcast.destroy');

        // Pengelolaan Menu Informasi Lomba (CRUD Sub Menu & Dokumen Berkas)
        Route::resource('competition-info-menus', CompetitionInfoMenuController::class)->names('competition-info-menus');
        Route::post('/competition-info-menus/toggle-visibility', [CompetitionInfoMenuController::class, 'toggleVisibility'])->name('competition-info-menus.toggle-visibility');
        Route::post('/competition-info-menus/{id}/toggle-active', [CompetitionInfoMenuController::class, 'toggleActive'])->name('competition-info-menus.toggle-active');
        Route::post('/competition-info-menus/{id}/quick-upload', [CompetitionInfoMenuController::class, 'quickUpload'])->name('competition-info-menus.quick-upload');
        Route::post('/competition-info-menus-reset-defaults', [CompetitionInfoMenuController::class, 'resetDefaults'])->name('competition-info-menus.reset-defaults');

        // Pengelolaan Tiket & Kantong Parkir Kendaraan Kontingen
        Route::prefix('parking')->name('parking.')->group(function () {
            Route::get('/', [ParkingManagementController::class, 'index'])->name('index');
            Route::post('/locations', [ParkingManagementController::class, 'storeLocation'])->name('locations.store');
            Route::put('/locations/{location}', [ParkingManagementController::class, 'updateLocation'])->name('locations.update');
            Route::delete('/locations/{location}/clear-data', [ParkingManagementController::class, 'clearLocationData'])->name('locations.clear-data');
            Route::delete('/locations/{location}', [ParkingManagementController::class, 'destroyLocation'])->name('locations.destroy');

            Route::post('/tickets', [ParkingManagementController::class, 'storeTicket'])->name('tickets.store');
            Route::put('/tickets/{ticket}', [ParkingManagementController::class, 'updateTicket'])->name('tickets.update');
            Route::delete('/tickets/destroy-multiple', [ParkingManagementController::class, 'destroyMultipleTickets'])->name('tickets.destroy-multiple');
            Route::delete('/tickets/{ticket}', [ParkingManagementController::class, 'destroyTicket'])->name('tickets.destroy');
            Route::post('/tickets/assign-location', [ParkingManagementController::class, 'assignLocation'])->name('tickets.assign-location');
            Route::post('/tickets/{ticket}/status', [ParkingManagementController::class, 'updateStatus'])->name('tickets.update-status');
            Route::get('/tickets/{ticket}/print', [ParkingManagementController::class, 'printTicket'])->name('tickets.print');
            Route::get('/export-excel', [ParkingManagementController::class, 'exportExcel'])->name('export-excel');

            // Pengaturan Kuota Parkir Sekolah & Matriks Proporsional Regu
            Route::get('/quotas', [ParkingManagementController::class, 'quotas'])->name('quotas');
            Route::post('/quotas/settings', [ParkingManagementController::class, 'updateQuotaSettings'])->name('quotas.settings');
            Route::post('/quotas/school/{registration}', [ParkingManagementController::class, 'updateSchoolQuota'])->name('quotas.school');
            Route::post('/quotas/reset-all', [ParkingManagementController::class, 'resetAllSchoolQuotas'])->name('quotas.reset-all');
            Route::post('/auto-allocate-priority', [ParkingManagementController::class, 'autoAllocatePriority'])->name('auto-allocate-priority');
            Route::post('/fares', [ParkingManagementController::class, 'updateFareSettings'])->name('fares.update');

            // Tim Petugas Parkir Lapangan & Penugasan Pos
            Route::post('/officers', [ParkingManagementController::class, 'storeOfficer'])->name('officers.store');
            Route::delete('/officers/destroy-multiple', [ParkingManagementController::class, 'destroyMultipleOfficers'])->name('officers.destroy-multiple');
            Route::put('/officers/{id}', [ParkingManagementController::class, 'updateOfficer'])->name('officers.update');
            Route::delete('/officers/{id}', [ParkingManagementController::class, 'destroyOfficer'])->name('officers.destroy');
            Route::post('/officers/{id}/toggle-status', [ParkingManagementController::class, 'toggleOfficerStatus'])->name('officers.toggle-status');
        });
        Route::get('/parking-management', fn () => redirect()->route('admin.parking.index'));

        // ================= MODUL AKUNTANSI & KAS MULTI-PROYEK (ACCURATE STYLE) =================
        Route::prefix('accounting')->name('accounting.')->group(function () {
            Route::get('/', [AccountingController::class, 'index'])->name('index');

            // Proyek Kegiatan (Cost Centers)
            Route::get('/projects', [AccountingController::class, 'projects'])->name('projects');
            Route::post('/projects', [AccountingController::class, 'storeProject'])->name('projects.store');
            Route::put('/projects/{project}', [AccountingController::class, 'updateProject'])->name('projects.update');
            Route::delete('/projects/{project}', [AccountingController::class, 'destroyProject'])->name('projects.destroy');

            // Bagan Akun (Chart of Accounts)
            Route::get('/accounts', [AccountingController::class, 'accounts'])->name('accounts');
            Route::post('/accounts', [AccountingController::class, 'storeAccount'])->name('accounts.store');
            Route::put('/accounts/{account}', [AccountingController::class, 'updateAccount'])->name('accounts.update');
            Route::delete('/accounts/{account}', [AccountingController::class, 'destroyAccount'])->name('accounts.destroy');

            // Transaksi & Jurnal Kas
            Route::get('/transactions', [AccountingController::class, 'transactions'])->name('transactions');
            Route::post('/cash-in', [AccountingController::class, 'storeCashIn'])->name('cash-in.store');
            Route::post('/cash-out', [AccountingController::class, 'storeCashOut'])->name('cash-out.store');
            Route::post('/transfer', [AccountingController::class, 'storeTransfer'])->name('transfer.store');
            Route::delete('/transactions/{transaction}', [AccountingController::class, 'destroyTransaction'])->name('transactions.destroy');

            // Laporan Keuangan & Realisasi Proyek
            Route::get('/reports', [AccountingController::class, 'reports'])->name('reports');
            Route::get('/reports/export-excel', [AccountingController::class, 'exportExcel'])->name('reports.export-excel');
            Route::get('/projects/{project}/lpj-pdf', [AccountingController::class, 'exportProjectPdf'])->name('projects.lpj-pdf');

            // Jembatan Sinkronisasi Otomatis Kas
            Route::post('/sync-competition-revenue', [AccountingController::class, 'syncCompetitionRevenue'])->name('sync-competition');
            Route::post('/sync-parking-revenue', [AccountingController::class, 'syncParkingRevenue'])->name('sync-parking');
        });

        // Otak & Pengetahuan Wira Agent AI (Sinkronisasi Konten Website)
        Route::post('/wira-agent/sync-knowledge', [WiraAgentKnowledgeController::class, 'sync'])->name('wira-agent.sync-knowledge');
        Route::get('/wira-agent/knowledge-status', [WiraAgentKnowledgeController::class, 'status'])->name('wira-agent.knowledge-status');

        // System Utility: Bersihkan Cache & Sinkronisasi Server
        Route::get('/clear-cache', function () {
            try {
                Artisan::call('optimize:clear');
                Artisan::call('migrate', ['--force' => true]);
                $output = Artisan::output();

                return response("<div style='font-family:sans-serif;padding:30px;max-width:600px;margin:auto;'>
                    <h2 style='color:#059669;'>✅ Cache Berhasil Dibersihkan & Migrasi Selesai!</h2>
                    <pre style='background:#f1f5f9;padding:15px;border-radius:10px;font-size:12px;overflow:auto;'>".htmlspecialchars($output)."</pre>
                    <p><a href='".route('admin.competition-fees.index')."' style='display:inline-block;padding:10px 20px;background:#dc2626;color:white;text-decoration:none;border-radius:8px;font-weight:bold;'>Buka Halaman Setup Biaya &rarr;</a></p>
                </div>");
            } catch (Throwable $e) {
                return response("<div style='font-family:sans-serif;padding:30px;max-width:600px;margin:auto;color:#dc2626;'>
                    <h2>❌ Terjadi Kendala:</h2>
                    <pre style='background:#fef2f2;padding:15px;border-radius:10px;font-size:12px;overflow:auto;'>".htmlspecialchars($e->getMessage()).'</pre>
                </div>', 500);
            }
        })->name('clear-cache');
    });
});

/*
|--------------------------------------------------------------------------
| Client Area (Area Biodata Pribadi Anggota PMR Wira)
|--------------------------------------------------------------------------
*/
Route::prefix('member')->name('member.')->middleware('auth')->group(function () {
    Route::get('/profile', [MemberAreaController::class, 'profile'])->name('profile');
    Route::match(['PUT', 'POST'], '/profile', [MemberAreaController::class, 'updateProfile'])->name('profile.update');
    Route::get('/password', function () {
        return redirect()->route('member.profile');
    });
    Route::match(['PUT', 'POST'], '/password', [MemberAreaController::class, 'updatePassword'])->name('password.update');
});

// Endpoint Darurat Sinkronisasi Server (Bisa diakses langsung jika cache routing terkunci)
Route::get('/server-sync-update-pmr', function () {
    try {
        $gitOutput = 'N/A';
        try {
            if (function_exists('shell_exec')) {
                $gitOutput = (string) shell_exec('git pull origin main 2>&1');
            }
        } catch (Throwable $e) {
            $gitOutput = 'Git pull skipped: '.$e->getMessage();
        }

        Artisan::call('view:clear');
        Artisan::call('route:clear');
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('optimize:clear');

        $migrationOutput = '';
        try {
            Artisan::call('migrate', ['--force' => true]);
            $migrationOutput = Artisan::output();
        } catch (Throwable $e) {
            $migrationOutput = 'Migration notice/error: '.$e->getMessage();
        }

        try {
            JuryPortalController::ensureTablesExist();
        } catch (Throwable $e) {
            Log::warning('JuryPortalController ensureTablesExist error: '.$e->getMessage());
        }

        if (Schema::hasTable('uks_hotlines')) {
            DB::table('uks_hotlines')->where('phone_number', 'like', '%857%')->orWhereNull('phone_number')->update(['phone_number' => '083872506817']);
        }

        try {
            BackgroundMusicController::ensureTableExists();
        } catch (Throwable $e) {
            // Ignore
        }

        // Seed data prestasi jika tabel kosong
        if (Schema::hasTable('achievements') && DB::table('achievements')->count() === 0) {
            try {
                Artisan::call('db:seed', ['--class' => 'AchievementSeeder', '--force' => true]);
            } catch (Throwable $e) {
                // Ignore seeder error if table already populated
            }
        }

        // Pastikan Tingkat 1 (Pembina PMR) selalu terdaftar di tabel organization_members
        if (Schema::hasTable('organization_members') && ! DB::table('organization_members')->where('level', 1)->exists()) {
            $advisorName = 'Drs. H. Mulyadi, M.Pd';
            $advisorPhoto = null;
            if (Schema::hasTable('advisors')) {
                $adv = DB::table('advisors')->where('is_active', 1)->orderBy('order_position')->first();
                if ($adv) {
                    $advisorName = $adv->name;
                    $advisorPhoto = $adv->photo;
                }
            }
            DB::table('organization_members')->insert([
                'name' => $advisorName,
                'position' => 'Pembina PMR',
                'subtitle' => 'Guru Pembina PMR',
                'level' => 1,
                'order_position' => 1,
                'photo' => $advisorPhoto,
                'icon' => 'fa-solid fa-shield-halved',
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Pastikan folder storage publik dibuat
        File::ensureDirectoryExists(storage_path('app/public/advisors'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/members'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/competition_payments'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/competition_team_files'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/competition_evidences'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/guidelines'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/achievements/trophies'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/achievements/gallery'), 0755, true);
        File::ensureDirectoryExists(storage_path('app/public/achievements/certificates'), 0755, true);

        try {
            Artisan::call('storage:link');
        } catch (Throwable $e) {
            // Ignore if already linked or permission denied
        }

        // Salin darurat jika symlink tidak bekerja di shared hosting cPanel
        if (file_exists(public_path()) && ! is_link(public_path('storage'))) {
            File::ensureDirectoryExists(public_path('storage/advisors'), 0755, true);
            File::copyDirectory(storage_path('app/public/advisors'), public_path('storage/advisors'));
            File::ensureDirectoryExists(public_path('storage/members'), 0755, true);
            File::copyDirectory(storage_path('app/public/members'), public_path('storage/members'));
            File::ensureDirectoryExists(public_path('storage/achievements'), 0755, true);
            File::copyDirectory(storage_path('app/public/achievements'), public_path('storage/achievements'));
            File::ensureDirectoryExists(public_path('storage/competition_payments'), 0755, true);
            File::copyDirectory(storage_path('app/public/competition_payments'), public_path('storage/competition_payments'));
            File::ensureDirectoryExists(public_path('storage/competition_team_files'), 0755, true);
            File::copyDirectory(storage_path('app/public/competition_team_files'), public_path('storage/competition_team_files'));
            File::ensureDirectoryExists(public_path('storage/competition_evidences'), 0755, true);
            File::copyDirectory(storage_path('app/public/competition_evidences'), public_path('storage/competition_evidences'));
            File::ensureDirectoryExists(public_path('storage/hero-slides'), 0755, true);
            File::copyDirectory(storage_path('app/public/hero-slides'), public_path('storage/hero-slides'));
            File::ensureDirectoryExists(public_path('storage/popup-banners'), 0755, true);
            File::copyDirectory(storage_path('app/public/popup-banners'), public_path('storage/popup-banners'));
            File::ensureDirectoryExists(public_path('storage/competition'), 0755, true);
            File::copyDirectory(storage_path('app/public/competition'), public_path('storage/competition'));
            File::ensureDirectoryExists(public_path('storage/content-images'), 0755, true);
            File::copyDirectory(storage_path('app/public/content-images'), public_path('storage/content-images'));
            File::ensureDirectoryExists(public_path('storage/documents'), 0755, true);
            File::copyDirectory(storage_path('app/public/documents'), public_path('storage/documents'));
            File::ensureDirectoryExists(public_path('storage/events'), 0755, true);
            File::copyDirectory(storage_path('app/public/events'), public_path('storage/events'));
        }

        // Sinkronisasi otomatis struktur bagan kepengurusan dari Data Anggota & Pembina
        try {
            OrganizationSyncService::syncAll();
        } catch (Throwable $e) {
            Log::warning('Organization sync error on server-sync-update: '.$e->getMessage());
        }

        // Sinkronisasi link Instagram resmi pada Menu Informasi Lomba
        try {
            if (Schema::hasTable('competition_info_menus')) {
                CompetitionInfoMenu::where('category_badge', 'like', '%Galeri%')
                    ->orWhere('title', 'like', '%Dokumentasi%')
                    ->orWhere('button_text', 'like', '%Galeri%')
                    ->update([
                        'action_type' => 'link',
                        'url_link' => 'https://www.instagram.com/pmr_sman1c',
                        'button_text' => 'Buka Galeri Foto & Video',
                    ]);
            }
        } catch (Throwable $e) {
            Log::warning('CompetitionInfoMenu instagram link sync error: '.$e->getMessage());
        }

        $output = Artisan::output();
        $juryTablesStatus = [
            'jury_category_assignments' => Schema::hasTable('jury_category_assignments') ? 'OK' : 'MISSING',
            'competition_score_photos' => Schema::hasTable('competition_score_photos') ? 'OK' : 'MISSING',
            'users.role' => (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) ? 'OK' : 'MISSING',
            'competition_scores.jury_user_id' => (Schema::hasTable('competition_scores') && Schema::hasColumn('competition_scores', 'jury_user_id')) ? 'OK' : 'MISSING',
        ];

        return response("<div style='font-family:sans-serif;padding:30px;max-width:600px;margin:auto;'>
            <h2 style='color:#059669;'>✅ Cache Server Berhasil Dibersihkan, Database Dimigrasi & Storage Symlink Disinkronkan!</h2>
            <div style='margin-bottom:10px;'><strong>Git Pull:</strong> <pre style='background:#f1f5f9;padding:10px;border-radius:8px;font-size:12px;overflow:auto;'>".htmlspecialchars($gitOutput)."</pre></div>
            <div style='margin-bottom:10px;'><strong>Migration Output:</strong> <pre style='background:#f1f5f9;padding:10px;border-radius:8px;font-size:12px;overflow:auto;'>".htmlspecialchars($migrationOutput ?: '(No new migrations) - Status: '.json_encode($juryTablesStatus))."</pre></div>
            <div><strong>Artisan Output:</strong> <pre style='background:#f1f5f9;padding:10px;border-radius:8px;font-size:12px;overflow:auto;'>".htmlspecialchars($output)."</pre></div>
            <p><a href='/juri/dashboard' style='display:inline-block;padding:10px 20px;background:#dc2626;color:white;text-decoration:none;border-radius:8px;font-weight:bold;margin-right:10px;'>Buka Dashboard Juri &rarr;</a>
               <a href='/admin/competition-juries' style='display:inline-block;padding:10px 20px;background:#f59e0b;color:#1e293b;text-decoration:none;border-radius:8px;font-weight:bold;'>Kelola Akun Juri &rarr;</a></p>
        </div>");
    } catch (Throwable $e) {
        return response("<div style='font-family:sans-serif;padding:30px;max-width:600px;margin:auto;color:#dc2626;'>
            <h2>❌ Terjadi Kendala:</h2>
            <pre style='background:#fef2f2;padding:15px;border-radius:10px;font-size:12px;overflow:auto;'>".htmlspecialchars($e->getMessage()).'</pre>
        </div>', 500);
    }
});

// Route Penyajian Langsung Berkas Storage (Anti 404 jika shared hosting / cPanel memblokir symlink)
Route::get('/storage/{path}', function ($path) {
    $cleanPath = ltrim(str_replace(['../', '..\\'], '', $path), '/');
    if (str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
        abort(404);
    }

    $firstFolder = explode('/', $cleanPath)[0];
    $allowedFolders = [
        'advisors', 'members', 'competition_payments', 'competition_team_files', 'competition_evidences', 'galleries',
        'donor-banners', 'broadcast_images', 'guidelines', 'achievements',
        'hero-slides', 'popup-banners', 'media',
        'competition', 'content-images', 'documents', 'events', 'mascots', 'articles',
        'accounting',
    ];
    if (! in_array($firstFolder, $allowedFolders, true)) {
        abort(404);
    }

    $candidatePaths = [
        storage_path("app/public/{$cleanPath}"),
        public_path("storage/{$cleanPath}"),
        public_path($cleanPath),
        storage_path("app/{$cleanPath}"),
    ];

    $resolvedPath = null;
    foreach ($candidatePaths as $candidate) {
        if (file_exists($candidate) && is_file($candidate)) {
            $resolvedPath = $candidate;
            break;
        }
    }

    if (! $resolvedPath) {
        abort(404);
    }

    $mime = mime_content_type($resolvedPath) ?: 'application/octet-stream';

    $headers = [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=86400',
    ];

    if ($mime === 'application/pdf') {
        $headers['Content-Disposition'] = 'inline; filename="'.basename($resolvedPath).'"';
    }

    return response()->file($resolvedPath, $headers);
})->where('path', '.*');

// Rute Publik Lomba PMR
Route::prefix('lomba')->name('lomba.')->group(function () {
    Route::get('/', [CompetitionController::class, 'index'])->name('index');
    Route::get('/daftar', [CompetitionController::class, 'register'])->name('register');
    Route::get('/check-school-quota', [CompetitionController::class, 'checkSchoolQuota'])->name('check-school-quota');
    Route::post('/daftar', [CompetitionController::class, 'store'])->name('store');
    Route::get('/template-peserta', [CompetitionController::class, 'downloadParticipantTemplate'])->name('template-peserta');
    Route::get('/template-peserta-regu', [CompetitionController::class, 'downloadParticipantTemplate']);
    Route::post('/parse-excel-peserta', [CompetitionController::class, 'parseExcelPeserta'])->name('parse-excel-peserta');
    Route::post('/download-mass-template', [CompetitionController::class, 'downloadMassParticipantTemplate'])->name('download-mass-template');
    Route::post('/parse-mass-excel', [CompetitionController::class, 'parseMassExcelPeserta'])->name('parse-mass-excel');
    Route::get('/status', [CompetitionController::class, 'status'])->name('status');
    Route::get('/status/download-template/{code}', [CompetitionController::class, 'downloadVerifiedSchoolMassTemplate'])->name('status.download-template');
    Route::post('/status/upload-mass-participants', [CompetitionController::class, 'uploadMassParticipantsStatus'])->name('status.upload-mass-participants');
    Route::post('/status/save-web-participants', [CompetitionController::class, 'saveWebParticipantsStatus'])->name('status.save-web-participants');
    Route::post('/status/mutations', [CompetitionController::class, 'submitTeamMutation'])->name('status.mutations.store');
    Route::post('/status/register-vehicles', [CompetitionController::class, 'registerVehicles'])->name('register-vehicles');
    Route::post('/status/delete-vehicle-ticket', [CompetitionController::class, 'deleteVehicleTicket'])->name('delete-vehicle-ticket');
    Route::get('/tiket-parkir/{token}', [ParkingOfficerController::class, 'publicTicket'])->name('parking-ticket');
    Route::get('/tiket-parkir-sekolah/{code}', [ParkingOfficerController::class, 'schoolTicketsPrint'])->name('school-parking-tickets');
    Route::get('/kwitansi/{code}', [CompetitionController::class, 'receipt'])->name('receipt');
    Route::get('/kwitansi/{code}', [CompetitionController::class, 'receipt'])->name('kwitansi');
    Route::get('/kartu-peserta/{code}', [CompetitionController::class, 'participantCards'])->name('cards');
    Route::get('/kartu-peserta/{code}', [CompetitionController::class, 'participantCards'])->name('kartu-peserta');
    Route::get('/live-scoreboard', [CompetitionController::class, 'liveScoreboard'])->name('scoreboard');
    Route::get('/pengumuman-juara', [CompetitionController::class, 'winnersAnnouncement'])->name('winners');
    Route::post('/beli-tiket-parkir', [CompetitionController::class, 'storePublicParkingTicket'])->name('buy-parking-ticket');
    Route::get('/cek-tiket-parkir', [CompetitionController::class, 'checkPublicParkingTicket'])->name('check-parking-ticket');
});

// Shortcut URL Meja Daftar Ulang Mobile (Petugas Lapangan)
Route::get('/checkin', fn () => redirect()->route('admin.competition-checkin.mobile'))->name('checkin.shortcut');
Route::get('/daftar-ulang', fn () => redirect()->route('admin.competition-checkin.mobile'))->name('daftar-ulang.shortcut');

// ================= PORTAL RESMI PESERTA LOMBA (NILAI & ANGGOTA REGU) =================
Route::prefix('peserta')->name('participant.')->group(function () {
    Route::get('/', [ParticipantPortalController::class, 'index'])->name('portal');
    Route::post('/login', [ParticipantPortalController::class, 'login'])->name('login');
    Route::post('/logout', [ParticipantPortalController::class, 'logout'])->name('logout');
    Route::get('/live-data', [ParticipantPortalController::class, 'liveData'])->name('live-data');
    Route::get('/export-pdf', [ParticipantPortalController::class, 'exportPdf'])->name('export-pdf');
    Route::get('/export-excel', [ParticipantPortalController::class, 'exportExcel'])->name('export-excel');
});
Route::get('/portal-peserta', fn () => redirect()->route('participant.portal'))->name('portal-peserta.shortcut');

// ================= PORTAL PENILAIAN JURI LAPANGAN (MOBILE-FIRST) =================
Route::get('/juri/login', [JuryPortalController::class, 'showLogin'])->name('jury.login');
Route::post('/juri/login', [JuryPortalController::class, 'login'])->name('jury.login.submit');
Route::post('/juri/logout', [JuryPortalController::class, 'logout'])->name('jury.logout');
Route::get('/juri/ganti-password-pertama', [JuryPortalController::class, 'showFirstPasswordChange'])->name('jury.first-password-change');
Route::post('/juri/ganti-password-pertama', [JuryPortalController::class, 'updateFirstPassword'])->name('jury.first-password-change.submit');

Route::middleware(['auth'])->prefix('juri')->name('jury.')->group(function () {
    Route::get('/', [JuryPortalController::class, 'dashboard'])->name('index');
    Route::get('/dashboard', [JuryPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/kategori/{category}', [JuryPortalController::class, 'scoring'])->name('scoring');
    Route::post('/kategori/{category}/regu/{team}/simpan', [JuryPortalController::class, 'saveScore'])->name('save-score');
    Route::post('/kategori/{category}/lct/tahap-1/{team}', [JuryPortalController::class, 'saveLctPrelim'])->name('lct.save-prelim');
    Route::post('/kategori/{category}/lct/buka-tahap-2', [JuryPortalController::class, 'unlockLctStage2'])->name('lct.unlock-stage2');
    Route::post('/kategori/{category}/lct/tahap-2', [JuryPortalController::class, 'saveLctSemifinal'])->name('lct.save-semifinal');
    Route::post('/kategori/{category}/lct/tahap-3', [JuryPortalController::class, 'saveLctFinal'])->name('lct.save-final');
    Route::post('/upload-foto', [JuryPortalController::class, 'uploadPhoto'])->name('upload-photo');
    Route::delete('/foto/{photo}', [JuryPortalController::class, 'deletePhoto'])->name('delete-photo');
});

// ================= SISTEM PENGELOLAAN PARKIR & SCANNER LAPANGAN =================
Route::prefix('parkir')->name('parking.')->group(function () {
    Route::get('/login', [ParkingOfficerController::class, 'showLogin'])->name('login');
    Route::post('/login', [ParkingOfficerController::class, 'login'])->name('login.submit');
    Route::post('/logout', [ParkingOfficerController::class, 'logout'])->name('logout');

    Route::get('/', [ParkingOfficerController::class, 'scanner'])->name('index');
    Route::get('/scanner', function (Request $request) {
        return redirect()->route('parking.index', $request->query(), 301);
    })->name('scanner');
    Route::post('/verify', [ParkingOfficerController::class, 'verifyTicket'])->name('verify');
    Route::post('/check-in', [ParkingOfficerController::class, 'checkIn'])->name('check-in');
    Route::post('/check-out', [ParkingOfficerController::class, 'checkOut'])->name('check-out');
    Route::post('/on-the-spot', [ParkingOfficerController::class, 'issueOnTheSpotTicket'])->name('on-the-spot');
    Route::get('/tiket/{ticket}/cetak', [ParkingOfficerController::class, 'printTicket'])->name('ticket-print');
    Route::get('/tiket/{token}/cetak-publik', [ParkingOfficerController::class, 'publicTicketPrint'])->name('public-ticket-print');
    Route::get('/tiket/{token}', [ParkingOfficerController::class, 'publicTicket'])->name('public-ticket');
    Route::get('/tiket-sekolah/{code}', [ParkingOfficerController::class, 'schoolTicketsPrint'])->name('school-tickets');
});
