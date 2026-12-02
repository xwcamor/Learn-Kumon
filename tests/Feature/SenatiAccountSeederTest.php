<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\KahootDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SenatiAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_senati_catalog_creates_the_teacher_and_all_twenty_student_accounts(): void
    {
        $this->seed(KahootDemoSeeder::class);

        $teacher = User::where('email', 'camorales@senati.pe')->firstOrFail();

        $this->assertSame('admin', $teacher->role);
        $this->assertTrue(Hash::check('1234567891', $teacher->password));

        $student = User::where('email', '1741517@senati.pe')->firstOrFail();

        $this->assertSame('001741517', $student->student_id);
        $this->assertTrue(Hash::check('001741517', $student->password));

        $this->assertSame(21, User::count());
        $this->assertSame(6, Quiz::count());
    }
}
