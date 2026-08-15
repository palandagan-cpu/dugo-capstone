<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppointmentModel;
use App\Models\BloodDriveEventModel;
use App\Models\DonorProfileModel;
use App\Models\QuestionnaireModel;
use App\Models\QuestionnaireQuestionModel;
use App\Services\Concerns\WrapsDatabaseTransactions;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class BookingService
{
    use WrapsDatabaseTransactions;

    private AppointmentModel $appointments;
    private BloodDriveEventModel $events;
    private DonorProfileModel $donorProfiles;
    private QuestionnaireModel $questionnaires;
    private QuestionnaireQuestionModel $questions;
    private DonorDocumentService $documentService;
    private ScreeningService $screeningService;
    private CodeGeneratorService $codeGenerator;
    private NotificationService $notifications;

    public function __construct(
        ?AppointmentModel $appointments = null,
        ?BloodDriveEventModel $events = null,
        ?DonorProfileModel $donorProfiles = null,
        ?QuestionnaireModel $questionnaires = null,
        ?QuestionnaireQuestionModel $questions = null,
        ?DonorDocumentService $documentService = null,
        ?ScreeningService $screeningService = null,
        ?CodeGeneratorService $codeGenerator = null,
        ?NotificationService $notifications = null,
    ) {
        $this->appointments = $appointments ?? new AppointmentModel();
        $this->events = $events ?? new BloodDriveEventModel();
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
        $this->questionnaires = $questionnaires ?? new QuestionnaireModel();
        $this->questions = $questions ?? new QuestionnaireQuestionModel();
        $this->documentService = $documentService ?? new DonorDocumentService();
        $this->screeningService = $screeningService ?? new ScreeningService();
        $this->codeGenerator = $codeGenerator ?? new CodeGeneratorService();
        $this->notifications = $notifications ?? new NotificationService();
    }

    public function events(): BloodDriveEventModel
    {
        return $this->events;
    }

    /**
     * Determine if document upload validation is required for this booking.
     */
    public function documentRequired(string $donationType, bool $hasDocumentOnFile): bool
    {
        return ($donationType === 'first_time' && ! $hasDocumentOnFile);
    }

    /**
     * Validate booking pre-conditions. Returns null on success, error message on failure.
     */
    public function validateBooking(
        int $donorProfileId,
        int $eventId,
        string $donationType,
        bool $hasDocumentOnFile,
        ?UploadedFile $uploadedFile = null,
    ): ?string {
        $event = $this->events->activeForBooking($eventId);

        if ($event === null) {
            return 'Please select an active approved blood drive with available slots.';
        }

        $questionnaire = $this->questionnaires->activeForType($donationType)->first();

        if ($questionnaire === null) {
            return 'The selected donation type does not have an active questionnaire yet.';
        }

        $questions = $this->questions->activeForQuestionnaire((int) $questionnaire['id'])->findAll();

        if ($questions === []) {
            return 'The selected questionnaire has no active questions yet.';
        }

        if ($donationType === 'regular' && ! $hasDocumentOnFile) {
            return 'Regular donor booking requires an identity document on file. Upload one from your profile or choose first-time donor.';
        }

        if ($donationType === 'first_time' && ! $hasDocumentOnFile && ($uploadedFile === null || ! $uploadedFile->isValid())) {
            return 'First-time donors must upload a valid identity document.';
        }

        if ($this->appointments->activeForDonor($donorProfileId, $eventId)) {
            return 'You already have an active appointment for this blood drive.';
        }

        return null;
    }

    /**
     * Book an appointment using a BookingRequest value object.
     */
    public function book(BookingRequest $request, ?callable $storeDocument = null, ?callable $linkDocument = null): array
    {
        return $this->transaction(function () use ($request, $storeDocument, $linkDocument): array {
            $submissionId = $this->screeningService->createSubmission(
                $request->donorProfileId(),
                $request->eventId(),
                $request->questionnaireId(),
                $request->donationType,
                $request->questions,
                $request->answers,
            );

            $evaluation = $this->screeningService->evaluate($request->questions, $request->answers);

            if ($evaluation['result'] !== 'eligible') {
                throw new RuntimeException(
                    'Your screening answers indicate you should defer this donation attempt. Please try again when you are eligible.',
                );
            }

            if (! $this->events->decrementSlots($request->eventId())) {
                throw new RuntimeException('That blood drive no longer has available slots.');
            }

            $appointmentId = (int) $this->appointments->insert([
                'donor_profile_id' => $request->donorProfileId(),
                'event_id' => $request->eventId(),
                'appointment_code' => $this->codeGenerator->uniqueCode($this->appointments, 'appointment_code', 'APT'),
                'scheduled_at' => $this->scheduledAt($request->event, $request->scheduledTime),
                'donation_type' => $request->donationType,
                'screening_submission_id' => $submissionId,
                'status' => $request->isFirstTime() ? 'pending_review' : 'booked',
            ], true);

            if ($request->isFirstTime()) {
                if ($storeDocument !== null) {
                    $storeDocument($appointmentId);
                } elseif ($request->hasDocumentOnFile && $linkDocument !== null) {
                    $linkDocument($appointmentId);
                }

                $donorName = trim((string) ($request->profile['first_name'] ?? '') . ' ' . (string) ($request->profile['last_name'] ?? ''));
                $this->notifications->notifyAdmins(
                    'new_appointment_pending_review',
                    'Appointment needs document review',
                    ($donorName !== '' ? $donorName : 'A donor') . ' submitted a first-time appointment.',
                    'appointment',
                    $appointmentId,
                    ['url' => '/admin/appointment-reviews'],
                    'appointment-pending-review-' . $appointmentId,
                );
            }

            $message = $request->isFirstTime()
                ? 'Your appointment was submitted for document review.'
                : 'Your appointment was booked successfully.';

            return ['success' => true, 'message' => $message];
        });
    }

    /**
     * Fetch donor profile for the current user. Returns null if missing.
     *
     * @return array<string, mixed>|null
     */
    public function fetchProfile(int $userId): ?array
    {
        return $this->donorProfiles->where('user_id', $userId)->first();
    }

    /**
     * Validate profile completeness. Returns error message or null.
     */
    public function validateProfile(array $profile): ?string
    {
        if (($profile['profile_status'] ?? '') !== 'complete') {
            return 'Complete your donor profile before booking an appointment.';
        }

        return null;
    }

    /**
     * Full booking orchestration: validate, prepare, build request, and book.
     *
     * @param array<string, mixed> $profile
     * @param array<string, mixed> $answers
     * @return array{success: bool, message: string}|array{error: string}
     */
    public function prepareAndBook(
        array $profile,
        int $eventId,
        string $donationType,
        string $scheduledTime,
        array $answers,
        ?UploadedFile $documentFile = null,
    ): array {
        $error = $this->validateBooking(
            (int) $profile['id'],
            $eventId,
            $donationType,
            $this->hasDocumentOnFile((int) $profile['id']),
            $documentFile,
        );

        if ($error !== null) {
            return ['error' => $error];
        }

        $bookingData = $this->prepareBooking($profile, $eventId, $donationType);

        $request = new BookingRequest(
            profile: $profile,
            event: $bookingData['event'],
            questionnaire: $bookingData['questionnaire'],
            donationType: $donationType,
            questions: $bookingData['questions'],
            scheduledTime: $scheduledTime,
            hasDocumentOnFile: $bookingData['hasDocumentOnFile'],
            answers: $answers,
        );

        return $this->book(
            $request,
            $documentFile !== null
                ? function (int $appointmentId) use ($profile, $documentFile): void {
                    $this->documentService->storeDocuments((int) $profile['id'], ['document_file' => $documentFile], $appointmentId);
                }
                : null,
            function (int $appointmentId) use ($profile): void {
                $this->documentService->linkDocumentOnFile((int) $profile['id'], $appointmentId);
            },
        );
    }

    /**
     * @param array<string, mixed> $profile
     */
    public function cancel(int $appointmentId, array $profile): array
    {
        return $this->transaction(function () use ($appointmentId, $profile): array {
            $appointment = $this->appointments
                ->where('id', $appointmentId)
                ->where('donor_profile_id', (int) $profile['id'])
                ->first();

            if ($appointment === null) {
                throw new RuntimeException('We could not find the specified appointment.');
            }

            $status = (string) ($appointment['status'] ?? '');

            if (! in_array($status, ['pending_review', 'booked'], true)) {
                throw new RuntimeException('Only pending or booked appointments can be cancelled.');
            }

            $this->appointments->builder()
                ->where('id', $appointmentId)
                ->where('status', $status)
                ->set('status', 'cancelled')
                ->set('cancelled_at', date('Y-m-d H:i:s'))
                ->update();

            if ($this->appointments->db->affectedRows() !== 1) {
                throw new RuntimeException('This appointment was already changed. Please try again.');
            }

            $this->events->incrementSlots((int) $appointment['event_id']);

            if ($status === 'pending_review') {
                $this->documentService->rejectForCancelledAppointment($appointmentId, (int) $profile['id']);
            }

            return ['success' => true, 'message' => 'Your appointment was cancelled successfully and the slot was released.'];
        });
    }

    public function hasDocumentOnFile(int $donorProfileId): bool
    {
        return $this->documentService->hasApprovedDocument($donorProfileId);
    }

    /**
     * Gathers all data needed to build a BookingRequest for the given booking parameters.
     *
     * @param array<string, mixed> $profile
     * @return array{event: array, questionnaire: array, questions: list<array>, donationType: string, hasDocumentOnFile: bool}
     */
    public function prepareBooking(array $profile, int $eventId, string $donationType): array
    {
        $event = $this->events->activeForBooking($eventId);

        if ($event === null) {
            throw new RuntimeException('Selected event is not available.');
        }

        $questionnaire = $this->questionnaires->activeForType($donationType)->first();

        if ($questionnaire === null) {
            throw new RuntimeException('No active questionnaire for the selected donation type.');
        }

        $questions = $this->questions->activeForQuestionnaire((int) $questionnaire['id'])->findAll();

        return [
            'event' => $event,
            'questionnaire' => $questionnaire,
            'questions' => $questions,
            'donationType' => $donationType,
            'hasDocumentOnFile' => $this->hasDocumentOnFile((int) $profile['id']),
        ];
    }

    /**
     * @param array<string, mixed> $event
     */
    public function scheduledAt(array $event, string $scheduledTime): string
    {
        $startTime = substr((string) $event['start_time'], 0, 5);
        $endTime = substr((string) $event['end_time'], 0, 5);

        if ($scheduledTime < $startTime || $scheduledTime > $endTime) {
            throw new RuntimeException('Please choose a time within the event schedule.');
        }

        return (string) $event['event_date'] . ' ' . $scheduledTime . ':00';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function donorAppointmentList(int $donorProfileId): array
    {
        return $this->appointments->donorList($donorProfileId)
            ->findAll(50);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function donorCalendarEvents(int $donorProfileId, ?string $startDate = null, ?string $endDate = null): array
    {
        return [
            'events' => $this->events->calendarFeedForDonor($startDate, $endDate),
            'appointments' => $this->appointments->calendarFeedForDonor($donorProfileId, $startDate, $endDate),
        ];
    }
}
