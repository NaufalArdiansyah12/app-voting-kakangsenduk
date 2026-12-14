<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogueRequest;
use App\Http\Requests\ContestantRequest;
use App\Models\Kontestan;
use App\Services\ContestantCatalogue;
use App\Services\ContestantService;
use App\Services\VotingPeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ContestantController extends Controller
{
    public function index(CatalogueRequest $request, VotingPeriodService $periods, ContestantCatalogue $catalogue): Response
    {
        Gate::authorize('manage', Kontestan::class);

        return $this->listing($request, $periods, $catalogue);
    }

    public function create(CatalogueRequest $request, VotingPeriodService $periods, ContestantCatalogue $catalogue): Response
    {
        Gate::authorize('manage', Kontestan::class);

        return $this->listing($request, $periods, $catalogue, editor: ['mode' => 'create']);
    }

    public function store(ContestantRequest $request, ContestantService $contestants): RedirectResponse
    {
        $contestants->save(null, $request->validated());

        return $this->success($request, 'Kontestan berhasil dibuat.', (int) $request->validated('periode_id'));
    }

    public function edit(CatalogueRequest $request, Kontestan $kontestan, VotingPeriodService $periods, ContestantCatalogue $catalogue): Response
    {
        Gate::authorize('update', $kontestan);

        $record = Kontestan::query()->withVoteTotals()->withExists('voteOrders')->findOrFail($kontestan->id);

        return $this->listing($request, $periods, $catalogue, $kontestan->periode_id, editor: [
            'mode' => 'edit',
            'record' => $kontestan->publicProfile() + $kontestan->only(['periode_id', 'tempat_lahir', 'visi', 'misi', 'prestasi']) + [
                'tanggal_lahir' => $kontestan->tanggal_lahir?->toDateString(),
                'jumlah_suara' => $record->vote_total,
                'has_vote_history' => $record->has_vote_history,
            ],
        ]);
    }

    public function update(ContestantRequest $request, Kontestan $kontestan, ContestantService $contestants): RedirectResponse
    {
        $contestants->save($kontestan, $request->validated());

        return $this->success($request, 'Kontestan berhasil diperbarui.', (int) $request->validated('periode_id'));
    }

    public function destroy(Request $request, Kontestan $kontestan, ContestantService $contestants): RedirectResponse
    {
        Gate::authorize('delete', $kontestan);
        $contestants->remove($kontestan);

        return $this->success($request, 'Kontestan berhasil dihapus.', $kontestan->periode_id);
    }

    private function listing(
        CatalogueRequest $request,
        VotingPeriodService $periods,
        ContestantCatalogue $catalogue,
        ?int $defaultPeriod = null,
        ?array $editor = null,
    ): Response {
        $filters = $request->safe()->only(['keyword', 'kategori', 'periode_id', 'page']);
        if (! isset($filters['periode_id']) && $defaultPeriod !== null) {
            $filters['periode_id'] = $defaultPeriod;
        }
        $period = $periods->current(isset($filters['periode_id']) ? (int) $filters['periode_id'] : null);

        return Inertia::render('admin/Contestants', [
            'title' => 'Kelola Kontestan',
            'periode' => $period?->summary(),
            'kontestan' => $catalogue->paginate($period, $filters, includeVotes: true),
            'filter' => $filters,
            'pilihan_periode' => fn () => $periods->options(),
            'editor' => $editor,
        ]);
    }

    private function success(Request $request, string $message, int $periodId): RedirectResponse
    {
        Inertia::flash('message', $message);

        $filters = Validator::make(Arr::only($request->query(), ['keyword', 'kategori']), [
            'keyword' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'in:Kakang,Senduk'],
        ])->valid();

        return to_route('admin.contestants.index', ['periode_id' => $periodId, ...$filters]);
    }
}
