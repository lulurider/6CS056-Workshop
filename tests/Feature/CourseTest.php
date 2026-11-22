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
        $response = $this->get(route('courses.index'));

        $response->assertStatus(200);
        $response->assertSee('No courses found.');
    }

    public function test_courses_create_page_renders(): void
    {
        $response = $this->get(route('courses.create'));

        $response->assertStatus(200);
        $response->assertSee('Create Course');
    }

    public function test_can_create_course_with_valid_data(): void
    {
        $data = [
            'name' => 'PHP for Beginners',
            'description' => 'Learn PHP and Laravel basics.',
            'duration' => 6,
            'fee' => 199.99,
            'difficulty' => 'Easy',
            'is_active' => '1',
        ];

        $response = $this->post(route('courses.store'), $data);

        $response->assertRedirect(route('courses.index'));
        $response->assertSessionHas('success', 'Course PHP for Beginners created successfully!');
        $this->assertDatabaseHas('courses', ['name' => 'PHP for Beginners']);
    }

    public function test_create_course_validation_errors(): void
    {
        $response = $this->post(route('courses.store'), []);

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

        $response = $this->get(route('courses.show', $course));

        $response->assertStatus(200);
        $response->assertSee('Advanced Laravel');
        $response->assertSee('450.00');
        $response->assertSee('Hard');
        $response->assertSee('Yes');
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

        $response = $this->put(route('courses.update', $course), [
            'name' => 'Web Design Pro',
            'description' => 'Updated syllabus',
            'duration' => 5,
            'fee' => 120.00,
            'difficulty' => 'Medium',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('courses.show', $course));
        $response->assertSessionHas('success', 'Course updated successfully!');
        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Web Design Pro',
            'is_active' => 0,
        ]);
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

        $response = $this->delete(route('courses.destroy', $course));

        $response->assertRedirect(route('courses.index'));
        $response->assertSessionHas('success', 'Course deleted successfully!');
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_missing_course_returns_404(): void
    {
        $response = $this->get(route('courses.show', 9999));

        $response->assertStatus(404);
    }
}
