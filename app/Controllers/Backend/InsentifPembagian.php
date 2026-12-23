<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\InsentifPembagianModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InsentifPembagian extends BaseController
{
    protected InsentifPembagianModel $model;

    public function __construct()
    {
        $this->model = new InsentifPembagianModel();
    }

    private function ensureAdmin()
    {
        if (!function_exists('in_groups') || !in_groups('Admin')) {
            return false;
        }
        return true;
    }

    private function getActorUsername(): string
    {
        $u = function_exists('user') ? user() : null;
        return $u ? (string) ($u->username ?? 'admin') : 'admin';
    }

    public function index()
    {
        if (!$this->ensureAdmin()) {
            return redirect()->to(base_url('/'))->with('error', 'Halaman Pembagian & Kuota Insentif hanya untuk Admin.');
        }

        helper(['text_format', 'nilai']);
        $db = \Config\Database::connect();

        $allLists = $db->table('tbl_insentif_list')
            ->orderBy('TahunAnggaran', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $tahun = (int) ($this->request->getGet('tahun') ?: date('Y'));
        $tahunPembanding = (int) ($this->request->getGet('pembanding') ?: ($tahun - 1));

        // Tentukan sumber list terpilih (default: semua list Kabupaten pada tahun aktif)
        $reqLists = trim((string) ($this->request->getGet('lists') ?? ''));
        $selectedListIds = [];
        if ($reqLists !== '') {
            $selectedListIds = array_values(array_filter(array_map('intval', explode(',', $reqLists))));
        } else {
            foreach ($allLists as $l) {
                if ((int) ($l['TahunAnggaran'] ?? 0) === $tahun && strcasecmp((string) ($l['Level'] ?? ''), 'Kabupaten') === 0) {
                    $selectedListIds[] = (int) $l['id'];
                }
            }
            if (empty($selectedListIds)) {
                foreach ($allLists as $l) {
                    if (strcasecmp((string) ($l['Level'] ?? ''), 'Kabupaten') === 0) {
                        $selectedListIds[] = (int) $l['id'];
                    }
                }
            }
        }

        $matrixData = $this->buildMatrixData($tahun, $tahunPembanding, $selectedListIds, $allLists);

        $periodes = $this->model->orderBy('Tahun', 'DESC')->orderBy('id', 'DESC')->findAll();
        $reqPeriode = $this->request->getGet('periode');
        // periode=0 berarti mode "Buat Periode Baru" (tidak memuat periode tersimpan)
        $activePeriodeId = ($reqPeriode !== null && $reqPeriode !== '')
            ? (int) $reqPeriode
            : (int) ($periodes[0]['id'] ?? 0);
        $activePeriode = null;
        $settlementRows = [];

        foreach ($periodes as $p) {
            if ((int) $p['id'] === $activePeriodeId) {
                $activePeriode = $p;
                break;
            }
        }
        if ($activePeriode) {
            $settlementRows = $this->model->getSettlementByPembagian((int) $activePeriode['id']);
        }

        return view('backend/insentif/pembagian', [
            'page_title'       => 'Pembagian & Kuota Insentif Guru TPQ',
            'tahun'            => $tahun,
            'tahunPembanding'  => $tahunPembanding,
            'allLists'         => $allLists,
            'selectedListIds'  => $selectedListIds,
            'matrixRows'       => $matrixData['rows'],
            'grandTotal'       => $matrixData['grandTotal'],
            'selectedListsMap' => $matrixData['selectedListsMap'],
            'periodes'         => $periodes,
            'activePeriode'    => $activePeriode,
            'settlementRows'   => $settlementRows,
        ]);
    }

    private function buildMatrixData(int $tahun, int $tahunPembanding, array $selectedListIds, array $allLists): array
    {
        $db = \Config\Database::connect();

        $selectedListsMap = [];
        foreach ($allLists as $l) {
            $lid = (int) $l['id'];
            if (in_array($lid, $selectedListIds, true)) {
                $selectedListsMap[$lid] = $l;
            }
        }

        $tpqRows = $db->table('tbl_tpq')->orderBy('NamaTpq', 'ASC')->get()->getResultArray();
        $guruRows = $db->table('tbl_guru')
            ->select('IdGuru, IdTpq, Nama, NoRekBpr, Status')
            ->where('Status', 1)
            ->orderBy('Nama', 'ASC')
            ->get()
            ->getResultArray();

        $pesertaByGuru = [];
        if (!empty($selectedListIds)) {
            $pRows = $db->table('tbl_insentif_peserta')
                ->whereIn('IdList', $selectedListIds)
                ->get()
                ->getResultArray();
            foreach ($pRows as $pr) {
                $gid = (string) $pr['IdGuru'];
                $lid = (int) $pr['IdList'];
                $pesertaByGuru[$gid][$lid] = true;
            }
        }

        $guruByTpq = [];
        foreach ($guruRows as $g) {
            $guruByTpq[(string) ($g['IdTpq'] ?? '')][] = $g;
        }

        $kuotaAktifMap      = $this->model->getKuotaByTahun($tahun);
        $kuotaPembandingMap = $this->model->getKuotaByTahun($tahunPembanding);

        $rows = [];
        $grandTotal = [
            'totalGuru'       => 0,
            'penerimaKab'     => 0,
            'belumPenerima'   => 0,
            'kuotaPembanding' => 0,
            'kuotaAktif'      => 0,
            'perList'         => [],
        ];
        foreach ($selectedListIds as $lid) {
            $grandTotal['perList'][$lid] = 0;
        }

        foreach ($tpqRows as $t) {
            $idTpq   = (string) $t['IdTpq'];
            $namaTpq = toTitleCase((string) ($t['NamaTpq'] ?? 'TPQ ' . $idTpq));
            $gList   = $guruByTpq[$idTpq] ?? [];

            $totalGuru       = count($gList);
            $penerimaKab     = 0;
            $perListCount    = array_fill_keys($selectedListIds, 0);
            $penerimaDetails = [];
            $nonPenerimaDet  = [];

            foreach ($gList as $g) {
                $gid   = (string) $g['IdGuru'];
                $gNama = formatNamaGuru((string) ($g['Nama'] ?? ''));
                $listsForGuru = $pesertaByGuru[$gid] ?? [];

                if (!empty($listsForGuru)) {
                    $penerimaKab++;
                    $labels = [];
                    foreach (array_keys($listsForGuru) as $lid) {
                        if (isset($perListCount[$lid])) {
                            $perListCount[$lid]++;
                        }
                        if (isset($selectedListsMap[$lid])) {
                            $labels[] = $selectedListsMap[$lid]['NamaList'];
                        }
                    }
                    $penerimaDetails[] = [
                        'IdGuru'     => $gid,
                        'Nama'       => $gNama,
                        'NoRekBpr'   => (string) ($g['NoRekBpr'] ?? ''),
                        'listLabels' => $labels,
                    ];
                } else {
                    $nonPenerimaDet[] = [
                        'IdGuru'   => $gid,
                        'Nama'     => $gNama,
                        'NoRekBpr' => (string) ($g['NoRekBpr'] ?? ''),
                    ];
                }
            }

            $belumPenerima = max(0, $totalGuru - $penerimaKab);
            $kAktifRow     = $kuotaAktifMap[$idTpq] ?? null;
            $kPembRow      = $kuotaPembandingMap[$idTpq] ?? null;

            $kuotaAktif      = $kAktifRow ? (int) $kAktifRow['Kuota'] : $penerimaKab;
            $kuotaPembanding = $kPembRow ? (int) $kPembRow['Kuota'] : 0;
            $isHighlight     = $kAktifRow ? (int) $kAktifRow['IsHighlight'] : 0;
            $catatan         = $kAktifRow ? (string) ($kAktifRow['Catatan'] ?? '') : '';

            $grandTotal['totalGuru']       += $totalGuru;
            $grandTotal['penerimaKab']     += $penerimaKab;
            $grandTotal['belumPenerima']   += $belumPenerima;
            $grandTotal['kuotaPembanding'] += $kuotaPembanding;
            $grandTotal['kuotaAktif']      += $kuotaAktif;
            foreach ($perListCount as $lid => $cnt) {
                $grandTotal['perList'][$lid] = ($grandTotal['perList'][$lid] ?? 0) + $cnt;
            }

            $rows[] = [
                'IdTpq'             => $idTpq,
                'NamaTpq'           => $namaTpq,
                'KelurahanDesa'     => toTitleCase((string) ($t['KelurahanDesa'] ?? '')),
                'totalGuru'         => $totalGuru,
                'penerimaKab'       => $penerimaKab,
                'belumPenerima'     => $belumPenerima,
                'perListCount'      => $perListCount,
                'kuotaPembanding'   => $kuotaPembanding,
                'kuotaAktif'        => $kuotaAktif,
                'isHighlight'       => $isHighlight,
                'catatan'           => $catatan,
                'penerimaDetails'   => $penerimaDetails,
                'nonPenerimaDetails'=> $nonPenerimaDet,
            ];
        }

        return [
            'rows'             => $rows,
            'grandTotal'       => $grandTotal,
            'selectedListsMap' => $selectedListsMap,
        ];
    }

    public function saveKuota()
    {
        if (!$this->ensureAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        $tahun       = (int) ($this->request->getPost('tahun') ?? date('Y'));
        $idTpq       = trim((string) ($this->request->getPost('id_tpq') ?? ''));
        $kuota       = (int) ($this->request->getPost('kuota') ?? 0);
        $isHighlight = (int) ($this->request->getPost('is_highlight') ?? 0);
        $catatan     = trim((string) ($this->request->getPost('catatan') ?? ''));

        if ($idTpq === '' || $tahun < 2020) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data TPQ atau Tahun tidak valid.']);
        }

        $ok = $this->model->upsertKuota($tahun, $idTpq, $kuota, $isHighlight, $catatan, $this->getActorUsername());
        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Kuota TPQ tersimpan.' : 'Gagal menyimpan kuota.',
        ]);
    }

    public function copyKuotaTahun()
    {
        if (!$this->ensureAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        $fromTahun = (int) ($this->request->getPost('from_tahun') ?? 0);
        $toTahun   = (int) ($this->request->getPost('to_tahun') ?? 0);
        if ($fromTahun < 2020 || $toTahun < 2020 || $fromTahun === $toTahun) {
            return $this->response->setJSON(['success' => false, 'message' => 'Tahun asal dan tujuan harus valid dan berbeda.']);
        }

        $copied = $this->model->copyKuotaTahun($fromTahun, $toTahun, $this->getActorUsername());
        return $this->response->setJSON([
            'success' => true,
            'message' => "Berhasil menyalin kuota {$copied} TPQ dari tahun {$fromTahun} ke {$toTahun}.",
        ]);
    }

    public function savePeriode()
    {
        if (!$this->ensureAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        helper(['text_format', 'nilai']);

        $id                 = (int) ($this->request->getPost('id') ?? 0);
        $tahun              = (int) ($this->request->getPost('tahun') ?? date('Y'));
        $namaPeriode        = trim((string) ($this->request->getPost('nama_periode') ?? ''));
        $jumlahBulan        = max(1, min(12, (int) ($this->request->getPost('jumlah_bulan') ?? 2)));
        $tambahanPembagi    = max(0, (int) ($this->request->getPost('tambahan_pembagi_kas') ?? 0));
        $pembulatanStep     = max(0, (int) ($this->request->getPost('pembulatan_step') ?? 10000));
        $manualInsentifC3   = (int) ($this->request->getPost('insentif_akhir_c3') ?? 0);
        $templatePesanWa    = trim((string) ($this->request->getPost('template_pesan_wa') ?? ''));
        $statusPeriode      = (string) ($this->request->getPost('status_periode') ?? 'Draft');
        if (!in_array($statusPeriode, ['Draft', 'Final', 'Selesai'], true)) {
            $statusPeriode = 'Draft';
        }

        $sumberRaw = json_decode((string) ($this->request->getPost('sumber_json') ?? '[]'), true);
        if ($namaPeriode === '' || !is_array($sumberRaw) || empty($sumberRaw)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Nama periode dan minimal 1 sumber dana wajib diisi.']);
        }

        $db       = \Config\Database::connect();
        $allLists = $db->table('tbl_insentif_list')->get()->getResultArray();
        $listIds  = [];
        foreach ($sumberRaw as $s) {
            if (!empty($s['list_id'])) {
                $listIds[] = (int) $s['list_id'];
            }
        }
        $matrix = $this->buildMatrixData($tahun, $tahun - 1, $listIds, $allLists);

        // Hitung ulang di server agar 100% akurat
        $totalKuotaTpq = (int) $matrix['grandTotal']['kuotaAktif'];
        $totalPembagiB2 = max(1, $totalKuotaTpq + $tambahanPembagi);
        $totalDanaC1   = 0;

        foreach ($sumberRaw as &$s) {
            $a1 = max(0, (int) ($s['di_rekening'] ?? 0));
            $a2 = max(0, (int) ($s['di_tarik'] ?? 0));
            $b1 = max(0, (int) ($s['penerima_bpr'] ?? 0));
            $s['di_rekening']  = $a1;
            $s['di_tarik']     = $a2;
            $s['penunggu_rek'] = max(0, $a1 - $a2);
            $s['penerima_bpr'] = $b1;
            $totalDanaC1      += ($a2 * $b1);
        }
        unset($s);

        $nominalRataC2 = $totalDanaC1 / $totalPembagiB2;
        if ($pembulatanStep > 0) {
            $insentifAkhirC3 = (int) (floor($nominalRataC2 / $pembulatanStep) * $pembulatanStep);
        } else {
            $insentifAkhirC3 = max(0, $manualInsentifC3);
        }

        $kasPerGuru   = round($nominalRataC2 - $insentifAkhirC3, 2);
        $totalKasFkpq = $totalDanaC1 - ($totalKuotaTpq * $insentifAkhirC3);

        foreach ($sumberRaw as &$s) {
            $s['serah_terima'] = $s['di_tarik'] - $insentifAkhirC3;
        }
        unset($s);

        $payload = [
            'Tahun'              => $tahun,
            'NamaPeriode'        => $namaPeriode,
            'JumlahBulan'        => $jumlahBulan,
            'SumberJson'         => json_encode($sumberRaw, JSON_UNESCAPED_UNICODE),
            'TotalKuotaTpq'      => $totalKuotaTpq,
            'TambahanPembagiKas' => $tambahanPembagi,
            'TotalPembagiB2'     => $totalPembagiB2,
            'TotalDanaC1'        => $totalDanaC1,
            'NominalRataC2'      => round($nominalRataC2, 2),
            'PembulatanStep'     => $pembulatanStep,
            'InsentifAkhirC3'    => $insentifAkhirC3,
            'KasFkpqPerGuru'     => $kasPerGuru,
            'TotalKasFkpq'       => $totalKasFkpq,
            'TemplatePesanWa'    => $templatePesanWa,
            'StatusPeriode'      => $statusPeriode,
            'CreatedBy'          => $this->getActorUsername(),
        ];

        if ($id > 0 && $this->model->find($id)) {
            $this->model->update($id, $payload);
        } else {
            $id = (int) $this->model->insert($payload, true);
        }

        // Hitung & sinkronkan Rekap Neto Setor/Terima per TPQ
        $sumberByListId = [];
        foreach ($sumberRaw as $s) {
            $sumberByListId[(int) ($s['list_id'] ?? 0)] = $s;
        }

        $settlementRows = [];
        foreach ($matrix['rows'] as $mr) {
            if ($mr['totalGuru'] === 0 && $mr['kuotaAktif'] === 0 && $mr['penerimaKab'] === 0) {
                continue;
            }
            $setorPemegang = 0;
            $rincian = [];
            foreach ($mr['perListCount'] as $lid => $cnt) {
                $sObj = $sumberByListId[(int) $lid] ?? null;
                $potongan = $sObj ? (int) $sObj['serah_terima'] : 0;
                $setorPemegang += ($cnt * $potongan);
                if ($sObj) {
                    $rincian[] = [
                        'list_id' => (int) $lid,
                        'label'   => $sObj['label'] ?? '',
                        'count'   => $cnt,
                        'potongan'=> $potongan,
                    ];
                }
            }
            $nonPenerimaCount = max(0, $mr['kuotaAktif'] - $mr['penerimaKab']);
            $hakNonPenerima   = $nonPenerimaCount * $insentifAkhirC3;
            $neto             = $setorPemegang - $hakNonPenerima;

            $settlementRows[] = [
                'IdTpq'                 => $mr['IdTpq'],
                'KuotaTpq'              => $mr['kuotaAktif'],
                'JumlahPenerimaKab'     => $mr['penerimaKab'],
                'RincianSumber'         => $rincian,
                'TotalSetorPemegangRek' => $setorPemegang,
                'TotalHakNonPenerima'   => $hakNonPenerima,
                'NetoBendahara'         => $neto,
            ];
        }

        $this->model->syncSettlementRows($id, $settlementRows, $this->getActorUsername());

        return $this->response->setJSON([
            'success' => true,
            'id'      => $id,
            'message' => 'Periode pembagian dan rekap neto per TPQ berhasil disimpan.',
        ]);
    }

    public function toggleSettlement()
    {
        if (!$this->ensureAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }
        $settlementId = (int) ($this->request->getPost('settlement_id') ?? 0);
        $next = $this->model->toggleSettlementStatus($settlementId, $this->getActorUsername());
        if ($next === null) {
            return $this->response->setJSON(['success' => false, 'message' => 'Data TPQ tidak ditemukan.']);
        }
        return $this->response->setJSON([
            'success' => true,
            'status'  => $next,
            'message' => "Status serah terima diperbarui menjadi {$next}.",
        ]);
    }

    public function deletePeriode()
    {
        if (!$this->ensureAdmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }
        $id = (int) ($this->request->getPost('id') ?? 0);
        if ($id <= 0) {
            return $this->response->setJSON(['success' => false, 'message' => 'ID periode tidak valid.']);
        }
        $db = \Config\Database::connect();
        $db->table('tbl_insentif_pembagian_tpq')->where('IdPembagian', $id)->delete();
        $this->model->delete($id);
        return $this->response->setJSON(['success' => true, 'message' => 'Periode pembagian berhasil dihapus.']);
    }

    public function exportExcel()
    {
        if (!$this->ensureAdmin()) {
            return redirect()->to(base_url('/'));
        }
        helper(['text_format', 'nilai']);
        $db = \Config\Database::connect();
        $allLists = $db->table('tbl_insentif_list')->orderBy('TahunAnggaran', 'DESC')->get()->getResultArray();

        $tahun           = (int) ($this->request->getGet('tahun') ?: date('Y'));
        $tahunPembanding = (int) ($this->request->getGet('pembanding') ?: ($tahun - 1));
        $reqLists        = trim((string) ($this->request->getGet('lists') ?? ''));
        $selectedListIds = $reqLists !== '' ? array_values(array_filter(array_map('intval', explode(',', $reqLists)))) : [];
        if (empty($selectedListIds)) {
            foreach ($allLists as $l) {
                if ((int) ($l['TahunAnggaran'] ?? 0) === $tahun && strcasecmp((string) ($l['Level'] ?? ''), 'Kabupaten') === 0) {
                    $selectedListIds[] = (int) $l['id'];
                }
            }
        }

        $matrix = $this->buildMatrixData($tahun, $tahunPembanding, $selectedListIds, $allLists);
        $ss     = new Spreadsheet();
        $sheet  = $ss->getActiveSheet();
        $sheet->setTitle('Matriks Kuota ' . $tahun);

        $headers = [
            'No', 'Nama TPQ', 'Total Guru Aktif', 'Aktif Penerima Insentif Kab.',
            'Belum Penerima Kab.', 'Quota ' . $tahunPembanding, 'Quota ' . $tahun, 'Catatan Kebijakan',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '14532D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $rIdx = 2;
        $no   = 1;
        foreach ($matrix['rows'] as $row) {
            $sheet->fromArray([
                $no++,
                $row['NamaTpq'],
                $row['totalGuru'],
                $row['penerimaKab'],
                $row['belumPenerima'],
                $row['kuotaPembanding'],
                $row['kuotaAktif'],
                $row['catatan'],
            ], null, 'A' . $rIdx);
            if ($row['belumPenerima'] === 0) {
                $sheet->getStyle('E' . $rIdx)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FECACA');
            }
            if ($row['isHighlight']) {
                $sheet->getStyle('G' . $rIdx)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FDE047');
            }
            $rIdx++;
        }

        $gt = $matrix['grandTotal'];
        $sheet->fromArray([
            '', 'GRAND TOTAL', $gt['totalGuru'], $gt['penerimaKab'], $gt['belumPenerima'],
            $gt['kuotaPembanding'], $gt['kuotaAktif'], '',
        ], null, 'A' . $rIdx);
        $sheet->getStyle('A' . $rIdx . ':H' . $rIdx)->getFont()->setBold(true);
        $sheet->getStyle('A1:H' . $rIdx)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Rekap Neto Periode (jika ada ?periode=ID)
        $periodeId = (int) ($this->request->getGet('periode') ?? 0);
        if ($periodeId > 0 && ($periode = $this->model->find($periodeId))) {
            $sRows = $this->model->getSettlementByPembagian($periodeId);
            $sh2   = $ss->createSheet();
            $sh2->setTitle('Neto Bendahara');
            $sh2->fromArray([
                'No', 'Nama TPQ', 'Kuota', 'Penerima Kab.', 'Non-Penerima',
                'Setor Pemegang Rek', 'Hak Non-Penerima', 'Neto Bendahara', 'Keterangan', 'Status',
            ], null, 'A1');
            $sh2->getStyle('A1:J1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            ]);
            $r2 = 2;
            $n2 = 1;
            foreach ($sRows as $sr) {
                $neto = (int) $sr['NetoBendahara'];
                $ket  = $neto > 0 ? 'Setor ke Bendahara FKPQ' : ($neto < 0 ? 'Terima dari Bendahara FKPQ' : 'Imbang');
                $sh2->fromArray([
                    $n2++,
                    toTitleCase((string) ($sr['NamaTpq'] ?? $sr['IdTpq'])),
                    (int) $sr['KuotaTpq'],
                    (int) $sr['JumlahPenerimaKab'],
                    max(0, (int) $sr['KuotaTpq'] - (int) $sr['JumlahPenerimaKab']),
                    (int) $sr['TotalSetorPemegangRek'],
                    (int) $sr['TotalHakNonPenerima'],
                    abs($neto),
                    $ket,
                    $sr['StatusSerahTerima'],
                ], null, 'A' . $r2++);
            }
            foreach (range('A', 'J') as $col) {
                $sh2->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $filename = 'Pembagian_Kuota_Insentif_' . $tahun . '_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new Xlsx($ss))->save('php://output');
        exit;
    }
}
