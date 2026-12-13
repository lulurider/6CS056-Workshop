<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_courses_index_displays_empty_state(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->get(route('courses.index'));

        $response->assertStatus(200);
        $response->assertSee('No courses found.');
    }

    public function test_courses_create_page_renders(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->get(route('courses.create'));

        $response->assertStatus(200);
        $response->assertSee('Create Course');
    }

    public function test_can_create_course_with_valid_data_and_sets_owner_user_id(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->post(route('courses.store'), [
            'name' => 'PHP for Beginners',
            'description' => 'Learn PHP and Laravel basics.',
            'duration' => 6,
            'fee' => 199.99,
            'difficulty' => 'Easy',
            'is_active' => '1',
            'user_id' => 999,
        ]);

        $response->assertRedirect(route('courses.index'));
        $response->assertSessionHas('success', 'Course PHP for Beginners created successfully!');
        $this->assertDatabaseHas('courses', [
            'name' => 'PHP for Beginners',
            'user_id' => $user->id,
        ]);
    }

    public function test_create_course_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->post(route('courses.store'), []);

        $response->assertSessionHasErrors(['name', 'duration', 'fee', 'difficulty']);
    }

    public function test_owner_can_view_update_and_delete_own_course(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $course = $user->courses()->create([
            'name' => 'Web Design',
            'description' => 'HTML, CSS, JS',
            'duration' => 4,
            'fee' => 100.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $this->get(route('courses.show', $course))
            ->assertStatus(200)
            ->assertSee('Web Design');

        $this->put(route('courses.update', $course), [
            'name' => 'Web Design Pro',
            'description' => 'Updated syllabus',
            'duration' => 5,
            'fee' => 120.00,
            'difficulty' => 'Medium',
            'is_active' => '0',
        ])->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Web Design Pro',
            'is_active' => 0,
        ]);

        $this->delete(route('courses.destroy', $course))
            ->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_missing_course_returns_404(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $this->get(route('courses.show', 9999))->assertStatus(404);
    }

    public function test_user_can_search_only_owned_courses(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $owned = $user->courses()->create([
            'name' => 'Laravel Fundamentals',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
        ]);
        $otherUser->courses()->create([
            'name' => 'Laravel Advanced',
            'duration' => 6,
            'fee' => 200,
            'difficulty' => 'Hard',
        ]);

        $this->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['id' => $owned->id]);
    }

    public function test_admin_can_search_all_courses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($admin);

        $user->courses()->create([
            'name' => 'PHP Masterclass',
            'duration' => 8,
            'fee' => 300,
            'difficulty' => 'Medium',
        ]);

        $this->getJson(route('courses.search', ['search' => 'PHP']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'PHP Masterclass']);
    }
}
