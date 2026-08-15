<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ScreeningAnswerModel;
use App\Models\ScreeningSubmissionModel;

class ScreeningService
{
    private ScreeningSubmissionModel $submissions;
    private ScreeningAnswerModel $answers;

    public function __construct(
        ?ScreeningSubmissionModel $submissions = null,
        ?ScreeningAnswerModel $answers = null,
    ) {
        $this->submissions = $submissions ?? new ScreeningSubmissionModel();
        $this->answers = $answers ?? new ScreeningAnswerModel();
    }

    /**
     * Evaluate questionnaire answers against expected values.
     *
     * @param list<array<string, mixed>> $questions
     * @param array<int, string> $answers
     *
     * @return array{result: string, remarks: string|null}
     */
    public function evaluate(array $questions, array $answers): array
    {
        foreach ($questions as $question) {
            $expectedAnswer = $question['expected_answer'] ?? null;

            if ($expectedAnswer === null || $expectedAnswer === '') {
                continue;
            }

            if (($answers[(int) $question['id']] ?? null) !== $expectedAnswer) {
                return [
                    'result' => 'deferred',
                    'remarks' => 'Questionnaire answer did not match the eligible response.',
                ];
            }
        }

        return ['result' => 'eligible', 'remarks' => null];
    }

    /**
     * Create a screening submission with its answers.
     *
     * @param list<array<string, mixed>> $questions
     * @param array<int, string> $answers
     */
    public function createSubmission(
        int $donorProfileId,
        int $eventId,
        int $questionnaireId,
        string $donationType,
        array $questions,
        array $answers,
    ): int {
        $evaluation = $this->evaluate($questions, $answers);

        $submissionId = (int) $this->submissions->insert([
            'donor_profile_id' => $donorProfileId,
            'event_id' => $eventId,
            'questionnaire_id' => $questionnaireId,
            'donation_type' => $donationType,
            'result' => $evaluation['result'],
            'remarks' => $evaluation['remarks'],
            'submitted_at' => date('Y-m-d H:i:s'),
        ], true);

        $answerPayload = $this->buildAnswerPayload($submissionId, $questions, $answers);

        if ($answerPayload !== []) {
            $this->answers->insertBatch($answerPayload);
        }

        return $submissionId;
    }

    /**
     * Validate that all required questions have been answered.
     *
     * @param list<array<string, mixed>> $questions
     * @param array<int, string> $answers
     *
     * @return array<string, string> Empty if valid, otherwise field => error message
     */
    public function validateAnswers(array $questions, array $answers): array
    {
        $errors = [];

        foreach ($questions as $question) {
            $questionId = (int) $question['id'];
            $answer = $answers[$questionId] ?? null;

            if (
                (int) ($question['is_required'] ?? 1) === 1 &&
                ! in_array($answer, ['yes', 'no'], true)
            ) {
                $errors['answers.' . $questionId] = 'Please answer every required screening question.';
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, mixed>> $questions
     * @param array<int, string> $answers
     *
     * @return list<array<string, mixed>>
     */
    private function buildAnswerPayload(int $submissionId, array $questions, array $answers): array
    {
        $payload = [];

        foreach ($questions as $question) {
            $questionId = (int) $question['id'];
            $answer = $answers[$questionId] ?? null;

            if (! in_array($answer, ['yes', 'no'], true)) {
                continue;
            }

            $payload[] = [
                'screening_submission_id' => $submissionId,
                'questionnaire_question_id' => $questionId,
                'answer' => $answer,
            ];
        }

        return $payload;
    }
}
