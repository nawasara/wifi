<?php

declare(strict_types=1);

namespace Nawasara\Wifi\Tests;

use Nawasara\Wifi\Support\Bytes;
use PHPUnit\Framework\TestCase;

/** Pemakaian data di halaman Sesi Login harus cocok dengan angka Winbox (basis 1024). */
class BytesTest extends TestCase
{
    public function test_formats_like_winbox(): void
    {
        $this->assertSame('0 B', Bytes::human(0));
        $this->assertSame('1023 B', Bytes::human(1023));
        $this->assertSame('1,0 KB', Bytes::human(1024));
        $this->assertSame('1,5 MB', Bytes::human(1572864));
        $this->assertSame('120 MB', Bytes::human(120 * 1024 * 1024));
        $this->assertSame('1,4 GB', Bytes::human(1503238553));
    }

    /** Nilai tepat di bawah batas satuan dibulatkan ke satuan berikutnya. */
    public function test_rounding_crosses_unit_boundaries(): void
    {
        $this->assertSame('1,0 MB', Bytes::human(1048526));          // 1023,95 KB
        $this->assertSame('10 KB', Bytes::human((int) (9.96 * 1024))); // bukan "10,0 KB"
        $this->assertSame('9,9 KB', Bytes::human((int) (9.9 * 1024)));
    }
}
