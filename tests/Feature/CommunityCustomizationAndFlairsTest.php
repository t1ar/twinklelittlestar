<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityFlair;
use App\Models\CommunityLink;
use App\Models\CommunityRole;
use App\Models\CommunityRule;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityCustomizationAndFlairsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'User', ?string $username = null): User
    {
        return User::factory()->create([
            'name' => $name,
            'username' => $username ?? strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $name)).'_'.fake()->unique()->numberBetween(100, 9999),
        ]);
    }

    private function makeCommunity(User $creator, string $name = 'Observatory', string $visibility = 'public'): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString().'-'.fake()->unique()->numberBetween(10, 999),
            'description' => 'A cosmic community',
            'creator_id' => $creator->id,
            'visibility' => $visibility,
            'require_post_approval' => false,
        ]);

        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_only_owner_and_admins_can_manage_rules_links_and_flairs(): void
    {
        $owner = $this->makeUser('Owner', 'owner_perm');
        $admin = $this->makeUser('Admin', 'admin_perm');
        $mod = $this->makeUser('Mod', 'mod_perm');
        $member = $this->makeUser('Member', 'member_perm');

        $community = $this->makeCommunity($owner, 'Permissions Lab');
        $community->members()->attach($admin->id, ['role' => 'admin']);
        $community->members()->attach($mod->id, ['role' => 'user']);
        $community->members()->attach($member->id, ['role' => 'user']);

        $modRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Cleaner',
            'color' => 'sky',
            'delete_posts' => true,
        ]);
        $modRole->users()->attach($mod->id);

        // Regular member and non-admin mod get 403
        foreach ([$member, $mod] as $actor) {
            $this->actingAs($actor)->post(route('communities.rules.store', $community), ['title' => 'No spam'])->assertForbidden();
            $this->actingAs($actor)->post(route('communities.links.store', $community), ['label' => 'Wiki', 'url' => 'https://example.com', 'style' => 'outline'])->assertForbidden();
            $this->actingAs($actor)->post(route('communities.flairs.store', $community), ['name' => 'News', 'color' => 'gold'])->assertForbidden();
        }

        // Admin succeeds
        $this->actingAs($admin)->post(route('communities.rules.store', $community), ['title' => 'Be kind'])->assertRedirect();
        $this->actingAs($admin)->post(route('communities.links.store', $community), ['label' => 'Wiki', 'url' => 'https://example.com', 'style' => 'primary'])->assertRedirect();
        $this->actingAs($admin)->post(route('communities.flairs.store', $community), ['name' => 'News', 'color' => 'sky'])->assertRedirect();

        $this->assertDatabaseHas('community_rules', ['community_id' => $community->id, 'title' => 'Be kind']);
        $this->assertDatabaseHas('community_links', ['community_id' => $community->id, 'label' => 'Wiki']);
        $this->assertDatabaseHas('community_flairs', ['community_id' => $community->id, 'name' => 'News']);
    }

    public function test_rules_crud_reorder_collapsed_rendering_and_private_community_guard(): void
    {
        $owner = $this->makeUser('Owner', 'owner_rules');
        $outsider = $this->makeUser('Outsider', 'outsider_rules');
        $community = $this->makeCommunity($owner, 'Rule Book', 'private');

        // Create 2 rules
        $this->actingAs($owner)->post(route('communities.rules.store', $community), [
            'title' => 'First Rule',
            'description' => 'Detailed explanation for rule one.',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('communities.rules.store', $community), [
            'title' => 'Second Rule',
            'description' => 'Detailed explanation for rule two.',
        ])->assertRedirect();

        $rules = $community->rules()->get();
        $this->assertCount(2, $rules);
        $this->assertSame('First Rule', $rules[0]->title);

        // Move second rule up
        $this->actingAs($owner)->post(route('communities.rules.move', [$community, $rules[1]]), [
            'direction' => 'up',
        ])->assertRedirect();

        $reordered = $community->rules()->get();
        $this->assertSame('Second Rule', $reordered[0]->title);
        $this->assertSame('First Rule', $reordered[1]->title);

        // Update rule
        $this->actingAs($owner)->put(route('communities.rules.update', [$community, $reordered[0]]), [
            'title' => 'Updated Second Rule',
            'description' => 'Updated description.',
        ])->assertRedirect();

        $this->assertDatabaseHas('community_rules', ['id' => $reordered[0]->id, 'title' => 'Updated Second Rule']);

        // Private community hides rules from non-members
        $this->actingAs($outsider)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertDontSee('Updated Second Rule');

        // Owner sees rules with aria-expanded="false" (collapsed by default) on community & create-post pages
        $this->actingAs($owner)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Updated Second Rule')
            ->assertSee('x-data="{ open: false }"', false);

        $this->actingAs($owner)
            ->get(route('posts.create', $community))
            ->assertOk()
            ->assertSee('Updated Second Rule');

        // Delete rule
        $this->actingAs($owner)->delete(route('communities.rules.destroy', [$community, $reordered[0]]))->assertRedirect();
        $this->assertCount(1, $community->rules()->get());
    }

    public function test_hyperlink_buttons_validate_urls_and_render_on_community_and_post_pages(): void
    {
        $owner = $this->makeUser('Owner', 'owner_links');
        $community = $this->makeCommunity($owner, 'Link Hub');

        // Reject javascript: URL
        $this->actingAs($owner)
            ->post(route('communities.links.store', $community), [
                'label' => 'Bad Link',
                'url' => 'javascript:alert(1)',
                'style' => 'outline',
            ])
            ->assertSessionHasErrors('url');

        // Create primary and outline links
        $this->actingAs($owner)->post(route('communities.links.store', $community), [
            'label' => 'Official Docs',
            'url' => 'https://laravel.com/docs',
            'style' => 'primary',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('communities.links.store', $community), [
            'label' => 'Discord Server',
            'url' => 'https://discord.gg/example',
            'style' => 'outline',
        ])->assertRedirect();

        $post = Post::create([
            'user_id' => $owner->id,
            'community_id' => $community->id,
            'title' => 'Hello World',
            'body' => 'Testing right rail links',
            'status' => 'approved',
        ]);

        // Visible on community and post pages with rel="noopener noreferrer"
        $this->actingAs($owner)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Official Docs')
            ->assertSee('https://laravel.com/docs')
            ->assertSee('rel="noopener noreferrer"', false);

        $this->actingAs($owner)
            ->get(route('posts.show', $post))
            ->assertOk()
            ->assertSee('Official Docs')
            ->assertSee('Discord Server');

        // Delete link
        $link = $community->links()->first();
        $this->actingAs($owner)->delete(route('communities.links.destroy', [$community, $link]))->assertRedirect();
        $this->assertCount(1, $community->links()->get());
    }

    public function test_staff_hierarchy_displays_owner_admins_and_moderators_with_mod_permissions_only(): void
    {
        $owner = $this->makeUser('Alice Owner', 'alice_owner');
        $admin = $this->makeUser('Bob Admin', 'bob_admin');
        $mod = $this->makeUser('Charlie Mod', 'charlie_mod');
        $cosmeticMember = $this->makeUser('Daisy VIP', 'daisy_vip');
        $bannedMod = $this->makeUser('Eve Banned', 'eve_banned');

        $community = $this->makeCommunity($owner, 'Staffed Space');
        $community->members()->attach($admin->id, ['role' => 'admin']);
        $community->members()->attach($mod->id, ['role' => 'user']);
        $community->members()->attach($cosmeticMember->id, ['role' => 'user']);
        $community->members()->attach($bannedMod->id, ['role' => 'user']);

        $realModRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Sentinel',
            'color' => 'indigo',
            'delete_comments' => true,
        ]);
        $realModRole->users()->attach($mod->id);
        $realModRole->users()->attach($bannedMod->id);

        $cosmeticRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'OG Member',
            'color' => 'emerald',
        ]);
        $cosmeticRole->users()->attach($cosmeticMember->id);

        CommunityBan::create([
            'community_id' => $community->id,
            'user_id' => $bannedMod->id,
            'banned_by' => $owner->id,
            'reason' => 'Misconduct',
        ]);

        $this->actingAs($owner)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Community Team')
            ->assertSee('Alice Owner')
            ->assertSee('Bob Admin')
            ->assertSee('Charlie Mod')
            ->assertSee('Sentinel')
            ->assertDontSee('Daisy VIP')
            ->assertDontSee('Eve Banned');
    }

    public function test_post_flairs_creation_filtering_mod_only_required_and_post_edit(): void
    {
        $owner = $this->makeUser('Owner', 'owner_flair');
        $member = $this->makeUser('Member', 'member_flair');
        $outsider = $this->makeUser('Outsider', 'outsider_flair');
        $community = $this->makeCommunity($owner, 'Flair Club');
        $community->members()->attach($member->id, ['role' => 'user']);

        $this->actingAs($owner)->post(route('communities.flairs.store', $community), [
            'name' => 'Showcase',
            'color' => 'emerald',
        ])->assertRedirect();

        $this->actingAs($owner)->post(route('communities.flairs.store', $community), [
            'name' => 'Announcement',
            'color' => 'rose',
            'is_mod_only' => '1',
        ])->assertRedirect();

        $showcase = CommunityFlair::where('name', 'Showcase')->firstOrFail();
        $announcement = CommunityFlair::where('name', 'Announcement')->firstOrFail();

        // Enable require_post_flair
        $this->actingAs($owner)->put(route('communities.settings.update', $community), [
            'description' => $community->description,
            'visibility' => 'public',
            'require_post_flair' => '1',
        ])->assertRedirect();

        // Member cannot post without flair when require_post_flair is true
        $this->actingAs($member)->post(route('posts.store', $community), [
            'title' => 'Missing flair',
            'body' => 'Should fail validation',
        ])->assertSessionHasErrors('flair_id');

        // Member cannot pick mod-only flair
        $this->actingAs($member)->post(route('posts.store', $community), [
            'title' => 'Trying mod flair',
            'body' => 'Should fail validation',
            'flair_id' => $announcement->id,
        ])->assertSessionHasErrors('flair_id');

        // Member creates post with Showcase flair
        $this->actingAs($member)->post(route('posts.store', $community), [
            'title' => 'My Showcase Post',
            'body' => 'Look at this nebula!',
            'flair_id' => $showcase->id,
        ])->assertRedirect();

        // Owner creates post with mod-only Announcement flair
        $this->actingAs($owner)->post(route('posts.store', $community), [
            'title' => 'Mod Update',
            'body' => 'Important news',
            'flair_id' => $announcement->id,
        ])->assertRedirect();

        // Filter feed by ?flair=
        $this->actingAs($member)
            ->get(route('communities.show', [$community, 'flair' => $showcase->id]))
            ->assertOk()
            ->assertSee('My Showcase Post')
            ->assertDontSee('Mod Update');

        $memberPost = Post::where('title', 'My Showcase Post')->firstOrFail();

        // Outsider cannot edit flair on memberPost
        $this->actingAs($outsider)
            ->patch(route('posts.flair.update', $memberPost), ['flair_id' => $showcase->id])
            ->assertForbidden();

        // Member cannot switch their post to mod-only flair
        $this->actingAs($member)
            ->patch(route('posts.flair.update', $memberPost), ['flair_id' => $announcement->id])
            ->assertSessionHasErrors('flair_id');

        // Owner/mod CAN switch memberPost to Announcement flair
        $this->actingAs($owner)
            ->patch(route('posts.flair.update', $memberPost), ['flair_id' => $announcement->id])
            ->assertRedirect();

        $this->assertSame($announcement->id, $memberPost->fresh()->flair_id);

        // Deleting a flair nulls posts.flair_id without deleting the post
        $this->actingAs($owner)
            ->delete(route('communities.flairs.destroy', [$community, $announcement]))
            ->assertRedirect();

        $this->assertNull($memberPost->fresh()->flair_id);
        $this->assertDatabaseHas('posts', ['id' => $memberPost->id]);
    }

    public function test_content_moderation_blocks_disallowed_keywords_in_rules_links_and_flairs(): void
    {
        config([
            'moderation.enabled' => true,
            'moderation.driver' => 'local',
            'moderation.blocked_keywords' => ['badword'],
        ]);

        $owner = $this->makeUser('Owner', 'owner_modcheck');
        $community = $this->makeCommunity($owner, 'Clean Space');

        $this->actingAs($owner)->post(route('communities.rules.store', $community), [
            'title' => 'No badword here',
        ])->assertSessionHasErrors('title');

        $this->actingAs($owner)->post(route('communities.links.store', $community), [
            'label' => 'badword link',
            'url' => 'https://example.com',
            'style' => 'outline',
        ])->assertSessionHasErrors('label');

        $this->actingAs($owner)->post(route('communities.flairs.store', $community), [
            'name' => 'badword',
            'color' => 'gold',
        ])->assertSessionHasErrors('name');
    }
}
