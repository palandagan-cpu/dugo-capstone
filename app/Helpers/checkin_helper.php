<?php

declare(strict_types=1);

if (! function_exists('donor_summary')) {
    /**
     * @param array<string, mixed> $donor
     * @return array{name: string, donor_code: string, blood_type: string, weight_kg: mixed, last_donation_at: mixed}
     */
    function donor_summary(array $donor): array
    {
        return [
            'name' => trim((string) ($donor['first_name'] ?? '') . ' ' . (string) ($donor['last_name'] ?? '')),
            'donor_code' => (string) ($donor['donor_code'] ?? ''),
            'blood_type' => (string) ($donor['blood_type'] ?? 'Unknown'),
            'weight_kg' => $donor['weight_kg'] ?? null,
            'last_donation_at' => $donor['last_donation_at'] ?? null,
        ];
    }
}

if (! function_exists('appointment_summary')) {
    /**
     * @param array<string, mixed> $appointment
     * @return array<string, mixed>
     */
    function appointment_summary(array $appointment): array
    {
        return [
            'id' => (int) $appointment['id'],
            'appointment_code' => (string) ($appointment['appointment_code'] ?? ''),
            'donation_type' => (string) ($appointment['donation_type'] ?? ''),
            'scheduled_at' => (string) ($appointment['scheduled_at'] ?? ''),
            'event_title' => (string) ($appointment['event_title'] ?? 'Blood drive'),
            'event_location' => (string) ($appointment['event_location'] ?? ''),
            'screening_result' => (string) ($appointment['screening_result'] ?? ''),
            'document_status' => (string) ($appointment['document_status'] ?? ''),
        ];
    }
}
