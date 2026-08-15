<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\BloodDriveEventModel;
use App\Services\RecipientRequestService;
use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    private BloodDriveEventModel $events;
    private RecipientRequestService $requestService;

    public function __construct()
    {
        $this->events = new BloodDriveEventModel();
        $this->requestService = new RecipientRequestService();
    }

    public function index(): string
    {
        return view('home/index', [
            'upcomingEvents' => $this->events->findActiveEvents(3),
        ]);
    }

    public function requestBlood(): string
    {
        return view('home/request_blood', [
            'title' => 'Request Blood - DUGO',
        ]);
    }

    public function submitBloodRequest(): ResponseInterface
    {
        $rules = [
            'requester_name' => 'required|min_length[3]|max_length[120]',
            'requester_age' => 'required|integer|greater_than_equal_to[18]|less_than_equal_to[120]',
            'requester_phone' => self::RULE_CONTACT_REQUIRED,
            'requester_email' => 'required|valid_email|max_length[160]',
            'requester_address' => self::RULE_ADDRESS,
            'release_method' => 'required|in_list[pickup,delivery]',
            'patient_name' => 'required|min_length[3]|max_length[120]',
            'patient_age' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[120]',
            'patient_sex' => 'required|in_list[Female,Male]',
            'patient_status' => 'required|in_list[Stable,Urgent,Critical]',
            'blood_type' => 'required|' . blood_type_in_list_rule(true),
            'blood_component' => 'required|in_list[Whole Blood,Packed RBC,Platelets,Plasma]',
            'units_needed' => 'required|integer|greater_than[0]|less_than_equal_to[20]',
            'diagnosis' => 'required|min_length[3]|max_length[1000]',
            'physician' => 'required|min_length[3]|max_length[160]',
            'hospital_request_form' => 'uploaded[hospital_request_form]|max_size[hospital_request_form,10240]|ext_in[hospital_request_form,pdf,jpg,jpeg,png]|mime_in[hospital_request_form,application/pdf,image/jpeg,image/png]',
        ];

        if (! $this->validate($rules)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $this->validator?->getErrors() ?? []);
        }

        $file = $this->request->getFile('hospital_request_form');

        $data = [
            'requester_name' => trim((string) $this->request->getPost('requester_name')),
            'requester_age' => (int) $this->request->getPost('requester_age'),
            'requester_phone' => trim((string) $this->request->getPost('requester_phone')),
            'requester_email' => strtolower(trim((string) $this->request->getPost('requester_email'))),
            'requester_address' => trim((string) $this->request->getPost('requester_address')),
            'release_method' => (string) $this->request->getPost('release_method'),
            'patient_name' => trim((string) $this->request->getPost('patient_name')),
            'patient_age' => (int) $this->request->getPost('patient_age'),
            'patient_sex' => (string) $this->request->getPost('patient_sex'),
            'patient_status' => (string) $this->request->getPost('patient_status'),
            'blood_type' => (string) $this->request->getPost('blood_type'),
            'blood_component' => (string) $this->request->getPost('blood_component'),
            'units_needed' => (int) $this->request->getPost('units_needed'),
            'diagnosis' => trim((string) $this->request->getPost('diagnosis')),
            'physician' => trim((string) $this->request->getPost('physician')),
        ];

        $result = $this->requestService->submitWithUpload($data, $file);

        if (! $result['success']) {
            return redirect()
                ->back()
                ->withInput()
                ->with('errors', $result['errors'])
                ->with('error', 'We could not submit your request. Please try again.');
        }

        return redirect()
            ->to('/request-blood')
            ->with('message', 'Your request has been received. Red Cross staff will review availability and contact you shortly.');
    }
}
