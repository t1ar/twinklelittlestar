<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Community;
use App\Models\CommunityRole;
use App\Models\Poll;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'User', ?string $username = null, bool $isDeveloper = false): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'username' => $username ?? strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $name)).'_'.fake()->unique()->numberBetween(100, 9999),
        ]);

        if ($isDeveloper) {
            $user->forceFill(['is_developer' => true])->save();
        }

        return $user;
    }

    private function makeCommunity(User $creator, string $name = 'StarGuild', string $visibility = 'public'): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => $name,
            'description' => 'A community about stars',
            'creator_id' => $creator->id,
            'visibility' => $visibility,
            'require_post_approval' => false,
        ]);
        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_creator_can_soft_delete_and_restore_community_with_exact_name_confirmation(): void
    {
        Storage::fake('public');

        $creator = $this->makeUser('Creator');
        $member = $this->makeUser('Member');
        $community = $this->makeCommunity($creator, 'StarGuild');
        $community->members()->attach($member->id, ['role' => 'user']);

        Storage::disk('public')->put('avatars/comm.webp', 'avatar');
        Storage::disk('public')->put('banners/comm.webp', 'banner');
        $community->forceFill([
            'avatar' => 'avatars/comm.webp',
            'banner' => 'banners/comm.webp',
        ])->save();

        $post = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Galaxy Watchers',
            'body' => 'Look at the night sky',
            'status' => 'approved',
        ]);

        Storage::disk('public')->put('posts/1/photo.webp', 'img');
        Storage::disk('public')->put('posts/1/photo_thumb.webp', 'thumb');
        PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/1/photo.webp',
            'thumb_path' => 'posts/1/photo_thumb.webp',
            'width' => 100,
            'height' => 100,
            'size_bytes' => 10,
            'position' => 0,
        ]);

        $poll = Poll::create([
            'post_id' => $post->id,
            'question' => 'Favorite star?',
            'allow_multiple' => false,
        ]);
        $option = $poll->options()->create(['label' => 'Sirius', 'position' => 0]);

        // Wrong or empty confirmation name fails validation
        $this->actingAs($creator)
            ->delete(route('communities.destroy', $community), ['confirm_name' => 'wrong'])
            ->assertSessionHasErrorsIn('communityDeletion', 'confirm_name');

        $this->assertNull($community->fresh()->deleted_at);

        // Exact name confirmation soft-deletes
        $this->actingAs($creator)
            ->delete(route('communities.destroy', $community), ['confirm_name' => 'StarGuild'])
            ->assertRedirect(route('communities.index'));

        $this->assertSoftDeleted('communities', [
            'id' => $community->id,
            'deleted_by_id' => $creator->id,
        ]);

        // Storage files are preserved during grace period
        Storage::disk('public')->assertExists('avatars/comm.webp');
        Storage::disk('public')->assertExists('banners/comm.webp');
        Storage::disk('public')->assertExists('posts/1/photo.webp');
        Storage::disk('public')->assertExists('posts/1/photo_thumb.webp');

        // Hidden from feeds, search, hover cards, user profile, chat
        $this->get(route('home'))->assertOk()->assertDontSee('Galaxy Watchers');
        $this->actingAs($member)->get(route('home', ['feed' => 'followed']))->assertOk()->assertDontSee('Galaxy Watchers');
        $this->get(route('search.index', ['q' => 'StarGuild']))->assertOk()->assertDontSee('t/StarGuild');
        $this->get(route('search.index', ['q' => 'Galaxy']))->assertOk()->assertDontSee('Galaxy Watchers');
        $this->get(route('users.show', $creator))->assertOk()->assertDontSee('Galaxy Watchers');
        $this->get(route('hover.community', $community))->assertNotFound();

        // Guests & members receive 404 on community, post, comment, vote, poll vote
        $this->get(route('communities.show', $community))->assertNotFound();
        $this->actingAs($member)->get(route('communities.show', $community))->assertNotFound();
        $this->actingAs($member)->get(route('posts.show', $post))->assertNotFound();
        $this->actingAs($member)->post(route('comments.store', $post), ['body' => 'Hi'])->assertNotFound();
        $this->actingAs($member)->post(route('posts.vote', $post), ['value' => 1])->assertNotFound();
        $this->actingAs($member)->post(route('polls.vote', $poll), ['option_ids' => [$option->id]])->assertNotFound();

        // Creator sees Recently Deleted section on /communities and recovery page at /t/{slug}
        $this->actingAs($creator)
            ->get(route('communities.index'))
            ->assertOk()
            ->assertSee('Recently Deleted Communities')
            ->assertSee('t/StarGuild')
            ->assertSee('Restore');

        $this->actingAs($creator)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Scheduled for deletion')
            ->assertSee('Restore Community');

        // Creator restores community
        $this->actingAs($creator)
            ->post(route('communities.restore', $community))
            ->assertRedirect(route('communities.show', $community));

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'deleted_at' => null,
            'deleted_by_id' => null,
        ]);

        // Visible again
        $this->actingAs($member)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Galaxy Watchers');
    }

    public function test_non_creators_cannot_delete_or_restore_community(): void
    {
        $creator = $this->makeUser('Creator');
        $coAdmin = $this->makeUser('CoAdmin');
        $mod = $this->makeUser('Mod');
        $member = $this->makeUser('Member');
        $outsider = $this->makeUser('Outsider');

        $community = $this->makeCommunity($creator, 'ProtectedSpace');
        $community->members()->attach($coAdmin->id, ['role' => 'admin']);
        $community->members()->attach($mod->id, ['role' => 'user']);
        $community->members()->attach($member->id, ['role' => 'user']);

        $role = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Helper',
            'color' => 'gold',
            'delete_posts' => true,
        ]);
        $role->users()->attach($mod->id);

        foreach ([$coAdmin, $mod, $member, $outsider] as $actor) {
            $this->actingAs($actor)
                ->delete(route('communities.destroy', $community), ['confirm_name' => 'ProtectedSpace'])
                ->assertForbidden();
        }

        // Creator soft-deletes
        $this->actingAs($creator)
            ->delete(route('communities.destroy', $community), ['confirm_name' => 'ProtectedSpace'])
            ->assertRedirect(route('communities.index'));

        // Co-admin gets 404 on /t/{slug} and 403 on restore
        $this->actingAs($coAdmin)->get(route('communities.show', $community))->assertNotFound();
        foreach ([$coAdmin, $mod, $member, $outsider] as $actor) {
            $this->actingAs($actor)
                ->post(route('communities.restore', $community))
                ->assertForbidden();
        }
    }

    public function test_community_name_is_reserved_during_grace_period(): void
    {
        $creator = $this->makeUser('Creator');
        $other = $this->makeUser('Other');
        $community = $this->makeCommunity($creator, 'ReservedName');

        $this->actingAs($creator)
            ->delete(route('communities.destroy', $community), ['confirm_name' => 'ReservedName'])
            ->assertRedirect(route('communities.index'));

        $this->actingAs($other)
            ->post(route('communities.store'), [
                'name' => 'reservedname',
                'description' => 'Trying to hijack name',
                'visibility' => 'public',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_staff_notifications_are_sent_on_soft_delete_and_restore(): void
    {
        $creator = $this->makeUser('Creator');
        $coAdmin = $this->makeUser('CoAdmin');
        $mod = $this->makeUser('Mod');
        $member = $this->makeUser('Member');

        $community = $this->makeCommunity($creator, 'NotifyGuild');
        $community->members()->attach($coAdmin->id, ['role' => 'admin']);
        $community->members()->attach($mod->id, ['role' => 'user']);
        $community->members()->attach($member->id, ['role' => 'user']);

        $role = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Moderator',
            'color' => 'emerald',
            'delete_comments' => true,
        ]);
        $role->users()->attach($mod->id);

        $this->actingAs($creator)
            ->delete(route('communities.destroy', $community), ['confirm_name' => 'NotifyGuild'])
            ->assertRedirect(route('communities.index'));

        $this->assertSame(0, $creator->notifications()->count());
        $this->assertSame(0, $member->notifications()->count());
        $this->assertSame(1, $coAdmin->notifications()->count());
        $this->assertSame(1, $mod->notifications()->count());
        $this->assertSame('community_deleted', $coAdmin->notifications()->first()->data['event']);

        $this->actingAs($creator)
            ->post(route('communities.restore', $community))
            ->assertRedirect(route('communities.show', $community));

        $this->assertSame(0, $creator->notifications()->count());
        $this->assertSame(0, $member->notifications()->count());
        $this->assertSame(2, $coAdmin->notifications()->count());
        $this->assertSame(2, $mod->notifications()->count());
        $this->assertSame('community_restored', $coAdmin->notifications()->latest()->first()->data['event']);
    }

    public function test_developer_soft_delete_blocks_creator_self_restore_and_supports_dev_restore_and_force_delete(): void
    {
        Storage::fake('public');

        $creator = $this->makeUser('Creator');
        $dev = $this->makeUser('DevAdmin', 'devadmin', isDeveloper: true);
        $community = $this->makeCommunity($creator, 'StaffTarget');

        Storage::disk('public')->put('posts/99/pic.webp', 'img');
        $post = $community->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Target Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);
        PostImage::create([
            'post_id' => $post->id,
            'path' => 'posts/99/pic.webp',
            'thumb_path' => 'posts/99/pic.webp',
            'width' => 100,
            'height' => 100,
            'size_bytes' => 10,
            'position' => 0,
        ]);

        // Dev soft-deletes
        $this->actingAs($dev)
            ->delete(route('dev.communities.destroy', $community))
            ->assertRedirect(route('dev.index', ['tab' => 'communities', 'filter' => 'trashed']));

        $this->assertSoftDeleted('communities', [
            'id' => $community->id,
            'deleted_by_id' => $dev->id,
        ]);

        // Creator receives notification, sees "Removed by site staff", and cannot self-restore
        $this->assertSame(1, $creator->notifications()->count());
        $this->actingAs($creator)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Removed by site staff')
            ->assertDontSee('Restore Community');

        $this->actingAs($creator)
            ->post(route('communities.restore', $community))
            ->assertForbidden();

        // Dev restores
        $this->actingAs($dev)
            ->post(route('dev.communities.restore', $community))
            ->assertRedirect(route('dev.index', ['tab' => 'communities']));

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'deleted_at' => null,
            'deleted_by_id' => null,
        ]);

        // Dev soft-deletes again, then force-deletes
        $this->actingAs($dev)->delete(route('dev.communities.destroy', $community));
        $this->actingAs($dev)
            ->delete(route('dev.communities.force-destroy', $community))
            ->assertRedirect(route('dev.index', ['tab' => 'communities', 'filter' => 'trashed']));

        $this->assertDatabaseMissing('communities', ['id' => $community->id]);
        Storage::disk('public')->assertMissing('posts/99/pic.webp');
    }

    public function test_images_cleanup_preserves_soft_deleted_community_media_and_purge_command_cleans_expired(): void
    {
        Storage::fake('public');

        $creator = $this->makeUser('Creator');
        $voter = $this->makeUser('Voter');

        $expired = $this->makeCommunity($creator, 'ExpiredSpace');
        $recent = $this->makeCommunity($creator, 'RecentSpace');

        Storage::disk('public')->put('avatars/expired.webp', 'a1');
        Storage::disk('public')->put('banners/expired.webp', 'b1');
        Storage::disk('public')->put('avatars/recent.webp', 'a2');
        $expired->forceFill(['avatar' => 'avatars/expired.webp', 'banner' => 'banners/expired.webp'])->save();
        $recent->forceFill(['avatar' => 'avatars/recent.webp'])->save();

        $expiredPost = $expired->posts()->create([
            'user_id' => $creator->id,
            'title' => 'Old Post',
            'body' => 'Body',
            'status' => 'approved',
        ]);
        $expiredComment = Comment::create([
            'user_id' => $creator->id,
            'post_id' => $expiredPost->id,
            'body' => 'Old Comment',
        ]);
        Vote::create(['user_id' => $voter->id, 'votable_type' => Post::class, 'votable_id' => $expiredPost->id, 'value' => 1]);
        Vote::create(['user_id' => $voter->id, 'votable_type' => Comment::class, 'votable_id' => $expiredComment->id, 'value' => 1]);

        $expired->forceFill(['deleted_by_id' => $creator->id, 'deleted_at' => now()->subDays(31)])->save();
        $recent->forceFill(['deleted_by_id' => $creator->id, 'deleted_at' => now()->subDays(5)])->save();

        // images:cleanup must NOT delete soft-deleted community media
        $this->artisan('images:cleanup')->assertSuccessful();
        Storage::disk('public')->assertExists('avatars/expired.webp');
        Storage::disk('public')->assertExists('banners/expired.webp');
        Storage::disk('public')->assertExists('avatars/recent.webp');

        // --dry-run must not purge anything
        $this->artisan('communities:purge-deleted --dry-run')->assertSuccessful();
        $this->assertSoftDeleted('communities', ['id' => $expired->id]);

        // Actual purge removes expired (>30d) + its media + votes, keeps recent (5d)
        $this->artisan('communities:purge-deleted')->assertSuccessful();
        $this->assertDatabaseMissing('communities', ['id' => $expired->id]);
        $this->assertDatabaseMissing('votes', ['votable_id' => $expiredPost->id, 'votable_type' => Post::class]);
        $this->assertDatabaseMissing('votes', ['votable_id' => $expiredComment->id, 'votable_type' => Comment::class]);
        Storage::disk('public')->assertMissing('avatars/expired.webp');
        Storage::disk('public')->assertMissing('banners/expired.webp');

        $this->assertSoftDeleted('communities', ['id' => $recent->id]);
        Storage::disk('public')->assertExists('avatars/recent.webp');
    }
}
