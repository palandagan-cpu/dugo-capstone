<?php

declare(strict_types=1);

namespace App\Controllers\Donor;

use App\Services\BookingService;
use App\Support\CalendarEventMapper;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class Appointments extends BaseController
{
    private BookingService $bookingService;

    public function __construct()
    {
        parent::__construct();
        $this->bookingService = new BookingService();
    }

    public function index(): ResponseInterface|string
    {
        $profile = $this->requireProfile();

        return view(
            'donor/appointments',
            $this->context->viewData($profile) + [
                'appointments' => $this->bookingService->donorAppointmentList((int) $profile['id']),
                'events' => $this->bookingService->events()->findActiveEvents(12, true),
                'calendarEventsJson' => base_url('appointments/json'),
            ],
        );
    }

    public function json(): ResponseInterface
    {
        $profile = $this->context->profile();

        if ($profile === null) {
            return $this->response->setJSON([]);
        }

        $start = (string) ($this->request->getGet('start') ?? '');
        $end = (string) ($this->request->getGet('end') ?? '');

        $startDate = $start !== '' ? substr($start, 0, 10) : null;
        $endDate = $end !== '' ? substr($end, 0, 10) : null;

        $data = $this->bookingService->donorCalendarEvents((int) $profile['id'], $startDate, $endDate);

        $calendarEvents = CalendarEventMapper::mapDonorCalendarEvents($data['events'], $data['appointments']);

        return $this->response
            ->setHeader('Content-Type', 'application/json')
            ->setBody(json_encode($calendarEvents, JSON_THROW_ON_ERROR));
    }

    public function book(): ResponseInterface
    {
        $profile = $this->requireProfile();

        if (! auth()->user()?->isActivated()) {
            return redirect_with_error('/appointments', 'Please verify your email before booking an appointment.');
        }

        if (! $this->validate($this->bookingRules())) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        if (! $this->validateBookingDocument((string) $this->request->getPost('donation_type'), $this->bookingService->hasDocumentOnFile((int) $profile['id']))) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $answers = $this->request->getPost('answers');
        $answers = is_array($answers) ? $answers : [];

        $file = $this->request->getFile('document_file');
        $documentFile = ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE && $file->isValid())
            ? $file
            : null;

        try {
            $result = $this->bookingService->prepareAndBook(
                $profile,
                (int) $this->request->getPost('event_id'),
                (string) $this->request->getPost('donation_type'),
                (string) $this->request->getPost('scheduled_time'),
                $answers,
                $documentFile,
            );

            if (isset($result['error'])) {
                return redirect_with_error('/appointments', $result['error']);
            }
        } catch (RuntimeException $exception) {
            return redirect_with_error('/appointments', $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error('/appointments', 'Something went wrong. Please try again.');
        }

        return redirect_with_success('/appointments', $result['message']);
    }

    public function cancel(int $appointmentId): ResponseInterface
    {
        $profile = $this->requireProfile();

        try {
            $result = $this->bookingService->cancel($appointmentId, $profile);
        } catch (RuntimeException $exception) {
            return redirect_with_error('/appointments', $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error('/appointments', 'Something went wrong. Please try again.');
        }

        return redirect_with_success('/appointments', $result['message']);
    }

    /**
     * @return array<string, string>
     */
    private function bookingRules(): array
    {
        return [
            'event_id' => 'required|integer',
            'donation_type' => 'required|in_list[first_time,regular]',
            'scheduled_time' => 'required|regex_match[/^\d{2}:\d{2}$/]',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function documentRules(): array
    {
        return [
            'document_file' => 'uploaded[document_file]|max_size[document_file,4096]|ext_in[document_file,pdf,jpg,jpeg,png]|mime_in[document_file,application/pdf,image/jpeg,image/png]',
        ];
    }

    private function validateBookingDocument(string $donationType, bool $hasDocumentOnFile): bool
    {
        $file = $this->request->getFile('document_file');
        $hasUploadedFile = $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE;

        if ($this->bookingService->documentRequired($donationType, $hasDocumentOnFile)) {
            return $this->validate($this->documentRules());
        }

        if ($hasUploadedFile) {
            return $this->validate($this->documentRules());
        }

        return true;
    }
}
