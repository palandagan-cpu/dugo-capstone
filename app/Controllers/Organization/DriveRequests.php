<?php

declare(strict_types=1);

namespace App\Controllers\Organization;

use App\Controllers\BaseController;
use App\Services\DriveRequestService;
use App\Services\EventService;
use App\Services\OrganizationService;
use CodeIgniter\HTTP\ResponseInterface;

class DriveRequests extends BaseController
{
    private OrganizationService $organizationService;
    private DriveRequestService $driveRequestService;
    private EventService $eventService;

    public function __construct()
    {
        $this->organizationService = new OrganizationService();
        $this->driveRequestService = new DriveRequestService();
        $this->eventService = new EventService();
    }

    public function requestDrive(): ResponseInterface|string
    {
        $organization = $this->requireOrganization();

        if ($organization === null) {
            return redirect_with_error('/organization/profile', 'Complete your organization profile before requesting a drive.');
        }

        return view('organization/request_drive', [
            'title' => 'Request Blood Drive - DUGO',
            'organization' => $organization,
            'event' => null,
            'isEditing' => false,
            'scheduledEvents' => $this->organizationService->scheduledEvents(),
        ]);
    }

    public function submitDriveRequest(): ResponseInterface
    {
        $organization = $this->requireOrganization();

        if ($organization === null) {
            return redirect_with_error('/organization/profile', 'Complete your organization profile before requesting a drive.');
        }

        if (! $this->validate($this->driveRequestRules())) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $scheduleError = $this->scheduleErrorResponse();

        if ($scheduleError !== null) {
            return $scheduleError;
        }

        $this->eventService->create($this->driveRequestPayload((int) $organization['id']), current_user_id());

        return redirect()
            ->to('/organization/request-drive')
            ->with('message', 'Your blood drive proposal has been submitted for admin review.');
    }

    public function editDriveRequest(int $eventId): ResponseInterface|string
    {
        $organization = $this->requireOrganization();

        if ($organization === null) {
            return redirect_with_error('/organization/profile', 'Complete your organization profile before requesting a drive.');
        }

        $event = $this->driveRequestService->findOrganizationEvent((int) $organization['id'], $eventId);

        if ($event === null || ! $this->driveRequestService->canEdit($event)) {
            return redirect_with_error('/organization/dashboard', 'Drive request not found or cannot be edited.');
        }

        return view('organization/request_drive', [
            'title' => 'Edit Blood Drive Request - DUGO',
            'organization' => $organization,
            'event' => $event,
            'isEditing' => true,
            'scheduledEvents' => $this->organizationService->scheduledEvents($eventId),
        ]);
    }

    public function updateDriveRequest(int $eventId): ResponseInterface
    {
        $organization = $this->requireOrganization();

        if ($organization === null) {
            return redirect_with_error('/organization/profile', 'Complete your organization profile before requesting a drive.');
        }

        $event = $this->driveRequestService->findOrganizationEvent((int) $organization['id'], $eventId);

        if ($event === null || ! $this->driveRequestService->canEdit($event)) {
            return redirect_with_error('/organization/dashboard', 'Drive request not found or cannot be edited.');
        }

        if (! $this->validate($this->driveRequestRules())) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $scheduleError = $this->scheduleErrorResponse();

        if ($scheduleError !== null) {
            return $scheduleError;
        }

        $this->eventService->update($eventId, $this->driveRequestPayload((int) $organization['id']), current_user_id());

        return redirect()
            ->to('/organization/dashboard')
            ->with('message', 'Your pending blood drive request has been updated.');
    }

    private function requireOrganization(): ?array
    {
        $org = $this->organizationService->currentOrganization(current_user_id());

        if ($org === null || ! $this->organizationService->isProfileComplete($org)) {
            return null;
        }

        return $org;
    }

    /**
     * @return array<string, string>
     */
    private function driveRequestRules(): array
    {
        return [
            'event_name' => 'required|min_length[3]|max_length[190]',
            'location' => 'required|min_length[3]|max_length[255]',
            'expected_slots' => 'required|integer|greater_than[0]|less_than_equal_to[10000]',
            'start_time' => 'required|regex_match[/^\d{2}:\d{2}$/]',
            'end_time' => 'required|regex_match[/^\d{2}:\d{2}$/]',
            'event_date' => 'required|valid_date[Y-m-d]',
            'details' => 'required|min_length[10]|max_length[2000]',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function driveRequestPayload(int $organizationId): array
    {
        $expectedSlots = (int) $this->request->getPost('expected_slots');

        return [
            'title' => trim((string) $this->request->getPost('event_name')),
            'description' => trim((string) $this->request->getPost('details')),
            'location' => trim((string) $this->request->getPost('location')),
            'event_date' => (string) $this->request->getPost('event_date'),
            'start_time' => (string) $this->request->getPost('start_time'),
            'end_time' => (string) $this->request->getPost('end_time'),
            'expected_slots' => $expectedSlots,
            'available_slots' => $expectedSlots,
            'organization_id' => $organizationId,
            'status' => 'pending',
        ];
    }

    private function scheduleErrorResponse(): ?ResponseInterface
    {
        $startTime = (string) $this->request->getPost('start_time');
        $endTime = (string) $this->request->getPost('end_time');

        $error = $this->driveRequestService->validateSchedule($startTime, $endTime);

        if ($error === null) {
            return null;
        }

        return redirect()->back()->withInput()->with('errors', $error);
    }
}
