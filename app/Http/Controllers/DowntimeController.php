<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResolveDowntimeRequest;
use App\Http\Requests\StoreDowntimeRequest;
use App\Models\DowntimeLog;
use App\Services\DowntimeService;
use Illuminate\Http\RedirectResponse;

class DowntimeController extends Controller
{
    public function __construct(private DowntimeService $downtimeService) {}

    public function store(StoreDowntimeRequest $request): RedirectResponse
    {
        $downtime = $this->downtimeService->create($request->user(), [
            'mesin_id' => $request->integer('mesin_id'),
            'reason_id' => $request->integer('reason_id'),
            'shift_id' => $request->integer('shift_id') ?: null,
            'start_time' => $request->startTime(),
            'action_taken' => $request->validated('action_taken'),
        ]);

        return back()->with('toast', $this->toast(
            'Downtime berhasil dicatat',
            "{$downtime->mesin->name} otomatis beralih ke status DOWNTIME.",
        ));
    }

    public function resolve(ResolveDowntimeRequest $request, DowntimeLog $downtime): RedirectResponse
    {
        $downtime = $this->downtimeService->resolve($downtime, $request->user(), $request->validated('action_taken'));

        return back()->with('toast', $this->toast(
            'Downtime ditutup',
            "{$downtime->mesin->name} tercatat kembali berjalan setelah {$downtime->duration_minutes} menit.",
        ));
    }
}
