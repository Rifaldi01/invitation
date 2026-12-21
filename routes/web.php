<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\Master\CmsMediaController;
use App\Http\Controllers\Master\CmsTemplateController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});
Route::get('/i/{slug}/g/{token}', [InvitationController::class, 'showGuest'])->name('invitation.guest');
Route::get('/i/{slug}', [InvitationController::class, 'show'])->name('invitation.show');
Route::domain('{subdomain}.'.config('invitation.domain'))->get('/', [InvitationController::class, 'show'])->name('invitation.subdomain');

Route::middleware(['auth', 'verified', EnsureActiveAccount::class])->group(function () {
    Route::get('/dashboard', [InvitationController::class, 'index'])->name('dashboard');
    Route::get('/builder/create', [InvitationController::class, 'create'])->middleware('permission:create-invitations')->name('builder.create');
    Route::post('/builder', [InvitationController::class, 'store'])->middleware('permission:create-invitations')->name('builder.store');
    Route::get('/builder/templates/{template}/preview', [InvitationController::class, 'previewTemplate'])->middleware('permission:create-invitations')->name('builder.templates.preview');
    Route::get('/builder/{invitation}/preview', [InvitationController::class, 'previewInvitation'])->middleware('permission:edit-own-invitations')->name('builder.preview');
    Route::get('/builder/{invitation}/edit', [InvitationController::class, 'edit'])->middleware('permission:edit-own-invitations')->name('builder.edit');
    Route::put('/builder/{invitation}', [InvitationController::class, 'update'])->middleware('permission:edit-own-invitations')->name('builder.update');
    Route::delete('/builder/{invitation}', [InvitationController::class, 'destroy'])->middleware('permission:delete-own-invitations')->name('builder.destroy');
    Route::post('/builder/{invitation}/media', [InvitationController::class, 'uploadMedia'])->middleware('permission:edit-own-invitations')->name('builder.media.store');
    Route::get('/builder/{invitation}/recipients', [InvitationController::class, 'recipients'])->middleware('permission:manage-recipients')->name('builder.recipients.index');
    Route::post('/builder/{invitation}/recipients', [InvitationController::class, 'storeRecipients'])->middleware('permission:manage-recipients')->name('builder.recipients.store');
    Route::delete('/builder/{invitation}/recipients/{recipient}', [InvitationController::class, 'destroyRecipient'])->middleware('permission:manage-recipients')->name('builder.recipients.destroy');

    Route::prefix('admin')->name('admin.')->middleware('permission:access-admin')->group(function () {
        Route::get('/', [PlatformController::class, 'admin'])->name('dashboard');
        Route::patch('/users/{user}', [PlatformController::class, 'updateUser'])->name('users.update');
        Route::patch('/plans/{plan}', [PlatformController::class, 'updatePlan'])->name('plans.update');
    });

    Route::prefix('master')->name('master.')->middleware('permission:access-master')->group(function () {
        Route::get('/', [CmsTemplateController::class, 'index'])->name('dashboard');
        Route::get('/templates/create', [CmsTemplateController::class, 'create'])->name('templates.create');
        Route::post('/templates', [CmsTemplateController::class, 'store'])->name('templates.store');
        Route::post('/templates/preview', [CmsTemplateController::class, 'preview'])->name('templates.preview');
        Route::get('/templates/{template}/preview', [CmsTemplateController::class, 'previewSaved'])->name('templates.preview.saved');
        Route::get('/templates/{template}/edit', [CmsTemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/templates/{template}', [CmsTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [CmsTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::get('/media', [CmsMediaController::class, 'index'])->name('media.index');
        Route::post('/media', [CmsMediaController::class, 'store'])->name('media.store');
        Route::delete('/media/{media}', [CmsMediaController::class, 'destroy'])->name('media.destroy');
    });
});

require __DIR__.'/settings.php';
