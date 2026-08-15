<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class OrganizationModel extends Model
{
    protected $table = 'organizations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id',
        'organization_code',
        'name',
        'organization_type',
        'contact_person',
        'president_term',
        'contact_number',
        'email',
        'address',
    ];

    public function withAuthAndIdentity(): self
    {
        return $this->select('organizations.*, auth_users.active, auth_users.status, auth_users.status_message, auth_identities.secret AS login_email')
            ->join('auth_users', 'auth_users.id = organizations.user_id', 'left')
            ->join('auth_identities', "auth_identities.user_id = organizations.user_id AND auth_identities.type = 'email_password'", 'left');
    }

    public function withEventStats(): self
    {
        $eventCounts = $this->db->table('blood_drive_events')
            ->select('organization_id, COUNT(*) AS event_count')
            ->where('deleted_at', null)
            ->groupBy('organization_id')
            ->getCompiledSelect();

        return $this->select('organizations.*, COALESCE(event_counts.event_count, 0) AS event_count')
            ->join('(' . $eventCounts . ') event_counts', 'event_counts.organization_id = organizations.id', 'left', false);
    }

    public function sortOrganizations(string $sort): self
    {
        match ($sort) {
            'created_asc' => $this->orderBy('organizations.created_at', 'ASC'),
            'name_asc' => $this->orderBy('organizations.name', 'ASC'),
            'name_desc' => $this->orderBy('organizations.name', 'DESC'),
            'events_desc' => $this->orderBy('event_count', 'DESC')->orderBy('organizations.created_at', 'DESC'),
            'events_asc' => $this->orderBy('event_count', 'ASC')->orderBy('organizations.created_at', 'DESC'),
            default => $this->orderBy('organizations.created_at', 'DESC'),
        };

        return $this;
    }

    public function search(string $term): self
    {
        if ($term === '') {
            return $this;
        }

        return $this->groupStart()
            ->like('organizations.name', $term)
            ->orLike('organizations.organization_code', $term)
            ->orLike('organizations.contact_person', $term)
            ->orLike('organizations.email', $term)
            ->orLike('auth_identities.secret', $term)
            ->groupEnd();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function organizationOptions(): array
    {
        return $this->select('id, name')
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Returns paginated organizations with auth, identity, and event stats.
     *
     * @param array<string, mixed> $filters  Parsed filters from FilterSet
     * @param int $perPage
     * @return array{items: list<array>, total: int, page: int, perPage: int, totalPages: int, showing: int}
     */
    public function listPaginated(array $filters, int $perPage = 10): array
    {
        $builder = $this->withAuthAndIdentity()
            ->withEventStats()
            ->where('organizations.deleted_at', null)
            ->search((string) ($filters['search'] ?? ''))
            ->sortOrganizations((string) ($filters['sort'] ?? 'created_desc'))
            ->builder();

        \App\Support\QueryHelper::applyAccessFilter($builder, (string) ($filters['access'] ?? ''));

        return \App\Support\QueryHelper::paginateBuilder($builder, (int) ($filters['page'] ?? 1), $perPage);
    }
}
