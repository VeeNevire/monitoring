<?php

use App\Enums\MachineStatus;
use App\Enums\Role;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('an admin adds a machine', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('master.mesin.store'), ['code' => ' PRS-09 ', 'name' => 'Mesin Press Z', 'capacity_per_hour' => 120, 'status' => 'IDLE'])
        ->assertRedirect(route('master.index', ['tab' => 'mesin']));

    $mesin = Mesin::query()->sole();
    expect($mesin->code)->toBe('PRS-09')
        ->and($mesin->status)->toBe(MachineStatus::Idle);
});

test('machine codes must be unique', function () {
    Mesin::factory()->create(['code' => 'PRS-09']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('master.mesin.store'), ['code' => 'PRS-09', 'name' => 'Mesin lain', 'status' => 'IDLE'])
        ->assertSessionHasErrors('code');
});

test('a supervisor edits a machine but cannot add one', function () {
    $mesin = Mesin::factory()->create();
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($supervisor)
        ->put(route('master.mesin.update', $mesin), ['code' => $mesin->code, 'name' => 'Nama Baru', 'capacity_per_hour' => 90, 'status' => 'RUNNING'])
        ->assertSessionHas('toast.type', 'success');
    $this->actingAs($supervisor)
        ->post(route('master.mesin.store'), ['code' => 'X-1', 'name' => 'Mesin X', 'status' => 'IDLE'])
        ->assertForbidden();

    expect($mesin->refresh()->name)->toBe('Nama Baru');
});

test('a machine with history cannot be deleted', function () {
    $mesin = Mesin::factory()->create();
    DowntimeLog::factory()->create(['mesin_id' => $mesin->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('master.mesin.destroy', $mesin))
        ->assertSessionHas('toast.type', 'error');

    expect(Mesin::query()->whereKey($mesin->id)->exists())->toBeTrue();
});

test('a machine without history can be deleted', function () {
    $mesin = Mesin::factory()->create();

    $this->actingAs(User::factory()->admin()->create())->delete(route('master.mesin.destroy', $mesin));

    expect(Mesin::query()->count())->toBe(0);
});

test('an admin adds a product, a shift and a downtime reason', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('master.produk.store'), ['sku' => 'BRK-01', 'name' => 'Bracket', 'cycle_time' => 4.5]);
    $this->actingAs($admin)->post(route('master.shift.store'), ['name' => 'Shift Malam', 'start_time' => '23:00', 'end_time' => '07:00']);
    $this->actingAs($admin)->post(route('master.alasan.store'), ['code' => 'MEC-09', 'category' => DowntimeReason::CATEGORIES[0], 'description' => 'Bearing aus']);

    expect(Product::query()->where('sku', 'BRK-01')->exists())->toBeTrue()
        ->and(Shift::query()->where('name', 'Shift Malam')->value('planned_duration_minutes'))->toBe(480)
        ->and(DowntimeReason::query()->where('code', 'MEC-09')->exists())->toBeTrue();
});

test('an admin creates a user with a hashed password', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('master.pengguna.store'), [
            'username' => 'siti',
            'email' => 'siti@pabrik.test',
            'full_name' => 'Siti Aminah',
            'role' => 'OPERATOR',
            'password' => 'rahasia1',
        ])
        ->assertSessionHas('toast.type', 'success');

    $user = User::query()->where('username', 'siti')->sole();
    expect($user->role)->toBe(Role::Operator)
        ->and(Hash::check('rahasia1', $user->password))->toBeTrue();
});
