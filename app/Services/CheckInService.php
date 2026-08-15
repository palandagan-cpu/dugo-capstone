<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppointmentModel;
use App\Models\DonorDocumentModel;
use App\Models\DonorProfileModel;
use RuntimeException;

class CheckInService
{
    private DonorProfileModel $donorProfiles;
    private AppointmentModel $appointments;
    private DonorDocumentModel $donorDocuments;

    public function __construct(
        ?DonorProfileModel $donorProfiles = null,
        ?AppointmentModel $appointments = null,
        ?DonorDocumentModel $donorDocuments = null,
    ) {
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
        $this->appointments = $appointments ?? new AppointmentModel();
        $this->donorDocuments = $donorDocuments ?? new DonorDocumentModel();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lookupDonor(string $qrToken): ?array
    {
        return $this->donorProfiles->findByQrToken($qrToken);
    }

    /**
     * @param array<string, mixed> $donor
     * @return array{ok: bool, message?: string, donor?: array<string, mixed>, appointment?: array<string, mixed>}
     */
    public function validateCheckIn(array $donor): array
    {
        if ((string) ($donor['profile_status'] ?? '') !== 'complete') {
            return $this->invalid('This donor profile is incomplete and cannot be checked in.');
        }

        $appointments = $this->appointments->todayForDonor((int) $donor['id']);
        $bookedAppointments = array_values(array_filter(
            $appointments,
            static fn (array $appointment): bool => (string) ($appointment['status'] ?? '') === 'booked',
        ));

        if (count($bookedAppointments) > 1) {
            return $this->invalid('Multiple booked appointments were found for this donor today. Please verify manually before check-in.');
        }

        if ($bookedAppointments === []) {
            if ($appointments !== []) {
                $status = (string) ($appointments[0]['status'] ?? 'unknown');

                return $this->invalid('This donor has an appointment today, but its status is ' . str_replace('_', ' ', $status) . '. Only booked appointments can be checked in.');
            }

            return $this->invalid('This donor has no booked appointment for today.');
        }

        $appointment = $bookedAppointments[0];

        if ((string) ($appointment['screening_result'] ?? '') !== 'eligible') {
            return $this->invalid('This appointment does not have an eligible screening result.');
        }

        if ((string) ($appointment['donation_type'] ?? '') === 'first_time' && ! $this->donorDocuments->hasApprovedForAppointment((int) $appointment['id'])) {
            return $this->invalid('This first-time appointment does not have an approved document.');
        }

        $appointment['document_status'] = (string) ($appointment['donation_type'] ?? '') === 'first_time' ? 'approved' : '';

        return [
            'ok' => true,
            'donor' => $donor,
            'appointment' => $appointment,
        ];
    }

    public function processCheckIn(int $appointmentId, int $currentUserId, int $expectedAppointmentId = 0): void
    {
        if ($expectedAppointmentId > 0 && $appointmentId !== $expectedAppointmentId) {
            throw new RuntimeException('The selected appointment no longer matches this donor QR code. Please scan again.');
        }

        $this->appointments->builder()
            ->where('id', $appointmentId)
            ->where('status', 'booked')
            ->set('status', 'checked_in')
            ->set('checked_in_by', $currentUserId)
            ->set('checked_in_at', date('Y-m-d H:i:s'))
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->update();

        if ($this->appointments->db->affectedRows() !== 1) {
            throw new RuntimeException('This appointment was already changed. Please scan the donor again.');
        }
    }

    /**
     * @return array{ok: false, message: string}
     */
    private function invalid(string $message): array
    {
        return [
            'ok' => false,
            'message' => $message,
        ];
    }
}
