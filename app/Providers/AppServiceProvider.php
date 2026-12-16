<?php

namespace App\Providers;

use App\Models\Community;
use App\Services\MessageService;
use App\Services\RecentActivityService;
use App\Support\DevMailbox;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.twinkle');
        Paginator::defaultSimpleView('vendor.pagination.simple-twinkle');

        RateLimiter::for('post-create', function (Request $request) {
            return Limit::perMinute((int) config('images.post_throttle_per_minute', 10))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('media-upload', function (Request $request) {
            return Limit::perMinute((int) config('images.media_upload_throttle_per_minute', 10))
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('message-send', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('message-poll', function (Request $request) {
            return Limit::perMinute(120)
                ->by($request->user()?->id ?: $request->ip());
        });

        View::composer('components.twinkle-shell', function ($view): void {
            $user = auth()->user();
            $recentActivity = app(RecentActivityService::class);

            $sidebarJoinedCommunities = $user !== null
                ? $user->communities()
                    ->orderBy('communities.name')
                    ->get(['communities.id', 'communities.name', 'communities.slug', 'communities.visibility', 'communities.avatar'])
                : collect();

            $sidebarRecentCommunities = $recentActivity->recentCommunities($user, 5);

            $sidebarPopularCommunities = Community::where('visibility', 'public')
                ->withCount(['members', 'posts'])
                ->orderByDesc('posts_count')
                ->orderByDesc('members_count')
                ->take(6)
                ->get();

            if ($user === null) {
                $view->with([
                    'navUnreadCount' => 0,
                    'navUnreadMessagesCount' => 0,
                    'navNotifications' => collect(),
                    'sidebarJoinedCommunities' => $sidebarJoinedCommunities,
                    'sidebarRecentCommunities' => $sidebarRecentCommunities,
                    'sidebarPopularCommunities' => $sidebarPopularCommunities,
                ]);

                return;
            }

            $view->with([
                'navUnreadCount' => $user->unreadNotifications()->count(),
                'navUnreadMessagesCount' => app(MessageService::class)->totalUnreadCountFor($user),
                'navNotifications' => $user->notifications()->latest()->take(8)->get(),
                'sidebarJoinedCommunities' => $sidebarJoinedCommunities,
                'sidebarRecentCommunities' => $sidebarRecentCommunities,
                'sidebarPopularCommunities' => $sidebarPopularCommunities,
            ]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            if (DevMailbox::isMailPreviewEnabled() && app()->bound('session')) {
                session()->flash('dev_reset_url', $url);
            }

            return (new MailMessage)
                ->subject('Reset Your Twinkle Password')
                ->greeting('Reset Your Password')
                ->line('You are receiving this email because we received a password reset request for your Twinkle account.')
                ->action('Reset Password', $url)
                ->line('This password reset link will expire in 60 minutes.')
                ->line('If you did not request a password reset, you can safely ignore this email.');
        });

        Event::listen(MessageSent::class, function (MessageSent $event): void {
            if (! DevMailbox::isMailPreviewEnabled()) {
                return;
            }

            $to = collect($event->message->getTo())
                ->map(fn ($address) => $address->getAddress())
                ->implode(', ');

            $html = $event->message->getHtmlBody();
            $text = $event->message->getTextBody();

            DevMailbox::record([
                'to' => $to,
                'subject' => (string) $event->message->getSubject(),
                'html' => is_string($html) ? $html : null,
                'text' => is_string($text) ? $text : null,
                'reset_url' => DevMailbox::extractResetUrl(
                    is_string($html) ? $html : null,
                    is_string($text) ? $text : null
                ),
            ]);
        });
    }
}
