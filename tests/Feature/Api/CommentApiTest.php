<?php

namespace Tests\Feature\Api;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

class CommentApiTest extends ApiTestCase
{
    public function test_authenticated_user_can_comment_on_a_published_post_and_the_author_comes_from_the_token(): void
    {
        $author = User::factory()->create(['name' => 'Ada Author', 'email' => 'ada@example.com']);
        $commenter = User::factory()->create(['name' => 'Chidi Reader', 'email' => 'chidi@example.com']);
        $post = Post::factory()->published()->create([
            'user_id' => $author->id,
            'title' => 'A Published Article',
        ]);
        $token = $this->loginToken($commenter);

        $response = $this->withToken($token)->postJson('/api/v1/posts/'.$post->id.'/comments', [
            'body' => 'This is a thoughtful and useful comment.',
            // These must be ignored: the post comes from the route and the
            // author from the bearer token.
            'user_id' => $author->id,
            'post_id' => 999999,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.body', 'This is a thoughtful and useful comment.')
            ->assertJsonPath('data.author.id', $commenter->id)
            ->assertJsonPath('data.author.name', 'Chidi Reader')
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'body',
                    'author' => ['id', 'name'],
                    'created_at',
                    'updated_at',
                ],
            ]);

        $comment = Comment::query()->findOrFail($response->json('data.id'));

        $this->assertSame($post->id, $comment->post_id);
        $this->assertSame($commenter->id, $comment->user_id);
        $this->assertNotSame($author->id, $comment->user_id);
        $this->assertDatabaseCount('comments', 1);

        // The response is safe JSON: no emails, internal ids or hashes.
        $content = $response->getContent();
        $this->assertStringNotContainsString('ada@example.com', $content);
        $this->assertStringNotContainsString('chidi@example.com', $content);
        $this->assertStringNotContainsString('user_id', $content);
        $this->assertStringNotContainsString('post_id', $content);
        $this->assertStringNotContainsString('password', $content);
        $this->assertStringNotContainsString('remember_token', $content);

        // The comment is now part of the public post detail.
        $detail = $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.comments_count', 1)
            ->assertJsonCount(1, 'data.comments')
            ->assertJsonPath('data.comments.0.id', $comment->id)
            ->assertJsonPath('data.comments.0.body', 'This is a thoughtful and useful comment.')
            ->assertJsonPath('data.comments.0.author.id', $commenter->id)
            ->assertJsonPath('data.comments.0.author.name', 'Chidi Reader');

        $this->assertStringNotContainsString('chidi@example.com', $detail->getContent());

