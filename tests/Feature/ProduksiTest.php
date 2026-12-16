<?php

use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Enums\ProduksiStatus;
use App\Models\Mesin;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\Shift;
use App\Models\TargetProduksi;
use App\Models\User;

function dataProduksi(array $overrides = []): array
{
    return [
        'mesin_id' => Mesin::factory()->create()->id,
        'product_id' => Product::factory()->create()->id,
        'shift_id' => Shift::factory()->create()->id,
        'production_date' => today()->toDateString(),
        'good_quantity' => 90,
        'reject_quantity' => 10,
        ...$overrides,
    ];
}

test('an operator records production and an idle machine starts running', function () {
    $operator = User::factory()->operator()->create();
    $data = dataProduksi();

    $this->actingAs($operator)->post(route('produksi.store'), $data)
        ->assertRedirect()
        ->assertSessionHas('toast.title', 'Hasil produksi tercatat');

    $log = ProduksiLog::query()->sole();
    expect($log->total_quantity)->toBe(100)
        ->and($log->status)->toBe(ProduksiStatus::Pending)
        ->and($log->user_id)->toBe($operator->id)
        ->and(Mesin::find($data['mesin_id'])->status)->toBe(MachineStatus::Running);
});

test('production is linked to the matching target and notifies once when the target is reached', function () {
    $operator = User::factory()->operator()->create();
    $target = TargetProduksi::factory()->create(['target_quantity' => 150]);
    $data = [
        'mesin_id' => $target->mesin_id,
        'product_id' => $target->product_id,
        'shift_id' => $target->shift_id,
        'production_date' => today()->toDateString(),
        'good_quantity' => 100,
        'reject_quantity' => 0,
    ];

    $this->actingAs($operator)->post(route('produksi.store'), $data);
    expect(ProduksiLog::query()->first()->target_id)->toBe($target->id)
        ->and(Notification::query()->where('type', NotificationType::TargetAchieved)->count())->toBe(0);

    $this->actingAs($operator)->post(route('produksi.store'), $data);
    $this->actingAs($operator)->post(route('produksi.store'), $data);

    expect(Notification::query()->where('type', NotificationType::TargetAchieved)->count())->toBe(1);
});

test('a total that does not match good plus reject is rejected', function () {
    $this->actingAs(User::factory()->operator()->create())
        ->post(route('produksi.store'), dataProduksi(['total_quantity' => 120]))
        ->assertSessionHasErrors('total_quantity');

    expect(ProduksiLog::query()->count())->toBe(0);
});

test('a manager cannot record production', function () {
    $this->actingAs(User::factory()->manager()->create())
        ->post(route('produksi.store'), dataProduksi())
        ->assertForbidden();
});

test('a supervisor verifies production and the operator is notified', function () {
    $log = ProduksiLog::factory()->create();
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($supervisor)->post(route('produksi.verify', $log), ['status' => 'VERIFIED'])
        ->assertSessionHas('toast.type', 'success');

    $log->refresh();
    expect($log->status)->toBe(ProduksiStatus::Verified)
        ->and($log->verified_by)->toBe($supervisor->id)
        ->and($log->notes)->toContain('Diverifikasi oleh SUPERVISOR')
        ->and(Notification::query()->where('user_id', $log->user_id)->exists())->toBeTrue();
});

test('a production record cannot be verified twice', function () {
    $log = ProduksiLog::factory()->create(['status' => ProduksiStatus::Rejected]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('produksi.verify', $log), ['status' => 'VERIFIED'])
        ->assertSessionHas('toast.type', 'error');

    expect($log->refresh()->status)->toBe(ProduksiStatus::Rejected);
});

test('an operator cannot verify production', function () {
    $log = ProduksiLog::factory()->create();

    $this->actingAs(User::factory()->operator()->create())
        ->post(route('produksi.verify', $log), ['status' => 'VERIFIED'])
        ->assertForbidden();
});
