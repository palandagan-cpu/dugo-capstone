<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ScreeningAnswerModel extends Model
{
    protected $table = 'screening_answers';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'screening_submission_id',
        'questionnaire_question_id',
        'answer',
    ];

    public function withQuestions(): self
    {
        return $this->select('screening_answers.screening_submission_id, screening_answers.answer, questionnaire_questions.question_text, questionnaire_questions.expected_answer')
            ->join('questionnaire_questions', 'questionnaire_questions.id = screening_answers.questionnaire_question_id');
    }

    /**
     * Batch-fetch screening answers for multiple submission IDs.
     * Returns answers grouped by screening_submission_id.
     *
     * @param list<int> $submissionIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function forSubmissions(array $submissionIds): array
    {
        if ($submissionIds === []) {
            return [];
        }

        $rows = $this->withQuestions()
            ->whereIn('screening_answers.screening_submission_id', $submissionIds)
            ->orderBy('questionnaire_questions.sort_order', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($rows as $row) {
            $submissionId = (int) $row['screening_submission_id'];
            $grouped[$submissionId][] = $row;
        }

        return $grouped;
    }
}
