<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Database error messages quote the values of the failed statement, i.e.
 * ticket content. Those must not reach the log or failed_jobs, where they
 * would outlive the erasure of the ticket.
 */
class ScrubbedException
{
    public static function from(Throwable $e): Throwable
    {
        if (! $e instanceof QueryException && ! $e instanceof PDOException) {
            return $e;
        }

        return new RuntimeException("Datenbankfehler (SQLSTATE {$e->getCode()}), Details ausgeblendet.");
    }
}
