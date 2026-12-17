<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="col-12">
    <!-- Header Status & Link Publik -->
    <div class="card card-outline card-success mb-3">
        <div class="card-body py-3">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-2 mb-lg-0">
                    <h4 class="mb-1 font-weight-bold">
                        <i class="fas fa-user-shield text-success mr-2"></i>Validasi Data Guru Publik (Admin)
                    </h4>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                        <span class="badge <?= !empty($cfg['aktif']) ? 'badge-success' : 'badge-danger' ?> px-2 py-1" id="badgeStatusPublik" style="font-size: 0.85rem;">
                            <?= !empty($cfg['aktif']) ? '● PUBLIK AKTIF' : '● PUBLIK NONAKTIF' ?>
                        </span>
                        <span class="text-muted small">
                            Cakupan: <strong><?= !empty($cfg['kecamatan_filter']) ? 'Kec. ' . esc($cfg['kecamatan_filter']) : 'Semua Kecamatan' ?></strong>
                        </span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text font-weight-bold">Link Publik</span>
                        </div>
                        <input type="text" id="txtPublicUrl" class="form-control bg-light" value="<?= esc($publicUrl) ?>" readonly>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary" id="btnCopyPublicUrl" title="Salin Link">
                                <i class="fas fa-copy"></i> Salin
                            </button>
                            <button type="button" class="btn btn-outline-dark" data-toggle="modal" data-target="#modalQrValidasiPublik" title="QR Code Link">
                                <i class="fas fa-qrcode"></i> QR
                            </button>
                            <a href="<?= esc($publicUrl) ?>" target="_blank" class="btn btn-success">
                                <i class="fas fa-external-link-alt"></i> Buka
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Small Boxes Statistik Guru -->
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3><?= number_format((int) ($progress['totalAktif'] ?? 0)) ?></h3>
                    <p>Guru Aktif (<?= !empty($cfg['kecamatan_filter']) ? esc($cfg['kecamatan_filter']) : 'Semua' ?>)</p>
                </div>
                <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3><?= number_format((int) ($progress['sudahValidasi'] ?? 0)) ?> <sup style="font-size: 18px;"><?= esc($progress['persentase'] ?? 0) ?>%</sup></h3>
                    <p>Sudah Validasi (Mandiri: <?= (int) ($progress['sudahMandiri'] ?? 0) ?> | Sekr/Op: <?= (int) ($progress['sudahSekretaris'] ?? 0) ?>)</p>
                </div>
                <div class="icon"><i class="fas fa-check-double"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3><?= number_format((int) ($progress['belumValidasi'] ?? 0)) ?></h3>
                    <p>Belum Validasi (Perlu Perbaikan: <?= (int) ($progress['perluPerbaikan'] ?? 0) ?>)</p>
                </div>
                <div class="icon"><i class="fas fa-hourglass-half"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3><?= number_format((int) ($progress['totalNonaktif'] ?? 0)) ?></h3>
                    <p>Guru Nonaktif</p>
                </div>
                <div class="icon"><i class="fas fa-user-slash"></i></div>
            </div>
        </div>
    </div>

    <!-- Tabs: Dashboard & Progres | Pengaturan Publik | Riwayat & Belum Validasi -->
    <div class="card card-primary card-outline card-outline-tabs">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" id="adminValidasiTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="tab-dashboard-guru" data-toggle="tab" href="#paneDashboardGuru" role="tab">
                        <i class="fas fa-chart-pie mr-1"></i> Dashboard &amp; Progres TPQ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-setting-publik" data-toggle="tab" href="#paneSettingPublik" role="tab">
                        <i class="fas fa-cogs mr-1"></i> Pengaturan Validasi Publik
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-belum-validasi" data-toggle="tab" href="#paneBelumValidasi" role="tab">
                        <i class="fas fa-list mr-1"></i> Belum Validasi <span class="badge badge-warning ml-1"><?= count($belumList) ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="tab-riwayat-mandiri" data-toggle="tab" href="#paneRiwayatMandiri" role="tab">
                        <i class="fas fa-history mr-1"></i> Hasil Validasi Mandiri <span class="badge badge-success ml-1"><?= count($mandiriList) ?></span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <!-- TAB 1: DASHBOARD & PROGRES TPQ -->
                <div class="tab-pane fade show active" id="paneDashboardGuru" role="tabpanel">
                    <div class="row mb-3">
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border">
                                <div class="card-header py-2 bg-light font-weight-bold small">Jenis Kelamin Guru Aktif</div>
                                <div class="card-body d-flex align-items-center justify-content-center" style="height: 220px;">
                                    <canvas id="chartGuruGender"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border">
                                <div class="card-header py-2 bg-light font-weight-bold small">Pendidikan Terakhir</div>
                                <div class="card-body d-flex align-items-center justify-content-center" style="height: 220px;">
                                    <canvas id="chartGuruPendidikan"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 border">
                                <div class="card-header py-2 bg-light font-weight-bold small">Tren Validasi Mandiri (14 Hari Terakhir)</div>
                                <div class="card-body d-flex align-items-center justify-content-center" style="height: 220px;">
                                    <canvas id="chartGuruTren"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                        <h6 class="font-weight-bold mb-0"><i class="fas fa-school text-primary mr-1"></i> Progres Validasi per TPQ</h6>
                        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                            <?php
                            $kelListProgres = array_values(array_unique(array_filter(array_map(static fn($x) => trim((string) ($x['KelurahanDesa'] ?? '')), $progress['perTpq'] ?? []))));
                            sort($kelListProgres);
                            ?>
                            <select id="filterProgresKelurahan" class="form-control form-control-sm" style="min-width: 170px;">
                                <option value="">Semua Kelurahan/Desa</option>
                                <?php foreach ($kelListProgres as $k): ?>
                                    <option value="<?= esc($k) ?>"><?= esc($k) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select id="filterProgresStatus" class="form-control form-control-sm" style="min-width: 170px;">
                                <option value="">Semua Status Progres</option>
                                <option value="selesai">100% Selesai</option>
                                <option value="belum">Belum Lengkap (&lt; 100%)</option>
                                <option value="nol">0% (Belum Mulai)</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" id="tblProgresTpqAdmin">
                            <thead class="thead-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama TPQ</th>
                                    <th>Kelurahan/Desa</th>
                                    <th class="text-center">Guru Aktif</th>
                                    <th class="text-center">Sudah Validasi</th>
                                    <th class="text-center">Belum</th>
                                    <th style="min-width: 160px;">Progres</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach (($progress['perTpq'] ?? []) as $t): ?>
                                <?php $barCls = $t['persentase'] >= 80 ? 'bg-success' : ($t['persentase'] >= 40 ? 'bg-warning' : 'bg-danger'); ?>
                                <tr data-kelurahan="<?= esc($t['KelurahanDesa']) ?>" data-persen="<?= esc($t['persentase']) ?>">
                                    <td><?= $no++ ?></td>
                                    <td class="font-weight-bold"><?= esc($t['NamaTpq']) ?></td>
                                    <td><?= esc($t['KelurahanDesa']) ?></td>
                                    <td class="text-center"><?= (int) $t['total'] ?></td>
                                    <td class="text-center text-success font-weight-bold"><?= (int) $t['sudah'] ?></td>
                                    <td class="text-center text-danger"><?= (int) $t['belum'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center" style="gap: 8px;">
                                            <div class="progress flex-fill" style="height: 10px;">
                                                <div class="progress-bar <?= $barCls ?>" style="width: <?= esc($t['persentase']) ?>%"></div>
                                            </div>
                                            <small class="font-weight-bold"><?= esc($t['persentase']) ?>%</small>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: PENGATURAN PUBLIK -->
                <div class="tab-pane fade" id="paneSettingPublik" role="tabpanel">
                    <form id="formValidasiMandiriConfig">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="custom-control custom-switch custom-switch-lg">
                                        <input type="checkbox" class="custom-control-input" id="cfgAktif" name="aktif" value="1" <?= !empty($cfg['aktif']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold" for="cfgAktif">
                                            Aktifkan Halaman Validasi Publik (/validasi-guru)
                                        </label>
                                    </div>
                                    <small class="text-muted">Jika dimatikan, halaman publik menampilkan informasi validasi ditutup.</small>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Filter Cakupan Kecamatan</label>
                                    <select name="kecamatan_filter" class="form-control">
                                        <option value="">-- Semua Kecamatan --</option>
                                        <?php
                                        $kecOpts = $progress['kecamatanList'] ?? [];
                                        if (!empty($cfg['kecamatan_filter']) && !in_array($cfg['kecamatan_filter'], $kecOpts, true)) {
                                            $kecOpts[] = $cfg['kecamatan_filter'];
                                        }
                                        foreach ($kecOpts as $kOpt):
                                        ?>
                                            <option value="<?= esc($kOpt) ?>" <?= strcasecmp((string) ($cfg['kecamatan_filter'] ?? ''), (string) $kOpt) === 0 ? 'selected' : '' ?>>
                                                <?= esc($kOpt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Menentukan cakupan progress bar publik dan statistik di halaman ini.</small>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Judul Halaman Publik</label>
                                    <input type="text" name="judul_halaman" class="form-control" value="<?= esc($cfg['judul_halaman'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Pesan Sambutan</label>
                                    <textarea name="pesan_sambutan" class="form-control" rows="2"><?= esc($cfg['pesan_sambutan'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold">No. WhatsApp Bantuan Operator</label>
                                    <input type="text" name="wa_bantuan" class="form-control" placeholder="62812xxxxxxxx" value="<?= esc($cfg['wa_bantuan'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Link Grup WhatsApp (Opsional)</label>
                                    <input type="text" name="wa_grup_link" class="form-control" placeholder="https://chat.whatsapp.com/..." value="<?= esc($cfg['wa_grup_link'] ?? '') ?>">
                                </div>

                                <div class="border rounded p-3 bg-light">
                                    <div class="font-weight-bold mb-2">Opsi Keamanan &amp; Fitur</div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="cfgTglLahir" name="wajib_tgl_lahir" value="1" <?= !empty($cfg['wajib_tgl_lahir']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="cfgTglLahir">Wajib Verifikasi Tanggal Lahir sebelum masuk form</label>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="cfgLampiran" name="izinkan_lihat_lampiran" value="1" <?= !empty($cfg['izinkan_lihat_lampiran']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="cfgLampiran">Izinkan guru melihat lampiran KTP/KK miliknya untuk pencocokan</label>
                                    </div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" class="custom-control-input" id="cfgProgres" name="tampilkan_progres_publik" value="1" <?= !empty($cfg['tampilkan_progres_publik']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="cfgProgres">Tampilkan Progress Bar &amp; Detail TPQ di halaman publik</label>
                                    </div>
                                    <div class="form-row align-items-center mb-2">
                                        <div class="col-auto">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="cfgBatasWaktu" name="batas_waktu_aktif" value="1" <?= !empty($cfg['batas_waktu_aktif']) ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="cfgBatasWaktu">Aktifkan Batas Waktu Pengisian</label>
                                            </div>
                                        </div>
                                        <div class="col-auto d-flex align-items-center" style="gap: 6px;">
                                            <input type="number" name="batas_waktu_menit" id="cfgBatasMenit" class="form-control form-control-sm" style="width: 80px;" min="5" max="1440" value="<?= (int) ($cfg['batas_waktu_menit'] ?? 30) ?>">
                                            <span class="small text-muted">menit (default 30)</span>
                                        </div>
                                    </div>
                                    <hr class="my-2">
                                    <div class="small text-muted font-weight-bold mb-1">Opsi Lanjutan</div>
                                    <div class="custom-control custom-checkbox mb-1">
                                        <input type="checkbox" class="custom-control-input" id="cfgOpsional" name="aktifkan_data_opsional" value="1" <?= !empty($cfg['aktifkan_data_opsional']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="cfgOpsional">Aktifkan input Data Opsional di publik (fase lanjut)</label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="cfgUploadLamp" name="aktifkan_upload_lampiran" value="1" <?= !empty($cfg['aktifkan_upload_lampiran']) ? 'checked' : '' ?>>
                                        <label class="custom-control-label" for="cfgUploadLamp">Izinkan upload/ganti lampiran dari publik (fase lanjut)</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-success font-weight-bold" id="btnSaveCfg">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- TAB 3: DAFTAR BELUM VALIDASI -->
                <div class="tab-pane fade" id="paneBelumValidasi" role="tabpanel">
                    <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 8px;">
                        <?php
                        $tpqListBelum = array_values(array_unique(array_filter(array_map(static fn($x) => trim((string) ($x['NamaTpq'] ?? '')), $belumList))));
                        sort($tpqListBelum);
                        ?>
                        <select id="filterBelumTpq" class="form-control form-control-sm" style="max-width: 240px;">
                            <option value="">Semua TPQ</option>
                            <?php foreach ($tpqListBelum as $tOpt): ?>
                                <option value="<?= esc($tOpt) ?>"><?= esc($tOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterBelumHp" class="form-control form-control-sm" style="max-width: 220px;">
                            <option value="">Semua Ketersediaan No. HP</option>
                            <option value="ada">Punya No. HP (Siap WA)</option>
                            <option value="kosong">Belum Ada No. HP</option>
                        </select>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" id="tblBelumValidasi">
                            <thead class="thead-light">
                                <tr>
                                    <th>No</th>
                                    <th>NIK</th>
                                    <th>Nama Guru</th>
                                    <th>TPQ</th>
                                    <th>No. HP</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $noB = 1; foreach ($belumList as $b): ?>
                                <tr data-tpq="<?= esc($b['NamaTpq']) ?>" data-has-hp="<?= !empty($b['NoHp']) ? 'ada' : 'kosong' ?>">
                                    <td><?= $noB++ ?></td>
                                    <td><?= esc($b['IdGuru']) ?></td>
                                    <td class="font-weight-bold"><?= esc($b['Nama']) ?></td>
                                    <td><?= esc($b['NamaTpq']) ?></td>
                                    <td><?= esc($b['NoHp'] ?: '-') ?></td>
                                    <td class="text-center">
                                        <?php if (!empty($b['NoHp'])): ?>
                                            <?php
                                            $hpWa = preg_replace('/\D+/', '', (string) $b['NoHp']);
                                            if (strpos($hpWa, '0') === 0) $hpWa = '62' . substr($hpWa, 1);
                                            $jkLower = strtolower(trim((string) ($b['JenisKelamin'] ?? '')));
                                            $sapaan  = strpos($jkLower, 'l') === 0 ? 'Bapak' : (strpos($jkLower, 'p') === 0 ? 'Ibu' : 'Bapak/Ibu');
                                            $teksWa  = "Assalamu'alaikum warahmatullahi wabarakatuh,\n"
                                                . "Yth. {$sapaan} {$b['Nama']} ({$b['NamaTpq']}),\n\n"
                                                . "Mohon kesediaannya untuk melakukan pengecekan dan validasi data pokok guru secara mandiri melalui tautan berikut:\n"
                                                . "{$publicUrl}\n\n"
                                                . "Terima kasih atas perhatian dan kerja samanya.\n"
                                                . "Wassalamu'alaikum warahmatullahi wabarakatuh.";
                                            $pesanWa = rawurlencode($teksWa);
                                            ?>
                                            <a href="https://wa.me/<?= esc($hpWa) ?>?text=<?= $pesanWa ?>" target="_blank" class="btn btn-xs btn-success">
                                                <i class="fab fa-whatsapp"></i> Ingatkan
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= base_url('backend/guru/perbandinganDataGuru/' . urlencode($b['IdGuru'])) ?>" class="btn btn-xs btn-outline-primary">
                                            <i class="fas fa-search"></i> Validasi
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 4: HASIL VALIDASI MANDIRI -->
                <div class="tab-pane fade" id="paneRiwayatMandiri" role="tabpanel">
                    <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 8px;">
                        <?php
                        $tpqListMandiri = array_values(array_unique(array_filter(array_map(static fn($x) => trim((string) ($x['NamaTpq'] ?? '')), $mandiriList))));
                        sort($tpqListMandiri);
                        ?>
                        <select id="filterMandiriTpq" class="form-control form-control-sm" style="max-width: 240px;">
                            <option value="">Semua TPQ</option>
                            <?php foreach ($tpqListMandiri as $tOpt): ?>
                                <option value="<?= esc($tOpt) ?>"><?= esc($tOpt) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="filterMandiriStatus" class="form-control form-control-sm" style="max-width: 220px;">
                            <option value="">Semua Status Perubahan</option>
                            <option value="diubah">Ada Perubahan Data</option>
                            <option value="sesuai">Sesuai (Tanpa Ubah)</option>
                            <option value="dipulihkan">Sudah Dipulihkan</option>
                        </select>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" id="tblRiwayatMandiri">
                            <thead class="thead-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Guru</th>
                                    <th>TPQ</th>
                                    <th>Waktu Kirim</th>
                                    <th>Perubahan</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $noM = 1; foreach ($mandiriList as $m): ?>
                                <?php
                                $statusMandiriTag = !empty($m['restored_at'])
                                    ? 'dipulihkan'
                                    : (!empty($m['perubahan']) ? 'diubah' : 'sesuai');
                                ?>
                                <tr data-tpq="<?= esc($m['NamaTpq']) ?>" data-status="<?= esc($statusMandiriTag) ?>">
                                    <td><?= $noM++ ?></td>
                                    <td class="font-weight-bold"><?= esc($m['Nama']) ?><br><small class="text-muted"><?= esc($m['IdGuru']) ?></small></td>
                                    <td><?= esc($m['NamaTpq']) ?></td>
                                    <td><?= !empty($m['submitted_at']) ? esc(date('d-m-Y H:i', strtotime($m['submitted_at']))) : '-' ?></td>
                                    <td>
                                        <?php if (!empty($m['perubahan'])): ?>
                                            <button type="button"
                                                    class="btn btn-xs btn-warning font-weight-bold btn-detail-perubahan"
                                                    data-id="<?= esc($m['IdGuru']) ?>"
                                                    data-nama="<?= esc($m['Nama']) ?>"
                                                    data-tpq="<?= esc($m['NamaTpq']) ?>"
                                                    data-waktu="<?= !empty($m['submitted_at']) ? esc(date('d-m-Y H:i', strtotime($m['submitted_at']))) : '-' ?>"
                                                    data-changes="<?= esc(json_encode($m['perubahan'], JSON_UNESCAPED_UNICODE)) ?>"
                                                    title="Klik untuk lihat rincian perubahan">
                                                <i class="fas fa-info-circle mr-1"></i><?= count($m['perubahan']) ?> field diubah
                                            </button>
                                        <?php else: ?>
                                            <span class="badge badge-success">Sesuai (tanpa ubah)</span>
                                        <?php endif; ?>
                                        <?php if (!empty($m['restored_at'])): ?>
                                            <span class="badge badge-info">Dipulihkan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= base_url('backend/guru/perbandinganDataGuru/' . urlencode($m['IdGuru'])) ?>" class="btn btn-xs btn-primary">
                                            <i class="fas fa-history"></i> Cek / Pulihkan
                                        </a>
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-reset-mandiri" data-id="<?= esc($m['IdGuru']) ?>" data-nama="<?= esc($m['Nama']) ?>">
                                            <i class="fas fa-undo"></i> Reset
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal QR Code Link Validasi Publik -->
<div class="modal fade" id="modalQrValidasiPublik" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title font-weight-bold mb-0"><i class="fas fa-qrcode mr-1"></i> QR Code Validasi Guru</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-center">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data=<?= urlencode($publicUrl) ?>"
                     alt="QR Code Validasi Guru" class="img-fluid border rounded p-2 mb-2">
                <div class="small text-muted text-break"><?= esc($publicUrl) ?></div>
            </div>
            <div class="modal-footer py-2 justify-content-center">
                <a href="https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=<?= urlencode($publicUrl) ?>" download="qr-validasi-guru.png" target="_blank" class="btn btn-sm btn-primary">
                    <i class="fas fa-download mr-1"></i> Unduh QR
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script>
$(function() {
    const ADMIN_UI_STORAGE_KEY = 'tpqsmart_validasi_mandiri_admin_ui_v1';

    function loadAdminUiState() {
        try {
            const raw = localStorage.getItem(ADMIN_UI_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : null;
            return (parsed && typeof parsed === 'object') ? parsed : {};
        } catch (e) {
            return {};
        }
    }

    function saveAdminUiState(patch) {
        try {
            const next = Object.assign({}, loadAdminUiState(), patch || {});
            localStorage.setItem(ADMIN_UI_STORAGE_KEY, JSON.stringify(next));
        } catch (e) {}
    }

    const savedUi = loadAdminUiState();
    if (savedUi.activeTab && $('#adminValidasiTabs a[href="' + savedUi.activeTab + '"]').length) {
        $('#adminValidasiTabs a[href="' + savedUi.activeTab + '"]').tab('show');
    }
    if (savedUi.progresKelurahan !== undefined) $('#filterProgresKelurahan').val(savedUi.progresKelurahan);
    if (savedUi.progresStatus !== undefined)    $('#filterProgresStatus').val(savedUi.progresStatus);
    if (savedUi.belumTpq !== undefined)         $('#filterBelumTpq').val(savedUi.belumTpq);
    if (savedUi.belumHp !== undefined)          $('#filterBelumHp').val(savedUi.belumHp);
    if (savedUi.mandiriTpq !== undefined)       $('#filterMandiriTpq').val(savedUi.mandiriTpq);
    if (savedUi.mandiriStatus !== undefined)    $('#filterMandiriStatus').val(savedUi.mandiriStatus);

    $('#adminValidasiTabs a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
        saveAdminUiState({ activeTab: $(e.target).attr('href') || '' });
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    });

    const dtOpts = {
        pageLength: 25,
        stateSave: true,
        stateDuration: 0,
        language: { url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/id.json' }
    };
    const dtProgres = $('#tblProgresTpqAdmin').DataTable(dtOpts);
    const dtBelum   = $('#tblBelumValidasi').DataTable(dtOpts);
    const dtMandiri = $('#tblRiwayatMandiri').DataTable(dtOpts);

    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        const tblId = settings.nTable.id;
        const rowNode = settings.aoData[dataIndex].nTr;
        if (!rowNode) return true;

        if (tblId === 'tblProgresTpqAdmin') {
            const kel = $('#filterProgresKelurahan').val();
            const st  = $('#filterProgresStatus').val();
            const rowKel = rowNode.getAttribute('data-kelurahan') || '';
            const persen = parseFloat(rowNode.getAttribute('data-persen') || '0');
            if (kel && rowKel !== kel) return false;
            if (st === 'selesai' && persen < 100) return false;
            if (st === 'belum' && persen >= 100) return false;
            if (st === 'nol' && persen > 0) return false;
        } else if (tblId === 'tblBelumValidasi') {
            const tpq = $('#filterBelumTpq').val();
            const hp  = $('#filterBelumHp').val();
            const rowTpq = rowNode.getAttribute('data-tpq') || '';
            const rowHp  = rowNode.getAttribute('data-has-hp') || '';
            if (tpq && rowTpq !== tpq) return false;
            if (hp && rowHp !== hp) return false;
        } else if (tblId === 'tblRiwayatMandiri') {
            const tpq = $('#filterMandiriTpq').val();
            const st  = $('#filterMandiriStatus').val();
            const rowTpq = rowNode.getAttribute('data-tpq') || '';
            const rowSt  = rowNode.getAttribute('data-status') || '';
            if (tpq && rowTpq !== tpq) return false;
            if (st && rowSt !== st) return false;
        }
        return true;
    });

    $('#filterProgresKelurahan, #filterProgresStatus').on('change', function() {
        saveAdminUiState({
            progresKelurahan: $('#filterProgresKelurahan').val() || '',
            progresStatus: $('#filterProgresStatus').val() || ''
        });
        dtProgres.draw();
    });
    $('#filterBelumTpq, #filterBelumHp').on('change', function() {
        saveAdminUiState({
            belumTpq: $('#filterBelumTpq').val() || '',
            belumHp: $('#filterBelumHp').val() || ''
        });
        dtBelum.draw();
    });
    $('#filterMandiriTpq, #filterMandiriStatus').on('change', function() {
        saveAdminUiState({
            mandiriTpq: $('#filterMandiriTpq').val() || '',
            mandiriStatus: $('#filterMandiriStatus').val() || ''
        });
        dtMandiri.draw();
    });

    // Terapkan filter yang dipulihkan dari localStorage
    dtProgres.draw();
    dtBelum.draw();
    dtMandiri.draw();

    $('#btnCopyPublicUrl').on('click', function() {
        const txt = document.getElementById('txtPublicUrl');
        txt.select();
        navigator.clipboard.writeText(txt.value);
        Swal.fire({ icon: 'success', title: 'Link Disalin', timer: 1200, showConfirmButton: false });
    });

    $('#formValidasiMandiriConfig').on('submit', function(e) {
        e.preventDefault();
        const $btn = $('#btnSaveCfg').prop('disabled', true);
        $.post('<?= base_url('backend/guru/saveValidasiMandiriConfig') ?>', $(this).serialize(), function(res) {
            Swal.fire({
                icon: res.success ? 'success' : 'error',
                title: res.success ? 'Tersimpan' : 'Gagal',
                text: res.message
            }).then(() => { if (res.success) window.location.reload(); });
        }, 'json').always(() => $btn.prop('disabled', false));
    });

    $(document).on('click', '.btn-detail-perubahan', function() {
        const id = $(this).data('id');
        const nama = $(this).data('nama') || '-';
        const tpq = $(this).data('tpq') || '-';
        const waktu = $(this).data('waktu') || '-';
        let changes = $(this).data('changes');
        if (typeof changes === 'string') {
            try { changes = JSON.parse(changes); } catch (e) { changes = []; }
        }
        if (!Array.isArray(changes)) changes = [];

        const escHtml = s => $('<div>').text(String(s ?? '')).html();
        let rowsHtml = '';
        changes.forEach(function(chg) {
            rowsHtml += '<tr>'
                + '<td class="font-weight-bold">' + escHtml(chg.label || chg.field || '-') + '</td>'
                + '<td class="text-muted"><del>' + escHtml(chg.before || '-') + '</del></td>'
                + '<td class="text-success font-weight-bold">' + escHtml(chg.after || '-') + '</td>'
                + '</tr>';
        });

        Swal.fire({
            title: 'Rincian Perubahan Data',
            width: 660,
            html: '<div class="text-left small">'
                + '<div class="mb-2"><strong>' + escHtml(nama) + '</strong> (' + escHtml(tpq) + ')<br>'
                + '<span class="text-muted">Dikirim: ' + escHtml(waktu) + '</span></div>'
                + '<div class="table-responsive"><table class="table table-sm table-bordered mb-0">'
                + '<thead class="thead-light"><tr><th>Field</th><th>Sebelum</th><th>Sesudah</th></tr></thead>'
                + '<tbody>' + (rowsHtml || '<tr><td colspan="3" class="text-center text-muted">Tidak ada rincian perubahan.</td></tr>') + '</tbody>'
                + '</table></div></div>',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-history mr-1"></i> Cek / Pulihkan',
            cancelButtonText: 'Tutup',
            reverseButtons: true
        }).then(function(r) {
            if (r.isConfirmed && id) {
                window.location.href = '<?= base_url('backend/guru/perbandinganDataGuru/') ?>' + encodeURIComponent(id);
            }
        });
    });

    $(document).on('click', '.btn-reset-mandiri', function() {
        const id = $(this).data('id');
        const nama = $(this).data('nama');
        Swal.fire({
            title: 'Reset Validasi Mandiri?',
            text: 'Guru "' + nama + '" akan diizinkan mengisi ulang melalui halaman publik.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Reset',
            cancelButtonText: 'Batal'
        }).then(r => {
            if (!r.isConfirmed) return;
            $.post('<?= base_url('backend/guru/resetValidasiMandiri') ?>', { IdGuru: id }, function(res) {
                Swal.fire({ icon: res.success ? 'success' : 'error', text: res.message })
                    .then(() => { if (res.success) window.location.reload(); });
            }, 'json');
        });
    });

    // Render Chart.js Statistik Guru
    if (typeof Chart !== 'undefined') {
        const genderData = <?= json_encode($progress['genderCount'] ?? []) ?>;
        new Chart(document.getElementById('chartGuruGender'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(genderData),
                datasets: [{ data: Object.values(genderData), backgroundColor: ['#007bff', '#e83e8c', '#6c757d'] }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        const pendData = <?= json_encode($progress['pendCount'] ?? []) ?>;
        new Chart(document.getElementById('chartGuruPendidikan'), {
            type: 'bar',
            data: {
                labels: Object.keys(pendData),
                datasets: [{ label: 'Guru', data: Object.values(pendData), backgroundColor: '#17a2b8' }]
            },
            options: { responsive: true, maintainAspectRatio: false, legend: { display: false } }
        });

        const trenData = <?= json_encode($progress['harianRecent'] ?? []) ?>;
        new Chart(document.getElementById('chartGuruTren'), {
            type: 'line',
            data: {
                labels: Object.keys(trenData),
                datasets: [{ label: 'Validasi/Hari', data: Object.values(trenData), borderColor: '#28a745', fill: false }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
});
</script>
<?= $this->endSection(); ?>
