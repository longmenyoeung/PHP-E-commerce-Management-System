<?php

namespace App\Core;

/**
 * Request Class
 *
 * Makes it easy to read the current URL, HTTP method (GET/POST), form inputs, and uploaded files.
 */
class Request
{
    // Returns 'GET' or 'POST'
    public function method()
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    // Returns the clean URL path, such as "/" or "/products" or "/admin/orders"
    public function path()
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if ($uri === false || $uri === null) {
            $uri = '/';
        }

        // Remove the subfolder path (for example "/E-commerceManagementSystem/public")
        $scriptFolder = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptFolder !== '/' && $scriptFolder !== '.' && $scriptFolder !== '\\') {
            if (strpos($uri, $scriptFolder) === 0) {
                $uri = substr($uri, strlen($scriptFolder));
            }
        }

        $uri = '/' . trim($uri, '/');
        return $uri === '' ? '/' : $uri;
    }

    // Read a value from the URL query string (?search=laptop)
    public function query($key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    // Read a value from a POST form (or fall back to GET)
    public function input($key, $default = null)
    {
        if (isset($_POST[$key])) {
            return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
        }
        return $this->query($key, $default);
    }

    // Get all GET + POST values in one clean array
    public function all()
    {
        $data = array_merge($_GET, $_POST);
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = trim($value);
            }
        }
        return $data;
    }

    // Get an uploaded file from $_FILES (returns null if no file was chosen)
    public function file($key)
    {
        if (!isset($_FILES[$key]) || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $_FILES[$key];
    }
}
