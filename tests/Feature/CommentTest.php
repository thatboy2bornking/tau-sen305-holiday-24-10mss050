<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_comment_on_published_posts(): void
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create(['name' => 'Comment Writer']);
        $other = User::factory()->create();
        $post = Post::factory()->published()->for($author)->create(['title' => 'A Post Open For Comments']);

        $response = $this->actingAs($commenter)->post(route('comments.store', $post->slug), [
            'body' => 'This is a thoughtful and relevant comment.',
            // Neither the author nor the post may be overridden by the request.
            'user_id' => $other->id,
            'post_id' => 999999,
        ]);

        $response->assertRedirect(route('posts.show', $post->slug).'#comments')
            ->assertSessionHas('status', 'Your comment has been posted.');

        $comment = Comment::firstOrFail();

        $this->assertSame($post->id, $comment->post_id);
        $this->assertSame($commenter->id, $comment->user_id);
        $this->assertSame('This is a thoughtful and relevant comment.', $comment->body);

        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertSee('This is a thoughtful and relevant comment.')
            ->assertSee('Comment Writer')
            ->assertSee('1 comment');
    }

    public function test_guests_cannot_submit_comments(): void
    {
        $post = Post::factory()->published()->create();

        $this->post(route('comments.store', $post->slug), [
            'body' => 'A guest should not be able to post this comment.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_empty_and_whitespace_only_comments_are_rejected(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();

        $this->actingAs($user)
            ->from(route('posts.show', $post->slug))
            ->post(route('comments.store', $post->slug), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->actingAs($user)
            ->from(route('posts.show', $post->slug))
            ->post(route('comments.store', $post->slug), ['body' => '     '])
            ->assertSessionHasErrors('body');

        $this->actingAs($user)
            ->from(route('posts.show', $post->slug))
            ->post(route('comments.store', $post->slug), ['body' => 'x'])
            ->assertSessionHasErrors('body');

        $this->actingAs($user)
            ->from(route('posts.show', $post->slug))
            ->post(route('comments.store', $post->slug), [])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_validation_errors_are_displayed_and_old_input_is_retained(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->from(route('posts.show', $post->slug))
            ->post(route('comments.store', $post->slug), [
                'body' => str_repeat('a', 1001),
            ]);

        $response->assertOk()
            ->assertSee('Comments may not be longer than 1000 characters.')
            ->assertSee(str_repeat('a', 1001));

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comments_must_not_exceed_the_maximum_length_but_the_boundary_is_accepted(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();

        $this->actingAs($user)
            ->from(route('posts.show', $post->slug))
            ->post(route('comments.store', $post->slug), ['body' => str_repeat('a', 1001)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);

        $this->actingAs($user)
            ->post(route('comments.store', $post->slug), ['body' => str_repeat('a', 1000)])
            ->assertRedirect(route('posts.show', $post->slug).'#comments');

        $this->assertDatabaseCount('comments', 1);
        $this->assertSame(1000, mb_strlen(Comment::firstOrFail()->body));
    }

    public function test_comments_cannot_be_submitted_to_draft_or_future_posts(): void
    {
        $user = User::factory()->create();
        $draft = Post::factory()->draft()->create();
        $future = Post::factory()->published()->create(['published_at' => now()->addDay()]);

        $this->actingAs($user)
            ->post(route('comments.store', $draft->slug), ['body' => 'Trying to comment on a private draft.'])
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('comments.store', $future->slug), ['body' => 'Trying to comment on a scheduled post.'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_commenting_on_a_nonexistent_post_returns_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/posts/this-post-does-not-exist/comments', ['body' => 'A comment for a missing post.'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_post_page_shows_comment_count_and_comments_oldest_first_with_authors_and_dates(): void
    {
        $author = User::factory()->create();
        $firstCommenter = User::factory()->create(['name' => 'First Commenter']);
        $secondCommenter = User::factory()->create(['name' => 'Second Commenter']);
        $post = Post::factory()->published()->for($author)->create();

        $older = Comment::factory()->for($post)->for($firstCommenter)->create([
            'body' => 'The older comment appears first.',
            'created_at' => now()->subDays(2),
        ]);
        $newer = Comment::factory()->for($post)->for($secondCommenter)->create([
            'body' => 'The newer comment appears second.',
            'created_at' => now()->subHour(),
        ]);

        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertSee('Comments')
            ->assertSee('2 comments')
            ->assertSeeInOrder([
                'The older comment appears first.',
                'The newer comment appears second.',
            ])
            ->assertSee($older->created_at->format('M j, Y \a\t g:i a'))
            ->assertSee($newer->created_at->format('M j, Y \a\t g:i a'))
            ->assertSee('Log In to Comment');
    }

    public function test_users_can_delete_their_own_comment_and_the_post_page_refreshes(): void
    {
        $postAuthor = User::factory()->create();
        $commenter = User::factory()->create(['name' => 'Comment Owner']);
        $otherCommenter = User::factory()->create(['name' => 'Other Commenter']);
        $post = Post::factory()->published()->for($postAuthor)->create(['title' => 'A Post With Removable Comments']);

        $own = Comment::factory()->for($post)->for($commenter)->create([
            'body' => 'This comment will be removed by its author.',
        ]);
        $remaining = Comment::factory()->for($post)->for($otherCommenter)->create([
            'body' => 'This comment belongs to someone else and stays.',
        ]);

        // A forged user_id is ignored: ownership is checked against the
        // stored comment and the authenticated session.
        $response = $this->actingAs($commenter)->delete(route('comments.destroy', $own), [
            'user_id' => $otherCommenter->id,
        ]);

        $response->assertRedirect(route('posts.show', $post->slug).'#comments')
            ->assertSessionHas('status', 'Your comment has been deleted.');

        $this->assertDatabaseMissing('comments', ['id' => $own->id]);
        $this->assertDatabaseHas('comments', [
            'id' => $remaining->id,
            'post_id' => $post->id,
            'user_id' => $otherCommenter->id,
        ]);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);

        // The post page reloads with the updated comment list and count.
        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertSee('Your comment has been deleted.')
            ->assertSee('1 comment')
            ->assertDontSee('This comment will be removed by its author.')
            ->assertSee('This comment belongs to someone else and stays.');
    }

    public function test_users_cannot_delete_another_users_comment(): void
    {
        $postAuthor = User::factory()->create();
        $commenter = User::factory()->create(['name' => 'Comment Owner']);
        $intruder = User::factory()->create(['name' => 'Other Signed In User']);
        $post = Post::factory()->published()->for($postAuthor)->create(['title' => 'A Post With Protected Comments']);
        $comment = Comment::factory()->for($post)->for($commenter)->create([
            'body' => 'Only Comment Owner can delete this.',
        ]);

        $response = $this->actingAs($intruder)->delete(route('comments.destroy', $comment), [
            'user_id' => $commenter->id,
        ]);

        $response->assertRedirect(route('posts.show', $post->slug).'#comments')
            ->assertSessionHas('error', 'You can only delete your own comments.');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'Only Comment Owner can delete this.',
        ]);

        // The error flash is shown and the comment is still on the page.
        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertSee('You can only delete your own comments.')
            ->assertSee('Only Comment Owner can delete this.');
    }

    public function test_guests_cannot_delete_comments(): void
    {
        $post = Post::factory()->published()->create();
        $comment = Comment::factory()->for($post)->create([
            'body' => 'A comment that guests must not delete.',
        ]);

        $this->delete(route('comments.destroy', $comment))->assertRedirect(route('login'));

        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_post_page_shows_a_confirmed_delete_form_only_for_the_signed_in_users_own_comments(): void
    {
        $post = Post::factory()->published()->create();
        $first = User::factory()->create(['name' => 'First Commenter']);
        $second = User::factory()->create(['name' => 'Second Commenter']);
        $ownComment = Comment::factory()->for($post)->for($first)->create([
            'body' => 'First commenter owns this comment.',
        ]);
        $otherComment = Comment::factory()->for($post)->for($second)->create([
            'body' => 'Second commenter owns this comment.',
        ]);

        $response = $this->actingAs($first)->get(route('posts.show', $post->slug));

        $response->assertOk()
            ->assertSee(route('comments.destroy', $ownComment), false)
            ->assertDontSee(route('comments.destroy', $otherComment), false)
            ->assertSee('data-confirm="Delete your comment? This cannot be undone."', false)
            ->assertSee('<input type="hidden" name="_method" value="DELETE">', false)
            ->assertSee('<input type="hidden" name="_token"', false)
            ->assertSee('Delete comment');

        // Guests only see the comments; no delete form is rendered for them.
        auth()->logout();

        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertDontSee(route('comments.destroy', $ownComment), false)
            ->assertDontSee(route('comments.destroy', $otherComment), false)
            ->assertDontSee('data-confirm="Delete your comment?', false)
            ->assertDontSee('Delete comment');
    }
}
