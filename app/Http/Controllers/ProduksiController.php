<?php

namespace App\Http\Controllers;

use App\Enums\ProduksiStatus;
use App\Http\Requests\StoreProduksiRequest;
use App\Http\Requests\VerifyProduksiRequest;
use App\Models\Mesin;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\Shift;
use App\Services\ProductionService;
use App\Services\ReportService;
use App\Support\ShiftClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ProduksiController extends Controller
{
    public function __construct(
        private ProductionService $productionService,
        private ReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $tanggal = $this->validDate($request->query('tanggal')) ?? today()->toDateString();
        $shiftId = $request->integer('shift') ?: null;
        $mesinId = $request->integer('mesin_id') ?: null;

        $logs = ProduksiLog::query()
            ->with(['mesin:id,name,code', 'product:id,name,sku', 'shift:id,name', 'operator:id,full_name'])
            ->whereDate('production_date', $tanggal)
            ->when($shiftId, fn (Builder $query) => $query->where('shift_id', $shiftId))
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->latest()
            ->latest('id')
            ->get();

        $shifts = Shift::query()->orderBy('start_time')->get();
        $machines = Mesin::query()->orderBy('code')->get();

        return view('produksi.index', [
            'filter' => ['tanggal' => $tanggal, 'shift' => $shiftId, 'mesin_id' => $mesinId],
            'logs' => $logs,
            'perJam' => $this->reportService->hourlyProduction($tanggal, $mesinId),
            'daftarMesin' => $machines,
            'daftarProduk' => Product::query()->orderBy('sku')->get(),
            'daftarShift' => $shifts,
            'shiftDefault' => ShiftClock::matchingShift($shifts)?->id,
            'mesinFilter' => $mesinId ? $machines->firstWhere('id', $mesinId) : null,
        ]);
    }

    public function store(StoreProduksiRequest $request): RedirectResponse
    {
        $produksi = $this->productionService->create($request->user(), $request->validated());

        return back()->with('toast', $this->toast(
            'Hasil produksi tercatat',
            "{$produksi->mesin->name}: {$produksi->good_quantity} bagus, {$produksi->reject_quantity} reject. Menunggu verifikasi.",
        ));
    }

    public function verify(VerifyProduksiRequest $request, ProduksiLog $produksi): RedirectResponse
    {
        if ($produksi->status !== ProduksiStatus::Pending) {
            return back()->with('toast', $this->toast('Catatan sudah diverifikasi', "Status saat ini: {$produksi->status->value}.", 'error'));
        }

        $status = ProduksiStatus::from($request->validated('status'));
        $this->productionService->verify(
            $produksi,
            $request->user(),
            $status,
            $request->validated('notes') ?? 'Diverifikasi oleh '.$request->user()->role->value,
        );

        return back()->with('toast', $status === ProduksiStatus::Verified
            ? $this->toast('Catatan produksi disetujui', "Produksi #{$produksi->id} berstatus VERIFIED.")
            : $this->toast('Catatan produksi ditolak', "Produksi #{$produksi->id} berstatus REJECTED.", 'warning'));
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
