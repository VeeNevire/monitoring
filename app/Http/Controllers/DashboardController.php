<?php

namespace App\Http\Controllers;

use App\Models\DowntimeLog;
use App\Models\Mesin;
use App\Services\ReportService;
use App\Support\ShiftClock;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function __invoke(): View
    {
        $today = today()->toDateString();
        $shift = ShiftClock::progress();

        // Segmen downtime pada pita shift berjalan.
        $shiftDowntimes = DowntimeLog::query()
            ->with(['mesin:id,name,code', 'reason:id,description'])
            ->where('start_time', '<', $shift['akhir'])
            ->where(fn ($query) => $query->whereNull('end_time')->orWhere('end_time', '>', $shift['mulai']))
            ->orderBy('start_time')
            ->get();

        return view('dashboard', [
            'ringkasan' => $this->reportService->dashboard(),
            'perJam' => $this->reportService->hourlyProduction($today),
            'oee' => $this->reportService->oeeReport($today, $today),
            'daftarMesin' => Mesin::query()->orderBy('code')->get(),
            'shift' => $shift,
            'downtimeShift' => $shiftDowntimes,
            'downtimeTerbaru' => DowntimeLog::query()
                ->with(['mesin:id,name,code', 'reason'])
                ->latest('start_time')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
