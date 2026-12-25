<?php

namespace Tests\Feature;

use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class SurveyTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => 'user'], ['display_name' => 'U'])->id,
            'name' => 'Иванов', 'email' => $email, 'password' => 'secret123',
        ]);
    }

    private function question(): SurveyQuestion
    {
        $survey = Survey::create(['title_ru' => 'Питание']);
        $question = SurveyQuestion::create(['survey_id' => $survey->id, 'text_ru' => 'Вкусно?']);
        $question->options()->create(['text_ru' => 'Да']);

        return $question;
    }

    private function answer(SurveyQuestion $question, array $answer = [])
    {
        return $this->postJson('/api/surveys/answers', ['survey_id' => $question->survey_id, 'answers' => [$answer + [
            'question_id' => $question->id, 'option_id' => $question->options()->value('id'),
        ]]]);
    }

    public function test_employee_answers_once(): void
    {
        $question = $this->question();
        Sanctum::actingAs($this->user('a@mmg.kz'));
        $this->getJson('/api/surveys')->assertJsonPath('data.0.is_answered', false);
        $this->answer($question)->assertOk();
        $this->answer($question)->assertStatus(409)->assertJsonPath('message', 'ALREADY_ANSWERED');
        $this->assertDatabaseCount('survey_answers', 1);
        $this->getJson('/api/surveys')->assertJsonPath('data.0.is_answered', true);
        $this->getJson("/api/surveys/{$question->survey_id}")->assertJsonPath('data.is_answered', true);

        Sanctum::actingAs($this->user('b@mmg.kz'));
        $this->getJson('/api/surveys')->assertJsonPath('data.0.is_answered', false);
        $this->answer($question)->assertOk();
    }

    public function test_answers_must_belong_to_the_survey(): void
    {
        $question = $this->question();
        $other = $this->question();
        Sanctum::actingAs($this->user('a@mmg.kz'));
        $this->answer($question, ['question_id' => $other->id])->assertStatus(422);
        $this->answer($question, ['option_id' => $other->options()->value('id')])->assertStatus(422);
        $this->answer($question, ['option_id' => null])->assertStatus(422);
        $this->assertDatabaseCount('survey_answers', 0);
    }
}
