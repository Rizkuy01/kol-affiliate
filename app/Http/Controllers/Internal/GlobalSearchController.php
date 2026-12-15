<?php

namespace App\Http\Controllers\Internal;

use App\Domain\Shared\Search\GlobalSearch;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pencarian global di header area internal (FR-DAT-01). */
class GlobalSearchController extends Controller
{
    public function __invoke(Request $request, GlobalSearch $search): JsonResponse
    {
        $term = mb_substr((string) $request->query('q', ''), 0, 100);

        return response()->json($search->search($request->user(), $term));
    }
}
