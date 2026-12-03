<?php

namespace Nawasara\Wifi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Nawasara\Vault\Facades\Vault;
use Nawasara\Wifi\Models\WifiSsoSession;
use Nawasara\Wifi\Services\Sso\RouterScript;
use Nawasara\Wifi\Services\Sso\UsageReport;

/**
 * Endpoint yang dipanggil penjadwal MikroTik (`/tool fetch`).
 *
 * Router ada di belakang NAT, jadi Nawasara tidak dapat menghubunginya;
 * router yang menarik. Autentikasi memakai token di badan POST (bukan query,
 * supaya tidak tercatat di log akses), dibandingkan dengan hash_equals.
 */
class RouterController extends Controller
{
    /** Login warga yang belum diambil lebih dari ini dianggap basi. */
    private const PENDING_TTL_MINUTES = 10;

    public function grants(Request $request): Response
    {
        if (! $this->authorized($request)) {
            return response('', 403);
        }

        $router = (string) $request->input('router');

        $script = DB::transaction(function () use ($router) {
            $rows = WifiSsoSession::where('router', $router)
                ->where('status', WifiSsoSession::STATUS_PENDING)
                ->where('created_at', '>=', now()->subMinutes(self::PENDING_TTL_MINUTES))
                ->orderBy('id')
                ->limit(10)
                ->lockForUpdate()
                ->get();

            $lines = [];
            foreach ($rows as $row) {
                try {
                    $lines[] = RouterScript::grant($row->hotspot_user, (string) $row->hotspot_password, $row->mac, $row->ip);
                } catch (\InvalidArgumentException $e) {
                    Log::warning('wifi.sso.grant skipped', ['session_id' => $row->id, 'reason' => $e->getMessage()]);
                }

                // Diambil = selesai dari sisi server: kata sandi tidak disimpan lagi.
                $row->forceFill([
                    'status' => WifiSsoSession::STATUS_DELIVERED,
                    'delivered_at' => now(),
                    'hotspot_password' => null,
                ])->save();
            }

            return implode("\n", $lines);
        });

        if ($script !== '') {
            Log::info('wifi.sso.grants delivered', ['router' => $router, 'lines' => substr_count($script, "\n") + 1]);
        }

        return response($script, 200)->header('Content-Type', 'text/plain');
    }

    public function usage(Request $request): Response
    {
        if (! $this->authorized($request)) {
            return response('', 403);
        }

        $router = (string) $request->input('router');
        $updated = 0;

        foreach (UsageReport::parse((string) $request->input('data', '')) as $entry) {
            $session = WifiSsoSession::where('router', $router)
                ->where('hotspot_user', $entry['user'])
                ->where('mac', $entry['mac'])
                ->whereIn('status', [WifiSsoSession::STATUS_DELIVERED, WifiSsoSession::STATUS_ACTIVE])
                ->latest('id')
                ->first();

            if ($session === null) {
                continue;
            }

            $session->forceFill([
                'status' => WifiSsoSession::STATUS_ACTIVE,
                'bytes_in' => $entry['bytes_in'],
                'bytes_out' => $entry['bytes_out'],
                'uptime_seconds' => $entry['uptime'],
                'last_seen_at' => now(),
            ])->save();
            $updated++;
        }

        return response("ok {$updated}", 200)->header('Content-Type', 'text/plain');
    }

    protected function authorized(Request $request): bool
    {
        $router = (string) $request->input('router', '');
        $expected = (string) Vault::get('wifi-sso', 'router_token');

        $ok = $expected !== ''
            && array_key_exists($router, (array) config('nawasara-wifi.sso.routers', []))
            && hash_equals($expected, (string) $request->input('token', ''));

        if (! $ok) {
            Log::warning('wifi.sso.router auth failed', ['router' => $router, 'ip' => $request->ip()]);
        }

        return $ok;
    }
}
