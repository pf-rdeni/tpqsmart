<!-- Modal Crop Foto Profil Guru (3:4 Pas Foto Studio - Format EMIS Santri) -->
<div class="modal fade" id="modalCropGuruProfil" tabindex="-1" role="dialog" aria-labelledby="modalCropGuruProfilLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false" style="z-index: 1065;">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title" id="modalCropGuruProfilLabel">
                    <i class="fas fa-crop-alt mr-1"></i> Crop &amp; Studio Pas Foto Profil (3:4)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-2 p-md-3">
                <div class="row">
                    <div class="col-lg-7 mb-2 mb-lg-0">
                        <div class="bg-dark rounded d-flex align-items-center justify-content-center" style="min-height: 360px; max-height: 62vh; overflow: hidden;">
                            <img id="imgCropGuruProfil" src="" alt="Crop Preview" style="max-width: 100%; display: block;">
                        </div>
                        <div class="d-flex flex-wrap justify-content-center mt-2" style="gap: 6px;">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnGuruCropZoomIn" title="Perbesar">
                                <i class="fas fa-search-plus"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnGuruCropZoomOut" title="Perkecil">
                                <i class="fas fa-search-minus"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnGuruCropRotateLeft" title="Putar Kiri 90°">
                                <i class="fas fa-undo"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnGuruCropRotateRight" title="Putar Kanan 90°">
                                <i class="fas fa-redo"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning" id="btnGuruCropReset" title="Reset Posisi">
                                <i class="fas fa-sync-alt"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div id="pasFotoStudioGuruProfil"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i> Batal
                </button>
                <button type="button" class="btn btn-primary btn-sm" id="btnSimpanCropGuruProfil">
                    <i class="fas fa-check mr-1"></i> Gunakan Foto Ini
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    if (window.GuruFotoProfil) return;

    let cropperInstance = null;
    let studioInstance = null;
    let currentTarget = { previewId: null, hiddenInputId: null, originalUrl: '' };

    function ensureStudioMounted() {
        if (!studioInstance && window.PasFotoEditor && typeof window.PasFotoEditor.mountStudio === 'function') {
            studioInstance = window.PasFotoEditor.mountStudio({
                container: '#pasFotoStudioGuruProfil',
                modalSelector: '#modalCropGuruProfil',
                getCropper: function() { return cropperInstance; },
                getOriginalSource: function() { return currentTarget.originalUrl || ''; }
            });
        }
    }

    function openCropModalWithSrc(src, previewId, hiddenInputId) {
        currentTarget = {
            previewId: previewId,
            hiddenInputId: hiddenInputId,
            originalUrl: src
        };

        const imgEl = document.getElementById('imgCropGuruProfil');
        if (!imgEl) return;

        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }

        imgEl.onload = function() {
            if (cropperInstance) {
                cropperInstance.destroy();
            }
            cropperInstance = new Cropper(imgEl, {
                aspectRatio: 3 / 4,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: true
            });
            ensureStudioMounted();
        };

        imgEl.src = src;
        $('#modalCropGuruProfil').modal('show');
    }

    function openFromFile(input, previewId, hiddenInputId) {
        if (!input || !input.files || !input.files[0]) return;
        const file = input.files[0];
        if (!file.type.match('image.*')) {
            Swal.fire({ icon: 'warning', title: 'Format Tidak Didukung', text: 'Pilih file gambar JPG, JPEG, PNG, atau WebP.' });
            input.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            openCropModalWithSrc(e.target.result, previewId, hiddenInputId);
        };
        reader.readAsDataURL(file);
        input.value = '';
    }

    function openCamera(previewId, hiddenInputId) {
        if (window.PasFotoEditor && typeof window.PasFotoEditor.openCameraModal === 'function') {
            window.PasFotoEditor.openCameraModal({
                defaultFacingMode: 'environment',
                onCapture: function(dataUrl, file) {
                    if (dataUrl) {
                        openCropModalWithSrc(dataUrl, previewId, hiddenInputId);
                    } else if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            openCropModalWithSrc(e.target.result, previewId, hiddenInputId);
                        };
                        reader.readAsDataURL(file);
                    }
                }
            });
            return;
        }
        Swal.fire({ icon: 'info', title: 'Kamera Tidak Tersedia', text: 'Helper kamera belum dimuat atau browser tidak mendukung kamera.' });
    }

    function editCurrent(previewId, hiddenInputId) {
        const preview = document.getElementById(previewId);
        const hidden = document.getElementById(hiddenInputId);
        const currentSrc = (hidden && hidden.value) ? hidden.value : (preview ? preview.src : '');
        if (!currentSrc || currentSrc.indexOf('no-photo.jpg') !== -1) {
            Swal.fire({ icon: 'info', title: 'Belum Ada Foto', text: 'Silakan upload atau ambil foto terlebih dahulu.' });
            return;
        }
        openCropModalWithSrc(currentSrc, previewId, hiddenInputId);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const btnZoomIn = document.getElementById('btnGuruCropZoomIn');
        const btnZoomOut = document.getElementById('btnGuruCropZoomOut');
        const btnRotL = document.getElementById('btnGuruCropRotateLeft');
        const btnRotR = document.getElementById('btnGuruCropRotateRight');
        const btnReset = document.getElementById('btnGuruCropReset');
        const btnSave = document.getElementById('btnSimpanCropGuruProfil');

        if (btnZoomIn) btnZoomIn.addEventListener('click', () => cropperInstance && cropperInstance.zoom(0.1));
        if (btnZoomOut) btnZoomOut.addEventListener('click', () => cropperInstance && cropperInstance.zoom(-0.1));
        if (btnRotL) btnRotL.addEventListener('click', () => cropperInstance && cropperInstance.rotate(-90));
        if (btnRotR) btnRotR.addEventListener('click', () => cropperInstance && cropperInstance.rotate(90));
        if (btnReset) btnReset.addEventListener('click', () => {
            if (cropperInstance) cropperInstance.reset();
            if (studioInstance && typeof studioInstance.reset === 'function') studioInstance.reset(false);
        });

        if (btnSave) {
            btnSave.addEventListener('click', function() {
                if (!cropperInstance) return;
                let canvas = null;
                if (studioInstance && typeof studioInstance.renderCanvas === 'function') {
                    canvas = studioInstance.renderCanvas({ width: 600, height: 800 });
                }
                if (!canvas) {
                    canvas = cropperInstance.getCroppedCanvas({
                        width: 600,
                        height: 800,
                        imageSmoothingEnabled: true,
                        imageSmoothingQuality: 'high'
                    });
                }
                if (!canvas) return;

                const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
                const preview = document.getElementById(currentTarget.previewId);
                const hidden = document.getElementById(currentTarget.hiddenInputId);
                if (preview) preview.src = dataUrl;
                if (hidden) hidden.value = dataUrl;

                $('#modalCropGuruProfil').modal('hide');
            });
        }

        $('#modalCropGuruProfil').on('hidden.bs.modal', function() {
            if (cropperInstance) {
                cropperInstance.destroy();
                cropperInstance = null;
            }
            if (window.PasFotoEditor && typeof window.PasFotoEditor.clearCache === 'function') {
                window.PasFotoEditor.clearCache();
            }
            if (studioInstance && typeof studioInstance.reset === 'function') {
                studioInstance.reset(false);
            }
            if ($('.modal.show').length > 0) {
                $('body').addClass('modal-open');
            }
        });
    });

    window.GuruFotoProfil = {
        openFromFile: openFromFile,
        openCamera: openCamera,
        editCurrent: editCurrent
    };
})();
</script>
