<?php

namespace Tests\Feature\Api;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_courses(): void
    {
        Course::create([
            'name' => 'Laravel API',
            'description' => 'Building REST APIs',
            'duration' => 8,
            'fee' => 299.50,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/courses');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Laravel API',
                'duration' => 8,
                'difficulty' => 'Medium',
                'is_active' => true,
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'description', 'duration', 'fee', 'difficulty', 'is_active'],
                ],
            ]);
    }

    public function test_can_create_course_and_returns_201(): void
    {
        $response = $this->postJson('/api/courses', [
            'name' => 'Database Design',
            'description' => 'SQL and normalization',
            'duration' => 6,
            'fee' => 150.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Database Design')
            ->assertJsonPath('data.difficulty', 'Easy');

        $this->assertDatabaseHas('courses', ['name' => 'Database Design']);
    }

    public function test_create_course_validation_returns_422(): void
    {
        $response = $this->postJson('/api/courses', [
            'difficulty' => 'Extreme',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'duration', 'fee', 'difficulty']);
    }

    public function test_can_show_course(): void
    {
        $course = Course::create([
            'name' => 'Full Stack Web',
            'description' => 'Complete course',
            'duration' => 10,
            'fee' => 500.00,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/courses/{$course->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $course->id)
            ->assertJsonPath('data.name', 'Full Stack Web');
    }

    public function test_missing_course_returns_404_json(): void
    {
        $this->getJson('/api/courses/9999')->assertStatus(404);
    }

    public function test_can_update_course(): void
    {
        $course = Course::create([
            'name' => 'Intro PHP',
            'description' => 'Basics',
            'duration' => 4,
            'fee' => 99.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $response = $this->putJson("/api/courses/{$course->id}", [
            'name' => 'Advanced PHP',
            'description' => 'Deep dive',
            'duration' => 8,
            'fee' => 199.00,
            'difficulty' => 'Hard',
            'is_active' => false,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Advanced PHP')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Advanced PHP', 'is_active' => 0]);
    }

    public function test_can_delete_course_and_returns_204(): void
    {
        $course = Course::create([
            'name' => 'Temporary Course',
            'description' => 'Will delete',
            'duration' => 2,
            'fee' => 50.00,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $response = $this->deleteJson("/api/courses/{$course->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }
}
