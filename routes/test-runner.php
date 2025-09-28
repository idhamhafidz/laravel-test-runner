<?php

use IdhamSumitro\LaravelTestRunner\Http\Controllers\TestRunnerController;
use Illuminate\Support\Facades\Route;

// Test Runner routes (environment restricted)
Route::middleware('web')->prefix('test-runner')->name('test-runner.')->group(function () {
    Route::get('/', [TestRunnerController::class, 'index'])->name('index');
    Route::post('/run', [TestRunnerController::class, 'runTest'])->name('run');
    Route::post('/method-code', [TestRunnerController::class, 'getMethodCode'])->name('method-code');
});