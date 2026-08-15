<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class SecurityLogModel extends Model
{
    protected $table = 'security_log';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'event_type',
        'user_id',
        'ip_address',
        'user_agent',
        'details',
        'created_at',
    ];
}
