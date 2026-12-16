<?php

namespace App\Controllers\Frontend;

use App\Models\SignatureModel;
use App\Models\SantriBaruModel;
use App\Models\GuruModel;
use App\Models\KelasModel;
use App\Models\TpqModel;
use App\Models\HelpFunctionModel;

class Signature extends \App\Controllers\BaseController
{
    protected $signatureModel;
    protected $santriModel;
    protected $guruModel;
    protected $kelasModel;
    protected $tpqModel;
    protected $helpfunctionModel;

    public function __construct()
    {
        $this->signatureModel = new SignatureModel();
        $this->santriModel = new SantriBaruModel();
        $this->guruModel = new GuruModel();
        $this->kelasModel = new KelasModel();
        $this->tpqModel = new TpqModel();
        $this->helpfunctionModel = new HelpFunctionModel();
    }

    public function validateSignature($token)
    {
        $signature = $this->signatureModel->validateSignature($token);

        if (!$signature) {
            return view('frontend/signature/invalid', [
                'message' => 'Tanda tangan tidak valid atau telah kadaluarsa'
            ]);
        }

        // Handle signature untuk Surat Rekomendasi (mendukung token lama 'Ketua FKPQ' & JSON metadata format surat)
        if ($signature['JenisDokumen'] === 'Surat Rekomendasi') {
            $suratMeta = null;
            $rawSigData = trim((string) ($signature['SignatureData'] ?? ''));
            if ($rawSigData !== '' && str_starts_with($rawSigData, '{')) {
                $decoded = json_decode($rawSigData, true);
                if (is_array($decoded)) {
                    $suratMeta = $decoded;
                }
            }

            // Ambil data guru
            $guru = null;
            if (!empty($signature['IdGuru'])) {
                $guru = $this->guruModel->find($signature['IdGuru']);
            }

            // Ambil data TPQ
            $tpq = null;
            if (!empty($signature['IdTpq'])) {
                $tpq = $this->tpqModel->find($signature['IdTpq']);
            }

            // Ambil data FKPQ
            $fkpqModel = new \App\Models\FkpqModel();
            $fkpqData = $fkpqModel->GetData();
            $fkpq = !empty($fkpqData) ? $fkpqData[0] : null;

            return view('frontend/signature/valid', [
                'signature' => $signature,
                'suratMeta' => $suratMeta,
                'santri' => null,
                'guru' => $guru,
                'kelas' => null,
                'tpq' => $tpq,
                'fkpq' => $fkpq,
                'pesertaMunaqosah' => null
            ]);
        }

        // Ambil data santri hanya jika IdSantri ada
        $santri = null;
        if (!empty($signature['IdSantri'])) {
            $santri = $this->santriModel->where('IdSantri', $signature['IdSantri'])->first();
        }

        // Handle signature untuk Munaqosah (Ketua FKPQ) atau Pra-Munaqosah (Kepala Lembaga)
        if (in_array($signature['JenisDokumen'], ['Munaqosah', 'Pra-Munaqosah'], true)) {
            $tpq = $this->tpqModel->find($signature['IdTpq']);

            // Ambil data FKPQ jika penandatangan adalah Ketua FKPQ
            $fkpq = null;
            if ($signature['SignatureData'] === 'Ketua FKPQ') {
                $fkpqModel = new \App\Models\FkpqModel();
                $fkpqData = $fkpqModel->GetData();
                $fkpq = !empty($fkpqData) ? $fkpqData[0] : null;
            }

            // Ambil data peserta Munaqosah / Pra-Munaqosah
            $munaqosahPesertaModel = new \App\Models\MunaqosahPesertaModel();
            $pesertaMunaqosah = $munaqosahPesertaModel
                ->where('IdSantri', $signature['IdSantri'])
                ->where('IdTahunAjaran', $signature['IdTahunAjaran'])
                ->first();

            return view('frontend/signature/valid', [
                'signature' => $signature,
                'santri' => $santri,
                'guru' => null,
                'kelas' => null,
                'tpq' => $tpq,
                'fkpq' => $fkpq,
                'pesertaMunaqosah' => $pesertaMunaqosah
            ]);
        }
        
        // Handle Signature untuk Sertifikat Lomba
        if (strpos($signature['JenisDokumen'], 'SertifikatLomba') !== false) {
             $tpq = $this->tpqModel->find($signature['IdTpq']);
             
             // Parse SignatureData
             $sigData = json_decode($signature['SignatureData'], true);
             
             // Fetch Perlombaan Details
             $lombaMasterModel = new \App\Models\Backend\Perlombaan\LombaMasterModel();
             $lombaCabangModel = new \App\Models\Backend\Perlombaan\LombaCabangModel();
             $lombaNilaiModel = new \App\Models\Backend\Perlombaan\LombaNilaiModel(); 
             
             $hasilId = $sigData['hasil_id'] ?? 0;
             $hasil = !empty($hasilId) ? $lombaNilaiModel->getPeringkatById($hasilId) : null;
             
             $lomba = null;
             $cabang = null;
             
             if ($hasil) {
                 $cabang = $lombaCabangModel->find($hasil['cabang_id']);
                 if ($cabang) {
                     $lomba = $lombaMasterModel->find($cabang['lomba_id']);
                 }
             }

             return view('frontend/signature/valid', [
                'signature' => $signature,
                'santri' => $santri, // Already fetched above
                'guru' => null,
                'kelas' => null,
                'tpq' => $tpq,
                'perlombaan' => [
                    'hasil' => $hasil,
                    'lomba' => $lomba,
                    'cabang' => $cabang,
                    'signer_name' => $sigData['signer_name'] ?? '',
                    'signer_jabatan' => $sigData['signer_jabatan'] ?? ''
                ]
            ]);
        }

        // Handle signature untuk Rapor (logic lama)
        // Ambil data guru kelas
        $guruKelas = [];
        if (!empty($signature['IdGuru']) && !empty($signature['IdKelas'])) {
            $guruKelas = $this->helpfunctionModel->getDataGuruKelas($signature['IdGuru'], $signature['IdTpq'], $signature['IdKelas']);
        }

        // Ambil data kepala TPQ
        $kepalaTpq = [];
        if (!empty($signature['IdGuru'])) {
            $kepalaTpq = $this->helpfunctionModel->getDataKepalaTpqStrukturLembaga($signature['IdGuru'], $signature['IdTpq']);
        }

        // Prioritaskan jabatan sesuai peran penandatangan pada SignatureData ('Kepsek' vs 'Walas')
        if (($signature['SignatureData'] ?? '') === 'Kepsek') {
            $guru = array_merge($kepalaTpq, $guruKelas);
        } else {
            $guru = array_merge($guruKelas, $kepalaTpq);
        }

        // Ambil data guru pertama yang ditemukan sesuai prioritas SignatureData
        $guruData = !empty($guru) ? $guru[0] : null;

        $kelas = null;
        if (!empty($signature['IdKelas'])) {
            $kelas = $this->kelasModel->find($signature['IdKelas']);
            if ($kelas) {
                $namaKelas = $this->helpfunctionModel->getNamaKelas($signature['IdKelas']);
                $kelas['NamaKelas'] = $namaKelas;
            }
        }
        $tpq = $this->tpqModel->find($signature['IdTpq']);

        return view('frontend/signature/valid', [
            'signature' => $signature,
            'santri' => $santri,
            'guru' => $guruData,
            'kelas' => $kelas,
            'tpq' => $tpq
        ]);
    }

    public function getSignaturesBySantri($idSantri)
    {
        $signatures = $this->signatureModel->getSignaturesBySantri($idSantri);
        return $this->response->setJSON($signatures);
    }

    public function getSignaturesByGuru($idGuru)
    {
        $signatures = $this->signatureModel->getSignaturesByGuru($idGuru);
        return $this->response->setJSON($signatures);
    }

    public function getSignaturesByTpq($idTpq)
    {
        $signatures = $this->signatureModel->getSignaturesByTpq($idTpq);
        return $this->response->setJSON($signatures);
    }
}
