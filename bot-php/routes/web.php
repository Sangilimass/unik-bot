<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApifyWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('admin.index');
});

// Apify Webhook
Route::post('/webhook/apify', [ApifyWebhookController::class, 'handle']);

// Admin Dashboard
Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
Route::post('/admin/retry-failed', [AdminController::class, 'retryFailed'])->name('admin.retry-failed');

// Health Endpoint
Route::get('/health', [AdminController::class, 'health']);