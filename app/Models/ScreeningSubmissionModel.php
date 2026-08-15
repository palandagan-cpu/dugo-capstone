<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ScreeningSubmissionModel extends Model
{
    protected $table = 'screening_submissions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'donor_profile_id',
        'event_id',
        'questionnaire_id',
        'donation_type',
        'result',
        'remarks',
        'submitted_at',
    ];
}
