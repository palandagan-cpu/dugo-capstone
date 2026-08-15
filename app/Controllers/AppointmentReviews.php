<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AppointmentReviewService;
use App\Services\DocumentService;
use App\Support\FilterSet;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class AppointmentReviews extends BaseController
{
    private AppointmentReviewService $reviewService;
    private DocumentService $documents;

    public function __construct()
    {
        $this->reviewService = new AppointmentReviewService();
        $this->documents = new DocumentService();
    }

    public function index(): string
    {
        $filters = $this->reviewFilters();

        $pageData = $this->reviewService->reviewPage([
            'page' => max(1, (int) $filters['page']),
            'appointment_page' => max(1, (int) $filters['appointment_page']),
            'search' => (string) $filters['search'],
            'status' => (string) $filters['status'],
            'donation_type' => (string) $filters['donation_type'],
            'sort_by' => (string) $filters['sort_by'],
        ]);

        return view('appointments/reviews', [
            'title' => 'Appointment Reviews - DUGO',
            'layout' => $this->layout(),
            'basePath' => $this->basePath('appointment-reviews'),
            'pendingReviews' => $pageData['pendingReviews'],
            'managedAppointments' => $pageData['managedAppointments'],
            'recentReviews' => $pageData['recentReviews'],
            'currentPage' => $pageData['currentPage'],
            'totalPages' => $pageData['totalPages'],
            'totalPending' => $pageData['totalPending'],
            'appointmentPage' => $pageData['appointmentPage'],
            'appointmentTotalPages' => $pageData['appointmentTotalPages'],
            'totalManagedAppointments' => $pageData['totalManagedAppointments'],
            'search' => (string) $filters['search'],
            'statusFilter' => (string) $filters['status'],
            'donationTypeFilter' => (string) $filters['donation_type'],
            'sortBy' => (string) $filters['sort_by'],
        ]);
    }

    public function approve(int $appointmentId): ResponseInterface
    {
        return $this->review($appointmentId, 'approved');
    }

    public function reject(int $appointmentId): ResponseInterface
    {
        return $this->review($appointmentId, 'rejected');
    }

    public function updateStatus(int $appointmentId): ResponseInterface
    {
        $rules = [
            'status' => 'required|in_list[booked,cancelled,missed,rejected]',
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $newStatus = (string) $this->request->getPost('status');
        $errorPath = $this->basePath('appointment-reviews');

        try {
            $this->reviewService->updateStatus($appointmentId, $newStatus, current_user_id());
        } catch (RuntimeException $exception) {
            return redirect_with_error($errorPath, $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error($errorPath, 'Something went wrong. Please try again.');
        }

        return redirect_with_success($this->basePath('appointment-reviews'), 'Appointment status updated.');
    }

    public function sync(): ResponseInterface
    {
        $this->reviewService->syncPastAppointmentsToMissed();

        return redirect_with_success($this->basePath('appointment-reviews'), 'Appointment statuses synced.');
    }

    public function viewDocument(int $documentId): DownloadResponse|ResponseInterface
    {
        return $this->serveDocument(
            $this->documents->findForDownload($documentId, ['donor_documents.deleted_at' => null]),
        );
    }

    private function review(int $appointmentId, string $documentStatus): ResponseInterface
    {
        $rules = [
            'remarks' => self::RULE_REMARKS_OPTIONAL,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $remarks = trim((string) $this->request->getPost('remarks'));
        $errorPath = $this->basePath('appointment-reviews');

        try {
            $message = $this->reviewService->reviewFirstTime($appointmentId, $documentStatus, $remarks, current_user_id());
        } catch (RuntimeException $exception) {
            return redirect_with_error($errorPath, $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error($errorPath, 'Something went wrong. Please try again.');
        }

        return redirect_with_success($this->basePath('appointment-reviews'), $message);
    }

    private function reviewFilters(): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'appointment_page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'status' => ['allowed' => ['', 'booked', 'completed', 'cancelled', 'missed', 'rejected'], 'default' => 'booked'],
            'donation_type' => ['allowed' => ['', 'regular', 'first_time']],
            'sort_by' => ['allowed' => ['scheduled_at_asc', 'scheduled_at_desc', 'donor_name_asc', 'donor_name_desc'], 'default' => 'scheduled_at_asc'],
        ]))->parse();
    }
}
