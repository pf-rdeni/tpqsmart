<!-- Modal Export Gambar 9:16 -->
<div class="modal fade" id="modalExportGambar" tabindex="-1" role="dialog" aria-labelledby="modalExportGambarLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white py-2">
                <h5 class="modal-title" id="modalExportGambarLabel">
                    <i class="fas fa-mobile-alt mr-2"></i>Export Gambar Jadwal Munaqosah (9:16 WhatsApp)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="row">
                    <!-- Panel Kiri: Pengaturan -->
                    <div class="col-lg-5 mb-3 mb-lg-0">
                        <!-- 1. Pilih Tema -->
                        <div class="mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted d-block mb-2">
                                1. Pilih Tema Desain
                            </label>
                            <div class="row no-gutters" id="exportThemeSelector">
                                <div class="col-4 pr-1">
                                    <div class="export-theme-card active" data-theme="emerald">
                                        <div class="theme-swatch theme-swatch-emerald"></div>
                                        <div class="theme-name">Emerald</div>
                                    </div>
                                </div>
                                <div class="col-4 px-1">
                                    <div class="export-theme-card" data-theme="glass">
                                        <div class="theme-swatch theme-swatch-glass"></div>
                                        <div class="theme-name">Glass Story</div>
                                    </div>
                                </div>
                                <div class="col-4 pl-1">
                                    <div class="export-theme-card" data-theme="editorial">
                                        <div class="theme-swatch theme-swatch-editorial"></div>
                                        <div class="theme-name">Editorial</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Mode Pembagian Gambar -->
                        <div class="mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted d-block mb-2">
                                2. Mode Tampilan Gambar
                            </label>
                            <div class="btn-group btn-group-toggle w-100" data-toggle="buttons" id="exportModeGroup">
                                <label class="btn btn-outline-primary btn-sm active">
                                    <input type="radio" name="exportMode" value="all" checked> Keseluruhan
                                </label>
                                <label class="btn btn-outline-primary btn-sm">
                                    <input type="radio" name="exportMode" value="day"> Per Hari
                                </label>
                                <label class="btn btn-outline-primary btn-sm">
                                    <input type="radio" name="exportMode" value="group"> Per Grup
                                </label>
                                <label class="btn btn-outline-primary btn-sm">
                                    <input type="radio" name="exportMode" value="custom"> Custom
                                </label>
                            </div>
                            <small class="form-text text-muted" id="exportModeHint">
                                Semua jadwal otomatis dibagi ke beberapa halaman 9:16 jika penuh.
                            </small>
                        </div>

                        <!-- 2b. Seleksi Grup Custom (muncul di mode Custom) -->
                        <div class="mb-3" id="exportCustomGroupWrapper" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="font-weight-bold small text-uppercase text-muted mb-0">
                                    Pilih Grup / Sesi (<span id="customGroupSelectedCount">0</span>/<span id="customGroupTotalCount">0</span>)
                                </label>
                                <div>
                                    <button type="button" class="btn btn-link btn-xs p-0 mr-2" id="btnSelectAllCustomGroups">Pilih Semua</button>
                                    <button type="button" class="btn btn-link btn-xs p-0 text-danger" id="btnUnselectAllCustomGroups">Reset</button>
                                </div>
                            </div>
                            <div id="exportCustomGroupChecklist" class="border rounded p-2 bg-light" style="max-height: 150px; overflow-y: auto;">
                                <!-- Diisi dinamis oleh JS -->
                            </div>
                        </div>

                        <!-- 3. Seleksi Slide -->
                        <div class="mb-3" id="exportSlideSelectionWrapper">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="font-weight-bold small text-uppercase text-muted mb-0">
                                    3. Pilih Slide (<span id="exportSelectedCount">0</span>/<span id="exportTotalCount">0</span>)
                                </label>
                                <div>
                                    <button type="button" class="btn btn-link btn-xs p-0 mr-2" id="btnSelectAllSlides">Pilih Semua</button>
                                    <button type="button" class="btn btn-link btn-xs p-0 text-danger" id="btnUnselectAllSlides">Reset</button>
                                </div>
                            </div>
                            <div id="exportSlideChecklist" class="border rounded p-2 bg-light" style="max-height: 185px; overflow-y: auto;">
                                <!-- Diisi dinamis oleh JS -->
                            </div>
                        </div>

                        <!-- 4. Format & Opsi -->
                        <div class="mb-2">
                            <label class="font-weight-bold small text-uppercase text-muted d-block mb-2">
                                4. Format & Opsi Tambahan
                            </label>
                            <div class="d-flex align-items-center mb-2">
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="fmtJpg" name="exportFormat" class="custom-control-input" value="jpg" checked>
                                    <label class="custom-control-label small" for="fmtJpg"><strong>JPG</strong> (Ringan untuk WA)</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="fmtPng" name="exportFormat" class="custom-control-input" value="png">
                                    <label class="custom-control-label small" for="fmtPng"><strong>PNG</strong> (Paling Tajam)</label>
                                </div>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="optShowSummary" checked>
                                <label class="custom-control-label small" for="optShowSummary">Tampilkan Sub Total & Grand Total</label>
                            </div>
                            <div class="custom-control custom-checkbox mt-1">
                                <input type="checkbox" class="custom-control-input" id="optShowNotice" checked>
                                <label class="custom-control-label small" for="optShowNotice">Tampilkan Catatan Hadir 10-20 Menit Sebelum Jadwal</label>
                            </div>
                        </div>
                    </div>

                    <!-- Panel Kanan: Live Preview 9:16 -->
                    <div class="col-lg-7">
                        <div class="d-flex flex-column align-items-center bg-dark rounded p-3">
                            <div class="d-flex justify-content-between align-items-center w-100 text-white-50 small mb-2">
                                <span><i class="fas fa-eye mr-1"></i> Preview 9:16 (1080 × 1920 px)</span>
                                <span id="previewSlideTitle" class="text-white font-weight-bold"></span>
                            </div>

                            <!-- Frame Preview Terskala -->
                            <div id="previewStageViewport" class="shadow-lg" style="width: 288px; height: 512px; overflow: hidden; border-radius: 14px; background: #fff; position: relative;">
                                <div id="previewPosterMount" style="width: 1080px; height: 1920px; transform: scale(0.266667); transform-origin: top left;"></div>
                            </div>

                            <!-- Navigasi Slide -->
                            <div class="d-flex align-items-center justify-content-center mt-2">
                                <button type="button" class="btn btn-sm btn-outline-light" id="btnPrevSlide">
                                    <i class="fas fa-chevron-left"></i> Prev
                                </button>
                                <span class="mx-3 text-white small font-weight-bold" id="previewSlideCounter">1 / 1</span>
                                <button type="button" class="btn btn-sm btn-outline-light" id="btnNextSlide">
                                    Next <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-between align-items-center py-2">
                <div class="small text-muted" id="exportProgressText">
                    Siap export gambar 9:16.
                </div>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-info btn-sm" id="btnDownloadCurrentSlide">
                        <i class="fas fa-download mr-1"></i> Download Slide Ini
                    </button>
                    <button type="button" class="btn btn-success btn-sm" id="btnDownloadSelectedSlides">
                        <i class="fas fa-images mr-1"></i> Download Terpilih (<span id="btnDownloadCount">1</span>)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stage Tersembunyi 1080x1920 untuk Capture html2canvas Resolusi Penuh -->
