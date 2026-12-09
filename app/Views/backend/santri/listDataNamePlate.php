<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<?php
// Siapkan data JSON per kelas untuk Live Preview di header
$previewDataByKelas = [];
if (!empty($santriPerKelas)) {
    foreach ($santriPerKelas as $idKelasKey => $listSantriKelas) {
        $previewDataByKelas[$idKelasKey] = [];
        foreach ($listSantriKelas as $s) {
            $photoUrl = '';
            if (!empty($s['PhotoProfil'])) {
                $photoFile = FCPATH . 'uploads/santri/' . $s['PhotoProfil'];
                if (file_exists($photoFile)) {
                    $photoUrl = base_url('uploads/santri/' . $s['PhotoProfil']);
                }
            }
            $previewDataByKelas[$idKelasKey][] = [
                'idSantri' => $s['IdSantri'] ?? '-',
                'namaSantri' => $s['NamaSantri'] ?? '-',
                'alamat' => $s['AlamatSantri'] ?? '-',
                'photoUrl' => $photoUrl,
            ];
        }
    }
}
?>
<div class="col-12">
    <div class="card card-info collapsed-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i> Panduan Cetak Name Plate Raport Santri
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <ul class="mb-0">
                <li>Pilih salah satu dari <strong>5 Varian Desain</strong>, atur <strong>Ukuran Label (cm)</strong> (default <code>10 &times; 3.8 cm</code>), dan pilih <strong>Ukuran Kertas</strong> (A4, F4/Folio, Letter, atau Custom).</li>
                <li><strong>Live Preview</strong> di sebelah kanan menampilkan desain dan data santri asli dari kelas tab yang aktif. Gunakan tombol <strong>&lsaquo; / &rsaquo;</strong> atau geser (*swipe*) untuk melihat santri lainnya.</li>
                <li>Jika santri belum memiliki foto profil, akan ditampilkan kotak kosong bertuliskan <strong>Foto 3x4</strong> untuk tempel foto fisik.</li>
            </ul>
        </div>
    </div>

    <!-- Card Pengaturan & Live Preview (Mode Tab: Name Plate & Cetak Pas Foto) -->
    <div class="card card-primary card-outline card-outline-tabs">
        <div class="card-header p-0 border-bottom-0 d-flex flex-wrap align-items-center justify-content-between">
            <ul class="nav nav-tabs" id="printModeTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold" id="tab-mode-nameplate" data-toggle="pill" href="#panel-mode-nameplate" role="tab" data-mode="nameplate">
                        <i class="fas fa-id-card mr-1"></i> Cetak Name Plate
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold" id="tab-mode-pasfoto" data-toggle="pill" href="#panel-mode-pasfoto" role="tab" data-mode="pasfoto">
                        <i class="fas fa-portrait mr-1"></i> Cetak Pas Foto (2x3 / 3x4 / 4x6)
                    </a>
                </li>
            </ul>
            <div class="pr-2 py-1 ml-auto">
                <button type="button" id="btnResetNamePlateSetting" class="btn btn-primary btn-xs">
                    <i class="fas fa-undo"></i> Set ke Default (10 &times; 3.8 cm | A4)
                </button>
                <button type="button" id="btnResetPasFotoSetting" class="btn btn-info btn-xs" style="display: none;">
                    <i class="fas fa-undo"></i> Set ke Default (3 &times; 4 cm | 4 pcs | A4)
                </button>
            </div>
        </div>
        <div class="card-body py-3">
            <div class="tab-content" id="printModeTabsContent">
                <!-- TAB 1: NAME PLATE (EKSISTING) -->
                <div class="tab-pane fade show active" id="panel-mode-nameplate" role="tabpanel">
                    <div class="row align-items-center">
                <!-- Kolom Kiri: Pengaturan -->
                <div class="col-lg-7">
                    <div class="row">
                        <div class="col-md-6 col-sm-6 mb-2">
                            <label for="variantSelect" class="mb-1 text-xs font-weight-bold">Varian Desain Template</label>
                            <select id="variantSelect" class="form-control form-control-sm np-setting-input">
                                <option value="1" selected>Varian 1 — Formal Minimalis Beraksen Garis</option>
                                <option value="2">Varian 2 — Classic Double-Bordered Resmi</option>
                                <option value="3">Varian 3 — Modern Soft Split</option>
                                <option value="4">Varian 4 — Executive Navy &amp; Gold</option>
                                <option value="5">Varian 5 — Monochrome Clean Typographic</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label for="paperSizeSelect" class="mb-1 text-xs font-weight-bold">Ukuran Kertas</label>
                            <select id="paperSizeSelect" class="form-control form-control-sm np-setting-input">
                                <option value="a4" selected>A4 (21 &times; 29.7)</option>
                                <option value="folio">F4 / Folio (21.5 &times; 33)</option>
                                <option value="letter">Letter (21.6 &times; 27.9)</option>
                                <option value="custom">Custom (cm)</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label for="paperOrientationSelect" class="mb-1 text-xs font-weight-bold">Orientasi</label>
                            <select id="paperOrientationSelect" class="form-control form-control-sm np-setting-input">
                                <option value="portrait" selected>Portrait</option>
                                <option value="landscape">Landscape</option>
                            </select>
                        </div>

                        <div class="col-md-3 col-sm-6 mb-2 custom-paper-group" style="display: none;">
                            <label for="paperWidthInput" class="mb-1 text-xs font-weight-bold">Lebar Kertas (cm)</label>
                            <input type="number" id="paperWidthInput" class="form-control form-control-sm np-setting-input" value="21.0" min="10" max="50" step="0.1">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 custom-paper-group" style="display: none;">
                            <label for="paperHeightInput" class="mb-1 text-xs font-weight-bold">Tinggi Kertas (cm)</label>
                            <input type="number" id="paperHeightInput" class="form-control form-control-sm np-setting-input" value="29.7" min="10" max="50" step="0.1">
                        </div>

                        <div class="col-md-3 col-sm-6 mb-2">
                            <label for="labelWidthInput" class="mb-1 text-xs font-weight-bold">Lebar Label (cm)</label>
                            <input type="number" id="labelWidthInput" class="form-control form-control-sm np-setting-input np-label-dim" value="10.0" min="5" max="25" step="0.1">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label for="labelHeightInput" class="mb-1 text-xs font-weight-bold">Tinggi Label (cm)</label>
                            <input type="number" id="labelHeightInput" class="form-control form-control-sm np-setting-input np-label-dim" value="3.8" min="3" max="15" step="0.1">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label for="fotoWidthInput" class="mb-1 text-xs font-weight-bold">Lebar Foto (cm)</label>
                            <input type="number" id="fotoWidthInput" class="form-control form-control-sm np-setting-input" value="2.3" min="1.2" max="8" step="0.1">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label for="fotoHeightInput" class="mb-1 text-xs font-weight-bold">Tinggi Foto (cm)</label>
                            <input type="number" id="fotoHeightInput" class="form-control form-control-sm np-setting-input" value="3.0" min="1.6" max="10" step="0.1">
                        </div>
                        <div class="col-md-12 mb-1">
                            <div class="alert alert-light border mb-0 py-1 px-2 d-flex flex-wrap justify-content-between align-items-center text-xs">
                                <span id="layoutEstimateInfo">Estimasi: <strong>2 kolom &times; 7 baris = 14 label</strong> / lembar</span>
                                <span class="text-success font-weight-bold" id="fotoRecommendInfo">Rekomendasi Foto (3:4): 2.3 &times; 3.0 cm</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Live Preview -->
                <div class="col-lg-5 mt-2 mt-lg-0">
                    <div class="border rounded bg-light p-2">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-xs font-weight-bold text-secondary">
                                <i class="fas fa-eye"></i> Live Preview (<span id="previewDimText">10.0 &times; 3.8 cm</span>)
                            </span>
                            <div class="btn-group btn-group-xs">
                                <button type="button" id="btnPreviewPrev" class="btn btn-outline-secondary btn-xs" title="Santri Sebelumnya">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <span id="previewCounter" class="btn btn-default btn-xs disabled" style="min-width: 56px; font-size: 11px;">0 / 0</span>
                                <button type="button" id="btnPreviewNext" class="btn btn-outline-secondary btn-xs" title="Santri Berikutnya">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div id="livePreviewViewport" class="d-flex justify-content-center align-items-center" style="min-height: 175px; overflow: hidden; cursor: grab; user-select: none;">
                            <div id="livePreviewCard"></div>
                        </div>
                    </div>
                </div>
                    </div>
                </div>

                <!-- TAB 2: CETAK PAS FOTO -->
                <div class="tab-pane fade" id="panel-mode-pasfoto" role="tabpanel">
                    <div class="row align-items-center">
                        <div class="col-lg-7">
                            <div class="row">
                                <div class="col-md-6 col-sm-12 mb-2">
                                    <label for="pfPresetSelect" class="mb-1 text-xs font-weight-bold">Ukuran Pas Foto (Multi-Select)</label>
                                    <select id="pfPresetSelect" class="form-control form-control-sm select2 pf-setting-input" multiple="multiple" data-placeholder="Pilih ukuran (bisa lebih dari satu)" style="width: 100%;">
                                        <option value="2x3">2 &times; 3 cm (2.0 &times; 3.0)</option>
                                        <option value="3x4" selected>3 &times; 4 cm (3.0 &times; 4.0)</option>
                                        <option value="4x6">4 &times; 6 cm (4.0 &times; 6.0)</option>
                                        <option value="custom">Custom (cm)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label for="pfPaperSizeSelect" class="mb-1 text-xs font-weight-bold">Ukuran Kertas</label>
                                    <select id="pfPaperSizeSelect" class="form-control form-control-sm pf-setting-input">
                                        <option value="a4" selected>A4 (21 &times; 29.7)</option>
                                        <option value="folio">F4 / Folio (21.5 &times; 33)</option>
                                        <option value="letter">Letter (21.6 &times; 27.9)</option>
                                        <option value="4r">Kertas Foto 4R (10.2 &times; 15.2)</option>
                                        <option value="custom">Custom (cm)</option>
                                    </select>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label for="pfOrientationSelect" class="mb-1 text-xs font-weight-bold">Orientasi</label>
                                    <select id="pfOrientationSelect" class="form-control form-control-sm pf-setting-input">
                                        <option value="portrait" selected>Portrait</option>
                                        <option value="landscape">Landscape</option>
                                    </select>
                                </div>

                                <div class="col-md-3 col-6 mb-2 pf-custom-photo-group" style="display: none;">
                                    <label for="pfPhotoWidthInput" class="mb-1 text-xs font-weight-bold">Lebar Foto (cm)</label>
                                    <input type="number" id="pfPhotoWidthInput" class="form-control form-control-sm pf-setting-input" value="3.0" min="1.5" max="15" step="0.1">
                                </div>
                                <div class="col-md-3 col-6 mb-2 pf-custom-photo-group" style="display: none;">
                                    <label for="pfPhotoHeightInput" class="mb-1 text-xs font-weight-bold">Tinggi Foto (cm)</label>
                                    <input type="number" id="pfPhotoHeightInput" class="form-control form-control-sm pf-setting-input" value="4.0" min="2.0" max="20" step="0.1">
                                </div>

                                <div class="col-md-3 col-6 mb-2 pf-custom-paper-group" style="display: none;">
                                    <label for="pfPaperWidthInput" class="mb-1 text-xs font-weight-bold">Lebar Kertas (cm)</label>
                                    <input type="number" id="pfPaperWidthInput" class="form-control form-control-sm pf-setting-input" value="21.0" min="8" max="50" step="0.1">
                                </div>
                                <div class="col-md-3 col-6 mb-2 pf-custom-paper-group" style="display: none;">
                                    <label for="pfPaperHeightInput" class="mb-1 text-xs font-weight-bold">Tinggi Kertas (cm)</label>
                                    <input type="number" id="pfPaperHeightInput" class="form-control form-control-sm pf-setting-input" value="29.7" min="8" max="50" step="0.1">
                                </div>

                                <div class="col-md-5 col-sm-7 mb-2">
                                    <label for="pfQtyInput" class="mb-1 text-xs font-weight-bold">Duplikasi per Santri (pcs)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" id="pfQtyInput" class="form-control pf-setting-input" value="4" min="1" max="60" step="1">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary pf-qty-quick" data-qty="2">2</button>
                                            <button type="button" class="btn btn-outline-secondary pf-qty-quick" data-qty="4">4</button>
                                            <button type="button" class="btn btn-outline-secondary pf-qty-quick" data-qty="6">6</button>
                                            <button type="button" class="btn btn-outline-secondary pf-qty-quick" data-qty="8">8</button>
                                            <button type="button" class="btn btn-outline-secondary pf-qty-quick" data-qty="12">12</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-5 mb-2">
                                    <label for="pfGapInput" class="mb-1 text-xs font-weight-bold">Jarak Foto (mm)</label>
                                    <input type="number" id="pfGapInput" class="form-control form-control-sm pf-setting-input" value="3" min="1" max="15" step="0.5">
                                </div>
                                <div class="col-md-4 col-12 mb-2 d-flex flex-column justify-content-end">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input pf-setting-input" id="pfShowCutLine" checked>
                                        <label class="custom-control-label text-xs font-weight-bold" for="pfShowCutLine">Garis Bantu Potong</label>
                                    </div>
                                    <div class="custom-control custom-checkbox mt-1">
                                        <input type="checkbox" class="custom-control-input pf-setting-input" id="pfShowNameLabel">
                                        <label class="custom-control-label text-xs font-weight-bold" for="pfShowNameLabel">Tampilkan Nama Santri</label>
                                    </div>
                                </div>

                                <div class="col-md-12 mb-1">
                                    <div class="alert alert-light border mb-0 py-1 px-2 d-flex flex-wrap justify-content-between align-items-center text-xs">
                                        <span id="pfLayoutEstimateInfo">Estimasi: <strong>6 kolom &times; 6 baris = 36 foto</strong> / lembar</span>
                                        <span class="text-primary font-weight-bold" id="pfOutputDpiInfo">Output PDF Siap Cetak (300 DPI)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Live Preview Ilustrasi 1 Baris Kertas -->
                        <div class="col-lg-5 mt-2 mt-lg-0">
                            <div class="border rounded bg-light p-2">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-xs font-weight-bold text-secondary">
                                        <i class="fas fa-th"></i> Ilustrasi Baris Kertas (<span id="pfPreviewDimText">3.0 &times; 4.0 cm | A4</span>)
                                    </span>
                                    <div class="btn-group btn-group-xs">
                                        <button type="button" id="pfBtnPreviewPrev" class="btn btn-outline-secondary btn-xs" title="Santri Sebelumnya">
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                        <span id="pfPreviewCounter" class="btn btn-default btn-xs disabled" style="min-width: 56px; font-size: 11px;">0 / 0</span>
                                        <button type="button" id="pfBtnPreviewNext" class="btn btn-outline-secondary btn-xs" title="Santri Berikutnya">
                                            <i class="fas fa-chevron-right"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="pfLivePreviewViewport" class="bg-white border rounded p-2 text-center" style="min-height: 155px; overflow-x: auto;">
                                    <div id="pfLivePreviewRow"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Santri — Cetak Name Plate</h3>
        </div>
        <div class="card-body">
            <?php if (!empty($dataKelasObject)) : ?>
                <div class="card card-primary card-tabs">
                    <div class="card-header p-0 pt-1">
                        <ul class="nav nav-tabs flex-wrap justify-content-start justify-content-md-between" id="kelasTabNamePlate" role="tablist">
                            <?php foreach ($dataKelasObject as $index => $kelas) : ?>
                                <li class="nav-item flex-fill mx-1 my-md-0 my-1">
                                    <a class="nav-link border-white text-center <?= $index === 0 ? 'active' : '' ?>"
                                        id="tab-np-<?= $kelas->IdKelas ?>"
                                        data-toggle="tab"
                                        data-kelas-id="<?= esc($kelas->IdKelas) ?>"
                                        href="#kelas-np-<?= $kelas->IdKelas ?>"
                                        role="tab"
                                        aria-controls="kelas-np-<?= $kelas->IdKelas ?>"
                                        aria-selected="<?= $index === 0 ? 'true' : 'false' ?>">
                                        <?= esc($kelas->NamaKelas) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="kelasTabNamePlateContent">
                            <?php foreach ($dataKelasObject as $index => $kelas) : ?>
                                <?php $kelasSantri = $santriPerKelas[$kelas->IdKelas] ?? []; ?>
                                <div class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>"
                                    id="kelas-np-<?= $kelas->IdKelas ?>"
                                    role="tabpanel"
                                    aria-labelledby="tab-np-<?= $kelas->IdKelas ?>">
                                    <div class="mb-3 d-flex flex-wrap">
                                        <button type="button"
                                            class="btn btn-warning btn-sm mr-2 mb-2 btn-print-all-nameplate"
                                            data-tpq="<?= esc($currentIdTpq) ?>"
                                            data-kelas="<?= esc($kelas->IdKelas) ?>">
                                            <i class="fas fa-print"></i> Cetak Semua Name Plate (Kelas <?= esc($kelas->NamaKelas) ?>)
                                        </button>
                                        <button type="button"
                                            class="btn btn-success btn-sm mb-2 btn-print-selected-nameplate"
                                            data-kelas="<?= esc($kelas->IdKelas) ?>">
                                            <i class="fas fa-check-square"></i> Cetak Terpilih
                                        </button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped" id="tableNamePlate-<?= $kelas->IdKelas ?>">
                                            <thead>
                                                <tr>
                                                    <th style="width: 35px;" class="text-center">
                                                        <input type="checkbox" class="check-all-np" data-kelas="<?= esc($kelas->IdKelas) ?>" title="Pilih Semua">
                                                    </th>
                                                    <th>No</th>
                                                    <th>Aksi</th>
                                                    <th>Foto</th>
                                                    <th>ID Santri</th>
                                                    <th>Nama Santri</th>
                                                    <th>Alamat</th>
                                                    <th>Nama Orang Tua</th>
                                                    <th>No. HP</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($kelasSantri)) : ?>
                                                    <?php $no = 1; ?>
                                                    <?php foreach ($kelasSantri as $santri) : ?>
                                                        <?php
                                                        $hasPhoto = false;
                                                        $photoUrl = '';
                                                        if (!empty($santri['PhotoProfil'])) {
                                                            $photoFile = FCPATH . 'uploads/santri/' . $santri['PhotoProfil'];
                                                            if (file_exists($photoFile)) {
                                                                $hasPhoto = true;
                                                                $photoUrl = base_url('uploads/santri/' . $santri['PhotoProfil']);
                                                            }
                                                        }
                                                        $ortu = implode(' | ', array_filter([
                                                            trim((string) ($santri['NamaAyah'] ?? '')),
                                                            trim((string) ($santri['NamaIbu'] ?? '')),
                                                        ], static fn($v) => $v !== '' && $v !== '-'));
                                                        $hp = implode(' | ', array_unique(array_filter([
                                                            trim((string) ($santri['NoHpSantri'] ?? '')),
                                                            trim((string) ($santri['NoHpAyah'] ?? '')),
                                                            trim((string) ($santri['NoHpIbu'] ?? '')),
                                                        ], static fn($v) => $v !== '' && $v !== '-')));
                                                        ?>
                                                        <tr>
                                                            <td class="text-center">
                                                                <input type="checkbox" class="check-item-np check-item-np-<?= esc($kelas->IdKelas) ?>" value="<?= esc($santri['IdSantri']) ?>">
                                                            </td>
                                                            <td><?= $no++ ?></td>
                                                            <td>
                                                                <a href="<?= base_url('backend/santri/generatePDFNamePlate/' . $santri['IdSantri']) ?>"
                                                                    class="btn btn-primary btn-xs btn-print-single-np"
                                                                    data-id="<?= esc($santri['IdSantri']) ?>"
                                                                    target="_blank">
                                                                    <i class="fas fa-print"></i> Cetak
                                                                </a>
                                                            </td>
                                                            <td class="text-center">
                                                                <?php if ($hasPhoto) : ?>
                                                                    <img src="<?= esc($photoUrl) ?>" alt="Foto" style="width: 36px; height: 48px; object-fit: cover; border: 1px solid #ccc;">
                                                                <?php else : ?>
                                                                    <span class="badge badge-secondary">Foto 3x4 Kosong</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?= esc($santri['IdSantri']) ?></td>
                                                            <td><?= esc($santri['NamaSantri']) ?></td>
                                                            <td><?= esc($santri['AlamatSantri'] ?? '-') ?></td>
                                                            <td><?= esc($ortu ?: '-') ?></td>
                                                            <td><?= esc($hp ?: '-') ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <div class="alert alert-warning mb-0">
                    <i class="fas fa-exclamation-triangle"></i> Tidak ada data santri yang ditemukan.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<form id="formSelectedNamePlate" action="<?= base_url('backend/santri/generatePDFSelectedNamePlate') ?>" method="POST" target="_blank" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="santri_ids" id="selectedSantriIds">
    <input type="hidden" name="paper" id="selectedPaperSize" value="a4">
    <input type="hidden" name="orientation" id="selectedOrientation" value="portrait">
    <input type="hidden" name="paper_width" id="selectedPaperWidth" value="21.0">
    <input type="hidden" name="paper_height" id="selectedPaperHeight" value="29.7">
    <input type="hidden" name="label_width" id="selectedLabelWidth" value="10.0">
    <input type="hidden" name="label_height" id="selectedLabelHeight" value="3.8">
    <input type="hidden" name="foto_width" id="selectedFotoWidth" value="2.3">
    <input type="hidden" name="foto_height" id="selectedFotoHeight" value="3.0">
    <input type="hidden" name="variant" id="selectedVariant" value="1">
