<?php

use App\Enums\DowntimeStatus;
use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\Notification;
use App\Models\User;

test('an operator reports downtime, the machine stops and everyone is alerted', function () {
    $this->travelTo(today()->setTime(10, 30));
    $mesin = Mesin::factory()->create(['status' => MachineStatus::Running]);
    $reason = DowntimeReason::factory()->create();

    $this->actingAs(User::factory()->operator()->create())
        ->post(route('downtime.store'), ['mesin_id' => $mesin->id, 'reason_id' => $reason->id, 'mulai' => '10:15'])
        ->assertSessionHas('toast.title', 'Downtime berhasil dicatat');

    $downtime = DowntimeLog::query()->sole();
    expect($downtime->status)->toBe(DowntimeStatus::Open)
        ->and($downtime->start_time->format('Y-m-d H:i'))->toBe(today()->format('Y-m-d').' 10:15')
        ->and($mesin->refresh()->status)->toBe(MachineStatus::Downtime)
        ->and(Notification::query()->where('type', NotificationType::Alert)->whereNull('user_id')->exists())->toBeTrue();
});

test('a start time later than now is taken as yesterday', function () {
    $this->travelTo(today()->setTime(0, 20));
    $mesin = Mesin::factory()->create();

    $this->actingAs(User::factory()->operator()->create())
        ->post(route('downtime.store'), ['mesin_id' => $mesin->id, 'reason_id' => DowntimeReason::factory()->create()->id, 'mulai' => '23:50']);

    expect(DowntimeLog::query()->sole()->start_time->toDateString())->toBe(today()->subDay()->toDateString());
});

test('a reason is required', function () {
    $this->actingAs(User::factory()->operator()->create())
        ->post(route('downtime.store'), ['mesin_id' => Mesin::factory()->create()->id])
        ->assertSessionHasErrors(['reason_id' => 'Pilih kategori penyebab downtime.']);
});

test('resolving downtime records the duration and the machine runs again', function () {
    $mesin = Mesin::factory()->create(['status' => MachineStatus::Downtime]);
    $downtime = DowntimeLog::factory()->create(['mesin_id' => $mesin->id, 'start_time' => now()->subMinutes(45)]);
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($supervisor)
        ->put(route('downtime.resolve', $downtime), ['action_taken' => 'Ganti sensor tekanan'])
        ->assertSessionHas('toast.title', 'Downtime ditutup');

    $downtime->refresh();
    expect($downtime->status)->toBe(DowntimeStatus::Resolved)
        ->and($downtime->duration_minutes)->toBe(45)
        ->and($downtime->resolved_by)->toBe($supervisor->id)
        ->and($mesin->refresh()->status)->toBe(MachineStatus::Running);
});

test('the machine stays stopped while another downtime is still open', function () {
    $mesin = Mesin::factory()->create(['status' => MachineStatus::Downtime]);
    $first = DowntimeLog::factory()->create(['mesin_id' => $mesin->id]);
    DowntimeLog::factory()->create(['mesin_id' => $mesin->id]);

    $this->actingAs(User::factory()->operator()->create())
        ->put(route('downtime.resolve', $first), ['action_taken' => 'Selesai diperbaiki']);

    expect($mesin->refresh()->status)->toBe(MachineStatus::Downtime);
});

test('resolved downtime cannot be resolved again', function () {
    $downtime = DowntimeLog::factory()->create([
        'status' => DowntimeStatus::Resolved,
        'end_time' => now()->subMinutes(5),
        'duration_minutes' => 25,
    ]);

    $this->actingAs(User::factory()->operator()->create())
        ->put(route('downtime.resolve', $downtime), ['action_taken' => 'Coba lagi'])
        ->assertSessionHasErrors('aksi');

    expect($downtime->refresh()->duration_minutes)->toBe(25);
});

test('a manager cannot report downtime', function () {
    $this->actingAs(User::factory()->manager()->create())
        ->post(route('downtime.store'), ['mesin_id' => Mesin::factory()->create()->id, 'reason_id' => DowntimeReason::factory()->create()->id])
        ->assertForbidden();
});

test('a supervisor changes machine status and it is logged', function () {
    $mesin = Mesin::factory()->create();

    $this->actingAs(User::factory()->supervisor()->create())
        ->patch(route('mesin.status', $mesin), ['status' => 'MAINTENANCE'])
        ->assertSessionHas('toast.type', 'success');

    expect($mesin->refresh()->status)->toBe(MachineStatus::Maintenance);
});

test('an operator cannot change machine status', function () {
    $this->actingAs(User::factory()->operator()->create())
        ->patch(route('mesin.status', Mesin::factory()->create()), ['status' => 'MAINTENANCE'])
        ->assertForbidden();
});
