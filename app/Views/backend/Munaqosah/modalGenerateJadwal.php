<!-- Modal Generate Jadwal Otomatis -->
<div class="modal fade" id="modalGenerateJadwal" tabindex="-1" role="dialog" aria-labelledby="modalGenerateJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark py-2">
                <h5 class="modal-title font-weight-bold" id="modalGenerateJadwalLabel">
                    <i class="fas fa-bolt mr-2"></i>Generate Jadwal Peserta Ujian Otomatis
                    <small class="ml-2 badge badge-dark" id="genJadwalMetaBadge">-</small>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <!-- 1. Pengaturan Hari & Sesi Waktu -->
                <div class="card card-outline card-primary mb-3">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <span class="font-weight-bold small text-uppercase text-primary">
                            1. Pengaturan Hari &amp; Sesi Waktu Pelaksanaan
                        </span>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <label class="mb-0 small font-weight-bold">Jumlah Hari:</label>
                            <select id="genJumlahHari" class="form-control form-control-sm" style="width: 110px;">
                                <option value="1">1 Hari</option>
                                <option value="2" selected>2 Hari</option>
                                <option value="3">3 Hari</option>
                                <option value="4">4 Hari</option>
                                <option value="5">5 Hari</option>
                            </select>
                            <div class="input-group input-group-sm" style="width: 220px;">
                                <input type="time" id="genCustomJamInput" class="form-control form-control-sm" value="16:00">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddCustomSession">
                                        <i class="fas fa-plus"></i> Tambah Jam
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-2" id="genDaysContainer">
                        <!-- Diisi dinamis oleh JS -->
                    </div>
                </div>

                <!-- 2. Opsi Pembagian & Penyimpanan -->
                <div class="card card-outline card-secondary mb-3">
                    <div class="card-body p-2">
                        <div class="row align-items-center">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="genShuffleTpq" checked>
                                    <label class="custom-control-label small font-weight-bold" for="genShuffleTpq">
                                        Acak urutan TPQ (Shuffle)
                                    </label>
                                </div>
                                <small class="text-muted d-block">1 TPQ tetap utuh dalam 1 sesi waktu.</small>
                            </div>
                            <div class="col-md-5 mb-2 mb-md-0">
                                <label class="small font-weight-bold mb-1 d-block">Keseimbangan Beban Antar Hari:</label>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="balEqual" name="genBalanceMode" class="custom-control-input" value="equal" checked>
                                    <label class="custom-control-label small" for="balEqual">Merata</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="balSession" name="genBalanceMode" class="custom-control-input" value="by_sessions">
                                    <label class="custom-control-label small" for="balSession">Sesuai Jml Sesi</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="balCustom" name="genBalanceMode" class="custom-control-input" value="custom">
                                    <label class="custom-control-label small" for="balCustom">Custom %</label>
                                </div>
                                <div id="genCustomPctWrapper" class="mt-2 p-2 bg-light border rounded" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small font-weight-bold text-muted">Rasio Persentase Per Hari:</span>
                                        <span class="badge badge-success" id="genCustomPctTotalBadge">Total: 100%</span>
                                    </div>
                                    <div id="genCustomPctInputs" class="d-flex flex-wrap align-items-center" style="gap: 8px;"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold mb-1 d-block">Jadwal Lama:</label>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="exReplace" name="genExistingMode" class="custom-control-input" value="replace" checked>
                                    <label class="custom-control-label small" for="exReplace">Ganti Semua</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="exOnlyEmpty" name="genExistingMode" class="custom-control-input" value="only_empty">
                                    <label class="custom-control-label small" for="exOnlyEmpty">TPQ Kosong Saja</label>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 pt-2 border-top">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="small font-weight-bold mb-0">
                                    <i class="fas fa-sun text-warning mr-1"></i> Wilayah Prioritas Sesi Pagi (&lt; 13:00 WIB):
                                </label>
                                <small class="text-muted">TPQ di wilayah terpilih hanya ditempatkan pada jam pagi.</small>
                            </div>
                            <div id="genMorningWilayahContainer" class="d-flex flex-wrap bg-light border rounded p-2" style="gap: 8px; max-height: 80px; overflow-y: auto;">
                                <span class="text-muted small">Memuat daftar wilayah...</span>
                            </div>
                        </div>
                        <div class="mt-2 text-right">
                            <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnRunGeneratePreview">
                                <i class="fas fa-dice mr-1"></i> Generate / Acak Ulang Preview
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3. Preview Hasil Generate -->
                <div class="card card-outline card-success mb-0">
                    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                        <span class="font-weight-bold small text-uppercase text-success">
                            2. Preview Hasil Pembagian Proporsional
                        </span>
                        <div id="genPreviewStats" class="small font-weight-bold text-dark">
                            Klik "Generate / Acak Ulang Preview" untuk melihat hasil.
                        </div>
                    </div>
                    <div class="card-body p-2">
                        <div id="genDaySummaryBadges" class="mb-2 d-flex flex-wrap" style="gap: 6px;"></div>
                        <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-striped mb-0 small">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width: 10%;">Group</th>
                                        <th class="text-center" style="width: 20%;">Tanggal</th>
                                        <th class="text-center" style="width: 14%;">Jam</th>
                                        <th style="width: 30%;">Nama TPQ</th>
                                        <th style="width: 16%;">Desa/Kelurahan</th>
                                        <th class="text-center" style="width: 10%;">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody id="genPreviewTbody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Belum ada preview.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2 d-flex justify-content-between align-items-center">
                <div class="small text-muted" id="genFooterHint">
                    Penamaan Group otomatis mengikuti urutan sesi aktif yang dicentang.
                </div>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnSaveGeneratedJadwal" disabled>
                        <i class="fas fa-save mr-1"></i> Simpan Jadwal ke Database
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const DEFAULT_SESSIONS = ['07:30', '08:30', '09:30', '10:30', '11:30', '13:00', '14:30', '15:30'];
    let sessionTimeOptions = [...DEFAULT_SESSIONS];
    let tpqPoolForGenerate = [];
    let generatedItemsPreview = [];

    function escGen(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatDateYmd(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDateIndoShort(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr + 'T00:00:00');
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
    }

    function getDayConfigState() {
        const state = [];
        $('#genDaysContainer .gen-day-card').each(function() {
            const dayIdx = $(this).data('day');
            const dateVal = $(this).find('.gen-day-date').val();
            const checkedTimes = [];
            $(this).find('.gen-session-chk:checked').each(function() {
                checkedTimes.push($(this).val());
            });
            checkedTimes.sort();
            state.push({ dayIdx, dateVal, checkedTimes });
        });
        return state;
    }

    function updateDayRangeBadge($card) {
        const times = [];
        $card.find('.gen-session-chk:checked').each(function() {
            times.push($(this).val());
        });
        times.sort();
        const $badge = $card.find('.gen-day-range-badge');
        if (times.length === 0) {
            $badge.removeClass('badge-info').addClass('badge-danger').text('Belum ada sesi dipilih');
        } else {
            const first = times[0];
            const last = times[times.length - 1];
            $badge.removeClass('badge-danger').addClass('badge-info')
                .text(`Pelaksanaan: ${first} s/d ${last} WIB (${times.length} Sesi)`);
        }
    }

    function renderDayCards(preserveState) {
        const numDays = parseInt($('#genJumlahHari').val() || '2', 10);
        const prevState = preserveState ? getDayConfigState() : [];
        const container = $('#genDaysContainer');
        container.empty();

        const baseDate = new Date();
        baseDate.setDate(baseDate.getDate() + 1);

        for (let d = 0; d < numDays; d++) {
            const prev = prevState[d];
            let defaultDate = '';
            if (prev && prev.dateVal) {
                defaultDate = prev.dateVal;
            } else {
                const dt = new Date(baseDate.getTime());
                dt.setDate(baseDate.getDate() + d);
                defaultDate = formatDateYmd(dt);
            }

            const activeSet = prev
                ? new Set(prev.checkedTimes)
                : new Set(sessionTimeOptions);

            let checkboxesHtml = '';
            sessionTimeOptions.forEach(function(jam, jIdx) {
                const chkId = `genChk_${d}_${jIdx}`;
                const isChecked = activeSet.has(jam) ? 'checked' : '';
                const isCustom = !DEFAULT_SESSIONS.includes(jam);
                checkboxesHtml += `
                    <div class="d-inline-flex align-items-center mr-3 mb-1">
                        <div class="custom-control custom-checkbox mr-1">
                            <input type="checkbox" class="custom-control-input gen-session-chk" id="${chkId}" value="${jam}" ${isChecked}>
                            <label class="custom-control-label small font-weight-bold" for="${chkId}">${jam}</label>
                        </div>
                        ${isCustom ? `<button type="button" class="btn btn-xs btn-link text-danger p-0 btn-remove-custom-jam" data-jam="${jam}" title="Hapus jam custom">&times;</button>` : ''}
                    </div>`;
            });

            const card = $(`
                <div class="border rounded p-2 mb-2 bg-light gen-day-card" data-day="${d}">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <span class="badge badge-primary">Hari ${d + 1}</span>
                            <input type="date" class="form-control form-control-sm gen-day-date" value="${defaultDate}" style="width: 150px;">
                        </div>
                        <span class="badge badge-info gen-day-range-badge"></span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center">
                        <span class="small text-muted mr-2">Sesi Waktu:</span>
                        ${checkboxesHtml}
                    </div>
                </div>
            `);
            updateDayRangeBadge(card);
            container.append(card);
        }
    }

    function shuffleArray(arr) {
        const copy = arr.slice();
        for (let i = copy.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            const tmp = copy[i];
            copy[i] = copy[j];
            copy[j] = tmp;
        }
        return copy;
    }

    function isMorningSession(jam) {
        if (!jam) return false;
        const hour = parseInt(String(jam).split(':')[0], 10);
        return !isNaN(hour) && hour < 13;
    }

    function renderCustomPctInputs() {
        const numDays = parseInt($('#genJumlahHari').val() || '2', 10);
        const container = $('#genCustomPctInputs');
        container.empty();

        const basePct = Math.floor(100 / numDays);
        const remainder = 100 - (basePct * numDays);

        for (let d = 0; d < numDays; d++) {
            const val = basePct + (d === 0 ? remainder : 0);
            container.append(`
                <div class="input-group input-group-sm" style="width: 120px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text">H${d + 1}</span>
                    </div>
                    <input type="number" min="0" max="100" class="form-control gen-custom-pct" data-day="${d}" value="${val}">
                    <div class="input-group-append">
                        <span class="input-group-text">%</span>
                    </div>
                </div>
            `);
        }
        updateCustomPctTotalBadge();
    }

    function updateCustomPctTotalBadge() {
        let sum = 0;
        $('#genCustomPctInputs .gen-custom-pct').each(function() {
            sum += parseFloat($(this).val() || 0);
        });
        const badge = $('#genCustomPctTotalBadge');
        badge.text('Total: ' + Math.round(sum) + '%');
        if (Math.round(sum) === 100) {
            badge.removeClass('badge-danger').addClass('badge-success');
        } else {
            badge.removeClass('badge-success').addClass('badge-danger');
        }
    }

    function renderMorningWilayahOptions() {
        const container = $('#genMorningWilayahContainer');
        container.empty();
        const wilayahSet = new Set();
        tpqPoolForGenerate.forEach(t => {
            const w = (t.KelurahanDesa || '').trim();
            if (w && w !== '-') {
                wilayahSet.add(w);
            }
        });
        const wilayahList = Array.from(wilayahSet).sort();
        if (wilayahList.length === 0) {
            container.html('<span class="text-muted small">Tidak ada data Desa/Kelurahan.</span>');
            return;
        }
        wilayahList.forEach((w, idx) => {
            container.append(`
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input gen-morning-wilayah-chk" id="genMorningW_${idx}" value="${escGen(w)}">
                    <label class="custom-control-label small" for="genMorningW_${idx}">${escGen(w)}</label>
                </div>
            `);
        });
    }

    function generateProportionalSchedule() {
        const dayConfigs = getDayConfigState();
        const existingMode = $('input[name="genExistingMode"]:checked').val() || 'replace';
        const balanceMode = $('input[name="genBalanceMode"]:checked').val() || 'equal';
        const doShuffle = $('#genShuffleTpq').is(':checked');

        const morningWilayahSet = new Set();
        $('.gen-morning-wilayah-chk:checked').each(function() {
            morningWilayahSet.add($(this).val());
        });

        for (let i = 0; i < dayConfigs.length; i++) {
            if (!dayConfigs[i].dateVal) {
                Swal.fire('Tanggal Kosong', `Tanggal pada Hari ${i + 1} belum diisi.`, 'warning');
                return;
            }
            if (dayConfigs[i].checkedTimes.length === 0) {
                Swal.fire('Sesi Kosong', `Pilih minimal 1 sesi waktu pada Hari ${i + 1}.`, 'warning');
                return;
            }
        }

        const hasAnyMorningSession = dayConfigs.some(dc => dc.checkedTimes.some(isMorningSession));
        if (morningWilayahSet.size > 0 && !hasAnyMorningSession) {
            Swal.fire('Sesi Pagi Tidak Tersedia', 'Anda memilih wilayah prioritas pagi, tetapi tidak ada sesi jam sebelum 13:00 yang dicentang.', 'warning');
            return;
        }

        let candidateTpqs = tpqPoolForGenerate.slice();
        if (existingMode === 'only_empty') {
            candidateTpqs = candidateTpqs.filter(t => !t.hasExistingJadwal);
        }

        if (candidateTpqs.length === 0) {
            generatedItemsPreview = [];
            renderPreviewTable([], dayConfigs);
            Swal.fire('Tidak Ada TPQ', 'Tidak ada TPQ yang perlu dijadwalkan untuk opsi yang dipilih.', 'info');
            return;
        }

        // Acak atau urutkan TPQ
        if (doShuffle) {
            candidateTpqs = shuffleArray(candidateTpqs);
        }

        const morningTpqs = candidateTpqs.filter(t => morningWilayahSet.has((t.KelurahanDesa || '').trim()));
        const regularTpqs = candidateTpqs.filter(t => !morningWilayahSet.has((t.KelurahanDesa || '').trim()));

        let customWeights = [];
        if (balanceMode === 'custom') {
            let sumPct = 0;
            $('#genCustomPctInputs .gen-custom-pct').each(function() {
                const v = Math.max(0, parseFloat($(this).val() || 0));
                customWeights.push(v);
                sumPct += v;
            });
            if (Math.round(sumPct) !== 100) {
                Swal.fire('Persentase Tidak Valid', `Total persentase Custom harus 100% (saat ini ${Math.round(sumPct)}%).`, 'warning');
                return;
            }
        }

        // Hitung target proporsional per hari
        const totalPesertaAll = candidateTpqs.reduce((acc, t) => acc + parseInt(t.Jumlah || 0, 10), 0);
        const totalSessionsAll = dayConfigs.reduce((acc, dc) => acc + dc.checkedTimes.length, 0);

        const dayBuckets = dayConfigs.map((dc, idx) => {
            let w = 1 / dayConfigs.length;
            if (balanceMode === 'by_sessions') {
                w = dc.checkedTimes.length / Math.max(1, totalSessionsAll);
            } else if (balanceMode === 'custom') {
                w = (customWeights[idx] || 0) / 100;
            }
            return {
                dateVal: dc.dateVal,
                sessions: dc.checkedTimes.map(jam => ({ jam, tpqs: [], totalPeserta: 0 })),
                hasMorning: dc.checkedTimes.some(isMorningSession),
                tpqs: [],
                totalPeserta: 0,
                weight: w
            };
        });

        function assignTpqToBestDay(tpq, eligibleBuckets) {
            let bestBucket = eligibleBuckets[0];
            let bestScore = Infinity;
            eligibleBuckets.forEach(b => {
                const target = Math.max(1, totalPesertaAll * b.weight);
                const projectedRatio = (b.totalPeserta + parseInt(tpq.Jumlah || 0, 10)) / target;
                const tpqCountPenalty = b.tpqs.length * 0.02;
                const score = projectedRatio + tpqCountPenalty;
                if (score < bestScore) {
                    bestScore = score;
                    bestBucket = b;
                }
            });
            bestBucket.tpqs.push(tpq);
            bestBucket.totalPeserta += parseInt(tpq.Jumlah || 0, 10);
        }

        // 1. Tempatkan TPQ wilayah prioritas pagi dulu ke hari yang memiliki sesi pagi
        const morningEligibleDays = dayBuckets.filter(b => b.hasMorning);
        morningTpqs.forEach(tpq => assignTpqToBestDay(tpq, morningEligibleDays));

        // 2. Tempatkan sisa TPQ ke semua hari agar total per hari tetap proporsional
        regularTpqs.forEach(tpq => assignTpqToBestDay(tpq, dayBuckets));

        // Di dalam masing-masing hari, bagi TPQ ke sesi-sesi jam aktif secara proporsional
        const finalRows = [];
        let groupCounter = 1;

        dayBuckets.forEach(bucket => {
            const dayMorningTpqs = bucket.tpqs.filter(t => morningWilayahSet.has((t.KelurahanDesa || '').trim()));
            const dayRegularTpqs = bucket.tpqs.filter(t => !morningWilayahSet.has((t.KelurahanDesa || '').trim()));
            const orderedMorning = doShuffle ? shuffleArray(dayMorningTpqs) : dayMorningTpqs;
            const orderedRegular = doShuffle ? shuffleArray(dayRegularTpqs) : dayRegularTpqs;

            function assignToBestSession(tpq, sessionsPool) {
                let bestSess = sessionsPool[0];
                for (let s = 1; s < sessionsPool.length; s++) {
                    const cur = sessionsPool[s];
                    if (cur.totalPeserta < bestSess.totalPeserta ||
                        (cur.totalPeserta === bestSess.totalPeserta && cur.tpqs.length < bestSess.tpqs.length)) {
                        bestSess = cur;
                    }
                }
                bestSess.tpqs.push(tpq);
                bestSess.totalPeserta += parseInt(tpq.Jumlah || 0, 10);
            }

            const morningSessions = bucket.sessions.filter(s => isMorningSession(s.jam));
            orderedMorning.forEach(tpq => assignToBestSession(tpq, morningSessions));
            orderedRegular.forEach(tpq => assignToBestSession(tpq, bucket.sessions));

            // Beri nomor Group berurutan hanya untuk sesi yang terisi
            bucket.sessions.forEach(sess => {
                if (sess.tpqs.length === 0) return;
                const groupName = 'Group ' + groupCounter++;
                sess.tpqs.forEach(tpq => {
                    finalRows.push({
                        GroupPeserta: groupName,
                        Tanggal: bucket.dateVal,
                        Jam: sess.jam,
                        IdTpq: tpq.IdTpq,
                        NamaTpq: tpq.NamaTpq,
                        KelurahanDesa: tpq.KelurahanDesa,
                        Jumlah: parseInt(tpq.Jumlah || 0, 10),
                        isMorningPriority: morningWilayahSet.has((tpq.KelurahanDesa || '').trim())
                    });
                });
            });
        });

        generatedItemsPreview = finalRows;
        renderPreviewTable(finalRows, dayBuckets);
    }

    function renderPreviewTable(rows, dayBuckets) {
        const tbody = $('#genPreviewTbody');
        const badgesWrap = $('#genDaySummaryBadges');
        tbody.empty();
        badgesWrap.empty();

        if (!rows || rows.length === 0) {
            tbody.html('<tr><td colspan="6" class="text-center text-muted py-3">Belum ada data jadwal.</td></tr>');
            $('#genPreviewStats').text('0 TPQ • 0 Peserta');
            $('#btnSaveGeneratedJadwal').prop('disabled', true);
            return;
        }

        const totalPeserta = rows.reduce((acc, r) => acc + r.Jumlah, 0);
        const totalGroups = new Set(rows.map(r => r.GroupPeserta)).size;
        $('#genPreviewStats').text(`Total: ${rows.length} TPQ • ${totalPeserta} Peserta • ${totalGroups} Group`);

        if (Array.isArray(dayBuckets)) {
            dayBuckets.forEach((b, idx) => {
                const activeTimes = b.sessions.filter(s => s.tpqs.length > 0).map(s => s.jam).sort();
                const rangeTxt = activeTimes.length > 0 ? `${activeTimes[0]} - ${activeTimes[activeTimes.length - 1]}` : '-';
                badgesWrap.append(`
                    <span class="badge badge-light border p-2">
                        <strong>Hari ${idx + 1}</strong> (${formatDateIndoShort(b.dateVal)} • ${rangeTxt}):
                        <span class="text-success font-weight-bold">${b.totalPeserta} Anak</span> (${b.tpqs.length} TPQ)
                    </span>
                `);
            });
        }

        let currentGroup = null;
        let groupSum = 0;
        let groupTpqCount = 0;

        rows.forEach((r, idx) => {
            if (currentGroup !== null && currentGroup !== r.GroupPeserta) {
                tbody.append(`
                    <tr class="table-warning font-weight-bold">
                        <td colspan="5" class="text-right">Sub Jumlah ${escGen(currentGroup)} (${groupTpqCount} TPQ)</td>
                        <td class="text-center">${groupSum}</td>
                    </tr>
                `);
                groupSum = 0;
                groupTpqCount = 0;
            }
            currentGroup = r.GroupPeserta;
            groupSum += r.Jumlah;
            groupTpqCount++;

            const pagiBadge = r.isMorningPriority ? ' <span class="badge badge-warning text-dark">Pagi</span>' : '';
            tbody.append(`
                <tr>
                    <td class="text-center font-weight-bold">${escGen(r.GroupPeserta)}</td>
                    <td class="text-center">${escGen(formatDateIndoShort(r.Tanggal))}</td>
                    <td class="text-center font-weight-bold">${escGen(r.Jam)} WIB</td>
                    <td>${escGen(r.NamaTpq)}</td>
                    <td>${escGen(r.KelurahanDesa || '-')}${pagiBadge}</td>
                    <td class="text-center font-weight-bold">${r.Jumlah}</td>
                </tr>
            `);

            if (idx === rows.length - 1) {
                tbody.append(`
                    <tr class="table-warning font-weight-bold">
                        <td colspan="5" class="text-right">Sub Jumlah ${escGen(currentGroup)} (${groupTpqCount} TPQ)</td>
                        <td class="text-center">${groupSum}</td>
                    </tr>
                `);
            }
        });

        tbody.append(`
            <tr class="table-success font-weight-bold">
                <td colspan="5" class="text-right">Grand Total (${rows.length} TPQ)</td>
                <td class="text-center">${totalPeserta}</td>
            </tr>
        `);

        $('#btnSaveGeneratedJadwal').prop('disabled', false);
    }

    $(document).ready(function() {
        $('#btnOpenGenerateJadwal').on('click', function() {
            const tahunAjaran = $('#filterTahunAjaran').val();
            const typeUjian = $('#filterTypeUjian').val() || 'munaqosah';
            const typeLabel = typeUjian === 'pra-munaqosah' ? 'Pra-Munaqosah' : 'Munaqosah';
            const taFmt = /^\d{8}$/.test(String(tahunAjaran))
                ? 'T.A ' + tahunAjaran.slice(0, 4) + '/' + tahunAjaran.slice(4)
                : tahunAjaran;
            $('#genJadwalMetaBadge').text(`${taFmt} • ${typeLabel}`);

            Swal.fire({
                title: 'Memuat data TPQ...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get('<?= base_url("backend/munaqosah/get-tpq-peserta-for-generate") ?>', {
                tahunAjaran: tahunAjaran,
                typeUjian: typeUjian
            }, function(res) {
                Swal.close();
                if (res && res.success) {
                    tpqPoolForGenerate = res.data || [];
                    if (tpqPoolForGenerate.length === 0) {
                        Swal.fire('Data Kosong', 'Belum ada TPQ dengan peserta terdaftar pada Tahun Ajaran ini.', 'warning');
                        return;
                    }
                    renderDayCards(false);
                    renderCustomPctInputs();
                    renderMorningWilayahOptions();
                    generatedItemsPreview = [];
                    renderPreviewTable([], []);
                    $('#modalGenerateJadwal').modal('show');
                    generateProportionalSchedule();
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal memuat data TPQ.', 'error');
                }
            }, 'json').fail(function() {
                Swal.close();
                Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            });
        });

        $('#genJumlahHari').on('change', function() {
            renderDayCards(true);
            renderCustomPctInputs();
        });

        $(document).on('change', 'input[name="genBalanceMode"]', function() {
            if ($(this).val() === 'custom') {
                $('#genCustomPctWrapper').slideDown(120);
            } else {
                $('#genCustomPctWrapper').slideUp(120);
            }
        });

        $(document).on('input', '.gen-custom-pct', function() {
            const inputs = $('#genCustomPctInputs .gen-custom-pct');
            if (inputs.length === 2 && parseInt($(this).data('day'), 10) === 0) {
                let v0 = parseInt($(this).val() || 0, 10);
                if (isNaN(v0)) v0 = 0;
                v0 = Math.max(0, Math.min(100, v0));
                inputs.eq(1).val(100 - v0);
            }
            updateCustomPctTotalBadge();
        });

        $(document).on('change', '.gen-session-chk', function() {
            updateDayRangeBadge($(this).closest('.gen-day-card'));
        });

        $('#btnAddCustomSession').on('click', function() {
            const jam = ($('#genCustomJamInput').val() || '').trim();
            if (!jam) return;
            if (!sessionTimeOptions.includes(jam)) {
                sessionTimeOptions.push(jam);
                sessionTimeOptions.sort();
                renderDayCards(true);
            }
        });

        $(document).on('click', '.btn-remove-custom-jam', function() {
            const jam = String($(this).data('jam'));
            sessionTimeOptions = sessionTimeOptions.filter(j => j !== jam);
            renderDayCards(true);
        });

        $('#btnRunGeneratePreview').on('click', function() {
            generateProportionalSchedule();
        });

        $('#btnSaveGeneratedJadwal').on('click', function() {
            if (!generatedItemsPreview || generatedItemsPreview.length === 0) return;

            const tahunAjaran = $('#filterTahunAjaran').val();
            const typeUjian = $('#filterTypeUjian').val() || 'munaqosah';
            const modeExisting = $('input[name="genExistingMode"]:checked').val() || 'replace';

            const confirmText = modeExisting === 'replace'
                ? 'Jadwal lama pada Tahun Ajaran & Type Ujian ini akan diganti dengan ' + generatedItemsPreview.length + ' jadwal baru.'
                : 'Hanya TPQ yang belum memiliki jadwal yang akan disimpan.';

            Swal.fire({
                title: 'Simpan Jadwal Otomatis?',
                text: confirmText,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'Ya, Simpan Sekarang',
                cancelButtonText: 'Batal'
            }).then(result => {
                if (!result.isConfirmed) return;

                Swal.fire({
                    title: 'Menyimpan jadwal...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.post('<?= base_url("backend/munaqosah/save-generated-jadwal") ?>', {
                    tahunAjaran: tahunAjaran,
                    typeUjian: typeUjian,
                    modeExisting: modeExisting,
                    items: JSON.stringify(generatedItemsPreview)
                }, function(res) {
                    Swal.close();
                    if (res && res.success) {
                        $('#modalGenerateJadwal').modal('hide');
                        Swal.fire('Berhasil', res.message, 'success');
                        $('#btnReload').click();
                    } else {
                        Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan jadwal.', 'error');
                    }
                }, 'json').fail(function() {
                    Swal.close();
                    Swal.fire('Error', 'Gagal menghubungi server saat menyimpan jadwal.', 'error');
                });
            });
        });
    });
})();
</script>
