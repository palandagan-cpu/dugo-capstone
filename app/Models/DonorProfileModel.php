<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class DonorProfileModel extends Model
{
    protected $table = 'donor_profiles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'donor_code',
        'qr_generated_at',
        'first_name',
        'last_name',
        'sex',
        'birthdate',
        'weight_kg',
        'blood_type',
        'address',
        'contact_number',
        'emergency_contact_name',
        'emergency_contact_number',
        'last_donation_at',
    ];

    public function search(string $term): self
    {
        if ($term === '') {
            return $this;
        }

        return $this->groupStart()
            ->like('donor_profiles.first_name', $term)
            ->orLike('donor_profiles.last_name', $term)
            ->orLike('donor_profiles.donor_code', $term)
            ->orLike('donor_profiles.contact_number', $term)
            ->orLike('auth_identities.secret', $term)
            ->groupEnd();
    }

    public function filterByBloodType(string $bloodType): self
    {
        if ($bloodType !== '') {
            return $this->where('donor_profiles.blood_type', $bloodType);
        }

        return $this;
    }

    public function withAuthAndIdentity(): self
    {
        return $this->select('donor_profiles.*, auth_users.active, auth_users.status, auth_users.status_message, auth_identities.secret AS email')
            ->join('auth_users', 'auth_users.id = donor_profiles.user_id', 'left')
            ->join('auth_identities', "auth_identities.user_id = donor_profiles.user_id AND auth_identities.type = 'email_password'", 'left');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function donorOptions(): array
    {
        return $this->select('id, donor_code, first_name, last_name, blood_type, contact_number')
            ->orderBy('last_name', 'ASC')
            ->orderBy('first_name', 'ASC')
            ->limit(250)
            ->findAll();
    }

    public function totalActiveCount(): int
    {
        return $this->countAllResults();
    }

    public function countNewThisWeek(): int
    {
        return $this->where('created_at >=', date('Y-m-d 00:00:00', strtotime('-6 days')))
            ->countAllResults();
    }

    public function sortDonors(string $sort): self
    {
        match ($sort) {
            'created_asc' => $this->orderBy('donor_profiles.created_at', 'ASC'),
            'name_asc' => $this->orderBy('donor_profiles.last_name', 'ASC')->orderBy('donor_profiles.first_name', 'ASC'),
            'name_desc' => $this->orderBy('donor_profiles.last_name', 'DESC')->orderBy('donor_profiles.first_name', 'DESC'),
            'blood_type_asc' => $this->orderBy('donor_profiles.blood_type', 'ASC')->orderBy('donor_profiles.created_at', 'DESC'),
            default => $this->orderBy('donor_profiles.created_at', 'DESC'),
        };

        return $this;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, pager: \CodeIgniter\Pager\Pager}
     */
    public function listPaginated(array $filters, int $perPage = 10): array
    {
        $builder = $this->withAuthAndIdentity()
            ->where('donor_profiles.deleted_at', null)
            ->search((string) $filters['search'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->sortDonors((string) $filters['sort'])
            ->builder();

        \App\Support\QueryHelper::applyAccessFilter($builder, (string) $filters['access']);

        return \App\Support\QueryHelper::paginateBuilder($builder, (int) $filters['page'], $perPage);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByQrToken(string $qrToken): ?array
    {
        return $this->where('qr_token', $qrToken)
            ->where('deleted_at', null)
            ->first();
    }
}
