<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampleQuestionBankTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_contains_forty_six_option_questions(): void
    {
        $this->seed();
        $quiz = \App\Models\Quiz::where('title', 'Evaluación de Sistemas Operativos')->firstOrFail();
        $this->assertSame(40, $quiz->questions()->count());
        foreach ($quiz->questions as $question) {
            $this->assertSame(6, $question->options()->count());
            $this->assertSame(1, $question->options()->where('is_correct', true)->count());
        }
    }

    public function test_integrated_four_course_quiz_has_twenty_questions_and_six_options_each(): void
    {
        $this->seed();
        $this->seed(\Database\Seeders\KahootDemoSeeder::class);

        $quiz = \\App\\Models\\Quiz::where(
            'title',
            'Evaluación integral de TI: Oracle Database, Algoritmos, Sistemas Operativos y Frontend'
        )->firstOrFail();

        $questions = $quiz->questions()->get();
        $this->assertCount(20, $questions);

        $this->assertSame([
            'Algoritmos' => 5,
            'Frontend Developer Web' => 5,
            'Oracle Database' => 5,
            'Sistemas Operativos' => 5,
        ], $questions->countBy('category')->sortKeys()->all());

        foreach ($questions as $question) {
            $this->assertSame(6, $question->options()->count(), $question->question_text);
            $this->assertSame(1, $question->options()->where('is_correct', true)->count(), $question->question_text);
        }
    }
}
