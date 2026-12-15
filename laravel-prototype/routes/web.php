<?php

use App\Http\Controllers\ClassifierController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ClassifierController::class, 'index'])->name('classifier.index');
Route::post('/classify', [ClassifierController::class, 'classify'])
    ->middleware('throttle:10,1')
    ->name('classifier.classify');
