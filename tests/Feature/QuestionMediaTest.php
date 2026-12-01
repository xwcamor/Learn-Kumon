<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_can_store_a_youtube_clip_with_start_and_end_seconds(): void
    {
        $teacher = User::factory()->create();
        $quiz = Quiz::create([
            'user_id' => $teacher->id,
            'title' => 'Multimedia',
            'time_limit_seconds' => 20,
            'randomize_questions' => false,
            'randomize_answers' => false,
            'is_published' => false,
            'is_template' => false,
        ]);

        $this->actingAs($teacher)
            ->post(route('questions.store', $quiz), [
                'category' => 'Video',
                'question_text' => 'Observa el fragmento y responde.',
                'question_type' => 'single_choice',
                'options' => [
                    ['text' => 'Respuesta A'],
                    ['text' => 'Respuesta B'],
                ],
                'correct' => ['0'],
                'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'youtube_start_seconds' => 12,
                'youtube_end_seconds' => 28,
            ])
            ->assertRedirect(route('quizzes.edit', $quiz));

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'youtube_start_seconds' => 12,
            'youtube_end_seconds' => 28,
        ]);
    }
}
