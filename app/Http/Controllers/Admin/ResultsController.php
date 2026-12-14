<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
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
        $dashboard = $request->routeIs('admin.dashboard');

        return Inertia::render($dashboard ? 'admin/Dashboard' : 'admin/Results', [
            'title' => $dashboard ? 'Dashboard Admin' : 'Monitoring Hasil Voting',
            'laporan' => fn () => $results->summarize($periods->current(isset($input['periode_id']) ? (int) $input['periode_id'] : null)),
            'total_pemilih' => fn () => $dashboard ? User::query()->where('role', 'pemilih')->count() : null,
            'pilihan_periode' => fn () => $periods->options(),
        ]);
    }
}
