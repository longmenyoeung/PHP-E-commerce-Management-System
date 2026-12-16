<?php

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * AdminMiddleware
 *
 * Ensures only users with role = 'admin' can enter the /admin area.
 */
class AdminMiddleware
{
    public function handle(Request $request): ?Response
    {
        if (!is_logged_in()) {
            flash('error', __('msg.admin_required'));
            return redirect('/login');
        }

        if (!is_admin()) {
            $html = view_render('errors/403', [], 'layouts/app');
            return (new Response())->html($html, 403);
        }

        return null;
    }
}
