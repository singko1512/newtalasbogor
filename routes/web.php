<?php

declare(strict_types=1);

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\ChikiberController;
use App\Http\Controllers\DashboardLayananController;
use App\Http\Controllers\Pegawai\AplikasiController as PegawaiAplikasiController;
use App\Http\Controllers\Pegawai\DashboardController as PegawaiDashboardController;
use App\Http\Controllers\Pegawai\EmailController as PegawaiEmailController;
use App\Http\Controllers\Pegawai\FaqController as PegawaiFaqController;
use App\Http\Controllers\Pegawai\NotificationController as PegawaiNotificationController;
use App\Http\Controllers\Pegawai\ProfileController as PegawaiProfileController;
use App\Http\Controllers\Pegawai\TicketController as PegawaiTicketController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\ScorewebController;
use App\Http\Controllers\Shared\AttachmentController;
use App\Http\Controllers\Shared\LookupController;
use App\Http\Controllers\Shared\TicketReplyController;
use App\Http\Controllers\SkmController;
use App\Http\Controllers\Staff\AplikasiController;
use App\Http\Controllers\Staff\AssignmentController;
use App\Http\Controllers\Staff\CategoryController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\EmailController;
use App\Http\Controllers\Staff\EmployeeController;
use App\Http\Controllers\Staff\NotificationController as StaffNotificationController;
use App\Http\Controllers\Staff\ProfileController as StaffProfileController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\SettingController;
use App\Http\Controllers\Staff\TicketManagementController;
use App\Http\Controllers\Staff\WebsiteController;
use Illuminate\Support\Facades\Route;

// Halaman Beranda Publik TALAS BOGOR (beserta modal login & captcha bawaan)
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/chikiber', [ChikiberController::class, 'index'])->name('chikiber.index');
Route::get('/chikiber/index.php', [ChikiberController::class, 'index'])->name('chikiber.legacy');
Route::get('/dashboardlayanan', [DashboardLayananController::class, 'index'])->name('dashboardlayanan.index');
Route::get('/dashboardlayanan/index.php', [DashboardLayananController::class, 'index'])->name('dashboardlayanan.legacy');
Route::get('/statistik-layanan', [DashboardLayananController::class, 'statistikLayanan'])->name('statistik-layanan');
Route::get('/asesmen-layanan', [DashboardLayananController::class, 'asesmenLayanan'])->name('asesmen-layanan');
Route::get('/monitor-web-bogorkab', [DashboardLayananController::class, 'monitorWebBogorkab'])->name('monitor-web-bogorkab');
Route::get('/monitor-web-kecamatan', [DashboardLayananController::class, 'monitorWebKecamatan'])->name('monitor-web-kecamatan');
Route::get('/monitor-web-kelurahan', [DashboardLayananController::class, 'monitorWebKelurahan'])->name('monitor-web-kelurahan');
Route::get('/statistik-desaid', [DashboardLayananController::class, 'statistikDesaid'])->name('statistik-desaid');
Route::get('/skm', [SkmController::class, 'index'])->name('skm.index');
Route::get('/scoreweb/kecamatan', [ScorewebController::class, 'kecamatan'])->name('scoreweb.kecamatan');
Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
Route::get('/portal/captcha', [PortalAuthController::class, 'captcha'])->name('portal.captcha');
Route::post('/portal/login', [PortalAuthController::class, 'login'])->name('portal.login');
Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');

// Backward-compatible shared routes
Route::middleware(['auth:web,pegawai,staff', 'active'])->group(function (): void {
    Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/lookup/categories/{category}/subcategories', [LookupController::class, 'subcategories'])->name('lookup.subcategories');
});

