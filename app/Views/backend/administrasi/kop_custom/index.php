<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid">

    <?php if (session()->getFlashdata('message')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i> <?= session()->getFlashdata('message') ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-circle mr-1"></i>
            <?= implode('<br>', session()->getFlashdata('errors')) ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex align-items-center justify-content-between">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-stamp text-info mr-2"></i>Daftar Kop Kepanitiaan / Kegiatan Khusus
                    </h3>
                    <button type="button" class="btn btn-info btn-sm ml-auto font-weight-bold" data-toggle="modal" data-target="#modalAddKop">
                        <i class="fas fa-plus mr-1"></i> Upload Kop Baru
                    </button>
                </div>
                <div class="card-body">
                    <div class="alert alert-light border border-info mb-4 py-2 px-3">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-ruler-combined text-info mt-1 mr-2"></i>
                            <div class="small">
                                <strong>Rekomendasi Ukuran Kop agar Sesuai Tampilan Surat (A4 / F4):</strong>
                                Lebar <strong>1200 – 1600 px</strong> &times; Tinggi <strong>240 – 360 px</strong> (rasio <strong>4:1 s/d 5:1</strong>), format <strong>PNG / JPG / WEBP</strong> maks. <strong>2 MB</strong>.
                                <span class="text-muted">Potong (<em>crop</em>) bagian kosong di tepi kiri, kanan, atas, dan bawah agar kop sejajar rata dengan batas margin isi surat.</span>
                            </div>
                        </div>
                    </div>

                    <?php if (empty($kopList)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-image fa-3x mb-3 text-secondary"></i>
                            <h5>Belum ada Kop Kepanitiaan</h5>
                            <p class="mb-3">Upload gambar kop untuk kegiatan panitia, haflah, perlombaan, atau acara khusus lainnya.</p>
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalAddKop">
                                <i class="fas fa-upload mr-1"></i> Upload Sekarang
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($kopList as $kop): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 shadow-sm border <?= $kop['IsActive'] ? 'border-info' : 'border-light' ?>">
                                        <!-- Header Image Preview -->
                                        <div class="bg-light p-2 text-center border-bottom" style="height: 120px; overflow: hidden; display: flex; align-items: center; justify-content: center;">
                                            <?php if (!empty($kop['GambarKop']) && file_exists(FCPATH . 'uploads/kop_custom/' . $kop['GambarKop'])): ?>
                                                <img src="<?= base_url('uploads/kop_custom/' . $kop['GambarKop']) ?>" 
                                                     alt="<?= esc($kop['NamaKop']) ?>" 
                                                     style="max-width: 100%; max-height: 100px; object-fit: contain;">
                                            <?php else: ?>
                                                <span class="text-muted"><i class="fas fa-image fa-2x d-block mb-1"></i> Tanpa Gambar</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="card-body py-3">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h5 class="card-title font-weight-bold mb-0 text-truncate" title="<?= esc($kop['NamaKop']) ?>">
                                                    <?= esc($kop['NamaKop']) ?>
                                                </h5>
                                                <?php if ($kop['IsActive']): ?>
                                                    <span class="badge badge-success">Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Nonaktif</span>
                                                <?php endif; ?>
                                            </div>

                                            <p class="card-text text-muted small mb-0 text-truncate-2">
                                                <?= esc($kop['Keterangan'] ?: 'Tidak ada keterangan.') ?>
                                            </p>
                                        </div>

                                        <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center">
                                            <button type="button" class="btn btn-outline-info btn-xs btn-toggle-kop" 
                                                    data-id="<?= $kop['Id'] ?>">
                                                <i class="fas fa-power-off mr-1"></i> <?= $kop['IsActive'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                            <div>
                                                <button type="button" class="btn btn-warning btn-xs btn-edit-kop"
                                                        data-id="<?= $kop['Id'] ?>"
                                                        data-nama="<?= esc($kop['NamaKop']) ?>"
                                                        data-keterangan="<?= esc($kop['Keterangan']) ?>"
                                                        data-idtpq="<?= esc($kop['IdTpq']) ?>"
                                                        data-gambar="<?= (!empty($kop['GambarKop']) && file_exists(FCPATH . 'uploads/kop_custom/' . $kop['GambarKop'])) ? base_url('uploads/kop_custom/' . $kop['GambarKop']) : '' ?>">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <button type="button" class="btn btn-danger btn-xs btn-delete-kop"
                                                        data-id="<?= $kop['Id'] ?>"
                                                        data-nama="<?= esc($kop['NamaKop']) ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Kop -->
<div class="modal fade" id="modalAddKop" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-stamp mr-2"></i>Upload Kop Kepanitiaan Baru</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form action="<?= base_url('backend/administrasi/kop-custom/store') ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Kop Kepanitiaan <span class="text-danger">*</span></label>
                        <input type="text" name="NamaKop" class="form-control" placeholder="Contoh: Panitia Haflah Akhirussanah 2026" required>
                    </div>

                    <div class="form-group">
                        <label>Gambar Kop Surat (JPG / PNG / WEBP, Max 2MB)</label>
                        <input type="file" name="GambarKop" class="form-control-file" accept="image/*" id="fileKopAdd">
                        <small class="form-text text-muted">
                            Rekomendasi: <strong>1200–1600 &times; 240–360 px</strong> (rasio <strong>4:1 – 5:1</strong>). Gambar akan otomatis dibuka di editor <em>crop</em>.
                        </small>
                        <div id="previewWrapperAdd" class="mt-2 p-2 bg-light border rounded text-center" style="display: none;">
                            <img id="previewImgAdd" src="" alt="Preview Kop" style="max-width: 100%; max-height: 110px; object-fit: contain;">
                            <div class="mt-2">
                                <button type="button" class="btn btn-outline-info btn-xs btn-open-crop" data-target="add">
                                    <i class="fas fa-crop-alt mr-1"></i> Crop / Sesuaikan Ulang
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Keterangan / Kegiatan</label>
                        <textarea name="Keterangan" class="form-control" rows="2" placeholder="Digunakan untuk kegiatan..."></textarea>
                    </div>

                    <?php if ($isAdmin): ?>
                        <div class="form-group">
                            <label>Lembaga Terkait (Opsional)</label>
                            <select name="IdTpq" class="form-control">
                                <option value="">-- Umum / Semua Lembaga --</option>
                                <?php foreach ($listTpq as $tpq): ?>
                                    <option value="<?= $tpq['IdTpq'] ?>"><?= esc($tpq['NamaTpq']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info font-weight-bold">Upload & Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kop -->
<div class="modal fade" id="modalEditKop" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-2"></i>Edit Kop Kepanitiaan</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formEditKop" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Kop Kepanitiaan <span class="text-danger">*</span></label>
                        <input type="text" name="NamaKop" id="editKopNama" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>Gambar Kop Surat</label>
                        <div id="previewWrapperEdit" class="mb-2 p-2 bg-light border rounded text-center" style="display: none;">
                            <img id="previewImgEdit" src="" alt="Preview Kop Saat Ini" style="max-width: 100%; max-height: 110px; object-fit: contain;">
                            <div class="mt-2">
                                <button type="button" class="btn btn-outline-warning btn-xs font-weight-bold btn-open-crop" data-target="edit">
                                    <i class="fas fa-crop-alt mr-1"></i> Edit / Crop Gambar Ini
                                </button>
                            </div>
                        </div>
                        <input type="file" name="GambarKop" id="fileKopEdit" class="form-control-file" accept="image/*">
                        <small class="form-text text-muted">
                            Biarkan kosong jika tidak mengganti gambar, atau klik <strong>Edit / Crop Gambar Ini</strong> untuk memotong gambar yang ada.
                            Rekomendasi: <strong>1200–1600 &times; 240–360 px</strong> (rasio <strong>4:1 – 5:1</strong>).
                        </small>
                    </div>

                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="Keterangan" id="editKopKeterangan" class="form-control" rows="2"></textarea>
                    </div>

                    <?php if ($isAdmin): ?>
                        <div class="form-group">
                            <label>Lembaga Terkait</label>
                            <select name="IdTpq" id="editKopIdTpq" class="form-control">
                                <option value="">-- Umum / Semua Lembaga --</option>
                                <?php foreach ($listTpq as $tpq): ?>
                                    <option value="<?= $tpq['IdTpq'] ?>"><?= esc($tpq['NamaTpq']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning font-weight-bold">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Crop Kop Kepanitiaan -->
<div class="modal fade" id="modalCropKopCustom" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-crop-alt mr-2"></i>Sesuaikan & Crop Gambar Kop</h5>
                <button type="button" class="close text-white" id="btnCancelCropHeader">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 px-3 small mb-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Tips agar tampilan di surat proporsional:</strong>
                    Potong area kosong di tepi kiri/kanan agar lebar kop sejajar penuh dengan isi surat.
                    Ukuran output ideal: <strong>1200–1600 &times; 240–360 px</strong> (rasio <strong>4:1 – 5:1</strong>).
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 bg-light p-2 rounded border">
                    <div class="btn-group btn-group-sm mb-1 mb-md-0" role="group" aria-label="Rasio Kop">
                        <button type="button" class="btn btn-outline-info btn-crop-ratio active" data-ratio="4">4:1 (Standar)</button>
                        <button type="button" class="btn btn-outline-info btn-crop-ratio" data-ratio="4.5">4.5:1 (Ramping)</button>
                        <button type="button" class="btn btn-outline-info btn-crop-ratio" data-ratio="5">5:1 (Tipis)</button>
                        <button type="button" class="btn btn-outline-info btn-crop-ratio" data-ratio="free">Bebas</button>
                    </div>
                    <div class="btn-group btn-group-sm mb-1 mb-md-0">
                        <button type="button" class="btn btn-outline-secondary" id="btnCropZoomIn" title="Perbesar"><i class="fas fa-search-plus"></i></button>
                        <button type="button" class="btn btn-outline-secondary" id="btnCropZoomOut" title="Perkecil"><i class="fas fa-search-minus"></i></button>
                        <button type="button" class="btn btn-outline-secondary" id="btnCropRotateLeft" title="Putar Kiri 90°"><i class="fas fa-undo"></i></button>
                        <button type="button" class="btn btn-outline-secondary" id="btnCropRotateRight" title="Putar Kanan 90°"><i class="fas fa-redo"></i></button>
                        <button type="button" class="btn btn-outline-secondary" id="btnCropReset" title="Reset"><i class="fas fa-sync-alt"></i></button>
                    </div>
                </div>

                <div class="kop-crop-stage bg-dark rounded overflow-hidden">
                    <img id="kopCropTargetImg" src="" alt="Crop Kop" style="max-width: 100%; display: block;">
                </div>

                <div class="d-flex justify-content-between align-items-center mt-2 small">
                    <span id="cropSizeReadout" class="text-muted">Ukuran hasil: -</span>
                    <span id="cropQualityBadge" class="badge badge-secondary">-</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="btnCancelCrop">Batal</button>
                <button type="button" class="btn btn-info font-weight-bold" id="btnApplyCrop">
                    <i class="fas fa-check mr-1"></i> Terapkan Hasil Crop
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .kop-crop-stage {
        width: 100%;
        height: 360px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .kop-crop-stage .cropper-container {
        direction: ltr !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let kopCropper = null;
    let activeCropMode = null; // 'add' | 'edit'
    let activeSourceName = 'kop-kepanitiaan.png';
    let restoreParentModal = false;

    function getTargetConfig(mode) {
        if (mode === 'add') {
            return {
                modalSelector: '#modalAddKop',
                fileInput: document.getElementById('fileKopAdd'),
                previewWrapper: '#previewWrapperAdd',
                previewImg: '#previewImgAdd'
            };
        }
        return {
            modalSelector: '#modalEditKop',
            fileInput: document.getElementById('fileKopEdit'),
            previewWrapper: '#previewWrapperEdit',
            previewImg: '#previewImgEdit'
        };
    }

    function updateCropReadout() {
        if (!kopCropper) return;
        const data = kopCropper.getData(true);
        const w = Math.max(0, Math.round(data.width));
        const h = Math.max(0, Math.round(data.height));
        const ratioText = h > 0 ? (w / h).toFixed(2) + ':1' : '-';
        $('#cropSizeReadout').html('Ukuran hasil: <strong>' + w + ' &times; ' + h + ' px</strong> (rasio ' + ratioText + ')');

        const $badge = $('#cropQualityBadge');
        $badge.removeClass('badge-success badge-warning badge-danger badge-secondary');
        if (w >= 1000) {
            $badge.addClass('badge-success').text('Resolusi Ideal');
        } else if (w >= 800) {
            $badge.addClass('badge-warning').text('Cukup (Min. 800px)');
        } else {
            $badge.addClass('badge-danger').text('Terlalu Kecil (< 800px)');
        }
    }

    function openCropModal(mode, imageSrc, fileName) {
        if (typeof Cropper === 'undefined') {
            Swal.fire('Error', 'Library Cropper.js belum dimuat. Silakan muat ulang halaman.', 'error');
            return;
        }
        activeCropMode = mode;
        activeSourceName = fileName || 'kop-kepanitiaan.png';

        const cfg = getTargetConfig(mode);
        restoreParentModal = $(cfg.modalSelector).hasClass('show');
        if (restoreParentModal) {
            $(cfg.modalSelector).modal('hide');
        }

        const imgEl = document.getElementById('kopCropTargetImg');
        if (kopCropper) {
            kopCropper.destroy();
            kopCropper = null;
        }

        $('.btn-crop-ratio').removeClass('active');
        $('.btn-crop-ratio[data-ratio="4"]').addClass('active');

        imgEl.src = imageSrc;
        $('#modalCropKopCustom').off('shown.bs.modal').on('shown.bs.modal', function() {
            if (kopCropper) {
                kopCropper.destroy();
            }
            kopCropper = new Cropper(imgEl, {
                aspectRatio: 4,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.92,
                responsive: true,
                restore: false,
                guides: true,
                center: true,
                crop: updateCropReadout
            });
        }).modal('show');
    }

    function closeCropModal() {
        $('#modalCropKopCustom').modal('hide');
        if (kopCropper) {
            kopCropper.destroy();
            kopCropper = null;
        }
        if (restoreParentModal && activeCropMode) {
            const cfg = getTargetConfig(activeCropMode);
            setTimeout(() => $(cfg.modalSelector).modal('show'), 200);
        }
    }

    function handleFileSelection(mode, inputEl) {
        const file = inputEl.files && inputEl.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024) {
            Swal.fire('File Terlalu Besar', 'Maksimal ukuran file input adalah 5MB.', 'warning');
            inputEl.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            const cfg = getTargetConfig(mode);
            $(cfg.previewImg).attr('src', e.target.result);
            $(cfg.previewWrapper).show();
            openCropModal(mode, e.target.result, file.name);
        };
        reader.readAsDataURL(file);
    }

    $('#fileKopAdd').on('change', function() {
        handleFileSelection('add', this);
    });

    $('#fileKopEdit').on('change', function() {
        handleFileSelection('edit', this);
    });

    $(document).on('click', '.btn-open-crop', function() {
        const mode = $(this).data('target');
        const cfg = getTargetConfig(mode);
        const currentSrc = $(cfg.previewImg).attr('src');
        if (!currentSrc) {
            Swal.fire('Info', 'Silakan pilih gambar terlebih dahulu.', 'info');
            return;
        }
        openCropModal(mode, currentSrc, 'kop-edited.png');
    });

    $('.btn-crop-ratio').on('click', function() {
        if (!kopCropper) return;
        $('.btn-crop-ratio').removeClass('active');
        $(this).addClass('active');
        const r = $(this).data('ratio');
        kopCropper.setAspectRatio(r === 'free' ? NaN : parseFloat(r));
    });

    $('#btnCropZoomIn').on('click', () => kopCropper && kopCropper.zoom(0.1));
    $('#btnCropZoomOut').on('click', () => kopCropper && kopCropper.zoom(-0.1));
    $('#btnCropRotateLeft').on('click', () => kopCropper && kopCropper.rotate(-90));
    $('#btnCropRotateRight').on('click', () => kopCropper && kopCropper.rotate(90));
    $('#btnCropReset').on('click', () => kopCropper && kopCropper.reset());
    $('#btnCancelCrop, #btnCancelCropHeader').on('click', closeCropModal);

    $('#btnApplyCrop').on('click', function() {
        if (!kopCropper || !activeCropMode) return;
        const cfg = getTargetConfig(activeCropMode);

        // Batasi lebar output max 1600px agar tajam di kertas A4/F4 namun ukuran file ringan (< 2MB)
        const cropData = kopCropper.getData(true);
        const targetWidth = Math.min(Math.max(Math.round(cropData.width), 800), 1600);
        const canvas = kopCropper.getCroppedCanvas({
            width: targetWidth,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high'
        });

        if (!canvas) {
            Swal.fire('Gagal', 'Tidak dapat memproses hasil crop.', 'error');
            return;
        }

        const applyBlobToInput = function(blob, ext) {
            const dt = new DataTransfer();
            const baseName = activeSourceName.replace(/\.[^/.]+$/, '');
            const croppedFile = new File([blob], baseName + '-cropped.' + ext, { type: blob.type });
            dt.items.add(croppedFile);
            cfg.fileInput.files = dt.files;

            const previewUrl = URL.createObjectURL(blob);
            $(cfg.previewImg).attr('src', previewUrl);
            $(cfg.previewWrapper).show();
            closeCropModal();
        };

        canvas.toBlob(function(pngBlob) {
            if (pngBlob && pngBlob.size <= 1950000) {
                applyBlobToInput(pngBlob, 'png');
            } else {
                // Fallback ke JPEG berkualitas tinggi jika PNG melebihi batas 2MB server
                canvas.toBlob(function(jpgBlob) {
                    applyBlobToInput(jpgBlob, 'jpg');
                }, 'image/jpeg', 0.92);
            }
        }, 'image/png');
    });

    // Reset modal Tambah saat dibuka
    $('#modalAddKop').on('show.bs.modal', function(e) {
        if (e.relatedTarget) {
            $('#fileKopAdd').val('');
            $('#previewWrapperAdd').hide();
            $('#previewImgAdd').attr('src', '');
        }
    });

    // Populate Edit Kop Modal
    $('.btn-edit-kop').on('click', function() {
        let id = $(this).data('id');
        let gambar = $(this).data('gambar');
        $('#formEditKop').attr('action', '<?= base_url('backend/administrasi/kop-custom/update') ?>/' + id);
        $('#editKopNama').val($(this).data('nama'));
        $('#editKopKeterangan').val($(this).data('keterangan'));
        $('#editKopIdTpq').val($(this).data('idtpq'));
        $('#fileKopEdit').val('');
        if (gambar) {
            $('#previewImgEdit').attr('src', gambar);
            $('#previewWrapperEdit').show();
        } else {
            $('#previewImgEdit').attr('src', '');
            $('#previewWrapperEdit').hide();
        }
        $('#modalEditKop').modal('show');
    });

    // Toggle Active
    $('.btn-toggle-kop').on('click', function() {
        let id = $(this).data('id');
        $.post('<?= base_url('backend/administrasi/kop-custom/toggle') ?>/' + id, function(res) {
            if (res.success) {
                location.reload();
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Delete Kop
    $('.btn-delete-kop').on('click', function() {
        let id = $(this).data('id');
        let nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus Kop Kepanitiaan?',
            text: 'Kop "' + nama + '" dan filenya akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('<?= base_url('backend/administrasi/kop-custom/delete') ?>/' + id, function(res) {
                    if (res.success) {
                        Swal.fire('Terhapus', res.message, 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }, 'json');
            }
        });
    });
});
</script>

<?= $this->endSection(); ?>
