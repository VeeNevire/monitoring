<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreDowntimeReasonRequest;
use App\Http\Requests\StoreMesinRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\StoreShiftRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateMesinRequest;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    /**
     * @var list<string>
     */
    public const TABS = ['mesin', 'produk', 'shift', 'downtime', 'users'];

    public function __construct(private ActivityLogger $activityLogger) {}

    public function index(Request $request): View
    {
        $isAdmin = $request->user()->hasRole(Role::Admin);
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'mesin';

        if ($tab === 'users' && ! $isAdmin) {
            $tab = 'mesin';
        }

        return view('master.index', [
            'tab' => $tab,
            'daftarMesin' => $tab === 'mesin' ? Mesin::query()->orderBy('code')->get() : collect(),
            'daftarProduk' => $tab === 'produk' ? Product::query()->orderBy('sku')->get() : collect(),
            'daftarShift' => $tab === 'shift' ? Shift::query()->orderBy('start_time')->get() : collect(),
            'daftarAlasan' => $tab === 'downtime' ? DowntimeReason::query()->orderBy('code')->get() : collect(),
            'daftarPengguna' => $tab === 'users' ? User::query()->latest()->get() : collect(),
        ]);
    }

    public function storeMesin(StoreMesinRequest $request): RedirectResponse
    {
        $mesin = Mesin::create($request->validated());

        $this->activityLogger->log($request->user(), 'CREATE', 'MESIN', [
            'mesin_id' => $mesin->id,
            'code' => $mesin->code,
            'name' => $mesin->name,
        ]);

        return redirect()->route('master.index', ['tab' => 'mesin'])->with('toast', $this->toast('Mesin baru berhasil ditambahkan', $mesin->name));
    }

    public function updateMesin(UpdateMesinRequest $request, Mesin $mesin): RedirectResponse
    {
        $mesin->fill($request->validated());
        $changed = array_keys($mesin->getDirty());
        $mesin->save();

        $this->activityLogger->log($request->user(), 'UPDATE', 'MESIN', [
            'mesin_id' => $mesin->id,
            'updated_fields' => $changed,
        ]);

        return redirect()->route('master.index', ['tab' => 'mesin'])->with('toast', $this->toast('Mesin berhasil diperbarui', $mesin->name));
    }

    public function destroyMesin(Request $request, Mesin $mesin): RedirectResponse
    {
        try {
            $mesin->delete();
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('toast', $this->toast(
                'Gagal menghapus mesin',
                'Mesin ini sudah punya riwayat produksi atau downtime, sehingga tidak dapat dihapus.',
                'error',
            ));
        }

        $this->activityLogger->log($request->user(), 'DELETE', 'MESIN', [
            'mesin_id' => $mesin->id,
            'code' => $mesin->code,
            'name' => $mesin->name,
        ]);

        return back()->with('toast', $this->toast('Mesin berhasil dihapus', $mesin->name));
    }

    public function storeProduct(StoreProductRequest $request): RedirectResponse
    {
        Product::create($request->validated());

        return redirect()->route('master.index', ['tab' => 'produk'])->with('toast', $this->toast('Produk baru berhasil ditambahkan'));
    }

    public function storeShift(StoreShiftRequest $request): RedirectResponse
    {
        Shift::create([
            ...$request->validated(),
            'planned_duration_minutes' => $request->integer('planned_duration_minutes') ?: 480,
        ]);

        return redirect()->route('master.index', ['tab' => 'shift'])->with('toast', $this->toast('Shift baru berhasil ditambahkan'));
    }

    public function storeDowntimeReason(StoreDowntimeReasonRequest $request): RedirectResponse
    {
        DowntimeReason::create($request->validated());

        return redirect()->route('master.index', ['tab' => 'downtime'])->with('toast', $this->toast('Kategori downtime berhasil ditambahkan'));
    }

    public function storeUser(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        $this->activityLogger->log($request->user(), 'CREATE', 'USER', [
            'username' => $user->username,
            'role' => $user->role->value,
        ]);

        return redirect()->route('master.index', ['tab' => 'users'])->with('toast', $this->toast('Pengguna baru berhasil ditambahkan', "@{$user->username}"));
    }
}
