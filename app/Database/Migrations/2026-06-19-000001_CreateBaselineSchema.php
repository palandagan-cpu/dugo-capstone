<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBaselineSchema extends Migration
{
    public function up(): void
    {
        $this->createDonorProfiles();
        $this->createStaffProfiles();
        $this->createOrganizations();
        $this->createQuestionnaires();
        $this->createQuestionnaireQuestions();
        $this->createBloodDriveEvents();
        $this->createAppointments();
        $this->createScreeningSubmissions();
        $this->createScreeningAnswers();
        $this->createDonorDocuments();
        $this->createDonations();
        $this->createBloodInventory();
        $this->createRecipientRequests();
        $this->createBloodInventoryMovements();
        $this->createFaqs();
        $this->createNotifications();
        $this->createSecurityLog();
    }

    public function down(): void
    {
        foreach ([
            'security_log',
            'notifications',
            'faqs',
            'blood_inventory_movements',
            'recipient_requests',
            'blood_inventory',
            'donations',
            'donor_documents',
            'screening_answers',
            'screening_submissions',
            'appointments',
            'blood_drive_events',
            'questionnaire_questions',
            'questionnaires',
            'organizations',
            'staff_profiles',
            'donor_profiles',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function timestamps(): array
    {
        return [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ];
    }

    private function primaryId(): array
    {
        return [
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
        ];
    }

    private function createDonorProfiles(): void
    {
        $this->forge->addField($this->primaryId() + [
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'donor_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'qr_token' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'qr_generated_at' => ['type' => 'DATETIME', 'null' => true],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 80],
            'sex' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'birthdate' => ['type' => 'DATE', 'null' => true],
            'weight_kg' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'blood_type' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'address' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'emergency_contact_name' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'emergency_contact_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'profile_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'incomplete'],
            'last_donation_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('donor_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addForeignKey('user_id', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('donor_profiles', true);
    }

    private function createStaffProfiles(): void
    {
        $this->forge->addField($this->primaryId() + [
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'staff_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'position' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('staff_code');
        $this->forge->addForeignKey('user_id', 'auth_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('staff_profiles', true);
    }

    private function createOrganizations(): void
    {
        $this->forge->addField($this->primaryId() + [
            'user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'organization_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'organization_type' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 190],
            'contact_person' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'president_term' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'address' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('organization_code');
        $this->forge->addForeignKey('user_id', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('organizations', true);
    }

    private function createQuestionnaires(): void
    {
        $this->forge->addField($this->primaryId() + [
            'title' => ['type' => 'VARCHAR', 'constraint' => 190],
            'donation_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->createTable('questionnaires', true);
    }

    private function createQuestionnaireQuestions(): void
    {
        $this->forge->addField($this->primaryId() + [
            'questionnaire_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'question_text' => ['type' => 'TEXT'],
            'expected_answer' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'failure_result' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'deferred'],
            'is_required' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('questionnaire_id', 'questionnaires', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('questionnaire_questions', true);
    }

    private function createBloodDriveEvents(): void
    {
        $this->forge->addField($this->primaryId() + [
            'event_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 190],
            'description' => ['type' => 'TEXT', 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'location' => ['type' => 'VARCHAR', 'constraint' => 255],
            'event_date' => ['type' => 'DATE'],
            'start_time' => ['type' => 'TIME'],
            'end_time' => ['type' => 'TIME'],
            'expected_slots' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'available_slots' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'organization_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'created_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'approved_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('event_code');
        $this->forge->addKey(['status', 'event_date'], false, false, 'blood_drive_events_status_event_date_idx');
        $this->forge->addKey(['organization_id', 'event_date'], false, false, 'blood_drive_events_organization_event_date_idx');
        $this->forge->addForeignKey('organization_id', 'organizations', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('approved_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('blood_drive_events', true);
    }

    private function createAppointments(): void
    {
        $this->forge->addField($this->primaryId() + [
            'donor_profile_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'appointment_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'scheduled_at' => ['type' => 'DATETIME'],
            'donation_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'screening_submission_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'booked'],
            'checked_in_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'checked_in_at' => ['type' => 'DATETIME', 'null' => true],
            'cancelled_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('appointment_code');
        $this->forge->addKey(['donor_profile_id', 'event_id'], false, false, 'appointments_donor_profile_event_idx');
        $this->forge->addKey(['status', 'checked_in_at'], false, false, 'appointments_status_checked_in_at_idx');
        $this->forge->addForeignKey('donor_profile_id', 'donor_profiles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('event_id', 'blood_drive_events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('checked_in_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('appointments', true);
    }

    private function createScreeningSubmissions(): void
    {
        $this->forge->addField($this->primaryId() + [
            'donor_profile_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'questionnaire_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'donation_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'result' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'needs_review'],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'submitted_at' => ['type' => 'DATETIME'],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addKey(['result', 'submitted_at'], false, false, 'screening_submissions_result_submitted_at_idx');
        $this->forge->addKey(['donation_type', 'submitted_at'], false, false, 'screening_submissions_donation_type_submitted_at_idx');
        $this->forge->addForeignKey('donor_profile_id', 'donor_profiles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('event_id', 'blood_drive_events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('questionnaire_id', 'questionnaires', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('screening_submissions', true);
    }

    private function createScreeningAnswers(): void
    {
        $this->forge->addField($this->primaryId() + [
            'screening_submission_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'questionnaire_question_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'answer' => ['type' => 'VARCHAR', 'constraint' => 20],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('screening_submission_id', 'screening_submissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('questionnaire_question_id', 'questionnaire_questions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('screening_answers', true);
    }

    private function createDonorDocuments(): void
    {
        $this->forge->addField($this->primaryId() + [
            'donor_profile_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'appointment_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'valid_id'],
            'file_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'original_filename' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'file_size' => ['type' => 'INT', 'constraint' => 10, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'submitted'],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'reviewed_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('donor_profile_id', 'donor_profiles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('appointment_id', 'appointments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('reviewed_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('donor_documents', true);
    }

    private function createDonations(): void
    {
        $this->forge->addField($this->primaryId() + [
            'donation_code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'source_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'appointment'],
            'donor_profile_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'appointment_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'blood_type' => ['type' => 'VARCHAR', 'constraint' => 10],
            'units' => ['type' => 'INT', 'constraint' => 10, 'default' => 1],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending_testing'],
            'recorded_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'recorded_at' => ['type' => 'DATETIME', 'null' => true],
            'verified_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'verified_at' => ['type' => 'DATETIME', 'null' => true],
            'status_updated_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'status_updated_at' => ['type' => 'DATETIME', 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('donation_code');
        $this->forge->addUniqueKey('appointment_id', 'donations_appointment_id_unique');
        $this->forge->addKey(['status', 'created_at'], false, false, 'donations_status_created_at_idx');
        $this->forge->addKey(['blood_type', 'status'], false, false, 'donations_blood_type_status_idx');
        $this->forge->addKey(['event_id', 'status'], false, false, 'donations_event_status_idx');
        $this->forge->addKey(['source_type', 'recorded_at'], false, false, 'donations_source_recorded_at_idx');
        $this->forge->addKey(['appointment_id', 'recorded_at'], false, false, 'donations_appointment_recorded_at_idx');
        $this->forge->addKey(['event_id', 'status', 'source_type'], false, false, 'donations_event_status_source_idx');
        $this->forge->addForeignKey('donor_profile_id', 'donor_profiles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('event_id', 'blood_drive_events', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('appointment_id', 'appointments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('recorded_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('verified_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('status_updated_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('donations', true);
    }

    private function createBloodInventory(): void
    {
        $this->forge->addField($this->primaryId() + [
            'blood_type' => ['type' => 'VARCHAR', 'constraint' => 10],
            'units_available' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'low_threshold' => ['type' => 'INT', 'constraint' => 10, 'default' => 10],
            'critical_threshold' => ['type' => 'INT', 'constraint' => 10, 'default' => 5],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('blood_type');
        $this->forge->createTable('blood_inventory', true);
    }

    private function createBloodInventoryMovements(): void
    {
        $this->forge->addField($this->primaryId() + [
            'blood_inventory_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'movement_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'units' => ['type' => 'INT', 'constraint' => 10],
            'balance_after' => ['type' => 'INT', 'constraint' => 10],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'reference_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'related_donation_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'related_request_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'destination' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'reason' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'processed_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addKey(['created_at'], false, false, 'blood_inventory_movements_created_at_idx');
        $this->forge->addKey(['movement_type', 'created_at'], false, false, 'blood_inventory_movements_type_created_at_idx');
        $this->forge->addKey(['blood_inventory_id', 'created_at'], false, false, 'blood_inventory_movements_inventory_created_at_idx');
        $this->forge->addUniqueKey('related_donation_id', 'unique_donation_inventory_movement');
        $this->forge->addUniqueKey('related_request_id', 'unique_request_inventory_movement');
        $this->forge->addForeignKey('blood_inventory_id', 'blood_inventory', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('related_donation_id', 'donations', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('related_request_id', 'recipient_requests', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('processed_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('blood_inventory_movements', true);
    }

    private function createRecipientRequests(): void
    {
        $this->forge->addField($this->primaryId() + [
            'request_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'requester_name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'requester_age' => ['type' => 'INT', 'constraint' => 3],
            'requester_phone' => ['type' => 'VARCHAR', 'constraint' => 40],
            'requester_email' => ['type' => 'VARCHAR', 'constraint' => 190],
            'requester_address' => ['type' => 'VARCHAR', 'constraint' => 255],
            'release_method' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pickup'],
            'patient_name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'patient_age' => ['type' => 'INT', 'constraint' => 3],
            'patient_sex' => ['type' => 'VARCHAR', 'constraint' => 20],
            'patient_status' => ['type' => 'VARCHAR', 'constraint' => 30],
            'blood_type' => ['type' => 'VARCHAR', 'constraint' => 10],
            'blood_component' => ['type' => 'VARCHAR', 'constraint' => 60],
            'units_needed' => ['type' => 'INT', 'constraint' => 10],
            'diagnosis' => ['type' => 'TEXT'],
            'physician' => ['type' => 'VARCHAR', 'constraint' => 160],
            'hospital_request_form_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'reviewed_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'status_updated_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'status_updated_at' => ['type' => 'DATETIME', 'null' => true],
            'fulfilled_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'fulfilled_at' => ['type' => 'DATETIME', 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('request_code');
        $this->forge->addKey(['status', 'created_at'], false, false, 'recipient_requests_status_created_at_idx');
        $this->forge->addKey(['blood_type', 'status'], false, false, 'recipient_requests_blood_type_status_idx');
        $this->forge->addForeignKey('reviewed_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('status_updated_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('fulfilled_by', 'auth_users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('recipient_requests', true);
    }

    private function createFaqs(): void
    {
        $this->forge->addField($this->primaryId() + [
            'question' => ['type' => 'TEXT'],
            'answer' => ['type' => 'TEXT'],
            'category' => ['type' => 'VARCHAR', 'constraint' => 100],
            'language' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'en'],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            'created_by' => ['type' => 'BIGINT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'BIGINT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
        ] + $this->timestamps());
        $this->forge->addKey('id', true);
        $this->forge->createTable('faqs', true);
    }

    private function createNotifications(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'recipient_role' => ['type' => 'VARCHAR', 'constraint' => 30],
            'recipient_user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'type' => ['type' => 'VARCHAR', 'constraint' => 80],
            'title' => ['type' => 'VARCHAR', 'constraint' => 190],
            'message' => ['type' => 'TEXT'],
            'related_type' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'related_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'payload' => ['type' => 'TEXT', 'null' => true],
            'dedupe_key' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'is_read' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'read_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['recipient_role', 'recipient_user_id', 'is_read', 'created_at'], false, false, 'notifications_recipient_unread_idx');
        $this->forge->addKey(['type', 'related_type', 'related_id'], false, false, 'notifications_related_idx');
        $this->forge->addUniqueKey(['recipient_user_id', 'type', 'dedupe_key'], 'notifications_user_type_dedupe_unique');
        $this->forge->addForeignKey('recipient_user_id', 'auth_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifications', true);
    }

    private function createSecurityLog(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'event_type' => ['type' => 'VARCHAR', 'constraint' => 50],
            'user_id' => ['type' => 'BIGINT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255],
            'details' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('event_type', false, false, 'security_log_event_type_idx');
        $this->forge->createTable('security_log', true);
    }
}
