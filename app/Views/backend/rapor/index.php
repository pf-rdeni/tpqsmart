<?= $this->extend('backend/template/template') ?>

<?= $this->section('content') ?>
<div class="col-12">
    <!-- Card Informasi Alur Proses -->
    <div class="card card-info collapsed-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i> Panduan Alur Proses Rapor Santri
            </h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <h5 class="mb-3"><i class="fas fa-list-ol text-primary"></i> Alur Proses:</h5>
                    <ol class="mb-4">
                        <li class="mb-2">
                            <strong>Pilih Kelas:</strong> Gunakan tab di atas untuk memilih kelas yang ingin dikelola.
                        </li>
                        <li class="mb-2">
                            <strong>Lihat Statistik:</strong> Di bagian atas setiap kelas, terdapat card informasi yang menampilkan:
                            <ul class="mt-2">
                                <li><strong>Card Tanda Tangan:</strong> Menampilkan jumlah rapor yang sudah dan belum ditandatangani oleh Wali Kelas atau Kepala Sekolah</li>
                                <li><strong>Card Cetak:</strong> Menampilkan jumlah rapor yang akan dicetak</li>
                                <li><strong>Card Catatan & Absensi:</strong> Menampilkan tabel statistik jumlah santri yang sudah dan belum mengisi catatan/absensi</li>
                            </ul>
                        </li>
                        <li class="mb-2">
                            <strong>Atur Absensi:</strong> Klik toggle switch <span class="badge badge-info">Absensi</span> pada kolom Aksi untuk mengisi data absensi (Izin, Alfa, Sakit).
                            Toggle switch akan berubah warna menjadi hijau saat aktif. Anda dapat menggunakan tombol <span class="badge badge-info"><i class="fas fa-sync-alt"></i> Generate</span> di modal untuk mengambil data dari tabel absensi otomatis.
                        </li>
                        <li class="mb-2">
                            <strong>Atur Catatan:</strong> Klik toggle switch <span class="badge badge-success">Catatan</span> pada kolom Aksi untuk mengatur catatan rapor.
                            Sistem akan menampilkan catatan default berdasarkan nilai rata-rata santri. Jika tersedia beberapa opsi catatan (Spesifik Kelas, Spesifik TPQ, Umum),
                            Anda dapat memilih dari dropdown. Anda juga dapat menambahkan catatan khusus dari wali kelas.
                        </li>
                        <li class="mb-2">
                            <strong>Cetak Rapor:</strong>
                            <ul class="mt-2">
                                <li>Klik tombol <span class="badge badge-warning"><i class="fas fa-print"></i> Cetak Rapor</span> pada kolom Aksi untuk mencetak rapor individual</li>
                                <li>Klik tombol <span class="badge badge-primary"><i class="fas fa-print"></i> Cetak Semua Rapor</span> di card untuk mencetak semua rapor dalam satu kelas sekaligus</li>
                            </ul>
                        </li>
                        <li class="mb-2">
                            <strong>Tanda Tangan QR:</strong>
                            <ul class="mt-2">
                                <li><strong>Wali Kelas:</strong> Klik tombol <span class="badge badge-info"><i class="fas fa-signature"></i> Tanda Tangan QR Semua Wali Kelas</span> di card untuk menandatangani semua rapor sekaligus.
                                    Tombol akan berubah menjadi <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Batalkan TTD</span> jika semua rapor sudah ditandatangani.</li>
                                <li><strong>Kepala Sekolah:</strong> Klik tombol <span class="badge badge-success"><i class="fas fa-signature"></i> Tanda Tangan QR Semua Kepala Sekolah</span> di card untuk menandatangani semua rapor sekaligus.
                                    Tombol akan berubah menjadi <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Batalkan TTD</span> jika semua rapor sudah ditandatangani.</li>
                            </ul>
                            <small class="text-muted">Catatan: Tanda tangan dilakukan secara bulk untuk semua santri dalam kelas. Jika semua sudah ditandatangani, Anda dapat membatalkan dengan klik tombol "Batalkan TTD".</small>
                        </li>
                    </ol>

                    <div class="alert alert-info mb-0">
                        <h5 class="alert-heading"><i class="fas fa-lightbulb"></i> Tips:</h5>
                        <ul class="mb-0">
                            <li>Toggle switch <strong>Absensi</strong> dan <strong>Catatan</strong> berfungsi untuk menampilkan/menyembunyikan informasi di rapor PDF. Warna hijau = aktif, merah = tidak aktif.</li>
                            <li>Data absensi dan catatan akan tersimpan secara otomatis setelah Anda klik tombol <strong>Simpan</strong> di modal. Popup berhasil akan otomatis tertutup setelah 1.5 detik.</li>
                            <li>Statistik di card akan otomatis terupdate setelah Anda menyimpan absensi atau catatan, tanpa perlu reload halaman.</li>
                            <li>Catatan default dipilih secara otomatis berdasarkan prioritas: <strong>Spesifik Kelas</strong> → <strong>Spesifik TPQ</strong> → <strong>Umum</strong>.</li>
                            <li>Jika ada beberapa opsi catatan untuk nilai yang sama, dropdown akan muncul untuk memilih sumber catatan yang diinginkan.</li>
                            <li>Card statistik menampilkan informasi real-time tentang status pengisian absensi, catatan, dan tanda tangan untuk setiap kelas.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <h3 class="card-title mb-2 mb-md-0"><?= $page_title ?> - Semester <?= $semester ?> - Tahun Ajaran <?= convertTahunAjaran(session()->get('IdTahunAjaran')) ?></h3>
            <div class="d-flex align-items-center ml-auto">
                <label for="filterSemesterRapor" class="mb-0 mr-2 font-weight-normal text-sm">Pilih Semester:</label>
                <select id="filterSemesterRapor" class="form-control form-control-sm" style="width: auto;" onchange="window.location.href='<?= base_url('backend/rapor/index') ?>/' + this.value;">
                    <option value="Ganjil" <?= ($semester === 'Ganjil') ? 'selected' : '' ?>>Semester Ganjil</option>
                    <option value="Genap" <?= ($semester === 'Genap') ? 'selected' : '' ?>>Semester Genap</option>
                </select>
            </div>
        </div>
        <div class="card-body">
            <!-- Tab Navigation -->
            <div class="card card-primary card-tabs">
                <div class="card-header p-0 pt-1">
                    <ul class="nav nav-tabs flex-wrap justify-content-start justify-content-md-between" id="kelasTab" role="tablist">
                        <?php foreach ($dataKelas as $kelas) : ?>
                            <li class="nav-item flex-fill mx-1 my-md-0 my-1">
                                <a class="nav-link border-white text-center <?= $kelas->IdKelas === $dataKelas[0]->IdKelas ? 'active' : '' ?>"
                                    id="tab-<?= $kelas->IdKelas ?>"
                                    data-toggle="tab"
                                    href="#kelas-<?= $kelas->IdKelas ?>"
                                    role="tab"
                                    aria-controls="kelas-<?= $kelas->IdKelas ?>"
                                    aria-selected="<?= $kelas->IdKelas === $dataKelas[0]->IdKelas ? 'true' : 'false' ?>">
                                    <?= $kelas->NamaKelas ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <br>
                <div class="card-body">
                    <div class="tab-content" id="kelasTabContent">
                        <?php foreach ($dataKelas as $kelas) : ?>
                            <div class="tab-pane fade <?= $kelas->IdKelas === $dataKelas[0]->IdKelas ? 'show active' : '' ?>"
                                id="kelas-<?= $kelas->IdKelas ?>"
                                role="tabpanel"
                                aria-labelledby="tab-<?= $kelas->IdKelas ?>">
                                <div class="table-responsive">
                                    <div class="mb-3">
                                        <div class="row">
                                            <?php
                                            // Cek hak akses tanda tangan Kepala Sekolah, Wali Kelas, atau Operator
                                            $idTpqBtn = session()->get('IdTpq');
                                            $idGuruBtn = session()->get('IdGuru');
                                            $activeRoleBtn = session()->get('active_role');
                                            $isOperatorBtn = ($activeRoleBtn === 'operator') || (empty($activeRoleBtn) && in_groups('Operator'));
                                            $isKepalaSekolahBtn = false;
                                            $isWaliKelasBtn = false;

                                            if (!empty($idGuruBtn) && !empty($idTpqBtn)) {
                                                $helpFunctionModelBtn = new \App\Models\HelpFunctionModel();

                                                // Cek apakah user adalah Kepala Sekolah
                                                $jabatanDataBtn = $helpFunctionModelBtn->getStrukturLembagaJabatan($idGuruBtn, $idTpqBtn);
                                                if (!empty($jabatanDataBtn)) {
                                                    foreach ($jabatanDataBtn as $jabatan) {
                                                        if (isset($jabatan['NamaJabatan']) && in_array($jabatan['NamaJabatan'], ['Kepala TPQ', 'Kepala MDTA', 'Kepala MDA'])) {
                                                            $isKepalaSekolahBtn = true;
                                                            break;
                                                        }
                                                    }
                                                }

                                                // Cek apakah user adalah Wali Kelas untuk kelas ini
                                                if (!empty($guruKelasPermissions)) {
                                                    foreach ($guruKelasPermissions as $perm) {
                                                        if (
                                                            isset($perm['IdKelas']) && $perm['IdKelas'] == $kelas->IdKelas &&
                                                            isset($perm['NamaJabatan']) && $perm['NamaJabatan'] === 'Wali Kelas'
                                                        ) {
                                                            $isWaliKelasBtn = true;
                                                            break;
                                                        }
                                                    }
                                                }
                                            }

                                            $canSignWalas = ($isWaliKelasBtn || $isOperatorBtn);
                                            $canSignKepsek = $isKepalaSekolahBtn;

                                            // Cek status tanda tangan bulk untuk kelas ini
                                            $bulkStatus = $bulkSignatureStatus[$kelas->IdKelas] ?? null;
                                            $allSignedWalas = $bulkStatus && $bulkStatus['all_signed_walas'];
                                            $allSignedKepsek = $bulkStatus && $bulkStatus['all_signed_kepsek'];
                                            $totalSantri = $bulkStatus['total'] ?? 0;
                                            $ttdWalas = $bulkStatus['ttd_walas'] ?? 0;
                                            $ttdKepsek = $bulkStatus['ttd_kepsek'] ?? 0;
                                            $belumTtdWalas = $totalSantri - $ttdWalas;
                                            $belumTtdKepsek = $totalSantri - $ttdKepsek;

                                            // Statistik catatan dan absensi
                                            $jumlahCatatan = $bulkStatus['catatan'] ?? 0;
                                            $jumlahAbsensi = $bulkStatus['absensi'] ?? 0;
                                            $belumCatatan = $totalSantri - $jumlahCatatan;
                                            $belumAbsensi = $totalSantri - $jumlahAbsensi;

                                            // Status kelengkapan pengisian nilai kelas
                                            $nilaiSum = $kelasNilaiSummary[$kelas->IdKelas] ?? [
                                                'total' => $totalSantri,
                                                'sudah' => 0,
                                                'belum' => $totalSantri,
                                                'persentase' => 0,
                                                'all_complete' => false,
                                            ];
                                            $allNilaiComplete = !empty($nilaiSum['all_complete']);

                                            // 3 card sejajar: Tanda Tangan Rapor (gabungan Walas & Kepsek), Cetak Semua Rapor, dan Catatan & Absensi
                                            $cardColClass = 'col-12 col-md-6 col-lg-4 mb-3 d-flex';
                                            $ttdSections = [
                                                [
                                                    'role' => 'walas',
                                                    'title' => 'Wali Kelas',
                                                    'canSign' => $canSignWalas,
                                                    'allSigned' => $allSignedWalas,
                                                    'sudah' => $ttdWalas,
                                                    'belum' => $belumTtdWalas,
                                                    'btnSignClass' => 'btn-ttd-bulk-walas',
                                                    'btnCancelClass' => 'btn-cancel-ttd-walas',
                                                    'lockLabel' => 'Khusus Wali Kelas',
                                                ],
                                                [
                                                    'role' => 'kepsek',
                                                    'title' => 'Kepala Sekolah',
                                                    'canSign' => $canSignKepsek,
                                                    'allSigned' => $allSignedKepsek,
                                                    'sudah' => $ttdKepsek,
                                                    'belum' => $belumTtdKepsek,
                                                    'btnSignClass' => 'btn-ttd-bulk-kepsek',
                                                    'btnCancelClass' => 'btn-cancel-ttd-kepsek',
                                                    'lockLabel' => 'Khusus Kepala Sekolah',
                                                ],
                                            ];
                                            ?>

                                            <!-- Card Gabungan Tanda Tangan Rapor (Wali Kelas & Kepala Sekolah) -->
                                            <div class="<?= $cardColClass ?>">
                                                <div class="card w-100 mb-0 shadow-sm text-white <?= ($allSignedWalas && $allSignedKepsek) ? 'bg-gradient-success' : 'bg-gradient-info' ?>">
                                                    <div class="card-header border-0 pb-1 pt-2 px-3">
                                                        <h5 class="card-title mb-0 font-weight-bold" style="font-size: 0.95rem;">
                                                            <i class="fas fa-signature mr-1"></i> Tanda Tangan Rapor
                                                        </h5>
                                                        <div class="w-100"><small style="opacity: 0.9;">Wali Kelas &amp; Kepala Sekolah - Kelas <?= esc($kelas->NamaKelas) ?></small></div>
                                                    </div>
                                                    <div class="card-body pt-2 pb-3 px-3 d-flex flex-column justify-content-between" style="gap: 10px;">
                                                        <!-- Summary Status Pengisian Nilai Rapor -->
                                                        <div class="p-2 rounded bg-white text-dark shadow-xs">
                                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                                <span class="small font-weight-bold">Status Pengisian Nilai</span>
                                                                <span class="badge <?= $allNilaiComplete ? 'badge-success' : 'badge-warning' ?>">
                                                                    <?= $nilaiSum['sudah'] ?> / <?= $nilaiSum['total'] ?> Lengkap (<?= $nilaiSum['persentase'] ?>%)
                                                                </span>
                                                            </div>
                                                            <div class="progress" style="height: 8px;">
                                                                <div class="progress-bar <?= $allNilaiComplete ? 'bg-success' : 'bg-warning' ?>"
                                                                    role="progressbar"
                                                                    style="width: <?= $nilaiSum['persentase'] ?>%"
                                                                    aria-valuenow="<?= $nilaiSum['persentase'] ?>"
                                                                    aria-valuemin="0"
                                                                    aria-valuemax="100"></div>
                                                            </div>
                                                            <?php if (!$allNilaiComplete): ?>
                                                                <small class="text-danger d-block mt-1">
                                                                    <i class="fas fa-exclamation-triangle"></i> Masih ada <strong><?= $nilaiSum['belum'] ?></strong> santri nilainya belum lengkap.
                                                                </small>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php foreach ($ttdSections as $sec): ?>
                                                            <?php
                                                            $defaultTtdMode = ($sec['sudah'] > 0) ? 'qr' : 'manual';
                                                            $isDisabledSection = !$sec['canSign'];
                                                            ?>
                                                            <div class="p-2 rounded bg-white text-dark shadow-xs" style="<?= $isDisabledSection ? 'opacity: 0.65;' : '' ?>">
                                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                                    <span class="small font-weight-bold text-primary">
                                                                        <i class="fas fa-user-check mr-1"></i><?= esc($sec['title']) ?>
                                                                        <?php if ($isDisabledSection): ?>
                                                                            <small class="text-muted font-weight-normal">(<?= esc($sec['lockLabel']) ?>)</small>
                                                                        <?php endif; ?>
                                                                    </span>
                                                                </div>

                                                                <div class="btn-group btn-group-xs w-100 mb-1" role="group" style="<?= $isDisabledSection ? 'pointer-events: none;' : '' ?>">
                                                                    <label class="btn btn-outline-primary btn-xs mb-0 btn-ttd-mode-opt <?= ($defaultTtdMode === 'qr') ? 'active font-weight-bold' : '' ?> <?= $isDisabledSection ? 'disabled' : '' ?>" style="cursor: <?= $isDisabledSection ? 'not-allowed' : 'pointer' ?>;">
                                                                        <input type="radio" class="d-none radio-ttd-mode" name="ttdMode_<?= $sec['role'] ?>_<?= $kelas->IdKelas ?>" value="qr" data-role="<?= $sec['role'] ?>" data-kelas="<?= $kelas->IdKelas ?>" data-semester="<?= $semester ?>" data-nama-kelas="<?= esc($kelas->NamaKelas) ?>" data-has-qr="<?= ($sec['sudah'] > 0) ? '1' : '0' ?>" data-all-signed="<?= $sec['allSigned'] ? '1' : '0' ?>" <?= ($defaultTtdMode === 'qr') ? 'checked' : '' ?> <?= $isDisabledSection ? 'disabled' : '' ?>>
                                                                        <i class="fas fa-qrcode mr-1"></i> TTD QR
                                                                    </label>
                                                                    <label class="btn btn-outline-dark btn-xs mb-0 btn-ttd-mode-opt <?= ($defaultTtdMode === 'manual') ? 'active font-weight-bold' : '' ?> <?= $isDisabledSection ? 'disabled' : '' ?>" style="cursor: <?= $isDisabledSection ? 'not-allowed' : 'pointer' ?>;">
                                                                        <input type="radio" class="d-none radio-ttd-mode" name="ttdMode_<?= $sec['role'] ?>_<?= $kelas->IdKelas ?>" value="manual" data-role="<?= $sec['role'] ?>" data-kelas="<?= $kelas->IdKelas ?>" data-semester="<?= $semester ?>" data-nama-kelas="<?= esc($kelas->NamaKelas) ?>" data-has-qr="<?= ($sec['sudah'] > 0) ? '1' : '0' ?>" <?= ($defaultTtdMode === 'manual') ? 'checked' : '' ?> <?= $isDisabledSection ? 'disabled' : '' ?>>
                                                                        <i class="fas fa-pen-nib mr-1"></i> TTD Manual
                                                                    </label>
                                                                </div>

                                                                <div class="ttd-manual-section-<?= $sec['role'] ?>-<?= $kelas->IdKelas ?> small text-muted mt-1" style="display: <?= ($defaultTtdMode === 'manual') ? 'block' : 'none' ?>;">
                                                                    <i class="fas fa-info-circle text-info"></i> Dicetak tanpa QR Code (tanda tangan basah).
                                                                </div>

                                                                <div class="ttd-qr-section-<?= $sec['role'] ?>-<?= $kelas->IdKelas ?> mt-1" style="display: <?= ($defaultTtdMode === 'qr') ? 'block' : 'none' ?>;">
                                                                    <?php if ($sec['allSigned']): ?>
                                                                        <div class="small text-success font-weight-bold">
                                                                            <i class="fas fa-check-circle mr-1"></i> Dicetak dengan QR Code
                                                                        </div>
                                                                    <?php else: ?>
                                                                        <div class="small text-warning font-weight-bold">
                                                                            <i class="fas fa-clock mr-1"></i> Menunggu TTD QR (<?= $sec['sudah'] ?>/<?= $totalSantri ?>)
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="<?= $cardColClass ?>">
                                                <div class="card w-100 mb-0 shadow-sm text-white bg-gradient-primary">
                                                    <div class="card-header border-0 pb-1 pt-2 px-3">
                                                        <h5 class="card-title mb-0 font-weight-bold" style="font-size: 0.95rem;">
                                                            <i class="fas fa-print mr-1"></i> Cetak Semua Rapor
                                                        </h5>
                                                        <div class="w-100"><small style="opacity: 0.9;">Kelas <?= esc($kelas->NamaKelas) ?></small></div>
                                                    </div>
                                                    <div class="card-body pt-2 pb-3 px-3 d-flex flex-column justify-content-between">
                                                        <div>
                                                            <div class="form-group text-left mb-2">
                                                                <label for="tanggalCetak-<?= $kelas->IdKelas ?>" class="small mb-1"><strong>Tanggal Diserahkan:</strong></label>
                                                                <input type="date"
                                                                    class="form-control form-control-sm tanggal-cetak"
                                                                    id="tanggalCetak-<?= $kelas->IdKelas ?>"
                                                                    data-kelas="<?= $kelas->IdKelas ?>"
                                                                    data-semester="<?= $semester ?>"
                                                                    data-tahun-ajaran="<?= session()->get('IdTahunAjaran') ?>"
                                                                    value="<?= date('Y-m-d') ?>">
                                                            </div>
                                                            <div class="form-check text-left mb-2">
                                                                <input class="form-check-input checkbox-tanggal-cetak"
                                                                    type="checkbox"
                                                                    id="confirmTanggal-<?= $kelas->IdKelas ?>"
                                                                    data-kelas="<?= $kelas->IdKelas ?>"
                                                                    data-semester="<?= $semester ?>"
                                                                    data-tahun-ajaran="<?= session()->get('IdTahunAjaran') ?>">
                                                                <label class="form-check-label small" for="confirmTanggal-<?= $kelas->IdKelas ?>">
                                                                    Ya, tanggal tersebut sudah benar
                                                                </label>
                                                            </div>
                                                            <div class="form-group text-left mb-2">
                                                                <label for="peringatanRapor-<?= $kelas->IdKelas ?>" class="small mb-1"><strong>Peringkat di rapor:</strong></label>
                                                                <input type="text"
                                                                    class="form-control form-control-sm peringatan-rapor"
                                                                    id="peringatanRapor-<?= $kelas->IdKelas ?>"
                                                                    data-kelas="<?= $kelas->IdKelas ?>"
                                                                    data-semester="<?= $semester ?>"
                                                                    data-tahun-ajaran="<?= session()->get('IdTahunAjaran') ?>"
                                                                    data-max="<?= $totalSantri ?>"
                                                                    value="<?= ($totalSantri > 0 && $totalSantri < 10) ? $totalSantri : 10 ?>"
                                                                    placeholder="Jumlah peringkat besar">
                                                                <div class="btn-group btn-group-xs mt-1 w-100" role="group" aria-label="Opsi cepat peringkat">
                                                                    <button type="button" class="btn btn-light btn-xs border btn-quick-peringkat" data-kelas="<?= $kelas->IdKelas ?>" data-val="0" title="Tidak ada peringkat di rapor">0 (Tanpa)</button>
                                                                    <button type="button" class="btn btn-light btn-xs border btn-quick-peringkat" data-kelas="<?= $kelas->IdKelas ?>" data-val="3">3</button>
                                                                    <button type="button" class="btn btn-light btn-xs border btn-quick-peringkat" data-kelas="<?= $kelas->IdKelas ?>" data-val="5">5</button>
                                                                    <button type="button" class="btn btn-light btn-xs border btn-quick-peringkat" data-kelas="<?= $kelas->IdKelas ?>" data-val="10">10</button>
                                                                    <button type="button" class="btn btn-light btn-xs border btn-quick-peringkat" data-kelas="<?= $kelas->IdKelas ?>" data-val="<?= $totalSantri ?>">Semua</button>
                                                                </div>
                                                            </div>
                                                            <div class="form-group text-left mb-2">
                                                                <label class="small mb-1 d-block"><strong>Format File:</strong></label>
                                                                <div class="d-flex flex-wrap" style="gap: 12px;">
                                                                    <div class="custom-control custom-radio">
                                                                        <input class="custom-control-input format-cetak-bulk" type="radio"
                                                                            id="formatPdf-<?= $kelas->IdKelas ?>"
                                                                            name="formatCetakBulk_<?= $kelas->IdKelas ?>"
                                                                            value="pdf" checked>
                                                                        <label for="formatPdf-<?= $kelas->IdKelas ?>" class="custom-control-label small">1 File PDF</label>
                                                                    </div>
                                                                    <div class="custom-control custom-radio">
                                                                        <input class="custom-control-input format-cetak-bulk" type="radio"
                                                                            id="formatZip-<?= $kelas->IdKelas ?>"
                                                                            name="formatCetakBulk_<?= $kelas->IdKelas ?>"
                                                                            value="zip">
                                                                        <label for="formatZip-<?= $kelas->IdKelas ?>" class="custom-control-label small">ZIP (Per Santri)</label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <?php $hasAnyComplete = ($nilaiSum['sudah'] > 0); ?>
                                                            <button type="button"
                                                                class="btn btn-warning btn-sm btn-block btn-print-all <?= !$hasAnyComplete ? 'disabled' : '' ?>"
                                                                id="btnPrintAll-<?= $kelas->IdKelas ?>"
                                                                data-kelas="<?= $kelas->IdKelas ?>"
                                                                data-semester="<?= $semester ?>"
                                                                data-nilai-complete="<?= $hasAnyComplete ? '1' : '0' ?>"
                                                                <?= !$hasAnyComplete ? 'disabled title="Belum ada santri yang nilainya lengkap"' : '' ?>>
                                                                <i class="fas fa-print"></i> Cetak Rapor (<span class="print-selected-count-<?= $kelas->IdKelas ?>"><?= $nilaiSum['sudah'] ?></span> Terpilih)
                                                            </button>
                                                            <div class="mt-2" style="line-height: 1.3;">
                                                                <?php if ($hasAnyComplete): ?>
                                                                    <small>Info: Hanya santri yang tercentang pada tabel yang akan dicetak (default semua santri bernilai lengkap tercentang).</small>
                                                                <?php else: ?>
                                                                    <small class="text-warning"><i class="fas fa-lock"></i> Tombol cetak aktif jika minimal 1 santri nilainya sudah terisi lengkap.</small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="<?= $cardColClass ?>">
                                                <div class="card w-100 mb-0 shadow-sm text-white bg-gradient-secondary">
                                                    <div class="card-header border-0 pb-1 pt-2 px-3">
                                                        <h5 class="card-title mb-0 font-weight-bold" style="font-size: 0.95rem;">
                                                            <i class="fas fa-tasks mr-1"></i> Catatan &amp; Absensi
                                                        </h5>
                                                        <div class="w-100"><small style="opacity: 0.9;">Kelas <?= esc($kelas->NamaKelas) ?></small></div>
                                                    </div>
                                                    <div class="card-body pt-2 pb-3 px-3 d-flex flex-column justify-content-between">
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-bordered mb-0 bg-white text-dark rounded overflow-hidden" data-no-datatable="true">
                                                                <thead class="thead-light">
                                                                    <tr>
                                                                        <th class="text-left">Aksi</th>
                                                                        <th class="text-center text-success">Sudah</th>
                                                                        <th class="text-center text-warning">Belum</th>
                                                                        <th class="text-center" style="width: 82px;">Bulk</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <tr>
                                                                        <td class="text-left align-middle text-nowrap">
                                                                            <i class="fas fa-calendar-check text-info"></i> Absensi
                                                                        </td>
                                                                        <td class="text-center align-middle">
                                                                            <strong class="text-success stat-absensi-sudah" data-kelas="<?= $kelas->IdKelas ?>"><?= $jumlahAbsensi ?></strong>
                                                                        </td>
                                                                        <td class="text-center align-middle">
                                                                            <strong class="text-warning stat-absensi-belum" data-kelas="<?= $kelas->IdKelas ?>"><?= $belumAbsensi ?></strong>
                                                                        </td>
                                                                        <td class="text-center align-middle">
                                                                            <label class="toggle-switch toggle-switch-absensi mb-0" title="Aktifkan / Nonaktifkan Absensi Semua Santri (Auto Generate)">
                                                                                <input type="checkbox"
                                                                                    class="toggle-switch-input checkbox-bulk-absensi"
                                                                                    data-kelas="<?= $kelas->IdKelas ?>"
                                                                                    data-semester="<?= $semester ?>"
                                                                                    <?= ($totalSantri > 0 && $jumlahAbsensi == $totalSantri) ? 'checked' : '' ?>>
                                                                                <span class="toggle-switch-slider">
                                                                                    <span class="toggle-switch-label-on">Semua</span>
                                                                                    <span class="toggle-switch-label-off">Semua</span>
                                                                                </span>
                                                                            </label>
                                                                        </td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td class="text-left align-middle text-nowrap">
                                                                            <i class="fas fa-sticky-note text-warning"></i> Catatan
                                                                        </td>
                                                                        <td class="text-center align-middle">
                                                                            <strong class="text-success stat-catatan-sudah" data-kelas="<?= $kelas->IdKelas ?>"><?= $jumlahCatatan ?></strong>
                                                                        </td>
                                                                        <td class="text-center align-middle">
                                                                            <strong class="text-warning stat-catatan-belum" data-kelas="<?= $kelas->IdKelas ?>"><?= $belumCatatan ?></strong>
                                                                        </td>
                                                                        <td class="text-center align-middle">
                                                                            <label class="toggle-switch toggle-switch-catatan mb-0" title="Aktifkan / Nonaktifkan Catatan Semua Santri">
                                                                                <input type="checkbox"
                                                                                    class="toggle-switch-input checkbox-bulk-catatan"
                                                                                    data-kelas="<?= $kelas->IdKelas ?>"
                                                                                    data-semester="<?= $semester ?>"
                                                                                    <?= ($totalSantri > 0 && $jumlahCatatan == $totalSantri) ? 'checked' : '' ?>>
                                                                                <span class="toggle-switch-slider">
                                                                                    <span class="toggle-switch-label-on">Semua</span>
                                                                                    <span class="toggle-switch-label-off">Semua</span>
                                                                                </span>
                                                                            </label>
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="mt-2" style="line-height: 1.3;">
                                                            <small>Info: Gunakan toggle <strong>Bulk</strong> untuk mengaktifkan seluruh santri di kelas ini (Absensi otomatis digenerate), atau toggle per baris.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php
                                        // Tampilkan tombol setting mapping hanya untuk Wali Kelas dan jika setting aktif
                                        $isWaliKelas = false;
                                        $mappingEnabled = false;

                                        if (!empty($guruKelasPermissions)) {
                                            foreach ($guruKelasPermissions as $perm) {
                                                if (
                                                    isset($perm['IdKelas']) && $perm['IdKelas'] == $kelas->IdKelas &&
                                                    isset($perm['NamaJabatan']) && $perm['NamaJabatan'] === 'Wali Kelas'
                                                ) {
                                                    $isWaliKelas = true;
                                                    break;
                                                }
                                            }
                                        }

                                        if ($isWaliKelas) {
                                            $toolsModel = new \App\Models\ToolsModel();
                                            $idTpq = session()->get('IdTpq');
                                            $mappingEnabled = $toolsModel->getSetting($idTpq, 'MappingWaliKelas');
                                        }
                                        ?>
                                        <?php if ($isWaliKelas && $mappingEnabled): ?>
                                            <a href="<?= base_url('backend/rapor/settingMappingWaliKelas/' . $kelas->IdKelas) ?>"
                                                class="btn btn-info btn-sm">
                                                <i class="fas fa-users-cog"></i> Setting Mapping Wali Kelas
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php
                                    // Filter dan urutkan data santri kelas ini berdasarkan Rangking (selaras dengan halaman Rangking)
                                    $kelasNilaiList = array_values(array_filter($nilai ?? [], static function ($row) use ($kelas) {
                                        return isset($row->IdKelas) && $row->IdKelas == $kelas->IdKelas;
                                    }));
                                    usort($kelasNilaiList, static function ($a, $b) {
                                        $rA = $a->Rangking ?? null;
                                        $rB = $b->Rangking ?? null;
                                        if ($rA === null && $rB === null) return 0;
                                        if ($rA === null) return 1;
                                        if ($rB === null) return -1;
                                        return (int)$rA <=> (int)$rB;
                                    });

                                    $firstRowKelas = $kelasNilaiList[0] ?? null;
                                    $tieConfig = is_object($firstRowKelas) ? ($firstRowKelas->TieConfig ?? ['aktif' => false]) : ['aktif' => false];
                                    $tieMateriNames = is_object($firstRowKelas) ? ($firstRowKelas->TieMateriNames ?? []) : [];
                                    $showMateriTie = !empty($tieConfig['aktif']) && !empty($tieConfig['nilai_materi']['aktif']) && !empty($tieConfig['nilai_materi']['materi_ids']);
                                    $showAbsensiTie = !empty($tieConfig['aktif']) && !empty($tieConfig['absensi']['aktif']);

                                    $kriteriaParts = ['Nilai Rata-Rata'];
                                    if (!empty($tieConfig['aktif'])) {
                                        foreach (($tieConfig['urutan_prioritas'] ?? []) as $blok) {
                                            if ($blok === 'nilai_materi' && $showMateriTie) {
                                                $mNames = array_map(static fn($id) => $tieMateriNames[$id] ?? $id, $tieConfig['nilai_materi']['materi_ids']);
                                                $kriteriaParts[] = 'Materi (' . implode(' → ', $mNames) . ')';
                                            } elseif ($blok === 'absensi' && $showAbsensiTie) {
                                                $absUrutan = $tieConfig['absensi']['urutan'] ?? ['alfa_asc', 'hadir_desc'];
                                                if (count($absUrutan) === 1 && $absUrutan[0] === 'hadir_desc') {
                                                    $absOrder = 'Hanya Hadir terbanyak';
                                                } elseif (count($absUrutan) === 1 && $absUrutan[0] === 'alfa_asc') {
                                                    $absOrder = 'Hanya Alfa tersedikit';
                                                } elseif (($absUrutan[0] ?? 'alfa_asc') === 'hadir_desc') {
                                                    $absOrder = 'Hadir terbanyak → Alfa tersedikit';
                                                } else {
                                                    $absOrder = 'Alfa tersedikit → Hadir terbanyak';
                                                }
                                                $kriteriaParts[] = 'Absensi (' . $absOrder . ')';
                                            }
                                        }
                                    }

                                    $nilaiSamaMap = [];
                                    $rankKembarMap = [];
                                    foreach ($kelasNilaiList as $rowItem) {
                                        $nAvg = (float)($rowItem->NilaiRataRata ?? 0);
                                        $nRank = $rowItem->Rangking ?? null;
                                        $nNama = $rowItem->NamaSantri ?? '-';
                                        if ($nAvg > 0) {
                                            $keyAvg = (string)$nAvg;
                                            $nilaiSamaMap[$keyAvg]['avg'] = $nAvg;
                                            $nilaiSamaMap[$keyAvg]['items'][] = ['nama' => $nNama, 'rank' => $nRank];
                                        }
                                        if (!empty($nRank)) {
                                            $rankKembarMap[(int)$nRank][] = $nNama;
                                        }
                                    }
                                    $nilaiSamaGroups = array_filter($nilaiSamaMap, static fn($g) => count($g['items']) > 1);
                                    $rankKembarGroups = array_filter($rankKembarMap, static fn($names) => count($names) > 1);
                                    ?>
                                    <div class="alert alert-light border py-2 px-3 mb-2 text-sm">
                                        <div>
                                            <i class="fas fa-balance-scale text-primary mr-1"></i>
                                            <strong>Kriteria Penentuan Rangking:</strong> <?= htmlspecialchars(implode(' → ', $kriteriaParts)) ?>
                                            <span class="text-muted">(jika masih sama, rangking kembar)</span>
                                        </div>
                                        <?php if (!empty($nilaiSamaGroups)): ?>
                                            <div class="mt-2 pt-2 border-top">
                                                <i class="fas fa-exclamation-triangle text-warning mr-1"></i>
                                                <strong>Terdeteksi <?= count($nilaiSamaGroups) ?> kelompok nilai rata-rata yang sama:</strong>
                                                <ul class="mb-0 pl-4 mt-1">
                                                    <?php foreach ($nilaiSamaGroups as $grp):
                                                        $avgFormatted = number_format(round($grp['avg'], 1), 1, ',', '.');
                                                        $santriLabels = array_map(
                                                            static fn($it) => htmlspecialchars($it['nama']) . ' (Rank ' . ($it['rank'] ?? '-') . ')',
                                                            $grp['items']
                                                        );
                                                    ?>
                                                        <li>Nilai <strong><?= $avgFormatted ?></strong>: <?= implode(', ', $santriLabels) ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                                <?php if (!empty($rankKembarGroups)): ?>
                                                    <small class="d-block text-danger mt-1">
                                                        <i class="fas fa-info-circle mr-1"></i>
                                                        Terdapat <strong><?= count($rankKembarGroups) ?> peringkat kembar</strong> (Rank <?= implode(', ', array_keys($rankKembarGroups)) ?>) yang perlu ditinjau guru secara manual.
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <table class="table table-bordered table-striped" id="tableSantri-<?= $kelas->IdKelas ?>">
                                        <thead>
                                            <tr>
                                                <th class="text-center" style="width: 35px;">
                                                    <input type="checkbox"
                                                        class="check-all-rapor"
                                                        data-kelas="<?= $kelas->IdKelas ?>"
                                                        <?= ($nilaiSum['sudah'] > 0) ? 'checked' : 'disabled' ?>
                                                        title="Pilih Semua Santri">
                                                </th>
                                                <th>No</th>
                                                <th>Aksi</th>
                                                <th>Nama Santri</th>
                                                <th>Total Nilai</th>
                                                <th>Nilai Rata-Rata</th>
                                                <?php if ($showMateriTie): ?>
                                                    <th>Nilai Pembanding</th>
                                                <?php endif; ?>
                                                <?php if ($showAbsensiTie): ?>
                                                    <th>Absensi (H/A)</th>
                                                <?php endif; ?>
                                                <th>Rangking</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $no = 1;
                                            foreach ($kelasNilaiList as $nilaiDetail) :
                                                $stNilai = $santriNilaiStatus[$nilaiDetail->IdSantri . '_' . $nilaiDetail->IdKelas] ?? ['total_materi' => 0, 'materi_terisi' => 0, 'complete' => false];
                                                $santriComplete = !empty($stNilai['complete']);
                                            ?>
                                                    <tr>
                                                        <td class="text-center align-middle">
                                                            <input type="checkbox"
                                                                class="check-item-rapor check-item-rapor-<?= $kelas->IdKelas ?>"
                                                                data-kelas="<?= $kelas->IdKelas ?>"
                                                                value="<?= $nilaiDetail->IdSantri ?>"
                                                                <?= $santriComplete ? 'checked' : 'disabled title="Nilai belum lengkap (' . $stNilai['materi_terisi'] . '/' . $stNilai['total_materi'] . ' materi)"' ?>>
                                                        </td>
                                                        <td><?= $no++ ?></td>
                                                        <td>
                                                            <div class="d-flex flex-column align-items-start action-buttons-container">
                                                                <button type="button" class="btn-rapor-action btn-view-pdf"
                                                                    data-id="<?= $nilaiDetail->IdSantri ?>"
                                                                    data-semester="<?= $semester ?>"
                                                                    data-kelas="<?= $kelas->IdKelas ?>"
                                                                    title="Preview Rapor">
                                                                    <i class="fas fa-eye"></i> View
                                                                </button>
                                                                <label class="toggle-switch toggle-switch-absensi">
                                                                    <input type="checkbox"
                                                                        class="toggle-switch-input checkbox-absensi"
                                                                        data-id="<?= $nilaiDetail->IdSantri ?>"
                                                                        data-semester="<?= $semester ?>"
                                                                        data-kelas="<?= $nilaiDetail->IdKelas ?>"
                                                                        id="absensi-<?= $nilaiDetail->IdSantri ?>-<?= $semester ?>">
                                                                    <span class="toggle-switch-slider">
                                                                        <span class="toggle-switch-label-on">Absensi</span>
                                                                        <span class="toggle-switch-label-off">Absensi</span>
                                                                    </span>
                                                                </label>
                                                                <label class="toggle-switch toggle-switch-catatan">
                                                                    <input type="checkbox"
                                                                        class="toggle-switch-input checkbox-catatan"
                                                                        data-id="<?= $nilaiDetail->IdSantri ?>"
                                                                        data-semester="<?= $semester ?>"
                                                                        data-kelas="<?= $nilaiDetail->IdKelas ?>"
                                                                        id="catatan-<?= $nilaiDetail->IdSantri ?>-<?= $semester ?>">
                                                                    <span class="toggle-switch-slider">
                                                                        <span class="toggle-switch-label-on">Catatan</span>
                                                                        <span class="toggle-switch-label-off">Catatan</span>
                                                                    </span>
                                                                </label>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div><?= $nilaiDetail->NamaSantri ?></div>
                                                            <small class="text-muted">NIS: <?= $nilaiDetail->IdSantri ?></small>
                                                            <div class="mt-1">
                                                                <?php if ($santriComplete): ?>
                                                                    <span class="badge badge-success" style="font-size: 0.72rem;"><i class="fas fa-check-circle"></i> Nilai Lengkap (<?= $stNilai['materi_terisi'] ?>/<?= $stNilai['total_materi'] ?>)</span>
                                                                <?php else: ?>
                                                                    <span class="badge badge-danger" style="font-size: 0.72rem;"><i class="fas fa-exclamation-circle"></i> Belum Lengkap (<?= $stNilai['materi_terisi'] ?>/<?= $stNilai['total_materi'] ?>)</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td><?= number_format($nilaiDetail->TotalNilai, 0) ?></td>
                                                        <td><?= number_format($nilaiDetail->NilaiRataRata, 1) ?></td>
                                                        <?php if ($showMateriTie):
                                                            $tieVals = $nilaiDetail->TieMateriValues ?? [];
                                                        ?>
                                                            <td>
                                                                <?php foreach (($tieConfig['nilai_materi']['materi_ids'] ?? []) as $mId):
                                                                    $mNama = $tieMateriNames[$mId] ?? $mId;
                                                                    $mNil = $tieVals[$mId] ?? 0;
                                                                ?>
                                                                    <small class="d-block"><?= htmlspecialchars($mNama) ?>: <strong><?= number_format((float)$mNil, 0) ?></strong></small>
                                                                <?php endforeach; ?>
                                                            </td>
                                                        <?php endif; ?>
                                                        <?php if ($showAbsensiTie):
                                                            $jHadir = (int)($nilaiDetail->JumlahHadir ?? 0);
                                                            $jAlfa = (int)($nilaiDetail->JumlahAlfa ?? 0);
                                                        ?>
                                                            <td class="text-nowrap">
                                                                <span class="badge badge-success"><?= $jHadir ?> Hadir</span>
                                                                <span class="badge <?= $jAlfa > 0 ? 'badge-danger' : 'badge-secondary' ?>"><?= $jAlfa ?> Alfa</span>
                                                            </td>
                                                        <?php endif; ?>
                                                        <td class="text-center">
                                                            <?php
                                                            $rkVal = $nilaiDetail->Rangking ?? null;
                                                            if ($rkVal == 1) {
                                                                echo '<span class="badge badge-warning px-2 py-1" style="font-size:0.9rem;">1</span>';
                                                            } elseif ($rkVal == 2) {
                                                                echo '<span class="badge badge-secondary px-2 py-1" style="font-size:0.9rem;">2</span>';
                                                            } elseif ($rkVal == 3) {
                                                                echo '<span class="badge badge-info px-2 py-1" style="font-size:0.9rem;">3</span>';
                                                            } elseif (!empty($rkVal)) {
                                                                echo '<span class="badge badge-light border px-2 py-1" style="font-size:0.85rem;">' . (int)$rkVal . '</span>';
                                                            } else {
                                                                echo '-';
                                                            }
                                                            ?>
                                                        </td>
                                                    </tr>
                                            <?php
                                            endforeach;
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<style>
    /* Radio button Format File warna kuning saat dipilih */
    .format-cetak-bulk:checked ~ .custom-control-label::before {
        background-color: #ffc107;
        border-color: #ffc107;
    }

    .format-cetak-bulk:focus ~ .custom-control-label::before {
        box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.35);
    }

    .format-cetak-bulk:checked ~ .custom-control-label {
        color: #ffc107;
        font-weight: 700;
    }

    /* Toggle Switch Container */
    .toggle-switch-container {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
    }

    /* Container untuk button dan toggle switch dengan spacing yang sama */
    .action-buttons-container>* {
        margin-bottom: 8px;
    }

    .action-buttons-container>*:last-child {
        margin-bottom: 0;
    }

    /* Rapor Action Buttons (View/PDF) - matching toggle switch style */
    .btn-rapor-action {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 120px;
        height: 38px;
        cursor: pointer;
        border: none;
        border-radius: 38px;
        background-color: #17a2b8;
        color: white;
        font-size: 0.8rem;
        font-weight: bold;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
        transition: all 0.3s;
        gap: 6px;
    }

    .btn-rapor-action:hover {
        background-color: #138496;
        transform: scale(1.02);
    }

    .btn-rapor-action:active {
        transform: scale(0.98);
    }

    .btn-rapor-action.btn-rapor-download {
        background-color: #f0ad4e;
    }

    .btn-rapor-action.btn-rapor-download:hover {
        background-color: #ec971f;
    }

    .btn-rapor-action i {
        font-size: 0.9rem;
    }

    /* Toggle Switch */
    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 120px;
        height: 38px;
        cursor: pointer;
    }

    .toggle-switch-input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .toggle-switch-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #dc3545;
        transition: 0.3s;
        border-radius: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 12px;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .toggle-switch-slider:before {
        position: absolute;
        content: "";
        height: 30px;
        width: 30px;
        left: 4px;
        bottom: 4px;
        background-color: white;
        transition: 0.3s;
        border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        z-index: 2;
    }

    .toggle-switch-input:checked+.toggle-switch-slider {
        background-color: #28a745;
    }

    .toggle-switch-input:checked+.toggle-switch-slider:before {
        transform: translateX(82px);
    }

    .toggle-switch-label-on,
    .toggle-switch-label-off {
        font-size: 0.8rem;
        font-weight: bold;
        color: white;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        z-index: 1;
        transition: opacity 0.3s;
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        white-space: nowrap;
        pointer-events: none;
    }

    /* Pastikan label tidak tertutup oleh bulatan slider saat OFF */
    .toggle-switch-label-off {
        opacity: 1;
        padding-left: 20px;
        /* Memberikan ruang untuk bulatan di kiri */
    }

    /* Pastikan label tidak tertutup oleh bulatan slider saat ON */
    .toggle-switch-label-on {
        opacity: 0;
        padding-right: 20px;
        /* Memberikan ruang untuk bulatan di kanan */
    }

    .toggle-switch-input:checked+.toggle-switch-slider .toggle-switch-label-on {
        opacity: 1;
        padding-right: 20px;
        padding-left: 0;
    }

    .toggle-switch-input:checked+.toggle-switch-slider .toggle-switch-label-off {
        opacity: 0;
    }

    /* Button Cetak Rapor - Ukuran sama dengan toggle switch */
    .btn-print-pdf {
        width: 120px;
        height: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        font-size: 0.8rem;
        border-radius: 38px;
    }
