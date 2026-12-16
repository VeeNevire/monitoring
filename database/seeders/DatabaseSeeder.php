<?php

namespace Database\Seeders;

use App\Enums\DowntimeStatus;
use App\Enums\GerekStage;
use App\Enums\MachineProcessType;
use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Enums\OpenStage;
use App\Enums\ProduksiStatus;
use App\Enums\Role;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\ProsesJig;
use App\Models\ProsesOpen;
use App\Models\StokMasuk;
use App\Models\TargetProduksi;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed data demo. Aman dijalankan berulang kali (upsert berdasarkan kunci unik).
     */
    public function run(): void
    {
        $users = collect([
            ['username' => 'admin', 'email' => 'admin@pms.local', 'full_name' => 'Administrator PMS', 'role' => Role::Admin],
            ['username' => 'supervisor', 'email' => 'supervisor@pms.local', 'full_name' => 'Supervisor Produksi', 'role' => Role::Supervisor],
            ['username' => 'operator', 'email' => 'operator@pms.local', 'full_name' => 'Budi Santoso (Operator)', 'role' => Role::Operator],
            ['username' => 'manager', 'email' => 'manager@pms.local', 'full_name' => 'Plant Manager', 'role' => Role::Manager],
        ])->mapWithKeys(function (array $data) {
            $user = User::firstOrNew(['username' => $data['username']]);
            $user->fill([
                'email' => $data['email'],
                'full_name' => $data['full_name'],
                'role' => $data['role'],
            ]);

            if (! $user->exists) {
                $user->password = 'password123';
            }

            $user->save();

            return [$data['username'] => $user];
        });

        $machines = collect([
            ['code' => 'MCH-001', 'name' => 'Mesin Gerek', 'process_type' => MachineProcessType::Gerek, 'status' => MachineStatus::Running, 'capacity_per_hour' => 1500],
            ['code' => 'MCH-002', 'name' => 'Mesin Open', 'process_type' => MachineProcessType::Open, 'status' => MachineStatus::Running, 'capacity_per_hour' => 1500],
        ])->mapWithKeys(function (array $data) {
            $mesin = Mesin::firstOrNew(['code' => $data['code']]);
            $mesin->fill([
                'name' => $data['name'],
                'process_type' => $data['process_type'],
                'capacity_per_hour' => $data['capacity_per_hour'],
            ]);

            if (! $mesin->exists) {
                $mesin->status = $data['status'];
            }

            $mesin->save();

            return [$data['code'] => $mesin];
        });

        $products = collect([
            ['sku' => 'STY-SPN-01', 'name' => 'Stay Spion Depan', 'cycle_time' => 4.5, 'description' => 'Produk utama Stay Spion Depan untuk proses cat Mesin Gerek dan Mesin Open'],
        ])->mapWithKeys(fn (array $data) => [
            $data['sku'] => Product::updateOrCreate(['sku' => $data['sku']], $data),
        ]);

        $reasons = collect([
            ['code' => 'BRK-001', 'category' => 'Breakdown', 'description' => 'Kerusakan mekanis mesin'],
            ['code' => 'STP-001', 'category' => 'Setup / Persiapan', 'description' => 'Penyiapan bak ACL / cat / jig'],
            ['code' => 'MNT-001', 'category' => 'Maintenance', 'description' => 'Pembersihan bak & pemeliharaan rutin'],
            ['code' => 'MAT-001', 'category' => 'Material Shortage', 'description' => 'Stok stay atau bahan cat habis'],
            ['code' => 'OPT-001', 'category' => 'Operator Delay', 'description' => 'Penyesuaian antrean jig'],
            ['code' => 'QLT-001', 'category' => 'Quality Adjustment', 'description' => 'Kalibrasi suhu oven 200°C / cairan plating'],
        ])->mapWithKeys(fn (array $data) => [
            $data['code'] => DowntimeReason::updateOrCreate(['code' => $data['code']], $data),
        ]);

        $today = today();
        $dateCode = $today->format('Ymd');

        $target = TargetProduksi::query()
            ->whereBelongsTo($machines['MCH-002'])
            ->whereBelongsTo($products['STY-SPN-01'])
            ->whereDate('target_date', $today)
            ->first() ?? TargetProduksi::create([
                'mesin_id' => $machines['MCH-002']->id,
                'product_id' => $products['STY-SPN-01']->id,
                'target_date' => $today,
                'target_open_batches' => 6,
                'jigs_per_batch' => 6,
                'stay_per_jig' => 250,
                'target_quantity' => 9000,
                'created_by' => $users['supervisor']->id,
            ]);

        $stok = StokMasuk::firstOrCreate(
            ['batch_code' => "STK-{$dateCode}-001"],
            [
                'product_id' => $products['STY-SPN-01']->id,
                'user_id' => $users['operator']->id,
                'received_date' => $today,
                'quantity' => 3000,
                'remaining_quantity' => 1000,
                'notes' => 'Stok Stay Spion Depan datang pagi',
            ],
        );

        $openBatch = ProsesOpen::firstOrCreate(
            ['batch_code' => "OPN-{$dateCode}-001"],
            [
                'mesin_id' => $machines['MCH-002']->id,
                'product_id' => $products['STY-SPN-01']->id,
                'user_id' => $users['operator']->id,
                'stage' => OpenStage::Suhu200Selesai,
                'jig_count' => 6,
                'total_stay' => 1500,
                'temperature_celsius' => 200,
                'good_quantity' => 1485,
                'reject_quantity' => 15,
                'started_at' => now()->subHours(2),
                'completed_at' => now()->subHour(),
                'notes' => 'Batch 6 jig (250 pcs/jig) selesai oven 200 derajat',
            ],
        );

        foreach (range(1, 6) as $i) {
            ProsesJig::firstOrCreate(
                ['jig_code' => sprintf('JIG-%s-%03d', $dateCode, $i)],
                [
                    'stok_masuk_id' => $stok->id,
                    'product_id' => $products['STY-SPN-01']->id,
                    'mesin_id' => $machines['MCH-001']->id,
                    'user_id' => $users['operator']->id,
                    'open_batch_id' => $openBatch->id,
                    'stay_quantity' => 250,
                    'stage' => GerekStage::Selesai,
                    'acl_started_at' => now()->subHours(3),
                    'acl_completed_at' => now()->subHours(3)->addMinutes(5),
                    'gerek_completed_at' => now()->subHours(2),
                ],
            );
        }

        ProsesJig::firstOrCreate(
            ['jig_code' => sprintf('JIG-%s-007', $dateCode)],
            [
                'stok_masuk_id' => $stok->id,
                'product_id' => $products['STY-SPN-01']->id,
                'mesin_id' => $machines['MCH-001']->id,
                'user_id' => $users['operator']->id,
                'stay_quantity' => 250,
                'stage' => GerekStage::SiapOpen,
                'acl_started_at' => now()->subMinutes(30),
                'acl_completed_at' => now()->subMinutes(25),
                'gerek_completed_at' => now()->subMinutes(10),
            ],
        );

        ProsesJig::firstOrCreate(
            ['jig_code' => sprintf('JIG-%s-008', $dateCode)],
            [
                'stok_masuk_id' => $stok->id,
                'product_id' => $products['STY-SPN-01']->id,
                'mesin_id' => $machines['MCH-001']->id,
                'user_id' => $users['operator']->id,
                'stay_quantity' => 250,
                'stage' => GerekStage::Acl5Menit,
                'acl_started_at' => now()->subMinutes(2),
            ],
        );

        $hasProductionLog = ProduksiLog::query()
            ->where('open_batch_id', $openBatch->id)
            ->exists();

        if (! $hasProductionLog) {
            ProduksiLog::create([
                'mesin_id' => $machines['MCH-002']->id,
                'product_id' => $products['STY-SPN-01']->id,
                'user_id' => $users['operator']->id,
                'target_id' => $target->id,
                'open_batch_id' => $openBatch->id,
                'production_date' => $today,
                'good_quantity' => 1485,
                'reject_quantity' => 15,
                'total_quantity' => 1500,
                'notes' => "Selesai Mesin Open ({$openBatch->batch_code}, 6 jig, 200°C)",
                'status' => ProduksiStatus::Verified,
                'verified_by' => $users['supervisor']->id,
                'verified_at' => now()->subMinutes(45),
            ]);
        }

        $hasResolvedDowntime = DowntimeLog::query()
            ->whereBelongsTo($machines['MCH-001'])
            ->where('reason_id', $reasons['STP-001']->id)
            ->where('status', DowntimeStatus::Resolved)
            ->exists();

        if (! $hasResolvedDowntime) {
            DowntimeLog::create([
                'mesin_id' => $machines['MCH-001']->id,
                'reason_id' => $reasons['STP-001']->id,
                'user_id' => $users['operator']->id,
                'start_time' => now()->subHours(4),
                'end_time' => now()->subHours(3)->subMinutes(30),
                'duration_minutes' => 30,
                'action_taken' => 'Pengisian ulang cairan ACL dan pengecekan bak bilas',
                'status' => DowntimeStatus::Resolved,
                'resolved_by' => $users['supervisor']->id,
            ]);
        }

        Notification::firstOrCreate(
            [
                'user_id' => $users['admin']->id,
                'title' => 'Selamat Datang di Production Monitoring System',
            ],
            [
                'message' => 'Sistem monitoring produksi Stay (Stok Masuk → Mesin Gerek → Mesin Open 200°C) siap digunakan.',
                'type' => NotificationType::Info,
            ],
        );
    }
}
