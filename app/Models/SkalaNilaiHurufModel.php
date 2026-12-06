<?php

namespace App\Models;

use CodeIgniter\Model;

class SkalaNilaiHurufModel extends Model
{
    protected $table = 'tbl_skala_nilai_huruf';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'IdTpq',
        'IdKelas',
        'IdTahunAjaran',
        'Huruf',
        'Predikat',
        'NilaiMin',
        'MinOp',
        'NilaiMax',
        'MaxOp',
        'NilaiInput',
        'Urutan',
        'Status',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
