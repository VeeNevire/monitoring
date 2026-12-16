<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateMesinStatusRequest;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\Shift;
use App\Services\ActivityLogger;
use App\Services\ReportService;
use App\Support\ShiftClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MesinController extends Controller
{
    public function __construct(
        private ReportService $reportService,
        private ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $machines = Mesin::query()->orderBy('code')->get();
        $selected = $machines->firstWhere('id', $request->integer('mesin')) ?? $machines->first();
        $lingkup = $request->query('lingkup') === 'semua' ? 'semua' : 'mesin';
        $today = today()->toDateString();

        $downtimes = DowntimeLog::query()
            ->with(['mesin:id,name,code', 'reason', 'reporter:id,full_name', 'resolver:id,full_name'])
            ->when($lingkup === 'mesin' && $selected, fn (Builder $query) => $query->where('mesin_id', $selected->id))
            ->latest('start_time')
            ->latest('id')
            ->limit(50)
            ->get();

        $shifts = Shift::query()->orderBy('start_time')->get();
        $oee = $this->reportService->oeeReport($today, $today);

        return view('mesin.index', [
            'daftarMesin' => $machines,
            'terpilih' => $selected,
            'lingkup' => $lingkup,
            'downtimes' => $downtimes,
            'oeePerMesin' => collect($oee['machines'])->keyBy('mesin_id'),
            'daftarAlasan' => DowntimeReason::query()->orderBy('code')->get(),
            'daftarShift' => $shifts,
            'shiftDefault' => ShiftClock::matchingShift($shifts)?->id,
        ]);
    }

    public function updateStatus(UpdateMesinStatusRequest $request, Mesin $mesin): RedirectResponse
    {
        $mesin->update(['status' => $request->validated('status')]);

        $this->activityLogger->log($request->user(), 'UPDATE', 'MESIN', [
            'mesin_id' => $mesin->id,
            'updated_fields' => ['status'],
            'status' => $mesin->status->value,
        ]);

        return back()->with('toast', $this->toast("Status mesin diubah ke {$mesin->status->value}", $mesin->name));
    }
}
