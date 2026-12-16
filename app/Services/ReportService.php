<?php

namespace App\Services;

use App\Enums\DowntimeStatus;
use App\Enums\MachineStatus;
use App\Models\DowntimeLog;
use App\Models\Mesin;
use App\Models\ProduksiLog;
use App\Models\TargetProduksi;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ReportService
{
    public const DEFAULT_PLANNED_MINUTES = 480;

    /**
     * Cycle time ideal default (detik) bila produk tidak punya cycle time.
     */
    public const DEFAULT_CYCLE_TIME_SECONDS = 5;

    public function __construct(private OeeCalculator $oeeCalculator) {}

    /**
     * Laporan produksi dengan ringkasan good, reject, dan reject rate.
     *
     * @return array{summary: array{total_records: int, total_quantity: int, total_good: int, total_reject: int, reject_rate_percentage: float}, records: Collection<int, ProduksiLog>}
     */
    public function productionReport(?string $startDate, ?string $endDate, ?int $mesinId = null): array
    {
        $records = ProduksiLog::query()
            ->with(['mesin', 'product', 'openBatch', 'operator:id,full_name'])
            ->when($startDate, fn (Builder $query) => $query->whereDate('production_date', '>=', $startDate))
            ->when($endDate, fn (Builder $query) => $query->whereDate('production_date', '<=', $endDate))
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->orderBy('production_date')
            ->orderBy('id')
            ->get();

        $totalGood = (int) $records->sum('good_quantity');
        $totalReject = (int) $records->sum('reject_quantity');
        $totalQuantity = (int) $records->sum('total_quantity');

        return [
            'summary' => [
                'total_records' => $records->count(),
                'total_quantity' => $totalQuantity,
                'total_good' => $totalGood,
                'total_reject' => $totalReject,
                'reject_rate_percentage' => $totalQuantity > 0 ? OeeCalculator::round($totalReject / $totalQuantity * 100) : 0.0,
            ],
            'records' => $records,
        ];
    }

    /**
     * Laporan downtime dengan breakdown kategori (Pareto, durasi terbesar dulu).
     *
     * @return array{summary: array{total_incidents: int, total_duration_minutes: int, total_duration_hours: float, average_duration_minutes: float}, category_breakdown: list<array{category: string, count: int, duration_minutes: int}>, records: Collection<int, DowntimeLog>}
     */
    public function downtimeReport(?string $startDate, ?string $endDate, ?int $mesinId = null, ?int $reasonId = null): array
    {
        $records = DowntimeLog::query()
            ->with(['mesin', 'reason', 'reporter:id,full_name', 'resolver:id,full_name'])
            ->when($startDate, fn (Builder $query) => $query->whereDate('start_time', '>=', $startDate))
            ->when($endDate, fn (Builder $query) => $query->whereDate('start_time', '<=', $endDate))
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->when($reasonId, fn (Builder $query) => $query->where('reason_id', $reasonId))
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $totalIncidents = $records->count();
        $totalDurationMinutes = (int) $records->sum(fn (DowntimeLog $log) => $log->duration_minutes ?? 0);

        $categoryBreakdown = $records
            ->groupBy(fn (DowntimeLog $log) => $log->reason->category)
            ->map(fn (Collection $logs, string $category) => [
                'category' => $category,
                'count' => $logs->count(),
                'duration_minutes' => (int) $logs->sum(fn (DowntimeLog $log) => $log->duration_minutes ?? 0),
            ])
            ->sortByDesc('duration_minutes')
            ->values()
            ->all();

        return [
            'summary' => [
                'total_incidents' => $totalIncidents,
                'total_duration_minutes' => $totalDurationMinutes,
                'total_duration_hours' => OeeCalculator::round($totalDurationMinutes / 60),
                'average_duration_minutes' => $totalIncidents > 0 ? OeeCalculator::round($totalDurationMinutes / $totalIncidents) : 0.0,
            ],
            'category_breakdown' => $categoryBreakdown,
            'records' => $records,
        ];
    }

    /**
     * Laporan OEE per mesin dan rata-rata armada untuk suatu periode.
     *
     * @return array{fleet_average: array{availability: float, performance: float, quality: float, oee: float, status: string}, machines: list<array{mesin_id: int, mesin_code: string, mesin_name: string, metrics: array<string, mixed>}>}
     */
    public function oeeReport(?string $startDate, ?string $endDate, ?int $mesinId = null): array
    {
        $machines = Mesin::query()
            ->when($mesinId, fn (Builder $query) => $query->whereKey($mesinId))
            ->orderBy('code')
            ->get();

        $productionLogs = ProduksiLog::query()
            ->with(['product:id,cycle_time'])
            ->whereIn('mesin_id', $machines->modelKeys())
            ->when($startDate, fn (Builder $query) => $query->whereDate('production_date', '>=', $startDate))
            ->when($endDate, fn (Builder $query) => $query->whereDate('production_date', '<=', $endDate))
            ->get();

        $downtimeLogs = DowntimeLog::query()
            ->whereIn('mesin_id', $machines->modelKeys())
            ->where('status', DowntimeStatus::Resolved)
            ->when($startDate, fn (Builder $query) => $query->whereDate('start_time', '>=', $startDate))
            ->when($endDate, fn (Builder $query) => $query->whereDate('start_time', '<=', $endDate))
            ->get();

        return $this->summarizeOee($machines, $productionLogs, $downtimeLogs);
    }

    /**
     * Hitung OEE per mesin dan rata-rata armada dari data yang sudah dimuat.
     *
     * Rata-rata armada hanya memakai mesin yang punya produksi atau downtime pada periode itu.
     *
     * @param  Collection<int, Mesin>  $machines
     * @param  Collection<int, ProduksiLog>  $productionLogs
     * @param  Collection<int, DowntimeLog>  $downtimeLogs
     * @return array{fleet_average: array{availability: float, performance: float, quality: float, oee: float, status: string}, machines: list<array{mesin_id: int, mesin_code: string, mesin_name: string, metrics: array<string, mixed>}>}
     */
    public function summarizeOee(Collection $machines, Collection $productionLogs, Collection $downtimeLogs): array
    {
        $productionByMachine = $productionLogs->groupBy('mesin_id');
        $downtimeByMachine = $downtimeLogs->groupBy('mesin_id');

        $machineResults = $machines->map(function (Mesin $mesin) use ($productionByMachine, $downtimeByMachine): array {
            $logs = $productionByMachine->get($mesin->id, new Collection);
            $downtimes = $downtimeByMachine->get($mesin->id, new Collection);

            $totalQuantity = (int) $logs->sum('total_quantity');
            $goodQuantity = (int) $logs->sum('good_quantity');
            $downtimeMinutes = (int) $downtimes->sum(fn (DowntimeLog $log) => $log->duration_minutes ?? 0);

            // Waktu terencana = jumlah tanggal produksi unik × waktu operasional harian standar.
            $uniqueDays = max(1, $logs->unique(fn (ProduksiLog $log) => $log->production_date->toDateString())->count());
            $plannedMinutes = $uniqueDays * self::DEFAULT_PLANNED_MINUTES;

            // Cycle time ideal rata-rata tertimbang volume produk.
            $weightedCycleTime = $logs->sum(fn (ProduksiLog $log) => ($log->product?->cycle_time ?: self::DEFAULT_CYCLE_TIME_SECONDS) * $log->total_quantity);
            $averageCycleTime = $totalQuantity > 0 ? $weightedCycleTime / $totalQuantity : self::DEFAULT_CYCLE_TIME_SECONDS;

            return [
                'mesin_id' => $mesin->id,
                'mesin_code' => $mesin->code,
                'mesin_name' => $mesin->name,
                'metrics' => $this->oeeCalculator->calculate($plannedMinutes, $downtimeMinutes, $averageCycleTime, $totalQuantity, $goodQuantity),
            ];
        })->values();

        $activeMachines = $machineResults->filter(
            fn (array $result) => $result['metrics']['total_quantity'] > 0 || $result['metrics']['downtime_minutes'] > 0,
        );

        $average = fn (string $key): float => $activeMachines->isEmpty()
            ? 0.0
            : OeeCalculator::round($activeMachines->avg(fn (array $result) => $result['metrics'][$key]));

        $fleetOee = $average('oee');

        return [
            'fleet_average' => [
                'availability' => $average('availability'),
                'performance' => $average('performance'),
                'quality' => $average('quality'),
                'oee' => $fleetOee,
                'status' => OeeCalculator::status($fleetOee),
            ],
            'machines' => $machineResults->all(),
        ];
    }

    /**
     * Ringkasan hari ini untuk Beranda.
     *
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $today = today()->toDateString();

        $statusCounts = Mesin::query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = collect(MachineStatus::cases())
            ->mapWithKeys(fn (MachineStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)])
            ->all();
        $totalMachines = array_sum($byStatus);

        $production = ProduksiLog::query()
            ->toBase()
            ->whereDate('production_date', $today)
            ->selectRaw('coalesce(sum(good_quantity), 0) as good, coalesce(sum(reject_quantity), 0) as reject, coalesce(sum(total_quantity), 0) as total')
            ->first();

        $totalGood = (int) $production->good;
        $totalReject = (int) $production->reject;
        $totalActual = (int) $production->total;
        $totalTarget = (int) TargetProduksi::query()->whereDate('target_date', $today)->sum('target_quantity');

        $todayDowntime = DowntimeLog::query()->whereDate('start_time', $today);
        $downtimeMinutes = (int) (clone $todayDowntime)->sum('duration_minutes');
        $downtimeIncidents = (clone $todayDowntime)->count();

        $activeDowntimes = DowntimeLog::query()
            ->with(['mesin', 'reason', 'reporter:id,full_name'])
            ->where('status', DowntimeStatus::Open)
            ->latest('start_time')
            ->limit(5)
            ->get();

        $recentProductions = ProduksiLog::query()
            ->with(['mesin:id,name,code', 'product:id,name,sku', 'openBatch:id,batch_code,jig_count', 'operator:id,full_name'])
            ->latest()
            ->latest('id')
            ->limit(5)
            ->get();

        $oeeToday = $this->oeeCalculator->calculate(
            $totalMachines > 0 ? $totalMachines * self::DEFAULT_PLANNED_MINUTES : self::DEFAULT_PLANNED_MINUTES,
            $downtimeMinutes,
            self::DEFAULT_CYCLE_TIME_SECONDS,
            $totalActual,
            $totalGood,
        );

        return [
            'machines' => [
                'total' => $totalMachines,
                'by_status' => $byStatus,
            ],
            'production' => [
                'target_quantity' => $totalTarget,
                'actual_quantity' => $totalActual,
                'good_quantity' => $totalGood,
                'reject_quantity' => $totalReject,
                'achievement_percentage' => $totalTarget > 0 ? OeeCalculator::round($totalGood / $totalTarget * 100) : 0.0,
                'reject_percentage' => $totalActual > 0 ? OeeCalculator::round($totalReject / $totalActual * 100) : 0.0,
            ],
            'downtime' => [
                'total_incidents' => $downtimeIncidents,
                'total_duration_minutes' => $downtimeMinutes,
                'active_incidents' => DowntimeLog::query()->where('status', DowntimeStatus::Open)->count(),
            ],
            'oee_today' => $oeeToday,
            'active_downtimes' => $activeDowntimes,
            'recent_productions' => $recentProductions,
        ];
    }

    /**
     * Output per jam pencatatan pada suatu tanggal. Target per jam = total kapasitas mesin per jam.
     *
     * @return list<array{jam: string, aktual: int, target: int}>
     */
    public function hourlyProduction(string $date, ?int $mesinId = null): array
    {
        $logs = ProduksiLog::query()
            ->whereDate('production_date', $date)
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->get(['id', 'total_quantity', 'created_at']);

        if ($logs->isEmpty()) {
            return [];
        }

        $targetBatch = TargetProduksi::query()
            ->whereDate('target_date', $date)
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->get(['target_quantity', 'target_open_batches']);

        if ($targetBatch->isNotEmpty()) {
            $hourlyTarget = (int) round($targetBatch->sum(
                fn (TargetProduksi $t) => $t->target_quantity / max(1, $t->target_open_batches),
            ));
        } else {
            $hourlyTarget = (int) Mesin::query()
                ->when($mesinId, fn (Builder $query) => $query->whereKey($mesinId))
                ->get(['capacity_per_hour'])
                ->sum(fn (Mesin $mesin) => $mesin->capacity_per_hour ?: 1500);
        }

        return $logs
            ->groupBy(fn (ProduksiLog $log) => $log->created_at->format('H').':00')
            ->map(fn (Collection $hourLogs, string $hour) => [
                'jam' => $hour,
                'aktual' => (int) $hourLogs->sum('total_quantity'),
                'target' => $hourlyTarget,
            ])
            ->sortKeys()
            ->values()
            ->all();
    }

    /**
     * Rekap gabungan untuk halaman Laporan: ringkasan, per hari, per mesin, dan kategori downtime.
     *
     * @return array<string, mixed>
     */
    public function periodSummary(string $startDate, string $endDate): array
    {
        $production = $this->productionReport($startDate, $endDate);
        $downtime = $this->downtimeReport($startDate, $endDate);

        $machines = Mesin::query()->orderBy('code')->get();
        $resolvedDowntimes = $downtime['records']->where('status', DowntimeStatus::Resolved);
        $oee = $this->summarizeOee($machines, $production['records'], $resolvedDowntimes);

        $targetsByDate = TargetProduksi::query()
            ->whereDate('target_date', '>=', $startDate)
            ->whereDate('target_date', '<=', $endDate)
            ->get(['target_date', 'target_quantity'])
            ->groupBy(fn (TargetProduksi $target) => $target->target_date->toDateString())
            ->map(fn (Collection $targets) => (int) $targets->sum('target_quantity'));

        $productionByDate = $production['records']->groupBy(fn (ProduksiLog $log) => $log->production_date->toDateString());
        $downtimeByDate = $downtime['records']->groupBy(fn (DowntimeLog $log) => $log->start_time->toDateString());
        $resolvedByDate = $resolvedDowntimes->groupBy(fn (DowntimeLog $log) => $log->start_time->toDateString());

        $perDay = collect(CarbonPeriod::create($startDate, $endDate))
            ->map(function (CarbonInterface $day) use ($machines, $targetsByDate, $productionByDate, $downtimeByDate, $resolvedByDate): array {
                $date = $day->toDateString();
                $logs = $productionByDate->get($date, new Collection);
                $dayOee = $this->summarizeOee($machines, $logs, $resolvedByDate->get($date, new Collection));

                return [
                    'tanggal' => $date,
                    'hasil' => (int) $logs->sum('good_quantity'),
                    'target' => $targetsByDate->get($date, 0),
                    'reject' => (int) $logs->sum('reject_quantity'),
                    'downtime_menit' => (int) $downtimeByDate->get($date, new Collection)->sum(fn (DowntimeLog $log) => $log->duration_minutes ?? 0),
                    'oee' => $dayOee['fleet_average']['oee'] / 100,
                ];
            })
            ->values()
            ->all();

        $productionByMachine = $production['records']->groupBy('mesin_id');
        $downtimeByMachine = $downtime['records']->groupBy('mesin_id');

        $perMachine = collect($oee['machines'])
            ->map(fn (array $result) => [
                'mesin_id' => $result['mesin_id'],
                'kode' => $result['mesin_code'],
                'nama' => $result['mesin_name'],
                'hasil' => (int) $productionByMachine->get($result['mesin_id'], new Collection)->sum('good_quantity'),
                'reject' => (int) $productionByMachine->get($result['mesin_id'], new Collection)->sum('reject_quantity'),
                'downtime_menit' => (int) $downtimeByMachine->get($result['mesin_id'], new Collection)->sum(fn (DowntimeLog $log) => $log->duration_minutes ?? 0),
                'oee' => $result['metrics']['oee'] / 100,
            ])
            ->all();

        $fleet = $oee['fleet_average'];

        return [
            'dari' => $startDate,
            'sampai' => $endDate,
            'ringkasan' => [
                'hasil' => $production['summary']['total_good'],
                'reject' => $production['summary']['total_reject'],
                'total' => $production['summary']['total_quantity'],
                'target' => (int) $targetsByDate->sum(),
                'downtime_menit' => $downtime['summary']['total_duration_minutes'],
                'availability' => $fleet['availability'] / 100,
                'performance' => $fleet['performance'] / 100,
                'quality' => $fleet['quality'] / 100,
                'oee' => $fleet['oee'] / 100,
            ],
            'per_hari' => $perDay,
            'per_mesin' => $perMachine,
            'category_breakdown' => $downtime['category_breakdown'],
        ];
    }
}
