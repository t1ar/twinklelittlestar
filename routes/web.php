<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityModerationController;
use App\Http\Controllers\DevMailboxController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HoverCardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecentActivityController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\VoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/homepage', fn () => redirect()->route('home'))->name('homepage');
Route::get('/dashboard', fn () => redirect()->route('home'));

// Local-only Dev Mailbox (404 outside local/testing or when real mailer is configured)
Route::get('/dev/mailbox', [DevMailboxController::class, 'index'])->name('dev.mailbox.index');
Route::delete('/dev/mailbox', [DevMailboxController::class, 'clear'])->name('dev.mailbox.clear');

// TnC (publik)
Route::view('/tnc', 'auth.tnc')->name('tnc');

// Communities (public)
Route::get('/communities', [CommunityController::class, 'index'])->name('communities.index');

// Recent activity session clear (public so guests can clear too)
Route::delete('/recent/communities', [RecentActivityController::class, 'clearCommunities'])->name('recent.communities.clear');
Route::delete('/recent/posts', [RecentActivityController::class, 'clearPosts'])->name('recent.posts.clear');

// Logged-in only
Route::middleware('auth')->group(function () {
    // Settings
    Route::view('/settings', 'auth.settings')->name('settings');

    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/media', [ProfileController::class, 'updateMedia'])
        ->middleware('throttle:media-upload')
        ->name('profile.media.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Communities
    Route::get('/communities/create', [CommunityController::class, 'create'])->name('communities.create');
    Route::post('/communities', [CommunityController::class, 'store'])->name('communities.store');
    Route::post('/t/{community}/join', [CommunityController::class, 'join'])->name('communities.join');
    Route::delete('/t/{community}/leave', [CommunityController::class, 'leave'])->name('communities.leave');

    // Community Moderation & Roles
    Route::get('/t/{community}/manage', [CommunityModerationController::class, 'index'])->name('communities.manage');
    Route::put('/t/{community}/settings', [CommunityModerationController::class, 'updateSettings'])->name('communities.settings.update');
    Route::post('/t/{community}/media', [CommunityModerationController::class, 'updateMedia'])
        ->middleware('throttle:media-upload')
        ->name('communities.media.update');
    Route::post('/t/{community}/roles', [CommunityModerationController::class, 'storeRole'])->name('communities.roles.store');
    Route::put('/t/{community}/roles/{role}', [CommunityModerationController::class, 'updateRole'])->name('communities.roles.update');
    Route::delete('/t/{community}/roles/{role}', [CommunityModerationController::class, 'destroyRole'])->name('communities.roles.destroy');
    Route::put('/t/{community}/members/{user}/roles', [CommunityModerationController::class, 'syncMemberRoles'])->name('communities.members.roles.sync');
    Route::delete('/t/{community}/members/{user}/kick', [CommunityModerationController::class, 'kick'])->name('communities.members.kick');
    Route::post('/t/{community}/members/{user}/ban', [CommunityModerationController::class, 'ban'])->name('communities.members.ban');
    Route::delete('/t/{community}/bans/{user}', [CommunityModerationController::class, 'unban'])->name('communities.bans.destroy');
    Route::post('/t/{community}/requests/{joinRequest}/approve', [CommunityModerationController::class, 'approveJoinRequest'])->name('communities.requests.approve');
    Route::post('/t/{community}/requests/{joinRequest}/reject', [CommunityModerationController::class, 'rejectJoinRequest'])->name('communities.requests.reject');
    Route::post('/t/{community}/posts/{post}/approve', [CommunityModerationController::class, 'approvePost'])->name('communities.posts.approve');
    Route::post('/t/{community}/posts/{post}/reject', [CommunityModerationController::class, 'rejectPost'])->name('communities.posts.reject');

    // Posts
    Route::get('/t/{community}/submit', [PostController::class, 'create'])->name('posts.create');
    Route::post('/t/{community}/posts', [PostController::class, 'store'])
        ->middleware('throttle:post-create')
        ->name('posts.store');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    // Comments
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // Voting
    Route::post('/posts/{post}/vote', [VoteController::class, 'votePost'])
        ->middleware('throttle:60,1')
        ->name('posts.vote');
    Route::post('/comments/{comment}/vote', [VoteController::class, 'voteComment'])
        ->middleware('throttle:60,1')
        ->name('comments.vote');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/summary', [NotificationController::class, 'summary'])
        ->middleware('throttle:60,1')
        ->name('notifications.summary');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::delete('/notifications/clear-read', [NotificationController::class, 'clearRead'])->name('notifications.clear-read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::put('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');
});

// Public pages (keep these after the routes above)
Route::get('/u/{user:username}', [UserProfileController::class, 'show'])->name('users.show');
Route::get('/hover/community/{community}', [HoverCardController::class, 'community'])
    ->middleware('throttle:120,1')
    ->name('hover.community');
Route::get('/hover/user/{user:username}', [HoverCardController::class, 'user'])
    ->middleware('throttle:120,1')
    ->name('hover.user');
Route::get('/t/{community}', [CommunityController::class, 'show'])->name('communities.show');
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
Route::get('/posts/{post}/images', [PostController::class, 'images'])->name('posts.images');

require __DIR__.'/auth.php';