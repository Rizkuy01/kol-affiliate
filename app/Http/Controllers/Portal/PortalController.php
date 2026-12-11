<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Talent\Models\Talent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Dasar controller Portal Talent: talent diisi middleware `talent.linked`. */
abstract class PortalController extends Controller
{
    protected function talent(Request $request): Talent
    {
        /** @var Talent */
        return $request->attributes->get('talent');
    }
}
