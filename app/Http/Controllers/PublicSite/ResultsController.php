<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Services\ResultsService;
use App\Services\VotingPeriodService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResultsController extends Controller
{
    public function __invoke(Request $request, VotingPeriodService $periods, ResultsService $results): Response
    {
        $input = $request->validate(['periode_id' => ['nullable', 'integer', 'min:1']]);

        return Inertia::render('public/Results', [
            'title' => $request->routeIs('results') ? 'Hasil Pemilihan' : 'Klasemen',
            'halaman_hasil' => $request->routeIs('results'),
            'laporan' => fn () => $results->summarize($periods->publicPeriod(isset($input['periode_id']) ? (int) $input['periode_id'] : null)),
        ]);
    }
}
