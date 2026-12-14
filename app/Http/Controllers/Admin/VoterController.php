<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\VotingPeriodService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoterController extends Controller
{
    public function index(Request $request, VotingPeriodService $periods): Response
    {
        $filter = $request->validate([
            'keyword' => ['nullable', 'string', 'max:100'],
            'periode_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $period = $periods->current(isset($filter['periode_id']) ? (int) $filter['periode_id'] : null);
        $voters = User::query()->where('role', 'pemilih')
            ->select(['id', 'nama', 'email', 'no_hp', 'status'])
            ->withCount([
                'votes as legacy_kakang' => fn (Builder $query) => $query->where('periode_id', $period?->id)->where('kategori', 'Kakang'),
                'votes as legacy_senduk' => fn (Builder $query) => $query->where('periode_id', $period?->id)->where('kategori', 'Senduk'),
            ])
            ->withSum(['voteOrders as paid_kakang' => fn (Builder $query) => $query
                ->where('periode_id', $period?->id)->where('kategori', 'Kakang')->where('status', 'paid')], 'quantity')
            ->withSum(['voteOrders as paid_senduk' => fn (Builder $query) => $query
                ->where('periode_id', $period?->id)->where('kategori', 'Senduk')->where('status', 'paid')], 'quantity')
            ->when($filter['keyword'] ?? null, fn (Builder $query, string $keyword) => $query->where(
                fn (Builder $search) => $search->whereLike('nama', '%'.$keyword.'%')->orWhereLike('email', '%'.$keyword.'%'),
            ))
            ->orderBy('nama')->orderBy('id')->paginate(20)->appends($filter)
            ->through(fn (User $voter) => $voter->only(['id', 'nama', 'email', 'no_hp', 'status']) + [
                'suara_kakang' => (int) $voter->legacy_kakang + (int) $voter->paid_kakang,
                'suara_senduk' => (int) $voter->legacy_senduk + (int) $voter->paid_senduk,
            ]);

        return Inertia::render('admin/Voters', [
            'title' => 'Kelola Pemilih',
            'periode' => $period?->summary(),
            'pemilih' => $voters,
            'filter' => $filter,
            'pilihan_periode' => fn () => $periods->options(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'pemilih', 403);
        $input = $request->validate([
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'keyword' => ['nullable', 'string', 'max:100'],
            'periode_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        User::query()->whereKey($user->id)->where('role', 'pemilih')->update(['status' => $input['status']]);
        Inertia::flash('message', 'Status pemilih berhasil diperbarui.');

        unset($input['status']);

        return to_route('admin.voters.index', $input);
    }
}
