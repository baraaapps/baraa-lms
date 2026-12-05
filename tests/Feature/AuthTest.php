<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_returns_200(): void
    {
        $this->get('/login')->assertOk()->assertSee('تسجيل الدخول');
    }

    public function test_register_page_returns_200(): void
    {
        $this->get('/register')->assertOk()->assertSee('إنشاء حساب');
    }

    public function test_student_login_redirects_to_home(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('lms.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_instructor_login_redirects_to_instructor_dashboard(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor']);

        $this->post('/login', [
            'email' => $instructor->email,
            'password' => 'password',
        ])->assertRedirect(route('instructor.dashboard'));
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_redirects_to_home(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('lms.home'));

        $this->assertGuest();
    }

    public function test_guest_is_redirected_from_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_student_gets_403_on_admin(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get('/admin')->assertForbidden();
    }

    public function test_instructor_gets_403_on_admin(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor']);

        $this->actingAs($instructor)->get('/admin')->assertForbidden();
    }

    public function test_student_gets_403_on_instructor_area(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get('/instructor')->assertForbidden();
    }

    public function test_admin_can_open_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('لوحة التحكم');
    }

    public function test_register_creates_student_and_logs_in(): void
    {
        $this->post('/register', [
            'name' => 'طالب جديد',
            'email' => 'newstudent@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('lms.home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'newstudent@example.com',
            'role' => 'student',
        ]);
    }

    public function test_role_helpers(): void
    {
        $this->assertTrue(User::factory()->make(['role' => 'admin'])->isAdmin());
        $this->assertTrue(User::factory()->make(['role' => 'instructor'])->isInstructor());
        $this->assertTrue(User::factory()->make(['role' => 'student'])->isStudent());
        $this->assertFalse(User::factory()->make(['role' => 'student'])->isAdmin());
    }
}
