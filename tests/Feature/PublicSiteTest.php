<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_with_hero_latest_published_posts_and_featured_categories(): void
    {
        $author = User::factory()->create(['name' => 'Ada Reader']);
        $category = Category::factory()->create(['name' => 'Homepage Topic']);
        $published = Post::factory()->published()->for($author)->for($category)->create([
            'title' => 'Visible Homepage Story',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Stories, ideas and')
            ->assertSee('Latest Articles')
            ->assertSee('Explore Topics')
            ->assertSee('Visible Homepage Story')
            ->assertSee('Homepage Topic')
            ->assertSee('Ada Reader')
            ->assertSee($published->published_at->format('M j, Y'))
            ->assertSee('1 article');
    }

    public function test_homepage_never_shows_drafts_or_future_scheduled_posts(): void
    {
        $published = Post::factory()->published()->create(['title' => 'Public Homepage Article']);
        Post::factory()->draft()->create(['title' => 'Secret Draft Article']);
        Post::factory()->published()->create([
            'title' => 'Scheduled Future Article',
            'published_at' => now()->addDay(),
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Secret Draft Article')
            ->assertDontSee('Scheduled Future Article');
    }

    public function test_homepage_paginates_published_posts_six_per_page_without_exposing_drafts_or_future_posts(): void
    {
        $author = User::factory()->create();
        $category = Category::factory()->create();

        foreach (range(1, 8) as $number) {
            Post::factory()->published()->for($author)->for($category)->create([
                'title' => "Homepage Paginated Post {$number}",
                'published_at' => now()->subDays($number),
            ]);
        }

        Post::factory()->draft()->for($author)->for($category)->create([
            'title' => 'Homepage Pagination Draft',
        ]);
        Post::factory()->published()->for($author)->for($category)->create([
            'title' => 'Homepage Pagination Future Post',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'Homepage Paginated Post 1',
                'Homepage Paginated Post 2',
                'Homepage Paginated Post 3',
                'Homepage Paginated Post 4',
                'Homepage Paginated Post 5',
                'Homepage Paginated Post 6',
            ])
            ->assertDontSee('Homepage Paginated Post 7')
            ->assertDontSee('Homepage Paginated Post 8')
            ->assertDontSee('Homepage Pagination Draft')
            ->assertDontSee('Homepage Pagination Future Post')
            ->assertSee('page=2', false);

        $this->get('/?page=2')
            ->assertOk()
            ->assertSeeInOrder([
                'Homepage Paginated Post 7',
                'Homepage Paginated Post 8',
            ])
            ->assertDontSee('Homepage Paginated Post 1')
            ->assertDontSee('Homepage Paginated Post 6')
            ->assertDontSee('Homepage Pagination Draft')
            ->assertDontSee('Homepage Pagination Future Post')
            ->assertSee('page=1', false);
    }

    public function test_homepage_shows_an_empty_state_when_no_published_posts_exist(): void
    {
        Post::factory()->draft()->create(['title' => 'Homepage Only Draft Post']);

        $this->get('/')
            ->assertOk()
            ->assertSee('No articles have been published yet')
            ->assertDontSee('Homepage Only Draft Post')
            ->assertDontSee('page=2', false);
    }

    public function test_posts_index_lists_only_published_posts(): void
    {
        Post::factory()->published()->create(['title' => 'Published Listing Article']);
        Post::factory()->draft()->create(['title' => 'Hidden Draft Listing Article']);
        Post::factory()->published()->create([
            'title' => 'Future Listing Article',
            'published_at' => now()->addDay(),
        ]);

        $response = $this->get(route('posts.index'));

        $response->assertOk()
            ->assertSee('Published Listing Article')
            ->assertDontSee('Hidden Draft Listing Article')
            ->assertDontSee('Future Listing Article');
    }

    public function test_posts_can_be_searched_by_title_and_body_without_exposing_drafts(): void
    {
        Post::factory()->published()->create([
            'title' => 'Laravel Testing Guide',
            'body' => 'A general article about writing maintainable software for university projects.',
        ]);
        Post::factory()->published()->create([
            'title' => 'Campus Life Tips',
            'body' => 'This article mentions an astronomy night organised by the science club.',
        ]);
        Post::factory()->draft()->create([
            'title' => 'Laravel Secret Draft',
            'body' => 'An unpublished draft about astronomy and Laravel.',
        ]);

        $this->get(route('posts.index', ['search' => 'Laravel']))
            ->assertOk()
            ->assertSee('Laravel Testing Guide')
            ->assertDontSee('Campus Life Tips')
            ->assertDontSee('Laravel Secret Draft');

        $this->get(route('posts.index', ['search' => 'astronomy']))
            ->assertOk()
            ->assertSee('Campus Life Tips')
            ->assertDontSee('Laravel Testing Guide')
            ->assertDontSee('Laravel Secret Draft');

        $this->get(route('posts.index', ['search' => 'no-such-keyword-anywhere']))
            ->assertOk()
            ->assertSee('No articles match your filters')
            ->assertDontSee('Laravel Testing Guide')
            ->assertDontSee('Campus Life Tips');
    }

    public function test_posts_can_be_filtered_by_category_and_drafts_are_excluded(): void
    {
        $technology = Category::factory()->create(['name' => 'Technology Filter']);
        $education = Category::factory()->create(['name' => 'Education Filter']);

        Post::factory()->published()->for($technology)->create(['title' => 'Technology Published Post']);
        Post::factory()->draft()->for($technology)->create(['title' => 'Technology Draft Post']);
        Post::factory()->published()->for($education)->create(['title' => 'Education Published Post']);

        $response = $this->get(route('posts.index', ['category' => $technology->slug]));

        $response->assertOk()
            ->assertSee('Technology Published Post')
            ->assertDontSee('Technology Draft Post')
            ->assertDontSee('Education Published Post')
            ->assertSee('Category: Technology Filter');
    }

    public function test_search_and_category_filters_combine_and_survive_pagination(): void
    {
        $category = Category::factory()->create(['name' => 'Filtered Category', 'slug' => 'filtered-category']);
        $otherCategory = Category::factory()->create(['name' => 'Other Category', 'slug' => 'other-category']);
        $author = User::factory()->create();

        foreach (range(1, 7) as $number) {
            Post::factory()->published()->for($author)->for($category)->create([
                'title' => "Filtered Post {$number}",
                'body' => "Body text for filtered article number {$number}.",
                'published_at' => now()->subDays($number),
            ]);
        }

        // Published but outside the selected category.
        Post::factory()->published()->for($otherCategory)->create([
            'title' => 'Filtered Other Category Post',
            'published_at' => now(),
        ]);

        // Inside the selected category but does not match the search term.
        Post::factory()->published()->for($category)->create([
            'title' => 'Unrelated Topic Post',
            'published_at' => now(),
        ]);

        $firstPage = $this->get(route('posts.index', [
            'search' => 'Filtered',
            'category' => 'filtered-category',
        ]));

        $firstPage->assertOk()
            ->assertSee('Filtered Post 1')
            ->assertSee('Filtered Post 6')
            ->assertDontSee('Filtered Post 7')
            ->assertDontSee('Filtered Other Category Post')
            ->assertDontSee('Unrelated Topic Post')
            ->assertSee('search=Filtered', false)
            ->assertSee('category=filtered-category', false)
            ->assertSee('page=2', false);

        $secondPage = $this->get(route('posts.index', [
            'search' => 'Filtered',
            'category' => 'filtered-category',
            'page' => 2,
        ]));

        $secondPage->assertOk()
            ->assertSee('Filtered Post 7')
            ->assertDontSee('Filtered Post 1')
            ->assertDontSee('Filtered Other Category Post')
            ->assertDontSee('Unrelated Topic Post');
    }

    public function test_single_published_post_shows_full_content_author_category_and_comments(): void
    {
        $author = User::factory()->create(['name' => 'Grace Author']);
        $commenter = User::factory()->create(['name' => 'Daniel Commenter']);
        $category = Category::factory()->create(['name' => 'Article Category']);
        $post = Post::factory()->published()->for($author)->for($category)->create([
            'title' => 'A Complete Published Article',
            'body' => "First paragraph of the full article body.\n\nSecond paragraph with more detail for readers.",
            'published_at' => now()->subDays(2),
        ]);

        Comment::factory()->for($post)->for($commenter)->create([
            'body' => 'This comment adds real value to the discussion.',
        ]);

        $response = $this->get(route('posts.show', $post->slug));

        $response->assertOk()
            ->assertSee('A Complete Published Article')
            ->assertSee('First paragraph of the full article body.')
            ->assertSee('Second paragraph with more detail for readers.')
            ->assertSee('Grace Author')
            ->assertSee('Daniel Commenter')
            ->assertSee('This comment adds real value to the discussion.')
            ->assertSee('Article Category')
            ->assertSee($post->published_at->format('F j, Y'))
            ->assertSee('Comments')
            ->assertSee('Log In to Comment');
    }

    public function test_draft_and_future_posts_return_404_on_the_public_post_route(): void
    {
        $draft = Post::factory()->draft()->create(['title' => 'Private Draft Not For Public']);
        $future = Post::factory()->published()->create([
            'title' => 'Scheduled Post Not Yet Public',
            'published_at' => now()->addDays(2),
        ]);

        $this->get(route('posts.show', $draft->slug))
            ->assertNotFound()
            ->assertDontSee('Private Draft Not For Public');

        $this->get(route('posts.show', $future->slug))
            ->assertNotFound()
            ->assertDontSee('Scheduled Post Not Yet Public');

        $this->get('/posts/this-slug-does-not-exist')->assertNotFound();
    }

    public function test_categories_index_shows_every_category_with_published_post_counts(): void
    {
        $technology = Category::factory()->create(['name' => 'Technology Count']);
        $empty = Category::factory()->create(['name' => 'Empty Count Category']);

        Post::factory()->published()->count(2)->for($technology)->create();
        Post::factory()->draft()->for($technology)->create();

        $response = $this->get(route('categories.index'));

        $response->assertOk()
            ->assertSee('Technology Count')
            ->assertSee('2 published articles')
            ->assertSee('Empty Count Category')
            ->assertSee('0 published articles');
    }

    public function test_category_page_lists_only_published_posts_belonging_to_that_category(): void
    {
        $category = Category::factory()->create(['name' => 'Campus News', 'slug' => 'campus-news']);
        $otherCategory = Category::factory()->create(['name' => 'Other News', 'slug' => 'other-news']);

        Post::factory()->published()->for($category)->create(['title' => 'Campus Published Story']);
        Post::factory()->draft()->for($category)->create(['title' => 'Campus Draft Story']);
        Post::factory()->published()->for($otherCategory)->create(['title' => 'Other Category Story']);

        $response = $this->get(route('categories.show', 'campus-news'));

        $response->assertOk()
            ->assertSee('Campus News')
            ->assertSee('Campus Published Story')
            ->assertSee('1 published article in this category')
            ->assertDontSee('Campus Draft Story')
            ->assertDontSee('Other Category Story');
    }

    public function test_category_page_paginates_its_published_posts(): void
    {
        $category = Category::factory()->create(['slug' => 'paginated-category']);
        $author = User::factory()->create();

        foreach (range(1, 7) as $number) {
            Post::factory()->published()->for($author)->for($category)->create([
                'title' => "Category Page Post {$number}",
                'published_at' => now()->subDays($number),
            ]);
        }

        $this->get(route('categories.show', 'paginated-category'))
            ->assertOk()
            ->assertSee('Category Page Post 1')
            ->assertSee('Category Page Post 6')
            ->assertDontSee('Category Page Post 7')
            ->assertSee('page=2', false);

        $this->get(route('categories.show', ['category' => 'paginated-category', 'page' => 2]))
            ->assertOk()
            ->assertSee('Category Page Post 7')
            ->assertDontSee('Category Page Post 1');
    }

    public function test_category_page_shows_an_empty_state_when_it_has_no_published_posts(): void
    {
        $category = Category::factory()->create(['slug' => 'quiet-category']);
        Post::factory()->draft()->for($category)->create(['title' => 'Still A Private Draft']);

        $this->get(route('categories.show', 'quiet-category'))
            ->assertOk()
            ->assertSee('No published articles in this category yet')
            ->assertDontSee('Still A Private Draft');
    }

    public function test_unknown_category_slug_returns_404(): void
    {
        $this->get('/categories/no-such-category')->assertNotFound();
    }

    public function test_api_health_endpoint_still_works_alongside_web_routes(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson([
                'application' => config('app.name'),
                'status' => 'ok',
            ]);
    }
}
