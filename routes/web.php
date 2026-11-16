<?php

use App\Support\SystemStatus;
use Illuminate\Support\Facades\Route;

Route::get('/', function (SystemStatus $status) {
    $overview = $status->overview();

    return view('pages.dashboard', [
        'status' => $overview,
        'checklist' => $status->checklist($overview),
    ]);
})->name('dashboard');

Route::get('/design', fn () => view('pages.design-system'))->name('design-system');
