<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Carbon;

class PublicApiTest extends ApiTestCase
{
    public function test_health_endpoint_is_unchanged_and_public(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson([
                'application' => config('app.name'),
                'status' => 'ok',
            ]);
    }

    public function test_categories_list_counts_only_published_posts_and_is_sorted_by_name(): void
    {
        $technology = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $education = Category::factory()->create(['name' => 'Education', 'slug' => 'education']);
        $empty = Category::factory()->create(['name' => 'Business', 'slug' => 'business']);

        Post::factory()->published()->count(2)->create(['category_id' => $technology->id]);
        Post::factory()->published()->create(['category_id' => $education->id]);

        // These must never be counted as published posts.
        Post::factory()->draft()->create(['category_id' => $technology->id]);
        Post::factory()->draft()->count(2)->create(['category_id' => $education->id]);
        Post::factory()->count(2)->create([
            'category_id' => $technology->id,
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Business')
            ->assertJsonPath('data.0.slug', 'business')
            ->assertJsonPath('data.0.published_posts_count', 0)
            ->assertJsonPath('data.1.name', 'Education')
            ->assertJsonPath('data.1.published_posts_count', 1)
            ->assertJsonPath('data.2.name', 'Technology')
            ->assertJsonPath('data.2.published_posts_count', 2)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'published_posts_count', 'created_at', 'updated_at'],
                ],
            ])
            ->assertJsonMissingPath('data.0.posts');

        $this->assertStringNotContainsString('password', $response->getContent());
        $this->assertStringNotContainsString('remember_token', $response->getContent());
    }

    public function test_category_can_be_viewed_with_only_its_published_posts(): void
    {
        $category = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $other = Category::factory()->create(['name' => 'Education', 'slug' => 'education']);
        $author = User::factory()->create(['name' => 'Ada Writer', 'email' => 'ada@example.com']);

        $older = Post::factory()->published()->create([
            'category_id' => $category->id,
            'user_id' => $author->id,
            'title' => 'Older Published Post',
            'published_at' => now()->subDays(5),
        ]);
        $newer = Post::factory()->published()->create([
            'category_id' => $category->id,
            'user_id' => $author->id,
            'title' => 'Newer Published Post',
            'published_at' => now()->subDay(),
        ]);
        $draft = Post::factory()->draft()->create(['category_id' => $category->id, 'title' => 'Hidden Draft']);
        $future = Post::factory()->create([
            'category_id' => $category->id,
            'title' => 'Hidden Future Post',
            'status' => 'published',
            'published_at' => now()->addDays(2),
        ]);
        Post::factory()->published()->create(['category_id' => $other->id, 'title' => 'Other Category Post']);
        Comment::factory()->count(2)->create(['post_id' => $newer->id]);

        $response = $this->getJson('/api/v1/categories/technology');

        $response->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.name', 'Technology')
            ->assertJsonPath('data.slug', 'technology')
            ->assertJsonPath('data.published_posts_count', 2)
            ->assertJsonCount(2, 'data.posts')
            ->assertJsonPath('data.posts.0.slug', $newer->slug)
            ->assertJsonPath('data.posts.0.comments_count', 2)
            ->assertJsonPath('data.posts.0.author.name', 'Ada Writer')
            ->assertJsonPath('data.posts.1.slug', $older->slug)
            ->assertJsonPath('data.posts.0.category.slug', 'technology')
            ->assertJsonMissingPath('data.posts.0.body')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'slug', 'published_posts_count', 'posts'],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
                'links' => ['first', 'last', 'prev', 'next'],
            ]);

        $slugs = collect($response->json('data.posts'))->pluck('slug')->all();
        $this->assertNotContains($draft->slug, $slugs);
        $this->assertNotContains($future->slug, $slugs);
        $this->assertStringNotContainsString('ada@example.com', $response->getContent());
        $this->assertStringNotContainsString('Hidden Draft', $response->getContent());
        $this->assertStringNotContainsString('Hidden Future Post', $response->getContent());
    }

    public function test_category_posts_are_paginated(): void
    {
        $category = Category::factory()->create(['slug' => 'campus-life']);
        Post::factory()->published()->count(5)->create(['category_id' => $category->id]);

        $pageOne = $this->getJson('/api/v1/categories/campus-life?per_page=2');
        $pageOne->assertOk()
            ->assertJsonCount(2, 'data.posts')
            ->assertJsonPath('data.published_posts_count', 5)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('links.prev', null);
        $this->assertStringContainsString('per_page=2', $pageOne->json('links.next'));
        $this->assertStringContainsString('page=2', $pageOne->json('links.next'));

        $pageThree = $this->getJson('/api/v1/categories/campus-life?per_page=2&page=3');
        $pageThree->assertOk()
            ->assertJsonCount(1, 'data.posts')
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('links.next', null);

        // Both pages contain different posts (no overlap from the paginator).
        $this->assertEmpty(
            array_intersect(
                array_column($pageOne->json('data.posts'), 'id'),
                array_column($pageThree->json('data.posts'), 'id')
            )
        );
    }

    public function test_category_pagination_is_validated(): void
    {
        $category = Category::factory()->create(['slug' => 'technology']);

        $this->getJson('/api/v1/categories/technology?per_page=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/v1/categories/technology?per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);

        $this->getJson('/api/v1/categories/technology?page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['page']);
    }

    public function test_missing_category_returns_a_clean_json_404(): void
    {
        $this->getJson('/api/v1/categories/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_posts_list_returns_only_published_posts_with_pagination_meta(): void
    {
        $category = Category::factory()->create(['slug' => 'technology']);
        $author = User::factory()->create(['name' => 'Ada Writer', 'email' => 'ada@example.com']);

        Post::factory()->published()->count(12)->create([
            'category_id' => $category->id,
            'user_id' => $author->id,
        ]);
        $draft = Post::factory()->draft()->create(['title' => 'Secret Draft', 'body' => 'Draft body text that must stay hidden.']);
        $future = Post::factory()->create([
            'title' => 'Scheduled Secret',
            'status' => 'published',
            'published_at' => now()->addHour(),
        ]);

        $response = $this->getJson('/api/v1/posts');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'title', 'slug', 'excerpt', 'status', 'author' => ['id', 'name'],
                        'category' => ['id', 'name', 'slug'], 'published_at', 'comments_count',
                        'created_at', 'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonMissingPath('data.0.body')
            ->assertJsonPath('data.0.status', 'published')
            ->assertJsonPath('data.0.author.name', 'Ada Writer');

        $content = $response->getContent();
        $this->assertStringNotContainsString('Secret Draft', $content);
        $this->assertStringNotContainsString('Scheduled Secret', $content);
        $this->assertStringNotContainsString($draft->slug, $content);
        $this->assertStringNotContainsString($future->slug, $content);
        $this->assertStringNotContainsString('ada@example.com', $content);
        $this->assertStringNotContainsString('password', $content);
        $this->assertStringNotContainsString('remember_token', $content);
    }

    public function test_posts_list_pagination_and_limits_are_enforced(): void
    {
        Post::factory()->published()->count(7)->create();

        $response = $this->getJson('/api/v1/posts?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 7)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('links.next', null);
        $this->assertStringContainsString('per_page=5', $response->json('links.prev'));
        $this->assertStringContainsString('page=1', $response->json('links.prev'));

        // Per-page ceiling and floor are validated instead of being clamped.
        $this->getJson('/api/v1/posts?per_page=50')->assertOk()->assertJsonPath('meta.per_page', 50);
        $this->getJson('/api/v1/posts?per_page=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/posts?per_page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/posts?per_page=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/posts?page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['page']);
    }

    public function test_posts_can_be_searched_by_title_and_body_without_leaking_drafts(): void
    {
        $published = Post::factory()->published()->create([
            'title' => 'Learning Laravel Queues',
            'body' => 'A long enough body about background jobs and workers.',
        ]);
        $draft = Post::factory()->draft()->create([
            'title' => 'Learning Laravel Queues Draft',
            'body' => 'Unreleased notes about Laravel queues.',
        ]);
        $other = Post::factory()->published()->create([
            'title' => 'A Different Topic',
            'body' => 'Nothing related to the keyword here at all.',
        ]);

        // Title match.
        $this->getJson('/api/v1/posts?search=Queues')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', $published->slug);

        // Body match.
        $this->getJson('/api/v1/posts?search=background jobs')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', $published->slug);

        // A term that only appears in the draft returns nothing.
        $this->getJson('/api/v1/posts?search=Unreleased')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonCount(0, 'data');

        // Case-insensitive matching (MySQL's default collation).
        $this->getJson('/api/v1/posts?search=laravel')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // No match at all.
        $this->getJson('/api/v1/posts?search=zzzz-no-match')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        // The draft row still exists and was not touched by any search.
        $this->assertDatabaseHas('posts', ['id' => $draft->id, 'status' => 'draft']);
        $this->assertDatabaseHas('posts', ['id' => $other->id, 'status' => 'published']);
    }

    public function test_search_treats_like_wildcards_as_literal_characters(): void
    {
        $percent = Post::factory()->published()->create([
            'title' => 'Scoring 100% in Coursework',
            'body' => 'How to plan your coursework carefully.',
        ]);
        Post::factory()->published()->create([
            'title' => 'Underscore_free Title',
            'body' => 'A regular article body.',
        ]);
        Post::factory()->published()->create([
            'title' => 'Another Regular Article',
            'body' => 'Some other body text.',
        ]);

        // "%" must match only the literal percent sign, not every post.
        $this->getJson('/api/v1/posts?search=%25')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', $percent->slug);

        // "_" must match only the literal underscore, not any single character.
        $this->getJson('/api/v1/posts?search=_')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Underscore_free Title');
    }

    public function test_search_query_is_validated(): void
    {
        $this->getJson('/api/v1/posts?search='.str_repeat('a', 101))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search']);
    }

    public function test_posts_can_be_filtered_by_category_and_combined_with_search(): void
    {
        $tech = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $health = Category::factory()->create(['name' => 'Health', 'slug' => 'health']);

        $techLaravel = Post::factory()->published()->create([
            'category_id' => $tech->id,
            'title' => 'Laravel for Beginners',
            'body' => 'A friendly introduction to the framework for new developers.',
        ]);
        Post::factory()->published()->create([
            'category_id' => $tech->id,
            'title' => 'Cloud Computing Basics',
            'body' => 'An overview of remote servers, storage and online services.',
        ]);
        Post::factory()->published()->create([
            'category_id' => $health->id,
            'title' => 'Laravel and Sleep',
            'body' => 'A playful article about rest and staying healthy.',
        ]);
        Post::factory()->draft()->create([
            'category_id' => $tech->id,
            'title' => 'Laravel Draft in Technology',
            'body' => 'Unfinished notes that must not be included in results.',
        ]);

        $filtered = $this->getJson('/api/v1/posts?category=technology');

        $filtered->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data');

        foreach ($filtered->json('data') as $post) {
            $this->assertSame('technology', $post['category']['slug']);
        }

        // Unknown category is a valid, empty filter rather than an error.
        $this->getJson('/api/v1/posts?category=no-such-category')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonCount(0, 'data');

        // Search and category work together.
        $combined = $this->getJson('/api/v1/posts?category=technology&search=laravel');

        $combined->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', $techLaravel->slug);

        $this->getJson('/api/v1/posts?category=health&search=laravel')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Laravel and Sleep');
    }

    public function test_posts_list_is_ordered_newest_published_first(): void
    {
        $category = Category::factory()->create();
        $oldest = Post::factory()->published()->create([
            'category_id' => $category->id,
            'published_at' => now()->subDays(10),
        ]);
        $middle = Post::factory()->published()->create([
            'category_id' => $category->id,
            'published_at' => now()->subDays(5),
        ]);
        $newest = Post::factory()->published()->create([
            'category_id' => $category->id,
            'published_at' => now()->subDay(),
        ]);

        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newest->id)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.2.id', $oldest->id);
    }

    public function test_published_post_can_be_viewed_with_author_category_and_comments(): void
    {
        $category = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $author = User::factory()->create(['name' => 'Ada Writer', 'email' => 'ada@example.com']);
        $commenter = User::factory()->create(['name' => 'Chidi Reader', 'email' => 'chidi@example.com']);

        $post = Post::factory()->published()->create([
            'category_id' => $category->id,
            'user_id' => $author->id,
            'title' => 'Understanding JWT Authentication',
            'body' => 'A clear explanation of JSON Web Tokens, claims, signatures and token expiry.',
            'published_at' => Carbon::parse('2026-01-15 09:00:00'),
        ]);

        $first = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'First helpful comment.',
        ]);
        $second = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'body' => 'Second comment from the author.',
        ]);

        $response = $this->getJson('/api/v1/posts/'.$post->id);

        $response->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.title', 'Understanding JWT Authentication')
            ->assertJsonPath('data.slug', $post->slug)
            ->assertJsonPath('data.body', $post->body)
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.is_public', true)
            ->assertJsonPath('data.author.id', $author->id)
            ->assertJsonPath('data.author.name', 'Ada Writer')
            ->assertJsonPath('data.category.slug', 'technology')
            ->assertJsonPath('data.comments_count', 2)
            ->assertJsonPath('data.published_at', '2026-01-15T09:00:00+01:00')
            ->assertJsonStructure([
                'data' => [
                    'id', 'title', 'slug', 'excerpt', 'body', 'status', 'is_public', 'reading_time',
                    'author' => ['id', 'name'],
                    'category' => ['id', 'name', 'slug'],
                    'published_at', 'comments_count',
                    'comments' => [
                        '*' => ['id', 'body', 'author' => ['id', 'name'], 'created_at', 'updated_at'],
                    ],
                    'created_at', 'updated_at',
                ],
            ])
            ->assertJsonPath('data.comments.0.id', $first->id)
            ->assertJsonPath('data.comments.0.body', 'First helpful comment.')
            ->assertJsonPath('data.comments.0.author.name', 'Chidi Reader')
            ->assertJsonPath('data.comments.1.id', $second->id)
            ->assertJsonPath('data.comments.1.author.name', 'Ada Writer');

        $this->assertIsInt($response->json('data.reading_time'));
        $this->assertGreaterThanOrEqual(1, $response->json('data.reading_time'));

        // Public responses never expose account details or internal columns.
        $content = $response->getContent();
        $this->assertStringNotContainsString('ada@example.com', $content);
        $this->assertStringNotContainsString('chidi@example.com', $content);
        $this->assertStringNotContainsString('password', $content);
        $this->assertStringNotContainsString('remember_token', $content);
        $this->assertStringNotContainsString('user_id', $content);
    }

    public function test_published_post_without_comments_returns_an_empty_comments_array(): void
    {
        $post = Post::factory()->published()->create();

        $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.comments', [])
            ->assertJsonPath('data.comments_count', 0);
    }

    public function test_drafts_and_future_scheduled_posts_are_not_accessible_publicly(): void
    {
        $draft = Post::factory()->draft()->create(['title' => 'Unreleased Draft']);
        $future = Post::factory()->create([
            'title' => 'Future Scheduled Post',
            'status' => 'published',
            'published_at' => now()->addDays(2),
        ]);

        $this->getJson('/api/v1/posts/'.$draft->id)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);

        $this->getJson('/api/v1/posts/'.$future->id)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);

        // Without an Accept header the API still answers with JSON, not HTML.
        $this->get('/api/v1/posts/'.$draft->id)
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'Post not found.']);
    }

    public function test_missing_post_returns_a_clean_json_404(): void
    {
        $this->getJson('/api/v1/posts/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_public_post_detail_route_requires_a_numeric_id_not_a_slug(): void
    {
        $post = Post::factory()->published()->create([
            'title' => 'ID Route Only',
            'slug' => 'id-route-only',
        ]);

        // The required route is unambiguous: a slug is not accepted there.
        $this->getJson('/api/v1/posts/'.$post->slug)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        // A numeric prefix followed by letters must not coerce to the post ID.
        $this->getJson('/api/v1/posts/'.$post->id.'abc')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        // The separate compatibility route still resolves published posts by slug.
        $this->getJson('/api/v1/posts/slug/'.$post->slug)
            ->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.slug', 'id-route-only');

        // Drafts/future posts stay hidden on the alias too.
        $draft = Post::factory()->draft()->create(['title' => 'Alias Draft', 'slug' => 'alias-draft']);
        $future = Post::factory()->create([
            'title' => 'Alias Future',
            'slug' => 'alias-future',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->getJson('/api/v1/posts/slug/'.$draft->slug)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);

        $this->getJson('/api/v1/posts/slug/'.$future->slug)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);

        $this->getJson('/api/v1/posts/slug/no-such-post')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->getJson('/api/v1/not-a-real-endpoint')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }

    public function test_general_api_rate_limit_is_applied(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $this->getJson('/api/v1/categories')->assertOk();
        }

        $this->getJson('/api/v1/categories')
            ->assertTooManyRequests()
            ->assertJsonStructure(['message']);
    }
}
