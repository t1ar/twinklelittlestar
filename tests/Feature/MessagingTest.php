<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityBan;
use App\Models\CommunityRole;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ModerationEvent;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name = 'User', ?string $username = null, bool $allowDms = true): User
    {
        return User::factory()->create([
            'name' => $name,
            'username' => $username ?? strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $name)).'_'.fake()->unique()->numberBetween(100, 9999),
            'allow_dms' => $allowDms,
        ]);
    }

    private function makeCommunity(User $creator, string $name = 'Stargazers', bool $chatEnabled = true): Community
    {
        $community = Community::create([
            'name' => $name,
            'slug' => str($name)->slug()->toString().'-'.fake()->unique()->numberBetween(10, 999),
            'description' => 'A community for stargazing',
            'creator_id' => $creator->id,
            'visibility' => 'public',
            'require_post_approval' => false,
            'chat_enabled' => $chatEnabled,
        ]);

        $community->members()->attach($creator->id, ['role' => 'admin']);

        return $community;
    }

    public function test_guests_cannot_access_messaging_or_block_routes(): void
    {
        $user = $this->makeUser('Alice', 'alice_guest');

        $this->get('/messages')->assertRedirect('/login');
        $this->getJson('/messages/summary')->assertUnauthorized();
        $this->postJson('/messages/direct/alice_guest')->assertUnauthorized();
        $this->postJson('/users/alice_guest/block')->assertUnauthorized();
    }

    public function test_direct_messages_deduplicate_conversation_and_track_unreads_and_delta_polling(): void
    {
        $alice = $this->makeUser('Alice', 'alice_dm');
        $bob = $this->makeUser('Bob', 'bob_dm');

        // Alice starts DM with Bob
        $resA = $this->actingAs($alice)
            ->postJson(route('messages.direct.start', $bob))
            ->assertOk();

        $convId = $resA->json('conversation.id');
        $this->assertNotNull($convId);

        // Bob starts DM with Alice -> reuses same canonical conversation
        $resB = $this->actingAs($bob)
            ->postJson(route('messages.direct.start', $alice))
            ->assertOk();

        $this->assertSame($convId, $resB->json('conversation.id'));
        $this->assertDatabaseCount('conversations', 1);

        // Alice sends 2 messages
        $msg1 = $this->actingAs($alice)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Hello Bob!'])
            ->assertCreated()
            ->json('message');

        $msg2 = $this->actingAs($alice)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'How are you?'])
            ->assertCreated()
            ->json('message');

        // Bob sees unread count = 2 in summary
        $this->actingAs($bob)
            ->getJson(route('messages.summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        // Bob opens conversation -> marks read
        $initial = $this->actingAs($bob)
            ->getJson(route('messages.conversation.messages', $convId))
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('unread_count', 0);

        $serverTime = $initial->json('server_time');

        // Alice sends a 3rd message
        $msg3 = $this->actingAs($alice)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Third message'])
            ->assertCreated()
            ->json('message');

        // Bob delta-polls with after_id = msg2.id
        $this->actingAs($bob)
            ->getJson(route('messages.conversation.messages', $convId).'?after_id='.$msg2['id'].'&since='.urlencode($serverTime))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $msg3['id'])
            ->assertJsonPath('messages.0.body', 'Third message');
    }

    public function test_allow_dms_preference_enforces_dm_privacy(): void
    {
        $alice = $this->makeUser('Alice', 'alice_priv');
        $bob = $this->makeUser('Bob', 'bob_priv');

        // Bob disables DMs via preferences endpoint
        $this->actingAs($bob)
            ->patchJson(route('preferences.ui.update'), ['allow_dms' => false])
            ->assertOk()
            ->assertJsonPath('allow_dms', false);

        $this->assertFalse((bool) $bob->fresh()->allow_dms);

        // Alice cannot start a new DM with Bob
        $this->actingAs($alice)
            ->postJson(route('messages.direct.start', $bob))
            ->assertForbidden();

        // Bob re-enables DMs
        $this->actingAs($bob)
            ->patchJson(route('preferences.ui.update'), ['allow_dms' => true])
            ->assertOk()
            ->assertJsonPath('allow_dms', true);

        $this->actingAs($alice)
            ->postJson(route('messages.direct.start', $bob))
            ->assertOk();
    }

    public function test_user_blocking_blocks_dms_in_both_directions_and_unblocking_restores(): void
    {
        $alice = $this->makeUser('Alice', 'alice_blk');
        $bob = $this->makeUser('Bob', 'bob_blk');

        // Start a DM first
        $convId = $this->actingAs($alice)
            ->postJson(route('messages.direct.start', $bob))
            ->assertOk()
            ->json('conversation.id');

        // Alice blocks Bob
        $this->actingAs($alice)
            ->postJson(route('users.block', $bob))
            ->assertOk()
            ->assertJsonPath('blocked', true);

        $this->assertTrue(UserBlock::hasBlocked($alice->id, $bob->id));

        // Neither Alice nor Bob can send messages in the conversation
        $this->actingAs($alice)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Blocked attempt'])
            ->assertForbidden();

        $this->actingAs($bob)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Blocked reply'])
            ->assertForbidden();

        // Settings page lists blocked user
        $this->actingAs($alice)
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('u/bob_blk');

        // Alice unblocks Bob
        $this->actingAs($alice)
            ->deleteJson(route('users.unblock', $bob))
            ->assertOk()
            ->assertJsonPath('blocked', false);

        // Sending works again
        $this->actingAs($alice)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Back online!'])
            ->assertCreated();
    }

    public function test_community_group_chat_membership_ban_and_toggle_rules(): void
    {
        $creator = $this->makeUser('Creator', 'creator_chat');
        $member = $this->makeUser('Member', 'member_chat');
        $outsider = $this->makeUser('Outsider', 'outsider_chat');
        $community = $this->makeCommunity($creator, 'Nebula Club');

        // Pre-join message from creator
        $convId = $this->actingAs($creator)
            ->postJson(route('messages.community.open', $community))
            ->assertOk()
            ->json('conversation.id');

        $this->actingAs($creator)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Welcome before join'])
            ->assertCreated();

        // Outsider cannot open or send
        $this->actingAs($outsider)
            ->postJson(route('messages.community.open', $community))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->getJson(route('messages.conversation.messages', $convId))
            ->assertForbidden();

        // Outsider sees join prompt on community page
        $this->actingAs($outsider)
            ->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Join community to chat');

        // Member joins -> pre-join message is NOT counted as unread
        $community->members()->attach($member->id, ['role' => 'user', 'created_at' => now()->addSecond(), 'updated_at' => now()->addSecond()]);

        $this->actingAs($member)
            ->getJson(route('messages.summary'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // Member can open and send
        $this->actingAs($member)
            ->postJson(route('messages.community.open', $community))
            ->assertOk();

        $this->actingAs($member)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Glad to be here!'])
            ->assertCreated();

        // Creator toggles chat_enabled off in community settings
        $this->actingAs($creator)
            ->put(route('communities.settings.update', $community), [
                'description' => $community->description,
                'visibility' => 'public',
                'chat_enabled' => '0',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $community->fresh()->chat_enabled);

        $this->actingAs($member)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Should be blocked'])
            ->assertForbidden();

        // Re-enable chat, then ban member -> banned member cannot access
        $community->forceFill(['chat_enabled' => true])->save();
        CommunityBan::create([
            'community_id' => $community->id,
            'user_id' => $member->id,
            'banned_by' => $creator->id,
            'reason' => 'Spam',
        ]);

        $this->actingAs($member)
            ->getJson(route('messages.conversation.messages', $convId))
            ->assertForbidden();
    }

    public function test_message_soft_delete_and_moderator_delete_permissions(): void
    {
        $creator = $this->makeUser('Creator', 'creator_del');
        $modWithPerm = $this->makeUser('Mod', 'mod_del');
        $modWithoutPerm = $this->makeUser('Helper', 'helper_del');
        $member = $this->makeUser('Member', 'member_del');

        $community = $this->makeCommunity($creator, 'Moderation Lab');
        $community->members()->attach($modWithPerm->id, ['role' => 'user']);
        $community->members()->attach($modWithoutPerm->id, ['role' => 'user']);
        $community->members()->attach($member->id, ['role' => 'user']);

        $deleteRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Chat Mod',
            'color' => 'sky',
            'delete_comments' => true,
        ]);
        $deleteRole->users()->attach($modWithPerm->id);

        $noDeleteRole = CommunityRole::create([
            'community_id' => $community->id,
            'name' => 'Greeter',
            'color' => 'emerald',
            'delete_comments' => false,
        ]);
        $noDeleteRole->users()->attach($modWithoutPerm->id);

        $convId = $this->actingAs($member)
            ->postJson(route('messages.community.open', $community))
            ->assertOk()
            ->json('conversation.id');

        $ownMsg = $this->actingAs($member)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'My own message'])
            ->assertCreated()
            ->json('message');

        $otherMsg = $this->actingAs($member)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Another message'])
            ->assertCreated()
            ->json('message');

        $creatorMsg = $this->actingAs($creator)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'Creator message'])
            ->assertCreated()
            ->json('message');

        // Member soft-deletes own message
        $this->actingAs($member)
            ->deleteJson(route('messages.destroy', $ownMsg['id']))
            ->assertOk()
            ->assertJsonPath('message.is_deleted', true)
            ->assertJsonPath('message.deleted_by_mod', false)
            ->assertJsonPath('message.placeholder', 'Message deleted')
            ->assertJsonPath('message.body', '');

        // Member cannot delete creator's message
        $this->actingAs($member)
            ->deleteJson(route('messages.destroy', $creatorMsg['id']))
            ->assertForbidden();

        // Role without delete_comments cannot delete member's message
        $this->actingAs($modWithoutPerm)
            ->deleteJson(route('messages.destroy', $otherMsg['id']))
            ->assertForbidden();

        // Role with delete_comments CAN soft-delete member's message as moderator
        $this->actingAs($modWithPerm)
            ->deleteJson(route('messages.destroy', $otherMsg['id']))
            ->assertOk()
            ->assertJsonPath('message.is_deleted', true)
            ->assertJsonPath('message.deleted_by_mod', true)
            ->assertJsonPath('message.placeholder', 'Removed by moderator');

        $this->assertSame('', Message::find($otherMsg['id'])->body);

        // Delta polling returns deleted_updates for soft-deleted messages
        $this->actingAs($creator)
            ->getJson(route('messages.conversation.messages', $convId).'?after_id='.$creatorMsg['id'].'&since='.urlencode(now()->subMinute()->toIso8601String()))
            ->assertOk()
            ->assertJsonCount(2, 'deleted_updates');
    }

    public function test_content_moderation_blocks_disallowed_keywords_in_messages(): void
    {
        config([
            'moderation.enabled' => true,
            'moderation.driver' => 'local',
            'moderation.blocked_keywords' => ['forbiddenword'],
        ]);

        $alice = $this->makeUser('Alice', 'alice_mod');
        $bob = $this->makeUser('Bob', 'bob_mod');

        $convId = $this->actingAs($alice)
            ->postJson(route('messages.direct.start', $bob))
            ->assertOk()
            ->json('conversation.id');

        $this->actingAs($alice)
            ->postJson(route('messages.conversation.store', $convId), ['body' => 'This contains forbiddenword inside'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('body');

        $this->assertDatabaseHas('moderation_events', [
            'user_id' => $alice->id,
            'content_type' => 'message',
            'decision' => 'blocked',
        ]);
    }

    public function test_user_search_is_case_insensitive_and_excludes_self_and_blocked(): void
    {
        $alice = $this->makeUser('Alice Star', 'alice_search');
        $bob = $this->makeUser('Bob Nebula', 'bob_search');
        $charlie = $this->makeUser('Charlie Comet', 'charlie_search');

        UserBlock::create([
            'blocker_id' => $alice->id,
            'blocked_id' => $charlie->id,
        ]);

        $res = $this->actingAs($alice)
            ->getJson(route('messages.users.search', ['q' => 'BOB']))
            ->assertOk();

        $usernames = collect($res->json('users'))->pluck('username')->all();
        $this->assertContains('bob_search', $usernames);
        $this->assertNotContains('alice_search', $usernames);
        $this->assertNotContains('charlie_search', $usernames);

        // Blocked user Charlie is excluded
        $resBlocked = $this->actingAs($alice)
            ->getJson(route('messages.users.search', ['q' => 'charlie']))
            ->assertOk();

        $this->assertSame([], $resBlocked->json('users'));
    }

    public function test_mobile_bottom_nav_is_removed_and_bottom_right_chat_launcher_renders_outside_messages_page(): void
    {
        $user = $this->makeUser('Alice', 'alice_shell');

        // Guest: no mobile bottom nav, no chat launcher
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('aria-label="Mobile navigation"', false)
            ->assertDontSee('aria-label="Open messages"', false);

        // Authenticated outside /messages: no mobile bottom nav, bottom-right launcher present
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('aria-label="Mobile navigation"', false)
            ->assertSee('aria-label="Open messages"', false);

        // Authenticated on /messages: no mobile bottom nav, no duplicate floating launcher
        $this->actingAs($user)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertDontSee('aria-label="Mobile navigation"', false)
            ->assertDontSee('aria-label="Open messages"', false);
    }
}
