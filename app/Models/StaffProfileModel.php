<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class StaffProfileModel extends Model
{
    protected $table = 'staff_profiles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id',
        'staff_code',
        'position',
        'contact_number',
    ];
}
