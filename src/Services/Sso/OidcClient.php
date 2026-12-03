<?php

namespace Nawasara\Wifi\Services\Sso;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Nawasara\Vault\Facades\Vault;

/**
 * OIDC authorization-code + PKCE ke realm warga (ponorogo-citizen).
 *
 * Alamat Keycloak dan realm dibaca dari group Vault `keycloak-warga` (sama
 * dengan paket citizen); client id/secret portal dari group `wifi-sso`.
 *
 * Klaim diambil dari endpoint userinfo, bukan dari id_token: jawabannya
 * datang langsung dari Keycloak lewat TLS dengan access token yang baru
 * ditukar, jadi tidak perlu memverifikasi tanda tangan JWT di sini.
 */
class OidcClient
{
    public function authorizeUrl(string $redirectUri, string $state, string $verifier): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => self::challenge($verifier),
            'code_challenge_method' => 'S256',
            // Realm warga hanya menerima Google; lewati halaman pilihan.
            'kc_idp_hint' => 'google',
        ]);

        return $this->endpoint('auth').'?'.$query;
    }

    /**
     * Tukar code menjadi klaim warga.
     *
     * @return array<string, mixed>|null null bila penukaran atau userinfo gagal.
     */
    public function claims(string $code, string $redirectUri, string $verifier): ?array
    {
        $started = microtime(true);

        $token = Http::asForm()->timeout(10)->post($this->endpoint('token'), [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $this->clientId(),
            'client_secret' => (string) Vault::get('wifi-sso', 'client_secret'),
            'code_verifier' => $verifier,
        ]);

        $access = $token->json('access_token');
        if (! $token->successful() || ! is_string($access)) {
            Log::warning('wifi.sso.token_exchange failed', [
                'status' => $token->status(),
                'error' => $token->json('error'),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
            ]);

            return null;
        }

        $info = Http::withToken($access)->timeout(10)->get($this->endpoint('userinfo'));
        if (! $info->successful() || ! is_string($info->json('sub'))) {
            Log::warning('wifi.sso.userinfo failed', ['status' => $info->status()]);

            return null;
        }

        return $info->json();
    }

    /** PKCE S256: base64url(sha256(verifier)) tanpa padding. */
    public static function challenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    /** Uji untuk tombol Vault: discovery realm terjangkau dan client terisi. */
    public function testConnection(): array
    {
        try {
            if ($this->clientId() === '' || (string) Vault::get('wifi-sso', 'client_secret') === '') {
                return ['success' => false, 'message' => 'Client ID dan Client Secret wajib diisi.'];
            }

            $res = Http::timeout(8)->get($this->base().'/.well-known/openid-configuration');

            return $res->successful()
                ? ['success' => true, 'message' => 'Realm warga terjangkau: '.$res->json('issuer')]
                : ['success' => false, 'message' => 'Discovery realm gagal: HTTP '.$res->status()];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'Gagal: '.$e->getMessage()];
        }
    }

    protected function clientId(): string
    {
        return (string) Vault::get('wifi-sso', 'client_id');
    }

    protected function base(): string
    {
        $url = rtrim((string) Vault::get('keycloak-warga', 'base_url'), '/');
        $realm = trim((string) Vault::get('keycloak-warga', 'realm'), '/');

        return "{$url}/realms/{$realm}";
    }

    protected function endpoint(string $name): string
    {
        return $this->base().'/protocol/openid-connect/'.$name;
    }
}
