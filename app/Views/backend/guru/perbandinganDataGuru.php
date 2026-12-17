<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="col-12">
    <div class="card card-outline card-primary">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
            <div>
                <h3 class="card-title mb-0">
                    <i class="fas fa-columns text-primary mr-1"></i> Perbandingan &amp; Validasi Data Guru vs KTP / KK
                </h3>
                <div class="small text-muted mt-1">
                    <strong><?= esc(formatNamaGuru($guru['Nama'] ?? '')) ?></strong>
                    &bull; NIK: <code><?= esc($guru['IdGuru']) ?></code>
                    &bull; TPQ: <?= esc($namaTpq) ?>
                </div>
            </div>
            <div>
                <a href="<?= base_url('backend/guru/validasiDataGuru') ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar
                </a>
            </div>
        </div>

        <div class="card-body">
            <div class="row">
                <!-- PANEL KIRI: VIEWER LAMPIRAN FLEKSIBEL (KTP, KK, BUKU REKENING, SK, DLL.) -->
                <div class="col-lg-6 mb-3 mb-lg-0">
                    <div class="card border shadow-none h-100">
                        <div class="card-header bg-light py-2 px-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 6px;">
                                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                    <span class="small font-weight-bold text-dark text-nowrap">
                                        <i class="fas fa-file-image text-primary mr-1"></i> Pilih Lampiran:
                                    </span>
                                    <select id="selectLampiranPembanding" class="form-control form-control-sm" style="width: auto; min-width: 210px;">
                                        <?php foreach (($lampiranList ?? []) as $lIdx => $lItem): ?>
                                            <option value="<?= $lIdx ?>" <?= $lIdx === 0 ? 'selected' : '' ?>>
                                                <?= esc($lItem['label']) ?> — <?= $lItem['ready'] ? 'Tersedia' : 'Belum Upload' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="btn-group btn-group-xs" id="docViewerControls">
                                    <button type="button" class="btn btn-outline-secondary btn-xs" id="btnDocZoomOut" title="Perkecil"><i class="fas fa-search-minus"></i></button>
                                    <button type="button" class="btn btn-outline-secondary btn-xs" id="btnDocZoomReset" title="Reset Zoom &amp; Rotasi">100%</button>
                                    <button type="button" class="btn btn-outline-secondary btn-xs" id="btnDocZoomIn" title="Perbesar"><i class="fas fa-search-plus"></i></button>
                                    <button type="button" class="btn btn-outline-primary btn-xs" id="btnDocRotate" title="Putar 90°"><i class="fas fa-redo"></i></button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap" style="gap: 4px;" id="lampiranQuickPills">
                                <?php foreach (($lampiranList ?? []) as $lIdx => $lItem): ?>
                                    <button type="button"
                                            class="btn btn-xs <?= $lIdx === 0 ? 'btn-primary' : ($lItem['ready'] ? 'btn-outline-success' : 'btn-outline-secondary') ?> btn-quick-lampiran"
                                            data-idx="<?= $lIdx ?>">
                                        <i class="fas <?= $lItem['ready'] ? 'fa-check-circle' : 'fa-times-circle' ?> mr-1"></i>
                                        <?= esc($lItem['label']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="card-body p-2 bg-dark" style="min-height: 520px; max-height: 75vh; overflow: auto;">
                            <div id="dynamicLampiranViewer" class="text-center h-100"></div>
                        </div>
                    </div>
                </div>

                <!-- PANEL KANAN: DATA GURU (EDITABLE) & FORM VALIDASI -->
                <div class="col-lg-6">
                    <form id="formValidasiGuru" class="card border shadow-none h-100">
                        <div class="card-header bg-light py-2 px-3">
                            <span class="font-weight-bold small text-dark">
                                <i class="fas fa-edit text-primary mr-1"></i> Data Identitas Guru di Sistem (Bisa Langsung Diperbaiki)
                            </span>
                        </div>
                        <div class="card-body py-2 px-3">
                            <input type="hidden" name="IdGuru" value="<?= esc($guru['IdGuru']) ?>">

                            <ul class="nav nav-tabs nav-tabs-sm mb-2" id="valGuruTabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active py-1 px-2 small font-weight-bold" id="val-tab-pokok" data-toggle="tab" href="#valTabPokok" role="tab">
                                        <i class="fas fa-id-card mr-1"></i> Data Pokok
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-2 small font-weight-bold" id="val-tab-opsional" data-toggle="tab" href="#valTabOpsional" role="tab">
                                        <i class="fas fa-sliders-h mr-1"></i> Data Opsional
                                    </a>
                                </li>
                            </ul>

                            <div class="tab-content" id="valGuruTabsContent">
                            <div class="tab-pane fade show active" id="valTabPokok" role="tabpanel">
                            <?php
                            $valFotoUrl = !empty($guru['LinkPhoto'])
                                ? base_url('uploads/profil/user/' . $guru['LinkPhoto'])
                                : '/images/no-photo.jpg';
                            ?>
                            <div class="row mb-2">
                                <div class="col-md-4 text-center mb-2">
                                    <label class="small font-weight-bold d-block mb-1">Foto Profil (3:4)</label>
                                    <img id="valPreviewPhotoProfil" src="<?= esc($valFotoUrl) ?>" alt="Foto Profil Guru"
                                        class="img-thumbnail mx-auto d-block" style="width: 100%; max-width: 130px; height: 173px; object-fit: cover;">
                                    <div class="mt-1 d-flex justify-content-center" style="gap: 4px;">
                                        <button type="button" class="btn btn-xs btn-primary" onclick="document.getElementById('valPhotoProfilInput').click()">
                                            <i class="fas fa-upload"></i> Upload
                                        </button>
                                        <button type="button" class="btn btn-xs btn-success" onclick="GuruFotoProfil.openCamera('valPreviewPhotoProfil', 'valFotoProfilCropped')">
                                            <i class="fas fa-camera"></i> Kamera
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="GuruFotoProfil.editCurrent('valPreviewPhotoProfil', 'valFotoProfilCropped')" title="Crop Ulang">
                                            <i class="fas fa-crop-alt"></i>
                                        </button>
                                    </div>
                                    <input type="file" id="valPhotoProfilInput" accept=".jpg,.jpeg,.png,.webp,image/*" style="display:none;"
                                        onchange="GuruFotoProfil.openFromFile(this, 'valPreviewPhotoProfil', 'valFotoProfilCropped')">
                                    <input type="hidden" name="foto_profil_cropped" id="valFotoProfilCropped" value="">
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold mb-1">NIK (IdGuru<?= (function_exists('in_groups') && in_groups('Admin')) ? '' : ' — Read Only' ?>)</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control form-control-sm bg-light" value="<?= esc($guru['IdGuru']) ?>" readonly>
                                            <?php if (function_exists('in_groups') && in_groups('Admin')): ?>
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-warning font-weight-bold" onclick="openUbahNikPopup('<?= esc($guru['IdGuru']) ?>', function(newNik){ window.location.href = '<?= base_url('backend/guru/perbandinganDataGuru/') ?>' + encodeURIComponent(newNik); })" title="Ubah NIK Guru di seluruh tabel">
                                                    <i class="fas fa-exchange-alt mr-1"></i> Ubah NIK
                                                </button>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">Gelar Depan</label>
                                            <input type="text" name="GelarDepan" id="valGelarDepan" class="form-control form-control-sm"
                                                   value="<?= esc($gelarDepan ?? '') ?>" placeholder="dr., Dr., Prof., H., Hj.">
                                            <div id="valGelarDepanError" class="invalid-feedback"></div>
                                        </div>
                                        <div class="col-md-8 form-group mb-2">
                                            <label class="small font-weight-bold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                                            <input type="text" name="Nama" id="valNama" class="form-control form-control-sm"
                                                   value="<?= esc($namaTanpaGelar ?? ($guru['Nama'] ?? '')) ?>" required>
                                        </div>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label class="small font-weight-bold mb-1">Gelar Belakang</label>
                                        <input type="text" name="GelarBelakang" id="valGelarBelakang" class="form-control form-control-sm"
                                               value="<?= esc($gelarBelakang ?? '') ?>" placeholder="S.Pd, S.Kom, M.Pd">
                                        <div id="valGelarBelakangError" class="invalid-feedback"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-5 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Tempat Lahir</label>
                                    <input type="text" name="TempatLahir" class="form-control form-control-sm" value="<?= esc($guru['TempatLahir'] ?? '') ?>">
                                </div>
                                <div class="col-md-4 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Tanggal Lahir</label>
                                    <input type="date" name="TanggalLahir" class="form-control form-control-sm" value="<?= esc($guru['TanggalLahir'] ?? '') ?>">
                                </div>
                                <div class="col-md-3 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Jenis Kelamin</label>
                                    <?php $jk = strtolower(trim((string) ($guru['JenisKelamin'] ?? ''))); ?>
                                    <select name="JenisKelamin" class="form-control form-control-sm">
                                        <option value="">-- Pilih --</option>
                                        <option value="Laki-laki" <?= strpos($jk, 'l') === 0 ? 'selected' : '' ?>>Laki-laki</option>
                                        <option value="Perempuan" <?= strpos($jk, 'p') === 0 ? 'selected' : '' ?>>Perempuan</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Pendidikan Terakhir</label>
                                    <?php
                                    $curPend = trim((string) ($guru['PendidikanTerakhir'] ?? ''));
                                    $pendOpts = ['SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];
                                    $hasExactPend = false;
                                    foreach ($pendOpts as $pOpt) {
                                        if (strcasecmp($curPend, $pOpt) === 0) {
                                            $hasExactPend = true;
                                            break;
                                        }
                                    }
                                    ?>
                                    <select name="PendidikanTerakhir" class="form-control form-control-sm">
                                        <option value="">-- Pilih Pendidikan Terakhir --</option>
                                        <?php if ($curPend !== '' && !$hasExactPend): ?>
                                            <option value="<?= esc($curPend) ?>" selected><?= esc($curPend) ?></option>
                                        <?php endif; ?>
                                        <?php foreach ($pendOpts as $pOpt): ?>
                                            <option value="<?= esc($pOpt) ?>" <?= strcasecmp($curPend, $pOpt) === 0 ? 'selected' : '' ?>>
                                                <?= esc($pOpt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-8 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Alamat (Jalan / Kampung / Dusun)</label>
                                    <input type="text" name="Alamat" class="form-control form-control-sm" value="<?= esc($guru['Alamat'] ?? '') ?>">
                                </div>
                                <div class="col-md-2 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">RT</label>
                                    <input type="number" name="Rt" class="form-control form-control-sm" value="<?= esc($guru['Rt'] ?? '') ?>">
                                </div>
                                <div class="col-md-2 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">RW</label>
                                    <input type="number" name="Rw" class="form-control form-control-sm" value="<?= esc($guru['Rw'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Provinsi</label>
                                    <select name="Provinsi" id="valProvinsi" class="form-control form-control-sm"></select>
                                </div>
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Kabupaten / Kota</label>
                                    <select name="Kabupaten" id="valKabupaten" class="form-control form-control-sm"></select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Kecamatan</label>
                                    <select name="Kecamatan" id="valKecamatan" class="form-control form-control-sm"></select>
                                </div>
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Kelurahan / Desa</label>
                                    <select name="KelurahanDesa" id="valKelurahanDesa" class="form-control form-control-sm"></select>
                                </div>
                            </div>
                            </div><!-- /#valTabPokok -->

                            <div class="tab-pane fade" id="valTabOpsional" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">No. HP / WhatsApp</label>
                                        <input type="text" name="NoHp" class="form-control form-control-sm" value="<?= esc($guru['NoHp'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">TMT Mengajar</label>
                                        <input type="date" name="TanggalMulaiTugas" class="form-control form-control-sm" value="<?= esc($guru['TanggalMulaiTugas'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">No. Rek BPR (Kab.)</label>
                                        <input type="text" name="NoRekBpr" class="form-control form-control-sm" value="<?= esc($guru['NoRekBpr'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">No. Rek BRK (Prov.)</label>
                                        <input type="text" name="NoRekRiauKepri" class="form-control form-control-sm" value="<?= esc($guru['NoRekRiauKepri'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">NPWP</label>
                                        <input type="text" name="Npwp" class="form-control form-control-sm" value="<?= esc($guru['Npwp'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">No. SK</label>
                                        <input type="text" name="NoSk" class="form-control form-control-sm" value="<?= esc($guru['NoSk'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">Profesi / Pekerjaan Utama</label>
                                        <?php
                                        $curProf = trim((string) ($guru['Profesi'] ?? ''));
                                        $profOpts = \App\Models\GuruModel::PROFESI_OPTIONS;
                                        $hasExactProf = false;
                                        foreach ($profOpts as $pOpt) {
                                            if (strcasecmp($curProf, $pOpt) === 0) {
                                                $hasExactProf = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <select name="Profesi" class="form-control form-control-sm">
                                            <option value="">-- Pilih Profesi --</option>
                                            <?php if ($curProf !== '' && !$hasExactProf): ?>
                                                <option value="<?= esc($curProf) ?>" selected><?= esc($curProf) ?></option>
                                            <?php endif; ?>
                                            <?php foreach ($profOpts as $pOpt): ?>
                                                <option value="<?= esc($pOpt) ?>" <?= strcasecmp($curProf, $pOpt) === 0 ? 'selected' : '' ?>>
                                                    <?= esc($pOpt) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group mb-2">
                                        <label class="small font-weight-bold mb-1">Jabatan di Lembaga</label>
                                        <?php
                                        $curJab = trim((string) ($guru['Jabatan'] ?? ''));
                                        $jabOpts = \App\Models\GuruModel::JABATAN_OPTIONS;
                                        $hasExactJab = false;
                                        foreach ($jabOpts as $jOpt) {
                                            if (strcasecmp($curJab, $jOpt) === 0) {
                                                $hasExactJab = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <select name="Jabatan" class="form-control form-control-sm">
                                            <option value="">-- Pilih Jabatan --</option>
                                            <?php if ($curJab !== '' && !$hasExactJab): ?>
                                                <option value="<?= esc($curJab) ?>" selected><?= esc($curJab) ?></option>
                                            <?php endif; ?>
                                            <?php foreach ($jabOpts as $jOpt): ?>
                                                <option value="<?= esc($jOpt) ?>" <?= strcasecmp($curJab, $jOpt) === 0 ? 'selected' : '' ?>>
                                                    <?= esc($jOpt) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Alamat Tempat Tugas</label>
                                    <textarea name="AlamatTugas" class="form-control form-control-sm" rows="2"><?= esc($guru['AlamatTugas'] ?? '') ?></textarea>
                                </div>
                            </div><!-- /#valTabOpsional -->
                            </div><!-- /.tab-content -->

                            <hr class="my-2">

                            <div class="row">
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Hasil Validasi <span class="text-danger">*</span></label>
                                    <select name="StatusValidasi" class="form-control form-control-sm font-weight-bold">
                                        <option value="Valid" <?= ($validasi['status'] ?? '') === 'Valid' ? 'selected' : '' ?>>Valid / Sesuai KTP &amp; KK</option>
                                        <option value="Perlu Perbaikan" <?= ($validasi['status'] ?? '') === 'Perlu Perbaikan' ? 'selected' : '' ?>>Perlu Perbaikan</option>
                                        <option value="Belum" <?= ($validasi['status'] ?? 'Belum') === 'Belum' ? 'selected' : '' ?>>Belum Divalidasi</option>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Sumber Perbandingan</label>
                                    <?php
                                    $curSumber = (string) ($validasi['sumber_cek'] ?? 'KTP & KK');
                                    $sumberOpts = ['KTP & KK', 'KTP Saja', 'KK Saja', 'Semua Lampiran'];
                                    foreach (($lampiranList ?? []) as $lItem) {
                                        if (!empty($lItem['ready']) && !in_array($lItem['label'], $sumberOpts, true)) {
                                            $sumberOpts[] = $lItem['label'];
                                        }
                                    }
                                    if ($curSumber !== '' && !in_array($curSumber, $sumberOpts, true)) {
                                        $sumberOpts[] = $curSumber;
                                    }
                                    ?>
                                    <select name="SumberCek" class="form-control form-control-sm">
                                        <?php foreach ($sumberOpts as $sOpt): ?>
                                            <option value="<?= esc($sOpt) ?>" <?= $curSumber === $sOpt ? 'selected' : '' ?>><?= esc($sOpt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group mb-2">
                                <label class="small font-weight-bold mb-1">Catatan Validasi (Opsional)</label>
                                <textarea name="CatatanValidasi" class="form-control form-control-sm" rows="2" placeholder="Misal: NIK berbeda dengan KK, atau seluruh data sudah sesuai..."><?= esc($validasi['catatan'] ?? '') ?></textarea>
                                <?php if (!empty($validasi['validated_by'])): ?>
                                    <div class="alert alert-light border py-1 px-2 mt-2 mb-0 small text-muted">
                                        <i class="fas fa-user-check text-success mr-1"></i>
                                        Terakhir divalidasi oleh <strong><?= esc($validasi['validated_by']) ?></strong>
                                        <?= !empty($validasi['validated_username']) ? ' (@' . esc($validasi['validated_username']) . ')' : '' ?>
                                        <?= !empty($validasi['validated_role']) ? ' &bull; Role: <span class="badge badge-info">' . esc($validasi['validated_role']) . '</span>' : '' ?>
                                        <?= !empty($validasi['validated_at']) ? ' pada ' . esc(date('d-m-Y H:i', strtotime($validasi['validated_at']))) : '' ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($valMandiri) && !empty($valMandiri['status'])): ?>
                            <div class="card border-info mb-2">
                                <div class="card-header bg-light py-1 px-2 d-flex justify-content-between align-items-center">
                                    <span class="small font-weight-bold text-info">
                                        <i class="fas fa-mobile-alt mr-1"></i> Validasi Mandiri Publik (<?= esc($valMandiri['status']) ?>)
                                        <?= !empty($valMandiri['submitted_at']) ? ' &bull; ' . esc(date('d-m-Y H:i', strtotime($valMandiri['submitted_at']))) : '' ?>
                                    </span>
                                    <?php if (!empty($valMandiri['before_snapshot']) && empty($valMandiri['restored_at'])): ?>
                                        <button type="button" class="btn btn-xs btn-outline-warning font-weight-bold" id="btnRestoreMandiri" data-id="<?= esc($guru['IdGuru']) ?>">
                                            <i class="fas fa-undo mr-1"></i> Pulihkan Data Sebelumnya
                                        </button>
                                    <?php elseif (!empty($valMandiri['restored_at'])): ?>
                                        <span class="badge badge-info">Sudah Dipulihkan (<?= esc(date('d-m-Y H:i', strtotime($valMandiri['restored_at']))) ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body py-1 px-2 small">
                                    <?php if (!empty($valMandiri['perubahan'])): ?>
                                        <ul class="mb-0 pl-3">
                                            <?php foreach ($valMandiri['perubahan'] as $chg): ?>
                                                <li>
                                                    <strong><?= esc($chg['label'] ?? $chg['field']) ?></strong>:
                                                    <span class="text-muted"><del><?= esc($chg['before'] ?: '-') ?></del></span>
                                                    &rarr;
                                                    <span class="text-success font-weight-bold"><?= esc($chg['after'] ?: '-') ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <span class="text-muted">Guru mengirim konfirmasi tanpa perubahan field.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                            <a href="<?= base_url('backend/guru/validasiDataGuru') ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-sm btn-success font-weight-bold" id="btnSaveValidasiGuru">
                                <i class="fas fa-save mr-1"></i> Simpan Data &amp; Status Validasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<?= $this->include('backend/guru/wilayahCascadingJs'); ?>
<?= $this->include('backend/guru/fotoProfilCropperJs'); ?>
<?= $this->include('backend/guru/ubahNikGuruJs'); ?>
<script>
(function($) {
    initWilayahCascading({
        baseUrl: '<?= rtrim(base_url(), '/') ?>',
        provSel: '#valProvinsi',
        kabSel:  '#valKabupaten',
        kecSel:  '#valKecamatan',
        kelSel:  '#valKelurahanDesa',
        initProv: <?= json_encode((string) ($guru['Provinsi'] ?? '')) ?>,
        initKab:  <?= json_encode((string) ($guru['Kabupaten'] ?? '')) ?>,
        initKec:  <?= json_encode((string) ($guru['Kecamatan'] ?? '')) ?>,
        initKel:  <?= json_encode((string) ($guru['KelurahanDesa'] ?? '')) ?>
    });
    const LAMPIRAN_LIST = <?= json_encode($lampiranList ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const UPLOAD_PAGE_URL = '<?= base_url('backend/guru/showBerkasLampiran') ?>';
    let zoomLevel = 1;
    let rotateDeg = 0;

    function escDocHtml(str) {
        return $('<div>').text(String(str ?? '')).html();
    }

    function applyDocTransform() {
        $('.doc-zoom-img').css('transform', 'scale(' + zoomLevel + ') rotate(' + rotateDeg + 'deg)');
        $('#btnDocZoomReset').text(Math.round(zoomLevel * 100) + '%');
    }

    function renderSelectedLampiran(idx) {
        const item = LAMPIRAN_LIST[idx] || LAMPIRAN_LIST[0] || null;
        zoomLevel = 1;
        rotateDeg = 0;
        $('#btnDocZoomReset').text('100%');

        $('.btn-quick-lampiran').each(function() {
            const bIdx = parseInt($(this).attr('data-idx'), 10);
            const bItem = LAMPIRAN_LIST[bIdx];
            $(this).removeClass('btn-primary btn-outline-success btn-outline-secondary');
            if (bIdx === parseInt(idx, 10)) {
                $(this).addClass('btn-primary');
            } else {
                $(this).addClass(bItem && bItem.ready ? 'btn-outline-success' : 'btn-outline-secondary');
            }
        });

        const $viewer = $('#dynamicLampiranViewer');
        if (!item) {
            $viewer.html('<div class="text-light py-5">Belum ada lampiran tersedia.</div>');
            return;
        }
        if (!item.ready || !item.url) {
            $viewer.html(
                '<div class="text-light py-5">'
                + '<i class="fas fa-folder-open fa-3x text-secondary mb-2"></i>'
                + '<p class="mb-1">Lampiran <strong>' + escDocHtml(item.label) + '</strong> belum diupload.</p>'
                + '<a href="' + UPLOAD_PAGE_URL + '" class="btn btn-xs btn-outline-info mt-1">Ke Halaman Upload Lampiran</a>'
                + '</div>'
            );
            return;
        }

        let contentHtml = '<div class="mb-2 d-flex justify-content-between align-items-center">'
            + '<span class="badge badge-info">' + escDocHtml(item.label) + '</span>'
            + '<a href="' + escDocHtml(item.url) + '" target="_blank" class="btn btn-xs btn-outline-light">'
            + '<i class="fas fa-external-link-alt mr-1"></i> Buka di Tab Baru</a>'
            + '</div>';

        if (item.isPdf) {
            contentHtml += '<iframe src="' + escDocHtml(item.url) + '" style="width:100%;height:65vh;border:0;background:#fff;"></iframe>';
        } else {
            contentHtml += '<img src="' + escDocHtml(item.url) + '" class="doc-zoom-img img-fluid rounded shadow" alt="' + escDocHtml(item.label) + '" style="transition: transform 0.15s ease; transform-origin: top center;">';
        }
        $viewer.html(contentHtml);
    }

    // Pilih otomatis lampiran pertama yang tersedia bila ada
    let defaultLampIdx = 0;
    for (let i = 0; i < LAMPIRAN_LIST.length; i++) {
        if (LAMPIRAN_LIST[i] && LAMPIRAN_LIST[i].ready) {
            defaultLampIdx = i;
            break;
        }
    }
    $('#selectLampiranPembanding').val(String(defaultLampIdx));
    renderSelectedLampiran(defaultLampIdx);

    $('#selectLampiranPembanding').on('change', function() {
        renderSelectedLampiran(parseInt($(this).val() || '0', 10));
    });

    $(document).on('click', '.btn-quick-lampiran', function() {
        const idx = parseInt($(this).attr('data-idx') || '0', 10);
        $('#selectLampiranPembanding').val(String(idx));
        renderSelectedLampiran(idx);
    });

    $('#btnDocZoomIn').on('click', function() {
        zoomLevel = Math.min(3, zoomLevel + 0.25);
        applyDocTransform();
    });
    $('#btnDocZoomOut').on('click', function() {
        zoomLevel = Math.max(0.5, zoomLevel - 0.25);
        applyDocTransform();
    });
    $('#btnDocZoomReset').on('click', function() {
        zoomLevel = 1;
        rotateDeg = 0;
        applyDocTransform();
    });
    $('#btnDocRotate').on('click', function() {
        rotateDeg = (rotateDeg + 90) % 360;
        applyDocTransform();
    });

    function validateValGelarDepan() {
        const $in = $('#valGelarDepan');
        const $err = $('#valGelarDepanError');
        const v = $.trim($in.val());
        if (v === '') {
            $in.removeClass('is-invalid');
            $err.hide();
            return true;
        }
        if (!/^(dr\.|Dr\.|Prof\.|H\.|Hj\.)$/.test(v)) {
            $in.addClass('is-invalid');
            $err.text('Format gelar depan tidak valid. Contoh: dr., Dr., Prof., H., Hj.').show();
            return false;
        }
        $in.removeClass('is-invalid');
        $err.hide();
        return true;
    }

    function validateValGelarBelakang() {
        const $in = $('#valGelarBelakang');
        const $err = $('#valGelarBelakangError');
        const v = $.trim($in.val());
        if (v === '') {
            $in.removeClass('is-invalid');
            $err.hide();
            return true;
        }
        const parts = v.split(',').map(s => $.trim(s)).filter(Boolean);
        const ok = parts.length > 0 && parts.every(p => /^[A-Z]\.([A-Za-z]+\.?)+$/.test(p));
        if (!ok) {
            $in.addClass('is-invalid');
            $err.text('Format gelar belakang tidak valid. Contoh: S.Pd, S.Pd.I, M.Pd').show();
            return false;
        }
        $in.removeClass('is-invalid');
        $err.hide();
        return true;
    }

    $('#valGelarDepan').on('input blur', validateValGelarDepan);
    $('#valGelarBelakang').on('input blur', validateValGelarBelakang);

    $('#btnRestoreMandiri').on('click', function() {
        const idGuru = $(this).data('id');
        Swal.fire({
            title: 'Pulihkan Data Sebelumnya?',
            text: 'Data guru akan dikembalikan ke kondisi sebelum perubahan oleh validasi mandiri publik.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Pulihkan',
            cancelButtonText: 'Batal'
        }).then(function(r) {
            if (!r.isConfirmed) return;
            $.post('<?= base_url('backend/guru/restoreValidasiMandiri') ?>', { IdGuru: idGuru }, function(res) {
                Swal.fire({
                    icon: res.success ? 'success' : 'error',
                    title: res.success ? 'Dipulihkan' : 'Gagal',
                    text: res.message
                }).then(function() { if (res.success) window.location.reload(); });
            }, 'json');
        });
    });

    $('#formValidasiGuru').on('submit', function(e) {
        e.preventDefault();
        if (!validateValGelarDepan() || !validateValGelarBelakang()) {
            Swal.fire('Format Gelar Tidak Valid', 'Periksa kembali format Gelar Depan atau Gelar Belakang.', 'warning');
            return;
        }
        const $btn = $('#btnSaveValidasiGuru').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        $.post('<?= base_url('backend/guru/saveValidasiGuru') ?>', $(this).serialize())
            .done(function(res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Tersimpan',
                        text: res.message,
                        timer: 1300,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.href = '<?= base_url('backend/guru/validasiDataGuru') ?>';
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan validasi.', 'error');
                }
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Gagal menghubungi server.', 'error');
            })
            .always(function() {
                $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Data &amp; Status Validasi');
            });
    });
})(jQuery);
</script>
<?= $this->endSection(); ?>
