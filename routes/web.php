<?php

use App\Http\Controllers\CampaignController;
use App\Http\Controllers\EmailListController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscribersController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TrackingController;
use App\Http\Middleware\CampaignCreateSessionControl;
use Illuminate\Support\Facades\Route;

// Tracking endpoints are public (they are hit from the recipient's mail client),
// so they only accept URLs signed by the application.
Route::middleware('signed')->group(function () {
    Route::get('/t/{mail}/o', [TrackingController::class, 'openings'])->name('tracking.openings');
    Route::get('/t/{mail}/c', [TrackingController::class, 'clicks'])->name('tracking.clicks');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // region Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    // endregion

    // region Email lists & subscribers
    Route::get('/email-list', [EmailListController::class, 'index'])->name('email-list.index');
    Route::get('/email-list/create', [EmailListController::class, 'create'])->name('email-list.create');
    Route::post('/email-list/create', [EmailListController::class, 'store']);
    Route::delete('/email-list/{emailList}', [EmailListController::class, 'destroy'])->name('email-list.delete');

    Route::get('/email-list/{emailList}/subscribers', [SubscribersController::class, 'index'])->name('subscribers.index');
    Route::get('/email-list/{emailList}/subscribers/create', [SubscribersController::class, 'create'])->name('subscribers.create');
    Route::post('/email-list/{emailList}/subscribers/create', [SubscribersController::class, 'store']);
    Route::delete('/email-list/{emailList}/subscribers/{subscriber}', [SubscribersController::class, 'destroy'])
        ->scopeBindings()
        ->name('subscribers.destroy');
    // endregion

    // region Templates
    Route::resource('templates', TemplateController::class);
    // endregion

    // region Campaigns
    Route::get('/', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campaigns/create/{tab?}', [CampaignController::class, 'create'])
        ->middleware(CampaignCreateSessionControl::class)
        ->name('campaigns.create');
    Route::post('/campaigns/create/{tab?}', [CampaignController::class, 'store']);
    Route::patch('/campaigns/{campaign}/restore', [CampaignController::class, 'restore'])->withTrashed()->name('campaigns.restore');
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    Route::get('/campaigns/{campaign}/{what?}', [CampaignController::class, 'show'])->withTrashed()->name('campaigns.show');
    // endregion
});

require __DIR__.'/auth.php';
