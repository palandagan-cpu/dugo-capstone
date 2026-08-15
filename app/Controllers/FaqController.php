<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\FaqModel;
use CodeIgniter\HTTP\ResponseInterface;

class FaqController extends BaseController
{
    public function publicIndex(): string
    {
        $model = new FaqModel();

        $groupedFaqs = $model->findActiveGrouped();

        $categoryLabels = [
            'donation_process'  => 'Donation Process',
            'eligibility'       => 'Eligibility',
            'appointments'      => 'Appointments',
            'blood_drive_events'=> 'Blood Drive Events',
            'blood_requests'    => 'Blood Requests',
            'organization_requests' => 'Organization Requests',
            'account_profile'   => 'Account and Profile',
            'general'           => 'General',
            'registration'      => 'Registration',
            'requests'          => 'Blood Requests',
        ];

        return view('faqs/index', [
            'title'          => 'Frequently Asked Questions - DUGO',
            'groupedFaqs'    => $groupedFaqs,
            'categoryLabels' => $categoryLabels,
        ]);
    }
}
