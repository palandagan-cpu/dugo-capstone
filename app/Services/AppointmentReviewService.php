<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppointmentModel;
use App\Models\BloodDriveEventModel;
use App\Models\DonorDocumentModel;
use App\Models\ScreeningAnswerModel;
use App\Services\Concerns\WrapsDatabaseTransactions;
use RuntimeException;

class AppointmentReviewService
{
    use WrapsDatabaseTransactions;

    private AppointmentModel $appointments;
    private BloodDriveEventModel $events;
    private DonorDocumentModel $donorDocuments;
    private ScreeningAnswerModel $screeningAnswers;
    private EmailNotificationService $emailService;

    public function __construct(
        ?AppointmentModel $appointments = null,
        ?BloodDriveEventModel $events = null,
        ?DonorDocumentModel $donorDocuments = null,
        ?ScreeningAnswerModel $screeningAnswers = null,
        ?EmailNotificationService $emailService = null,
    ) {
        $this->appointments = $appointments ?? new AppointmentModel();
        $this->events = $events ?? new BloodDriveEventModel();
        $this->donorDocuments = $donorDocuments ?? new DonorDocumentModel();
        $this->screeningAnswers = $screeningAnswers ?? new ScreeningAnswerModel();
        $this->emailService = $emailService ?? new EmailNotificationService();
    }

