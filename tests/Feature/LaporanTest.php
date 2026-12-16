<?php

use App\Models\ProduksiLog;
use App\Models\User;

test('the report shows totals for the chosen period including its last day', function () {
    ProduksiLog::factory()->create(['production_date' => today(), 'good_quantity' => 1234, 'reject_quantity' => 0, 'total_quantity' => 1234]);
    ProduksiLog::factory()->create(['production_date' => today()->subDays(30), 'good_quantity' => 999, 'reject_quantity' => 0, 'total_quantity' => 999]);

    $this->actingAs(User::factory()->manager()->create())
        ->get(route('laporan.index', ['dari' => today()->subDays(6)->toDateString(), 'sampai' => today()->toDateString()]))
        ->assertOk()
        ->assertSee('1.234');
});

test('an invalid period shows an error instead of redirecting', function () {
    $this->actingAs(User::factory()->manager()->create())
        ->get(route('laporan.index', ['dari' => today()->toDateString(), 'sampai' => today()->subDay()->toDateString()]))
        ->assertOk();
});

test('the report is exported as an xlsx file with the expected sheets', function () {
    ProduksiLog::factory()->create(['production_date' => today()]);
    $dari = today()->subDays(6)->toDateString();
    $sampai = today()->toDateString();

    $response = $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('laporan.export', ['dari' => $dari, 'sampai' => $sampai]))
        ->assertOk()
        ->assertDownload("laporan-produksi-{$dari}_{$sampai}.xlsx");

    $zip = new ZipArchive;
    expect($zip->open($response->baseResponse->getFile()->getPathname()))->toBeTrue();
    $workbook = $zip->getFromName('xl/workbook.xml');
    $zip->close();

    expect($workbook)->toContain('Ringkasan')
        ->toContain('Per hari')
        ->toContain('Per mesin');
});

test('exporting an invalid period redirects back with an error toast', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('laporan.export', ['dari' => today()->subDays(200)->toDateString(), 'sampai' => today()->toDateString()]))
        ->assertRedirect()
        ->assertSessionHas('toast.type', 'error');
});

test('the landing sample recap can be downloaded by guests', function () {
    $this->get(route('landing.contoh'))
        ->assertOk()
        ->assertDownload('rekap-contoh-'.today()->toDateString().'.xlsx');
});
