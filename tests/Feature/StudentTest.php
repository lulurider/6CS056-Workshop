<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_index_displays_empty_state(): void
    {
        $response = $this->get('/students');

        $response->assertStatus(200);
        $response->assertSee('No students found.');
    }

    public function test_students_create_page_renders(): void
    {
        $this->get('/students/create')->assertStatus(200)->assertSee('Create Student');
        $this->get('/student/create')->assertStatus(200)->assertSee('Create Student');
    }

    public function test_can_create_student_with_valid_data(): void
    {
        $response = $this->post('/students', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '1234567890',
            'address' => '123 Main St',
            'date_of_birth' => '2000-01-15',
        ]);

        $response->assertRedirect('/students');
        $response->assertSessionHas('success', 'Student John Doe created successfully!');
        $this->assertDatabaseHas('students', ['email' => 'john@example.com']);
    }

    public function test_create_student_validation_errors(): void
    {
        $response = $this->post('/students', []);

        $response->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_can_view_student_details(): void
    {
        $student = Student::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '9876543210',
            'address' => '456 Oak Rd',
            'date_of_birth' => '2000-05-10',
        ]);

        $response = $this->get("/students/{$student->id}");

        $response->assertStatus(200);
        $response->assertSee('Jane Doe');
        $response->assertSee('jane@example.com');
    }

    public function test_can_update_student_keeping_own_email(): void
    {
        $student = Student::create([
            'name' => 'Old Name',
            'email' => 'same@example.com',
            'phone' => '1234567890',
        ]);

        $response = $this->put("/students/{$student->id}", [
            'name' => 'Updated Name',
            'email' => 'same@example.com',
            'phone' => '1234567890',
            'address' => 'New Address',
            'date_of_birth' => '1999-12-31',
        ]);

        $response->assertRedirect("/students/{$student->id}");
        $response->assertSessionHas('success', 'Student updated successfully!');
        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Updated Name']);
    }

    public function test_can_delete_student(): void
    {
        $student = Student::create([
            'name' => 'To Delete',
            'email' => 'delete@example.com',
            'phone' => '1234567890',
        ]);

        $response = $this->delete("/students/{$student->id}");

        $response->assertRedirect('/students');
        $response->assertSessionHas('success', 'Student deleted successfully!');
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_missing_student_returns_404(): void
    {
        $this->get('/students/9999')->assertStatus(404);
    }
}