    /**
     * Returns paginated data for the appointment reviews page.
     *
     * @param array{page: int, appointment_page: int, search: string, status: string, donation_type: string, sort_by: string} $filters
     * @return array{pendingReviews: list<array>, managedAppointments: list<array>, recentReviews: list<array>, currentPage: int, totalPages: int, totalPending: int, appointmentPage: int, appointmentTotalPages: int, totalManagedAppointments: int}
     */
    public function reviewPage(array $filters): array
    {
        $this->syncPastAppointmentsToMissed();

        $perPage = 5;
        $appointmentPerPage = 8;

        $page = max(1, (int) $filters['page']);
        $appointmentPage = max(1, (int) $filters['appointment_page']);
        $search = (string) $filters['search'];
        $status = (string) $filters['status'];
        $donationType = (string) $filters['donation_type'];
        $sortBy = (string) $filters['sort_by'];

        $totalPending = $this->appointments->pendingReview()->countAllResults();
        $totalManagedAppointments = $this->managedAppointmentCount($search, $status, $donationType);

        $totalPages = max(1, (int) ceil($totalPending / $perPage));
        $appointmentTotalPages = max(1, (int) ceil($totalManagedAppointments / $appointmentPerPage));

        $page = min($page, $totalPages);
        $appointmentPage = min($appointmentPage, $appointmentTotalPages);

        $offset = ($page - 1) * $perPage;
        $appointmentOffset = ($appointmentPage - 1) * $appointmentPerPage;

        return [
            'pendingReviews' => $this->reviewList('pending_review', $perPage, $offset),
            'managedAppointments' => $this->managedAppointments($appointmentPerPage, $appointmentOffset, $search, $status, $donationType, $sortBy),
            'recentReviews' => $this->recentReviews(),
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalPending' => $totalPending,
            'appointmentPage' => $appointmentPage,
            'appointmentTotalPages' => $appointmentTotalPages,
            'totalManagedAppointments' => $totalManagedAppointments,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reviewList(string $status, int $limit, int $offset): array
    {
        $reviews = $this->appointments->reviewListQuery($status)
            ->limit($limit, $offset)
            ->findAll();

        $submissionIds = array_filter(
            array_map(static fn (array $r): int => (int) ($r['screening_submission_id'] ?? 0), $reviews),
            static fn (int $id): bool => $id > 0,
        );
        $answersBySubmission = $this->screeningAnswers->forSubmissions(array_values($submissionIds));

        foreach ($reviews as &$review) {
            $submissionId = (int) ($review['screening_submission_id'] ?? 0);
            $review['screening_answers'] = $answersBySubmission[$submissionId] ?? [];
        }

        return $reviews;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentReviews(): array
    {
        return $this->appointments->recentReviews();
    }

    public function managedAppointmentCount(string $search = '', string $status = '', string $donationType = ''): int
    {
        return $this->appointments->managedFiltered($search, $status, $donationType)
            ->countAllResults();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function managedAppointments(
        int $limit,
        int $offset,
        string $search = '',
        string $status = '',
        string $donationType = '',
        string $sortBy = 'scheduled_at_asc',
    ): array {
        return $this->appointments->managedPaginated($limit, $offset, $search, $status, $donationType, $sortBy);
    }

    public function reviewFirstTime(int $appointmentId, string $documentStatus, string $remarks, int $reviewedBy): string
    {
        return $this->transaction(function () use ($appointmentId, $documentStatus, $remarks, $reviewedBy): string {
            $appointment = $this->appointments
                ->where('id', $appointmentId)
                ->where('donation_type', 'first_time')
                ->where('status', 'pending_review')
                ->first();

            if ($appointment === null) {
                throw new RuntimeException('This appointment is no longer pending review.');
            }

            $document = $this->donorDocuments
                ->where('appointment_id', $appointmentId)
                ->where('donor_profile_id', (int) $appointment['donor_profile_id'])
                ->orderBy('created_at', 'DESC')
                ->first();

            if ($document === null) {
                throw new RuntimeException('This first-time appointment has no document to review.');
            }

            $appointmentStatus = $documentStatus === 'approved' ? 'booked' : 'rejected';

            $this->appointments->builder()
                ->where('id', $appointmentId)
                ->where('status', 'pending_review')
                ->set('status', $appointmentStatus)
                ->update();

            if ($this->appointments->db->affectedRows() !== 1) {
                throw new RuntimeException('This appointment was already reviewed. Please refresh and try again.');
            }

            $this->donorDocuments
                ->where('appointment_id', $appointmentId)
                ->where('donor_profile_id', (int) $appointment['donor_profile_id'])
                ->set([
                    'status' => $documentStatus,
                    'remarks' => $remarks === '' ? null : $remarks,
                    'reviewed_by' => $reviewedBy > 0 ? $reviewedBy : null,
                    'reviewed_at' => date('Y-m-d H:i:s'),
                ])
                ->update();

            if ($appointmentStatus === 'rejected') {
                $this->events->incrementSlots((int) $appointment['event_id']);
            }

            if ($appointmentStatus === 'booked') {
                $this->sendApprovalEmail($appointmentId);
            }

            return $appointmentStatus === 'booked'
                ? 'Appointment approved and booked.'
                : 'Appointment rejected and the event slot was released.';
        });
    }

    public function updateStatus(int $appointmentId, string $newStatus, int $userId): void
    {
        $this->transaction(function () use ($appointmentId, $newStatus, $userId): void {
            $appointment = $this->appointments
                ->where('id', $appointmentId)
                ->where('status !=', 'pending_review')
                ->first();

            if ($appointment === null) {
                throw new RuntimeException('Pending first-time appointments must be approved or rejected from the review queue.');
            }

            $oldStatus = (string) ($appointment['status'] ?? '');

            if ($newStatus === $oldStatus) {
                return;
            }

            $allowed = [
                'pending_review' => ['booked', 'rejected', 'cancelled'],
                'booked'         => ['checked_in', 'cancelled', 'missed'],
            ];

            if (! in_array($newStatus, $allowed[$oldStatus] ?? [], true)) {
                throw new RuntimeException(
                    'Cannot change appointment from ' . $oldStatus . ' to ' . $newStatus . '.',
                );
            }

            $payload = [
                'status' => $newStatus,
                'cancelled_at' => $newStatus === 'cancelled' ? date('Y-m-d H:i:s') : null,
            ];

            $this->appointments->builder()
                ->where('id', $appointmentId)
                ->where('status', $oldStatus)
                ->set($payload)
                ->update();

            if ($this->appointments->db->affectedRows() !== 1) {
                throw new RuntimeException('This appointment was already changed. Please refresh and try again.');
            }

            $this->syncDocumentStatus(
                (int) $appointment['donor_profile_id'],
                $appointmentId,
                (string) ($appointment['donation_type'] ?? ''),
                $newStatus,
                $userId,
            );

            if (! $this->syncEventSlot((int) $appointment['event_id'], $oldStatus, $newStatus)) {
                throw new RuntimeException('That blood drive has no available slots for rebooking.');
            }
        });
    }

    private function syncDocumentStatus(int $donorProfileId, int $appointmentId, string $donationType, string $appointmentStatus, int $userId): void
    {
        if ($donationType !== 'first_time' || ! in_array($appointmentStatus, ['booked', 'rejected'], true)) {
            return;
        }

        $this->donorDocuments
            ->where('appointment_id', $appointmentId)
            ->where('donor_profile_id', $donorProfileId)
            ->set([
                'status' => $appointmentStatus === 'booked' ? 'approved' : 'rejected',
                'reviewed_by' => $userId,
                'reviewed_at' => date('Y-m-d H:i:s'),
            ])
            ->update();
    }

    private function syncEventSlot(int $eventId, string $oldStatus, string $newStatus): bool
    {
        $holdsSlot = static fn (string $status): bool => in_array($status, ['booked', 'checked_in'], true);
        $oldHeldSlot = $holdsSlot($oldStatus);
        $newHeldSlot = $holdsSlot($newStatus);

        if ($oldHeldSlot && ! $newHeldSlot) {
            $this->events->incrementSlots($eventId);

            return true;
        }

        if (! $oldHeldSlot && $newHeldSlot) {
            return $this->events->decrementSlots($eventId);
        }

        return true;
    }

    public function syncPastAppointmentsToMissed(): int
    {
        $this->appointments->builder()
            ->where('status', 'booked')
            ->where('scheduled_at <', date('Y-m-d H:i:s'))
            ->set('status', 'missed')
            ->update();

        return $this->appointments->db->affectedRows();
    }

    private function sendApprovalEmail(int $appointmentId): void
    {
        $appointment = $this->appointments->select('appointments.*, donor_profiles.first_name, donor_profiles.last_name, auth_identities.secret AS email, blood_drive_events.title AS event_title, blood_drive_events.location AS event_location')
            ->join('donor_profiles', 'donor_profiles.id = appointments.donor_profile_id', 'left')
            ->join('auth_identities', "auth_identities.user_id = donor_profiles.user_id AND auth_identities.type = 'email_password'", 'left')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->where('appointments.id', $appointmentId)
            ->first();

        if ($appointment === null) {
            return;
        }

        $this->emailService->sendAppointmentApproved($appointment);
    }
}
