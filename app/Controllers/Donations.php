<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\BloodDriveEventModel;
use App\Models\DonorProfileModel;
use App\Services\DonationService;
use App\Services\RecordResolver;
use App\Support\FilterSet;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class Donations extends BaseController
{
    private const PER_PAGE = 10;
    private const SOURCE_TYPES = ['appointment', 'walk_in', 'manual'];

    private DonationService $donationService;
    private BloodDriveEventModel $events;
    private DonorProfileModel $donorProfiles;
    private RecordResolver $recordResolver;

    public function __construct()
    {
        $this->donationService = new DonationService();
        $this->events = new BloodDriveEventModel();
        $this->donorProfiles = new DonorProfileModel();
        $this->recordResolver = new RecordResolver();
    }

    public function index(): string
    {
        $readyFilters = $this->queueFilters('ready', 'checked_in_oldest');
        $pendingFilters = $this->queueFilters('pending', 'created_newest');

        $readyAppointments = $this->donationService->readyQueuePaginated($readyFilters, self::PER_PAGE);
        $pendingDonations = $this->donationService->pendingTestingPaginated($pendingFilters, self::PER_PAGE);

        $recordedByLabels = $this->recordResolver->resolveUsers(array_column($pendingDonations['items'], 'recorded_by'));

        return view('donations/index', [
            'title' => 'Donations - DUGO',
            'layout' => $this->layout(),
            'basePath' => $this->basePath('donations'),
            'recordPath' => $this->basePath('donations') . '/record',
            'readyAppointments' => $readyAppointments,
            'pendingDonations' => $pendingDonations,
            'readyFilters' => $readyFilters,
            'pendingFilters' => $pendingFilters,
            'eventOptions' => $this->events->eventOptions(),
            'donorOptions' => $this->donorProfiles->donorOptions(),
            'bloodTypes' => blood_types(),
            'recordedByLabels' => $recordedByLabels,
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function record(): ResponseInterface
    {
        $sourceType = (string) $this->request->getPost('source_type');

        $rules = [
            'source_type' => 'required|in_list[appointment,walk_in,manual]',
            'blood_type' => 'required|' . blood_type_in_list_rule(true),
            'units' => 'permit_empty|is_natural_no_zero',
            'remarks' => self::RULE_REMARKS_OPTIONAL,
        ] + $this->sourceRules($sourceType);

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $data = [
            'blood_type' => (string) $this->request->getPost('blood_type'),
            'units' => (int) ($this->request->getPost('units') ?: 1),
            'remarks' => trim((string) $this->request->getPost('remarks')),
        ];

        if ($sourceType === 'appointment') {
            $data['appointment_id'] = (int) $this->request->getPost('appointment_id');
        } else {
            $data['donor_mode'] = (string) $this->request->getPost('donor_mode');
            $data['donor_profile_id'] = (int) $this->request->getPost('donor_profile_id');
            $data['first_name'] = trim((string) $this->request->getPost('first_name'));
            $data['last_name'] = trim((string) $this->request->getPost('last_name'));
            $data['contact_number'] = $this->nullablePost('contact_number');
            $data['address'] = $this->nullablePost('address');
            $data['event_id'] = (int) ($this->request->getPost('event_id') ?: 0);
        }

        if ($sourceType === 'manual') {
            $data['donation_date'] = (string) $this->request->getPost('donation_date');
        }

        try {
            $this->donationService->recordDonation($sourceType, $data, current_user_id());
        } catch (RuntimeException $exception) {
            return redirect_with_error($this->basePath('donations'), $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error($this->basePath('donations'), 'Something went wrong. Please try again.');
        }

        return redirect_with_success($this->basePath('donations'), 'Donation recorded and queued for testing.');
    }

    /**
     * @return array<string, string>
     */
    private function sourceRules(string $sourceType): array
    {
        if ($sourceType === 'appointment') {
            return ['appointment_id' => 'required|is_natural_no_zero'];
        }

        $rules = [
            'event_id' => 'permit_empty|is_natural',
            'donor_mode' => 'required|in_list[existing,new]',
            'donor_profile_id' => 'permit_empty|is_natural_no_zero',
            'first_name' => 'permit_empty|min_length[2]|max_length[80]',
            'last_name' => 'permit_empty|min_length[2]|max_length[80]',
            'contact_number' => self::RULE_CONTACT_OPTIONAL,
            'address' => 'permit_empty|max_length[255]',
        ];

        if ((string) $this->request->getPost('donor_mode') === 'existing') {
            $rules['donor_profile_id'] = 'required|is_natural_no_zero';
        } else {
            $rules['first_name'] = self::RULE_NAME;
            $rules['last_name'] = self::RULE_NAME;
        }

        if ($sourceType === 'manual') {
            $rules['donation_date'] = 'required|valid_date[Y-m-d]';
            $rules['remarks'] = 'required|max_length[1000]';
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    private function queueFilters(string $prefix, string $defaultSort): array
    {
        $data = (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'blood_type' => ['allowed' => blood_types()],
            'event_id' => ['validate' => 'int'],
            'date_from' => ['validate' => 'date'],
            'date_to' => ['validate' => 'date'],
            'sort' => ['allowed' => [
                'checked_in_oldest', 'checked_in_newest', 'created_oldest', 'created_newest',
                'donor_asc', 'event_asc', 'blood_type_asc',
            ], 'default' => $defaultSort],
        ], $prefix . '_'))->parse();

        $data['prefix'] = $prefix;

        return $data;
    }
}
