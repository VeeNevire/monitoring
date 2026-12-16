<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporanRequest;
use App\Services\ReportService;
use App\Support\Format;
use App\Support\XlsxWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function index(LaporanRequest $request): View
    {
        [$start, $end] = $request->period();

        return view('laporan.index', [
            'laporan' => $this->reportService->periodSummary($start->toDateString(), $end->toDateString()),
            'kesalahan' => $request->periodError(),
            'tab' => in_array($request->query('tab'), ['hari', 'mesin', 'kategori'], true) ? $request->query('tab') : 'hari',
        ]);
    }

    /**
     * Unduh rekap periode sebagai Excel (4 sheet).
     */
    public function export(LaporanRequest $request): BinaryFileResponse|RedirectResponse
    {
        if ($request->periodError() !== null) {
            return redirect()->route('laporan.index', $request->only('dari', 'sampai'))
                ->with('toast', $this->toast('Gagal mengunduh laporan', $request->periodError(), 'error'));
        }

        [$start, $end] = $request->period();
        $laporan = $this->reportService->periodSummary($start->toDateString(), $end->toDateString());
        $ringkasan = $laporan['ringkasan'];
        $persen = fn (float $ratio): string => Format::persen($ratio);

        $writer = (new XlsxWriter)
            ->addSheet('Ringkasan', [[
                'Dari' => $laporan['dari'],
                'Sampai' => $laporan['sampai'],
                'Total hasil' => $ringkasan['hasil'],
                'Target' => $ringkasan['target'],
                'Reject' => $ringkasan['reject'],
                'Downtime (menit)' => $ringkasan['downtime_menit'],
                'Availability' => $persen($ringkasan['availability']),
                'Performance' => $persen($ringkasan['performance']),
                'Quality' => $persen($ringkasan['quality']),
                'OEE' => $persen($ringkasan['oee']),
            ]])
            ->addSheet('Per hari', array_map(fn (array $row) => [
                'Tanggal' => $row['tanggal'],
                'Hasil' => $row['hasil'],
                'Target' => $row['target'],
                'Reject' => $row['reject'],
                'Downtime (menit)' => $row['downtime_menit'],
                'OEE' => $persen($row['oee']),
            ], $laporan['per_hari']))
            ->addSheet('Per mesin', array_map(fn (array $row) => [
                'Kode' => $row['kode'],
                'Mesin' => $row['nama'],
                'Hasil' => $row['hasil'],
                'Reject' => $row['reject'],
                'Downtime (menit)' => $row['downtime_menit'],
                'OEE' => $persen($row['oee']),
            ], $laporan['per_mesin']));

        if ($laporan['category_breakdown'] !== []) {
            $writer->addSheet('Kategori Downtime', array_map(fn (array $row) => [
                'Kategori' => $row['category'],
                'Kejadian' => $row['count'],
                'Total Menit' => $row['duration_minutes'],
            ], $laporan['category_breakdown']));
        }

        $path = $writer
            ->store();

        return response()
            ->download($path, "laporan-produksi-{$laporan['dari']}_{$laporan['sampai']}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }
}
