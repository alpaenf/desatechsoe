<?php

use App\Http\Controllers\Public\AnnouncementController;
use App\Http\Controllers\Public\CommunityServicesController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LetterServiceController;
use App\Http\Controllers\Public\ParticipationController;
use App\Http\Controllers\Public\PostController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\SmartVillageController;
use App\Http\Controllers\Public\TicketTrackingController;
use App\Http\Controllers\Public\TransparencyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/profil', [HomeController::class, 'profile'])->name('profile');
Route::get('/pemerintahan', [HomeController::class, 'government'])->name('government');

Route::get('/layanan-surat', [LetterServiceController::class, 'index'])->name('letters.index');
Route::post('/layanan-surat', [LetterServiceController::class, 'store'])->name('letters.store');
Route::get('/layanan-surat/lacak', [LetterServiceController::class, 'track'])->name('letters.track');
Route::post('/layanan-surat/lacak/verifikasi', [LetterServiceController::class, 'verifyForPrint'])
    ->middleware('throttle:10,1')
    ->name('letters.public.verify');
Route::get('/layanan-surat/surat/{ticket}', [LetterServiceController::class, 'publicPrint'])->name('letters.public.print');
Route::get('/layanan-surat/surat/{ticket}/tanda-tangan', [LetterServiceController::class, 'publicSignature'])
    ->middleware('signed')
    ->name('letters.public.signature');
Route::get('/lacak', [TicketTrackingController::class, 'index'])->name('tickets.track');

Route::get('/transparansi', [TransparencyController::class, 'finance'])->name('transparency.finance');
Route::get('/ppid', [TransparencyController::class, 'ppid'])->name('ppid.index');
Route::post('/ppid/permohonan', [TransparencyController::class, 'storeInfoRequest'])->name('ppid.request');
Route::get('/jdih', [TransparencyController::class, 'jdih'])->name('jdih.index');

Route::get('/pengaduan', [ParticipationController::class, 'complaints'])->name('complaints.index');
Route::post('/pengaduan', [ParticipationController::class, 'storeComplaint'])->name('complaints.store');
Route::get('/survei', [ParticipationController::class, 'surveys'])->name('surveys.index');
Route::post('/survei/{survey}', [ParticipationController::class, 'storeSurveyResponse'])->name('surveys.store');
Route::get('/buku-tamu', [ParticipationController::class, 'guestbook'])->name('guestbook.index');
Route::post('/buku-tamu', [ParticipationController::class, 'storeGuestbook'])->name('guestbook.store');

Route::get('/peta', [SmartVillageController::class, 'map'])->name('smart.map');
Route::get('/pembangunan', [SmartVillageController::class, 'development'])->name('smart.development');
Route::get('/ekonomi', [SmartVillageController::class, 'economy'])->name('smart.economy');
Route::get('/wisata', [SmartVillageController::class, 'tourism'])->name('smart.tourism');
Route::get('/komoditas', [SmartVillageController::class, 'commodities'])->name('smart.commodities');
Route::get('/lowongan', [SmartVillageController::class, 'jobs'])->name('smart.jobs');
Route::get('/program-sosial', [SmartVillageController::class, 'socialPrograms'])->name('smart.social');

Route::get('/kesehatan', [CommunityServicesController::class, 'health'])->name('community.health');
Route::get('/perpustakaan', [CommunityServicesController::class, 'library'])->name('community.library');
Route::post('/wisata/{destination}/reservasi', [CommunityServicesController::class, 'storeReservation'])->name('tourism.reserve');

Route::get('/berita', [PostController::class, 'index'])->name('posts.index');
Route::get('/berita/{slug}', [PostController::class, 'show'])->name('posts.show');

Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::get('/pengumuman/{slug}', [AnnouncementController::class, 'show'])->name('announcements.show');

Route::get('/agenda', [EventController::class, 'index'])->name('events.index');
Route::get('/agenda/{slug}', [EventController::class, 'show'])->name('events.show');

Route::get('/galeri', [GalleryController::class, 'index'])->name('galleries.index');
Route::get('/galeri/{slug}', [GalleryController::class, 'show'])->name('galleries.show');

Route::get('/halaman/{slug}', [HomeController::class, 'page'])->name('pages.show');

require __DIR__.'/admin.php';
