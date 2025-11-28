<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Stop Laravel from redirecting to 'login' route.
     */
    protected function redirectTo($request): ?string
    {
        return null; // kembalikan null → Laravel akan lempar 401 jika tidak ada token
    }
}
