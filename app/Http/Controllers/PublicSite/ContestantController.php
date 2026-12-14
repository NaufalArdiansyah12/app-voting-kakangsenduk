<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogueRequest;
use App\Models\Kontestan;
use App\Services\ContestantCatalogue;
use App\Services\SupportMessages;
use App\Services\VotingPeriodService;
use Inertia\Inertia;
use Inertia\Response;

class ContestantController extends Controller
{
    public function index(CatalogueRequest $request, VotingPeriodService $periods, ContestantCatalogue $catalogue): Response
    {
        $id = $request->validated('periode_id');
        $period = $periods->publicPeriod($id === null ? null : (int) $id);
        $filters = $request->safe()->only(['keyword', 'kategori', 'periode_id']);

        return Inertia::render('public/Contestants', [
            'title' => 'Daftar Kontestan',
            'periode' => $period?->summary(),
            'kontestan' => $catalogue->paginate($period, $filters),
            'filter' => $filters,
        ]);
    }

    public function show(Kontestan $kontestan, VotingPeriodService $periods, SupportMessages $support): Response
    {
        $period = $periods->publicPeriod($kontestan->periode_id);

        return Inertia::render('public/Contestant', [
            'title' => $kontestan->nama,
            'pesan_dukungan' => fn () => $support->latest($period->id, $kontestan->id),
            'periode' => $period->summary(),
            'kontestan' => $kontestan->publicProfile() + $kontestan->only(['tempat_lahir', 'visi', 'misi', 'prestasi']) + [
                'tanggal_lahir' => $kontestan->tanggal_lahir?->toDateString(),
            ],
        ]);
    }
}
