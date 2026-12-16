<?php

namespace App\Providers;

use App\Enums\DowntimeStatus;
use App\Enums\MachineStatus;
use App\Enums\ProduksiStatus;
use App\Http\Controllers\NotifikasiController;
use App\Models\DowntimeLog;
use App\Models\Mesin;
use App\Models\Notification;
use App\Models\ProduksiLog;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.layouts.app', function (ViewInstance $view): void {
            $user = auth()->user();

            if ($user === null) {
                return;
            }

            $machines = Mesin::query()->orderBy('code')->get();
            $dismissed = session(NotifikasiController::SESSION_KEY, []);
            $pendingCount = ProduksiLog::query()->where('status', ProduksiStatus::Pending)->count();

            $openDowntimes = DowntimeLog::query()
                ->with(['mesin:id,name,code', 'reason:id,category,description'])
                ->where('status', DowntimeStatus::Open)
                ->latest('start_time')
                ->get();

            $machineAlerts = collect()
                ->concat($openDowntimes->map(fn (DowntimeLog $downtime) => [
                    'kunci' => "d{$downtime->id}",
                    'warna' => 'bg-andon-merah',
                    'judul' => "{$downtime->mesin->name} berhenti",
                    'isi' => $downtime->reason->description.', sejak '.$downtime->start_time->format('H.i').'.',
                    'mesin_id' => $downtime->mesin_id,
                ]))
                ->concat($machines->where('status', MachineStatus::Maintenance)->map(fn (Mesin $mesin) => [
                    'kunci' => "m{$mesin->id}",
                    'warna' => 'bg-andon-kuning',
                    'judul' => "{$mesin->name} dalam maintenance",
                    'isi' => $mesin->code,
                    'mesin_id' => $mesin->id,
                ]))
                ->reject(fn (array $alert) => in_array($alert['kunci'], $dismissed, true))
                ->values();

            $pendingKey = "pending-{$pendingCount}";

            $view->with([
                'shellMesin' => $machines,
                'shellPendingCount' => $pendingCount,
                'shellNotifikasi' => Notification::query()
                    ->visibleTo($user)
                    ->where('is_read', false)
                    ->latest()
                    ->latest('id')
                    ->limit(20)
                    ->get(),
                'shellAlertMesin' => $machineAlerts,
                'shellPending' => $pendingCount > 0 && ! in_array($pendingKey, $dismissed, true) ? ['kunci' => $pendingKey, 'jumlah' => $pendingCount] : null,
                'shellSidebarCiut' => request()->cookie('mp_sidebar_ciut') === '1',
            ]);
        });
    }
}