</style>
<script>
    // Simpan referensi original di level global
    var originalDataTableFn = null;

    $(document).ready(function() {
        // Simpan referensi original sebelum override
        if ($.fn.DataTable && !originalDataTableFn) {
            originalDataTableFn = $.fn.DataTable;
        }

        // Override $.fn.DataTable dengan mempertahankan semua method dan property
        if (originalDataTableFn) {
            // Simpan referensi original untuk digunakan di dalam function
            var originalFn = originalDataTableFn;

            // Buat wrapper function yang akan menjadi $.fn.DataTable baru
            var newDataTableFn = function(options) {
                // Cek jika tabel memiliki atribut data-no-datatable="true"
                if (this.length && this.attr('data-no-datatable') === 'true') {
                    console.log('Blocking DataTable initialization - data-no-datatable="true"');
                    // Return jQuery object, tapi pastikan isDataTable mengembalikan false
                    var $table = this;
                    // Hapus data-dt-id jika ada (yang digunakan DataTable untuk tracking)
                    $table.removeAttr('data-dt-id');
                    // Return jQuery object biasa (bukan DataTable instance)
                    return $table;
                }
                // Panggil fungsi original untuk tabel yang boleh diinisialisasi
                try {
                    var result = originalFn.apply(this, arguments);
                    // Pastikan result adalah DataTable instance yang valid
                    if (result && typeof result.columns === 'object' && typeof result.columns.adjust === 'function') {
                        return result;
                    }
                    // Jika result tidak valid, return original result
                    return result;
                } catch (e) {
                    console.error('Error initializing DataTable:', e);
                    return this; // Return jQuery object sebagai fallback
                }
            };

            // Copy semua property dan method dari original ke function baru (termasuk isDataTable)
            // Gunakan Object.assign untuk memastikan semua property ter-copy
            if (typeof Object.assign === 'function') {
                Object.assign(newDataTableFn, originalDataTableFn);
            } else {
                // Fallback untuk browser lama
                for (var prop in originalDataTableFn) {
                    if (originalDataTableFn.hasOwnProperty(prop)) {
                        newDataTableFn[prop] = originalDataTableFn[prop];
                    }
                }
            }

            // Pastikan isDataTable tersedia secara eksplisit (sangat penting!)
            if (originalDataTableFn.isDataTable) {
                newDataTableFn.isDataTable = originalDataTableFn.isDataTable;
            }

            // Copy property penting lainnya yang mungkin tidak enumerable
            if (originalDataTableFn.settings) {
                newDataTableFn.settings = originalDataTableFn.settings;
            }
            if (originalDataTableFn.version) {
                newDataTableFn.version = originalDataTableFn.version;
            }

            // Set sebagai $.fn.DataTable
            $.fn.DataTable = newDataTableFn;

            // Double check: Pastikan isDataTable masih tersedia setelah assignment
            if (!$.fn.DataTable.isDataTable && originalDataTableFn.isDataTable) {
                $.fn.DataTable.isDataTable = originalDataTableFn.isDataTable;
            }
        }

        // Pastikan tabel dengan data-no-datatable tidak terinisialisasi
        $('table[data-no-datatable="true"]').each(function() {
            if ($.fn.DataTable.isDataTable && $.fn.DataTable.isDataTable(this)) {
                $(this).DataTable().destroy();
            }
        });

        // Inisialisasi DataTable untuk setiap kelas (hanya untuk tabel santri) - langsung tanpa initializeDataTableUmum
        <?php foreach ($dataKelas as $kelas): ?>
            $("#tableSantri-<?= $kelas->IdKelas ?>").DataTable({
                "lengthChange": true,
                "responsive": true,
                "autoWidth": false,
                "paging": true,
                "buttons": [],
                "pageLength": 20,
                "lengthMenu": [
                    [10, 20, 30, 50, 100, -1],
                    [10, 20, 30, 50, 100, "Semua"]
                ],
                "language": {
                    "search": "Pencarian:",
                    "paginate": {
                        "next": "Selanjutnya",
                        "previous": "Sebelumnya"
                    },
                    "lengthMenu": "Tampilkan _MENU_ entri"
                }
            });
        <?php endforeach; ?>

        // Fungsi untuk memastikan tabel dengan data-no-datatable tidak terinisialisasi
        function preventDataTableOnNoDatatableTables() {
            $('table[data-no-datatable="true"]').each(function() {
                if ($.fn.DataTable.isDataTable && $.fn.DataTable.isDataTable(this)) {
                    try {
                        $(this).DataTable().destroy();
                        // Hapus wrapper DataTable jika ada
                        const $wrapper = $(this).closest('.dataTables_wrapper');
                        if ($wrapper.length) {
                            $wrapper.find('.dataTables_length, .dataTables_filter, .dataTables_info, .dataTables_paginate').remove();
                        }
                    } catch (e) {
                        console.log('Error destroying DataTable:', e);
                    }
                }
            });
        }

        // Check setiap 500ms untuk memastikan tabel tidak terinisialisasi
        setInterval(function() {
            preventDataTableOnNoDatatableTables();
        }, 500);

        // Simpan tab aktif ke localStorage saat tab diklik
        $('#kelasTab a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
            const targetTab = $(e.target).attr('href'); // e.g., #kelas-123
            const storageKey = 'rapor_active_tab_<?= $semester ?>_<?= session()->get("IdTahunAjaran") ?>';
            localStorage.setItem(storageKey, targetTab);

            // Pastikan tabel dengan data-no-datatable tidak terinisialisasi saat tab diaktifkan
            setTimeout(function() {
                preventDataTableOnNoDatatableTables();
            }, 100);
        });

        // Pulihkan tab aktif dari localStorage saat halaman dimuat
        const storageKey = 'rapor_active_tab_<?= $semester ?>_<?= session()->get("IdTahunAjaran") ?>';
        const savedTab = localStorage.getItem(storageKey);
        if (savedTab) {
            // Cek apakah tab yang disimpan masih ada di halaman
            const tabExists = $(savedTab).length > 0;
            if (tabExists) {
                // Aktifkan tab yang disimpan
                const tabLink = $('#kelasTab a[href="' + savedTab + '"]');
                if (tabLink.length > 0) {
                    tabLink.tab('show');
                }
            }
        }

        // Tampilkan pesan dari session jika ada
        <?php if (session()->getFlashdata('success')): ?>
            Swal.fire({
                title: 'Berhasil!',
                text: '<?= session()->getFlashdata('success') ?>',
                icon: 'success',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            Swal.fire({
                title: 'Error!',
                text: '<?= session()->getFlashdata('error') ?>',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        <?php if (session()->getFlashdata('warning')): ?>
            Swal.fire({
                title: 'Peringatan!',
                text: '<?= session()->getFlashdata('warning') ?>',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        <?php if (session()->getFlashdata('info')): ?>
            Swal.fire({
                title: 'Informasi!',
                text: '<?= session()->getFlashdata('info') ?>',
                icon: 'info',
                confirmButtonText: 'OK'
            });
        <?php endif; ?>

        // Store current PDF URL for download from preview
        let currentPdfUrl = '';

        // Handle perubahan metode TTD (QR vs Manual); pindah ke Manual akan membatalkan TTD QR yang tersimpan
        $(document).on('change', '.radio-ttd-mode', function() {
            const radio = $(this);
            const role = radio.data('role');
            const kelasId = radio.data('kelas');
            const semester = radio.data('semester');
            const namaKelas = radio.data('nama-kelas') || '';
            const hasQr = parseInt(radio.data('has-qr'), 10) === 1;
            const mode = radio.val();

            const applyModeUI = function(targetMode) {
                const group = radio.closest('.btn-group');
                group.find('.btn-ttd-mode-opt').removeClass('active font-weight-bold');
                const targetRadio = group.find(`.radio-ttd-mode[value="${targetMode}"]`);
                targetRadio.prop('checked', true).closest('.btn-ttd-mode-opt').addClass('active font-weight-bold');

                if (targetMode === 'qr') {
                    $(`.ttd-qr-section-${role}-${kelasId}`).show();
                    $(`.ttd-manual-section-${role}-${kelasId}`).hide();
                } else {
                    $(`.ttd-qr-section-${role}-${kelasId}`).hide();
                    $(`.ttd-manual-section-${role}-${kelasId}`).show();
                }
            };

            if (mode === 'manual' && hasQr) {
                const cancelUrl = (role === 'walas')
                    ? '<?= base_url("backend/rapor/cancelBulkWalas") ?>'
                    : '<?= base_url("backend/rapor/cancelBulkKepsek") ?>';
                const roleLabel = (role === 'walas') ? 'Wali Kelas' : 'Kepala Sekolah';

                Swal.fire({
                    title: 'Beralih ke TTD Manual?',
                    html: `Tanda tangan QR <strong>${roleLabel}</strong> untuk kelas <strong>${namaKelas}</strong> yang sudah tersimpan akan dibatalkan/dihapus dari database.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Batalkan QR & Pakai Manual',
                    cancelButtonText: 'Batal',
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    preConfirm: () => {
                        return fetch(cancelUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                IdKelas: kelasId,
                                Semester: semester
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status !== 'success') {
                                throw new Error(data.message || 'Gagal membatalkan tanda tangan QR');
                            }
                            return data;
                        })
                        .catch(err => {
                            Swal.showValidationMessage(err.message || 'Terjadi kesalahan koneksi');
                        });
                    }
                }).then(result => {
                    if (result.isConfirmed && result.value) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: result.value.message || 'Tanda tangan QR berhasil dibatalkan.',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        applyModeUI('qr');
                    }
                });
                return;
            }

            applyModeUI(mode);

            // Jika memilih TTD QR dan belum ditandatangani semua, langsung jalankan proses TTD QR
            if (mode === 'qr' && parseInt(radio.data('all-signed'), 10) !== 1) {
                executeBulkSignTtd(role, kelasId, namaKelas, semester, function() {
                    if (!hasQr) {
                        applyModeUI('manual');
                    }
                });
            }
        });

        // Fungsi eksekusi Tanda Tangan QR bulk untuk Wali Kelas / Kepala Sekolah
        function executeBulkSignTtd(role, IdKelas, namaKelas, semester, onCancelCallback) {
            const isWalas = (role === 'walas');
            const roleLabel = isWalas ? 'Wali Kelas' : 'Kepala Sekolah';
            const signUrl = isWalas
                ? '<?= base_url('backend/rapor/ttdBulkWalas') ?>'
                : '<?= base_url('backend/rapor/ttdBulkKepsek') ?>';
            const jumlahSantri = $('#tableSantri-' + IdKelas + ' tbody tr').length;

            Swal.fire({
                title: 'Konfirmasi Tanda Tangan ' + roleLabel,
                html: '<div class="text-left">' +
                    '<p><strong>Kelas:</strong> ' + namaKelas + '</p>' +
                    '<p><strong>Semester:</strong> ' + semester + '</p>' +
                    '<p><strong>Jumlah Rapor:</strong> ' + jumlahSantri + ' rapor</p>' +
                    '<p class="mt-3">Apakah Anda yakin ingin menandatangani semua rapor santri dalam kelas ini sebagai ' + roleLabel + '?</p>' +
                    '</div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Tandatangani',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: () => {
                    return fetch(signUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            IdKelas: IdKelas,
                            Semester: semester
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status !== 'success') {
                            throw new Error(data.message || 'Gagal memproses tanda tangan');
                        }
                        return data;
                    })
                    .catch(err => {
                        Swal.showValidationMessage(err.message || 'Terjadi kesalahan saat memproses tanda tangan');
                    });
                }
            }).then(result => {
                if (result.isConfirmed && result.value) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: result.value.message,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else if (typeof onCancelCallback === 'function') {
                    onCancelCallback();
                }
            });
        }

        // Helper validasi metode TTD untuk kelas tertentu (wajib dipilih jika card TTD tampil)
        function resolveTtdModeDanValidasi(IdKelas) {
            const walasRadios = $(`input[name="ttdMode_walas_${IdKelas}"]`);
            const kepsekRadios = $(`input[name="ttdMode_kepsek_${IdKelas}"]`);

            let walasMode = 'qr';
            let kepsekMode = 'qr';

            if (walasRadios.length) {
                const selectedWalas = walasRadios.filter(':checked').val();
                if (!selectedWalas) {
                    Swal.fire({
                        title: 'Metode TTD Belum Dipilih',
                        text: 'Silakan pilih metode TTD (TTD QR atau TTD Manual) pada card Tanda Tangan Wali Kelas terlebih dahulu.',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                    return null;
                }
                walasMode = selectedWalas;
            }

            if (kepsekRadios.length) {
                const selectedKepsek = kepsekRadios.filter(':checked').val();
                if (!selectedKepsek) {
                    Swal.fire({
                        title: 'Metode TTD Belum Dipilih',
                        text: 'Silakan pilih metode TTD (TTD QR atau TTD Manual) pada card Tanda Tangan Kepala Sekolah terlebih dahulu.',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                    return null;
                }
                kepsekMode = selectedKepsek;
            }

            return { walas: walasMode, kepsek: kepsekMode };
        }

        // Helper ambil & validasi tanggal diserahkan (ada di card Tanda Tangan QR Kepala Sekolah)
        function resolveTanggalCetakDanValidasi(IdKelas, semester) {
            const checkbox = $(`#confirmTanggal-${IdKelas}`);
            const tanggalInput = $(`#tanggalCetak-${IdKelas}`);

            if (checkbox.length && tanggalInput.length) {
                if (!checkbox.is(':checked')) {
                    Swal.fire({
                        title: 'Peringatan!',
                        text: 'Silakan centang konfirmasi tanggal di card "Cetak Semua Rapor" terlebih dahulu',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                    return null;
                }
                const tanggal = tanggalInput.val();
                if (!tanggal) {
                    Swal.fire({
                        title: 'Peringatan!',
                        text: 'Silakan isi tanggal diserahkan di card "Cetak Semua Rapor" terlebih dahulu',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                    return null;
                }
                return tanggal;
            }

            // Jika bukan Kepala Sekolah (card Kepsek tidak tampil), gunakan tanggal tersimpan atau hari ini
            const tahunAjaran = '<?= session()->get('IdTahunAjaran') ?>';
            return localStorage.getItem(`tanggalCetakRapor_${IdKelas}_${semester}_${tahunAjaran}`) || '<?= date('Y-m-d') ?>';
        }

        // Handle view PDF button click (preview in modal)
        $(document).on('click', '.btn-view-pdf', function() {
            const IdSantri = $(this).data('id');
            const semester = $(this).data('semester');
            const IdKelas = $(this).data('kelas');

            const ttdModes = resolveTtdModeDanValidasi(IdKelas);
            if (!ttdModes) return;

            const tanggal = resolveTanggalCetakDanValidasi(IdKelas, semester);
            if (!tanggal) return;

            // Ambil nilai peringkat dari input (jika ada)
            const peringkat = $(`#peringatanRapor-${IdKelas}`).val() || '';

            // Construct base URL for stream
            let url = `<?= base_url('backend/rapor/printPdf') ?>/${IdSantri}/${semester}?tanggal=${tanggal}&ttd_walas=${ttdModes.walas}&ttd_kepsek=${ttdModes.kepsek}&stream=true`;
            let downloadUrl = `<?= base_url('backend/rapor/printPdf') ?>/${IdSantri}/${semester}?tanggal=${tanggal}&ttd_walas=${ttdModes.walas}&ttd_kepsek=${ttdModes.kepsek}`;

            // Add peringkat if available
            if (peringkat) {
                url += `&peringkat=${peringkat}`;
                downloadUrl += `&peringkat=${peringkat}`;
            }

            // Detect mobile device (screen width < 768px or user agent)
            const isMobile = window.innerWidth < 768 || /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

            if (isMobile) {
                // On mobile, open in new tab (let browser handle PDF)
                // This avoids "Open" button issue in iframes on Chrome Android
                window.open(url, '_blank');
            } else {
                // On desktop, use the preview modal
                // Show loading state
                $('#pdfPreviewContent').hide();
                $('#pdfLoading').show();

                // Set iframe src
                $('#pdfPreviewFrame').attr('src', url);

                // Set download button url in modal
                $('#btnDownloadFromPreview').attr('href', downloadUrl);

                // Show modal first
                $('#modalPdfPreview').modal('show');

                // Handle iframe load event
                $('#pdfPreviewFrame').on('load', function() {
                    $('#pdfLoading').hide();
                    $('#pdfPreviewContent').show();
                });
            }
        });

        // Handle iframe load - hide loading, show iframe
        $('#pdfPreviewFrame').on('load', function() {
            $('#pdfLoading').hide();
            $(this).show();
        });

        // Handle download from preview modal
        $('#btnDownloadFromPreview').on('click', function() {
            if (currentPdfUrl) {
                window.open(currentPdfUrl, '_blank');
            }
        });

        // Clear iframe when modal is closed
        $('#modalPdfPreview').on('hidden.bs.modal', function() {
            $('#pdfPreviewFrame').attr('src', '');
            $('#pdfLoading').show();
            $('#pdfPreviewFrame').hide();
        });

        // Handle print PDF button click
        $(document).on('click', '.btn-print-pdf', function() {
            if ($(this).is(':disabled') || $(this).data('nilai-complete') === 0) {
                Swal.fire({
                    title: 'Nilai Belum Lengkap',
                    text: 'Rapor belum dapat dicetak karena nilai santri ini belum terisi semua.',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
                return;
            }
            const IdSantri = $(this).data('id');
            const semester = $(this).data('semester');
            const IdKelas = $(this).data('kelas');

            const ttdModes = resolveTtdModeDanValidasi(IdKelas);
            if (!ttdModes) return;

            const tanggal = resolveTanggalCetakDanValidasi(IdKelas, semester);
            if (!tanggal) return;

            // Ambil nilai peringkat dari input (jika ada)
            const peringkat = $(`#peringatanRapor-${IdKelas}`).val() || '';

            // Panggil endpoint dengan parameter tanggal dan peringkat
            let url = `<?= base_url('backend/rapor/printPdf') ?>/${IdSantri}/${semester}?tanggal=${tanggal}&ttd_walas=${ttdModes.walas}&ttd_kepsek=${ttdModes.kepsek}`;
            if (peringkat && peringkat.trim() !== '') {
                url += `&peringkat=${peringkat}`;
            }
            const printWindow = window.open(url, '_blank');
            if (printWindow) {
                printWindow.onload = function() {
                    printWindow.print();
                };
            }
        });

        // Handle print all button click
        // Handle tanda tangan bulk wali kelas
        $(document).on('click', '.btn-ttd-bulk-walas', function() {
            const IdKelas = $(this).data('kelas');
            const namaKelas = $(this).data('nama-kelas');
            const semester = $(this).data('semester');
            const btn = $(this);

            // Hitung jumlah santri di kelas ini dari tabel
            const tableId = '#tableSantri-' + IdKelas;
            const jumlahSantri = $(tableId + ' tbody tr').length;

            Swal.fire({
                title: 'Konfirmasi Tanda Tangan Wali Kelas',
                html: '<div class="text-left">' +
                    '<p><strong>Kelas:</strong> ' + namaKelas + '</p>' +
                    '<p><strong>Semester:</strong> ' + semester + '</p>' +
                    '<p><strong>Jumlah Rapor:</strong> ' + jumlahSantri + ' rapor</p>' +
                    '<p class="mt-3">Apakah Anda yakin ingin menandatangani semua rapor santri dalam kelas ini sebagai Wali Kelas?</p>' +
                    '</div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Tandatangani',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('<?= base_url('backend/rapor/ttdBulkWalas') ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                IdKelas: IdKelas,
                                Semester: semester
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'Terjadi kesalahan saat memproses tanda tangan',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                },
                allowOutsideClick: () => !Swal.isLoading()
            });
        });

        // Handle tanda tangan bulk kepala sekolah
        $(document).on('click', '.btn-ttd-bulk-kepsek', function() {
            const IdKelas = $(this).data('kelas');
            const namaKelas = $(this).data('nama-kelas');
            const semester = $(this).data('semester');
            const btn = $(this);

            // Hitung jumlah santri di kelas ini dari tabel
            const tableId = '#tableSantri-' + IdKelas;
            const jumlahSantri = $(tableId + ' tbody tr').length;

            Swal.fire({
                title: 'Konfirmasi Tanda Tangan Kepala Sekolah',
                html: '<div class="text-left">' +
                    '<p><strong>Kelas:</strong> ' + namaKelas + '</p>' +
                    '<p><strong>Semester:</strong> ' + semester + '</p>' +
                    '<p><strong>Jumlah Rapor:</strong> ' + jumlahSantri + ' rapor</p>' +
                    '<p class="mt-3">Apakah Anda yakin ingin menandatangani semua rapor santri dalam kelas ini sebagai Kepala Sekolah?</p>' +
                    '</div>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Tandatangani',
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('<?= base_url('backend/rapor/ttdBulkKepsek') ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                IdKelas: IdKelas,
                                Semester: semester
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'Terjadi kesalahan saat memproses tanda tangan',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                },
                allowOutsideClick: () => !Swal.isLoading()
            });
        });

        // Handle cancel tanda tangan bulk wali kelas
        $(document).on('click', '.btn-cancel-ttd-walas', function() {
            const IdKelas = $(this).data('kelas');
            const namaKelas = $(this).data('nama-kelas');
            const semester = $(this).data('semester');
            const btn = $(this);

            // Hitung jumlah santri di kelas ini dari tabel
            const tableId = '#tableSantri-' + IdKelas;
            const jumlahSantri = $(tableId + ' tbody tr').length;

            Swal.fire({
                title: 'Konfirmasi Batalkan Tanda Tangan Wali Kelas',
                html: '<div class="text-left">' +
                    '<p><strong>Kelas:</strong> ' + namaKelas + '</p>' +
                    '<p><strong>Semester:</strong> ' + semester + '</p>' +
                    '<p><strong>Jumlah Rapor:</strong> ' + jumlahSantri + ' rapor</p>' +
                    '<p class="mt-3 text-danger"><strong>Peringatan:</strong> Tanda tangan yang sudah dibuat akan dihapus dari database dan tidak dapat dikembalikan.</p>' +
                    '<p class="mt-2">Apakah Anda yakin ingin membatalkan semua tanda tangan wali kelas untuk kelas ini?</p>' +
                    '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Tidak',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('<?= base_url('backend/rapor/cancelBulkWalas') ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                IdKelas: IdKelas,
                                Semester: semester
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'Terjadi kesalahan saat memproses pembatalan tanda tangan',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                },
                allowOutsideClick: () => !Swal.isLoading()
            });
        });

        // Handle cancel tanda tangan bulk kepala sekolah
        $(document).on('click', '.btn-cancel-ttd-kepsek', function() {
            const IdKelas = $(this).data('kelas');
            const namaKelas = $(this).data('nama-kelas');
            const semester = $(this).data('semester');
            const btn = $(this);

            // Hitung jumlah santri di kelas ini dari tabel
            const tableId = '#tableSantri-' + IdKelas;
            const jumlahSantri = $(tableId + ' tbody tr').length;

            Swal.fire({
                title: 'Konfirmasi Batalkan Tanda Tangan Kepala Sekolah',
                html: '<div class="text-left">' +
                    '<p><strong>Kelas:</strong> ' + namaKelas + '</p>' +
                    '<p><strong>Semester:</strong> ' + semester + '</p>' +
                    '<p><strong>Jumlah Rapor:</strong> ' + jumlahSantri + ' rapor</p>' +
                    '<p class="mt-3 text-danger"><strong>Peringatan:</strong> Tanda tangan yang sudah dibuat akan dihapus dari database dan tidak dapat dikembalikan.</p>' +
                    '<p class="mt-2">Apakah Anda yakin ingin membatalkan semua tanda tangan kepala sekolah untuk kelas ini?</p>' +
                    '</div>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Tidak',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('<?= base_url('backend/rapor/cancelBulkKepsek') ?>', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                IdKelas: IdKelas,
                                Semester: semester
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.status === 'success') {
                                Swal.fire({
                                    title: 'Berhasil!',
                                    text: data.message,
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: data.message,
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'Terjadi kesalahan saat memproses pembatalan tanda tangan',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                },
                allowOutsideClick: () => !Swal.isLoading()
            });
        });

        // Handle checkbox konfirmasi tanggal cetak
        $(document).on('change', '.checkbox-tanggal-cetak', function() {
            const IdKelas = $(this).data('kelas');
            const semester = $(this).data('semester');
            const tahunAjaran = $(this).data('tahun-ajaran');
            const isChecked = $(this).is(':checked');
            const storageKey = `confirmTanggalCetak_${IdKelas}_${semester}_${tahunAjaran}`;

            // Simpan status checkbox ke localStorage
            localStorage.setItem(storageKey, isChecked);
        });

        // Load tanggal dan checkbox dari localStorage saat halaman dimuat
        $(document).ready(function() {
            $('.tanggal-cetak').each(function() {
                const IdKelas = $(this).data('kelas');
                const semester = $(this).data('semester');
                const tahunAjaran = $(this).data('tahun-ajaran');
                const storageKeyTanggal = `tanggalCetakRapor_${IdKelas}_${semester}_${tahunAjaran}`;
                const storageKeyCheckbox = `confirmTanggalCetak_${IdKelas}_${semester}_${tahunAjaran}`;

                // Ambil tanggal dari localStorage jika ada
                const savedTanggal = localStorage.getItem(storageKeyTanggal);
                if (savedTanggal) {
                    $(this).val(savedTanggal);
                }

                // Ambil status checkbox dari localStorage jika ada
                const savedCheckbox = localStorage.getItem(storageKeyCheckbox);
                if (savedCheckbox === 'true') {
                    $(`#confirmTanggal-${IdKelas}`).prop('checked', true);
                }
            });

            // Load nilai peringkat dari localStorage saat halaman dimuat
            $('.peringatan-rapor').each(function() {
                const IdKelas = $(this).data('kelas');
                const semester = $(this).data('semester');
                const tahunAjaran = $(this).data('tahun-ajaran');
                const storageKeyPeringkat = `peringkatRapor_${IdKelas}_${semester}_${tahunAjaran}`;

                // Ambil nilai peringkat dari localStorage jika ada
                const savedPeringkat = localStorage.getItem(storageKeyPeringkat);
                if (savedPeringkat) {
                    $(this).val(savedPeringkat);
                }
                syncQuickPeringkatActive(IdKelas, $(this).val());
            });

        });

        function syncQuickPeringkatActive(kelasId, currentVal) {
            const valStr = String(currentVal ?? '').trim();
            $(`.btn-quick-peringkat[data-kelas="${kelasId}"]`).each(function() {
                const btnVal = String($(this).data('val'));
                if (valStr !== '' && btnVal === valStr) {
                    $(this).removeClass('btn-light text-dark').addClass('btn-success text-white font-weight-bold');
                } else {
                    $(this).removeClass('btn-success text-white font-weight-bold').addClass('btn-light text-dark');
                }
            });
        }

        // Handle perubahan tanggal cetak
        $(document).on('change', '.tanggal-cetak', function() {
            const IdKelas = $(this).data('kelas');
            const semester = $(this).data('semester');
            const tahunAjaran = $(this).data('tahun-ajaran');
            const tanggal = $(this).val();
            const checkbox = $(`#confirmTanggal-${IdKelas}`);
            const storageKeyCheckbox = `confirmTanggalCetak_${IdKelas}_${semester}_${tahunAjaran}`;

            // Simpan tanggal ke localStorage
            if (tanggal) {
                const storageKey = `tanggalCetakRapor_${IdKelas}_${semester}_${tahunAjaran}`;
                localStorage.setItem(storageKey, tanggal);
            }

            // Reset checkbox jika tanggal berubah
            if (checkbox.is(':checked')) {
                checkbox.prop('checked', false);
                localStorage.setItem(storageKeyCheckbox, 'false');
            }
        });

        // Handle opsi cepat peringkat (3, 5, 10, Semua)
        $(document).on('click', '.btn-quick-peringkat', function() {
            const kelasId = $(this).data('kelas');
            const val = $(this).data('val');
            const input = $(`#peringatanRapor-${kelasId}`);
            const max = parseInt(input.data('max'), 10) || 0;
            const finalVal = (max > 0 && parseInt(val, 10) > max) ? max : val;
            input.val(finalVal).trigger('input');
        });

        // Handle input peringatan rapor - hanya menerima angka
        $(document).on('keypress', '.peringatan-rapor', function(e) {
            // Hanya izinkan angka (0-9)
            const charCode = (e.which) ? e.which : e.keyCode;
            if (charCode > 31 && (charCode < 48 || charCode > 57)) {
                e.preventDefault();
                return false;
            }
        });

        // Handle input peringatan rapor - validasi maksimal dan hanya angka
        $(document).on('input paste', '.peringatan-rapor', function() {
            const $input = $(this);
            const IdKelas = $input.data('kelas');
            const semester = $input.data('semester');
            const tahunAjaran = $input.data('tahun-ajaran');
            const maxValue = parseInt($input.data('max')) || 0;
            let value = $input.val();

            // Hapus karakter non-angka
            value = value.replace(/[^0-9]/g, '');

            // Jika ada nilai dan melebihi maksimal, batasi ke maksimal
            if (value && parseInt(value) > maxValue) {
                value = maxValue.toString();
                $input.addClass('is-invalid');
            } else {
                $input.removeClass('is-invalid');
            }

            // Update nilai input
            $input.val(value);
            syncQuickPeringkatActive(IdKelas, value);

            // Simpan nilai peringkat ke localStorage
            const storageKey = `peringkatRapor_${IdKelas}_${semester}_${tahunAjaran}`;
            if (value && value.trim() !== '') {
                localStorage.setItem(storageKey, value);
            } else {
                localStorage.removeItem(storageKey);
            }
        });

        // Handle blur untuk validasi akhir
        $(document).on('blur', '.peringatan-rapor', function() {
            const $input = $(this);
            const IdKelas = $input.data('kelas');
            const semester = $input.data('semester');
            const tahunAjaran = $input.data('tahun-ajaran');
            const maxValue = parseInt($input.data('max')) || 0;
            let value = $input.val();

            // Hapus karakter non-angka
            value = value.replace(/[^0-9]/g, '');

            // Jika ada nilai dan melebihi maksimal, batasi ke maksimal
            if (value && parseInt(value) > maxValue) {
                value = maxValue.toString();
                Swal.fire({
                    title: 'Peringatan!',
                    text: `Angka peringkat tidak boleh melebihi ${maxValue} (jumlah santri kelas)`,
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    timer: 3000
                });
            }

            // Update nilai input
            $input.val(value);
            syncQuickPeringkatActive(IdKelas, value);
            $input.removeClass('is-invalid');

            // Simpan nilai peringkat ke localStorage
            const storageKey = `peringkatRapor_${IdKelas}_${semester}_${tahunAjaran}`;
            if (value && value.trim() !== '') {
                localStorage.setItem(storageKey, value);
            } else {
                localStorage.removeItem(storageKey);
            }
        });

        function syncPrintSelectionCount(kelasId) {
            const totalChecked = $(`.check-item-rapor-${kelasId}:checked:not(:disabled)`).length;
            const totalEnabled = $(`.check-item-rapor-${kelasId}:not(:disabled)`).length;
            $(`.print-selected-count-${kelasId}`).text(totalChecked);
            $(`.check-all-rapor[data-kelas="${kelasId}"]`).prop('checked', totalEnabled > 0 && totalChecked === totalEnabled);

            const btn = $(`#btnPrintAll-${kelasId}`);
            if (totalChecked > 0) {
                btn.prop('disabled', false).removeClass('disabled').data('nilai-complete', 1);
            } else {
                btn.prop('disabled', true).addClass('disabled').data('nilai-complete', 0);
            }
        }

        $(document).on('change', '.check-all-rapor', function() {
            const kelasId = $(this).data('kelas');
            const isChecked = $(this).is(':checked');
            $(`.check-item-rapor-${kelasId}:not(:disabled)`).prop('checked', isChecked);
            syncPrintSelectionCount(kelasId);
        });

        $(document).on('change', '.check-item-rapor', function() {
            const kelasId = $(this).data('kelas');
            syncPrintSelectionCount(kelasId);
        });

        $(document).on('click', '.btn-print-all', function() {
            const kelasId = $(this).data('kelas');
            const selectedIds = [];
            $(`.check-item-rapor-${kelasId}:checked:not(:disabled)`).each(function() {
                selectedIds.push($(this).val());
            });

            if (selectedIds.length === 0) {
                Swal.fire({
                    title: 'Tidak Ada Santri Terpilih',
                    text: 'Pilih minimal satu santri yang nilainya sudah lengkap untuk dicetak.',
                    icon: 'warning',
                    confirmButtonText: 'OK'
                });
                return;
            }
            const semester = $(this).data('semester');
            const ttdModes = resolveTtdModeDanValidasi(kelasId);
            if (!ttdModes) return;
            const tanggal = resolveTanggalCetakDanValidasi(kelasId, semester);
            if (!tanggal) return;
            const peringkat = $(`#peringatanRapor-${kelasId}`).val();
            const format = $(`input[name="formatCetakBulk_${kelasId}"]:checked`).val() || 'pdf';
            const formatLabel = (format === 'pdf') ? 'PDF' : 'ZIP';

            const estimatedTime = 10; // Estimasi waktu default

            // Tampilkan progress modal
            let progress = 0;
            let progressInterval;
            let downloadStarted = false;

            Swal.fire({
                title: 'Memproses Rapor',
                html: `
                    <div class="text-center mb-3">
                        <i class="fas fa-spinner fa-spin fa-3x text-primary mb-3"></i>
                        <p class="mb-2">Sedang membuat file ${formatLabel} rapor...</p>
                        <p class="text-muted small" id="progress-status">Memulai proses...</p>
                    </div>
                    <div class="progress" style="height: 30px;">
                        <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" 
                             role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                            <span id="progress-text" class="font-weight-bold" style="line-height: 30px;">0%</span>
                        </div>
                    </div>
                    <div class="mt-3 text-center">
                        <small class="text-muted" id="progress-detail">Mempersiapkan...</small>
                    </div>
                `,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    // Simulasi progress (akan diupdate oleh actual download)
                    progressInterval = setInterval(() => {
                        if (!downloadStarted && progress < 90) {
                            progress += Math.random() * 5; // Increment random 0-5%
                            if (progress > 90) progress = 90; // Max 90% sampai download benar-benar selesai

                            updateProgress(progress, 'Membuat PDF rapor...');
                        }
                    }, 500);
                },
                willClose: () => {
                    if (progressInterval) {
                        clearInterval(progressInterval);
                    }
                }
            });

            // Function untuk update progress
            function updateProgress(percent, status, detail = '') {
                progress = Math.min(100, Math.max(0, percent));
                $('#progress-bar').css('width', progress + '%').attr('aria-valuenow', progress);
                $('#progress-text').text(Math.round(progress) + '%');
                if (status) $('#progress-status').text(status);
                if (detail) $('#progress-detail').text(detail);
            }

            // Download file menggunakan fetch untuk track progress
            let url = `<?= base_url('backend/rapor/printPdfBulk') ?>/${kelasId}/${semester}?tanggal=${tanggal}&format=${format}&ttd_walas=${ttdModes.walas}&ttd_kepsek=${ttdModes.kepsek}&santri_ids=${encodeURIComponent(selectedIds.join(','))}`;
            if (peringkat && peringkat.trim() !== '') {
                url += `&peringkat=${peringkat}`;
            }

            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Gagal membuat file ${formatLabel}`);
                    }
                    downloadStarted = true;
                    updateProgress(95, `File ${formatLabel} siap, sedang mengunduh...`, 'Hampir selesai...');

                    // Ambil nama file dari Content-Disposition header
                    const contentDisposition = response.headers.get('Content-Disposition');
                    let filename = (format === 'pdf') ? 'Rapor_Kelas.pdf' : 'Rapor_Kelas.zip';
                    if (contentDisposition) {
                        const filenameMatch = contentDisposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                        if (filenameMatch && filenameMatch[1]) {
                            filename = filenameMatch[1].replace(/['"]/g, '');
                        }
                    }

                    return response.blob().then(blob => ({
                        blob,
                        filename
                    }));
                })
                .then(({
                    blob,
                    filename
                }) => {
                    // Buat URL untuk download
                    const blobUrl = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(blobUrl);

                    // Update progress ke 100%
                    updateProgress(100, 'Download selesai!', `File ${formatLabel} berhasil diunduh`);

                    // Tutup progress dan tampilkan success message
                    setTimeout(() => {
                        if (progressInterval) {
                            clearInterval(progressInterval);
                        }
                        Swal.close();
                        Swal.fire({
                            title: 'Berhasil!',
                            html: `
                                <div class="text-center">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <p>File ZIP rapor berhasil dibuat dan diunduh</p>
                                </div>
                            `,
                            icon: 'success',
                            confirmButtonText: 'OK',
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }, 500);
                })
                .catch(error => {
                    if (progressInterval) {
                        clearInterval(progressInterval);
                    }
                    Swal.close();
                    Swal.fire({
                        title: 'Error!',
                        text: 'Gagal membuat file ZIP: ' + error.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
        });


        // Load data absensi dan catatan saat halaman dimuat (menggunakan data dari PHP)
        function loadCatatanAbsensiData() {
            const raportSettingsMap = <?= json_encode($raportSettingsMap ?? []) ?>;

            $('.checkbox-absensi, .checkbox-catatan').each(function() {
                const checkbox = $(this);
                const IdSantri = checkbox.data('id');
                const semester = checkbox.data('semester');
                const key = IdSantri + '_' + semester;

                // Ambil data dari map yang sudah di-pass dari PHP
                const setting = raportSettingsMap[key];

                if (setting) {
                    // Set checkbox absensi
                    if (checkbox.hasClass('checkbox-absensi')) {
                        checkbox.prop('checked', setting.ShowAbsensi == 1);
                    }

                    // Set checkbox catatan
                    if (checkbox.hasClass('checkbox-catatan')) {
                        checkbox.prop('checked', setting.ShowCatatan == 1);
                    }
                }
            });
        }

        // Panggil saat halaman dimuat
        loadCatatanAbsensiData();

        // Fungsi untuk menghitung jumlah tidak masuk otomatis
        function hitungJumlahTidakMasuk() {
            const jumlahIzin = parseInt($('#jumlahIzin').val()) || 0;
            const jumlahAlfa = parseInt($('#jumlahAlfa').val()) || 0;
            const jumlahSakit = parseInt($('#jumlahSakit').val()) || 0;
            const total = jumlahIzin + jumlahAlfa + jumlahSakit;
            $('#jumlahTidakMasuk').val(total);
            $('#jumlahTidakMasukHidden').val(total); // Update hidden input untuk form submit
        }

        // Event listener untuk menghitung otomatis saat input berubah
        $(document).on('input change', '#jumlahIzin, #jumlahAlfa, #jumlahSakit', function() {
            hitungJumlahTidakMasuk();
        });

        // Handle checkbox absensi change (lebih reliable untuk checkbox)
        $(document).on('change', '.checkbox-absensi', function(e) {
            e.preventDefault();
            e.stopPropagation();

            console.log('Checkbox absensi changed');

            const checkbox = $(this);
            const IdSantri = checkbox.data('id');
            const IdKelas = checkbox.data('kelas');
            const semester = checkbox.data('semester');
            const IdTahunAjaran = '<?= session()->get("IdTahunAjaran") ?>';

            console.log('Data:', {
                IdSantri,
                IdKelas,
                semester,
                IdTahunAjaran
            });

            // Prevent default checkbox behavior
            checkbox.prop('checked', !checkbox.prop('checked'));

            // Set form values first
            $('#absensiIdSantri').val(IdSantri);
            $('#absensiIdKelas').val(IdKelas);
            $('#absensiSemester').val(semester);

            // Load data existing
            $.ajax({
                url: '<?= base_url("backend/rapor/getCatatanAbsensi") ?>',
                type: 'POST',
                data: {
                    IdSantri: IdSantri,
                    IdTahunAjaran: IdTahunAjaran,
                    Semester: semester
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.data) {
                        const data = response.data;
                        const absensiData = data.AbsensiData || {};

                        $('#showAbsensi').prop('checked', data.ShowAbsensi == 1);
                        $('#jumlahIzin').val(absensiData.jumlahIzin || 0);
                        $('#jumlahAlfa').val(absensiData.jumlahAlfa || 0);
                        $('#jumlahSakit').val(absensiData.jumlahSakit || 0);

                        // Hitung jumlah tidak masuk otomatis
                        hitungJumlahTidakMasuk();
                    } else {
                        // Initialize dengan nilai default jika data tidak ada
                        $('#showAbsensi').prop('checked', false);
                        $('#jumlahIzin').val(0);
                        $('#jumlahAlfa').val(0);
                        $('#jumlahSakit').val(0);

                        // Hitung jumlah tidak masuk otomatis
                        hitungJumlahTidakMasuk();
                    }

                    // Tampilkan modal
                    console.log('Showing modal absensi');
                    hitungJumlahTidakMasuk(); // Hitung ulang sebelum tampil
                    $('#modalAbsensi').modal('show');
                },
                error: function(xhr, status, error) {
                    console.error('Error loading absensi data:', error, xhr.responseText);
                    // Initialize dengan nilai default jika error
                    $('#showAbsensi').prop('checked', false);
                    $('#jumlahIzin').val(0);
                    $('#jumlahAlfa').val(0);
                    $('#jumlahSakit').val(0);

                    // Hitung jumlah tidak masuk otomatis
                    hitungJumlahTidakMasuk();

                    // Tampilkan modal meskipun ada error
                    console.log('Showing modal absensi (error case)');
                    hitungJumlahTidakMasuk(); // Hitung ulang sebelum tampil
                    $('#modalAbsensi').modal('show');
                }
            });
        });

        // Handle checkbox catatan change (lebih reliable untuk checkbox)
        $(document).on('change', '.checkbox-catatan', function(e) {
            e.preventDefault();
            e.stopPropagation();

            console.log('Checkbox catatan changed');

            const checkbox = $(this);
            const IdSantri = checkbox.data('id');
            const IdKelas = checkbox.data('kelas');
            const semester = checkbox.data('semester');
            const IdTahunAjaran = '<?= session()->get("IdTahunAjaran") ?>';

            console.log('Data:', {
                IdSantri,
                IdKelas,
                semester,
                IdTahunAjaran
            });

            // Prevent default checkbox behavior
            checkbox.prop('checked', !checkbox.prop('checked'));

            // Set form values first
            $('#catatanIdSantri').val(IdSantri);
            $('#catatanIdKelas').val(IdKelas);
            $('#catatanSemester').val(semester);

            // Ambil catatan default berdasarkan nilai
            $.ajax({
                url: '<?= base_url("backend/rapor/getCatatanDefaultByNilai") ?>',
                type: 'POST',
                data: {
                    IdSantri: IdSantri,
                    Semester: semester
                },
                dataType: 'json',
                success: function(response) {
                    let catatanDefault = '';
                    let selectedCatatanId = null;

                    // Populate dropdown opsi catatan
                    const selectCatatan = $('#selectCatatanSource');
                    selectCatatan.empty();
                    selectCatatan.append('<option value="">-- Pilih Sumber Catatan --</option>');

                    if (response.success && response.allOpsiCatatan && response.allOpsiCatatan.length > 0) {
                        // Jika ada lebih dari 1 opsi, tampilkan dropdown
                        if (response.allOpsiCatatan.length > 1) {
                            response.allOpsiCatatan.forEach(function(opsi) {
                                const option = $('<option></option>')
                                    .attr('value', opsi.id)
                                    .attr('data-catatan', opsi.Catatan)
                                    .text(opsi.label + ' (Nilai: ' + opsi.NilaiHuruf + ')');

                                // Set selected jika ini adalah yang default
                                if (opsi.id == response.selectedCatatanId) {
                                    option.prop('selected', true);
                                    catatanDefault = opsi.Catatan;
                                    selectedCatatanId = opsi.id;
                                }

                                selectCatatan.append(option);
                            });
                            selectCatatan.show();
                        } else {
                            // Hanya 1 opsi, langsung set
                            const opsi = response.allOpsiCatatan[0];
                            catatanDefault = opsi.Catatan;
                            selectedCatatanId = opsi.id;
                            selectCatatan.hide();
                        }
                    } else if (response.success && response.catatan) {
                        // Fallback ke catatan default jika tidak ada opsi
                        catatanDefault = response.catatan;
                        selectCatatan.hide();
                    }

                    // Event handler untuk perubahan pilihan catatan
                    selectCatatan.off('change').on('change', function() {
                        const selectedOption = $(this).find('option:selected');
                        if (selectedOption.val()) {
                            $('#catatanDefault').val(selectedOption.data('catatan') || '');
                        }
                    });

                    // Load data existing
                    $.ajax({
                        url: '<?= base_url("backend/rapor/getCatatanAbsensi") ?>',
                        type: 'POST',
                        data: {
                            IdSantri: IdSantri,
                            IdTahunAjaran: IdTahunAjaran,
                            Semester: semester
                        },
                        dataType: 'json',
                        success: function(response2) {
                            if (response2.success && response2.data) {
                                const data = response2.data;
                                const catatanData = data.CatatanData || {};

                                $('#showCatatan').prop('checked', data.ShowCatatan == 1);

                                // Jika ada catatan yang sudah disimpan, gunakan itu
                                if (catatanData.catatanDefault) {
                                    $('#catatanDefault').val(catatanData.catatanDefault);
                                    // Set selected option jika ada
                                    if (catatanData.selectedCatatanId) {
                                        $('#selectCatatanSource').val(catatanData.selectedCatatanId);
                                    }
                                } else {
                                    $('#catatanDefault').val(catatanDefault);
                                    if (selectedCatatanId) {
                                        $('#selectCatatanSource').val(selectedCatatanId);
                                    }
                                }

                                $('#catatanKhusus').val(catatanData.catatanKhusus || '');
                            } else {
                                // Initialize dengan nilai default jika data tidak ada
                                $('#showCatatan').prop('checked', false);
                                $('#catatanDefault').val(catatanDefault);
                                if (selectedCatatanId) {
                                    $('#selectCatatanSource').val(selectedCatatanId);
                                }
                                $('#catatanKhusus').val('');
                            }

                            // Tampilkan modal
                            console.log('Showing modal catatan');
                            $('#modalCatatan').modal('show');
                        },
                        error: function(xhr, status, error) {
                            console.error('Error loading catatan data:', error, xhr.responseText);
                            // Initialize dengan nilai default jika error
                            $('#showCatatan').prop('checked', false);
                            $('#catatanDefault').val(catatanDefault);
                            if (selectedCatatanId) {
                                $('#selectCatatanSource').val(selectedCatatanId);
                            }
                            $('#catatanKhusus').val('');

                            // Tampilkan modal meskipun ada error
                            console.log('Showing modal catatan (error case 1)');
                            $('#modalCatatan').modal('show');
                        }
                    });
                },
                error: function(xhr, status, error) {
                    console.error('Error loading default catatan:', error, xhr.responseText);
                    // Hide dropdown jika error
                    $('#selectCatatanSource').hide();

                    // Load data existing meskipun error
                    $.ajax({
                        url: '<?= base_url("backend/rapor/getCatatanAbsensi") ?>',
                        type: 'POST',
                        data: {
                            IdSantri: IdSantri,
                            IdTahunAjaran: IdTahunAjaran,
                            Semester: semester
                        },
                        dataType: 'json',
                        success: function(response2) {
                            if (response2.success && response2.data) {
                                const data = response2.data;
                                const catatanData = data.CatatanData || {};

                                $('#showCatatan').prop('checked', data.ShowCatatan == 1);
                                $('#catatanDefault').val(catatanData.catatanDefault || '');
                                $('#catatanKhusus').val(catatanData.catatanKhusus || '');

                                // Set selected option jika ada
                                if (catatanData.selectedCatatanId) {
                                    $('#selectCatatanSource').val(catatanData.selectedCatatanId);
                                }
                            } else {
                                $('#showCatatan').prop('checked', false);
                                $('#catatanDefault').val('');
                                $('#catatanKhusus').val('');
                            }

                            $('#modalCatatan').modal('show');
                        },
                        error: function() {
                            // Initialize dengan nilai default
                            $('#showCatatan').prop('checked', false);
                            $('#catatanDefault').val('');
                            $('#catatanKhusus').val('');

                            console.log('Showing modal catatan (error case 2)');
                            $('#modalCatatan').modal('show');
                        }
                    });
                }
            });
        });

        // Handle generate absensi dari tabel
        $('#btnGenerateAbsensi').on('click', function() {
            const IdSantri = $('#absensiIdSantri').val();
            const IdTahunAjaran = '<?= session()->get("IdTahunAjaran") ?>';
            const semester = $('#absensiSemester').val();

            if (!IdSantri || !semester) {
                Swal.fire({
                    title: 'Error!',
                    text: 'Data santri atau semester tidak ditemukan',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return;
            }

            // Tampilkan loading
            Swal.fire({
                title: 'Memproses...',
                text: 'Sedang mengambil data dari tabel absensi',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: '<?= base_url("backend/rapor/getAbsensiFromTable") ?>',
                type: 'POST',
                data: {
                    IdSantri: IdSantri,
                    IdTahunAjaran: IdTahunAjaran,
                    Semester: semester
                },
                dataType: 'json',
                success: function(response) {
                    Swal.close();

                    if (response.success && response.data) {
                        const data = response.data;

                        // Isi form dengan data dari tabel
                        $('#jumlahIzin').val(data.jumlahIzin || 0);
                        $('#jumlahAlfa').val(data.jumlahAlfa || 0);
                        $('#jumlahSakit').val(data.jumlahSakit || 0);

                        // Hitung jumlah tidak masuk otomatis
                        hitungJumlahTidakMasuk();

                        Swal.fire({
                            title: 'Berhasil!',
                            html: `Data absensi berhasil diambil dari tabel.<br>
                                   <strong>Jumlah Hadir:</strong> ${data.jumlahHadir || 0}<br>
                                   <strong>Jumlah Izin:</strong> ${data.jumlahIzin}<br>
                                   <strong>Jumlah Alfa:</strong> ${data.jumlahAlfa}<br>
                                   <strong>Jumlah Sakit:</strong> ${data.jumlahSakit}<br>
                                   <strong>Total Record:</strong> ${data.totalRecords}`,
                            icon: 'success',
                            confirmButtonText: 'OK'
                        });
                    } else {
                        Swal.fire({
                            title: 'Informasi',
                            text: response.message || 'Tidak ada data absensi dari tabel untuk periode ini',
                            icon: 'info',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    Swal.close();
                    console.error('Error:', error, xhr.responseText);
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat mengambil data: ' + error,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });

        // Fungsi untuk update statistik di card
        function updateStatistikCard(IdKelas) {
            const tableId = '#tableSantri-' + IdKelas;
            const totalSantri = $(tableId + ' tbody tr').length;

            // Hitung jumlah checkbox yang tercentang
            let jumlahCatatan = 0;
            let jumlahAbsensi = 0;

            $(tableId + ' tbody tr').each(function() {
                const row = $(this);
                const checkboxCatatan = row.find('.checkbox-catatan');
                const checkboxAbsensi = row.find('.checkbox-absensi');

                if (checkboxCatatan.is(':checked')) {
                    jumlahCatatan++;
                }
                if (checkboxAbsensi.is(':checked')) {
                    jumlahAbsensi++;
                }
            });

            const belumCatatan = totalSantri - jumlahCatatan;
            const belumAbsensi = totalSantri - jumlahAbsensi;

            // Update statistik di card
            $(`.stat-catatan-sudah[data-kelas="${IdKelas}"]`).text(jumlahCatatan);
            $(`.stat-catatan-belum[data-kelas="${IdKelas}"]`).text(belumCatatan);
            $(`.stat-absensi-sudah[data-kelas="${IdKelas}"]`).text(jumlahAbsensi);
            $(`.stat-absensi-belum[data-kelas="${IdKelas}"]`).text(belumAbsensi);

            // Sinkronkan status toggle bulk
            $(`.checkbox-bulk-absensi[data-kelas="${IdKelas}"]`).prop('checked', totalSantri > 0 && jumlahAbsensi === totalSantri);
            $(`.checkbox-bulk-catatan[data-kelas="${IdKelas}"]`).prop('checked', totalSantri > 0 && jumlahCatatan === totalSantri);
        }

        // Handle toggle bulk absensi & catatan per kelas
        function handleBulkToggleRapor(checkboxEl, type) {
            const checkbox = $(checkboxEl);
            const IdKelas = checkbox.data('kelas');
            const semester = checkbox.data('semester');
            const isChecked = checkbox.is(':checked');
            const totalSantri = $('#tableSantri-' + IdKelas + ' tbody tr').length;

            if (totalSantri === 0) {
                checkbox.prop('checked', !isChecked);
                Swal.fire({ icon: 'warning', title: 'Tidak Ada Santri', text: 'Tidak ada data santri di kelas ini.' });
                return;
            }

            const isAbsensi = (type === 'absensi');
            const actionLabel = isChecked ? 'Aktifkan Semua' : 'Nonaktifkan Semua';
            const titleText = isAbsensi
                ? (isChecked ? 'Generate & Aktifkan Semua Absensi?' : 'Nonaktifkan Semua Absensi?')
                : (isChecked ? 'Aktifkan Semua Catatan?' : 'Nonaktifkan Semua Catatan?');
            const bodyText = isAbsensi
                ? (isChecked
                    ? `Sistem akan otomatis mengenerate data absensi semester ${semester} dari tabel presensi dan mengaktifkan tampilannya untuk ${totalSantri} santri di kelas ini.`
                    : `Tampilan absensi akan dinonaktifkan untuk ${totalSantri} santri di kelas ini (data angka tetap tersimpan).`)
                : (isChecked
                    ? `Catatan rapor default akan diaktifkan untuk ${totalSantri} santri di kelas ini.`
                    : `Tampilan catatan rapor akan dinonaktifkan untuk ${totalSantri} santri di kelas ini.`);

            Swal.fire({
                title: titleText,
                text: bodyText,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: isChecked ? '#28a745' : '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, ' + actionLabel,
                cancelButtonText: 'Batal',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: () => {
                    const url = isAbsensi
                        ? '<?= base_url("backend/rapor/bulkSaveAbsensi") ?>'
                        : '<?= base_url("backend/rapor/bulkSaveCatatan") ?>';
                    const payload = {
                        IdKelas: IdKelas,
                        Semester: semester
                    };
                    if (isAbsensi) {
                        payload.ShowAbsensi = isChecked ? 1 : 0;
                    } else {
                        payload.ShowCatatan = isChecked ? 1 : 0;
                    }

                    return $.ajax({
                        url: url,
                        type: 'POST',
                        data: payload,
                        dataType: 'json'
                    }).then(function(response) {
                        if (!response || !response.success) {
                            throw new Error((response && response.message) ? response.message : 'Gagal memproses data');
                        }
                        return response;
                    }).catch(function(err) {
                        const msg = (err && err.message) ? err.message : 'Terjadi kesalahan koneksi';
                        Swal.showValidationMessage(msg);
                    });
                }
            }).then(function(result) {
                if (result.isConfirmed && result.value) {
                    const selector = isAbsensi ? '.checkbox-absensi' : '.checkbox-catatan';
                    $('#tableSantri-' + IdKelas + ' ' + selector).prop('checked', isChecked);
                    updateStatistikCard(IdKelas);

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: result.value.message,
                        timer: 1800,
                        showConfirmButton: false
                    });
                } else {
                    checkbox.prop('checked', !isChecked);
                }
            });
        }

        $(document).on('change', '.checkbox-bulk-absensi', function() {
            handleBulkToggleRapor(this, 'absensi');
        });

        $(document).on('change', '.checkbox-bulk-catatan', function() {
            handleBulkToggleRapor(this, 'catatan');
        });

        // Handle save absensi
        $('#btnSaveAbsensi').on('click', function() {
            // Hitung ulang jumlah tidak masuk sebelum menyimpan
            hitungJumlahTidakMasuk();

            const formData = $('#formAbsensi').serialize();
            const IdKelas = $('#absensiIdKelas').val();

            $.ajax({
                url: '<?= base_url("backend/rapor/saveAbsensi") ?>',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const IdSantri = $('#absensiIdSantri').val();
                        const semester = $('#absensiSemester').val();
                        const isChecked = $('#showAbsensi').is(':checked');

                        Swal.fire({
                            title: 'Berhasil!',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            timerProgressBar: true,
                            showConfirmButton: false
                        }).then(() => {
                            $('#modalAbsensi').modal('hide');
                            // Update checkbox status
                            $(`#absensi-${IdSantri}-${semester}`).prop('checked', isChecked);

                            // Update statistik di card
                            updateStatistikCard(IdKelas);
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menyimpan data',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });

        // Handle save catatan
        $('#btnSaveCatatan').on('click', function() {
            // Ambil catatan dari dropdown jika dipilih
            const selectedCatatanId = $('#selectCatatanSource').val();
            const selectedOption = $('#selectCatatanSource option:selected');
            let catatanDefault = $('#catatanDefault').val();

            // Jika ada pilihan dari dropdown, gunakan catatan dari dropdown
            if (selectedCatatanId && selectedOption.length > 0) {
                const catatanFromDropdown = selectedOption.data('catatan');
                if (catatanFromDropdown) {
                    catatanDefault = catatanFromDropdown;
                    $('#catatanDefault').val(catatanDefault);
                }
            }

            const formData = $('#formCatatan').serialize();
            const IdKelas = $('#catatanIdKelas').val();

            // Tambahkan CatatanSource ke formData
            const formDataObj = {};
            $.each(formData.split('&'), function(i, pair) {
                const parts = pair.split('=');
                formDataObj[decodeURIComponent(parts[0])] = decodeURIComponent(parts[1] || '');
            });
            formDataObj['CatatanSource'] = selectedCatatanId || '';

            $.ajax({
                url: '<?= base_url("backend/rapor/saveCatatan") ?>',
                type: 'POST',
                data: formDataObj,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const IdSantri = $('#catatanIdSantri').val();
                        const semester = $('#catatanSemester').val();
                        const isChecked = $('#showCatatan').is(':checked');

                        Swal.fire({
                            title: 'Berhasil!',
                            text: response.message,
                            icon: 'success',
                            timer: 1500,
                            timerProgressBar: true,
                            showConfirmButton: false
                        }).then(() => {
                            $('#modalCatatan').modal('hide');
                            // Update checkbox status
                            $(`#catatan-${IdSantri}-${semester}`).prop('checked', isChecked);

                            // Update statistik di card
                            updateStatistikCard(IdKelas);
                        });
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        title: 'Error!',
                        text: 'Terjadi kesalahan saat menyimpan data',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        });
    });
</script>

<!-- Modal Absensi -->
<div class="modal fade" id="modalAbsensi" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Input Absensi</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formAbsensi">
                    <input type="hidden" name="IdSantri" id="absensiIdSantri">
                    <input type="hidden" name="IdKelas" id="absensiIdKelas">
                    <input type="hidden" name="Semester" id="absensiSemester">

                    <div class="form-group">
                        <label class="mb-2"><strong>Tampilkan Absensi di Rapor</strong></label>
                        <div class="d-flex align-items-center">
                            <div class="toggle-switch-container">
                                <label class="toggle-switch">
                                    <input type="checkbox"
                                        class="toggle-switch-input"
                                        name="ShowAbsensi"
                                        id="showAbsensi">
                                    <span class="toggle-switch-slider">
                                        <span class="toggle-switch-label-on">YA</span>
                                        <span class="toggle-switch-label-off">TIDAK</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Izin</label>
                        <div class="input-group">
                            <input type="number" class="form-control" name="JumlahIzin" id="jumlahIzin" min="0" value="0">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-info btn-sm" id="btnGenerateAbsensi" title="Generate dari Tabel Absensi">
                                    <i class="fas fa-sync-alt"></i> Generate
                                </button>
                            </div>
                        </div>
                        <small class="form-text text-muted">Klik tombol Generate untuk mengambil data dari tabel absensi.</small>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Alfa</label>
                        <input type="number" class="form-control" name="JumlahAlfa" id="jumlahAlfa" min="0" value="0">
                    </div>

                    <div class="form-group">
                        <label>Jumlah Sakit</label>
                        <input type="number" class="form-control" name="JumlahSakit" id="jumlahSakit" min="0" value="0">
                    </div>

                    <div class="form-group">
                        <label>Jumlah Tidak Masuk <small class="text-muted">(Otomatis: Izin + Alfa + Sakit)</small></label>
                        <input type="number" class="form-control" id="jumlahTidakMasuk" min="0" value="0" readonly style="background-color: #e9ecef; cursor: not-allowed;">
                        <input type="hidden" name="JumlahTidakMasuk" id="jumlahTidakMasukHidden">
                        <small class="form-text text-muted">Jumlah ini dihitung otomatis dari jumlah izin, alfa, dan sakit.</small>
                    </div>

                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSaveAbsensi">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Catatan -->
<div class="modal fade" id="modalCatatan" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Input Catatan</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formCatatan">
                    <input type="hidden" name="IdSantri" id="catatanIdSantri">
                    <input type="hidden" name="IdKelas" id="catatanIdKelas">
                    <input type="hidden" name="Semester" id="catatanSemester">

                    <div class="form-group">
                        <label class="mb-2"><strong>Tampilkan Catatan di Rapor</strong></label>
                        <div class="d-flex align-items-center">
                            <div class="toggle-switch-container">
                                <label class="toggle-switch">
                                    <input type="checkbox"
                                        class="toggle-switch-input"
                                        name="ShowCatatan"
                                        id="showCatatan">
                                    <span class="toggle-switch-slider">
                                        <span class="toggle-switch-label-on">YA</span>
                                        <span class="toggle-switch-label-off">TIDAK</span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Pilih Sumber Catatan</label>
                        <select class="form-control" id="selectCatatanSource" name="CatatanSource" style="display: none;">
                            <option value="">-- Pilih Sumber Catatan --</option>
                        </select>
                        <small class="form-text text-muted">Pilih catatan dari kriteria yang tersedia. Secara default menggunakan yang paling spesifik. Dropdown akan muncul jika tersedia lebih dari satu opsi catatan.</small>
                    </div>

                    <div class="form-group">
                        <label>Catatan Default (Berdasarkan Nilai Rata-Rata)</label>
                        <textarea class="form-control" name="CatatanDefault" id="catatanDefault" rows="5" readonly></textarea>
                        <small class="form-text text-muted">Catatan ini diambil dari kriteria catatan rapor berdasarkan nilai rata-rata santri.</small>
                    </div>

                    <div class="form-group">
                        <label>Catatan Khusus (Opsional)</label>
                        <textarea class="form-control" name="CatatanKhusus" id="catatanKhusus" rows="5" placeholder="Tambahkan catatan khusus dari wali kelas jika diperlukan..."></textarea>
                        <small class="form-text text-muted">Catatan khusus ini akan digabungkan dengan catatan default.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSaveCatatan">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal PDF Preview -->
<div class="modal fade" id="modalPdfPreview" tabindex="-1" role="dialog" aria-labelledby="modalPdfPreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPdfPreviewLabel">
                    <i class="fas fa-file-pdf text-danger"></i> Preview Rapor
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div id="pdfLoading" class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                    <p class="mt-3">Memuat PDF...</p>
                </div>
                <iframe id="pdfPreviewFrame" src="" style="width: 100%; height: 80vh; border: none; display: none;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>