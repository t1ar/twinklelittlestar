<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\DeveloperAuditLog;
use App\Models\ModerationEvent;
use App\Models\User;
use App\Services\ContentModerationService;
use App\Services\DeveloperAuditService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DevConsoleController extends Controller
{
    public function index(Request $request, ContentModerationService $moderation): View
    {
        $allowedTabs = ['users', 'communities', 'audit', 'safety'];
        $requestedTab = (string) $request->query('tab', 'users');
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'users';

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        $moderationDriver = $moderation->activeDriver();

        $stats = [
            'users' => User::count(),
            'communities' => Community::count(),
            'trashed_communities' => Community::onlyTrashed()->count(),
            'active_bans' => User::whereNotNull('site_banned_at')
                ->where(function ($q) {
                    $q->whereNull('site_ban_expires_at')
                        ->orWhere('site_ban_expires_at', '>', now());
                })
                ->count(),
            'developers' => User::where('is_developer', true)->count(),
            'safety_blocks' => ModerationEvent::where('decision', 'blocked')->count(),
        ];

        $users = null;
        $communities = null;
        $auditLogs = null;
        $safetyEvents = null;

        if ($activeTab === 'users') {
            $usersQuery = User::query()
                ->with('siteBannedBy')
                ->withCount(['posts', 'comments'])
                ->latest();

            if ($search !== '') {
                $pattern = '%'.$search.'%';
                $usersQuery->where(function ($q) use ($pattern) {
                    $q->where('name', 'ILIKE', $pattern)
                        ->orWhere('username', 'ILIKE', $pattern)
                        ->orWhere('email', 'ILIKE', $pattern);
                });
            }

            if ($filter === 'banned') {
                $usersQuery->whereNotNull('site_banned_at')
                    ->where(function ($q) {
                        $q->whereNull('site_ban_expires_at')
                            ->orWhere('site_ban_expires_at', '>', now());
                    });
            } elseif ($filter === 'developers') {
                $usersQuery->where('is_developer', true);
            }

            $users = $usersQuery->paginate(20)->withQueryString();
        } elseif ($activeTab === 'communities') {
            $communitiesQuery = ($filter === 'trashed'
                ? Community::onlyTrashed()->with(['creator', 'deletedBy'])->latest('deleted_at')
                : Community::query()->with('creator')->latest()
            )->withCount(['members', 'posts']);

            if ($search !== '') {
                $pattern = '%'.$search.'%';
                $communitiesQuery->where(function ($q) use ($pattern) {
                    $q->where('name', 'ILIKE', $pattern)
                        ->orWhere('slug', 'ILIKE', $pattern)
                        ->orWhere('description', 'ILIKE', $pattern);
                });
            }

            if (in_array($filter, ['public', 'private'], true)) {
                $communitiesQuery->where('visibility', $filter);
            }

            $communities = $communitiesQuery->paginate(20)->withQueryString();
        } elseif ($activeTab === 'audit') {
            $auditQuery = DeveloperAuditLog::query()
                ->with(['actor', 'community'])
                ->latest();

            if ($search !== '') {
                $pattern = '%'.$search.'%';
                $auditQuery->where(function ($q) use ($pattern) {
                    $q->where('action', 'ILIKE', $pattern)
                        ->orWhere('target_label', 'ILIKE', $pattern);
                });
            }

            $auditLogs = $auditQuery->paginate(25)->withQueryString();
        } else {
            $safetyQuery = ModerationEvent::query()
                ->with(['user', 'community'])
                ->latest();

            if ($search !== '') {
                $pattern = '%'.$search.'%';
                $safetyQuery->where(function ($q) use ($pattern) {
                    $q->where('content_type', 'ILIKE', $pattern)
                        ->orWhere('decision', 'ILIKE', $pattern)
                        ->orWhere('excerpt', 'ILIKE', $pattern)
                        ->orWhereRaw('CAST(categories AS TEXT) ILIKE ?', [$pattern]);
                });
            }

            $safetyEvents = $safetyQuery->paginate(25)->withQueryString();
        }

        return view('dev.index', compact(
            'activeTab',
            'search',
            'filter',
            'stats',
            'moderationDriver',
            'users',
            'communities',
            'auditLogs',
            'safetyEvents',
        ));
    }

    public function banUser(Request $request, User $user, DeveloperAuditService $audit): RedirectResponse
    {
        $actor = $request->user();

        if ($user->id === $actor->id || $user->isDeveloper()) {
            abort(403, 'Developer accounts cannot be site-banned via the web console.');
        }

        $data = $request->validate([
            'duration' => ['required', 'in:1d,7d,30d,permanent,custom'],
            'expires_at' => ['nullable', 'date', 'after:now', 'required_if:duration,custom'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $expiresAt = match ($data['duration']) {
            '1d' => now()->addDay(),
            '7d' => now()->addDays(7),
            '30d' => now()->addDays(30),
            'custom' => Carbon::parse($data['expires_at']),
            default => null,
        };

        $user->forceFill([
            'site_banned_at' => now(),
            'site_ban_expires_at' => $expiresAt,
            'site_ban_reason' => $data['reason'] ?? null,
            'site_banned_by' => $actor->id,
        ])->save();

        $audit->log(
            $actor,
            'user.site_banned',
            'user',
            $user->id,
            "{$user->name} (u/{$user->username})",
            null,
            [
                'duration' => $data['duration'],
                'expires_at' => $expiresAt?->toIso8601String(),
                'reason' => $data['reason'] ?? null,
            ]
        );

        return redirect()
            ->route('dev.index', ['tab' => 'users'])
            ->with('status', "{$user->name} (u/{$user->username}) has been site-banned.");
    }

    public function unbanUser(Request $request, User $user, DeveloperAuditService $audit): RedirectResponse
    {
        $actor = $request->user();

        $user->forceFill([
            'site_banned_at' => null,
            'site_ban_expires_at' => null,
            'site_ban_reason' => null,
            'site_banned_by' => null,
        ])->save();

        $audit->log(
            $actor,
            'user.site_unbanned',
            'user',
            $user->id,
            "{$user->name} (u/{$user->username})"
        );

        return redirect()
            ->route('dev.index', ['tab' => 'users'])
            ->with('status', "{$user->name} (u/{$user->username}) has been unbanned.");
    }

    public function destroyUser(Request $request, User $user, DeveloperAuditService $audit): RedirectResponse
    {
        $actor = $request->user();

        if ($user->id === $actor->id || $user->isDeveloper()) {
            abort(403, 'Developer accounts cannot be deleted via the web console.');
        }

        $userId = $user->id;
        $label = "{$user->name} (u/{$user->username})";
        $email = $user->email;

        $user->delete();

        $audit->log(
            $actor,
            'user.deleted',
            'user',
            $userId,
            $label,
            null,
            ['email' => $email]
        );

        return redirect()
            ->route('dev.index', ['tab' => 'users'])
            ->with('status', "Deleted user {$label}.");
    }

    public function destroyCommunity(Request $request, Community $community, DeveloperAuditService $audit, NotificationService $notifications): RedirectResponse
    {
        $actor = $request->user();

        $communityId = $community->id;
        $label = "t/{$community->name}";
        $details = [
            'slug' => $community->slug,
            'creator_id' => $community->creator_id,
            'visibility' => $community->visibility,
        ];

        $community->forceFill(['deleted_by_id' => $actor->id])->save();
        $community->delete();

        $notifications->communityScheduledForDeletion($community, $actor, byStaff: true);

        $audit->log(
            $actor,
            'community.soft_deleted',
            'community',
            $communityId,
            $label,
            $community,
            $details
        );

        return redirect()
            ->route('dev.index', ['tab' => 'communities', 'filter' => 'trashed'])
            ->with('status', "Moved community {$label} to Trash (will be permanently purged after ".Community::SOFT_DELETE_GRACE_DAYS.' days).');
    }

    public function restoreCommunity(Request $request, Community $community, DeveloperAuditService $audit, NotificationService $notifications): RedirectResponse
    {
        abort_unless($community->trashed(), 404);

        $actor = $request->user();

        $community->forceFill(['deleted_by_id' => null])->save();
        $community->restore();

        $notifications->communityRestored($community, $actor, byStaff: true);

        $audit->log(
            $actor,
            'community.restored',
            'community',
            $community->id,
            "t/{$community->name}",
            $community,
            [
                'slug' => $community->slug,
                'creator_id' => $community->creator_id,
            ]
        );

        return redirect()
            ->route('dev.index', ['tab' => 'communities'])
            ->with('status', "Restored community t/{$community->name}.");
    }

    public function forceDestroyCommunity(Request $request, Community $community, DeveloperAuditService $audit): RedirectResponse
    {
        abort_unless($community->trashed(), 404);

        $actor = $request->user();

        $communityId = $community->id;
        $label = "t/{$community->name}";
        $details = [
            'slug' => $community->slug,
            'creator_id' => $community->creator_id,
            'visibility' => $community->visibility,
        ];

        $community->forceDelete();

        $audit->log(
            $actor,
            'community.force_deleted',
            'community',
            $communityId,
            $label,
            null,
            $details
        );

        return redirect()
            ->route('dev.index', ['tab' => 'communities', 'filter' => 'trashed'])
            ->with('status', "Permanently deleted community {$label}.");
    }
}
