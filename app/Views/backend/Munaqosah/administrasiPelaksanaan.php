<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<div class="container-fluid">
    <!-- Header Title & Filter Bar -->
    <div class="card card-primary card-outline shadow-sm mb-4">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h4 class="card-title font-weight-bold text-primary mb-1">
                        <i class="fas fa-print mr-2"></i> Administrasi & Kelengkapan Cetak Ujian
                    </h4>
                    <p class="text-muted small mb-0">Cetak label ruangan juri, lembar imla, pedoman klasifikasi range nilai, rekapitulasi penempatan, form absensi santri/ortu, dan plang meja antrian materi.</p>
                </div>
                <div class="mt-2 mt-md-0">
                    <span class="badge badge-info p-2 font-weight-normal">
                        <i class="fas fa-calendar-alt mr-1"></i> Tahun Ajaran: <strong><?= esc($idTahunAjaran); ?></strong>
                    </span>
                </div>
            </div>
        </div>
        <div class="card-body bg-light border-bottom">
            <form id="filterForm" method="GET" action="<?= base_url('backend/munaqosah/administrasi'); ?>" class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="font-weight-bold text-secondary small mb-1"><i class="fas fa-calendar-check mr-1"></i> Tahun Ajaran</label>
                    <select name="tahun_ajaran" class="form-control form-control-sm select2bs4" onchange="this.form.submit()">
                        <?php if (!empty($tahunAjaranList)): ?>
                            <?php foreach ($tahunAjaranList as $ta): ?>
                                <option value="<?= esc($ta['IdTahunAjaran']); ?>" <?= ($idTahunAjaran == $ta['IdTahunAjaran']) ? 'selected' : ''; ?>>
                                    <?= esc($ta['NamaTahunAjaran'] ?? $ta['IdTahunAjaran']); ?> <?= ($ta['StatusAktif'] ?? '') == '1' ? '(Aktif)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="<?= esc($idTahunAjaran); ?>"><?= esc($idTahunAjaran); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="font-weight-bold text-secondary small mb-1"><i class="fas fa-tasks mr-1"></i> Agenda Pelaksanaan</label>
                    <?php if (!empty($activeRole) && $activeRole == 'operator'): ?>
                        <input type="hidden" name="type" value="pra-munaqosah">
                        <select class="form-control form-control-sm" disabled>
                            <option value="pra-munaqosah" selected>Pra-Munaqosah (Lembaga / TPQ)</option>
                        </select>
                    <?php else: ?>
                        <select name="type" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="munaqosah" <?= ($typeUjian == 'munaqosah') ? 'selected' : ''; ?>>Ujian Munaqosah (Kecamatan / FKPQ)</option>
                            <option value="pra-munaqosah" <?= ($typeUjian == 'pra-munaqosah') ? 'selected' : ''; ?>>Pra-Munaqosah (Lembaga / TPQ)</option>
                        </select>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 col-sm-8 mb-2 mb-md-0">
                    <label class="font-weight-bold text-secondary small mb-1"><i class="fas fa-mosque mr-1"></i> Lembaga / TPQ</label>
                    <?php if (!empty($activeRole) && $activeRole == 'operator'): ?>
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">
                        <select class="form-control form-control-sm select2bs4" disabled>
                            <?php foreach ($tpqList as $tpq): ?>
                                <option value="<?= esc($tpq['IdTpq']); ?>" <?= ($idTpq == $tpq['IdTpq']) ? 'selected' : ''; ?>>
                                    <?= esc($tpq['NamaTpq']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <select name="tpq" class="form-control form-control-sm select2bs4" onchange="this.form.submit()">
                            <option value="0" <?= ($idTpq == 0 || $idTpq === '0') ? 'selected' : ''; ?>>Semua Lembaga / Seluruh TPQ</option>
                            <?php foreach ($tpqList as $tpq): ?>
                                <option value="<?= esc($tpq['IdTpq']); ?>" <?= ($idTpq == $tpq['IdTpq']) ? 'selected' : ''; ?>>
                                    <?= esc($tpq['NamaTpq']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div class="col-md-2 col-sm-4 text-right">
                    <button type="submit" class="btn btn-sm btn-primary btn-block shadow-sm">
                        <i class="fas fa-filter mr-1"></i> Terapkan Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 4 Cards Dokumen Administrasi -->
    <div class="row">
        <!-- CARD 1: LABEL RUANGAN JURI -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border shadow-sm">
                <div class="card-header bg-gradient-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-door-open mr-2"></i> 1. Label / Plang Pintu Ruangan Juri
                    </h5>
                    <span class="badge badge-light text-primary font-weight-bold">A4 Landscape</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        Mencetak label identitas pintu ruangan ujian (Room Sign) berukuran <strong>A4 Landscape</strong>. Anda dapat mencetak <strong>satu per satu ruangan</strong> maupun <strong>sekaligus seluruh ruangan</strong> (otomatis 1 lembar per ruangan).
                    </p>

                    <form action="<?= base_url('backend/munaqosah/print-label-ruangan'); ?>" method="POST" target="_blank" id="formPrintLabelRuangan">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                        <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">

                        <div class="form-group mb-3 bg-light p-2 rounded border">
                            <label class="font-weight-bold text-dark small mb-1">
                                <i class="fas fa-list-ol mr-1 text-primary"></i> Pilih Opsi Target Cetak:
                            </label>
                            <select name="room_number" id="selectRoomNumber" class="form-control form-control-sm">
                                <option value="all">🖨️ Cetak Semua Ruangan Sekaligus (<?= count($ruanganList); ?> Ruangan)</option>
                                <optgroup label="Cetak Perorangan / Satuan Ruangan:">
                                    <?php foreach ($ruanganList as $roomNo => $rData): ?>
                                        <option value="<?= esc($roomNo); ?>">
                                            📍 <?= esc($roomNo); ?> - <?= esc($rData['NamaMateriGrup']); ?> (<?= count($rData['JuriList']); ?> Juri)
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Daftar Akses Cepat Cetak Satuan -->
                        <?php if (!empty($ruanganList)): ?>
                            <div class="mb-3">
                                <label class="font-weight-bold text-dark small mb-1 d-block">
                                    <i class="fas fa-bolt text-warning mr-1"></i> Cetak Cepat Tiap Ruangan (1 Lembar):
                                </label>
                                <div class="table-responsive border rounded" style="max-height: 140px; overflow-y: auto;">
                                    <table class="table table-sm table-hover mb-0 bg-white small">
                                        <thead class="thead-light">
                                            <tr>
                                                <th class="py-1">Ruangan</th>
                                                <th class="py-1">Materi Ujian</th>
                                                <th class="py-1 text-center" style="width: 80px;">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($ruanganList as $roomNo => $rData): ?>
                                                <tr>
                                                    <td class="font-weight-bold text-primary align-middle py-1">
                                                        <?= esc($roomNo); ?>
                                                    </td>
                                                    <td class="align-middle py-1 text-truncate" style="max-width: 150px;">
                                                        <?= esc($rData['NamaMateriGrup']); ?>
                                                    </td>
                                                    <td class="text-center py-1">
                                                        <a href="<?= base_url('backend/munaqosah/print-label-ruangan?room_number=' . urlencode($roomNo) . '&tahun_ajaran=' . urlencode($idTahunAjaran) . '&type=' . urlencode($typeUjian) . '&tpq=' . urlencode($idTpq)); ?>" 
                                                           target="_blank" 
                                                           class="btn btn-xs btn-outline-primary py-0 px-2 shadow-sm"
                                                           title="Cetak <?= esc($roomNo); ?>">
                                                            <i class="fas fa-print"></i> Cetak
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="form-group mb-3 px-1">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="showUsernameSwitch" name="show_username" value="1">
                                <label class="custom-control-label font-weight-normal small text-dark" for="showUsernameSwitch">
                                    Tampilkan Username Akun Juri di bawah Nama Juri
                                </label>
                            </div>
                        </div>

                        <div class="mt-auto pt-2">
                            <button type="submit" class="btn btn-primary btn-block shadow-sm font-weight-bold">
                                <i class="fas fa-print mr-1"></i> Cetak Dokumen Label Ruangan (PDF)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- CARD 2: LEMBAR IMLA MASTER -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border shadow-sm">
                <div class="card-header bg-gradient-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-pen-nib mr-2"></i> 2. Formulir Penilaian Praktek Tulis Ayat Al-Qur'an
                    </h5>
                    <span class="badge badge-light text-success font-weight-bold">A4 Portrait</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        Mencetak <strong>Master Formulir Penilaian Praktek Tulis Ayat Al-Qur'an (1 Lembar A4 Portrait)</strong> yang dilengkapi KOP Lembaga, kolom No. Uji & Nama, 5 strip bidang tulis ayat, kolom Catatan, dan Paraf Juri.
                    </p>

                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-lightbulb mr-1"></i> <strong>Tips Penggunaan:</strong> Anda cukup mencetak 1 lembar master ini dari sistem, lalu melakukan penggandaan / fotokopi manual sesuai jumlah santri yang mengikuti ujian imla / tulis Al-Qur'an.
                    </div>

                    <form action="<?= base_url('backend/munaqosah/print-lembar-imla'); ?>" method="POST" target="_blank" class="mt-auto">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                        <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">

                        <button type="submit" class="btn btn-success btn-block shadow-sm font-weight-bold">
                            <i class="fas fa-print mr-1"></i> Cetak Formulir Penilaian Imla (PDF)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- CARD 3: KLASIFIKASI RANGE NILAI & LOGIN JURI -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border shadow-sm">
                <div class="card-header bg-gradient-info text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-clipboard-check mr-2"></i> 3. Standar Klasifikasi Nilai &amp; Login Juri
                    </h5>
                    <span class="badge badge-light text-info font-weight-bold">A4 Portrait</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-2">
                        Cetak pedoman resmi <strong>Range Nilai Kesalahan</strong> dan/atau <strong>Informasi Login Juri</strong> (individu maupun semua juri) yang dapat digabung langsung dengan standar nilai sesuai grup materi masing-masing juri dalam <strong>1 file PDF</strong>.
                    </p>

                    <div class="table-responsive small bg-light p-2 rounded border mb-2" style="max-height: 135px; overflow-y: auto;">
                        <?php if (!empty($kategoriKesalahan)): ?>
                            <?php 
                            $groupedKategori = [];
                            foreach ($kategoriKesalahan as $kk) {
                                $materi = !empty($kk['NamaKategoriMateri']) ? $kk['NamaKategoriMateri'] : 'Materi Umum';
                                $groupedKategori[$materi][] = $kk;
                            }
                            ?>
                            <?php foreach ($groupedKategori as $namaMateri => $items): ?>
                                <div class="badge badge-primary py-1 px-2 mb-1 w-100 text-left font-weight-bold">
                                    <i class="fas fa-book-reader mr-1"></i> Materi: <?= esc($namaMateri); ?>
                                </div>
                                <table class="table table-sm table-bordered table-striped mb-2 bg-white">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 10%;" class="text-center">No</th>
                                            <th style="width: 30%;" class="text-center">Range Nilai</th>
                                            <th style="width: 60%;">Kriteria Poin Penilaian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        foreach ($items as $item): 
                                        ?>
                                            <tr>
                                                <td class="text-center font-weight-bold"><?= $no++; ?></td>
                                                <td class="text-center font-weight-bold text-danger">
                                                    <?= esc($item['NilaiMin']); ?> - <?= esc($item['NilaiMax']); ?>
                                                </td>
                                                <td><?= esc($item['NamaKategoriKesalahan']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center text-muted p-2">Belum ada data kategori kesalahan.</div>
                        <?php endif; ?>
                    </div>

                    <form action="<?= base_url('backend/munaqosah/print-klasifikasi-nilai'); ?>" method="POST" target="_blank" class="mb-3">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                        <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">

                        <button type="submit" class="btn btn-outline-info btn-sm btn-block font-weight-bold">
                            <i class="fas fa-print mr-1"></i> Cetak Pedoman Klasifikasi Nilai Saja (PDF)
                        </button>
                    </form>

                    <!-- Paket Login Juri + Standarisasi Nilai -->
                    <div class="bg-light p-2 rounded border mt-auto">
                        <label class="font-weight-bold text-dark small mb-1 d-block">
                            <i class="fas fa-user-shield text-info mr-1"></i> Cetak Login Juri &amp; Paket Standarisasi:
                        </label>
                        <?php
                        $juriLoginList = $juriLoginList ?? [];
                        $allJuriIds = array_map(static function ($j) {
                            return (int)$j['id'];
                        }, $juriLoginList);
                        ?>
                        <form id="formPrintLoginStandarJuri" method="POST" target="_blank" action="<?= base_url('backend/munaqosah/print-all-info-juri'); ?>">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                            <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                            <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">
                            <input type="hidden" name="juriId" id="card3JuriId" value="">
                            <input type="hidden" name="juriIds" id="card3JuriIds" value="<?= esc(json_encode($allJuriIds)); ?>">

                            <div class="form-group mb-2">
                                <select id="selectJuriStandar" class="form-control form-control-sm" <?= empty($juriLoginList) ? 'disabled' : ''; ?>>
                                    <?php if (empty($juriLoginList)): ?>
                                        <option value="">Belum ada data juri aktif untuk filter ini</option>
                                    <?php else: ?>
                                        <option value="all">🖨️ Semua Juri Aktif (<?= count($juriLoginList); ?> Juri)</option>
                                        <optgroup label="Individual Juri:">
                                            <?php foreach ($juriLoginList as $jl): ?>
                                                <?php
                                                $roomLabel = !empty($jl['RoomId']) ? '[' . $jl['RoomId'] . '] ' : '[Tanpa Room] ';
                                                $namaLabel = !empty($jl['NamaJuri']) ? $jl['NamaJuri'] : $jl['UsernameJuri'];
                                                $grupLabel = !empty($jl['NamaMateriGrup']) ? $jl['NamaMateriGrup'] : '-';
                                                ?>
                                                <option value="<?= (int)$jl['id']; ?>">
                                                    <?= esc($roomLabel . $namaLabel . ' (' . $jl['UsernameJuri'] . ') • ' . $grupLabel); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input" id="includeKlasifikasiSwitch" name="include_klasifikasi" value="1" checked>
                                <label class="custom-control-label font-weight-bold small text-dark" for="includeKlasifikasiSwitch">
                                    Sertakan Standar Klasifikasi Nilai dalam 1 file PDF
                                </label>
                            </div>

                            <div id="klasifikasiScopeWrap" class="pl-2 mb-2 border-left border-info">
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="scopeJuri" name="klasifikasi_scope" value="juri" class="custom-control-input" checked>
                                    <label class="custom-control-label small text-dark" for="scopeJuri">Sesuai Grup Materi Juri</label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="scopeAll" name="klasifikasi_scope" value="all" class="custom-control-input">
                                    <label class="custom-control-label small text-dark" for="scopeAll">Semua Materi</label>
                                </div>
                            </div>

                            <button type="submit" id="btnPrintLoginStandarJuri" class="btn btn-info btn-block shadow-sm font-weight-bold" <?= empty($juriLoginList) ? 'disabled' : ''; ?>>
                                <i class="fas fa-print mr-1"></i> Cetak Login &amp; Standarisasi Juri (PDF)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- CARD 4: REKAPITULASI PENEMPATAN RUANGAN & JURI -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border shadow-sm">
                <div class="card-header bg-gradient-secondary text-white">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-users-cog mr-2"></i> 4. Rekap Penempatan Ruangan & Juri
                    </h5>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        Mencetak <strong>Matriks Rekapitulasi Pembagian Ruangan & Juri Penguji</strong> secara menyeluruh untuk arsip panitia pelaksana dan pengawas ujian.
                    </p>

                    <div class="bg-light p-3 rounded border mb-3">
                        <div class="row text-center">
                            <div class="col-4 border-right">
                                <h4 class="font-weight-bold text-primary mb-0"><?= count($ruanganList); ?></h4>
                                <small class="text-muted">Total Ruangan</small>
                            </div>
                            <div class="col-4 border-right">
                                <?php 
                                $totalJuriTerdata = 0;
                                foreach ($ruanganList as $r) {
                                    $totalJuriTerdata += count($r['JuriList']);
                                }
                                ?>
                                <h4 class="font-weight-bold text-success mb-0"><?= $totalJuriTerdata; ?></h4>
                                <small class="text-muted">Total Juri Aktif</small>
                            </div>
                            <div class="col-4">
                                <h4 class="font-weight-bold text-info mb-0"><?= count($materiList); ?></h4>
                                <small class="text-muted">Materi Ujian</small>
                            </div>
                        </div>
                    </div>

                    <form action="<?= base_url('backend/munaqosah/print-rekap-ruangan-juri'); ?>" method="POST" target="_blank" class="mt-auto">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                        <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">

                        <button type="submit" class="btn btn-secondary btn-block shadow-sm font-weight-bold">
                            <i class="fas fa-file-invoice mr-1"></i> Cetak Rekapitulasi Juri & Ruangan (PDF)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- CARD 5: ABSENSI SANTRI DAN WALI SANTRI (BAPAK/IBU) -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border shadow-sm">
                <div class="card-header bg-gradient-dark text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-user-check mr-2"></i> 5. Absensi Santri & Wali Santri (Bapak/Ibu)
                    </h5>
                    <span class="badge badge-light text-dark font-weight-bold">A4 Portrait</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        Mencetak <strong>Daftar Hadir / Form Absensi Resmi (A4 Portrait)</strong> untuk santri peserta ujian beserta wali santri (Bapak/Ibu) dengan format kolom paraf berselang-seling (*zig-zag signature*).
                    </p>

                    <form action="<?= base_url('backend/munaqosah/print-absensi-peserta'); ?>" method="POST" target="_blank" class="mt-auto">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                        <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">

                        <div class="form-group mb-3 bg-light p-2 rounded border">
                            <label class="font-weight-bold text-dark small mb-1">
                                <i class="fas fa-filter mr-1 text-primary"></i> Pilihan Format Absensi:
                            </label>
                            <select name="mode" class="form-control form-control-sm">
                                <option value="data">✅ Isi Otomatis Data Santri Peserta Terdaftar</option>
                                <option value="blank">📝 Master Form Kosong (Untuk Diisi Manual)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-dark btn-block shadow-sm font-weight-bold">
                            <i class="fas fa-print mr-1"></i> Cetak Form Absensi Santri & Wali Santri (PDF)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- CARD 6: PLANG MEJA REGISTRASI & ANTRIAN GRUP MATERI (TANPA RUANGAN) -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100 border shadow-sm">
                <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-clipboard-list mr-2"></i> 6. Plang Meja Registrasi & Antrian Materi
                    </h5>
                    <span class="badge badge-light text-success font-weight-bold">A4 Landscape</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <p class="text-muted small mb-3">
                        Mencetak <strong>Plang / Label Meja Registrasi & Pos Antrian Peserta (A4 Landscape)</strong> berdasarkan Grup Materi (<em>Baca Al-Qur'an, Tulis Al-Qur'an / Imla, Praktek Sholat</em>, dll.) murni tanpa nomor ruangan untuk penataan antrian di meja depan.
                    </p>

                    <form action="<?= base_url('backend/munaqosah/print-label-antrian'); ?>" method="POST" target="_blank" class="mt-auto">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                        <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                        <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">

                        <div class="form-group mb-2 bg-light p-2 rounded border">
                            <label class="font-weight-bold text-dark small mb-1">
                                <i class="fas fa-layer-group mr-1 text-teal"></i> Pilih Target Grup Materi:
                            </label>
                            <select name="grup_materi" class="form-control form-control-sm">
                                <option value="all">🗂️ Cetak Semua Grup Materi Sekaligus (1 Lembar/Grup)</option>
                                <?php if (!empty($grupMateriList)): ?>
                                    <?php foreach ($grupMateriList as $gm): ?>
                                        <option value="<?= esc($gm['IdGrupMateriUjian']); ?>">
                                            📄 <?= esc($gm['NamaMateriGrup']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="form-group mb-3 bg-light p-2 rounded border">
                            <label class="font-weight-bold text-dark small mb-1">
                                <i class="fas fa-heading mr-1 text-teal"></i> Judul / Label Pos Meja:
                            </label>
                            <select name="label_meja" class="form-control form-control-sm">
                                <option value="MEJA PENDAFTARAN & ANTRIAN PESERTA">MEJA PENDAFTARAN & ANTRIAN PESERTA</option>
                                <option value="POS REGISTRASI & ANTRIAN UJIAN">POS REGISTRASI & ANTRIAN UJIAN</option>
                                <option value="MEJA PENYERAHAN NOMOR TES PESERTA">MEJA PENYERAHAN NOMOR TES PESERTA</option>
                                <option value="POS PENGECEKAN KARTU PESERTA">POS PENGECEKAN KARTU PESERTA</option>
                            </select>
                        </div>

                        <button type="submit" class="btn text-white btn-block shadow-sm font-weight-bold" style="background-color: #0f766e;">
                            <i class="fas fa-print mr-1"></i> Cetak Plang Meja Antrian (PDF)
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- CARD 7: LIST PESERTA PER TPQ, REKAP SERAH TERIMA & KARTU UJIAN SESUAI JADWAL -->
        <div class="col-lg-12 mb-4">
            <div class="card border shadow-sm">
                <div class="card-header text-white d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #064e3b 0%, #047857 100%);">
                    <h5 class="card-title mb-0 font-weight-bold">
                        <i class="fas fa-cut mr-2"></i> 7. List Peserta Per TPQ, Rekap Serah Terima &amp; Kartu Ujian (Sesuai Jadwal)
                    </h5>
                    <span class="badge badge-warning text-dark font-weight-bold">Sinkron Jadwal &amp; No. Kartu</span>
                </div>
                <div class="card-body">
                    <?php
                    $jadwalSummaryArr = $jadwalGroupSummary ?? [];
                    $totalPesertaTeraktivasi = 0;
                    foreach ($jadwalSummaryArr as $jgSum) {
                        $totalPesertaTeraktivasi += (int)($jgSum['total_peserta'] ?? 0);
                    }
                    $typeAgendaLabel = ($typeUjian === 'pra-munaqosah') ? 'Pra-Munaqosah (Lembaga)' : 'Munaqosah (Admin)';
                    $taDisplayLabel  = preg_match('/^\d{8}$/', (string)$idTahunAjaran)
                        ? 'T.A ' . substr($idTahunAjaran, 0, 4) . '/' . substr($idTahunAjaran, 4, 4)
                        : 'T.A ' . $idTahunAjaran;
                    ?>
                    <p class="text-muted small mb-2">
                        Cetak <strong>List Peserta siap potong per TPQ</strong> (Model 2 dengan garis potong), <strong>Rekap Serah Terima Kartu</strong> untuk catatan panitia, serta <strong>Kartu Ujian</strong> peserta yang sudah teregistrasi dengan urutan identik (<em>Tanggal &rarr; Jam &rarr; Grup &rarr; Nama TPQ &rarr; No. Kartu</em>).
                    </p>

                    <?php if (empty($jadwalSummaryArr)): ?>
                        <div class="alert alert-warning py-2 px-3 small mb-3">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Jadwal Belum Dibuat:</strong> Belum ada jadwal <strong><?= esc($typeAgendaLabel); ?></strong> untuk filter ini.
                            <a href="<?= base_url('backend/munaqosah/jadwal-peserta-ujian'); ?>" class="alert-link ml-1">Buat Jadwal Sekarang &rarr;</a>
                        </div>
                    <?php elseif ($totalPesertaTeraktivasi === 0): ?>
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Kartu Belum Diaktivasi:</strong> Jadwal sudah tersedia (<strong><?= count($jadwalSummaryArr); ?> Grup</strong>), namun belum ada peserta yang memiliki <strong>No. Kartu</strong>.
                            <a href="<?= base_url('backend/munaqosah/registrasi-peserta'); ?>" class="alert-link ml-1">Buka Aktivasi &amp; Kartu Ujian &rarr;</a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success py-2 px-3 small mb-3">
                            <i class="fas fa-check-circle mr-1"></i>
                            <strong>Siap Cetak (<?= esc($typeAgendaLabel); ?>):</strong> <?= count($jadwalSummaryArr); ?> Grup jadwal &bull; <strong><?= $totalPesertaTeraktivasi; ?> peserta</strong> telah teraktivasi.
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-lg-5 mb-3 mb-lg-0">
                            <form id="formListPesertaJadwal" method="POST" target="_blank">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="tahun_ajaran" value="<?= esc($idTahunAjaran); ?>">
                                <input type="hidden" name="type" value="<?= esc($typeUjian); ?>">
                                <input type="hidden" name="tpq" value="<?= esc($idTpq); ?>">
                                <input type="hidden" name="group_peserta" value="all">
                                <input type="hidden" name="topik_rekap" id="inputTopikRekapHidden" value="Serah Terima Kartu Peserta">

                                <div class="d-flex flex-column" style="gap: 8px;">
                                    <button type="submit" data-action-type="list" formaction="<?= base_url('backend/munaqosah/print-list-peserta-jadwal'); ?>" class="btn btn-success btn-block shadow-sm font-weight-bold text-left btn-card7-submit">
                                        <i class="fas fa-cut mr-2"></i> 1. Download List Peserta Per TPQ (Siap Potong)
                                    </button>
                                    <button type="submit" data-action-type="rekap" formaction="<?= base_url('backend/munaqosah/print-rekap-serah-terima-kartu'); ?>" class="btn btn-outline-success btn-block shadow-sm font-weight-bold text-left btn-card7-submit">
                                        <i class="fas fa-clipboard-check mr-2"></i> 2. Download Rekap Serah Terima (Catatan Panitia)
                                    </button>
                                    <button type="submit" data-action-type="kartu" formaction="<?= base_url('backend/munaqosah/print-kartu-ujian-jadwal'); ?>" class="btn btn-primary btn-block shadow-sm font-weight-bold text-left btn-card7-submit">
                                        <i class="fas fa-id-card mr-2"></i> 3. Download Kartu Ujian (Urut Jadwal &amp; TPQ)
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div class="col-lg-7">
                            <label class="font-weight-bold text-dark small mb-1 d-block">
                                <i class="fas fa-bolt text-warning mr-1"></i> Akses Cepat Per Grup Jadwal:
                            </label>
                            <div class="table-responsive border rounded" style="max-height: 235px; overflow-y: auto;">
                                <table class="table table-sm table-hover mb-0 bg-white small">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="py-1">Grup</th>
                                            <th class="py-1">Tanggal &amp; Jam</th>
                                            <th class="py-1 text-center">TPQ / Peserta</th>
                                            <th class="py-1 text-center" style="width: 195px;">Cetak Cepat</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($jadwalSummaryArr)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-3">Belum ada jadwal ujian untuk filter yang dipilih.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($jadwalSummaryArr as $jg): ?>
                                                <?php
                                                $quickQs = http_build_query([
                                                    'tahun_ajaran'  => $idTahunAjaran,
                                                    'type'          => $typeUjian,
                                                    'tpq'           => $idTpq,
                                                    'group_peserta' => $jg['GroupPeserta'],
                                                ]);
                                                ?>
                                                <tr>
                                                    <td class="font-weight-bold text-success align-middle py-1"><?= esc($jg['GroupPeserta']); ?></td>
                                                    <td class="align-middle py-1"><?= esc($jg['Tanggal']); ?> &bull; <?= esc($jg['Jam']); ?></td>
                                                    <td class="text-center align-middle py-1">
                                                        <span class="badge badge-light border"><?= $jg['jumlah_tpq']; ?> TPQ</span>
                                                        <?php if ((int)$jg['total_peserta'] > 0): ?>
                                                            <span class="badge badge-info"><?= $jg['total_peserta']; ?> Anak</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-warning text-dark" title="Kartu peserta belum diaktivasi">0 Kartu</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center align-middle py-1">
                                                        <div class="btn-group btn-group-xs">
                                                            <a href="<?= base_url('backend/munaqosah/print-list-peserta-jadwal?' . $quickQs); ?>" target="_blank" class="btn btn-xs btn-success btn-quick-jadwal-card" data-action-type="list" data-group="<?= esc($jg['GroupPeserta']); ?>" title="Download List Peserta Siap Potong">
                                                                <i class="fas fa-cut"></i> List
                                                            </a>
                                                            <a href="<?= base_url('backend/munaqosah/print-rekap-serah-terima-kartu?' . $quickQs); ?>" target="_blank" class="btn btn-xs btn-outline-success btn-quick-jadwal-card" data-action-type="rekap" data-group="<?= esc($jg['GroupPeserta']); ?>" title="Download Rekap Serah Terima Panitia">
                                                                <i class="fas fa-clipboard-check"></i> Rekap
                                                            </a>
                                                            <a href="<?= base_url('backend/munaqosah/print-kartu-ujian-jadwal?' . $quickQs); ?>" target="_blank" class="btn btn-xs btn-primary btn-quick-jadwal-card" data-action-type="kartu" data-group="<?= esc($jg['GroupPeserta']); ?>" title="Download Kartu Ujian Urut Jadwal">
                                                                <i class="fas fa-id-card"></i> Kartu
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
(function() {
    const jadwalSummaryData = <?= json_encode($jadwalSummaryArr); ?>;
    const typeAgendaLabel = <?= json_encode($typeAgendaLabel); ?>;
    const tahunAjaranLabel = <?= json_encode($taDisplayLabel); ?>;
    const urlBuatJadwal = '<?= base_url('backend/munaqosah/jadwal-peserta-ujian'); ?>';
    const urlAktivasiKartu = '<?= base_url('backend/munaqosah/registrasi-peserta'); ?>';

    function checkJadwalAndKartuReady(groupVal, actionType, onProceed) {
        if (!jadwalSummaryData || jadwalSummaryData.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Jadwal Ujian Belum Dibuat',
                html: 'Belum ada jadwal <strong>' + typeAgendaLabel + '</strong> untuk <strong>' + tahunAjaranLabel + '</strong> sesuai filter TPQ yang dipilih.',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-calendar-plus mr-1"></i> Buat Jadwal Sekarang',
                cancelButtonText: 'Tutup',
                confirmButtonColor: '#28a745'
            }).then(function(res) {
                if (res.isConfirmed) {
                    window.location.href = urlBuatJadwal;
                }
            });
            return false;
        }

        let totalPeserta = 0;
        let labelGroup = 'semua grup jadwal';
        if (groupVal && groupVal !== 'all') {
            labelGroup = groupVal;
            const found = jadwalSummaryData.find(function(g) { return g.GroupPeserta === groupVal; });
            if (!found) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Jadwal Grup Tidak Ditemukan',
                    html: 'Grup jadwal yang dipilih tidak tersedia pada <strong>' + tahunAjaranLabel + '</strong>.',
                    confirmButtonText: 'Tutup'
                });
                return false;
            }
            totalPeserta = parseInt(found.total_peserta || 0, 10);
        } else {
            jadwalSummaryData.forEach(function(g) {
                totalPeserta += parseInt(g.total_peserta || 0, 10);
            });
        }

        if (totalPeserta === 0) {
            if (actionType === 'rekap') {
                Swal.fire({
                    icon: 'info',
                    title: 'Kartu Belum Diaktivasi',
                    html: 'Jadwal <strong>' + typeAgendaLabel + ' (' + tahunAjaranLabel + ')</strong> sudah ada, tetapi <strong>0 peserta</strong> yang sudah diaktivasi (memiliki No. Kartu) pada <strong>' + labelGroup + '</strong>.<br>Anda dapat membuka halaman Aktivasi terlebih dahulu atau tetap mencetak form rekap.',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-id-card mr-1"></i> Buka Aktivasi Kartu',
                    denyButtonText: 'Tetap Cetak Rekap',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#007bff',
                    denyButtonColor: '#28a745'
                }).then(function(res) {
                    if (res.isConfirmed) {
                        window.location.href = urlAktivasiKartu;
                    } else if (res.isDenied && typeof onProceed === 'function') {
                        onProceed();
                    }
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Kartu Peserta Belum Diaktivasi',
                    html: 'Jadwal <strong>' + typeAgendaLabel + ' (' + tahunAjaranLabel + ')</strong> sudah dibuat, namun belum ada peserta yang diaktivasi (memiliki <strong>No. Kartu</strong>) pada <strong>' + labelGroup + '</strong>.',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fas fa-id-card mr-1"></i> Buka Aktivasi &amp; Kartu Ujian',
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: '#007bff'
                }).then(function(res) {
                    if (res.isConfirmed) {
                        window.location.href = urlAktivasiKartu;
                    }
                });
            }
            return false;
        }

        return true;
    }

    function generatePdfWithProgress(url, fetchOptions, titleText) {
        // Buka tab baru secara sinkron saat klik agar tidak diblokir popup blocker
        const pdfTab = window.open('about:blank', '_blank');
        if (pdfTab && pdfTab.document) {
            pdfTab.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Menyiapkan PDF Kartu Ujian...</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f9; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; color: #1e293b; }
        .box { background: #fff; padding: 28px 34px; border-radius: 12px; box-shadow: 0 10px 28px rgba(0,0,0,0.08); width: 420px; max-width: 90vw; text-align: center; }
        h3 { margin: 0 0 8px 0; font-size: 18px; color: #0f172a; }
        .msg { font-size: 13px; color: #64748b; margin-bottom: 14px; }
        .prog-wrap { background: #e2e8f0; border-radius: 8px; height: 24px; overflow: hidden; }
        .prog-bar { height: 100%; width: 10%; background: linear-gradient(90deg, #0284c7, #10b981); color: #fff; font-size: 12px; font-weight: bold; line-height: 24px; transition: width 0.35s ease; }
        .timer { font-size: 12px; color: #64748b; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="box">
        <h3>${titleText || 'Menyiapkan PDF Kartu Ujian...'}</h3>
        <div class="msg" id="tabPdfMsg">Menyiapkan data &amp; QR Code peserta...</div>
        <div class="prog-wrap"><div class="prog-bar" id="tabPdfBar">10%</div></div>
        <div class="timer" id="tabPdfTimer">Waktu berjalan: 0 detik</div>
    </div>
</body>
</html>`);
            pdfTab.document.close();
        }

        let pct = 10;
        let elapsed = 0;
        let timerId = null;

        timerId = setInterval(function() {
            elapsed += 0.5;
            if (pct < 92) {
                pct += (pct < 50 ? 6 : (pct < 80 ? 3 : 1));
                pct = Math.min(92, pct);
            }
            const msg = pct < 35
                ? 'Menyiapkan data &amp; QR Code peserta...'
                : (pct < 75 ? 'Merender tata letak Kartu Ujian (PDF)...' : 'Menyusun halaman akhir PDF, mohon tunggu...');
            const timerText = 'Waktu berjalan: ' + Math.floor(elapsed) + ' detik';

            if (pdfTab && !pdfTab.closed && pdfTab.document) {
                const tb = pdfTab.document.getElementById('tabPdfBar');
                const tm = pdfTab.document.getElementById('tabPdfMsg');
                const tt = pdfTab.document.getElementById('tabPdfTimer');
                if (tb) { tb.style.width = pct + '%'; tb.textContent = pct + '%'; }
                if (tm) { tm.innerHTML = msg; }
                if (tt) { tt.textContent = timerText; }
            }
        }, 500);

        fetch(url, fetchOptions)
            .then(async function(res) {
                const ct = (res.headers.get('content-type') || '').toLowerCase();
                if (!res.ok || !ct.includes('application/pdf')) {
                    throw new Error('Server tidak mengembalikan file PDF.');
                }
                return res.blob();
            })
            .then(function(blob) {
                clearInterval(timerId);
                if (pdfTab && !pdfTab.closed && pdfTab.document) {
                    const tb = pdfTab.document.getElementById('tabPdfBar');
                    const tm = pdfTab.document.getElementById('tabPdfMsg');
                    if (tb) { tb.style.width = '100%'; tb.textContent = '100%'; }
                    if (tm) { tm.textContent = 'PDF siap! Memuat dokumen...'; }
                }

                const blobUrl = URL.createObjectURL(blob);
                if (pdfTab && !pdfTab.closed) {
                    pdfTab.location.href = blobUrl;
                    pdfTab.focus();
                } else {
                    window.location.href = blobUrl;
                }
            })
            .catch(function(err) {
                clearInterval(timerId);
                if (pdfTab && !pdfTab.closed) {
                    pdfTab.close();
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Membuat PDF',
                    text: err.message || 'Terjadi kesalahan saat membuat PDF kartu ujian.'
                });
            });
    }

    function promptTopikRekapAndRun(onSelected) {
        let customTopics = [];

        function renderCustomTopicsBadges() {
            const $list = $('#swalCustomTopikList');
            $list.empty();
            customTopics.forEach(function(t, idx) {
                $list.append(`
                    <span class="badge badge-primary p-2 mr-1 mb-1 d-inline-flex align-items-center" style="font-size: 12px;">
                        ${$('<div>').text(t).html()}
                        <button type="button" class="btn btn-xs text-white p-0 ml-2 btn-remove-custom-topik" data-idx="${idx}" style="line-height:1;">&times;</button>
                    </span>
                `);
            });
        }

        Swal.fire({
            title: 'Pilih Peruntukan Rekap Serah Terima',
            html: `
                <div class="text-left">
                    <div class="small text-muted mb-2">Bisa pilih lebih dari 1 topik (otomatis digabung per halaman dalam 1 PDF):</div>
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" id="topikKartu" name="swalTopikRekap" class="custom-control-input" value="Serah Terima Kartu Peserta" checked>
                        <label class="custom-control-label font-weight-bold" for="topikKartu">Serah Terima Kartu Peserta</label>
                    </div>
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" id="topikKonsumsi" name="swalTopikRekap" class="custom-control-input" value="Serah Terima Konsumsi Peserta">
                        <label class="custom-control-label font-weight-bold" for="topikKonsumsi">Serah Terima Konsumsi Peserta</label>
                    </div>
                    <label class="small font-weight-bold mb-1">Tambah Topik Custom (Bisa Banyak):</label>
                    <div class="input-group input-group-sm mb-2">
                        <input type="text" id="swalCustomTopikInput" class="form-control" placeholder="Ketik topik lalu klik + Tambah...">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary font-weight-bold" id="btnAddCustomTopik">
                                <i class="fas fa-plus"></i> Tambah
                            </button>
                        </div>
                    </div>
                    <div id="swalCustomTopikList" class="d-flex flex-wrap"></div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-print mr-1"></i> Cetak Rekap PDF',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745',
            didOpen: function() {
                function addTopicFromInput() {
                    const val = ($('#swalCustomTopikInput').val() || '').trim();
                    if (!val) return;
                    if (!customTopics.includes(val)) {
                        customTopics.push(val);
                        renderCustomTopicsBadges();
                    }
                    $('#swalCustomTopikInput').val('').focus();
                }

                $('#btnAddCustomTopik').on('click', addTopicFromInput);
                $('#swalCustomTopikInput').on('keypress', function(e) {
                    if (e.which === 13) {
                        e.preventDefault();
                        addTopicFromInput();
                    }
                });
                $(document).off('click.swalTopikRem').on('click.swalTopikRem', '.btn-remove-custom-topik', function() {
                    const idx = parseInt($(this).data('idx'), 10);
                    customTopics.splice(idx, 1);
                    renderCustomTopicsBadges();
                });
            },
            preConfirm: function() {
                const pendingCustom = ($('#swalCustomTopikInput').val() || '').trim();
                if (pendingCustom && !customTopics.includes(pendingCustom)) {
                    customTopics.push(pendingCustom);
                }

                const topics = [];
                $('input[name="swalTopikRekap"]:checked').each(function() {
                    topics.push($(this).val());
                });
                customTopics.forEach(function(ct) {
                    if (!topics.includes(ct)) topics.push(ct);
                });

                if (topics.length === 0) {
                    Swal.showValidationMessage('Pilih atau tambahkan minimal 1 topik serah terima.');
                    return false;
                }
                return topics;
            }
        }).then(function(res) {
            if (res.isConfirmed && Array.isArray(res.value) && typeof onSelected === 'function') {
                onSelected(JSON.stringify(res.value));
            }
        });
    }

    $(document).on('click', '.btn-card7-submit', function(e) {
        const btn = $(this);
        const actionType = btn.data('action-type');
        const groupVal = 'all';
        const form = $('#formListPesertaJadwal');
        const targetAction = btn.attr('formaction');

        const runAction = function() {
            if (actionType === 'kartu') {
                const fd = new FormData(form[0]);
                generatePdfWithProgress(targetAction, { method: 'POST', body: fd }, 'Membuat PDF Kartu Ujian...');
            } else if (actionType === 'rekap') {
                promptTopikRekapAndRun(function(topik) {
                    $('#inputTopikRekapHidden').val(topik);
                    form.attr('action', targetAction);
                    form[0].submit();
                });
            } else {
                form.attr('action', targetAction);
                form[0].submit();
            }
        };

        const isReady = checkJadwalAndKartuReady(groupVal, actionType, runAction);

        if (!isReady) {
            e.preventDefault();
        } else if (actionType === 'kartu' || actionType === 'rekap') {
            e.preventDefault();
            runAction();
        } else {
            form.attr('action', targetAction);
        }
    });

    $(document).on('click', '.btn-quick-jadwal-card', function(e) {
        const link = $(this);
        const actionType = link.data('action-type');
        const groupVal = link.data('group');
        const href = link.attr('href');

        const runQuick = function() {
            if (actionType === 'kartu') {
                generatePdfWithProgress(href, { method: 'GET' }, 'Membuat PDF Kartu ' + groupVal + '...');
            } else if (actionType === 'rekap') {
                promptTopikRekapAndRun(function(topik) {
                    const sep = href.indexOf('?') !== -1 ? '&' : '?';
                    window.open(href + sep + 'topik_rekap=' + encodeURIComponent(topik), '_blank');
                });
            } else {
                window.open(href, '_blank');
            }
        };

        const isReady = checkJadwalAndKartuReady(groupVal, actionType, runQuick);

        if (!isReady) {
            e.preventDefault();
        } else if (actionType === 'kartu' || actionType === 'rekap') {
            e.preventDefault();
            runQuick();
        }
    });
    // Card 3: Sinkronisasi target cetak Login Juri & Standarisasi Nilai
    function syncCard3JuriForm() {
        const selectEl = $('#selectJuriStandar');
        const includeKlasifikasi = $('#includeKlasifikasiSwitch').is(':checked');
        const form = $('#formPrintLoginStandarJuri');
        const btn = $('#btnPrintLoginStandarJuri');

        if (includeKlasifikasi) {
            $('#klasifikasiScopeWrap').show();
            btn.html('<i class="fas fa-print mr-1"></i> Cetak Login &amp; Standarisasi Juri (PDF)');
        } else {
            $('#klasifikasiScopeWrap').hide();
            btn.html('<i class="fas fa-print mr-1"></i> Cetak Informasi Login Juri (PDF)');
        }

        const val = selectEl.val();
        if (!val || val === 'all') {
            form.attr('action', '<?= base_url('backend/munaqosah/print-all-info-juri'); ?>');
            $('#card3JuriId').val('');
        } else {
            form.attr('action', '<?= base_url('backend/munaqosah/print-info-juri'); ?>');
            $('#card3JuriId').val(val);
        }
    }

    $('#selectJuriStandar, #includeKlasifikasiSwitch').on('change', syncCard3JuriForm);
    syncCard3JuriForm();
})();
</script>
<?= $this->endSection(); ?>
