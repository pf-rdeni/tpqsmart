<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;

class PendaftaranStatistik
{
    public static function tahunAjaran(DateTimeImmutable $waktu): string
    {
        $tahun = (int) $waktu->format('Y') - ((int) $waktu->format('n') < 7 ? 1 : 0);
        return sprintf('%04d%04d', $tahun, $tahun + 1);
    }

    public static function simpan(BaseConnection $db, string $idSantri, string $idTpq, DateTimeImmutable $waktu): void
    {
        if ($idSantri === '' || $idTpq === '' || ! $db->table('tbl_tpq')->where('IdTpq', $idTpq)->countAllResults()) {
            throw new RuntimeException('Identitas santri atau TPQ tidak valid.');
        }
        if (! $db->table('tbl_santri_pendaftaran_awal')->insert([
            'IdSantri' => $idSantri,
            'IdTpq' => $idTpq,
            'IdTahunAjaran' => self::tahunAjaran($waktu),
            'WaktuDaftar' => $waktu->format('Y-m-d H:i:s'),
            'Sumber' => 'langsung',
        ])) {
            throw new RuntimeException('Pencatatan pendaftaran gagal.');
        }
    }
}