<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/homepage', fn () => redirect()->route('home'))->name('homepage');
Route::get('/dashboard', fn () => redirect()->route('home'));

// TnC (publik)
Route::view('/tnc', 'auth.tnc')->name('tnc');

// Communities (public)
Route::get('/communities', [CommunityController::class, 'index'])->name('communities.index');

// Logged-in only
Route::middleware('auth')->group(function () {
    // Settings
    Route::view('/settings', 'auth.settings')->name('settings');

    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Communities
    Route::get('/communities/create', [CommunityController::class, 'create'])->name('communities.create');
    Route::post('/communities', [CommunityController::class, 'store'])->name('communities.store');
    Route::post('/t/{community}/join', [CommunityController::class, 'join'])->name('communities.join');
    Route::delete('/t/{community}/leave', [CommunityController::class, 'leave'])->name('communities.leave');

    // Posts
    Route::get('/t/{community}/submit', [PostController::class, 'create'])->name('posts.create');
    Route::post('/t/{community}/posts', [PostController::class, 'store'])
        ->middleware('throttle:post-create')
        ->name('posts.store');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    // Comments
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
});

// Public pages (keep these after the routes above)
Route::get('/t/{community}', [CommunityController::class, 'show'])->name('communities.show');
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');

require __DIR__.'/auth.php';