<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_successfully_creates_user_with_default_role_and_hashed_password(): void
    {
        $response = $this->post('/register', [
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'staff@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('user', $user->role);
        $this->assertNotSame('Password@123', $user->password);
        $this->assertTrue(Hash::check('Password@123', $user->password));
    }

    public function test_registration_ignores_role_param_and_assigns_user_role(): void
    {
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'admin',
        ]);

        $user = User::where('email', 'attacker@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('user', $user->role);
    }

    public function test_registration_validation_errors(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', [
            'name' => 'Test',
            'email' => 'not-an-email',
            'password' => 'Password@123',
            'password_confirmation' => 'mismatch',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->post('/register', [
            'name' => 'Test',
            'email' => 'taken@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ])->assertSessionHasErrors(['email']);
    }

    public function test_login_successfully_and_regenerates_session(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'Secret@123',
            'role' => 'user',
        ]);

        $this->get('/login')->assertStatus(200);
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'Secret@123',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_invalid_login_is_rejected_without_revealing_user_existence(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'Secret@123',
        ]);

        $response = $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $responseMissing = $this->post('/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'WrongPassword',
        ]);

        $responseMissing->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_protected_routes_require_authentication(): void
    {
        $this->get('/courses')->assertRedirect(route('login'));
        $this->get('/courses/create')->assertRedirect(route('login'));
        $this->get('/students')->assertRedirect(route('login'));
        $this->get('/students/create')->assertRedirect(route('login'));
    }

    public function test_logout_invalidates_session_and_blocks_protected_pages(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $oldToken = csrf_token();
        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($oldToken, csrf_token());
        $this->get('/courses')->assertRedirect(route('login'));
        $this->get('/students')->assertRedirect(route('login'));
    }

    public function test_owner_isolation_for_courses(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        $courseA = $userA->courses()->create([
            'name' => 'User A Course',
            'description' => 'Private',
            'duration' => 4,
            'fee' => 100.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $this->actingAs($userB);
        $this->get(route('courses.index'))->assertDontSee('User A Course');
        $this->get(route('courses.show', $courseA))->assertStatus(403);
        $this->get(route('courses.edit', $courseA))->assertStatus(403);
        $this->put(route('courses.update', $courseA), [
            'name' => 'Hacked',
            'duration' => 5,
            'fee' => 200,
            'difficulty' => 'Medium',
            'is_active' => '1',
        ])->assertStatus(403);
        $this->delete(route('courses.destroy', $courseA))->assertStatus(403);
    }

    public function test_admin_seeder_and_admin_full_access(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('Admin@123', $admin->password));

        $regularUser = User::factory()->create(['role' => 'user']);
        $course = $regularUser->courses()->create([
            'name' => 'Staff Course',
            'description' => 'Details',
            'duration' => 6,
            'fee' => 250.00,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        $this->actingAs($admin);
        $this->get(route('courses.index'))->assertStatus(200)->assertSee('Staff Course');
        $this->get(route('courses.show', $course))->assertStatus(200);
        $this->get(route('courses.edit', $course))->assertStatus(200);
        $this->put(route('courses.update', $course), [
            'name' => 'Admin Updated Course',
            'description' => 'Updated',
            'duration' => 8,
            'fee' => 300.00,
            'difficulty' => 'Hard',
            'is_active' => '1',
        ])->assertRedirect(route('courses.show', $course));
        $this->delete(route('courses.destroy', $course))->assertRedirect(route('courses.index'));
    }

    public function test_navbar_renders_links_based_on_auth_state(): void
    {
        $this->get('/login')
            ->assertSee('Register')
            ->assertSee('Login')
            ->assertDontSee('Log Out');

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('students.index'))
            ->assertSee('Courses')
            ->assertSee('Students')
            ->assertSee('Log Out')
            ->assertDontSee('>Register<', false);
    }
}
