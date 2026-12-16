<?php

namespace App\Core;

/**
 * Response Class
 *
 * Holds the HTTP status code, headers, and body before sending it to the browser.
 */
class Response
{
    private $status = 200;
    private $headers = [];
    private $body = '';

    public function html($content, $status = 200)
    {
        $this->status = $status;
        $this->headers['Content-Type'] = 'text/html; charset=UTF-8';
        $this->body = $content;
        return $this;
    }

    public function json($data, $status = 200)
    {
        $this->status = $status;
        $this->headers['Content-Type'] = 'application/json; charset=UTF-8';
        $this->body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return $this;
    }

    public function redirect($url, $status = 302)
    {
        $this->status = $status;
        $this->headers['Location'] = $url;
        $this->body = '';
        return $this;
    }

    public function download($content, $filename, $contentType = 'text/csv; charset=UTF-8')
    {
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $filename) ?: 'export.csv';
        $this->status = 200;
        $this->headers['Content-Type'] = $contentType;
        $this->headers['Content-Disposition'] = 'attachment; filename="' . $safeName . '"';
        $this->headers['Cache-Control'] = 'no-store, no-cache, must-revalidate';
        $this->body = $content;
        return $this;
    }

    // Send headers and print the body
    public function send()
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo $this->body;
    }
}
