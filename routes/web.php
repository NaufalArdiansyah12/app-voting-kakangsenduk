<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicSite\ContestantController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\ResultsController;
use App\Http\Controllers\VotingController;
use App\Http\Middleware\RequireRole;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kontestan', [ContestantController::class, 'index'])->name('contestants.index');
Route::get('/kontestan/{kontestan}', [ContestantController::class, 'show'])->name('contestants.show');
Route::get('/klasemen', ResultsController::class)->name('leaderboard');
Route::get('/hasil-pemilihan', ResultsController::class)->name('results');

Route::middleware('guest')->group(function (): void {
    Route::inertia('/register', 'auth/Account', ['mode' => 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::inertia('/login', 'auth/Account', ['mode' => 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth', RequireRole::class.':pemilih'])->group(function (): void {
    Route::get('/voting', [VotingController::class, 'show'])->name('voting.show');
    Route::post('/voting', [VotingController::class, 'store'])->middleware('throttle:12,1')->name('voting.store');
    Route::get('/voting/pembayaran/{order}', [VotingController::class, 'payment'])->name('voting.payment');
    Route::post('/voting/pembayaran/{order}/cek', [VotingController::class, 'refresh'])
        ->middleware('throttle:vote-payment-status')->name('voting.payment.refresh');
});

Route::post('/payments/midtrans/notification', [VotingController::class, 'notification'])->name('payments.midtrans');

Route::prefix('admin')->name('admin.')->middleware(['auth', RequireRole::class.':admin'])->group(__DIR__.'/admin.php');
