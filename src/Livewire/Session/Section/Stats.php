<?php

namespace Nawasara\Wifi\Livewire\Session\Section;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Nawasara\Wifi\Models\WifiSsoSession;
use Nawasara\Wifi\Support\Bytes;

/**
 * Ringkasan di atas tabel Sesi Login.
 *
 * "Hari ini" dihitung menurut jam WIB, bukan UTC: app.timezone = UTC, jadi
 * tanpa konversi login pukul 06.00 WIB terhitung "kemarin".
 */
class Stats extends Component
{
    public const TIMEZONE = 'Asia/Jakarta';

    /** Jendela untuk pengguna unik dan kuota: cukup untuk melihat tren bulanan. Termasuk hari ini, jadi 30 hari kalender, bukan 31. */
    public const WINDOW_DAYS = 30;

    /** @return array{today:int, unique:int, bytes:string, total:int} */
    #[Computed]
    public function stats(): array
    {
        Gate::authorize('wifi.session.view');

        $todayStart = Carbon::now(self::TIMEZONE)->startOfDay()->utc();
        $windowStart = Carbon::now(self::TIMEZONE)->subDays(self::WINDOW_DAYS - 1)->startOfDay()->utc();

        $window = WifiSsoSession::query()
            ->where('created_at', '>=', $windowStart)
            ->selectRaw('COUNT(DISTINCT keycloak_sub) AS uniq, COALESCE(SUM(bytes_in + bytes_out), 0) AS bytes')
            ->first();

        return [
            'today' => WifiSsoSession::query()->where('created_at', '>=', $todayStart)->count(),
            'unique' => (int) $window->uniq,
            'bytes' => Bytes::human((int) $window->bytes),
            'total' => WifiSsoSession::query()->count(),
        ];
    }

    public function render()
    {
        return view('nawasara-wifi::livewire.pages.session.section.stats');
    }
}
