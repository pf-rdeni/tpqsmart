<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<div class="col-12">
    <div class="card card-outline card-primary">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h3 class="card-title mb-0">
                <i class="fas fa-trophy text-warning mr-2"></i> Pengaturan Penentuan Rangking
                <?php if (!empty($isReadOnly)): ?>
                    <span class="badge badge-secondary ml-2">Mode Lihat Saja (Read-Only)</span>
                <?php endif; ?>
            </h3>
            <?php if ($isAdmin && !empty($listTpq)): ?>
                <div class="form-inline ml-auto mt-2 mt-md-0">
                    <label for="selectTpqRangking" class="mr-2 font-weight-bold text-sm">Pilih TPQ:</label>
                    <select id="selectTpqRangking" class="form-control form-control-sm" onchange="window.location.href='<?= base_url('backend/tools/pengaturan-rangking') ?>?id_tpq=' + encodeURIComponent(this.value)">
                        <?php foreach ($listTpq as $tpq):
                            $tId = is_array($tpq) ? ($tpq['IdTpq'] ?? '') : ($tpq->IdTpq ?? '');
                            $tNama = is_array($tpq) ? ($tpq['NamaTpq'] ?? $tId) : ($tpq->NamaTpq ?? $tId);
                        ?>
                            <option value="<?= esc($tId) ?>" <?= ((string)$selectedIdTpq === (string)$tId) ? 'selected' : '' ?>>
                                <?= esc($tNama) ?> (<?= esc($tId) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="card-body">
            <?php if (!empty($isReadOnly)): ?>
                <div class="alert alert-secondary">
                    <i class="fas fa-lock mr-1"></i>
                    <strong>Mode Transparansi (Read-Only):</strong> Halaman ini menampilkan aturan penentuan rangking yang berlaku di TPQ Anda. Perubahan pengaturan hanya dapat dilakukan oleh <strong>Admin</strong> atau <strong>Operator</strong>.
                </div>
            <?php endif; ?>
            <?php if (!$hasExistingRow): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-1"></i>
                    TPQ ini belum memiliki pengaturan rangking khusus. Secara <strong>default</strong>, rangking hanya dihitung dari <strong>Nilai Rata-Rata</strong> dan jika ada nilai yang sama akan diberi <strong>nomor rangking kembar</strong>. Aktifkan opsi di bawah jika ingin memakai kriteria pembanding tambahan (tie-breaker).
                </div>
            <?php endif; ?>

            <!-- Pratinjau Kalimat Aturan & Ilustrasi Live -->
            <div class="callout callout-warning mb-4" id="previewAturanBox">
                <h6 class="font-weight-bold mb-1"><i class="fas fa-eye mr-1"></i> Ringkasan Aturan Aktif:</h6>
                <p class="mb-2 text-sm" id="previewAturanText">-</p>
                <div id="previewIlustrasiBox" class="mt-2 pt-2 border-top"></div>
            </div>

            <!-- Toggle Utama -->
            <div class="form-group">
                <div class="custom-control custom-switch custom-switch-lg">
                    <input type="checkbox" class="custom-control-input" id="chkTieBreakerAktif" <?= !empty($config['aktif']) ? 'checked' : '' ?>>
                    <label class="custom-control-label font-weight-bold" for="chkTieBreakerAktif">
                        Aktifkan Penentuan Tambahan Jika Nilai Rata-Rata Sama (Tie-Breaker)
                    </label>
                </div>
                <small class="text-muted">Jika dimatikan, penentuan rangking hanya melihat Nilai Rata-Rata (nilai sama = rangking kembar).</small>
            </div>

            <?php
            $initMateriAktif = !empty($config['nilai_materi']['aktif']);
            $initAbsensiAktif = !empty($config['absensi']['aktif']);
            if ($initMateriAktif && $initAbsensiAktif) {
                $initJenisTie = 'keduanya';
            } elseif ($initAbsensiAktif) {
                $initJenisTie = 'absensi';
            } else {
                $initJenisTie = 'nilai';
            }
            ?>
            <div id="sectionTieBreakerBody" style="<?= !empty($config['aktif']) ? '' : 'display:none;' ?>">
                <hr>

                <!-- Langkah 1: Pilih Jenis Penentuan Tambahan -->
                <div class="card border shadow-none mb-3">
                    <div class="card-header bg-light py-2">
                        <strong><span class="badge badge-primary mr-1">Langkah 1</span> Pilih Jenis Penentuan Tambahan (Tie-Breaker)</strong>
                    </div>
                    <div class="card-body py-3">
                        <div class="row">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="custom-control custom-radio border rounded p-2 pl-4 h-100">
                                    <input class="custom-control-input" type="radio" name="jenisTieBreaker" id="jenisNilai" value="nilai" <?= $initJenisTie === 'nilai' ? 'checked' : '' ?>>
                                    <label class="custom-control-label d-block" for="jenisNilai">
                                        <strong><i class="fas fa-book-open text-info mr-1"></i> Nilai Materi Saja</strong>
                                        <small class="d-block text-muted mt-1">Membandingkan nilai materi tertentu secara bertingkat.</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="custom-control custom-radio border rounded p-2 pl-4 h-100">
                                    <input class="custom-control-input" type="radio" name="jenisTieBreaker" id="jenisAbsensi" value="absensi" <?= $initJenisTie === 'absensi' ? 'checked' : '' ?>>
                                    <label class="custom-control-label d-block" for="jenisAbsensi">
                                        <strong><i class="fas fa-user-check text-success mr-1"></i> Absensi Saja</strong>
                                        <small class="d-block text-muted mt-1">Membandingkan jumlah Hadir dan Alfa pada semester terkait.</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="custom-control custom-radio border rounded p-2 pl-4 h-100">
                                    <input class="custom-control-input" type="radio" name="jenisTieBreaker" id="jenisKeduanya" value="keduanya" <?= $initJenisTie === 'keduanya' ? 'checked' : '' ?>>
                                    <label class="custom-control-label d-block" for="jenisKeduanya">
                                        <strong><i class="fas fa-balance-scale text-primary mr-1"></i> Nilai Materi &amp; Absensi</strong>
                                        <small class="d-block text-muted mt-1">Menggabungkan keduanya dengan urutan prioritas yang dapat diatur.</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Langkah 2a: Urutan Prioritas (muncul hanya jika memilih Nilai Materi & Absensi) -->
                <div class="card border shadow-none mb-3" id="cardUrutanPrioritas" style="<?= $initJenisTie === 'keduanya' ? '' : 'display:none;' ?>">
                    <div class="card-header bg-light py-2">
                        <strong><span class="badge badge-primary mr-1">Langkah 2</span> Urutan Prioritas Pembanding</strong>
                    </div>
                    <div class="card-body py-2">
                        <div class="custom-control custom-radio custom-control-inline mr-4">
                            <input class="custom-control-input" type="radio" name="urutanPrioritas" id="prioNilaiDulu" value="nilai_dulu" <?= (($config['urutan_prioritas'][0] ?? 'nilai_materi') === 'nilai_materi') ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="prioNilaiDulu">
                                <strong>Nilai Materi dulu</strong>, lalu Absensi
                            </label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input class="custom-control-input" type="radio" name="urutanPrioritas" id="prioAbsensiDulu" value="absensi_dulu" <?= (($config['urutan_prioritas'][0] ?? 'nilai_materi') === 'absensi') ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="prioAbsensiDulu">
                                <strong>Absensi dulu</strong>, lalu Nilai Materi
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Langkah 2b: Kriteria Nilai Materi (muncul jika Nilai Materi Saja atau Keduanya) -->
                <div class="card border shadow-none mb-3" id="cardKriteriaMateri" style="<?= in_array($initJenisTie, ['nilai', 'keduanya'], true) ? '' : 'display:none;' ?>">
                    <div class="card-header bg-light py-2">
                        <strong><span class="badge badge-info mr-1" id="badgeStepMateri">Langkah 2</span> Kriteria Nilai Materi (Bertingkat)</strong>
                    </div>
                    <div class="card-body py-2" id="boxMateriOptions">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label class="text-sm font-weight-bold">Pilih Materi (bisa lebih dari satu):</label>
                                <div class="border rounded p-2" style="max-height: 220px; overflow-y: auto;" id="listMateriCheckboxes">
                                    <?php if (empty($materiList)): ?>
                                        <div class="text-muted text-sm">Belum ada materi kelas terdaftar untuk TPQ ini.</div>
                                    <?php else: ?>
                                        <?php foreach ($materiList as $m):
                                            $isChecked = in_array($m['IdMateri'], $config['nilai_materi']['materi_ids'] ?? [], true);
                                        ?>
                                            <div class="custom-control custom-checkbox mb-1">
                                                <input type="checkbox" class="custom-control-input chk-materi-item" id="chkMat_<?= esc($m['IdMateri']) ?>" value="<?= esc($m['IdMateri']) ?>" <?= $isChecked ? 'checked' : '' ?>>
                                                <label class="custom-control-label text-sm" for="chkMat_<?= esc($m['IdMateri']) ?>">
                                                    <?= esc($m['NamaMateri']) ?>
                                                    <small class="text-muted" title="Materi ini diajarkan di <?= count($m['kelas_ids']) ?> dari <?= count($kelasList) ?> kelas aktif">(ada di <?= count($m['kelas_ids']) ?> dari <?= count($kelasList) ?> kelas)</small>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    <i class="fas fa-info-circle mr-1"></i> <em>(ada di X dari Y kelas)</em> menunjukkan jumlah kelas yang memiliki materi tersebut dari total <?= count($kelasList) ?> kelas aktif (termasuk kelas MDA jika aktif di Pengaturan Umum).
                                </small>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="text-sm font-weight-bold">Urutan Tingkat Pembanding:</label>
                                <div class="border rounded p-2" style="min-height: 120px; max-height: 220px; overflow-y: auto;" id="orderedMateriList">
                                    <!-- Diisi via JS -->
                                </div>
                                <small class="text-muted">Tingkat 1 dibandingkan dulu; jika nilainya sama lanjut ke Tingkat 2, dst.</small>
                            </div>
                        </div>

                        <!-- Deteksi Ketersediaan Materi per Kelas -->
                        <div id="deteksiMateriBox" class="mt-2" style="display: none;"></div>

                        <!-- Pilihan Cakupan Kelas -->
                        <div class="mt-3 pt-2 border-top" id="opsiBerlakuBox">
                            <label class="text-sm font-weight-bold d-block mb-1">Penerapan ke Kelas:</label>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input class="custom-control-input" type="radio" name="berlakuKelas" id="berlakuSemua" value="semua_kelas" <?= (($config['berlaku'] ?? 'semua_kelas') === 'semua_kelas') ? 'checked' : '' ?>>
                                <label class="custom-control-label text-sm" for="berlakuSemua">Berlaku Semua Kelas (materi yang tidak ada dilewati)</label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input class="custom-control-input" type="radio" name="berlakuKelas" id="berlakuPerKelas" value="per_kelas" <?= (($config['berlaku'] ?? 'semua_kelas') === 'per_kelas') ? 'checked' : '' ?>>
                                <label class="custom-control-label text-sm" for="berlakuPerKelas">Atur Berbeda per Kelas</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Override Per Kelas (muncul jika Nilai Materi aktif DAN Atur Berbeda per Kelas dipilih) -->
                <div class="card border shadow-none mb-3" id="boxOverridePerKelas" style="<?= (in_array($initJenisTie, ['nilai', 'keduanya'], true) && ($config['berlaku'] ?? 'semua_kelas') === 'per_kelas') ? '' : 'display:none;' ?>">
                    <div class="card-header bg-light py-2">
                        <strong><i class="fas fa-layer-group mr-1 text-warning"></i> Pengaturan Khusus per Kelas</strong>
                        <small class="text-muted ml-2">Pilih mode untuk tiap kelas: Ikuti Pengaturan Utama, Nonaktifkan Tie-Breaker, atau Pilih Materi Khusus.</small>
                    </div>
                    <div class="card-body p-2">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="22%">Kelas</th>
                                        <th width="28%">Mode Kelas</th>
                                        <th width="50%">Materi Pembanding Khusus Kelas Ini</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyOverrideKelas">
                                    <!-- Diisi via JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Langkah 2c: Kriteria Absensi (muncul jika Absensi Saja atau Keduanya) -->
                <?php
                $absUrutanInit = $config['absensi']['urutan'] ?? ['alfa_asc', 'hadir_desc'];
                if (count($absUrutanInit) === 1 && $absUrutanInit[0] === 'hadir_desc') {
                    $absModeInit = 'hadir_saja';
                } elseif (count($absUrutanInit) === 1 && $absUrutanInit[0] === 'alfa_asc') {
                    $absModeInit = 'alfa_saja';
                } elseif (($absUrutanInit[0] ?? 'alfa_asc') === 'hadir_desc') {
                    $absModeInit = 'hadir_dulu';
                } else {
                    $absModeInit = 'alfa_dulu';
                }
                ?>
                <div class="card border shadow-none mb-3" id="cardKriteriaAbsensi" style="<?= in_array($initJenisTie, ['absensi', 'keduanya'], true) ? '' : 'display:none;' ?>">
                    <div class="card-header bg-light py-2">
                        <strong><span class="badge badge-success mr-1" id="badgeStepAbsensi">Langkah 2</span> Kriteria Absensi</strong>
                    </div>
                    <div class="card-body py-2" id="boxAbsensiOptions">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="custom-control custom-radio">
                                    <input class="custom-control-input" type="radio" name="urutanAbsensi" id="absHadirSaja" value="hadir_saja" <?= $absModeInit === 'hadir_saja' ? 'checked' : '' ?>>
                                    <label class="custom-control-label" for="absHadirSaja">
                                        <strong>Hanya Hadir terbanyak</strong> saja
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="custom-control custom-radio">
                                    <input class="custom-control-input" type="radio" name="urutanAbsensi" id="absAlfaSaja" value="alfa_saja" <?= $absModeInit === 'alfa_saja' ? 'checked' : '' ?>>
                                    <label class="custom-control-label" for="absAlfaSaja">
                                        <strong>Hanya Alfa tersedikit</strong> saja
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-1">
                                <div class="custom-control custom-radio">
                                    <input class="custom-control-input" type="radio" name="urutanAbsensi" id="absAlfaDulu" value="alfa_dulu" <?= $absModeInit === 'alfa_dulu' ? 'checked' : '' ?>>
                                    <label class="custom-control-label" for="absAlfaDulu">
                                        <strong>Alfa tersedikit</strong> dulu, lalu <strong>Hadir terbanyak</strong>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-1">
                                <div class="custom-control custom-radio">
                                    <input class="custom-control-input" type="radio" name="urutanAbsensi" id="absHadirDulu" value="hadir_dulu" <?= $absModeInit === 'hadir_dulu' ? 'checked' : '' ?>>
                                    <label class="custom-control-label" for="absHadirDulu">
                                        <strong>Hadir terbanyak</strong> dulu, lalu <strong>Alfa tersedikit</strong>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-warning py-2 px-3 mt-2 mb-0 text-xs">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Catatan:</strong> Penggunaan absensi dapat menjadi kurang akurat apabila ada santri yang baru masuk/hadir di pertengahan semester (jumlah Hadir akan lebih sedikit dibanding santri yang masuk sejak awal semester).
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-between align-items-center">
            <a href="<?= base_url('backend/nilai/showRanking') ?>" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left mr-1"></i> Lihat Rangking Kelas
            </a>
            <?php if (empty($isReadOnly)): ?>
                <button type="button" class="btn btn-primary font-weight-bold" id="btnSimpanRangking" onclick="simpanPengaturanRangking()">
                    <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    const ALL_KELAS = <?= json_encode(array_values($kelasList)) ?>;
    const ALL_MATERI = <?= json_encode(array_values($materiList)) ?>;
    const INITIAL_CONFIG = <?= json_encode($config) ?>;
    const SELECTED_ID_TPQ = <?= json_encode((string)$selectedIdTpq) ?>;
    const IS_READ_ONLY = <?= !empty($isReadOnly) ? 'true' : 'false' ?>;

    let selectedMateriIds = Array.isArray(INITIAL_CONFIG?.nilai_materi?.materi_ids)
        ? [...INITIAL_CONFIG.nilai_materi.materi_ids]
        : [];
    let perKelasOverrides = (INITIAL_CONFIG?.per_kelas && typeof INITIAL_CONFIG.per_kelas === 'object')
        ? JSON.parse(JSON.stringify(INITIAL_CONFIG.per_kelas))
        : {};

    function getMateriById(mId) {
        return ALL_MATERI.find(m => String(m.IdMateri) === String(mId)) || null;
    }

    function escapeHtmlRank(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderOrderedMateri() {
        const box = $('#orderedMateriList');
        box.empty();

        if (!selectedMateriIds.length) {
            box.html('<div class="text-muted text-sm">Belum ada materi dipilih.</div>');
            renderDeteksiMateri();
            updatePreviewAturan();
            return;
        }

        selectedMateriIds.forEach(function(mId, idx) {
            const m = getMateriById(mId);
            const label = m ? m.NamaMateri : mId;
            box.append(`
                <div class="d-flex justify-content-between align-items-center border rounded px-2 py-1 mb-1 bg-light">
                    <span class="text-sm"><strong>Tingkat ${idx + 1}:</strong> ${escapeHtmlRank(label)}</span>
                    <div class="btn-group btn-group-xs">
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="moveMateri(${idx}, -1)" ${idx === 0 ? 'disabled' : ''} title="Naikkan"><i class="fas fa-arrow-up"></i></button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="moveMateri(${idx}, 1)" ${idx === selectedMateriIds.length - 1 ? 'disabled' : ''} title="Turunkan"><i class="fas fa-arrow-down"></i></button>
                    </div>
                </div>
            `);
        });

        renderDeteksiMateri();
        updatePreviewAturan();
    }

    function moveMateri(idx, dir) {
        const target = idx + dir;
        if (target < 0 || target >= selectedMateriIds.length) return;
        const tmp = selectedMateriIds[idx];
        selectedMateriIds[idx] = selectedMateriIds[target];
        selectedMateriIds[target] = tmp;
        renderOrderedMateri();
    }

    function renderDeteksiMateri() {
        const box = $('#deteksiMateriBox');
        const jenis = $('input[name="jenisTieBreaker"]:checked').val() || 'nilai';
        const materiAktif = (jenis === 'nilai' || jenis === 'keduanya');
        if (!materiAktif || !selectedMateriIds.length || !ALL_KELAS.length) {
            box.hide().empty();
            return;
        }

        let adaPartial = false;
        let itemsHtml = '';
        selectedMateriIds.forEach(function(mId) {
            const m = getMateriById(mId);
            if (!m) return;
            const kelasAda = (m.kelas_ids || []).map(Number);
            const kelasHilang = ALL_KELAS.filter(k => !kelasAda.includes(Number(k.IdKelas)));

            if (kelasHilang.length === 0) {
                itemsHtml += `<div class="text-xs text-success"><i class="fas fa-check-circle mr-1"></i><strong>${escapeHtmlRank(m.NamaMateri)}</strong>: tersedia di semua ${ALL_KELAS.length} kelas.</div>`;
            } else {
                adaPartial = true;
                const namaHilang = kelasHilang.map(k => escapeHtmlRank(k.NamaKelas)).join(', ');
                itemsHtml += `<div class="text-xs text-warning"><i class="fas fa-exclamation-triangle mr-1"></i><strong>${escapeHtmlRank(m.NamaMateri)}</strong>: tersedia di ${kelasAda.length}/${ALL_KELAS.length} kelas (tidak ada di: ${namaHilang}).</div>`;
            }
        });

        const alertClass = adaPartial ? 'alert-warning' : 'alert-success';
        const note = adaPartial
            ? '<div class="text-xs mt-1"><strong>Saran:</strong> Gunakan <em>Berlaku Semua Kelas</em> (dilewati di kelas yang tidak memiliki materi), atau pilih <em>Atur Berbeda per Kelas</em> untuk memilih materi pengganti.</div>'
            : '';

        box.html(`<div class="alert ${alertClass} py-2 px-3 mb-0">${itemsHtml}${note}</div>`).show();
    }

    let overrideMateriMap = {};
    ALL_KELAS.forEach(function(kls) {
        const kId = String(kls.IdKelas);
        const ov = perKelasOverrides[kId];
        overrideMateriMap[kId] = (ov && ov.nilai_materi && Array.isArray(ov.nilai_materi.materi_ids))
            ? ov.nilai_materi.materi_ids.map(String)
            : [];
    });

    function renderOverrideOrderedList(kId) {
        const box = $(`#overrideOrdered_${CSS.escape(kId)}`);
        if (!box.length) return;
        const ids = overrideMateriMap[kId] || [];
        box.empty();

        if (!ids.length) {
            box.html('<div class="text-muted text-xs">Belum ada materi dipilih. Centang di sebelah kiri.</div>');
            return;
        }

        ids.forEach(function(mId, idx) {
            const m = getMateriById(mId);
            const label = m ? m.NamaMateri : mId;
            box.append(`
                <div class="d-flex justify-content-between align-items-center border rounded px-2 py-1 mb-1 bg-light">
                    <span class="text-xs"><strong>T${idx + 1}:</strong> ${escapeHtmlRank(label)}</span>
                    <div class="btn-group btn-group-xs">
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="moveOverrideMateri('${escapeHtmlRank(kId)}', ${idx}, -1)" ${idx === 0 ? 'disabled' : ''} title="Naikkan"><i class="fas fa-arrow-up"></i></button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" onclick="moveOverrideMateri('${escapeHtmlRank(kId)}', ${idx}, 1)" ${idx === ids.length - 1 ? 'disabled' : ''} title="Turunkan"><i class="fas fa-arrow-down"></i></button>
                    </div>
                </div>
            `);
        });
    }

    function moveOverrideMateri(kId, idx, dir) {
        const ids = overrideMateriMap[String(kId)] || [];
        const target = idx + dir;
        if (target < 0 || target >= ids.length) return;
        const tmp = ids[idx];
        ids[idx] = ids[target];
        ids[target] = tmp;
        renderOverrideOrderedList(String(kId));
    }

    function renderOverridePerKelas() {
        const tbody = $('#tbodyOverrideKelas');
        tbody.empty();

        ALL_KELAS.forEach(function(kls) {
            const kId = String(kls.IdKelas);
            const ov = perKelasOverrides[kId] || null;

            let mode = 'ikut_utama';
            if (ov && ov.aktif === false) {
                mode = 'nonaktif';
            } else if (ov && ov.nilai_materi && Array.isArray(ov.nilai_materi.materi_ids)) {
                mode = 'khusus_materi';
            }

            const ovMateriIds = overrideMateriMap[kId] || [];

            // Hanya tampilkan materi yang tersedia di kelas ini (atau semua jika kosong)
            const materiKelas = ALL_MATERI.filter(m => (m.kelas_ids || []).map(Number).includes(Number(kId)));
            const listSumber = materiKelas.length ? materiKelas : ALL_MATERI;
            const materiCheckboxes = listSumber.map(function(m) {
                const mIdStr = String(m.IdMateri);
                const checked = ovMateriIds.includes(mIdStr) ? 'checked' : '';
                const chkId = `chkOv_${kId}_${mIdStr}`;
                return `
                    <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox" class="custom-control-input chk-override-materi" id="${escapeHtmlRank(chkId)}" data-kelas-id="${escapeHtmlRank(kId)}" value="${escapeHtmlRank(mIdStr)}" ${checked}>
                        <label class="custom-control-label text-xs" for="${escapeHtmlRank(chkId)}">${escapeHtmlRank(m.NamaMateri)}</label>
                    </div>
                `;
            }).join('');

            tbody.append(`
                <tr data-kelas-id="${kId}">
                    <td class="align-top font-weight-bold pt-2">${escapeHtmlRank(kls.NamaKelas)}</td>
                    <td class="align-top pt-2">
                        <select class="form-control form-control-sm sel-override-mode" data-kelas-id="${kId}">
                            <option value="ikut_utama" ${mode === 'ikut_utama' ? 'selected' : ''}>Ikuti Pengaturan Utama</option>
                            <option value="khusus_materi" ${mode === 'khusus_materi' ? 'selected' : ''}>Pilih Materi Khusus Kelas Ini</option>
                            <option value="nonaktif" ${mode === 'nonaktif' ? 'selected' : ''}>Nonaktifkan Tie-Breaker (Rata-rata saja)</option>
                        </select>
                    </td>
                    <td>
                        <div class="override-materi-panel row" style="${mode === 'khusus_materi' ? '' : 'display:none;'}">
                            <div class="col-md-6 mb-1">
                                <small class="font-weight-bold d-block mb-1 text-info">Centang Materi Kelas Ini:</small>
                                <div class="border rounded p-2 bg-white" style="max-height: 150px; overflow-y: auto;">
                                    ${materiCheckboxes || '<span class="text-muted text-xs">Tidak ada materi di kelas ini.</span>'}
                                </div>
                            </div>
                            <div class="col-md-6 mb-1">
                                <small class="font-weight-bold d-block mb-1 text-info">Urutan Tingkat Pembanding:</small>
                                <div class="border rounded p-2 bg-white" style="min-height: 80px; max-height: 150px; overflow-y: auto;" id="overrideOrdered_${escapeHtmlRank(kId)}"></div>
                            </div>
                        </div>
                        <small class="text-muted lbl-override-info" style="${mode === 'khusus_materi' ? 'display:none;' : ''}">
                            ${mode === 'nonaktif' ? 'Hanya memakai nilai rata-rata.' : 'Mengikuti pengaturan utama.'}
                        </small>
                    </td>
                </tr>
            `);

            renderOverrideOrderedList(kId);
        });
    }

    function collectConfigFromForm() {
        const aktif = $('#chkTieBreakerAktif').is(':checked');
        const jenis = $('input[name="jenisTieBreaker"]:checked').val() || 'nilai';
        const materiAktif = (jenis === 'nilai' || jenis === 'keduanya');
        const absensiAktif = (jenis === 'absensi' || jenis === 'keduanya');

        const prioVal = $('input[name="urutanPrioritas"]:checked').val();
        const urutanPrioritas = (prioVal === 'absensi_dulu') ? ['absensi', 'nilai_materi'] : ['nilai_materi', 'absensi'];

        const absVal = $('input[name="urutanAbsensi"]:checked').val();
        let urutanAbsensi = ['alfa_asc', 'hadir_desc'];
        if (absVal === 'hadir_saja') {
            urutanAbsensi = ['hadir_desc'];
        } else if (absVal === 'alfa_saja') {
            urutanAbsensi = ['alfa_asc'];
        } else if (absVal === 'hadir_dulu') {
            urutanAbsensi = ['hadir_desc', 'alfa_asc'];
        }
        const berlaku = (materiAktif && $('input[name="berlakuKelas"]:checked').val() === 'per_kelas') ? 'per_kelas' : 'semua_kelas';

        const perKelas = {};
        if (berlaku === 'per_kelas') {
            $('#tbodyOverrideKelas tr').each(function() {
                const kId = String($(this).data('kelas-id'));
                const mode = $(this).find('.sel-override-mode').val();
                if (mode === 'nonaktif') {
                    perKelas[kId] = { aktif: false };
                } else if (mode === 'khusus_materi') {
                    const mats = overrideMateriMap[kId] || [];
                    perKelas[kId] = {
                        aktif: true,
                        nilai_materi: {
                            aktif: true,
                            materi_ids: mats
                        }
                    };
                }
            });
        }

        return {
            aktif: aktif,
            urutan_prioritas: urutanPrioritas,
            nilai_materi: {
                aktif: materiAktif,
                materi_ids: selectedMateriIds
            },
            absensi: {
                aktif: absensiAktif,
                urutan: urutanAbsensi
            },
            berlaku: berlaku,
            per_kelas: perKelas
        };
    }

    function updatePreviewAturan() {
        const cfg = collectConfigFromForm();
        if (!cfg.aktif || (!cfg.nilai_materi.aktif && !cfg.absensi.aktif)) {
            $('#previewAturanText').html('Rangking dihitung dari <strong>Nilai Rata-Rata saja</strong>. Jika ada nilai sama, diberikan <strong>nomor rangking kembar</strong>.');
            renderPreviewIlustrasi(cfg);
            return;
        }

        const parts = [];
        cfg.urutan_prioritas.forEach(function(blok) {
            if (blok === 'nilai_materi' && cfg.nilai_materi.aktif) {
                if (cfg.nilai_materi.materi_ids.length) {
                    const names = cfg.nilai_materi.materi_ids.map(id => {
                        const m = getMateriById(id);
                        return m ? m.NamaMateri : id;
                    });
                    parts.push('Nilai Materi bertingkat (<strong>' + names.map(escapeHtmlRank).join('</strong> &rarr; <strong>') + '</strong>)');
                } else {
                    parts.push('Nilai Materi (belum ada materi dipilih)');
                }
            } else if (blok === 'absensi' && cfg.absensi.aktif) {
                let absText = 'Alfa tersedikit &rarr; Hadir terbanyak';
                if (cfg.absensi.urutan.length === 1 && cfg.absensi.urutan[0] === 'hadir_desc') {
                    absText = 'Hanya Hadir terbanyak';
                } else if (cfg.absensi.urutan.length === 1 && cfg.absensi.urutan[0] === 'alfa_asc') {
                    absText = 'Hanya Alfa tersedikit';
                } else if (cfg.absensi.urutan[0] === 'hadir_desc') {
                    absText = 'Hadir terbanyak &rarr; Alfa tersedikit';
                }
                parts.push('Absensi (<strong>' + absText + '</strong>)');
            }
        });

        $('#previewAturanText').html(
            'Jika Nilai Rata-Rata sama, bandingkan: ' + parts.join(' &rarr; ') +
            '. Jika semua kriteria tetap sama, diberikan <strong>nomor rangking kembar</strong>.'
        );
        renderPreviewIlustrasi(cfg);
    }

    function renderPreviewIlustrasi(cfg) {
        const box = $('#previewIlustrasiBox');
        const materiAktif = !!(cfg.aktif && cfg.nilai_materi.aktif && cfg.nilai_materi.materi_ids.length);
        const absensiAktif = !!(cfg.aktif && cfg.absensi.aktif);
        const absUrutan = cfg.absensi.urutan || [];
        const showHadir = absensiAktif && absUrutan.includes('hadir_desc');
        const showAlfa = absensiAktif && absUrutan.includes('alfa_asc');

        // Contoh 4 santri dengan Nilai Rata-Rata sama (88,5)
        const sampleMateriScores = {
            Ahmad: [92, 85, 88, 90],
            Budi:  [92, 90, 88, 84],
            Citra: [88, 95, 90, 86],
            Dewi:  [88, 95, 90, 86],
        };
        const samples = [
            { nama: 'Ahmad', avg: 88.5, hadir: 46, alfa: 2 },
            { nama: 'Budi',  avg: 88.5, hadir: 48, alfa: 2 },
            { nama: 'Citra', avg: 88.5, hadir: 45, alfa: 0 },
            { nama: 'Dewi',  avg: 88.5, hadir: 45, alfa: 0 },
        ];

        const materiIdsShown = materiAktif ? cfg.nilai_materi.materi_ids.slice(0, 3) : [];

        function buildSampleSig(s) {
            const sig = [s.avg];
            if (!cfg.aktif) return sig;
            const scores = sampleMateriScores[s.nama];
            (cfg.urutan_prioritas || []).forEach(function(blok) {
                if (blok === 'nilai_materi' && materiAktif) {
                    cfg.nilai_materi.materi_ids.forEach(function(mId, idx) {
                        sig.push(scores[idx % scores.length]);
                    });
                } else if (blok === 'absensi' && absensiAktif) {
                    absUrutan.forEach(function(k) {
                        if (k === 'alfa_asc') sig.push(-s.alfa);
                        if (k === 'hadir_desc') sig.push(s.hadir);
                    });
                }
            });
            return sig;
        }

        const ranked = samples.map(s => ({ ...s, sig: buildSampleSig(s) }));
        ranked.sort(function(a, b) {
            for (let i = 0; i < a.sig.length; i++) {
                if (a.sig[i] !== b.sig[i]) return b.sig[i] - a.sig[i];
            }
            return 0;
        });

        let curRank = 1;
        let prevSig = null;
        let sameCnt = 0;
        const rankCounts = {};
        ranked.forEach(function(item) {
            const sigKey = JSON.stringify(item.sig);
            if (prevSig !== null && sigKey === prevSig) {
                item.rank = curRank - sameCnt;
                sameCnt++;
            } else {
                item.rank = curRank;
                sameCnt = 1;
            }
            prevSig = sigKey;
            curRank++;
            rankCounts[item.rank] = (rankCounts[item.rank] || 0) + 1;
        });

        let thMateri = '';
        materiIdsShown.forEach(function(mId, idx) {
            const mObj = getMateriById(mId);
            const mLabel = mObj ? mObj.NamaMateri : mId;
            thMateri += `<th class="text-center">T${idx + 1}: ${escapeHtmlRank(mLabel)}</th>`;
        });
        if (materiAktif && cfg.nilai_materi.materi_ids.length > 3) {
            thMateri += `<th class="text-center text-muted">+${cfg.nilai_materi.materi_ids.length - 3} materi</th>`;
        }

        const rowsHtml = ranked.map(function(item) {
            const scores = sampleMateriScores[item.nama];
            let tdMateri = '';
            materiIdsShown.forEach(function(mId, idx) {
                tdMateri += `<td class="text-center">${scores[idx % scores.length]}</td>`;
            });
            if (materiAktif && cfg.nilai_materi.materi_ids.length > 3) {
                tdMateri += `<td class="text-center text-muted">...</td>`;
            }

            const isKembar = rankCounts[item.rank] > 1;
            const rankBadge = isKembar
                ? `<span class="badge badge-warning">Rank ${item.rank} (kembar)</span>`
                : `<span class="badge badge-primary">Rank ${item.rank}</span>`;

            return `
                <tr>
                    <td><strong>${escapeHtmlRank(item.nama)}</strong></td>
                    <td class="text-center">88,5</td>
                    ${tdMateri}
                    ${showHadir ? `<td class="text-center text-success font-weight-bold">${item.hadir}</td>` : ''}
                    ${showAlfa ? `<td class="text-center ${item.alfa > 0 ? 'text-danger' : 'text-muted'} font-weight-bold">${item.alfa}</td>` : ''}
                    <td class="text-center">${rankBadge}</td>
                </tr>
            `;
        }).join('');

        box.html(`
            <div class="d-flex justify-content-between align-items-center mb-1">
                <small class="font-weight-bold text-dark"><i class="fas fa-flask mr-1 text-warning"></i> Simulasi Contoh Live (4 santri dengan Nilai Rata-Rata sama 88,5):</small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white mb-1" style="font-size: 0.8rem;">
                    <thead class="thead-light">
                        <tr>
                            <th>Santri</th>
                            <th class="text-center">Rata-Rata</th>
                            ${thMateri}
                            ${showHadir ? '<th class="text-center">Hadir</th>' : ''}
                            ${showAlfa ? '<th class="text-center">Alfa</th>' : ''}
                            <th class="text-center">Hasil Rangking</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
            <small class="text-muted">Simulasi di atas otomatis berubah mengikuti opsi yang Anda pilih.</small>
        `);
    }

    function simpanPengaturanRangking() {
        const cfg = collectConfigFromForm();
        if (cfg.aktif && cfg.nilai_materi.aktif && !cfg.nilai_materi.materi_ids.length) {
            Swal.fire({
                icon: 'warning',
                title: 'Materi Belum Dipilih',
                text: 'Silakan pilih minimal satu materi atau nonaktifkan kriteria Nilai Materi.'
            });
            return;
        }

        const btn = $('#btnSimpanRangking');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

        $.ajax({
            url: '<?= base_url("backend/tools/save-pengaturan-rangking") ?>',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                id_tpq: SELECTED_ID_TPQ,
                config: cfg
            }),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Pengaturan');
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message || 'Gagal menyimpan.' });
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Pengaturan');
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan saat menyimpan pengaturan.' });
            }
        });
    }

    $(document).ready(function() {
        $('#chkTieBreakerAktif').on('change', function() {
            const on = $(this).is(':checked');
            $('#sectionTieBreakerBody').toggle(on);
            // Saat pertama kali diaktifkan & belum ada materi terpilih, auto-centang Qur'an/Iqra jika ada
            if (on && selectedMateriIds.length === 0) {
                ALL_MATERI.forEach(function(m) {
                    const nama = (m.NamaMateri || '').toLowerCase();
                    if (nama.includes('qur') || nama.includes('iqra')) {
                        selectedMateriIds.push(String(m.IdMateri));
                        $(`#chkMat_${CSS.escape(String(m.IdMateri))}`).prop('checked', true);
                    }
                });
                renderOrderedMateri();
            }
            updatePreviewAturan();
        });

        $('.chk-materi-item').on('change', function() {
            const mId = String($(this).val());
            if ($(this).is(':checked')) {
                if (!selectedMateriIds.includes(mId)) selectedMateriIds.push(mId);
            } else {
                selectedMateriIds = selectedMateriIds.filter(id => id !== mId);
            }
            renderOrderedMateri();
        });

        function syncStagedFormVisibility() {
            const jenis = $('input[name="jenisTieBreaker"]:checked').val() || 'nilai';
            const showMateri = (jenis === 'nilai' || jenis === 'keduanya');
            const showAbsensi = (jenis === 'absensi' || jenis === 'keduanya');
            const showPrioritas = (jenis === 'keduanya');
            const perKelasOn = $('input[name="berlakuKelas"]:checked').val() === 'per_kelas';

            $('#cardUrutanPrioritas').toggle(showPrioritas);
            $('#cardKriteriaMateri').toggle(showMateri);
            $('#cardKriteriaAbsensi').toggle(showAbsensi);
            $('#boxOverridePerKelas').toggle(showMateri && perKelasOn);

            if (jenis === 'keduanya') {
                const prioVal = $('input[name="urutanPrioritas"]:checked').val();
                if (prioVal === 'absensi_dulu') {
                    $('#badgeStepAbsensi').text('Langkah 3');
                    $('#badgeStepMateri').text('Langkah 4');
                } else {
                    $('#badgeStepMateri').text('Langkah 3');
                    $('#badgeStepAbsensi').text('Langkah 4');
                }
            } else {
                $('#badgeStepMateri').text('Langkah 2');
                $('#badgeStepAbsensi').text('Langkah 2');
            }

            renderDeteksiMateri();
            updatePreviewAturan();
        }

        $('input[name="jenisTieBreaker"]').on('change', function() {
            const jenis = $(this).val();
            if ((jenis === 'nilai' || jenis === 'keduanya') && selectedMateriIds.length === 0) {
                ALL_MATERI.forEach(function(m) {
                    const nama = (m.NamaMateri || '').toLowerCase();
                    if (nama.includes('qur') || nama.includes('iqra')) {
                        selectedMateriIds.push(String(m.IdMateri));
                        $(`#chkMat_${CSS.escape(String(m.IdMateri))}`).prop('checked', true);
                    }
                });
                renderOrderedMateri();
            }
            syncStagedFormVisibility();
        });

        $('input[name="urutanPrioritas"], input[name="urutanAbsensi"]').on('change', syncStagedFormVisibility);

        $('input[name="berlakuKelas"]').on('change', syncStagedFormVisibility);

        syncStagedFormVisibility();

        $(document).on('change', '.sel-override-mode', function() {
            const tr = $(this).closest('tr');
            const kId = String($(this).data('kelas-id'));
            const mode = $(this).val();
            tr.find('.override-materi-panel').toggle(mode === 'khusus_materi');
            const lbl = tr.find('.lbl-override-info');
            if (mode === 'khusus_materi') {
                lbl.hide();
                // Jika belum ada materi dipilih untuk kelas ini, bantu pilih yang cocok dengan utama atau Qur'an/Iqra
                if (!overrideMateriMap[kId] || overrideMateriMap[kId].length === 0) {
                    const preselected = [];
                    tr.find('.chk-override-materi').each(function() {
                        const mId = String($(this).val());
                        const mObj = getMateriById(mId);
                        const nama = (mObj?.NamaMateri || '').toLowerCase();
                        if (selectedMateriIds.includes(mId) || nama.includes('qur') || nama.includes('iqra')) {
                            preselected.push(mId);
                            $(this).prop('checked', true);
                        }
                    });
                    overrideMateriMap[kId] = preselected;
                    renderOverrideOrderedList(kId);
                }
            } else {
                lbl.text(mode === 'nonaktif' ? 'Hanya memakai nilai rata-rata.' : 'Mengikuti pengaturan utama.').show();
            }
        });

        $(document).on('change', '.chk-override-materi', function() {
            const kId = String($(this).data('kelas-id'));
            const mId = String($(this).val());
            if (!overrideMateriMap[kId]) overrideMateriMap[kId] = [];
            if ($(this).is(':checked')) {
                if (!overrideMateriMap[kId].includes(mId)) overrideMateriMap[kId].push(mId);
            } else {
                overrideMateriMap[kId] = overrideMateriMap[kId].filter(id => id !== mId);
            }
            renderOverrideOrderedList(kId);
        });

        renderOrderedMateri();
        renderOverridePerKelas();
        updatePreviewAturan();

        if (IS_READ_ONLY) {
            $('.card-body').find('input, select, button').prop('disabled', true);
        }
    });
</script>
<?= $this->endSection(); ?>
