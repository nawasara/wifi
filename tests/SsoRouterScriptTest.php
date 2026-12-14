<?php

namespace Nawasara\Wifi\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Nawasara\Wifi\Services\Sso\OidcClient;
use Nawasara\Wifi\Services\Sso\RouterScript;
use Nawasara\Wifi\Services\Sso\UsageReport;
use PHPUnit\Framework\TestCase;

/**
 * Router MENJALANKAN skrip dari server, jadi yang paling penting diuji adalah
 * bahwa nilai berbahaya ditolak, bukan dibersihkan.
 */
class SsoRouterScriptTest extends TestCase
{
    private const MAC = '14:85:7F:21:A3:22';

    public function test_user_hotspot_turunan_mac(): void
    {
        $this->assertSame('W-14857F21A322', RouterScript::userFor('14-85-7f-21-a3-22'));
        $this->assertNull(RouterScript::normalizeMac('14:85:7F:21:A3'));
    }

    public function test_skrip_login_memuat_empat_langkah(): void
    {
        $s = RouterScript::grant('W-14857F21A322', str_repeat('a', 24), self::MAC, '192.168.55.20');

        $this->assertStringContainsString('/ip hotspot active login user="W-14857F21A322"', $s);
        $this->assertSame(4, substr_count($s, ':do {'));
    }

    public function test_alamat_login_dicari_dari_host_lewat_mac(): void
    {
        // Server hotspot ber-address-pool: IP dari halaman login adalah alamat
        // terjemahan, dan `active login` dengan alamat itu gagal "unknown host IP".
        $s = RouterScript::grant('W-14857F21A322', str_repeat('a', 24), self::MAC, '192.168.55.20');

        $this->assertStringContainsString('/ip hotspot host find where mac-address="'.self::MAC.'"', $s);
        $this->assertStringContainsString(':local a "192.168.55.20"', $s);
        $this->assertStringContainsString('mac-address="'.self::MAC.'" ip=$a', $s);
    }

    #[DataProvider('injeksi')]
    public function test_nilai_berbahaya_ditolak(string $user, string $pass, string $mac, string $ip): void
    {
        $this->expectException(InvalidArgumentException::class);
        RouterScript::grant($user, $pass, $mac, $ip);
    }

    public static function injeksi(): array
    {
        $ok = str_repeat('a', 24);

        return [
            'kutip di user' => ['W-14857F21A3"2', $ok, self::MAC, '192.168.55.20'],
            'perintah di password' => ['W-14857F21A322', 'abc"; /system reset-configuration; "', self::MAC, '192.168.55.20'],
            'variabel di password' => ['W-14857F21A322', '$abcdefghijklmnop', self::MAC, '192.168.55.20'],
            'baris baru di mac' => ['W-14857F21A322', $ok, self::MAC."\n/system reboot", '192.168.55.20'],
            'ip bukan ip' => ['W-14857F21A322', $ok, self::MAC, '1.2.3.4"]'],
        ];
    }

    public function test_laporan_pemakaian_dibaca_dan_entri_rusak_dilewati(): void
    {
        $rows = UsageReport::parse('W-14857F21A322|1200|34000|1h2m3s|'.self::MAC.';rusak|x;W-AAAAAAAAAAAA|5|6|00:05:03|AA:AA:AA:AA:AA:AA;');

        $this->assertCount(2, $rows);
        $this->assertSame(3723, $rows[0]['uptime']);
        $this->assertSame(34000, $rows[0]['bytes_out']);
        $this->assertSame(303, $rows[1]['uptime']);
    }

    public function test_durasi_routeros(): void
    {
        $this->assertSame(694800, UsageReport::seconds('1w1d1h'));
        $this->assertSame(45, UsageReport::seconds('45s'));
        $this->assertNull(UsageReport::seconds('kemarin'));
    }

    public function test_pkce_s256_sesuai_rfc7636(): void
    {
        // Contoh resmi RFC 7636 lampiran B.
        $this->assertSame(
            'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
            OidcClient::challenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'),
        );
    }
}
