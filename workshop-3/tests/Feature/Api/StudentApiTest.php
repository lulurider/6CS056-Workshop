<?php

namespace Tests\Feature\Api;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_students(): void
    {
        Student::create([
            'name' => 'Alice Smith',
            'email' => 'alice@example.com',
            'phone' => '1234567890',
            'address' => '10 Park Ave',
            'date_of_birth' => '2000-01-01',
        ]);

        $response = $this->getJson('/api/students');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'name' => 'Alice Smith',
                'email' => 'alice@example.com',
                'date_of_birth' => '2000-01-01',
            ])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email', 'phone', 'address', 'date_of_birth', 'age'],
                ],
            ]);
    }

    public function test_can_create_student_and_returns_201(): void
    {
        $response = $this->postJson('/api/students', [
            'name' => 'Bob Builder',
            'email' => 'bob@example.com',
            'phone' => '9876543210',
            'address' => '22 Baker St',
            'date_of_birth' => '2001-06-15',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Bob Builder')
            ->assertJsonPath('data.email', 'bob@example.com');

        $this->assertDatabaseHas('students', ['email' => 'bob@example.com']);
    }

    public function test_create_student_validation_returns_422(): void
    {
        $response = $this->postJson('/api/students', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone']);
    }

    public function test_duplicate_email_validation_returns_422(): void
    {
        Student::create([
            'name' => 'First Student',
            'email' => 'dup@example.com',
            'phone' => '1111111111',
        ]);

        $response = $this->postJson('/api/students', [
            'name' => 'Second Student',
            'email' => 'dup@example.com',
            'phone' => '2222222222',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_can_show_student(): void
    {
        $student = Student::create([
            'name' => 'Charlie',
            'email' => 'charlie@example.com',
            'phone' => '5555555555',
            'date_of_birth' => '1998-03-20',
        ]);

        $response = $this->getJson("/api/students/{$student->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.name', 'Charlie')
            ->assertJsonPath('data.date_of_birth', '1998-03-20');
    }

    public function test_missing_student_returns_404_json(): void
    {
        $this->getJson('/api/students/9999')->assertStatus(404);
    }

    public function test_can_update_student_keeping_own_email(): void
    {
        $student = Student::create([
            'name' => 'Original Name',
            'email' => 'keep@example.com',
            'phone' => '1234567890',
        ]);

        $response = $this->putJson("/api/students/{$student->id}", [
            'name' => 'Updated Name',
            'email' => 'keep@example.com',
            'phone' => '0987654321',
            'address' => 'Updated Address',
            'date_of_birth' => '1999-11-11',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone', '0987654321');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Updated Name']);
    }

    public function test_can_delete_student_and_returns_204(): void
    {
        $student = Student::create([
            'name' => 'Delete Me',
            'email' => 'deleteme@example.com',
            'phone' => '1234567890',
        ]);

        $response = $this->deleteJson("/api/students/{$student->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }
}
