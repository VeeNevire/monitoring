<?php

namespace Database\Seeders;

use App\Enums\DowntimeStatus;
use App\Enums\MachineStatus;
use App\Enums\NotificationType;
use App\Enums\ProduksiStatus;
use App\Enums\Role;
use App\Models\DowntimeLog;
use App\Models\DowntimeReason;
use App\Models\Mesin;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProduksiLog;
use App\Models\Shift;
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
            ['code' => 'MCH-001', 'name' => 'Mesin Cat Stay 1', 'status' => MachineStatus::Running, 'capacity_per_hour' => 120],
            ['code' => 'MCH-002', 'name' => 'Mesin Oven 1', 'status' => MachineStatus::Running, 'capacity_per_hour' => 80],
            ['code' => 'MCH-003', 'name' => 'Mesin Cat Stay 2', 'status' => MachineStatus::Idle, 'capacity_per_hour' => 120],
            ['code' => 'MCH-004', 'name' => 'Mesin Oven 2', 'status' => MachineStatus::Running, 'capacity_per_hour' => 100],
        ])->mapWithKeys(function (array $data) {
            $mesin = Mesin::firstOrNew(['code' => $data['code']]);
            $mesin->fill(['name' => $data['name'], 'capacity_per_hour' => $data['capacity_per_hour']]);

            if (! $mesin->exists) {
                $mesin->status = $data['status'];
            }

            $mesin->save();

            return [$data['code'] => $mesin];
        });

        $products = collect([
            ['sku' => 'PRD-CHASSIS-01', 'name' => 'Chassis Frame Bracket', 'cycle_time' => 4.5, 'description' => 'Heavy duty steel bracket'],
            ['sku' => 'PRD-PANEL-02', 'name' => 'Side Door Outer Panel', 'cycle_time' => 6.0, 'description' => 'Automotive door panel'],
            ['sku' => 'PRD-ENGINE-03', 'name' => 'Engine Support Arm', 'cycle_time' => 3.2, 'description' => 'Precision forged arm'],
        ])->mapWithKeys(fn (array $data) => [
            $data['sku'] => Product::updateOrCreate(['sku' => $data['sku']], $data),
        ]);

        $shifts = collect([
            ['name' => 'Shift 1 (Pagi)', 'start_time' => '07:00', 'end_time' => '15:00', 'planned_duration_minutes' => 480],
            ['name' => 'Shift 2 (Sore)', 'start_time' => '15:00', 'end_time' => '23:00', 'planned_duration_minutes' => 480],
            ['name' => 'Shift 3 (Malam)', 'start_time' => '23:00', 'end_time' => '07:00', 'planned_duration_minutes' => 480],
        ])->mapWithKeys(fn (array $data) => [
            $data['name'] => Shift::updateOrCreate(['name' => $data['name']], $data),
        ]);

        $reasons = collect([
            ['code' => 'BRK-001', 'category' => 'Breakdown', 'description' => 'Hydraulic pump mechanical failure'],
            ['code' => 'STP-001', 'category' => 'Setup / Mold Change', 'description' => 'Tooling setup and die changeover'],
            ['code' => 'MNT-001', 'category' => 'Maintenance', 'description' => 'Scheduled preventive lubrication & inspection'],
            ['code' => 'MAT-001', 'category' => 'Material Shortage', 'description' => 'Sheet metal coils out of stock'],
            ['code' => 'OPT-001', 'category' => 'Operator Delay', 'description' => 'Safety briefing & handover delay'],
            ['code' => 'QLT-001', 'category' => 'Quality Adjustment', 'description' => 'Calibration for dimensional tolerance defect'],
        ])->mapWithKeys(fn (array $data) => [
            $data['code'] => DowntimeReason::updateOrCreate(['code' => $data['code']], $data),
        ]);

        $today = today();

        $target = TargetProduksi::query()
            ->whereBelongsTo($machines['MCH-001'])
            ->whereBelongsTo($products['PRD-CHASSIS-01'])
            ->whereBelongsTo($shifts['Shift 1 (Pagi)'])
            ->whereDate('target_date', $today)
            ->first() ?? TargetProduksi::create([
                'mesin_id' => $machines['MCH-001']->id,
                'product_id' => $products['PRD-CHASSIS-01']->id,
                'shift_id' => $shifts['Shift 1 (Pagi)']->id,
                'target_date' => $today,
                'target_quantity' => 1000,
                'created_by' => $users['supervisor']->id,
            ]);

        $hasProductionLog = ProduksiLog::query()
            ->whereBelongsTo($machines['MCH-001'])
            ->whereBelongsTo($products['PRD-CHASSIS-01'])
            ->whereBelongsTo($shifts['Shift 1 (Pagi)'])
            ->whereDate('production_date', $today)
            ->exists();

        if (! $hasProductionLog) {
            ProduksiLog::create([
                'mesin_id' => $machines['MCH-001']->id,
                'product_id' => $products['PRD-CHASSIS-01']->id,
                'shift_id' => $shifts['Shift 1 (Pagi)']->id,
                'production_date' => $today,
                'user_id' => $users['operator']->id,
                'target_id' => $target->id,
                'good_quantity' => 980,
                'reject_quantity' => 20,
                'total_quantity' => 1000,
                'notes' => 'Produksi berjalan lancar, 20 pcs reject karena burr tajam',
                'status' => ProduksiStatus::Verified,
                'verified_by' => $users['supervisor']->id,
                'verified_at' => now(),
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
                'shift_id' => $shifts['Shift 1 (Pagi)']->id,
                'reason_id' => $reasons['STP-001']->id,
                'user_id' => $users['operator']->id,
                'start_time' => now()->subHour(),
                'end_time' => now(),
                'duration_minutes' => 60,
                'action_taken' => 'Penggantian die stamping cetakan selesai dilakukan oleh tim maintenance',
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
                'message' => 'Sistem monitoring produksi siap digunakan. Silakan kelola master data dan pantau dashboard.',
                'type' => NotificationType::Info,
            ],
        );
    }
}
