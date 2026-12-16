<?php

namespace App\Core;

/**
 * Base Controller
 *
 * All controllers extend this class so they share common helper methods:
 * - view() to show an HTML page
 * - redirect() / back() to move to another URL
 * - checkCsrf() to protect forms from fake submissions
 */
abstract class Controller
{
    // Render a view file inside a layout and return a Response
    protected function view($view, $data = [], $layout = 'layouts/app')
    {
        $html = view_render($view, $data, $layout);
        $response = new Response();
        return $response->html($html);
    }

    protected function redirect($path, $status = 302)
    {
        return redirect($path, $status);
    }

    // Send the user back to the previous page
    protected function back($fallback = '/')
    {
        if (!empty($_SERVER['HTTP_REFERER'])) {
            $response = new Response();
            return $response->redirect($_SERVER['HTTP_REFERER']);
        }
        return $this->redirect($fallback);
    }

    protected function json($data, $status = 200)
    {
        return json_response($data, $status);
    }

    // Verify the hidden _token field on POST forms
    protected function checkCsrf(Request $request)
    {
        $token = $request->input('_token');
        if (!verify_csrf($token)) {
            flash('error', __('msg.csrf_invalid'));
            return false;
        }
        return true;
    }
}
