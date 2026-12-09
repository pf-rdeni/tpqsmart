/**
 * Pas Foto 3x4 Editor Helper
 * Primary Engine: @imgly/background-removal (ISNet studio-grade matting via CDN)
 * Fallback Engine: MediaPipe Selfie Segmentation (via CDN)
 */
(function(window) {
    'use strict';

    const CONFIG = {
        imglyModuleUrl: 'https://cdn.jsdelivr.net/npm/@imgly/background-removal@1.7.0/+esm',
        mediapipeVisionBundleUrl: 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/vision_bundle.mjs',
        mediapipeWasmRoot: 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm',
        mediapipeModelPath: 'https://storage.googleapis.com/mediapipe-models/image_segmenter/selfie_segmenter/float16/latest/selfie_segmenter.tflite',
        maxDimension: 1200
    };

    let imglyRemoveBgFn = null;
    let imglyLoadPromise = null;
    let mediapipeSegmenter = null;
    let mediapipeLoadPromise = null;
    let cachedForeground = null; // { sourceUrl, fgCanvas }

    async function getImglyRemoveBackground() {
        if (imglyRemoveBgFn) {
            return imglyRemoveBgFn;
        }
        if (imglyLoadPromise) {
            return imglyLoadPromise;
        }

        imglyLoadPromise = (async function() {
            const mod = await import(CONFIG.imglyModuleUrl);
            const fn = mod.removeBackground || (mod.default && mod.default.removeBackground) || mod.default;
            if (typeof fn !== 'function') {
                throw new Error('Fungsi removeBackground dari @imgly/background-removal tidak ditemukan.');
            }
            imglyRemoveBgFn = fn;
            return imglyRemoveBgFn;
        })();

        try {
            return await imglyLoadPromise;
        } catch (err) {
            imglyLoadPromise = null;
            throw err;
        }
    }

    async function getMediaPipeSegmenter() {
        if (mediapipeSegmenter) {
            return mediapipeSegmenter;
        }
        if (mediapipeLoadPromise) {
            return mediapipeLoadPromise;
        }

        mediapipeLoadPromise = (async function() {
            const visionModule = await import(CONFIG.mediapipeVisionBundleUrl);
            const FilesetResolver = visionModule.FilesetResolver;
            const ImageSegmenter = visionModule.ImageSegmenter;
            const vision = await FilesetResolver.forVisionTasks(CONFIG.mediapipeWasmRoot);

            mediapipeSegmenter = await ImageSegmenter.createFromOptions(vision, {
                baseOptions: {
                    modelAssetPath: CONFIG.mediapipeModelPath,
                    delegate: 'CPU'
                },
                runningMode: 'IMAGE',
                outputCategoryMask: false,
                outputConfidenceMasks: true
            });
            return mediapipeSegmenter;
        })();

        try {
            return await mediapipeLoadPromise;
        } catch (err) {
            mediapipeLoadPromise = null;
            throw err;
        }
    }

    function loadImage(src) {
        return new Promise(function(resolve, reject) {
            const img = new Image();
            const isDataOrBlob = src.startsWith('data:') || src.startsWith('blob:');
            const isSameOrigin = src.startsWith('/') || src.startsWith(window.location.origin);
            if (!isDataOrBlob && !isSameOrigin) {
                img.crossOrigin = 'anonymous';
            }
            img.onload = function() { resolve(img); };
            img.onerror = function() { reject(new Error('Gagal memuat gambar sumber.')); };
            img.src = src;
        });
    }

    function imageToScaledCanvas(img) {
        let w = img.naturalWidth || img.width;
        let h = img.naturalHeight || img.height;
        const maxDim = CONFIG.maxDimension;

        if (w > maxDim || h > maxDim) {
            const ratio = Math.min(maxDim / w, maxDim / h);
            w = Math.round(w * ratio);
            h = Math.round(h * ratio);
        }

        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);
        return canvas;
    }

    async function extractForegroundWithImgly(origCanvas, onProgress) {
        const removeBackground = await getImglyRemoveBackground();
        const inputBlob = await new Promise(function(resolve) {
            origCanvas.toBlob(resolve, 'image/png');
        });
        if (!inputBlob) {
            throw new Error('Gagal menyiapkan gambar untuk pemrosesan AI.');
        }

        if (typeof onProgress === 'function') {
            onProgress(5, 'Menyiapkan model AI...');
        }

        const resultBlob = await removeBackground(inputBlob, {
            progress: function(key, current, total) {
                if (typeof onProgress !== 'function') return;
                if (key && key.indexOf('fetch') === 0) {
                    if (total > 0) {
                        const pct = Math.max(5, Math.min(88, Math.round((current / total) * 88)));
                        onProgress(pct, 'Mengunduh model AI... ' + pct + '%');
                    } else {
                        onProgress(35, 'Mengunduh model AI...');
                    }
                } else {
                    onProgress(94, 'Memproses background...');
                }
            },
            output: {
                format: 'image/png',
                quality: 1
            }
        });

        if (typeof onProgress === 'function') {
            onProgress(100, 'Selesai!');
        }

        const objectUrl = URL.createObjectURL(resultBlob);
        try {
            const fgImg = await loadImage(objectUrl);
            const fgCanvas = document.createElement('canvas');
            fgCanvas.width = origCanvas.width;
            fgCanvas.height = origCanvas.height;
            const fgCtx = fgCanvas.getContext('2d');
            fgCtx.drawImage(fgImg, 0, 0, fgCanvas.width, fgCanvas.height);
            return fgCanvas;
        } finally {
            URL.revokeObjectURL(objectUrl);
        }
    }

    function smoothstep(edge0, edge1, x) {
        let t = (x - edge0) / (edge1 - edge0);
        if (t < 0) t = 0;
        if (t > 1) t = 1;
        return t * t * (3 - 2 * t);
    }

    async function extractForegroundWithMediaPipe(origCanvas) {
        let segmenter = await getMediaPipeSegmenter();
        let result;
        try {
            result = segmenter.segment(origCanvas);
        } catch (segErr) {
            mediapipeSegmenter = null;
            mediapipeLoadPromise = null;
            segmenter = await getMediaPipeSegmenter();
            result = segmenter.segment(origCanvas);
        }

        const personMask = result.confidenceMasks.length > 1
            ? result.confidenceMasks[1]
            : result.confidenceMasks[0];
        const maskData = new Float32Array(personMask.getAsFloat32Array());
        const maskWidth = personMask.width;
        const maskHeight = personMask.height;
        if (typeof result.close === 'function') {
            result.close();
        }

        const w = origCanvas.width;
        const h = origCanvas.height;

        const smallCanvas = document.createElement('canvas');
        smallCanvas.width = maskWidth;
        smallCanvas.height = maskHeight;
        const smallCtx = smallCanvas.getContext('2d');
        const smallImgData = smallCtx.createImageData(maskWidth, maskHeight);
        for (let i = 0; i < maskData.length; i++) {
            const idx = i * 4;
            smallImgData.data[idx] = 255;
            smallImgData.data[idx + 1] = 255;
            smallImgData.data[idx + 2] = 255;
            smallImgData.data[idx + 3] = Math.max(0, Math.min(255, Math.round(maskData[i] * 255)));
        }
        smallCtx.putImageData(smallImgData, 0, 0);

        const fullMaskCanvas = document.createElement('canvas');
        fullMaskCanvas.width = w;
        fullMaskCanvas.height = h;
        const fullMaskCtx = fullMaskCanvas.getContext('2d');
        fullMaskCtx.imageSmoothingEnabled = true;
        fullMaskCtx.imageSmoothingQuality = 'high';
        if ('filter' in fullMaskCtx) {
            fullMaskCtx.filter = 'blur(3px)';
        }
        fullMaskCtx.drawImage(smallCanvas, 0, 0, w, h);
        fullMaskCtx.filter = 'none';

        const origPixels = origCanvas.getContext('2d').getImageData(0, 0, w, h).data;
        const maskPixels = fullMaskCtx.getImageData(0, 0, w, h).data;

        const fgCanvas = document.createElement('canvas');
        fgCanvas.width = w;
        fgCanvas.height = h;
        const fgCtx = fgCanvas.getContext('2d');
        const fgImgData = fgCtx.createImageData(w, h);
        const out = fgImgData.data;

        for (let i = 0; i < origPixels.length; i += 4) {
            const alpha = smoothstep(0.45, 0.75, maskPixels[i + 3] / 255);
            out[i] = origPixels[i];
            out[i + 1] = origPixels[i + 1];
            out[i + 2] = origPixels[i + 2];
            out[i + 3] = Math.round(alpha * 255);
        }
        fgCtx.putImageData(fgImgData, 0, 0);
        return fgCanvas;
    }

    async function ensureForeground(sourceUrl, onProgress) {
        if (cachedForeground && cachedForeground.sourceUrl === sourceUrl) {
            return cachedForeground.fgCanvas;
        }

        const img = await loadImage(sourceUrl);
        const origCanvas = imageToScaledCanvas(img);

        let fgCanvas;
        try {
            fgCanvas = await extractForegroundWithImgly(origCanvas, onProgress);
        } catch (imglyErr) {
            console.warn('IMG.LY background-removal gagal, beralih ke MediaPipe fallback:', imglyErr);
            if (typeof onProgress === 'function') {
                onProgress(80, 'Memproses dengan mode cadangan...');
            }
            fgCanvas = await extractForegroundWithMediaPipe(origCanvas);
        }

        cachedForeground = {
            sourceUrl: sourceUrl,
            fgCanvas: fgCanvas
        };
        return fgCanvas;
    }

    /**
     * Mengganti background foto dengan warna solid (mis. merah #db1514, biru #0b5ed7, putih #ffffff).
     * Mengembalikan Promise<string> berupa dataURL JPEG.
     */
    async function replaceBackground(sourceUrl, bgColor, options) {
        const opts = options || {};
        const edgeSoftness = typeof opts.edgeSoftness === 'number' ? opts.edgeSoftness : 0;

        const fgCanvas = await ensureForeground(sourceUrl, opts.onProgress);
        const outCanvas = document.createElement('canvas');
        outCanvas.width = fgCanvas.width;
        outCanvas.height = fgCanvas.height;
        const outCtx = outCanvas.getContext('2d');

        outCtx.fillStyle = bgColor || '#ffffff';
        outCtx.fillRect(0, 0, outCanvas.width, outCanvas.height);

        if (edgeSoftness > 0 && 'filter' in outCtx) {
            // Feather sangat tipis hanya jika user menggeser slider
            outCtx.filter = 'blur(' + Math.min(1.5, edgeSoftness * 0.25) + 'px)';
        }
        outCtx.drawImage(fgCanvas, 0, 0);
        outCtx.filter = 'none';

        // Gambar ulang foreground tajam di tengah agar detail wajah & jilbab tetap 100% tajam
        outCtx.drawImage(fgCanvas, 0, 0);

        return outCanvas.toDataURL('image/jpeg', 0.95);
    }

    /**
     * Terapkan filter brightness/contrast/saturate ke canvas hasil crop 3x4 secara permanen.
     */
    function applyFiltersToCanvas(sourceCanvas, filters) {
        const f = filters || {};
        const brightness = typeof f.brightness === 'number' ? f.brightness : 100;
        const contrast = typeof f.contrast === 'number' ? f.contrast : 100;
        const saturate = typeof f.saturate === 'number' ? f.saturate : 100;

        if (brightness === 100 && contrast === 100 && saturate === 100) {
            return sourceCanvas;
        }

        const outCanvas = document.createElement('canvas');
        outCanvas.width = sourceCanvas.width;
        outCanvas.height = sourceCanvas.height;
        const ctx = outCanvas.getContext('2d');

        if ('filter' in ctx) {
            ctx.filter = 'brightness(' + brightness + '%) contrast(' + contrast + '%) saturate(' + saturate + '%)';
            ctx.drawImage(sourceCanvas, 0, 0);
            ctx.filter = 'none';
            return outCanvas;
        }

        ctx.drawImage(sourceCanvas, 0, 0);
        const imgData = ctx.getImageData(0, 0, outCanvas.width, outCanvas.height);
        const d = imgData.data;
        const bFactor = brightness / 100;
        const cFactor = contrast / 100;
        const sFactor = saturate / 100;

        for (let i = 0; i < d.length; i += 4) {
            let r = d[i] * bFactor;
            let g = d[i + 1] * bFactor;
            let b = d[i + 2] * bFactor;

            r = (r - 128) * cFactor + 128;
            g = (g - 128) * cFactor + 128;
            b = (b - 128) * cFactor + 128;

            const gray = 0.299 * r + 0.587 * g + 0.114 * b;
            r = gray + (r - gray) * sFactor;
            g = gray + (g - gray) * sFactor;
            b = gray + (b - gray) * sFactor;

            d[i] = Math.max(0, Math.min(255, r));
            d[i + 1] = Math.max(0, Math.min(255, g));
            d[i + 2] = Math.max(0, Math.min(255, b));
        }
        ctx.putImageData(imgData, 0, 0);
        return outCanvas;
    }

    function getSilhouetteSvg(strokeColor) {
        const stroke = strokeColor || 'rgba(255, 255, 255, 0.8)';
        return '<svg viewBox="0 0 300 400" preserveAspectRatio="none" style="width:100%;height:100%;display:block;filter:drop-shadow(0 0 2px rgba(0,0,0,0.65));">' +
            '<!-- Garis batas atas kepala / kopiah / jilbab -->' +
            '<line x1="85" y1="48" x2="215" y2="48" stroke="' + stroke + '" stroke-width="1.5" stroke-dasharray="5,5" opacity="0.65"/>' +
            '<!-- Oval wajah proporsional -->' +
            '<ellipse cx="150" cy="148" rx="58" ry="82" fill="none" stroke="' + stroke + '" stroke-width="2" stroke-dasharray="7,5"/>' +
            '<!-- Garis mata halus -->' +
            '<line x1="108" y1="142" x2="192" y2="142" stroke="' + stroke + '" stroke-width="1.2" stroke-dasharray="4,4" opacity="0.55"/>' +
            '<!-- Siluet bahu -->' +
            '<path d="M 42 400 C 48 318 92 288 126 274 L 126 238 M 174 238 L 174 274 C 208 288 252 318 258 400" fill="none" stroke="' + stroke + '" stroke-width="2" stroke-dasharray="7,5"/>' +
        '</svg>';
    }

    function injectCropGuide(modalSelector, visible) {
        if (!modalSelector) return;
        const $cropBox = $(modalSelector + ' .cropper-crop-box');
        if ($cropBox.length === 0) return;

        let $guide = $cropBox.find('.pf-crop-silhouette-guide');
        if ($guide.length === 0) {
            $guide = $(
                '<div class="pf-crop-silhouette-guide" style="position:absolute;inset:0;pointer-events:none;z-index:2;">' +
                    getSilhouetteSvg() +
                '</div>'
            );
            $cropBox.append($guide);
        }
        $guide.toggle(visible !== false);
    }

    function clearCache() {
        cachedForeground = null;
    }

    function replaceKeepingPosition(cropper, url, onReady) {
        if (!cropper || !url) return;
        let savedCanvas = null;
        let savedCropBox = null;
        try {
            savedCanvas = cropper.getCanvasData();
            savedCropBox = cropper.getCropBoxData();
        } catch (e) {}

        if (cropper.element) {
            $(cropper.element).one('ready', function() {
                if (savedCanvas) {
                    cropper.setCanvasData(savedCanvas);
                }
                if (savedCropBox) {
                    cropper.setCropBoxData(savedCropBox);
                }
                if (typeof onReady === 'function') {
                    onReady();
                }
            });
        }
        cropper.replace(url);
    }

    /**
     * Memasang panel Studio Pas Foto 3x4 (Background + Brightness/Contrast/Saturate) ke modal CropperJS.
     */
    function mountStudio(options) {
        const opts = options || {};
        const containerEl = typeof opts.container === 'string'
            ? document.querySelector(opts.container)
            : opts.container;
        const modalSelector = opts.modalSelector || '';
        const getCropper = typeof opts.getCropper === 'function' ? opts.getCropper : function() { return null; };
        const getOriginalSource = typeof opts.getOriginalSource === 'function' ? opts.getOriginalSource : function() { return ''; };

        if (!containerEl) {
            return null;
        }

        const state = {
            bgColor: 'original',
            edgeSoftness: 1.5,
            brightness: 100,
            contrast: 100,
            saturate: 100
        };

        containerEl.innerHTML =
            '<div class="pas-foto-panel p-3 rounded border bg-light h-100">' +
                '<div class="mb-3">' +
                    '<label class="font-weight-bold text-dark d-block mb-2" style="font-size: 0.85rem;">' +
                        '<i class="fas fa-fill-drip text-primary mr-1"></i> Ganti Background Pas Foto' +
                    '</label>' +
                    '<div class="d-flex flex-wrap align-items-center" style="gap: 6px;">' +
                        '<button type="button" class="btn btn-sm btn-outline-secondary pf-bg-btn active" data-bg="original">Asli</button>' +
                        '<button type="button" class="btn btn-sm pf-bg-btn" data-bg="#db1514" style="background-color:#db1514;color:#fff;border-color:#b91c1c;">Merah</button>' +
                        '<button type="button" class="btn btn-sm pf-bg-btn" data-bg="#0b5ed7" style="background-color:#0b5ed7;color:#fff;border-color:#0a58ca;">Biru</button>' +
                        '<button type="button" class="btn btn-sm pf-bg-btn" data-bg="#ffffff" style="background-color:#ffffff;color:#334155;border:1px solid #cbd5e1;">Putih</button>' +
                        '<label class="mb-0 d-inline-flex align-items-center px-2 py-1 rounded border bg-white" style="cursor:pointer;font-size:0.78rem;" title="Pilih warna background bebas">' +
                            '<input type="color" class="pf-custom-bg" value="#db1514" style="width:22px;height:22px;border:none;padding:0;background:transparent;cursor:pointer;">' +
                            '<span class="ml-1 text-muted">Custom</span>' +
                        '</label>' +
                    '</div>' +
                    '<div class="pf-bg-loading mt-2" style="display:none;">' +
                        '<div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.78rem;">' +
                            '<span class="text-primary font-weight-bold pf-bg-progress-text"><i class="fas fa-spinner fa-spin mr-1"></i> Memproses...</span>' +
                            '<span class="text-primary font-weight-bold pf-bg-progress-pct">0%</span>' +
                        '</div>' +
                        '<div class="progress" style="height:8px;border-radius:999px;">' +
                            '<div class="progress-bar progress-bar-striped progress-bar-animated bg-primary pf-bg-progress-bar" role="progressbar" style="width:0%;"></div>' +
                        '</div>' +
                    '</div>' +
                    '<small class="d-block text-muted mt-2" style="font-size:0.76rem;line-height:1.35;">' +
                        '<i class="fas fa-lightbulb text-warning mr-1"></i>' +
                        '<strong>Tips:</strong> Jika hasil background kurang sesuai, usahakan memakai foto dengan latar satu warna (seperti dinding polos).' +
                    '</small>' +
                    '<div class="pf-edge-wrap mt-2" style="display:none;">' +
                        '<div class="d-flex justify-content-between" style="font-size:0.78rem;">' +
                            '<span class="text-muted">Haluskan Tepi (Jilbab / Kopiah)</span>' +
                            '<span class="font-weight-bold pf-edge-val">1.5 px</span>' +
                        '</div>' +
                        '<input type="range" class="custom-range pf-edge-slider" min="0" max="4" step="0.5" value="1.5">' +
                    '</div>' +
                '</div>' +
                '<hr class="my-2">' +
                '<div class="mb-3">' +
                    '<label class="font-weight-bold text-dark d-block mb-2" style="font-size:0.85rem;">' +
                        '<i class="fas fa-sliders-h text-primary mr-1"></i> Atur Cahaya &amp; Warna' +
                    '</label>' +
                    '<div class="mb-2">' +
                        '<div class="d-flex justify-content-between" style="font-size:0.8rem;">' +
                            '<span>Kecerahan (Brightness)</span>' +
                            '<span class="font-weight-bold pf-bright-val">100%</span>' +
                        '</div>' +
                        '<input type="range" class="custom-range pf-bright-slider" min="50" max="150" step="1" value="100">' +
                    '</div>' +
                    '<div class="mb-2">' +
                        '<div class="d-flex justify-content-between" style="font-size:0.8rem;">' +
                            '<span>Kontras (Contrast)</span>' +
                            '<span class="font-weight-bold pf-contrast-val">100%</span>' +
                        '</div>' +
                        '<input type="range" class="custom-range pf-contrast-slider" min="50" max="150" step="1" value="100">' +
                    '</div>' +
                    '<div class="mb-2">' +
                        '<div class="d-flex justify-content-between" style="font-size:0.8rem;">' +
                            '<span>Saturasi Warna</span>' +
                            '<span class="font-weight-bold pf-sat-val">100%</span>' +
                        '</div>' +
                        '<input type="range" class="custom-range pf-sat-slider" min="50" max="150" step="1" value="100">' +
                    '</div>' +
                    '<div class="custom-control custom-switch mt-2">' +
                        '<input type="checkbox" class="custom-control-input pf-guide-toggle" id="' + (containerEl.id || 'pf') + '_guideToggle">' +
                        '<label class="custom-control-label text-muted" style="font-size:0.8rem;cursor:pointer;" for="' + (containerEl.id || 'pf') + '_guideToggle">' +
                            'Tampilkan Panduan Siluet Wajah 3x4' +
                        '</label>' +
                    '</div>' +
                '</div>' +
                '<button type="button" class="btn btn-outline-secondary btn-sm btn-block pf-reset-btn">' +
                    '<i class="fas fa-undo mr-1"></i> Reset Background &amp; Cahaya' +
                '</button>' +
            '</div>';

        const $panel = $(containerEl);
        const $loading = $panel.find('.pf-bg-loading');
        const $edgeWrap = $panel.find('.pf-edge-wrap');

        function applyPreview() {
            if (!modalSelector) return;
            const filterStr = 'brightness(' + state.brightness + '%) contrast(' + state.contrast + '%) saturate(' + state.saturate + '%)';
            $(modalSelector + ' .cropper-canvas img, ' + modalSelector + ' .cropper-view-box img').css('filter', filterStr);
            const showGuide = $panel.find('.pf-guide-toggle').is(':checked');
            injectCropGuide(modalSelector, showGuide);
        }

        function reset(restoreOriginalImage) {
            state.bgColor = 'original';
            state.edgeSoftness = 1.5;
            state.brightness = 100;
            state.contrast = 100;
            state.saturate = 100;

            $panel.find('.pf-bright-slider').val(100);
            $panel.find('.pf-bright-val').text('100%');
            $panel.find('.pf-contrast-slider').val(100);
            $panel.find('.pf-contrast-val').text('100%');
            $panel.find('.pf-sat-slider').val(100);
            $panel.find('.pf-sat-val').text('100%');
            $panel.find('.pf-edge-slider').val(1.5);
            $panel.find('.pf-edge-val').text('1.5 px');
            $edgeWrap.hide();
            $loading.hide();
            $panel.find('.pf-bg-btn').removeClass('active');
            $panel.find('.pf-bg-btn[data-bg="original"]').addClass('active');
            $panel.find('.pf-guide-toggle').prop('checked', false);

            const cropper = getCropper();
            const origSrc = getOriginalSource();
            if (restoreOriginalImage && cropper && origSrc) {
                replaceKeepingPosition(cropper, origSrc, applyPreview);
            } else {
                applyPreview();
            }
        }

        async function applyBg(bgColor) {
            const cropper = getCropper();
            const origSrc = getOriginalSource();
            if (!cropper || !origSrc) return;

            if (bgColor === 'original') {
                state.bgColor = 'original';
                $edgeWrap.hide();
                replaceKeepingPosition(cropper, origSrc, applyPreview);
                return;
            }

            $loading.find('.pf-bg-progress-bar').css('width', '5%');
            $loading.find('.pf-bg-progress-pct').text('5%');
            $loading.find('.pf-bg-progress-text').html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan AI...');
            $loading.show();
            $panel.find('.pf-bg-btn, .pf-custom-bg').prop('disabled', true);

            try {
                const newDataUrl = await replaceBackground(origSrc, bgColor, {
                    edgeSoftness: state.edgeSoftness,
                    onProgress: function(pct, label) {
                        $loading.find('.pf-bg-progress-bar').css('width', pct + '%');
                        $loading.find('.pf-bg-progress-pct').text(pct + '%');
                        $loading.find('.pf-bg-progress-text').html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + (label || 'Memproses...'));
                    }
                });
                state.bgColor = bgColor;
                $edgeWrap.show();
                replaceKeepingPosition(cropper, newDataUrl, applyPreview);
            } catch (err) {
                console.error('PasFotoEditor error:', err);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Gagal Memproses Background',
                        text: 'Model AI CDN gagal dimuat atau koneksi terganggu. Fitur crop 3x4 dan pengatur kecerahan tetap dapat digunakan.'
                    });
                }
                $panel.find('.pf-bg-btn').removeClass('active');
                $panel.find('.pf-bg-btn[data-bg="' + state.bgColor + '"]').addClass('active');
            } finally {
                $loading.hide();
                $panel.find('.pf-bg-btn, .pf-custom-bg').prop('disabled', false);
            }
        }

        $panel.find('.pf-bg-btn').on('click', function() {
            const bg = $(this).data('bg');
            $panel.find('.pf-bg-btn').removeClass('active');
            $(this).addClass('active');
            applyBg(bg);
        });

        $panel.find('.pf-custom-bg').on('change', function() {
            const customColor = $(this).val();
            $panel.find('.pf-bg-btn').removeClass('active');
            applyBg(customColor);
        });

        let edgeTimer = null;
        $panel.find('.pf-edge-slider').on('input', function() {
            const val = parseFloat($(this).val());
            state.edgeSoftness = val;
            $panel.find('.pf-edge-val').text(val.toFixed(1) + ' px');
            if (state.bgColor !== 'original') {
                clearTimeout(edgeTimer);
                edgeTimer = setTimeout(function() {
                    applyBg(state.bgColor);
                }, 180);
            }
        });

        $panel.find('.pf-bright-slider').on('input', function() {
            state.brightness = parseInt($(this).val(), 10) || 100;
            $panel.find('.pf-bright-val').text(state.brightness + '%');
            applyPreview();
        });

        $panel.find('.pf-contrast-slider').on('input', function() {
            state.contrast = parseInt($(this).val(), 10) || 100;
            $panel.find('.pf-contrast-val').text(state.contrast + '%');
            applyPreview();
        });

        $panel.find('.pf-sat-slider').on('input', function() {
            state.saturate = parseInt($(this).val(), 10) || 100;
            $panel.find('.pf-sat-val').text(state.saturate + '%');
            applyPreview();
        });

        $panel.find('.pf-guide-toggle').on('change', function() {
            injectCropGuide(modalSelector, $(this).is(':checked'));
        });

        $panel.find('.pf-reset-btn').on('click', function() {
            reset(true);
        });

        return {
            reset: reset,
            applyPreview: applyPreview,
            getFilters: function() { return Object.assign({}, state); },
            applyToCanvas: function(rawCanvas) { return applyFiltersToCanvas(rawCanvas, state); }
        };
    }

    window.PasFotoEditor = {
        CONFIG: CONFIG,
        replaceBackground: replaceBackground,
        applyFiltersToCanvas: applyFiltersToCanvas,
        clearCache: clearCache,
        mountStudio: mountStudio,
        injectCropGuide: injectCropGuide,
        getSilhouetteSvg: getSilhouetteSvg,
        replaceKeepingPosition: replaceKeepingPosition
    };
})(window);
