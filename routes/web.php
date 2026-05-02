<?php

use Illuminate\Support\Facades\Route;
use JerseyMike\ImsbLink\Http\Controllers\JobController;

Route::group([
    'prefix'     => config('imsb.routes.prefix', 'imsb'),
    'middleware' => config('imsb.routes.middleware', ['web']),
    'as'         => config('imsb.routes.name', 'imsb.'),
], function () {
    Route::get('/',                         [JobController::class, 'index'])->name('index');
    Route::get('/jobs/create',              [JobController::class, 'create'])->name('create');
    Route::post('/jobs',                    [JobController::class, 'store'])->name('store');
    Route::get('/jobs/{job}',               [JobController::class, 'show'])->name('show');
    Route::get('/jobs/{job}/download',      [JobController::class, 'download'])->name('download');
    Route::post('/jobs/{job}/import',       [JobController::class, 'import'])->name('import');
});
