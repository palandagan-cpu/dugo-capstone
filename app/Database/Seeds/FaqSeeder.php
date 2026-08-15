<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * @var list<array{question: string, answer: string, category: string, language: string, sort_order: int}>
     */
    private array $faqs = [
        // Donation Process
        [
            'question'   => 'How do I book a blood donation appointment?',
            'answer'     => 'Log in to your donor account, go to Appointments, select an approved blood drive event, complete the online pre-screening form, and submit your appointment request. You will be notified once your appointment is reviewed.',
            'category'   => 'donation_process',
            'language'   => 'en',
            'sort_order' => 1,
        ],
        [
            'question'   => 'Do I still need final screening at the venue?',
            'answer'     => 'Yes. The online pre-screening is only an initial assessment. Final eligibility screening is conducted by authorized PRC staff at the donation venue on the day of your appointment.',
            'category'   => 'donation_process',
            'language'   => 'en',
            'sort_order' => 2,
        ],
        [
            'question'   => 'Can I donate as a walk-in?',
            'answer'     => 'Walk-in donations are subject to slot availability at the blood drive event. It is highly recommended to book an appointment through DUGO to guarantee your slot.',
            'category'   => 'donation_process',
            'language'   => 'en',
            'sort_order' => 3,
        ],
        [
            'question'   => 'Can I donate without an appointment?',
            'answer'     => 'You may visit a blood drive event without an appointment, but priority is given to those with confirmed bookings. Walk-ins are accommodated only if slots remain available.',
            'category'   => 'donation_process',
            'language'   => 'en',
            'sort_order' => 4,
        ],
        [
            'question'   => 'What should I bring to a blood donation event?',
            'answer'     => 'Bring a valid government-issued photo ID and your DUGO digital donor ID if available. Wear comfortable clothing and eat a healthy meal within 4 hours before donating. Drink plenty of water beforehand.',
            'category'   => 'donation_process',
            'language'   => 'en',
            'sort_order' => 5,
        ],
        [
            'question'   => 'Tips before donating blood?',
            'answer'     => 'Sleep well the night before, eat a balanced meal within 4 hours before donating, drink at least 8 glasses of water, avoid fatty foods, and bring a valid ID. You should feel well and healthy on the day of donation.',
            'category'   => 'donation_process',
            'language'   => 'en',
            'sort_order' => 6,
        ],

        // Eligibility
        [
            'question'   => 'Who can donate blood?',
            'answer'     => 'Most healthy adults between 18 and 65 years old who weigh at least 50 kg may donate blood after passing the screening process. This is general guidance only — final eligibility is determined by PRC staff during screening at the venue.',
            'category'   => 'eligibility',
            'language'   => 'en',
            'sort_order' => 10,
        ],
        [
            'question'   => 'Am I eligible to donate?',
            'answer'     => 'To be eligible, you must be between 18 and 65 years old, weigh at least 50 kg, be in good health, and pass the donor screening questionnaire. This is general guidance only — final eligibility is determined by PRC staff during screening at the venue.',
            'category'   => 'eligibility',
            'language'   => 'en',
            'sort_order' => 11,
        ],
        [
            'question'   => 'What documents are needed for donation?',
            'answer'     => 'Please bring any valid government-issued photo ID and your DUGO digital donor ID if available.',
            'category'   => 'eligibility',
            'language'   => 'en',
            'sort_order' => 13,
        ],

        // Appointments
        [
            'question'   => 'How do I schedule an appointment?',
            'answer'     => 'You can schedule a donation appointment from your Donor Portal. Log in, open Appointments, choose a blood drive event and time slot, then submit your request. Your appointment will be reviewed by staff.',
            'category'   => 'appointments',
            'language'   => 'en',
            'sort_order' => 20,
        ],
        [
            'question'   => 'Can I cancel my appointment?',
            'answer'     => 'Yes, you can cancel your appointment through the Donor Portal before the event date. This allows other donors to take your slot.',
            'category'   => 'appointments',
            'language'   => 'en',
            'sort_order' => 23,
        ],

        // Blood Drive Events
        [
            'question'   => 'How do I check upcoming blood drive events?',
            'answer'     => 'Visit the DUGO homepage and check the Events section, or log in to your Donor Portal to view upcoming approved blood drive events near you.',
            'category'   => 'blood_drive_events',
            'language'   => 'en',
            'sort_order' => 30,
        ],
        [
            'question'   => 'When is the next blood drive?',
            'answer'     => 'Check the Events section on the DUGO homepage or your Donor Portal for upcoming approved blood drive events. New events are added regularly.',
            'category'   => 'blood_drive_events',
            'language'   => 'en',
            'sort_order' => 31,
        ],

        // Blood Requests
        [
            'question'   => 'How do I request blood?',
            'answer'     => 'You can submit a blood request using the public Request Blood form on the DUGO homepage. No account is required. Fill in the patient details, hospital information, and upload the official hospital request document. Red Cross staff will review your request.',
            'category'   => 'blood_requests',
            'language'   => 'en',
            'sort_order' => 40,
        ],
        [
            'question'   => 'How will I know if my blood request is approved?',
            'answer'     => 'After submitting your request, Red Cross staff will review it. You will be contacted if an email address was provided. You can also check the status of your request through the system.',
            'category'   => 'blood_requests',
            'language'   => 'en',
            'sort_order' => 41,
        ],

        // Organization Requests
        [
            'question'   => 'Can an organization request a blood drive event?',
            'answer'     => 'Yes. Partner organizations can register, complete their profile, and submit a blood drive request through the Organization Portal. Admin will review and approve qualifying requests.',
            'category'   => 'organization_requests',
            'language'   => 'en',
            'sort_order' => 50,
        ],

        // Account and Profile
        [
            'question'   => 'How do I register as a donor?',
            'answer'     => 'Create a donor account on the DUGO Register page, complete your profile, answer the eligibility questionnaire, then book an available blood drive appointment.',
            'category'   => 'account_profile',
            'language'   => 'en',
            'sort_order' => 60,
        ],

        // General
        [
            'question'   => 'Why is blood stock not shown publicly?',
            'answer'     => 'Blood inventory levels change frequently and must be verified by authorized staff. Showing stock publicly could lead to misinformation. For blood availability, please submit a blood request or contact PRC Camarines Sur directly.',
            'category'   => 'general',
            'language'   => 'en',
            'sort_order' => 70,
        ],
        [
            'question'   => 'What is DUGO?',
            'answer'     => 'DUGO (Digital Unified Gateway for Blood Operations) is the Philippine Red Cross Camarines Sur Chapter\'s digital platform for managing blood donation, appointments, blood requests, and blood drive events.',
            'category'   => 'general',
            'language'   => 'en',
            'sort_order' => 72,
        ],
    ];

    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        foreach ($this->faqs as $faq) {
            $existing = $this->db->table('faqs')
                ->select('id')
                ->where('question', $faq['question'])
                ->where('language', $faq['language'])
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                continue;
            }

            $this->db->table('faqs')->insert([
                'question'   => $faq['question'],
                'answer'     => $faq['answer'],
                'category'   => $faq['category'],
                'language'   => $faq['language'],
                'is_active'  => 1,
                'sort_order' => $faq['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
