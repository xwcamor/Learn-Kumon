<?php

namespace Tests\\Feature;

use App\\Models\\Quiz;
use App\\Models\\User;
use Database\\Seeders\\KahootDemoSeeder;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Hash;
use Tests\\TestCase;

class DemoAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_creates_admin_teacher_and_twenty_demo_students(): void
    {
        $this->seed(KahootDemoSeeder::class);

        $administrator = User::where('email', 'admin@test.com')->firstOrFail();
        $teacher = User::where('email', 'docente@test.com')->firstOrFail();
        $student = User::where('email', 'estudiante01@test.com')->firstOrFail();

        $this->assertSame('admin', $administrator->role);
        $this->assertSame('teacher', $teacher->role);
        $this->assertSame('9000000001', $student->student_id);
        $this->assertSame('student', $student->role);

        foreach (User::query()->get() as $account) {
            $this->assertStringEndsWith('@test.com', $account->email);
            $this->assertTrue(
                Hash::check('123456789', $account->password),
                'La cuenta ' . $account->email . ' debe usar la contraseña inicial común.'
            );
        }

        $this->assertSame(22, User::count());
        $this->assertSame(22, User::where('email', 'like', '%@test.com')->count());
        $this->assertSame(6, Quiz::where('is_shared', true)->count());
        $this->assertSame(2, Quiz::where('is_template', true)->count());
        $this->assertSame(
            6,
            Quiz::where('user_id', $teacher->id)->where('is_shared', true)->count()
        );
    }
}
