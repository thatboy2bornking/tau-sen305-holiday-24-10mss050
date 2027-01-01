<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BlogFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_required_application_tables_and_columns_exist(): void
    {
        foreach (['users', 'categories', 'posts', 'comments'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'email', 'password', 'email_verified_at', 'remember_token', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('categories', [
            'id', 'name', 'slug', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('posts', [
            'id', 'user_id', 'category_id', 'title', 'slug', 'body', 'status', 'published_at', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('comments', [
            'id', 'post_id', 'user_id', 'body', 'created_at', 'updated_at',
        ]));
    }

    public function test_seeders_create_realistic_sample_data_with_valid_relations(): void
    {
        $this->assertSame(6, User::count());
        $this->assertSame(8, Category::count());
        $this->assertSame(18, Post::count());
        $this->assertSame(36, Comment::count());

        $this->assertSame(14, Post::published()->count());
        $this->assertSame(4, Post::draft()->count());

        // Every foreign key resolves to an existing parent record.
        $this->assertSame(0, Post::whereDoesntHave('user')->count());
        $this->assertSame(0, Post::whereDoesntHave('category')->count());
        $this->assertSame(0, Comment::whereDoesntHave('post')->count());
        $this->assertSame(0, Comment::whereDoesntHave('user')->count());

        // Drafts have no publish time; published posts always have one.
        $this->assertSame(0, Post::draft()->whereNotNull('published_at')->count());
        $this->assertSame(0, Post::published()->whereNull('published_at')->count());

        // Seeded comments are written by other users and never have future timestamps.
        $selfComments = Comment::query()
            ->join('posts', 'posts.id', '=', 'comments.post_id')
            ->whereColumn('comments.user_id', 'posts.user_id')
            ->count();
        $this->assertSame(0, $selfComments);
        $this->assertSame(0, Comment::where('created_at', '>', now())->count());

        // Every seeded account is verified and stores a secure password hash.
        $this->assertSame(0, User::whereNull('email_verified_at')->count());

        foreach (User::all() as $user) {
            $this->assertNotSame('password', $user->password);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_seeders_can_run_repeatedly_without_creating_duplicates(): void
    {
        $userIds = User::orderBy('id')->pluck('id')->all();
        $categoryIds = Category::orderBy('id')->pluck('id')->all();
        $postIds = Post::orderBy('id')->pluck('id')->all();
        $commentIds = Comment::orderBy('id')->pluck('id')->all();

        $this->seed();
        $this->seed();

        $this->assertSame(6, User::count());
        $this->assertSame(8, Category::count());
        $this->assertSame(18, Post::count());
        $this->assertSame(36, Comment::count());

        $this->assertSame($userIds, User::orderBy('id')->pluck('id')->all());
        $this->assertSame($categoryIds, Category::orderBy('id')->pluck('id')->all());
        $this->assertSame($postIds, Post::orderBy('id')->pluck('id')->all());
        $this->assertSame($commentIds, Comment::orderBy('id')->pluck('id')->all());
    }

    public function test_factories_create_valid_unique_records(): void
    {
        $categories = Category::factory()->count(5)->create();

        $this->assertCount(5, $categories->unique('name'));
        $this->assertCount(5, $categories->unique('slug'));
        $this->assertSame(0, Category::whereNull('slug')->count());

        $category = Category::factory()->create();
        $author = User::factory()->create();
        $commenter = User::factory()->create();

        $post = Post::factory()
            ->for($author)
            ->for($category)
            ->published()
            ->create();

        $comment = Comment::factory()
            ->for($post)
            ->for($commenter)
            ->create();

        $this->assertTrue($post->user->is($author));
        $this->assertTrue($post->category->is($category));
        $this->assertTrue($comment->post->is($post));
        $this->assertTrue($comment->user->is($commenter));
    }

    public function test_eloquent_relationships_work_in_both_directions(): void
    {
        $post = Post::published()->has('comments')->with(['user', 'category', 'comments.user'])->firstOrFail();

        $this->assertInstanceOf(User::class, $post->user);
        $this->assertInstanceOf(Category::class, $post->category);
        $this->assertTrue($post->user->posts->contains($post));
        $this->assertTrue($post->category->posts->contains($post));
        $this->assertTrue($post->comments->isNotEmpty());

        foreach ($post->comments as $comment) {
            $this->assertInstanceOf(Comment::class, $comment);
            $this->assertTrue($comment->post->is($post));
            $this->assertInstanceOf(User::class, $comment->user);
            $this->assertTrue($comment->user->comments->contains($comment));
        }

        // Check every stored row, not only the single post selected above.
        foreach (Post::with(['user', 'category'])->get() as $storedPost) {
            $this->assertTrue($storedPost->user->posts->contains($storedPost));
            $this->assertTrue($storedPost->category->posts->contains($storedPost));
        }

        foreach (Comment::with(['post', 'user'])->get() as $storedComment) {
            $this->assertTrue($storedComment->post->comments->contains($storedComment));
            $this->assertTrue($storedComment->user->comments->contains($storedComment));
        }
    }

    public function test_published_and_draft_scopes_filter_posts(): void
    {
        $expectedPublished = Post::query()
            ->where('status', PostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->count();

        $expectedDrafts = Post::query()
            ->where('status', PostStatus::Draft)
            ->count();

        $this->assertSame($expectedPublished, Post::published()->count());
        $this->assertSame($expectedDrafts, Post::draft()->count());

        $futurePost = Post::factory()->published()->create([
            'published_at' => now()->addDay(),
        ]);

        $this->assertFalse(Post::published()->whereKey($futurePost->id)->exists());
        $this->assertTrue(Post::whereKey($futurePost->id)->exists());

        $pastPost = Post::factory()->published()->create([
            'published_at' => now()->subMinute(),
        ]);

        $this->assertTrue(Post::published()->whereKey($pastPost->id)->exists());
        $this->assertFalse(Post::draft()->whereKey($pastPost->id)->exists());
    }

    public function test_post_defaults_casts_and_url_friendly_slugs_work(): void
    {
        $author = User::firstOrFail();
        $category = Category::firstOrFail();

        $post = Post::create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'A Fresh Post About Testing',
            'slug' => '',
            'body' => 'A body written by the test suite.',
        ]);

        $post->refresh();

        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->published_at);
        $this->assertSame('a-fresh-post-about-testing', $post->slug);

        $published = Post::published()->firstOrFail();

        $this->assertSame(PostStatus::Published, $published->status);
        $this->assertInstanceOf(Carbon::class, $published->published_at);

        $draft = Post::draft()->firstOrFail();

        $this->assertSame(PostStatus::Draft, $draft->status);
        $this->assertNull($draft->published_at);

        $category = Category::create([
            'name' => 'Web Development',
            'slug' => '',
        ]);

        $this->assertSame('web-development', $category->slug);
    }

    public function test_mass_assignment_and_serialization_protection_are_active(): void
    {
        $user = User::firstOrFail();
        $originalVerifiedAt = $user->email_verified_at->toDateTimeString();
        $originalRememberToken = $user->remember_token;
        $originalId = $user->id;

        $user->fill([
            'id' => 999999,
            'name' => 'Updated Display Name',
            'email_verified_at' => now()->addYear(),
            'remember_token' => 'injected-token',
        ]);

        $this->assertSame($originalId, $user->id);
        $this->assertSame('Updated Display Name', $user->name);
        $this->assertSame($originalVerifiedAt, $user->email_verified_at->toDateTimeString());
        $this->assertSame($originalRememberToken, $user->remember_token);

        $serialized = $user->toArray();

        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);

        $post = Post::firstOrFail();
        $originalPostId = $post->id;

        $post->fill(['id' => 888888]);

        $this->assertSame($originalPostId, $post->id);
    }

    public function test_passwords_are_hashed_automatically_on_the_user_model(): void
    {
        $user = User::create([
            'name' => 'Password Check User',
            'email' => 'password.check@example.test',
            'password' => 'secret-development-password',
        ]);

        $user->refresh();

        $this->assertNotSame('secret-development-password', $user->password);
        $this->assertTrue(Hash::check('secret-development-password', $user->password));
    }

    public function test_unique_email_category_and_post_constraints_are_enforced_by_mysql(): void
    {
        $user = User::firstOrFail();

        try {
            DB::table('users')->insert([
                'name' => 'Duplicate Email',
                'email' => $user->email,
                'password' => 'hashed-placeholder',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Duplicate user emails should be rejected by the unique index.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('duplicate', strtolower($exception->getMessage()));
        }

        $category = Category::firstOrFail();

        try {
            DB::table('categories')->insert([
                'name' => 'Another Category Name',
                'slug' => $category->slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Duplicate category slugs should be rejected by the unique index.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('duplicate', strtolower($exception->getMessage()));
        }

        try {
            DB::table('categories')->insert([
                'name' => $category->name,
                'slug' => 'a-different-slug',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Duplicate category names should be rejected by the unique index.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('duplicate', strtolower($exception->getMessage()));
        }

        $post = Post::firstOrFail();

        try {
            Post::factory()->create(['slug' => $post->slug]);
            $this->fail('Duplicate post slugs should be rejected by the unique index.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('duplicate', strtolower($exception->getMessage()));
        }
    }

    public function test_foreign_key_constraints_reject_orphan_records(): void
    {
        $user = User::firstOrFail();
        $category = Category::firstOrFail();
        $post = Post::firstOrFail();

        $attempts = [
            'post with missing author' => fn () => DB::table('posts')->insert([
                'user_id' => 999999,
                'category_id' => $category->id,
                'title' => 'Missing Author Post',
                'slug' => 'missing-author-post',
                'body' => 'Body text',
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'post with missing category' => fn () => DB::table('posts')->insert([
                'user_id' => $user->id,
                'category_id' => 999999,
                'title' => 'Missing Category Post',
                'slug' => 'missing-category-post',
                'body' => 'Body text',
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'comment with missing post' => fn () => DB::table('comments')->insert([
                'post_id' => 999999,
                'user_id' => $user->id,
                'body' => 'Orphan comment',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
            'comment with missing author' => fn () => DB::table('comments')->insert([
                'post_id' => $post->id,
                'user_id' => 999999,
                'body' => 'Orphan comment',
                'created_at' => now(),
                'updated_at' => now(),
            ]),
        ];

        foreach ($attempts as $description => $attempt) {
            try {
                $attempt();
                $this->fail("The database accepted an invalid record: {$description}.");
            } catch (QueryException $exception) {
                $this->assertStringContainsString(
                    'foreign key',
                    strtolower($exception->getMessage()),
                    "Unexpected database error for: {$description}",
                );
            }
        }
    }

    public function test_status_column_only_accepts_draft_or_published(): void
    {
        $post = Post::firstOrFail();
        $originalStatus = $post->status;

        try {
            DB::table('posts')->where('id', $post->id)->update(['status' => 'archived']);
            $this->fail('The database should reject a status outside draft and published.');
        } catch (QueryException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        // The rejected update must not have changed the stored row.
        $this->assertSame($originalStatus, $post->fresh()->status);

        foreach (Post::all() as $storedPost) {
            $this->assertContains($storedPost->status, [PostStatus::Draft, PostStatus::Published]);
        }
    }

    public function test_deleting_a_post_cascades_to_its_comments(): void
    {
        $post = Post::published()->has('comments')->firstOrFail();
        $commentIds = $post->comments->pluck('id');

        $post->delete();

        $this->assertSame(0, Comment::whereIn('id', $commentIds)->count());
    }

    public function test_deleting_a_category_with_posts_is_restricted(): void
    {
        $category = Category::has('posts')->firstOrFail();

        try {
            $category->delete();
            $this->fail('A category with posts should not be deletable.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('foreign key', strtolower($exception->getMessage()));
        }

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_deleting_a_user_cascades_to_their_posts_and_comments(): void
    {
        $user = User::has('posts')->has('comments')->firstOrFail();
        $postIds = $user->posts()->pluck('id')->all();
        $commentIds = Comment::query()
            ->where('user_id', $user->id)
            ->orWhereIn('post_id', $postIds)
            ->pluck('id')
            ->all();

        $this->assertNotEmpty($postIds);
        $this->assertNotEmpty($commentIds);

        $user->delete();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertSame(0, Post::whereIn('id', $postIds)->count());
        $this->assertSame(0, Comment::whereIn('id', $commentIds)->count());
    }

    public function test_api_health_endpoint_responds_with_json(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'application' => config('app.name'),
                'status' => 'ok',
            ]);

        $this->assertStringContainsString('api/health', route('api.health'));
    }
}
