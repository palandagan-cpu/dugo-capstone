<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class QuestionnaireModel extends Model
{
    protected $table = 'questionnaires';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'title',
        'donation_type',
        'is_active',
    ];

    public function activeForType(string $donationType): self
    {
        return $this->where('donation_type', $donationType)
            ->where('is_active', 1)
            ->orderBy('id', 'DESC');
    }
}
