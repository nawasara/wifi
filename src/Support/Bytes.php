<?php

namespace Nawasara\Wifi\Support;

/**
 * Ukuran data untuk dibaca staf: "1,4 GB", bukan 1503238553.
 *
 * Basis 1024 dengan satuan KB/MB/GB, seperti yang ditampilkan Winbox
 * MikroTik, supaya angka di panel cocok dengan yang dilihat teknisi di router.
 */
final class Bytes
{
    public static function human(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $value = $bytes / 1024;
        $i = 0;

        // Batas satuan diperiksa SESUDAH pembulatan: 1023,95 KB dibulatkan
        // jadi 1024 dan harus tampil "1,0 MB", bukan "1.024 KB".
        while (self::rounded($value) >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        $value = self::rounded($value);

        return number_format($value, $value < 10 ? 1 : 0, ',', '.').' '.$units[$i];
    }

    /** Satu desimal di bawah 10, bilangan bulat di atasnya. */
    private static function rounded(float $value): float
    {
        return round($value, $value < 9.95 ? 1 : 0);
    }
}
