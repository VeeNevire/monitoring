<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\TargetProduksi;
use App\Models\User;
use Throwable;

class NotificationService
{
    /**
     * Buat notifikasi. Tanpa pengguna berarti broadcast ke semua pengguna.
     */
    public function create(string $title, string $message, NotificationType $type = NotificationType::Info, ?User $user = null): ?Notification
    {
        try {
            return Notification::create([
                'user_id' => $user?->id,
                'title' => $title,
                'message' => $message,
                'type' => $type,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Beri tahu pembuat target saat total good quantity pertama kali mencapai target.
     */
    public function notifyTargetAchievement(TargetProduksi $target, int $previousGoodQuantity, int $currentGoodQuantity): void
    {
        $justAchieved = $previousGoodQuantity < $target->target_quantity
            && $currentGoodQuantity >= $target->target_quantity;

        if (! $justAchieved) {
            return;
        }

        $target->loadMissing(['mesin', 'product', 'shift', 'creator']);

        $this->create(
            'Target Produksi Tercapai! 🎯',
            "Target produksi untuk Mesin {$target->mesin->name} - Produk {$target->product->name} pada Shift {$target->shift->name} telah tercapai ({$currentGoodQuantity}/{$target->target_quantity} pcs).",
            NotificationType::TargetAchieved,
            $target->creator,
        );
    }
}
