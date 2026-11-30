<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-check-circle mr-1"></i> <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <i class="fas fa-exclamation-triangle mr-1"></i> <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <div class="card card-primary card-outline shadow-sm">
        <div class="card-header bg-white">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-magic text-primary mr-2"></i>Generate Penerima Penghargaan Otomatis
            </h3>
        </div>
        <form action="<?= base_url('backend/penghargaan/generate/preview') ?>" method="post">
            <?= csrf_field() ?>
            <div class="card-body">
                <!-- Informasi Proses & Fungsi Field (Default Collapse) -->
                <div class="card border-info mb-3">
                    <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between" style="cursor: pointer;" data-toggle="collapse" data-target="#guideGenerateCollapse" aria-expanded="false" aria-controls="guideGenerateCollapse">
                        <span class="text-sm font-weight-bold text-info">
                            <i class="fas fa-info-circle mr-1"></i> Panduan Proses Generate &amp; Penjelasan Field
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-info ml-auto">
                            <i class="fas fa-chevron-down mr-1"></i> Detail
                        </button>
                    </div>
                    <div id="guideGenerateCollapse" class="collapse">
                        <div class="card-body py-2 px-3 text-sm bg-white">
                            <p class="mb-2">
                                <strong>Alur Proses:</strong>
                            </p>
                            <ol class="pl-3 mb-2">
                                <li>Sistem mengambil data <strong>santri aktif</strong> pada <code>tbl_kelas_santri (Status = 1)</code> sesuai <em>Tahun Ajaran</em> yang dipilih.</li>
                                <li>Sistem menghitung nilai rata-rata, persentase kehadiran, dan skor gabungan sesuai <em>Semester</em>, <em>Jenis Penghargaan</em>, serta kriteria/bobot yang berlaku.</li>
                                <li>Hasil perhitungan ditampilkan di halaman <strong>Preview Kandidat</strong> terlebih dahulu agar Anda dapat meninjau, mencentang/menghapus penerima, dan memberi catatan khusus sebelum disimpan sebagai <strong>Draft</strong> (belum tampil di portal santri sampai di-<em>Release</em>).</li>
                            </ol>
                            <p class="mb-1"><strong>Fungsi Setiap Field:</strong></p>
                            <ul class="pl-3 mb-0">
                                <li><strong>Tahun Ajaran:</strong> Menentukan periode data kelas santri, nilai, dan absensi yang akan dihitung.</li>
                                <li><strong>Semester:</strong> Sumber periode nilai &amp; absensi (<em>Ganjil</em>, <em>Genap</em>, atau gabungan <em>Tahunan</em>).</li>
                                <li><strong>Momen Penerbitan:</strong> Penanda acara penyerahan sertifikat (misal Rapor Ganjil, Kenaikan Kelas, Munaqosah).</li>
                                <li><strong>Jenis Penghargaan:</strong> Menentukan rumus seleksi (akademik, kehadiran, gabungan, atau syarat khusus seperti nilai 100 / 0 alpha) serta kuota pemenang.</li>
                                <li><strong>Scope Perhitungan:</strong> Menentukan cakupan pemeringkatan kandidat (<em>Per Kelas</em>, <em>Per Jenjang</em>, atau <em>Semua Kelas Se-TPQ</em>).</li>
                                <li><strong>Pilih Kelas / Jenjang:</strong> Filter kelas (bisa pilih lebih dari satu kelas atau <em>Semua Kelas</em>) atau jenjang saat scope Per Kelas / Per Jenjang dipilih.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Tahun Ajaran</label>
                        <select name="IdTahunAjaran" id="selectTahunAjaran" class="form-control" required>
                            <?php if (!empty($tahunAjaranList)): ?>
                                <?php foreach ($tahunAjaranList as $ta): ?>
                                    <option value="<?= esc($ta['IdTahunAjaran']) ?>" <?= $idTahunAjaran == $ta['IdTahunAjaran'] ? 'selected' : '' ?>>
                                        <?= esc($ta['IdTahunAjaran']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="<?= esc($idTahunAjaran) ?>"><?= esc($idTahunAjaran) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-4 form-group">
                        <label>Semester</label>
                        <select name="Semester" id="selectSemester" class="form-control" required>
                            <option value="Ganjil">Semester Ganjil</option>
                            <option value="Genap">Semester Genap</option>
                            <option value="Tahunan">Tahunan (Ganjil + Genap)</option>
                        </select>
                    </div>

                    <div class="col-md-4 form-group">
                        <label>Momen Penerbitan</label>
                        <select name="Momen" class="form-control" required>
                            <option value="ganjil" <?= $setting['MomenAktif'] === 'ganjil' ? 'selected' : '' ?>>Serah Terima Rapor Ganjil</option>
                            <option value="genap" <?= $setting['MomenAktif'] === 'genap' ? 'selected' : '' ?>>Serah Terima Rapor Genap</option>
                            <option value="kenaikan" <?= $setting['MomenAktif'] === 'kenaikan' ? 'selected' : '' ?>>Kenaikan Kelas / Wisuda</option>
                            <option value="munaqosah" <?= $setting['MomenAktif'] === 'munaqosah' ? 'selected' : '' ?>>Pasca Munaqosah</option>
                            <option value="kapansaja" <?= $setting['MomenAktif'] === 'kapansaja' ? 'selected' : '' ?>>Event / Kapan Saja</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Jenis Penghargaan</label>
                        <select name="IdJenis" id="selectJenis" class="form-control" required>
                            <option value="">-- Pilih Jenis Penghargaan --</option>
                            <?php foreach ($listJenis as $j): ?>
                                <?php $optLabel = '[' . $j['Kode'] . '] ' . $j['NamaPenghargaan'] . ' (' . ucfirst($j['Kategori']) . ')'; ?>
                                <option value="<?= $j['Id'] ?>" data-label="<?= esc($optLabel) ?>">
                                    <?= esc($optLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small id="jenisUsedHint" class="text-warning d-none mt-1">
                            <i class="fas fa-ban mr-1"></i> Jenis yang bertanda <strong>(Sudah Digenerate)</strong> dinonaktifkan agar tidak ganda pada Tahun Ajaran &amp; Semester yang sama.
                        </small>
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Scope Perhitungan</label>
                        <?php if (!empty($roleCtx['isGuruOnly'])): ?>
                            <input type="hidden" name="Scope" id="scopeSelect" value="kelas">
                            <input type="text" class="form-control" value="Per Kelas (Wali Kelas)" readonly>
                        <?php else: ?>
                            <select name="Scope" id="scopeSelect" class="form-control" required>
                                <option value="kelas">Per Kelas (Juara / Terbaik di Masing-masing Kelas)</option>
                                <option value="jenjang">Per Jenjang (Juara Lembaga Lintas Kelas)</option>
                                <option value="semua">Semua Kelas Se-TPQ</option>
                            </select>
                        <?php endif; ?>
                        <div id="scopeDescBox" class="mt-2 p-2 rounded border bg-light text-xs text-dark"></div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group" id="wrapKelas">
                        <label>Pilih Kelas <small class="text-muted">(Bisa pilih lebih dari satu atau Semua Kelas)</small></label>
                        <select name="IdKelas[]" id="selectKelas" class="form-control select2-kelas" multiple="multiple" data-placeholder="-- Pilih satu atau beberapa kelas --" style="width: 100%;">
                            <option value="__ALL__">Semua Kelas</option>
                            <?php foreach ($listKelas as $k): ?>
                                <?php if (stripos((string) ($k['NamaKelas'] ?? ''), 'alumni') !== false) continue; ?>
                                <option value="<?= esc($k['IdKelas']) ?>"><?= esc($k['NamaKelas']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6 form-group d-none" id="wrapJenjang">
                        <label>Pilih Jenjang</label>
                        <select name="NamaJenjang" class="form-control">
                            <option value="">-- Pilih Jenjang --</option>
                            <?php foreach ($listJenjang as $nj): ?>
                                <option value="<?= esc($nj) ?>"><?= esc($nj) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($listJenjang)): ?>
                            <small class="text-danger">Belum ada jenjang terdaftar. Silakan atur di menu <a href="<?= base_url('backend/penghargaan/jenjang') ?>">Jenjang Kelas</a>.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white text-right">
                <a href="<?= base_url('backend/penghargaan/dashboard') ?>" class="btn btn-secondary btn-sm mr-1">Kembali</a>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-calculator mr-1"></i> Hitung &amp; Preview Kandidat
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const scopeSelect = document.getElementById('scopeSelect');
    const wrapKelas = document.getElementById('wrapKelas');
    const wrapJenjang = document.getElementById('wrapJenjang');
    const scopeDescBox = document.getElementById('scopeDescBox');

    const scopeDescriptions = {
        kelas: '<strong>Maksud &amp; Fungsi:</strong> Menghitung dan memeringkat kandidat <strong>di dalam masing-masing kelas secara terpisah</strong>. Anda dapat memilih satu kelas, beberapa kelas sekaligus, atau <em>Semua Kelas</em>.<br><strong>Contoh:</strong> Jika kuota pemenang = 3 dan Anda memilih <em>Kelas 1A</em> &amp; <em>Kelas 1B</em>, sistem mengambil <strong>3 terbaik dari Kelas 1A</strong> (#1-#3) dan <strong>3 terbaik dari Kelas 1B</strong> (#1-#3). Cocok untuk <em>Juara Kelas</em>.',
        jenjang: '<strong>Maksud &amp; Fungsi:</strong> Menggabungkan seluruh santri dari semua kelas dalam <strong>1 jenjang yang sama</strong>, lalu memeringkatnya lintas kelas (pengelompokan jenjang diatur di menu <em>Jenjang Kelas</em>).<br><strong>Contoh:</strong> Jenjang <em>Ula</em> berisi kelas 1A, 1B, dan 1C. Sistem membandingkan semua santri 1A-1C menjadi satu peringkat untuk mencari <strong>Juara Umum Jenjang Ula</strong>.',
        semua: '<strong>Maksud &amp; Fungsi:</strong> Menggabungkan seluruh santri aktif <strong>dari semua kelas di TPQ</strong> menjadi satu kompetisi tunggal untuk mencari peringkat terbaik tingkat lembaga.<br><strong>Contoh:</strong> Cocok untuk penghargaan tingkat TPQ seperti <em>Juara Umum TPQ</em>, <em>Santri Teladan Se-TPQ</em>, atau <em>Kehadiran Sempurna Se-TPQ</em>.'
    };

    function toggleScope() {
        const val = scopeSelect.value;
        wrapKelas.classList.toggle('d-none', val !== 'kelas');
        wrapJenjang.classList.toggle('d-none', val !== 'jenjang');
        if (scopeDescBox) {
            scopeDescBox.innerHTML = scopeDescriptions[val] || '';
        }
    }

    scopeSelect.addEventListener('change', toggleScope);
    toggleScope();

    // Nonaktifkan Jenis Penghargaan yang sudah pernah digenerate pada TA & Semester terpilih
    const usedJenisMap = <?= json_encode($usedJenisMap ?? []) ?>;
    const selectTA = document.getElementById('selectTahunAjaran');
    const selectSem = document.getElementById('selectSemester');
    const selectJenis = document.getElementById('selectJenis');
    const jenisUsedHint = document.getElementById('jenisUsedHint');

    function syncUsedJenisOptions() {
        if (!selectTA || !selectSem || !selectJenis) return;
        const key = selectTA.value + '|' + selectSem.value;
        const usedIds = (usedJenisMap[key] || []).map(Number);
        let hasDisabled = false;

        Array.from(selectJenis.options).forEach(function (opt) {
            if (!opt.value) return;
            const baseLabel = opt.dataset.label || opt.textContent;
            const isUsed = usedIds.indexOf(Number(opt.value)) !== -1;
            opt.disabled = isUsed;
            opt.textContent = isUsed ? (baseLabel + ' (Sudah Digenerate)') : baseLabel;
            if (isUsed) {
                hasDisabled = true;
                if (selectJenis.value === opt.value) {
                    selectJenis.value = '';
                }
            }
        });

        if (jenisUsedHint) {
            jenisUsedHint.classList.toggle('d-none', !hasDisabled);
        }
    }

    if (selectTA) selectTA.addEventListener('change', syncUsedJenisOptions);
    if (selectSem) selectSem.addEventListener('change', syncUsedJenisOptions);
    syncUsedJenisOptions();
});

window.addEventListener('load', function () {
    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        const $kelas = jQuery('#selectKelas');
        $kelas.select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih satu atau beberapa kelas --',
            allowClear: true,
            closeOnSelect: false,
            width: '100%'
        });

        // Jika "Semua Kelas" (__ALL__) dipilih, bersihkan pilihan kelas satuan (dan sebaliknya)
        $kelas.on('select2:select', function (e) {
            const picked = e.params && e.params.data ? e.params.data.id : '';
            const vals = $kelas.val() || [];
            if (picked === '__ALL__') {
                $kelas.val(['__ALL__']).trigger('change.select2');
            } else if (vals.indexOf('__ALL__') !== -1) {
                $kelas.val(vals.filter(function (v) { return v !== '__ALL__'; })).trigger('change.select2');
            }
        });
    }
});
</script>

<?= $this->endSection(); ?>
