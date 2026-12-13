<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    private function actingUser(): User
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        return $user;
    }

    public function test_students_index_displays_empty_state(): void
    {
        $this->actingUser();

        $response = $this->get(route('students.index'));

        $response->assertStatus(200);
        $response->assertSee('No students found.');
        $response->assertSee('Training Institute');
    }

    public function test_students_create_page_renders(): void
    {
        $this->actingUser();

        $response = $this->get(route('students.create'));

        $response->assertStatus(200);
        $response->assertSee('Create Student');
    }

    public function test_can_create_student_with_valid_data(): void
    {
        $this->actingUser();

        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '1234567890',
            'address' => '123 Main St',
            'date_of_birth' => '2000-01-15',
        ];

        $response = $this->post(route('students.store'), $data);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success', 'Student John Doe created successfully!');
        $this->assertDatabaseHas('students', ['email' => 'john@example.com']);
    }

    public function test_create_student_validation_errors(): void
    {
        $this->actingUser();

        $response = $this->post(route('students.store'), []);

        $response->assertSessionHasErrors(['name', 'email', 'phone']);
    }

    public function test_cannot_create_student_with_duplicate_email(): void
    {
        $this->actingUser();

        Student::create([
            'name' => 'Existing Student',
            'email' => 'duplicate@example.com',
            'phone' => '1111111111',
        ]);

        $response = $this->post(route('students.store'), [
            'name' => 'New Student',
            'email' => 'duplicate@example.com',
            'phone' => '2222222222',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_can_view_student_details_and_age_accessor(): void
    {
        $this->actingUser();

        $student = Student::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'phone' => '9876543210',
            'address' => '456 Oak Rd',
            'date_of_birth' => '2000-05-10',
        ]);

        $response = $this->get(route('students.show', $student));

        $response->assertStatus(200);
        $response->assertSee('Jane Doe');
        $response->assertSee('jane@example.com');
        $response->assertSee('10 May 2000');
        $this->assertNotNull($student->age);
    }

    public function test_any_authenticated_user_can_update_and_delete_shared_students(): void
    {
        $this->actingUser();

        $student = Student::create([
            'name' => 'Old Name',
            'email' => 'same@example.com',
            'phone' => '1234567890',
        ]);

        $response = $this->put(route('students.update', $student), [
            'name' => 'Updated Name',
            'email' => 'same@example.com',
            'phone' => '1234567890',
            'address' => 'New Address',
            'date_of_birth' => '1999-12-31',
        ]);

        $response->assertRedirect(route('students.show', $student));
        $response->assertSessionHas('success', 'Student updated successfully!');

        $this->actingUser();
        $deleteResponse = $this->delete(route('students.destroy', $student));
        $deleteResponse->assertRedirect(route('students.index'));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_missing_student_returns_404(): void
    {
        $this->actingUser();

        $this->get(route('students.show', 9999))->assertStatus(404);
    }

    public function test_student_data_supports_search_and_pagination(): void
    {
        $this->actingUser();

        for ($i = 1; $i <= 12; $i++) {
            Student::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@example.com",
                'phone' => "555000{$i}",
            ]);
        }
        Student::create([
            'name' => 'John Smith',
            'email' => 'john@example.com',
            'phone' => '5551234567',
        ]);

        $this->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJson([
                'current_page' => 1,
                'last_page' => 2,
            ]);

        $this->getJson(route('students.data', ['search' => 'john', 'page' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment([
                'name' => 'John Smith',
                'email' => 'john@example.com',
            ]);
    }
}
