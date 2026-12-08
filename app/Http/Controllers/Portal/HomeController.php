<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda Portal Talent (FR-PTL-01). Kartu ringkas ditambahkan bersama modul Portal.
 */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('portal/home');
    }
}
