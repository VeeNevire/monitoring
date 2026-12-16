<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AktivitasController extends Controller
{
    public function __invoke(Request $request): View
    {
        $module = in_array($request->query('module'), ActivityLog::MODULES, true) ? $request->query('module') : null;
        $action = in_array($request->query('action'), ActivityLog::ACTIONS, true) ? $request->query('action') : null;

        $logs = ActivityLog::query()
            ->with('user:id,username,full_name,role')
            ->when($module, fn (Builder $query) => $query->where('module', $module))
            ->when($action, fn (Builder $query) => $query->where('action', $action))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('aktivitas.index', [
            'logs' => $logs,
            'filter' => ['module' => $module, 'action' => $action],
        ]);
    }
}
