<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BloodDriveEventModel;
use App\Models\OrganizationModel;
use App\Services\EventService;
use CodeIgniter\HTTP\ResponseInterface;

class Events extends BaseController
{
    private const REVIEW_PER_PAGE = 4;

    private EventService $eventService;

    public function __construct()
    {
        $this->eventService = new EventService();
    }

    public function index(): string
    {
        $service = $this->eventService;
        $reviewPager = $service->reviewQueuePaginated(
            max(1, (int) ($this->request->getGet('review_page') ?? 1)),
            self::REVIEW_PER_PAGE,
        );

        return view('admin/events', [
            'calendarEventsJson' => base_url('admin/events/json'),
            'initialDate' => (string) ($this->request->getGet('date') ?? date('Y-m-d')),
            'upcomingCount' => $service->countByStatuses(['approved', 'upcoming', 'ongoing']),
            'completedCount' => $service->countByStatuses(['completed']),
            'reviewCount' => (int) $reviewPager['total'],
            'reviewPager' => $reviewPager,
            'reviewQueue' => $reviewPager['items'],
            'organizationOptions' => (new OrganizationModel())->organizationOptions(),
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function json(): ResponseInterface
    {
        $events = $this->eventService->calendarJson(
            (string) ($this->request->getGet('start') ?? ''),
            (string) ($this->request->getGet('end') ?? ''),
        );

        return $this->response
            ->setHeader('Content-Type', 'application/json')
            ->setBody(json_encode($events, JSON_THROW_ON_ERROR));
    }

    public function create(): ResponseInterface
    {
        if (! $this->validate($this->eventRules())) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $scheduleError = $this->scheduleErrorResponse();

        if ($scheduleError !== null) {
            return $scheduleError;
        }

        $this->eventService->create([
            'title' => trim((string) $this->request->getPost('title')),
            'description' => $this->nullablePost('description'),
            'remarks' => $this->nullablePost('remarks'),
            'organization_id' => $this->nullableOrganizationId(),
            'location' => trim((string) $this->request->getPost('location')),
            'event_date' => (string) $this->request->getPost('event_date'),
            'start_time' => (string) $this->request->getPost('start_time'),
            'end_time' => (string) $this->request->getPost('end_time'),
            'expected_slots' => max(0, (int) $this->request->getPost('expected_slots')),
            'available_slots' => max(0, (int) $this->request->getPost('available_slots')),
            'status' => (string) $this->request->getPost('status'),
        ], current_user_id());

        return redirect()->to('/admin/events')->with('message', 'Blood drive event created successfully.');
    }

    public function update(int $eventId): ResponseInterface
    {
        if ($this->eventService->find($eventId) === null) {
            return redirect_with_error('/admin/events', 'Event not found.');
        }

        if (! $this->validate($this->eventRules())) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $scheduleError = $this->scheduleErrorResponse();

        if ($scheduleError !== null) {
            return $scheduleError;
        }

        $this->eventService->update($eventId, [
            'title' => trim((string) $this->request->getPost('title')),
            'description' => $this->nullablePost('description'),
            'remarks' => $this->nullablePost('remarks'),
            'organization_id' => $this->nullableOrganizationId(),
            'location' => trim((string) $this->request->getPost('location')),
            'event_date' => (string) $this->request->getPost('event_date'),
            'start_time' => (string) $this->request->getPost('start_time'),
            'end_time' => (string) $this->request->getPost('end_time'),
            'expected_slots' => max(0, (int) $this->request->getPost('expected_slots')),
            'available_slots' => max(0, (int) $this->request->getPost('available_slots')),
            'status' => (string) $this->request->getPost('status'),
        ], current_user_id());

        return redirect()->to('/admin/events')->with('message', 'Blood drive event updated successfully.');
    }

    public function status(int $eventId): ResponseInterface
    {
        $status = (string) $this->request->getPost('status');

        if (! $this->validate(['status' => 'required|in_list[upcoming,rejected]'])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        try {
            $this->eventService->changeStatus($eventId, $status, (int) current_user_id());
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return redirect_with_error('/admin/events', $e->getMessage());
        }

        return redirect()->to($this->returnPath('/admin/events', '/admin/events'))->with('message', 'Event status updated successfully.');
    }

    public function cancel(int $eventId): ResponseInterface
    {
        try {
            $this->eventService->cancel($eventId);
        } catch (\RuntimeException $e) {
            return redirect_with_error('/admin/events', $e->getMessage());
        }

        return redirect()->to('/admin/events')->with('message', 'Blood drive event cancelled.');
    }

    public function syncEvents(): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->eventService->syncPastEventsToCompleted();

        return redirect()->to('/admin/events')->with('message', 'Event statuses synced.');
    }

    private function nullableOrganizationId(): ?int
    {
        $organizationId = trim((string) $this->request->getPost('organization_id'));

        return $organizationId === '' ? null : (int) $organizationId;
    }

    /**
     * @return array<string, string>
     */
    private function eventRules(): array
    {
        $rules = (new BloodDriveEventModel())->validationRules;
        $rules['start_time'] = 'required|regex_match[/^\d{2}:\d{2}$/]';
        $rules['end_time'] = 'required|regex_match[/^\d{2}:\d{2}$/]';

        return $rules;
    }

    private function scheduleErrorResponse(): ?ResponseInterface
    {
        $startTime = (string) $this->request->getPost('start_time');
        $endTime = (string) $this->request->getPost('end_time');

        if ($endTime > $startTime) {
            return null;
        }

        return redirect()->back()->withInput()->with('errors', [
            'end_time' => 'The end time must be later than the start time.',
        ]);
    }
}