        // And the comment count is reflected in public listings.
        $this->getJson('/api/v1/posts?search='.urlencode('A Published Article'))
            ->assertOk()
            ->assertJsonPath('data.0.comments_count', 1);
    }

    public function test_any_authenticated_user_can_comment_on_another_users_published_post(): void
    {
        $owner = User::factory()->create();
        $reader = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $owner->id]);

        $this->withToken($this->loginToken($reader))
            ->postJson('/api/v1/posts/'.$post->id.'/comments', [
                'body' => 'A comment from a different user.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.author.id', $reader->id);

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $reader->id,
            'body' => 'A comment from a different user.',
        ]);
    }

    public function test_comments_are_listed_oldest_first_on_the_post_detail(): void
    {
        $post = Post::factory()->published()->create();

        $first = Comment::factory()->create(['post_id' => $post->id, 'body' => 'First comment posted.']);
        $second = Comment::factory()->create(['post_id' => $post->id, 'body' => 'Second comment posted.']);
        $third = Comment::factory()->create(['post_id' => $post->id, 'body' => 'Third comment posted.']);

        $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.comments_count', 3)
            ->assertJsonPath('data.comments.0.id', $first->id)
            ->assertJsonPath('data.comments.1.id', $second->id)
            ->assertJsonPath('data.comments.2.id', $third->id);
    }

    public function test_comment_endpoint_requires_a_valid_token(): void
    {
        $post = Post::factory()->published()->create();

        $this->postJson('/api/v1/posts/'.$post->id.'/comments', [
            'body' => 'A comment without a token.',
        ])->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->withToken('not.a.valid.token')
            ->postJson('/api/v1/posts/'.$post->id.'/comments', [
                'body' => 'A comment with a bad token.',
            ])->assertUnauthorized();

        // Even a logged-out token cannot be reused to post comments.
        $user = User::factory()->create();
        $token = $this->loginToken($user);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$post->id.'/comments', [
                'body' => 'A comment with a logged-out token.',
            ])->assertUnauthorized();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_browser_session_cannot_be_used_instead_of_a_jwt_to_comment(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/v1/posts/'.$post->id.'/comments', [
                'body' => 'A comment using only a browser session.',
            ])->assertUnauthorized();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_body_is_validated(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $token = $this->loginToken($user);

        $invalid = [
            'missing body' => [],
            'too short' => ['body' => 'x'],
            'whitespace only' => ['body' => "   \n\t  "],
            'too long' => ['body' => str_repeat('a', 1001)],
            'not a string' => ['body' => ['not', 'a', 'string']],
            'null body' => ['body' => null],
        ];

        foreach ($invalid as $payload) {
            $this->withToken($token)
                ->postJson('/api/v1/posts/'.$post->id.'/comments', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['body']);
        }

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_body_length_boundaries_are_accepted(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->published()->create();
        $token = $this->loginToken($user);

        // Exactly 2 characters is the minimum.
        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$post->id.'/comments', ['body' => 'ok'])
            ->assertCreated()
            ->assertJsonPath('data.body', 'ok');

        // Exactly 1000 characters is the maximum.
        $maxBody = str_repeat('a', 1000);

        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$post->id.'/comments', ['body' => $maxBody])
            ->assertCreated()
            ->assertJsonPath('data.body', $maxBody);

        $this->assertDatabaseCount('comments', 2);
    }

    public function test_comments_are_rejected_on_draft_and_future_scheduled_posts(): void
    {
        $user = User::factory()->create();
        $token = $this->loginToken($user);
        $draft = Post::factory()->draft()->create();
        $future = Post::factory()->create([
            'status' => 'published',
            'published_at' => now()->addDays(3),
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$draft->id.'/comments', ['body' => 'Comment on a draft.'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);

        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$future->id.'/comments', ['body' => 'Comment on a scheduled post.'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);

        // The published-only check runs before validation, so the draft stays
        // hidden even when the payload is invalid.
        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$draft->id.'/comments', ['body' => 'x'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_commenting_on_the_authors_own_draft_is_not_allowed_through_the_public_route(): void
    {
        $author = User::factory()->create();
        $draft = Post::factory()->draft()->create(['user_id' => $author->id]);
        $token = $this->loginToken($author);

        $this->withToken($token)
            ->postJson('/api/v1/posts/'.$draft->id.'/comments', ['body' => 'A note on my own draft.'])
            ->assertNotFound();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_commenting_on_a_missing_post_returns_a_clean_json_404(): void
    {
        $user = User::factory()->create();
        $token = $this->loginToken($user);

        $this->withToken($token)
            ->postJson('/api/v1/posts/999999/comments', ['body' => 'Comment on nothing.'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);

        // A non-numeric path segment is not an ID and does not match the route.
        $this->withToken($token)
            ->postJson('/api/v1/posts/no-such-post/comments', ['body' => 'Comment on nothing.'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_comment_creation_accepts_the_optional_slug_alias_without_conflicting_with_the_id_route(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = Post::factory()->published()->create([
            'user_id' => $author->id,
            'title' => 'Slug Alias Comment Post',
        ]);
        $token = $this->loginToken($reader);

        $this->withToken($token)
            ->postJson('/api/v1/posts/slug/'.$post->slug.'/comments', [
                'body' => 'A comment posted through the slug compatibility alias.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.author.id', $reader->id);

        $this->assertDatabaseHas('comments', [
            'post_id' => $post->id,
            'user_id' => $reader->id,
            'body' => 'A comment posted through the slug compatibility alias.',
        ]);

        // The alias still refuses drafts before validation.
        $draft = Post::factory()->draft()->create(['title' => 'Draft Alias Post', 'slug' => 'draft-alias-post']);

        $this->withToken($token)
            ->postJson('/api/v1/posts/slug/'.$draft->slug.'/comments', ['body' => 'x'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Post not found.']);
    }

    public function test_deleting_a_post_removes_its_comments_and_comment_counts_drop(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $author->id]);
        Comment::factory()->count(2)->create(['post_id' => $post->id]);
        $token = $this->loginToken($author);

        $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.comments_count', 2);

        $this->withToken($token)->deleteJson('/api/v1/posts/'.$post->id)->assertNoContent();

        $this->assertDatabaseCount('comments', 0);
        $this->getJson('/api/v1/posts/'.$post->id)->assertNotFound();
    }

    public function test_author_can_delete_their_own_comment_and_the_post_reflects_it(): void
    {
        $author = User::factory()->create(['name' => 'Ada Author']);
        $commenter = User::factory()->create(['name' => 'Chidi Reader']);
        $post = Post::factory()->published()->create([
            'user_id' => $author->id,
            'title' => 'A Post With Two Comments',
        ]);
        $ownComment = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'This comment will be deleted by its author.',
        ]);
        $remaining = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'body' => 'This comment must remain after the deletion.',
        ]);
        $token = $this->loginToken($commenter);

        // A forged user_id is ignored: ownership comes from the token and
        // the comment's stored user_id, so the author still deletes their own.
        $response = $this->withToken($token)->deleteJson('/api/v1/comments/'.$ownComment->id, [
            'user_id' => $author->id,
            'comment_id' => $remaining->id,
        ]);

        $response->assertNoContent();
        $this->assertSame('', $response->getContent());
        $this->assertDatabaseMissing('comments', ['id' => $ownComment->id]);
        $this->assertDatabaseHas('comments', [
            'id' => $remaining->id,
            'post_id' => $post->id,
            'user_id' => $author->id,
        ]);
        $this->assertDatabaseHas('posts', ['id' => $post->id]);
        $this->assertDatabaseCount('comments', 1);

        // The public post detail refreshes its comment list and count.
        $detail = $this->getJson('/api/v1/posts/'.$post->id)
            ->assertOk()
            ->assertJsonPath('data.comments_count', 1)
            ->assertJsonCount(1, 'data.comments')
            ->assertJsonPath('data.comments.0.id', $remaining->id)
            ->assertJsonPath('data.comments.0.body', 'This comment must remain after the deletion.');

        $this->assertStringNotContainsString('This comment will be deleted by its author.', $detail->getContent());

        // Deleting the same comment again returns a clean JSON 404.
        $this->withToken($token)
            ->deleteJson('/api/v1/comments/'.$ownComment->id)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_user_cannot_delete_another_users_comment_even_on_their_own_post(): void
    {
        $postAuthor = User::factory()->create(['name' => 'Post Author']);
        $commenter = User::factory()->create(['name' => 'Comment Author']);
        $post = Post::factory()->published()->create([
            'user_id' => $postAuthor->id,
            'title' => 'A Post Owned By Someone Else',
        ]);
        $comment = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'Only the comment author may delete this comment.',
        ]);
        $postAuthorToken = $this->loginToken($postAuthor);

        $response = $this->withToken($postAuthorToken)->deleteJson('/api/v1/comments/'.$comment->id, [
            'user_id' => $commenter->id,
            'comment_id' => $comment->id,
        ]);

        $response->assertForbidden()
            ->assertExactJson(['message' => 'This action is unauthorized.']);
        $this->assertStringNotContainsString('trace', $response->getContent());
        $this->assertStringNotContainsString('vendor', $response->getContent());

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'Only the comment author may delete this comment.',
        ]);
    }

    public function test_deleting_a_comment_requires_a_valid_jwt_and_is_not_available_to_browser_sessions(): void
    {
        $commenter = User::factory()->create();
        $postAuthor = User::factory()->create();
        $post = Post::factory()->published()->create(['user_id' => $postAuthor->id]);
        $comment = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'A protected comment that must not be deleted without a JWT.',
        ]);

        $this->deleteJson('/api/v1/comments/'.$comment->id)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);

        $this->withToken('not.a.valid.token')
            ->deleteJson('/api/v1/comments/'.$comment->id)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);

        // Even without an Accept header, the API answers with JSON.
        $this->delete('/api/v1/comments/'.$comment->id)
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'Unauthenticated.']);

        // A browser session cannot be used instead of a bearer token.
        $this->actingAs($commenter, 'web')
            ->deleteJson('/api/v1/comments/'.$comment->id)
            ->assertUnauthorized();

        // A token that has been logged out is rejected too.
        $token = $this->loginToken($commenter);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($token)
            ->deleteJson('/api/v1/comments/'.$comment->id)
            ->assertUnauthorized();

        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_deleting_a_missing_comment_returns_a_clean_json_404(): void
    {
        $user = User::factory()->create();
        $token = $this->loginToken($user);

        $this->withToken($token)
            ->deleteJson('/api/v1/comments/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }
}
