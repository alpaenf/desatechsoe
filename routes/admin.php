<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ComplaintController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DevelopmentProjectController;
use App\Http\Controllers\Admin\EconomyController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FamilyCardController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\GuestbookController;
use App\Http\Controllers\Admin\HealthController;
use App\Http\Controllers\Admin\InstitutionController;
use App\Http\Controllers\Admin\JobVacancyController;
use App\Http\Controllers\Admin\LegalDocumentController;
use App\Http\Controllers\Admin\LetterRequestController;
use App\Http\Controllers\Admin\LetterTypeController;
use App\Http\Controllers\Admin\LibraryController;
use App\Http\Controllers\Admin\MapController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OfficialController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\PpidController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\ResidentMutationController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SocialProgramController;
use App\Http\Controllers\Admin\SurveyController;
use App\Http\Controllers\Admin\TerritoryController;
use App\Http\Controllers\Admin\TourismController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware(['tenant.required'])->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

        Route::prefix('wilayah')->name('territory.')->group(function () {
            Route::get('/', [TerritoryController::class, 'index'])->name('index');
            Route::post('/dusuns', [TerritoryController::class, 'storeDusun'])->name('dusuns.store');
            Route::put('/dusuns/{dusun}', [TerritoryController::class, 'updateDusun'])->name('dusuns.update');
            Route::delete('/dusuns/{dusun}', [TerritoryController::class, 'destroyDusun'])->name('dusuns.destroy');
            Route::post('/dusuns/{dusun}/rws', [TerritoryController::class, 'storeRw'])->name('rws.store');
            Route::delete('/rws/{rw}', [TerritoryController::class, 'destroyRw'])->name('rws.destroy');
            Route::post('/rws/{rw}/rts', [TerritoryController::class, 'storeRt'])->name('rts.store');
            Route::delete('/rts/{rt}', [TerritoryController::class, 'destroyRt'])->name('rts.destroy');
        });

        Route::get('/population/stats', [ResidentController::class, 'stats'])->name('population.stats');
        Route::get('/residents', [ResidentController::class, 'index'])->name('residents.index');
        Route::post('/residents', [ResidentController::class, 'store'])->name('residents.store');
        Route::put('/residents/{resident}', [ResidentController::class, 'update'])->name('residents.update');
        Route::delete('/residents/{resident}', [ResidentController::class, 'destroy'])->name('residents.destroy');
        Route::get('/residents/export', [ResidentController::class, 'exportCsv'])->name('residents.export');
        Route::get('/residents/import-template', [ResidentController::class, 'importTemplate'])->name('residents.import-template');
        Route::post('/residents/import', [ResidentController::class, 'importCsv'])->name('residents.import');

        Route::get('/family-cards', [FamilyCardController::class, 'index'])->name('families.index');
        Route::post('/family-cards', [FamilyCardController::class, 'store'])->name('families.store');
        Route::get('/family-cards/{familyCard}', [FamilyCardController::class, 'show'])->name('families.show');
        Route::put('/family-cards/{familyCard}', [FamilyCardController::class, 'update'])->name('families.update');
        Route::delete('/family-cards/{familyCard}', [FamilyCardController::class, 'destroy'])->name('families.destroy');
        Route::post('/family-cards/{familyCard}/members', [FamilyCardController::class, 'attachMember'])->name('families.members.attach');
        Route::delete('/family-cards/{familyCard}/members/{resident}', [FamilyCardController::class, 'detachMember'])->name('families.members.detach');

        Route::get('/mutations', [ResidentMutationController::class, 'index'])->name('mutations.index');
        Route::post('/mutations', [ResidentMutationController::class, 'store'])->name('mutations.store');
        Route::patch('/mutations/{mutation}/verify', [ResidentMutationController::class, 'verify'])->name('mutations.verify');

        Route::get('/letters', [LetterRequestController::class, 'index'])->name('letters.index');
        Route::get('/letters/{letter}', [LetterRequestController::class, 'show'])->name('letters.show');
        Route::patch('/letters/{letter}/status', [LetterRequestController::class, 'updateStatus'])->name('letters.status');
        Route::get('/letters/{letter}/print', [LetterRequestController::class, 'printView'])->name('letters.print');
        Route::get('/letters/{letter}/documents/{document}', [LetterRequestController::class, 'downloadDocument'])->name('letters.documents.download');

        Route::get('/letter-types', [LetterTypeController::class, 'index'])->name('letter-types.index');
        Route::post('/letter-types', [LetterTypeController::class, 'store'])->name('letter-types.store');
        Route::put('/letter-types/{letterType}', [LetterTypeController::class, 'update'])->name('letter-types.update');
        Route::post('/letter-types/{letterType}', [LetterTypeController::class, 'update'])->name('letter-types.update.post');
        Route::get('/letter-types/{letterType}/signature', [LetterTypeController::class, 'signature'])->name('letter-types.signature');
        Route::delete('/letter-types/{letterType}', [LetterTypeController::class, 'destroy'])->name('letter-types.destroy');

        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance/years', [FinanceController::class, 'storeYear'])->name('finance.years.store');
        Route::post('/finance/years/{financeYear}/items', [FinanceController::class, 'storeItem'])->name('finance.items.store');
        Route::put('/finance/items/{item}', [FinanceController::class, 'updateItem'])->name('finance.items.update');
        Route::delete('/finance/items/{item}', [FinanceController::class, 'destroyItem'])->name('finance.items.destroy');
        Route::post('/finance/years/{financeYear}/documents', [FinanceController::class, 'storeDocument'])->name('finance.documents.store');
        Route::delete('/finance/documents/{document}', [FinanceController::class, 'destroyDocument'])->name('finance.documents.destroy');

        Route::get('/ppid', [PpidController::class, 'index'])->name('ppid.index');
        Route::post('/ppid/info', [PpidController::class, 'storeInfo'])->name('ppid.info.store');
        Route::delete('/ppid/info/{info}', [PpidController::class, 'destroyInfo'])->name('ppid.info.destroy');
        Route::patch('/ppid/requests/{infoRequest}', [PpidController::class, 'respondRequest'])->name('ppid.requests.respond');

        Route::get('/legal-documents', [LegalDocumentController::class, 'index'])->name('legal.index');
        Route::post('/legal-documents', [LegalDocumentController::class, 'store'])->name('legal.store');
        Route::delete('/legal-documents/{legalDocument}', [LegalDocumentController::class, 'destroy'])->name('legal.destroy');

        Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::patch('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');
        Route::get('/complaints/{complaint}/attachment', [ComplaintController::class, 'downloadAttachment'])->name('complaints.attachment');

        Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');
        Route::post('/surveys', [SurveyController::class, 'store'])->name('surveys.store');
        Route::patch('/surveys/{survey}/toggle', [SurveyController::class, 'toggleActive'])->name('surveys.toggle');
        Route::delete('/surveys/{survey}', [SurveyController::class, 'destroy'])->name('surveys.destroy');

        Route::get('/guestbook', [GuestbookController::class, 'index'])->name('guestbook.index');
        Route::delete('/guestbook/{entry}', [GuestbookController::class, 'destroy'])->name('guestbook.destroy');

        Route::get('/development', [DevelopmentProjectController::class, 'index'])->name('development.index');
        Route::post('/development', [DevelopmentProjectController::class, 'store'])->name('development.store');
        Route::put('/development/{developmentProject}', [DevelopmentProjectController::class, 'update'])->name('development.update');
        Route::post('/development/{developmentProject}', [DevelopmentProjectController::class, 'update'])->name('development.update.post');
        Route::delete('/development/{developmentProject}', [DevelopmentProjectController::class, 'destroy'])->name('development.destroy');

        Route::get('/maps', [MapController::class, 'index'])->name('maps.index');
        Route::post('/maps/layers', [MapController::class, 'storeLayer'])->name('maps.layers.store');
        Route::post('/maps/features', [MapController::class, 'storeFeature'])->name('maps.features.store');
        Route::delete('/maps/features/{feature}', [MapController::class, 'destroyFeature'])->name('maps.features.destroy');

        Route::get('/economy', [EconomyController::class, 'index'])->name('economy.index');
        Route::post('/economy/umkms', [EconomyController::class, 'storeUmkm'])->name('economy.umkms.store');
        Route::delete('/economy/umkms/{umkm}', [EconomyController::class, 'destroyUmkm'])->name('economy.umkms.destroy');
        Route::post('/economy/bumdes', [EconomyController::class, 'storeBumdes'])->name('economy.bumdes.store');
        Route::delete('/economy/bumdes/{bumdesUnit}', [EconomyController::class, 'destroyBumdes'])->name('economy.bumdes.destroy');
        Route::post('/economy/commodities', [EconomyController::class, 'storeCommodity'])->name('economy.commodities.store');
        Route::delete('/economy/commodities/{commodity}', [EconomyController::class, 'destroyCommodity'])->name('economy.commodities.destroy');

        Route::get('/tourism', [TourismController::class, 'index'])->name('tourism.index');
        Route::post('/tourism', [TourismController::class, 'store'])->name('tourism.store');
        Route::delete('/tourism/{tourism}', [TourismController::class, 'destroy'])->name('tourism.destroy');
        Route::patch('/tourism/reservations/{reservation}', [TourismController::class, 'updateReservation'])->name('tourism.reservations.update');

        Route::get('/health', [HealthController::class, 'index'])->name('health.index');
        Route::post('/health/activities', [HealthController::class, 'storeActivity'])->name('health.activities.store');
        Route::put('/health/activities/{activity}', [HealthController::class, 'updateActivity'])->name('health.activities.update');
        Route::delete('/health/activities/{activity}', [HealthController::class, 'destroyActivity'])->name('health.activities.destroy');
        Route::post('/health/cadres', [HealthController::class, 'storeCadre'])->name('health.cadres.store');
        Route::delete('/health/cadres/{cadre}', [HealthController::class, 'destroyCadre'])->name('health.cadres.destroy');
        Route::post('/health/measurements', [HealthController::class, 'storeMeasurement'])->name('health.measurements.store');
        Route::delete('/health/measurements/{measurement}', [HealthController::class, 'destroyMeasurement'])->name('health.measurements.destroy');

        Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
        Route::post('/library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
        Route::delete('/library/books/{book}', [LibraryController::class, 'destroyBook'])->name('library.books.destroy');
        Route::post('/library/loans', [LibraryController::class, 'storeLoan'])->name('library.loans.store');
        Route::patch('/library/loans/{loan}/return', [LibraryController::class, 'returnLoan'])->name('library.loans.return');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::put('/notifications/templates/{template}', [NotificationController::class, 'updateTemplate'])->name('notifications.templates.update');

        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

        Route::get('/jobs', [JobVacancyController::class, 'index'])->name('jobs.index');
        Route::post('/jobs', [JobVacancyController::class, 'store'])->name('jobs.store');
        Route::patch('/jobs/{job}/toggle', [JobVacancyController::class, 'toggleStatus'])->name('jobs.toggle');
        Route::delete('/jobs/{job}', [JobVacancyController::class, 'destroy'])->name('jobs.destroy');

        Route::get('/social-programs', [SocialProgramController::class, 'index'])->name('social.index');
        Route::post('/social-programs', [SocialProgramController::class, 'store'])->name('social.store');
        Route::delete('/social-programs/{socialProgram}', [SocialProgramController::class, 'destroy'])->name('social.destroy');

        Route::resource('officials', OfficialController::class)->except(['create', 'edit', 'show']);
        Route::post('officials/{official}', [OfficialController::class, 'update'])->name('officials.update.post');

        Route::resource('institutions', InstitutionController::class)->except(['create', 'edit', 'show']);

        Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
        Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
        Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
        Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::post('/posts/{post}', [PostController::class, 'update'])->name('posts.update.post');
        Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        Route::post('/post-categories', [PostController::class, 'storeCategory'])->name('post-categories.store');
        Route::delete('/post-categories/{category}', [PostController::class, 'destroyCategory'])->name('post-categories.destroy');

        Route::resource('announcements', AnnouncementController::class)->except(['create', 'edit', 'show']);
        Route::resource('events', EventController::class)->except(['create', 'edit', 'show']);

        Route::get('/galleries', [GalleryController::class, 'index'])->name('galleries.index');
        Route::post('/galleries', [GalleryController::class, 'store'])->name('galleries.store');
        Route::get('/galleries/{gallery}', [GalleryController::class, 'show'])->name('galleries.show');
        Route::put('/galleries/{gallery}', [GalleryController::class, 'update'])->name('galleries.update');
        Route::post('/galleries/{gallery}', [GalleryController::class, 'update'])->name('galleries.update.post');
        Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');
        Route::post('/galleries/{gallery}/items', [GalleryController::class, 'storeItem'])->name('galleries.items.store');
        Route::delete('/galleries/{gallery}/items/{item}', [GalleryController::class, 'destroyItem'])->name('galleries.items.destroy');

        Route::resource('pages', PageController::class)->except(['create', 'edit', 'show']);
        Route::resource('users', UserController::class)->except(['create', 'edit', 'show']);
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
