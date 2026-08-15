<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\CheckInService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

class Scanner extends BaseController
{
    private CheckInService $checkInService;

    public function __construct()
    {
        $this->checkInService = new CheckInService();
    }

    public function scanner(): string
    {
        return view('staff/scanner', [
            'title' => 'QR Scanner - DUGO',
        ]);
    }

    public function lookup(): ResponseInterface
    {
        $validation = $this->validateToken();

        if ($validation !== null) {
            return $validation;
        }

        $token = trim((string) $this->request->getPost('qr_token'));
        $donor = $this->checkInService->lookupDonor($token);

        if ($donor === null) {
            return $this->json([
                'ok' => false,
                'message' => 'No donor profile matches this QR token.',
            ], 422);
        }

        $result = $this->checkInService->validateCheckIn($donor);

        if (! $result['ok']) {
            return $this->json($result, 422);
        }

        return $this->json([
            'ok' => true,
            'donor' => donor_summary($result['donor']),
            'appointment' => appointment_summary($result['appointment']),
        ]);
    }

    public function checkIn(): ResponseInterface
    {
        $validation = $this->validateToken();

        if ($validation !== null) {
            return $validation;
        }

        if (! $this->validate(['appointment_id' => 'required|is_natural_no_zero'])) {
            return $this->json([
                'ok' => false,
                'message' => 'Please select a valid appointment before check-in.',
            ], 422);
        }

        $token = trim((string) $this->request->getPost('qr_token'));
        $appointmentId = (int) $this->request->getPost('appointment_id');
        $donor = $this->checkInService->lookupDonor($token);

        if ($donor === null) {
            return $this->json([
                'ok' => false,
                'message' => 'No donor profile matches this QR token.',
            ], 422);
        }

        $result = $this->checkInService->validateCheckIn($donor);

        if (! $result['ok']) {
            return $this->json($result, 422);
        }

        try {
            $this->checkInService->processCheckIn((int) $result['appointment']['id'], current_user_id(), $appointmentId);
        } catch (RuntimeException $e) {
            return $this->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 409);
        }

        return $this->json([
            'ok' => true,
            'message' => 'Check-in completed. The donor is queued for donation.',
            'donor' => donor_summary($result['donor']),
            'appointment' => appointment_summary($result['appointment']),
        ]);
    }

    private function validateToken(): ?ResponseInterface
    {
        if (! $this->validate(['qr_token' => 'required|max_length[255]'])) {
            return $this->json([
                'ok' => false,
                'message' => 'Please scan a donor QR code or enter a QR token.',
            ], 422);
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function json(array $payload, int $status = 200): ResponseInterface
    {
        $payload['csrf'] = [
            'name' => csrf_token(),
            'hash' => csrf_hash(),
        ];

        return $this->response
            ->setStatusCode($status)
            ->setJSON($payload);
    }
}
