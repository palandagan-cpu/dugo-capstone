<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Model;

class CodeGeneratorService
{
    public function uniqueCode(Model $model, string $field, string $prefix): string
    {
        do {
            $code = generate_reference_code($prefix);
        } while ($model->where($field, $code)->first() !== null);

        return $code;
    }
}
