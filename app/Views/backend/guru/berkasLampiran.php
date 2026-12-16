<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<div class="col-12">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Berkas Lampiran Guru</h3>
            <div class="card-tools">
                <?php if (in_groups('Admin')): ?>
                    <button type="button" class="btn btn-info btn-sm mr-1" id="btnPengaturanLampiran">
                        <i class="fas fa-cog"></i> Pengaturan Lampiran
                    </button>
                <?php endif; ?>
                <a href="<?= base_url('backend/guru/pengajuanInsentif') ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-file-invoice"></i> Pengajuan Insentif
                </a>
            </div>
        </div>
        <!-- /.card-header -->
        <div class="card-body">
            <?php
            $cntGuruAll = count($guruWithBerkas ?? []);
            $cntGuruAktif = 0;
            $cntGuruNonAktif = 0;
            foreach (($guruWithBerkas ?? []) as $_it) {
                $_stRaw = strtolower(trim((string) ($_it['guru']['Status'] ?? '0')));
                if ($_stRaw === '1' || $_stRaw === 'aktif') {
                    $cntGuruAktif++;
                } else {
                    $cntGuruNonAktif++;
                }
            }
            ?>
            <div class="row mb-3 align-items-end">
                <div class="col-md-3 mb-2 mb-md-0">
                    <label for="filterStatusGuru" class="form-label mb-1 small font-weight-bold">Filter Status Guru</label>
                    <select id="filterStatusGuru" class="form-control form-control-sm">
                        <option value="1" selected>Aktif (<?= $cntGuruAktif ?>)</option>
                        <option value="0">Tidak Aktif (<?= $cntGuruNonAktif ?>)</option>
                        <option value="">Semua Status (<?= $cntGuruAll ?>)</option>
                    </select>
                </div>
                <?php if (in_groups('Admin')): ?>
                    <div class="col-md-5">
                        <label for="filterTpq" class="form-label mb-1 small font-weight-bold">Filter TPQ</label>
                        <select id="filterTpq" class="form-control form-control-sm" multiple="multiple">
                            <?php if (!empty($tpq)) : foreach ($tpq as $dataTpq): ?>
                                    <option value="<?= esc($dataTpq['IdTpq']) ?>">
                                        <?= esc($dataTpq['NamaTpq']) ?> - <?= esc($dataTpq['KelurahanDesa'] ?? '-') ?>
                                    </option>
                            <?php endforeach;
                            endif; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <table id="tabelBerkasLampiran" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>NIK / Nama / TPQ</th>
                        <th>Profil</th>
                        <th>KTP</th>
                        <th>KK</th>
                        <th>Buku Rekening</th>
                        <?php if (!empty($customLampiranAktif)): ?>
                            <th>Lampiran Lainnya</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($guruWithBerkas as $item) :
                        $guru = $item['guru'];
                        $berkas = $item['berkas'];
                        $namaTpq = $item['namaTpq'];
                        $jsIdGuru = esc(json_encode((string)$guru['IdGuru'], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr');
                        $jsNamaGuru = esc(json_encode((string)$guru['Nama'], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr');
                        $statusGuruRaw = strtolower(trim((string) ($guru['Status'] ?? '0')));
                        $isGuruAktif = ($statusGuruRaw === '1' || $statusGuruRaw === 'aktif');
                    ?>
                        <tr data-idtpq="<?= esc($guru['IdTpq'] ?? '') ?>" data-idguru="<?= esc($guru['IdGuru']) ?>" data-status-guru="<?= $isGuruAktif ? '1' : '0' ?>">
                            <td>
                                <?= esc($guru['IdGuru']) ?>
                                <?php if (!$isGuruAktif): ?>
                                    <span class="badge badge-secondary ml-1">Tidak Aktif</span>
                                <?php endif; ?>
                                <br>
                                <strong><?= formatNamaGuru($guru['Nama']) ?></strong><br>
                                <small style="color: #666;">
                                    BPR:
                                    <span class="rek-text-bpr">
                                    <?php if (!empty($guru['NoRekBpr'])): ?>
                                        <span style="color: #007bff;"><?= esc($guru['NoRekBpr']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #dc3545;">xxxxxxxxxx</span>
                                    <?php endif; ?>
                                    </span>
                                    <br>
                                    BRK:
                                    <span class="rek-text-brk">
                                    <?php if (!empty($guru['NoRekRiauKepri'])): ?>
                                        <span style="color: #007bff;"><?= esc($guru['NoRekRiauKepri']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #dc3545;">xxxxxxxxxx</span>
                                    <?php endif; ?>
                                    </span>
                                </small><br>
                                <small style="color: #666;">TPQ: <?= esc($namaTpq) ?></small>
                                <div class="mt-2">
                                    <a href="<?= base_url('backend/guru/printLampiran/' . esc($guru['IdGuru'])) ?>" target="_blank" class="btn btn-xs btn-outline-danger" title="Cetak Lampiran PDF sesuai pengaturan Admin">
                                        <i class="fas fa-file-pdf"></i> Cetak Lampiran
                                    </a>
                                </div>
                            </td>
                            <td class="cell-profil">
                                <?php if (!empty($guru['LinkPhoto'])): ?>
                                    <div class="mb-2">
                                        <img src="<?= base_url('uploads/profil/user/' . $guru['LinkPhoto']) ?>"
                                            alt="Profil Preview"
                                            class="preview-image profil-preview"
                                            data-image-url="<?= base_url('uploads/profil/user/' . $guru['LinkPhoto']) ?>"
                                            style="width: 75px; height: 100px; object-fit: cover; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                            title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button class="btn btn-sm btn-warning p-1" onclick="editProfilGuru(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, <?= esc(json_encode((string)$guru['LinkPhoto'], JSON_HEX_APOS | JSON_HEX_QUOT), 'attr') ?>)" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger p-1" onclick="deleteProfilGuru(<?= $jsIdGuru ?>)" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-primary" onclick="uploadProfilGuru(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>)" title="Upload Profil">
                                        <i class="fas fa-upload"></i> Upload
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="cell-ktp">
                                <?php if (isset($berkas['KTP'])): ?>
                                    <div class="mb-2">
                                        <img src="<?= base_url('uploads/berkas/' . $berkas['KTP']['NamaFile']) ?>"
                                            alt="KTP Preview"
                                            class="preview-image"
                                            data-image-url="<?= base_url('uploads/berkas/' . $berkas['KTP']['NamaFile']) ?>"
                                            style="max-width: 150px; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                            title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(<?= esc($berkas['KTP']['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'KTP')" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger p-1" data-berkas-id="<?= esc($berkas['KTP']['id']) ?>" onclick="deleteBerkasDirect(<?= esc($berkas['KTP']['id']) ?>)" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'KTP')" title="Upload KTP">
                                        <i class="fas fa-upload"></i> Upload
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="cell-kk">
                                <?php if (isset($berkas['KK'])): ?>
                                    <div class="mb-2">
                                        <img src="<?= base_url('uploads/berkas/' . $berkas['KK']['NamaFile']) ?>"
                                            alt="KK Preview"
                                            class="preview-image"
                                            data-image-url="<?= base_url('uploads/berkas/' . $berkas['KK']['NamaFile']) ?>"
                                            style="max-width: 150px; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                            title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(<?= esc($berkas['KK']['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'KK')" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger p-1" data-berkas-id="<?= esc($berkas['KK']['id']) ?>" onclick="deleteBerkasDirect(<?= esc($berkas['KK']['id']) ?>)" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'KK')" title="Upload KK">
                                        <i class="fas fa-upload"></i> Upload
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="cell-rekening">
                                <?php if (isset($berkas['Buku Rekening']) && is_array($berkas['Buku Rekening'])): ?>
                                    <?php
                                    // Pisahkan data BPR dan BRK
                                    $bprData = null;
                                    $brkData = null;
                                    foreach ($berkas['Buku Rekening'] as $rekening) {
                                        $dataBerkas = $rekening['DataBerkas'] ?? '';
                                        if ($dataBerkas === 'BPR') {
                                            $bprData = $rekening;
                                        } elseif ($dataBerkas === 'BRK') {
                                            $brkData = $rekening;
                                        }
                                    }
                                    ?>
                                    <div class="row g-2">
                                        <!-- Kolom BPR -->
                                        <div class="col-6" data-bank="BPR">
                                            <?php if ($bprData): ?>
                                                <div class="mb-1">
                                                    <img src="<?= base_url('uploads/berkas/' . $bprData['NamaFile']) ?>"
                                                        alt="BPR Preview"
                                                        class="preview-image"
                                                        data-image-url="<?= base_url('uploads/berkas/' . $bprData['NamaFile']) ?>"
                                                        data-id-guru="<?= esc($guru['IdGuru']) ?>"
                                                        data-bank-type="BPR"
                                                        data-no-rek="<?= esc($guru['NoRekBpr'] ?? '') ?>"
                                                        style="max-width: 100%; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                                        title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BPR:</strong>
                                                    <button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(<?= esc($bprData['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BPR')" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger p-1" data-berkas-id="<?= esc($bprData['id']) ?>" onclick="deleteBerkasDirect(<?= esc($bprData['id']) ?>)" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BPR:</strong>
                                                    <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BPR')" title="Upload BPR">
                                                        <i class="fas fa-upload"></i> Upload
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <!-- Kolom BRK -->
                                        <div class="col-6" data-bank="BRK">
                                            <?php if ($brkData): ?>
                                                <div class="mb-1">
                                                    <img src="<?= base_url('uploads/berkas/' . $brkData['NamaFile']) ?>"
                                                        alt="BRK Preview"
                                                        class="preview-image"
                                                        data-image-url="<?= base_url('uploads/berkas/' . $brkData['NamaFile']) ?>"
                                                        data-id-guru="<?= esc($guru['IdGuru']) ?>"
                                                        data-bank-type="BRK"
                                                        data-no-rek="<?= esc($guru['NoRekRiauKepri'] ?? '') ?>"
                                                        style="max-width: 100%; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                                        title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BRK:</strong>
                                                    <button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(<?= esc($brkData['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BRK')" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger p-1" data-berkas-id="<?= esc($brkData['id']) ?>" onclick="deleteBerkasDirect(<?= esc($brkData['id']) ?>)" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BRK:</strong>
                                                    <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BRK')" title="Upload BRK">
                                                        <i class="fas fa-upload"></i> Upload
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php elseif (isset($berkas['Buku Rekening'])): ?>
                                    <!-- Backward compatibility: jika masih single file -->
                                    <?php
                                    $dataBerkas = $berkas['Buku Rekening']['DataBerkas'] ?? '';
                                    $isBpr = ($dataBerkas === 'BPR');
                                    $isBrk = ($dataBerkas === 'BRK');
                                    ?>
                                    <div class="row g-2">
                                        <!-- Kolom BPR -->
                                        <div class="col-6" data-bank="BPR">
                                            <?php if ($isBpr): ?>
                                                <div class="mb-1">
                                                    <img src="<?= base_url('uploads/berkas/' . $berkas['Buku Rekening']['NamaFile']) ?>"
                                                        alt="BPR Preview"
                                                        class="preview-image"
                                                        data-image-url="<?= base_url('uploads/berkas/' . $berkas['Buku Rekening']['NamaFile']) ?>"
                                                        data-id-guru="<?= esc($guru['IdGuru']) ?>"
                                                        data-bank-type="BPR"
                                                        data-no-rek="<?= esc($guru['NoRekBpr'] ?? '') ?>"
                                                        style="max-width: 100%; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                                        title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BPR:</strong>
                                                    <button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(<?= esc($berkas['Buku Rekening']['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BPR')" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger p-1" data-berkas-id="<?= esc($berkas['Buku Rekening']['id']) ?>" onclick="deleteBerkasDirect(<?= esc($berkas['Buku Rekening']['id']) ?>)" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BPR:</strong>
                                                    <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BPR')" title="Upload BPR">
                                                        <i class="fas fa-upload"></i> Upload
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <!-- Kolom BRK -->
                                        <div class="col-6" data-bank="BRK">
                                            <?php if ($isBrk): ?>
                                                <div class="mb-1">
                                                    <img src="<?= base_url('uploads/berkas/' . $berkas['Buku Rekening']['NamaFile']) ?>"
                                                        alt="BRK Preview"
                                                        class="preview-image"
                                                        data-image-url="<?= base_url('uploads/berkas/' . $berkas['Buku Rekening']['NamaFile']) ?>"
                                                        data-id-guru="<?= esc($guru['IdGuru']) ?>"
                                                        data-bank-type="BRK"
                                                        data-no-rek="<?= esc($guru['NoRekRiauKepri'] ?? '') ?>"
                                                        style="max-width: 100%; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                                        title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                                </div>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BRK:</strong>
                                                    <button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(<?= esc($berkas['Buku Rekening']['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BRK')" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger p-1" data-berkas-id="<?= esc($berkas['Buku Rekening']['id']) ?>" onclick="deleteBerkasDirect(<?= esc($berkas['Buku Rekening']['id']) ?>)" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <strong>BRK:</strong>
                                                    <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BRK')" title="Upload BRK">
                                                        <i class="fas fa-upload"></i> Upload
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="row g-2">
                                        <!-- Kolom BPR -->
                                        <div class="col-6" data-bank="BPR">
                                            <strong>BPR:</strong>
                                            <div class="mt-1">
                                                <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BPR')" title="Upload BPR">
                                                    <i class="fas fa-upload"></i> Upload
                                                </button>
                                            </div>
                                        </div>
                                        <!-- Kolom BRK -->
                                        <div class="col-6" data-bank="BRK">
                                            <strong>BRK:</strong>
                                            <div class="mt-1">
                                                <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, 'Buku Rekening', 'BRK')" title="Upload BRK">
                                                    <i class="fas fa-upload"></i> Upload
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <?php if (!empty($customLampiranAktif)): ?>
                                <td>
                                    <div class="d-flex flex-column" style="gap: 8px; min-width: 170px;">
                                        <?php foreach ($customLampiranAktif as $cl):
                                            $clNama = $cl['nama'];
                                            $clBerkas = $berkas[$clNama] ?? null;
                                            $prevW = (int)($cl['preview_width'] ?? 120);
                                            $prevH = (int)($cl['preview_height'] ?? 80);
                                            $jsClNama = esc(json_encode((string)$clNama, JSON_HEX_APOS | JSON_HEX_QUOT), 'attr');
                                        ?>
                                            <div class="border rounded p-2 bg-light custom-lampiran-box" data-nama-berkas="<?= esc($clNama) ?>">
                                                <div class="font-weight-bold small text-dark mb-1">
                                                    <?= esc($clNama) ?>
                                                    <?php if (!empty($cl['deskripsi'])): ?>
                                                        <i class="fas fa-info-circle text-muted ml-1" title="<?= esc($cl['deskripsi']) ?>"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($clBerkas): ?>
                                                    <div class="mb-1">
                                                        <img src="<?= base_url('uploads/berkas/' . $clBerkas['NamaFile']) ?>"
                                                            alt="<?= esc($clNama) ?> Preview"
                                                            class="preview-image"
                                                            data-image-url="<?= base_url('uploads/berkas/' . $clBerkas['NamaFile']) ?>"
                                                            style="max-width: <?= $prevW ?>px; max-height: <?= $prevH ?>px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;"
                                                            title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        <button class="btn btn-xs btn-warning" onclick="editBerkasDirect(<?= esc($clBerkas['id']) ?>, <?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, <?= $jsClNama ?>)" title="Edit <?= esc($clNama) ?>">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-xs btn-danger" data-berkas-id="<?= esc($clBerkas['id']) ?>" onclick="deleteBerkasDirect(<?= esc($clBerkas['id']) ?>)" title="Hapus <?= esc($clNama) ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <button class="btn btn-xs btn-primary" onclick="openUploadModalWithType(<?= $jsIdGuru ?>, <?= $jsNamaGuru ?>, <?= $jsClNama ?>)" title="Upload <?= esc($clNama) ?>">
                                                        <i class="fas fa-upload"></i> Upload
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>NIK / Nama / TPQ</th>
                        <th>Profil</th>
                        <th>KTP</th>
                        <th>KK</th>
                        <th>Buku Rekening</th>
                        <?php if (!empty($customLampiranAktif)): ?>
                            <th>Lampiran Lainnya</th>
                        <?php endif; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
        <!-- /.card-body -->
    </div>
    <!-- /.card -->
</div>

<!-- Modal Upload Berkas -->
<div class="modal fade" id="modalUploadBerkas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 900px;">
        <div class="modal-content" style="height: calc(100vh - 40px); max-height: 900px; display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h5 class="modal-title">Upload Berkas Lampiran</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="flex: 1; overflow-y: auto; min-height: 0;">
                <form id="formUploadBerkas">
                    <input type="hidden" id="uploadIdGuru" name="IdGuru">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Nama Guru</label>
                                <input type="text" id="uploadNamaGuru" class="form-control" readonly>
                            </div>
                            <div class="col-md-4">
                                <label for="uploadNamaBerkas">Tipe Berkas <span class="text-danger">*</span></label>
                                <select class="form-control" id="uploadNamaBerkas" name="NamaBerkas" required>
                                    <option value="">Pilih Tipe Berkas</option>
                                    <option value="KTP">KTP</option>
                                    <option value="KK">KK (Kartu Keluarga)</option>
                                    <option value="Buku Rekening">Buku Rekening</option>
                                    <?php if (!empty($customLampiranAktif)): foreach ($customLampiranAktif as $cl): ?>
                                        <option value="<?= esc($cl['nama']) ?>"><?= esc($cl['nama']) ?></option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>
                            <div class="col-md-4" id="dataBerkasGroup" style="display: none;">
                                <label for="uploadDataBerkas">Nama Bank <span class="text-danger">*</span></label>
                                <select class="form-control" id="uploadDataBerkas" name="DataBerkas">
                                    <option value="">Pilih Nama Bank</option>
                                    <option value="BPR">BPR</option>
                                    <option value="BRK">BRK</option>
                                </select>
                                <small class="form-text text-muted">Pilih bank untuk buku rekening yang akan diupload</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="fileBerkas">File Berkas <span class="text-danger">*</span></label>
                        <input type="file" class="form-control-file" id="fileBerkas" accept="image/jpeg,image/jpg,image/png,application/pdf">
                        <small class="form-text text-muted">Format: JPG, JPEG, PNG, PDF. Maksimal 25MB (otomatis dikompres saat disimpan). PDF akan dikonversi ke gambar (halaman pertama)</small>
                        <small class="form-text text-info" id="editModeInfo" style="display: none;">
                            <i class="fas fa-info-circle"></i> Kosongkan jika tidak ingin mengganti gambar
                        </small>
                    </div>
                    <div id="existingImageContainer" style="display: none;">
                        <label>Gambar Saat Ini</label>
                        <div class="text-center mb-2" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 250px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                            <img id="existingImage" src="" alt="Gambar Saat Ini" style="max-width: 100%; max-height: 230px; object-fit: contain;">
                        </div>
                        <div class="text-center">
                            <button type="button" class="btn btn-sm btn-primary" id="btnCropExisting" onclick="cropExistingImage()">
                                <i class="fas fa-crop"></i> Crop
                            </button>
                            <button type="button" class="btn btn-sm btn-secondary" id="btnRemoveExisting" onclick="removeExistingImage()">
                                <i class="fas fa-times"></i> Hapus dan Upload Baru
                            </button>
                        </div>
                    </div>
                    <div id="previewContainer" style="display: none;">
                        <label>Preview Hasil Crop</label>
                        <div class="text-center mb-2" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 250px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                            <img id="previewImage" src="" alt="Preview" style="max-width: 100%; max-height: 230px; object-fit: contain;">
                        </div>
                        <button type="button" class="btn btn-sm btn-warning" onclick="removePreviewImage()">
                            <i class="fas fa-redo"></i> Pilih File Lain
                        </button>
                    </div>
                    <input type="hidden" id="croppedImageData" name="croppedImageData">
                </form>
            </div>
            <div class="modal-footer" style="flex-shrink: 0; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-info" id="btnUseExisting" style="display: none;" onclick="useExistingImage()">Gunakan Gambar Saat Ini</button>
                <button type="button" class="btn btn-primary" id="btnUploadBerkasFromForm" style="display: none;" onclick="uploadBerkasFromForm()">Upload</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crop Berkas -->
<div class="modal fade" id="modalCropBerkas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document" style="max-width: 95%; margin: 10px auto;">
        <div class="modal-content" style="height: calc(100vh - 20px); display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h5 class="modal-title">Crop Berkas</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="alert alert-warning m-0" style="flex-shrink: 0; border-radius: 0; padding: 10px 15px; margin-bottom: 0 !important;">
                <small>
                    <i class="fas fa-info-circle"></i> <strong>Panduan:</strong>
                    Geser (drag) untuk memindahkan area crop • Resize untuk mengubah ukuran •
                    Gunakan tombol Putar Kiri/Kanan untuk memutar gambar •
                    <span id="perspectiveModeInfo">Aspect ratio sudah fixed sesuai jenis berkas</span> •
                    <span id="perspectiveModeActive" style="display: none; color: #dc3545; font-weight: bold;">Mode Perspektif Aktif: Drag titik sudut untuk memperbaiki perspektif miring</span> •
                    Klik <strong>Selesai</strong> untuk menyimpan
                </small>
            </div>
            <div class="modal-body" style="flex: 1; overflow: hidden; padding: 15px; display: flex; align-items: center; justify-content: center;">
                <div id="cropContainerBerkas" style="width: 100%; height: 100%; max-height: calc(100vh - 200px); overflow: hidden; display: flex; align-items: center; justify-content: center; position: relative;">
                    <img id="imageToCropBerkas" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                    <!-- Perspective Overlay -->
                    <div id="perspectiveOverlay">
                        <canvas id="perspectiveCanvas"></canvas>
                        <div class="perspective-line" id="perspectiveLine1"></div>
                        <div class="perspective-line" id="perspectiveLine2"></div>
                        <div class="perspective-line" id="perspectiveLine3"></div>
                        <div class="perspective-line" id="perspectiveLine4"></div>
                        <div class="perspective-handle" id="handleTL" data-handle="tl" style="top: 20%; left: 20%;"></div>
                        <div class="perspective-handle" id="handleTR" data-handle="tr" style="top: 20%; right: 20%;"></div>
                        <div class="perspective-handle" id="handleBL" data-handle="bl" style="bottom: 20%; left: 20%;"></div>
                        <div class="perspective-handle" id="handleBR" data-handle="br" style="bottom: 20%; right: 20%;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="flex-shrink: 0; border-top: 1px solid #dee2e6;">
                <div class="mr-auto">
                    <button type="button" class="btn btn-info btn-sm" id="btnRotateLeft" title="Putar 90° ke kiri">
                        <i class="fas fa-undo"></i> Putar Kiri
                    </button>
                    <button type="button" class="btn btn-info btn-sm" id="btnRotateRight" title="Putar 90° ke kanan">
                        <i class="fas fa-redo"></i> Putar Kanan
                    </button>
                    <button type="button" class="btn btn-warning btn-sm" id="btnTogglePerspective" title="Aktifkan Mode Perspektif untuk memperbaiki gambar miring">
                        <i class="fas fa-project-diagram"></i> Mode Perspektif
                    </button>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnUploadBerkas">Selesai</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Berkas (Khusus untuk Edit) -->
<div class="modal fade" id="modalEditBerkas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 900px;">
        <div class="modal-content" style="height: calc(100vh - 40px); max-height: 900px; display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h5 class="modal-title">Edit Berkas Lampiran</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="flex: 1; overflow-y: auto; min-height: 0;">
                <form id="formEditBerkas">
                    <input type="hidden" id="editBerkasId" name="editBerkasId">
                    <input type="hidden" id="editIdGuru" name="IdGuru">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-4">
                                <label>Nama Guru</label>
                                <input type="text" id="editNamaGuru" class="form-control" readonly>
                            </div>
                            <div class="col-md-4">
                                <label>Tipe Berkas</label>
                                <input type="text" id="editNamaBerkas" class="form-control" readonly>
                            </div>
                            <div class="col-md-4" id="editDataBerkasGroup" style="display: none;">
                                <label>Nama Bank</label>
                                <input type="text" id="editDataBerkas" class="form-control" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="editFileBerkas">Ganti dengan File Baru</label>
                        <div class="custom-file-wrapper" style="position: relative;">
                            <input type="file" class="form-control-file" id="editFileBerkas" accept="image/jpeg,image/jpg,image/png,application/pdf" style="position: absolute; opacity: 0; width: 0; height: 0; overflow: hidden;">
                            <button type="button" class="btn btn-primary btn-sm" id="btnBrowseEditFile" onclick="document.getElementById('editFileBerkas').click()">
                                <i class="fas fa-upload"></i> Pilih File
                            </button>
                            <span id="editFileNameDisplay" class="ml-2" style="font-size: 14px; color: #666;"></span>
                        </div>
                        <small class="form-text text-muted">Format: JPG, JPEG, PNG, PDF. Maksimal 25MB (otomatis dikompres saat disimpan). PDF akan dikonversi ke gambar (halaman pertama). Kosongkan jika tidak ingin mengganti.</small>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-6">
                                <label>Gambar Saat Ini</label>
                                <div class="text-center mb-2" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 250px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    <img id="editExistingImage" src="" alt="Gambar Saat Ini" style="max-width: 100%; max-height: 230px; object-fit: contain;">
                                </div>
                                <div class="text-center">
                                    <button type="button" class="btn btn-sm btn-warning" id="btnCropExistingImage" onclick="cropExistingImageInEdit()">
                                        <i class="fas fa-edit"></i> Edit Gambar saat ini
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label>Preview Hasil Edit</label>
                                <div id="editPreviewContainer" style="display: none;">
                                    <div class="text-center mb-2" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 250px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                        <img id="editPreviewImage" src="" alt="Preview" style="max-width: 100%; max-height: 230px; object-fit: contain;">
                                    </div>
                                    <div class="text-center">
                                        <button type="button" class="btn btn-sm btn-warning" onclick="removeEditPreviewImage()">
                                            <i class="fas fa-redo"></i> Pilih File Lain
                                        </button>
                                    </div>
                                </div>
                                <div id="editPreviewPlaceholder" class="text-center" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 250px; display: flex; align-items: center; justify-content: center; color: #999;">
                                    <div>
                                        <i class="fas fa-image" style="font-size: 48px; margin-bottom: 10px;"></i>
                                        <p class="mb-0">Belum ada preview</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" id="editCroppedImageData" name="editCroppedImageData">
                </form>
            </div>
            <div class="modal-footer" style="flex-shrink: 0; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnUpdateBerkas" style="display: none;" onclick="updateBerkasFromForm()">Update</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal untuk memperbesar gambar -->
<div class="modal fade" id="modalImagePreview" tabindex="-1" role="dialog" aria-labelledby="modalImagePreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalImagePreviewLabel">Preview Gambar</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 20px;">
                <!-- Form untuk update no rekening (hanya muncul untuk BPR/BRK) -->
                <div id="noRekFormContainer" style="display: none;">
                    <form id="formUpdateNoRek">
                        <input type="hidden" id="updateNoRekIdGuru" name="IdGuru">
                        <input type="hidden" id="updateNoRekBankType" name="BankType">
                        <div class="form-group">
                            <label for="updateNoRekInput" id="updateNoRekLabel">No. Rekening</label>
                            <input type="text" class="form-control" id="updateNoRekInput" name="NoRek" placeholder="Masukkan nomor rekening" maxlength="11" inputmode="numeric" pattern="[0-9]*">
                            <small class="form-text text-muted" id="updateNoRekHelp">Masukkan nomor rekening sesuai dengan buku rekening di atas</small>
                            <button type="submit" class="btn btn-primary btn-sm mt-2">
                                <i class="fas fa-save"></i> Simpan No. Rekening
                            </button>
                        </div>
                    </form>
                </div>

                <div class="text-center mb-3">
                    <img id="previewEnlargedImage" src="" alt="Preview" style="max-width: 100%; max-height: 70vh; height: auto; border: 1px solid #ddd; border-radius: 4px;">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Profil Guru -->
<div class="modal fade" id="modalUploadProfil" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 900px;">
        <div class="modal-content" style="height: calc(100vh - 40px); max-height: 900px; display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h5 class="modal-title">Upload Foto Profil Guru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="flex: 1; overflow-y: auto; min-height: 0;">
                <form id="formUploadProfil">
                    <input type="hidden" id="profilIdGuru" name="IdGuru">
                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-6">
                                <label>Nama Guru</label>
                                <input type="text" id="profilNamaGuru" class="form-control" readonly>
                            </div>
                            <div class="col-md-6">
                                <label for="fileProfil">File Foto Profil <span class="text-danger">*</span></label>
                                <input type="file" class="form-control-file" id="fileProfil" accept="image/jpeg,image/jpg,image/png">
                                <small class="form-text text-muted">Format: JPG, JPEG, PNG. Maksimal 10MB. Rasio 3:4</small>
                            </div>
                        </div>
                    </div>
                    <div id="profilExistingImageContainer" style="display: none;">
                        <label>Foto Saat Ini</label>
                        <div class="text-center mb-2" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 350px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                            <img id="profilExistingImage" src="" alt="Foto Saat Ini" style="max-width: 100%; max-height: 330px; object-fit: contain;">
                        </div>
                    </div>
                    <div id="profilPreviewContainer" style="display: none;">
                        <label>Preview Hasil Crop</label>
                        <div class="text-center mb-2" style="border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; min-height: 200px; max-height: 350px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                            <img id="profilPreviewImage" src="" alt="Preview" style="max-width: 100%; max-height: 330px; object-fit: contain;">
                        </div>
                        <button type="button" class="btn btn-sm btn-warning" onclick="removeProfilPreviewImage()">
                            <i class="fas fa-redo"></i> Pilih File Lain
                        </button>
                    </div>
                    <input type="hidden" id="profilCroppedImageData" name="profilCroppedImageData">
                </form>
            </div>
            <div class="modal-footer" style="flex-shrink: 0; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnUploadProfilFromForm" style="display: none;" onclick="uploadProfilFromForm()">Upload</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crop Profil -->
<div class="modal fade" id="modalCropProfil" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document" style="max-width: 95%; margin: 10px auto;">
        <div class="modal-content" style="height: calc(100vh - 20px); display: flex; flex-direction: column;">
            <div class="modal-header" style="flex-shrink: 0;">
                <h5 class="modal-title">Crop Foto Profil (Rasio 3:4)</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="alert alert-info m-0" style="flex-shrink: 0; border-radius: 0; padding: 10px 15px; margin-bottom: 0 !important;">
                <small>
                    <i class="fas fa-info-circle"></i> <strong>Panduan:</strong>
                    Geser (drag) untuk memindahkan area crop • Resize untuk mengubah ukuran •
                    Gunakan tombol Putar Kiri/Kanan untuk memutar gambar •
                    Aspect ratio fixed 3:4 •
                    Klik <strong>Selesai</strong> untuk menyimpan
                </small>
            </div>
            <div class="modal-body" style="flex: 1; overflow: hidden; padding: 15px; display: flex; align-items: center; justify-content: center;">
                <div id="cropContainerProfil" style="width: 100%; height: 100%; max-height: calc(100vh - 200px); overflow: hidden; display: flex; align-items: center; justify-content: center; position: relative;">
                    <img id="imageToCropProfil" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                </div>
            </div>
            <div class="modal-footer" style="flex-shrink: 0; border-top: 1px solid #dee2e6;">
                <div class="mr-auto">
                    <button type="button" class="btn btn-info btn-sm" id="btnProfilRotateLeft" title="Putar 90° ke kiri">
                        <i class="fas fa-undo"></i> Putar Kiri
                    </button>
                    <button type="button" class="btn btn-info btn-sm" id="btnProfilRotateRight" title="Putar 90° ke kanan">
                        <i class="fas fa-redo"></i> Putar Kanan
                    </button>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnCropProfil">Selesai</button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Style untuk modal edit berkas */
    #modalEditBerkas .modal-dialog {
        max-width: 900px;
        margin: 20px auto;
    }

    #modalEditBerkas .modal-content {
        height: calc(100vh - 40px);
        max-height: 900px;
        display: flex;
        flex-direction: column;
    }

    #modalEditBerkas .modal-body {
        flex: 1;
        overflow-y: auto;
        min-height: 0;
        padding: 15px;
    }

    #modalEditBerkas .modal-footer {
        flex-shrink: 0;
        border-top: 1px solid #dee2e6;
        padding: 10px 15px;
    }

    /* Responsive untuk layar kecil */
    @media (max-height: 700px) {
        #modalEditBerkas .modal-content {
            height: calc(100vh - 20px);
            max-height: 680px;
        }
    }

    /* Style untuk modal upload berkas */
    #modalUploadBerkas .modal-dialog {
        max-width: 900px;
        margin: 20px auto;
    }

    #modalUploadBerkas .modal-content {
        height: calc(100vh - 40px);
        max-height: 900px;
        display: flex;
        flex-direction: column;
    }

    #modalUploadBerkas .modal-body {
        flex: 1;
        overflow-y: auto;
        min-height: 0;
        padding: 15px;
    }

    #modalUploadBerkas .modal-footer {
        flex-shrink: 0;
        border-top: 1px solid #dee2e6;
        padding: 10px 15px;
    }

    /* Responsive untuk layar kecil */
    @media (max-height: 700px) {
        #modalUploadBerkas .modal-content {
            height: calc(100vh - 20px);
            max-height: 680px;
        }
    }

    /* Style untuk modal crop berkas */
    #modalCropBerkas .modal-dialog {
        max-width: 95%;
        margin: 10px auto;
    }

    #modalCropBerkas .modal-content {
        height: calc(100vh - 20px);
        display: flex;
        flex-direction: column;
    }

    #modalCropBerkas .modal-body {
        flex: 1;
        overflow: hidden;
        padding: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 0;
    }

    #cropContainerBerkas {
        width: 100%;
        height: 100%;
        max-height: calc(100vh - 200px);
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    /* Style untuk perspective overlay */
    #perspectiveOverlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1000;
        display: none;
    }

    #perspectiveOverlay.active {
        display: block;
        pointer-events: all;
    }

    .perspective-handle {
        position: absolute;
        width: 20px;
        height: 20px;
        background-color: #007bff;
        border: 2px solid #fff;
        border-radius: 50%;
        cursor: move;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        pointer-events: all;
        z-index: 1001;
    }

    .perspective-handle:hover {
        background-color: #0056b3;
        transform: scale(1.2);
    }

    .perspective-line {
        position: absolute;
        border: 2px dashed #007bff;
        pointer-events: none;
        z-index: 999;
    }

    #perspectiveCanvas {
        position: absolute;
        top: 0;
        left: 0;
        pointer-events: none;
        z-index: 998;
    }

    #imageToCropBerkas {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }

    #modalCropBerkas .modal-footer {
        flex-shrink: 0;
        border-top: 1px solid #dee2e6;
        padding: 10px 15px;
    }

    /* Pastikan cropper container tidak overflow */
    #modalCropBerkas .cropper-container {
        max-width: 100%;
        max-height: 100%;
    }

    /* Responsive untuk layar kecil */
    @media (max-height: 600px) {
        #modalCropBerkas .modal-content {
            height: calc(100vh - 10px);
        }

        #cropContainerBerkas {
            max-height: calc(100vh - 150px);
        }
    }
