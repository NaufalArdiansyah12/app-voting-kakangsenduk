<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodRequest;
use App\Models\PeriodeVoting;
use App\Services\VotingPeriodService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Periods', [
            'title' => 'Kelola Periode',
            'periode' => PeriodeVoting::query()->latest('tanggal_mulai')->latest('id')->paginate(20)
                ->through(fn (PeriodeVoting $period) => $period->summary()),
        ]);
    }

    public function store(PeriodRequest $request, VotingPeriodService $periods): RedirectResponse
    {
        $periods->save(null, $request->validated());

        return $this->success('Periode berhasil dibuat.');
    }

    public function update(PeriodRequest $request, PeriodeVoting $periode, VotingPeriodService $periods): RedirectResponse
    {
        $periods->save($periode, $request->validated());

        return $this->success('Periode berhasil diperbarui.');
    }

    public function activate(PeriodeVoting $periode, VotingPeriodService $periods): RedirectResponse
    {
        $periods->setStatus($periode, 'Aktif');

        return $this->success('Periode diaktifkan.');
    }

    public function deactivate(PeriodeVoting $periode, VotingPeriodService $periods): RedirectResponse
    {
        $periods->setStatus($periode, 'Nonaktif');

        return $this->success('Periode dinonaktifkan.');
    }

    private function success(string $message): RedirectResponse
    {
        Inertia::flash('message', $message);

        return to_route('admin.periods.index');
    }
}
