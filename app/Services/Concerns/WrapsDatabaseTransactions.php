<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use Throwable;

trait WrapsDatabaseTransactions
{
    protected function transaction(callable $work): mixed
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $result = $work();
        } catch (Throwable $exception) {
            $db->transRollback();

            throw $exception;
        }

        $db->transCommit();

        if (! $db->transStatus()) {
            throw new \RuntimeException('Database transaction failed.');
        }

        return $result;
    }
}
