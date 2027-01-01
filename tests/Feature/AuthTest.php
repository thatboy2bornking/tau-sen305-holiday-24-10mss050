<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_can_be_displayed(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('Confirm password');
    }

    public function test_new_users_can_register_and_are_signed_in(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'New Student Writer',
            'email' => 'New.Student@Example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $this->assertAuthenticated();

        $user = User::where('email', 'new.student@example.com')->firstOrFail();

        $this->assertSame('New Student Writer', $user->name);
        $this->assertNotSame('Password123', $user->password);
        $this->assertTrue(Hash::check('Password123', $user->password));
        $this->assertSame($user->id, auth()->id());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome back, New Student Writer');
    }

    public function test_registration_rejects_empty_fields_and_weak_passwords(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Weak Password User',
                'email' => 'weak@example.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Letters Only User',
                'email' => 'letters@example.com',
                'password' => 'onlyletters',
                'password_confirmation' => 'onlyletters',
            ])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_mismatched_confirmation_and_duplicate_or_invalid_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Mismatch User',
                'email' => 'mismatch@example.com',
                'password' => 'Password123',
                'password_confirmation' => 'Password456',
            ])
            ->assertSessionHasErrors('password');

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Duplicate User',
                'email' => 'TAKEN@example.com',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])
            ->assertSessionHasErrors('email');

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Invalid Email User',
                'email' => 'not-an-email',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_form_retains_old_input_and_displays_errors_after_failure(): void
    {
        $response = $this->followingRedirects()
            ->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Kept Input Name',
                'email' => 'kept.input@example.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $response->assertOk()
            ->assertSee('Kept Input Name')
            ->assertSee('kept.input@example.com')
            ->assertSee('The password field must be at least 8 characters.');

        $this->assertGuest();
    }

    public function test_login_page_can_be_displayed(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Sign In');
    }

    public function test_users_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'login.user@example.com',
            'password' => 'Password123',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'Login.User@Example.com',
            'password' => 'Password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))->assertOk()->assertSee($user->name);
    }

    public function test_login_is_rejected_with_an_invalid_password_or_unknown_email(): void
    {
        $user = User::factory()->create([
            'email' => 'login.user@example.com',
            'password' => 'Password123',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'WrongPassword123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'nobody@example.com',
                'password' => 'Password123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'throttled@example.com',
            'password' => 'Password123',
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => $user->email,
                    'password' => 'WrongPassword123',
                ])
                ->assertSessionHasErrors('email');
        }

        // Even the correct password is rejected once the limit is reached.
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'Password123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('status', 'You have been signed out successfully.');

        $this->assertGuest();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guests_cannot_access_any_protected_dashboard_route(): void
    {
        $owner = User::factory()->create();
        $post = Post::factory()->published()->for($owner)->create();

        $protectedGetRoutes = [
            route('dashboard'),
            route('dashboard.posts.index'),
            route('dashboard.posts.create'),
            route('dashboard.posts.edit', $post),
        ];

        foreach ($protectedGetRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post(route('dashboard.posts.store'), [
            'title' => 'Guest Attempt',
            'category_id' => $post->category_id,
            'body' => 'A guest should never be able to create this post.',
            'status' => 'published',
        ])->assertRedirect(route('login'));

        $this->put(route('dashboard.posts.update', $post), [
            'title' => 'Guest Update Attempt',
            'category_id' => $post->category_id,
            'body' => 'A guest should never be able to update this post.',
            'status' => 'draft',
        ])->assertRedirect(route('login'));

        $this->delete(route('dashboard.posts.destroy', $post))->assertRedirect(route('login'));

        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => $post->title,
            'user_id' => $owner->id,
        ]);
    }

    public function test_authenticated_users_are_redirected_away_from_guest_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect(route('dashboard'));
        $this->actingAs($user)->get(route('register'))->assertRedirect(route('dashboard'));
    }
}
