<?php

namespace App\Http\Controllers;

use App\Enums\GerekStage;
use App\Enums\MachineProcessType;
use App\Enums\OpenStage;
use App\Enums\ProduksiStatus;
use App\Http\Requests\AuditStokMasukRequest;
use App\Http\Requests\CompleteOpenBatchRequest;
use App\Http\Requests\StoreOpenBatchRequest;
use App\Http\Requests\StorePasangJigRequest;
use App\Http\Requests\StoreProduksiRequest;
use App\Http\Requests\StoreStokMasukRequest;
use App\Http\Requests\VerifyProduksiRequest;
use App\Models\Mesin;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\ProsesJig;
use App\Models\ProsesOpen;
use App\Models\StokMasuk;
use App\Models\TargetProduksi;
use App\Services\ProductionService;
use App\Services\ReportService;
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
        $mesinId = $request->integer('mesin_id') ?: null;

        $logs = ProduksiLog::query()
            ->with(['mesin:id,name,code', 'product:id,name,sku', 'openBatch:id,batch_code,jig_count,temperature_celsius', 'operator:id,full_name'])
            ->whereDate('production_date', $tanggal)
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->latest()
            ->latest('id')
            ->get();

        $machines = Mesin::query()->orderBy('code')->get();
        $mesinGerek = $machines->where('process_type', MachineProcessType::Gerek)->values();
        $mesinOpen = $machines->where('process_type', MachineProcessType::Open)->values();

        $stokMasuk = StokMasuk::query()
            ->with(['product:id,name,sku', 'operator:id,full_name', 'auditor:id,full_name'])
            ->latest('received_date')
            ->latest('id')
            ->limit(25)
            ->get();

        $stokTersedia = StokMasuk::query()
            ->with('product:id,name,sku')
            ->where('remaining_quantity', '>', 0)
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();

        $jigsInGerek = ProsesJig::query()
            ->with(['stokMasuk:id,batch_code', 'product:id,name,sku', 'mesin:id,name,code', 'operator:id,full_name'])
            ->whereIn('stage', [
                GerekStage::PasangJig,
                GerekStage::Acl5Menit,
                GerekStage::Bilas1,
                GerekStage::AirPlating,
                GerekStage::Bilas2,
                GerekStage::MasukCat,
            ])
            ->orderBy('id')
            ->get();

        $jigsSiapOpen = ProsesJig::query()
            ->with(['stokMasuk:id,batch_code', 'product:id,name,sku'])
            ->where('stage', GerekStage::SiapOpen)
            ->orderBy('id')
            ->get();

        $openBatches = ProsesOpen::query()
            ->with(['mesin:id,name,code', 'product:id,name,sku', 'operator:id,full_name', 'jigs:id,open_batch_id,jig_code,stay_quantity'])
            ->where(function (Builder $query) use ($tanggal): void {
                $query->whereIn('stage', [OpenStage::BilasOpen, OpenStage::OpenProses])
                    ->orWhereDate('completed_at', $tanggal);
            })
            ->latest('id')
            ->get();

        $targetHarian = (int) TargetProduksi::query()
            ->whereDate('target_date', $tanggal)
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->sum('target_quantity');

        return view('produksi.index', [
            'filter' => ['tanggal' => $tanggal, 'mesin_id' => $mesinId],
            'logs' => $logs,
            'perJam' => $this->reportService->hourlyProduction($tanggal, $mesinId),
            'targetHarian' => $targetHarian,
            'daftarMesin' => $machines,
            'mesinGerek' => $mesinGerek->isNotEmpty() ? $mesinGerek : $machines,
            'mesinOpen' => $mesinOpen->isNotEmpty() ? $mesinOpen : $machines,
            'daftarProduk' => Product::query()->orderBy('sku')->get(),
            'mesinFilter' => $mesinId ? $machines->firstWhere('id', $mesinId) : null,
            'stokMasuk' => $stokMasuk,
            'stokTersedia' => $stokTersedia,
            'jigsInGerek' => $jigsInGerek,
            'jigsSiapOpen' => $jigsSiapOpen,
            'openBatches' => $openBatches,
        ]);
    }

    public function storeStokMasuk(StoreStokMasukRequest $request): RedirectResponse
    {
        $stok = $this->productionService->recordStokMasuk($request->user(), $request->validated());

        return back()->with('toast', $this->toast(
            'Stok stay datang tercatat',
            "{$stok->batch_code}: {$stok->quantity} pcs {$stok->product->name} siap dipasang ke jig.",
        ));
    }

    public function auditStokMasuk(AuditStokMasukRequest $request, StokMasuk $stokMasuk): RedirectResponse
    {
        $stok = $this->productionService->auditStokMasuk($stokMasuk, $request->user(), $request->validated());

        return back()->with('toast', $this->toast(
            'Stok datang diaudit',
            "{$stok->batch_code} diperbarui menjadi {$stok->quantity} pcs (sisa {$stok->remaining_quantity} pcs).",
        ));
    }

    public function storePasangJig(StorePasangJigRequest $request): RedirectResponse
    {
        $jig = $this->productionService->pasangStayKeJig($request->user(), $request->validated());

        return back()->with('toast', $this->toast(
            'Stay dipasang ke jig',
            "{$jig->jig_code} ({$jig->stay_quantity} pcs) masuk ke alur {$jig->mesin->name}.",
        ));
    }

    public function advanceGerek(Request $request, ProsesJig $jig): RedirectResponse
    {
        $jig = $this->productionService->advanceGerekStage($jig, $request->user());

        return back()->with('toast', $this->toast(
            'Tahap Mesin Gerek diperbarui',
            "{$jig->jig_code} sekarang di tahap: {$jig->stage->label()}.",
        ));
    }

    public function storeOpenBatch(StoreOpenBatchRequest $request): RedirectResponse
    {
        $batch = $this->productionService->createOpenBatch($request->user(), $request->validated());

        return back()->with('toast', $this->toast(
            'Masuk ke Mesin Open',
            "{$batch->batch_code} berisi {$batch->jig_count} jig ({$batch->total_stay} pcs) dimulai dari tahap Bilas.",
        ));
    }

    public function advanceOpen(CompleteOpenBatchRequest $request, ProsesOpen $openBatch): RedirectResponse
    {
        $batch = $this->productionService->advanceOpenStage($openBatch, $request->user(), $request->validated());

        $pesan = $batch->stage === OpenStage::Suhu200Selesai
            ? "{$batch->batch_code} mencapai {$batch->temperature_celsius}°C — Selesai ({$batch->good_quantity} bagus, {$batch->reject_quantity} reject). Menunggu verifikasi."
            : "{$batch->batch_code} sekarang di tahap: {$batch->stage->label()}.";

        return back()->with('toast', $this->toast('Tahap Mesin Open diperbarui', $pesan));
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
