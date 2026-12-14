<?php

namespace App\Services;

use App\Models\Kontestan;
use App\Models\PeriodeVoting;

class ResultsService
{
    public function summarize(?PeriodeVoting $period): array
    {
        $grouped = $period?->contestants()
            ->withVoteTotals()->orderBy('nomor_peserta')->orderBy('id')
            ->get()->sortByDesc('vote_total')->groupBy('kategori');
        $categories = [];
        $grandTotal = 0;

        foreach (['Kakang', 'Senduk'] as $category) {
            $contestants = $grouped?->get($category, collect()) ?? collect();
            $total = (int) $contestants->sum('vote_total');
            $rows = [];
            $lastCount = null;
            $rank = 0;
            foreach ($contestants->values() as $index => $contestant) {
                $count = $contestant->vote_total;
                if ($count !== $lastCount) {
                    $rank = $index + 1;
                    $lastCount = $count;
                }

                $rows[] = $this->row($contestant, $rank, $count, $total);
            }

            $categories[$category] = ['total_suara' => $total, 'peringkat' => $rows, 'podium' => array_slice($rows, 0, 3)];
            $grandTotal += $total;
        }

        $summary = $period?->summary();

        return [
            'periode' => $summary,
            'status_hasil' => match (true) {
                $summary === null => 'belum_tersedia',
                $summary['fase'] === 'berakhir' => 'final',
                default => 'sementara',
            },
            'kategori' => $categories,
            'total_kontestan' => $grouped?->sum(fn ($contestants) => $contestants->count()) ?? 0,
            'total_suara' => $grandTotal,
            'diperbarui_pada' => now('Asia/Jakarta')->toIso8601String(),
        ];
    }

    private function row(Kontestan $contestant, int $rank, int $count, int $total): array
    {
        $profile = $contestant->publicProfile();

        return [
            'id' => $profile['id'],
            'peringkat' => $rank,
            'nomor_peserta' => $profile['nomor_peserta'],
            'nama' => $profile['nama'],
            'foto_url' => $profile['foto_url'],
            'jumlah_suara' => $count,
            'persentase' => $total === 0 ? 0.0 : round(($count / $total) * 100, 2),
        ];
    }
}
