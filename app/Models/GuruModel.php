<?php

namespace App\Models;

use CodeIgniter\Model;

class GuruModel extends Model
{
    public const PROFESI_OPTIONS = [
        'Guru',
        'Guru Mengaji',
        'Wiraswasta',
        'Karyawan Swasta',
        'Pedagang',
        'Petani / Nelayan',
        'Ibu Rumah Tangga',
        'PNS / P3K',
        'Honorer',
        'Pelajar / Mahasiswa',
        'Lainnya',
    ];

    public const JABATAN_OPTIONS = [
        'Kepala Yayasan',
        'Kepala TPQ',
        'Kepala MDTA',
        'Ketua',
        'Sekretaris',
        'Bendahara',
        'Wali Kelas',
        'Guru Kelas',
        'Guru',
        'Staff / Tata Usaha',
        'Lainnya',
    ];

    protected $table      = 'tbl_guru';
    //tambhkan setting lainya
    protected $primaryKey = 'IdGuru';
    protected $useAutoIncrement = false;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'IdGuru',
        'Nama',
        'JenisKelamin',
        'TempatLahir',
        'TanggalLahir',
        'TanggalMulaiTugas',
        'TempatTugas',
        'PendidikanTerakhir',
        'JurusanPendidikanTerakhir',
        'NamaIbuKandung',
        'NamaAyahKandung',
        'Alamat',
        'Rt',
        'Rw',
        'KelurahanDesa',
        'Kecamatan',
        'Kabupaten',
        'KabupatenKota',
        'Provinsi',
        'NoHp',
        'Npwp',
        'Agama',
        'NoSk',
        'Profesi',
        'Jabatan',
        'AlamatTugas',
        'Status',
        'Metadata',
        'IdTpq',
        'NoRekBpr',
        'NoRekRiauKepri',
        'JenisPenerimaInsentif',
        'LinkPhoto'
    ];
    public function GetData()
    {
        return $this->findAll();
    }

    /**
     * Decode kolom Metadata JSON pada tbl_guru dengan aman.
     */
    public static function parseMetadata(?string $raw): array
    {
        if (empty($raw)) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Perbarui satu namespace/section pada kolom Metadata tanpa menimpa section lain.
     */
    public function updateMetadataSection(string $idGuru, string $section, array $payload): bool
    {
        $row = $this->select('IdGuru, Metadata')->find($idGuru);
        if (!$row) {
            return false;
        }
        $meta = self::parseMetadata($row['Metadata'] ?? null);
        $meta[$section] = $payload;
        return (bool) $this->update($idGuru, [
            'Metadata' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        ]);
    }
}