</style>

<?php if (in_groups('Admin')): ?>
<!-- Modal Pengaturan Lampiran Tambahan (Admin Only) -->
<div class="modal fade" id="modalPengaturanLampiran" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-cog mr-1"></i> Pengaturan Jenis Lampiran Guru (Admin)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border py-2 px-3 small mb-3">
                    <strong>Pengaturan Cetak PDF Lampiran (Lampiran Bawaan):</strong>
                    <?php $printCfg = $lampiranPrintConfig ?? ['ktp' => true, 'bpr' => true, 'brk' => false, 'kk' => true]; ?>
                    <form id="formPrintConfigLampiran" class="mt-2 d-flex flex-wrap align-items-center" style="gap: 12px;">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="printCfgKtp" name="print_ktp" value="1" <?= !empty($printCfg['ktp']) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="printCfgKtp">KTP (85mm)</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="printCfgBpr" name="print_bpr" value="1" <?= !empty($printCfg['bpr']) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="printCfgBpr">Buku Rekening BPR (150mm)</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="printCfgBrk" name="print_brk" value="1" <?= !empty($printCfg['brk']) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="printCfgBrk">Buku Rekening BRK (150mm)</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="printCfgKk" name="print_kk" value="1" <?= !empty($printCfg['kk']) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="printCfgKk">KK (Full A4)</label>
                        </div>
                        <div class="d-flex align-items-center ml-auto" style="gap: 6px;">
                            <select id="printCfgDefaultScale" name="print_default_scale" class="form-control form-control-sm" style="width: auto;" title="Mode skala warna cetak PDF">
                                <?php $curDefScale = $printCfg['default_scale_mode'] ?? 'color'; ?>
                                <option value="color" <?= $curDefScale === 'color' ? 'selected' : '' ?>>Color (Asli)</option>
                                <option value="grayscale" <?= $curDefScale === 'grayscale' ? 'selected' : '' ?>>Grayscale Halus</option>
                                <option value="bw_soft" <?= $curDefScale === 'bw_soft' ? 'selected' : '' ?>>B&amp;W Kontras Ringan</option>
                                <option value="bw_medium" <?= $curDefScale === 'bw_medium' ? 'selected' : '' ?>>B&amp;W Kontras Sedang</option>
                                <option value="bw_high" <?= $curDefScale === 'bw_high' ? 'selected' : '' ?>>B&amp;W Kontras Tinggi</option>
                            </select>
                            <button type="submit" class="btn btn-xs btn-primary">
                                <i class="fas fa-save"></i> Simpan Pilihan Cetak
                            </button>
                        </div>
                    </form>
                </div>

                <form id="formSettingLampiran" class="border rounded p-3 bg-light mb-3">
                    <input type="hidden" id="settingLampiranKode" name="kode" value="">
                    <div class="row">
                        <div class="col-md-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nama Lampiran <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="settingLampiranNama" name="nama" maxlength="100" placeholder="Contoh: Ijazah Terakhir, SK Mengajar, NPWP" required>
                        </div>
                        <div class="col-md-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Rasio / Orientasi Crop Gambar</label>
                            <select class="form-control form-control-sm" id="settingLampiranRatio" name="aspect_ratio">
                                <option value="free">Bebas (Sesuai Foto)</option>
                                <option value="a4_portrait">A4 Portrait (Dokumen / SK / Ijazah)</option>
                                <option value="a4_landscape">A4 Landscape (Sertifikat / Piagam)</option>
                                <option value="ktp">Landscape Kartu (16:10 / KTP)</option>
                                <option value="4_3">Landscape 4:3</option>
                                <option value="3_4">Portrait 3:4</option>
                                <option value="1_1">Persegi 1:1</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 col-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Preview Lebar (px)</label>
                            <input type="number" class="form-control form-control-sm" id="settingPreviewW" name="preview_width" min="40" max="300" value="120" required>
                        </div>
                        <div class="col-md-3 col-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Preview Tinggi (px)</label>
                            <input type="number" class="form-control form-control-sm" id="settingPreviewH" name="preview_height" min="40" max="300" value="80" required>
                        </div>
                        <div class="col-md-3 col-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Maks. Simpan Lebar (px)</label>
                            <input type="number" class="form-control form-control-sm" id="settingSaveMaxW" name="save_max_width" min="0" max="4000" value="1200" title="0 = ukuran asli crop">
                        </div>
                        <div class="col-md-3 col-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Maks. Simpan Tinggi (px)</label>
                            <input type="number" class="form-control form-control-sm" id="settingSaveMaxH" name="save_max_height" min="0" max="4000" value="1200" title="0 = ukuran asli crop">
                        </div>
                    </div>

                    <div class="row mb-2">
                        <div class="col-md-4 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Cetak PDF Lampiran</label>
                            <div class="custom-control custom-switch mt-1">
                                <input type="checkbox" class="custom-control-input" id="settingIncludeInPrint" name="include_in_print" value="1">
                                <label class="custom-control-label small" for="settingIncludeInPrint">Ikutkan saat Cetak PDF</label>
                            </div>
                        </div>
                        <div class="col-md-4 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Lebar Cetak PDF (mm)</label>
                            <input type="number" class="form-control form-control-sm" id="settingPrintWidthMm" name="print_width_mm" min="40" max="190" value="185">
                        </div>
                        <div class="col-md-4 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Posisi Halaman PDF</label>
                            <select class="form-control form-control-sm" id="settingPrintPageMode" name="print_page_mode">
                                <option value="new_page">Halaman Baru (Full A4)</option>
                                <option value="inline">Gabung di Halaman 1</option>
                            </select>
                        </div>
                    </div>

                    <div class="row align-items-end">
                        <div class="col-md-7 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Keterangan / Petunjuk Upload (Opsional)</label>
                            <input type="text" class="form-control form-control-sm" id="settingLampiranDeskripsi" name="deskripsi" placeholder="Contoh: Scan ijazah terakhir yang terlihat jelas">
                        </div>
                        <div class="col-md-2 form-group mb-2 mb-md-0">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="settingLampiranAktif" name="aktif" value="1" checked>
                                <label class="custom-control-label small font-weight-bold" for="settingLampiranAktif">Aktif</label>
                            </div>
                        </div>
                        <div class="col-md-3 text-right">
                            <button type="button" class="btn btn-sm btn-secondary d-none" id="btnCancelEditLampiran">Batal</button>
                            <button type="submit" class="btn btn-sm btn-info font-weight-bold" id="btnSaveSettingLampiran">
                                <i class="fas fa-plus"></i> Tambah
                            </button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover mb-0 small" id="tabelSettingLampiran">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Lampiran</th>
                                <th>Rasio Crop</th>
                                <th>Ukuran Preview</th>
                                <th>Maks. Simpan</th>
                                <th class="text-center">Cetak PDF</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 110px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customLampiranAll)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-3">Belum ada lampiran tambahan.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customLampiranAll as $cl): ?>
                                    <tr>
                                        <td>
                                            <strong><?= esc($cl['nama']) ?></strong>
                                            <?php if (!empty($cl['deskripsi'])): ?>
                                                <br><small class="text-muted"><?= esc($cl['deskripsi']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= esc($cl['aspect_ratio']) ?></td>
                                        <td><?= (int)$cl['preview_width'] ?> x <?= (int)$cl['preview_height'] ?> px</td>
                                        <td><?= ((int)$cl['save_max_width'] > 0 || (int)$cl['save_max_height'] > 0) ? ((int)$cl['save_max_width'] . ' x ' . (int)$cl['save_max_height'] . ' px') : 'Asli' ?></td>
                                        <td class="text-center">
                                            <?php if (!empty($cl['include_in_print'])): ?>
                                                <span class="badge badge-info">Ya (<?= (int)($cl['print_width_mm'] ?? 150) ?>mm)</span>
                                            <?php else: ?>
                                                <span class="badge badge-light text-muted">Tidak</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-<?= !empty($cl['aktif']) ? 'success' : 'secondary' ?>">
                                                <?= !empty($cl['aktif']) ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-xs btn-warning btn-edit-setting-lampiran" data-item="<?= esc(json_encode($cl), 'attr') ?>" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-xs btn-<?= !empty($cl['aktif']) ? 'secondary' : 'success' ?> btn-toggle-setting-lampiran" data-kode="<?= esc($cl['kode']) ?>" title="Aktif / Nonaktifkan">
                                                <i class="fas fa-power-off"></i>
                                            </button>
                                            <button type="button" class="btn btn-xs btn-danger btn-delete-setting-lampiran" data-kode="<?= esc($cl['kode']) ?>" data-nama="<?= esc($cl['nama']) ?>" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Perubahan pengaturan akan langsung tampil setelah halaman dimuat ulang.</small>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<!-- Image Upload Helper -->
<script src="<?= base_url('helpers/js/image-upload-helper.js') ?>"></script>
<script>
    let cropperBerkas = null;
    let selectedFileBerkas = null;
    let currentIdGuru = null;
    let perspectiveMode = false;
    let perspectiveHandles = {
        tl: {
            x: 20,
            y: 20
        },
        tr: {
            x: 80,
            y: 20
        },
        bl: {
            x: 20,
            y: 80
        },
        br: {
            x: 80,
            y: 80
        }
    };
    let perspectiveCanvas = null;
    let perspectiveCtx = null;
    let perspectiveImage = null;
    let currentDraggedHandle = null;
    let cropBoxBounds = null;

    // Inisialisasi DataTable
    document.addEventListener('DOMContentLoaded', function() {
        const filterStatusGuru = $('#filterStatusGuru');
        let selectedStatusGuru = filterStatusGuru.length ? String(filterStatusGuru.val() ?? '1') : '1';
        let selectedTpqArray = [];

        $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
            if (!settings || !settings.nTable || settings.nTable.id !== 'tabelBerkasLampiran') {
                return true;
            }
            const rowObj = settings.aoData && settings.aoData[dataIndex] ? settings.aoData[dataIndex] : null;
            const row = rowObj ? rowObj.nTr : null;
            if (!row) {
                return true;
            }
            const $row = $(row);
            if (selectedStatusGuru !== '') {
                const rowStatus = String($row.attr('data-status-guru') || '0');
                if (rowStatus !== selectedStatusGuru) {
                    return false;
                }
            }
            if (selectedTpqArray.length > 0) {
                const rowIdTpq = String($row.attr('data-idtpq') || '');
                if (selectedTpqArray.indexOf(rowIdTpq) === -1) {
                    return false;
                }
            }
            return true;
        });

        const table = initializeDataTableScrollX("#tabelBerkasLampiran", [], {
            "pageLength": 25,
            "lengthChange": true
        });

        // Terapkan filter default (Guru Aktif) segera setelah DataTable siap
        if (table) {
            table.draw();
        }

        filterStatusGuru.on('change', function() {
            selectedStatusGuru = String($(this).val() ?? '');
            if (table) table.draw();
        });

        <?php if (in_groups('Admin')): ?>
            // Filter TPQ untuk Admin dengan Select2 Multiple
            const filterTpq = $('#filterTpq');
            const filterStorageKey = 'berkasLampiran_filter_tpq';

            // Inisialisasi Select2 untuk filter TPQ (multiple select)
            filterTpq.select2({
                placeholder: 'Pilih TPQ (bisa pilih beberapa)...',
                allowClear: true,
                width: '100%',
                theme: 'bootstrap4',
                language: 'id',
                closeOnSelect: false // Tidak menutup dropdown saat memilih (untuk multiple selection)
            });

            // Fungsi untuk menyimpan filter TPQ ke localStorage
            function saveFilterTpq() {
                const selectedTpq = filterTpq.val() || [];
                localStorage.setItem(filterStorageKey, JSON.stringify(selectedTpq));
            }

            // Fungsi untuk memuat filter TPQ dari localStorage
            function loadFilterTpq() {
                try {
                    const savedTpqStr = localStorage.getItem(filterStorageKey);
                    if (savedTpqStr !== null && savedTpqStr !== '') {
                        let savedTpq = [];
                        try {
                            savedTpq = JSON.parse(savedTpqStr);
                            if (!Array.isArray(savedTpq)) {
                                savedTpq = savedTpqStr ? [savedTpqStr] : [];
                            }
                        } catch (e) {
                            savedTpq = savedTpqStr ? [savedTpqStr] : [];
                        }

                        if (savedTpq.length > 0) {
                            const validValues = [];
                            savedTpq.forEach(function(value) {
                                const optionExists = filterTpq.find('option[value="' + value + '"]').length > 0;
                                if (optionExists) {
                                    validValues.push(value);
                                }
                            });

                            if (validValues.length > 0) {
                                filterTpq.val(validValues).trigger('change.select2');
                                setTimeout(function() {
                                    filterTpq.trigger('change');
                                }, 100);
                            }
                        }
                    }
                } catch (e) {
                    console.error('Error loading filter TPQ from localStorage:', e);
                }
            }

            // Load filter saat halaman dimuat (setelah Select2 siap)
            setTimeout(function() {
                loadFilterTpq();
            }, 200);

            filterTpq.on('change', function() {
                const selectedTpq = $(this).val() || [];
                selectedTpqArray = Array.isArray(selectedTpq) ? selectedTpq : (selectedTpq ? [selectedTpq] : []);
                saveFilterTpq();
                if (table) table.draw();
            });
        <?php endif; ?>

        // Handle perubahan tipe berkas untuk menampilkan/sembunyikan dropdown bank
        $('#uploadNamaBerkas').on('change', function() {
            const selectedBerkas = $(this).val();
            if (selectedBerkas === 'Buku Rekening') {
                $('#dataBerkasGroup').show();
                $('#uploadDataBerkas').prop('required', true);
            } else {
                $('#dataBerkasGroup').hide();
                $('#uploadDataBerkas').val('');
                $('#uploadDataBerkas').prop('required', false);
            }
        });

        // Handle preview image: single click untuk memperbesar, double click untuk buka di tab baru
        $(document).on('click', '.preview-image', function(e) {
            const imageUrl = $(this).data('image-url');
            if (!imageUrl) return;

            // Delay untuk membedakan single click dan double click
            const $img = $(this);
            if ($img.data('clickTimer')) {
                clearTimeout($img.data('clickTimer'));
                $img.removeData('clickTimer');

                // Ini adalah double click
                window.open(imageUrl, '_blank');
            } else {
                // Set timer untuk single click
                const timer = setTimeout(function() {
                    // Single click: buka modal dengan gambar diperbesar
                    $('#previewEnlargedImage').attr('src', imageUrl);

                    // Cek apakah ini gambar BPR atau BRK
                    const idGuru = $img.data('id-guru');
                    const bankType = $img.data('bank-type');
                    const noRek = $img.data('no-rek') || '';

                    if (bankType && (bankType === 'BPR' || bankType === 'BRK')) {
                        // Tampilkan form no rekening
                        $('#noRekFormContainer').show();
                        $('#updateNoRekIdGuru').val(idGuru);
                        $('#updateNoRekBankType').val(bankType);
                        $('#updateNoRekInput').val(noRek);

                        // Update label dan help text berdasarkan bank type
                        if (bankType === 'BPR') {
                            $('#updateNoRekLabel').text('No. Rekening BPR (11 digit)');
                            $('#updateNoRekHelp').text('Masukkan 11 digit nomor rekening BPR (hanya angka)');
                            $('#updateNoRekInput').attr('maxlength', '11');
                        } else {
                            $('#updateNoRekLabel').text('No. Rekening BRK (10 digit)');
                            $('#updateNoRekHelp').text('Masukkan 10 digit nomor rekening BRK (hanya angka)');
                            $('#updateNoRekInput').attr('maxlength', '10');
                        }
                    } else {
                        // Sembunyikan form untuk KTP/KK
                        $('#noRekFormContainer').hide();
                    }

                    $('#modalImagePreview').modal('show');
                    $img.removeData('clickTimer');
                }, 250); // Delay 250ms untuk membedakan dengan double click

                $img.data('clickTimer', timer);
            }
        });
    });

    // Function untuk membuka modal upload
    // Function untuk membuka modal upload dengan tipe berkas yang sudah dipilih
    function openUploadModalWithType(idGuru, namaGuru, namaBerkas, dataBerkas = null) {
        currentIdGuru = idGuru;
        $('#uploadIdGuru').val(idGuru);
        $('#uploadNamaGuru').val(namaGuru);
        $('#fileBerkas').val('');
        $('#previewContainer').hide();
        $('#btnUploadBerkasFromForm').hide();
        $('#existingImageContainer').hide();
        $('#btnUseExisting').hide();
        $('#editModeInfo').hide();

        // Reset cropper jika ada
        if (cropperBerkas) {
            cropperBerkas.destroy();
            cropperBerkas = null;
        }

        // Simpan nilai ke window SEBELUM set ke form
        window.savedCropNamaBerkas = namaBerkas;
        if (namaBerkas === 'Buku Rekening') {
            // Jika Buku Rekening, gunakan parameter dataBerkas jika ada, atau ambil dari existing
            if (dataBerkas) {
                window.savedCropDataBerkas = dataBerkas;
            } else {
                const existingDataBerkas = $('#uploadDataBerkas').val();
                if (existingDataBerkas) {
                    window.savedCropDataBerkas = existingDataBerkas;
                } else {
                    window.savedCropDataBerkas = null;
                }
            }
        } else {
            window.savedCropDataBerkas = null;
        }

        // Set tipe berkas yang dipilih
        $('#uploadNamaBerkas').val(namaBerkas);
        $('#uploadNamaBerkas').prop('disabled', true); // Disable karena sudah dipilih dari kolom

        // Jika Buku Rekening, tampilkan dropdown bank
        if (namaBerkas === 'Buku Rekening') {
            $('#dataBerkasGroup').show();
            $('#uploadDataBerkas').prop('required', true);
            // Jika dataBerkas diberikan sebagai parameter, set dan disable dropdown
            if (dataBerkas) {
                $('#uploadDataBerkas').val(dataBerkas);
                $('#uploadDataBerkas').prop('disabled', true);
            } else {
                $('#uploadDataBerkas').prop('disabled', false);
                // Set nilai bank jika sudah ada di window
                if (window.savedCropDataBerkas) {
                    $('#uploadDataBerkas').val(window.savedCropDataBerkas);
                }
            }
        } else {
            $('#dataBerkasGroup').hide();
            $('#uploadDataBerkas').prop('required', false);
            $('#uploadDataBerkas').val('');
            $('#uploadDataBerkas').prop('disabled', false);
        }

        window.currentEditBerkasData = null;

        // Buka modal setelah semua set
        $('#modalUploadBerkas').modal('show');
    }

    // Event handler untuk menyimpan nilai bank saat user memilih
    $(document).on('change', '#uploadDataBerkas', function() {
        const dataBerkas = $(this).val();
        if (dataBerkas) {
            window.savedCropDataBerkas = dataBerkas;
        }
    });

    // Event handler untuk menyimpan nilai tipe berkas saat user memilih
    $(document).on('change', '#uploadNamaBerkas', function() {
        const namaBerkas = $(this).val();
        if (namaBerkas) {
            window.savedCropNamaBerkas = namaBerkas;
            // Jika bukan Buku Rekening, reset nilai bank
            if (namaBerkas !== 'Buku Rekening') {
                window.savedCropDataBerkas = null;
            }
        }
    });

    function openUploadModal(idGuru, namaGuru, isEditMode = false, existingBerkasData = null) {
        currentIdGuru = idGuru;
        $('#uploadIdGuru').val(idGuru);
        $('#uploadNamaGuru').val(namaGuru);
        $('#fileBerkas').val('');
        $('#previewContainer').hide();
        $('#btnUploadBerkasFromForm').hide();
        $('#existingImageContainer').hide();
        $('#btnUseExisting').hide();
        $('#editModeInfo').hide();

        // Reset cropper jika ada
        if (cropperBerkas) {
            cropperBerkas.destroy();
            cropperBerkas = null;
        }

        // Jika mode edit dan ada data existing
        if (isEditMode && existingBerkasData) {
            $('#uploadNamaBerkas').val(existingBerkasData.NamaBerkas);
            $('#uploadNamaBerkas').prop('disabled', true); // Disable dropdown karena sudah ada

            // Jika Buku Rekening, tampilkan DataBerkas
            if (existingBerkasData.NamaBerkas === 'Buku Rekening') {
                $('#uploadDataBerkas').val(existingBerkasData.DataBerkas || '');
                $('#uploadDataBerkas').prop('disabled', true);
                $('#dataBerkasGroup').show();
            }

            // Tampilkan gambar existing
            const imageUrl = '<?= base_url('uploads/berkas/') ?>' + existingBerkasData.NamaFile;
            $('#existingImage').attr('src', imageUrl);
            $('#existingImageContainer').show();
            $('#btnUseExisting').show();
            $('#editModeInfo').show();

            // Simpan data existing untuk digunakan nanti
            window.currentEditBerkasData = existingBerkasData;
        } else {
            // Mode upload baru
            $('#uploadNamaBerkas').val('');
            $('#uploadNamaBerkas').prop('disabled', false);
            $('#uploadDataBerkas').val('');
            $('#uploadDataBerkas').prop('disabled', false);
            $('#dataBerkasGroup').hide();
            window.currentEditBerkasData = null;
        }

        $('#modalUploadBerkas').modal('show');
    }

    // Function untuk menggunakan gambar existing (tanpa upload baru)
    function useExistingImage() {
        if (!window.currentEditBerkasData) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Data berkas tidak ditemukan'
            });
            return;
        }

        Swal.fire({
            title: 'Menyimpan...',
            text: 'Sedang menyimpan perubahan...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Kirim request untuk update (hanya update metadata jika perlu, atau tidak perlu update karena file sama)
        // Karena file sama, kita bisa langsung close modal dan reload
        Swal.close();
        Swal.fire({
            icon: 'info',
            title: 'Informasi',
            text: 'Gambar tetap menggunakan yang saat ini. Tidak ada perubahan yang disimpan.',
            timer: 1500,
            showConfirmButton: false
        }).then(() => {
            $('#modalUploadBerkas').modal('hide');
        });
    }

    // Function untuk crop gambar existing
    function cropExistingImage() {
        const existingImageSrc = $('#existingImage').attr('src');
        if (!existingImageSrc) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gambar tidak ditemukan'
            });
            return;
        }

        // Simpan nilai tipe berkas dan bank sebelum buka modal crop
        const namaBerkas = $('#uploadNamaBerkas').val();
        const dataBerkas = $('#uploadDataBerkas').val();

        // Buka modal crop dengan gambar existing dan tipe berkas
        showCropModalBerkas(existingImageSrc, namaBerkas);
    }

    // Function untuk menghapus gambar existing dan upload baru
    function removeExistingImage() {
        $('#existingImageContainer').hide();
        $('#btnUseExisting').hide();
        $('#fileBerkas').prop('required', true);
        $('#editModeInfo').hide();
    }

    // Handle file input change
    $('#fileBerkas').on('change', function(e) {
        const file = e.target.files[0];
        if (!file) {
            return;
        }

        // Validasi ukuran file (max 25MB untuk PDF & gambar, otomatis dikompresi)
        const maxSize = 26214400; // 25MB
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (file.size > maxSize) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: isPdf
                    ? 'Ukuran file PDF terlalu besar. Maksimal 25MB'
                    : 'Ukuran file terlalu besar. Maksimal 25MB. File akan otomatis di-compress setelah crop.'
            });
            $(this).val('');
            return;
        }

        // Validasi tipe file
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'application/pdf'];
        if (!allowedTypes.includes(file.type) && !isPdf) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'Tipe file tidak diizinkan. Hanya JPG, JPEG, PNG, atau PDF'
            });
            $(this).val('');
            return;
        }

        selectedFileBerkas = file;

        // Sembunyikan existing image container jika ada
        $('#existingImageContainer').hide();
        $('#btnUseExisting').hide();
        $('#previewContainer').hide();
        $('#btnUploadBerkasFromForm').hide();
        $('#croppedImageData').val('');

        // Validasi tipe berkas dan data berkas sudah dipilih
        const namaBerkas = $('#uploadNamaBerkas').val();
        if (!namaBerkas) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Silakan pilih Tipe Berkas terlebih dahulu'
            });
            $(this).val('');
            return;
        }

        // Simpan nilai tipe berkas dan bank ke window untuk digunakan saat crop
        // SELALU simpan nilai terbaru dari form sebelum membuka modal crop
        // Ambil nilai langsung dari form untuk memastikan nilai terbaru
        const currentNamaBerkas = $('#uploadNamaBerkas').val();
        const currentDataBerkas = $('#uploadDataBerkas').val();

        window.savedCropNamaBerkas = currentNamaBerkas || namaBerkas;

        if (currentNamaBerkas === 'Buku Rekening' || namaBerkas === 'Buku Rekening') {
            if (!currentDataBerkas) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan pilih Nama Bank terlebih dahulu'
                });
                $(this).val('');
                return;
            }
            window.savedCropDataBerkas = currentDataBerkas;
        } else {
            window.savedCropDataBerkas = null;
        }

        // Check if file is PDF
        if (isPdf) {
            Swal.fire({
                title: 'Mengkonversi PDF...',
                text: 'Mohon tunggu, sedang mengkonversi halaman pertama PDF ke gambar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            renderPdfFirstPageViaPdfJs(file, 2000).then(function(imgData) {
                Swal.close();
                showCropModalBerkas(imgData, window.savedCropNamaBerkas);
            }).catch(function() {
                const formData = new FormData();
                formData.append('pdfFile', file);

                $.ajax({
                    url: '<?= base_url('backend/guru/convertPdfForCrop') ?>',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.close();
                        if (response.success) {
                            showCropModalBerkas(response.imageData, window.savedCropNamaBerkas);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message || 'Gagal mengkonversi PDF'
                            });
                            $('#fileBerkas').val('');
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        let errorMessage = 'Terjadi kesalahan saat mengkonversi PDF';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: errorMessage
                        });
                        $('#fileBerkas').val('');
                    }
                });
            });
        } else {
            const reader = new FileReader();
            reader.onload = function(e) {
                downscaleImageClientIfHuge(e.target.result, 2400, function(readyImg) {
                    showCropModalBerkas(readyImg, window.savedCropNamaBerkas);
                });
            };
            reader.readAsDataURL(file);
        }
    });

    async function renderPdfFirstPageViaPdfJs(file, maxSide) {
        if (typeof pdfjsLib === 'undefined') {
            throw new Error('PDF.js unavailable');
        }
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        const buf = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: buf }).promise;
        const page = await pdf.getPage(1);
        const baseVp = page.getViewport({ scale: 1 });
        const longest = Math.max(baseVp.width, baseVp.height) || 1000;
        const scale = Math.min(3.0, Math.max(1.2, (maxSide || 2000) / longest));
        const vp = page.getViewport({ scale: scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(vp.width);
        canvas.height = Math.round(vp.height);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        await page.render({ canvasContext: ctx, viewport: vp }).promise;
        return canvas.toDataURL('image/jpeg', 0.90);
    }

    function downscaleImageClientIfHuge(dataUrl, maxSide, cb) {
        const img = new Image();
        img.onload = function() {
            const w = img.naturalWidth || img.width;
            const h = img.naturalHeight || img.height;
            const longest = Math.max(w, h);
            if (!longest || longest <= maxSide) {
                cb(dataUrl);
                return;
            }
            const ratio = maxSide / longest;
            const nw = Math.max(1, Math.round(w * ratio));
            const nh = Math.max(1, Math.round(h * ratio));
            const c = document.createElement('canvas');
            c.width = nw;
            c.height = nh;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, nw, nh);
            ctx.drawImage(img, 0, 0, nw, nh);
            cb(c.toDataURL('image/jpeg', 0.90));
        };
        img.onerror = function() { cb(dataUrl); };
        img.src = dataUrl;
    }

    // Function untuk menampilkan modal crop
    function showCropModalBerkas(imageUrl, namaBerkas = null) {
        const imageElement = document.getElementById('imageToCropBerkas');

        if (cropperBerkas) {
            cropperBerkas.destroy();
            cropperBerkas = null;
        }

        // Tentukan apakah ini dari modal edit atau modal upload
        const isFromEditModal = $('#modalEditBerkas').is(':visible') || window.currentEditBerkasData;

        // Jika namaBerkas tidak diberikan, ambil dari form yang sesuai
        if (!namaBerkas) {
            if (isFromEditModal) {
                namaBerkas = window.savedCropNamaBerkas || $('#editNamaBerkas').val();
            } else {
                namaBerkas = window.savedCropNamaBerkas || $('#uploadNamaBerkas').val();
            }
        }

        // Simpan namaBerkas untuk digunakan saat inisialisasi cropper
        window.currentCropNamaBerkas = namaBerkas;

        // Pastikan nilai bank juga tersimpan
        if (!window.savedCropDataBerkas && namaBerkas === 'Buku Rekening') {
            if (isFromEditModal) {
                window.savedCropDataBerkas = $('#editDataBerkas').val();
            } else {
                window.savedCropDataBerkas = $('#uploadDataBerkas').val();
            }
        }

        imageElement.src = imageUrl;

        // Tutup modal yang sesuai (edit atau upload) sementara, akan dibuka kembali setelah crop selesai
        if (isFromEditModal) {
            $('#modalEditBerkas').modal('hide');
            $('#modalCropBerkas').off('shown.bs.modal');

            // Tunggu modal edit tertutup, baru buka modal crop
            $('#modalEditBerkas').one('hidden.bs.modal', function() {
                $('#modalCropBerkas').modal('show');
            });
        } else {
            // Jika dari modal upload, simpan nilai SEBELUM menutup modal
            // Ambil nilai langsung dari form untuk memastikan nilai terbaru
            const namaBerkas = $('#uploadNamaBerkas').val();
            const dataBerkas = $('#uploadDataBerkas').val();

            // Simpan ke window untuk digunakan setelah crop
            if (namaBerkas) {
                window.savedCropNamaBerkas = namaBerkas;
            }
            if (dataBerkas) {
                window.savedCropDataBerkas = dataBerkas;
            } else if (namaBerkas !== 'Buku Rekening') {
                // Jika bukan Buku Rekening, pastikan dataBerkas null
                window.savedCropDataBerkas = null;
            }

            // Set flag bahwa kita sedang membuka modal crop
            window.isOpeningCropModal = true;

            $('#modalUploadBerkas').modal('hide');
            $('#modalCropBerkas').off('shown.bs.modal');

            // Tunggu modal upload tertutup, baru buka modal crop
            $('#modalUploadBerkas').one('hidden.bs.modal', function() {
                $('#modalCropBerkas').modal('show');
            });
        }

        $('#modalCropBerkas').on('shown.bs.modal', function() {
            // Disable tombol rotate sampai cropper siap
            $('#btnRotateLeft').prop('disabled', true);
            $('#btnRotateRight').prop('disabled', true);

            if (cropperBerkas) {
                cropperBerkas.destroy();
                cropperBerkas = null;
            }

            const currentSrc = imageElement.src;
            imageElement.src = '';
            imageElement.src = currentSrc;

            imageElement.onload = function() {
                setTimeout(function() {
                    if (typeof Cropper === 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Library Cropper.js belum dimuat. Silakan refresh halaman.'
                        });
                        return;
                    }

                    if (!imageElement.src || imageElement.offsetWidth === 0) return;

                    if (cropperBerkas) {
                        cropperBerkas.destroy();
                        cropperBerkas = null;
                    }

                    try {
                        // Pastikan container memiliki ukuran yang tepat
                        const cropContainer = document.getElementById('cropContainerBerkas');
                        if (cropContainer) {
                            // Set container height berdasarkan viewport
                            const maxHeight = window.innerHeight - 200; // Kurangi untuk header dan footer
                            cropContainer.style.maxHeight = maxHeight + 'px';
                            cropContainer.style.height = maxHeight + 'px';
                        }

                        // Tentukan aspect ratio berdasarkan tipe berkas
                        let aspectRatio = NaN; // Default: free aspect ratio
                        let aspectRatioFixed = false; // Apakah aspect ratio fixed atau bisa di-adjust
                        const namaBerkas = window.currentCropNamaBerkas || $('#uploadNamaBerkas').val();

                        if (namaBerkas === 'KTP') {
                            // KTP Indonesia: 85.6mm x 53.98mm = 1.585 (FIXED)
                            aspectRatio = 85.6 / 53.98; // = 1.585
                            aspectRatioFixed = true;
                        } else if (namaBerkas === 'KK') {
                            // KK: A4 Landscape (297mm x 210mm = 1.414) (FIXED)
                            aspectRatio = 297 / 210; // = 1.414 (A4 Landscape)
                            aspectRatioFixed = true; // Fixed ratio
                        } else if (namaBerkas === 'Buku Rekening') {
                            // Buku Rekening: A4 Portrait (210mm x 297mm = 0.707) (FIXED)
                            aspectRatio = 210 / 297; // = 0.707 (A4 Portrait)
                            aspectRatioFixed = true; // Fixed ratio
                        } else if (window.customLampiranConfig && window.customLampiranConfig[namaBerkas]) {
                            const cfgRatio = window.customLampiranConfig[namaBerkas].aspect_ratio || 'free';
                            const ratioMap = {
                                'a4_portrait': 210 / 297,
                                'a4_landscape': 297 / 210,
                                'ktp': 85.6 / 53.98,
                                '4_3': 4 / 3,
                                '3_4': 3 / 4,
                                '1_1': 1
                            };
                            if (ratioMap[cfgRatio]) {
                                aspectRatio = ratioMap[cfgRatio];
                                aspectRatioFixed = true;
                            }
                        }

                        // Simpan namaBerkas, aspectRatio, dan aspectRatioFixed untuk digunakan di ready callback dan rotate
                        const cropNamaBerkas = namaBerkas;
                        const cropAspectRatio = aspectRatio;
                        const cropAspectRatioFixed = aspectRatioFixed;

                        // Simpan aspect ratio ke window untuk digunakan saat rotate
                        window.currentCropAspectRatio = aspectRatio;
                        window.currentCropAspectRatioFixed = aspectRatioFixed;

                        cropperBerkas = new Cropper(imageElement, {
                            aspectRatio: aspectRatio, // Fixed untuk KTP, KK, dan Buku Rekening
                            viewMode: 1, // Restrict the crop box within the canvas
                            dragMode: 'move',
                            autoCropArea: 0.8,
                            restore: false,
                            guides: true,
                            center: true,
                            highlight: false,
                            cropBoxMovable: true,
                            cropBoxResizable: true,
                            toggleDragModeOnDblclick: false,
                            responsive: true,
                            minContainerWidth: 200,
                            minContainerHeight: 200,
                            ready: function() {
                                console.log('Cropper Berkas initialized successfully');

                                // Enable tombol rotate setelah cropper siap
                                $('#btnRotateLeft').prop('disabled', false);
                                $('#btnRotateRight').prop('disabled', false);
                                $('#btnTogglePerspective').prop('disabled', false);

                                // Initialize perspective canvas
                                initPerspectiveCanvas();

                                // Pastikan gambar terlihat utuh setelah cropper siap
                                try {
                                    if (this.cropper && typeof this.cropper.scaleToFit === 'function') {
                                        this.cropper.scaleToFit();
                                    } else if (this.cropper && typeof this.cropper.reset === 'function') {
                                        // Fallback: reset untuk memastikan gambar terlihat utuh
                                        this.cropper.reset();
                                    }
                                } catch (e) {
                                    console.log('Error in cropper ready callback:', e);
                                }
                            }
                        });
                    } catch (error) {
                        console.error('Error initializing cropper:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menginisialisasi cropper: ' + error.message
                        });
                    }
                }, 500);
            };

            if (imageElement.complete) {
                imageElement.onload();
            } else {
                imageElement.addEventListener('load', imageElement.onload, {
                    once: true
                });
            }
        });
    }

    // Function untuk rotate gambar ke kiri (90 derajat counterclockwise)
    $('#btnRotateLeft').on('click', function() {
        if (cropperBerkas) {
            cropperBerkas.rotate(-90);
            // Setelah rotate, sesuaikan crop box dengan ukuran gambar yang baru
            setTimeout(function() {
                if (cropperBerkas) {
                    try {
                        const canvasData = cropperBerkas.getCanvasData();
                        const containerData = cropperBerkas.getContainerData();

                        if (canvasData && containerData) {
                            // Jika aspect ratio fixed, pastikan crop box mengikuti aspect ratio
                            const aspectRatio = window.currentCropAspectRatio;
                            const isFixedRatio = window.currentCropAspectRatioFixed && !isNaN(aspectRatio);

                            let cropBoxWidth, cropBoxHeight;

                            if (isFixedRatio) {
                                // Untuk fixed ratio, hitung berdasarkan aspect ratio
                                const maxSize = Math.min(canvasData.width * 0.8, canvasData.height * 0.8, containerData.width, containerData.height);

                                if (canvasData.width > canvasData.height) {
                                    // Landscape: width lebih besar
                                    cropBoxWidth = Math.min(maxSize, containerData.width);
                                    cropBoxHeight = cropBoxWidth / aspectRatio;

                                    // Jika height terlalu besar, sesuaikan
                                    if (cropBoxHeight > containerData.height) {
                                        cropBoxHeight = Math.min(containerData.height, canvasData.height * 0.8);
                                        cropBoxWidth = cropBoxHeight * aspectRatio;
                                    }
                                } else {
                                    // Portrait: height lebih besar
                                    cropBoxHeight = Math.min(maxSize, containerData.height);
                                    cropBoxWidth = cropBoxHeight * aspectRatio;

                                    // Jika width terlalu besar, sesuaikan
                                    if (cropBoxWidth > containerData.width) {
                                        cropBoxWidth = Math.min(containerData.width, canvasData.width * 0.8);
                                        cropBoxHeight = cropBoxWidth / aspectRatio;
                                    }
                                }
                            } else {
                                // Free aspect ratio: hitung berdasarkan 80% dari canvas
                                cropBoxWidth = Math.min(canvasData.width * 0.8, containerData.width);
                                cropBoxHeight = Math.min(canvasData.height * 0.8, containerData.height);
                            }

                            // Pastikan aspect ratio tetap terjaga untuk fixed ratio
                            if (isFixedRatio && !isNaN(aspectRatio)) {
                                cropperBerkas.setAspectRatio(aspectRatio);
                            }

                            // Set posisi crop box di tengah container
                            const cropBoxLeft = (containerData.width - cropBoxWidth) / 2;
                            const cropBoxTop = (containerData.height - cropBoxHeight) / 2;

                            cropperBerkas.setCropBoxData({
                                left: cropBoxLeft,
                                top: cropBoxTop,
                                width: cropBoxWidth,
                                height: cropBoxHeight
                            });
                        }
                    } catch (e) {
                        console.log('Error adjusting crop box after rotate:', e);
                    }
                }
            }, 100);
        }
    });

    // Function untuk rotate gambar ke kanan (90 derajat clockwise)
    $('#btnRotateRight').on('click', function() {
        if (cropperBerkas) {
            cropperBerkas.rotate(90);
            // Setelah rotate, sesuaikan crop box dengan ukuran gambar yang baru
            setTimeout(function() {
                if (cropperBerkas) {
                    try {
                        const canvasData = cropperBerkas.getCanvasData();
                        const containerData = cropperBerkas.getContainerData();

                        if (canvasData && containerData) {
                            // Jika aspect ratio fixed, pastikan crop box mengikuti aspect ratio
                            const aspectRatio = window.currentCropAspectRatio;
                            const isFixedRatio = window.currentCropAspectRatioFixed && !isNaN(aspectRatio);

                            let cropBoxWidth, cropBoxHeight;

                            if (isFixedRatio) {
                                // Untuk fixed ratio, hitung berdasarkan aspect ratio
                                const maxSize = Math.min(canvasData.width * 0.8, canvasData.height * 0.8, containerData.width, containerData.height);

                                if (canvasData.width > canvasData.height) {
                                    // Landscape: width lebih besar
                                    cropBoxWidth = Math.min(maxSize, containerData.width);
                                    cropBoxHeight = cropBoxWidth / aspectRatio;

                                    // Jika height terlalu besar, sesuaikan
                                    if (cropBoxHeight > containerData.height) {
                                        cropBoxHeight = Math.min(containerData.height, canvasData.height * 0.8);
                                        cropBoxWidth = cropBoxHeight * aspectRatio;
                                    }
                                } else {
                                    // Portrait: height lebih besar
                                    cropBoxHeight = Math.min(maxSize, containerData.height);
                                    cropBoxWidth = cropBoxHeight * aspectRatio;

                                    // Jika width terlalu besar, sesuaikan
                                    if (cropBoxWidth > containerData.width) {
                                        cropBoxWidth = Math.min(containerData.width, canvasData.width * 0.8);
                                        cropBoxHeight = cropBoxWidth / aspectRatio;
                                    }
                                }
                            } else {
                                // Free aspect ratio: hitung berdasarkan 80% dari canvas
                                cropBoxWidth = Math.min(canvasData.width * 0.8, containerData.width);
                                cropBoxHeight = Math.min(canvasData.height * 0.8, containerData.height);
                            }

                            // Pastikan aspect ratio tetap terjaga untuk fixed ratio
                            if (isFixedRatio && !isNaN(aspectRatio)) {
                                cropperBerkas.setAspectRatio(aspectRatio);
                            }

                            // Set posisi crop box di tengah container
                            const cropBoxLeft = (containerData.width - cropBoxWidth) / 2;
                            const cropBoxTop = (containerData.height - cropBoxHeight) / 2;

                            cropperBerkas.setCropBoxData({
                                left: cropBoxLeft,
                                top: cropBoxTop,
                                width: cropBoxWidth,
                                height: cropBoxHeight
                            });
                        }
                    } catch (e) {
                        console.log('Error adjusting crop box after rotate:', e);
                    }
                }
            }, 100);
        }
    });

    // Function untuk initialize perspective canvas
    function initPerspectiveCanvas() {
        perspectiveCanvas = document.getElementById('perspectiveCanvas');
        if (perspectiveCanvas) {
            const container = document.getElementById('cropContainerBerkas');
            if (container) {
                const updateCanvasSize = () => {
                    const rect = container.getBoundingClientRect();
                    perspectiveCanvas.width = rect.width;
                    perspectiveCanvas.height = rect.height;
                    perspectiveCanvas.style.width = rect.width + 'px';
                    perspectiveCanvas.style.height = rect.height + 'px';
                    if (perspectiveCanvas.width && perspectiveCanvas.height) {
                        perspectiveCtx = perspectiveCanvas.getContext('2d');
                    }
                };
                updateCanvasSize();
            }
        }
    }

    // Function untuk toggle perspective mode
    $('#btnTogglePerspective').on('click', function() {
        console.log('Toggle perspective clicked');
        if (!cropperBerkas) {
            console.warn('Cropper not initialized');
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Cropper belum diinisialisasi'
            });
            return;
        }

        perspectiveMode = !perspectiveMode;
        console.log('Perspective mode:', perspectiveMode);

        if (perspectiveMode) {
            // Aktifkan mode perspektif
            const overlay = $('#perspectiveOverlay');
            overlay.addClass('active');
            $('#perspectiveModeInfo').hide();
            $('#perspectiveModeActive').show();
            $(this).removeClass('btn-warning').addClass('btn-success');
            $(this).html('<i class="fas fa-check"></i> Mode Perspektif Aktif');

            // Disable cropper interaction saat perspective mode aktif
            if (cropperBerkas) {
                cropperBerkas.setDragMode('none');
                cropperBerkas.disable();
                // Hide crop box dengan CSS
                $('.cropper-crop-box').css('display', 'none');
            }

            // Update canvas size
            initPerspectiveCanvas();

            // Ambil crop box data dan update handles
            if (cropperBerkas) {
                const cropBoxData = cropperBerkas.getCropBoxData();
                const container = document.getElementById('cropContainerBerkas');
                if (container) {
                    const rect = container.getBoundingClientRect();

                    // Update handles berdasarkan crop box
                    perspectiveHandles.tl = {
                        x: (cropBoxData.left / rect.width) * 100,
                        y: (cropBoxData.top / rect.height) * 100
                    };
                    perspectiveHandles.tr = {
                        x: ((cropBoxData.left + cropBoxData.width) / rect.width) * 100,
                        y: (cropBoxData.top / rect.height) * 100
                    };
                    perspectiveHandles.bl = {
                        x: (cropBoxData.left / rect.width) * 100,
                        y: ((cropBoxData.top + cropBoxData.height) / rect.height) * 100
                    };
                    perspectiveHandles.br = {
                        x: ((cropBoxData.left + cropBoxData.width) / rect.width) * 100,
                        y: ((cropBoxData.top + cropBoxData.height) / rect.height) * 100
                    };

                    updatePerspectiveHandlesPosition();

                    // Load image untuk preview
                    const originalCanvas = cropperBerkas.getCroppedCanvas({
                        imageSmoothingEnabled: true,
                        imageSmoothingQuality: 'high'
                    });

                    if (originalCanvas) {
                        const img = new Image();
                        img.onload = function() {
                            perspectiveImage = img;
                            drawPerspectivePreview();
                        };
                        img.src = originalCanvas.toDataURL();
                    }
                }
            }
        } else {
            // Nonaktifkan mode perspektif
            $('#perspectiveOverlay').removeClass('active');
            $('#perspectiveModeInfo').show();
            $('#perspectiveModeActive').hide();
            $(this).removeClass('btn-success').addClass('btn-warning');
            $(this).html('<i class="fas fa-project-diagram"></i> Mode Perspektif');

            // Enable cropper interaction kembali
            if (cropperBerkas) {
                cropperBerkas.enable();
                cropperBerkas.setDragMode('move');
                // Show crop box kembali
                $('.cropper-crop-box').css('display', '');
            }
        }
    });

    // Function untuk update position handles
    function updatePerspectiveHandlesPosition() {
        $('#handleTL').css({
            left: perspectiveHandles.tl.x + '%',
            top: perspectiveHandles.tl.y + '%'
        });
        $('#handleTR').css({
            right: (100 - perspectiveHandles.tr.x) + '%',
            top: perspectiveHandles.tr.y + '%'
        });
        $('#handleBL').css({
            left: perspectiveHandles.bl.x + '%',
            bottom: (100 - perspectiveHandles.bl.y) + '%'
        });
        $('#handleBR').css({
            right: (100 - perspectiveHandles.br.x) + '%',
            bottom: (100 - perspectiveHandles.br.y) + '%'
        });

        updatePerspectiveLines();
        if (perspectiveMode && perspectiveImage) {
            drawPerspectivePreview();
        }
    }

    // Function untuk update perspective lines
    function updatePerspectiveLines() {
        const container = document.getElementById('cropContainerBerkas');
        if (!container) return;
        const rect = container.getBoundingClientRect();

        const tl = {
            x: (perspectiveHandles.tl.x / 100) * rect.width,
            y: (perspectiveHandles.tl.y / 100) * rect.height
        };
        const tr = {
            x: (perspectiveHandles.tr.x / 100) * rect.width,
            y: (perspectiveHandles.tr.y / 100) * rect.height
        };
        const bl = {
            x: (perspectiveHandles.bl.x / 100) * rect.width,
            y: (perspectiveHandles.bl.y / 100) * rect.height
        };
        const br = {
            x: (perspectiveHandles.br.x / 100) * rect.width,
            y: (perspectiveHandles.br.y / 100) * rect.height
        };

        const dist1 = Math.sqrt(Math.pow(tr.x - tl.x, 2) + Math.pow(tr.y - tl.y, 2));
        const angle1 = Math.atan2(tr.y - tl.y, tr.x - tl.x) * 180 / Math.PI;
        $('#perspectiveLine1').css({
            left: tl.x + 'px',
            top: tl.y + 'px',
            width: dist1 + 'px',
            transform: 'rotate(' + angle1 + 'deg)',
            transformOrigin: '0 0'
        });

        const dist2 = Math.sqrt(Math.pow(br.x - tr.x, 2) + Math.pow(br.y - tr.y, 2));
        const angle2 = Math.atan2(br.y - tr.y, br.x - tr.x) * 180 / Math.PI;
        $('#perspectiveLine2').css({
            left: tr.x + 'px',
            top: tr.y + 'px',
            width: dist2 + 'px',
            transform: 'rotate(' + angle2 + 'deg)',
            transformOrigin: '0 0'
        });

        const dist3 = Math.sqrt(Math.pow(bl.x - br.x, 2) + Math.pow(bl.y - br.y, 2));
        const angle3 = Math.atan2(bl.y - br.y, bl.x - br.x) * 180 / Math.PI;
        $('#perspectiveLine3').css({
            left: br.x + 'px',
            top: br.y + 'px',
            width: dist3 + 'px',
            transform: 'rotate(' + angle3 + 'deg)',
            transformOrigin: '0 0'
        });

        const dist4 = Math.sqrt(Math.pow(tl.x - bl.x, 2) + Math.pow(tl.y - bl.y, 2));
        const angle4 = Math.atan2(tl.y - bl.y, tl.x - bl.x) * 180 / Math.PI;
        $('#perspectiveLine4').css({
            left: bl.x + 'px',
            top: bl.y + 'px',
            width: dist4 + 'px',
            transform: 'rotate(' + angle4 + 'deg)',
            transformOrigin: '0 0'
        });
    }

    // Function untuk draw perspective preview
    function drawPerspectivePreview() {
        if (!perspectiveCanvas || !perspectiveCtx || !perspectiveImage || !cropperBerkas) return;
        const container = document.getElementById('cropContainerBerkas');
        if (!container) return;
        const rect = container.getBoundingClientRect();

        if (perspectiveCanvas.width !== rect.width || perspectiveCanvas.height !== rect.height) {
            perspectiveCanvas.width = rect.width;
            perspectiveCanvas.height = rect.height;
        }

        perspectiveCtx.clearRect(0, 0, perspectiveCanvas.width, perspectiveCanvas.height);
        const cropBoxData = cropperBerkas.getCropBoxData();

        // Simplified preview - hanya draw outline, transform akan dilakukan saat save
        perspectiveCtx.strokeStyle = 'rgba(0, 123, 255, 0.5)';
        perspectiveCtx.lineWidth = 2;
        perspectiveCtx.beginPath();
        const tl = {
            x: (perspectiveHandles.tl.x / 100) * rect.width,
            y: (perspectiveHandles.tl.y / 100) * rect.height
        };
        const tr = {
            x: (perspectiveHandles.tr.x / 100) * rect.width,
            y: (perspectiveHandles.tr.y / 100) * rect.height
        };
        const bl = {
            x: (perspectiveHandles.bl.x / 100) * rect.width,
            y: (perspectiveHandles.bl.y / 100) * rect.height
        };
        const br = {
            x: (perspectiveHandles.br.x / 100) * rect.width,
            y: (perspectiveHandles.br.y / 100) * rect.height
        };
        perspectiveCtx.moveTo(tl.x, tl.y);
        perspectiveCtx.lineTo(tr.x, tr.y);
        perspectiveCtx.lineTo(br.x, br.y);
        perspectiveCtx.lineTo(bl.x, bl.y);
        perspectiveCtx.closePath();
        perspectiveCtx.stroke();
    }

    // Drag handlers untuk perspective handles
    $(document).on('mousedown touchstart', '.perspective-handle', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!perspectiveMode) return;

        currentDraggedHandle = $(this).data('handle');
        const container = document.getElementById('cropContainerBerkas');
        const rect = container.getBoundingClientRect();

        function moveHandle(e) {
            const clientX = e.clientX || (e.touches && e.touches[0].clientX);
            const clientY = e.clientY || (e.touches && e.touches[0].clientY);
            if (!clientX || !clientY) return;

            const x = ((clientX - rect.left) / rect.width) * 100;
            const y = ((clientY - rect.top) / rect.height) * 100;
            const clampedX = Math.max(0, Math.min(100, x));
            const clampedY = Math.max(0, Math.min(100, y));

            perspectiveHandles[currentDraggedHandle] = {
                x: clampedX,
                y: clampedY
            };
            updatePerspectiveHandlesPosition();
        }

        function stopDrag() {
            currentDraggedHandle = null;
            $(document).off('mousemove touchmove', moveHandle);
            $(document).off('mouseup touchend', stopDrag);
        }

        $(document).on('mousemove touchmove', moveHandle);
        $(document).on('mouseup touchend', stopDrag);
        return false;
    });

    // Function untuk apply perspective crop saat save
    function applyPerspectiveCrop() {
        if (!perspectiveMode || !cropperBerkas) return null;

        // Get original cropped image
        const originalCanvas = cropperBerkas.getCroppedCanvas({
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        if (!originalCanvas) return null;

        const cropBoxData = cropperBerkas.getCropBoxData();

        // Create output canvas dengan ukuran crop box
        const outputCanvas = document.createElement('canvas');
        outputCanvas.width = cropBoxData.width;
        outputCanvas.height = cropBoxData.height;

        const outputCtx = outputCanvas.getContext('2d');
        outputCtx.imageSmoothingEnabled = true;
        outputCtx.imageSmoothingQuality = 'high';

        // Source quad dari perspective handles (relatif ke container)
        const container = document.getElementById('cropContainerBerkas');
        if (!container) return originalCanvas;

        const rect = container.getBoundingClientRect();

        // Convert perspective handles ke koordinat relatif crop box
        const srcTL = {
            x: ((perspectiveHandles.tl.x / 100) * rect.width - cropBoxData.left) / cropBoxData.width,
            y: ((perspectiveHandles.tl.y / 100) * rect.height - cropBoxData.top) / cropBoxData.height
        };
        const srcTR = {
            x: ((perspectiveHandles.tr.x / 100) * rect.width - cropBoxData.left) / cropBoxData.width,
            y: ((perspectiveHandles.tr.y / 100) * rect.height - cropBoxData.top) / cropBoxData.height
        };
        const srcBL = {
            x: ((perspectiveHandles.bl.x / 100) * rect.width - cropBoxData.left) / cropBoxData.width,
            y: ((perspectiveHandles.bl.y / 100) * rect.height - cropBoxData.top) / cropBoxData.height
        };
        const srcBR = {
            x: ((perspectiveHandles.br.x / 100) * rect.width - cropBoxData.left) / cropBoxData.width,
            y: ((perspectiveHandles.br.y / 100) * rect.height - cropBoxData.top) / cropBoxData.height
        };

        // Apply perspective transform menggunakan bilinear interpolation
        const sourceImageData = originalCanvas.getContext('2d').getImageData(0, 0, originalCanvas.width, originalCanvas.height);
        const outputImageData = outputCtx.createImageData(outputCanvas.width, outputCanvas.height);

        // Isi semua pixel dengan warna putih terlebih dahulu
        for (let i = 0; i < outputImageData.data.length; i += 4) {
            outputImageData.data[i] = 255; // R
            outputImageData.data[i + 1] = 255; // G
            outputImageData.data[i + 2] = 255; // B
            outputImageData.data[i + 3] = 255; // A
        }

        for (let y = 0; y < outputCanvas.height; y++) {
            for (let x = 0; x < outputCanvas.width; x++) {
                const u = x / outputCanvas.width;
                const v = y / outputCanvas.height;

                // Bilinear interpolation pada source quad
                const topX = srcTL.x + (srcTR.x - srcTL.x) * u;
                const topY = srcTL.y + (srcTR.y - srcTL.y) * u;
                const bottomX = srcBL.x + (srcBR.x - srcBL.x) * u;
                const bottomY = srcBL.y + (srcBR.y - srcBL.y) * u;

                const srcX = topX + (bottomX - topX) * v;
                const srcY = topY + (bottomY - topY) * v;

                const mappedX = Math.floor(srcX * originalCanvas.width);
                const mappedY = Math.floor(srcY * originalCanvas.height);

                if (mappedX >= 0 && mappedX < originalCanvas.width && mappedY >= 0 && mappedY < originalCanvas.height) {
                    const srcIdx = (mappedY * originalCanvas.width + mappedX) * 4;
                    const dstIdx = (y * outputCanvas.width + x) * 4;

                    outputImageData.data[dstIdx] = sourceImageData.data[srcIdx];
                    outputImageData.data[dstIdx + 1] = sourceImageData.data[srcIdx + 1];
                    outputImageData.data[dstIdx + 2] = sourceImageData.data[srcIdx + 2];
                    outputImageData.data[dstIdx + 3] = sourceImageData.data[srcIdx + 3];
                }
            }
        }

        outputCtx.putImageData(outputImageData, 0, 0);
        return outputCanvas;
    }

    // Function untuk menyimpan hasil crop dan kembali ke form
    $('#btnUploadBerkas').on('click', function() {
        if (!cropperBerkas) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Cropper belum diinisialisasi'
            });
            return;
        }

        const activeNamaBerkasCrop = window.currentCropNamaBerkas || $('#uploadNamaBerkas').val() || $('#editNamaBerkas').val() || '';
        const customCropCfg = (window.customLampiranConfig && window.customLampiranConfig[activeNamaBerkasCrop]) ? window.customLampiranConfig[activeNamaBerkasCrop] : null;
        const maxSaveW = customCropCfg && parseInt(customCropCfg.save_max_width, 10) > 0 ? parseInt(customCropCfg.save_max_width, 10) : 0;
        const maxSaveH = customCropCfg && parseInt(customCropCfg.save_max_height, 10) > 0 ? parseInt(customCropCfg.save_max_height, 10) : 0;
        const cropCanvasOpts = {
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        };
        if (maxSaveW > 0) cropCanvasOpts.maxWidth = maxSaveW;
        if (maxSaveH > 0) cropCanvasOpts.maxHeight = maxSaveH;

        let canvas;

        // Jika perspective mode aktif, gunakan perspective transform
        if (perspectiveMode && $('#perspectiveOverlay').hasClass('active')) {
            canvas = applyPerspectiveCrop();
            if (!canvas) {
                // Fallback ke normal crop jika perspective gagal
                canvas = cropperBerkas.getCroppedCanvas(cropCanvasOpts);
            } else if ((maxSaveW > 0 && canvas.width > maxSaveW) || (maxSaveH > 0 && canvas.height > maxSaveH)) {
                const ratioW = maxSaveW > 0 ? maxSaveW / canvas.width : 1;
                const ratioH = maxSaveH > 0 ? maxSaveH / canvas.height : 1;
                const scale = Math.min(ratioW, ratioH, 1);
                if (scale < 1) {
                    const resized = document.createElement('canvas');
                    resized.width = Math.round(canvas.width * scale);
                    resized.height = Math.round(canvas.height * scale);
                    const rCtx = resized.getContext('2d');
                    rCtx.imageSmoothingEnabled = true;
                    rCtx.imageSmoothingQuality = 'high';
                    rCtx.drawImage(canvas, 0, 0, resized.width, resized.height);
                    canvas = resized;
                }
            }
        } else {
            // Get cropped canvas normal
            canvas = cropperBerkas.getCroppedCanvas(cropCanvasOpts);
        }

        if (!canvas) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gagal membuat canvas'
            });
            return;
        }

        // Convert canvas to base64
        const base64Image = canvas.toDataURL('image/jpeg', 0.85);

        // Simpan hasil crop ke hidden input dan preview
        // Tentukan apakah ini dari modal edit atau modal upload
        // Gunakan window.currentEditBerkasData atau cek apakah editNamaBerkas ada nilainya
        const isFromEditModal = window.currentEditBerkasData || ($('#editNamaBerkas').val() && $('#editNamaBerkas').val() !== '');

        if (isFromEditModal) {
            // Jika dari modal edit
            $('#editCroppedImageData').val(base64Image);
            $('#editPreviewImage').attr('src', base64Image);
            $('#editPreviewContainer').show();
            $('#editPreviewPlaceholder').hide();

            // Simpan nilai tipe berkas dan bank
            const namaBerkas = $('#editNamaBerkas').val();
            const dataBerkas = $('#editDataBerkas').val();
            window.savedCropNamaBerkas = namaBerkas;
            window.savedCropDataBerkas = dataBerkas;
        } else {
            // Jika dari modal upload
            $('#croppedImageData').val(base64Image);
            $('#previewImage').attr('src', base64Image);

            // Jangan ambil nilai dari form karena form mungkin sudah di-reset saat modal ditutup
            // Gunakan nilai yang sudah disimpan di window (disimpan sebelum modal ditutup)
            // window.savedCropNamaBerkas dan window.savedCropDataBerkas sudah tersimpan
            // Tidak perlu set ulang di sini, nilai sudah ada di window
        }

        // Tutup modal crop
        $('#modalCropBerkas').modal('hide');

        // Tunggu modal crop tertutup, lalu buka kembali modal yang sesuai
        $('#modalCropBerkas').one('hidden.bs.modal', function() {
            // Tentukan apakah ini dari modal edit atau modal upload
            // Gunakan window.currentEditBerkasData atau cek apakah editNamaBerkas ada nilainya
            const isFromEditModal = window.currentEditBerkasData || ($('#editNamaBerkas').val() && $('#editNamaBerkas').val() !== '');

            if (isFromEditModal) {
                // Jika dari modal edit, kembali ke modal edit
                const savedNamaBerkas = window.savedCropNamaBerkas || $('#editNamaBerkas').val();
                const savedDataBerkas = window.savedCropDataBerkas || $('#editDataBerkas').val();

                // Tampilkan preview dan button update
                $('#editPreviewContainer').show();
                $('#editPreviewPlaceholder').hide();
                $('#btnUpdateBerkas').show();

                // Sembunyikan button crop existing karena sudah ada preview hasil crop
                $('#btnCropExistingImage').hide();

                // Pastikan nilai bank tetap tersimpan untuk edit
                if (savedNamaBerkas === 'Buku Rekening' && savedDataBerkas) {
                    $('#editDataBerkas').val(savedDataBerkas);
                }

                setTimeout(function() {
                    $('#modalEditBerkas').modal('show');
                }, 100);
            } else {
                // Jika dari modal upload, kembali ke modal upload
                // Gunakan nilai yang sudah disimpan SEBELUM crop, jangan ambil dari form
                const savedNamaBerkas = window.savedCropNamaBerkas;
                const savedDataBerkas = window.savedCropDataBerkas;

                console.log('Restore setelah crop - savedNamaBerkas:', savedNamaBerkas, 'savedDataBerkas:', savedDataBerkas);

                // Sembunyikan existing image container dan tampilkan preview hasil crop
                if ($('#existingImageContainer').is(':visible')) {
                    $('#existingImageContainer').hide();
                    $('#btnUseExisting').hide();
                }
                $('#previewContainer').show();
                $('#btnUploadBerkasFromForm').show();

                // Buka kembali modal upload
                setTimeout(function() {
                    // Pastikan nilai bank sudah di-set sebelum modal dibuka
                    // Gunakan nilai yang sudah disimpan
                    const finalNamaBerkas = window.savedCropNamaBerkas;
                    const finalDataBerkas = window.savedCropDataBerkas;

                    console.log('Sebelum buka modal - finalNamaBerkas:', finalNamaBerkas, 'finalDataBerkas:', finalDataBerkas);

                    // Set nilai tipe berkas TERLEBIH DAHULU
                    if (finalNamaBerkas) {
                        $('#uploadNamaBerkas').val(finalNamaBerkas);
                        $('#uploadNamaBerkas').prop('disabled', true);
                    }

                    // Set nilai bank jika Buku Rekening
                    if (finalNamaBerkas === 'Buku Rekening') {
                        $('#dataBerkasGroup').show();
                        $('#uploadDataBerkas').prop('required', true);
                        $('#uploadDataBerkas').prop('disabled', false);
                        if (finalDataBerkas) {
                            $('#uploadDataBerkas').val(finalDataBerkas);
                        }
                    } else {
                        $('#dataBerkasGroup').hide();
                        $('#uploadDataBerkas').prop('required', false);
                        $('#uploadDataBerkas').val('');
                    }

                    $('#modalUploadBerkas').modal('show');

                    // Setelah modal dibuka, pastikan nilai bank tetap tersimpan (triple check)
                    $('#modalUploadBerkas').one('shown.bs.modal', function() {
                        const checkNamaBerkas = window.savedCropNamaBerkas;
                        const checkDataBerkas = window.savedCropDataBerkas;

                        console.log('Setelah modal shown - checkNamaBerkas:', checkNamaBerkas, 'checkDataBerkas:', checkDataBerkas);

                        // Set nilai tipe berkas
                        if (checkNamaBerkas) {
                            $('#uploadNamaBerkas').val(checkNamaBerkas);
                            $('#uploadNamaBerkas').prop('disabled', true);
                        }

                        if (checkNamaBerkas === 'Buku Rekening') {
                            $('#dataBerkasGroup').show();
                            $('#uploadDataBerkas').prop('required', true);
                            $('#uploadDataBerkas').prop('disabled', false);
                            if (checkDataBerkas) {
                                $('#uploadDataBerkas').val(checkDataBerkas);
                            }
                        } else {
                            $('#dataBerkasGroup').hide();
                            $('#uploadDataBerkas').prop('required', false);
                        }
                    });
                }, 100);
            }
        });
    });

    // Function untuk upload berkas dari form
    function uploadBerkasFromForm() {
        const croppedImageData = $('#croppedImageData').val();

        if (!croppedImageData) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Tidak ada gambar yang akan diupload. Silakan pilih file dan crop terlebih dahulu.'
            });
            return;
        }

        // Validasi form
        const namaBerkas = $('#uploadNamaBerkas').val();
        if (!namaBerkas) {
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan',
                text: 'Silakan pilih Tipe Berkas'
            });
            return;
        }

        if (namaBerkas === 'Buku Rekening') {
            const dataBerkas = $('#uploadDataBerkas').val();
            if (!dataBerkas) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Silakan pilih Nama Bank'
                });
                return;
            }
        }

        Swal.fire({
            title: 'Mengupload berkas...',
            text: 'Sedang memproses dan mengupload berkas...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Prepare form data
        const formData = {
            IdGuru: $('#uploadIdGuru').val(),
            NamaBerkas: $('#uploadNamaBerkas').val(),
            DataBerkas: $('#uploadDataBerkas').val() || null,
            berkas_cropped: croppedImageData
        };

        // Jika mode edit, kirim ID berkas yang sedang di-edit
        if (window.currentEditBerkasData && window.currentEditBerkasData.id) {
            formData.editBerkasId = window.currentEditBerkasData.id;
            console.log('Edit mode: editBerkasId =', window.currentEditBerkasData.id);
        } else {
            console.log('New upload mode: no editBerkasId');
        }

        // Upload via AJAX
        $.ajax({
            url: '<?= base_url('backend/guru/uploadBerkas') ?>',
            type: 'POST',
            data: formData,
            success: function(response) {
                Swal.close();
                if (response.success) {
                    const savedIdGuru = $('#uploadIdGuru').val();
                    const savedNamaGuru = $('#uploadNamaGuru').val();
                    const savedNamaBerkas = $('#uploadNamaBerkas').val();
                    const savedDataBerkas = $('#uploadDataBerkas').val() || null;
                    $('#modalUploadBerkas').modal('hide');
                    updateBerkasDomAfterUpload({
                        idGuru: savedIdGuru,
                        namaGuru: savedNamaGuru,
                        namaBerkas: savedNamaBerkas,
                        dataBerkas: savedDataBerkas,
                        berkasId: response.berkas_id,
                        berkasUrl: response.berkas_url
                    });
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1400,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat mengupload berkas'
                });
            }
        });
    }

    // Function untuk menghapus preview dan reset form
    function removePreviewImage() {
        $('#previewContainer').hide();
        $('#btnUploadBerkasFromForm').hide();
        $('#croppedImageData').val('');
        $('#fileBerkas').val('');
        selectedFileBerkas = null;
    }

    // Function untuk melihat daftar berkas
    // Function untuk edit berkas langsung (dari kolom)
    function editBerkasDirect(berkasId, idGuru, namaGuru, namaBerkas, dataBerkas = null) {
        // Ambil detail berkas via AJAX
        $.ajax({
            url: '<?= base_url('backend/guru/getBerkasById') ?>/' + berkasId,
            type: 'GET',
            success: function(response) {
                if (response.success && response.data) {
                    const berkasData = response.data;

                    // Set data ke modal edit
                    $('#editBerkasId').val(berkasId);
                    $('#editIdGuru').val(idGuru);
                    $('#editNamaGuru').val(namaGuru);
                    $('#editNamaBerkas').val(namaBerkas);

                    // Jika Buku Rekening, tampilkan DataBerkas
                    if (namaBerkas === 'Buku Rekening') {
                        const bankValue = dataBerkas || berkasData.DataBerkas || '';
                        $('#editDataBerkas').val(bankValue);
                        $('#editDataBerkasGroup').show();
                    } else {
                        $('#editDataBerkasGroup').hide();
                    }

                    // Tampilkan gambar existing
                    const imageUrl = '<?= base_url('uploads/berkas/') ?>' + berkasData.NamaFile;
                    $('#editExistingImage').attr('src', imageUrl);

                    // Reset form
                    $('#editFileBerkas').val('');
                    $('#editFileNameDisplay').text('');
                    $('#editPreviewContainer').hide();
                    $('#editPreviewPlaceholder').show();
                    $('#btnUpdateBerkas').hide();
                    $('#editCroppedImageData').val('');

                    // Tampilkan button crop existing image
                    $('#btnCropExistingImage').show();

                    // Simpan data untuk digunakan saat update
                    window.currentEditBerkasData = berkasData;

                    // Buka modal edit
                    $('#modalEditBerkas').modal('show');
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Gagal memuat data berkas'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat memuat data berkas'
                });
            }
        });
    }

    // Function untuk delete berkas secara langsung
    function deleteBerkasDirect(berkasId) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Berkas yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?= base_url('backend/guru/deleteBerkas') ?>/' + berkasId,
                    type: 'POST',
                    success: function(response) {
                        if (response.success) {
                            updateBerkasDomAfterDelete(berkasId);
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat menghapus berkas'
                        });
                    }
                });
            }
        });
    }

    // Handle file input change untuk modal edit
    $('#editFileBerkas').on('change', function(e) {
        const file = e.target.files[0];

        // Tampilkan nama file yang dipilih
        if (file) {
            $('#editFileNameDisplay').text(file.name).css('color', '#28a745');
        } else {
            $('#editFileNameDisplay').text('').css('color', '#666');
        }

        if (!file) {
            return;
        }

        // Validasi ukuran file (max 25MB untuk PDF & gambar, otomatis dikompresi)
        const maxSize = 26214400; // 25MB
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        if (file.size > maxSize) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: isPdf
                    ? 'Ukuran file PDF terlalu besar. Maksimal 25MB'
                    : 'Ukuran file terlalu besar. Maksimal 25MB. File akan otomatis di-compress setelah crop.'
            });
            $(this).val('');
            $('#editFileNameDisplay').text('');
            return;
        }

        // Validasi tipe file
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'application/pdf'];
        if (!allowedTypes.includes(file.type) && !isPdf) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'Tipe file tidak diizinkan. Hanya JPG, JPEG, PNG, atau PDF'
            });
            $(this).val('');
            $('#editFileNameDisplay').text('');
            return;
        }

        // Simpan nilai tipe berkas untuk crop
        const namaBerkas = $('#editNamaBerkas').val();
        window.savedCropNamaBerkas = namaBerkas;

        if (namaBerkas === 'Buku Rekening') {
            const dataBerkas = $('#editDataBerkas').val();
            window.savedCropDataBerkas = dataBerkas;
        }

        // Check if file is PDF
        if (isPdf) {
            Swal.fire({
                title: 'Mengkonversi PDF...',
                text: 'Mohon tunggu, sedang mengkonversi halaman pertama PDF ke gambar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            renderPdfFirstPageViaPdfJs(file, 2000).then(function(imgData) {
                Swal.close();
                showCropModalBerkas(imgData, namaBerkas);
            }).catch(function() {
                const formData = new FormData();
                formData.append('pdfFile', file);

                $.ajax({
                    url: '<?= base_url('backend/guru/convertPdfForCrop') ?>',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        Swal.close();
                        if (response.success) {
                            showCropModalBerkas(response.imageData, namaBerkas);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message || 'Gagal mengkonversi PDF'
                            });
                            $('#editFileBerkas').val('');
                            $('#editFileNameDisplay').text('');
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        let errorMessage = 'Terjadi kesalahan saat mengkonversi PDF';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: errorMessage
                        });
                        $('#editFileBerkas').val('');
                        $('#editFileNameDisplay').text('');
                    }
                });
            });
        } else {
            const reader = new FileReader();
            reader.onload = function(e) {
                downscaleImageClientIfHuge(e.target.result, 2400, function(readyImg) {
                    showCropModalBerkas(readyImg, namaBerkas);
                });
            };
            reader.readAsDataURL(file);
        }
    });

    // Function untuk crop gambar existing di modal edit
    function cropExistingImageInEdit() {
        const existingImageSrc = $('#editExistingImage').attr('src');
        if (!existingImageSrc) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gambar tidak ditemukan'
            });
            return;
        }

        // Simpan nilai tipe berkas dan bank untuk digunakan saat crop
        const namaBerkas = $('#editNamaBerkas').val();
        window.savedCropNamaBerkas = namaBerkas;

        if (namaBerkas === 'Buku Rekening') {
            const dataBerkas = $('#editDataBerkas').val();
            window.savedCropDataBerkas = dataBerkas;
        }

        // Buka modal crop dengan gambar existing
        showCropModalBerkas(existingImageSrc, namaBerkas);
    }

    // Function untuk menghapus preview di modal edit
    function removeEditPreviewImage() {
        $('#editPreviewContainer').hide();
        $('#editPreviewPlaceholder').show();
        $('#btnUpdateBerkas').hide();
        $('#editCroppedImageData').val('');
        $('#editFileBerkas').val('');
        $('#editFileNameDisplay').text('');
        $('#btnCropExistingImage').show();
    }

    // Function untuk update berkas dari form edit
    function updateBerkasFromForm() {
        const croppedImageData = $('#editCroppedImageData').val();
        const editBerkasId = $('#editBerkasId').val();

        // Jika tidak ada gambar baru yang di-crop, gunakan gambar existing
        if (!croppedImageData) {
            Swal.fire({
                icon: 'info',
                title: 'Informasi',
                text: 'Tidak ada perubahan. Gambar tetap menggunakan yang saat ini.',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                $('#modalEditBerkas').modal('hide');
            });
            return;
        }

        Swal.fire({
            title: 'Mengupdate berkas...',
            text: 'Sedang memproses dan mengupdate berkas...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Prepare form data
        const formData = {
            IdGuru: $('#editIdGuru').val(),
            NamaBerkas: $('#editNamaBerkas').val(),
            DataBerkas: $('#editDataBerkas').val() || null,
            berkas_cropped: croppedImageData,
            editBerkasId: editBerkasId
        };

        // Upload via AJAX
        $.ajax({
            url: '<?= base_url('backend/guru/uploadBerkas') ?>',
            type: 'POST',
            data: formData,
            success: function(response) {
                Swal.close();
                if (response.success) {
                    const savedIdGuru = $('#editIdGuru').val();
                    const savedNamaGuru = $('#editNamaGuru').val();
                    const savedNamaBerkas = $('#editNamaBerkas').val();
                    const savedDataBerkas = $('#editDataBerkas').val() || null;
                    $('#modalEditBerkas').modal('hide');
                    updateBerkasDomAfterUpload({
                        idGuru: savedIdGuru,
                        namaGuru: savedNamaGuru,
                        namaBerkas: savedNamaBerkas,
                        dataBerkas: savedDataBerkas,
                        berkasId: response.berkas_id || editBerkasId,
                        berkasUrl: response.berkas_url
                    });
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1400,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat mengupdate berkas'
                });
            }
        });
    }

    // Validasi nomor rekening saat input
    $('#updateNoRekInput').on('input', function() {
        const bankType = $('#updateNoRekBankType').val();
        const noRek = $(this).val().trim();

        // Hapus karakter non-digit
        const cleanNoRek = noRek.replace(/\D/g, '');
        if (noRek !== cleanNoRek) {
            $(this).val(cleanNoRek);
        }

        // Validasi panjang berdasarkan bank type
        if (bankType === 'BPR' && cleanNoRek.length > 11) {
            $(this).val(cleanNoRek.substring(0, 11));
        } else if (bankType === 'BRK' && cleanNoRek.length > 10) {
            $(this).val(cleanNoRek.substring(0, 10));
        }
    });

    // Handle form update no rekening
    $('#formUpdateNoRek').on('submit', function(e) {
        e.preventDefault();

        const idGuru = $('#updateNoRekIdGuru').val();
        const bankType = $('#updateNoRekBankType').val();
        const noRek = $('#updateNoRekInput').val().trim();

        if (!idGuru || !bankType) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Data tidak lengkap'
            });
            return;
        }

        // Validasi nomor rekening
        if (noRek) {
            // Harus berupa angka
            if (!/^\d+$/.test(noRek)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    text: 'Nomor rekening harus berupa angka'
                });
                return;
            }

            // Validasi panjang berdasarkan bank type
            if (bankType === 'BPR') {
                if (noRek.length !== 11) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        text: 'Nomor rekening BPR harus 11 digit'
                    });
                    return;
                }
            } else if (bankType === 'BRK') {
                if (noRek.length !== 10) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        text: 'Nomor rekening BRK harus 10 digit'
                    });
                    return;
                }
            }
        }

        Swal.fire({
            title: 'Menyimpan...',
            text: 'Mohon tunggu',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: '<?= base_url('backend/guru/updateNoRekening') ?>',
            type: 'POST',
            data: {
                IdGuru: idGuru,
                BankType: bankType,
                NoRek: noRek
            },
            dataType: 'json',
            success: function(response) {
                Swal.close();
                if (response.success) {
                    updateNoRekDom(idGuru, bankType, noRek);
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1400,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message || 'Terjadi kesalahan saat menyimpan nomor rekening'
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.close();
                let errorMessage = 'Terjadi kesalahan saat menyimpan nomor rekening';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage
                });
            }
        });
    });

    // Function untuk delete berkas (legacy, redirect ke deleteBerkasDirect)
    function deleteBerkas(berkasId) {
        deleteBerkasDirect(berkasId);
    }

    // Helper function untuk menunggu ImageUploadHelper
    function waitForImageUploadHelper(callback, maxAttempts = 50) {
        let attempts = 0;
        const checkInterval = setInterval(function() {
            if (window.ImageUploadHelper && window.ImageUploadHelper.resizeImageBeforeCrop) {
                clearInterval(checkInterval);
                callback();
            } else {
                attempts++;
                if (attempts >= maxAttempts) {
                    clearInterval(checkInterval);
                    console.error('ImageUploadHelper tidak ditemukan setelah ' + maxAttempts + ' attempts');
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        html: 'ImageUploadHelper tidak ditemukan. Pastikan:<br>' +
                            '1. File helpers/js/image-upload-helper.js dapat diakses<br>' +
                            '2. Route helpers/js/(:segment) sudah terdaftar di Routes.php<br>' +
                            '3. Controller Helpers.php sudah ter-deploy<br>' +
                            '4. Refresh halaman dan coba lagi'
                    });
                }
            }
        }, 100);
    }

    // Reset form no rekening saat modal preview ditutup
    $('#modalImagePreview').on('hidden.bs.modal', function() {
        $('#noRekFormContainer').hide();
        $('#formUpdateNoRek')[0].reset();
        $('#updateNoRekIdGuru').val('');
        $('#updateNoRekBankType').val('');
    });

    // Cleanup cropper saat modal ditutup
    $('#modalCropBerkas').on('hidden.bs.modal', function() {
        if (cropperBerkas) {
            cropperBerkas.destroy();
            cropperBerkas = null;
        }
    });

    $('#modalUploadBerkas').on('hidden.bs.modal', function() {
        // Jangan reset nilai jika sedang membuka modal crop
        // Cek apakah modal crop sedang dibuka atau akan dibuka
        const isOpeningCrop = $('#modalCropBerkas').is(':visible') || window.isOpeningCropModal;

        if (cropperBerkas) {
            cropperBerkas.destroy();
            cropperBerkas = null;
        }
        selectedFileBerkas = null;
        $('#fileBerkas').val('');
        $('#fileBerkas').prop('required', false);
        $('#previewContainer').hide();
        $('#btnUploadBerkasFromForm').hide();
        $('#existingImageContainer').hide();
        $('#btnUseExisting').hide();
        $('#editModeInfo').hide();

        // Jangan reset nilai tipe berkas dan bank jika sedang membuka modal crop
        if (!isOpeningCrop) {
            $('#dataBerkasGroup').hide();
            $('#uploadNamaBerkas').prop('disabled', false);
            $('#uploadNamaBerkas').val('');
            $('#uploadDataBerkas').val('');
            $('#uploadDataBerkas').prop('disabled', false);
            $('#uploadDataBerkas').prop('required', false);
            window.currentEditBerkasData = null;
            // Clear saved crop data hanya jika tidak sedang membuka modal crop
            window.savedCropNamaBerkas = null;
            window.savedCropDataBerkas = null;
        }

        // Reset flag
        window.isOpeningCropModal = false;
    });

    // Reset modal edit saat ditutup
    $('#modalEditBerkas').on('hidden.bs.modal', function() {
        if (cropperBerkas) {
            cropperBerkas.destroy();
            cropperBerkas = null;
        }
        $('#editFileBerkas').val('');
        $('#editFileNameDisplay').text('');
        $('#editPreviewContainer').hide();
        $('#editPreviewPlaceholder').show();
        $('#btnUpdateBerkas').hide();
        $('#editCroppedImageData').val('');
        $('#btnCropExistingImage').show();
        window.currentEditBerkasData = null;
        // Clear saved crop data
        window.savedCropNamaBerkas = null;
        window.savedCropDataBerkas = null;
    });

    // =====================================================
    // PROFIL GURU FUNCTIONS
    // =====================================================
    let cropperProfil = null;
    let selectedFileProfil = null;
    let currentProfilIdGuru = null;
    let isEditModeProfil = false;

    // Function untuk membuka modal upload profil
    function uploadProfilGuru(idGuru, namaGuru) {
        currentProfilIdGuru = idGuru;
        isEditModeProfil = false;
        $('#profilIdGuru').val(idGuru);
        $('#profilNamaGuru').val(namaGuru);
        $('#fileProfil').val('');
        $('#profilPreviewContainer').hide();
        $('#profilExistingImageContainer').hide();
        $('#btnUploadProfilFromForm').hide();
        $('#profilCroppedImageData').val('');

        // Reset cropper jika ada
        if (cropperProfil) {
            cropperProfil.destroy();
            cropperProfil = null;
        }

        $('#modalUploadProfil').modal('show');
    }

    // Function untuk edit profil
    function editProfilGuru(idGuru, namaGuru, linkPhoto) {
        currentProfilIdGuru = idGuru;
        isEditModeProfil = true;
        $('#profilIdGuru').val(idGuru);
        $('#profilNamaGuru').val(namaGuru);
        $('#fileProfil').val('');
        $('#profilPreviewContainer').hide();
        $('#btnUploadProfilFromForm').hide();
        $('#profilCroppedImageData').val('');

        // Reset cropper jika ada
        if (cropperProfil) {
            cropperProfil.destroy();
            cropperProfil = null;
        }

        // Tampilkan gambar existing
        const imageUrl = '<?= base_url('uploads/profil/user/') ?>' + linkPhoto;
        $('#profilExistingImage').attr('src', imageUrl);
        $('#profilExistingImageContainer').show();

        $('#modalUploadProfil').modal('show');
    }

    // Function untuk delete profil
    function deleteProfilGuru(idGuru) {
        Swal.fire({
            title: 'Apakah Anda yakin?',
            text: 'Foto profil yang dihapus tidak dapat dikembalikan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?= base_url('backend/guru/deleteProfilPhoto') ?>/' + idGuru,
                    type: 'POST',
                    success: function(response) {
                        if (response.success) {
                            updateProfilDomAfterDelete(idGuru);
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message,
                                timer: 1400,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat menghapus foto profil'
                        });
                    }
                });
            }
        });
    }

    // Handle file input change untuk profil
    $('#fileProfil').on('change', function(e) {
        const file = e.target.files[0];

        if (!file) {
            return;
        }

        // Validasi ukuran file (max 10MB)
        const maxSize = 10485760; // 10MB
        if (file.size > maxSize) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'Ukuran file terlalu besar. Maksimal 10MB.'
            });
            $(this).val('');
            return;
        }

        // Validasi tipe file
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!allowedTypes.includes(file.type)) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: 'Tipe file tidak diizinkan. Hanya JPG, JPEG, atau PNG'
            });
            $(this).val('');
            return;
        }

        selectedFileProfil = file;

        // Tutup modal upload dan buka modal crop
        $('#modalUploadProfil').modal('hide');

        $('#modalUploadProfil').one('hidden.bs.modal', function() {
            const reader = new FileReader();
            reader.onload = function(event) {
                $('#imageToCropProfil').attr('src', event.target.result);
                $('#modalCropProfil').modal('show');
            };
            reader.readAsDataURL(file);
        });
    });

    // Initialize cropper saat modal crop profil dibuka
    $('#modalCropProfil').on('shown.bs.modal', function() {
        const imageElement = document.getElementById('imageToCropProfil');

        // Disable rotate buttons sementara
        $('#btnProfilRotateLeft').prop('disabled', true);
        $('#btnProfilRotateRight').prop('disabled', true);

        if (cropperProfil) {
            cropperProfil.destroy();
            cropperProfil = null;
        }

        const currentSrc = imageElement.src;
        imageElement.src = '';
        imageElement.src = currentSrc;

        imageElement.onload = function() {
            setTimeout(function() {
                if (typeof Cropper === 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Library Cropper.js belum dimuat. Silakan refresh halaman.'
                    });
                    return;
                }

                if (!imageElement.src || imageElement.offsetWidth === 0) return;

                if (cropperProfil) {
                    cropperProfil.destroy();
                    cropperProfil = null;
                }

                try {
                    const cropContainer = document.getElementById('cropContainerProfil');
                    if (cropContainer) {
                        const maxHeight = window.innerHeight - 200;
                        cropContainer.style.maxHeight = maxHeight + 'px';
                        cropContainer.style.height = maxHeight + 'px';
                    }

                    // Aspect ratio 3:4 untuk foto profil
                    cropperProfil = new Cropper(imageElement, {
                        aspectRatio: 3 / 4, // Fixed 3:4 aspect ratio
                        viewMode: 1,
                        dragMode: 'move',
                        autoCropArea: 0.8,
                        restore: false,
                        guides: true,
                        center: true,
                        highlight: false,
                        cropBoxMovable: true,
                        cropBoxResizable: true,
                        toggleDragModeOnDblclick: false,
                        responsive: true,
                        minContainerWidth: 200,
                        minContainerHeight: 200,
                        ready: function() {
                            console.log('Cropper Profil initialized successfully');
                            $('#btnProfilRotateLeft').prop('disabled', false);
                            $('#btnProfilRotateRight').prop('disabled', false);
                        }
                    });
                } catch (error) {
                    console.error('Error initializing profil cropper:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal menginisialisasi cropper: ' + error.message
                    });
                }
            }, 500);
        };

        if (imageElement.complete) {
            imageElement.onload();
        } else {
            imageElement.addEventListener('load', imageElement.onload, {
                once: true
            });
        }
    });

    // Rotate buttons for profil
    $('#btnProfilRotateLeft').on('click', function() {
        if (cropperProfil) {
            cropperProfil.rotate(-90);
        }
    });

    $('#btnProfilRotateRight').on('click', function() {
        if (cropperProfil) {
            cropperProfil.rotate(90);
        }
    });

    // Button crop profil selesai
    $('#btnCropProfil').on('click', function() {
        if (!cropperProfil) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Cropper belum diinisialisasi'
            });
            return;
        }

        // Get cropped canvas with fixed width for consistent output
        const canvas = cropperProfil.getCroppedCanvas({
            width: 300,
            height: 400,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        if (!canvas) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gagal membuat canvas'
            });
            return;
        }

        // Convert canvas to base64
        const base64Image = canvas.toDataURL('image/jpeg', 0.85);

        // Simpan hasil crop
        $('#profilCroppedImageData').val(base64Image);
        $('#profilPreviewImage').attr('src', base64Image);

        // Tutup modal crop
        $('#modalCropProfil').modal('hide');

        // Buka kembali modal upload dengan preview
        $('#modalCropProfil').one('hidden.bs.modal', function() {
            $('#profilPreviewContainer').show();
            $('#profilExistingImageContainer').hide();
            $('#btnUploadProfilFromForm').show();

            setTimeout(function() {
                $('#modalUploadProfil').modal('show');
            }, 100);
        });
    });

    // Function untuk remove preview profil dan reset
    function removeProfilPreviewImage() {
        $('#profilPreviewContainer').hide();
        $('#btnUploadProfilFromForm').hide();
        $('#profilCroppedImageData').val('');
        $('#fileProfil').val('');
        selectedFileProfil = null;

        // Tampilkan existing image jika mode edit
        if (isEditModeProfil) {
            $('#profilExistingImageContainer').show();
        }
    }

    // Function untuk upload profil dari form
    function uploadProfilFromForm() {
        const croppedImageData = $('#profilCroppedImageData').val();

        if (!croppedImageData) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Tidak ada gambar yang akan diupload. Silakan pilih file dan crop terlebih dahulu.'
            });
            return;
        }

        Swal.fire({
            title: 'Mengupload foto...',
            text: 'Sedang memproses dan mengupload foto profil...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Prepare form data
        const formData = {
            IdGuru: $('#profilIdGuru').val(),
            foto_cropped: croppedImageData
        };

        // Upload via AJAX
        $.ajax({
            url: '<?= base_url('backend/guru/uploadProfilPhoto') ?>',
            type: 'POST',
            data: formData,
            success: function(response) {
                Swal.close();
                if (response.success) {
                    const savedIdGuru = $('#profilIdGuru').val();
                    const savedNamaGuru = $('#profilNamaGuru').val();
                    $('#modalUploadProfil').modal('hide');
                    updateProfilDomAfterUpload(savedIdGuru, savedNamaGuru, response.foto_url);
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message,
                        timer: 1400,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan saat mengupload foto profil'
                });
            }
        });
    }

    // Reset modal profil saat ditutup
    $('#modalUploadProfil').on('hidden.bs.modal', function() {
        if (cropperProfil) {
            cropperProfil.destroy();
            cropperProfil = null;
        }
        selectedFileProfil = null;
        $('#fileProfil').val('');
        $('#profilPreviewContainer').hide();
        $('#profilExistingImageContainer').hide();
        $('#btnUploadProfilFromForm').hide();
        $('#profilCroppedImageData').val('');
    });

    // Reset modal crop profil saat ditutup
    $('#modalCropProfil').on('hidden.bs.modal', function() {
        if (cropperProfil) {
            cropperProfil.destroy();
            cropperProfil = null;
        }
    });

    // Konfigurasi lampiran tambahan dari Admin
    window.customLampiranConfig = <?= json_encode(array_column($customLampiranAll ?? [], null, 'nama'), JSON_UNESCAPED_UNICODE); ?>;

    // Helpers update DOM langsung tanpa reload halaman
    function escapeHtmlAttr(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function escapeJsArg(str) {
        return String(str ?? '').replace(/\\/g, '\\\\').replace(/'/g, '\\u0027').replace(/"/g, '\\u0022').replace(/\r/g, '\\r').replace(/\n/g, '\\n');
    }
    function getGuruRow(idGuru) {
        return $('#tabelBerkasLampiran tbody tr[data-idguru="' + idGuru + '"]');
    }
    function buildStandardImgHtml(imgUrl, altText, extraStyle, extraAttrs = '') {
        const bustedUrl = imgUrl + (imgUrl.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
        return '<img src="' + escapeHtmlAttr(bustedUrl) + '" alt="' + escapeHtmlAttr(altText) + '" class="preview-image" data-image-url="' + escapeHtmlAttr(bustedUrl) + '" ' + extraAttrs + ' style="' + extraStyle + '" title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru">';
    }
    function updateBerkasDomAfterUpload(opts) {
        const $row = getGuruRow(opts.idGuru);
        if (!$row.length || !opts.berkasUrl) return;
        const idGuruJs = escapeJsArg(opts.idGuru);
        const namaGuruJs = escapeJsArg(opts.namaGuru);
        const namaBerkasJs = escapeJsArg(opts.namaBerkas);
        const bId = opts.berkasId;

        if (opts.namaBerkas === 'KTP' || opts.namaBerkas === 'KK') {
            const $cell = $row.find(opts.namaBerkas === 'KTP' ? 'td.cell-ktp' : 'td.cell-kk');
            const imgHtml = buildStandardImgHtml(opts.berkasUrl, opts.namaBerkas + ' Preview', 'max-width: 150px; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;');
            $cell.html(
                '<div class="mb-2">' + imgHtml + '</div>' +
                '<div class="d-flex align-items-center gap-2 flex-wrap">' +
                    '<button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(' + bId + ', \'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'' + namaBerkasJs + '\')" title="Edit"><i class="fas fa-edit"></i></button>' +
                    '<button class="btn btn-sm btn-danger p-1" data-berkas-id="' + bId + '" onclick="deleteBerkasDirect(' + bId + ')" title="Hapus"><i class="fas fa-trash"></i></button>' +
                '</div>'
            );
            return;
        }

        if (opts.namaBerkas === 'Buku Rekening' && opts.dataBerkas) {
            const bank = opts.dataBerkas;
            const $cell = $row.find('td.cell-rekening');
            let $slot = $cell.find('[data-bank="' + bank + '"]');
            if (!$slot.length) {
                $cell.html('<div class="row g-2"><div class="col-6" data-bank="BPR"><div class="d-flex align-items-center gap-1 flex-wrap"><strong>BPR:</strong> <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(\'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'Buku Rekening\', \'BPR\')" title="Upload BPR"><i class="fas fa-upload"></i> Upload</button></div></div><div class="col-6" data-bank="BRK"><div class="d-flex align-items-center gap-1 flex-wrap"><strong>BRK:</strong> <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(\'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'Buku Rekening\', \'BRK\')" title="Upload BRK"><i class="fas fa-upload"></i> Upload</button></div></div></div>');
                $slot = $cell.find('[data-bank="' + bank + '"]');
            }
            const noRekText = bank === 'BPR' ? $row.find('.rek-text-bpr').text().trim() : $row.find('.rek-text-brk').text().trim();
            const cleanNoRek = (noRekText && noRekText !== 'xxxxxxxxxx') ? noRekText : '';
            const imgHtml = buildStandardImgHtml(opts.berkasUrl, bank + ' Preview', 'max-width: 100%; max-height: 100px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;', 'data-id-guru="' + escapeHtmlAttr(opts.idGuru) + '" data-bank-type="' + bank + '" data-no-rek="' + escapeHtmlAttr(cleanNoRek) + '"');
            $slot.html(
                '<div class="mb-1">' + imgHtml + '</div>' +
                '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                    '<strong>' + bank + ':</strong> ' +
                    '<button class="btn btn-sm btn-warning p-1" onclick="editBerkasDirect(' + bId + ', \'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'Buku Rekening\', \'' + bank + '\')" title="Edit"><i class="fas fa-edit"></i></button>' +
                    '<button class="btn btn-sm btn-danger p-1" data-berkas-id="' + bId + '" onclick="deleteBerkasDirect(' + bId + ')" title="Hapus"><i class="fas fa-trash"></i></button>' +
                '</div>'
            );
            return;
        }

        // Lampiran tambahan dinamis
        const $box = $row.find('.custom-lampiran-box').filter(function() {
            return $(this).attr('data-nama-berkas') === opts.namaBerkas;
        });
        if ($box.length) {
            const cfg = (window.customLampiranConfig && window.customLampiranConfig[opts.namaBerkas]) ? window.customLampiranConfig[opts.namaBerkas] : {};
            const prevW = parseInt(cfg.preview_width, 10) || 120;
            const prevH = parseInt(cfg.preview_height, 10) || 80;
            const descIcon = cfg.deskripsi ? ' <i class="fas fa-info-circle text-muted ml-1" title="' + escapeHtmlAttr(cfg.deskripsi) + '"></i>' : '';
            const imgHtml = buildStandardImgHtml(opts.berkasUrl, opts.namaBerkas + ' Preview', 'max-width: ' + prevW + 'px; max-height: ' + prevH + 'px; width: auto; height: auto; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;');
            $box.html(
                '<div class="font-weight-bold small text-dark mb-1">' + escapeHtmlAttr(opts.namaBerkas) + descIcon + '</div>' +
                '<div class="mb-1">' + imgHtml + '</div>' +
                '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                    '<button class="btn btn-xs btn-warning" onclick="editBerkasDirect(' + bId + ', \'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'' + namaBerkasJs + '\')" title="Edit ' + escapeHtmlAttr(opts.namaBerkas) + '"><i class="fas fa-edit"></i></button> ' +
                    '<button class="btn btn-xs btn-danger" data-berkas-id="' + bId + '" onclick="deleteBerkasDirect(' + bId + ')" title="Hapus ' + escapeHtmlAttr(opts.namaBerkas) + '"><i class="fas fa-trash"></i></button>' +
                '</div>'
            );
        }
    }
    function updateBerkasDomAfterDelete(berkasId) {
        const $delBtn = $('#tabelBerkasLampiran button[data-berkas-id="' + berkasId + '"]');
        if (!$delBtn.length) return;
        const $row = $delBtn.closest('tr');
        const idGuru = String($row.attr('data-idguru') || '');
        const namaGuru = $row.find('td:first strong').first().text().trim();
        const idGuruJs = escapeJsArg(idGuru);
        const namaGuruJs = escapeJsArg(namaGuru);

        const $customBox = $delBtn.closest('.custom-lampiran-box');
        if ($customBox.length) {
            const namaBerkas = $customBox.attr('data-nama-berkas') || '';
            const cfg = (window.customLampiranConfig && window.customLampiranConfig[namaBerkas]) ? window.customLampiranConfig[namaBerkas] : {};
            const descIcon = cfg.deskripsi ? ' <i class="fas fa-info-circle text-muted ml-1" title="' + escapeHtmlAttr(cfg.deskripsi) + '"></i>' : '';
            $customBox.html(
                '<div class="font-weight-bold small text-dark mb-1">' + escapeHtmlAttr(namaBerkas) + descIcon + '</div>' +
                '<button class="btn btn-xs btn-primary" onclick="openUploadModalWithType(\'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'' + escapeJsArg(namaBerkas) + '\')" title="Upload ' + escapeHtmlAttr(namaBerkas) + '"><i class="fas fa-upload"></i> Upload</button>'
            );
            return;
        }

        const $bankSlot = $delBtn.closest('[data-bank]');
        if ($bankSlot.length) {
            const bank = $bankSlot.attr('data-bank');
            $bankSlot.html('<div class="d-flex align-items-center gap-1 flex-wrap"><strong>' + bank + ':</strong> <button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(\'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'Buku Rekening\', \'' + bank + '\')" title="Upload ' + bank + '"><i class="fas fa-upload"></i> Upload</button></div>');
            return;
        }

        const $cell = $delBtn.closest('td');
        if ($cell.hasClass('cell-ktp')) {
            $cell.html('<button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(\'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'KTP\')" title="Upload KTP"><i class="fas fa-upload"></i> Upload</button>');
        } else if ($cell.hasClass('cell-kk')) {
            $cell.html('<button class="btn btn-sm btn-primary" onclick="openUploadModalWithType(\'' + idGuruJs + '\', \'' + namaGuruJs + '\', \'KK\')" title="Upload KK"><i class="fas fa-upload"></i> Upload</button>');
        }
    }
    function updateProfilDomAfterUpload(idGuru, namaGuru, fotoUrl) {
        const $row = getGuruRow(idGuru);
        if (!$row.length || !fotoUrl) return;
        const bustedUrl = fotoUrl + (fotoUrl.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
        const fileNameOnly = fotoUrl.split('/').pop().split('?')[0];
        $row.find('td.cell-profil').html(
            '<div class="mb-2"><img src="' + escapeHtmlAttr(bustedUrl) + '" alt="Profil Preview" class="preview-image profil-preview" data-image-url="' + escapeHtmlAttr(bustedUrl) + '" style="width: 75px; height: 100px; object-fit: cover; border: 1px solid #ddd; padding: 2px; border-radius: 4px; cursor: pointer;" title="Klik sekali untuk memperbesar, double click untuk membuka di tab baru"></div>' +
            '<div class="d-flex align-items-center gap-2 flex-wrap">' +
                '<button class="btn btn-sm btn-warning p-1" onclick="editProfilGuru(\'' + escapeJsArg(idGuru) + '\', \'' + escapeJsArg(namaGuru) + '\', \'' + escapeJsArg(fileNameOnly) + '\')" title="Edit"><i class="fas fa-edit"></i></button>' +
                '<button class="btn btn-sm btn-danger p-1" onclick="deleteProfilGuru(\'' + escapeJsArg(idGuru) + '\')" title="Hapus"><i class="fas fa-trash"></i></button>' +
            '</div>'
        );
    }
    function updateProfilDomAfterDelete(idGuru) {
        const $row = getGuruRow(idGuru);
        if (!$row.length) return;
        const namaGuru = $row.find('td:first strong').first().text().trim();
        $row.find('td.cell-profil').html('<button class="btn btn-sm btn-primary" onclick="uploadProfilGuru(\'' + escapeJsArg(idGuru) + '\', \'' + escapeJsArg(namaGuru) + '\')" title="Upload Profil"><i class="fas fa-upload"></i> Upload</button>');
    }
    function updateNoRekDom(idGuru, bankType, noRek) {
        const $row = getGuruRow(idGuru);
        if ($row.length) {
            const $target = $row.find(bankType === 'BPR' ? '.rek-text-bpr' : '.rek-text-brk');
            if (noRek) {
                $target.html('<span style="color: #007bff;">' + escapeHtmlAttr(noRek) + '</span>');
            } else {
                $target.html('<span style="color: #dc3545;">xxxxxxxxxx</span>');
            }
        }
        const $img = $('.preview-image[data-id-guru="' + idGuru + '"][data-bank-type="' + bankType + '"]');
        if ($img.length) {
            $img.data('no-rek', noRek).attr('data-no-rek', noRek);
        }
    }

    <?php if (in_groups('Admin')): ?>
    function resetSettingLampiranForm() {
        $('#settingLampiranKode').val('');
        $('#settingLampiranNama').val('');
        $('#settingLampiranDeskripsi').val('');
        $('#settingLampiranRatio').val('free');
        $('#settingPreviewW').val(120);
        $('#settingPreviewH').val(80);
        $('#settingSaveMaxW').val(1200);
        $('#settingSaveMaxH').val(1200);
        $('#settingIncludeInPrint').prop('checked', false);
        $('#settingPrintWidthMm').val(185);
        $('#settingPrintPageMode').val('new_page');
        $('#settingLampiranAktif').prop('checked', true);
        $('#btnSaveSettingLampiran').html('<i class="fas fa-plus"></i> Tambah');
        $('#btnCancelEditLampiran').addClass('d-none');
    }

    $('#btnPengaturanLampiran').on('click', function() {
        resetSettingLampiranForm();
        $('#modalPengaturanLampiran').modal('show');
    });

    $('#btnCancelEditLampiran').on('click', resetSettingLampiranForm);

    $('#settingPrintPageMode').on('change', function() {
        const mode = $(this).val();
        const currentVal = parseInt($('#settingPrintWidthMm').val(), 10);
        if (mode === 'new_page' && (isNaN(currentVal) || currentVal === 150)) {
            $('#settingPrintWidthMm').val(185);
        } else if (mode === 'inline' && (isNaN(currentVal) || currentVal === 185)) {
            $('#settingPrintWidthMm').val(150);
        }
    });

    $(document).on('click', '.btn-edit-setting-lampiran', function() {
        const item = $(this).data('item');
        if (!item) return;
        $('#settingLampiranKode').val(item.kode || '');
        $('#settingLampiranNama').val(item.nama || '');
        $('#settingLampiranDeskripsi').val(item.deskripsi || '');
        $('#settingLampiranRatio').val(item.aspect_ratio || 'free');
        $('#settingPreviewW').val(item.preview_width || 120);
        $('#settingPreviewH').val(item.preview_height || 80);
        $('#settingSaveMaxW').val(item.save_max_width !== undefined ? item.save_max_width : 1200);
        $('#settingSaveMaxH').val(item.save_max_height !== undefined ? item.save_max_height : 1200);
        $('#settingIncludeInPrint').prop('checked', !!item.include_in_print);
        $('#settingPrintWidthMm').val(item.print_width_mm || 150);
        $('#settingPrintPageMode').val(item.print_page_mode || 'new_page');
        $('#settingLampiranAktif').prop('checked', !!item.aktif);
        $('#btnSaveSettingLampiran').html('<i class="fas fa-save"></i> Simpan');
        $('#btnCancelEditLampiran').removeClass('d-none');
    });

    $('#formSettingLampiran').on('submit', function(e) {
        e.preventDefault();
        const payload = {
            kode: $('#settingLampiranKode').val(),
            nama: $('#settingLampiranNama').val(),
            deskripsi: $('#settingLampiranDeskripsi').val(),
            aspect_ratio: $('#settingLampiranRatio').val(),
            preview_width: $('#settingPreviewW').val(),
            preview_height: $('#settingPreviewH').val(),
            save_max_width: $('#settingSaveMaxW').val(),
            save_max_height: $('#settingSaveMaxH').val(),
            include_in_print: $('#settingIncludeInPrint').is(':checked') ? '1' : '0',
            print_width_mm: $('#settingPrintWidthMm').val(),
            print_page_mode: $('#settingPrintPageMode').val(),
            aktif: $('#settingLampiranAktif').is(':checked') ? '1' : '0'
        };

        $.post('<?= base_url('backend/guru/save-lampiran-setting') ?>', payload, function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1400, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Gagal menyimpan pengaturan' });
            }
        }).fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan saat menyimpan';
            Swal.fire({ icon: 'error', title: 'Error', text: msg });
        });
    });

    $('#formPrintConfigLampiran').on('submit', function(e) {
        e.preventDefault();
        const payload = {
            print_ktp: $('#printCfgKtp').is(':checked') ? '1' : '0',
            print_bpr: $('#printCfgBpr').is(':checked') ? '1' : '0',
            print_brk: $('#printCfgBrk').is(':checked') ? '1' : '0',
            print_kk: $('#printCfgKk').is(':checked') ? '1' : '0',
            print_default_scale: $('#printCfgDefaultScale').val() || 'color'
        };
        $.post('<?= base_url('backend/guru/save-lampiran-print-config') ?>', payload, function(res) {
            if (res.success) {
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: res.message, timer: 1300, showConfirmButton: false });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Gagal menyimpan pilihan cetak' });
            }
        }).fail(function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan saat menyimpan';
            Swal.fire({ icon: 'error', title: 'Error', text: msg });
        });
    });

    $(document).on('click', '.btn-toggle-setting-lampiran', function() {
        const kode = $(this).data('kode');
        $.post('<?= base_url('backend/guru/toggle-lampiran-setting') ?>', { kode: kode }, function(res) {
            if (res.success) {
                location.reload();
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Gagal mengubah status' });
            }
        });
    });

    $(document).on('click', '.btn-delete-setting-lampiran', function() {
        const kode = $(this).data('kode');
        const nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus "' + nama + '"?',
            text: 'Jenis lampiran akan dihapus dari daftar pengaturan. Berkas lama di database tidak akan terhapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('<?= base_url('backend/guru/delete-lampiran-setting') ?>', { kode: kode }, function(res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Terhapus', text: res.message, timer: 1400, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Gagal menghapus pengaturan' });
                    }
                });
            }
        });
    });
    <?php endif; ?>
</script>
<?= $this->endSection(); ?>