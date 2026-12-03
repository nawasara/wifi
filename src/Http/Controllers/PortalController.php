<?php

namespace Nawasara\Wifi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Nawasara\Wifi\Models\WifiSsoSession;
use Nawasara\Wifi\Services\Sso\OidcClient;
use Nawasara\Wifi\Services\Sso\RouterScript;

/**
 * Portal login WiFi warga.
 *
 * Halaman login Hotspot lebih dulu me-login-kan perangkat sebagai trial,
 * lalu mengarahkan ke start() dengan router, MAC, dan IP. Karena internet
 * sudah terbuka, login Google terjadi tanpa walled garden. Walled garden
 * RouterOS 6 berbasis IP, dan IP Google serta Cloudflare dipakai bersama
 * oleh jutaan layanan lain, jadi membukanya sama dengan membuka internet.
 */
class PortalController extends Controller
{
    private const SESSION_KEY = 'nawasara_wifi_sso';

    private const FLOW_TTL_SECONDS = 600;

    public function __construct(private readonly OidcClient $oidc) {}

    public function start(Request $request): RedirectResponse|View
    {
        $router = (string) $request->query('router', '');
        $mac = RouterScript::normalizeMac((string) $request->query('mac', ''));
        $ip = (string) $request->query('ip', '');

        if (! array_key_exists($router, (array) config('nawasara-wifi.sso.routers', []))
            || $mac === null
            || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return $this->result('error', 'Tautan login WiFi tidak lengkap. Sambungkan ulang ke WiFi lalu coba lagi.');
        }

        $state = Str::random(40);
        $verifier = Str::random(64);

        $request->session()->put(self::SESSION_KEY, [
            'router' => $router, 'mac' => $mac, 'ip' => $ip,
            'state' => $state, 'verifier' => $verifier, 'at' => now()->timestamp,
        ]);

        return redirect()->away($this->oidc->authorizeUrl($this->callbackUrl(), $state, $verifier));
    }

    public function callback(Request $request): View
    {
        $flow = $request->session()->pull(self::SESSION_KEY);

        if (! is_array($flow)
            || ! hash_equals((string) $flow['state'], (string) $request->query('state', ''))
            || now()->timestamp - (int) $flow['at'] > self::FLOW_TTL_SECONDS) {
            return $this->result('error', 'Sesi login sudah kedaluwarsa. Sambungkan ulang ke WiFi lalu coba lagi.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->result('error', 'Login Google dibatalkan atau gagal. Silakan coba lagi.');
        }

        $claims = $this->oidc->claims((string) $request->query('code'), $this->callbackUrl(), (string) $flow['verifier']);
        if ($claims === null) {
            return $this->result('error', 'Tidak dapat memverifikasi akun Anda. Silakan coba lagi.');
        }

        $session = WifiSsoSession::create([
            'router' => $flow['router'],
            'mac' => $flow['mac'],
            'ip' => $flow['ip'],
            'keycloak_sub' => (string) $claims['sub'],
            'email' => isset($claims['email']) ? (string) $claims['email'] : null,
            'name' => isset($claims['name']) ? (string) $claims['name'] : null,
            'citizen_profile_id' => $this->provisionCitizen($claims),
            'hotspot_user' => RouterScript::userFor($flow['mac']),
            'hotspot_password' => Str::random(24),
            'status' => WifiSsoSession::STATUS_PENDING,
            'status_token' => Str::random(48),
        ]);

        Log::info('wifi.sso.login completed', ['router' => $session->router, 'session_id' => $session->id]);

        return $this->result('pending', 'Login berhasil. Internet Anda sedang diaktifkan...', $session->status_token);
    }

    /** Dipanggil halaman hasil tiap 2 detik sampai router mengambil login. */
    public function status(string $token): JsonResponse
    {
        $status = WifiSsoSession::where('status_token', $token)->value('status');

        return response()->json(['status' => $status ?? 'unknown']);
    }

    /**
     * Profil warga dibuat/diperbarui saat login (JIT), sama seperti login
     * aplikasi. Paket citizen opsional; tanpanya cukup baris sesi ini.
     */
    protected function provisionCitizen(array $claims): ?int
    {
        if (! class_exists(\Nawasara\Citizen\Services\CitizenProvisioner::class)) {
            return null;
        }

        try {
            return app(\Nawasara\Citizen\Services\CitizenProvisioner::class)->fromClaims($claims)?->getKey();
        } catch (\Throwable $e) {
            // Gagal mencatat profil tidak boleh menahan internet warga.
            Log::warning('wifi.sso.citizen_provision failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    protected function callbackUrl(): string
    {
        return route('nawasara-wifi.portal.callback');
    }

    protected function result(string $state, string $message, ?string $token = null): View
    {
        return view('nawasara-wifi::portal.result', compact('state', 'message', 'token'));
    }
}
