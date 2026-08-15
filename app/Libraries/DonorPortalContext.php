<?php
declare(strict_types=1);

namespace App\Libraries;

use App\Models\DonorProfileModel;
use App\Models\DonorDocumentModel;
use App\Models\QuestionnaireModel;
use App\Models\QuestionnaireQuestionModel;

class DonorPortalContext
{
    private DonorProfileModel $donorProfiles;
    private DonorDocumentModel $donorDocuments;
    private QuestionnaireModel $questionnaires;
    private QuestionnaireQuestionModel $questionnaireQuestions;

    public function __construct()
    {
        $this->donorProfiles = new DonorProfileModel();
        $this->donorDocuments = new DonorDocumentModel();
        $this->questionnaires = new QuestionnaireModel();
        $this->questionnaireQuestions = new QuestionnaireQuestionModel();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function profile(): ?array
    {
        $userId = current_user_id();

        if ($userId === null) {
            return null;
        }

        return $this->donorProfiles->where('user_id', $userId)->first();
    }

    /**
     * @param array<string, mixed> $profile
     *
     * @return array<string, mixed>
     */
    public function viewData(array $profile): array
    {
        $profileComplete = ($profile['profile_status'] ?? '') === 'complete';
        $documents = $this->documents((int) $profile['id']);

        return [
            'profile' => $profile,
            'profileComplete' => $profileComplete,
            'activeQrToken' => $profileComplete ? ($profile['qr_token'] ?? null) : null,
            'userEmail' => auth()->user()?->email,
            'donorDocuments' => $documents,
            'hasIdentityDocument' => $this->hasIdentityDocument($documents),
            'bookingQuestionnaires' => $this->bookingQuestionnaires(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documents(int $donorProfileId): array
    {
        return $this->donorDocuments
            ->where('donor_profile_id', $donorProfileId)
            ->where('appointment_id', null)
            ->orderBy('created_at', 'DESC')
            ->findAll(10);
    }

    /**
     * @param list<array<string, mixed>> $documents
     */
    private function hasIdentityDocument(array $documents): bool
    {
        foreach ($documents as $document) {
            if (
                (string) ($document['document_type'] ?? '') === 'valid_id'
                && in_array((string) ($document['status'] ?? ''), ['submitted', 'approved'], true)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, array{questionnaire: array<string, mixed>|null, questions: list<array<string, mixed>>}>
     */
    private function bookingQuestionnaires(): array
    {
        $data = [];

        foreach (['first_time', 'regular'] as $donationType) {
            $questionnaire = $this->questionnaires
                ->where('donation_type', $donationType)
                ->where('is_active', 1)
                ->orderBy('id', 'DESC')
                ->first();

            $questions = [];

            if ($questionnaire !== null) {
                $questions = $this->questionnaireQuestions
                    ->where('questionnaire_id', (int) $questionnaire['id'])
                    ->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->orderBy('id', 'ASC')
                    ->findAll();
            }

            $data[$donationType] = [
                'questionnaire' => $questionnaire,
                'questions' => $questions,
            ];
        }

        return $data;
    }
}
