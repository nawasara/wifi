<?php

namespace Nawasara\Wifi\Services\Sso;

use InvalidArgumentException;

/**
 * Skrip RouterOS yang dijalankan router lewat `[:parse]`.
 *
 * ## Kenapa validasinya ketat
 *
 * Router MENJALANKAN apa pun yang dikembalikan endpoint ini. Setiap nilai
 * yang masuk ke skrip harus lolos pola yang tidak menyisakan ruang untuk
 * tanda kutip, `$`, `[`, `;`, atau baris baru. Nilai yang tidak lolos membuat
 * seluruh skrip ditolak, bukan dibersihkan: membersihkan berarti menebak.
 *
 * Ini cara sementara untuk spike. Pada RADIUS, router tidak lagi menjalankan
 * kode dari server.
 */
class RouterScript
{
    public const USER_PATTERN = '/^W-[0-9A-F]{12}$/';

    public const PASSWORD_PATTERN = '/^[A-Za-z0-9]{16,64}$/';

    public const MAC_PATTERN = '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/';

    public const PROFILE = 'sso-citizen';

    /** Nama user Hotspot per perangkat, mis. W-1488AB34CD56. */
    public static function userFor(string $mac): string
    {
        return 'W-'.str_replace(':', '', self::normalizeMac($mac));
    }

    /** Huruf besar dan titik dua; null bila bukan MAC. */
    public static function normalizeMac(string $mac): ?string
    {
        $mac = strtoupper(str_replace('-', ':', trim($mac)));

        return preg_match(self::MAC_PATTERN, $mac) === 1 ? $mac : null;
    }

    /**
     * Skrip untuk satu login: ganti sesi trial perangkat itu dengan sesi
     * atas nama warga.
     */
    public static function grant(string $user, string $password, string $mac, string $ip): string
    {
        self::assert($user, self::USER_PATTERN, 'user');
        self::assert($password, self::PASSWORD_PATTERN, 'password');
        self::assert($mac, self::MAC_PATTERN, 'mac');
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw new InvalidArgumentException('ip tidak valid');
        }

        $profile = self::PROFILE;

        return implode("\n", [
            ":do { /ip hotspot user remove [find name=\"{$user}\"] } on-error={}",
            ":do { /ip hotspot user add name=\"{$user}\" password=\"{$password}\" profile=\"{$profile}\" comment=\"nawasara-sso\" } on-error={}",
            ":do { /ip hotspot active remove [find mac-address=\"{$mac}\"] } on-error={}",
            // Alamat dicari ulang dari tabel host lewat MAC. Bila server hotspot
            // memakai address-pool, $(ip) di halaman login adalah alamat
            // terjemahan yang tidak dikenal `active login` ("unknown host IP").
            ":do { :local a \"{$ip}\"; :local h [/ip hotspot host find where mac-address=\"{$mac}\"]; :if ([:len \$h] > 0) do={ :set a [/ip hotspot host get [:pick \$h 0] address] }; /ip hotspot active login user=\"{$user}\" password=\"{$password}\" mac-address=\"{$mac}\" ip=\$a } on-error={}",
        ]);
    }

    private static function assert(string $value, string $pattern, string $name): void
    {
        if (preg_match($pattern, $value) !== 1) {
            throw new InvalidArgumentException("{$name} tidak valid");
        }
    }
}
