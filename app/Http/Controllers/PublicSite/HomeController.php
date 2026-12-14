<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Kontestan;
use App\Models\VoteOrder;
use App\Services\SupportMessages;
use App\Services\VotingPeriodService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(VotingPeriodService $periods, SupportMessages $support): Response
    {
        $period = $periods->current();

        return Inertia::render('Home', [
            'harga_suara' => VoteOrder::UNIT_PRICE,
            'pesan_dukungan' => fn () => $support->latest($period?->id),
            'periode' => $period?->summary(),
            'kontestan_pilihan' => fn () => $period?->contestants()->orderBy('nomor_peserta')->orderBy('id')
                ->limit(4)->get()->map(fn (Kontestan $contestant) => $contestant->publicProfile()) ?? [],
        ]);
    }
}
