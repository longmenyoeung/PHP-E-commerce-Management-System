<?php

use App\Core\Response;

/**
 * Response Helper Functions
 *
 * Short functions to render HTML pages, redirect users, or send JSON.
 */

// Load a view file (e.g. "home/index") and wrap it inside a layout file (e.g. "layouts/app")
function view_render($view, $data = [], $layout = 'layouts/app')
{
    $viewFile = base_path('resources/views/' . $view . '.php');
    if (!file_exists($viewFile)) {
        throw new RuntimeException('View not found: ' . $viewFile);
    }

    // Turn array keys like ['title' => 'Home'] into variables like $title
    extract($data, EXTR_SKIP);

    // Capture the view's HTML output into the $content variable
    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    // If no layout is needed, return the view HTML directly
    if ($layout === null) {
        return $content;
    }

    $layoutFile = base_path('resources/views/' . $layout . '.php');
    if (!file_exists($layoutFile)) {
        throw new RuntimeException('Layout not found: ' . $layoutFile);
    }

    // Now render the layout (which prints $content in the middle)
    ob_start();
    require $layoutFile;
    return ob_get_clean();
}

// Redirect the browser to another page
function redirect($path, $status = 302)
{
    $response = new Response();
    return $response->redirect(url($path), $status);
}

// Send a JSON response
function json_response($data, $status = 200)
{
    $response = new Response();
    return $response->json($data, $status);
}