<div id="exportCaptureStage" style="position: fixed; left: -99999px; top: 0; width: 1080px; height: 1920px; overflow: hidden; z-index: -1;"></div>

<style>
    .export-theme-card {
        border: 2px solid #dee2e6;
        border-radius: 8px;
        padding: 6px;
        text-align: center;
        cursor: pointer;
        transition: all 0.15s ease;
        background: #fff;
    }
    .export-theme-card:hover {
        border-color: #28a745;
    }
    .export-theme-card.active {
        border-color: #28a745;
        background: #f0fdf4;
        box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.2);
    }
    .theme-swatch {
        height: 36px;
        border-radius: 5px;
        margin-bottom: 4px;
    }
    .theme-swatch-emerald {
        background: linear-gradient(135deg, #064e3b 0%, #10b981 70%, #f59e0b 100%);
    }
    .theme-swatch-glass {
        background: linear-gradient(135deg, #0f766e 0%, #0284c7 60%, #1e3a8a 100%);
    }
    .theme-swatch-editorial {
        background: linear-gradient(135deg, #fffdf7 0%, #fef3c7 55%, #dcfce7 100%);
        border: 1px solid #cbd5e1;
    }
    .theme-name {
        font-size: 11px;
        font-weight: 600;
        color: #334155;
    }
    .slide-check-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 6px;
        border-radius: 4px;
        cursor: pointer;
    }
    .slide-check-item:hover {
        background: #e9ecef;
    }
    .slide-check-item.active-preview {
        background: #d1fae5;
    }

    /* Base 9:16 Poster Container (1080 x 1920) */
    .poster-916 {
        width: 1080px;
        height: 1920px;
        box-sizing: border-box;
        position: relative;
        overflow: hidden;
        font-family: 'Segoe UI', Arial, sans-serif;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
</style>

<script>
(function() {
    let exportSlides = [];
    let currentSlideIdx = 0;
    let currentTheme = 'emerald';
    let currentMode = 'all';
    let customSelectedGroupKeys = new Set();
    let customSelectionInitialized = false;
    let isExporting = false;

    const DAY_NAMES_ID = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const MONTH_NAMES_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatTanggalId(dateStr) {
        if (!dateStr) return '-';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr;
        const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        if (isNaN(d.getTime())) return dateStr;
        return DAY_NAMES_ID[d.getDay()] + ', ' + parts[2] + ' ' + MONTH_NAMES_ID[d.getMonth()] + ' ' + parts[0];
    }

    function formatJam(jamStr) {
        return jamStr ? (jamStr + ' WIB - Selesai') : '-';
    }

    function formatTahunAjaranLabel(ta) {
        const clean = String(ta || '').trim();
        if (/^\d{8}$/.test(clean)) {
            return 'T.A ' + clean.slice(0, 4) + '/' + clean.slice(4);
        }
        return clean ? ('T.A ' + clean) : '';
    }

    function getActiveFilterMeta() {
        const tahunAjaran = $('#filterTahunAjaran').val() || '';
        const tahunAjaranLabel = formatTahunAjaranLabel(tahunAjaran);
        const typeRaw = ($('#filterTypeUjian').val() || 'munaqosah');
        const typeLabel = typeRaw === 'pra-munaqosah' ? 'PRA-MUNAQOSAH' : 'MUNAQOSAH';
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        const printedAt = pad(now.getDate()) + '/' + pad(now.getMonth() + 1) + '/' + now.getFullYear();
        return { tahunAjaran, tahunAjaranLabel, typeRaw, typeLabel, printedAt };
    }

    function getGroupKey(g, idx) {
        return (g.GroupPeserta || ('G' + idx)) + '|' + (g.Tanggal || '') + '|' + (g.Jam || '') + '|' + idx;
    }

    function summarizeGroups(groups) {
        let totalPeserta = 0;
        let totalTpq = 0;
        groups.forEach(g => {
            totalTpq += g.rows.length;
            g.rows.forEach(r => { totalPeserta += parseInt(r.Jumlah || 0, 10); });
        });
        return { totalPeserta, totalTpq };
    }

    function doesGroupsFitPage(testGroups, theme) {
        const stage = $('#exportCaptureStage');
        const summary = summarizeGroups(testGroups);
        const dummySlide = {
            groups: testGroups,
            totalPeserta: summary.totalPeserta,
            totalTpq: summary.totalTpq,
            pageNum: 1,
            totalPages: 2
        };
        stage.html(renderPosterHtml(dummySlide, theme));
        const bodyEl = stage.find('.poster-body')[0];
        if (!bodyEl) {
            stage.empty();
            return true;
        }
        const fits = bodyEl.scrollHeight <= bodyEl.clientHeight + 2;
        stage.empty();
        return fits;
    }

    function splitOversizedGroup(g, theme) {
        if (g.rows.length <= 1 || doesGroupsFitPage([g], theme)) {
            return [g];
        }
        const mid = Math.ceil(g.rows.length / 2);
        const part1 = Object.assign({}, g, { rows: g.rows.slice(0, mid) });
        const part2 = Object.assign({}, g, {
            GroupPeserta: (g.GroupPeserta || 'Grup') + ' (Lanjutan)',
            rows: g.rows.slice(mid)
        });
        return splitOversizedGroup(part1, theme).concat(splitOversizedGroup(part2, theme));
    }

    function paginateGroups(groups, theme, baseId, baseLabel, baseSuffix) {
        if (!groups || groups.length === 0) return [];

        // Pastikan tiap grup tunggal muat 1 halaman (pecah jika 1 grup sangat panjang)
        let normalizedGroups = [];
        groups.forEach(g => {
            normalizedGroups = normalizedGroups.concat(splitOversizedGroup(g, theme));
        });

        const pages = [];
        let currentPageGroups = [];

        normalizedGroups.forEach(g => {
            if (currentPageGroups.length === 0) {
                currentPageGroups.push(g);
                return;
            }
            const candidate = currentPageGroups.concat([g]);
            if (doesGroupsFitPage(candidate, theme)) {
                currentPageGroups = candidate;
            } else {
                pages.push(currentPageGroups);
                currentPageGroups = [g];
            }
        });

        if (currentPageGroups.length > 0) {
            pages.push(currentPageGroups);
        }

        const totalPages = pages.length;
        return pages.map((pageGroups, pIdx) => {
            const summary = summarizeGroups(pageGroups);
            const pageNum = pIdx + 1;
            const pageSuffix = totalPages > 1 ? ` — Hal ${pageNum}/${totalPages}` : '';
            const filePageSuffix = totalPages > 1 ? `_Hal${pageNum}` : '';
            return {
                id: `${baseId}_p${pageNum}`,
                label: `${baseLabel}${pageSuffix} (${summary.totalPeserta} Anak)`,
                fileSuffix: `${baseSuffix}${filePageSuffix}`,
                groups: pageGroups,
                totalPeserta: summary.totalPeserta,
                totalTpq: summary.totalTpq,
                pageNum: pageNum,
                totalPages: totalPages,
                checked: true
            };
        });
    }

    function buildSlides(rawData, mode, theme) {
        const groups = Array.isArray(rawData) ? rawData.filter(g => g.rows && g.rows.length > 0) : [];
        if (groups.length === 0) return [];

        if (mode === 'all') {
            return paginateGroups(groups, theme, 'all', 'Keseluruhan Jadwal', 'Semua');
        }

        if (mode === 'day') {
            const byDay = {};
            groups.forEach(g => {
                const key = g.Tanggal || 'Tanpa Tanggal';
                if (!byDay[key]) byDay[key] = [];
                byDay[key].push(g);
            });
            let allDaySlides = [];
            Object.keys(byDay).sort().forEach(tgl => {
                const daySlides = paginateGroups(byDay[tgl], theme, 'day_' + tgl, formatTanggalId(tgl), tgl);
                allDaySlides = allDaySlides.concat(daySlides);
            });
            return allDaySlides;
        }

        if (mode === 'custom') {
            const selectedGroups = groups.filter((g, idx) => customSelectedGroupKeys.has(getGroupKey(g, idx)));
            if (selectedGroups.length === 0) return [];
            return paginateGroups(selectedGroups, theme, 'custom', 'Custom Pilihan', 'Custom');
        }

        // mode === 'group'
        let allGroupSlides = [];
        groups.forEach((g, idx) => {
            const groupName = g.GroupPeserta || ('Grup ' + (idx + 1));
            const baseLabel = groupName + ' • ' + formatTanggalId(g.Tanggal) + ' (' + (g.Jam || '-') + ')';
            const baseSuffix = groupName.replace(/[^a-zA-Z0-9_-]/g, '_') + '_' + (g.Tanggal || '');
            const gSlides = paginateGroups([g], theme, 'grp_' + idx, baseLabel, baseSuffix);
            allGroupSlides = allGroupSlides.concat(gSlides);
        });
        return allGroupSlides;
    }

    function computeScaleFactor(slide) {
        const groupCount = slide.groups.length;
        let rowCount = 0;
        slide.groups.forEach(g => { rowCount += g.rows.length; });
        const totalUnits = rowCount + (groupCount * 1.8);
        if (totalUnits <= 10) return 1.0;
        if (totalUnits <= 16) return 0.9;
        return 0.84;
    }

    function renderPosterHtml(slide, theme) {
        const meta = getActiveFilterMeta();
        const showSummary = $('#optShowSummary').is(':checked');
        const showNotice = $('#optShowNotice').is(':checked');
        const noticeText = 'Santri hadir bisa mempersiapkan diri 10-20 menit sebelum jadwal';
        const s = computeScaleFactor(slide);
        const px = v => Math.round(v * s) + 'px';

        // Kelompokkan per tanggal agar rapi
        const daysMap = {};
        slide.groups.forEach(g => {
            const key = g.Tanggal || '-';
            if (!daysMap[key]) daysMap[key] = [];
            daysMap[key].push(g);
        });
        const dayKeys = Object.keys(daysMap).sort();

        if (theme === 'emerald') {
            let cardsHtml = '';
            dayKeys.forEach(tgl => {
                const dayGroups = daysMap[tgl];
                let dayTotal = 0;
                let sessionsHtml = '';

                dayGroups.forEach(g => {
                    let grpTotal = 0;
                    let rowsHtml = '';
                    g.rows.forEach((r, idx) => {
                        const jml = parseInt(r.Jumlah || 0, 10);
                        grpTotal += jml;
                        const borderTop = idx > 0 ? 'border-top: 2px solid #e2e8f0;' : '';
                        rowsHtml += `
                            <div style="display:flex; justify-content:space-between; align-items:center; padding:${px(14)} 0; ${borderTop}">
                                <div style="padding-right:16px;">
                                    <div style="font-size:${px(30)}; font-weight:700; color:#0f172a; line-height:1.25;">${escapeHtml(r.NamaTpq)}</div>
                                    <div style="font-size:${px(23)}; color:#64748b; margin-top:2px;">${escapeHtml(r.KelurahanDesa || '-')}</div>
                                </div>
                                <div style="background:#ecfdf5; color:#065f46; border:2px solid #a7f3d0; border-radius:14px; padding:${px(8)} ${px(20)}; font-size:${px(28)}; font-weight:800; white-space:nowrap;">
                                    ${jml}
                                </div>
                            </div>`;
                    });
                    dayTotal += grpTotal;

                    sessionsHtml += `
                        <div style="background:#ffffff; border-radius:26px; padding:${px(24)} ${px(30)}; margin-bottom:${px(20)}; box-shadow:0 8px 24px rgba(6,78,59,0.08); border-left:10px solid #10b981;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:${px(14)}; padding-bottom:${px(12)}; border-bottom:2px dashed #cbd5e1;">
                                <div style="display:inline-flex; align-items:baseline; background:#065f46; color:#ffffff; padding:${px(8)} ${px(22)}; border-radius:14px; box-shadow:0 4px 10px rgba(6,95,70,0.2);">
                                    <span style="font-size:${px(36)}; font-weight:900; letter-spacing:0.5px;">⏰ ${escapeHtml(g.Jam || '-')} WIB</span>
                                    ${g.Jam ? `<span style="font-size:${px(22)}; font-weight:600; color:#a7f3d0; margin-left:10px;">s/d Selesai</span>` : ''}
                                </div>
                                <div style="background:#fef3c7; color:#92400e; border:2px solid #f59e0b; border-radius:50px; padding:${px(7)} ${px(20)}; font-size:${px(24)}; font-weight:800;">
                                    ${escapeHtml(g.GroupPeserta)}
                                </div>
                            </div>
                            ${rowsHtml}
                            ${showSummary ? `<div style="margin-top:${px(10)}; padding-top:${px(10)}; border-top:2px solid #f1f5f9; text-align:right; font-size:${px(24)}; font-weight:700; color:#047857;">Sub Total Sesi: ${grpTotal} Peserta</div>` : ''}
                        </div>`;
                });

                cardsHtml += `
                    <div style="margin-bottom:${px(22)};">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:${px(12)}; padding:0 6px;">
                            <div style="font-size:${px(32)}; font-weight:800; color:#064e3b;">📅 ${escapeHtml(formatTanggalId(tgl))}</div>
                            ${showSummary && dayGroups.length > 1 ? `<div style="font-size:${px(24)}; font-weight:700; color:#065f46; background:#d1fae5; padding:4px 16px; border-radius:20px;">Hari Ini: ${dayTotal}</div>` : ''}
                        </div>
                        ${sessionsHtml}
                    </div>`;
            });

            return `
                <div class="poster-916" style="background:#f0fdf4;">
                    <!-- Header -->
                    <div style="background:linear-gradient(135deg, #064e3b 0%, #047857 55%, #10b981 100%); padding:58px 54px 44px; color:#ffffff; border-bottom:10px solid #f59e0b; text-align:center; position:relative;">
                        <div style="font-size:24px; letter-spacing:4px; font-weight:700; color:#fde68a; margin-bottom:10px;">★ INFORMASI RESMI ★</div>
                        <div style="font-size:52px; font-weight:900; letter-spacing:1px; line-height:1.15;">JADWAL UJIAN MUNAQOSAH</div>
                        <div style="font-size:30px; font-weight:600; color:#d1fae5; margin-top:10px;">${escapeHtml(meta.tahunAjaranLabel)} • ${escapeHtml(meta.typeLabel)}</div>
                        <div style="display:inline-block; margin-top:22px; background:#f59e0b; color:#064e3b; padding:10px 32px; border-radius:50px; font-size:28px; font-weight:800;">
                            Total ${slide.totalPeserta} Peserta • ${slide.totalTpq} TPQ
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="poster-body" style="flex:1; padding:34px 48px; overflow:hidden;">
                        ${cardsHtml}
                    </div>

                    ${showNotice ? `
                    <div style="margin:0 48px 20px; background:#fef3c7; border:2px solid #f59e0b; border-radius:18px; padding:16px 26px; text-align:center; font-size:25px; font-weight:700; color:#92400e;">
                        ⏰ ${noticeText}
                    </div>` : ''}

                    <!-- Footer -->
                    <div style="padding:26px 48px 36px; background:#064e3b; color:#ffffff; display:flex; justify-content:space-between; align-items:center;">
                        <div style="font-size:32px; font-weight:900; color:#fde68a;">
                            ${showSummary ? (slide.totalPages > 1 ? 'TOTAL HAL. INI: ' : 'GRAND TOTAL: ') + slide.totalPeserta + ' PESERTA' : escapeHtml(meta.typeLabel)}
                        </div>
                        <div style="font-size:24px; color:#a7f3d0; font-weight:600;">
                            ${slide.totalPages > 1 ? 'Hal. ' + slide.pageNum + '/' + slide.totalPages + ' • ' : ''}TPQSmart • ${escapeHtml(meta.printedAt)}
                        </div>
                    </div>
                </div>`;
        }

        if (theme === 'glass') {
            let cardsHtml = '';
            slide.groups.forEach(g => {
                let grpTotal = 0;
                let rowsHtml = '';
                g.rows.forEach((r, idx) => {
                    const jml = parseInt(r.Jumlah || 0, 10);
                    grpTotal += jml;
                    const borderTop = idx > 0 ? 'border-top: 2px solid rgba(15, 23, 42, 0.08);' : '';
                    rowsHtml += `
                        <div style="display:flex; justify-content:space-between; align-items:center; padding:${px(13)} 0; ${borderTop}">
                            <div style="padding-right:16px;">
                                <div style="font-size:${px(30)}; font-weight:700; color:#0f172a;">${escapeHtml(r.NamaTpq)}</div>
                                <div style="font-size:${px(23)}; color:#475569;">${escapeHtml(r.KelurahanDesa || '-')}</div>
                            </div>
                            <div style="background:linear-gradient(135deg,#0d9488,#0284c7); color:#ffffff; border-radius:50px; padding:${px(8)} ${px(22)}; font-size:${px(26)}; font-weight:800; white-space:nowrap;">
                                ${jml} Anak
                            </div>
                        </div>`;
                });

                cardsHtml += `
                    <div style="background:rgba(255,255,255,0.9); border:3px solid rgba(255,255,255,0.95); border-radius:30px; padding:${px(26)} ${px(32)}; margin-bottom:${px(24)}; box-shadow:0 16px 36px rgba(15,23,42,0.18);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:${px(10)};">
                            <div style="display:inline-flex; align-items:baseline; background:linear-gradient(135deg,#0f766e,#0284c7); color:#ffffff; padding:${px(9)} ${px(24)}; border-radius:16px;">
                                <span style="font-size:${px(38)}; font-weight:900; letter-spacing:0.5px;">⏰ ${escapeHtml(g.Jam || '-')} WIB</span>
                                ${g.Jam ? `<span style="font-size:${px(22)}; font-weight:600; color:#bae6fd; margin-left:10px;">s/d Selesai</span>` : ''}
                            </div>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span style="background:#e0f2fe; color:#0369a1; padding:${px(7)} ${px(18)}; border-radius:50px; font-size:${px(24)}; font-weight:800;">
                                    ${escapeHtml(g.GroupPeserta)}
                                </span>
                                ${showSummary ? `<span style="font-size:${px(24)}; font-weight:800; color:#0284c7;">• ${grpTotal}</span>` : ''}
                            </div>
                        </div>
                        <div style="font-size:${px(30)}; font-weight:800; color:#1e293b; margin-bottom:${px(12)}; padding-bottom:${px(10)}; border-bottom:2px solid rgba(15,23,42,0.1);">
                            ${escapeHtml(formatTanggalId(g.Tanggal))}
                        </div>
                        ${rowsHtml}
                    </div>`;
            });

            return `
                <div class="poster-916" style="background:linear-gradient(160deg, #0f766e 0%, #0d9488 32%, #0284c7 72%, #1e3a8a 100%);">
                    <!-- Bokeh Dekorasi -->
                    <div style="position:absolute; top:-120px; right:-120px; width:460px; height:460px; border-radius:50%; background:rgba(255,255,255,0.12);"></div>
                    <div style="position:absolute; bottom:120px; left:-140px; width:420px; height:420px; border-radius:50%; background:rgba(52,211,153,0.15);"></div>

                    <!-- Header -->
                    <div style="padding:62px 54px 32px; color:#ffffff; position:relative; z-index:2;">
                        <div style="font-size:28px; font-weight:700; letter-spacing:2px; color:#99f6e4;">INFO JADWAL</div>
                        <div style="font-size:56px; font-weight:900; line-height:1.1; margin-top:6px;">MUNAQOSAH<br>${escapeHtml(meta.tahunAjaranLabel)}</div>
                        <div style="margin-top:22px; display:flex; gap:14px;">
                            <span style="background:rgba(255,255,255,0.22); border:2px solid rgba(255,255,255,0.45); color:#ffffff; padding:10px 26px; border-radius:50px; font-size:25px; font-weight:800;">
                                ${escapeHtml(meta.typeLabel)}
                            </span>
                            <span style="background:#fbbf24; color:#0f172a; padding:10px 26px; border-radius:50px; font-size:25px; font-weight:800;">
                                ${slide.totalPeserta} SANTRI
                            </span>
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="poster-body" style="flex:1; padding:16px 48px; position:relative; z-index:2; overflow:hidden;">
                        ${cardsHtml}
                    </div>

                    ${showNotice ? `
                    <div style="margin:0 48px 16px; position:relative; z-index:2; background:rgba(254,243,199,0.95); border:2px solid #fbbf24; border-radius:20px; padding:16px 26px; text-align:center; font-size:24px; font-weight:700; color:#78350f;">
                        ⏰ ${noticeText}
                    </div>` : ''}

                    <!-- Footer -->
                    <div style="padding:24px 48px 42px; position:relative; z-index:2; display:flex; justify-content:space-between; align-items:center;">
                        <div style="background:rgba(255,255,255,0.2); border:2px solid rgba(255,255,255,0.4); color:#ffffff; padding:14px 32px; border-radius:50px; font-size:28px; font-weight:800;">
                            ${showSummary ? (slide.totalPages > 1 ? 'Total Hal. Ini: ' : 'Grand Total: ') + slide.totalPeserta + ' Peserta' : 'TPQSmart Schedule'}
                        </div>
                        <div style="color:#e0f2fe; font-size:24px; font-weight:700;">${slide.totalPages > 1 ? 'Hal. ' + slide.pageNum + '/' + slide.totalPages + ' • ' : ''}TPQSmart • ${escapeHtml(meta.printedAt)}</div>
                    </div>
                </div>`;
        }

        // theme === 'editorial'
        let sectionsHtml = '';
        dayKeys.forEach(tgl => {
            const dayGroups = daysMap[tgl];
            let dayTotal = 0;
            let rowsHtml = '';

            dayGroups.forEach(g => {
                g.rows.forEach(r => {
                    const jml = parseInt(r.Jumlah || 0, 10);
                    dayTotal += jml;
                    rowsHtml += `
                        <div style="display:flex; align-items:center; padding:${px(13)} 8px; border-bottom:2px solid #e2e8f0; font-size:${px(26)}; color:#1e293b;">
                            <div style="width:14%; font-weight:800; color:#475569;">${escapeHtml(g.GroupPeserta)}</div>
                            <div style="width:19%; padding-right:10px;">
                                <span style="display:inline-block; background:#fef3c7; border:2px solid #f59e0b; color:#92400e; font-size:${px(31)}; font-weight:900; padding:${px(4)} ${px(12)}; border-radius:8px; letter-spacing:0.5px;">${escapeHtml(g.Jam || '-')}</span>
                            </div>
                            <div style="width:54%; font-weight:700; padding-right:10px;">
                                ${escapeHtml(r.NamaTpq)}
                                <span style="font-weight:400; color:#64748b; font-size:${px(22)};"> (${escapeHtml(r.KelurahanDesa || '-')})</span>
                            </div>
                            <div style="width:13%; text-align:right; font-weight:900; font-size:${px(28)};">${jml}</div>
                        </div>`;
                });
            });

            sectionsHtml += `
                <div style="margin-bottom:${px(28)};">
                    <div style="display:flex; justify-content:space-between; align-items:center; background:#f8fafc; border-top:4px solid #1e293b; border-bottom:2px solid #1e293b; padding:${px(12)} 14px;">
                        <div style="font-size:${px(30)}; font-weight:900; color:#1e293b; text-transform:uppercase;">${escapeHtml(formatTanggalId(tgl))}</div>
                        ${showSummary ? `<div style="background:#fef3c7; color:#92400e; border:2px solid #f59e0b; padding:${px(5)} ${px(18)}; border-radius:8px; font-size:${px(24)}; font-weight:800;">Sub: ${dayTotal}</div>` : ''}
                    </div>
                    ${rowsHtml}
                </div>`;
        });

        return `
            <div class="poster-916" style="background:#fffdf7; color:#1e293b; padding:56px 52px 42px;">
                <!-- Header -->
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:26px; font-weight:800; letter-spacing:2px; color:#475569; padding-bottom:14px; border-bottom:3px solid #1e293b;">
                        <span>${escapeHtml(meta.typeLabel)}</span>
                        <span>${escapeHtml(meta.tahunAjaranLabel)}</span>
                    </div>
                    <div style="font-size:58px; font-weight:900; letter-spacing:-0.5px; line-height:1.1; margin:22px 0 26px; color:#0f172a;">
                        JADWAL PESERTA UJIAN
                    </div>
                </div>

                <!-- Body -->
                <div class="poster-body" style="flex:1; overflow:hidden;">
                    ${sectionsHtml}
                </div>

                ${showNotice ? `
                <div style="margin-bottom:16px; background:#fef3c7; border-left:8px solid #f59e0b; padding:14px 22px; font-size:24px; font-weight:700; color:#78350f;">
                    ⏰ ${noticeText}
                </div>` : ''}

                <!-- Footer -->
                <div>
                    ${showSummary ? `
                    <div style="background:#dcfce7; border:3px solid #16a34a; border-radius:14px; padding:22px 28px; display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
                        <span style="font-size:32px; font-weight:900; color:#166534;">${slide.totalPages > 1 ? 'TOTAL HALAMAN INI' : 'GRAND TOTAL'}</span>
                        <span style="font-size:36px; font-weight:900; color:#166534;">${slide.totalPeserta} ANAK</span>
                    </div>` : ''}
                    <div style="display:flex; justify-content:space-between; font-size:23px; color:#64748b; font-weight:600; border-top:2px solid #cbd5e1; padding-top:14px;">
                        <span>TPQSmart System${slide.totalPages > 1 ? ' • Hal. ' + slide.pageNum + '/' + slide.totalPages : ''}</span>
                        <span>Dicetak ${escapeHtml(meta.printedAt)}</span>
                    </div>
                </div>
            </div>`;
    }

    function renderChecklist() {
        const container = $('#exportSlideChecklist');
        container.empty();

        if (exportSlides.length === 0) {
            container.html('<div class="text-muted small text-center py-2">Tidak ada data jadwal.</div>');
            return;
        }

        exportSlides.forEach((slide, idx) => {
            const isActive = idx === currentSlideIdx ? 'active-preview' : '';
            const item = $(`
                <div class="slide-check-item ${isActive}" data-idx="${idx}">
                    <div class="custom-control custom-checkbox mb-0" style="flex:1;">
                        <input type="checkbox" class="custom-control-input slide-checkbox" id="chkSlide_${idx}" data-idx="${idx}" ${slide.checked ? 'checked' : ''}>
                        <label class="custom-control-label small" for="chkSlide_${idx}">${escapeHtml(slide.label)}</label>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-secondary ml-2 btn-preview-slide" data-idx="${idx}" title="Lihat Preview">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            `);
            container.append(item);
        });

        updateSelectionCounts();
    }

    function updateSelectionCounts() {
        const total = exportSlides.length;
        const selected = exportSlides.filter(s => s.checked).length;
        $('#exportSelectedCount').text(selected);
        $('#exportTotalCount').text(total);
        $('#btnDownloadCount').text(selected);
        $('#btnDownloadSelectedSlides').prop('disabled', selected === 0 || isExporting);
        $('#btnDownloadCurrentSlide').prop('disabled', total === 0 || isExporting);
    }

    function renderPreview() {
        if (exportSlides.length === 0) {
            $('#previewPosterMount').html('<div style="padding:80px;font-size:40px;text-align:center;">Tidak ada data</div>');
            $('#previewSlideCounter').text('0 / 0');
            $('#previewSlideTitle').text('');
            return;
        }
        if (currentSlideIdx >= exportSlides.length) currentSlideIdx = 0;
        if (currentSlideIdx < 0) currentSlideIdx = exportSlides.length - 1;

        const slide = exportSlides[currentSlideIdx];
        $('#previewPosterMount').html(renderPosterHtml(slide, currentTheme));
        $('#previewSlideCounter').text((currentSlideIdx + 1) + ' / ' + exportSlides.length);
        $('#previewSlideTitle').text(slide.label);
        $('#btnPrevSlide, #btnNextSlide').prop('disabled', exportSlides.length <= 1);

        $('.slide-check-item').removeClass('active-preview');
        $(`.slide-check-item[data-idx="${currentSlideIdx}"]`).addClass('active-preview');
    }

    function initCustomSelection(groups) {
        if (customSelectionInitialized) return;
        customSelectedGroupKeys = new Set();
        groups.forEach((g, idx) => {
            customSelectedGroupKeys.add(getGroupKey(g, idx));
        });
        customSelectionInitialized = true;
    }

    function renderCustomGroupChecklist(groups) {
        const container = $('#exportCustomGroupChecklist');
        container.empty();
        if (!groups || groups.length === 0) {
            container.html('<div class="text-muted small text-center py-2">Tidak ada grup.</div>');
            $('#customGroupSelectedCount').text(0);
            $('#customGroupTotalCount').text(0);
            return;
        }

        let selectedCount = 0;
        groups.forEach((g, idx) => {
            const key = getGroupKey(g, idx);
            const checked = customSelectedGroupKeys.has(key);
            if (checked) selectedCount++;
            let totalPeserta = 0;
            g.rows.forEach(r => { totalPeserta += parseInt(r.Jumlah || 0, 10); });
            const label = `${g.GroupPeserta || ('Grup ' + (idx + 1))} • ${formatTanggalId(g.Tanggal)} (${g.Jam || '-'}) — ${g.rows.length} TPQ, ${totalPeserta} Anak`;

            container.append(`
                <div class="slide-check-item">
                    <div class="custom-control custom-checkbox mb-0" style="flex:1;">
                        <input type="checkbox" class="custom-control-input custom-group-checkbox" id="chkCustomGrp_${idx}" data-key="${escapeHtml(key)}" ${checked ? 'checked' : ''}>
                        <label class="custom-control-label small" for="chkCustomGrp_${idx}">${escapeHtml(label)}</label>
                    </div>
                </div>
            `);
        });

        $('#customGroupSelectedCount').text(selectedCount);
        $('#customGroupTotalCount').text(groups.length);
    }

    function refreshSlidesAndPreview(preserveIndex) {
        const rawData = window.jadwalDataCache || [];
        const groups = Array.isArray(rawData) ? rawData.filter(g => g.rows && g.rows.length > 0) : [];
        initCustomSelection(groups);

        exportSlides = buildSlides(rawData, currentMode, currentTheme);
        if (!preserveIndex || currentSlideIdx >= exportSlides.length) {
            currentSlideIdx = 0;
        }

        if (currentMode === 'custom') {
            $('#exportCustomGroupWrapper').show();
            renderCustomGroupChecklist(groups);
            $('#exportModeHint').text('Pilih grup/sesi mana saja yang ingin ditampilkan; otomatis lanjut halaman jika penuh.');
        } else {
            $('#exportCustomGroupWrapper').hide();
            if (currentMode === 'all') {
                $('#exportModeHint').text('Semua jadwal otomatis dibagi ke beberapa halaman 9:16 jika penuh.');
            } else if (currentMode === 'day') {
                $('#exportModeHint').text('Setiap tanggal ujian dibuat terpisah (otomatis multi-halaman jika penuh).');
            } else {
                $('#exportModeHint').text('Setiap grup peserta dibuat menjadi 1 gambar terpisah.');
            }
        }

        if (currentMode === 'all' && exportSlides.length <= 1) {
            $('#exportSlideSelectionWrapper').hide();
        } else {
            $('#exportSlideSelectionWrapper').show();
        }

        renderChecklist();
        renderPreview();
    }

    async function captureAndDownloadSlide(slide) {
        const stage = $('#exportCaptureStage');
        stage.html(renderPosterHtml(slide, currentTheme));
        const targetEl = stage.find('.poster-916')[0];

        const format = $('input[name="exportFormat"]:checked').val() || 'jpg';
        const mimeType = format === 'png' ? 'image/png' : 'image/jpeg';
        const ext = format === 'png' ? 'png' : 'jpg';
        const meta = getActiveFilterMeta();
        const taClean = meta.tahunAjaran.replace(/[^a-zA-Z0-9_-]/g, '_');
        const filename = `Jadwal_Munaqosah_${taClean}_${slide.fileSuffix}.${ext}`;

        const canvas = await html2canvas(targetEl, {
            width: 1080,
            height: 1920,
            scale: 1,
            useCORS: true,
            backgroundColor: null
        });

        const dataUrl = canvas.toDataURL(mimeType, 0.92);
        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        stage.empty();
    }

    $(document).ready(function() {
        // Buka modal
        $(document).on('click', '#btnExportGambar', function() {
            const rawData = window.jadwalDataCache || [];
            if (!rawData || rawData.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Kosong',
                    text: 'Tidak ada data jadwal untuk diexport ke gambar.'
                });
                return;
            }
            customSelectionInitialized = false;
            refreshSlidesAndPreview(false);
            $('#modalExportGambar').modal('show');
        });

        // Pilih tema
        $(document).on('click', '.export-theme-card', function() {
            $('.export-theme-card').removeClass('active');
            $(this).addClass('active');
            currentTheme = $(this).data('theme');
            refreshSlidesAndPreview(true);
        });

        // Ubah mode (all / day / group / custom)
        $(document).on('change', 'input[name="exportMode"]', function() {
            currentMode = $(this).val();
            refreshSlidesAndPreview(false);
        });

        // Ubah opsi summary & catatan hadir
        $(document).on('change', '#optShowSummary, #optShowNotice', function() {
            refreshSlidesAndPreview(true);
        });

        // Checklist grup pada mode Custom
        $(document).on('change', '.custom-group-checkbox', function() {
            const key = String($(this).data('key'));
            if ($(this).is(':checked')) {
                customSelectedGroupKeys.add(key);
            } else {
                customSelectedGroupKeys.delete(key);
            }
            refreshSlidesAndPreview(false);
        });

        $('#btnSelectAllCustomGroups').click(function() {
            const rawData = window.jadwalDataCache || [];
            const groups = Array.isArray(rawData) ? rawData.filter(g => g.rows && g.rows.length > 0) : [];
            customSelectedGroupKeys = new Set();
            groups.forEach((g, idx) => customSelectedGroupKeys.add(getGroupKey(g, idx)));
            refreshSlidesAndPreview(false);
        });

        $('#btnUnselectAllCustomGroups').click(function() {
            customSelectedGroupKeys.clear();
            refreshSlidesAndPreview(false);
        });

        // Checklist slide
        $(document).on('change', '.slide-checkbox', function() {
            const idx = parseInt($(this).data('idx'), 10);
            if (exportSlides[idx]) {
                exportSlides[idx].checked = $(this).is(':checked');
                updateSelectionCounts();
            }
        });

        // Klik tombol mata di checklist untuk preview
        $(document).on('click', '.btn-preview-slide', function() {
            currentSlideIdx = parseInt($(this).data('idx'), 10);
            renderPreview();
        });

        $('#btnSelectAllSlides').click(function() {
            exportSlides.forEach(s => { s.checked = true; });
            renderChecklist();
        });

        $('#btnUnselectAllSlides').click(function() {
            exportSlides.forEach(s => { s.checked = false; });
            renderChecklist();
        });

        $('#btnPrevSlide').click(function() {
            currentSlideIdx--;
            renderPreview();
        });

        $('#btnNextSlide').click(function() {
            currentSlideIdx++;
            renderPreview();
        });

        // Download slide aktif saat ini
        $('#btnDownloadCurrentSlide').click(async function() {
            if (isExporting || !exportSlides[currentSlideIdx]) return;
            isExporting = true;
            updateSelectionCounts();
            $('#exportProgressText').html('<i class="fas fa-spinner fa-spin mr-1"></i> Membuat gambar...');
            try {
                await captureAndDownloadSlide(exportSlides[currentSlideIdx]);
                $('#exportProgressText').text('Berhasil mengunduh 1 gambar.');
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal membuat gambar: ' + err.message });
                $('#exportProgressText').text('Gagal mengunduh gambar.');
            } finally {
                isExporting = false;
                updateSelectionCounts();
            }
        });

        // Download semua slide terpilih
        $('#btnDownloadSelectedSlides').click(async function() {
            const selectedSlides = exportSlides.filter(s => s.checked);
            if (isExporting || selectedSlides.length === 0) return;

            isExporting = true;
            updateSelectionCounts();
            try {
                for (let i = 0; i < selectedSlides.length; i++) {
                    $('#exportProgressText').html(`<i class="fas fa-spinner fa-spin mr-1"></i> Mengunduh ${i + 1} dari ${selectedSlides.length} gambar...`);
                    await captureAndDownloadSlide(selectedSlides[i]);
                    if (i < selectedSlides.length - 1) {
                        await new Promise(r => setTimeout(r, 350));
                    }
                }
                $('#exportProgressText').text(`Selesai mengunduh ${selectedSlides.length} gambar.`);
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal saat export batch: ' + err.message });
                $('#exportProgressText').text('Proses export terhenti.');
            } finally {
                isExporting = false;
                updateSelectionCounts();
            }
        });
    });
})();
</script>
