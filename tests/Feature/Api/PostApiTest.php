<?php

namespace Tests\Feature\Api;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Carbon;

class PostApiTest extends ApiTestCase
{
    /**
     * A valid payload for creating a post.
     *
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Writing Tests for Your API',
            'category_id' => Category::factory()->create()->id,
            'body' => 'This is a complete article body that is comfortably longer than ten characters.',
            'status' => 'published',
        ], $overrides);
    }

    public function test_my_posts_lists_only_the_authenticated_users_posts_including_drafts(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        // Give every post a distinct title so the "other author" assertions
        // cannot collide with a random factory title chosen for one of the
        // author's own posts.
        $published = Post::factory()->published()->create([
            'user_id' => $author->id,
            'title' => 'My Published API Post',
        ]);
        $draft = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'title' => 'My Draft API Post',
        ]);
        $scheduled = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'My Scheduled API Post',
            'status' => PostStatus::Published,
            'published_at' => now()->addDays(2),
        ]);
        $otherDraft = Post::factory()->draft()->create([
            'user_id' => $other->id,
            'title' => 'Another Authors Private Draft',
            'body' => 'Private draft content that must never appear in the author listing.',
        ]);
        $otherPublished = Post::factory()->published()->create([
            'user_id' => $other->id,
            'title' => 'Another Authors Published Post',
        ]);

        $token = $this->loginToken($author);

        $response = $this->withToken($token)->getJson('/api/v1/my/posts');

        $response->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'slug', 'excerpt', 'status', 'author', 'category', 'published_at', 'comments_count', 'created_at', 'updated_at'],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);

        $ids = collect($response->json('data'))->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$published->id, $draft->id, $scheduled->id], $ids);
        $this->assertNotContains($otherDraft->id, $ids);
        $this->assertNotContains($otherPublished->id, $ids);

        foreach ($response->json('data') as $post) {
            $this->assertSame($author->id, $post['author']['id']);
            $this->assertArrayNotHasKey('body', $post);
        }

        $this->assertStringNotContainsString($otherDraft->title, $response->getContent());
        $this->assertStringNotContainsString($otherPublished->title, $response->getContent());
        $this->assertStringNotContainsString('Private draft content', $response->getContent());
    }

    public function test_my_posts_is_paginated_and_validated(): void
    {
        $author = User::factory()->create();
        Post::factory()->draft()->count(5)->create(['user_id' => $author->id]);
        $token = $this->loginToken($author);

        $this->withToken($token)
            ->getJson('/api/v1/my/posts?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3);

        $this->withToken($token)
            ->getJson('/api/v1/my/posts?per_page=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_my_posts_requires_authentication(): void
    {
        $this->getJson('/api/v1/my/posts')->assertUnauthorized();
    }

    public function test_author_can_create_a_published_post_and_the_author_comes_from_the_token(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00'));

        $author = User::factory()->create(['name' => 'Ada Author', 'email' => 'ada@example.com']);
        $victim = User::factory()->create(['name' => 'Victor Victim', 'email' => 'victim@example.com']);
        $category = Category::factory()->create(['name' => 'Technology', 'slug' => 'technology']);
        $token = $this->loginToken($author);

        $response = $this->withToken($token)->postJson('/api/v1/posts', [
            'title' => 'My First API Post',
            'category_id' => $category->id,
            'body' => 'A detailed body for the first post created through the JSON API.',
            'status' => 'published',
            // These must all be ignored by the server.
            'user_id' => $victim->id,
            'slug' => 'forged-slug',
            'id' => 999999,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'My First API Post')
            ->assertJsonPath('data.slug', 'my-first-api-post')
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.is_public', true)
            ->assertJsonPath('data.author.id', $author->id)
            ->assertJsonPath('data.author.name', 'Ada Author')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.category.slug', 'technology')
            ->assertJsonPath('data.comments_count', 0)
            ->assertJsonPath('data.published_at', '2026-03-01T12:00:00+01:00')
            ->assertJsonPath('data.body', 'A detailed body for the first post created through the JSON API.')
            ->assertJsonStructure([
                'data' => [
                    'id', 'title', 'slug', 'excerpt', 'body', 'status', 'is_public', 'reading_time',
                    'author' => ['id', 'name'], 'category' => ['id', 'name', 'slug'],
                    'published_at', 'comments_count', 'created_at', 'updated_at',
                ],
            ])
            // Write responses summarise the comment count without embedding
            // the comment list; full comments are loaded on the public detail.
            ->assertJsonMissingPath('data.comments');

        $post = Post::query()->where('slug', 'my-first-api-post')->firstOrFail();

        $this->assertSame($author->id, $post->user_id);
        $this->assertNotSame($victim->id, $post->user_id);
        $this->assertSame($category->id, $post->category_id);
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertTrue($post->published_at->equalTo(Carbon::parse('2026-03-01 12:00:00')));

        // The new post is immediately visible on the public endpoints.
        $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.author.id', $author->id);

        $this->getJson('/api/v1/posts?search=My First API Post')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // The response never exposes account or internal fields.
        $content = $response->getContent();
        $this->assertStringNotContainsString('ada@example.com', $content);
        $this->assertStringNotContainsString('victim@example.com', $content);
        $this->assertStringNotContainsString('user_id', $content);
        $this->assertStringNotContainsString('password', $content);
    }

    public function test_author_can_create_a_draft_and_no_publication_date_is_stored(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00'));

        $author = User::factory()->create();
        $token = $this->loginToken($author);

        $response = $this->withToken($token)->postJson('/api/v1/posts', $this->validPayload([
            'title' => 'Work in Progress',
            'status' => 'draft',
            'published_at' => '2026-04-01T09:00:00+01:00',
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.is_public', false);

        $post = Post::query()->where('slug', 'work-in-progress')->firstOrFail();
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);

        // A draft never appears on the public endpoints, not even to its author.
        $this->getJson('/api/v1/posts/'.$post->id)->assertNotFound();
        $this->getJson('/api/v1/posts?search=Work in Progress')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_author_can_schedule_a_post_with_a_future_publication_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00'));

        $author = User::factory()->create();
        $token = $this->loginToken($author);

        $response = $this->withToken($token)->postJson('/api/v1/posts', $this->validPayload([
            'title' => 'Scheduled Announcement',
            'status' => 'published',
            'published_at' => '2026-03-10T08:30:00+01:00',
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.published_at', '2026-03-10T08:30:00+01:00')
            ->assertJsonPath('data.is_public', false);

        $post = Post::query()->where('slug', 'scheduled-announcement')->firstOrFail();

        // It is not public yet...
        $this->getJson('/api/v1/posts/'.$post->id)->assertNotFound();
        $this->getJson('/api/v1/posts?search=Scheduled Announcement')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        // ...but the author can see it in their own list.
        $this->withToken($token)
            ->getJson('/api/v1/my/posts')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'scheduled-announcement')
            ->assertJsonPath('data.0.published_at', '2026-03-10T08:30:00+01:00');

        // Once the scheduled time passes it becomes public automatically.
        Carbon::setTestNow(Carbon::parse('2026-03-10 08:30:01'));

        $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.is_public', true);
    }

    public function test_author_can_back_date_a_published_post(): void
    {
        $author = User::factory()->create();
        $token = $this->loginToken($author);

        $this->withToken($token)->postJson('/api/v1/posts', $this->validPayload([
            'title' => 'Back-dated Article',
            'status' => 'published',
            'published_at' => '2025-11-20T14:00:00+01:00',
        ]))->assertCreated()
            ->assertJsonPath('data.published_at', '2025-11-20T14:00:00+01:00')
            ->assertJsonPath('data.is_public', true);

        $post = Post::query()->where('slug', 'back-dated-article')->firstOrFail();
        $this->assertSame('2025-11-20 14:00:00', $post->published_at->format('Y-m-d H:i:s'));
    }

    public function test_duplicate_titles_receive_unique_slugs(): void
    {
        $author = User::factory()->create();
        $token = $this->loginToken($author);
        $category = Category::factory()->create();

        $payload = [
            'title' => 'Repeated Title',
            'category_id' => $category->id,
            'body' => 'A long enough body for the repeated title post.',
            'status' => 'draft',
        ];

        $this->withToken($token)->postJson('/api/v1/posts', $payload)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'repeated-title');

        $this->withToken($token)->postJson('/api/v1/posts', $payload)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'repeated-title-2');

        $this->withToken($token)->postJson('/api/v1/posts', $payload)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'repeated-title-3');
    }

    public function test_post_creation_is_validated(): void
    {
        $author = User::factory()->create();
        $token = $this->loginToken($author);
        $valid = $this->validPayload();

        $cases = [
            'missing title' => [array_diff_key($valid, ['title' => true]), 'title'],
            'missing category' => [array_diff_key($valid, ['category_id' => true]), 'category_id'],
            'missing body' => [array_diff_key($valid, ['body' => true]), 'body'],
            'missing status' => [array_diff_key($valid, ['status' => true]), 'status'],
            'non-existent category' => [array_merge($valid, ['category_id' => 999999]), 'category_id'],
            'non-numeric category' => [array_merge($valid, ['category_id' => 'technology']), 'category_id'],
            'title too long' => [array_merge($valid, ['title' => str_repeat('a', 256)]), 'title'],
            'body too short' => [array_merge($valid, ['body' => 'too short']), 'body'],
            'body too long' => [array_merge($valid, ['body' => str_repeat('a', 50001)]), 'body'],
            'invalid status' => [array_merge($valid, ['status' => 'archived']), 'status'],
            'invalid published_at' => [array_merge($valid, ['published_at' => 'not-a-date']), 'published_at'],
        ];

        foreach ($cases as $label => [$payload, $field]) {
            $this->withToken($token)
                ->postJson('/api/v1/posts', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_author_can_replace_a_post_with_put(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00'));

        $author = User::factory()->create();
        $victim = User::factory()->create();
        $originalCategory = Category::factory()->create();
        $newCategory = Category::factory()->create();
        $post = Post::factory()->published()->create([
            'user_id' => $author->id,
            'category_id' => $originalCategory->id,
            'title' => 'Original Title',
            'slug' => 'original-title',
            'published_at' => '2026-01-10 08:00:00',
        ]);
        $token = $this->loginToken($author);

        $response = $this->withToken($token)->putJson('/api/v1/posts/'.$post->id, [
            'title' => 'Completely Replaced Title',
            'category_id' => $newCategory->id,
            'body' => 'The fully replaced body text for the PUT request.',
            'status' => 'published',
            // Forged ownership and slug must be ignored.
            'user_id' => $victim->id,
            'slug' => 'forged-slug',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.title', 'Completely Replaced Title')
            ->assertJsonPath('data.slug', 'completely-replaced-title')
            ->assertJsonPath('data.category.id', $newCategory->id)
            ->assertJsonPath('data.author.id', $author->id)
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.body', 'The fully replaced body text for the PUT request.');

        $post->refresh();
        $this->assertSame($author->id, $post->user_id);
        $this->assertSame($newCategory->id, $post->category_id);
        $this->assertSame('completely-replaced-title', $post->slug);
        // A published post that stays published keeps its original date.
        $this->assertSame('2026-01-10 08:00:00', $post->published_at->format('Y-m-d H:i:s'));

        // The old slug no longer resolves on the compatibility route; the
        // new slug and the ID route both do.
        $this->getJson('/api/v1/posts/slug/original-title')->assertNotFound();
        $this->getJson('/api/v1/posts/slug/completely-replaced-title')
            ->assertOk()
            ->assertJsonPath('data.id', $post->id);
        $this->getJson('/api/v1/posts/'.$post->id)->assertOk();
    }

    public function test_put_requires_all_content_fields(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->draft()->create(['user_id' => $author->id]);
        $token = $this->loginToken($author);

        $this->withToken($token)
            ->putJson('/api/v1/posts/'.$post->id, ['title' => 'Only A Title'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'body', 'status'])
            ->assertJsonMissingValidationErrors(['title']);
    }

    public function test_author_can_partially_update_a_post_with_patch(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00'));

        $author = User::factory()->create();
        $category = Category::factory()->create();
        $post = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Draft Title',
            'slug' => 'draft-title',
            'body' => 'The original body text that is long enough.',
            'published_at' => null,
        ]);
        $token = $this->loginToken($author);

        // Changing only the status publishes the draft and records the moment.
        $response = $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'status' => 'published',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.title', 'Draft Title')
            ->assertJsonPath('data.slug', 'draft-title')
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.published_at', '2026-03-01T12:00:00+01:00')
            ->assertJsonPath('data.is_public', true);

        $post->refresh();
        $this->assertSame('The original body text that is long enough.', $post->body);
        $this->assertSame($author->id, $post->user_id);
        $this->assertTrue($post->isPublished());

        // Changing only the body keeps the title, slug and publication date.
        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'body' => 'An updated body applied with a partial PATCH request.',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Draft Title')
            ->assertJsonPath('data.slug', 'draft-title')
            ->assertJsonPath('data.body', 'An updated body applied with a partial PATCH request.')
            ->assertJsonPath('data.published_at', '2026-03-01T12:00:00+01:00');

        // Keeping the same title does not change the slug.
        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'title' => 'Draft Title',
        ])->assertOk()->assertJsonPath('data.slug', 'draft-title');
    }

    public function test_patching_the_title_regenerates_the_slug_and_handles_collisions(): void
    {
        $author = User::factory()->create();
        $category = Category::factory()->create();
        Post::factory()->draft()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Already Taken Title',
            'slug' => 'already-taken-title',
        ]);
        $post = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Old Name',
            'slug' => 'old-name',
        ]);
        $token = $this->loginToken($author);

        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'title' => 'Already Taken Title',
        ])->assertOk()
            ->assertJsonPath('data.slug', 'already-taken-title-2');

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'slug' => 'already-taken-title-2']);
        $this->assertDatabaseHas('posts', ['slug' => 'already-taken-title']);
    }

    public function test_patching_a_published_post_to_draft_removes_it_from_public_view(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $author->id]);
        $token = $this->loginToken($author);

        $this->getJson('/api/v1/posts/'.$post->id)->assertOk();

        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'status' => 'draft',
            'published_at' => '2026-05-01T10:00:00+01:00',
        ])->assertOk()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.is_public', false);

        $post->refresh();
        $this->assertNull($post->published_at);

        $this->getJson('/api/v1/posts/'.$post->id)->assertNotFound();
        $this->getJson('/api/v1/posts?search='.urlencode($post->title))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_published_post_can_be_rescheduled_or_back_dated_with_patch(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-01 12:00:00'));

        $author = User::factory()->create();
        $post = Post::factory()->published()->create([
            'user_id' => $author->id,
            'published_at' => '2026-02-01 09:00:00',
        ]);
        $token = $this->loginToken($author);

        // Back-date an already published post.
        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'published_at' => '2026-01-05T07:30:00+01:00',
        ])->assertOk()
            ->assertJsonPath('data.published_at', '2026-01-05T07:30:00+01:00')
            ->assertJsonPath('data.is_public', true);

        // Move it to the future: still "published" but hidden from the public.
        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'published_at' => '2026-03-20T10:00:00+01:00',
        ])->assertOk()
            ->assertJsonPath('data.published_at', '2026-03-20T10:00:00+01:00')
            ->assertJsonPath('data.is_public', false);

        $this->getJson('/api/v1/posts/'.$post->id)->assertNotFound();
        $this->getJson('/api/v1/posts?search='.urlencode($post->title))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        // A null published_at on an already published post keeps its date
        // rather than clearing it.
        $this->withToken($token)->patchJson('/api/v1/posts/'.$post->id, [
            'published_at' => null,
        ])->assertOk()
            ->assertJsonPath('data.published_at', '2026-03-20T10:00:00+01:00');
    }

    public function test_post_update_is_validated(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $author->id]);
        $token = $this->loginToken($author);

        $cases = [
            'null title' => [['title' => null], 'title'],
            'title too long' => [['title' => str_repeat('a', 256)], 'title'],
            'non-existent category' => [['category_id' => 999999], 'category_id'],
            'body too short' => [['body' => 'short'], 'body'],
            'invalid status' => [['status' => 'deleted'], 'status'],
            'invalid published_at' => [['published_at' => 'tomorrow-ish'], 'published_at'],
        ];

        foreach ($cases as $label => [$payload, $field]) {
            $this->withToken($token)
                ->patchJson('/api/v1/posts/'.$post->id, $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        // Nothing was changed by the rejected requests.
        $post->refresh();
        $this->assertTrue($post->isPublished());
    }

    public function test_author_cannot_update_another_users_post(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $post = Post::factory()->draft()->create([
            'user_id' => $owner->id,
            'title' => 'Private Draft',
            'body' => 'Original body of the private draft.',
        ]);
        $intruderToken = $this->loginToken($intruder);

        // PATCH with a valid payload.
        $this->withToken($intruderToken)
            ->patchJson('/api/v1/posts/'.$post->id, ['title' => 'Hijacked'])
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        // PUT with a valid payload.
        $this->withToken($intruderToken)
            ->putJson('/api/v1/posts/'.$post->id, [
                'title' => 'Hijacked',
                'category_id' => $post->category_id,
                'body' => 'A complete replacement body supplied by the intruder.',
                'status' => 'published',
            ])
            ->assertForbidden();

        // Ownership is checked before validation, so even an invalid payload
        // receives 403 rather than leaking validation details.
        $this->withToken($intruderToken)
            ->patchJson('/api/v1/posts/'.$post->id, ['title' => null, 'category_id' => 999999])
            ->assertForbidden();

        $post->refresh();
        $this->assertSame($owner->id, $post->user_id);
        $this->assertSame('Private Draft', $post->title);
        $this->assertSame('Original body of the private draft.', $post->body);
        $this->assertSame(PostStatus::Draft, $post->status);
    }

    public function test_author_cannot_delete_another_users_post(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $owner->id]);
        $intruderToken = $this->loginToken($intruder);

        $this->withToken($intruderToken)
            ->deleteJson('/api/v1/posts/'.$post->id)
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_author_can_delete_their_own_post_and_its_comments_are_removed(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $author->id]);
        Comment::factory()->count(3)->create(['post_id' => $post->id]);
        $token = $this->loginToken($author);

        $response = $this->withToken($token)->deleteJson('/api/v1/posts/'.$post->id);

        $response->assertNoContent();
        $this->assertSame('', $response->getContent());

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertDatabaseCount('comments', 0);

        $this->getJson('/api/v1/posts/'.$post->id)->assertNotFound();
        $this->withToken($token)
            ->getJson('/api/v1/my/posts')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        // Deleting again now returns 404.
        $this->withToken($token)->deleteJson('/api/v1/posts/'.$post->id)->assertNotFound();
    }

    public function test_updating_or_deleting_a_missing_post_returns_a_clean_json_404(): void
    {
        $author = User::factory()->create();
        $category = Category::factory()->create();
        $token = $this->loginToken($author);

        $this->withToken($token)
            ->putJson('/api/v1/posts/999999', [
                'title' => 'Ghost Post',
                'category_id' => $category->id,
                'body' => 'This body belongs to a post that does not exist.',
                'status' => 'draft',
            ])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        $this->withToken($token)
            ->patchJson('/api/v1/posts/999999', ['title' => 'Ghost Post'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        $this->withToken($token)
            ->deleteJson('/api/v1/posts/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_post_management_routes_require_a_valid_token(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->draft()->create(['user_id' => $author->id]);
        $category = Category::factory()->create();

        $this->postJson('/api/v1/posts', [
            'title' => 'Anonymous Post',
            'category_id' => $category->id,
            'body' => 'Anonymous users must not be able to create posts.',
            'status' => 'published',
        ])->assertUnauthorized();

        $this->putJson('/api/v1/posts/'.$post->id, [
            'title' => 'Anonymous Edit',
            'category_id' => $category->id,
            'body' => 'Anonymous users must not be able to update posts.',
            'status' => 'published',
        ])->assertUnauthorized();

        $this->patchJson('/api/v1/posts/'.$post->id, ['title' => 'Anonymous Edit'])->assertUnauthorized();

        $this->deleteJson('/api/v1/posts/'.$post->id)->assertUnauthorized();

        $this->assertDatabaseCount('posts', 1);
        $this->assertSame('Draft', Post::find($post->id)->status->name);
    }
}
