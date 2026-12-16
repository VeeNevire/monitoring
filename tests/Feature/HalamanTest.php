<?php

use App\Enums\Role;
use App\Models\DowntimeLog;
use App\Models\Mesin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

dataset('halaman per peran', [
    'admin' => ['admin', ['dashboard', 'produksi.index', 'mesin.index', 'target.index', 'laporan.index', 'master.index', 'aktivitas.index']],
    'supervisor' => ['supervisor', ['dashboard', 'produksi.index', 'mesin.index', 'target.index', 'laporan.index', 'master.index', 'aktivitas.index']],
    'operator' => ['operator', ['dashboard', 'produksi.index', 'mesin.index', 'target.index']],
    'manager' => ['manager', ['dashboard', 'produksi.index', 'mesin.index', 'target.index', 'laporan.index']],
]);

test('every page a role may open renders', function (string $username, array $routes) {
    $user = User::query()->where('username', $username)->firstOrFail();

    foreach ($routes as $route) {
        $this->actingAs($user)->get(route($route))->assertOk();
    }
})->with('halaman per peran');

test('master data renders every tab for admin', function () {
    $admin = User::query()->where('role', Role::Admin)->firstOrFail();

    foreach (['mesin', 'produk', 'shift', 'downtime', 'users'] as $tab) {
        $this->actingAs($admin)->get(route('master.index', ['tab' => $tab]))->assertOk();
    }
});

test('laporan renders every tab and a single machine view on mesin page', function () {
    $admin = User::query()->where('role', Role::Admin)->firstOrFail();

    foreach (['hari', 'mesin', 'kategori'] as $tab) {
        $this->actingAs($admin)->get(route('laporan.index', ['tab' => $tab]))->assertOk();
    }

    $this->actingAs($admin)->get(route('mesin.index', ['mesin' => 1, 'lingkup' => 'semua']))->assertOk();
});

test('landing and login render for guests', function () {
    $this->get(route('landing'))->assertOk()->assertSee('Lihat kondisi setiap mesin sebelum target meleset.');
    $this->get(route('login'))->assertOk()->assertSee('Masuk ke Dashboard');
});

test('landing shows real line status when logged in', function () {
    $admin = User::query()->where('role', Role::Admin)->firstOrFail();

    $this->actingAs($admin)->get(route('landing'))->assertOk()->assertSee('Data asli lini Anda');
});

test('unknown page shows the custom 404 page', function () {
    $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
});

test('forms that fail validation reopen their modal with the errors', function (string $page, string $route, string $method, array $payload) {
    $admin = User::query()->where('role', Role::Admin)->firstOrFail();
    $url = route($page, $page === 'master.index' ? ['tab' => $route === 'master.pengguna.store' ? 'users' : 'mesin'] : []);
    $target = match ($route) {
        'downtime.resolve' => route($route, DowntimeLog::query()->firstOrFail()),
        'master.mesin.update' => route($route, Mesin::query()->firstOrFail()),
        default => route($route),
    };

    $this->actingAs($admin)->from($url)->followingRedirects()
        ->call($method, $target, $payload)
        ->assertOk()
        ->assertSee('data-buka-awal', false);
})->with([
    'stok masuk' => ['produksi.index', 'produksi.stok.store', 'POST', ['_form' => 'stok']],
    'selesai downtime' => ['mesin.index', 'downtime.resolve', 'PUT', ['_form' => 'selesai-downtime', '_downtime' => 1, 'action_taken' => 'x']],
    'tambah mesin' => ['master.index', 'master.mesin.store', 'POST', ['_form' => 'mesin-tambah']],
    'target' => ['target.index', 'target.store', 'POST', ['_form' => 'target']],
    'pengguna' => ['master.index', 'master.pengguna.store', 'POST', ['_form' => 'pengguna']],
    'edit mesin' => ['master.index', 'master.mesin.update', 'PUT', ['_form' => 'mesin-edit', '_mesin' => 1, 'code' => '']],
]);
