<?php

// app/Http/Middleware/EnsureLevelAtMost.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureLevelAtMost
{
    public function handle(Request $request, Closure $next, int $maxLevel)
    {
        $user = $request->user();
        abort_unless($user && $user->level() !== null && $user->level() <= $maxLevel, 403);
        return $next($request);
    }
}
