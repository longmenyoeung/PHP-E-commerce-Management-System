<?php

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * AuthMiddleware
 *
 * Protects routes that require the user to be logged in.
 */
class AuthMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!is_logged_in()) {
            flash('error', __('msg.auth_required'));
            return redirect('/login');
        }

        return null;
    }
}
