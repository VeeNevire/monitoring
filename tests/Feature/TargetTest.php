<?php

use App\Models\Mesin;
use App\Models\Product;
use App\Models\Shift;
use App\Models\TargetProduksi;
use App\Models\User;

test('a supervisor creates a target', function () {
    $data = [
        'mesin_id' => Mesin::factory()->create()->id,
        'product_id' => Product::factory()->create()->id,
        'shift_id' => Shift::factory()->create()->id,
        'target_date' => today()->toDateString(),
        'target_quantity' => 800,
    ];

    $this->actingAs(User::factory()->supervisor()->create())
        ->post(route('target.store'), $data)
        ->assertSessionHas('toast.title', 'Target produksi disimpan');

    expect(TargetProduksi::query()->sole()->target_quantity)->toBe(800);
});

test('a duplicate target for the same machine, product, shift and date is rejected', function () {
    $target = TargetProduksi::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('target.store'), [
            'mesin_id' => $target->mesin_id,
            'product_id' => $target->product_id,
            'shift_id' => $target->shift_id,
            'target_date' => $target->target_date->toDateString(),
            'target_quantity' => 500,
        ])
        ->assertSessionHasErrors('target_date');

    expect(TargetProduksi::query()->count())->toBe(1);
});

test('a target can be deleted by a supervisor but not by an operator', function () {
    $target = TargetProduksi::factory()->create();

    $this->actingAs(User::factory()->operator()->create())->delete(route('target.destroy', $target))->assertForbidden();
    $this->actingAs(User::factory()->supervisor()->create())->delete(route('target.destroy', $target))->assertSessionHas('toast.title', 'Target dihapus');

    expect(TargetProduksi::query()->count())->toBe(0);
});

test('the target list filters by date', function () {
    $today = TargetProduksi::factory()->create(['target_quantity' => 1111]);
    TargetProduksi::factory()->create(['target_date' => today()->subDays(3), 'target_quantity' => 2222]);

    $this->actingAs(User::factory()->operator()->create())
        ->get(route('target.index', ['tanggal' => $today->target_date->toDateString()]))
        ->assertOk()
        ->assertSee('1.111')
        ->assertDontSee('2.222');
});
