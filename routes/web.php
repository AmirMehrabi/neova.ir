<?php

use App\Http\Controllers\AdminController as Admin;
use App\Http\Controllers\AuthController as Account;
use App\Http\Controllers\BrowseController as Browse;
use App\Http\Controllers\CatalogController as Catalog;
use App\Http\Controllers\CollectionController as Lists;
use App\Http\Controllers\MetadataController;
use App\Http\Controllers\MusicController as Music;
use App\Http\Controllers\ReleaseController as Releases;
use App\Http\Controllers\SocialController as Social;
use Illuminate\Support\Facades\Route;

Route::get('/', [Browse::class, 'home'])->name('home');
Route::view('/terms', 'terms');
Route::get('/artists/{artist:slug}/{tab?}', [Catalog::class, 'show'])->whereIn('tab', ['all', 'tracks', 'albums']);
Route::get('/albums/{playlist:slug}', [Lists::class, 'show']);
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/studio/edits', [MetadataController::class, 'index']);
    Route::get('/metadata/{kind}/{id}', [MetadataController::class, 'edit'])->whereIn('kind', ['track', 'album'])->whereNumber('id');
    Route::post('/metadata/{kind}/{id}', [MetadataController::class, 'store'])->whereIn('kind', ['track', 'album'])->whereNumber('id')->middleware('throttle:30,1,edits');
    Route::get('/studio/catalog', [Catalog::class, 'manage']);
    Route::get('/studio/batch', [Releases::class, 'editor']);
    Route::post('/studio/inspect', [Catalog::class, 'inspect'])->middleware('throttle:50,1,inspect');
    Route::post('/studio/artists/{artist:slug}', [Catalog::class, 'save']);
    Route::post('/artists/{artist:slug}/{action}', [Catalog::class, 'interact'])->whereIn('action', ['follow', 'claim']);
    Route::post('/credits/{artist:slug}/{track:slug}', [Catalog::class, 'approve'])->withoutScopedBindings();
    Route::post('/albums/{playlist:slug}/publish', [Catalog::class, 'publish']);
    Route::patch('/albums/{playlist:slug}/order', [Lists::class, 'order']);
});
Route::get('/me', [Browse::class, 'me']);
Route::middleware('guest')->group(function () {
    foreach (['login', 'register', 'forgot-password', 'reset-password/{token}'] as $i => $uri) {
        Route::view('/'.$uri, 'auth', ['form' => explode('/', $uri)[0]])->name(['login', 'register', 'password.request', 'password.reset'][$i]);
        Route::post('/'.explode('/', $uri)[0], [Account::class, ['login', 'register', 'forgot', 'reset'][$i]])->middleware('throttle:6,1,account-'.$i);
    }
});
Route::middleware('auth')->group(function () {
    Route::view('/verify-email', 'auth', ['form' => 'verify-email'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [Account::class, 'verify'])->middleware(['signed', 'throttle:6,1,verification'])->name('verification.verify');
    Route::post('/verify-email', [Account::class, 'resend'])->middleware('throttle:4,1,resend');
    Route::post('/logout', [Account::class, 'logout']);
    Route::view('/settings', 'settings');
    Route::patch('/settings', [Account::class, 'update']);
    Route::delete('/settings', [Account::class, 'destroy']);
});
Route::get('/media/{name}', [Music::class, 'image'])->where('name', '(thumb-)?[a-f0-9-]{36}\.webp');
Route::get('/tracks/{track:slug}', [Music::class, 'show']);
Route::get('/tracks/{track:slug}/stream', [Music::class, 'stream']);
Route::get('/tracks/{track:slug}/waveform', [Music::class, 'stream']);
Route::post('/tracks/{track:slug}/plays', [Music::class, 'play'])->middleware('throttle:60,1,plays');
Route::put('/tracks/{track:slug}/progress', [Music::class, 'progress'])->middleware(['auth', 'throttle:90,1,progress']);
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/upload', [Releases::class, 'editor']);
    Route::get('/studio/submissions', [Releases::class, 'index']);
    Route::get('/admin/submissions', [Releases::class, 'index'])->middleware('can:admin');
    Route::post('/studio/releases', [Releases::class, 'create'])->middleware('throttle:15,60,release');
    Route::prefix('studio/releases/{release}')->whereNumber('release')->group(function () {
        Route::get('/', [Releases::class, 'editor']);
        Route::get('/status', [Releases::class, 'status']);
        Route::get('/files/{file}/{kind}', [Releases::class, 'preview']);
        Route::post('/files', [Releases::class, 'stage'])->middleware('throttle:90,60,staging');
        Route::post('/', [Releases::class, 'save'])->middleware('throttle:120,1,release-save');
    });
    Route::get('/studio/tracks/{track:slug}/edit', [Music::class, 'upload']);
    Route::post('/tracks', [Music::class, 'store'])->middleware('throttle:50,1,uploads');
    Route::patch('/tracks/{track:slug}', [Music::class, 'store']);
    Route::delete('/tracks/{track:slug}', [Music::class, 'destroy']);
    Route::get('/tracks/{track:slug}/status', [Music::class, 'status']);
    Route::post('/tracks/{track:slug}/retry', [Music::class, 'retry'])->middleware('throttle:5,1,retries');
});
Route::get('/playlists/{playlist:slug}', [Lists::class, 'show']);
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [Social::class, 'alerts']);
    Route::get('/notifications/recent', [Social::class, 'alerts']);
    Route::patch('/notifications/read', [Social::class, 'read']);
    Route::delete('/library/history/{track:slug?}', [Social::class, 'clear']);
});
Route::middleware(['auth', 'verified', 'throttle:90,1,social'])->group(function () {
    foreach (['like', 'repost'] as $kind) {
        Route::match(['put', 'delete'], "/tracks/{track:slug}/$kind", [Social::class, 'react']);
    }
    Route::match(['put', 'delete'], '/users/{user}/follow', [Social::class, 'follow']);
    Route::post('/tracks/{track:slug}/comments', [Social::class, 'comment'])->middleware('throttle:15,1,comments');
    Route::match(['patch', 'delete'], '/comments/{comment}', [Social::class, 'change']);
    Route::post('/reports', [Social::class, 'report'])->middleware('throttle:5,1,reports');
    Route::post('/playlists', [Lists::class, 'store']);
    Route::patch('/playlists/{playlist:slug}', [Lists::class, 'store']);
    Route::delete('/playlists/{playlist:slug}', [Lists::class, 'destroy']);
    Route::match(['put', 'delete'], '/playlists/{playlist:slug}/tracks/{track:slug}', [Lists::class, 'member'])->withoutScopedBindings();
    Route::match(['put', 'delete'], '/playlists/{playlist:slug}/save', [Lists::class, 'save']);
    Route::patch('/playlists/{playlist:slug}/order', [Lists::class, 'order']);
});
Route::get('/search', [Browse::class, 'search']);
Route::get('/search/suggestions', [Browse::class, 'search'])->middleware('throttle:120,1,search');
Route::get('/@{username}/{tab?}', [Browse::class, 'profile']);
Route::get('/genres/{genre:slug}', [Browse::class, 'genre']);
Route::get('/library/{tab?}', [Browse::class, 'library'])->middleware('auth');
Route::get('/feed', [Browse::class, 'feed'])->middleware('auth');
Route::get('/studio/{tab?}', [Browse::class, 'studio'])->whereIn('tab', ['overview', 'tracks', 'stats'])->middleware(['auth', 'verified']);
Route::middleware(['auth', 'verified', 'can:admin'])->group(function () {
    Route::get('/admin/revisions/{revision?}', [MetadataController::class, 'index'])->whereNumber('revision');
    Route::post('/admin/revisions/{revision}', [MetadataController::class, 'decide'])->whereNumber('revision');
    Route::get('/admin/reports/{report}/stream', [Admin::class, 'preview']);
    Route::get('/admin/upload', [Releases::class, 'editor']);
    Route::get('/admin/{section}', [Catalog::class, 'manage'])->whereIn('section', ['artists', 'ownership']);
    Route::get('/admin/artists/create', [Catalog::class, 'manage']);
    Route::post('/admin/artists', [Catalog::class, 'save']);
    Route::post('/admin/ownership/{artist:slug}', [Catalog::class, 'transfer']);
    Route::get('/admin/{tab?}', [Admin::class, 'index']);
    Route::post('/admin/action', [Admin::class, 'action']);
});
