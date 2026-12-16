<?php

namespace App\Http\Controllers;

use App\Enums\OpenStage;
use App\Http\Requests\StoreTargetRequest;
use App\Models\Mesin;
use App\Models\Product;
use App\Models\ProsesOpen;
use App\Models\TargetProduksi;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TargetController extends Controller
{
    public function __construct(private ActivityLogger $activityLogger) {}

    public function index(Request $request): View
    {
        $tanggal = $this->validDate($request->query('tanggal'));
        $mesinId = $request->integer('mesin_id') ?: null;

        $targets = TargetProduksi::query()
            ->with(['mesin:id,name,code,process_type', 'product:id,name,sku', 'creator:id,full_name'])
            ->withSum('produksiLogs', 'good_quantity')
            ->when($tanggal, fn (Builder $query) => $query->whereDate('target_date', $tanggal))
            ->when($mesinId, fn (Builder $query) => $query->where('mesin_id', $mesinId))
            ->orderByDesc('target_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $openSelesaiPerTanggal = ProsesOpen::query()
            ->where('stage', OpenStage::Suhu200Selesai)
            ->whereNotNull('completed_at')
            ->get(['mesin_id', 'product_id', 'completed_at'])
            ->groupBy(fn (ProsesOpen $batch) => $batch->completed_at->toDateString().'_'.$batch->mesin_id.'_'.$batch->product_id)
            ->map->count();

        return view('target.index', [
            'filter' => ['tanggal' => $tanggal, 'mesin_id' => $mesinId],
            'targets' => $targets,
            'openSelesaiPerTanggal' => $openSelesaiPerTanggal,
            'daftarMesin' => Mesin::query()->orderBy('code')->get(),
            'daftarProduk' => Product::query()->orderBy('sku')->get(),
        ]);
    }

    public function store(StoreTargetRequest $request): RedirectResponse
    {
        $target = TargetProduksi::create([...$request->payload(), 'created_by' => $request->user()->id]);

        $this->activityLogger->log($request->user(), 'CREATE', 'TARGET', [
            'target_id' => $target->id,
            'target_quantity' => $target->target_quantity,
        ]);

        return back()->with('toast', $this->toast('Target produksi disimpan', 'Target '.number_format($target->target_quantity, 0, ',', '.').' pcs berhasil ditambahkan.'));
    }

    public function destroy(Request $request, TargetProduksi $target): RedirectResponse
    {
        $target->delete();

        $this->activityLogger->log($request->user(), 'DELETE', 'TARGET', ['target_id' => $target->id]);

        return back()->with('toast', $this->toast('Target dihapus'));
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
