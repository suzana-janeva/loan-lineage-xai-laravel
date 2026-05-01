<?php

use App\Http\Controllers\ApplicationWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ApplicationWebController::class, 'home'])->name('home');
Route::post('/applications', [ApplicationWebController::class, 'submit'])->name('applications.submit');
Route::get('/applications', [ApplicationWebController::class, 'index'])->name('applications.index');
Route::get('/applications/{id}', [ApplicationWebController::class, 'result'])->name('applications.result');
Route::get('/applications/{id}/lineage', [ApplicationWebController::class, 'lineage'])->name('applications.lineage');
