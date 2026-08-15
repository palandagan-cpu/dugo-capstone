<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\StatusLabels;
use Throwable;

class EmailNotificationService
{
    /**
     * @param array<string, mixed> $context
     */
    public function sendRecipientRequestStatus(array $request, string $status, array $context = []): void
    {
        $emailAddress = (string) ($request['requester_email'] ?? '');

        if ($emailAddress === '') {
            return;
        }

        $label = $this->statusLabel($status);

        try {
            $message = view('emails/recipient_request_status', array_merge([
                'request' => $request,
                'status' => $status,
                'statusLabel' => $label,
            ], $context));

            $email = service('email');
            $email->setTo($emailAddress);
            $email->setSubject('DUGO blood request ' . $label . ' - ' . (string) $request['request_code']);
            $email->setMailType('html');
            $email->setMessage($message);

            if (! $email->send()) {
                log_message('warning', 'Recipient request email failed for request {requestId}: {debug}', [
                    'requestId' => (string) ($request['id'] ?? ''),
                    'debug' => $email->printDebugger(['headers']),
                ]);
            }
        } catch (Throwable $exception) {
            log_message('warning', 'Recipient request email failed for request {requestId}: {message}', [
                'requestId' => (string) ($request['id'] ?? ''),
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $appointment
     */
    public function sendAppointmentApproved(array $appointment): void
    {
        $emailAddress = (string) ($appointment['email'] ?? '');

        if ($emailAddress === '') {
            return;
        }

        try {
            $message = view('emails/appointment_approved', [
                'appointment' => $appointment,
            ]);

            $email = service('email');
            $email->setTo($emailAddress);
            $email->setSubject('DUGO appointment approved - ' . (string) ($appointment['appointment_code'] ?? ''));
            $email->setMailType('html');
            $email->setMessage($message);

            if (! $email->send()) {
                log_message('warning', 'Appointment approval email failed for appointment {appointmentId}: {debug}', [
                    'appointmentId' => (string) ($appointment['id'] ?? ''),
                    'debug' => $email->printDebugger(['headers']),
                ]);
            }
        } catch (Throwable $exception) {
            log_message('warning', 'Appointment approval email failed for appointment {appointmentId}: {message}', [
                'appointmentId' => (string) ($appointment['id'] ?? ''),
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function statusLabel(string $status): string
    {
        return StatusLabels::label($status, StatusLabels::recipientRequest());
    }

    /**
     * @return array<string, string>
     */
    public function statusLabels(): array
    {
        return StatusLabels::recipientRequest();
    }
}
