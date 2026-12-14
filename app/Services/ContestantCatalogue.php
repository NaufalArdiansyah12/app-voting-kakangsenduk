<?php

namespace App\Services;

use App\Models\Kontestan;
use App\Models\PeriodeVoting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ContestantCatalogue
{
    public function paginate(?PeriodeVoting $period, array $filters, bool $includeVotes = false): LengthAwarePaginator
    {
        return Kontestan::query()
            ->where('periode_id', $period?->id)
            ->when($includeVotes, fn (Builder $query) => $query->withVoteTotals()->withExists('voteOrders'))
            ->when($filters['keyword'] ?? null, fn (Builder $query, string $keyword) => $query->whereLike('nama', '%'.$keyword.'%'))
            ->when($filters['kategori'] ?? null, fn (Builder $query, string $category) => $query->where('kategori', $category))
            ->orderBy('nomor_peserta')
            ->orderBy('id')
            ->paginate(15)
            ->appends($filters)
            ->through(fn (Kontestan $contestant) => $contestant->publicProfile()
                + ($includeVotes ? ['jumlah_suara' => $contestant->vote_total, 'has_vote_history' => $contestant->has_vote_history] : []));
    }
}
