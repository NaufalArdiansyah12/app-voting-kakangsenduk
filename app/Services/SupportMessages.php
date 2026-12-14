<?php

namespace App\Services;

use App\Models\VoteOrder;

class SupportMessages
{
    public function latest(?int $period, ?int $contestant = null): array
    {
        if ($period === null) {
            return [];
        }

        return VoteOrder::query()->where('periode_id', $period)->where('status', 'paid')
            ->when($contestant, fn ($query) => $query->where('kontestan_id', $contestant))
            ->whereNotNull('comment')->with('contestant:id,nama')
            ->latest('paid_at')->orderByDesc('id')->limit(12)
            ->get(['id', 'kontestan_id', 'supporter', 'comment', 'paid_at'])
            ->map(fn (VoteOrder $order) => [
                'id' => hash('sha256', $order->id),
                'contestant' => $order->contestant->nama,
                'supporter' => $order->supporter,
                'comment' => $order->comment,
                'published_at' => $order->paid_at?->toIso8601String(),
            ])->all();
    }
}
