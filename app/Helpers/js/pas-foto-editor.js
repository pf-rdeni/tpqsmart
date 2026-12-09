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
        maxDimension: 1200,
        maxPreviewDimension: 600
    };

    let imglyRemoveBgFn = null;
    let imglyLoadPromise = null;
    let mediapipeSegmenter = null;
    let mediapipeLoadPromise = null;
    let cachedForeground = null; // { sourceUrl, fgCanvas, previewFgCanvas }
    let cachedOrigCanvas = null; // { sourceUrl, canvas, previewCanvas }
    const injectedStyleModals = {};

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

    function scaleCanvasToMax(sourceCanvas, maxDim) {
        const w = sourceCanvas.width;
        const h = sourceCanvas.height;
        if (w <= maxDim && h <= maxDim) {
            return sourceCanvas;
        }
        const ratio = Math.min(maxDim / w, maxDim / h);
        const nw = Math.round(w * ratio);
        const nh = Math.round(h * ratio);
        const c = document.createElement('canvas');
        c.width = nw;
        c.height = nh;
        const ctx = c.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(sourceCanvas, 0, 0, nw, nh);
        return c;
    }

    async function ensureOriginalCanvas(sourceUrl, usePreviewScale) {
        if (!cachedOrigCanvas || cachedOrigCanvas.sourceUrl !== sourceUrl) {
            const img = await loadImage(sourceUrl);
            const origCanvas = imageToScaledCanvas(img);
            cachedOrigCanvas = {
                sourceUrl: sourceUrl,
                canvas: origCanvas,
                previewCanvas: scaleCanvasToMax(origCanvas, CONFIG.maxPreviewDimension)
            };
        }
        return usePreviewScale ? cachedOrigCanvas.previewCanvas : cachedOrigCanvas.canvas;
    }

    async function renderOriginalWithFilters(sourceUrl, filters, usePreviewScale) {
        const origCanvas = await ensureOriginalCanvas(sourceUrl, usePreviewScale);
        const filtered = applyFiltersToCanvas(origCanvas, filters);
        return filtered.toDataURL('image/jpeg', usePreviewScale ? 0.88 : 0.95);
    }

    async function renderOriginalForegroundOnly(sourceUrl, filters, onProgress, usePreviewScale) {
        const origCanvas = await ensureOriginalCanvas(sourceUrl, usePreviewScale);
        const fgCanvas = await ensureForeground(sourceUrl, onProgress, usePreviewScale);
        const adjustedFg = filters ? applyFiltersToCanvas(fgCanvas, filters) : fgCanvas;

        const outCanvas = document.createElement('canvas');
        outCanvas.width = origCanvas.width;
        outCanvas.height = origCanvas.height;
        const outCtx = outCanvas.getContext('2d');
        outCtx.drawImage(origCanvas, 0, 0);
        outCtx.drawImage(adjustedFg, 0, 0, outCanvas.width, outCanvas.height);
        return outCanvas.toDataURL('image/jpeg', usePreviewScale ? 0.88 : 0.95);
    }

    async function ensureForeground(sourceUrl, onProgress, usePreviewScale) {
        if (!cachedForeground || cachedForeground.sourceUrl !== sourceUrl) {
            const origCanvas = await ensureOriginalCanvas(sourceUrl, false);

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
                fgCanvas: fgCanvas,
                previewFgCanvas: scaleCanvasToMax(fgCanvas, CONFIG.maxPreviewDimension)
            };
        }
        return usePreviewScale ? cachedForeground.previewFgCanvas : cachedForeground.fgCanvas;
    }

    /**
     * Mengganti background foto dengan warna solid (mis. merah #db1514, biru #0b5ed7, putih #ffffff).
     * Jika opts.filters diberikan, penyesuaian cahaya & warna hanya diterapkan pada layer objek depan (foreground),
     * sehingga warna background tetap murni 100%.
     */
    async function replaceBackground(sourceUrl, bgColor, options) {
        const opts = options || {};
        const edgeSoftness = typeof opts.edgeSoftness === 'number' ? opts.edgeSoftness : 0;
        const usePreviewScale = !!opts.previewScale;

        const fgCanvas = await ensureForeground(sourceUrl, opts.onProgress, usePreviewScale);
        const adjustedFg = opts.filters ? applyFiltersToCanvas(fgCanvas, opts.filters) : fgCanvas;

        const outCanvas = document.createElement('canvas');
        outCanvas.width = adjustedFg.width;
        outCanvas.height = adjustedFg.height;
        const outCtx = outCanvas.getContext('2d');

        outCtx.fillStyle = bgColor || '#ffffff';
        outCtx.fillRect(0, 0, outCanvas.width, outCanvas.height);

        if (edgeSoftness > 0 && 'filter' in outCtx) {
            outCtx.filter = 'blur(' + Math.min(1.5, edgeSoftness * 0.25) + 'px)';
        }
        outCtx.drawImage(adjustedFg, 0, 0);
        outCtx.filter = 'none';

        // Gambar ulang foreground tajam di tengah agar detail wajah & jilbab tetap 100% tajam
        outCtx.drawImage(adjustedFg, 0, 0);

        return outCanvas.toDataURL('image/jpeg', usePreviewScale ? 0.88 : 0.95);
    }

    function hasActiveFilters(filters) {
        if (!filters) return false;
        const brightness = typeof filters.brightness === 'number' ? filters.brightness : 100;
        const contrast = typeof filters.contrast === 'number' ? filters.contrast : 100;
        const saturate = typeof filters.saturate === 'number' ? filters.saturate : 100;
        const shadows = typeof filters.shadows === 'number' ? filters.shadows : 0;
        const highlights = typeof filters.highlights === 'number' ? filters.highlights : 0;
        const temperature = typeof filters.temperature === 'number' ? filters.temperature : 0;
        const sharpness = typeof filters.sharpness === 'number' ? filters.sharpness : 0;
        return brightness !== 100 || contrast !== 100 || saturate !== 100 ||
            shadows !== 0 || highlights !== 0 || temperature !== 0 || sharpness !== 0;
    }

    /**
     * Terapkan filter Basic (brightness/contrast/saturate) & Advance (shadows/highlights/temperature/sharpness)
     * ke canvas sambil mempertahankan alpha channel (untuk layer objek depan).
     */
    function applyFiltersToCanvas(sourceCanvas, filters) {
        const f = filters || {};
        const brightness = typeof f.brightness === 'number' ? f.brightness : 100;
        const contrast = typeof f.contrast === 'number' ? f.contrast : 100;
        const saturate = typeof f.saturate === 'number' ? f.saturate : 100;
        const shadows = typeof f.shadows === 'number' ? f.shadows : 0;
        const highlights = typeof f.highlights === 'number' ? f.highlights : 0;
        const temperature = typeof f.temperature === 'number' ? f.temperature : 0;
        const sharpness = typeof f.sharpness === 'number' ? f.sharpness : 0;

        if (!hasActiveFilters(f)) {
            return sourceCanvas;
        }

        const w = sourceCanvas.width;
        const h = sourceCanvas.height;
        const outCanvas = document.createElement('canvas');
        outCanvas.width = w;
        outCanvas.height = h;
        const ctx = outCanvas.getContext('2d');

        const onlyBasic = shadows === 0 && highlights === 0 && temperature === 0 && sharpness === 0;
        if (onlyBasic && 'filter' in ctx) {
            ctx.filter = 'brightness(' + brightness + '%) contrast(' + contrast + '%) saturate(' + saturate + '%)';
            ctx.drawImage(sourceCanvas, 0, 0);
            ctx.filter = 'none';
            return outCanvas;
        }

        ctx.drawImage(sourceCanvas, 0, 0);
        const imgData = ctx.getImageData(0, 0, w, h);
        const d = imgData.data;
        const bFactor = brightness / 100;
        const cFactor = contrast / 100;
        const sFactor = saturate / 100;
        const tempShift = temperature * 0.75;
        const shadowAmt = shadows * 0.9;
        const highlightAmt = highlights * 0.85;

        for (let i = 0; i < d.length; i += 4) {
            if (d[i + 3] === 0) continue; // Lewati piksel background transparan

            let r = d[i] * bFactor;
            let g = d[i + 1] * bFactor;
            let b = d[i + 2] * bFactor;

            // Kontras
            r = (r - 128) * cFactor + 128;
            g = (g - 128) * cFactor + 128;
            b = (b - 128) * cFactor + 128;

            // Suhu warna (Warm / Cool)
            if (tempShift !== 0) {
                r += tempShift;
                b -= tempShift;
            }

            // Shadows & Highlights berdasarkan luminansi
            if (shadowAmt !== 0 || highlightAmt !== 0) {
                const lum = Math.max(0, Math.min(1, (0.299 * r + 0.587 * g + 0.114 * b) / 255));
                let delta = 0;
                if (shadowAmt !== 0 && lum < 0.65) {
                    const weight = (1 - lum / 0.65);
                    delta += shadowAmt * weight * weight;
                }
                if (highlightAmt !== 0 && lum > 0.35) {
                    const weight = (lum - 0.35) / 0.65;
                    delta += highlightAmt * weight * weight;
                }
                r += delta;
                g += delta;
                b += delta;
            }

            // Saturasi
            if (sFactor !== 1) {
                const gray = 0.299 * r + 0.587 * g + 0.114 * b;
                r = gray + (r - gray) * sFactor;
                g = gray + (g - gray) * sFactor;
                b = gray + (b - gray) * sFactor;
            }

            d[i] = Math.max(0, Math.min(255, r));
            d[i + 1] = Math.max(0, Math.min(255, g));
            d[i + 2] = Math.max(0, Math.min(255, b));
        }

        // Ketajaman (3x3 unsharp mask) hanya pada piksel non-transparan
        if (sharpness > 0) {
            const amount = (sharpness / 100) * 0.85;
            const copy = new Uint8ClampedArray(d);
            const rowStride = w * 4;
            for (let y = 1; y < h - 1; y++) {
                for (let x = 1; x < w - 1; x++) {
                    const idx = y * rowStride + x * 4;
                    if (copy[idx + 3] === 0) continue;
                    for (let c = 0; c < 3; c++) {
                        const center = copy[idx + c];
                        const avg = (
                            copy[idx - 4 + c] +
                            copy[idx + 4 + c] +
                            copy[idx - rowStride + c] +
                            copy[idx + rowStride + c]
                        ) * 0.25;
                        const sharpened = center + (center - avg) * amount;
                        d[idx + c] = Math.max(0, Math.min(255, sharpened));
                    }
                }
            }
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
        cachedOrigCanvas = null;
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
     * Memperbarui src gambar CropperJS secara langsung (in-place) tanpa memanggil cropper.replace(),
     * sehingga viewer tidak berkedip atau bergerak zoom-in/zoom-out saat slider digeser.
     */
    function updateCropperImageInPlace(cropper, modalSelector, url, onDone) {
        if (!cropper || !url) return;
        if (cropper.element) {
            cropper.element.onload = null;
            cropper.element.src = url;
        }
        if (cropper.image) {
            cropper.image.onload = null;
            cropper.image.src = url;
        }
        if (modalSelector) {
            $(modalSelector + ' .cropper-canvas img, ' + modalSelector + ' .cropper-view-box img').each(function() {
                this.onload = null;
                this.src = url;
            });
        }
        if (typeof onDone === 'function') {
            onDone();
        }
    }

    function injectStudioStyles(modalSelector) {
        if (!modalSelector || injectedStyleModals[modalSelector]) return;
        injectedStyleModals[modalSelector] = true;

        const css =
            '.pf-bg-btn.active { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2563eb; font-weight: 700; }\n' +
            modalSelector + ' .modal-body { overflow-y: auto; -webkit-overflow-scrolling: touch; overscroll-behavior: contain; }\n' +
            '@media (max-width: 767.98px) {\n' +
            '  ' + modalSelector + ' .modal-dialog { margin: 8px; max-width: calc(100% - 16px); height: calc(100vh - 16px); height: calc(100dvh - 16px); max-height: calc(100vh - 16px); max-height: calc(100dvh - 16px); }\n' +
            '  ' + modalSelector + ' .modal-content { height: 100%; max-height: 100%; display: flex; flex-direction: column; overflow: hidden; }\n' +
            '  ' + modalSelector + ' .modal-header, ' + modalSelector + ' .modal-footer { flex: 0 0 auto; background-color: #fff; z-index: 10; }\n' +
            '  ' + modalSelector + ' .modal-header { background-color: #007bff; }\n' +
            '  ' + modalSelector + ' .modal-body { flex: 1 1 auto; min-height: 0; overflow: hidden; display: flex; flex-direction: column; padding: 0.65rem; }\n' +
            '  ' + modalSelector + ' .modal-body > .alert { display: none; }\n' +
            '  ' + modalSelector + ' .modal-body > .row { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; flex-wrap: nowrap; margin-left: 0; margin-right: 0; }\n' +
            '  ' + modalSelector + ' .modal-body > .row > .col-lg-7 { flex: 0 0 auto; padding-left: 0; padding-right: 0; margin-bottom: 0.5rem !important; }\n' +
            '  ' + modalSelector + ' .modal-body > .row > .col-lg-5 { flex: 1 1 auto; min-height: 0; overflow-y: auto; -webkit-overflow-scrolling: touch; overscroll-behavior: contain; padding-left: 0; padding-right: 0; }\n' +
            '  ' + modalSelector + ' .pas-foto-panel { height: auto !important; }\n' +
            '  ' + modalSelector + ' .img-container-crop { min-height: 185px !important; max-height: 225px !important; }\n' +
            '}\n';

        const styleEl = document.createElement('style');
        styleEl.setAttribute('data-pf-studio-style', modalSelector);
        styleEl.textContent = css;
        document.head.appendChild(styleEl);
    }

    /**
     * Membuka overlay kamera live rasio 3:4 terpadu (Putar Kamera, Mirror Kamera, Siluet Wajah 3x4, Capture 1:1).
     */
    function openCameraModal(options) {
        const opts = options || {};
        const onCapture = typeof opts.onCapture === 'function' ? opts.onCapture : null;
        let facingMode = opts.defaultFacingMode || 'environment';
        let stream = null;

        function triggerNativeFallback() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.capture = facingMode === 'user' ? 'user' : 'environment';
            input.style.display = 'none';
            input.onchange = function() {
                const file = input.files && input.files[0];
                if (file && onCapture) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        onCapture(e.target.result, file, { fromCamera: false, keepSilhouette: false });
                    };
                    reader.readAsDataURL(file);
                }
                if (input.parentNode) input.parentNode.removeChild(input);
            };
            document.body.appendChild(input);
            input.click();
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            triggerNativeFallback();
            return;
        }

        const overlay = document.createElement('div');
        overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,0.94);z-index:10050;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:16px;';
        overlay.innerHTML =
            '<div style="width:100%;max-width:340px;background:#1e293b;border-radius:12px;padding:14px;box-shadow:0 20px 50px rgba(0,0,0,0.45);color:#fff;text-align:center;">' +
                '<div class="d-flex justify-content-between align-items-center mb-2">' +
                    '<span class="font-weight-bold" style="font-size:0.9rem;"><i class="fas fa-camera mr-1 text-info"></i> Kamera Pas Foto 3x4</span>' +
                    '<button type="button" class="btn btn-sm btn-link text-light p-0 pf-cam-close" style="font-size:1.1rem;">&times;</button>' +
                '</div>' +
                '<div style="position:relative;width:240px;height:320px;margin:0 auto;border-radius:8px;overflow:hidden;border:2px solid #3b82f6;background:#0f172a;">' +
                    '<video class="pf-cam-video" autoplay playsinline muted style="width:100%;height:100%;object-fit:cover;"></video>' +
                    '<div class="pf-cam-siluet" style="display:none;position:absolute;inset:0;pointer-events:none;">' + getSilhouetteSvg() + '</div>' +
                '</div>' +
                '<div class="mt-2 d-flex justify-content-center flex-wrap" style="gap:12px;">' +
                    '<div class="custom-control custom-checkbox">' +
                        '<input type="checkbox" class="custom-control-input pf-cam-siluet-chk" id="pfCamSiluetChk">' +
                        '<label class="custom-control-label text-light" style="font-size:0.78rem;cursor:pointer;" for="pfCamSiluetChk">Siluet Wajah 3x4</label>' +
                    '</div>' +
                    '<div class="custom-control custom-checkbox">' +
                        '<input type="checkbox" class="custom-control-input pf-cam-mirror-chk" id="pfCamMirrorChk">' +
                        '<label class="custom-control-label text-light" style="font-size:0.78rem;cursor:pointer;" for="pfCamMirrorChk">Mirror Kamera</label>' +
                    '</div>' +
                '</div>' +
                '<div class="mt-3 d-flex justify-content-center flex-wrap" style="gap:8px;">' +
                    '<button type="button" class="btn btn-outline-light btn-sm pf-cam-switch"><i class="fas fa-sync-alt mr-1"></i> Putar</button>' +
                    '<button type="button" class="btn btn-success btn-sm font-weight-bold px-3 pf-cam-capture"><i class="fas fa-camera mr-1"></i> Ambil Foto</button>' +
                    '<button type="button" class="btn btn-outline-danger btn-sm pf-cam-close"><i class="fas fa-times mr-1"></i> Tutup</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(overlay);
        const videoEl = overlay.querySelector('.pf-cam-video');
        const siluetEl = overlay.querySelector('.pf-cam-siluet');
        const siluetChk = overlay.querySelector('.pf-cam-siluet-chk');
        const mirrorChk = overlay.querySelector('.pf-cam-mirror-chk');

        function stopStream() {
            if (stream) {
                stream.getTracks().forEach(function(t) { t.stop(); });
                stream = null;
            }
            if (videoEl) videoEl.srcObject = null;
        }

        function closeOverlay() {
            stopStream();
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }

        function applyMirrorStyle() {
            videoEl.style.transform = mirrorChk.checked ? 'scaleX(-1)' : 'none';
        }

        async function startStream(mode) {
            stopStream();
            facingMode = mode;
            mirrorChk.checked = (facingMode === 'user');
            applyMirrorStyle();
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: facingMode, width: { ideal: 1280 }, height: { ideal: 960 } },
                    audio: false
                });
                videoEl.srcObject = stream;
            } catch (err) {
                if (facingMode === 'environment') {
                    startStream('user');
                } else {
                    closeOverlay();
                    triggerNativeFallback();
                }
            }
        }

        siluetChk.addEventListener('change', function() {
            siluetEl.style.display = siluetChk.checked ? 'block' : 'none';
        });
        mirrorChk.addEventListener('change', applyMirrorStyle);
        overlay.querySelector('.pf-cam-switch').addEventListener('click', function() {
            startStream(facingMode === 'environment' ? 'user' : 'environment');
        });
        overlay.querySelectorAll('.pf-cam-close').forEach(function(btn) {
            btn.addEventListener('click', closeOverlay);
        });
        overlay.querySelector('.pf-cam-capture').addEventListener('click', function() {
            if (!videoEl.videoWidth || !videoEl.videoHeight) return;
            const vw = videoEl.videoWidth;
            const vh = videoEl.videoHeight;
            const targetRatio = 3 / 4;
            let sx = 0, sy = 0, sw = vw, sh = vh;
            if (vw / vh > targetRatio) {
                sh = vh;
                sw = Math.round(vh * targetRatio);
                sx = Math.round((vw - sw) / 2);
            } else {
                sw = vw;
                sh = Math.round(vw / targetRatio);
                sy = Math.round((vh - sh) / 2);
            }
            const outW = Math.max(600, sw);
            const outH = Math.round(outW / targetRatio);
            const canvas = document.createElement('canvas');
            canvas.width = outW;
            canvas.height = outH;
            const ctx = canvas.getContext('2d');
            if (mirrorChk.checked) {
                ctx.translate(outW, 0);
                ctx.scale(-1, 1);
            }
            ctx.drawImage(videoEl, sx, sy, sw, sh, 0, 0, outW, outH);

            const keepSiluet = siluetChk.checked;
            const dataUrl = canvas.toDataURL('image/jpeg', 0.94);
            canvas.toBlob(function(blob) {
                const file = blob ? new File([blob], 'camera-photo.jpg', { type: 'image/jpeg' }) : null;
                closeOverlay();
                if (onCapture) {
                    onCapture(dataUrl, file, { fromCamera: true, keepSilhouette: keepSiluet });
                }
            }, 'image/jpeg', 0.94);
        });

        startStream(facingMode);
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
        injectStudioStyles(modalSelector);

        const state = {
            bgColor: 'original',
            edgeSoftness: 1.5,
            foregroundOnly: false,
            brightness: 100,
            contrast: 100,
            saturate: 100,
            shadows: 0,
            highlights: 0,
            temperature: 0,
            sharpness: 0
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
                    '<div class="d-flex justify-content-between align-items-center mb-2">' +
                        '<label class="font-weight-bold text-dark mb-0" style="font-size:0.85rem;">' +
                            '<i class="fas fa-sliders-h text-primary mr-1"></i> Atur Cahaya &amp; Warna' +
                        '</label>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary pf-adv-toggle-btn" title="Pengaturan Warna Lanjutan (Advance)">' +
                            '<i class="fas fa-cog"></i> Advance' +
                        '</button>' +
                    '</div>' +
                    '<div class="custom-control custom-checkbox mb-1">' +
                        '<input type="checkbox" class="custom-control-input pf-fg-only-toggle" id="' + (containerEl.id || 'pf') + '_fgOnlyToggle">' +
                        '<label class="custom-control-label font-weight-semibold text-dark" style="font-size:0.78rem;cursor:pointer;" for="' + (containerEl.id || 'pf') + '_fgOnlyToggle">' +
                            'Hanya Objek Depan (Background Tetap)' +
                        '</label>' +
                    '</div>' +
                    '<small class="d-block pf-layer-badge mb-2" style="font-size:0.73rem;line-height:1.3;"></small>' +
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
                    '<div class="pf-advance-panel mt-2 p-2 rounded border bg-white" style="display:none;">' +
                        '<div class="d-flex flex-wrap mb-2" style="gap:4px;">' +
                            '<button type="button" class="btn btn-xs btn-outline-primary pf-preset-btn" data-preset="bright-face">Cerahkan Wajah</button>' +
                            '<button type="button" class="btn btn-xs btn-outline-success pf-preset-btn" data-preset="natural-skin">Kulit Natural</button>' +
                            '<button type="button" class="btn btn-xs btn-outline-info pf-preset-btn" data-preset="crisp-hijab">Jilbab Putih Bersih</button>' +
                        '</div>' +
                        '<div class="mb-2">' +
                            '<div class="d-flex justify-content-between" style="font-size:0.76rem;">' +
                                '<span>Bayangan (Shadows)</span>' +
                                '<span class="font-weight-bold pf-shadow-val">0</span>' +
                            '</div>' +
                            '<input type="range" class="custom-range pf-shadow-slider" min="-50" max="50" step="1" value="0">' +
                        '</div>' +
                        '<div class="mb-2">' +
                            '<div class="d-flex justify-content-between" style="font-size:0.76rem;">' +
                                '<span>Sorotan (Highlights)</span>' +
                                '<span class="font-weight-bold pf-highlight-val">0</span>' +
                            '</div>' +
                            '<input type="range" class="custom-range pf-highlight-slider" min="-50" max="50" step="1" value="0">' +
                        '</div>' +
                        '<div class="mb-2">' +
                            '<div class="d-flex justify-content-between" style="font-size:0.76rem;">' +
                                '<span>Suhu Warna (Cool / Warm)</span>' +
                                '<span class="font-weight-bold pf-temp-val">0</span>' +
                            '</div>' +
                            '<input type="range" class="custom-range pf-temp-slider" min="-50" max="50" step="1" value="0">' +
                        '</div>' +
                        '<div class="mb-1">' +
                            '<div class="d-flex justify-content-between" style="font-size:0.76rem;">' +
                                '<span>Ketajaman (Sharpness)</span>' +
                                '<span class="font-weight-bold pf-sharp-val">0%</span>' +
                            '</div>' +
                            '<input type="range" class="custom-range pf-sharp-slider" min="0" max="100" step="5" value="0">' +
                        '</div>' +
                    '</div>' +
                    '<div class="custom-control custom-checkbox mt-2">' +
                        '<input type="checkbox" class="custom-control-input pf-guide-toggle" id="' + (containerEl.id || 'pf') + '_guideToggle">' +
                        '<label class="custom-control-label text-muted" style="font-size:0.8rem;cursor:pointer;" for="' + (containerEl.id || 'pf') + '_guideToggle">' +
                            'Tampilkan Panduan Siluet Wajah 3x4' +
                        '</label>' +
                    '</div>' +
                '</div>' +
                '<div class="d-flex" style="gap:6px;">' +
                    '<button type="button" class="btn btn-outline-info btn-sm flex-fill pf-compare-btn" title="Tekan dan tahan untuk melihat foto asli sebelum diedit">' +
                        '<i class="fas fa-eye mr-1"></i> Tahan: Asli' +
                    '</button>' +
                    '<button type="button" class="btn btn-outline-secondary btn-sm flex-fill pf-reset-btn">' +
                        '<i class="fas fa-undo mr-1"></i> Reset' +
                    '</button>' +
                '</div>' +
            '</div>';

        const $panel = $(containerEl);
        const $loading = $panel.find('.pf-bg-loading');
        const $edgeWrap = $panel.find('.pf-edge-wrap');
        const $layerBadge = $panel.find('.pf-layer-badge');
        let layerRenderTimer = null;
        let originalCanvasPreviewActive = false;
        let lastEditedDataUrl = '';

        function syncSliderDisplays() {
            $panel.find('.pf-bright-slider').val(state.brightness);
            $panel.find('.pf-bright-val').text(state.brightness + '%');
            $panel.find('.pf-contrast-slider').val(state.contrast);
            $panel.find('.pf-contrast-val').text(state.contrast + '%');
            $panel.find('.pf-sat-slider').val(state.saturate);
            $panel.find('.pf-sat-val').text(state.saturate + '%');
            $panel.find('.pf-shadow-slider').val(state.shadows);
            $panel.find('.pf-shadow-val').text((state.shadows > 0 ? '+' : '') + state.shadows);
            $panel.find('.pf-highlight-slider').val(state.highlights);
            $panel.find('.pf-highlight-val').text((state.highlights > 0 ? '+' : '') + state.highlights);
            $panel.find('.pf-temp-slider').val(state.temperature);
            $panel.find('.pf-temp-val').text((state.temperature > 0 ? '+' : '') + state.temperature);
            $panel.find('.pf-sharp-slider').val(state.sharpness);
            $panel.find('.pf-sharp-val').text(state.sharpness + '%');
        }

        function hasAdvanceFilters() {
            return state.shadows !== 0 || state.highlights !== 0 || state.temperature !== 0 || state.sharpness !== 0;
        }

        function updateLayerBadge() {
            if (state.foregroundOnly) {
                $layerBadge
                    .removeClass('text-muted')
                    .addClass('text-success')
                    .html('<i class="fas fa-layer-group mr-1"></i><strong>Mode Objek Depan:</strong> perubahan cahaya/warna hanya pada wajah &amp; baju, background tidak ikut berubah.');
            } else {
                $layerBadge
                    .removeClass('text-success')
                    .addClass('text-muted')
                    .html('<i class="fas fa-image mr-1"></i><strong>Mode Seluruh Foto:</strong> perubahan cahaya/warna berlaku ke objek dan background.');
            }
        }

        function applyPreview() {
            if (!modalSelector) return;
            const $imgs = $(modalSelector + ' .cropper-canvas img, ' + modalSelector + ' .cropper-view-box img');
            if (state.foregroundOnly || originalCanvasPreviewActive) {
                // Filter sudah diterapkan langsung ke gambar canvas (tanpa CSS filter ganda)
                $imgs.css('filter', 'none');
            } else {
                const filterStr = 'brightness(' + state.brightness + '%) contrast(' + state.contrast + '%) saturate(' + state.saturate + '%)';
                $imgs.css('filter', filterStr);
            }
            updateLayerBadge();
            const showGuide = $panel.find('.pf-guide-toggle').is(':checked');
            injectCropGuide(modalSelector, showGuide);
        }

        function scheduleForegroundLayerRefresh(usePreviewScale) {
            const cropper = getCropper();
            const origSrc = getOriginalSource();
            const isPreview = !!usePreviewScale;

            if (state.foregroundOnly) {
                clearTimeout(layerRenderTimer);
                layerRenderTimer = setTimeout(async function() {
                    if (!cropper || !origSrc) return;
                    const needsAiProgress = !cachedForeground || cachedForeground.sourceUrl !== origSrc;
                    if (needsAiProgress) {
                        $loading.find('.pf-bg-progress-bar').css('width', '5%');
                        $loading.find('.pf-bg-progress-pct').text('5%');
                        $loading.find('.pf-bg-progress-text').html('<i class="fas fa-spinner fa-spin mr-1"></i> Memisahkan objek depan...');
                        $loading.show();
                    }
                    try {
                        const onProg = needsAiProgress ? function(pct, label) {
                            $loading.find('.pf-bg-progress-bar').css('width', pct + '%');
                            $loading.find('.pf-bg-progress-pct').text(pct + '%');
                            $loading.find('.pf-bg-progress-text').html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + (label || 'Memproses...'));
                        } : null;

                        let newDataUrl;
                        if (state.bgColor !== 'original') {
                            newDataUrl = await replaceBackground(origSrc, state.bgColor, {
                                edgeSoftness: state.edgeSoftness,
                                filters: state,
                                previewScale: isPreview,
                                onProgress: onProg
                            });
                            lastEditedDataUrl = newDataUrl;
                            updateCropperImageInPlace(cropper, modalSelector, newDataUrl, applyPreview);
                        } else {
                            newDataUrl = await renderOriginalForegroundOnly(origSrc, state, onProg, isPreview);
                            lastEditedDataUrl = newDataUrl;
                            if (!originalCanvasPreviewActive) {
                                originalCanvasPreviewActive = true;
                                replaceKeepingPosition(cropper, newDataUrl, applyPreview);
                            } else {
                                updateCropperImageInPlace(cropper, modalSelector, newDataUrl, applyPreview);
                            }
                        }
                    } catch (e) {
                        console.warn('Foreground layer refresh warning:', e);
                    } finally {
                        if (needsAiProgress) {
                            $loading.hide();
                        }
                    }
                }, isPreview ? 50 : 20);
                return;
            }

            // Mode Seluruh Foto (foregroundOnly = false)
            if (state.bgColor === 'original') {
                const useAdvanceCanvas = hasAdvanceFilters();
                if (!useAdvanceCanvas && !originalCanvasPreviewActive) {
                    lastEditedDataUrl = '';
                    applyPreview();
                    return;
                }

                clearTimeout(layerRenderTimer);
                layerRenderTimer = setTimeout(async function() {
                    if (!cropper || !origSrc) return;
                    try {
                        if (!useAdvanceCanvas && originalCanvasPreviewActive) {
                            originalCanvasPreviewActive = false;
                            lastEditedDataUrl = '';
                            replaceKeepingPosition(cropper, origSrc, applyPreview);
                            return;
                        }
                        const newDataUrl = await renderOriginalWithFilters(origSrc, state, isPreview);
                        lastEditedDataUrl = newDataUrl;
                        if (!originalCanvasPreviewActive) {
                            originalCanvasPreviewActive = true;
                            replaceKeepingPosition(cropper, newDataUrl, applyPreview);
                        } else {
                            updateCropperImageInPlace(cropper, modalSelector, newDataUrl, applyPreview);
                        }
                    } catch (e) {
                        console.warn('Original filter preview warning:', e);
                    }
                }, isPreview ? 50 : 20);
                return;
            }

            // bgColor !== 'original' dan foregroundOnly === false -> filter berlaku ke seluruh foto (termasuk background baru)
            clearTimeout(layerRenderTimer);
            layerRenderTimer = setTimeout(async function() {
                if (!cropper || !origSrc) return;
                try {
                    const baseDataUrl = await replaceBackground(origSrc, state.bgColor, {
                        edgeSoftness: state.edgeSoftness,
                        previewScale: isPreview
                    });
                    if (hasAdvanceFilters()) {
                        const tmpImg = await loadImage(baseDataUrl);
                        const tmpCanvas = imageToScaledCanvas(tmpImg);
                        const filtered = applyFiltersToCanvas(tmpCanvas, state);
                        originalCanvasPreviewActive = true;
                        lastEditedDataUrl = filtered.toDataURL('image/jpeg', isPreview ? 0.88 : 0.95);
                        updateCropperImageInPlace(cropper, modalSelector, lastEditedDataUrl, applyPreview);
                    } else {
                        originalCanvasPreviewActive = false;
                        lastEditedDataUrl = baseDataUrl;
                        updateCropperImageInPlace(cropper, modalSelector, baseDataUrl, applyPreview);
                    }
                } catch (e) {
                    console.warn('Layer refresh warning:', e);
                }
            }, isPreview ? 50 : 20);
        }

        function reset(restoreOriginalImage) {
            originalCanvasPreviewActive = false;
            lastEditedDataUrl = '';
            state.bgColor = 'original';
            state.edgeSoftness = 1.5;
            state.foregroundOnly = false;
            state.brightness = 100;
            state.contrast = 100;
            state.saturate = 100;
            state.shadows = 0;
            state.highlights = 0;
            state.temperature = 0;
            state.sharpness = 0;

            syncSliderDisplays();
            $panel.find('.pf-edge-slider').val(1.5);
            $panel.find('.pf-edge-val').text('1.5 px');
            $edgeWrap.hide();
            $loading.hide();
            $panel.find('.pf-bg-btn').removeClass('active');
            $panel.find('.pf-bg-btn[data-bg="original"]').addClass('active');
            $panel.find('.pf-guide-toggle').prop('checked', false);
            $panel.find('.pf-fg-only-toggle').prop('checked', false);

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
                if (state.foregroundOnly) {
                    originalCanvasPreviewActive = true;
                    const newDataUrl = await renderOriginalForegroundOnly(origSrc, state);
                    replaceKeepingPosition(cropper, newDataUrl, applyPreview);
                } else if (hasAdvanceFilters()) {
                    originalCanvasPreviewActive = true;
                    const newDataUrl = await renderOriginalWithFilters(origSrc, state);
                    replaceKeepingPosition(cropper, newDataUrl, applyPreview);
                } else {
                    originalCanvasPreviewActive = false;
                    replaceKeepingPosition(cropper, origSrc, applyPreview);
                }
                return;
            }

            $loading.find('.pf-bg-progress-bar').css('width', '5%');
            $loading.find('.pf-bg-progress-pct').text('5%');
            $loading.find('.pf-bg-progress-text').html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan AI...');
            $loading.show();
            $panel.find('.pf-bg-btn, .pf-custom-bg').prop('disabled', true);

            try {
                // Otomatis aktifkan mode Objek Depan saat ganti background agar warna background baru tetap murni
                state.foregroundOnly = true;
                $panel.find('.pf-fg-only-toggle').prop('checked', true);

                const newDataUrl = await replaceBackground(origSrc, bgColor, {
                    edgeSoftness: state.edgeSoftness,
                    filters: state.foregroundOnly ? state : null,
                    onProgress: function(pct, label) {
                        $loading.find('.pf-bg-progress-bar').css('width', pct + '%');
                        $loading.find('.pf-bg-progress-pct').text(pct + '%');
                        $loading.find('.pf-bg-progress-text').html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + (label || 'Memproses...'));
                    }
                });
                const wasOriginal = (state.bgColor === 'original' && !originalCanvasPreviewActive);
                originalCanvasPreviewActive = false;
                state.bgColor = bgColor;
                lastEditedDataUrl = newDataUrl;
                $edgeWrap.show();
                if (wasOriginal) {
                    replaceKeepingPosition(cropper, newDataUrl, applyPreview);
                } else {
                    // Dimensi sudah sama dengan layer foreground sebelumnya -> update in-place tanpa kedipan zoom
                    updateCropperImageInPlace(cropper, modalSelector, newDataUrl, applyPreview);
                }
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

        $panel.find('.pf-adv-toggle-btn').on('click', function() {
            $panel.find('.pf-advance-panel').slideToggle(150);
            $(this).toggleClass('active');
        });

        $panel.find('.pf-preset-btn').on('click', function() {
            const preset = $(this).data('preset');
            if (preset === 'bright-face') {
                state.brightness = 112; state.contrast = 106; state.saturate = 102;
                state.shadows = 25; state.highlights = -5; state.temperature = 4; state.sharpness = 20;
            } else if (preset === 'natural-skin') {
                state.brightness = 105; state.contrast = 104; state.saturate = 108;
                state.shadows = 15; state.highlights = 0; state.temperature = 10; state.sharpness = 15;
            } else if (preset === 'crisp-hijab') {
                state.brightness = 108; state.contrast = 110; state.saturate = 100;
                state.shadows = 15; state.highlights = -18; state.temperature = -4; state.sharpness = 25;
            }
            syncSliderDisplays();
            scheduleForegroundLayerRefresh();
        });

        $panel.find('.pf-bright-slider').on('input change', function(e) {
            state.brightness = parseInt($(this).val(), 10) || 100;
            $panel.find('.pf-bright-val').text(state.brightness + '%');
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-contrast-slider').on('input change', function(e) {
            state.contrast = parseInt($(this).val(), 10) || 100;
            $panel.find('.pf-contrast-val').text(state.contrast + '%');
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-sat-slider').on('input change', function(e) {
            state.saturate = parseInt($(this).val(), 10) || 100;
            $panel.find('.pf-sat-val').text(state.saturate + '%');
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-shadow-slider').on('input change', function(e) {
            state.shadows = parseInt($(this).val(), 10) || 0;
            $panel.find('.pf-shadow-val').text((state.shadows > 0 ? '+' : '') + state.shadows);
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-highlight-slider').on('input change', function(e) {
            state.highlights = parseInt($(this).val(), 10) || 0;
            $panel.find('.pf-highlight-val').text((state.highlights > 0 ? '+' : '') + state.highlights);
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-temp-slider').on('input change', function(e) {
            state.temperature = parseInt($(this).val(), 10) || 0;
            $panel.find('.pf-temp-val').text((state.temperature > 0 ? '+' : '') + state.temperature);
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-sharp-slider').on('input change', function(e) {
            state.sharpness = parseInt($(this).val(), 10) || 0;
            $panel.find('.pf-sharp-val').text(state.sharpness + '%');
            scheduleForegroundLayerRefresh(e.type === 'input');
        });

        $panel.find('.pf-compare-btn').on('mousedown touchstart', function(e) {
            e.preventDefault();
            const cropper = getCropper();
            const origSrc = getOriginalSource();
            if (!cropper || !origSrc) return;
            $(modalSelector + ' .cropper-canvas img, ' + modalSelector + ' .cropper-view-box img').css('filter', 'none');
            if (lastEditedDataUrl) {
                updateCropperImageInPlace(cropper, modalSelector, origSrc);
            }
        }).on('mouseup mouseleave touchend touchcancel', function() {
            const cropper = getCropper();
            if (!cropper) return;
            if (lastEditedDataUrl) {
                updateCropperImageInPlace(cropper, modalSelector, lastEditedDataUrl, applyPreview);
            } else {
                applyPreview();
            }
        });

        $panel.find('.pf-fg-only-toggle').on('change', function() {
            state.foregroundOnly = $(this).is(':checked');
            scheduleForegroundLayerRefresh();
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
            applyToCanvas: function(rawCanvas) {
                // Jika mode Objek Depan aktif atau preview canvas Advance aktif, filter sudah diterapkan ke gambar
                if (state.foregroundOnly || originalCanvasPreviewActive) {
                    return rawCanvas;
                }
                return applyFiltersToCanvas(rawCanvas, state);
            }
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
        replaceKeepingPosition: replaceKeepingPosition,
        openCameraModal: openCameraModal
    };
})(window);
