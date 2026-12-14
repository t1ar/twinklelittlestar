<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityModerationController;
use App\Http\Controllers\DevConsoleController;
use App\Http\Controllers\DevMailboxController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HoverCardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecentActivityController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserBlockController;
use App\Http\Controllers\UserPreferenceController;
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

// Global Search (public)
Route::get('/search', [SearchController::class, 'index'])->name('search.index');
Route::get('/search/suggest', [SearchController::class, 'suggest'])
    ->middleware('throttle:120,1')
    ->name('search.suggest');

// Recent activity session clear (public so guests can clear too)
Route::delete('/recent/communities', [RecentActivityController::class, 'clearCommunities'])->name('recent.communities.clear');
Route::delete('/recent/posts', [RecentActivityController::class, 'clearPosts'])->name('recent.posts.clear');

// Logged-in only
Route::middleware('auth')->group(function () {
    // Settings
    Route::get('/settings', function () {
        $blockedUsers = request()->user()
            ->blockedUsers()
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.username', 'users.avatar']);

        return view('auth.settings', compact('blockedUsers'));
    })->name('settings');
    Route::patch('/preferences/ui', [UserPreferenceController::class, 'update'])
        ->middleware('throttle:60,1')
        ->name('preferences.ui.update');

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
    Route::delete('/t/{community}', [CommunityController::class, 'destroy'])->name('communities.destroy');
    Route::post('/t/{community}/restore', [CommunityController::class, 'restore'])->withTrashed()->name('communities.restore');

    // Community Moderation & Roles
    Route::get('/t/{community}/manage', [CommunityModerationController::class, 'index'])->name('communities.manage');
    Route::put('/t/{community}/settings', [CommunityModerationController::class, 'updateSettings'])->name('communities.settings.update');
    Route::post('/t/{community}/media', [CommunityModerationController::class, 'updateMedia'])
        ->middleware('throttle:media-upload')
        ->name('communities.media.update');
    Route::post('/t/{community}/roles', [CommunityModerationController::class, 'storeRole'])->name('communities.roles.store');
    Route::put('/t/{community}/roles/{role}', [CommunityModerationController::class, 'updateRole'])->name('communities.roles.update');
    Route::delete('/t/{community}/roles/{role}', [CommunityModerationController::class, 'destroyRole'])->name('communities.roles.destroy');
    Route::post('/t/{community}/rules', [CommunityModerationController::class, 'storeRule'])->name('communities.rules.store');
    Route::put('/t/{community}/rules/{rule}', [CommunityModerationController::class, 'updateRule'])->name('communities.rules.update');
    Route::delete('/t/{community}/rules/{rule}', [CommunityModerationController::class, 'destroyRule'])->name('communities.rules.destroy');
    Route::post('/t/{community}/rules/{rule}/move', [CommunityModerationController::class, 'moveRule'])->name('communities.rules.move');
    Route::post('/t/{community}/links', [CommunityModerationController::class, 'storeLink'])->name('communities.links.store');
    Route::put('/t/{community}/links/{link}', [CommunityModerationController::class, 'updateLink'])->name('communities.links.update');
    Route::delete('/t/{community}/links/{link}', [CommunityModerationController::class, 'destroyLink'])->name('communities.links.destroy');
    Route::post('/t/{community}/links/{link}/move', [CommunityModerationController::class, 'moveLink'])->name('communities.links.move');
    Route::post('/t/{community}/flairs', [CommunityModerationController::class, 'storeFlair'])->name('communities.flairs.store');
    Route::put('/t/{community}/flairs/{flair}', [CommunityModerationController::class, 'updateFlair'])->name('communities.flairs.update');
    Route::delete('/t/{community}/flairs/{flair}', [CommunityModerationController::class, 'destroyFlair'])->name('communities.flairs.destroy');
    Route::put('/t/{community}/members/{user}/roles', [CommunityModerationController::class, 'syncMemberRoles'])->name('communities.members.roles.sync');
    Route::delete('/t/{community}/members/{user}/kick', [CommunityModerationController::class, 'kick'])->name('communities.members.kick');
    Route::post('/t/{community}/members/{user}/ban', [CommunityModerationController::class, 'ban'])->name('communities.members.ban');
    Route::delete('/t/{community}/bans/{user}', [CommunityModerationController::class, 'unban'])->name('communities.bans.destroy');
    Route::post('/t/{community}/requests/{joinRequest}/approve', [CommunityModerationController::class, 'approveJoinRequest'])->name('communities.requests.approve');
    Route::post('/t/{community}/requests/{joinRequest}/reject', [CommunityModerationController::class, 'rejectJoinRequest'])->name('communities.requests.reject');
    Route::post('/t/{community}/posts/{post}/approve', [CommunityModerationController::class, 'approvePost'])->name('communities.posts.approve');
    Route::post('/t/{community}/posts/{post}/reject', [CommunityModerationController::class, 'rejectPost'])->name('communities.posts.reject');

    // Posts
    Route::get('/submit', [PostController::class, 'createGlobal'])->name('posts.create.global');
    Route::post('/submit', [PostController::class, 'storeGlobal'])
        ->middleware('throttle:post-create')
        ->name('posts.store.global');
    Route::get('/t/{community}/submit', [PostController::class, 'create'])->name('posts.create');
    Route::post('/t/{community}/posts', [PostController::class, 'store'])
        ->middleware('throttle:post-create')
        ->name('posts.store');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::patch('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::patch('/posts/{post}/flair', [PostController::class, 'updateFlair'])->name('posts.flair.update');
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

    // Polls
    Route::post('/polls/{poll}/vote', [PollController::class, 'vote'])
        ->middleware('throttle:60,1')
        ->name('polls.vote');
    Route::post('/polls/{poll}/close', [PollController::class, 'close'])
        ->middleware('throttle:30,1')
        ->name('polls.close');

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

    // Messages (Direct Messages & Community Group Chat)
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/summary', [MessageController::class, 'summary'])
        ->middleware('throttle:message-poll')
        ->name('messages.summary');
    Route::get('/messages/conversations', [MessageController::class, 'conversations'])
        ->middleware('throttle:message-poll')
        ->name('messages.conversations');
    Route::get('/messages/users/search', [MessageController::class, 'searchUsers'])
        ->middleware('throttle:60,1')
        ->name('messages.users.search');
    Route::post('/messages/direct/{user:username}', [MessageController::class, 'startDirect'])
        ->middleware('throttle:30,1')
        ->name('messages.direct.start');
    Route::post('/messages/community/{community}', [MessageController::class, 'openCommunity'])
        ->middleware('throttle:30,1')
        ->name('messages.community.open');
    Route::get('/messages/conversations/{conversation}/messages', [MessageController::class, 'messages'])
        ->middleware('throttle:message-poll')
        ->name('messages.conversation.messages');
    Route::post('/messages/conversations/{conversation}/messages', [MessageController::class, 'store'])
        ->middleware('throttle:message-send')
        ->name('messages.conversation.store');
    Route::post('/messages/conversations/{conversation}/read', [MessageController::class, 'markRead'])
        ->middleware('throttle:message-poll')
        ->name('messages.conversation.read');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('messages.destroy');

    // User Blocking
    Route::post('/users/{user:username}/block', [UserBlockController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('users.block');
    Route::delete('/users/{user:username}/block', [UserBlockController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('users.unblock');

    // Developer Superadmin Console (strictly gated by 'developer' middleware)
    Route::middleware('developer')->prefix('dev')->name('dev.')->group(function () {
        Route::get('/', [DevConsoleController::class, 'index'])->name('index');
        Route::post('/users/{user}/ban', [DevConsoleController::class, 'banUser'])->name('users.ban');
        Route::delete('/users/{user}/ban', [DevConsoleController::class, 'unbanUser'])->name('users.unban');
        Route::delete('/users/{user}', [DevConsoleController::class, 'destroyUser'])->name('users.destroy');
        Route::delete('/communities/{community}', [DevConsoleController::class, 'destroyCommunity'])->name('communities.destroy');
        Route::post('/communities/{community}/restore', [DevConsoleController::class, 'restoreCommunity'])->withTrashed()->name('communities.restore');
        Route::delete('/communities/{community}/force', [DevConsoleController::class, 'forceDestroyCommunity'])->withTrashed()->name('communities.force-destroy');
    });
});

// Public pages (keep these after the routes above)
Route::get('/u/{user:username}', [UserProfileController::class, 'show'])->name('users.show');
Route::get('/hover/community/{community}', [HoverCardController::class, 'community'])
    ->middleware('throttle:120,1')
    ->name('hover.community');
Route::get('/hover/user/{user:username}', [HoverCardController::class, 'user'])
    ->middleware('throttle:120,1')
    ->name('hover.user');
Route::get('/t/{community}', [CommunityController::class, 'show'])->withTrashed()->name('communities.show');
Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
Route::get('/posts/{post}/images', [PostController::class, 'images'])->name('posts.images');

require __DIR__.'/auth.php';