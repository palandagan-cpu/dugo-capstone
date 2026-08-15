<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class QuestionnaireQuestionModel extends Model
{
    protected $table = 'questionnaire_questions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'questionnaire_id',
        'question_text',
        'expected_answer',
        'failure_result',
        'is_required',
        'sort_order',
        'is_active',
    ];

    public function activeForQuestionnaire(int $questionnaireId): self
    {
        return $this->where('questionnaire_id', $questionnaireId)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC');
    }
}
