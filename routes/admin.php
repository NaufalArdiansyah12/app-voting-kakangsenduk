<?php

use App\Http\Controllers\Admin\ContestantController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\PeriodController;
use App\Http\Controllers\Admin\ResultsController;
use App\Http\Controllers\Admin\VoterController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', ResultsController::class)->name('dashboard');
Route::get('/hasil-voting', ResultsController::class)->name('results');

Route::get('/kontestan', [ContestantController::class, 'index'])->name('contestants.index');
Route::get('/kontestan/create', [ContestantController::class, 'create'])->name('contestants.create');
Route::post('/kontestan', [ContestantController::class, 'store'])->name('contestants.store');
Route::get('/kontestan/{kontestan}/edit', [ContestantController::class, 'edit'])->name('contestants.edit');
Route::patch('/kontestan/{kontestan}', [ContestantController::class, 'update'])->name('contestants.update');
Route::delete('/kontestan/{kontestan}', [ContestantController::class, 'destroy'])->name('contestants.destroy');

Route::get('/pemilih', [VoterController::class, 'index'])->name('voters.index');
Route::patch('/pemilih/{user}/status', [VoterController::class, 'update'])->name('voters.update');

Route::get('/periode', [PeriodController::class, 'index'])->name('periods.index');
Route::post('/periode', [PeriodController::class, 'store'])->name('periods.store');
Route::patch('/periode/{periode}', [PeriodController::class, 'update'])->name('periods.update');
Route::patch('/periode/{periode}/activate', [PeriodController::class, 'activate'])->name('periods.activate');
Route::patch('/periode/{periode}/deactivate', [PeriodController::class, 'deactivate'])->name('periods.deactivate');

Route::get('/export/excel', [ExportController::class, 'excel'])->name('export.excel');
Route::get('/export/pdf', [ExportController::class, 'pdf'])->name('export.pdf');
