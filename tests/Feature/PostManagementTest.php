<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PostManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_live_statistics_for_the_authenticated_user_only(): void
    {
        $user = User::factory()->create(['name' => 'Dashboard Owner']);
        $other = User::factory()->create();

        $publishedA = Post::factory()->published()->for($user)->create();
        $publishedB = Post::factory()->published()->for($user)->create();
        $draft = Post::factory()->draft()->for($user)->create();

        $otherPost = Post::factory()->published()->for($other)->create(['title' => 'Another Writer Post']);

        // Four comments were received on the owner's posts; one comment on
        // another writer's post must not be counted for the owner.
        Comment::factory()->count(2)->for($publishedA)->for($other)->create();
        Comment::factory()->for($publishedB)->for($other)->create();
        Comment::factory()->for($draft)->for($other)->create();
        Comment::factory()->for($otherPost)->for($user)->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Welcome back, Dashboard Owner')
            ->assertSee('Total Posts')
            ->assertSee('Published Posts')
            ->assertSee('Draft Posts')
            ->assertSee('Comments Received')
            ->assertSee('stat-value">3<', false)
            ->assertSee('stat-value">2<', false)
            ->assertSee('stat-value">1<', false)
            ->assertSee('stat-value">4<', false)
            ->assertDontSee('Another Writer Post');

        $response->assertViewHas('stats', function (array $stats): bool {
            return $stats['total_posts'] === 3
                && $stats['published_posts'] === 2
                && $stats['draft_posts'] === 1
                && $stats['comments_received'] === 4;
        });
    }

    public function test_dashboard_shows_only_five_recent_posts_owned_by_the_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $otherPost = Post::factory()->published()->for($other)->create(['title' => 'Not My Recent Post']);

        foreach (range(1, 6) as $number) {
            Post::factory()->for($user)->create(['title' => "My Recent Post {$number}"]);
        }

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('My Recent Post 6')
            ->assertDontSee('Not My Recent Post')
            ->assertDontSee($otherPost->title);

        $response->assertViewHas('recentPosts', fn ($posts): bool => $posts->count() === 5);
    }

    public function test_my_posts_page_shows_only_the_owners_posts_with_status_and_dates(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Management Category']);

        $published = Post::factory()->published()->for($user)->for($category)->create(['title' => 'My Published Post']);
        $draft = Post::factory()->draft()->for($user)->for($category)->create(['title' => 'My Private Draft']);
        $otherDraft = Post::factory()->draft()->for($other)->for($category)->create(['title' => 'Another Writers Draft']);

        $response = $this->actingAs($user)->get(route('dashboard.posts.index'));

        $response->assertOk()
            ->assertSee('My Published Post')
            ->assertSee('My Private Draft')
            ->assertSee('Management Category')
            ->assertSee('Published')
            ->assertSee('Draft')
            ->assertSee($published->created_at->format('M j, Y'))
            ->assertSee($draft->updated_at->format('M j, Y'))
            ->assertDontSee('Another Writers Draft');

        $response->assertViewHas('posts', fn ($posts): bool => $posts->total() === 2);

        $this->assertNotSame($user->id, $otherDraft->user_id);
    }

    public function test_authenticated_users_can_create_a_draft_post_owned_by_themselves(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('dashboard.posts.store'), [
            'title' => 'My First Draft Post',
            'category_id' => $category->id,
            'body' => 'This is the body of my first draft post.',
            'status' => 'draft',
            // These fields must be ignored: ownership and slugs are server-side.
            'user_id' => $other->id,
            'slug' => 'hijacked-slug',
        ]);

        $response->assertRedirect(route('dashboard.posts.index'))
            ->assertSessionHas('status', 'Your post has been created successfully.');

        $post = Post::firstOrFail();

        $this->assertSame($user->id, $post->user_id);
        $this->assertSame($category->id, $post->category_id);
        $this->assertSame('My First Draft Post', $post->title);
        $this->assertSame('my-first-draft-post', $post->slug);
        $this->assertSame('This is the body of my first draft post.', $post->body);
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);

        // The new draft appears in the owner's dashboard but nowhere public.
        $this->actingAs($user)->get(route('dashboard.posts.index'))
            ->assertOk()
            ->assertSee('My First Draft Post');

        $this->get(route('home'))->assertOk()->assertDontSee('My First Draft Post');
        $this->get(route('posts.index'))->assertOk()->assertDontSee('My First Draft Post');
        $this->get(route('posts.show', $post->slug))->assertNotFound();
    }

    public function test_creating_a_published_post_sets_the_publication_date_and_makes_it_public(): void
    {
        $this->travelTo(Carbon::parse('2026-03-10 09:30:00'));

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($user)->post(route('dashboard.posts.store'), [
            'title' => 'Going Public Today',
            'category_id' => $category->id,
            'body' => 'A complete article body that is ready to be published today.',
            'status' => 'published',
        ])->assertRedirect(route('dashboard.posts.index'));

        $post = Post::firstOrFail();

        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertNotNull($post->published_at);
        $this->assertSame('2026-03-10 09:30:00', $post->published_at->toDateTimeString());
        $this->assertSame('going-public-today', $post->slug);

        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertSee('Going Public Today');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Going Public Today');
    }

    public function test_post_creation_validates_title_category_body_and_status(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $valid = [
            'title' => 'A Valid Post Title',
            'category_id' => $category->id,
            'body' => 'A valid post body that is long enough to pass validation.',
            'status' => 'draft',
        ];

        $this->actingAs($user)
            ->from(route('dashboard.posts.create'))
            ->post(route('dashboard.posts.store'), [])
            ->assertSessionHasErrors(['title', 'category_id', 'body', 'status']);

        $this->actingAs($user)
            ->from(route('dashboard.posts.create'))
            ->post(route('dashboard.posts.store'), array_merge($valid, ['category_id' => 999999]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($user)
            ->from(route('dashboard.posts.create'))
            ->post(route('dashboard.posts.store'), array_merge($valid, ['status' => 'archived']))
            ->assertSessionHasErrors('status');

        $this->actingAs($user)
            ->from(route('dashboard.posts.create'))
            ->post(route('dashboard.posts.store'), array_merge($valid, ['body' => 'short']))
            ->assertSessionHasErrors('body');

        $this->actingAs($user)
            ->from(route('dashboard.posts.create'))
            ->post(route('dashboard.posts.store'), array_merge($valid, ['title' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_post_form_retains_old_input_and_shows_validation_message_after_failure(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->from(route('dashboard.posts.create'))
            ->post(route('dashboard.posts.store'), [
                'title' => 'Kept Draft Title',
                'category_id' => '',
                'body' => 'A body that is long enough to pass the minimum length check.',
                'status' => 'draft',
            ]);

        $response->assertOk()
            ->assertSee('Kept Draft Title')
            ->assertSee('Please choose a category for your post.');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_repeated_titles_receive_unique_slugs(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        foreach (range(1, 3) as $number) {
            $this->actingAs($user)->post(route('dashboard.posts.store'), [
                'title' => 'Repeated Title',
                'category_id' => $category->id,
                'body' => "Body content for the repeated title post number {$number}.",
                'status' => 'draft',
            ])->assertRedirect(route('dashboard.posts.index'));
        }

        $this->assertSame(
            ['repeated-title', 'repeated-title-2', 'repeated-title-3'],
            Post::query()->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_owner_can_edit_and_update_their_post_while_ownership_and_publish_date_are_preserved(): void
    {
        $this->travelTo(Carbon::parse('2026-04-01 12:00:00'));

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $categoryA = Category::factory()->create();
        $categoryB = Category::factory()->create();

        $post = Post::factory()->published()->for($owner)->for($categoryA)->create([
            'title' => 'Original Post Title',
            'slug' => 'original-post-title',
            'body' => 'Original body content for this article.',
            'published_at' => now()->subDays(4),
        ]);

        $originalPublishedAt = $post->published_at->toDateTimeString();

        $this->travel(2)->hours();

        $this->actingAs($owner)->get(route('dashboard.posts.edit', $post))
            ->assertOk()
            ->assertSee('Edit Post')
            ->assertSee('Original Post Title')
            ->assertSee('Original body content for this article.');

        $response = $this->actingAs($owner)->put(route('dashboard.posts.update', $post), [
            'title' => 'Updated Post Title',
            'category_id' => $categoryB->id,
            'body' => 'Updated body content for this article with new ideas.',
            'status' => 'published',
            // Neither the owner nor the slug may be changed through the form.
            'user_id' => $other->id,
            'slug' => 'tampered-slug',
        ]);

        $response->assertRedirect(route('dashboard.posts.index'))
            ->assertSessionHas('status', 'Your post has been updated successfully.');

        $post->refresh();

        $this->assertSame('Updated Post Title', $post->title);
        $this->assertSame('updated-post-title', $post->slug);
        $this->assertSame($categoryB->id, $post->category_id);
        $this->assertSame('Updated body content for this article with new ideas.', $post->body);
        $this->assertSame($owner->id, $post->user_id);
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertSame($originalPublishedAt, $post->published_at->toDateTimeString());

        $this->actingAs($owner)->get(route('dashboard.posts.index'))
            ->assertOk()
            ->assertSee('Updated Post Title');
    }

    public function test_editing_a_post_without_changing_the_title_keeps_the_existing_slug(): void
    {
        $owner = User::factory()->create();
        $category = Category::factory()->create();

        $post = Post::factory()->draft()->for($owner)->for($category)->create([
            'title' => 'Stable Title',
            'slug' => 'stable-title-custom',
            'body' => 'Original body for the stable slug test.',
        ]);

        $this->actingAs($owner)->put(route('dashboard.posts.update', $post), [
            'title' => 'Stable Title',
            'category_id' => $category->id,
            'body' => 'A brand new body but exactly the same title.',
            'status' => 'draft',
        ])->assertRedirect(route('dashboard.posts.index'));

        $post->refresh();

        $this->assertSame('stable-title-custom', $post->slug);
        $this->assertSame('A brand new body but exactly the same title.', $post->body);
    }

    public function test_changing_the_title_regenerates_a_slug_that_does_not_collide_with_other_posts(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create();

        $post = Post::factory()->draft()->for($owner)->for($category)->create([
            'title' => 'First Story',
            'slug' => 'first-story',
            'body' => 'Body of the first story for the slug collision test.',
        ]);

        Post::factory()->draft()->for($other)->for($category)->create([
            'title' => 'Shared Title',
            'slug' => 'shared-title',
            'body' => 'Body of another post that already uses the shared title slug.',
        ]);

        $this->actingAs($owner)->put(route('dashboard.posts.update', $post), [
            'title' => 'Shared Title',
            'category_id' => $category->id,
            'body' => 'Updated body for the first story after renaming its title.',
            'status' => 'draft',
        ])->assertRedirect(route('dashboard.posts.index'));

        $post->refresh();

        $this->assertSame('Shared Title', $post->title);
        $this->assertSame('shared-title-2', $post->slug);
    }

    public function test_publishing_unpublishing_and_republishing_handles_publication_dates_correctly(): void
    {
        $this->travelTo(Carbon::parse('2026-05-01 08:00:00'));

        $owner = User::factory()->create();
        $category = Category::factory()->create();

        $post = Post::factory()->draft()->for($owner)->for($category)->create([
            'title' => 'Lifecycle Article',
            'slug' => 'lifecycle-article',
            'body' => 'Lifecycle body content that is long enough for validation.',
        ]);

        $payload = [
            'title' => 'Lifecycle Article',
            'category_id' => $category->id,
            'body' => 'Lifecycle body content that is long enough for validation.',
        ];

        // Draft -> Published records the publication moment.
        $this->actingAs($owner)->put(route('dashboard.posts.update', $post), $payload + ['status' => 'published'])
            ->assertRedirect(route('dashboard.posts.index'));

        $post->refresh();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertSame('2026-05-01 08:00:00', $post->published_at->toDateTimeString());
        $firstPublishedAt = $post->published_at->toDateTimeString();

        $this->travel(3)->days();

        // Editing an already published post keeps its original publication date.
        $this->actingAs($owner)->put(route('dashboard.posts.update', $post), [
            'title' => 'Lifecycle Article',
            'category_id' => $category->id,
            'body' => 'Revised lifecycle body content after three days of edits.',
            'status' => 'published',
        ])->assertRedirect(route('dashboard.posts.index'));

        $post->refresh();
        $this->assertSame($firstPublishedAt, $post->published_at->toDateTimeString());
        $this->assertSame('Revised lifecycle body content after three days of edits.', $post->body);

        $this->travel(1)->day();

        // Published -> Draft clears the publication date and hides the post.
        $this->actingAs($owner)->put(route('dashboard.posts.update', $post), $payload + ['status' => 'draft'])
            ->assertRedirect(route('dashboard.posts.index'));

        $post->refresh();
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);
        $this->get(route('posts.show', $post->slug))->assertNotFound();

        $this->travel(1)->day();

        // Draft -> Published again records the new publication moment.
        $this->actingAs($owner)->put(route('dashboard.posts.update', $post), $payload + ['status' => 'published'])
            ->assertRedirect(route('dashboard.posts.index'));

        $post->refresh();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertSame('2026-05-06 08:00:00', $post->published_at->toDateTimeString());
        $this->assertNotSame($firstPublishedAt, $post->published_at->toDateTimeString());
    }

    public function test_update_validation_errors_leave_the_post_unchanged(): void
    {
        $owner = User::factory()->create();
        $post = Post::factory()->draft()->for($owner)->create([
            'title' => 'Untouched Draft',
            'body' => 'This body should remain exactly as it was written.',
        ]);

        $this->actingAs($owner)
            ->from(route('dashboard.posts.edit', $post))
            ->put(route('dashboard.posts.update', $post), [])
            ->assertSessionHasErrors(['title', 'category_id', 'body', 'status']);

        $this->actingAs($owner)
            ->from(route('dashboard.posts.edit', $post))
            ->put(route('dashboard.posts.update', $post), [
                'title' => 'Invalid Category Attempt',
                'category_id' => 999999,
                'body' => 'A valid body with an invalid category identifier.',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('category_id');

        $post->refresh();

        $this->assertSame('Untouched Draft', $post->title);
        $this->assertSame('This body should remain exactly as it was written.', $post->body);
    }

    public function test_owner_can_delete_their_post_and_related_comments_are_removed_by_the_database(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create();

        $post = Post::factory()->published()->for($owner)->for($category)->create(['title' => 'Post To Be Deleted']);
        $comments = Comment::factory()->count(2)->for($post)->for($other)->create();
        $commentIds = $comments->pluck('id')->all();

        $otherPost = Post::factory()->published()->for($other)->for($category)->create();
        $otherComment = Comment::factory()->for($otherPost)->for($owner)->create();

        $this->actingAs($owner)
            ->delete(route('dashboard.posts.destroy', $post))
            ->assertRedirect(route('dashboard.posts.index'))
            ->assertSessionHas('status', 'Your post has been deleted successfully.');

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertSame(0, Comment::query()->whereIn('id', $commentIds)->count());

        // Unrelated content must be untouched.
        $this->assertDatabaseHas('posts', ['id' => $otherPost->id]);
        $this->assertDatabaseHas('comments', ['id' => $otherComment->id]);
    }

    public function test_users_cannot_edit_or_update_another_users_post(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $categoryA = Category::factory()->create();
        $categoryB = Category::factory()->create();

        $post = Post::factory()->published()->for($owner)->for($categoryA)->create([
            'title' => 'Owned Post',
            'slug' => 'owned-post',
            'body' => 'Original body that must stay unchanged.',
        ]);

        $this->actingAs($intruder)->get(route('dashboard.posts.edit', $post))->assertForbidden();

        $this->actingAs($intruder)->put(route('dashboard.posts.update', $post), [
            'title' => 'Hijacked Title',
            'category_id' => $categoryB->id,
            'body' => 'Hijacked body content that should never be saved.',
            'status' => 'draft',
        ])->assertForbidden();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'user_id' => $owner->id,
            'title' => 'Owned Post',
            'slug' => 'owned-post',
            'body' => 'Original body that must stay unchanged.',
            'category_id' => $categoryA->id,
            'status' => 'published',
        ]);
    }

    public function test_users_cannot_delete_another_users_post(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $post = Post::factory()->published()->for($owner)->create(['title' => 'Protected Post']);
        $comment = Comment::factory()->for($post)->for($intruder)->create();

        $this->actingAs($intruder)
            ->delete(route('dashboard.posts.destroy', $post))
            ->assertForbidden();

        $this->assertDatabaseHas('posts', ['id' => $post->id, 'title' => 'Protected Post']);
        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_drafts_stay_private_on_the_public_site_even_for_their_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $draft = Post::factory()->draft()->for($owner)->create(['title' => 'Strictly Private Draft']);

        // Guests, other users and even the owner get a 404 from the public route.
        $this->get(route('posts.show', $draft->slug))->assertNotFound();

        $this->actingAs($other)->get(route('posts.show', $draft->slug))->assertNotFound();
        $this->actingAs($other)->get(route('dashboard.posts.edit', $draft))->assertForbidden();

        $this->actingAs($owner)->get(route('posts.show', $draft->slug))->assertNotFound();
        $this->actingAs($owner)->get(route('posts.index'))->assertOk()->assertDontSee('Strictly Private Draft');
        $this->actingAs($owner)->get(route('dashboard.posts.edit', $draft))
            ->assertOk()
            ->assertSee('Strictly Private Draft');
    }

    public function test_missing_post_ids_return_404_for_edit_update_and_delete(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard/posts/999999/edit')->assertNotFound();

        $this->actingAs($user)->put('/dashboard/posts/999999', [
            'title' => 'Missing Post',
            'category_id' => Category::factory()->create()->id,
            'body' => 'A body for a post that does not exist in the database.',
            'status' => 'draft',
        ])->assertNotFound();

        $this->actingAs($user)->delete('/dashboard/posts/999999')->assertNotFound();
    }
}
