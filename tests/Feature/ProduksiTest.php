<?php

use App\Enums\GerekStage;
use App\Enums\MachineProcessType;
use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Enums\OpenStage;
use App\Enums\ProduksiStatus;
use App\Models\Mesin;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\ProsesJig;
use App\Models\ProsesOpen;
use App\Models\StokMasuk;
use App\Models\TargetProduksi;
use App\Models\User;

function dataProduksi(array $overrides = []): array
{
    return [
        'mesin_id' => Mesin::factory()->create()->id,
        'product_id' => Product::factory()->create()->id,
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

test('full stay workflow runs from stok masuk through mesin gerek and mesin open 200C', function () {
    $operator = User::factory()->operator()->create();
    $supervisor = User::factory()->supervisor()->create();
    $product = Product::factory()->create();
    $mesinGerek = Mesin::factory()->create(['process_type' => MachineProcessType::Gerek]);
    $mesinOpen = Mesin::factory()->create(['process_type' => MachineProcessType::Open]);

    // 1. Stok Datang
    $this->actingAs($operator)->post(route('produksi.stok.store'), [
        'product_id' => $product->id,
        'received_date' => today()->toDateString(),
        'quantity' => 100,
    ])->assertSessionHas('toast.title', 'Stok stay datang tercatat');

    $stok = StokMasuk::query()->sole();
    expect($stok->remaining_quantity)->toBe(100);

    // 2. Pasang Stay ke Jig (Masuk Mesin Gerek)
    $this->actingAs($operator)->post(route('produksi.jig.store'), [
        'stok_masuk_id' => $stok->id,
        'mesin_id' => $mesinGerek->id,
        'stay_quantity' => 25,
    ])->assertSessionHas('toast.title', 'Stay dipasang ke jig');

    $stok->refresh();
    $jig = ProsesJig::query()->sole();
    expect($stok->remaining_quantity)->toBe(75)
        ->and($jig->stage)->toBe(GerekStage::PasangJig);

    // 3. Jalankan seluruh tahap Mesin Gerek: ACL 5 Menit -> Bilas 1 -> Air Plating -> Bilas 2 -> Masuk Cat -> Siap Open
    foreach ([
        GerekStage::Acl5Menit,
        GerekStage::Bilas1,
        GerekStage::AirPlating,
        GerekStage::Bilas2,
        GerekStage::MasukCat,
        GerekStage::SiapOpen,
    ] as $expectedStage) {
        $this->actingAs($operator)->post(route('produksi.gerek.advance', $jig))
            ->assertSessionHas('toast.title', 'Tahap Mesin Gerek diperbarui');

        expect($jig->refresh()->stage)->toBe($expectedStage);
    }

    // 4. Masuk ke Mesin Open (Bilas -> Open -> 200°C Selesai)
    $this->actingAs($operator)->post(route('produksi.open.store'), [
        'mesin_id' => $mesinOpen->id,
        'jig_ids' => [$jig->id],
    ])->assertSessionHas('toast.title', 'Masuk ke Mesin Open');

    $openBatch = ProsesOpen::query()->sole();
    expect($openBatch->stage)->toBe(OpenStage::BilasOpen)
        ->and($jig->refresh()->stage)->toBe(GerekStage::DalamOpen);

    // Bilas -> Open
    $this->actingAs($operator)->post(route('produksi.open.advance', $openBatch));
    expect($openBatch->refresh()->stage)->toBe(OpenStage::OpenProses);

    // Open -> 200°C Selesai
    $this->actingAs($operator)->post(route('produksi.open.advance', $openBatch), [
        'temperature_celsius' => 200,
        'good_quantity' => 24,
        'reject_quantity' => 1,
    ]);

    $openBatch->refresh();
    $log = ProduksiLog::query()->where('open_batch_id', $openBatch->id)->sole();
    expect($openBatch->stage)->toBe(OpenStage::Suhu200Selesai)
        ->and($openBatch->temperature_celsius)->toBe(200)
        ->and($jig->refresh()->stage)->toBe(GerekStage::Selesai)
        ->and($log->good_quantity)->toBe(24)
        ->and($log->reject_quantity)->toBe(1)
        ->and($log->status)->toBe(ProduksiStatus::Pending);

    // 5. Verifikasi Supervisor
    $this->actingAs($supervisor)->post(route('produksi.verify', $log), ['status' => 'VERIFIED'])
        ->assertSessionHas('toast.type', 'success');

    expect($log->refresh()->status)->toBe(ProduksiStatus::Verified);
});

test('mesin open rejects more than 6 jigs in one batch', function () {
    $operator = User::factory()->operator()->create();
    $product = Product::factory()->create();
    $mesinGerek = Mesin::factory()->create(['process_type' => MachineProcessType::Gerek]);
    $mesinOpen = Mesin::factory()->create(['process_type' => MachineProcessType::Open]);
    $stok = StokMasuk::create([
        'batch_code' => 'STK-TEST-001',
        'product_id' => $product->id,
        'user_id' => $operator->id,
        'received_date' => today(),
        'quantity' => 200,
        'remaining_quantity' => 60,
    ]);

    $jigIds = collect(range(1, 7))->map(fn (int $i) => ProsesJig::create([
        'jig_code' => "JIG-TEST-{$i}",
        'stok_masuk_id' => $stok->id,
        'product_id' => $product->id,
        'mesin_id' => $mesinGerek->id,
        'user_id' => $operator->id,
        'stay_quantity' => 20,
        'stage' => GerekStage::SiapOpen,
    ])->id)->all();

    $this->actingAs($operator)->post(route('produksi.open.store'), [
        'mesin_id' => $mesinOpen->id,
        'jig_ids' => $jigIds,
    ])->assertSessionHasErrors('jig_ids');

    expect(ProsesOpen::query()->count())->toBe(0);
});

test('admin can audit stok masuk and adjust remaining quantity safely', function () {
    $operator = User::factory()->operator()->create();
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();
    $mesinGerek = Mesin::factory()->create(['process_type' => MachineProcessType::Gerek]);

    $this->actingAs($operator)->post(route('produksi.stok.store'), [
        'product_id' => $product->id,
        'received_date' => today()->toDateString(),
        'quantity' => 500,
    ]);

    $stok = StokMasuk::query()->sole();

    $this->actingAs($operator)->post(route('produksi.jig.store'), [
        'stok_masuk_id' => $stok->id,
        'mesin_id' => $mesinGerek->id,
        'stay_quantity' => 250,
    ]);

    // Operator cannot audit
    $this->actingAs($operator)->put(route('produksi.stok.audit', $stok), [
        'received_date' => today()->toDateString(),
        'quantity' => 600,
    ])->assertForbidden();

    // Admin cannot reduce below already used 250 pcs
    $this->actingAs($admin)->put(route('produksi.stok.audit', $stok), [
        'received_date' => today()->toDateString(),
        'quantity' => 200,
    ])->assertSessionHasErrors('quantity');

    // Admin audits and adjusts total to 750 pcs -> remaining becomes 500 pcs
    $this->actingAs($admin)->put(route('produksi.stok.audit', $stok), [
        'received_date' => today()->toDateString(),
        'quantity' => 750,
        'audit_notes' => 'Koreksi hasil cek fisik gudang',
    ])->assertSessionHas('toast.title', 'Stok datang diaudit');

    $stok->refresh();
    expect($stok->quantity)->toBe(750)
        ->and($stok->remaining_quantity)->toBe(500)
        ->and($stok->audited_by)->toBe($admin->id)
        ->and($stok->audit_notes)->toBe('Koreksi hasil cek fisik gudang');
});