// Portal Operator Instansi (SKPD / Kecamatan / Desa) — session guard 'pegawai'
Route::prefix('pegawai')
    ->name('pegawai.')
    ->middleware(['portal:pegawai', 'active', 'role:pegawai'])
    ->group(function (): void {
        Route::get('/dashboard', [PegawaiDashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [PortalAuthController::class, 'logoutPegawai'])->name('logout');

        Route::get('/aplikasi', [PegawaiAplikasiController::class, 'index'])->name('aplikasi.index');
        Route::post('/aplikasi', [PegawaiAplikasiController::class, 'store'])->name('aplikasi.store');
        Route::put('/aplikasi/{aplikasiId}', [PegawaiAplikasiController::class, 'update'])->whereNumber('aplikasiId')->name('aplikasi.update');
        Route::delete('/aplikasi/{aplikasiId}', [PegawaiAplikasiController::class, 'destroy'])->whereNumber('aplikasiId')->name('aplikasi.destroy');
        Route::get('/emails', [PegawaiEmailController::class, 'index'])->name('emails.index');
        Route::post('/emails', [PegawaiEmailController::class, 'store'])->name('emails.store');
        Route::put('/emails/{emailId}', [PegawaiEmailController::class, 'update'])->whereNumber('emailId')->name('emails.update');
        Route::delete('/emails/{emailId}', [PegawaiEmailController::class, 'destroy'])->whereNumber('emailId')->name('emails.destroy');

        Route::get('/tickets', [PegawaiTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [PegawaiTicketController::class, 'create'])->name('tickets.create');
        Route::post('/tickets', [PegawaiTicketController::class, 'store'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [PegawaiTicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/rate', [PegawaiTicketController::class, 'closeAndRate'])->name('tickets.rate');
        Route::post('/tickets/{ticket}/confirm-close', [PegawaiTicketController::class, 'confirmClose'])->name('tickets.confirm-close');
        Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');
        Route::get('/attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
        Route::get('/lookup/categories/{category}/subcategories', [LookupController::class, 'subcategories'])->name('lookup.subcategories');

        Route::get('/notifications', [PegawaiNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [PegawaiNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [PegawaiNotificationController::class, 'read'])->name('notifications.read');

        Route::get('/faq', [PegawaiFaqController::class, 'index'])->name('faq.index');

        Route::get('/profile', [PegawaiProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [PegawaiProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [PegawaiProfileController::class, 'updatePassword'])->name('profile.password');
    });

// Portal Admin / Teknisi & Supervisor Diskominfo — session guard 'staff'
Route::prefix('staff')
    ->name('staff.')
    ->middleware(['portal:staff', 'active', 'role:petugas,supervisor'])
    ->group(function (): void {
        Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [PortalAuthController::class, 'logoutStaff'])->name('logout');

        Route::get('/tickets/incoming', [TicketManagementController::class, 'incoming'])->name('tickets.incoming');
        Route::get('/tickets/my', [TicketManagementController::class, 'myTickets'])->name('tickets.my');
        Route::get('/tickets/offtask', [TicketManagementController::class, 'offtask'])->name('tickets.offtask');
        Route::get('/tickets', [TicketManagementController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketManagementController::class, 'show'])->name('tickets.show');

        Route::get('/aplikasi', [AplikasiController::class, 'index'])->name('aplikasi.index');
        Route::post('/aplikasi', [AplikasiController::class, 'store'])->name('aplikasi.store');
        Route::put('/aplikasi/{aplikasiId}', [AplikasiController::class, 'update'])->whereNumber('aplikasiId')->name('aplikasi.update');
        Route::delete('/aplikasi/{aplikasiId}', [AplikasiController::class, 'destroy'])->whereNumber('aplikasiId')->name('aplikasi.destroy');

        Route::get('/websites', [WebsiteController::class, 'index'])->name('websites.index');
        Route::get('/websites/{kategori}', [WebsiteController::class, 'category'])
            ->where('kategori', 'kabupaten|dinas|kecamatan|kelurahan|desa|lainnya')
            ->name('websites.category');
        Route::post('/websites/{kategori}', [WebsiteController::class, 'store'])
            ->where('kategori', 'kabupaten|dinas|kecamatan|kelurahan|desa|lainnya')
            ->name('websites.store');
        Route::put('/websites/{kategori}/{instansiId}', [WebsiteController::class, 'update'])
            ->where('kategori', 'kabupaten|dinas|kecamatan|kelurahan|desa|lainnya')
            ->whereNumber('instansiId')
            ->name('websites.update');
        Route::delete('/websites/{kategori}/{instansiId}', [WebsiteController::class, 'destroy'])
            ->where('kategori', 'kabupaten|dinas|kecamatan|kelurahan|desa|lainnya')
            ->whereNumber('instansiId')
            ->name('websites.destroy');

        Route::get('/emails', [EmailController::class, 'index'])->name('emails.index');
        Route::post('/emails', [EmailController::class, 'store'])->name('emails.store');
        Route::put('/emails/{emailId}', [EmailController::class, 'update'])->whereNumber('emailId')->name('emails.update');
        Route::delete('/emails/{emailId}', [EmailController::class, 'destroy'])->whereNumber('emailId')->name('emails.destroy');
        Route::post('/tickets/{ticket}/verify', [TicketManagementController::class, 'verify'])->name('tickets.verify');
        Route::patch('/tickets/{ticket}/priority', [TicketManagementController::class, 'updatePriority'])->name('tickets.priority');
        Route::patch('/tickets/{ticket}/status', [TicketManagementController::class, 'updateStatus'])->name('tickets.status');
        Route::delete('/tickets/{ticket}', [TicketManagementController::class, 'destroy'])->name('tickets.destroy');
        Route::post('/tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');
        Route::get('/attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');

        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::post('/tickets/{ticket}/assign', [AssignmentController::class, 'assign'])->name('tickets.assign');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees/{user}/approve', [EmployeeController::class, 'approve'])->name('employees.approve');
        Route::post('/employees/{user}/reject', [EmployeeController::class, 'reject'])->name('employees.reject');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        Route::get('/notifications', [StaffNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [StaffNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [StaffNotificationController::class, 'read'])->name('notifications.read');

        Route::get('/profile', [StaffProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [StaffProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [StaffProfileController::class, 'updatePassword'])->name('profile.password');

        // Fitur Khusus Supervisor / Koordinator Diskominfo
        Route::middleware('role:supervisor')->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'updateCategory'])->name('categories.update');
            Route::post('/subcategories', [CategoryController::class, 'storeSubcategory'])->name('subcategories.store');
            Route::patch('/subcategories/{subcategory}/toggle', [CategoryController::class, 'toggleSubcategory'])->name('subcategories.toggle');
            Route::post('/departments', [CategoryController::class, 'storeDepartment'])->name('departments.store');
            Route::patch('/departments/{department}/toggle', [CategoryController::class, 'toggleDepartment'])->name('departments.toggle');

            Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
            Route::put('/employees/{user}', [EmployeeController::class, 'update'])->name('employees.update');
            Route::patch('/employees/{user}/toggle', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle');

            Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
            Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::put('/settings/sla', [SettingController::class, 'updateSla'])->name('settings.sla');
            Route::put('/settings/general', [SettingController::class, 'updateGeneral'])->name('settings.general');
            Route::post('/settings/faqs', [SettingController::class, 'storeFaq'])->name('settings.faqs.store');
            Route::delete('/settings/faqs/{faq}', [SettingController::class, 'destroyFaq'])->name('settings.faqs.destroy');
        });
    });
