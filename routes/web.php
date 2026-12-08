<?php

use App\Http\Controllers\NameController;
use Illuminate\Support\Facades\Route;

// A főoldal rögtön a névlistára visz.
Route::redirect('/', '/nevek');

// Nevek listázása, szűrése, lapozása
Route::get('/nevek', [NameController::class, 'index'])->name('names.index');

// Gyors keresés pontos névre (a fejléc keresőmezője ide küld)
Route::get('/kereses', [NameController::class, 'lookup'])->name('names.lookup');

// Egy név adatlapja (leírás, névnapok, statisztika)
Route::get('/nevek/{name}', [NameController::class, 'show'])->name('names.show');
