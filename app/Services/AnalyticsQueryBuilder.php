<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\QueryHelper;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class AnalyticsQueryBuilder
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function donorBuilder(array $filters, string $orderBy = 'created'): BaseBuilder
    {
        $builder = $this->db->table('donor_profiles')
            ->select("donor_profiles.id, donor_profiles.donor_code, CONCAT(donor_profiles.first_name, ' ', donor_profiles.last_name) AS donor_name, donor_profiles.blood_type, donor_profiles.profile_status, donor_profiles.created_at, auth_users.active", false)
            ->join('auth_users', 'auth_users.id = donor_profiles.user_id', 'left')
            ->where('donor_profiles.deleted_at', null);

        $this->applyDate($builder, 'donor_profiles.created_at', $filters);

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('donor_profiles.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['profile_status'] !== '') {
            $builder->where('donor_profiles.profile_status', (string) $filters['profile_status']);
        }

        $this->applyAccessFilter($builder, $filters);

        if ($orderBy === 'profile_status') {
            $builder->orderBy('donor_profiles.profile_status', 'ASC');
        } else {
            $builder->orderBy('donor_profiles.created_at', 'DESC');
        }

        return $builder;
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function screeningBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('screening_submissions')
            ->select('screening_submissions.*')
            ->join('donor_profiles', 'donor_profiles.id = screening_submissions.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = screening_submissions.event_id', 'left')
            ->where('screening_submissions.deleted_at', null);

        $this->applyDate($builder, 'screening_submissions.submitted_at', $filters);
        $this->applyEventFilters($builder, $filters, 'screening_submissions.event_id');

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('donor_profiles.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['screening_type'] !== '') {
            $builder->where('screening_submissions.donation_type', (string) $filters['screening_type']);
        }

        return $builder;
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function appointmentBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('appointments')
            ->select("appointments.id, appointments.appointment_code, appointments.scheduled_at, appointments.donation_type, appointments.status, donor_profiles.donor_code, CONCAT(donor_profiles.first_name, ' ', donor_profiles.last_name) AS donor_name, donor_profiles.blood_type, blood_drive_events.title AS event_title, blood_drive_events.location AS event_location, organizations.name AS organization_name", false)
            ->join('donor_profiles', 'donor_profiles.id = appointments.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->where('appointments.deleted_at', null);

        $this->applyDate($builder, 'appointments.scheduled_at', $filters);
        $this->applyEventFilters($builder, $filters, 'appointments.event_id');

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('donor_profiles.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['appointment_status'] !== '') {
            $builder->where('appointments.status', (string) $filters['appointment_status']);
        }

        if ((string) $filters['screening_type'] !== '') {
            $builder->where('appointments.donation_type', (string) $filters['screening_type']);
        }

        return $builder->orderBy('appointments.scheduled_at', 'DESC');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function donationBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('donations')
            ->select("donations.id, donations.donation_code, donations.source_type, donations.blood_type, donations.units, donations.status, donations.recorded_by, donations.recorded_at, donations.created_at, donations.status_updated_at, appointments.appointment_code, appointments.donation_type, donor_profiles.donor_code, CONCAT(donor_profiles.first_name, ' ', donor_profiles.last_name) AS donor_name, blood_drive_events.title AS event_title, organizations.name AS organization_name", false)
            ->join('appointments', 'appointments.id = donations.appointment_id', 'left')
            ->join('donor_profiles', 'donor_profiles.id = donations.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = donations.event_id', 'left')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->where('donations.deleted_at', null);

        $this->applyDate($builder, 'donations.recorded_at', $filters);
        $this->applyEventFilters($builder, $filters, 'donations.event_id');

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('donations.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['donation_status'] !== '') {
            $builder->where('donations.status', (string) $filters['donation_status']);
        }

        if ((string) $filters['donation_source_type'] !== '') {
            $builder->where('donations.source_type', (string) $filters['donation_source_type']);
        }

        if ((string) $filters['donation_appointment_link'] === 'linked') {
            $builder->where('donations.appointment_id IS NOT NULL', null, false);
        }

        if ((string) $filters['donation_appointment_link'] === 'none') {
            $builder->where('donations.appointment_id IS NULL', null, false);
        }

        if ((string) $filters['screening_type'] !== '') {
            $builder->where('appointments.donation_type', (string) $filters['screening_type']);
        }

        return $builder->orderBy('donations.recorded_at', 'DESC');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function inventoryMovementBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('blood_inventory_movements')
            ->select("blood_inventory_movements.id, blood_inventory_movements.movement_type, blood_inventory_movements.units, blood_inventory_movements.balance_after, blood_inventory_movements.processed_by, blood_inventory_movements.destination, blood_inventory_movements.reason, blood_inventory_movements.note, blood_inventory_movements.created_at, blood_inventory.blood_type, donations.donation_code, CASE WHEN blood_inventory_movements.movement_type = 'donation_available' THEN donations.source_type ELSE '' END AS donation_source_type, donations.status AS donation_status, recipient_requests.request_code, recipient_requests.status AS request_status", false)
            ->join('blood_inventory', 'blood_inventory.id = blood_inventory_movements.blood_inventory_id')
            ->join('donations', 'donations.id = blood_inventory_movements.related_donation_id', 'left')
            ->join('recipient_requests', 'recipient_requests.id = blood_inventory_movements.related_request_id', 'left')
            ->where('blood_inventory_movements.deleted_at', null);

        $this->applyDate($builder, 'blood_inventory_movements.created_at', $filters);

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('blood_inventory.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['movement_type'] !== '') {
            $builder->where('blood_inventory_movements.movement_type', (string) $filters['movement_type']);
        }

        return $builder->orderBy('blood_inventory_movements.created_at', 'DESC');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function requestBuilder(array $filters): BaseBuilder
    {
        $builder = $this->db->table('recipient_requests')
            ->select('recipient_requests.id, recipient_requests.request_code, recipient_requests.patient_name, recipient_requests.patient_status, recipient_requests.blood_type, recipient_requests.blood_component, recipient_requests.units_needed, recipient_requests.status, recipient_requests.fulfilled_at, recipient_requests.created_at')
            ->where('recipient_requests.deleted_at', null);

        $this->applyDate($builder, 'recipient_requests.created_at', $filters);

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('recipient_requests.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['request_status'] !== '') {
            $builder->where('recipient_requests.status', (string) $filters['request_status']);
        }

        if ((string) $filters['priority'] !== '') {
            $builder->where('recipient_requests.patient_status', (string) $filters['priority']);
        }

        return $builder->orderBy('recipient_requests.created_at', 'DESC');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function organizationBuilder(array $filters): BaseBuilder
    {
        $eventCountBuilder = $this->db->table('blood_drive_events')
            ->select('organization_id, COUNT(*) AS event_count')
            ->where('deleted_at', null);
        $this->applyDate($eventCountBuilder, 'event_date', $filters, true);

        if ((int) $filters['event_id'] > 0) {
            $eventCountBuilder->where('id', (int) $filters['event_id']);
        }

        $eventCounts = $eventCountBuilder
            ->groupBy('organization_id')
            ->getCompiledSelect();

        $appointmentCountBuilder = $this->db->table('appointments')
            ->select("blood_drive_events.organization_id, COUNT(appointments.id) AS appointment_count, SUM(CASE WHEN appointments.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in_count", false)
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id')
            ->where('appointments.deleted_at', null);
        $this->applyDate($appointmentCountBuilder, 'appointments.scheduled_at', $filters);

        if ((int) $filters['event_id'] > 0) {
            $appointmentCountBuilder->where('appointments.event_id', (int) $filters['event_id']);
        }

        $appointmentCounts = $appointmentCountBuilder
            ->groupBy('blood_drive_events.organization_id')
            ->getCompiledSelect();

        $donationCountBuilder = $this->db->table('donations')
            ->select("blood_drive_events.organization_id, COUNT(donations.id) AS event_linked_donation_count, SUM(CASE WHEN donations.source_type = 'appointment' THEN 1 ELSE 0 END) AS appointment_donation_count, SUM(CASE WHEN donations.source_type = 'walk_in' THEN 1 ELSE 0 END) AS walk_in_donation_count, SUM(CASE WHEN donations.source_type = 'manual' THEN 1 ELSE 0 END) AS manual_donation_count, SUM(CASE WHEN donations.status = 'pending_testing' THEN 1 ELSE 0 END) AS pending_testing_count, SUM(CASE WHEN donations.status = 'available' THEN 1 ELSE 0 END) AS available_count, SUM(CASE WHEN donations.status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count, SUM(CASE WHEN donations.status = 'discarded' THEN 1 ELSE 0 END) AS discarded_count", false)
            ->join('blood_drive_events', 'blood_drive_events.id = donations.event_id')
            ->where('donations.deleted_at', null)
            ->where('blood_drive_events.deleted_at', null);
        $this->applyDate($donationCountBuilder, 'donations.recorded_at', $filters);

        if ((int) $filters['event_id'] > 0) {
            $donationCountBuilder->where('donations.event_id', (int) $filters['event_id']);
        }

        $donationCounts = $donationCountBuilder
            ->groupBy('blood_drive_events.organization_id')
            ->getCompiledSelect();

        $builder = $this->db->table('organizations')
            ->select('organizations.id, organizations.organization_code, organizations.name, organizations.organization_type, organizations.contact_person, organizations.email, COALESCE(event_counts.event_count, 0) AS event_count, COALESCE(appointment_counts.appointment_count, 0) AS appointment_count, COALESCE(appointment_counts.checked_in_count, 0) AS checked_in_count, COALESCE(donation_counts.appointment_donation_count, 0) AS appointment_donation_count, COALESCE(donation_counts.walk_in_donation_count, 0) AS walk_in_donation_count, COALESCE(donation_counts.manual_donation_count, 0) AS manual_donation_count, COALESCE(donation_counts.event_linked_donation_count, 0) AS event_linked_donation_count, COALESCE(donation_counts.pending_testing_count, 0) AS pending_testing_count, COALESCE(donation_counts.available_count, 0) AS available_count, COALESCE(donation_counts.rejected_count, 0) AS rejected_count, COALESCE(donation_counts.discarded_count, 0) AS discarded_count', false)
            ->join('(' . $eventCounts . ') event_counts', 'event_counts.organization_id = organizations.id', 'left', false)
            ->join('(' . $appointmentCounts . ') appointment_counts', 'appointment_counts.organization_id = organizations.id', 'left', false)
            ->join('(' . $donationCounts . ') donation_counts', 'donation_counts.organization_id = organizations.id', 'left', false)
            ->where('organizations.deleted_at', null);

        if ((int) $filters['organization_id'] > 0) {
            $builder->where('organizations.id', (int) $filters['organization_id']);
        }

        if ((int) $filters['event_id'] > 0) {
            $builder
                ->join('blood_drive_events selected_events', 'selected_events.organization_id = organizations.id', 'inner')
                ->where('selected_events.id', (int) $filters['event_id'])
                ->where('selected_events.deleted_at', null);
        }

        return $builder->orderBy('organizations.name', 'ASC');
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function inventoryRows(array $filters): array
    {
        $builder = $this->db->table('blood_inventory')
            ->select('blood_type, units_available, low_threshold, critical_threshold')
            ->where('deleted_at', null);

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('blood_type', (string) $filters['blood_type']);
        }

        return $builder->orderBy('blood_type', 'ASC')->get()->getResultArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function eventRows(array $filters, int $limit = 50): array
    {
        $appointmentCounts = $this->db->table('appointments')
            ->select('event_id, COUNT(*) AS appointment_count')
            ->where('deleted_at', null)
            ->groupBy('event_id')
            ->getCompiledSelect();
        $donationCounts = $this->db->table('donations')
            ->select("event_id, COUNT(*) AS donation_count, COALESCE(SUM(units), 0) AS donation_units, SUM(CASE WHEN source_type = 'appointment' THEN 1 ELSE 0 END) AS appointment_donation_count, SUM(CASE WHEN source_type = 'walk_in' THEN 1 ELSE 0 END) AS walk_in_donation_count, SUM(CASE WHEN source_type = 'manual' THEN 1 ELSE 0 END) AS manual_donation_count, SUM(CASE WHEN status = 'pending_testing' THEN 1 ELSE 0 END) AS pending_testing_count, SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_count, SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count, SUM(CASE WHEN status = 'discarded' THEN 1 ELSE 0 END) AS discarded_count", false)
            ->where('deleted_at', null)
            ->groupBy('event_id')
            ->getCompiledSelect();

        $builder = $this->db->table('blood_drive_events')
            ->select('blood_drive_events.id, blood_drive_events.title, blood_drive_events.location, blood_drive_events.event_date, blood_drive_events.start_time, blood_drive_events.end_time, blood_drive_events.status, organizations.name AS organization_name, COALESCE(appointment_counts.appointment_count, 0) AS appointment_count, COALESCE(donation_counts.donation_count, 0) AS donation_count, COALESCE(donation_counts.donation_units, 0) AS donation_units, COALESCE(donation_counts.appointment_donation_count, 0) AS appointment_donation_count, COALESCE(donation_counts.walk_in_donation_count, 0) AS walk_in_donation_count, COALESCE(donation_counts.manual_donation_count, 0) AS manual_donation_count, COALESCE(donation_counts.pending_testing_count, 0) AS pending_testing_count, COALESCE(donation_counts.available_count, 0) AS available_count, COALESCE(donation_counts.rejected_count, 0) AS rejected_count, COALESCE(donation_counts.discarded_count, 0) AS discarded_count', false)
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->join('(' . $appointmentCounts . ') appointment_counts', 'appointment_counts.event_id = blood_drive_events.id', 'left', false)
            ->join('(' . $donationCounts . ') donation_counts', 'donation_counts.event_id = blood_drive_events.id', 'left', false)
            ->where('blood_drive_events.deleted_at', null);

        $this->applyDate($builder, 'blood_drive_events.event_date', $filters, true);
        $this->applyEventFilters($builder, $filters, 'blood_drive_events.id');

        return $builder
            ->orderBy('blood_drive_events.event_date', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function calendarEventRows(array $filters, int $limit = 50): array
    {
        $builder = $this->db->table('blood_drive_events')
            ->select('blood_drive_events.id, blood_drive_events.event_code, blood_drive_events.title, blood_drive_events.location, blood_drive_events.event_date, blood_drive_events.start_time, blood_drive_events.end_time, blood_drive_events.available_slots, blood_drive_events.status, organizations.name AS organization_name, organizations.president_term')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->where('blood_drive_events.deleted_at', null);

        $this->applyDate($builder, 'blood_drive_events.event_date', $filters, true);
        $this->applyEventFilters($builder, $filters, 'blood_drive_events.id');
        $this->applyCalendarStatusFilter($builder, $filters, 'blood_drive_events.status');

        if ((string) $filters['record_type'] === 'organization_drives') {
            $builder->where('blood_drive_events.organization_id IS NOT NULL', null, false);
        }

        return $builder
            ->orderBy('blood_drive_events.event_date', 'ASC')
            ->orderBy('blood_drive_events.start_time', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function calendarAppointmentRows(array $filters, int $limit = 50): array
    {
        $builder = $this->appointmentBuilder($filters);
        $this->applyCalendarStatusFilter($builder, $filters, 'appointments.status');

        return $builder
            ->orderBy('appointments.scheduled_at', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function appointmentDailySummaries(array $filters): array
    {
        $builder = $this->db->table('appointments')
            ->select("DATE(appointments.scheduled_at) AS appointment_date, COUNT(*) AS appointment_count, SUM(CASE WHEN appointments.status IN ('booked', 'pending_review') THEN 1 ELSE 0 END) AS pending_review_count", false)
            ->join('donor_profiles', 'donor_profiles.id = appointments.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->where('appointments.deleted_at', null);

        $this->applyDate($builder, 'appointments.scheduled_at', $filters);
        $this->applyEventFilters($builder, $filters, 'appointments.event_id');
        $this->applyCalendarStatusFilter($builder, $filters, 'appointments.status');

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('donor_profiles.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['screening_type'] !== '') {
            $builder->where('appointments.donation_type', (string) $filters['screening_type']);
        }

        return $builder
            ->groupBy('appointment_date')
            ->orderBy('appointment_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function appointmentTimeSlotSummaries(array $filters): array
    {
        $builder = $this->db->table('appointments')
            ->select("DATE(appointments.scheduled_at) AS appointment_date, HOUR(appointments.scheduled_at) AS appointment_hour, COUNT(*) AS appointment_count, SUM(CASE WHEN appointments.status IN ('booked', 'pending_review') THEN 1 ELSE 0 END) AS pending_review_count", false)
            ->join('donor_profiles', 'donor_profiles.id = appointments.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->where('appointments.deleted_at', null);

        $this->applyDate($builder, 'appointments.scheduled_at', $filters);
        $this->applyEventFilters($builder, $filters, 'appointments.event_id');
        $this->applyCalendarStatusFilter($builder, $filters, 'appointments.status');

        if ((string) $filters['blood_type'] !== '') {
            $builder->where('donor_profiles.blood_type', (string) $filters['blood_type']);
        }

        if ((string) $filters['screening_type'] !== '') {
            $builder->where('appointments.donation_type', (string) $filters['screening_type']);
        }

        return $builder
            ->groupBy('appointment_date')
            ->groupBy('appointment_hour')
            ->orderBy('appointment_date', 'ASC')
            ->orderBy('appointment_hour', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function applyCalendarStatusFilter(BaseBuilder $builder, array $filters, string $statusColumn): void
    {
        $status = (string) ($filters['status'] ?? '');

        if ($status === '') {
            return;
        }

        if ($status === 'pending_review') {
            $builder->groupStart()->where($statusColumn, 'booked')->orWhere($statusColumn, 'pending_review')->groupEnd();

            return;
        }

        $builder->where($statusColumn, $status);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function applyDate(BaseBuilder $builder, string $column, array $filters, bool $dateOnly = false): void
    {
        if ((string) $filters['date_from'] !== '') {
            $builder->where($column . ' >=', (string) $filters['date_from'] . ($dateOnly ? '' : ' 00:00:00'));
        }

        if ((string) $filters['date_to'] !== '') {
            $builder->where($column . ' <=', (string) $filters['date_to'] . ($dateOnly ? '' : ' 23:59:59'));
        }
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function applyEventFilters(BaseBuilder $builder, array $filters, string $eventColumn): void
    {
        if ((int) $filters['event_id'] > 0) {
            $builder->where($eventColumn, (int) $filters['event_id']);
        }

        if ((int) $filters['organization_id'] > 0) {
            $builder->where('blood_drive_events.organization_id', (int) $filters['organization_id']);
        }
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function applyAccessFilter(BaseBuilder $builder, array $filters): void
    {
        QueryHelper::applyAccessFilter($builder, (string) ($filters['access'] ?? ''));
    }
}
