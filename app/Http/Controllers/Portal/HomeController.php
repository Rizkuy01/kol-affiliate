<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Talent\Models\Talent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda Portal Talent (FR-PTL-01). Kartu ringkas ditambahkan bersama modul Portal.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var Talent $talent Diisi middleware `talent.linked`. */
        $talent = $request->attributes->get('talent');

        return Inertia::render('portal/home', [
            'talentName' => $talent->name,
        ]);
    }
}