</form>

<form id="formSelectedPasFoto" action="<?= base_url('backend/santri/generatePDFSelectedPasFoto') ?>" method="POST" target="_blank" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="santri_ids" id="pfSelectedSantriIds">
    <input type="hidden" name="photo_presets" id="pfSelectedPreset" value="3x4">
    <input type="hidden" name="photo_width" id="pfSelectedPhotoWidth" value="3.0">
    <input type="hidden" name="photo_height" id="pfSelectedPhotoHeight" value="4.0">
    <input type="hidden" name="qty" id="pfSelectedQty" value="4">
    <input type="hidden" name="paper" id="pfSelectedPaperSize" value="a4">
    <input type="hidden" name="orientation" id="pfSelectedOrientation" value="portrait">
    <input type="hidden" name="paper_width" id="pfSelectedPaperWidth" value="21.0">
    <input type="hidden" name="paper_height" id="pfSelectedPaperHeight" value="29.7">
    <input type="hidden" name="gap_mm" id="pfSelectedGapMm" value="3">
    <input type="hidden" name="show_cut_line" id="pfSelectedShowCutLine" value="1">
    <input type="hidden" name="show_name_label" id="pfSelectedShowNameLabel" value="0">
</form>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    <?php if (!empty($dataKelasObject)) : ?>
        <?php foreach ($dataKelasObject as $kelas) : ?>
            initializeDataTableUmum("#tableNamePlate-<?= $kelas->IdKelas ?>", true, true);
        <?php endforeach; ?>
    <?php endif; ?>

    const previewDataByKelas = <?= json_encode($previewDataByKelas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    let activeKelasId = $('#kelasTabNamePlate a.active').data('kelas-id') || Object.keys(previewDataByKelas)[0] || null;
    let previewIndex = 0;

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    const npTabStorageKey = 'nameplate_active_tab_<?= $currentIdTpq ?>';
    $('#kelasTabNamePlate a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
        localStorage.setItem(npTabStorageKey, $(e.target).attr('href'));
        activeKelasId = $(e.target).data('kelas-id');
        previewIndex = 0;
        renderLivePreview();
        if (typeof renderPasFotoRowPreview === 'function') {
            renderPasFotoRowPreview();
        }
    });

    const savedNpTab = localStorage.getItem(npTabStorageKey);
    if (savedNpTab && $(savedNpTab).length > 0) {
        $('#kelasTabNamePlate a[href="' + savedNpTab + '"]').tab('show');
        activeKelasId = $('#kelasTabNamePlate a[href="' + savedNpTab + '"]').data('kelas-id');
    }

    const npSettingKey = 'nameplate_print_settings_v2';
    const paperDimensionsCm = {
        a4: [21.0, 29.7],
        folio: [21.5, 33.0],
        letter: [21.59, 27.94]
    };

    function computeRecommendedPhoto(labelW, labelH) {
        const maxHByLabel = Math.max(1.6, labelH - 0.8);
        const maxHByWidth = Math.max(1.6, (labelW * 0.36) / 0.75);
        const recH = Math.min(5.6, maxHByLabel, maxHByWidth);
        const recW = recH * 0.75;
        return {
            w: Math.round(recW * 10) / 10,
            h: Math.round(recH * 10) / 10
        };
    }

    function getPrintSettings() {
        const labelWidth = parseFloat($('#labelWidthInput').val()) || 10.0;
        const labelHeight = parseFloat($('#labelHeightInput').val()) || 3.8;
        const rec = computeRecommendedPhoto(labelWidth, labelHeight);
        return {
            variant: parseInt($('#variantSelect').val(), 10) || 1,
            paper: $('#paperSizeSelect').val() || 'a4',
            orientation: $('#paperOrientationSelect').val() || 'portrait',
            paperWidth: parseFloat($('#paperWidthInput').val()) || 21.0,
            paperHeight: parseFloat($('#paperHeightInput').val()) || 29.7,
            labelWidth: labelWidth,
            labelHeight: labelHeight,
            fotoWidth: parseFloat($('#fotoWidthInput').val()) || rec.w,
            fotoHeight: parseFloat($('#fotoHeightInput').val()) || rec.h,
            recFoto: rec
        };
    }

    function renderLivePreview() {
        const s = getPrintSettings();
        const list = (activeKelasId && previewDataByKelas[activeKelasId]) ? previewDataByKelas[activeKelasId] : [];
        const total = list.length;

        $('#previewDimText').text(s.labelWidth.toFixed(1) + ' × ' + s.labelHeight.toFixed(1) + ' cm');

        if (total === 0) {
            $('#previewCounter').text('0 / 0');
            $('#livePreviewCard').html('<div class="text-muted text-xs py-4">Tidak ada data santri di kelas ini.</div>');
            return;
        }

        if (previewIndex >= total) previewIndex = 0;
        if (previewIndex < 0) previewIndex = total - 1;
        $('#previewCounter').text((previewIndex + 1) + ' / ' + total);

        const item = list[previewIndex];
        // Skala visual preview agar muat di header (base 1cm = 34px, diperkecil otomatis jika lebar > 10.5cm)
        const maxPxW = 350;
        const scale = Math.min(34, maxPxW / Math.max(5, s.labelWidth));
        const boxW = Math.round(s.labelWidth * scale);
        const boxH = Math.round(s.labelHeight * scale);
        const fotoH = Math.round(Math.min(s.labelHeight - 0.4, Math.max(1.6, s.fotoHeight)) * scale * (s.variant === 2 ? 0.92 : 1));
        const fotoW = Math.round(Math.min(s.labelWidth * 0.45, Math.max(1.2, s.fotoWidth)) * scale * (s.variant === 2 ? 0.92 : 1));

        const fotoInner = item.photoUrl
            ? '<img src="' + escapeHtml(item.photoUrl) + '" style="width:100%;height:100%;object-fit:cover;display:block;" alt="Foto">'
            : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;text-align:center;font-size:10px;font-weight:700;color:#64748b;line-height:1.3;background:#f8fafc;">Foto<br>3 x 4</div>';

        const idSafe = escapeHtml(item.idSantri);
        const namaSafe = escapeHtml(item.namaSantri);
        const alamatSafe = escapeHtml(item.alamat);

        let html = '';
        const baseStyle = 'width:' + boxW + 'px;height:' + boxH + 'px;background:#fff;box-sizing:border-box;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);font-family:Arial,sans-serif;';

        if (s.variant === 1) {
            html = '<div style="' + baseStyle + 'border:1px dashed #9ca3af;border-left:5px solid #047857;display:flex;align-items:center;padding:10px;gap:12px;">' +
                '<div style="width:' + fotoW + 'px;height:' + fotoH + 'px;border:1px solid #9ca3af;flex-shrink:0;overflow:hidden;">' + fotoInner + '</div>' +
                '<div style="flex:1;min-width:0;">' +
                '<div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:0.7px;color:#065f46;">ID Santri : ' + idSafe + '</div>' +
                '<div style="font-size:12.5px;font-weight:800;text-transform:uppercase;color:#111827;line-height:1.25;padding-bottom:5px;border-bottom:1px solid #d1d5db;margin-top:2px;">' + namaSafe + '</div>' +
                '<div style="font-size:8px;font-weight:700;text-transform:uppercase;color:#9ca3af;margin-top:6px;">Alamat</div>' +
                '<div style="font-size:9.5px;color:#374151;line-height:1.35;">' + alamatSafe + '</div>' +
                '</div></div>';
        } else if (s.variant === 2) {
            html = '<div style="' + baseStyle + 'border:1px dashed #9ca3af;padding:5px;">' +
                '<div style="width:100%;height:100%;border:2px solid #1f2937;padding:2px;box-sizing:border-box;">' +
                '<div style="width:100%;height:100%;border:1px solid #6b7280;display:flex;align-items:center;padding:6px 8px;gap:10px;box-sizing:border-box;">' +
                '<div style="width:' + fotoW + 'px;height:' + fotoH + 'px;border:1px solid #6b7280;flex-shrink:0;overflow:hidden;">' + fotoInner + '</div>' +
                '<div style="flex:1;min-width:0;">' +
                '<div style="font-size:8px;font-weight:700;text-transform:uppercase;letter-spacing:0.7px;color:#6b7280;border-bottom:1px solid #1f2937;padding-bottom:2px;margin-bottom:5px;">Identitas Pemilik Raport</div>' +
                '<div style="font-size:11.5px;font-weight:800;text-transform:uppercase;color:#111827;line-height:1.2;margin-bottom:5px;">' + namaSafe + '</div>' +
                '<div style="font-size:9px;color:#1f2937;line-height:1.35;"><strong>ID Santri :</strong> ' + idSafe + '<br><strong>Alamat :</strong> ' + alamatSafe + '</div>' +
                '</div></div></div></div>';
        } else if (s.variant === 3) {
            html = '<div style="' + baseStyle + 'border:1px dashed #9ca3af;display:flex;">' +
                '<div style="width:' + (fotoW + 20) + 'px;background:#f1f5f9;border-right:1px solid #cbd5e1;display:flex;align-items:center;justify-content:center;flex-shrink:0;">' +
                '<div style="width:' + fotoW + 'px;height:' + fotoH + 'px;border:1px solid #94a3b8;overflow:hidden;background:#fff;">' + fotoInner + '</div></div>' +
                '<div style="flex:1;min-width:0;padding:10px 12px;display:flex;flex-direction:column;justify-content:center;">' +
                '<div><span style="display:inline-block;background:#1e293b;color:#fff;font-size:8.5px;font-weight:700;padding:2px 6px;border-radius:3px;">ID: ' + idSafe + '</span></div>' +
                '<div style="font-size:12px;font-weight:800;text-transform:uppercase;color:#0f172a;line-height:1.25;margin-top:5px;">' + namaSafe + '</div>' +
                '<div style="font-size:9.5px;color:#475569;line-height:1.35;margin-top:6px;padding-top:5px;border-top:1px solid #e2e8f0;"><strong>Alamat:</strong> ' + alamatSafe + '</div>' +
                '</div></div>';
        } else if (s.variant === 4) {
            html = '<div style="' + baseStyle + 'border:1px dashed #9ca3af;display:flex;align-items:center;padding:10px;gap:12px;">' +
                '<div style="width:' + fotoW + 'px;height:' + fotoH + 'px;border:1.5px solid #1e3a5f;flex-shrink:0;overflow:hidden;">' + fotoInner + '</div>' +
                '<div style="flex:1;min-width:0;">' +
                '<div style="background:#1e3a5f;border-bottom:2px solid #d97706;color:#fff;padding:3px 7px;display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">' +
                '<span style="font-size:8px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;">Identitas Santri</span>' +
                '<span style="font-size:8.5px;font-weight:700;color:#fcd34d;">' + idSafe + '</span></div>' +
                '<div style="font-size:12px;font-weight:800;text-transform:uppercase;color:#1e3a5f;line-height:1.25;margin-bottom:6px;">' + namaSafe + '</div>' +
                '<div style="font-size:9.5px;color:#374151;line-height:1.35;padding-top:5px;border-top:1px solid #e5e7eb;"><strong>Alamat:</strong> ' + alamatSafe + '</div>' +
                '</div></div>';
        } else {
            html = '<div style="' + baseStyle + 'border:1px dashed #9ca3af;display:flex;align-items:center;padding:10px;gap:12px;">' +
                '<div style="width:' + fotoW + 'px;height:' + fotoH + 'px;border:1px solid #111827;flex-shrink:0;overflow:hidden;">' + fotoInner + '</div>' +
                '<div style="flex:1;min-width:0;">' +
                '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid #111827;padding-bottom:3px;margin-bottom:6px;">' +
                '<span style="font-size:8.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:#6b7280;">ID Santri</span>' +
                '<span style="font-size:9.5px;font-weight:800;color:#111827;">' + idSafe + '</span></div>' +
                '<div style="font-size:12.5px;font-weight:800;text-transform:uppercase;color:#030712;line-height:1.25;margin-bottom:6px;">' + namaSafe + '</div>' +
                '<div style="font-size:9.5px;color:#374151;line-height:1.35;"><strong>Alamat :</strong> ' + alamatSafe + '</div>' +
                '</div></div>';
        }

        $('#livePreviewCard').html(html);
    }

    function updateSettingsUI() {
        const s = getPrintSettings();
        if (s.paper === 'custom') {
            $('.custom-paper-group').show();
        } else {
            $('.custom-paper-group').hide();
        }

        const baseDims = s.paper === 'custom' ? [s.paperWidth, s.paperHeight] : (paperDimensionsCm[s.paper] || paperDimensionsCm.a4);
        const effW = s.orientation === 'landscape' ? baseDims[1] : baseDims[0];
        const effH = s.orientation === 'landscape' ? baseDims[0] : baseDims[1];

        const printW = Math.max(1, effW - 0.8);
        const printH = Math.max(1, effH - 1.0);
        const cols = Math.max(1, Math.floor((printW + 0.2) / (s.labelWidth + 0.2)));
        const rows = Math.max(1, Math.floor((printH + 0.25) / (s.labelHeight + 0.25)));

        $('#layoutEstimateInfo').html(
            'Estimasi: <strong>' + cols + ' kolom &times; ' + rows + ' baris = ' + (cols * rows) + ' label</strong> / lembar'
        );
        $('#fotoRecommendInfo').html(
            'Rekomendasi Foto (3:4): <strong>' + s.recFoto.w.toFixed(1) + ' &times; ' + s.recFoto.h.toFixed(1) + ' cm</strong>'
        );

        localStorage.setItem(npSettingKey, JSON.stringify(s));
        renderLivePreview();
    }

    function loadSavedSettings() {
        try {
            const raw = localStorage.getItem(npSettingKey);
            if (!raw) return;
            const s = JSON.parse(raw);
            if (s.variant) $('#variantSelect').val(String(s.variant));
            if (s.paper) $('#paperSizeSelect').val(s.paper);
            if (s.orientation) $('#paperOrientationSelect').val(s.orientation);
            if (s.paperWidth) $('#paperWidthInput').val(s.paperWidth);
            if (s.paperHeight) $('#paperHeightInput').val(s.paperHeight);
            if (s.labelWidth) $('#labelWidthInput').val(s.labelWidth);
            if (s.labelHeight) $('#labelHeightInput').val(s.labelHeight);
            if (s.fotoWidth) $('#fotoWidthInput').val(s.fotoWidth);
            if (s.fotoHeight) $('#fotoHeightInput').val(s.fotoHeight);
        } catch (e) {}
    }

    function buildSettingsQueryString() {
        const s = getPrintSettings();
        return 'variant=' + encodeURIComponent(s.variant) +
            '&paper=' + encodeURIComponent(s.paper) +
            '&orientation=' + encodeURIComponent(s.orientation) +
            '&paper_width=' + encodeURIComponent(s.paperWidth) +
            '&paper_height=' + encodeURIComponent(s.paperHeight) +
            '&label_width=' + encodeURIComponent(s.labelWidth) +
            '&label_height=' + encodeURIComponent(s.labelHeight) +
            '&foto_width=' + encodeURIComponent(s.fotoWidth) +
            '&foto_height=' + encodeURIComponent(s.fotoHeight);
    }

    loadSavedSettings();
    updateSettingsUI();

    $(document).on('change input', '.np-label-dim', function() {
        const lw = parseFloat($('#labelWidthInput').val()) || 10.0;
        const lh = parseFloat($('#labelHeightInput').val()) || 3.8;
        const rec = computeRecommendedPhoto(lw, lh);
        $('#fotoWidthInput').val(rec.w.toFixed(1));
        $('#fotoHeightInput').val(rec.h.toFixed(1));
    });

    $(document).on('change input', '.np-setting-input', function() {
        updateSettingsUI();
    });

    $('#btnPreviewPrev').on('click', function() {
        previewIndex--;
        renderLivePreview();
    });

    $('#btnPreviewNext').on('click', function() {
        previewIndex++;
        renderLivePreview();
    });

    // Dukungan geser (drag / swipe) pada area Live Preview
    (function() {
        const vp = document.getElementById('livePreviewViewport');
        if (!vp) return;
        let startX = null;
        vp.addEventListener('pointerdown', function(e) { startX = e.clientX; });
        vp.addEventListener('pointerup', function(e) {
            if (startX === null) return;
            const diff = e.clientX - startX;
            startX = null;
            if (Math.abs(diff) > 30) {
                previewIndex += (diff < 0 ? 1 : -1);
                renderLivePreview();
            }
        });
    })();

    $('#btnResetNamePlateSetting').on('click', function() {
        $('#variantSelect').val('1');
        $('#paperSizeSelect').val('a4');
        $('#paperOrientationSelect').val('portrait');
        $('#paperWidthInput').val('21.0');
        $('#paperHeightInput').val('29.7');
        $('#labelWidthInput').val('10.0');
        $('#labelHeightInput').val('3.8');
        $('#fotoWidthInput').val('2.3');
        $('#fotoHeightInput').val('3.0');
        updateSettingsUI();
    });

    // === MODE TAB: NAME PLATE vs CETAK PAS FOTO ===
    const pfSettingKey = 'pasfoto_print_settings_v1';
    const printModeKey = 'nameplate_print_mode_v1';
    let activePrintMode = localStorage.getItem(printModeKey) || 'nameplate';

    function syncPrintModeButtons() {
        const isPasFoto = (activePrintMode === 'pasfoto');
        $('#btnResetNamePlateSetting').toggle(!isPasFoto);
        $('#btnResetPasFotoSetting').toggle(isPasFoto);

        $('.btn-print-all-nameplate').each(function() {
            const $btn = $(this);
            const html = $btn.html();
            if (isPasFoto) {
                $btn.html(html.replace('Cetak Semua Name Plate', 'Cetak Semua Pas Foto'));
            } else {
                $btn.html(html.replace('Cetak Semua Pas Foto', 'Cetak Semua Name Plate'));
            }
        });
        $('.btn-print-selected-nameplate').each(function() {
            const $btn = $(this);
            $btn.html(isPasFoto ? '<i class="fas fa-check-square"></i> Cetak Pas Foto Terpilih' : '<i class="fas fa-check-square"></i> Cetak Terpilih');
        });
    }

    function getPasFotoSettings() {
        let presets = $('#pfPresetSelect').val();
        if (!Array.isArray(presets) || presets.length === 0) {
            presets = ['3x4'];
        }
        const presetDims = { '2x3': [2.0, 3.0], '3x4': [3.0, 4.0], '4x6': [4.0, 6.0] };
        const customW = Math.max(1.5, Math.min(15.0, parseFloat($('#pfPhotoWidthInput').val()) || 3.0));
        const customH = Math.max(2.0, Math.min(20.0, parseFloat($('#pfPhotoHeightInput').val()) || 4.0));

        const paper = $('#pfPaperSizeSelect').val() || 'a4';
        const orientation = $('#pfOrientationSelect').val() || 'portrait';
        const paperMap = { a4: [21.0, 29.7], folio: [21.5, 33.0], letter: [21.59, 27.94], '4r': [10.2, 15.2] };
        const basePaper = paper === 'custom'
            ? [parseFloat($('#pfPaperWidthInput').val()) || 21.0, parseFloat($('#pfPaperHeightInput').val()) || 29.7]
            : (paperMap[paper] || paperMap.a4);
        const effW = orientation === 'landscape' ? basePaper[1] : basePaper[0];
        const effH = orientation === 'landscape' ? basePaper[0] : basePaper[1];

        const qty = Math.max(1, Math.min(60, parseInt($('#pfQtyInput').val(), 10) || 4));
        const gapMm = Math.max(1.0, Math.min(15.0, parseFloat($('#pfGapInput').val()) || 3.0));
        const gapCm = gapMm / 10.0;
        const showCutLine = $('#pfShowCutLine').is(':checked');
        const showNameLabel = $('#pfShowNameLabel').is(':checked');
        const captionCm = showNameLabel ? 0.42 : 0.0;

        const sizeList = presets.map(function(key) {
            const dims = presetDims[key] || [customW, customH];
            const w = dims[0];
            const h = dims[1];
            const cols = Math.max(1, Math.floor((Math.max(1, effW - 0.8) + gapCm) / (w + gapCm)));
            const rows = Math.max(1, Math.floor((Math.max(1, effH - 1.0) + gapCm) / (h + captionCm + gapCm)));
            return { key: key, w: w, h: h, cols: cols, rows: rows };
        });

        return {
            presets: presets,
            presetsStr: presets.join(','),
            sizeList: sizeList,
            photoWidth: customW,
            photoHeight: customH,
            qty: qty,
            paper: paper,
            orientation: orientation,
            paperWidth: basePaper[0],
            paperHeight: basePaper[1],
            effPaperW: effW,
            gapMm: gapMm,
            showCutLine: showCutLine ? 1 : 0,
            showNameLabel: showNameLabel ? 1 : 0
        };
    }

    function buildPasFotoQueryString() {
        const s = getPasFotoSettings();
        return $.param({
            photo_presets: s.presetsStr,
            photo_width: s.photoWidth,
            photo_height: s.photoHeight,
            qty: s.qty,
            paper: s.paper,
            orientation: s.orientation,
            paper_width: s.paperWidth,
            paper_height: s.paperHeight,
            gap_mm: s.gapMm,
            show_cut_line: s.showCutLine,
            show_name_label: s.showNameLabel
        });
    }

    function renderPasFotoRowPreview() {
        const s = getPasFotoSettings();
        const list = (activeKelasId && previewDataByKelas[activeKelasId]) ? previewDataByKelas[activeKelasId] : [];
        const total = list.length;
        const idx = total > 0 ? Math.min(previewIndex, total - 1) : 0;
        const item = total > 0 ? list[idx] : { nama: 'Nama Santri', fotoUrl: '' };

        $('#pfPreviewCounter').text(total > 0 ? ((idx + 1) + ' / ' + total) : '0 / 0');
        const dimLabels = s.sizeList.map(function(sz) { return sz.w.toFixed(1) + '\u00d7' + sz.h.toFixed(1); }).join(', ');
        $('#pfPreviewDimText').text(dimLabels + ' cm | ' + s.paper.toUpperCase());

        if (s.sizeList.length === 1) {
            const sz0 = s.sizeList[0];
            $('#pfLayoutEstimateInfo').html(
                'Estimasi: <strong>' + sz0.cols + ' kolom \u00d7 ' + sz0.rows + ' baris = ' + (sz0.cols * sz0.rows) + ' foto</strong> / lembar' +
                ' <span class="text-muted">(cetak ' + s.qty + ' pcs/santri)</span>'
            );
        } else {
            $('#pfLayoutEstimateInfo').html(
                'Multi-Ukuran: <strong>' + dimLabels + ' cm</strong>' +
                ' <span class="text-muted">(' + s.qty + ' pcs/ukuran/santri)</span>'
            );
        }

        const paperPxW = Math.min(340, Math.max(190, Math.round(s.effPaperW * 12)));
        const pxPerCm = (paperPxW - 16) / Math.max(1, s.effPaperW - 0.8);
        const gapPx = Math.max(2, Math.round((s.gapMm / 10) * pxPerCm));
        const borderCss = s.showCutLine ? '1px dashed #94a3b8' : '1px solid #e2e8f0';

        let rowHtml = '<div style="display:inline-block;width:' + paperPxW + 'px;padding:8px;border:1px solid #cbd5e1;border-radius:4px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,0.06);">';
        s.sizeList.forEach(function(sz, gIdx) {
            const boxW = Math.max(18, Math.round(sz.w * pxPerCm));
            const boxH = Math.max(24, Math.round(sz.h * pxPerCm));
            rowHtml += '<div style="' + (gIdx > 0 ? 'margin-top:8px;padding-top:6px;border-top:1px dotted #e2e8f0;' : '') + '">';
            rowHtml += '<div style="font-size:10px;color:#64748b;margin-bottom:5px;text-align:left;">Ukuran <strong>' + sz.w.toFixed(1) + '\u00d7' + sz.h.toFixed(1) + ' cm</strong> (' + sz.cols + ' foto/baris):</div>';
            rowHtml += '<div style="display:flex;justify-content:center;gap:' + gapPx + 'px;flex-wrap:nowrap;">';

            for (let c = 0; c < sz.cols; c++) {
                const isDimmed = (c >= s.qty);
                rowHtml += '<div style="width:' + boxW + 'px;flex:0 0 auto;opacity:' + (isDimmed ? '0.28' : '1') + ';">';
                rowHtml += '<div style="width:' + boxW + 'px;height:' + boxH + 'px;border:' + borderCss + ';overflow:hidden;background:#f1f5f9;display:flex;align-items:center;justify-content:center;">';
                if (item.fotoUrl) {
                    rowHtml += '<img src="' + item.fotoUrl + '" style="width:100%;height:100%;object-fit:cover;object-position:center 25%;display:block;">';
                } else {
                    rowHtml += '<span style="font-size:9px;color:#94a3b8;">Foto</span>';
                }
                rowHtml += '</div>';
                if (s.showNameLabel) {
                    rowHtml += '<div style="font-size:8px;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">' + $('<div>').text(item.nama || 'Santri').html() + '</div>';
                }
                rowHtml += '</div>';
            }
            rowHtml += '</div></div>';
        });
        rowHtml += '</div>';
        $('#pfLivePreviewRow').html(rowHtml);
    }

    function updatePasFotoSettingsUI() {
        const presets = $('#pfPresetSelect').val() || [];
        $('.pf-custom-photo-group').toggle(Array.isArray(presets) && presets.indexOf('custom') !== -1);
        const paper = $('#pfPaperSizeSelect').val();
        $('.pf-custom-paper-group').toggle(paper === 'custom');

        const s = getPasFotoSettings();
        localStorage.setItem(pfSettingKey, JSON.stringify({
            presets: s.presets,
            photoWidth: s.photoWidth,
            photoHeight: s.photoHeight,
            qty: s.qty,
            paper: s.paper,
            orientation: s.orientation,
            paperWidth: s.paperWidth,
            paperHeight: s.paperHeight,
            gapMm: s.gapMm,
            showCutLine: s.showCutLine === 1,
            showNameLabel: s.showNameLabel === 1
        }));
        renderPasFotoRowPreview();
    }

    (function initPasFotoSettings() {
        if ($.fn.select2) {
            $('#pfPresetSelect').select2({
                theme: 'bootstrap4',
                width: '100%',
                closeOnSelect: false,
                placeholder: 'Pilih ukuran (bisa lebih dari satu)'
            });
        }
        try {
            const saved = JSON.parse(localStorage.getItem(pfSettingKey) || 'null');
            if (saved) {
                if (Array.isArray(saved.presets) && saved.presets.length > 0) {
                    $('#pfPresetSelect').val(saved.presets).trigger('change.select2');
                } else if (saved.preset) {
                    $('#pfPresetSelect').val([saved.preset]).trigger('change.select2');
                }
                if (saved.photoWidth) $('#pfPhotoWidthInput').val(saved.photoWidth);
                if (saved.photoHeight) $('#pfPhotoHeightInput').val(saved.photoHeight);
                if (saved.qty) $('#pfQtyInput').val(saved.qty);
                if (saved.paper) $('#pfPaperSizeSelect').val(saved.paper);
                if (saved.orientation) $('#pfOrientationSelect').val(saved.orientation);
                if (saved.paperWidth) $('#pfPaperWidthInput').val(saved.paperWidth);
                if (saved.paperHeight) $('#pfPaperHeightInput').val(saved.paperHeight);
                if (saved.gapMm) $('#pfGapInput').val(saved.gapMm);
                if (typeof saved.showCutLine === 'boolean') $('#pfShowCutLine').prop('checked', saved.showCutLine);
                if (typeof saved.showNameLabel === 'boolean') $('#pfShowNameLabel').prop('checked', saved.showNameLabel);
            }
        } catch (e) {}
        updatePasFotoSettingsUI();

        if (activePrintMode === 'pasfoto') {
            $('#tab-mode-pasfoto').tab('show');
        }
        syncPrintModeButtons();
    })();

    $('#printModeTabs a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
        activePrintMode = $(e.target).data('mode') || 'nameplate';
        localStorage.setItem(printModeKey, activePrintMode);
        syncPrintModeButtons();
        if (activePrintMode === 'pasfoto') {
            renderPasFotoRowPreview();
        } else {
            renderLivePreview();
        }
    });

    $(document).on('input change', '.pf-setting-input', updatePasFotoSettingsUI);

    $(document).on('click', '.pf-qty-quick', function() {
        $('#pfQtyInput').val($(this).data('qty'));
        updatePasFotoSettingsUI();
    });

    $('#pfBtnPreviewPrev').on('click', function() {
        const list = (activeKelasId && previewDataByKelas[activeKelasId]) ? previewDataByKelas[activeKelasId] : [];
        if (list.length === 0) return;
        previewIndex = (previewIndex - 1 + list.length) % list.length;
        renderPasFotoRowPreview();
    });

    $('#pfBtnPreviewNext').on('click', function() {
        const list = (activeKelasId && previewDataByKelas[activeKelasId]) ? previewDataByKelas[activeKelasId] : [];
        if (list.length === 0) return;
        previewIndex = (previewIndex + 1) % list.length;
        renderPasFotoRowPreview();
    });

    $('#btnResetPasFotoSetting').on('click', function() {
        $('#pfPresetSelect').val(['3x4']).trigger('change.select2');
        $('#pfPhotoWidthInput').val('3.0');
        $('#pfPhotoHeightInput').val('4.0');
        $('#pfQtyInput').val('4');
        $('#pfPaperSizeSelect').val('a4');
        $('#pfOrientationSelect').val('portrait');
        $('#pfPaperWidthInput').val('21.0');
        $('#pfPaperHeightInput').val('29.7');
        $('#pfGapInput').val('3');
        $('#pfShowCutLine').prop('checked', true);
        $('#pfShowNameLabel').prop('checked', false);
        updatePasFotoSettingsUI();
    });

    $(document).on('change', '.check-all-np', function() {
        const kelasId = $(this).data('kelas');
        $('.check-item-np-' + kelasId).prop('checked', $(this).is(':checked'));
    });

    $(document).on('click', '.btn-print-single-np', function(e) {
        e.preventDefault();
        const idSantri = $(this).data('id');
        if (activePrintMode === 'pasfoto') {
            const url = '<?= base_url('backend/santri/generatePDFPasFoto') ?>/' + encodeURIComponent(idSantri) + '?' + buildPasFotoQueryString();
            window.open(url, '_blank');
            return;
        }
        const url = '<?= base_url('backend/santri/generatePDFNamePlate') ?>/' + encodeURIComponent(idSantri) + '?' + buildSettingsQueryString();
        window.open(url, '_blank');
    });

    $(document).on('click', '.btn-print-all-nameplate', function() {
        const idTpq = $(this).data('tpq') || '';
        const idKelas = $(this).data('kelas') || '';
        if (activePrintMode === 'pasfoto') {
            const url = '<?= base_url('backend/santri/generatePDFAllPasFoto') ?>?filterIdTpq=' + encodeURIComponent(idTpq) + '&filterIdKelas=' + encodeURIComponent(idKelas) + '&' + buildPasFotoQueryString();
            window.open(url, '_blank');
            return;
        }
        const url = '<?= base_url('backend/santri/generatePDFAllNamePlate') ?>?filterIdTpq=' + encodeURIComponent(idTpq) + '&filterIdKelas=' + encodeURIComponent(idKelas) + '&' + buildSettingsQueryString();
        window.open(url, '_blank');
    });

    $(document).on('click', '.btn-print-selected-nameplate', function() {
        const kelasId = $(this).data('kelas');
        const ids = [];
        $('.check-item-np-' + kelasId + ':checked').each(function() {
            ids.push($(this).val());
        });

        if (ids.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Belum ada santri dipilih',
                text: 'Centang minimal satu santri terlebih dahulu untuk dicetak.'
            });
            return;
        }

        if (activePrintMode === 'pasfoto') {
            const s = getPasFotoSettings();
            $('#pfSelectedSantriIds').val(ids.join(','));
            $('#pfSelectedPreset').val(s.presetsStr);
            $('#pfSelectedPhotoWidth').val(s.photoWidth);
            $('#pfSelectedPhotoHeight').val(s.photoHeight);
            $('#pfSelectedQty').val(s.qty);
            $('#pfSelectedPaperSize').val(s.paper);
            $('#pfSelectedOrientation').val(s.orientation);
            $('#pfSelectedPaperWidth').val(s.paperWidth);
            $('#pfSelectedPaperHeight').val(s.paperHeight);
            $('#pfSelectedGapMm').val(s.gapMm);
            $('#pfSelectedShowCutLine').val(s.showCutLine);
            $('#pfSelectedShowNameLabel').val(s.showNameLabel);
            $('#formSelectedPasFoto').submit();
            return;
        }

        const s = getPrintSettings();
        $('#selectedSantriIds').val(ids.join(','));
        $('#selectedPaperSize').val(s.paper);
        $('#selectedOrientation').val(s.orientation);
        $('#selectedPaperWidth').val(s.paperWidth);
        $('#selectedPaperHeight').val(s.paperHeight);
        $('#selectedLabelWidth').val(s.labelWidth);
        $('#selectedLabelHeight').val(s.labelHeight);
        $('#selectedFotoWidth').val(s.fotoWidth);
        $('#selectedFotoHeight').val(s.fotoHeight);
        $('#selectedVariant').val(s.variant);
        $('#formSelectedNamePlate').submit();
    });
</script>
<?= $this->endSection(); ?>
