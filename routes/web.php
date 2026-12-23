<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\AppraisalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', fn () => redirect()->route('workspace'))->name('home');

    // Meja Kerja & tugas
    Route::get('/meja-kerja', [WorkspaceController::class, 'index'])->name('workspace');
    Route::get('/meja-kerja/{user}', [WorkspaceController::class, 'show'])->name('workspace.user');
    Route::post('/tugas', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tugas/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::post('/tugas/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::post('/tugas/{task}/centang', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::post('/tugas/{task}/mundur', [TaskController::class, 'requestExtension'])->name('tasks.extension');
    Route::delete('/tugas/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::get('/tugas-file/{update}', [TaskController::class, 'file'])->name('tasks.file');

    // Catatan harian (log)
    Route::post('/catatan/{type}', [LogController::class, 'store'])->name('logs.store');
    Route::put('/catatan/item/{entry}', [LogController::class, 'update'])->name('logs.update');
    Route::delete('/catatan/item/{entry}', [LogController::class, 'destroy'])->name('logs.destroy');

    // Job desain & SLA
    Route::get('/job-desain', [JobController::class, 'index'])->name('jobs.index');
    Route::post('/job-desain/{job}/tahap', [JobController::class, 'stage'])->name('jobs.stage');
    Route::post('/job-desain/{job}/selesai', [JobController::class, 'finish'])->name('jobs.finish');
    Route::get('/job-desain/{job}/file/{kind}', [JobController::class, 'file'])->whereIn('kind', ['foto', 'brief'])->name('jobs.file');

    // Stok souvenir
    Route::get('/stok-souvenir', [StockController::class, 'index'])->name('stock.index');
    Route::post('/stok-souvenir/upload', [StockController::class, 'upload'])->name('stock.upload');
    Route::post('/stok-souvenir/{upload}/simpan', [StockController::class, 'confirm'])->name('stock.confirm');
    Route::delete('/stok-souvenir/{upload}', [StockController::class, 'cancel'])->name('stock.cancel');
    Route::post('/souvenir/{souvenir}/ajukan-jenis', [StockController::class, 'requestType'])->name('souvenir.request');

    // Kalender
    Route::get('/kalender', [CalendarController::class, 'index'])->name('calendar');
    Route::post('/kalender', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('/kalender/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    Route::get('/performa/{user?}', [PerformanceController::class, 'show'])->name('performance');
    Route::get('/penilaian/{user}/pdf', [AppraisalController::class, 'pdf'])->name('appraisal.pdf');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/{month}', [ReportController::class, 'edit'])->whereNumber('month')->name('reports.edit');
    Route::post('/laporan/{month}', [ReportController::class, 'update'])->whereNumber('month')->name('reports.update');
    Route::post('/laporan/{report}/bukti/{kpi}', [EvidenceController::class, 'store'])->name('evidence.store');
    Route::get('/bukti/{evidence}', [EvidenceController::class, 'show'])->name('evidence.show');
    Route::delete('/bukti/{evidence}', [EvidenceController::class, 'destroy'])->name('evidence.destroy');

    Route::get('/kata-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/kata-sandi', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::post('/tugas/{task}/mundur', [TaskController::class, 'decideExtension'])->name('tasks.extension');
        Route::post('/meeting', [MeetingController::class, 'store'])->name('meetings.store');
        Route::put('/meeting/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
        Route::delete('/meeting/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
        Route::post('/job-desain/{job}/review', [JobController::class, 'review'])->name('jobs.review');
        Route::delete('/job-desain/{job}', [JobController::class, 'destroy'])->name('jobs.destroy');
        Route::put('/souvenir/{souvenir}', [StockController::class, 'updateSouvenir'])->name('souvenir.update');
        Route::post('/souvenir-jenis/{change}', [StockController::class, 'decideType'])->name('souvenir.decide');

        Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
        Route::get('/review/{report}', [ReviewController::class, 'show'])->name('review.show');
        Route::post('/review/{report}', [ReviewController::class, 'update'])->name('review.update');

        Route::get('/rekap', [RecapController::class, 'index'])->name('recap');
        Route::get('/penilaian', [AppraisalController::class, 'index'])->name('appraisal.index');
        Route::get('/penilaian/{user}', [AppraisalController::class, 'show'])->name('appraisal.show');
        Route::post('/penilaian/{user}', [AppraisalController::class, 'update'])->name('appraisal.update');

        Route::get('/master', [MasterController::class, 'index'])->name('master');
        Route::get('/master/kpi/{user}', [MasterController::class, 'kpis'])->name('master.kpis');
        Route::post('/master/kpi/{user}', [MasterController::class, 'storeKpi'])->name('master.kpis.store');
        Route::put('/master/kpi/item/{kpi}', [MasterController::class, 'updateKpi'])->name('master.kpis.update');
        Route::delete('/master/kpi/item/{kpi}', [MasterController::class, 'destroyKpi'])->name('master.kpis.destroy');
        Route::put('/master/pengaturan', [MasterController::class, 'updateSettings'])->name('master.settings');
        Route::post('/master/libur', [MasterController::class, 'storeHoliday'])->name('master.holidays.store');
        Route::delete('/master/libur/{holiday}', [MasterController::class, 'destroyHoliday'])->name('master.holidays.destroy');
        Route::post('/master/pengguna', [MasterController::class, 'storeUser'])->name('master.users.store');
        Route::put('/master/pengguna/{user}', [MasterController::class, 'updateUser'])->name('master.users.update');
    });
});
