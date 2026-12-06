<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Card Informasi Alur Proses -->
            <div class="card card-info collapsed-card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-info-circle"></i> Panduan Alur Proses Kriteria Catatan Raport
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <h5 class="mb-3"><i class="fas fa-list-ol text-primary"></i> Alur Proses:</h5>
                            <ol class="mb-4">
                                <li class="mb-2">
                                    <strong>Filter Data:</strong> Gunakan filter di atas tabel untuk menyaring data kriteria berdasarkan:
                                    <ul class="mt-2">
                                        <li><strong>TPQ:</strong> Pilih TPQ tertentu atau "Semua TPQ" (untuk Admin/Operator)</li>
                                        <li><strong>Tahun Ajaran:</strong> Pilih tahun ajaran tertentu atau "Semua Tahun Ajaran"</li>
                                        <li><strong>Kelas:</strong> Pilih kelas tertentu atau "Semua Kelas"</li>
                                    </ul>
                                    Klik tombol <span class="badge badge-info"><i class="fas fa-filter"></i> Filter</span> untuk menerapkan filter.
                                </li>
                                <li class="mb-2">
                                    <strong>Tambah Kriteria Baru:</strong> Klik tombol <span class="badge badge-primary"><i class="fas fa-plus"></i> Tambah Baru</span> 
                                    (hanya untuk Admin/Operator) untuk menambahkan kriteria catatan baru. Isi form dengan:
                                    <ul class="mt-2">
                                        <li>Nilai Huruf (A, B, C, D)</li>
                                        <li>Nilai Min dan Max (opsional)</li>
                                        <li>Catatan (wajib)</li>
                                        <li>Status (Aktif/Tidak Aktif)</li>
                                        <li>ID TPQ, Tahun Ajaran, dan Kelas</li>
                                    </ul>
                                </li>
                                <li class="mb-2">
                                    <strong>Duplikasi dari Default:</strong> Untuk non-admin, gunakan tombol <span class="badge badge-info"><i class="fas fa-copy"></i> Duplikasi</span> 
                                    pada baris dengan ID TPQ "default" untuk menyalin konfigurasi ke TPQ/Kelas Anda. 
                                    Anda dapat mengubah catatan sebelum menduplikasi.
                                </li>
                                <li class="mb-2">
                                    <strong>Edit Kriteria:</strong> Klik tombol <span class="badge badge-warning"><i class="fas fa-edit"></i> Edit</span> 
                                    pada baris data untuk mengubah kriteria. 
                                    <strong>Catatan:</strong> ID TPQ, Tahun Ajaran, dan Kelas tidak dapat diubah setelah dibuat.
                                </li>
                                <li class="mb-2">
                                    <strong>Hapus Kriteria:</strong> Klik tombol <span class="badge badge-danger"><i class="fas fa-trash"></i> Hapus</span> 
                                    untuk menghapus kriteria. <strong>Perhatian:</strong> Kriteria dengan ID TPQ "default" hanya dapat dihapus oleh Admin.
                                </li>
                            </ol>

                            <div class="alert alert-info mb-0">
                                <h5 class="alert-heading"><i class="fas fa-lightbulb"></i> Tips:</h5>
                                <ul class="mb-0">
                                    <li><strong>Hierarki Prioritas:</strong> Sistem akan memilih catatan berdasarkan prioritas: <strong>Spesifik Kelas</strong> → <strong>Spesifik TPQ</strong> → <strong>Umum (default)</strong></li>
                                    <li><strong>Template Default:</strong> Kriteria dengan ID TPQ "default" berfungsi sebagai template yang dapat diduplikasi ke TPQ/Kelas lain.</li>
                                    <li><strong>Non-Admin:</strong> Guru Kelas/Wali Kelas tidak dapat menambah kriteria baru, hanya dapat menduplikasi dari default ke TPQ/Kelas mereka.</li>
                                    <li><strong>Filter TPQ:</strong> Untuk Guru Kelas/Wali Kelas, filter TPQ terkunci ke TPQ mereka sendiri dan tidak dapat diubah.</li>
                                    <li><strong>Status Aktif:</strong> Hanya kriteria dengan status "Aktif" yang akan digunakan saat generate catatan raport.</li>
                                    <li><strong>Kosongkan Tahun Ajaran/Kelas:</strong> Jika dikosongkan (NULL), kriteria akan berlaku untuk semua tahun ajaran/kelas.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-primary card-outline card-outline-tabs">
                <div class="card-header p-0 border-bottom-0 d-flex flex-wrap justify-content-between align-items-center">
                    <ul class="nav nav-tabs" id="skalaCatatanTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tab-skala-link" data-toggle="pill" href="#tab-skala" role="tab">
                                <i class="fas fa-sliders-h mr-1"></i> 1. Skala Nilai &amp; Huruf
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-input-link" data-toggle="pill" href="#tab-input-huruf" role="tab">
                                <i class="fas fa-keyboard mr-1"></i> 2. Input Nilai Cepat (Huruf)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-catatan-link" data-toggle="pill" href="#tab-catatan" role="tab">
                                <i class="fas fa-clipboard-list mr-1"></i> 3. Template Catatan per Huruf
                                <?php if (!empty($missingCatatanHuruf)): ?>
                                    <span class="badge badge-warning ml-1"><?= count($missingCatatanHuruf) ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    </ul>
                    <div class="px-3 py-2 ml-auto">
                        <?php
                        $isAdminUser = ($isAdmin ?? false) || ($isOperator ?? false) || ($currentIdTpq === '0' || $currentIdTpq === 0 || empty($currentIdTpq));
                        $canEditSkalaFlag = !empty($canEditSkala);
                        ?>
                        <?php if (!$canEditSkalaFlag): ?>
                            <span class="badge badge-secondary"><i class="fas fa-lock mr-1"></i> Skala: Mode Lihat Saja (Read-Only)</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (session()->getFlashdata('message')) : ?>
                        <div class="alert alert-success">
                            <?= session()->getFlashdata('message') ?>
                        </div>
                    <?php endif; ?>

                    <div class="tab-content" id="skalaCatatanTabContent">
                        <!-- ==================== TAB 1: SKALA NILAI & HURUF ==================== -->
                        <div class="tab-pane fade show active" id="tab-skala" role="tabpanel">
                            <?php
                            if ($skalaTpq === 'default') {
                                $skalaScopeLabel = 'Template Default';
                            } else {
                                $namaTpqFound = '';
                                foreach (($listTpq ?? []) as $tpqItem) {
                                    $tId = is_array($tpqItem) ? ($tpqItem['IdTpq'] ?? '') : ($tpqItem->IdTpq ?? '');
                                    if ((string)$tId === (string)$skalaTpq) {
                                        $namaTpqFound = is_array($tpqItem) ? ($tpqItem['NamaTpq'] ?? '') : ($tpqItem->NamaTpq ?? '');
                                        break;
                                    }
                                }
                                $skalaScopeLabel = $namaTpqFound !== ''
                                    ? ($namaTpqFound . ' (' . $skalaTpq . ')')
                                    : ('TPQ ' . $skalaTpq);
                            }
                            if (!empty($skalaKelas)) {
                                $namaKelasFound = $skalaKelas;
                                foreach (($allKelasTpq ?? $listKelas ?? []) as $klsItem) {
                                    $kId = is_array($klsItem) ? ($klsItem['IdKelas'] ?? '') : ($klsItem->IdKelas ?? '');
                                    if ((string)$kId === (string)$skalaKelas) {
                                        $namaKelasFound = is_array($klsItem) ? ($klsItem['NamaKelas'] ?? $skalaKelas) : ($klsItem->NamaKelas ?? $skalaKelas);
                                        break;
                                    }
                                }
                                $skalaScopeLabel .= ' / Kelas ' . $namaKelasFound;
                            }
                            $canEditThisSkala = $canEditSkalaFlag && ($skalaTpq !== 'default' || ($isAdmin ?? false));
                            ?>
                            <div class="alert <?= $isSkalaExact ? 'alert-light border' : 'alert-info' ?> py-2 px-3 mb-3 text-sm">
                                <i class="fas fa-layer-group mr-1 text-primary"></i>
                                <?php if ($isSkalaExact): ?>
                                    <strong>Cakupan Skala Aktif:</strong> <?= esc($skalaScopeLabel) ?>
                                    <span class="badge badge-success ml-1">Skala Khusus Tersimpan</span>
                                <?php else: ?>
                                    <strong>Cakupan Skala Aktif:</strong> <?= !empty($skalaKelas) ? 'Mengacu ke Skala TPQ / Template Default' : 'Template Default' ?>
                                    <span class="ml-1">(<strong><?= esc($skalaScopeLabel) ?></strong> belum memiliki skala khusus, sehingga masih mengacu ke aturan induk/default. Klik <strong>Simpan Skala &amp; Batas Input</strong> untuk menyimpan aturan khusus cakupan ini.)</span>
                                <?php endif; ?>
                            </div>

                            <!-- Batas Input Min/Max + Preset -->
                            <div class="row align-items-end mb-3">
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="text-sm font-weight-bold" for="skalaMinInput">Batas Nilai Min (Input):</label>
                                    <input type="number" class="form-control form-control-sm" id="skalaMinInput" value="<?= (int)($settingMin ?? 0) ?>" min="0" max="99" <?= $canEditThisSkala ? '' : 'disabled' ?>>
                                </div>
                                <div class="col-md-2 col-6 mb-2">
                                    <label class="text-sm font-weight-bold" for="skalaMaxInput">Batas Nilai Max (Input):</label>
                                    <input type="number" class="form-control form-control-sm" id="skalaMaxInput" value="<?= (int)($settingMax ?? 100) ?>" min="1" max="100" <?= $canEditThisSkala ? '' : 'disabled' ?>>
                                </div>
                                <div class="col-md-8 mb-2">
                                    <?php if ($canEditThisSkala): ?>
                                        <label class="text-sm font-weight-bold d-block">Preset Cepat:</label>
                                        <div class="btn-group btn-group-sm flex-wrap" role="group">
                                            <button type="button" class="btn btn-outline-secondary" onclick="applyPresetStandar()"><i class="fas fa-magic mr-1"></i> Standar (90/80/70/60 + E)</button>
                                            <button type="button" class="btn btn-outline-info" onclick="applyPresetKkm()"><i class="fas fa-calculator mr-1"></i> Hitung Otomatis dari KKM</button>
                                            <?php if ($skalaTpq !== 'default'): ?>
                                                <button type="button" class="btn btn-outline-primary" onclick="salinSkalaDariDefault()"><i class="fas fa-copy mr-1"></i> Salin dari Default</button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline-success" onclick="tambahBarisSkala()"><i class="fas fa-plus mr-1"></i> Tambah Baris Huruf</button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-2" id="tableSkalaEditor">
                                    <thead class="thead-light">
                                        <tr>
                                            <th width="5%" class="text-center">#</th>
                                            <th width="11%">Huruf</th>
                                            <th width="16%">Predikat</th>
                                            <th width="19%">Batas Bawah</th>
                                            <th width="19%">Batas Atas</th>
                                            <th width="12%">Nilai Input Cepat</th>
                                            <th width="18%">Arti (Otomatis)</th>
                                            <?php if ($canEditThisSkala): ?>
                                                <th width="10%" class="text-center">Aksi</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodySkalaEditor"></tbody>
                                </table>
                            </div>

                            <div id="skalaValidationBox" class="mb-3" style="display: none;"></div>

                            <!-- Uji Angka & Pratinjau Dropdown Input Cepat -->
                            <div class="row mt-3">
                                <div class="col-md-7 mb-2">
                                    <div class="card border shadow-none mb-0">
                                        <div class="card-body py-2 px-3">
                                            <label class="text-sm font-weight-bold mb-1"><i class="fas fa-flask text-warning mr-1"></i> Uji Angka Live:</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.1" class="form-control" id="inputUjiSkala" value="75.5" placeholder="Ketik nilai (misal 75, 75.5, 80)">
                                                <div class="input-group-append">
                                                    <span class="input-group-text bg-white" id="outputUjiSkala">-</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-5 mb-2">
                                    <div class="card border shadow-none mb-0">
                                        <div class="card-body py-2 px-3">
                                            <label class="text-sm font-weight-bold mb-1"><i class="fas fa-caret-square-down text-info mr-1"></i> Pratinjau Dropdown Input Cepat:</label>
                                            <select class="form-control form-control-sm" id="previewDropdownCepat"></select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php if ($canEditThisSkala): ?>
                                <div class="mt-3 text-right">
                                    <button type="button" class="btn btn-primary font-weight-bold" id="btnSimpanSkala" onclick="simpanSkalaNilaiHuruf()">
                                        <i class="fas fa-save mr-1"></i> Simpan Skala &amp; Batas Input
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- ==================== TAB 2: INPUT NILAI CEPAT & BATAS MIN/MAX ==================== -->
                        <div class="tab-pane fade" id="tab-input-huruf" role="tabpanel">
                            <?php if ($skalaTpq === 'default'): ?>
                                <div class="alert alert-warning text-sm">
                                    <i class="fas fa-info-circle mr-1"></i> Pilih TPQ spesifik pada filter di Tab 3 (Template Catatan) untuk mengatur kelas pemakai input huruf TPQ tertentu, atau atur template default di bawah ini.
                                </div>
                            <?php endif; ?>

                            <div class="card border shadow-none mb-3">
                                <div class="card-header bg-light py-2">
                                    <strong><i class="fas fa-toggle-on mr-1 text-primary"></i> Mode Input Nilai Cepat (Huruf)</strong>
                                </div>
                                <div class="card-body">
                                    <div class="custom-control custom-switch mb-2">
                                        <input type="checkbox" class="custom-control-input" id="chkInputHurufAktif" <?= !empty($settingAlphabetOn) ? 'checked' : '' ?> <?= $canEditSkalaFlag ? '' : 'disabled' ?>>
                                        <label class="custom-control-label font-weight-bold" for="chkInputHurufAktif">
                                            Aktifkan Input Nilai Berupa Huruf (<code>Nilai_Alphabet</code>)
                                        </label>
                                    </div>
                                    <p class="text-xs text-muted mb-3">
                                        Jika diaktifkan, guru pada kelas yang dipilih di bawah akan menginput nilai menggunakan <strong>dropdown huruf</strong> (misal <code>A (90)</code>) agar lebih cepat, bukan mengetik angka satu per satu. Nilai yang tersimpan ke database tetap berupa angka sesuai kolom <strong>Nilai Input Cepat</strong> pada <strong>Tab 1</strong>.
                                    </p>

                                    <div id="boxAlphabetOffInfo" class="alert alert-secondary py-2 px-3 mb-3 text-xs" style="<?= !empty($settingAlphabetOn) ? 'display:none;' : '' ?>">
                                        <i class="fas fa-keyboard mr-1"></i>
                                        Saat ini mode input huruf <strong>nonaktif</strong>. Seluruh kelas menggunakan input nilai angka numerik biasa (mengikuti batas Min–Max pada Tab 1).
                                    </div>

                                    <div id="boxAlphabetKelasSelect" style="<?= !empty($settingAlphabetOn) ? '' : 'display:none;' ?>">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
                                            <label class="text-sm font-weight-bold mb-0">Pilih Kelas yang Memakai Input Huruf (<code>Nilai_Alphabet_Kelas</code>):</label>
                                            <?php if ($canEditSkalaFlag && !empty($allKelasTpq)): ?>
                                                <div class="btn-group btn-group-xs">
                                                    <button type="button" class="btn btn-outline-primary btn-xs" onclick="$('.chk-alphabet-kelas').prop('checked', true)">Pilih Semua</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-xs" onclick="$('.chk-alphabet-kelas').prop('checked', false)">Kosongkan</button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted d-block mb-2">
                                            Kelas yang <strong>dicentang</strong> memakai dropdown huruf di Input Nilai dan menampilkan huruf pada Detail Nilai/Export; kelas yang tidak dicentang tetap memakai angka biasa.
                                        </small>
                                        <div class="border rounded p-2 mb-3" style="max-height: 220px; overflow-y: auto;">
                                            <?php if (empty($allKelasTpq)): ?>
                                                <small class="text-muted">Tidak ada daftar kelas tersedia.</small>
                                            <?php else: ?>
                                                <?php foreach ($allKelasTpq as $ak):
                                                    $chkK = in_array((string)$ak['IdKelas'], $settingAlphabetKelas ?? [], true) ? 'checked' : '';
                                                ?>
                                                    <div class="custom-control custom-checkbox mb-1">
                                                        <input type="checkbox" class="custom-control-input chk-alphabet-kelas" id="chkAlphKls_<?= (int)$ak['IdKelas'] ?>" value="<?= (int)$ak['IdKelas'] ?>" <?= $chkK ?> <?= $canEditSkalaFlag ? '' : 'disabled' ?>>
                                                        <label class="custom-control-label text-sm" for="chkAlphKls_<?= (int)$ak['IdKelas'] ?>">
                                                            <?= esc($ak['NamaKelas']) ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="alert alert-info py-2 px-3 mb-0 text-xs">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        <strong>Alur Terpadu:</strong> Rentang nilai, batas input <code>Min</code>/<code>Max</code>, dan angka yang tersimpan saat guru memilih huruf seluruhnya diatur pada <strong>Tab 1 (Skala Nilai &amp; Huruf)</strong>.
                                    </div>
                                </div>
                            </div>

                            <?php if ($canEditSkalaFlag): ?>
                                <div class="text-right">
                                    <button type="button" class="btn btn-primary font-weight-bold" id="btnSimpanInputHuruf" onclick="simpanPengaturanInputHuruf()">
                                        <i class="fas fa-save mr-1"></i> Simpan Pengaturan Input Cepat
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- ==================== TAB 3: TEMPLATE CATATAN PER HURUF ==================== -->
                        <div class="tab-pane fade" id="tab-catatan" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0 font-weight-bold">Template Catatan Raport per Huruf</h5>
                                <?php if ($isAdminUser) : ?>
                                    <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalAddKriteria">
                                        <i class="fas fa-plus"></i> Tambah Baru
                                    </button>
                                <?php else : ?>
                                    <span class="badge badge-info">
                                        <i class="fas fa-info-circle"></i> Gunakan tombol duplikasi untuk menerapkan konfigurasi ke TPQ/Kelas Anda
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($missingCatatanHuruf)): ?>
                                <div class="alert alert-warning py-2 px-3 text-sm">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                    <strong>Peringatan:</strong> Huruf berikut pada skala aktif belum memiliki template catatan:
                                    <strong><?= esc(implode(', ', $missingCatatanHuruf)) ?></strong>.
                                </div>
                            <?php endif; ?>

                    <!-- Filter Section -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label>Filter TPQ:</label>
                            <select class="form-control" id="filterIdTpq" <?= ($isRestrictedUser ?? false) ? 'disabled' : '' ?>>
                                <option value="">-- Semua TPQ --</option>
                                <?php if ($isAdminUser) : ?>
                                    <option value="default" <?= $currentIdTpq === 'default' ? 'selected' : '' ?>>default (Template Default)</option>
                                    <option value="0" <?= $currentIdTpq === '0' ? 'selected' : '' ?>>0 (Admin)</option>
                                <?php endif; ?>
                                <?php if (!empty($listTpq)) : ?>
                                    <?php foreach ($listTpq as $tpq) : ?>
                                        <option value="<?= $tpq['IdTpq'] ?>" <?= $currentIdTpq == $tpq['IdTpq'] ? 'selected' : '' ?>>
                                            <?= $tpq['IdTpq'] ?> - <?= $tpq['NamaTpq'] ?? $tpq['IdTpq'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <?php if ($isRestrictedUser ?? false) : ?>
                                <input type="hidden" id="filterIdTpqHidden" value="<?= $currentIdTpq ?>">
                                <small class="form-text text-muted">
                                    <i class="fas fa-lock"></i> TPQ Anda: <strong><?= $currentIdTpq ?></strong> (tidak dapat diubah)
                                </small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <label>Filter Tahun Ajaran:</label>
                            <select class="form-control" id="filterIdTahunAjaran">
                                <option value="">-- Semua Tahun Ajaran --</option>
                                <?php if (!empty($listTahunAjaran)) : ?>
                                    <?php foreach ($listTahunAjaran as $ta) : ?>
                                        <option value="<?= $ta['IdTahunAjaran'] ?>" <?= $currentTahunAjaran == $ta['IdTahunAjaran'] ? 'selected' : '' ?>>
                                            <?= convertTahunAjaran($ta['IdTahunAjaran']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>Filter Kelas:</label>
                            <select class="form-control" id="filterIdKelas">
                                <option value="">-- Semua Kelas --</option>
                                <?php if (!empty($listKelas)) : ?>
                                    <?php foreach ($listKelas as $kelas) : ?>
                                        <option value="<?= $kelas['IdKelas'] ?>" <?= $currentIdKelas == $kelas['IdKelas'] ? 'selected' : '' ?>>
                                            <?= $kelas['NamaKelas'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label>&nbsp;</label>
                            <button type="button" class="btn btn-info btn-block" id="btnFilter">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                        </div>
                    </div>

                    <table class="table table-bordered table-striped" id="kriteriaTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nilai Huruf</th>
                                <th>Rentang Nilai (dari Skala)</th>
                                <th>ID TPQ</th>
                                <th>Tahun Ajaran</th>
                                <th>Kelas</th>
                                <th>Status</th>
                                <th>Catatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; ?>
                            <?php if (!empty($catatanList)) : ?>
                                <?php foreach ($catatanList as $catatan) :
                                    $ruleRef = $skalaHurufMap[$catatan['NilaiHuruf']] ?? null;
                                    $rentangBadge = $ruleRef
                                        ? ($ruleRef['MinOp'] . ' ' . (float)$ruleRef['NilaiMin'] . ' s/d ' . $ruleRef['MaxOp'] . ' ' . (float)$ruleRef['NilaiMax'])
                                        : 'Tidak ada di skala aktif';
                                ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><span class="badge badge-primary"><?= esc($catatan['NilaiHuruf']) ?></span></td>
                                        <td><span class="badge <?= $ruleRef ? 'badge-light border' : 'badge-warning' ?>"><?= esc($rentangBadge) ?></span></td>
                                        <td><?= $catatan['IdTpq'] ?></td>
                                        <td><?= $catatan['IdTahunAjaran'] ? convertTahunAjaran($catatan['IdTahunAjaran']) : 'Semua' ?></td>
                                        <td><?= $catatan['NamaKelas'] ?? ($catatan['IdKelas'] ? $catatan['IdKelas'] : 'Semua') ?></td>
                                        <td>
                                            <span class="badge badge-<?= $catatan['Status'] === 'Aktif' ? 'success' : 'secondary' ?>">
                                                <?= $catatan['Status'] ?>
                                            </span>
                                        </td>
                                        <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($catatan['Catatan']) ?>">
                                            <?= htmlspecialchars(mb_substr($catatan['Catatan'], 0, 100)) ?><?= mb_strlen($catatan['Catatan']) > 100 ? '...' : '' ?>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <?php
                                                // Cek apakah user adalah admin
                                                $isAdmin = ($currentIdTpq === '0' || $currentIdTpq === 0 || empty($currentIdTpq));

                                                // Untuk row dengan IdTpq = 'default', hanya admin yang bisa edit/delete
                                                $canEditDelete = ($catatan['IdTpq'] !== 'default') || $isAdmin;
                                                ?>

                                                <?php if ($canEditDelete) : ?>
                                                    <button type="button" class="btn btn-warning btn-sm edit-kriteria-btn"
                                                        data-id="<?= $catatan['id'] ?>"
                                                        data-nilai-huruf="<?= $catatan['NilaiHuruf'] ?>"
                                                        data-nilai-min="<?= $catatan['NilaiMin'] ?>"
                                                        data-nilai-max="<?= $catatan['NilaiMax'] ?>"
                                                        data-catatan="<?= htmlspecialchars($catatan['Catatan']) ?>"
                                                        data-status="<?= $catatan['Status'] ?>"
                                                        data-id-tahun-ajaran="<?= $catatan['IdTahunAjaran'] ?>"
                                                        data-id-tpq="<?= $catatan['IdTpq'] ?>"
                                                        data-id-kelas="<?= $catatan['IdKelas'] ?>"
                                                        title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if ($catatan['IdTpq'] === 'default') : ?>
                                                    <button type="button" class="btn btn-info btn-sm duplicate-kriteria-btn"
                                                        data-id="<?= $catatan['id'] ?>"
                                                        data-nilai-huruf="<?= $catatan['NilaiHuruf'] ?>"
                                                        data-nilai-min="<?= $catatan['NilaiMin'] ?>"
                                                        data-nilai-max="<?= $catatan['NilaiMax'] ?>"
                                                        data-catatan="<?= htmlspecialchars($catatan['Catatan']) ?>"
                                                        data-status="<?= $catatan['Status'] ?>"
                                                        title="Duplikasi">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if ($canEditDelete) : ?>
                                                    <button type="button" class="btn btn-danger btn-sm delete-kriteria-btn"
                                                        data-id="<?= $catatan['id'] ?>"
                                                        data-id-tpq="<?= $catatan['IdTpq'] ?>"
                                                        data-nilai-huruf="<?= $catatan['NilaiHuruf'] ?>"
                                                        title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="9" class="text-center">Tidak ada data kriteria catatan raport</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                        </div><!-- /#tab-catatan -->
                    </div><!-- /.tab-content -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Kriteria Catatan Raport -->
<div class="modal fade" id="modalAddKriteria" tabindex="-1" role="dialog" aria-labelledby="modalAddKriteriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAddKriteriaLabel">Tambah Kriteria Catatan Raport Baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formAddKriteria">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="addNilaiHuruf">Nilai Huruf <span class="text-danger">*</span></label>
                        <select class="form-control" id="addNilaiHuruf" name="NilaiHuruf" required>
                            <option value="">-- Pilih Nilai Huruf --</option>
                            <?php foreach (($skalaRules ?? []) as $sr): ?>
                                <option value="<?= esc($sr['Huruf']) ?>">
                                    <?= esc($sr['Huruf']) ?> (<?= esc($sr['MinOp']) ?> <?= (float)$sr['NilaiMin'] ?> s/d <?= esc($sr['MaxOp']) ?> <?= (float)$sr['NilaiMax'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Rentang nilai otomatis mengikuti Skala Nilai Huruf pada Tab 1.</small>
                    </div>
                    <div class="form-group">
                        <label for="addCatatan">Catatan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="addCatatan" name="Catatan" rows="5" required placeholder="Masukkan catatan untuk raport..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="addStatus">Status</label>
                        <select class="form-control" id="addStatus" name="Status">
                            <option value="Aktif" selected>Aktif</option>
                            <option value="Tidak Aktif">Tidak Aktif</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="addIdTpq">ID TPQ <span class="text-danger">*</span></label>
                        <select class="form-control" id="addIdTpq" name="IdTpq" required>
                            <option value="">-- Pilih ID TPQ --</option>
                            <?php if ($isAdminUser) : ?>
                                <option value="default">default (Template Default)</option>
                                <option value="0">0 (Admin)</option>
                            <?php endif; ?>
                            <?php if (!empty($listTpq)) : ?>
                                <?php foreach ($listTpq as $tpq) : ?>
                                    <option value="<?= $tpq['IdTpq'] ?>"><?= $tpq['IdTpq'] ?> - <?= $tpq['NamaTpq'] ?? $tpq['IdTpq'] ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="addIdTahunAjaran">Tahun Ajaran</label>
                        <select class="form-control" id="addIdTahunAjaran" name="IdTahunAjaran">
                            <option value="">-- Semua Tahun Ajaran (NULL) --</option>
                            <?php if (!empty($listTahunAjaran)) : ?>
                                <?php foreach ($listTahunAjaran as $ta) : ?>
                                    <option value="<?= $ta['IdTahunAjaran'] ?>"><?= convertTahunAjaran($ta['IdTahunAjaran']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="form-text text-muted">Kosongkan untuk berlaku semua tahun ajaran</small>
                    </div>
                    <div class="form-group">
                        <label for="addIdKelas">Kelas</label>
                        <select class="form-control" id="addIdKelas" name="IdKelas">
                            <option value="">-- Semua Kelas (NULL) --</option>
                            <?php if (!empty($listKelas)) : ?>
                                <?php foreach ($listKelas as $kelas) : ?>
                                    <option value="<?= $kelas['IdKelas'] ?>"><?= $kelas['NamaKelas'] ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="form-text text-muted">Kosongkan untuk berlaku semua kelas</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kriteria Catatan Raport -->
<div class="modal fade" id="modalEditKriteria" tabindex="-1" role="dialog" aria-labelledby="modalEditKriteriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEditKriteriaLabel">Edit Kriteria Catatan Raport</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditKriteria">
                <input type="hidden" id="editId" name="id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editNilaiHuruf">Nilai Huruf <span class="text-danger">*</span></label>
                        <select class="form-control" id="editNilaiHuruf" name="NilaiHuruf" required>
                            <?php foreach (($skalaRules ?? []) as $sr): ?>
                                <option value="<?= esc($sr['Huruf']) ?>">
                                    <?= esc($sr['Huruf']) ?> (<?= esc($sr['MinOp']) ?> <?= (float)$sr['NilaiMin'] ?> s/d <?= esc($sr['MaxOp']) ?> <?= (float)$sr['NilaiMax'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Rentang nilai otomatis mengikuti Skala Nilai Huruf pada Tab 1.</small>
                    </div>
                    <div class="form-group">
                        <label for="editCatatan">Catatan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="editCatatan" name="Catatan" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="editStatus">Status</label>
                        <select class="form-control" id="editStatus" name="Status">
                            <option value="Aktif">Aktif</option>
                            <option value="Tidak Aktif">Tidak Aktif</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editIdTpq">ID TPQ</label>
                        <input type="text" class="form-control" id="editIdTpq" name="IdTpq" readonly>
                        <small class="form-text text-muted">ID TPQ tidak dapat diubah</small>
                    </div>
                    <div class="form-group">
                        <label for="editIdTahunAjaran">Tahun Ajaran</label>
                        <input type="text" class="form-control" id="editIdTahunAjaran" name="IdTahunAjaran" readonly>
                        <small class="form-text text-muted">Tahun Ajaran tidak dapat diubah</small>
                    </div>
                    <div class="form-group">
                        <label for="editIdKelas">Kelas</label>
                        <input type="text" class="form-control" id="editIdKelas" name="IdKelas" readonly>
                        <small class="form-text text-muted">Kelas tidak dapat diubah</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Duplikasi Kriteria Catatan Raport -->
<div class="modal fade" id="modalDuplicateKriteria" tabindex="-1" role="dialog" aria-labelledby="modalDuplicateKriteriaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h5 class="modal-title text-white" id="modalDuplicateKriteriaLabel">
                    <i class="fas fa-copy"></i> Duplikasi Kriteria Catatan Raport
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formDuplicateKriteria">
                <input type="hidden" id="duplicateId" name="source_id">
                <?php if (!$isAdminUser) : ?>
                    <input type="hidden" id="duplicateIdTpqHidden" name="IdTpq" value="<?= $currentIdTpq ?>">
                <?php endif; ?>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Anda akan menduplikasi konfigurasi dari template default ke ID TPQ/Kelas yang dipilih.
                    </div>
                    <div class="form-group">
                        <label for="duplicateIdTpq">ID TPQ Tujuan <span class="text-danger">*</span></label>
                        <?php if ($isAdminUser) : ?>
                            <select class="form-control" id="duplicateIdTpq" name="IdTpq" required>
                                <option value="">-- Pilih ID TPQ Tujuan --</option>
                                <option value="0">0 (Admin)</option>
                                <?php if (!empty($listTpq)) : ?>
                                    <?php foreach ($listTpq as $tpq) : ?>
                                        <option value="<?= $tpq['IdTpq'] ?>"><?= $tpq['IdTpq'] ?> - <?= $tpq['NamaTpq'] ?? $tpq['IdTpq'] ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                            <small class="form-text text-muted">
                                Pilih ID TPQ tujuan untuk menerapkan konfigurasi ini. Gunakan '0' untuk admin. Tidak dapat menduplikasi ke 'default'.
                            </small>
                        <?php else : ?>
                            <input type="text" class="form-control" id="duplicateIdTpq" value="<?= $currentIdTpq ?>" readonly>
                            <small class="form-text text-muted">
                                <i class="fas fa-lock"></i> Konfigurasi akan diterapkan ke TPQ Anda: <strong><?= $currentIdTpq ?></strong> (tidak dapat diubah)
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="duplicateIdTahunAjaran">Tahun Ajaran</label>
                        <select class="form-control" id="duplicateIdTahunAjaran" name="IdTahunAjaran">
                            <option value="">-- Semua Tahun Ajaran (NULL) --</option>
                            <?php if (!empty($listTahunAjaran)) : ?>
                                <?php foreach ($listTahunAjaran as $ta) : ?>
                                    <option value="<?= $ta['IdTahunAjaran'] ?>"><?= convertTahunAjaran($ta['IdTahunAjaran']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="form-text text-muted">Kosongkan untuk berlaku semua tahun ajaran</small>
                    </div>
                    <div class="form-group">
                        <label for="duplicateIdKelas">Kelas</label>
                        <select class="form-control" id="duplicateIdKelas" name="IdKelas">
                            <option value="">-- Semua Kelas (NULL) --</option>
                            <?php if (!empty($listKelas)) : ?>
                                <?php foreach ($listKelas as $kelas) : ?>
                                    <option value="<?= $kelas['IdKelas'] ?>"><?= $kelas['NamaKelas'] ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="form-text text-muted">Kosongkan untuk berlaku semua kelas</small>
                    </div>
                    <div class="form-group">
                        <label for="duplicateNilaiHuruf">Nilai Huruf <span class="text-danger">*</span></label>
                        <select class="form-control" id="duplicateNilaiHuruf" name="NilaiHuruf" required>
                            <?php foreach (($skalaRules ?? []) as $sr): ?>
                                <option value="<?= esc($sr['Huruf']) ?>">
                                    <?= esc($sr['Huruf']) ?> (<?= esc($sr['MinOp']) ?> <?= (float)$sr['NilaiMin'] ?> s/d <?= esc($sr['MaxOp']) ?> <?= (float)$sr['NilaiMax'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Rentang nilai otomatis mengikuti Skala Nilai Huruf pada Tab 1.</small>
                    </div>
                    <div class="form-group">
                        <label for="duplicateCatatan">Catatan <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="duplicateCatatan" name="Catatan" rows="5" required></textarea>
                        <small class="form-text text-muted">Anda dapat mengubah catatan sebelum menduplikasi</small>
                    </div>
                    <div class="form-group">
                        <label for="duplicateStatus">Status</label>
                        <select class="form-control" id="duplicateStatus" name="Status">
                            <option value="Aktif" selected>Aktif</option>
                            <option value="Tidak Aktif">Tidak Aktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info">
                        <i class="fas fa-copy"></i> Duplikasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    $(document).ready(function() {
        // Get current user's IdTpq from session
        const currentIdTpq = '<?= $currentIdTpq ?? "" ?>';
        const isAdmin = currentIdTpq === '' || currentIdTpq === '0' || currentIdTpq === 0;

        // Filter button click
        $('#btnFilter').on('click', function() {
            // Jika filter TPQ disabled (untuk GuruKelas), gunakan hidden input
            const idTpq = $('#filterIdTpq').prop('disabled') ? $('#filterIdTpqHidden').val() : $('#filterIdTpq').val();
            const idTahunAjaran = $('#filterIdTahunAjaran').val();
            const idKelas = $('#filterIdKelas').val();
            
            let url = '<?= base_url('backend/rapor/kriteriaCatatanRapor') ?>';
            const params = [];
            
            if (idTpq) params.push('IdTpq=' + idTpq);
            if (idTahunAjaran) params.push('IdTahunAjaran=' + idTahunAjaran);
            if (idKelas) params.push('IdKelas=' + idKelas);
            
            if (params.length > 0) {
                url += '?' + params.join('&');
            }
            
            window.location.href = url;
        });

        // Auto-select IdTpq when opening modal Tambah
        $('#modalAddKriteria').on('show.bs.modal', function() {
            if (!isAdmin && currentIdTpq) {
                $('#addIdTpq').val(currentIdTpq);
            }
        });

        // Reset form when modal is closed
        $('#modalAddKriteria').on('hidden.bs.modal', function() {
            $('#formAddKriteria')[0].reset();
        });

        // Form Tambah Kriteria
        $('#formAddKriteria').on('submit', function(e) {
            e.preventDefault();

            $.ajax({
                url: '<?= base_url('backend/rapor/saveKriteriaCatatanRapor') ?>',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                beforeSend: function() {
                    $('#formAddKriteria button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menyimpan...');
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Gagal menyimpan data',
                            html: response.errors ? '<ul>' + Object.values(response.errors).map(err => '<li>' + err + '</li>').join('') + '</ul>' : null
                        });
                        $('#formAddKriteria button[type="submit"]').prop('disabled', false).html('Simpan');
                    }
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan: ' + error
                    });
                    $('#formAddKriteria button[type="submit"]').prop('disabled', false).html('Simpan');
                }
            });
        });

        // Button Edit Click
        $(document).on('click', '.edit-kriteria-btn', function() {
            var id = $(this).data('id');
            var nilaiHuruf = $(this).data('nilai-huruf');
            var nilaiMin = $(this).data('nilai-min');
            var nilaiMax = $(this).data('nilai-max');
            var catatan = $(this).data('catatan');
            var status = $(this).data('status');
            var idTahunAjaran = $(this).data('id-tahun-ajaran');
            var idTpq = $(this).data('id-tpq');
            var idKelas = $(this).data('id-kelas');

            $('#editId').val(id);
            $('#editNilaiHuruf').val(nilaiHuruf);
            $('#editNilaiMin').val(nilaiMin);
            $('#editNilaiMax').val(nilaiMax);
            $('#editCatatan').val(catatan);
            $('#editStatus').val(status);
            $('#editIdTpq').val(idTpq);
            $('#editIdTahunAjaran').val(idTahunAjaran || 'Semua');
            $('#editIdKelas').val(idKelas || 'Semua');

            $('#modalEditKriteria').modal('show');
        });

        // Form Edit Kriteria
        $('#formEditKriteria').on('submit', function(e) {
            e.preventDefault();

            var id = $('#editId').val();

            $.ajax({
                url: '<?= base_url('backend/rapor/updateKriteriaCatatanRapor/') ?>' + id,
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                beforeSend: function() {
                    $('#formEditKriteria button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengupdate...');
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Gagal mengupdate data',
                            html: response.errors ? '<ul>' + Object.values(response.errors).map(err => '<li>' + err + '</li>').join('') + '</ul>' : null
                        });
                        $('#formEditKriteria button[type="submit"]').prop('disabled', false).html('Update');
                    }
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan: ' + error
                    });
                    $('#formEditKriteria button[type="submit"]').prop('disabled', false).html('Update');
                }
            });
        });

        // Button Duplicate Click
        $(document).on('click', '.duplicate-kriteria-btn', function() {
            var id = $(this).data('id');
            var nilaiHuruf = $(this).data('nilai-huruf');
            var nilaiMin = $(this).data('nilai-min');
            var nilaiMax = $(this).data('nilai-max');
            var catatan = $(this).data('catatan');
            var status = $(this).data('status');

            $('#duplicateId').val(id);
            $('#duplicateNilaiHuruf').val(nilaiHuruf);
            $('#duplicateNilaiMin').val(nilaiMin);
            $('#duplicateNilaiMax').val(nilaiMax);
            $('#duplicateCatatan').val(catatan);
            $('#duplicateStatus').val(status);

            // For admin, clear selection; for non-admin, it's already locked
            if (isAdmin) {
                $('#duplicateIdTpq').val('').trigger('change');
            } else {
                $('#duplicateIdTpqHidden').val(currentIdTpq);
                $('#duplicateIdTpq').val(currentIdTpq);
            }

            $('#modalDuplicateKriteria').modal('show');
        });

        // Form Duplicate Kriteria
        $('#formDuplicateKriteria').on('submit', function(e) {
            e.preventDefault();

            // Validate target IdTpq
            var targetIdTpq = $('#duplicateIdTpq').val();
            if (!targetIdTpq || targetIdTpq === '') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'ID TPQ Tujuan harus dipilih'
                });
                $('#duplicateIdTpq').focus();
                return;
            }

            // Prevent duplicating to 'default'
            if (targetIdTpq === 'default') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Tidak dapat menduplikasi ke "default". Gunakan ID TPQ lain atau "0" untuk admin.'
                });
                return;
            }

            $.ajax({
                url: '<?= base_url('backend/rapor/duplicateKriteriaCatatanRapor') ?>',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                beforeSend: function() {
                    $('#formDuplicateKriteria button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Menduplikasi...');
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Gagal menduplikasi data',
                            html: response.errors ? '<ul>' + Object.values(response.errors).map(err => '<li>' + err + '</li>').join('') + '</ul>' : null
                        });
                        $('#formDuplicateKriteria button[type="submit"]').prop('disabled', false).html('<i class="fas fa-copy"></i> Duplikasi');
                    }
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Terjadi kesalahan: ' + error
                    });
                    $('#formDuplicateKriteria button[type="submit"]').prop('disabled', false).html('<i class="fas fa-copy"></i> Duplikasi');
                }
            });
        });

        // Button Delete Click
        $(document).on('click', '.delete-kriteria-btn', function() {
            var id = $(this).data('id');
            var idTpq = $(this).data('id-tpq');
            var nilaiHuruf = $(this).data('nilai-huruf');

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Data kriteria catatan raport dengan Nilai Huruf "' + nilaiHuruf + '" untuk TPQ "' + idTpq + '" akan dihapus!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?= base_url('backend/rapor/deleteKriteriaCatatanRapor/') ?>' + id,
                        type: 'POST',
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message || 'Gagal menghapus data'
                                });
                            }
                        },
                        error: function(xhr, status, error) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Terjadi kesalahan: ' + error
                            });
                        }
                    });
                }
            });
        });
    });

    // ==================== SKALA NILAI HURUF TERPADU JS ====================
    const SKALA_TPQ = <?= json_encode((string)($skalaTpq ?? 'default')) ?>;
    const SKALA_KELAS = <?= json_encode($skalaKelas ?? null) ?>;
    const CAN_EDIT_SKALA = <?= !empty($canEditThisSkala) ? 'true' : 'false' ?>;
    let skalaRowsState = <?= json_encode(array_values($skalaRules ?? [])) ?>;

    function escSkala(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function matchesSkalaRuleJs(val, r) {
        const min = parseFloat(r.NilaiMin);
        const max = parseFloat(r.NilaiMax);
        const passMin = (r.MinOp === '>') ? (val > min) : (val >= min);
        const passMax = (r.MaxOp === '<') ? (val < max) : (val <= max);
        return passMin && passMax;
    }

    function buildArtiText(r) {
        const minKata = (r.MinOp === '>') ? 'lebih dari' : 'mulai';
        const maxKata = (r.MaxOp === '<') ? 'kurang dari' : 'sampai';
        return `${minKata} ${r.NilaiMin} ${maxKata} ${r.NilaiMax} &rarr; tersimpan <strong>${r.NilaiInput}</strong>`;
    }

    function renderSkalaTable() {
        const tbody = $('#tbodySkalaEditor');
        tbody.empty();

        skalaRowsState.forEach(function(r, idx) {
            const dis = CAN_EDIT_SKALA ? '' : 'disabled';
            tbody.append(`
                <tr data-idx="${idx}">
                    <td class="text-center align-middle">${idx + 1}</td>
                    <td><input type="text" class="form-control form-control-sm skala-inp" data-field="Huruf" value="${escSkala(r.Huruf)}" maxlength="10" ${dis}></td>
                    <td><input type="text" class="form-control form-control-sm skala-inp" data-field="Predikat" value="${escSkala(r.Predikat || '')}" ${dis}></td>
                    <td>
                        <div class="input-group input-group-sm">
                            <select class="form-control skala-inp" data-field="MinOp" style="max-width: 58px;" ${dis}>
                                <option value=">=" ${r.MinOp === '>=' ? 'selected' : ''}>&ge;</option>
                                <option value=">" ${r.MinOp === '>' ? 'selected' : ''}>&gt;</option>
                            </select>
                            <input type="number" step="0.01" class="form-control skala-inp" data-field="NilaiMin" value="${r.NilaiMin}" ${dis}>
                        </div>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <select class="form-control skala-inp" data-field="MaxOp" style="max-width: 58px;" ${dis}>
                                <option value="<=" ${r.MaxOp === '<=' ? 'selected' : ''}>&le;</option>
                                <option value="<" ${r.MaxOp === '<' ? 'selected' : ''}>&lt;</option>
                            </select>
                            <input type="number" step="0.01" class="form-control skala-inp" data-field="NilaiMax" value="${r.NilaiMax}" ${dis}>
                        </div>
                    </td>
                    <td><input type="number" step="1" class="form-control form-control-sm skala-inp" data-field="NilaiInput" value="${r.NilaiInput}" ${dis}></td>
                    <td class="align-middle text-xs">${buildArtiText(r)}</td>
                    ${CAN_EDIT_SKALA ? `
                        <td class="text-center align-middle text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-secondary" onclick="moveSkalaRow(${idx}, -1)" ${idx === 0 ? 'disabled' : ''}><i class="fas fa-arrow-up"></i></button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" onclick="moveSkalaRow(${idx}, 1)" ${idx === skalaRowsState.length - 1 ? 'disabled' : ''}><i class="fas fa-arrow-down"></i></button>
                            <button type="button" class="btn btn-xs btn-outline-danger" onclick="hapusBarisSkala(${idx})"><i class="fas fa-trash"></i></button>
                        </td>
                    ` : ''}
                </tr>
            `);
        });

        validateAndRefreshSkalaPreview();
    }

    function validateSkalaJs() {
        const errors = [];
        const maxBound = parseFloat($('#skalaMaxInput').val() || 100);
        const minBound = parseFloat($('#skalaMinInput').val() || 0);

        if (isNaN(minBound) || isNaN(maxBound) || minBound < 0 || minBound >= maxBound) {
            errors.push('Batas Nilai Min harus >= 0 dan lebih kecil dari Batas Nilai Max.');
        }

        if (!skalaRowsState.length) {
            errors.push('Minimal harus ada 1 baris huruf.');
            return errors;
        }

        const seen = new Set();
        skalaRowsState.forEach(function(r, idx) {
            const no = idx + 1;
            const h = String(r.Huruf || '').trim();
            const min = parseFloat(r.NilaiMin);
            const max = parseFloat(r.NilaiMax);
            const ni = parseFloat(r.NilaiInput);

            if (!h) errors.push(`Baris ${no}: Huruf wajib diisi.`);
            else if (seen.has(h.toLowerCase())) errors.push(`Baris ${no}: Huruf '${h}' duplikat.`);
            seen.add(h.toLowerCase());

            if (isNaN(min) || isNaN(max) || min > max || (min === max && (r.MinOp === '>' || r.MaxOp === '<'))) {
                errors.push(`Baris ${no} (${h}): Batas Bawah tidak valid terhadap Batas Atas.`);
            }
            if (isNaN(ni) || !Number.isInteger(ni)) {
                errors.push(`Baris ${no} (${h}): Nilai Input Cepat harus bilangan bulat.`);
            } else if (!matchesSkalaRuleJs(ni, r)) {
                errors.push(`Baris ${no} (${h}): Nilai Input Cepat (${ni}) di luar rentang ${r.MinOp} ${min} s/d ${r.MaxOp} ${max}.`);
            }
        });

        if (errors.length) return errors;

        // Uji celah dan tumpang tindih dari 0 sampai maxBound
        const pts = new Set([0, maxBound]);
        skalaRowsState.forEach(r => {
            const mn = parseFloat(r.NilaiMin);
            const mx = parseFloat(r.NilaiMax);
            if (mn >= 0 && mn <= maxBound) pts.add(mn);
            if (mx >= 0 && mx <= maxBound) pts.add(mx);
        });
        const sortedPts = Array.from(pts).sort((a, b) => a - b);
        const testVals = [];
        for (let i = 0; i < sortedPts.length; i++) {
            testVals.push(sortedPts[i]);
            if (i + 1 < sortedPts.length) testVals.push((sortedPts[i] + sortedPts[i + 1]) / 2);
        }

        const gaps = [];
        const overlaps = new Set();
        testVals.forEach(v => {
            const matched = skalaRowsState.filter(r => matchesSkalaRuleJs(v, r)).map(r => r.Huruf);
            if (matched.length > 1) overlaps.add(`Nilai ${v} bentrok antara: ${matched.join(', ')}`);
            else if (matched.length === 0) gaps.push(v);
        });

        overlaps.forEach(msg => errors.push(msg));
        if (gaps.length) {
            errors.push(`Terdapat celah (gap) rentang 0 s/d ${maxBound} (contoh nilai: ${gaps.slice(0, 4).join(', ')}). Huruf terendah wajib menutup sampai 0 dan tertinggi sampai ${maxBound}.`);
        }

        return errors;
    }

    function validateAndRefreshSkalaPreview() {
        const errors = validateSkalaJs();
        const vBox = $('#skalaValidationBox');
        if (errors.length) {
            vBox.html(`<div class="alert alert-danger py-2 px-3 mb-0 text-xs"><strong><i class="fas fa-ban mr-1"></i> Tidak bisa disimpan sebelum diperbaiki:</strong><ul class="mb-0 pl-3 mt-1">${errors.map(e => `<li>${escSkala(e)}</li>`).join('')}</ul></div>`).show();
            $('#btnSimpanSkala').prop('disabled', true);
        } else {
            vBox.html(`<div class="alert alert-success py-1 px-3 mb-0 text-xs"><i class="fas fa-check-circle mr-1"></i> Valid! Rentang menutup penuh 0 s/d ${$('#skalaMaxInput').val()} tanpa celah maupun tumpang tindih.</div>`).show();
            $('#btnSimpanSkala').prop('disabled', false);
        }

        // Update dropdown pratinjau
        const dd = $('#previewDropdownCepat');
        dd.empty().append('<option value="0">-- Pilih Nilai --</option>');
        skalaRowsState.forEach(r => {
            dd.append(`<option value="${r.NilaiInput}">${escSkala(r.Huruf)} (${r.NilaiInput})</option>`);
        });

        updateUjiAngkaSkala();
    }

    function updateUjiAngkaSkala() {
        const val = parseFloat($('#inputUjiSkala').val());
        if (isNaN(val)) {
            $('#outputUjiSkala').html('-');
            return;
        }
        const match = skalaRowsState.find(r => matchesSkalaRuleJs(val, r));
        if (match) {
            $('#outputUjiSkala').html(`<strong class="text-primary">${escSkala(match.Huruf)}</strong> <span class="text-muted ml-1">(${escSkala(match.Predikat || '-')})</span>`);
        } else {
            $('#outputUjiSkala').html('<span class="text-danger">Tidak masuk rentang</span>');
        }
    }

    function tambahBarisSkala() {
        skalaRowsState.push({ Huruf: '', Predikat: '', NilaiMin: 0, MinOp: '>=', NilaiMax: 0, MaxOp: '<', NilaiInput: 0 });
        renderSkalaTable();
    }

    function hapusBarisSkala(idx) {
        skalaRowsState.splice(idx, 1);
        renderSkalaTable();
    }

    function moveSkalaRow(idx, dir) {
        const t = idx + dir;
        if (t < 0 || t >= skalaRowsState.length) return;
        const tmp = skalaRowsState[idx];
        skalaRowsState[idx] = skalaRowsState[t];
        skalaRowsState[t] = tmp;
        renderSkalaTable();
    }

    function applyPresetStandar() {
        const mx = parseInt($('#skalaMaxInput').val() || 100, 10);
        skalaRowsState = [
            { Huruf: 'A', Predikat: 'Sangat Baik',     NilaiMin: 90, MinOp: '>=', NilaiMax: mx,  MaxOp: '<=', NilaiInput: 90 },
            { Huruf: 'B', Predikat: 'Baik',            NilaiMin: 80, MinOp: '>=', NilaiMax: 90,  MaxOp: '<',  NilaiInput: 80 },
            { Huruf: 'C', Predikat: 'Cukup',           NilaiMin: 70, MinOp: '>=', NilaiMax: 80,  MaxOp: '<',  NilaiInput: 70 },
            { Huruf: 'D', Predikat: 'Kurang',          NilaiMin: 60, MinOp: '>=', NilaiMax: 70,  MaxOp: '<',  NilaiInput: 60 },
            { Huruf: 'E', Predikat: 'Perlu Bimbingan', NilaiMin: 0,  MinOp: '>=', NilaiMax: 60,  MaxOp: '<',  NilaiInput: 50 },
        ];
        renderSkalaTable();
    }

    function applyPresetKkm() {
        Swal.fire({
            title: 'Hitung Otomatis dari KKM',
            input: 'number',
            inputLabel: 'Masukkan nilai batas KKM / KKTP (misal 75):',
            inputValue: 75,
            showCancelButton: true,
            confirmButtonText: 'Terapkan'
        }).then(res => {
            if (!res.isConfirmed) return;
            const kkm = parseInt(res.value, 10);
            const mx = parseInt($('#skalaMaxInput').val() || 100, 10);
            if (isNaN(kkm) || kkm <= 0 || kkm >= mx - 3) {
                Swal.fire({ icon: 'warning', title: 'KKM Tidak Valid', text: `KKM harus di antara 1 sampai ${mx - 4}.` });
                return;
            }
            const span = Math.floor((mx - kkm) / 3);
            const bMin = kkm + span;
            const aMin = kkm + span * 2;
            skalaRowsState = [
                { Huruf: 'A', Predikat: 'Sangat Baik',     NilaiMin: aMin, MinOp: '>=', NilaiMax: mx,   MaxOp: '<=', NilaiInput: mx },
                { Huruf: 'B', Predikat: 'Baik',            NilaiMin: bMin, MinOp: '>=', NilaiMax: aMin, MaxOp: '<',  NilaiInput: aMin - 1 },
                { Huruf: 'C', Predikat: 'Cukup',           NilaiMin: kkm,  MinOp: '>=', NilaiMax: bMin, MaxOp: '<',  NilaiInput: bMin - 1 },
                { Huruf: 'D', Predikat: 'Perlu Bimbingan', NilaiMin: 0,    MinOp: '>=', NilaiMax: kkm,  MaxOp: '<',  NilaiInput: Math.max(0, kkm - 10) },
            ];
            renderSkalaTable();
        });
    }

    function salinSkalaDariDefault() {
        $.ajax({
            url: '<?= base_url('backend/rapor/duplicateSkalaFromDefault') ?>',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ id_tpq: SKALA_TPQ }),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                }
            }
        });
    }

    function simpanSkalaNilaiHuruf() {
        const errors = validateSkalaJs();
        if (errors.length) {
            Swal.fire({ icon: 'error', title: 'Periksa Skala', text: errors[0] });
            return;
        }
        const minVal = parseInt($('#skalaMinInput').val() || 0, 10);
        const maxVal = parseInt($('#skalaMaxInput').val() || 100, 10);

        $.ajax({
            url: '<?= base_url('backend/rapor/saveSkalaNilaiHuruf') ?>',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                id_tpq: SKALA_TPQ,
                id_kelas: SKALA_KELAS,
                min_input: minVal,
                max_input: maxVal,
                rules: skalaRowsState
            }),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                }
            }
        });
    }

    function simpanPengaturanInputHuruf() {
        const kelasIds = [];
        $('.chk-alphabet-kelas:checked').each(function() { kelasIds.push($(this).val()); });

        $.ajax({
            url: '<?= base_url('backend/rapor/saveInputHurufSettings') ?>',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                id_tpq: SKALA_TPQ,
                nilai_alphabet: $('#chkInputHurufAktif').is(':checked') ? 1 : 0,
                nilai_alphabet_kelas: kelasIds
            }),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                }
            }
        });
    }

    $(document).on('input change', '.skala-inp', function() {
        const idx = $(this).closest('tr').data('idx');
        const field = $(this).data('field');
        skalaRowsState[idx][field] = $(this).val();
        $(this).closest('tr').find('td').eq(6).html(buildArtiText(skalaRowsState[idx]));
        validateAndRefreshSkalaPreview();
    });

    $('#skalaMinInput, #skalaMaxInput').on('input change', validateAndRefreshSkalaPreview);
    $('#inputUjiSkala').on('input', updateUjiAngkaSkala);
    $('#chkInputHurufAktif').on('change', function() {
        const isOn = $(this).is(':checked');
        $('#boxAlphabetKelasSelect').toggle(isOn);
        $('#boxAlphabetOffInfo').toggle(!isOn);
    });
    $(document).ready(renderSkalaTable);
</script>
<?= $this->endSection() ?>

