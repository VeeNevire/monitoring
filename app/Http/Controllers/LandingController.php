<?php

namespace App\Http\Controllers;

use App\Enums\DowntimeStatus;
use App\Enums\MachineStatus;
use App\Models\DowntimeLog;
use App\Models\Mesin;
use App\Services\ReportService;
use App\Support\Format;
use App\Support\XlsxWriter;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LandingController extends Controller
{
    /**
     * Data contoh untuk pengunjung yang belum masuk.
     *
     * @var list<array{jam: string, aktual: int, target: int}>
     */
    public const CONTOH_PER_JAM = [
        ['jam' => '08:00', 'aktual' => 95, 'target' => 100],
        ['jam' => '09:00', 'aktual' => 102, 'target' => 100],
        ['jam' => '10:00', 'aktual' => 88, 'target' => 100],
        ['jam' => '11:00', 'aktual' => 97, 'target' => 100],
        ['jam' => '12:00', 'aktual' => 60, 'target' => 100],
        ['jam' => '13:00', 'aktual' => 105, 'target' => 100],
    ];

    public function __construct(private ReportService $reportService) {}

    public function __invoke(): View
    {
        [$perJam, $namaMesin] = $this->hourlyData();

        return view('landing', [
            'perJam' => $perJam,
            'namaMesin' => $namaMesin,
            'lini' => auth()->check() ? $this->realLineStatus() : $this->sampleLineStatus(),
        ]);
    }

    /**
     * Unduh contoh rekap: produksi per jam, downtime, dan OEE per mesin.
     */
    public function sample(): BinaryFileResponse
    {
        [$perJam] = $this->hourlyData();
        [$downtimes, $oee] = auth()->check() ? $this->realRecap() : $this->sampleRecap();

        $path = (new XlsxWriter)
            ->addSheet('Produksi per jam', array_map(fn (array $row) => [
                'Jam' => $row['jam'],
                'Aktual' => $row['aktual'],
                'Target' => $row['target'],
                'Selisih' => $row['aktual'] - $row['target'],
            ], $perJam))
            ->addSheet('Downtime', $downtimes)
            ->addSheet('OEE per mesin', $oee)
            ->store();

        return response()
            ->download($path, 'rekap-contoh-'.today()->toDateString().'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /**
     * Pengguna yang sudah masuk melihat data asli mesin pertama; pengunjung melihat data contoh.
     *
     * @return array{0: list<array{jam: string, aktual: int, target: int}>, 1: string}
     */
    private function hourlyData(): array
    {
        if (! auth()->check()) {
            return [self::CONTOH_PER_JAM, 'Mesin Press A'];
        }

        $mesin = Mesin::query()->orderBy('code')->first();

        if ($mesin === null) {
            return [[], 'Belum ada mesin'];
        }

        return [$this->reportService->hourlyProduction(today()->toDateString(), $mesin->id), $mesin->name];
    }

    /**
     * Kondisi tiap mesin untuk bagian "Kondisi mesin saat ini".
     *
     * @return list<array{id: int, nama: string, kode: string, status: MachineStatus, kapasitas: int|null, oee: float|null, downtime: array{alasan: string, mulai: string}|null}>
     */
    private function realLineStatus(): array
    {
        $today = today()->toDateString();
        $oee = collect($this->reportService->oeeReport($today, $today)['machines'])->keyBy('mesin_id');
        $openDowntimes = DowntimeLog::query()
            ->with('reason:id,description')
            ->where('status', DowntimeStatus::Open)
            ->latest('start_time')
            ->get()
            ->unique('mesin_id')
            ->keyBy('mesin_id');

        return Mesin::query()->orderBy('code')->get()->map(fn (Mesin $mesin) => [
            'id' => $mesin->id,
            'nama' => $mesin->name,
            'kode' => $mesin->code,
            'status' => $mesin->status,
            'kapasitas' => $mesin->capacity_per_hour,
            'oee' => $oee->has($mesin->id) ? $oee[$mesin->id]['metrics']['oee'] / 100 : null,
            'downtime' => $openDowntimes->has($mesin->id) ? [
                'alasan' => $openDowntimes[$mesin->id]->reason->description,
                'mulai' => $openDowntimes[$mesin->id]->start_time->format('H.i'),
            ] : null,
        ])->all();
    }

    /**
     * @return list<array{id: int, nama: string, kode: string, status: MachineStatus, kapasitas: int|null, oee: float|null, downtime: array{alasan: string, mulai: string}|null}>
     */
    private function sampleLineStatus(): array
    {
        return [
            ['id' => 1, 'nama' => 'Mesin Press A', 'kode' => 'PRS-01', 'status' => MachineStatus::Running, 'kapasitas' => 100, 'oee' => 0.83, 'downtime' => null],
            ['id' => 2, 'nama' => 'Mesin Press B', 'kode' => 'PRS-02', 'status' => MachineStatus::Downtime, 'kapasitas' => 100, 'oee' => 0.58, 'downtime' => ['alasan' => 'Motor overheat', 'mulai' => '10.15']],
            ['id' => 3, 'nama' => 'Mesin Las 1', 'kode' => 'WLD-01', 'status' => MachineStatus::Running, 'kapasitas' => 60, 'oee' => null, 'downtime' => null],
            ['id' => 4, 'nama' => 'Mesin Cat 1', 'kode' => 'PNT-01', 'status' => MachineStatus::Maintenance, 'kapasitas' => 80, 'oee' => null, 'downtime' => null],
        ];
    }

    /**
     * @return array{0: list<array<string, scalar|null>>, 1: list<array<string, scalar|null>>}
     */
    private function realRecap(): array
    {
        $today = today()->toDateString();

        $downtimes = DowntimeLog::query()
            ->with(['mesin:id,name', 'reason'])
            ->latest('start_time')
            ->limit(100)
            ->get()
            ->map(fn (DowntimeLog $log) => [
                'Mesin' => $log->mesin->name,
                'Mulai' => $log->start_time->format('d-m-Y H:i'),
                'Selesai' => $log->end_time?->format('d-m-Y H:i') ?? 'Masih berhenti',
                'Durasi (menit)' => $log->duration_minutes ?? '',
                'Alasan' => $log->action_taken ?: $log->reason->description,
                'Kategori' => $log->reason->category,
            ])
            ->all();

        $oee = array_map(fn (array $result) => [
            'Mesin' => $result['mesin_name'],
            'Availability' => Format::persen($result['metrics']['availability'] / 100),
            'Performance' => Format::persen($result['metrics']['performance'] / 100),
            'Quality' => Format::persen($result['metrics']['quality'] / 100),
            'OEE' => Format::persen($result['metrics']['oee'] / 100),
        ], $this->reportService->oeeReport($today, $today)['machines']);

        return [$downtimes, $oee];
    }

    /**
     * @return array{0: list<array<string, scalar|null>>, 1: list<array<string, scalar|null>>}
     */
    private function sampleRecap(): array
    {
        $at = fn (string $time): string => Carbon::parse(today()->toDateString().' '.$time)->format('d-m-Y H:i');

        return [
            [
                ['Mesin' => 'Mesin Press B', 'Mulai' => $at('10:15'), 'Selesai' => 'Masih berhenti', 'Durasi (menit)' => '', 'Alasan' => 'Motor overheat', 'Kategori' => 'rusak'],
                ['Mesin' => 'Mesin Press A', 'Mulai' => $at('08:30'), 'Selesai' => $at('08:50'), 'Durasi (menit)' => 20, 'Alasan' => 'Ganti dies', 'Kategori' => 'setup'],
                ['Mesin' => 'Mesin Las 1', 'Mulai' => $at('09:40'), 'Selesai' => $at('10:05'), 'Durasi (menit)' => 25, 'Alasan' => 'Menunggu material', 'Kategori' => 'material'],
            ],
            [
                ['Mesin' => 'Mesin Press A', 'Availability' => 0.92, 'Performance' => 0.93, 'Quality' => 0.97, 'OEE' => 0.83],
                ['Mesin' => 'Mesin Press B', 'Availability' => 0.70, 'Performance' => 0.88, 'Quality' => 0.94, 'OEE' => 0.58],
            ],
        ];
    }
}
