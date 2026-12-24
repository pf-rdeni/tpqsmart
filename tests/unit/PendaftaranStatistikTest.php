<?php

use App\Libraries\PendaftaranStatistik;
use CodeIgniter\Test\CIUnitTestCase;

final class PendaftaranStatistikTest extends CIUnitTestCase
{
    public function testTahunAjaranMenggunakanBatasJuli(): void
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $this->assertSame('20252026', PendaftaranStatistik::tahunAjaran(new DateTimeImmutable('2026-06-30 23:59:59', $zone)));
        $this->assertSame('20262027', PendaftaranStatistik::tahunAjaran(new DateTimeImmutable('2026-07-01 00:00:00', $zone)));
        $this->assertSame('20262027', PendaftaranStatistik::tahunAjaran(new DateTimeImmutable('2027-01-01 00:00:00', $zone)));
    }
}