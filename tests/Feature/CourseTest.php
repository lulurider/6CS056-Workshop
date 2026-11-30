<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_courses_index_displays_empty_state(): void
    {
        $response = $this->get('/courses');

        $response->assertStatus(200);
        $response->assertSee('No courses found.');
    }

    public function test_courses_create_page_renders(): void
    {
        $this->get('/courses/create')->assertStatus(200)->assertSee('Create Course');
    }

    public function test_can_create_course_with_valid_data(): void
    {
        $response = $this->post('/courses', [
            'name' => 'PHP for Beginners',
            'description' => 'Learn PHP and Laravel basics.',
            'duration' => 6,
            'fee' => 199.99,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/courses');
        $response->assertSessionHas('success', 'Course PHP for Beginners created successfully!');
        $this->assertDatabaseHas('courses', ['name' => 'PHP for Beginners']);
    }

    public function test_create_course_validation_errors(): void
    {
        $response = $this->post('/courses', []);

        $response->assertSessionHasErrors(['name', 'duration', 'fee', 'difficulty']);
    }

    public function test_can_view_course_details(): void
    {
        $course = Course::create([
            'name' => 'Advanced Laravel',
            'description' => 'Deep dive into Laravel architecture.',
            'duration' => 12,
            'fee' => 450.00,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        $response = $this->get("/courses/{$course->id}");

        $response->assertStatus(200);
        $response->assertSee('Advanced Laravel');
        $response->assertSee('450.00');
        $response->assertSee('Hard');
    }

    public function test_can_update_course(): void
    {
        $course = Course::create([
            'name' => 'Web Design',
            'description' => 'HTML, CSS, JS',
            'duration' => 4,
            'fee' => 100.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $response = $this->put("/courses/{$course->id}", [
            'name' => 'Web Design Pro',
            'description' => 'Updated syllabus',
            'duration' => 5,
            'fee' => 120.00,
            'difficulty' => 'Medium',
            'is_active' => '0',
        ]);

        $response->assertRedirect("/courses/{$course->id}");
        $response->assertSessionHas('success', 'Course updated successfully!');
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Web Design Pro', 'is_active' => 0]);
    }

    public function test_can_delete_course(): void
    {
        $course = Course::create([
            'name' => 'Course to Remove',
            'description' => 'Desc',
            'duration' => 2,
            'fee' => 50.00,
            'difficulty' => 'Easy',
            'is_active' => false,
        ]);

        $response = $this->delete("/courses/{$course->id}");

        $response->assertRedirect('/courses');
        $response->assertSessionHas('success', 'Course deleted successfully!');
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_missing_course_returns_404(): void
    {
        $this->get('/courses/9999')->assertStatus(404);
    }
}
