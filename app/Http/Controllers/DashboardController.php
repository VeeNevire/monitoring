<?php

namespace App\Http\Controllers;

use App\Enums\GerekStage;
use App\Enums\OpenStage;
use App\Models\DowntimeLog;
use App\Models\Mesin;
use App\Models\ProsesJig;
use App\Models\ProsesOpen;
use App\Models\StokMasuk;
use App\Services\ReportService;
use App\Support\WorkdayClock;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function __invoke(): View
    {
        $today = today()->toDateString();
        $hari = WorkdayClock::progress();

        $shiftDowntimes = DowntimeLog::query()
            ->with(['mesin:id,name,code', 'reason:id,description'])
            ->where('start_time', '<', $hari['akhir'])
            ->where(fn ($query) => $query->whereNull('end_time')->orWhere('end_time', '>', $hari['mulai']))
            ->orderBy('start_time')
            ->get();

        $alur = [
            'stok_tersedia' => (int) StokMasuk::query()->sum('remaining_quantity'),
            'jig_di_gerek' => ProsesJig::query()->whereIn('stage', [
                GerekStage::PasangJig,
                GerekStage::Acl5Menit,
                GerekStage::Bilas1,
                GerekStage::AirPlating,
                GerekStage::Bilas2,
                GerekStage::MasukCat,
            ])->count(),
            'jig_siap_open' => ProsesJig::query()->where('stage', GerekStage::SiapOpen)->count(),
            'open_aktif' => ProsesOpen::query()->whereIn('stage', [
                OpenStage::BilasOpen,
                OpenStage::OpenProses,
            ])->count(),
            'selesai_hari_ini' => ProsesOpen::query()
                ->where('stage', OpenStage::Suhu200Selesai)
                ->whereDate('completed_at', $today)
                ->count(),
        ];

        return view('dashboard', [
            'ringkasan' => $this->reportService->dashboard(),
            'perJam' => $this->reportService->hourlyProduction($today),
            'oee' => $this->reportService->oeeReport($today, $today),
            'daftarMesin' => Mesin::query()->orderBy('code')->get(),
            'hari' => $hari,
            'alur' => $alur,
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
