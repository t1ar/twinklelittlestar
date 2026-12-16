<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use App\Support\FeedPerPagePreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedPaginationAndPerPageTest extends TestCase
{
    use RefreshDatabase;

    private function seedPosts(int $count): array
    {
        $user = User::factory()->create();
        $community = Community::create([
            'name' => 'Pagination Test',
            'slug' => 'pagination-test',
            'creator_id' => $user->id,
            'visibility' => 'public',
        ]);

        $posts = [];
        for ($i = 1; $i <= $count; $i++) {
            $posts[] = Post::create([
                'user_id' => $user->id,
                'community_id' => $community->id,
                'title' => sprintf('Feed Item %02d', $i),
                'body' => 'Body '.$i,
                'status' => 'approved',
            ]);
        }

        return [$user, $community, $posts];
    }

    public function test_home_feed_uses_styled_twinkle_pagination_view(): void
    {
        $this->seedPosts(19);

        $response = $this->get(route('home', ['page' => 2]));

        $response->assertOk()
            ->assertSee('aria-label="Pagination Navigation"', false)
            ->assertSee('panel-elevated rounded-xl border border-hairline/20', false)
            ->assertSee('bg-accent text-accent-ink font-mono text-xs font-bold', false)
            ->assertDontSee('bg-white border border-gray-300', false);
    }

    public function test_toolbar_renders_per_page_options_even_when_all_posts_fit_on_one_page(): void
    {
        [$user, $community] = $this->seedPosts(3);

        foreach ([
            route('home'),
            route('communities.show', $community),
            route('users.show', $user),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('aria-label="Posts per page"', false)
                ->assertSee('per_page=10', false)
                ->assertSee('per_page=15', false)
                ->assertSee('per_page=25', false)
                ->assertSee('per_page=50', false);
        }
    }

    public function test_selecting_per_page_paginates_and_persists_across_feeds(): void
    {
        [$user, $community] = $this->seedPosts(16);

        // Default is 15 per page
        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 15 && $posts->count() === 15);

        // Switching to 10 on home updates paginator, sets cookie, and persists in session
        $response = $this->get(route('home', ['per_page' => 10]));
        $response->assertOk()
            ->assertCookie(FeedPerPagePreference::COOKIE_KEY, '10')
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 10 && $posts->count() === 10);

        // Page 2 has the remaining 6 posts
        $this->get(route('home', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 10 && $posts->count() === 6);

        // Community and User Profile feeds remember 10 without ?per_page=10
        $this->get(route('communities.show', $community))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 10 && $posts->count() === 10);

        $this->get(route('users.show', $user))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 10 && $posts->count() === 10);
    }

    public function test_invalid_per_page_query_falls_back_safely(): void
    {
        $this->seedPosts(16);

        $this->get(route('home', ['per_page' => 999]))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 15);

        $this->get(route('home', ['per_page' => 'abc']))
            ->assertOk()
            ->assertViewHas('posts', fn ($posts) => $posts->perPage() === 15);
    }
}
