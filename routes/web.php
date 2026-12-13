<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\ScreenshotController;
use App\Livewire\Accounts\AccountsPage;
use App\Livewire\Analytics\PsychologyAnalyticsPage;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\RegisterPage;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\Auth\TwoFactorChallengePage;
use App\Livewire\Auth\VerifyEmailPage;
use App\Livewire\Balance\BalanceTransactionsPage;
use App\Livewire\Calendar\PnlCalendarPage;
use App\Livewire\DailyJournal\DailyJournalPage;
use App\Livewire\Dashboard\DashboardPage;
use App\Livewire\ImportExport\ImportExportPage;
use App\Livewire\Journal\JournalIndexPage;
use App\Livewire\Journal\QuickFillPage;
use App\Livewire\Journal\TradeDetailPage;
use App\Livewire\Reports\ReportsPage;
use App\Livewire\Risk\RiskRulesPage;
use App\Livewire\Settings\ProfileSettingsPage;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('login');
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot-password', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPasswordPage::class)->name('password.reset');
    Route::get('/two-factor-challenge', TwoFactorChallengePage::class)->name('two-factor.login');
});

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', VerifyEmailPage::class)->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard')->with('status', 'Email berhasil diverifikasi.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardPage::class)->name('dashboard');
    Route::get('/journal', JournalIndexPage::class)->name('journal.index');
    Route::get('/journal/{trade}', TradeDetailPage::class)->name('journal.show');
    Route::get('/quick-fill', QuickFillPage::class)->name('journal.quick-fill');
    Route::get('/balance', BalanceTransactionsPage::class)->name('balance.index');
    Route::get('/accounts', AccountsPage::class)->name('accounts.index');

    // M3: Impor & Ekspor
    Route::get('/import-export', ImportExportPage::class)->name('import-export.index');
    Route::get('/export/template', [ExportController::class, 'downloadTemplate'])->name('export.template');
    Route::get('/export/trades/xlsx', [ExportController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/trades/csv', [ExportController::class, 'exportCsv'])->name('export.csv');
    Route::get('/export/backup/json', [ExportController::class, 'exportJsonBackup'])->name('export.json');

    // M5: Rekap, Kalender PnL, Psikologi, Aturan Risiko & Jurnal Harian
    Route::get('/reports', ReportsPage::class)->name('reports.index');
    Route::get('/reports/pdf', [ReportPdfController::class, 'download'])->name('reports.pdf');
    Route::get('/calendar', PnlCalendarPage::class)->name('calendar.index');
    Route::get('/analytics/psychology', PsychologyAnalyticsPage::class)->name('analytics.psychology');
    Route::get('/risk-rules', RiskRulesPage::class)->name('risk.index');
    Route::get('/daily-journal', DailyJournalPage::class)->name('daily-journal.index');

    // M6: Aset Screenshot Privat & Pengaturan Profil
    Route::get('/screenshots/{screenshot}', [ScreenshotController::class, 'show'])->name('screenshots.show');
    Route::get('/settings/profile', ProfileSettingsPage::class)->name('settings.profile');
});