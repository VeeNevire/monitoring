<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    /**
     * Kunci sesi untuk pemberitahuan kondisi mesin yang sudah ditutup pengguna.
     */
    public const SESSION_KEY = 'notifikasi_dibaca';

    public function read(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless(
            $notification->user_id === null || $notification->user_id === $request->user()->id,
            404,
        );

        $notification->update(['is_read' => true]);

        return back();
    }

    /**
     * Tandai semua pemberitahuan sistem dan kondisi mesin yang tampil sebagai telah dibaca.
     */
    public function readAll(Request $request): RedirectResponse
    {
        Notification::query()
            ->visibleTo($request->user())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $keys = array_filter((array) $request->input('kunci', []), fn (mixed $key) => is_string($key) && $this->isValidKey($key));
        $this->rememberDismissed($request, $keys);

        return back();
    }

    /**
     * Tutup satu pemberitahuan kondisi mesin (downtime, maintenance, produksi pending) untuk sesi ini.
     */
    public function dismiss(Request $request): RedirectResponse
    {
        $key = $request->input('kunci');

        if (is_string($key) && $this->isValidKey($key)) {
            $this->rememberDismissed($request, [$key]);
        }

        return back();
    }

    private function isValidKey(string $key): bool
    {
        return (bool) preg_match('/^(d|m)\d+$|^pending-\d+$/', $key);
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function rememberDismissed(Request $request, array $keys): void
    {
        $existing = $request->session()->get(self::SESSION_KEY, []);
        $request->session()->put(self::SESSION_KEY, array_slice(array_values(array_unique([...$existing, ...$keys])), -200));
    }
}
