<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<?php
$isPortrait = ($template['Orientasi'] ?? 'landscape') === 'portrait';
$canvasW    = $isPortrait ? 794 : 1123;
$canvasH    = $isPortrait ? 1123 : 794;
$sampleData = [
    'LOGO_LEMBAGA'      => '[LOGO]',
    'NAMA_LEMBAGA'      => 'TPQ SMART AL-FALAH',
    'JUDUL_SERTIFIKAT'  => 'SERTIFIKAT PENGHARGAAN',
    'NOMOR_SERTIFIKAT'  => 'No: TPQ/SNRT/2026/001',
    'NAMA_SANTRI'       => 'Ahmad Fauzi Ramadhan',
    'KELAS'             => 'Kelas 3A',
    'JENIS_PENGHARGAAN' => 'Juara Umum Kelas',
    'PERINGKAT'         => 'Peringkat 1',
    'PERIODE'           => 'Semester Ganjil · TA 2025/2026',
    'NILAI_RATA_RATA'   => 'Nilai Rata-rata: 94.50',
    'PERSEN_KEHADIRAN'  => 'Kehadiran: 100%',
    'TANGGAL_CETAK'     => 'Diberikan pada: ' . date('d F Y'),
    'TTD_1_JABATAN'     => 'Wali Kelas',
    'TTD_1_QR'          => '[QR #1]',
    'TTD_1_NAMA'        => 'Ustadz Ridwan',
    'TTD_2_JABATAN'     => 'Kepala TPQ',
    'TTD_2_QR'          => '[QR #2]',
    'TTD_2_NAMA'        => 'H. Abdullah, S.Pd.I',
    'TTD_3_JABATAN'     => 'Ketua Yayasan',
    'TTD_3_QR'          => '[QR #3]',
    'TTD_3_NAMA'        => 'KH. Ahmad Yani',
];
?>

