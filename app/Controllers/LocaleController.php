<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): Response
    {
        set_locale($locale);

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            $refHost = parse_url($referer, PHP_URL_HOST);
            $curHost = $_SERVER['HTTP_HOST'] ?? '';
            $curHostOnly = explode(':', $curHost)[0];
            if ($refHost === null || $refHost === $curHost || $refHost === $curHostOnly) {
                return (new Response())->redirect($referer);
            }
        }

        return $this->redirect('/');
    }
}
