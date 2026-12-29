<?php

namespace App\Jobs\Middleware;

use App\Support\ScrubbedException;
use Closure;
use Throwable;

class ScrubDatabaseErrors
{
    public function handle(object $job, Closure $next): void
    {
        try {
            $next($job);
        } catch (Throwable $e) {
            throw ScrubbedException::from($e);
        }
    }
}
