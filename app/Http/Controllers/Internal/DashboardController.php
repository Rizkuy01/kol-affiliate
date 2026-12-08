<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard sesuai role (FR-DSH-01..05). Isi kartu ditambahkan bertahap
 * seiring modul operasional selesai.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('internal/dashboard');
    }
}
