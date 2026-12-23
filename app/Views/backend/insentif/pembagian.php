<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<?php
$rp = static function ($n): string {
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
};
$activeSumber = [];
if (!empty($activePeriode['SumberJson'])) {
    $dec = json_decode((string) $activePeriode['SumberJson'], true);
    if (is_array($dec)) {
        $activeSumber = $dec;
    }
}
if (empty($activeSumber)) {
    foreach ($selectedListsMap as $lid => $lObj) {
        $activeSumber[] = [
            'list_id'      => (int) $lid,
            'label'        => $lObj['NamaList'] ?? ('List #' . $lid),
            'di_rekening'  => 0,
            'di_tarik'     => 0,
            'penunggu_rek' => 0,
            'penerima_bpr' => (int) ($grandTotal['perList'][$lid] ?? 0),
            'serah_terima' => 0,
        ];
    }
}
?>

<div class="col-12">
    <div class="card card-outline card-success">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
            <h3 class="card-title mb-0 font-weight-bold">
                <i class="fas fa-calculator text-success mr-1"></i> Pembagian &amp; Kuota Insentif Guru TPQ
            </h3>
            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                <a href="<?= base_url('backend/insentif') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-list mr-1"></i> Peserta Insentif
                </a>
                <a href="<?= base_url('backend/insentif/pembagian/export-excel?tahun=' . $tahun . '&pembanding=' . $tahunPembanding . '&lists=' . implode(',', $selectedListIds) . (!empty($activePeriode['id']) ? '&periode=' . (int) $activePeriode['id'] : '')) ?>"
                   class="btn btn-success btn-sm">
                    <i class="fas fa-file-excel mr-1"></i> Export Excel
                </a>
            </div>
        </div>

        <div class="card-body">
            <!-- Filter Global Tahun & Sumber List -->
            <form method="GET" action="<?= base_url('backend/insentif/pembagian') ?>" class="border rounded p-2 mb-3 bg-light">
                <div class="row align-items-end">
                    <?php
                    $yearOptions = range(max((int) date('Y') + 2, $tahun + 1), min(2024, $tahunPembanding));
                    if (!in_array($tahun, $yearOptions, true)) $yearOptions[] = $tahun;
                    if (!in_array($tahunPembanding, $yearOptions, true)) $yearOptions[] = $tahunPembanding;
                    rsort($yearOptions);
                    ?>
                    <div class="col-md-2 col-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Tahun Aktif</label>
                        <select name="tahun" class="form-control form-control-sm">
                            <?php foreach ($yearOptions as $yr): ?>
                                <option value="<?= (int) $yr ?>" <?= (int) $yr === (int) $tahun ? 'selected' : '' ?>><?= (int) $yr ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 col-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Pembanding</label>
                        <select name="pembanding" class="form-control form-control-sm">
                            <?php foreach ($yearOptions as $yr): ?>
                                <option value="<?= (int) $yr ?>" <?= (int) $yr === (int) $tahunPembanding ? 'selected' : '' ?>><?= (int) $yr ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Sumber Aktif Penerima Insentif Kab.</label>
                        <div class="d-flex flex-wrap" style="gap: 10px;">
                            <?php foreach ($allLists as $l): ?>
                                <?php $lid = (int) $l['id']; ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input chk-sumber-list" id="chkList<?= $lid ?>" value="<?= $lid ?>"
                                           <?= in_array($lid, $selectedListIds, true) ? 'checked' : '' ?>>
                                    <label class="custom-control-label small" for="chkList<?= $lid ?>">
                                        <?= esc($l['NamaList']) ?> <span class="badge badge-light border"><?= esc($l['TahunAnggaran'] ?? '') ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="lists" id="inputListsHidden" value="<?= esc(implode(',', $selectedListIds)) ?>">
                    </div>
                    <div class="col-md-2 text-right">
                        <button type="submit" class="btn btn-primary btn-sm btn-block font-weight-bold">
                            <i class="fas fa-filter mr-1"></i> Terapkan
                        </button>
                    </div>
                </div>
            </form>

            <!-- Nav Tabs -->
            <ul class="nav nav-tabs mb-3" id="pembagianTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" id="tab-kuota-tpq" data-toggle="tab" href="#paneKuotaTpq" role="tab">
                        <i class="fas fa-table mr-1"></i> 1. Matriks Kuota per TPQ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="tab-kalkulator" data-toggle="tab" href="#paneKalkulator" role="tab">
                        <i class="fas fa-calculator mr-1"></i> 2. Kalkulator Pembagian &amp; Neto TPQ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="tab-share-wa" data-toggle="tab" href="#paneShareWa" role="tab">
                        <i class="fab fa-whatsapp text-success mr-1"></i> 3. Share Grup WA &amp; Gambar PNG
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: MATRIKS KUOTA PER TPQ -->
                <div class="tab-pane fade show active" id="paneKuotaTpq" role="tabpanel">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                        <div class="small text-muted">
                            <i class="fas fa-info-circle mr-1"></i>
                            Klik angka <strong>Aktif Penerima Kab.</strong> / <strong>Belum Penerima</strong> untuk melihat daftar nama guru di TPQ tersebut.
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnCopyKuotaLalu">
                            <i class="fas fa-copy mr-1"></i> Salin Kuota <?= (int) $tahunPembanding ?> ke <?= (int) $tahun ?>
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" id="tblMatriksKuota">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-center" width="40">No</th>
                                    <th>Nama TPQ</th>
                                    <th class="text-center">Total Guru Aktif</th>
                                    <th class="text-center">Aktif Penerima Insentif Kab.</th>
                                    <th class="text-center">Belum Penerima Kab.</th>
                                    <th class="text-center">Quota <?= (int) $tahunPembanding ?></th>
                                    <th class="text-center bg-success text-white" width="110">Quota <?= (int) $tahun ?></th>
                                    <th class="text-center" width="75">Sorot</th>
                                    <th>Catatan Kebijakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($matrixRows as $r): ?>
                                <tr data-idtpq="<?= esc($r['IdTpq']) ?>">
                                    <td class="text-center align-middle"><?= $no++ ?></td>
                                    <td class="align-middle font-weight-bold">
                                        <?= esc($r['NamaTpq']) ?>
                                        <div class="small text-muted font-weight-normal"><?= esc($r['KelurahanDesa']) ?></div>
                                    </td>
                                    <td class="text-center align-middle font-weight-bold"><?= (int) $r['totalGuru'] ?></td>
                                    <td class="text-center align-middle">
                                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold btn-lihat-guru-tpq"
                                                data-tpq="<?= esc($r['NamaTpq']) ?>"
                                                data-penerima="<?= esc(json_encode($r['penerimaDetails'], JSON_UNESCAPED_UNICODE)) ?>"
                                                data-nonpenerima="<?= esc(json_encode($r['nonPenerimaDetails'], JSON_UNESCAPED_UNICODE)) ?>">
                                            <?= (int) $r['penerimaKab'] ?> <i class="fas fa-eye ml-1"></i>
                                        </button>
                                    </td>
                                    <td class="text-center align-middle <?= $r['belumPenerima'] === 0 ? 'table-danger font-weight-bold text-danger' : '' ?>">
                                        <?= (int) $r['belumPenerima'] ?>
                                    </td>
                                    <td class="text-center align-middle text-muted"><?= (int) $r['kuotaPembanding'] ?></td>
                                    <td class="text-center align-middle <?= $r['isHighlight'] ? 'bg-warning' : '' ?>">
                                        <input type="number" class="form-control form-control-sm text-center font-weight-bold input-kuota-tpq"
                                               min="0" value="<?= (int) $r['kuotaAktif'] ?>">
                                    </td>
                                    <td class="text-center align-middle">
                                        <input type="checkbox" class="chk-highlight-tpq" <?= $r['isHighlight'] ? 'checked' : '' ?> title="Sorot kuning (kebijakan khusus)">
                                    </td>
                                    <td class="align-middle">
                                        <input type="text" class="form-control form-control-sm input-catatan-tpq"
                                               value="<?= esc($r['catatan']) ?>" placeholder="Catatan opsional...">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="font-weight-bold bg-warning">
                                    <td colspan="2" class="text-right">GRAND TOTAL</td>
                                    <td class="text-center"><?= (int) $grandTotal['totalGuru'] ?></td>
                                    <td class="text-center"><?= (int) $grandTotal['penerimaKab'] ?></td>
                                    <td class="text-center"><?= (int) $grandTotal['belumPenerima'] ?></td>
                                    <td class="text-center"><?= (int) $grandTotal['kuotaPembanding'] ?></td>
                                    <td class="text-center" id="gtKuotaAktif"><?= (int) $grandTotal['kuotaAktif'] ?></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: KALKULATOR PEMBAGIAN & REKAP NETO TPQ -->
                <div class="tab-pane fade" id="paneKalkulator" role="tabpanel">
                    <div class="border rounded p-2 mb-3 bg-light">
                        <div class="row align-items-end">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Pilih Periode Tersimpan</label>
                                <select id="selectPeriodeSaved" class="form-control form-control-sm">
                                    <option value="0">-- Buat Periode Baru --</option>
                                    <?php foreach ($periodes as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>" <?= ((int) ($activePeriode['id'] ?? 0) === (int) $p['id']) ? 'selected' : '' ?>>
                                            <?= esc($p['NamaPeriode']) ?> (<?= esc($p['Tahun']) ?>) [<?= esc($p['StatusPeriode']) ?>]
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Nama Periode <span class="text-danger">*</span></label>
                                <input type="text" id="calcNamaPeriode" class="form-control form-control-sm"
                                       value="<?= esc($activePeriode['NamaPeriode'] ?? ('Periode ' . $tahun)) ?>" placeholder="Misal: Jul-Agus 2026">
                            </div>
                            <div class="col-md-2 col-6 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Durasi Pencairan</label>
                                <select id="calcJumlahBulan" class="form-control form-control-sm">
                                    <?php $jb = (int) ($activePeriode['JumlahBulan'] ?? 2); ?>
                                    <option value="2" <?= $jb === 2 ? 'selected' : '' ?>>2 Bulan</option>
                                    <option value="3" <?= $jb === 3 ? 'selected' : '' ?>>3 Bulan</option>
                                    <option value="4" <?= $jb === 4 ? 'selected' : '' ?>>4 Bulan</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-6 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1">Status</label>
                                <select id="calcStatusPeriode" class="form-control form-control-sm">
                                    <?php $sp = (string) ($activePeriode['StatusPeriode'] ?? 'Draft'); ?>
                                    <option value="Draft" <?= $sp === 'Draft' ? 'selected' : '' ?>>Draft</option>
                                    <option value="Final" <?= $sp === 'Final' ? 'selected' : '' ?>>Final</option>
                                    <option value="Selesai" <?= $sp === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                </select>
                            </div>
                            <div class="col-md-2 text-right d-flex" style="gap: 4px;">
                                <button type="button" id="btnSavePeriode" class="btn btn-success btn-sm flex-fill font-weight-bold">
                                    <i class="fas fa-save mr-1"></i> Simpan
                                </button>
                                <?php if (!empty($activePeriode['id'])): ?>
                                <button type="button" id="btnDuplikatPeriode" class="btn btn-outline-primary btn-sm" title="Duplikasi periode ini, lalu cukup ganti nama periode">
                                    <i class="fas fa-copy"></i>
                                </button>
                                <button type="button" id="btnDeletePeriode" class="btn btn-outline-danger btn-sm" data-id="<?= (int) $activePeriode['id'] ?>" title="Hapus Periode">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" id="calcPeriodeId" value="<?= (int) ($activePeriode['id'] ?? 0) ?>">

                    <!-- Tabel Kalkulasi A, B, C -->
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered" id="tblKalkulatorPembagian">
                            <thead class="thead-dark">
                                <tr>
                                    <th colspan="2">Komponen Kalkulasi</th>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <th class="text-center bg-info text-white sumber-col-header" data-sidx="<?= $sIdx ?>">
                                            <?= esc($s['label']) ?>
                                        </th>
                                    <?php endforeach; ?>
                                    <th class="text-center bg-secondary text-white">Jumlah / Hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bg-light font-weight-bold"><td colspan="<?= count($activeSumber) + 3 ?>">A. Pemegang Rekening</td></tr>
                                <tr>
                                    <td width="35">1</td>
                                    <td>Di Rekening (A1)</td>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <td><input type="number" class="form-control form-control-sm text-right calc-a1" data-sidx="<?= $sIdx ?>" value="<?= (int) ($s['di_rekening'] ?? 0) ?>"></td>
                                    <?php endforeach; ?>
                                    <td class="bg-light"></td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Di Tarik (A2)</td>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <td><input type="number" class="form-control form-control-sm text-right calc-a2" data-sidx="<?= $sIdx ?>" value="<?= (int) ($s['di_tarik'] ?? 0) ?>"></td>
                                    <?php endforeach; ?>
                                    <td class="bg-light"></td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td>Penunggu Rek / Ongkos (A1 - A2)</td>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <td class="text-right font-weight-bold calc-a3" data-sidx="<?= $sIdx ?>">Rp 0</td>
                                    <?php endforeach; ?>
                                    <td class="bg-light"></td>
                                </tr>
                                <tr>
                                    <td>4</td>
                                    <td class="font-weight-bold">Serah Terima ke Bendahara (A2 - C3)</td>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <td class="text-right font-weight-bold calc-a4 <?= $sIdx === 0 ? 'bg-warning' : 'bg-info text-white' ?>" data-sidx="<?= $sIdx ?>">Rp 0</td>
                                    <?php endforeach; ?>
                                    <td class="bg-light"></td>
                                </tr>

                                <tr class="bg-light font-weight-bold"><td colspan="<?= count($activeSumber) + 3 ?>">B. Jumlah Guru &amp; Pembagi</td></tr>
                                <tr>
                                    <td>1</td>
                                    <td>Aktif Penerima BPR (B1)</td>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <td><input type="number" class="form-control form-control-sm text-right calc-b1" data-sidx="<?= $sIdx ?>" value="<?= (int) ($s['penerima_bpr'] ?? 0) ?>"></td>
                                    <?php endforeach; ?>
                                    <td class="text-right font-weight-bold" id="calcTotalB1">0</td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Total Kuota Guru TPQ (dari Matriks)</td>
                                    <td colspan="<?= count($activeSumber) ?>" class="text-muted small">Otomatis dari Grand Total Kuota Tab 1</td>
                                    <td class="text-right font-weight-bold" id="calcTotalKuota"><?= (int) $grandTotal['kuotaAktif'] ?></td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td>Tambahan Pembagi untuk Kas FKPQ</td>
                                    <td colspan="<?= count($activeSumber) ?>" class="text-muted small">Kesepakatan pengurus (dari guru untuk guru)</td>
                                    <td><input type="number" id="calcTambahanKas" class="form-control form-control-sm text-right font-weight-bold" min="0" value="<?= (int) ($activePeriode['TambahanPembagiKas'] ?? 0) ?>"></td>
                                </tr>
                                <tr>
                                    <td>4</td>
                                    <td class="font-weight-bold">Total Pembagi (B2) = Kuota + Tambahan Kas</td>
                                    <td colspan="<?= count($activeSumber) ?>"></td>
                                    <td class="text-right font-weight-bold text-primary" id="calcTotalB2">0</td>
                                </tr>

                                <tr class="bg-light font-weight-bold"><td colspan="<?= count($activeSumber) + 3 ?>">C. Kalkulasi</td></tr>
                                <tr>
                                    <td>1</td>
                                    <td>Total Keseluruhan (∑ A2 × B1)</td>
                                    <?php foreach ($activeSumber as $sIdx => $s): ?>
                                        <td class="text-right calc-c1-sub" data-sidx="<?= $sIdx ?>">Rp 0</td>
                                    <?php endforeach; ?>
                                    <td class="text-right font-weight-bold" id="calcTotalC1">Rp 0</td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Nominal Rata-rata (C1 / B2)</td>
                                    <td colspan="<?= count($activeSumber) ?>"></td>
                                    <td class="text-right font-weight-bold" id="calcRataC2">Rp 0</td>
                                </tr>
                                <tr class="bg-warning">
                                    <td>3</td>
                                    <td class="font-weight-bold">Insentif Akhir Per Guru TPQ (C3)</td>
                                    <td colspan="<?= count($activeSumber) ?>">
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <span class="small font-weight-bold">Pembulatan:</span>
                                            <?php $pStep = (int) ($activePeriode['PembulatanStep'] ?? 10000); ?>
                                            <select id="calcPembulatanStep" class="form-control form-control-sm" style="max-width: 170px;">
                                                <option value="10000" <?= $pStep === 10000 ? 'selected' : '' ?>>Kelipatan Rp 10.000</option>
                                                <option value="5000" <?= $pStep === 5000 ? 'selected' : '' ?>>Kelipatan Rp 5.000</option>
                                                <option value="1000" <?= $pStep === 1000 ? 'selected' : '' ?>>Kelipatan Rp 1.000</option>
                                                <option value="0" <?= $pStep === 0 ? 'selected' : '' ?>>Input Manual</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" id="calcInsentifC3" class="form-control form-control-sm text-right font-weight-bold"
                                               value="<?= (int) ($activePeriode['InsentifAkhirC3'] ?? 0) ?>" <?= $pStep > 0 ? 'readonly' : '' ?>>
                                    </td>
                                </tr>
                                <tr>
                                    <td>4</td>
                                    <td class="font-weight-bold">Kas FKPQ (Selisih Pembulatan + Jatah Tambahan Pembagi)</td>
                                    <td colspan="<?= count($activeSumber) ?>" class="small text-muted">
                                        Selisih rata-rata/guru: <strong id="calcKasPerGuru">Rp 0</strong>
                                    </td>
                                    <td class="text-right font-weight-bold text-success" id="calcTotalKas">Rp 0</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Rekap Penyelesaian Neto per TPQ (Untuk Bendahara FKPQ) -->
                    <div class="card border-primary mt-3">
                        <div class="card-header bg-primary text-white py-2 d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold"><i class="fas fa-balance-scale mr-1"></i> Rekap Penyelesaian Neto per TPQ (Siap Monitoring Bendahara)</span>
                            <small>Klik <strong>Simpan</strong> di atas untuk memperbarui snapshot database</small>
                        </div>
                        <div class="card-body p-2">
                            <?php if (empty($settlementRows)): ?>
                                <div class="alert alert-info mb-0 small">Belum ada snapshot tersimpan untuk periode ini. Klik tombol <strong>Simpan</strong> di atas untuk menghitung &amp; menyimpan Rekap Neto per TPQ.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered table-hover mb-0" id="tblNetoBendahara">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>No</th>
                                                <th>Nama TPQ</th>
                                                <th class="text-center">Kuota</th>
                                                <th class="text-center">Penerima Kab.</th>
                                                <th class="text-center">Non-Penerima</th>
                                                <th class="text-right">Setor Pemegang Rek</th>
                                                <th class="text-right">Hak Non-Penerima</th>
                                                <th class="text-right">Neto Bendahara FKPQ</th>
                                                <th class="text-center">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $noS = 1;
                                            $totSetor = 0; $totHak = 0; $totNeto = 0;
                                            foreach ($settlementRows as $sr):
                                                $neto = (int) $sr['NetoBendahara'];
                                                $totSetor += (int) $sr['TotalSetorPemegangRek'];
                                                $totHak   += (int) $sr['TotalHakNonPenerima'];
                                                $totNeto  += $neto;
                                                $nonPen = max(0, (int) $sr['KuotaTpq'] - (int) $sr['JumlahPenerimaKab']);
                                            ?>
                                            <tr>
                                                <td><?= $noS++ ?></td>
                                                <td class="font-weight-bold"><?= esc(toTitleCase((string) ($sr['NamaTpq'] ?? $sr['IdTpq']))) ?></td>
                                                <td class="text-center"><?= (int) $sr['KuotaTpq'] ?></td>
                                                <td class="text-center"><?= (int) $sr['JumlahPenerimaKab'] ?></td>
                                                <td class="text-center"><?= $nonPen ?></td>
                                                <td class="text-right"><?= $rp($sr['TotalSetorPemegangRek']) ?></td>
                                                <td class="text-right"><?= $rp($sr['TotalHakNonPenerima']) ?></td>
                                                <td class="text-right font-weight-bold">
                                                    <?php if ($neto > 0): ?>
                                                        <span class="badge badge-success px-2 py-1">Setor ke FKPQ: <?= $rp($neto) ?></span>
                                                    <?php elseif ($neto < 0): ?>
                                                        <span class="badge badge-info px-2 py-1">Terima dari FKPQ: <?= $rp(abs($neto)) ?></span>
                                                    <?php else: ?>
                                                        <span class="badge badge-secondary px-2 py-1">Imbang (Rp 0)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button"
                                                            class="btn btn-xs <?= $sr['StatusSerahTerima'] === 'Lunas' ? 'btn-success' : 'btn-outline-secondary' ?> btn-toggle-settlement"
                                                            data-id="<?= (int) $sr['id'] ?>">
                                                        <?= esc($sr['StatusSerahTerima']) ?>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="font-weight-bold bg-light">
                                                <td colspan="5" class="text-right">TOTAL</td>
                                                <td class="text-right"><?= $rp($totSetor) ?></td>
                                                <td class="text-right"><?= $rp($totHak) ?></td>
                                                <td class="text-right text-success">Neto Masuk Kas FKPQ: <?= $rp($totNeto) ?></td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: SHARE GRUP WA & GAMBAR PNG -->
                <div class="tab-pane fade" id="paneShareWa" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="font-weight-bold mb-0"><i class="fas fa-image text-primary mr-1"></i> Preview Gambar Tabel (Siap Kirim Grup WA)</h6>
                                <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnDownloadPng">
                                    <i class="fas fa-download mr-1"></i> Download Gambar PNG
                                </button>
                            </div>
                            <div id="waPngPreviewBox" class="bg-white border p-3 rounded shadow-sm" style="font-size: 13px;">
                                <!-- Diisi dinamis oleh JS -->
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="font-weight-bold mb-0"><i class="fab fa-whatsapp text-success mr-1"></i> Teks Pengumuman Grup WhatsApp</h6>
                                <button type="button" class="btn btn-outline-secondary btn-xs" id="btnResetWaTemplate">
                                    <i class="fas fa-sync-alt mr-1"></i> Generate Ulang Teks
                                </button>
                            </div>
                            <textarea id="txtPesanWaGrup" class="form-control mb-2" rows="13" style="font-size: 13.5px;"><?= esc($activePeriode['TemplatePesanWa'] ?? '') ?></textarea>
                            <div class="d-flex flex-wrap" style="gap: 8px;">
                                <button type="button" class="btn btn-outline-primary font-weight-bold" id="btnCopyWaText">
                                    <i class="fas fa-copy mr-1"></i> Salin Teks
                                </button>
                                <a href="#" target="_blank" id="btnSendWaText" class="btn btn-success font-weight-bold">
                                    <i class="fab fa-whatsapp mr-1"></i> Kirim via WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Daftar Guru TPQ -->
<div class="modal fade" id="modalGuruTpqDetail" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title font-weight-bold mb-0" id="modalGuruTpqTitle">Daftar Guru TPQ</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="modalGuruTpqBody"></div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script>
$(function() {
    const TAB_KEY = 'tpqsmart_pembagian_insentif_tab_v1';
    const savedTab = localStorage.getItem(TAB_KEY);
    if (savedTab && $('#pembagianTabs a[href="' + savedTab + '"]').length) {
        $('#pembagianTabs a[href="' + savedTab + '"]').tab('show');
    }
    $('#pembagianTabs a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
        localStorage.setItem(TAB_KEY, $(e.target).attr('href') || '');
        if ($(e.target).attr('href') === '#paneShareWa') {
            recalcAndRenderShare();
        }
    });

    $('.chk-sumber-list').on('change', function() {
        const ids = $('.chk-sumber-list:checked').map(function() { return this.value; }).get();
        $('#inputListsHidden').val(ids.join(','));
    });

    // Helper format Rupiah
    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
    }

    // Tab 1: Simpan Kuota Inline
    function saveRowKuota($tr) {
        const idTpq = $tr.data('idtpq');
        const kuota = parseInt($tr.find('.input-kuota-tpq').val() || '0', 10);
        const hl    = $tr.find('.chk-highlight-tpq').is(':checked') ? 1 : 0;
        const cat   = $tr.find('.input-catatan-tpq').val() || '';

        $tr.find('.input-kuota-tpq').closest('td').toggleClass('bg-warning', hl === 1);

        let gt = 0;
        $('.input-kuota-tpq').each(function() { gt += parseInt(this.value || '0', 10); });
        $('#gtKuotaAktif').text(gt);
        $('#calcTotalKuota').text(gt);
        recalcKalkulator();

        $.post('<?= base_url('backend/insentif/pembagian/save-kuota') ?>', {
            tahun: <?= (int) $tahun ?>,
            id_tpq: idTpq,
            kuota: kuota,
            is_highlight: hl,
            catatan: cat
        });
    }

    $(document).on('change', '.input-kuota-tpq, .chk-highlight-tpq, .input-catatan-tpq', function() {
        saveRowKuota($(this).closest('tr'));
    });

    $('#btnCopyKuotaLalu').on('click', function() {
        Swal.fire({
            title: 'Salin Kuota Tahun Lalu?',
            text: 'Kuota tahun <?= (int) $tahunPembanding ?> akan disalin ke tahun <?= (int) $tahun ?>.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Salin'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.post('<?= base_url('backend/insentif/pembagian/copy-kuota') ?>', {
                from_tahun: <?= (int) $tahunPembanding ?>,
                to_tahun: <?= (int) $tahun ?>
            }, function(res) {
                Swal.fire({ icon: res.success ? 'success' : 'error', text: res.message })
                    .then(() => { if (res.success) window.location.reload(); });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-lihat-guru-tpq', function() {
        const tpq = $(this).data('tpq');
        const penerima = $(this).data('penerima') || [];
        const nonPen   = $(this).data('nonpenerima') || [];
        const esc = s => $('<div>').text(String(s ?? '')).html();

        let html = '<h6 class="font-weight-bold text-success">Aktif Penerima Insentif Kab. (' + penerima.length + ')</h6>';
        if (!penerima.length) {
            html += '<p class="text-muted small">Belum ada guru terdaftar di list insentif kabupaten terpilih.</p>';
        } else {
            html += '<table class="table table-xs table-bordered small mb-3"><thead><tr><th>No</th><th>Nama</th><th>Jalur</th><th>No. Rek BPR</th></tr></thead><tbody>';
            penerima.forEach((g, i) => {
                html += '<tr><td>' + (i + 1) + '</td><td>' + esc(g.Nama) + '</td><td>' + esc((g.listLabels || []).join(', ')) + '</td><td>' + esc(g.NoRekBpr || '-') + '</td></tr>';
            });
            html += '</tbody></table>';
        }

        html += '<h6 class="font-weight-bold text-secondary">Belum Penerima Kab. (' + nonPen.length + ')</h6>';
        if (!nonPen.length) {
            html += '<p class="text-muted small mb-0">Semua guru aktif di TPQ ini sudah terdaftar.</p>';
        } else {
            html += '<table class="table table-xs table-bordered small mb-0"><thead><tr><th>No</th><th>Nama</th><th>No. Rek BPR</th></tr></thead><tbody>';
            nonPen.forEach((g, i) => {
                html += '<tr><td>' + (i + 1) + '</td><td>' + esc(g.Nama) + '</td><td>' + esc(g.NoRekBpr || '-') + '</td></tr>';
            });
            html += '</tbody></table>';
        }

        $('#modalGuruTpqTitle').text('Detail Guru TPQ: ' + tpq);
        $('#modalGuruTpqBody').html(html);
        $('#modalGuruTpqDetail').modal('show');
    });

    // Tab 2: Kalkulator
    const SUMBER_LIST = <?= json_encode($activeSumber, JSON_UNESCAPED_UNICODE) ?>;

    function recalcKalkulator() {
        let totalB1 = 0;
        let totalC1 = 0;

        SUMBER_LIST.forEach((s, idx) => {
            const a1 = parseInt($('.calc-a1[data-sidx="' + idx + '"]').val() || '0', 10);
            const a2 = parseInt($('.calc-a2[data-sidx="' + idx + '"]').val() || '0', 10);
            const b1 = parseInt($('.calc-b1[data-sidx="' + idx + '"]').val() || '0', 10);
            const a3 = Math.max(0, a1 - a2);
            const subC1 = a2 * b1;

            s.di_rekening = a1;
            s.di_tarik = a2;
            s.penunggu_rek = a3;
            s.penerima_bpr = b1;

            $('.calc-a3[data-sidx="' + idx + '"]').text(fmtRp(a3));
            $('.calc-c1-sub[data-sidx="' + idx + '"]').text(fmtRp(subC1));

            totalB1 += b1;
            totalC1 += subC1;
        });

        const totalKuota = parseInt($('#calcTotalKuota').text() || '0', 10);
        const tambahanKas = Math.max(0, parseInt($('#calcTambahanKas').val() || '0', 10));
        const totalB2 = Math.max(1, totalKuota + tambahanKas);
        const rataC2 = totalC1 / totalB2;

        const step = parseInt($('#calcPembulatanStep').val() || '0', 10);
        let c3 = 0;
        if (step > 0) {
            c3 = Math.floor(rataC2 / step) * step;
            $('#calcInsentifC3').prop('readonly', true).val(c3);
        } else {
            $('#calcInsentifC3').prop('readonly', false);
            c3 = Math.max(0, parseInt($('#calcInsentifC3').val() || '0', 10));
        }

        SUMBER_LIST.forEach((s, idx) => {
            const a4 = s.di_tarik - c3;
            s.serah_terima = a4;
            $('.calc-a4[data-sidx="' + idx + '"]').text(fmtRp(a4));
        });

        const kasPerGuru = rataC2 - c3;
        const totalKas = totalC1 - (totalKuota * c3);

        $('#calcTotalB1').text(totalB1);
        $('#calcTotalB2').text(totalB2);
        $('#calcTotalC1').text(fmtRp(totalC1));
        $('#calcRataC2').text('Rp ' + rataC2.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        $('#calcKasPerGuru').text(fmtRp(kasPerGuru));
        $('#calcTotalKas').text(fmtRp(totalKas));

        return { totalB1, totalKuota, tambahanKas, totalB2, totalC1, rataC2, c3, kasPerGuru, totalKas };
    }

    const WA_KEY_PREFIX = 'pembagianWaText_';
    const waKey = () => WA_KEY_PREFIX + ($('#calcPeriodeId').val() || 0);
    const waStored = localStorage.getItem(waKey());
    let waTextDirty = waStored !== null;
    if (waStored !== null) $('#txtPesanWaGrup').val(waStored);

    function recalcAndRenderShare(forceText) {
        const calc = recalcKalkulator();
        const periode = $('#calcNamaPeriode').val() || 'Periode Berjalan';
        const esc = s => $('<div>').text(String(s ?? '')).html();

        // Render PNG table box
        let thCols = SUMBER_LIST.map((s, i) => '<th class="text-center ' + (i === 0 ? 'bg-light' : 'bg-info text-white') + '">' + esc(s.label) + '</th>').join('');
        let tdA1 = SUMBER_LIST.map(s => '<td class="text-right">' + fmtRp(s.di_rekening) + '</td>').join('');
        let tdA2 = SUMBER_LIST.map(s => '<td class="text-right">' + fmtRp(s.di_tarik) + '</td>').join('');
        let tdA3 = SUMBER_LIST.map(s => '<td class="text-right">' + fmtRp(s.penunggu_rek) + '</td>').join('');
        let tdA4 = SUMBER_LIST.map((s, i) => '<td class="text-right font-weight-bold ' + (i === 0 ? 'bg-warning' : 'bg-info text-white') + '">' + fmtRp(s.serah_terima) + '</td>').join('');
        let tdB1 = SUMBER_LIST.map(s => '<td class="text-right">' + s.penerima_bpr + '</td>').join('');
        let tdC1 = SUMBER_LIST.map(s => '<td class="text-right">' + fmtRp(s.di_tarik * s.penerima_bpr) + '</td>').join('');

        const pngHtml = '<div class="font-weight-bold mb-2" style="font-size:15px;">Periode ' + esc(periode) + '</div>'
            + '<table class="table table-sm table-bordered mb-0" style="width:100%;">'
            + '<thead><tr><th colspan="2" style="min-width:210px;white-space:nowrap;">A. Pemegang Rekening</th>' + thCols + '<th class="text-center" style="min-width:125px;white-space:nowrap;">Jumlah</th></tr></thead>'
            + '<tbody>'
            + '<tr><td width="28">1</td><td style="white-space:nowrap;">Di Rekening</td>' + tdA1 + '<td></td></tr>'
            + '<tr><td>2</td><td style="white-space:nowrap;">Di Tarik</td>' + tdA2 + '<td></td></tr>'
            + '<tr><td>3</td><td style="white-space:nowrap;">Penunggu Rek/Ongkos</td>' + tdA3 + '<td></td></tr>'
            + '<tr><td>4</td><td class="font-weight-bold" style="white-space:nowrap;">Serah Terima ke Bendahara</td>' + tdA4 + '<td></td></tr>'
            + '<tr class="bg-light font-weight-bold"><td colspan="' + (SUMBER_LIST.length + 3) + '">B. Jumlah Guru</td></tr>'
            + '<tr><td>1</td><td style="white-space:nowrap;">Penerima BPR</td>' + tdB1 + '<td class="text-right font-weight-bold" style="white-space:nowrap;">' + calc.totalB1 + '</td></tr>'
            + '<tr><td>2</td><td style="white-space:nowrap;">Guru TPQ se-SKL</td><td colspan="' + SUMBER_LIST.length + '"></td><td class="text-right font-weight-bold" style="white-space:nowrap;">' + calc.totalB2 + '</td></tr>'
            + '<tr class="bg-light font-weight-bold"><td colspan="' + (SUMBER_LIST.length + 3) + '">C. Kalkulasi</td></tr>'
            + '<tr><td>1</td><td style="white-space:nowrap;">Total Keseluruhan (A2 × B1)</td>' + tdC1 + '<td class="text-right font-weight-bold" style="white-space:nowrap;">' + fmtRp(calc.totalC1) + '</td></tr>'
            + '<tr><td>2</td><td style="white-space:nowrap;">Nominal Rata-rata (C1 / B2)</td><td colspan="' + SUMBER_LIST.length + '"></td><td class="text-right" style="white-space:nowrap;">Rp ' + calc.rataC2.toLocaleString('id-ID', { maximumFractionDigits: 2 }) + '</td></tr>'
            + '<tr class="bg-warning font-weight-bold"><td>3</td><td style="white-space:nowrap;">Insentif Akhir Per Guru TPQ</td><td colspan="' + SUMBER_LIST.length + '"></td><td class="text-right" style="white-space:nowrap;">' + fmtRp(calc.c3) + '</td></tr>'
            + '<tr><td>4</td><td style="white-space:nowrap;">Kas FKPQ</td><td colspan="' + SUMBER_LIST.length + '"></td><td class="text-right font-weight-bold text-success" style="white-space:nowrap;">' + fmtRp(calc.kasPerGuru) + '</td></tr>'
            + '</tbody></table>';
        $('#waPngPreviewBox').html(pngHtml);

        if (forceText) {
            waTextDirty = false;
            localStorage.removeItem(waKey());
        }
        if (forceText || !waTextDirty || !$('#txtPesanWaGrup').val().trim()) {
            let lines = [
                'Assalamu\'alaikum warahmatullahi wabarakatuh,',
                'Bapak/Ibu Guru TPQ yang kami hormati, berikut informasi insentif.',
                '',
                '*Insentif Guru TPQ - ' + periode + '*',
                '',
                'Untuk guru: *' + fmtRp(calc.c3) + '* per orang.',
                '',
                'Khusus pemegang rekening:'
            ];
            SUMBER_LIST.forEach(s => {
                lines.push('• ' + s.label + ': tarik ' + fmtRp(s.di_tarik) + ' per guru, setor ' + fmtRp(s.serah_terima));
            });
            lines.push('');
            lines.push('Mohon bendahara TPQ mengkoordinir dan menyerahkan kepada Bendahara FKPQ.');
            lines.push('Terima kasih atas perhatian dan kerja samanya. Jazakumullahu khairan.');
            $('#txtPesanWaGrup').val(lines.join('\n'));
        }

        $('#btnSendWaText').attr('href', 'https://wa.me/?text=' + encodeURIComponent($('#txtPesanWaGrup').val() || ''));
    }

    $(document).on('input change', '.calc-a1, .calc-a2, .calc-b1, #calcTambahanKas, #calcPembulatanStep, #calcInsentifC3, #calcNamaPeriode', function() {
        recalcAndRenderShare(false);
    });

    $('#btnResetWaTemplate').on('click', function() { recalcAndRenderShare(true); });
    $('#txtPesanWaGrup').on('input', function() {
        waTextDirty = true;
        localStorage.setItem(waKey(), this.value || '');
        $('#btnSendWaText').attr('href', 'https://wa.me/?text=' + encodeURIComponent(this.value || ''));
    });

    $('#btnCopyWaText').on('click', function() {
        navigator.clipboard.writeText($('#txtPesanWaGrup').val() || '');
        Swal.fire({ icon: 'success', title: 'Teks Disalin', timer: 1200, showConfirmButton: false });
    });

    $('#btnDownloadPng').on('click', function() {
        const el = document.getElementById('waPngPreviewBox');
        if (!el || typeof html2canvas !== 'function') return;
        html2canvas(el, { scale: 2, backgroundColor: '#ffffff' }).then(canvas => {
            const link = document.createElement('a');
            link.download = 'Pembagian_Insentif_' + ($('#calcNamaPeriode').val() || 'Periode').replace(/\s+/g, '_') + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        });
    });

    $('#selectPeriodeSaved').on('change', function() {
        const pid = $(this).val();
        window.location.href = '<?= base_url('backend/insentif/pembagian?tahun=' . $tahun . '&pembanding=' . $tahunPembanding . '&lists=' . implode(',', $selectedListIds)) ?>&periode=' + encodeURIComponent(pid);
    });

    $('#btnSavePeriode').on('click', function() {
        const calc = recalcKalkulator();
        const $btn = $(this).prop('disabled', true);
        const waDraft = localStorage.getItem(waKey());
        $.post('<?= base_url('backend/insentif/pembagian/save-periode') ?>', {
            id: $('#calcPeriodeId').val(),
            tahun: <?= (int) $tahun ?>,
            nama_periode: $('#calcNamaPeriode').val(),
            jumlah_bulan: $('#calcJumlahBulan').val(),
            status_periode: $('#calcStatusPeriode').val(),
            tambahan_pembagi_kas: calc.tambahanKas,
            pembulatan_step: $('#calcPembulatanStep').val(),
            insentif_akhir_c3: calc.c3,
            sumber_json: JSON.stringify(SUMBER_LIST),
            template_pesan_wa: $('#txtPesanWaGrup').val()
        }, function(res) {
            Swal.fire({ icon: res.success ? 'success' : 'error', text: res.message }).then(() => {
                if (res.success) {
                    if (waDraft !== null) {
                        localStorage.setItem(WA_KEY_PREFIX + res.id, waDraft);
                        if (String(res.id) !== String($('#calcPeriodeId').val())) localStorage.removeItem(waKey());
                    }
                    window.location.href = '<?= base_url('backend/insentif/pembagian?tahun=' . $tahun . '&pembanding=' . $tahunPembanding . '&lists=' . implode(',', $selectedListIds)) ?>&periode=' + res.id;
                }
            });
        }, 'json').always(() => $btn.prop('disabled', false));
    });

    $('#btnDuplikatPeriode').on('click', function() {
        // Salin semua data periode aktif sebagai periode baru; user cukup mengganti nama lalu Simpan
        const namaAsal = $('#calcNamaPeriode').val();
        $('#calcPeriodeId').val(0);
        $('#calcNamaPeriode').val(namaAsal + ' (Salinan)');
        $('#calcStatusPeriode').val('Draft');
        $('#selectPeriodeSaved').val('0');
        $('#btnDeletePeriode, #btnDuplikatPeriode').hide();
        Swal.fire({
            icon: 'info',
            title: 'Mode Duplikasi',
            text: 'Data periode disalin. Ganti Nama Periode lalu klik Simpan untuk membuat periode baru.'
        }).then(() => $('#calcNamaPeriode').focus().select());
    });

    $('#btnDeletePeriode').on('click', function() {
        const pid = $(this).data('id');
        Swal.fire({
            title: 'Hapus Periode Ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.post('<?= base_url('backend/insentif/pembagian/delete-periode') ?>', { id: pid }, function(res) {
                Swal.fire({ icon: res.success ? 'success' : 'error', text: res.message })
                    .then(() => { if (res.success) window.location.href = '<?= base_url('backend/insentif/pembagian') ?>'; });
            }, 'json');
        });
    });

    $(document).on('click', '.btn-toggle-settlement', function() {
        const $btn = $(this);
        $.post('<?= base_url('backend/insentif/pembagian/toggle-settlement') ?>', {
            settlement_id: $btn.data('id')
        }, function(res) {
            if (res.success) {
                $btn.text(res.status)
                    .toggleClass('btn-success', res.status === 'Lunas')
                    .toggleClass('btn-outline-secondary', res.status !== 'Lunas');
            }
        }, 'json');
    });

    recalcAndRenderShare(false);
});
</script>
<?= $this->endSection(); ?>
