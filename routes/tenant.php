<?php

use App\Http\Controllers\Tenant\HomeController;
use App\Http\Controllers\Tenant\Portal\CourseController;
use App\Http\Controllers\Tenant\Portal\HomeController as PortalHomeController;
use App\Http\Controllers\Tenant\Portal\LoginController;
use App\Http\Controllers\Tenant\Portal\LogoutController;
use App\Http\Controllers\Tenant\Portal\OnlineExamController;
use App\Http\Controllers\Tenant\Portal\ShowStudentController;
use App\Http\Controllers\Tenant\Portal\VerifyLoginCodeController;
use App\Http\Controllers\Tenant\Portal\WalletController;
use App\Http\Controllers\Tenant\Portal\WatchLessonController;
use App\Http\Controllers\Tenant\PrintReceiptController;
use App\Http\Controllers\Tenant\PrintRechargeCodesController;
use App\Http\Controllers\Tenant\PrintStudentCardsController;
use App\Http\Controllers\Tenant\PrintStudentReportController;
use App\Http\Middleware\AuthenticatePortalUser;
use App\Http\Middleware\EnsureTenantIsActive;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    EnsureTenantIsActive::class,
])->name('tenant.')->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::prefix('portal')->name('portal.')->group(function (): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('login', [LoginController::class, 'create'])->name('login');
            Route::post('login', [LoginController::class, 'store'])->name('login.store');
            Route::get('verify', [VerifyLoginCodeController::class, 'create'])->name('verify');
            Route::post('verify', [VerifyLoginCodeController::class, 'store'])->middleware('throttle:10,1')->name('verify.store');
        });

        Route::middleware(AuthenticatePortalUser::class)->group(function (): void {
            Route::get('/', PortalHomeController::class)->name('home');
            Route::get('students/{student}', ShowStudentController::class)->name('students.show');

            Route::prefix('students/{student}')->group(function (): void {
                Route::get('wallet', [WalletController::class, 'show'])->name('wallet');
                Route::post('wallet/redeem', [WalletController::class, 'redeem'])->middleware('throttle:10,1')->name('wallet.redeem');
                Route::get('courses', [CourseController::class, 'index'])->name('courses');
                Route::get('courses/{course}', [CourseController::class, 'show'])->name('courses.show');
                Route::post('courses/{course}/purchase', [CourseController::class, 'purchase'])->name('courses.purchase');
                Route::get('lessons/{lesson}', WatchLessonController::class)->name('lessons.watch');
                Route::get('exams/{exam}', [OnlineExamController::class, 'show'])->name('exams.show');
                Route::post('exams/{exam}/start', [OnlineExamController::class, 'start'])->name('exams.start');
                Route::post('exams/{exam}', [OnlineExamController::class, 'submit'])->name('exams.submit');
            });
            Route::post('logout', LogoutController::class)->name('logout');
        });
    });

    Route::middleware('auth')->prefix('print')->group(function (): void {
        Route::get('student-cards', PrintStudentCardsController::class)->name('student-cards');
        Route::get('receipts/{payment}', PrintReceiptController::class)->name('receipts.print');
        Route::get('students/{student}/report', PrintStudentReportController::class)->name('students.report');
        Route::get('recharge-codes', PrintRechargeCodesController::class)->name('recharge-codes.print');
    });
});
