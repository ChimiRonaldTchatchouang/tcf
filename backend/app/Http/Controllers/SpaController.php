<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SpaController extends Controller
{
    public function __invoke(): Response
    {
        $index = public_path('app/index.html');

        abort_unless(is_file($index), 404, __('app.not_built'));

        return response(file_get_contents($index), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            // index.html ne doit jamais être mis en cache : il pointe vers les fichiers versionnés.
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
