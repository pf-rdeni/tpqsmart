<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= esc($cfg['judul_halaman'] ?? 'Validasi Data Guru TPQ') ?> - TPQ Smart</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <style>
        :root {
            --vg-primary: #14532d;
            --vg-accent: #16a34a;
            --vg-bg: #f1f5f9;
            --vg-text: #0f172a;
        }
        body {
            background: var(--vg-bg);
            color: var(--vg-text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 17px;
            line-height: 1.5;
            padding-bottom: 90px;
        }
        .vg-topbar {
            background: var(--vg-primary);
            color: #fff;
            padding: 14px 16px;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 2px 10px rgba(0,0,0,0.16);
        }
        .vg-container {
            max-width: 560px;
            margin: 0 auto;
            padding: 16px 14px;
        }
        .vg-card {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
            padding: 18px;
            margin-bottom: 16px;
        }
        .vg-label {
            font-weight: 700;
            font-size: 1rem;
            color: #1e293b;
            margin-bottom: 6px;
            display: block;
        }
        .vg-input-lg {
            font-size: 1.25rem !important;
            font-weight: 600;
            letter-spacing: 0.5px;
            height: 56px !important;
            border-radius: 10px !important;
            border: 2px solid #cbd5e1 !important;
        }
        .vg-input-lg:focus {
            border-color: var(--vg-accent) !important;
            box-shadow: 0 0 0 0.2rem rgba(22, 163, 74, 0.2) !important;
        }
        .vg-field {
            font-size: 1.05rem !important;
            min-height: 48px;
            border-radius: 10px !important;
            border: 1.5px solid #cbd5e1 !important;
        }
        .vg-btn-lg {
            min-height: 54px;
            font-size: 1.1rem;
            font-weight: 700;
            border-radius: 12px;
        }
        .vg-step-pills {
            display: flex;
            gap: 6px;
            margin-bottom: 14px;
        }
        .vg-step-pill {
            flex: 1;
            height: 8px;
            border-radius: 99px;
            background: #cbd5e1;
            transition: background 0.2s;
        }
        .vg-step-pill.active { background: var(--vg-accent); }
        .vg-step-pill.done { background: #15803d; }

        /* Floating action button untuk buka KTP/KK */
        .vg-fab-lampiran {
            position: fixed;
            right: 16px;
            bottom: 18px;
            z-index: 1030;
            border-radius: 99px;
            padding: 13px 20px;
            font-size: 1rem;
            font-weight: 700;
            box-shadow: 0 6px 20px rgba(20, 83, 45, 0.35);
            display: none;
        }

        /* Bottom-sheet overlay (tutup saat tap di luar / X / swipe turun) */
        .vg-sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.58);
            z-index: 1050;
            display: none;
            align-items: flex-end;
            justify-content: center;
        }
        .vg-sheet-backdrop.show {
            display: flex;
        }
        .vg-sheet-panel {
            background: #fff;
            width: 100%;
            max-width: 680px;
            height: 76vh;
            border-radius: 18px 18px 0 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 -8px 30px rgba(0,0,0,0.28);
            animation: vgSlideUp 0.2s ease-out;
        }
        @keyframes vgSlideUp {
            from { transform: translateY(30px); opacity: 0.7; }
            to { transform: translateY(0); opacity: 1; }
        }
        .vg-sheet-handle {
            width: 44px;
            height: 5px;
            background: #cbd5e1;
            border-radius: 99px;
            margin: 8px auto 4px;
        }
        .vg-sheet-body {
            flex: 1;
            overflow: auto;
            background: #1e293b;
            padding: 10px;
            text-align: center;
            -webkit-overflow-scrolling: touch;
        }
        .vg-sheet-body-light {
            flex: 1;
            overflow: auto;
            background: #f8fafc;
            padding: 14px;
            -webkit-overflow-scrolling: touch;
        }
        .vg-diff-row {
            background: #fef9c3;
            border-left: 4px solid #eab308;
            padding: 8px 10px;
            border-radius: 6px;
            margin-bottom: 8px;
        }
        .vg-agree-box {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px;
            background: #f8fafc;
            border: 2px solid #cbd5e1;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }
        .vg-agree-box.checked {
            background: #f0fdf4;
            border-color: #16a34a;
        }
        .vg-agree-checkbox {
            width: 30px;
            height: 30px;
            min-width: 30px;
            accent-color: #16a34a;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="vg-topbar">
    <div class="d-flex align-items-center justify-content-between" style="max-width: 560px; margin: 0 auto;">
        <div>
            <div class="font-weight-bold" style="font-size: 1.1rem;">
                <i class="fas fa-user-check mr-2"></i><?= esc($cfg['judul_halaman'] ?? 'Validasi Data Guru') ?>
            </div>
            <?php if (!empty($cfg['kecamatan_filter'])): ?>
                <small style="opacity: 0.85;">Kecamatan <?= esc($cfg['kecamatan_filter']) ?></small>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span id="topTimerBadge" class="badge badge-warning text-dark px-2 py-1 d-none" style="font-size: 0.92rem;">
                <i class="far fa-clock mr-1"></i><span id="topTimerText">--:--</span>
            </span>
            <button type="button" id="btnTopRefresh" class="btn btn-sm btn-outline-light" title="Muat Ulang Halaman">
                <i class="fas fa-sync-alt"></i>
            </button>
            <span class="badge badge-light text-success px-2 py-1">TPQ Smart</span>
        </div>
    </div>
</div>

<div class="vg-container">
    <?php if (!empty($closed)): ?>
        <div class="vg-card text-center py-5">
            <i class="fas fa-lock fa-3x text-warning mb-3"></i>
            <h4 class="font-weight-bold">Validasi Mandiri Sedang Ditutup</h4>
            <p class="text-muted mb-0">Halaman validasi data guru saat ini dinonaktifkan oleh Admin. Silakan hubungi Operator TPQ Anda.</p>
        </div>
    <?php else: ?>

        <!-- LAYAR 1: MASUK + PROGRESS BAR -->
        <div id="screenLogin">
            <?php if (!empty($progress)): ?>
            <div class="vg-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-weight-bold text-dark" style="font-size: 0.98rem;">
                        <i class="fas fa-chart-line text-success mr-1"></i>
                        Progres Validasi <?= !empty($cfg['kecamatan_filter']) ? 'Kec. ' . esc($cfg['kecamatan_filter']) : 'Semua TPQ' ?>
                    </span>
                    <span class="badge badge-success" style="font-size: 0.95rem;"><?= esc($progress['persentase']) ?>%</span>
                </div>
                <div class="progress mb-2" style="height: 16px; border-radius: 99px;">
                    <div class="progress-bar bg-success progress-bar-striped" role="progressbar"
                         style="width: <?= esc($progress['persentase']) ?>%"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted font-weight-bold">
                        <?= number_format((int) $progress['sudahValidasi']) ?> dari <?= number_format((int) $progress['totalAktif']) ?> guru aktif sudah validasi
                    </small>
                    <button type="button" class="btn btn-sm btn-outline-success font-weight-bold" id="btnOpenProgresDetail">
                        Detail per TPQ <i class="fas fa-chevron-right ml-1"></i>
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <div class="vg-card">
                <h5 class="font-weight-bold mb-1">Cek &amp; Validasi Data Anda</h5>
                <p class="text-muted mb-3" style="font-size: 0.98rem;"><?= esc($cfg['pesan_sambutan'] ?? '') ?></p>

                <div class="form-group mb-2">
                    <label for="inputIdentitas" class="vg-label">Masukkan NIK atau No. HP Anda</label>
                    <input type="text" id="inputIdentitas" class="form-control vg-input-lg"
                           inputmode="numeric" autocomplete="off" maxlength="16"
                           placeholder="Contoh: 210115... atau 0812...">
                    <div class="mt-2 d-flex flex-wrap" style="gap: 6px;">
                        <span id="badgeFormatInfo" class="badge badge-light border text-muted px-2 py-1" style="font-size: 0.85rem;">
                            <i class="fas fa-info-circle mr-1"></i> Hanya angka: 16 angka NIK atau 08xx No. HP
                        </span>
                    </div>
                </div>

                <div id="loginAlertBox" class="alert d-none mt-3 mb-2" role="alert" style="font-size: 0.98rem;"></div>

                <button type="button" id="btnCekIdentitas" class="btn btn-success btn-block vg-btn-lg mt-3">
                    LANJUT <i class="fas fa-arrow-right ml-2"></i>
                </button>

                <?php if (!empty($cfg['wa_bantuan'])): ?>
                <div class="text-center mt-3">
                    <a href="https://wa.me/<?= esc($cfg['wa_bantuan']) ?>" target="_blank" class="text-success font-weight-bold" style="font-size: 0.95rem;">
                        <i class="fab fa-whatsapp mr-1"></i> Butuh bantuan? Hubungi Operator
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- LAYAR 2: KONFIRMASI IDENTITAS -->
        <div id="screenConfirm" class="d-none">
            <div class="vg-card text-center">
                <h5 class="font-weight-bold mb-3">Apakah Data Ini Milik Anda?</h5>
                <img id="confirmFoto" src="" alt="Foto Guru"
                     class="img-thumbnail rounded-circle mx-auto d-none mb-2"
                     style="width: 110px; height: 110px; object-fit: cover; cursor: pointer;"
                     title="Ketuk untuk perbesar foto 3:4">
                <div id="confirmFotoHint" class="small text-muted mb-2 d-none"><i class="fas fa-search-plus mr-1"></i>Ketuk foto untuk memperbesar</div>
                <div id="confirmAvatar"
                     class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3 text-white font-weight-bold shadow-sm"
                     style="width: 110px; height: 110px; font-size: 2.2rem; letter-spacing: 2px; background: linear-gradient(135deg, #14532d, #16a34a);">
                    GR
                </div>
                <div class="bg-light rounded p-3 mb-3 border">
                    <div class="font-weight-bold" style="font-size: 1.25rem;" id="confirmMaskedNama">-</div>
                    <div class="text-muted mt-1" id="confirmNamaTpq">-</div>
                </div>

                <div id="confirmTglLahirWrap" class="form-group text-left d-none mb-3">
                    <label class="vg-label">Konfirmasi Tanggal Lahir Anda <span class="text-danger">*</span></label>
                    <input type="hidden" id="inputConfirmTglLahir" value="">
                    <div class="row no-gutters" style="gap: 6px;">
                        <div class="col">
                            <select id="confirmTglDay" class="form-control vg-field px-2"></select>
                        </div>
                        <div class="col-5">
                            <select id="confirmTglMonth" class="form-control vg-field px-2"></select>
                        </div>
                        <div class="col">
                            <select id="confirmTglYear" class="form-control vg-field px-2"></select>
                        </div>
                    </div>
                </div>

                <div id="confirmAlertBox" class="alert alert-danger d-none text-left"></div>

                <button type="button" id="btnYaKonfirmasi" class="btn btn-success btn-block vg-btn-lg mb-2">
                    <i class="fas fa-check-circle mr-1"></i> YA, INI DATA SAYA
                </button>
                <button type="button" id="btnBukanSaya" class="btn btn-outline-secondary btn-block vg-btn-lg">
                    <i class="fas fa-arrow-left mr-1"></i> Bukan, Kembali
                </button>
            </div>
        </div>

        <!-- LAYAR 3: WIZARD 4 LANGKAH DATA POKOK -->
        <div id="screenWizard" class="d-none">
            <div class="vg-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="font-weight-bold text-success" id="wizardStepTitle">Langkah 1 dari 4: Identitas</span>
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        <span id="wizTimerBadge" class="badge badge-light border text-muted d-none" style="font-size: 0.85rem;">
                            <i class="far fa-clock mr-1"></i><span id="wizTimerText">--:--</span>
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btnWizardKeluar">Ganti Akun</button>
                    </div>
                </div>
                <div class="vg-step-pills">
                    <div class="vg-step-pill active" data-step="1"></div>
                    <div class="vg-step-pill" data-step="2"></div>
                    <div class="vg-step-pill" data-step="3"></div>
                    <?php if (!empty($cfg['aktifkan_data_opsional'])): ?>
                    <div class="vg-step-pill" data-step="4"></div>
                    <div class="vg-step-pill" data-step="5"></div>
                    <?php else: ?>
                    <div class="vg-step-pill" data-step="4"></div>
                    <?php endif; ?>
                </div>

                <form id="formPublicValidasi">
                    <!-- STEP 1: IDENTITAS -->
                    <div class="wizard-pane" data-step="1">
                        <div class="form-group">
                            <label class="vg-label">NIK (Tidak Dapat Diubah)</label>
                            <input type="text" id="wiz_IdGuru" class="form-control vg-field bg-light font-weight-bold" readonly>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Nama Lengkap (Tanpa Gelar) <span class="text-danger">*</span></label>
                            <input type="text" id="wiz_Nama" name="Nama" class="form-control vg-field" required>
                        </div>
                        <div class="row">
                            <div class="col-5 form-group">
                                <label class="vg-label">Gelar Depan</label>
                                <input type="text" id="wiz_GelarDepan" name="GelarDepan" class="form-control vg-field" placeholder="dr., Dr., Prof., H., Hj.">
                                <div id="wizGelarDepanError" class="invalid-feedback"></div>
                            </div>
                            <div class="col-7 form-group">
                                <label class="vg-label">Gelar Belakang</label>
                                <input type="text" id="wiz_GelarBelakang" name="GelarBelakang" class="form-control vg-field" placeholder="S.Pd, S.Kom, M.Pd">
                                <div id="wizGelarBelakangError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Tempat Lahir <span class="text-danger">*</span></label>
                            <input type="text" id="wiz_TempatLahir" name="TempatLahir" class="form-control vg-field" required>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="hidden" id="wiz_TanggalLahir" name="TanggalLahir" value="">
                            <div class="row no-gutters" style="gap: 6px;">
                                <div class="col">
                                    <select id="wizTglDay" class="form-control vg-field px-2"></select>
                                </div>
                                <div class="col-5">
                                    <select id="wizTglMonth" class="form-control vg-field px-2"></select>
                                </div>
                                <div class="col">
                                    <select id="wizTglYear" class="form-control vg-field px-2"></select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Jenis Kelamin</label>
                            <select id="wiz_JenisKelamin" name="JenisKelamin" class="form-control vg-field">
                                <option value="">-- Pilih --</option>
                                <option value="Laki-laki">Laki-laki</option>
                                <option value="Perempuan">Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <!-- STEP 2: ALAMAT -->
                    <div class="wizard-pane d-none" data-step="2">
                        <div class="form-group">
                            <label class="vg-label">Alamat (Jalan / Kampung / Dusun)</label>
                            <textarea id="wiz_Alamat" name="Alamat" class="form-control vg-field" rows="2"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-6 form-group">
                                <label class="vg-label">RT</label>
                                <input type="number" id="wiz_Rt" name="Rt" class="form-control vg-field" inputmode="numeric">
                            </div>
                            <div class="col-6 form-group">
                                <label class="vg-label">RW</label>
                                <input type="number" id="wiz_Rw" name="Rw" class="form-control vg-field" inputmode="numeric">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Provinsi</label>
                            <select id="wiz_Provinsi" name="Provinsi" class="form-control vg-field"></select>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Kabupaten / Kota</label>
                            <select id="wiz_Kabupaten" name="Kabupaten" class="form-control vg-field"></select>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Kecamatan</label>
                            <select id="wiz_Kecamatan" name="Kecamatan" class="form-control vg-field"></select>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Kelurahan / Desa</label>
                            <select id="wiz_KelurahanDesa" name="KelurahanDesa" class="form-control vg-field"></select>
                        </div>
                    </div>

                    <!-- STEP 3: PENDIDIKAN & KONTAK -->
                    <div class="wizard-pane d-none" data-step="3">
                        <div class="form-group">
                            <label class="vg-label">Pendidikan Terakhir</label>
                            <select id="wiz_PendidikanTerakhir" name="PendidikanTerakhir" class="form-control vg-field">
                                <option value="">-- Pilih Pendidikan --</option>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                                <option value="D1">D1</option>
                                <option value="D2">D2</option>
                                <option value="D3">D3</option>
                                <option value="D4">D4</option>
                                <option value="S1">S1</option>
                                <option value="S2">S2</option>
                                <option value="S3">S3</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">No. HP / WhatsApp Aktif <span class="text-danger">*</span></label>
                            <input type="text" id="wiz_NoHp" name="NoHp" class="form-control vg-field"
                                   inputmode="numeric" maxlength="14" placeholder="08xxxxxxxxxx">
                            <small class="text-muted">Hanya angka, diawali 08 (10–13 angka).</small>
                        </div>
                    </div>

                    <?php if (!empty($cfg['aktifkan_data_opsional'])): ?>
                    <!-- STEP 4 (OPSIONAL): DATA OPSIONAL -->
                    <div class="wizard-pane d-none" data-step="4">
                        <div class="form-group">
                            <label class="vg-label">TMT Mengajar</label>
                            <input type="date" id="wiz_TanggalMulaiTugas" name="TanggalMulaiTugas" class="form-control vg-field">
                        </div>
                        <div class="row">
                            <div class="col-6 form-group">
                                <label class="vg-label">NPWP</label>
                                <input type="text" id="wiz_Npwp" name="Npwp" class="form-control vg-field">
                            </div>
                            <div class="col-6 form-group">
                                <label class="vg-label">No. SK</label>
                                <input type="text" id="wiz_NoSk" name="NoSk" class="form-control vg-field">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Profesi / Pekerjaan Utama</label>
                            <select id="wiz_Profesi" name="Profesi" class="form-control vg-field">
                                <option value="">-- Pilih Profesi --</option>
                                <?php foreach (\App\Models\GuruModel::PROFESI_OPTIONS as $opt): ?>
                                    <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Jabatan di Lembaga</label>
                            <select id="wiz_Jabatan" name="Jabatan" class="form-control vg-field">
                                <option value="">-- Pilih Jabatan --</option>
                                <?php foreach (\App\Models\GuruModel::JABATAN_OPTIONS as $opt): ?>
                                    <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="vg-label">Alamat Tempat Tugas</label>
                            <textarea id="wiz_AlamatTugas" name="AlamatTugas" class="form-control vg-field" rows="2"></textarea>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- STEP TERAKHIR: FOTO PROFIL 3:4 & RINGKASAN -->
                    <div class="wizard-pane d-none" data-step="<?= !empty($cfg['aktifkan_data_opsional']) ? 5 : 4 ?>">
                        <div class="text-center mb-3">
                            <label class="vg-label">Foto Profil (3:4)</label>
                            <img id="wizPreviewPhoto" src="/images/no-photo.jpg" alt="Foto Profil"
                                 class="img-thumbnail mx-auto d-block mb-2" style="width: 150px; height: 200px; object-fit: cover; cursor: pointer;"
                                 title="Ketuk untuk perbesar foto 3:4">
                            <div class="d-flex justify-content-center" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" onclick="document.getElementById('wizPhotoInput').click()">
                                    <i class="fas fa-upload mr-1"></i> Upload Foto
                                </button>
                                <button type="button" class="btn btn-success" onclick="GuruFotoProfil.openCamera('wizPreviewPhoto', 'wizFotoCropped')">
                                    <i class="fas fa-camera mr-1"></i> Kamera
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="GuruFotoProfil.editCurrent('wizPreviewPhoto', 'wizFotoCropped')" title="Edit / Crop Ulang">
                                    <i class="fas fa-crop-alt"></i>
                                </button>
                            </div>
                            <input type="file" id="wizPhotoInput" accept=".jpg,.jpeg,.png,.webp,image/*" style="display:none;"
                                onchange="GuruFotoProfil.openFromFile(this, 'wizPreviewPhoto', 'wizFotoCropped')">
                            <input type="hidden" id="wizFotoCropped" name="foto_profil_cropped" value="">
                        </div>

                        <hr>
                        <h6 class="font-weight-bold mb-2"><i class="fas fa-clipboard-check text-success mr-1"></i> Ringkasan Data Anda</h6>
                        <div id="wizSummaryDiff" class="mb-3" style="font-size: 0.95rem;"></div>

                        <label for="chkPernyataanBenar" id="lblAgreeBox" class="vg-agree-box mb-2">
                            <input type="checkbox" class="vg-agree-checkbox" id="chkPernyataanBenar">
                            <span class="font-weight-bold" style="font-size: 1.05rem; line-height: 1.4;">
                                Saya menyatakan data yang diisi sudah benar dan sesuai KTP/KK.
                            </span>
                        </label>
                    </div>

                    <div id="wizardAlertBox" class="alert alert-danger d-none mt-2"></div>

                    <div class="d-flex justify-content-between mt-3" style="gap: 10px;">
                        <button type="button" id="btnWizPrev" class="btn btn-outline-secondary vg-btn-lg flex-fill d-none">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali
                        </button>
                        <button type="button" id="btnWizNext" class="btn btn-success vg-btn-lg flex-fill">
                            Lanjut <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                        <button type="button" id="btnWizSubmit" class="btn btn-success vg-btn-lg flex-fill d-none">
                            <i class="fas fa-paper-plane mr-1"></i> Kirim Validasi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- LAYAR 4: SUKSES + NOTIFIKASI GRUP WA -->
        <div id="screenSuccess" class="d-none">
            <div class="vg-card text-center py-4">
                <div class="text-success mb-2"><i class="fas fa-check-circle fa-4x"></i></div>
                <h4 class="font-weight-bold text-success">Alhamdulillah, Validasi Berhasil!</h4>
                <p class="text-muted mb-3">Data pokok Anda sudah tersimpan dan tercatat dalam sistem.</p>

                <div class="bg-light border rounded p-3 text-left mb-3">
                    <div class="small text-muted">Nama Guru</div>
                    <div class="font-weight-bold mb-2" id="sucNama">-</div>
                    <div class="small text-muted">TPQ / Lembaga</div>
                    <div class="font-weight-bold" id="sucTpq">-</div>
                </div>

                <a id="btnShareWaGrup" href="#" target="_blank" class="btn btn-success btn-block vg-btn-lg mb-2">
                    <i class="fab fa-whatsapp mr-2"></i> Kirim Notifikasi ke Grup WhatsApp
                </a>
                <?php if (!empty($cfg['wa_grup_link'])): ?>
                <a href="<?= esc($cfg['wa_grup_link']) ?>" target="_blank" class="btn btn-outline-success btn-block mb-2">
                    <i class="fas fa-users mr-1"></i> Buka Grup WhatsApp
                </a>
                <?php endif; ?>
                <button type="button" class="btn btn-outline-secondary btn-block vg-btn-lg" onclick="window.location.reload()">
                    Selesai
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- FLOATING BUTTON LAMPIRAN -->
<button type="button" class="btn btn-warning text-dark vg-fab-lampiran" id="btnOpenLampiranSheet">
    <i class="fas fa-id-card mr-1"></i> Cek KTP / KK
</button>

<!-- BOTTOM-SHEET MELAYANG LAMPIRAN (tap di luar / X / swipe turun untuk tutup) -->
<div class="vg-sheet-backdrop" id="lampiranSheetBackdrop">
    <div class="vg-sheet-panel" id="lampiranSheetPanel">
        <div class="vg-sheet-handle" id="lampiranSheetHandle"></div>
        <div class="px-3 pb-2 border-bottom d-flex justify-content-between align-items-center">
            <div class="font-weight-bold"><i class="fas fa-folder-open text-primary mr-1"></i> Cocokkan Lampiran</div>
            <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold" id="btnCloseLampiranSheet">
                <i class="fas fa-times mr-1"></i> Tutup
            </button>
        </div>
        <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between" style="gap: 6px;">
            <div id="lampiranTabButtons" class="d-flex flex-wrap" style="gap: 6px;"></div>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" id="btnSheetZoomOut"><i class="fas fa-search-minus"></i></button>
                <button type="button" class="btn btn-outline-secondary" id="btnSheetZoomIn"><i class="fas fa-search-plus"></i></button>
                <button type="button" class="btn btn-outline-secondary" id="btnSheetRotate"><i class="fas fa-redo"></i></button>
            </div>
        </div>
        <?php if (!empty($cfg['aktifkan_upload_lampiran'])): ?>
        <div class="px-3 py-2 bg-white border-bottom">
            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                <select id="pubUploadJenis" class="form-control form-control-sm" style="max-width: 170px;">
                    <option value="KTP">KTP</option>
                    <option value="KK">Kartu Keluarga (KK)</option>
                    <option value="BUKU REKENING|BPR">Buku Rekening BPR</option>
                    <option value="BUKU REKENING|BRK">Buku Rekening BRK</option>
                </select>
                <input type="file" id="pubUploadFile" accept=".jpg,.jpeg,.png,.webp,.pdf,image/*" style="display:none;">
                <button type="button" class="btn btn-sm btn-success font-weight-bold" id="btnPubUploadLampiran">
                    <i class="fas fa-cloud-upload-alt mr-1"></i> Upload / Ganti Lampiran
                </button>
            </div>
        </div>
        <?php endif; ?>
        <div class="vg-sheet-body" id="lampiranSheetBody">
            <div class="text-light py-5">Memuat lampiran...</div>
        </div>
    </div>
</div>

<!-- BOTTOM-SHEET DETAIL PROGRESS PER TPQ -->
<div class="vg-sheet-backdrop" id="progresSheetBackdrop">
    <div class="vg-sheet-panel">
        <div class="vg-sheet-handle"></div>
        <div class="px-3 pb-2 border-bottom d-flex justify-content-between align-items-center">
            <div class="font-weight-bold"><i class="fas fa-school text-success mr-1"></i> Detail Progres per TPQ</div>
            <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold" id="btnCloseProgresSheet">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
        <div class="px-3 py-2 bg-light border-bottom d-flex align-items-center" style="gap: 8px;">
            <input type="text" id="searchProgresTpq" class="form-control form-control-sm" placeholder="Cari nama TPQ...">
            <button type="button" id="btnSortProgresTpq" class="btn btn-sm btn-outline-secondary text-nowrap" data-order="asc">
                <i class="fas fa-sort-amount-up"></i> Terendah
            </button>
        </div>
        <div class="vg-sheet-body-light" id="progresSheetBody">
            <div class="text-center text-muted py-4">Memuat data...</div>
        </div>
    </div>
</div>

<!-- MODAL POPUP TANGGAL TIDAK VALID -->
<div class="modal fade" id="modalDateInvalidPopup" tabindex="-1" role="dialog" aria-hidden="true" style="z-index: 1070;">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white py-2">
                <h6 class="modal-title font-weight-bold mb-0"><i class="fas fa-calendar-times mr-1"></i> Tanggal Tidak Sesuai</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body" style="font-size: 1rem;">
                <p class="mb-0" id="dateInvalidPopupMsg">Kombinasi tanggal, bulan, dan tahun tidak valid.</p>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-danger font-weight-bold" data-dismiss="modal">Perbaiki Tanggal</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW FOTO BESAR 3:4 -->
<div class="modal fade" id="modalZoomFoto34" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 360px; margin: 1.5rem auto;">
        <div class="modal-content bg-dark border-0">
            <div class="modal-header border-0 py-2 px-3">
                <h6 class="modal-title text-white font-weight-bold mb-0"><i class="fas fa-portrait mr-1"></i> Foto Profil (3:4)</h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">&times;</button>
            </div>
            <div class="modal-body p-3 text-center">
                <img id="imgZoomFoto34" src="" alt="Preview Foto 3:4"
                     class="img-fluid rounded shadow"
                     style="width: 100%; max-width: 300px; aspect-ratio: 3 / 4; object-fit: cover; background: #0f172a;">
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<script src="<?= base_url('helpers/js/pas-foto-editor.js') ?>"></script>
<?= $this->include('backend/guru/wilayahCascadingJs'); ?>
<?= $this->include('backend/guru/fotoProfilCropperJs'); ?>
<script>
(function($) {
    const BASE_URL = '<?= rtrim(base_url(), '/') ?>';
    const HAS_ACTIVE_SESSION = <?= !empty($hasActiveSession) ? 'true' : 'false' ?>;
    const DATA_OPSIONAL_ENABLED = <?= !empty($cfg['aktifkan_data_opsional']) ? 'true' : 'false' ?>;
    const UPLOAD_LAMPIRAN_ENABLED = <?= !empty($cfg['aktifkan_upload_lampiran']) ? 'true' : 'false' ?>;
    const MAX_STEP = DATA_OPSIONAL_ENABLED ? 5 : 4;
    const DRAFT_STORAGE_KEY = 'vg_public_wizard_draft_v1';
    let currentStep = 1;
    let guruOrigin = {};
    let lampiranList = [];
    let sheetZoom = 1, sheetRotate = 0;
    let wilayahPubCtrl = null;
    let cropperInst = null;
    let progresTpqCache = [];
    let hasSubmittedValidasi = false;

    let sessionTimerHandle = null;

    function handleSessionExpiredUi(customMsg) {
        if (sessionTimerHandle) {
            clearInterval(sessionTimerHandle);
            sessionTimerHandle = null;
        }
        hasSubmittedValidasi = true;
        Swal.fire({
            icon: 'warning',
            title: 'Waktu Sesi Habis',
            text: customMsg || 'Waktu sesi pengisian sudah habis. Silakan masukkan kembali NIK atau No. HP Anda untuk melanjutkan.',
            confirmButtonText: 'Masuk Kembali',
            confirmButtonColor: '#16a34a',
            allowOutsideClick: false
        }).then(function() {
            window.location.href = BASE_URL + '/validasi-guru?reset=1';
        });
    }

    function startWizardSessionTimer(batasAktif, expiresAtUnix) {
        if (sessionTimerHandle) clearInterval(sessionTimerHandle);
        if (!batasAktif || !expiresAtUnix) {
            $('#wizTimerBadge, #topTimerBadge').addClass('d-none');
            return;
        }
        $('#wizTimerBadge, #topTimerBadge').removeClass('d-none');
        function tick() {
            if (hasSubmittedValidasi) {
                clearInterval(sessionTimerHandle);
                $('#wizTimerBadge, #topTimerBadge').addClass('d-none');
                return;
            }
            const rem = Math.max(0, expiresAtUnix - Math.floor(Date.now() / 1000));
            const m = Math.floor(rem / 60);
            const s = rem % 60;
            const formatted = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
            $('#wizTimerText, #topTimerText').text(formatted);
            if (rem <= 120) {
                $('#wizTimerBadge').removeClass('badge-light text-muted').addClass('badge-warning text-dark');
                $('#topTimerBadge').removeClass('badge-warning text-dark').addClass('badge-danger text-white');
            }
            if (rem <= 0) {
                handleSessionExpiredUi();
            }
        }
        tick();
        sessionTimerHandle = setInterval(tick, 1000);
    }

    function isWizardActive() {
        return !$('#screenWizard').hasClass('d-none') && !hasSubmittedValidasi;
    }

    function normWilayahCore(str) {
        return String(str ?? '')
            .trim()
            .replace(/\s+/g, ' ')
            .toLowerCase()
            .replace(/^(kabupaten|kab\.|kota|kecamatan|kec\.|kelurahan|desa)\s+/i, '');
    }

    function isSelectStillLoading($sel) {
        const firstText = $sel.find('option:first').text() || '';
        return $sel.find('option').length <= 1 && firstText.indexOf('Memuat') !== -1;
    }

    function getUnsavedChangesList() {
        if (!isWizardActive()) return [];
        const pairs = [
            ['Nama Lengkap', guruOrigin.Nama, $('#wiz_Nama').val(), null],
            ['Gelar Depan', guruOrigin.GelarDepan, $('#wiz_GelarDepan').val(), null],
            ['Gelar Belakang', guruOrigin.GelarBelakang, $('#wiz_GelarBelakang').val(), null],
            ['Tempat Lahir', guruOrigin.TempatLahir, $('#wiz_TempatLahir').val(), null],
            ['Tanggal Lahir', guruOrigin.TanggalLahir, $('#wiz_TanggalLahir').val(), null],
            ['Jenis Kelamin', guruOrigin.JenisKelamin, $('#wiz_JenisKelamin').val(), null],
            ['Alamat', guruOrigin.Alamat, $('#wiz_Alamat').val(), null],
            ['RT', guruOrigin.Rt, $('#wiz_Rt').val(), null],
            ['RW', guruOrigin.Rw, $('#wiz_Rw').val(), null],
            ['Provinsi', guruOrigin.Provinsi, $('#wiz_Provinsi').val(), '#wiz_Provinsi'],
            ['Kabupaten/Kota', guruOrigin.Kabupaten, $('#wiz_Kabupaten').val(), '#wiz_Kabupaten'],
            ['Kecamatan', guruOrigin.Kecamatan, $('#wiz_Kecamatan').val(), '#wiz_Kecamatan'],
            ['Kelurahan/Desa', guruOrigin.KelurahanDesa, $('#wiz_KelurahanDesa').val(), '#wiz_KelurahanDesa'],
            ['Pendidikan Terakhir', guruOrigin.PendidikanTerakhir, $('#wiz_PendidikanTerakhir').val(), null],
            ['No. HP', guruOrigin.NoHp, $('#wiz_NoHp').val(), null]
        ];
        const changed = [];
        pairs.forEach(([label, b, a, wilayahSel]) => {
            if (wilayahSel) {
                const $sel = $(wilayahSel);
                if (isSelectStillLoading($sel) || ($sel.find('option').length <= 1 && !a)) {
                    return;
                }
                if (normWilayahCore(b) !== normWilayahCore(a)) changed.push(label);
                return;
            }
            const nb = String(b ?? '').trim().replace(/\s+/g, ' ').toLowerCase();
            const na = String(a ?? '').trim().replace(/\s+/g, ' ').toLowerCase();
            if (nb !== na) changed.push(label);
        });
        if ($('#wizFotoCropped').val()) changed.push('Foto Profil (3:4)');
        return changed;
    }

    function askConfirmRefresh() {
        const changed = getUnsavedChangesList();
        const hasChanges = changed.length > 0;
        const htmlMsg = hasChanges
            ? '<div class="text-left">'
                + '<p class="mb-2">Ada <strong>' + changed.length + ' perubahan data yang BELUM DISIMPAN</strong>:</p>'
                + '<div class="alert alert-danger py-2 px-3 mb-2" style="font-size:0.92rem;">'
                + changed.map(c => '&bull; ' + esc(c)).join('<br>')
                + '</div>'
                + '<p class="mb-0 text-muted small">Jika halaman dimuat ulang, perubahan tersebut akan hilang.</p>'
                + '</div>'
            : '<p class="mb-0">Apakah Anda yakin ingin memuat ulang halaman dan kembali ke awal?</p>';

        Swal.fire({
            icon: hasChanges ? 'warning' : 'question',
            title: hasChanges ? 'Ada Data Belum Disimpan!' : 'Muat Ulang Halaman?',
            html: htmlMsg,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-sync-alt mr-1"></i> Ya, Muat Ulang',
            cancelButtonText: 'Batal, Tetap di Sini',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then(function(result) {
            if (result.isConfirmed) {
                hasSubmittedValidasi = true;
                try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (e) {}
                window.location.href = BASE_URL + '/validasi-guru?reset=1';
            }
        });
    }

    function saveDraftToLocal() {
        if (!isWizardActive()) return;
        try {
            const draft = {
                idGuru: $('#wiz_IdGuru').val() || '',
                step: currentStep,
                changed: getUnsavedChangesList(),
                fields: {
                    Nama: $('#wiz_Nama').val(),
                    GelarDepan: $('#wiz_GelarDepan').val(),
                    GelarBelakang: $('#wiz_GelarBelakang').val(),
                    TempatLahir: $('#wiz_TempatLahir').val(),
                    TanggalLahir: $('#wiz_TanggalLahir').val(),
                    JenisKelamin: $('#wiz_JenisKelamin').val(),
                    Alamat: $('#wiz_Alamat').val(),
                    Rt: $('#wiz_Rt').val(),
                    Rw: $('#wiz_Rw').val(),
                    Provinsi: $('#wiz_Provinsi').val(),
                    Kabupaten: $('#wiz_Kabupaten').val(),
                    Kecamatan: $('#wiz_Kecamatan').val(),
                    KelurahanDesa: $('#wiz_KelurahanDesa').val(),
                    PendidikanTerakhir: $('#wiz_PendidikanTerakhir').val(),
                    NoHp: $('#wiz_NoHp').val()
                }
            };
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(draft));
        } catch (e) {}
    }

    $('#formPublicValidasi').on('input change', 'input, select, textarea', function() {
        saveDraftToLocal();
    });

    // Tangkap F5 / Ctrl+R / Cmd+R saat berada di wizard agar muncul Swal.fire
    $(document).on('keydown', function(e) {
        const isF5 = (e.key === 'F5' || e.keyCode === 116);
        const isCtrlR = ((e.ctrlKey || e.metaKey) && String(e.key || '').toLowerCase() === 'r');
        if ((isF5 || isCtrlR) && isWizardActive()) {
            e.preventDefault();
            askConfirmRefresh();
        }
    });

    $('#btnTopRefresh').on('click', function() {
        if (isWizardActive()) {
            askConfirmRefresh();
        } else {
            window.location.href = BASE_URL + '/validasi-guru?reset=1';
        }
    });

    const BULAN_NAMES = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    function showDateInvalidPopup(msg) {
        $('#dateInvalidPopupMsg').html(msg);
        $('#modalDateInvalidPopup').modal('show');
    }

    function initTripleDatePicker(daySel, monthSel, yearSel, hiddenSel) {
        const $d = $(daySel), $m = $(monthSel), $y = $(yearSel), $h = $(hiddenSel);

        $d.html('<option value="">Tgl</option>');
        for (let i = 1; i <= 31; i++) {
            const v = i < 10 ? '0' + i : String(i);
            $d.append('<option value="' + v + '">' + i + '</option>');
        }

        $m.html('<option value="">Bulan</option>');
        BULAN_NAMES.forEach((nm, idx) => {
            const v = (idx + 1) < 10 ? '0' + (idx + 1) : String(idx + 1);
            $m.append('<option value="' + v + '">' + nm + '</option>');
        });

        const maxYear = new Date().getFullYear() - 15;
        $y.html('<option value="">Tahun</option>');
        for (let yr = maxYear; yr >= 1940; yr--) {
            $y.append('<option value="' + yr + '">' + yr + '</option>');
        }

        function validateAndSync(showPopup) {
            const dv = $d.val(), mv = $m.val(), yv = $y.val();
            if (!dv || !mv || !yv) {
                if (dv && mv) {
                    // Cek meski tahun belum dipilih (pakai tahun kabisat 2024 agar 29 Feb tetap boleh sementara)
                    const maxTmp = new Date(2024, parseInt(mv, 10), 0).getDate();
                    if (parseInt(dv, 10) > maxTmp) {
                        $h.val('');
                        if (showPopup) {
                            const nmBulan = BULAN_NAMES[parseInt(mv, 10) - 1] || mv;
                            showDateInvalidPopup('Tanggal <strong>' + parseInt(dv, 10) + '</strong> tidak ada pada bulan <strong>' + nmBulan + '</strong> (maksimal ' + maxTmp + ' hari). Silakan pilih tanggal yang sesuai.');
                            $d.val('');
                        }
                        return false;
                    }
                }
                $h.val('');
                return false;
            }
            const di = parseInt(dv, 10), mi = parseInt(mv, 10), yi = parseInt(yv, 10);
            const maxDays = new Date(yi, mi, 0).getDate();
            if (di > maxDays) {
                $h.val('');
                if (showPopup) {
                    const nmBulan = BULAN_NAMES[mi - 1] || mv;
                    showDateInvalidPopup('Tanggal <strong>' + di + ' ' + nmBulan + ' ' + yi + '</strong> tidak valid karena bulan ' + nmBulan + ' tahun ' + yi + ' hanya sampai tanggal <strong>' + maxDays + '</strong>. Silakan perbaiki.');
                    $d.val('');
                }
                return false;
            }
            $h.val(yv + '-' + mv + '-' + dv);
            return true;
        }

        $d.add($m).add($y).on('change', function() {
            validateAndSync(true);
        });

        return {
            setValue: function(ymd) {
                const s = String(ymd || '').trim();
                const m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (m) {
                    if (!$y.find('option[value="' + m[1] + '"]').length) {
                        $y.append('<option value="' + m[1] + '">' + m[1] + '</option>');
                    }
                    $y.val(m[1]);
                    $m.val(m[2]);
                    $d.val(m[3]);
                    $h.val(s);
                } else {
                    $y.val(''); $m.val(''); $d.val(''); $h.val('');
                }
            },
            isValid: function(showPopup) {
                return validateAndSync(!!showPopup);
            },
            hasPartial: function() {
                return !!($d.val() || $m.val() || $y.val());
            }
        };
    }

    const confirmDateCtrl = initTripleDatePicker('#confirmTglDay', '#confirmTglMonth', '#confirmTglYear', '#inputConfirmTglLahir');
    const wizDateCtrl     = initTripleDatePicker('#wizTglDay', '#wizTglMonth', '#wizTglYear', '#wiz_TanggalLahir');

    function esc(s) {
        return $('<div>').text(String(s ?? '')).html();
    }

    function showAlert($el, msg, type = 'danger') {
        $el.removeClass('d-none alert-danger alert-warning alert-info alert-success')
           .addClass('alert-' + type)
           .html(msg);
    }

    function hideAlert($el) {
        $el.addClass('d-none').empty();
    }

    function startCountdown($el, seconds, baseMsg) {
        let rem = parseInt(seconds, 10) || 60;
        const timer = setInterval(function() {
            rem--;
            if (rem <= 0) {
                clearInterval(timer);
                $el.html('Waktu tunggu selesai. Silakan coba kembali.');
                return;
            }
            const m = Math.floor(rem / 60);
            const s = rem % 60;
            $el.html(baseMsg + '<br><strong>Tunggu ' + m + 'm ' + (s < 10 ? '0' : '') + s + 'd</strong>');
        }, 1000);
    }

    // Input ketat hanya angka pada kolom NIK / No HP
    $('#inputIdentitas').on('input paste', function() {
        const clean = this.value.replace(/\D+/g, '').slice(0, 16);
        if (this.value !== clean) this.value = clean;

        const $badge = $('#badgeFormatInfo');
        if (clean.length === 16 && clean[0] !== '0') {
            $badge.attr('class', 'badge badge-success px-2 py-1').html('<i class="fas fa-check-circle mr-1"></i> Terdeteksi: Format NIK (16 angka)');
        } else if (/^(08|628)\d{8,11}$/.test(clean)) {
            $badge.attr('class', 'badge badge-success px-2 py-1').html('<i class="fas fa-check-circle mr-1"></i> Terdeteksi: Format No. HP');
        } else {
            $badge.attr('class', 'badge badge-light border text-muted px-2 py-1').html('<i class="fas fa-info-circle mr-1"></i> Hanya angka: 16 angka NIK atau 08xx No. HP');
        }
    });

    $('#wiz_NoHp').on('input', function() {
        this.value = this.value.replace(/\D+/g, '').slice(0, 14);
    });

    function toTitleCaseUi(str) {
        const upperWords = ['RT', 'RW', 'TPQ', 'FKPQ', 'MDTA', 'II', 'III', 'IV'];
        return String(str ?? '')
            .trim()
            .replace(/\s+/g, ' ')
            .split(' ')
            .filter(Boolean)
            .map(w => {
                const up = w.toUpperCase();
                if (upperWords.includes(up)) return up;
                return w.charAt(0).toUpperCase() + w.slice(1).toLowerCase();
            })
            .join(' ');
    }

    function setSelectCaseInsensitive($sel, rawVal) {
        if (!$sel || !$sel.length) return;
        $sel.find('option[data-custom-opt="1"]').remove();
        const val = String(rawVal ?? '').trim();
        if (!val) {
            $sel.val('');
            return;
        }
        const upper = val.toUpperCase();
        let matched = '';
        $sel.find('option').each(function() {
            if (String($(this).val()).toUpperCase() === upper) {
                matched = $(this).val();
                return false;
            }
        });
        if (matched !== '') {
            $sel.val(matched);
        } else {
            const label = toTitleCaseUi(val);
            $sel.append($('<option>').val(label).attr('data-custom-opt', '1').text(label));
            $sel.val(label);
        }
    }

    // Auto Title Case saat selesai mengisi field teks
    $('#wiz_Nama, #wiz_TempatLahir, #wiz_Alamat').on('blur', function() {
        if (this.value && this.value.trim() !== '') {
            this.value = toTitleCaseUi(this.value);
        }
    });

    // Tekan Enter untuk Lanjut di setiap layar
    $('#inputIdentitas').on('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            $('#btnCekIdentitas').trigger('click');
        }
    });

    $('#confirmTglDay, #confirmTglMonth, #confirmTglYear').on('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            $('#btnYaKonfirmasi').trigger('click');
        }
    });

    $('#formPublicValidasi').on('keydown', 'input', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            if (currentStep < MAX_STEP) {
                $('#btnWizNext').trigger('click');
            } else {
                $('#btnWizSubmit').trigger('click');
            }
        }
    });

    // Layar 1: Cek Identitas
    $('#btnCekIdentitas').on('click', function() {
        const val = $('#inputIdentitas').val().trim();
        hideAlert($('#loginAlertBox'));

        if (!val) {
            showAlert($('#loginAlertBox'), 'Silakan masukkan NIK atau No. HP Anda terlebih dahulu.', 'warning');
            return;
        }

        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa...');
        $.post(BASE_URL + '/validasi-guru/cek-identitas', { identitas: val }, function(res) {
            if (!res.success) {
                const t = res.blocked ? 'warning' : 'danger';
                showAlert($('#loginAlertBox'), esc(res.message), t);
                if (res.rate_limited && res.wait_seconds) {
                    startCountdown($('#loginAlertBox'), res.wait_seconds, esc(res.message));
                }
                return;
            }

            $('#confirmMaskedNama').text(res.masked_nama || '-');
            $('#confirmNamaTpq').text(res.nama_tpq || '-');
            $('#confirmAvatar').text(res.initials || 'GR');
            if (res.foto_url) {
                $('#confirmFoto')
                    .off('error')
                    .on('error', function() {
                        $(this).removeClass('d-block').addClass('d-none');
                        $('#confirmFotoHint').addClass('d-none');
                        $('#confirmAvatar').removeClass('d-none').addClass('d-flex');
                    })
                    .attr('src', res.foto_url)
                    .removeClass('d-none').addClass('d-block');
                $('#confirmFotoHint').removeClass('d-none');
                $('#confirmAvatar').removeClass('d-flex').addClass('d-none');
            } else {
                $('#confirmFoto').removeClass('d-block').addClass('d-none').attr('src', '');
                $('#confirmFotoHint').addClass('d-none');
                $('#confirmAvatar').removeClass('d-none').addClass('d-flex');
            }
            if (res.require_tgl_lahir) {
                $('#confirmTglLahirWrap').removeClass('d-none');
            } else {
                $('#confirmTglLahirWrap').addClass('d-none');
            }
            confirmDateCtrl.setValue('');
            hideAlert($('#confirmAlertBox'));

            $('#screenLogin').addClass('d-none');
            $('#screenConfirm').removeClass('d-none');
            startWizardSessionTimer(res.batas_waktu_aktif, res.session_expires_at);
            window.scrollTo(0, 0);
        }, 'json').fail(function(xhr) {
            const json = xhr.responseJSON || {};
            const msg = json.message || 'Terjadi gangguan koneksi. Silakan coba lagi.';
            showAlert($('#loginAlertBox'), esc(msg), 'danger');
            if (json.rate_limited && json.wait_seconds) {
                startCountdown($('#loginAlertBox'), json.wait_seconds, esc(msg));
            }
        }).always(function() {
            $btn.prop('disabled', false).html('LANJUT <i class="fas fa-arrow-right ml-2"></i>');
        });
    });

    $('#btnBukanSaya').on('click', function() {
        $('#screenConfirm').addClass('d-none');
        $('#screenLogin').removeClass('d-none');
    });

    // Layar 2: Konfirmasi Identitas
    $('#btnYaKonfirmasi').on('click', function() {
        hideAlert($('#confirmAlertBox'));
        if (!$('#confirmTglLahirWrap').hasClass('d-none') && !confirmDateCtrl.isValid(true)) {
            showAlert($('#confirmAlertBox'), 'Silakan pilih Tanggal, Bulan, dan Tahun lahir yang valid terlebih dahulu.', 'warning');
            return;
        }
        const tgl = $('#inputConfirmTglLahir').val();
        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memuat data...');

        $.post(BASE_URL + '/validasi-guru/konfirmasi', { tanggal_lahir: tgl }, function(res) {
            if (!res.success) {
                showAlert($('#confirmAlertBox'), esc(res.message), 'danger');
                if (res.expired) {
                    setTimeout(() => { $('#screenConfirm').addClass('d-none'); $('#screenLogin').removeClass('d-none'); }, 1500);
                }
                return;
            }

            try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (e) {}
            guruOrigin = res.guru || {};
            lampiranList = res.lampiranList || [];

            $('#wiz_IdGuru').val(guruOrigin.IdGuru || '');
            $('#wiz_Nama').val(toTitleCaseUi(guruOrigin.Nama || ''));
            $('#wiz_GelarDepan').val(guruOrigin.GelarDepan || '');
            $('#wiz_GelarBelakang').val(guruOrigin.GelarBelakang || '');
            $('#wiz_TempatLahir').val(toTitleCaseUi(guruOrigin.TempatLahir || ''));
            wizDateCtrl.setValue(guruOrigin.TanggalLahir || '');
            $('#wiz_JenisKelamin').val(guruOrigin.JenisKelamin || '');
            $('#wiz_Alamat').val(toTitleCaseUi(guruOrigin.Alamat || ''));
            $('#wiz_Rt').val(guruOrigin.Rt || '');
            $('#wiz_Rw').val(guruOrigin.Rw || '');
            $('#wiz_PendidikanTerakhir').val(guruOrigin.PendidikanTerakhir || '');
            $('#wiz_NoHp').val(guruOrigin.NoHp || '');
            $('#wizPreviewPhoto').attr('src', guruOrigin.foto_url || '/images/no-photo.jpg');
            $('#wizFotoCropped').val('');

            if (typeof window.initWilayahCascading === 'function') {
                wilayahPubCtrl = window.initWilayahCascading({
                    baseUrl: BASE_URL,
                    wilayahPrefix: '/validasi-guru/wilayah',
                    provSel: '#wiz_Provinsi',
                    kabSel:  '#wiz_Kabupaten',
                    kecSel:  '#wiz_Kecamatan',
                    kelSel:  '#wiz_KelurahanDesa',
                    initProv: guruOrigin.Provinsi || 'Kepulauan Riau',
                    initKab:  guruOrigin.Kabupaten || 'Kabupaten Bintan',
                    initKec:  guruOrigin.Kecamatan || '',
                    initKel:  guruOrigin.KelurahanDesa || ''
                });
            }

            renderLampiranTabs();
            $('#screenConfirm').addClass('d-none');
            $('#screenWizard').removeClass('d-none');
            if (DATA_OPSIONAL_ENABLED) {
                $('#wiz_TanggalMulaiTugas').val(guruOrigin.TanggalMulaiTugas || '');
                $('#wiz_Npwp').val(guruOrigin.Npwp || '');
                $('#wiz_NoSk').val(guruOrigin.NoSk || '');
                setSelectCaseInsensitive($('#wiz_Profesi'), guruOrigin.Profesi || '');
                setSelectCaseInsensitive($('#wiz_Jabatan'), guruOrigin.Jabatan || '');
                $('#wiz_AlamatTugas').val(toTitleCaseUi(guruOrigin.AlamatTugas || ''));
            }
            if (lampiranList.length > 0 || UPLOAD_LAMPIRAN_ENABLED) {
                $('#btnOpenLampiranSheet').fadeIn(150);
            }
            startWizardSessionTimer(res.batas_waktu_aktif, res.session_expires_at);
            goStep(1);
        }, 'json').fail(function(xhr) {
            const json = xhr.responseJSON || {};
            showAlert($('#confirmAlertBox'), esc(json.message || 'Gagal memproses konfirmasi.'), 'danger');
        }).always(function() {
            $btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> YA, INI DATA SAYA');
        });
    });

    // Wizard Navigasi
    const stepTitles = DATA_OPSIONAL_ENABLED ? {
        1: 'Langkah 1 dari 5: Identitas',
        2: 'Langkah 2 dari 5: Alamat & Wilayah',
        3: 'Langkah 3 dari 5: Pendidikan & Kontak',
        4: 'Langkah 4 dari 5: Data Opsional',
        5: 'Langkah 5 dari 5: Foto & Ringkasan'
    } : {
        1: 'Langkah 1 dari 4: Identitas',
        2: 'Langkah 2 dari 4: Alamat & Wilayah',
        3: 'Langkah 3 dari 4: Pendidikan & Kontak',
        4: 'Langkah 4 dari 4: Foto & Ringkasan'
    };

    function goStep(step) {
        currentStep = step;
        $('.wizard-pane').addClass('d-none');
        $('.wizard-pane[data-step="' + step + '"]').removeClass('d-none');
        $('#wizardStepTitle').text(stepTitles[step] || '');

        $('.vg-step-pill').each(function() {
            const s = parseInt($(this).attr('data-step'), 10);
            $(this).removeClass('active done');
            if (s < step) $(this).addClass('done');
            else if (s === step) $(this).addClass('active');
        });

        $('#btnWizPrev').toggleClass('d-none', step <= 1);
        $('#btnWizNext').toggleClass('d-none', step >= MAX_STEP);
        $('#btnWizSubmit').toggleClass('d-none', step < MAX_STEP);

        if (step === MAX_STEP) buildSummaryDiff();
        window.scrollTo(0, 0);
    }

    function buildSummaryDiff() {
        const pairs = [
            ['Nama (tanpa gelar)', guruOrigin.Nama, $('#wiz_Nama').val(), false],
            ['Gelar Depan', guruOrigin.GelarDepan, $('#wiz_GelarDepan').val(), false],
            ['Gelar Belakang', guruOrigin.GelarBelakang, $('#wiz_GelarBelakang').val(), false],
            ['Tempat Lahir', guruOrigin.TempatLahir, $('#wiz_TempatLahir').val(), false],
            ['Tanggal Lahir', guruOrigin.TanggalLahir, $('#wiz_TanggalLahir').val(), false],
            ['Jenis Kelamin', guruOrigin.JenisKelamin, $('#wiz_JenisKelamin').val(), false],
            ['Alamat', guruOrigin.Alamat, $('#wiz_Alamat').val(), false],
            ['RT', guruOrigin.Rt, $('#wiz_Rt').val(), false],
            ['RW', guruOrigin.Rw, $('#wiz_Rw').val(), false],
            ['Kecamatan', guruOrigin.Kecamatan, $('#wiz_Kecamatan').val(), true],
            ['Kelurahan/Desa', guruOrigin.KelurahanDesa, $('#wiz_KelurahanDesa').val(), true],
            ['Pendidikan', guruOrigin.PendidikanTerakhir, $('#wiz_PendidikanTerakhir').val(), false],
            ['No. HP', guruOrigin.NoHp, $('#wiz_NoHp').val(), false]
        ];

        let html = '';
        let changedCount = 0;
        pairs.forEach(([label, beforeVal, afterVal, isWilayah]) => {
            const b = String(beforeVal ?? '').trim();
            const a = String(afterVal ?? '').trim();
            const nb = isWilayah ? normWilayahCore(b) : b.replace(/\s+/g, ' ').toLowerCase();
            const na = isWilayah ? normWilayahCore(a) : a.replace(/\s+/g, ' ').toLowerCase();
            if (nb !== na) {
                changedCount++;
                html += '<div class="vg-diff-row"><strong>' + esc(label) + '</strong><br>'
                    + '<span class="text-muted"><del>' + esc(b || '-') + '</del></span> '
                    + '<i class="fas fa-arrow-right mx-1 text-dark"></i> '
                    + '<strong class="text-success">' + esc(a || '-') + '</strong></div>';
            }
        });
        if ($('#wizFotoCropped').val()) {
            changedCount++;
            html += '<div class="vg-diff-row"><strong>Foto Profil</strong>: Diperbarui dengan foto baru (3:4).</div>';
        }
        if (changedCount === 0) {
            html = '<div class="alert alert-info mb-0"><i class="fas fa-check mr-1"></i> Tidak ada perubahan data. Klik Kirim Validasi untuk mengonfirmasi bahwa seluruh data sudah sesuai.</div>';
        }
        $('#wizSummaryDiff').html(html);
    }

    function validateWizGelarDepan() {
        const $in = $('#wiz_GelarDepan');
        const $err = $('#wizGelarDepanError');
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

    function validateWizGelarBelakang() {
        const $in = $('#wiz_GelarBelakang');
        const $err = $('#wizGelarBelakangError');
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

    $('#wiz_GelarDepan').on('input blur', validateWizGelarDepan);
    $('#wiz_GelarBelakang').on('input blur', validateWizGelarBelakang);

    $('#btnWizNext').on('click', function() {
        hideAlert($('#wizardAlertBox'));
        if (currentStep === 1) {
            if (!$('#wiz_Nama').val().trim()) {
                showAlert($('#wizardAlertBox'), 'Nama lengkap wajib diisi.', 'warning');
                return;
            }
            if (!validateWizGelarDepan() || !validateWizGelarBelakang()) {
                showAlert($('#wizardAlertBox'), 'Format Gelar Depan atau Gelar Belakang belum sesuai.', 'warning');
                return;
            }
            if (!wizDateCtrl.isValid(true)) {
                showAlert($('#wizardAlertBox'), 'Tanggal lahir belum lengkap atau tidak valid. Silakan pilih Tanggal, Bulan, dan Tahun yang sesuai.', 'warning');
                return;
            }
        }
        if (currentStep < MAX_STEP) goStep(currentStep + 1);
    });

    $('#btnWizPrev').on('click', function() {
        if (currentStep > 1) goStep(currentStep - 1);
    });

    $('#btnWizardKeluar').on('click', function() {
        askConfirmRefresh();
    });

    $('#chkPernyataanBenar').on('change', function() {
        $('#lblAgreeBox').toggleClass('checked', $(this).is(':checked'));
    });

    $('#btnWizSubmit').on('click', function() {
        hideAlert($('#wizardAlertBox'));
        if (!$('#chkPernyataanBenar').is(':checked')) {
            showAlert($('#wizardAlertBox'), 'Silakan centang pernyataan kebenaran data terlebih dahulu.', 'warning');
            return;
        }
        const $btn = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        const payload = $('#formPublicValidasi').serialize();

        $.post(BASE_URL + '/validasi-guru/simpan', payload, function(res) {
            if (!res.success) {
                if (res.expired) {
                    handleSessionExpiredUi(res.message);
                    return;
                }
                showAlert($('#wizardAlertBox'), esc(res.message || 'Gagal menyimpan data.'), 'danger');
                return;
            }
            hasSubmittedValidasi = true;
            try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (e) {}
            $('#btnOpenLampiranSheet').hide();
            $('#screenWizard').addClass('d-none');
            $('#screenSuccess').removeClass('d-none');
            $('#sucNama').text(res.nama || '-');
            $('#sucTpq').text(res.nama_tpq || '-');
            const waText = encodeURIComponent(res.wa_message || 'Alhamdulillah, sudah berhasil validasi data guru.');
            $('#btnShareWaGrup').attr('href', 'https://wa.me/?text=' + waText);
            window.scrollTo(0, 0);
        }, 'json').fail(function() {
            showAlert($('#wizardAlertBox'), 'Terjadi kesalahan saat mengirim data. Silakan coba lagi.', 'danger');
        }).always(function() {
            $btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim Validasi');
        });
    });

    // Bottom-sheet Lampiran (tap di luar / X / swipe ke bawah untuk tutup)
    function renderLampiranTabs() {
        const $tabs = $('#lampiranTabButtons').empty();
        if (!lampiranList.length) {
            $tabs.html('<span class="text-muted small">Belum ada lampiran terunggah.</span>');
            $('#lampiranSheetBody').html('<div class="text-light py-5">Belum ada lampiran KTP/KK untuk guru ini.</div>');
            return;
        }
        lampiranList.forEach(function(item, idx) {
            const $btn = $('<button type="button" class="btn btn-sm ' + (idx === 0 ? 'btn-primary' : 'btn-outline-primary') + '">' + esc(item.label) + '</button>');
            $btn.on('click', function() {
                $('#lampiranTabButtons button').removeClass('btn-primary').addClass('btn-outline-primary');
                $(this).removeClass('btn-outline-primary').addClass('btn-primary');
                showLampiranItem(item);
            });
            $tabs.append($btn);
        });
        showLampiranItem(lampiranList[0]);
    }

    function showLampiranItem(item) {
        sheetZoom = 1;
        sheetRotate = 0;
        if (item.isPdf) {
            $('#lampiranSheetBody').html('<iframe src="' + esc(item.url) + '" style="width:100%;height:100%;border:0;background:#fff;"></iframe>');
        } else {
            $('#lampiranSheetBody').html('<img id="imgSheetPreview" src="' + esc(item.url) + '" class="img-fluid rounded" style="transition:transform 0.15s;transform-origin:top center;">');
        }
    }

    $('#btnSheetZoomIn').on('click', function() { sheetZoom = Math.min(3, sheetZoom + 0.25); $('#imgSheetPreview').css('transform', 'scale(' + sheetZoom + ') rotate(' + sheetRotate + 'deg)'); });
    $('#btnSheetZoomOut').on('click', function() { sheetZoom = Math.max(0.6, sheetZoom - 0.25); $('#imgSheetPreview').css('transform', 'scale(' + sheetZoom + ') rotate(' + sheetRotate + 'deg)'); });
    $('#btnSheetRotate').on('click', function() { sheetRotate = (sheetRotate + 90) % 360; $('#imgSheetPreview').css('transform', 'scale(' + sheetZoom + ') rotate(' + sheetRotate + 'deg)'); });

    // Upload lampiran publik (jika diaktifkan di setting Admin)
    $('#btnPubUploadLampiran').on('click', function() {
        $('#pubUploadFile').click();
    });
    $('#pubUploadFile').on('change', function() {
        if (!this.files || !this.files[0]) return;
        const fd = new FormData();
        fd.append('jenis_lampiran', $('#pubUploadJenis').val());
        fd.append('file_lampiran', this.files[0]);
        const $btn = $('#btnPubUploadLampiran').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah...');

        $.ajax({
            url: BASE_URL + '/validasi-guru/upload-lampiran',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(res) {
            if (!res.success) {
                Swal.fire('Gagal Upload', res.message || 'Gagal mengunggah lampiran.', 'error');
                return;
            }
            lampiranList = res.lampiranList || [];
            renderLampiranTabs();
            Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1400, showConfirmButton: false });
        }).fail(function() {
            Swal.fire('Error', 'Terjadi kesalahan saat mengunggah lampiran.', 'error');
        }).always(function() {
            $('#pubUploadFile').val('');
            $btn.prop('disabled', false).html('<i class="fas fa-cloud-upload-alt mr-1"></i> Upload / Ganti Lampiran');
        });
    });

    $('#btnOpenLampiranSheet').on('click', function() { $('#lampiranSheetBackdrop').addClass('show'); });
    $('#btnCloseLampiranSheet').on('click', function() { $('#lampiranSheetBackdrop').removeClass('show'); });
    $('#lampiranSheetBackdrop').on('click', function(e) {
        if (e.target === this) $(this).removeClass('show');
    });

    // Swipe down pada handle untuk tutup bottom-sheet
    let touchStartY = 0;
    $('#lampiranSheetHandle').on('touchstart', function(e) { touchStartY = e.originalEvent.touches[0].clientY; });
    $('#lampiranSheetHandle').on('touchmove', function(e) {
        if (e.originalEvent.touches[0].clientY - touchStartY > 60) {
            $('#lampiranSheetBackdrop').removeClass('show');
        }
    });

    // Bottom-sheet Detail Progres per TPQ
    function renderProgresTpqList() {
        const q = ($('#searchProgresTpq').val() || '').toLowerCase().trim();
        const order = $('#btnSortProgresTpq').attr('data-order') || 'asc';
        let list = progresTpqCache.filter(t => !q || String(t.NamaTpq).toLowerCase().includes(q));
        list.sort((a, b) => order === 'asc' ? (a.persentase - b.persentase) : (b.persentase - a.persentase));

        if (!list.length) {
            $('#progresSheetBody').html('<div class="text-center text-muted py-4">Tidak ada TPQ yang cocok.</div>');
            return;
        }
        let html = '';
        list.forEach(t => {
            const barClass = t.persentase >= 80 ? 'bg-success' : (t.persentase >= 40 ? 'bg-warning' : 'bg-danger');
            html += '<div class="bg-white border rounded p-2 mb-2">'
                + '<div class="d-flex justify-content-between align-items-center mb-1">'
                + '<strong style="font-size:0.95rem;">' + esc(t.NamaTpq) + '</strong>'
                + '<span class="badge badge-light border font-weight-bold">' + esc(t.persentase) + '%</span>'
                + '</div>'
                + '<div class="progress mb-1" style="height:10px;border-radius:99px;">'
                + '<div class="progress-bar ' + barClass + '" style="width:' + esc(t.persentase) + '%"></div>'
                + '</div>'
                + '<small class="text-muted">' + t.sudah + ' dari ' + t.total + ' guru sudah validasi</small>'
                + '</div>';
        });
        $('#progresSheetBody').html(html);
    }

    $('#btnOpenProgresDetail').on('click', function() {
        $('#progresSheetBackdrop').addClass('show');
        if (!progresTpqCache.length) {
            $.getJSON(BASE_URL + '/validasi-guru/progres-detail', function(res) {
                if (res.success && res.progress) {
                    progresTpqCache = res.progress.perTpq || [];
                    renderProgresTpqList();
                }
            });
        } else {
            renderProgresTpqList();
        }
    });
    $('#btnCloseProgresSheet').on('click', function() { $('#progresSheetBackdrop').removeClass('show'); });
    $('#progresSheetBackdrop').on('click', function(e) { if (e.target === this) $(this).removeClass('show'); });
    $('#searchProgresTpq').on('input', renderProgresTpqList);
    $('#btnSortProgresTpq').on('click', function() {
        const next = $(this).attr('data-order') === 'asc' ? 'desc' : 'asc';
        $(this).attr('data-order', next).html(next === 'asc' ? '<i class="fas fa-sort-amount-up"></i> Terendah' : '<i class="fas fa-sort-amount-down"></i> Tertinggi');
        renderProgresTpqList();
    });

    // Tap foto untuk tampil besar ukuran 3:4
    $(document).on('click', '#confirmFoto, #wizPreviewPhoto', function() {
        const src = $(this).attr('src') || '';
        if (!src || src.indexOf('no-photo.jpg') !== -1) return;
        $('#imgZoomFoto34').attr('src', src);
        $('#modalZoomFoto34').modal('show');
    });

    // Jika halaman di-reload via tombol reload browser saat sesi wizard masih aktif
    if (HAS_ACTIVE_SESSION) {
        let savedDraft = null;
        try {
            savedDraft = JSON.parse(localStorage.getItem(DRAFT_STORAGE_KEY) || 'null');
        } catch (e) {}

        const changed = (savedDraft && Array.isArray(savedDraft.changed)) ? savedDraft.changed : [];
        const htmlInfo = changed.length > 0
            ? '<div class="text-left"><p class="mb-2">Halaman dimuat ulang. Anda masih memiliki <strong>' + changed.length + ' perubahan data yang belum disimpan</strong>:</p>'
                + '<div class="alert alert-warning py-2 px-3 mb-2" style="font-size:0.92rem;">'
                + changed.map(c => '&bull; ' + esc(c)).join('<br>')
                + '</div><p class="mb-0 small text-muted">Ingin melanjutkan pengisian data tersebut atau mulai ulang dari awal?</p></div>'
            : '<p class="mb-0">Anda memiliki sesi validasi yang belum selesai. Ingin melanjutkan pengisian atau mulai ulang?</p>';

        Swal.fire({
            icon: changed.length > 0 ? 'warning' : 'info',
            title: changed.length > 0 ? 'Data Belum Disimpan' : 'Lanjutkan Validasi?',
            html: htmlInfo,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-play mr-1"></i> Lanjutkan Pengisian',
            cancelButtonText: 'Mulai Ulang',
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6c757d',
            allowOutsideClick: false
        }).then(function(r) {
            if (!r.isConfirmed) {
                try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (e) {}
                window.location.href = BASE_URL + '/validasi-guru?reset=1';
                return;
            }
            $.post(BASE_URL + '/validasi-guru/konfirmasi', {}, function(res) {
                if (!res.success) return;
                try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (e) {}
            guruOrigin = res.guru || {};
                lampiranList = res.lampiranList || [];
                const f = (savedDraft && savedDraft.fields && savedDraft.idGuru === guruOrigin.IdGuru) ? savedDraft.fields : null;

                $('#wiz_IdGuru').val(guruOrigin.IdGuru || '');
                $('#wiz_Nama').val(toTitleCaseUi((f && f.Nama) ? f.Nama : (guruOrigin.Nama || '')));
                $('#wiz_GelarDepan').val((f && f.GelarDepan !== undefined) ? f.GelarDepan : (guruOrigin.GelarDepan || ''));
                $('#wiz_GelarBelakang').val((f && f.GelarBelakang !== undefined) ? f.GelarBelakang : (guruOrigin.GelarBelakang || ''));
                $('#wiz_TempatLahir').val(toTitleCaseUi((f && f.TempatLahir) ? f.TempatLahir : (guruOrigin.TempatLahir || '')));
                wizDateCtrl.setValue((f && f.TanggalLahir) ? f.TanggalLahir : (guruOrigin.TanggalLahir || ''));
                $('#wiz_JenisKelamin').val((f && f.JenisKelamin) ? f.JenisKelamin : (guruOrigin.JenisKelamin || ''));
                $('#wiz_Alamat').val(toTitleCaseUi((f && f.Alamat) ? f.Alamat : (guruOrigin.Alamat || '')));
                $('#wiz_Rt').val((f && f.Rt !== undefined) ? f.Rt : (guruOrigin.Rt || ''));
                $('#wiz_Rw').val((f && f.Rw !== undefined) ? f.Rw : (guruOrigin.Rw || ''));
                $('#wiz_PendidikanTerakhir').val((f && f.PendidikanTerakhir) ? f.PendidikanTerakhir : (guruOrigin.PendidikanTerakhir || ''));
                $('#wiz_NoHp').val((f && f.NoHp) ? f.NoHp : (guruOrigin.NoHp || ''));
                $('#wizPreviewPhoto').attr('src', guruOrigin.foto_url || '/images/no-photo.jpg');

                if (typeof window.initWilayahCascading === 'function') {
                    wilayahPubCtrl = window.initWilayahCascading({
                        baseUrl: BASE_URL,
                        wilayahPrefix: '/validasi-guru/wilayah',
                        provSel: '#wiz_Provinsi',
                        kabSel:  '#wiz_Kabupaten',
                        kecSel:  '#wiz_Kecamatan',
                        kelSel:  '#wiz_KelurahanDesa',
                        initProv: (f && f.Provinsi) ? f.Provinsi : (guruOrigin.Provinsi || 'Kepulauan Riau'),
                        initKab:  (f && f.Kabupaten) ? f.Kabupaten : (guruOrigin.Kabupaten || 'Kabupaten Bintan'),
                        initKec:  (f && f.Kecamatan) ? f.Kecamatan : (guruOrigin.Kecamatan || ''),
                        initKel:  (f && f.KelurahanDesa) ? f.KelurahanDesa : (guruOrigin.KelurahanDesa || '')
                    });
                }

                renderLampiranTabs();
                $('#screenLogin').addClass('d-none');
                $('#screenWizard').removeClass('d-none');
                if (lampiranList.length > 0 || UPLOAD_LAMPIRAN_ENABLED) $('#btnOpenLampiranSheet').fadeIn(150);
                startWizardSessionTimer(res.batas_waktu_aktif, res.session_expires_at);
                goStep((savedDraft && savedDraft.step) ? savedDraft.step : 1);
            }, 'json');
        });
    }
})(jQuery);
</script>
</body>
</html>
