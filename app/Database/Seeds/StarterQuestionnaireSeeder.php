<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class StarterQuestionnaireSeeder extends Seeder
{
    /**
     * @var array<string, list<array{question: string, expected: string, failure: string}>>
     */
    private array $questions = [
        'first_time' => [
            ['question' => 'Are you between 18 and 65 years old?', 'expected' => 'yes', 'failure' => 'deferred'],
            ['question' => 'Do you weigh at least 50kg?', 'expected' => 'yes', 'failure' => 'deferred'],
            ['question' => 'Have you eaten a meal within the last 4 hours?', 'expected' => 'yes', 'failure' => 'needs_review'],
            ['question' => 'Have you had a tattoo or piercing in the last 12 months?', 'expected' => 'no', 'failure' => 'deferred'],
            ['question' => 'Do you have any history of heart disease, cancer, or diabetes?', 'expected' => 'no', 'failure' => 'needs_review'],
            ['question' => 'Have you taken antibiotics in the past 7 days?', 'expected' => 'no', 'failure' => 'deferred'],
            ['question' => 'Are you currently pregnant or breastfeeding?', 'expected' => 'no', 'failure' => 'deferred'],
            ['question' => 'Do you have any history of hepatitis B or C?', 'expected' => 'no', 'failure' => 'deferred'],
        ],
        'regular' => [
            ['question' => 'Has it been at least 90 days since your last donation?', 'expected' => 'yes', 'failure' => 'deferred'],
            ['question' => 'Are you currently feeling well and in good health?', 'expected' => 'yes', 'failure' => 'deferred'],
            ['question' => 'Have you had any vaccinations in the past 4 weeks?', 'expected' => 'no', 'failure' => 'needs_review'],
            ['question' => 'Have you traveled outside the country in the last 12 months?', 'expected' => 'no', 'failure' => 'needs_review'],
            ['question' => 'Have you taken aspirin in the last 72 hours?', 'expected' => 'no', 'failure' => 'needs_review'],
            ['question' => 'Have you had any major surgery in the last 6 months?', 'expected' => 'no', 'failure' => 'deferred'],
        ],
    ];

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        foreach ($this->questions as $donorType => $questions) {
            $questionnaireId = $this->ensureQuestionnaire($donorType, $now);

            foreach ($questions as $index => $question) {
                $exists = $this->db->table('questionnaire_questions')
                    ->select('id')
                    ->where('questionnaire_id', $questionnaireId)
                    ->where('question_text', $question['question'])
                    ->get()
                    ->getRowArray();

                if ($exists !== null) {
                    continue;
                }

                $this->db->table('questionnaire_questions')->insert([
                    'questionnaire_id' => $questionnaireId,
                    'question_text' => $question['question'],
                    'expected_answer' => $question['expected'],
                    'failure_result' => $question['failure'],
                    'is_required' => 1,
                    'sort_order' => $index + 1,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function ensureQuestionnaire(string $donorType, string $now): int
    {
        $existing = $this->db->table('questionnaires')
            ->select('id')
            ->where('donation_type', $donorType)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $this->db->table('questionnaires')->insert([
            'title' => $donorType === 'first_time' ? 'First-time Donor Screening' : 'Regular Donor Screening',
            'donation_type' => $donorType,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }
}
