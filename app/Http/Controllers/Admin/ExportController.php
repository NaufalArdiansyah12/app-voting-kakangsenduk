<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResultsService;
use App\Services\VotingPeriodService;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    private const TITLE = 'Voting Kakang Senduk Ponorogo';

    public function excel(Request $request, VotingPeriodService $periods, ResultsService $results): StreamedResponse
    {
        $report = $this->report($request, $periods, $results);

        return response()->streamDownload(function () use ($report): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            try {
                $writer->addRow(Row::fromValues([self::TITLE]));
                $writer->addRow(Row::fromValues(['Periode', $report['periode']['nama_periode']]));
                $writer->addRow(Row::fromValues(['Status', $report['status_hasil']]));
                $writer->addRow(Row::fromValues(['Waktu cetak', $report['diperbarui_pada']]));
                $writer->addRow(Row::fromValues(['Kategori', 'Peringkat', 'Nomor', 'Nama', 'Suara', 'Persentase']));

                foreach ($report['kategori'] as $category => $result) {
                    foreach ($result['peringkat'] as $row) {
                        $writer->addRow(Row::fromValues([
                            $category, $row['peringkat'], $row['nomor_peserta'], $row['nama'], $row['jumlah_suara'], $row['persentase'],
                        ]));
                    }
                    $writer->addRow(Row::fromValues([$category, null, null, 'Total kategori', $result['total_suara']]));
                }
                $writer->addRow(Row::fromValues(['Total suara', $report['total_suara']]));
            } finally {
                $writer->close();
            }
        }, 'hasil-voting.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(Request $request, VotingPeriodService $periods, ResultsService $results): Response
    {
        $report = $this->report($request, $periods, $results);
        $pdf = new Dompdf;
        $pdf->setPaper('a4');
        $pdf->loadHtml(view('reports.results', ['title' => self::TITLE, 'report' => $report])->render());
        $pdf->render();

        return response($pdf->output(), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="hasil-voting.pdf"',
        ]);
    }

    private function report(Request $request, VotingPeriodService $periods, ResultsService $results): array
    {
        $input = $request->validate(['periode_id' => ['nullable', 'integer', 'min:1']]);
        $period = $periods->current(isset($input['periode_id']) ? (int) $input['periode_id'] : null);
        abort_if($period === null, 404);

        return $results->summarize($period);
    }
}
