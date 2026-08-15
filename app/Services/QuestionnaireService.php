<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\QuestionnaireModel;
use App\Models\QuestionnaireQuestionModel;

class QuestionnaireService
{
    private QuestionnaireModel $questionnaires;
    private QuestionnaireQuestionModel $questions;

    public function __construct(
        ?QuestionnaireModel $questionnaires = null,
        ?QuestionnaireQuestionModel $questions = null,
    ) {
        $this->questionnaires = $questionnaires ?? new QuestionnaireModel();
        $this->questions = $questions ?? new QuestionnaireQuestionModel();
    }

    /**
     * @return array<string, array{questionnaire: array<string, mixed>, questions: list<array<string, mixed>>}>
     */
    public function sets(): array
    {
        $sets = [];

        foreach (['first_time', 'regular'] as $donationType) {
            $questionnaire = $this->activeQuestionnaire($donationType);
            $sets[$donationType] = [
                'questionnaire' => $questionnaire,
                'questions' => $this->questions
                    ->where('questionnaire_id', (int) $questionnaire['id'])
                    ->orderBy('sort_order', 'ASC')
                    ->orderBy('id', 'ASC')
                    ->findAll(),
            ];
        }

        return $sets;
    }

    public function addQuestion(
        string $donationType,
        string $questionText,
        string $expectedAnswer,
        string $failureResult,
    ): void {
        $questionnaire = $this->activeQuestionnaire($donationType);

        $this->questions->insert([
            'questionnaire_id' => (int) $questionnaire['id'],
            'question_text' => $questionText,
            'expected_answer' => $expectedAnswer,
            'failure_result' => $failureResult,
            'is_required' => 1,
            'sort_order' => $this->nextSortOrder((int) $questionnaire['id']),
            'is_active' => 1,
        ]);
    }

    public function updateQuestion(
        int $questionId,
        string $questionText,
        string $expectedAnswer,
        string $failureResult,
        int $sortOrder,
        bool $isRequired,
        bool $isActive,
    ): void {
        $this->questions->update($questionId, [
            'question_text' => $questionText,
            'expected_answer' => $expectedAnswer,
            'failure_result' => $failureResult,
            'sort_order' => $sortOrder,
            'is_required' => $isRequired ? 1 : 0,
            'is_active' => $isActive ? 1 : 0,
        ]);
    }

    public function deleteQuestion(int $questionId): void
    {
        $this->questions->delete($questionId);
    }

    public function findQuestion(int $questionId): ?array
    {
        return $this->questions->find($questionId);
    }

    /**
     * @return array<string, mixed>
     */
    private function activeQuestionnaire(string $donationType): array
    {
        $questionnaire = $this->questionnaires
            ->where('donation_type', $donationType)
            ->where('is_active', 1)
            ->orderBy('id', 'DESC')
            ->first();

        if ($questionnaire !== null) {
            return $questionnaire;
        }

        $this->questionnaires->insert([
            'title' => $donationType === 'first_time' ? 'First-time Donor Screening' : 'Regular Donor Screening',
            'donation_type' => $donationType,
            'is_active' => 1,
        ]);

        return $this->questionnaires->find($this->questionnaires->getInsertID()) ?? [];
    }

    private function nextSortOrder(int $questionnaireId): int
    {
        $row = $this->questions
            ->selectMax('sort_order')
            ->where('questionnaire_id', $questionnaireId)
            ->first();

        return ((int) ($row['sort_order'] ?? 0)) + 1;
    }
}
