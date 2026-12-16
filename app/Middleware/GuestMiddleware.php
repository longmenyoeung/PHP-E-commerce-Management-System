<?php

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * GuestMiddleware
 *
 * Prevents logged-in users from visiting login or registration pages.
 */
class GuestMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (is_logged_in()) {
            return redirect(is_admin() ? '/admin' : '/');
        }

        return null;
    }
}
