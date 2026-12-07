<?php

namespace App\Http\Controllers;

use App\Services\SystemCheck;
use Inertia\Inertia;
use Inertia\Response;

class SystemCheckController extends Controller
{
    public function __invoke(SystemCheck $check): Response
    {
        return Inertia::render('System/Check', [
            'checks' => $check->run(),
        ]);
    }
}
