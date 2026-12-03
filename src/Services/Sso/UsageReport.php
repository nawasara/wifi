<?php

namespace Nawasara\Wifi\Services\Sso;

/**
 * Laporan pemakaian dari skrip router:
 *   "W-XXXX|bytesIn|bytesOut|uptime|MAC;W-YYYY|...;"
 *
 * Uptime datang dalam format RouterOS: "1d2h3m4s", "5m3s", atau "00:05:03".
 * Entri yang tidak lolos pola dilewati, bukan menggagalkan seluruh laporan.
 */
class UsageReport
{
    /**
     * @return list<array{user: string, bytes_in: int, bytes_out: int, uptime: int, mac: string}>
     */
    public static function parse(string $data): array
    {
        $out = [];

        foreach (explode(';', $data) as $entry) {
            $p = explode('|', trim($entry));
            if (count($p) !== 5) {
                continue;
            }

            [$user, $in, $outBytes, $uptime, $mac] = $p;
            $mac = RouterScript::normalizeMac($mac);
            $seconds = self::seconds($uptime);

            if (preg_match(RouterScript::USER_PATTERN, $user) !== 1 || $mac === null
                || ! ctype_digit($in) || ! ctype_digit($outBytes) || $seconds === null) {
                continue;
            }

            $out[] = [
                'user' => $user,
                'bytes_in' => (int) $in,
                'bytes_out' => (int) $outBytes,
                'uptime' => $seconds,
                'mac' => $mac,
            ];
        }

        return $out;
    }

    /** Durasi RouterOS ke detik; null bila tidak dikenali. */
    public static function seconds(string $value): ?int
    {
        $value = trim($value);

        if (preg_match('/^(\d+):(\d{2}):(\d{2})$/', $value, $m) === 1) {
            return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
        }

        if ($value === '' || preg_match('/^(?:(\d+)w)?(?:(\d+)d)?(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s)?$/', $value, $m) !== 1) {
            return null;
        }

        return ((int) ($m[1] ?? 0)) * 604800
            + ((int) ($m[2] ?? 0)) * 86400
            + ((int) ($m[3] ?? 0)) * 3600
            + ((int) ($m[4] ?? 0)) * 60
            + ((int) ($m[5] ?? 0));
    }
}