<div class="container-fluid">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <form id="editorTemplateForm" action="<?= base_url('backend/penghargaan/template/save-fields/' . $template['Id']) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center">
                    <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-sliders-h text-primary mr-2"></i>Editor Desain: <?= esc($template['NamaTemplate']) ?></h3>
                    <span id="unsavedBadge" class="badge badge-warning ml-2 d-none">Belum disimpan</span>
                </div>
                <div class="ml-auto">
                    <a href="<?= base_url('backend/penghargaan/template/preview/' . $template['Id']) ?>" class="btn btn-info btn-sm mr-1" target="_blank">
                        <i class="fas fa-eye mr-1"></i> Preview Penuh
                    </a>
                    <a href="<?= base_url('backend/penghargaan/template') ?>" id="btnBackTemplate" class="btn btn-secondary btn-sm mr-1">Kembali</a>
                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save mr-1"></i> Simpan Template</button>
                </div>
            </div>
            <div class="card-body py-2">
                <div class="row text-sm">
                    <div class="col-md-3 form-group mb-1">
                        <label class="mb-0">Nama Template</label>
                        <input type="text" name="NamaTemplate" class="form-control form-control-sm" value="<?= esc($template['NamaTemplate']) ?>">
                    </div>
                    <div class="col-md-3 form-group mb-1">
                        <label class="mb-0">Untuk Jenis Penghargaan</label>
                        <select name="IdJenisPenghargaan" class="form-control form-control-sm">
                            <option value="">Semua Jenis (Umum)</option>
                            <?php foreach ($listJenis as $j): ?>
                                <option value="<?= $j['Id'] ?>" <?= (string) ($template['IdJenisPenghargaan'] ?? '') === (string) $j['Id'] ? 'selected' : '' ?>>
                                    [<?= esc($j['Kode']) ?>] <?= esc($j['NamaPenghargaan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-1">
                        <label class="mb-0">Kertas / Orientasi</label>
                        <div class="input-group input-group-sm">
                            <select name="UkuranKertas" class="form-control">
                                <option value="A4" <?= $template['UkuranKertas'] === 'A4' ? 'selected' : '' ?>>A4</option>
                                <option value="A5" <?= $template['UkuranKertas'] === 'A5' ? 'selected' : '' ?>>A5</option>
                            </select>
                            <select name="Orientasi" class="form-control">
                                <option value="landscape" <?= $template['Orientasi'] === 'landscape' ? 'selected' : '' ?>>Landscape</option>
                                <option value="portrait" <?= $template['Orientasi'] === 'portrait' ? 'selected' : '' ?>>Portrait</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-1 form-group mb-1">
                        <label class="mb-0">Status</label>
                        <select name="Status" class="form-control form-control-sm">
                            <option value="draft" <?= $template['Status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="aktif" <?= $template['Status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-1">
                        <label class="mb-0">Ganti Background (Opsional)</label>
                        <input type="file" name="BackgroundFile" id="inputBackgroundFile" class="form-control-file form-control-sm" accept="image/png,image/jpeg,image/svg+xml,image/webp">
                        <?php if (!empty($isAdmin)): ?>
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="checkbox" class="custom-control-input" id="editAllowDuplicate" name="AllowDuplicate" value="1" <?= !empty($template['AllowDuplicate']) ? 'checked' : '' ?>>
                                <label class="custom-control-label text-xs" for="editAllowDuplicate">Izinkan Operator TPQ duplikasi template ini</label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Kanvas Drag & Drop -->
            <div class="col-lg-8 mb-3">
                <div class="card shadow-sm">
                    <div class="card-header bg-light py-2 text-sm d-flex align-items-center justify-content-between flex-wrap">
                        <div>
                            <strong><i class="fas fa-mouse-pointer mr-1"></i> Kanvas Visual</strong>
                            <span class="text-muted ml-2">Klik / <code>Ctrl+Klik</code> atau drag area kosong untuk pilih banyak (multiple blok), lalu geser bersamaan.</span>
                        </div>
                        <span id="selectedCountBadge" class="badge badge-danger d-none mt-1 mt-sm-0">0 field dipilih</span>
                    </div>
                    <!-- Toolbar Perataan (Alignment) -->
                    <div class="bg-white border-bottom px-2 py-1 d-flex align-items-center justify-content-between flex-wrap" id="alignToolbar">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                            <span class="text-xs font-weight-bold text-muted mr-1">Perataan:</span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Perataan Horizontal">
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="left" title="Rata Kiri (Horizontal)" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="1" y="1" width="1.5" height="14"/><rect x="4" y="3" width="10" height="4" rx="0.5"/><rect x="4" y="9" width="6" height="4" rx="0.5"/></svg>
                                </button>
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="center-h" title="Rata Tengah Horizontal" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="7.25" y="1" width="1.5" height="14"/><rect x="2" y="3" width="12" height="4" rx="0.5"/><rect x="4" y="9" width="8" height="4" rx="0.5"/></svg>
                                </button>
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="right" title="Rata Kanan (Horizontal)" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="13.5" y="1" width="1.5" height="14"/><rect x="2" y="3" width="10" height="4" rx="0.5"/><rect x="6" y="9" width="6" height="4" rx="0.5"/></svg>
                                </button>
                            </div>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Perataan Vertikal">
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="top" title="Rata Atas (Vertikal)" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="1" y="1" width="14" height="1.5"/><rect x="3" y="4" width="4" height="10" rx="0.5"/><rect x="9" y="4" width="4" height="6" rx="0.5"/></svg>
                                </button>
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="center-v" title="Rata Tengah Vertikal" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="1" y="7.25" width="14" height="1.5"/><rect x="3" y="2" width="4" height="12" rx="0.5"/><rect x="9" y="4" width="4" height="8" rx="0.5"/></svg>
                                </button>
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="bottom" title="Rata Bawah (Vertikal)" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="1" y="13.5" width="14" height="1.5"/><rect x="3" y="2" width="4" height="10" rx="0.5"/><rect x="9" y="6" width="4" height="6" rx="0.5"/></svg>
                                </button>
                            </div>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Distribusi Jarak">
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="dist-h" title="Samakan Jarak Horizontal (min. 3 field)" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="1" y="2" width="1.5" height="12"/><rect x="13.5" y="2" width="1.5" height="12"/><rect x="4" y="4" width="3" height="8" rx="0.5"/><rect x="9" y="4" width="3" height="8" rx="0.5"/></svg>
                                </button>
                                <button type="button" class="btn btn-outline-secondary align-btn" data-align="dist-v" title="Samakan Jarak Vertikal (min. 3 field)" disabled>
                                    <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><rect x="2" y="1" width="12" height="1.5"/><rect x="2" y="13.5" width="12" height="1.5"/><rect x="4" y="4" width="8" height="3" rx="0.5"/><rect x="4" y="9" width="8" height="3" rx="0.5"/></svg>
                                </button>
                            </div>
                        </div>
                        <span class="text-xs text-muted mt-1 mt-sm-0">1 field: rata kanvas &middot; 2+ field: rata grup</span>
                    </div>
                    <div class="card-body bg-dark p-2 text-center" style="overflow: auto;">
                        <div id="certCanvasWrap" style="display: inline-block; transform-origin: top left;">
                            <div id="certCanvas" style="position: relative; width: <?= $canvasW ?>px; height: <?= $canvasH ?>px; background: #fff url('<?= base_url($template['BackgroundFile']) ?>?v=<?= time() ?>') center/cover no-repeat; box-shadow: 0 4px 16px rgba(0,0,0,0.4); user-select: none;">
                                <?php foreach ($fields as $f): ?>
                                    <div class="draggable-field <?= empty($f['IsAktif']) ? 'd-none' : '' ?>"
                                        id="canvasField_<?= $f['Id'] ?>"
                                        data-id="<?= $f['Id'] ?>"
                                        style="
                                            position: absolute;
                                            left: <?= (int) $f['PosisiX'] ?>px;
                                            top: <?= (int) $f['PosisiY'] ?>px;
                                            width: <?= (int) $f['Lebar'] ?>px;
                                            height: <?= (int) $f['Tinggi'] ?>px;
                                            font-size: <?= (int) $f['FontSize'] ?>px;
                                            font-family: <?= esc($f['FontFamily']) ?>, sans-serif;
                                            font-weight: <?= !empty($f['FontBold']) ? 'bold' : 'normal' ?>;
                                            color: <?= esc($f['FontColor']) ?>;
                                            text-align: <?= esc($f['TextAlign']) ?>;
                                            border: 1px dashed rgba(59,130,246,0.65);
                                            background: rgba(255,255,255,0.22);
                                            cursor: move;
                                            display: flex;
                                            align-items: center;
                                            justify-content: <?= $f['TextAlign'] === 'left' ? 'flex-start' : ($f['TextAlign'] === 'right' ? 'flex-end' : 'center') ?>;
                                            padding: 2px 4px;
                                        ">
                                        <?= esc($sampleData[$f['NamaField']] ?? $f['NamaField']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Pengaturan Field -->
            <div class="col-lg-4 mb-3">
                <div class="card shadow-sm" style="max-height: 760px; overflow-y: auto;">
                    <div class="card-header bg-light py-2 text-sm sticky-top">
                        <strong><i class="fas fa-list-ul mr-1"></i> Daftar Field Overlay</strong>
                    </div>
                    <div class="card-body p-2">
                        <?php foreach ($fields as $f): ?>
                            <div class="border rounded p-2 mb-2 field-panel" id="panelField_<?= $f['Id'] ?>" data-id="<?= $f['Id'] ?>">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input field-active-cb" id="aktif_<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][IsAktif]" value="1" data-id="<?= $f['Id'] ?>" <?= !empty($f['IsAktif']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold text-xs" for="aktif_<?= $f['Id'] ?>"><?= esc($f['NamaField']) ?></label>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" data-toggle="collapse" data-target="#detail_<?= $f['Id'] ?>">
                                        <i class="fas fa-sliders-h"></i>
                                    </button>
                                </div>
                                <div class="collapse <?= !empty($f['IsAktif']) ? '' : '' ?>" id="detail_<?= $f['Id'] ?>">
                                    <div class="row text-xs mt-1">
                                        <div class="col-3">
                                            <label class="mb-0">X</label>
                                            <input type="number" class="form-control form-control-sm prop-input" data-prop="left" data-id="<?= $f['Id'] ?>" id="inputX_<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][PosisiX]" value="<?= (int) $f['PosisiX'] ?>">
                                        </div>
                                        <div class="col-3">
                                            <label class="mb-0">Y</label>
                                            <input type="number" class="form-control form-control-sm prop-input" data-prop="top" data-id="<?= $f['Id'] ?>" id="inputY_<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][PosisiY]" value="<?= (int) $f['PosisiY'] ?>">
                                        </div>
                                        <div class="col-3">
                                            <label class="mb-0">Lebar</label>
                                            <input type="number" class="form-control form-control-sm prop-input" data-prop="width" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][Lebar]" value="<?= (int) $f['Lebar'] ?>">
                                        </div>
                                        <div class="col-3">
                                            <label class="mb-0">Tinggi</label>
                                            <input type="number" class="form-control form-control-sm prop-input" data-prop="height" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][Tinggi]" value="<?= (int) $f['Tinggi'] ?>">
                                        </div>
                                        <div class="col-4 mt-1">
                                            <label class="mb-0">Size</label>
                                            <input type="number" class="form-control form-control-sm prop-input" data-prop="fontSize" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][FontSize]" value="<?= (int) $f['FontSize'] ?>">
                                        </div>
                                        <div class="col-4 mt-1">
                                            <label class="mb-0">Warna</label>
                                            <input type="color" class="form-control form-control-sm prop-input" data-prop="color" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][FontColor]" value="<?= esc($f['FontColor']) ?>">
                                        </div>
                                        <div class="col-4 mt-1">
                                            <label class="mb-0">Align</label>
                                            <select class="form-control form-control-sm prop-input" data-prop="textAlign" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][TextAlign]">
                                                <option value="left" <?= $f['TextAlign'] === 'left' ? 'selected' : '' ?>>Kiri</option>
                                                <option value="center" <?= $f['TextAlign'] === 'center' ? 'selected' : '' ?>>Tengah</option>
                                                <option value="right" <?= $f['TextAlign'] === 'right' ? 'selected' : '' ?>>Kanan</option>
                                            </select>
                                        </div>
                                        <div class="col-7 mt-1">
                                            <label class="mb-0">Font</label>
                                            <select class="form-control form-control-sm prop-input" data-prop="fontFamily" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][FontFamily]">
                                                <?php foreach (['Arial', 'Georgia', 'Times New Roman', 'Verdana', 'Trebuchet MS', 'Courier New'] as $fn): ?>
                                                    <option value="<?= $fn ?>" <?= $f['FontFamily'] === $fn ? 'selected' : '' ?>><?= $fn ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-5 mt-1 d-flex align-items-end">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input prop-bold" id="bold_<?= $f['Id'] ?>" data-id="<?= $f['Id'] ?>" name="fields[<?= $f['Id'] ?>][FontBold]" value="1" <?= !empty($f['FontBold']) ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="bold_<?= $f['Id'] ?>">Bold</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
    .draggable-field {
        transition: border-color 0.12s ease, box-shadow 0.12s ease;
    }
    .draggable-field.is-selected {
        border: 2px solid #ef4444 !important;
        background: rgba(239, 68, 68, 0.12) !important;
        box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.25);
        z-index: 20;
    }
    .field-panel.is-selected {
        border-color: #ef4444 !important;
        background-color: #fff5f5;
        box-shadow: 0 0 0 1px rgba(239, 68, 68, 0.25);
    }
    #selectionMarquee {
        position: absolute;
        border: 1.5px dashed #f97316;
        background: rgba(249, 115, 22, 0.14);
        pointer-events: none;
        z-index: 9999;
        display: none;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('certCanvas');
    const wrap = document.getElementById('certCanvasWrap');
    const selectedBadge = document.getElementById('selectedCountBadge');
    const form = document.getElementById('editorTemplateForm');
    const unsavedBadge = document.getElementById('unsavedBadge');
    const btnBack = document.getElementById('btnBackTemplate');
    const inputBgFile = document.getElementById('inputBackgroundFile');
    const baseW = <?= $canvasW ?>;
    const baseH = <?= $canvasH ?>;

    // Deteksi perubahan yang belum disimpan (unsaved changes)
    let isDirty = false;
    let isSubmitting = false;
    let currentBgObjectUrl = null;

    function markDirty() {
        if (isDirty) return;
        isDirty = true;
        if (unsavedBadge) unsavedBadge.classList.remove('d-none');
    }

    if (form) {
        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);
        form.addEventListener('submit', function () {
            isSubmitting = true;
            isDirty = false;
        });
    }

    if (inputBgFile) {
        inputBgFile.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            if (currentBgObjectUrl) {
                URL.revokeObjectURL(currentBgObjectUrl);
            }
            currentBgObjectUrl = URL.createObjectURL(file);
            canvas.style.backgroundImage = "url('" + currentBgObjectUrl + "')";
            canvas.style.backgroundPosition = 'center';
            canvas.style.backgroundSize = 'cover';
            canvas.style.backgroundRepeat = 'no-repeat';
            markDirty();
        });
    }

    window.addEventListener('beforeunload', function (e) {
        if (isDirty && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    if (btnBack) {
        btnBack.addEventListener('click', function (e) {
            if (!isDirty) return;
            e.preventDefault();
            const backUrl = this.href;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perubahan Belum Disimpan',
                    text: 'Ada perubahan pada template yang belum disimpan. Apakah Anda ingin menyimpannya sebelum kembali?',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-save mr-1"></i> Simpan & Kembali',
                    denyButtonText: 'Keluar Tanpa Simpan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#28a745',
                    denyButtonColor: '#dc3545',
                }).then(function (result) {
                    if (result.isConfirmed && form) {
                        Swal.fire({
                            title: 'Menyimpan...',
                            allowOutsideClick: false,
                            didOpen: function () { Swal.showLoading(); }
                        });
                        isSubmitting = true;
                        fetch(form.action, {
                            method: 'POST',
                            body: new FormData(form),
                            credentials: 'same-origin'
                        }).then(function (res) {
                            if (res.ok) {
                                isDirty = false;
                                window.location.href = backUrl;
                            } else {
                                isSubmitting = false;
                                Swal.fire('Gagal', 'Gagal menyimpan perubahan. Silakan coba klik Simpan Template.', 'error');
                            }
                        }).catch(function () {
                            isSubmitting = false;
                            Swal.fire('Error', 'Terjadi kesalahan koneksi saat menyimpan.', 'error');
                        });
                    } else if (result.isDenied) {
                        isDirty = false;
                        isSubmitting = true;
                        window.location.href = backUrl;
                    }
                });
            } else {
                if (confirm('Ada perubahan yang belum disimpan. Tetap kembali tanpa menyimpan?')) {
                    isDirty = false;
                    isSubmitting = true;
                    window.location.href = backUrl;
                }
            }
        });
    }

    // Elemen kotak seleksi (marquee / rubber-band)
    const marquee = document.createElement('div');
    marquee.id = 'selectionMarquee';
    canvas.appendChild(marquee);

    function getScale() {
        return parseFloat((wrap.style.transform.match(/scale\(([^)]+)\)/) || [1, 1])[1]) || 1;
    }

    function fitCanvas() {
        const parentW = wrap.parentElement.clientWidth - 20;
        const scale = Math.min(1, parentW / baseW);
        wrap.style.transform = 'scale(' + scale + ')';
        wrap.style.width = (baseW * scale) + 'px';
        wrap.style.height = (<?= $canvasH ?> * scale) + 'px';
    }
    fitCanvas();
    window.addEventListener('resize', fitCanvas);

    // State multi-seleksi
    const selectedIds = new Set();

    function syncSelectionUI() {
        document.querySelectorAll('.draggable-field').forEach(function (el) {
            el.classList.toggle('is-selected', selectedIds.has(el.dataset.id));
        });
        document.querySelectorAll('.field-panel').forEach(function (panel) {
            panel.classList.toggle('is-selected', selectedIds.has(panel.dataset.id));
        });
        if (selectedBadge) {
            if (selectedIds.size > 0) {
                selectedBadge.textContent = selectedIds.size + ' field dipilih';
                selectedBadge.classList.remove('d-none');
            } else {
                selectedBadge.classList.add('d-none');
            }
        }
        document.querySelectorAll('.align-btn').forEach(function (btn) {
            const type = btn.dataset.align;
            const isDist = (type === 'dist-h' || type === 'dist-v');
            btn.disabled = isDist ? (selectedIds.size < 3) : (selectedIds.size < 1);
        });
    }

    function applyFieldPosition(id, el, x, y) {
        const newL = Math.max(0, Math.round(x));
        const newT = Math.max(0, Math.round(y));
        el.style.left = newL + 'px';
        el.style.top = newT + 'px';
        const inpX = document.getElementById('inputX_' + id);
        const inpY = document.getElementById('inputY_' + id);
        if (inpX) inpX.value = newL;
        if (inpY) inpY.value = newT;
        markDirty();
    }

    document.querySelectorAll('.align-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const items = [];
            selectedIds.forEach(function (selId) {
                const el = document.getElementById('canvasField_' + selId);
                if (el && !el.classList.contains('d-none')) {
                    items.push({
                        id: selId,
                        el: el,
                        l: parseInt(el.style.left, 10) || 0,
                        t: parseInt(el.style.top, 10) || 0,
                        w: el.offsetWidth,
                        h: el.offsetHeight,
                    });
                }
            });
            if (items.length === 0) return;

            const type = btn.dataset.align;

            if (items.length === 1) {
                const item = items[0];
                let x = item.l, y = item.t;
                if (type === 'left') x = 0;
                else if (type === 'center-h') x = (baseW - item.w) / 2;
                else if (type === 'right') x = baseW - item.w;
                else if (type === 'top') y = 0;
                else if (type === 'center-v') y = (baseH - item.h) / 2;
                else if (type === 'bottom') y = baseH - item.h;
                applyFieldPosition(item.id, item.el, x, y);
                return;
            }

            if (type === 'dist-h' && items.length >= 3) {
                items.sort(function (a, b) { return a.l - b.l; });
                const firstL = items[0].l;
                const lastR = items[items.length - 1].l + items[items.length - 1].w;
                const totalW = items.reduce(function (sum, it) { return sum + it.w; }, 0);
                const gap = (lastR - firstL - totalW) / (items.length - 1);
                let curX = firstL;
                items.forEach(function (item) {
                    applyFieldPosition(item.id, item.el, curX, item.t);
                    curX += item.w + gap;
                });
                return;
            }

            if (type === 'dist-v' && items.length >= 3) {
                items.sort(function (a, b) { return a.t - b.t; });
                const firstT = items[0].t;
                const lastB = items[items.length - 1].t + items[items.length - 1].h;
                const totalH = items.reduce(function (sum, it) { return sum + it.h; }, 0);
                const gap = (lastB - firstT - totalH) / (items.length - 1);
                let curY = firstT;
                items.forEach(function (item) {
                    applyFieldPosition(item.id, item.el, item.l, curY);
                    curY += item.h + gap;
                });
                return;
            }

            const minL = Math.min.apply(null, items.map(function (i) { return i.l; }));
            const maxR = Math.max.apply(null, items.map(function (i) { return i.l + i.w; }));
            const minT = Math.min.apply(null, items.map(function (i) { return i.t; }));
            const maxB = Math.max.apply(null, items.map(function (i) { return i.t + i.h; }));
            const midX = (minL + maxR) / 2;
            const midY = (minT + maxB) / 2;

            items.forEach(function (item) {
                let x = item.l, y = item.t;
                if (type === 'left') x = minL;
                else if (type === 'center-h') x = midX - (item.w / 2);
                else if (type === 'right') x = maxR - item.w;
                else if (type === 'top') y = minT;
                else if (type === 'center-v') y = midY - (item.h / 2);
                else if (type === 'bottom') y = maxB - item.h;
                applyFieldPosition(item.id, item.el, x, y);
            });
        });
    });

    function setSelection(ids) {
        selectedIds.clear();
        ids.forEach(function (id) {
            selectedIds.add(String(id));
        });
        syncSelectionUI();
    }

    // Drag & Drop multi-field + Marquee selection
    let isDraggingFields = false;
    let isMarquee = false;
    let dragStartX = 0, dragStartY = 0;
    let dragItems = [];
    let hasMoved = false;
    let pendingSingleClickId = null;

    let marqueeStartX = 0, marqueeStartY = 0;
    let marqueeBaseSelection = new Set();

    document.querySelectorAll('.draggable-field').forEach(function (el) {
        el.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            e.stopPropagation();
            e.preventDefault();

            const id = String(el.dataset.id);
            const isModifier = e.ctrlKey || e.metaKey || e.shiftKey;
            pendingSingleClickId = null;

            if (isModifier) {
                if (selectedIds.has(id)) {
                    selectedIds.delete(id);
                    syncSelectionUI();
                    return;
                }
                selectedIds.add(id);
                syncSelectionUI();
            } else {
                if (!selectedIds.has(id)) {
                    setSelection([id]);
                } else if (selectedIds.size > 1) {
                    // Jika klik tanpa modifier pada item yang sudah termasuk multi-select,
                    // pertahankan grup untuk drag, atau perkecil ke item ini bila hanya klik tanpa geser.
                    pendingSingleClickId = id;
                }
            }

            const scale = getScale();
            dragStartX = e.clientX / scale;
            dragStartY = e.clientY / scale;
            hasMoved = false;
            isDraggingFields = true;

            dragItems = [];
            selectedIds.forEach(function (selId) {
                const target = document.getElementById('canvasField_' + selId);
                if (target && !target.classList.contains('d-none')) {
                    dragItems.push({
                        id: selId,
                        el: target,
                        origL: parseInt(target.style.left, 10) || 0,
                        origT: parseInt(target.style.top, 10) || 0,
                    });
                }
            });
        });
    });

    canvas.addEventListener('mousedown', function (e) {
        if (e.button !== 0 || e.target !== canvas) return;
        e.preventDefault();

        const rect = canvas.getBoundingClientRect();
        const scale = getScale();
        marqueeStartX = (e.clientX - rect.left) / scale;
        marqueeStartY = (e.clientY - rect.top) / scale;

        if (e.ctrlKey || e.metaKey || e.shiftKey) {
            marqueeBaseSelection = new Set(selectedIds);
        } else {
            marqueeBaseSelection = new Set();
            setSelection([]);
        }

        isMarquee = true;
        marquee.style.left = marqueeStartX + 'px';
        marquee.style.top = marqueeStartY + 'px';
        marquee.style.width = '0px';
        marquee.style.height = '0px';
        marquee.style.display = 'block';
    });

    document.addEventListener('mousemove', function (e) {
        if (isDraggingFields && dragItems.length > 0) {
            const scale = getScale();
            const dx = (e.clientX / scale) - dragStartX;
            const dy = (e.clientY / scale) - dragStartY;

            if (Math.abs(dx) > 2 || Math.abs(dy) > 2) {
                hasMoved = true;
            }

            // Jaga jarak relatif antar field saat menyentuh tepi kiri/atas kanvas
            let minOrigL = Infinity, minOrigT = Infinity;
            dragItems.forEach(function (item) {
                if (item.origL < minOrigL) minOrigL = item.origL;
                if (item.origT < minOrigT) minOrigT = item.origT;
            });
            const effDx = Math.max(-minOrigL, dx);
            const effDy = Math.max(-minOrigT, dy);

            dragItems.forEach(function (item) {
                const newL = Math.round(item.origL + effDx);
                const newT = Math.round(item.origT + effDy);
                item.el.style.left = newL + 'px';
                item.el.style.top = newT + 'px';
                const inpX = document.getElementById('inputX_' + item.id);
                const inpY = document.getElementById('inputY_' + item.id);
                if (inpX) inpX.value = newL;
                if (inpY) inpY.value = newT;
            });
        } else if (isMarquee) {
            const rect = canvas.getBoundingClientRect();
            const scale = getScale();
            const curX = (e.clientX - rect.left) / scale;
            const curY = (e.clientY - rect.top) / scale;

            const boxLeft = Math.min(marqueeStartX, curX);
            const boxTop = Math.min(marqueeStartY, curY);
            const boxW = Math.abs(curX - marqueeStartX);
            const boxH = Math.abs(curY - marqueeStartY);

            marquee.style.left = boxLeft + 'px';
            marquee.style.top = boxTop + 'px';
            marquee.style.width = boxW + 'px';
            marquee.style.height = boxH + 'px';

            const nextSel = new Set(marqueeBaseSelection);
            if (boxW > 3 || boxH > 3) {
                document.querySelectorAll('.draggable-field').forEach(function (el) {
                    if (el.classList.contains('d-none')) return;
                    const elL = parseInt(el.style.left, 10) || 0;
                    const elT = parseInt(el.style.top, 10) || 0;
                    const elR = elL + el.offsetWidth;
                    const elB = elT + el.offsetHeight;
                    const intersects = !(elR < boxLeft || elL > boxLeft + boxW || elB < boxTop || elT > boxTop + boxH);
                    if (intersects) {
                        nextSel.add(String(el.dataset.id));
                    }
                });
            }
            setSelection(Array.from(nextSel));
        }
    });

    document.addEventListener('mouseup', function () {
        if (isDraggingFields && hasMoved) {
            markDirty();
        }
        if (isDraggingFields && !hasMoved && pendingSingleClickId !== null) {
            setSelection([pendingSingleClickId]);
        }
        isDraggingFields = false;
        dragItems = [];
        pendingSingleClickId = null;

        if (isMarquee) {
            isMarquee = false;
            marquee.style.display = 'none';
        }
    });

    // Geser field terpilih dengan tombol panah keyboard (Shift+Panah = 10px)
    document.addEventListener('keydown', function (e) {
        if (selectedIds.size === 0) return;
        const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
        if (['input', 'select', 'textarea'].includes(tag)) return;

        if (e.key === 'Escape') {
            setSelection([]);
            return;
        }

        const step = e.shiftKey ? 10 : 1;
        let dx = 0, dy = 0;
        if (e.key === 'ArrowLeft') dx = -step;
        else if (e.key === 'ArrowRight') dx = step;
        else if (e.key === 'ArrowUp') dy = -step;
        else if (e.key === 'ArrowDown') dy = step;
        else return;

        e.preventDefault();
        const items = [];
        let minL = Infinity, minT = Infinity;
        selectedIds.forEach(function (selId) {
            const el = document.getElementById('canvasField_' + selId);
            if (el && !el.classList.contains('d-none')) {
                const l = parseInt(el.style.left, 10) || 0;
                const t = parseInt(el.style.top, 10) || 0;
                if (l < minL) minL = l;
                if (t < minT) minT = t;
                items.push({ id: selId, el: el, l: l, t: t });
            }
        });
        const effDx = Math.max(-minL, dx);
        const effDy = Math.max(-minT, dy);
        items.forEach(function (item) {
            const newL = item.l + effDx;
            const newT = item.t + effDy;
            item.el.style.left = newL + 'px';
            item.el.style.top = newT + 'px';
            const inpX = document.getElementById('inputX_' + item.id);
            const inpY = document.getElementById('inputY_' + item.id);
            if (inpX) inpX.value = newL;
            if (inpY) inpY.value = newT;
        });
        if (items.length > 0 && (effDx !== 0 || effDy !== 0)) {
            markDirty();
        }
    });

    // Sorot field di kanvas saat panel properti di sebelah kanan diklik/diedit
    document.querySelectorAll('.field-panel').forEach(function (panel) {
        panel.addEventListener('click', function (e) {
            if (e.target.classList.contains('field-active-cb')) return;
            const id = String(panel.dataset.id);
            const canvasEl = document.getElementById('canvasField_' + id);
            if (!canvasEl || canvasEl.classList.contains('d-none')) return;
            if (e.ctrlKey || e.metaKey || e.shiftKey) {
                if (selectedIds.has(id)) selectedIds.delete(id);
                else selectedIds.add(id);
                syncSelectionUI();
            } else {
                setSelection([id]);
            }
        });
    });

    // Toggle aktif field
    document.querySelectorAll('.field-active-cb').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const id = String(this.dataset.id);
            const el = document.getElementById('canvasField_' + id);
            el.classList.toggle('d-none', !this.checked);
            if (!this.checked && selectedIds.has(id)) {
                selectedIds.delete(id);
                syncSelectionUI();
            }
        });
    });

    // Live update properti
    document.querySelectorAll('.prop-input').forEach(function (inp) {
        inp.addEventListener('input', function () {
            const el = document.getElementById('canvasField_' + this.dataset.id);
            const prop = this.dataset.prop;
            if (['left', 'top', 'width', 'height', 'fontSize'].includes(prop)) {
                el.style[prop] = this.value + 'px';
            } else {
                el.style[prop] = this.value;
                if (prop === 'textAlign') {
                    el.style.justifyContent = this.value === 'left' ? 'flex-start' : (this.value === 'right' ? 'flex-end' : 'center');
                }
            }
        });
    });

    document.querySelectorAll('.prop-bold').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const el = document.getElementById('canvasField_' + this.dataset.id);
            el.style.fontWeight = this.checked ? 'bold' : 'normal';
        });
    });
});
</script>

<?= $this->endSection(); ?>
