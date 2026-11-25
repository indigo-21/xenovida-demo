<?php

namespace Tests\Unit;

use App\Services\QuestionnaireService;
use App\Support\Questionnaires\QuestionnaireDefinitions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuestionnaireScoringTest extends TestCase
{
    public function test_diet_has_27_questions_and_text_questions_are_unscored(): void
    {
        $questions = collect((new QuestionnaireService)->questions(QuestionnaireDefinitions::get('diet')));

        $this->assertCount(27, $questions);
        $this->assertSame('textarea', $questions->firstWhere('key', 'q16')['type']);
        $this->assertSame('textarea', $questions->firstWhere('key', 'q27')['type']);
        $this->assertSame('checkbox', $questions->firstWhere('key', 'q19')['type']);
    }

    public function test_diet_scores_are_averages_and_total_is_their_sum(): void
    {
        // Q1 "0" => 4/4/0, Q2 "No" => 4/0/4
        $scores = (new QuestionnaireService)->scoreDiet(['q1' => '3', 'q2' => '1']);

        $this->assertSame(4.0, $scores['diet']);
        $this->assertSame(2.0, $scores['carbohydrate']);
        $this->assertSame(2.0, $scores['inflammation']);
        $this->assertSame(8.0, $scores['total']);
        $this->assertSame(2, $scores['answered']);
    }

    public function test_multi_select_question_contributes_the_mean_of_its_choices_without_a_two_choice_limit(): void
    {
        // Q19: olive oil (3/0/2), butter (3/0/2), coconut oil/ghee (4/0/2) => mean diet 3.33
        $scores = (new QuestionnaireService)->scoreDiet(['q19' => ['1', '2', '4']]);

        $this->assertSame(3.33, $scores['diet']);
        $this->assertSame(2.0, $scores['inflammation']);
    }

    public function test_free_text_answers_are_ignored_by_scoring(): void
    {
        $scores = (new QuestionnaireService)->scoreDiet(['q16' => 'chocolate', 'q27' => 'lactose intolerant']);

        $this->assertSame(0, $scores['answered']);
        $this->assertSame(0.0, $scores['total']);
    }

    #[DataProvider('paiProvider')]
    public function test_physical_activity_index_matrix(int $work, int $cycling, int $gym, string $expected): void
    {
        $result = (new QuestionnaireService)->scoreGppaq([
            'work_activity' => (string) $work, 'cycling_hours' => (string) $cycling, 'gym_hours' => (string) $gym,
        ]);

        $this->assertSame($expected, $result['pai']);
    }

    public static function paiProvider(): array
    {
        return [
            'sitting, no exercise' => [1, 0, 0, 'Inactive'],
            'sitting, under 1h' => [1, 1, 0, 'Moderately Inactive'],
            'standing, 1-3h (best of cycling/gym)' => [2, 0, 2, 'Moderately Active'],
            'not employed, 3h+' => [0, 3, 1, 'Active'],
            'physical job, no exercise' => [3, 0, 0, 'Moderately Active'],
            'physical job, under 1h' => [3, 1, 0, 'Active'],
            'vigorous job, no exercise' => [4, 0, 0, 'Active'],
        ];
    }

    public function test_conditional_questions_follow_their_show_if_rule(): void
    {
        $service = new QuestionnaireService;
        $q = collect($service->questions(QuestionnaireDefinitions::get('ghlq')));

        $reason = $q->firstWhere('key', 'general_health_reason');
        $this->assertFalse($service->isVisible($reason, ['general_health' => 'very_good']));
        $this->assertTrue($service->isVisible($reason, ['general_health' => 'poor']));
        $this->assertTrue($service->isVisible($reason, ['general_health' => 'fairly_poor']));

        $detail = $q->firstWhere('key', 'goal_health_issues_detail');
        $this->assertFalse($service->isVisible($detail, ['goals' => ['energy' => '1']]));
        $this->assertTrue($service->isVisible($detail, ['goals' => ['health_issues' => '2']]));

        $medication = $q->firstWhere('key', 'mh_bp_you_medication');
        $this->assertTrue($service->isVisible($medication, ['mh_bp_you' => 'yes']));
        $this->assertFalse($service->isVisible($medication, ['mh_bp_you' => 'dont_know']));
    }
}
