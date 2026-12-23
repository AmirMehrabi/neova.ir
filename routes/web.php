<?php

use App\Http\Controllers\CinemaController;
use Illuminate\Support\Facades\Route;

Route::controller(CinemaController::class)->group(function (): void {
    Route::get('/', 'page')->name('home');
    Route::get('/films/{film}', 'page')->where('film', '[0-9]|1[01]')->name('film');
    Route::get('/members/{author}', 'page')->whereNumber('author');
    Route::get('/login', 'page')->name('login');
    Route::post('/login', 'login')->middleware(['guest', 'throttle:6,1']);
    Route::post('/register', 'register')->middleware(['guest', 'throttle:6,1']);
    Route::middleware('auth')->group(function (): void {
        Route::post('/follow/{author}', 'follow');
        Route::post('/logout', 'logout');
        Route::get('/library', 'page');
        Route::get('/staff', 'page');
        Route::post('/entries/{film}', 'entry')->where('film', '[0-9]|1[01]');
        Route::post('/lists', 'playlist');
        Route::delete('/lists/{id}', 'removeList');
        Route::delete('/reviews/{user}/{film}', 'moderate');
        Route::post('/roles/{user}','role');
    });
});
