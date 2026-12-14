<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\User;
use App\Services\CommunityPresenceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HoverCardController extends Controller
{
    public function community(Request $request, Community $community, CommunityPresenceService $presence): JsonResponse
    {
        $viewer = $request->user();
        $community->loadCount('members');

        $isMember = $community->isMember($viewer);
        $isCreator = $community->isCreator($viewer);
        $isBanned = $community->isBanned($viewer);
        $isPending = false;

        if ($viewer !== null && ! $isMember && $community->isPrivate()) {
            $isPending = $community->joinRequests()
                ->where('user_id', $viewer->id)
                ->where('status', 'pending')
                ->exists();
        }

        return response()->json([
            'type' => 'community',
            'name' => $community->name,
            'slug' => $community->slug,
            'url' => route('communities.show', $community),
            'avatar_url' => $community->avatar_url,
            'initials' => strtoupper(substr(trim($community->name), 0, 1) ?: 'T'),
            'banner_url' => $community->banner_url,
            'description' => $community->description ?: 'A space for members of t/'.$community->name.' to share posts and discussions.',
            'visibility' => $community->visibility,
            'members_count' => (int) ($community->members_count ?? 0),
            'online_count' => $presence->onlineCount($community),
            'is_authenticated' => $viewer !== null,
            'is_member' => $isMember,
            'is_creator' => $isCreator,
            'is_banned' => $isBanned,
            'is_pending' => $isPending,
            'join_url' => route('communities.join', $community),
            'leave_url' => route('communities.leave', $community),
            'login_url' => route('login'),
        ]);
    }

    public function user(Request $request, User $user): JsonResponse
    {
        $viewer = $request->user();
        $postsQuery = $user->posts()->approved();

        if ($viewer === null) {
            $postsQuery->whereHas('community', fn (Builder $q) => $q->where('visibility', 'public'));
        } elseif ($viewer->isDeveloper()) {
            $postsQuery->whereHas('community');
        } else {
            $joinedIds = $viewer->communities()->pluck('communities.id');
            $createdIds = Community::where('creator_id', $viewer->id)->pluck('id');
            $accessiblePrivateIds = $joinedIds->merge($createdIds)->unique()->values();
            $bannedIds = $viewer->communityBans()->active()->pluck('community_id');

            $postsQuery->whereHas('community', function (Builder $q) use ($accessiblePrivateIds, $bannedIds): void {
                $q->where(function (Builder $inner) use ($accessiblePrivateIds, $bannedIds): void {
                    $inner->where('visibility', 'public');

                    if ($accessiblePrivateIds->isNotEmpty()) {
                        $inner->orWhere(function (Builder $priv) use ($accessiblePrivateIds, $bannedIds): void {
                            $priv->where('visibility', 'private')
                                ->whereIn('communities.id', $accessiblePrivateIds);

                            if ($bannedIds->isNotEmpty()) {
                                $priv->whereNotIn('communities.id', $bannedIds);
                            }
                        });
                    }
                });
            });
        }

        return response()->json([
            'type' => 'user',
            'name' => $user->name,
            'username' => $user->username,
            'url' => route('users.show', $user),
            'avatar_url' => $user->avatar_url,
            'initials' => $user->initials,
            'banner_url' => $user->banner_url,
            'bio' => $user->bio,
            'joined_date' => $user->created_at?->format('M j, Y'),
            'joined_at_iso' => $user->created_at?->toIso8601String(),
            'joined_human' => $user->created_at?->diffForHumans(),
            'posts_count' => $postsQuery->count(),
            'karma' => $user->totalKarma(),
            'is_developer' => $user->isDeveloper(),
        ]);
    }
}
