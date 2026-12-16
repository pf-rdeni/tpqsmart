<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<div class="col-12">
    <!-- Card Informasi Alur Proses -->
    <div class="card card-info collapsed-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i> Panduan Alur Proses Ubah Data Santri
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
                            <strong>Filter Data Santri:</strong> Gunakan filter di bagian atas halaman untuk mempersempit hasil pencarian:
                            <ul class="mt-2">
                                <li><strong>Filter TPQ:</strong>
                                    <ul>
                                        <li><strong>Admin:</strong> Dapat memilih semua TPQ yang tersedia</li>
                                        <li><strong>Operator/Guru/Kepala TPQ:</strong> Otomatis diset sesuai TPQ Anda dan tidak dapat diubah</li>
                                    </ul>
                                </li>
                                <li><strong>Filter Kelas:</strong>
                                    <ul>
                                        <li><strong>Admin/Operator/Kepala TPQ:</strong> Dapat memilih satu atau lebih kelas (tekan Ctrl/Cmd untuk multiple selection)</li>
                                        <li><strong>Guru:</strong> Hanya menampilkan kelas yang Anda ajar dan tidak dapat diubah</li>
                                        <li><strong>Catatan:</strong> Nama kelas akan otomatis menampilkan mapping MDA jika TPQ yang dipilih memiliki lembaga MDA aktif (contoh: TPQ3 → MDA1)</li>
                                    </ul>
                                </li>
                                <li>Pengaturan filter akan <strong>tersimpan otomatis</strong> di browser Anda, sehingga saat kembali ke halaman ini, filter sebelumnya akan otomatis diterapkan.</li>
                            </ul>
                        </li>
                        <li class="mb-2">
                            <strong>Lihat Data Santri:</strong> Tabel menampilkan daftar santri sesuai dengan filter yang dipilih, dengan informasi dasar (IdSantri, Nama, Kelas, dll).
                        </li>
                        <li class="mb-2">
                            <strong>Search Data:</strong> Gunakan search box DataTable untuk mencari santri berdasarkan nama, IdSantri, atau kolom lainnya.
                            Data dapat diurutkan dengan mengklik header kolom.
                        </li>

                        <li class="mb-2">
                            <strong>Ubah Status Verifikasi:</strong> Gunakan dropdown di kolom "Verifikasi" untuk mengubah status:
                            <ul class="mt-2">
                                <li><span class="badge badge-warning">Belum Diverifikasi</span> - Data belum dicek</li>
                                <li><span class="badge badge-success">Sudah Diverifikasi</span> - Data sudah dicek dan valid</li>
                                <li><span class="badge badge-danger">Perlu Perbaikan</span> - Data perlu diperbaiki</li>
                            </ul>
                        </li>
                        <li class="mb-2">
                            <strong>Ubah Status Aktif (Admin/Operator):</strong> Gunakan tombol di kolom "Active" untuk mengaktifkan/menonaktifkan santri.
                        </li>
                        <li class="mb-2">
                            <strong>Edit Data Santri:</strong> Klik tombol <span class="badge badge-warning"><i class="fas fa-edit"></i> Edit</span>
                            pada kolom "Aksi" untuk mengubah data santri. Anda akan diarahkan ke form edit.
                        </li>
                    </ol>

                    <div class="alert alert-info mb-0">
                        <h5 class="alert-heading"><i class="fas fa-lightbulb"></i> Tips:</h5>
                        <ul class="mb-0">
                            <li>Gunakan <strong>Filter TPQ dan Kelas</strong> di bagian atas halaman untuk mempersempit hasil pencarian sebelum menggunakan search box DataTable.</li>
                            <li>Pengaturan filter akan <strong>tersimpan otomatis</strong> di browser Anda (localStorage), sehingga saat kembali ke halaman ini, filter sebelumnya akan otomatis diterapkan.</li>
                            <li>Jika TPQ yang dipilih memiliki lembaga MDA aktif, nama kelas di filter dan tabel akan otomatis menampilkan mapping MDA (contoh: TPQ3 → MDA1, TPQ3/SD3 → MDA1/SD3).</li>
                            <li>Gunakan fitur <strong>Export</strong> di DataTable (Copy, Excel, PDF, dll) untuk menyalin atau mengunduh data santri.</li>
                            <li>Perubahan status verifikasi dan aktif akan <strong>tersimpan otomatis</strong> saat Anda mengubahnya.</li>
                            <li>Kolom "Active" hanya muncul untuk <strong>Admin</strong> dan <strong>Operator</strong>.</li>
                            <li>Kolom "Kelurahan/Desa" dan "TPQ" hanya muncul untuk <strong>Admin</strong>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Status Santri -->
    <?php
    $statTotalSantri = count($dataSantri ?? []);
    $statAktif = 0;
    $statNonAktif = 0;

    $statSudahVerif = 0;
    $statBelumVerif = 0;
    $statPerluPerbaikan = 0;

    if (!empty($dataSantri)) {
        foreach ($dataSantri as $s) {
            // Status Active: 1 = Aktif, 2 = Non-Aktif
            $activeVal = isset($s['Active']) ? (int)$s['Active'] : 1;
            if ($activeVal === 1) {
                $statAktif++;
            } elseif ($activeVal === 2) {
                $statNonAktif++;
            }

            // Status Verifikasi
            $statusVerif = trim($s['Status'] ?? '');
            if ($statusVerif === 'Sudah Diverifikasi') {
                $statSudahVerif++;
            } elseif ($statusVerif === 'Perlu Perbaikan') {
                $statPerluPerbaikan++;
            } else {
                $statBelumVerif++;
            }
        }
    }
    ?>
    <div class="row">
        <div class="col-md-4 col-12">
            <div class="info-box bg-gradient-info elevation-2">
                <span class="info-box-icon"><i class="fas fa-users"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold">Total Santri</span>
                    <span class="info-box-number" style="font-size: 1.5rem;"><?= number_format($statTotalSantri) ?></span>
                    <div class="progress">
                        <div class="progress-bar" style="width: 100%"></div>
                    </div>
                    <span class="progress-description text-xs">
                        Sesuai filter yang dipilih
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-12">
            <div class="info-box bg-gradient-success elevation-2">
                <span class="info-box-icon"><i class="fas fa-user-check"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold">Santri Aktif</span>
                    <span class="info-box-number" style="font-size: 1.5rem;"><?= number_format($statAktif) ?></span>
                    <div class="progress">
                        <div class="progress-bar" style="width: <?= $statTotalSantri > 0 ? round(($statAktif / $statTotalSantri) * 100) : 0 ?>%"></div>
                    </div>
                    <span class="progress-description text-xs">
                        <?= $statTotalSantri > 0 ? round(($statAktif / $statTotalSantri) * 100, 1) : 0 ?>% dari total santri
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-12">
            <div class="info-box bg-gradient-secondary elevation-2">
                <span class="info-box-icon"><i class="fas fa-user-slash"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text font-weight-bold">Non-Aktif</span>
                    <span class="info-box-number" style="font-size: 1.5rem;"><?= number_format($statNonAktif) ?></span>
                    <div class="progress">
                        <div class="progress-bar" style="width: <?= $statTotalSantri > 0 ? round(($statNonAktif / $statTotalSantri) * 100) : 0 ?>%"></div>
                    </div>
                    <span class="progress-description text-xs">
                        <?= $statTotalSantri > 0 ? round(($statNonAktif / $statTotalSantri) * 100, 1) : 0 ?>% dari total santri
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Sub-Statistik Status Verifikasi -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card card-outline card-primary mb-0 shadow-sm">
                <div class="card-body py-2 px-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between">
                        <div class="d-flex align-items-center mb-1 mb-md-0">
                            <i class="fas fa-clipboard-check text-primary mr-2 fa-lg"></i>
                            <span class="font-weight-bold text-dark">Status Verifikasi Data:</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center">
                            <span class="badge badge-success px-3 py-2 mr-2 mb-1">
                                <i class="fas fa-check-circle mr-1"></i> Sudah Diverifikasi: <strong><?= number_format($statSudahVerif) ?></strong>
                            </span>
                            <span class="badge badge-warning px-3 py-2 mr-2 mb-1">
                                <i class="fas fa-clock mr-1"></i> Belum Diverifikasi: <strong><?= number_format($statBelumVerif) ?></strong>
                            </span>
                            <span class="badge badge-danger px-3 py-2 mb-1">
                                <i class="fas fa-exclamation-triangle mr-1"></i> Perlu Perbaikan: <strong><?= number_format($statPerluPerbaikan) ?></strong>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="card-title">Daftar Santri</h3>
                <a href="<?= base_url('backend/santri/createEmisStep') ?>" class="btn btn-primary">
                    <i class="fas fa-plus"></i><span class="d-none d-md-inline">&nbsp;Daftar Santri Baru</span>
                </a>
            </div>
        </div>
        <!-- /.card-header -->
        <div class="card-body">
            <!-- Filter TPQ dan Kelas -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="filterTpq">Filter TPQ</label>
                        <select class="form-control" id="filterTpq" name="filterTpq" <?= (!$isAdmin) ? 'disabled' : '' ?>>
                            <option value="">Semua TPQ</option>
                            <?php if (isset($dataTpq) && !empty($dataTpq)): ?>
                                <?php foreach ($dataTpq as $tpq): ?>
                                    <option value="<?= $tpq['IdTpq'] ?>"
                                        <?= (isset($currentIdTpq) && $currentIdTpq == $tpq['IdTpq']) ? 'selected' : '' ?>>
                                        <?= $tpq['NamaTpq'] ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <?php if (!$isAdmin): ?>
                            <small class="form-text text-muted">
                                <i class="fas fa-lock"></i> Filter TPQ hanya dapat diubah oleh Admin
                            </small>
                        <?php endif; ?>
                        <?php if (!$isAdmin && isset($currentIdTpq)): ?>
                            <input type="hidden" name="filterTpq" value="<?= $currentIdTpq ?>">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group">
                        <label for="filterKelas">Filter Kelas</label>
                        <?php
                        $guruJumlahKelas = isset($guruJumlahKelas) ? $guruJumlahKelas : 0;
                        $disableFilterKelas = (isset($isGuru) && $isGuru && $guruJumlahKelas <= 1);
                        ?>
                        <select class="form-control select2" id="filterKelas" name="filterKelas" multiple data-placeholder="Pilih Kelas..." style="width: 100%;" <?= $disableFilterKelas ? 'disabled' : '' ?>>
                            <?php if (isset($dataKelas) && !empty($dataKelas)): ?>
                                <?php foreach ($dataKelas as $kelas): ?>
                                    <?php
                                    $isSelected = false;
                                    if (isset($currentIdKelas)) {
                                        if (is_array($currentIdKelas)) {
                                            $isSelected = in_array($kelas['IdKelas'], $currentIdKelas);
                                        } else {
                                            $isSelected = ($currentIdKelas == $kelas['IdKelas']);
                                        }
                                    }
                                    ?>
                                    <option value="<?= $kelas['IdKelas'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                        <?= $kelas['NamaKelas'] ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <small class="form-text text-muted">
                            <?php if (isset($isGuru) && $isGuru): ?>
                                <?php if ($guruJumlahKelas <= 1): ?>
                                    <i class="fas fa-lock"></i> Filter Kelas menampilkan kelas yang Anda ajar dan tidak dapat diubah.
                                <?php else: ?>
                                    <i class="fas fa-info-circle"></i> Pilih kelas yang ingin ditampilkan. Kosongkan untuk menampilkan semua kelas yang Anda ajar.
                                <?php endif; ?>
                            <?php else: ?>
                                <i class="fas fa-info-circle"></i> Klik untuk memilih multiple kelas dengan checkbox. Kosongkan untuk menampilkan semua kelas.
                            <?php endif; ?>
                        </small>
                        <?php if ($disableFilterKelas): ?>
                            <input type="hidden" name="filterKelas" value="">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="filterActive">Filter Status Active</label>
                        <?php
                        $activeValFilter = isset($currentFilterActive) ? (string)$currentFilterActive : '';
                        ?>
                        <select class="form-control custom-select" id="filterActive" name="filterActive" <?= (isset($isGuru) && $isGuru) ? 'disabled' : '' ?>>
                            <option value="" <?= ($activeValFilter === '') ? 'selected' : '' ?>>Semua Status Active</option>
                            <option value="1" <?= ($activeValFilter === '1') ? 'selected' : '' ?>>Aktif</option>
                            <option value="2" <?= ($activeValFilter === '2') ? 'selected' : '' ?>>Non-Aktif</option>
                        </select>
                        <?php if (isset($isGuru) && $isGuru): ?>
                            <small class="form-text text-muted">
                                <i class="fas fa-lock"></i> Guru hanya melihat santri aktif
                            </small>
                        <?php else: ?>
                            <small class="form-text text-muted">
                                <i class="fas fa-filter"></i> Saring berdasarkan status Active
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (isset($isAdmin) && $isAdmin): ?>
                    <div class="col-12 mt-1">
                        <div class="custom-control custom-switch custom-switch-off-secondary custom-switch-on-success">
                            <input type="checkbox" class="custom-control-input" id="filterAlumniAll" name="filterAlumniAll" <?= (isset($filterAlumniAll) && $filterAlumniAll) ? 'checked' : '' ?>>
                            <label class="custom-control-label font-weight-bold text-dark" for="filterAlumniAll" style="cursor: pointer;">
                                <i class="fas fa-graduation-cap text-success"></i> Tampilkan Seluruh Alumni (Semua Tahun Ajaran)
                            </label>
                            <small class="form-text text-muted d-block mt-1">
                                <i class="fas fa-info-circle"></i> Centang opsi ini untuk menampilkan data santri Alumni dari seluruh Tahun Ajaran (lintas angkatan).
                            </small>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <table id="tblAturSantri" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                            <th>Active</th>
                        <?php endif; ?>
                        <th>Verifikasi</th>
                        <th>Aksi</th>
                        <th>IdSantri</th>
                        <th>Nama</th>
                        <th>No. HP Ortu</th>
                        <?php if (in_groups('Admin')): ?>
                            <th>Kelurahan/Desa</th>
                            <th>TPQ</th>
                        <?php endif; ?>
                        <th>Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Tanggal Reg</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($dataSantri as $santri) : ?>
                        <tr>
                            <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                                <td data-order="<?= $santri['Active'] ?>">
                                    <?php if (in_groups('Admin')): ?>
                                        <!-- Admin bisa mengubah status santri (Aktif / Non-Aktif) -->
                                        <?php
                                        $statusText = ($santri['Active'] == 1) ? 'Aktif' : 'Non-Aktif';
                                        $statusClass = ($santri['Active'] == 1) ? 'btn-success' : 'btn-secondary';
                                        $statusIcon = ($santri['Active'] == 1) ? 'fa-check-circle' : 'fa-times-circle';
                                        ?>
                                        <button type="button" class="btn btn-sm <?= $statusClass ?>"
                                            id="statusBtn<?= $santri['id']; ?>"
                                            onclick="showStatusPopup(<?= $santri['id']; ?>, <?= $santri['Active']; ?>)"
                                            title="Klik untuk mengubah status">
                                            <i class="fas <?= $statusIcon ?>"></i> <?= $statusText ?>
                                        </button>
                                    <?php else: ?>
                                        <!-- Operator bisa mengubah status aktif / non-aktif dengan tombol konfirmasi yang aman -->
                                        <?php if ($santri['Active'] == 1): ?>
                                            <button type="button" class="btn btn-sm btn-success"
                                                id="statusBtn<?= $santri['id']; ?>"
                                                onclick="toggleStatusOperator(<?= $santri['id']; ?>, 1)"
                                                title="Klik untuk menonaktifkan santri">
                                                <i class="fas fa-check-circle"></i> Aktif
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-secondary"
                                                id="statusBtn<?= $santri['id']; ?>"
                                                onclick="toggleStatusOperator(<?= $santri['id']; ?>, 2)"
                                                title="Klik untuk mengaktifkan santri kembali">
                                                <i class="fas fa-times-circle"></i> Non-Aktif
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td data-order="<?= $santri['Status'] === 'Belum Diverifikasi' ? 1 : ($santri['Status'] === 'Sudah Diverifikasi' ? 2 : 3) ?>">
                                <select class="form-control form-control-sm status-select"
                                    onchange="updateVerifikasi(<?= $santri['id']; ?>, this.value)"
                                    data-original-status="<?= $santri['Status']; ?>">
                                    <option value="Belum Diverifikasi" class="bg-warning text-dark" <?= $santri['Status'] == "Belum Diverifikasi" ? 'selected' : ''; ?>>Belum Diverifikasi</option>
                                    <option value="Sudah Diverifikasi" class="bg-success text-white" <?= $santri['Status'] == "Sudah Diverifikasi" ? 'selected' : ''; ?>>Sudah Diverifikasi</option>
                                    <option value="Perlu Perbaikan" class="bg-danger text-white" <?= $santri['Status'] == "Perlu Perbaikan" ? 'selected' : ''; ?>>Perlu Perbaikan</option>
                                </select>
                            </td>
                            <td class="text-center">
                                <a href="javascript:void(0)" onclick="showEditOptions('<?= $santri['IdSantri']; ?>', '<?= addslashes($santri['NamaSantri']); ?>')" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i><span class="d-none d-md-inline">&nbsp;Edit</span>
                                </a>
                            </td>
                            <td>
                                <div><strong><?= $santri['IdSantri']; ?></strong></div>
                                <?php if (!empty($santri['NikSantri'])): ?>
                                    <small class="text-muted"><i class="far fa-id-card"></i> NIK: <?= $santri['NikSantri']; ?></small>
                                <?php endif; ?>
                            </td>
                            <td data-column="Nama"><?= ucwords(strtolower($santri['NamaSantri'])); ?></td>
                            <td>
                                <?php
                                $parentsHp = [];
                                if (!empty($santri['NoHpAyah'])) {
                                    $parentsHp['Ayah'] = $santri['NoHpAyah'];
                                }
                                if (!empty($santri['NoHpIbu'])) {
                                    $parentsHp['Ibu'] = $santri['NoHpIbu'];
                                }
                                if (!empty($santri['NoHpWali'])) {
                                    $parentsHp['Wali'] = $santri['NoHpWali'];
                                }

                                if (!empty($parentsHp)) {
                                    $hpLinks = [];
                                    foreach ($parentsHp as $label => $noHp) {
                                        $cleanHp = preg_replace('/[^0-9]/', '', $noHp);
                                        if (strpos($cleanHp, '0') === 0) {
                                            $cleanHp = '62' . substr($cleanHp, 1);
                                        } elseif (strpos($cleanHp, '62') !== 0) {
                                            if (strpos($cleanHp, '8') === 0) {
                                                $cleanHp = '62' . $cleanHp;
                                            }
                                        }
                                        $hpLinks[] = '<strong>' . $label . ':</strong> <a href="https://wa.me/' . $cleanHp . '" target="_blank" class="text-success" title="Hubungi via WhatsApp"><i class="fab fa-whatsapp"></i> ' . esc($noHp) . '</a>';
                                    }
                                    echo implode('<br>', $hpLinks);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <?php if (in_groups('Admin')): ?>
                                <td><?= ucwords(strtolower($santri['KelurahanDesa'])); ?></td>
                                <td><?= preg_replace_callback('/\b(al|el|ad)-(\w+)/i', function ($matches) {
                                        return ucfirst(strtolower($matches[1])) . '-' . ucfirst($matches[2]);
                                    }, ucwords(strtolower($santri['NamaTpq']))); ?></td>
                            <?php endif; ?>
                            <td><?= $santri['NamaKelas']; ?></td>
                            <td><?= isset($santri['IdTahunAjaran']) ? convertTahunAjaran($santri['IdTahunAjaran']) : '-'; ?></td>
                            <td><?= date('d-m-Y H:i:s', strtotime($santri['updated_at'])); ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
                <tfoot>
                    <tr>
                        <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                            <th>Active</th>
                        <?php endif; ?>
                        <th>Verifikasi</th>
                        <th>Aksi</th>
                        <th>IdSantri</th>
                        <th>Nama</th>
                        <th>No. HP Ortu</th>
                        <?php if (in_groups('Admin')): ?>
                            <th>Kelurahan/Desa</th>
                            <th>TPQ</th>
                        <?php endif; ?>
                        <th>Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Tanggal Reg</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-footer">
        </div>
    </div>
    <!-- /.card -->
</div>

<!-- buatkan modal untuk view detail santri-->

<!-- Modal Detail Santri -->
<div class="modal fade" id="detailSantriModal" tabindex="-1" role="dialog" aria-labelledby="detailSantriModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailSantriModalLabel">Detail Santri</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs" id="detailSantriTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="data-santri-tab" data-toggle="tab" href="#data-santri" role="tab">
                            <i class="fas fa-user"></i> Data Santri
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="data-ortu-tab" data-toggle="tab" href="#data-ortu" role="tab">
                            <i class="fas fa-users"></i> Data Orang Tua
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="data-alamat-tab" data-toggle="tab" href="#data-alamat" role="tab">
                            <i class="fas fa-map-marker-alt"></i> Data Alamat
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="lampiran-tab" data-toggle="tab" href="#lampiran" role="tab">
                            <i class="fas fa-file"></i> Lampiran
                        </a>
                    </li>
                </ul>

                <div class="tab-content mt-3" id="detailSantriTabContent">
                    <!-- Tab Data Santri -->
                    <div class="tab-pane fade show active" id="data-santri" role="tabpanel">
                        <div class="row">
                            <div class="col-md-4 text-center mb-3">
                                <img id="modalPhotoProfil" src="" alt="Foto Profil" class="img-fluid rounded" style="max-width: 200px;">
                            </div>
                            <div class="col-md-8">
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="30%">ID Santri</td>
                                        <td width="5%">:</td>
                                        <td id="modalIdSantri" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Nama TPQ</td>
                                        <td>:</td>
                                        <td id="modalNamaTpq" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Kelas</td>
                                        <td>:</td>
                                        <td id="modalKelas" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>NIS</td>
                                        <td>:</td>
                                        <td id="modalNIS" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>NIK Santri</td>
                                        <td>:</td>
                                        <td id="modalNikSantri" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>ID Kartu Keluarga</td>
                                        <td>:</td>
                                        <td id="modalIdKartuKeluarga" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Nama Santri</td>
                                        <td>:</td>
                                        <td id="modalNamaSantri" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Jenis Kelamin</td>
                                        <td>:</td>
                                        <td id="modalJenisKelamin" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Tempat, Tanggal Lahir</td>
                                        <td>:</td>
                                        <td id="modalTempatTanggalLahir" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>No HP | Email</td>
                                        <td>:</td>
                                        <td id="modalNoHp" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Jumlah Saudara & Anak Ke</td>
                                        <td>:</td>
                                        <td id="modalJumlahSaudaraAnakKe" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Cita-cita</td>
                                        <td>:</td>
                                        <td id="modalCitaCita" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Hobi</td>
                                        <td>:</td>
                                        <td id="modalHobi" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Kebutuhan Khusus</td>
                                        <td>:</td>
                                        <td id="modalKebutuhanKhusus" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Kebutuhan Disabilitas</td>
                                        <td>:</td>
                                        <td id="modalKebutuhanDisabilitas" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Yang Biaya Sekolah</td>
                                        <td>:</td>
                                        <td id="modalYangBiayaSekolah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Nama Kepala Keluarga</td>
                                        <td>:</td>
                                        <td id="modalNamaKepalaKeluarga" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Status</td>
                                        <td>:</td>
                                        <td id="modalStatus">
                                            <select class="form-control form-control-sm status-select">
                                                <option value="Belum Diverifikasi" class="bg-warning text-dark">Belum Diverifikasi</option>
                                                <option value="Sudah Diverifikasi" class="bg-success text-white">Sudah Diverifikasi</option>
                                                <option value="Perlu Perbaikan" class="bg-danger text-white">Perlu Perbaikan</option>
                                            </select>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Tab Data Orang Tua -->
                    <div class="tab-pane fade" id="data-ortu" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="font-weight-bold mb-3">Data Ayah</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%">Nama Ayah</td>
                                        <td width="5%">:</td>
                                        <td id="modalNamaAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Status</td>
                                        <td>:</td>
                                        <td id="modalStatusAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <!-- Data tambahan yang hanya muncul jika Status "Masih Hidup" -->
                                    <tr class="data-ayah-hidup" style="display: none;">
                                        <td>NIK</td>
                                        <td>:</td>
                                        <td id="modalNikAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ayah-hidup" style="display: none;">
                                        <td>Tempat, Tanggal Lahir</td>
                                        <td>:</td>
                                        <td id="modalTempatTanggalLahirAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ayah-hidup" style="display: none;">
                                        <td>Pendidikan Terakhir</td>
                                        <td>:</td>
                                        <td id="modalPendidikanTerakhirAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ayah-hidup" style="display: none;">
                                        <td>Pekerjaan</td>
                                        <td>:</td>
                                        <td id="modalPekerjaanAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ayah-hidup" style="display: none;">
                                        <td>Penghasilan</td>
                                        <td>:</td>
                                        <td id="modalPenghasilanAyah" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ayah-hidup" style="display: none;">
                                        <td>No. HP</td>
                                        <td>:</td>
                                        <td id="modalNoHpAyah" style="font-weight: bold;"></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="font-weight-bold mb-3">Data Ibu</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="40%">Nama Ibu</td>
                                        <td width="5%">:</td>
                                        <td id="modalNamaIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr>
                                        <td>Status</td>
                                        <td>:</td>
                                        <td id="modalStatusIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <!-- Data tambahan yang hanya muncul jika Status "Masih Hidup" -->
                                    <tr class="data-ibu-hidup" style="display: none;">
                                        <td>NIK</td>
                                        <td>:</td>
                                        <td id="modalNikIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ibu-hidup" style="display: none;">
                                        <td>Tempat, Tanggal Lahir</td>
                                        <td>:</td>
                                        <td id="modalTempatTanggalLahirIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ibu-hidup" style="display: none;">
                                        <td>Pendidikan Terakhir</td>
                                        <td>:</td>
                                        <td id="modalPendidikanTerakhirIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ibu-hidup" style="display: none;">
                                        <td>Pekerjaan</td>
                                        <td>:</td>
                                        <td id="modalPekerjaanIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ibu-hidup" style="display: none;">
                                        <td>Penghasilan</td>
                                        <td>:</td>
                                        <td id="modalPenghasilanIbu" style="font-weight: bold;"></td>
                                    </tr>
                                    <tr class="data-ibu-hidup" style="display: none;">
                                        <td>No. HP</td>
                                        <td>:</td>
                                        <td id="modalNoHpIbu" style="font-weight: bold;"></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Tab Data Alamat -->
                    <div class="tab-pane fade" id="data-alamat" role="tabpanel">
                        <table class="table table-borderless">
                            <tr>
                                <td width="30%">Alamat</td>
                                <td width="5%">:</td>
                                <td id="modalAlamat" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>RT/RW</td>
                                <td>:</td>
                                <td><span id="modalRT" style="font-weight: bold;"></span>/<span id="modalRW" style="font-weight: bold;"></span></td>
                            </tr>
                            <tr>
                                <td>Kelurahan/Desa</td>
                                <td>:</td>
                                <td id="modalKelurahanDesa" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Kecamatan</td>
                                <td>:</td>
                                <td id="modalKecamatan" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Kabupaten/Kota</td>
                                <td>:</td>
                                <td id="modalKabupatenKota" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Provinsi</td>
                                <td>:</td>
                                <td id="modalProvinsi" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Jarak Tempuh ke TPQ</td>
                                <td>:</td>
                                <td id="modalJarakTempuh" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Transportasi ke TPQ</td>
                                <td>:</td>
                                <td id="modalTransportasi" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Waktu Tempuh ke TPQ</td>
                                <td>:</td>
                                <td id="modalWaktuTempuh" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td>Titik Koordinat</td>
                                <td>:</td>
                                <td id="modalTitikKoordinat" style="font-weight: bold;"></td>
                            </tr>
                        </table>
                    </div>
                    <!-- tab untuk lampiran -->
                    <div class="tab-pane fade" id="lampiran" role="tabpanel">
                        <h1>Lampiran</h1>
                        <table class="table table-borderless">
                            <tr>
                                <td width="30%">Kartu Keluarga Santri</td>
                                <td width="5%">:</td>
                                <td id="modalLampiranKkSantri" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td width="30%">Kartu Keluarga Ayah</td>
                                <td width="5%">:</td>
                                <td id="modalLampiranKkAyah" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td width="30%">Kartu Keluarga Ibu</td>
                                <td width="5%">:</td>
                                <td id="modalLampiranKkIbu" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td width="30%">Lampiran KIP</td>
                                <td width="5%">:</td>
                                <td id="modalLampiranKIP" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td width="30%">Lampiran PKH</td>
                                <td width="5%">:</td>
                                <td id="modalLampiranPKH" style="font-weight: bold;"></td>
                            </tr>
                            <tr>
                                <td width="30%">Lampiran KKS</td>
                                <td width="5%">:</td>
                                <td id="modalLampiranKKS" style="font-weight: bold;"></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pilihan Edit Santri -->
<div class="modal fade" id="editOptionsModal" tabindex="-1" role="dialog" aria-labelledby="editOptionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editOptionsModalLabel">Pilih Aksi</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-4">Pilih aksi yang ingin dilakukan untuk santri:</p>
                <div class="row">
                    <div class="col-12 mb-3">
                        <button type="button" class="btn btn-info btn-lg btn-block" onclick="showDetailSantriFromModal()">
                            <i class="fas fa-eye"></i> Lihat Detail Santri
                        </button>
                    </div>
                    <div class="col-12 mb-3">
                        <button type="button" class="btn btn-primary btn-lg btn-block" onclick="editSantriData()">
                            <i class="fas fa-user-edit"></i> Edit Data Santri
                        </button>
                    </div>
                    <div class="col-12 mb-3">
                        <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                            <button type="button" class="btn btn-warning btn-lg btn-block" onclick="ubahKelasSantri()">
                                <i class="fas fa-graduation-cap"></i> Ubah Kelas Santri
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-warning btn-lg btn-block" disabled title="Hanya Admin dan Operator yang dapat mengubah kelas santri">
                                <i class="fas fa-graduation-cap"></i> Ubah Kelas Santri
                                <small class="d-block text-muted">(Hanya Admin/Operator)</small>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 mb-3">
                        <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                            <button type="button" class="btn btn-info btn-lg btn-block" onclick="ubahTpqSantri()">
                                <i class="fas fa-school"></i> Ubah TPQ (Pindah Sekolah) Santri
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-info btn-lg btn-block" disabled title="Hanya Admin dan Operator yang dapat mengubah TPQ santri">
                                <i class="fas fa-school"></i> Ubah TPQ (Pindah Sekolah) Santri
                                <small class="d-block text-muted">(Hanya Admin/Operator)</small>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 mb-3">
                        <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                            <button type="button" class="btn btn-danger btn-lg btn-block" onclick="deleteSantriFromModal()">
                                <i class="fas fa-trash"></i> Hapus Data Santri
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-danger btn-lg btn-block" disabled title="Hanya Admin dan Operator yang dapat menghapus santri">
                                <i class="fas fa-trash"></i> Hapus Data Santri
                                <small class="d-block text-muted">(Hanya Admin/Operator)</small>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal View Photo Profil -->
<div class="modal fade" id="modalViewPhotoProfil" tabindex="-1" role="dialog" aria-labelledby="modalViewPhotoProfilLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalViewPhotoProfilLabel">
                    <i class="fas fa-image"></i> Foto Profil Santri
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12 text-center mb-3">
                        <h6 id="viewPhotoSantriName" class="mb-3"></h6>
                        <img id="viewPhotoProfilImage" src="" alt="Foto Profil"
                            class="img-thumbnail mx-auto d-block"
                            style="max-width: 100%; max-width: 300px; height: auto; min-height: 400px; object-fit: cover;">
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Tutup
                </button>
                <button type="button" class="btn btn-warning" id="btnEditPhotoFromView" style="display: none;">
                    <i class="fas fa-edit"></i> Edit Foto
                </button>
                <button type="button" class="btn btn-primary" id="btnUploadNewPhoto">
                    <i class="fas fa-upload"></i> Upload Foto Baru
                </button>
                <button type="button" class="btn btn-success" id="btnTakeNewPhoto">
                    <i class="fas fa-camera"></i> Ambil Foto
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Photo Profil -->
<div class="modal fade" id="modalUpdatePhotoProfil" tabindex="-1" role="dialog" aria-labelledby="modalUpdatePhotoProfilLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalUpdatePhotoProfilLabel">
                    <i class="fas fa-camera"></i> Update Foto Profil Santri
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12 text-center mb-3">
                        <p class="text-muted">Pilih metode untuk update foto profil:</p>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-primary" onclick="document.getElementById('inputPhotoUpdate').click()">
                                <i class="fas fa-upload"></i> Upload Foto
                            </button>
                            <button type="button" class="btn btn-success" onclick="openCameraUpdate()">
                                <i class="fas fa-camera"></i> Ambil Foto
                            </button>
                        </div>
                        <input type="file" id="inputPhotoUpdate" accept=".jpg,.jpeg,.png,image/*" style="display: none;" onchange="previewPhotoUpdate(this)">
                        <input type="hidden" id="updatePhotoIdSantri" value="">
                        <input type="hidden" id="updatePhotoIdSantriBaru" value="">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Batal
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crop Photo Profil Update -->
<div class="modal fade" id="modalCropPhotoProfilUpdate" tabindex="-1" role="dialog" aria-labelledby="modalCropPhotoProfilUpdateLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title" id="modalCropPhotoProfilUpdateLabel">
                    <i class="fas fa-crop mr-1"></i> Studio Pas Foto Profil Santri (Rasio 3x4)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 mb-3" role="alert">
                    <h6 class="alert-heading mb-1" style="cursor: pointer;" data-toggle="collapse" data-target="#petunjukCropProfilUpdate" aria-expanded="false" aria-controls="petunjukCropProfilUpdate">
                        <i class="fas fa-info-circle"></i> Petunjuk Studio Pas Foto 3x4
                        <i class="fas fa-chevron-down float-right" id="iconPetunjukCropProfilUpdate"></i>
                    </h6>
                    <div class="collapse" id="petunjukCropProfilUpdate">
                        <ul class="mb-0 mt-2">
                            <li><strong>Geser dan sesuaikan posisi foto</strong> dengan mengklik dan menyeret area crop atau gunakan tombol kontrol di bawah</li>
                            <li><strong>Zoom in/out</strong> dengan scroll mouse, pinch gesture di HP, atau tombol zoom</li>
                            <li><strong>Ganti Background &amp; Atur Cahaya</strong> di panel kanan untuk membuat pas foto merah/biru dan mencerahkan wajah</li>
                        </ul>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-7 mb-3 mb-lg-0">
                        <div class="img-container-crop" style="min-height: 340px; max-height: 460px;">
                            <img id="imageToCropProfilUpdate" src="" alt="Foto untuk di-crop" style="max-width: 100%; display: block;">
                        </div>
                        <div class="text-center mt-2">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Kontrol Crop">
                                <button type="button" class="btn btn-outline-primary" id="btnZoomInUpdate" title="Zoom In">
                                    <i class="fas fa-search-plus"></i> Zoom In
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnZoomOutUpdate" title="Zoom Out">
                                    <i class="fas fa-search-minus"></i> Zoom Out
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnMoveUpdate" title="Geser Foto">
                                    <i class="fas fa-arrows-alt"></i> Geser
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="btnResetUpdate" title="Reset">
                                    <i class="fas fa-redo"></i> Reset Crop
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div id="pasFotoStudioAturSantri" class="h-100"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnCropPhotoProfilUpdate">
                    <i class="fas fa-check"></i> Simpan Foto
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Style untuk checkbox yang lebih besar */
    input[type="checkbox"] {
        width: 30px;
        height: 30px;
        cursor: pointer;
    }

    /* Style untuk hover effect */
    input[type="checkbox"]:hover {
        transform: scale(1.1);
        transition: transform 0.2s;
    }

    /* Style untuk crop modal */
    .img-container-crop {
        width: 100%;
        min-height: 400px;
        max-height: 500px;
        background-color: #f4f4f4;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .img-container-crop>img {
        max-width: 100%;
        max-height: 100%;
    }

    /* Ensure cropper elements are visible and correctly positioned */
    .cropper-wrap-box,
    .cropper-canvas,
    .cropper-drag-box,
    .cropper-crop-box,
    .cropper-modal {
        direction: ltr !important;
    }

    /* Modal studio styling & mobile split-pane dikelola otomatis oleh PasFotoEditor.mountStudio */
</style>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<!-- Image Upload Helper -->
<script src="<?= base_url('helpers/js/image-upload-helper.js') ?>"></script>
<script src="<?= base_url('helpers/js/pas-foto-editor.js') ?>"></script>
<style>
    /* Styling untuk status badge dan form switch */
    .badge {
        font-size: 0.75rem;
        padding: 0.375rem 0.75rem;
    }

    .badge i {
        margin-right: 0.25rem;
    }

    .form-check-input:checked {
        background-color: #28a745;
        border-color: #28a745;
    }

    .form-check-input:focus {
        box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
    }

    .form-check-label small {
        font-size: 0.75rem;
        margin-left: 0.5rem;
    }

    /* Styling untuk Select2 dengan checkbox */
    .select2-container--bootstrap4 .select2-results__option {
        padding-left: 10px;
    }

    .select2-container--bootstrap4 .select2-results__option::before {
        content: '';
        display: inline-block;
        width: 18px;
        height: 18px;
        border: 2px solid #6c757d;
        border-radius: 3px;
        margin-right: 10px;
        vertical-align: middle;
        background-color: #fff;
        position: relative;
        top: -1px;
    }

    .select2-container--bootstrap4 .select2-results__option[aria-selected="true"]::before {
        background-color: #007bff;
        border-color: #007bff;
        content: '\2713';
        color: #fff;
        text-align: center;
        line-height: 14px;
        font-size: 12px;
        font-weight: bold;
    }

    .select2-container--bootstrap4 .select2-results__option--highlighted[aria-selected] {
        background-color: #e9ecef;
    }

    .select2-container--bootstrap4 .select2-results__option--highlighted[aria-selected="true"] {
        background-color: #007bff;
        color: #fff;
    }

    .select2-container--bootstrap4 .select2-results__option--highlighted[aria-selected="true"]::before {
        background-color: #fff;
        border-color: #fff;
        color: #007bff;
    }

    /* Styling untuk button disabled */
    .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        position: relative;
    }

    .btn:disabled:hover {
        opacity: 0.6;
    }

    .btn:disabled .fas {
        opacity: 0.5;
    }

    .btn:disabled small {
        font-size: 0.75rem;
        font-weight: normal;
        margin-top: 2px;
    }

    /* Tooltip untuk button disabled */
    .btn:disabled[title]:hover::after {
        content: attr(title);
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        background-color: #333;
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        white-space: nowrap;
        z-index: 1000;
        margin-bottom: 5px;
    }

    .btn:disabled[title]:hover::before {
        content: '';
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        border: 5px solid transparent;
        border-top-color: #333;
        z-index: 1000;
        margin-bottom: -5px;
    }
</style>
<script>
    /*=== Modal Delete santri (dengan Cek Relasi Aman / Danger) ===*/
    function executeDeleteSantriPermanent(IdSantri) {
        Swal.fire({
            title: 'Menghapus...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('<?= base_url('backend/santri/deleteSantriBaru/') ?>' + encodeURIComponent(IdSantri), {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: data.message || 'Data santri berhasil dihapus.',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Gagal menghapus data santri.');
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat menghapus data.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    function executeNonaktifkanSantri(IdSantri) {
        Swal.fire({
            title: 'Menonaktifkan Santri...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('<?= base_url('backend/santri/nonaktifkan/') ?>' + encodeURIComponent(IdSantri), {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Santri Dinonaktifkan!',
                        text: data.message || 'Status santri berhasil dinonaktifkan. Data histori tetap aman.',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Gagal menonaktifkan santri.');
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat menonaktifkan santri.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    function openDeleteSantriSafetyPopup(IdSantri, namaSantri, useConfirmPageForAdmin) {
        Swal.fire({
            title: 'Memeriksa Keterkaitan Data...',
            text: 'Mengecek penggunaan ID Santri pada tabel histori lainnya.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('<?= base_url('backend/santri/check-delete-safety/') ?>' + encodeURIComponent(IdSantri), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(res => {
                if (!res.success) {
                    throw new Error(res.message || 'Gagal memeriksa keterkaitan data santri.');
                }

                const escHtml = (s) => $('<div>').text(String(s ?? '')).html();
                const displayNama = res.santri?.Nama || namaSantri || 'Santri';
                const isNonAktif = !!res.santri?.isNonAktif;
                const related = Array.isArray(res.relatedTables) ? res.relatedTables : [];

                if (res.isSafe) {
                    Swal.fire({
                        title: 'Konfirmasi Hapus Data Santri',
                        icon: 'success',
                        html: `
                            <div class="mb-2">
                                <span class="badge badge-success px-3 py-1" style="font-size: 0.9rem;">
                                    <i class="fas fa-shield-alt mr-1"></i> STATUS: AMAN DIHAPUS
                                </span>
                            </div>
                            <p class="mb-2">
                                Santri <strong>${escHtml(displayNama)}</strong> (ID: <code>${escHtml(IdSantri)}</code>) belum memiliki keterkaitan data pada tabel histori lainnya (<strong>0 relasi</strong>).
                            </p>
                            <div class="alert alert-light border text-left small mb-0">
                                <i class="fas fa-info-circle text-success mr-1"></i>
                                Penghapusan permanen <strong>aman dilakukan</strong> karena belum ada histori kelas, nilai, absensi, iuran, tabungan, maupun ujian.
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus Permanen',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            executeDeleteSantriPermanent(IdSantri);
                        }
                    });
                    return;
                }

                let listHtml = '<ul class="list-group list-group-flush text-left small border rounded mb-2" style="max-height: 170px; overflow-y: auto;">';
                related.forEach(item => {
                    listHtml += `<li class="list-group-item py-1 px-2 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-database text-danger mr-1"></i> ${escHtml(item.label)}</span>
                        <span class="badge badge-danger badge-pill">${escHtml(item.count)} data</span>
                    </li>`;
                });
                listHtml += '</ul>';

                if (!res.isAdmin) {
                    Swal.fire({
                        title: 'Penghapusan Permanen Diblokir',
                        icon: 'error',
                        width: 560,
                        html: `
                            <div class="mb-2">
                                <span class="badge badge-danger px-3 py-1" style="font-size: 0.9rem;">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> STATUS: DANGER (BERISIKO HILANG HISTORI)
                                </span>
                            </div>
                            <p class="small mb-2">
                                Santri <strong>${escHtml(displayNama)}</strong> (ID: <code>${escHtml(IdSantri)}</code>) sudah digunakan pada
                                <strong>${escHtml(res.totalRelated)} data</strong> di <strong>${related.length} tabel histori</strong>:
                            </p>
                            ${listHtml}
                            <div class="alert alert-warning text-left small mb-0">
                                <strong>Informasi untuk Admin Lembaga:</strong><br>
                                Untuk mencegah hilangnya data histori, akun Lembaga <strong>tidak diizinkan menghapus permanen</strong> santri yang sudah memiliki riwayat data.
                                ${!isNonAktif
                                    ? 'Silakan gunakan opsi <strong>Nonaktifkan Santri</strong> di bawah ini, atau hubungi <strong>Admin Utama</strong> jika memang perlu dihapus permanen.'
                                    : 'Santri ini sudah berstatus <strong>Non-Aktif / Alumni</strong>. Hubungi <strong>Admin Utama</strong> jika memang perlu dihapus permanen.'}
                            </div>
                        `,
                        showConfirmButton: !isNonAktif,
                        confirmButtonColor: '#f39c12',
                        confirmButtonText: '<i class="fas fa-user-slash mr-1"></i> Nonaktifkan Santri',
                        showCancelButton: true,
                        cancelButtonColor: '#6c757d',
                        cancelButtonText: !isNonAktif ? 'Batal' : 'Tutup'
                    }).then((result) => {
                        if (result.isConfirmed && !isNonAktif) {
                            executeNonaktifkanSantri(IdSantri);
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Peringatan Hapus Santri (Admin)',
                        icon: 'warning',
                        width: 560,
                        html: `
                            <div class="mb-2">
                                <span class="badge badge-danger px-3 py-1" style="font-size: 0.9rem;">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> STATUS: DANGER (${escHtml(res.totalRelated)} DATA TERKAIT)
                                </span>
                            </div>
                            <p class="small mb-2">
                                Santri <strong>${escHtml(displayNama)}</strong> (ID: <code>${escHtml(IdSantri)}</code>) masih tercatat pada
                                <strong>${related.length} tabel histori</strong> berikut:
                            </p>
                            ${listHtml}
                            <div class="alert alert-danger text-left small mb-0">
                                Menghapus permanen akan memengaruhi riwayat data di atas. Disarankan memilih <strong>Nonaktifkan Saja</strong> kecuali benar-benar diperlukan.
                            </div>
                        `,
                        showCancelButton: true,
                        showDenyButton: !isNonAktif,
                        confirmButtonColor: '#d33',
                        denyButtonColor: '#f39c12',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: useConfirmPageForAdmin ? '<i class="fas fa-arrow-right mr-1"></i> Lanjut Halaman Hapus' : '<i class="fas fa-trash mr-1"></i> Tetap Hapus Permanen',
                        denyButtonText: '<i class="fas fa-user-slash mr-1"></i> Nonaktifkan Saja',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            if (useConfirmPageForAdmin) {
                                window.location.href = '<?= base_url('backend/santri/konfirmasiDeleteSantri/') ?>' + encodeURIComponent(IdSantri);
                            } else {
                                executeDeleteSantriPermanent(IdSantri);
                            }
                        } else if (result.isDenied) {
                            executeNonaktifkanSantri(IdSantri);
                        }
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat memeriksa data santri.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    function deleteSantri(IdSantri) {
        let namaSantri = selectedSantriName || 'Santri';
        if (typeof event !== 'undefined' && event.target) {
            const row = event.target.closest('tr');
            if (row) {
                const namaElement = row.querySelector('td[data-column="Nama"]');
                if (namaElement) {
                    namaSantri = namaElement.innerText;
                }
            }
        }
        openDeleteSantriSafetyPopup(IdSantri, namaSantri, false);
    }

    // Fungsi untuk Admin - menampilkan popup pilihan status
    function showStatusPopup(id, currentStatus) {
        const row = document.querySelector(`#statusBtn${id}`).closest('tr');
        const namaSantri = row.querySelector('td[data-column="Nama"]').innerText;
        const td = document.querySelector(`#statusBtn${id}`).closest('td');

        // Tentukan status saat ini
        const currentStatusText = (currentStatus == 1) ? 'Aktif' : 'Non-Aktif';

        Swal.fire({
            title: 'Pilih Status Santri',
            html: `
                <div class="text-left">
                    <p><strong>Nama Santri:</strong> ${namaSantri}</p>
                    <p><strong>Status Saat Ini:</strong> ${currentStatusText}</p>
                    <hr>
                    <p class="mb-3">Pilih status baru:</p>
                    <div class="form-group text-left">
                        <button type="button" class="btn btn-success btn-block mb-2" onclick="selectStatus(${id}, 1, 'Aktif')">
                            <i class="fas fa-check-circle"></i> Aktif (1)
                        </button>
                        <button type="button" class="btn btn-secondary btn-block mb-2" onclick="selectStatus(${id}, 2, 'Non-Aktif')">
                            <i class="fas fa-times-circle"></i> Non-Aktif (2)
                        </button>
                    </div>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            cancelButtonText: 'Batal',
            showConfirmButton: false,
            allowOutsideClick: true
        });
    }

    // Fungsi untuk memproses pemilihan status (harus global untuk bisa dipanggil dari SweetAlert)
    window.selectStatus = function(id, status, statusText) {
        Swal.close();

        const row = document.querySelector(`#statusBtn${id}`).closest('tr');
        const namaSantri = row.querySelector('td[data-column="Nama"]').innerText;

        Swal.fire({
            title: 'Konfirmasi Perubahan',
            html: `Anda akan mengubah status santri:<br>
                  <strong>${namaSantri}</strong><br><br>
                  Menjadi: <strong>${statusText}</strong>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, update!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memperbarui Status...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                fetch('<?= site_url('backend/santri/updateStatusActive'); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            id: id,
                            active: status
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Update tampilan button
                            const btn = document.getElementById('statusBtn' + id);
                            const td = btn.closest('td');

                            // Update button style
                            if (status == 1) {
                                btn.className = 'btn btn-sm btn-success';
                                btn.innerHTML = '<i class="fas fa-check-circle"></i> Aktif';
                            } else if (status == 2) {
                                btn.className = 'btn btn-sm btn-secondary';
                                btn.innerHTML = '<i class="fas fa-times-circle"></i> Non-Aktif';
                            }

                            // Update data-order untuk sorting
                            td.setAttribute('data-order', status);

                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success',
                                showConfirmButton: false,
                                timer: 1500
                            });
                        } else {
                            throw new Error(data.message);
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Gagal!',
                            text: error.message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    });
            }
        });
    }

    // Fungsi untuk Operator - toggle status aktif/non-aktif aman dengan tombol konfirmasi
    function toggleStatusOperator(id, currentActive) {
        const btn = document.getElementById('statusBtn' + id);
        const td = btn.closest('td');
        const row = btn.closest('tr');
        const namaSantri = row.querySelector('td[data-column="Nama"]').innerText;

        const targetActive = currentActive === 1 ? 2 : 1;
        const actionText = currentActive === 1 ? 'menonaktifkan' : 'mengaktifkan kembali';
        const confirmBtnText = currentActive === 1 ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';
        const confirmBtnColor = currentActive === 1 ? '#d33' : '#28a745';
        const noteText = currentActive === 1 
            ? '<br><small class="text-danger mt-2 d-block"><i class="fas fa-exclamation-triangle"></i> Santri non-aktif tidak akan muncul di daftar absensi dan profil santri aktif.</small>' 
            : '<br><small class="text-success mt-2 d-block"><i class="fas fa-check-circle"></i> Santri akan kembali muncul aktif di kelas dan absensi tahun ajaran berjalan.</small>';

        Swal.fire({
            title: 'Konfirmasi Status Santri',
            html: `Apakah Anda yakin ingin <strong>${actionText}</strong> santri:<br><strong>${namaSantri}</strong>?${noteText}`,
            icon: currentActive === 1 ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: confirmBtnColor,
            cancelButtonColor: '#6c757d',
            confirmButtonText: confirmBtnText,
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memperbarui Status...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                fetch('<?= site_url('backend/santri/updateStatusActive'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        id: id,
                        active: targetActive
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        td.setAttribute('data-order', targetActive);
                        if (targetActive === 1) {
                            btn.className = 'btn btn-sm btn-success';
                            btn.innerHTML = '<i class="fas fa-check-circle"></i> Aktif';
                            btn.title = 'Klik untuk menonaktifkan santri';
                            btn.setAttribute('onclick', `toggleStatusOperator(${id}, 1)`);
                        } else {
                            btn.className = 'btn btn-sm btn-secondary';
                            btn.innerHTML = '<i class="fas fa-times-circle"></i> Non-Aktif';
                            btn.title = 'Klik untuk mengaktifkan santri kembali';
                            btn.setAttribute('onclick', `toggleStatusOperator(${id}, 2)`);
                        }

                        Swal.fire({
                            title: 'Berhasil!',
                            text: data.message,
                            icon: 'success',
                            showConfirmButton: false,
                            timer: 1200
                        });
                    } else {
                        throw new Error(data.message);
                    }
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Gagal!',
                        text: error.message,
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                });
            }
        });
    }

    // Tambahkan style untuk status select
    document.addEventListener('DOMContentLoaded', function() {
        const statusSelects = document.querySelectorAll('.status-select');
        statusSelects.forEach(select => {
            // Set warna awal berdasarkan nilai yang dipilih
            updateSelectColor(select);

            // Tambahkan event listener untuk perubahan
            select.addEventListener('change', function() {
                updateSelectColor(this);
            });
        });

        // Tambahkan event listener untuk DataTable page change
        $('#tblAturSantri').on('page.dt', function() {
            setTimeout(function() {
                const statusSelects = document.querySelectorAll('.status-select');
                statusSelects.forEach(select => {
                    updateSelectColor(select);
                });
            }, 100);
        });

        // Tambahkan event listener untuk DataTable draw
        $('#tblAturSantri').on('draw.dt', function() {
            const statusSelects = document.querySelectorAll('.status-select');
            statusSelects.forEach(select => {
                updateSelectColor(select);
            });
        });
    });

    function updateSelectColor(select) {
        const selectedOption = select.options[select.selectedIndex];
        const selectedClasses = selectedOption.className.split(' ');

        // Hapus semua kelas warna
        select.classList.remove('bg-warning', 'bg-success', 'bg-danger', 'text-dark', 'text-white');

        // Tambahkan kelas warna yang sesuai
        selectedClasses.forEach(className => {
            if (className.startsWith('bg-') || className.startsWith('text-')) {
                select.classList.add(className);
            }
        });

        // Tambahkan style langsung ke elemen untuk memastikan konsistensi
        if (selectedOption.value === 'Belum Diverifikasi') {
            select.style.backgroundColor = '#ffc107';
            select.style.color = '#000';
        } else if (selectedOption.value === 'Sudah Diverifikasi') {
            select.style.backgroundColor = '#28a745';
            select.style.color = '#fff';
        } else if (selectedOption.value === 'Perlu Perbaikan') {
            select.style.backgroundColor = '#dc3545';
            select.style.color = '#fff';
        }
    }

    function updateVerifikasi(id, status) {
        const select = document.querySelector(`select[onchange="updateVerifikasi(${id}, this.value)"]`);
        const td = select.closest('td');
        let orderValue = 1;
        if (status === 'Sudah Diverifikasi') orderValue = 2;
        else if (status === 'Perlu Perbaikan') orderValue = 3;
        td.setAttribute('data-order', orderValue);
        const originalStatus = select.getAttribute('data-original-status');
        const originalOption = Array.from(select.options).find(opt => opt.value === originalStatus);

        // Ambil data dari row yang dipilih
        const row = select.closest('tr');
        const namaSantri = row.querySelector('td[data-column="Nama"]').innerText;

        Swal.fire({
            title: 'Apakah Anda yakin?',
            html: `Anda akan mengubah status verifikasi santri:<br>
                  <strong>${namaSantri}</strong><br>
                  Menjadi: <strong>${status}</strong>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, update!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memperbarui Status...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                fetch('<?= site_url('backend/santri/updateVerifikasi'); ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            id: id,
                            status: status
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Update nilai asli setelah berhasil
                            select.setAttribute('data-original-status', status);
                            // Update tampilan select
                            updateSelectColor(select);

                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success',
                                showConfirmButton: false,
                                timer: 1000
                            });
                        } else {
                            throw new Error(data.message);
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Gagal!',
                            text: error.message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                        // Kembalikan ke nilai asli jika gagal
                        select.value = originalStatus;
                        updateSelectColor(select);
                    });
            } else {
                // Kembalikan ke nilai asli jika dibatalkan
                select.value = originalStatus;
                updateSelectColor(select);
                // Reset event untuk mencegah loop
                select.blur();
            }
        }).catch(() => {
            // Kembalikan ke nilai asli jika terjadi error pada SweetAlert
            select.value = originalStatus;
            updateSelectColor(select);
            select.blur();
        });
    }

    /*=== Modal View detail santri===*/
    function showDetailSantri(IdSantri) {
        const dataSantri = <?= json_encode($dataSantri) ?>;
        const santri = dataSantri.find(s => s.IdSantri === IdSantri);

        if (santri) {
            // Set nilai untuk tab Data Santri
            const uploadPath = '<?= (ENVIRONMENT === 'production') ? 'https://tpqsmart.simpedis.com/uploads/santri/' : base_url('uploads/santri/') ?>';
            document.getElementById('modalPhotoProfil').src = santri.PhotoProfil ? uploadPath + santri.PhotoProfil : '<?= base_url('images/no-photo.jpg') ?>';
            document.getElementById('modalIdSantri').textContent = santri.IdSantri;
            document.getElementById('modalNamaTpq').textContent = santri.NamaTpq;
            document.getElementById('modalKelas').textContent = santri.NamaKelas;
            document.getElementById('modalNIS').textContent = santri.NIS;
            document.getElementById('modalNikSantri').textContent = santri.NikSantri;
            document.getElementById('modalIdKartuKeluarga').textContent = santri.IdKartuKeluarga;
            document.getElementById('modalNamaSantri').textContent = santri.NamaSantri;
            document.getElementById('modalJenisKelamin').textContent = santri.JenisKelamin;
            document.getElementById('modalTempatTanggalLahir').textContent = santri.TempatLahirSantri + ', ' + santri.TanggalLahirSantri;
            document.getElementById('modalNoHp').textContent = santri.NoHpSantri || '-' + ' | ' + santri.EmailSantri || '-';
            document.getElementById('modalJumlahSaudaraAnakKe').textContent = 'Jumlah Saudara: ' + santri.JumlahSaudara + ' Anak Ke-' + santri.AnakKe;
            document.getElementById('modalCitaCita').textContent = santri.CitaCita || santri.CitaCitaLainya;
            document.getElementById('modalHobi').textContent = santri.Hobi || santri.HobiLainya;
            document.getElementById('modalKebutuhanKhusus').textContent = santri.KebutuhanKhusus || santri.KebutuhanKhususLainya;
            document.getElementById('modalKebutuhanDisabilitas').textContent = santri.KebutuhanDisabilitas || santri.KebutuhanDisabilitasLainya;
            document.getElementById('modalYangBiayaSekolah').textContent = santri.YangBiayaSekolah;
            document.getElementById('modalNamaKepalaKeluarga').textContent = santri.NamaKepalaKeluarga;

            // Set Status dengan select input
            const statusSelect = document.querySelector('#modalStatus select');
            statusSelect.setAttribute('onchange', `updateVerifikasi(${santri.id}, this.value)`);
            statusSelect.setAttribute('data-original-status', santri.Status);
            statusSelect.value = santri.Status;
            updateSelectColor(statusSelect);

            // Set nilai untuk tab Data Orang Tua
            // Data Ayah
            document.getElementById('modalNamaAyah').textContent = santri.NamaAyah || '-';
            document.getElementById('modalStatusAyah').textContent = santri.StatusAyah || '-';
            //jika statusAyah masih hidup ambil data lainya
            if (santri.StatusAyah === 'Masih Hidup') {
                document.getElementById('modalNikAyah').textContent = santri.NikAyah || '-';
                document.getElementById('modalTempatTanggalLahirAyah').textContent = santri.TempatLahirAyah + ', ' + santri.TanggalLahirAyah || '-';
                document.getElementById('modalPendidikanTerakhirAyah').textContent = santri.PendidikanAyah || '-';
                document.getElementById('modalPekerjaanAyah').textContent = santri.PekerjaanUtamaAyah || '-';
                document.getElementById('modalPenghasilanAyah').textContent = santri.PenghasilanUtamaAyah || '-';
                document.getElementById('modalNoHpAyah').textContent = santri.NoHpAyah || '-';
            }
            // Data Ibu
            document.getElementById('modalNamaIbu').textContent = santri.NamaIbu || '-';
            document.getElementById('modalStatusIbu').textContent = santri.StatusIbu || '-';
            //jika statusIbu masih hidup ambil data lainya
            if (santri.StatusIbu === 'Masih Hidup') {
                document.getElementById('modalNikIbu').textContent = santri.NikIbu || '-';
                document.getElementById('modalTempatTanggalLahirIbu').textContent = santri.TempatLahirIbu + ', ' + santri.TanggalLahirIbu || '-';
                document.getElementById('modalPendidikanTerakhirIbu').textContent = santri.PendidikanIbu || '-';
                document.getElementById('modalPekerjaanIbu').textContent = santri.PekerjaanUtamaIbu || '-';
                document.getElementById('modalPenghasilanIbu').textContent = santri.PenghasilanUtamaIbu || '-';
                document.getElementById('modalNoHpIbu').textContent = santri.NoHpIbu || '-';
            }

            // Set nilai untuk tab Data Alamat
            document.getElementById('modalAlamat').textContent = santri.AlamatSantri || '-';
            document.getElementById('modalRT').textContent = santri.RtSantri || '-';
            document.getElementById('modalRW').textContent = santri.RwSantri || '-';
            document.getElementById('modalKelurahanDesa').textContent = santri.KelurahanDesaSantri || '-';
            document.getElementById('modalKecamatan').textContent = santri.KecamatanSantri || '-';
            document.getElementById('modalKabupatenKota').textContent = santri.KabupatenKotaSantri || '-';
            document.getElementById('modalProvinsi').textContent = santri.ProvinsiSantri || '-';

            // JarakTempuhSantri
            document.getElementById('modalJarakTempuh').textContent = santri.JarakTempuhSantri || '-';
            document.getElementById('modalTransportasi').textContent = santri.TransportasiSantri || '-';
            document.getElementById('modalWaktuTempuh').textContent = santri.WaktuTempuhSantri || '-';
            if (santri.TitikKoordinatSantri) {
                const coords = santri.TitikKoordinatSantri.split(',');
                const mapsLink = `https://www.google.com/maps?q=${coords[0]},${coords[1]}`;
                document.getElementById('modalTitikKoordinat').innerHTML = `
                    <a href="${mapsLink}" target="_blank" class="btn btn-sm btn-info">
                        <i class="fas fa-map-marker-alt"></i> Lihat di Google Maps
                    </a>
                    <span class="ml-2">${santri.TitikKoordinatSantri}</span>
                `;
            } else {
                document.getElementById('modalTitikKoordinat').textContent = '-';
            }

            // Fungsi helper untuk membuat link lampiran
            function createFileLink(fileName, path) {
                // Periksa jika fileName null, undefined, atau string kosong
                if (!fileName || fileName.trim() === '') {
                    return '<span class="text-muted">Tidak ada file</span>';
                }

                try {
                    const fullPath = path + fileName;
                    return `<a href="${fullPath}" target="_blank" class="btn btn-sm btn-info">
                                <i class="fas fa-file-download"></i> Lihat File
                            </a>`;
                } catch (error) {
                    console.error('Error creating file link:', error);
                    return '<span class="text-danger">Error: File tidak dapat diakses</span>';
                }
            }

            // Gunakan operator optional chaining untuk menghindari error jika properti tidak ada
            document.getElementById('modalLampiranKkSantri').innerHTML = createFileLink(santri?.FileKkSantri, uploadPath);
            document.getElementById('modalLampiranKkAyah').innerHTML = createFileLink(santri?.FileKkAyah, uploadPath);
            document.getElementById('modalLampiranKkIbu').innerHTML = createFileLink(santri?.FileKkIbu, uploadPath);
            document.getElementById('modalLampiranKIP').innerHTML = createFileLink(santri?.FileKIP, uploadPath);
            document.getElementById('modalLampiranPKH').innerHTML = createFileLink(santri?.FilePKH, uploadPath);
            document.getElementById('modalLampiranKKS').innerHTML = createFileLink(santri?.FileKKS, uploadPath);

            // Untuk Ayah
            if (santri.StatusAyah === 'Masih Hidup') {
                document.querySelectorAll('.data-ayah-hidup').forEach(el => {
                    el.style.display = 'table-row';
                });
            } else {
                document.querySelectorAll('.data-ayah-hidup').forEach(el => {
                    el.style.display = 'none';
                });
            }

            // Untuk Ibu
            if (santri.StatusIbu === 'Masih Hidup') {
                document.querySelectorAll('.data-ibu-hidup').forEach(el => {
                    el.style.display = 'table-row';
                });
            } else {
                document.querySelectorAll('.data-ibu-hidup').forEach(el => {
                    el.style.display = 'none';
                });
            }

            // Tampilkan modal
            $('#detailSantriModal').modal('show');
        }
    }

    // Tambahkan event listener untuk modal
    $('#detailSantriModal').on('hidden.bs.modal', function() {
        location.reload();
    });

    /* ===== Region: Filter TPQ dan Kelas dengan localStorage ===== */
    const STORAGE_KEY_TPQ = 'santri_filter_tpq';
    const STORAGE_KEY_KELAS = 'santri_filter_kelas';
    const STORAGE_KEY_ACTIVE = 'santri_filter_active';
    const STORAGE_KEY_ALUMNI_ALL = 'santri_filter_alumni_all';
    const isGuru = <?= isset($isGuru) && $isGuru ? 'true' : 'false' ?>;
    const guruJumlahKelas = <?= isset($guruJumlahKelas) ? $guruJumlahKelas : 0 ?>;
    const guruBisaFilterKelas = isGuru && guruJumlahKelas > 1;

    // Inisialisasi filter dari localStorage saat halaman dimuat
    function initFilters() {
        const savedTpq = localStorage.getItem(STORAGE_KEY_TPQ);
        const savedKelas = localStorage.getItem(STORAGE_KEY_KELAS);
        const savedActive = localStorage.getItem(STORAGE_KEY_ACTIVE);
        const savedAlumniAll = localStorage.getItem(STORAGE_KEY_ALUMNI_ALL);

        const filterTpq = document.getElementById('filterTpq');
        const filterKelas = $('#filterKelas');
        const filterActive = document.getElementById('filterActive');
        const filterAlumniAll = document.getElementById('filterAlumniAll');

        // Hanya set dari localStorage jika belum ada value dari server
        if (savedTpq && filterTpq && !filterTpq.value) {
            filterTpq.value = savedTpq;
        }

        if (savedActive !== null && filterActive && (!filterActive.value || filterActive.value === '')) {
            const urlParams = new URLSearchParams(window.location.search);
            if (!urlParams.has('filterActive')) {
                filterActive.value = savedActive;
            }
        }

        // Untuk Guru: gunakan localStorage hanya jika memiliki lebih dari satu kelas
        // Jika guru hanya memiliki satu kelas, filter sudah di-set dari server
        if (!isGuru || guruBisaFilterKelas) {
            // Set nilai Select2 dari localStorage jika belum ada selection dari server
            if (savedKelas && filterKelas.length > 0) {
                try {
                    const kelasArray = JSON.parse(savedKelas);
                    if (Array.isArray(kelasArray) && kelasArray.length > 0) {
                        // Cek apakah ada option yang sudah selected dari server
                        const currentVal = filterKelas.val();
                        if (!currentVal || currentVal.length === 0) {
                            filterKelas.val(kelasArray).trigger('change.select2');
                        }
                    }
                } catch (e) {
                    console.error('Error parsing saved kelas:', e);
                }
            }
        }

        if (filterAlumniAll && savedAlumniAll !== null) {
            const urlParams = new URLSearchParams(window.location.search);
            if (!urlParams.has('filterAlumniAll')) {
                if (savedAlumniAll === '1' && !filterAlumniAll.checked) {
                    filterAlumniAll.checked = true;
                }
            }
        }
    }

    // Simpan filter ke localStorage
    function saveFilters() {
        const filterTpq = document.getElementById('filterTpq');
        const filterKelas = $('#filterKelas');
        const filterActive = document.getElementById('filterActive');
        const filterAlumniAll = document.getElementById('filterAlumniAll');

        if (filterTpq) {
            localStorage.setItem(STORAGE_KEY_TPQ, filterTpq.value || '');
        }

        if (filterActive) {
            localStorage.setItem(STORAGE_KEY_ACTIVE, filterActive.value ?? '');
        }

        // Untuk Guru: simpan filter kelas ke localStorage hanya jika memiliki lebih dari satu kelas
        if ((!isGuru || guruBisaFilterKelas) && filterKelas.length > 0) {
            const selectedKelas = filterKelas.val() || [];
            localStorage.setItem(STORAGE_KEY_KELAS, JSON.stringify(selectedKelas));
        }

        if (filterAlumniAll) {
            localStorage.setItem(STORAGE_KEY_ALUMNI_ALL, filterAlumniAll.checked ? '1' : '0');
        }
    }

    // Reload data berdasarkan filter
    function reloadData() {
        const filterTpq = document.getElementById('filterTpq');
        const filterKelas = $('#filterKelas');
        const filterActive = document.getElementById('filterActive');
        const filterAlumniAll = document.getElementById('filterAlumniAll');

        const tpqValue = filterTpq ? filterTpq.value : '';
        const kelasValues = filterKelas.length > 0 ? (filterKelas.val() || []) : [];
        const activeValue = filterActive ? filterActive.value : '';
        const alumniAllChecked = filterAlumniAll ? filterAlumniAll.checked : false;

        // Simpan ke localStorage
        saveFilters();

        // Reload halaman dengan parameter filter
        const params = new URLSearchParams();
        if (tpqValue) {
            params.append('filterIdTpq', tpqValue);
        }

        // Untuk Guru: kirim parameter filterIdKelas hanya jika memiliki lebih dari satu kelas
        // Jika guru hanya memiliki satu kelas, filter di-handle oleh server berdasarkan session
        if ((!isGuru || guruBisaFilterKelas) && kelasValues.length > 0) {
            params.append('filterIdKelas', kelasValues.join(','));
        }

        if (activeValue !== '' && activeValue !== null) {
            params.append('filterActive', activeValue);
        }

        if (alumniAllChecked) {
            params.append('filterAlumniAll', '1');
        }

        const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        window.location.href = url;
    }

    // Event listeners untuk filter
    $(document).ready(function() {
        // Inisialisasi Select2 untuk filter Kelas dengan multiple selection
        const filterKelas = $('#filterKelas');

        if (filterKelas.length > 0 && !filterKelas.prop('disabled')) {
            filterKelas.select2({
                placeholder: 'Pilih Kelas...',
                allowClear: true,
                width: '100%',
                theme: 'bootstrap4',
                language: 'id',
                closeOnSelect: false // Tidak menutup dropdown saat memilih (untuk multiple selection)
            });

            // Inisialisasi filter dari localStorage setelah Select2 siap
            setTimeout(function() {
                initFilters();
            }, 200);

            // Event listener untuk perubahan Select2
            filterKelas.on('change', function() {
                // Delay reload untuk memberikan waktu user memilih multiple kelas
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(reloadData, 500);
            });
        } else {
            // Jika Select2 tidak diinisialisasi, langsung panggil initFilters
            initFilters();
        }

        const filterTpq = document.getElementById('filterTpq');
        const filterActive = document.getElementById('filterActive');
        const filterAlumniAll = document.getElementById('filterAlumniAll');

        // Simpan filter saat halaman dimuat (untuk memastikan sync dengan server)
        setTimeout(function() {
            saveFilters();
        }, 300);

        // Hanya tambahkan event listener jika field tidak disabled
        if (filterTpq && !filterTpq.disabled) {
            filterTpq.addEventListener('change', function() {
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(reloadData, 300);
            });
        }

        if (filterActive && !filterActive.disabled) {
            filterActive.addEventListener('change', function() {
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(reloadData, 300);
            });
        }

        if (filterAlumniAll) {
            filterAlumniAll.addEventListener('change', function() {
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(reloadData, 300);
            });
        }
    });
    /* ===== End Region: Filter TPQ dan Kelas dengan localStorage ===== */

    /* ===== Region: Update Photo Profil ===== */
    let cropperProfilUpdate = null;
    let selectedFileProfilUpdate = null;
    let currentViewPhotoData = {
        idSantri: null,
        idSantriBaru: null,
        photoUrl: null,
        namaSantri: null
    };

    // Menggunakan helper dari image-upload-helper.js
    // Pastikan ImageUploadHelper sudah dimuat sebelum menggunakan fungsi-fungsi ini
    if (!window.ImageUploadHelper) {
        console.error('ImageUploadHelper tidak ditemukan. Pastikan image-upload-helper.js sudah di-include.');
    }

    // Fungsi untuk membuka modal view photo
    function openViewPhotoModal(idSantri, idSantriBaru, photoUrl, namaSantri) {
        currentViewPhotoData.idSantri = idSantri;
        currentViewPhotoData.idSantriBaru = idSantriBaru;
        currentViewPhotoData.photoUrl = photoUrl;
        currentViewPhotoData.namaSantri = namaSantri;

        // Set data ke modal
        document.getElementById('viewPhotoSantriName').textContent = namaSantri || 'Santri';
        const viewPhotoImage = document.getElementById('viewPhotoProfilImage');
        const btnEditPhoto = document.getElementById('btnEditPhotoFromView');

        if (photoUrl && photoUrl.trim() !== '') {
            // Jika ada foto, tampilkan foto dan tombol Edit
            viewPhotoImage.src = photoUrl;
            btnEditPhoto.style.display = 'inline-block';
        } else {
            // Jika tidak ada foto, tampilkan no-photo dan sembunyikan tombol Edit
            viewPhotoImage.src = '<?= base_url('images/no-photo.jpg') ?>';
            btnEditPhoto.style.display = 'none';
        }

        $('#modalViewPhotoProfil').modal('show');
    }

    // Fungsi untuk membuka modal update photo
    function openUpdatePhotoModal(idSantri, idSantriBaru) {
        $('#updatePhotoIdSantri').val(idSantri);
        $('#updatePhotoIdSantriBaru').val(idSantriBaru);
        $('#modalUpdatePhotoProfil').modal('show');
    }

    // Fungsi untuk preview photo dari input file
    function previewPhotoUpdate(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            showCropModalProfilUpdate(file);
        }
    }

    // Fungsi untuk membuka kamera (menggunakan kamera 3:4 terpadu dari PasFotoEditor)
    function openCameraUpdate() {
        if (window.PasFotoEditor && typeof window.PasFotoEditor.openCameraModal === 'function') {
            window.PasFotoEditor.openCameraModal({
                defaultFacingMode: 'environment',
                onCapture: function(dataUrl, file, camOpts) {
                    window._aturFromCameraOpts = camOpts || null;
                    $('#modalUpdatePhotoProfil').modal('hide');
                    showCropModalProfilUpdate(file, dataUrl);
                }
            });
            return;
        }
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Helper kamera belum dimuat. Silakan refresh halaman.'
        });
    }

    // Fungsi untuk menampilkan modal crop
    function showCropModalProfilUpdate(file, imageUrl = null) {
        // Jika file tidak ada tapi ada imageUrl, gunakan imageUrl
        if (!file && !imageUrl) {
            return;
        }

        // Validasi file jika ada
        if (file) {
            // Validasi tipe file
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!validTypes.includes(file.type)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Format file tidak valid (gunakan JPG, JPEG, atau PNG)'
                });
                return;
            }

            // Validasi ukuran maksimal (diperbesar menjadi 50MB untuk memungkinkan proses resize)
            const maxFileSize = 50 * 1024 * 1024; // 50MB
            if (file.size > maxFileSize) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Ukuran file ' + file.name + ' (' + (file.size / (1024 * 1024)).toFixed(2) + ' MB) terlalu besar (maksimal 50MB). Silakan kompres gambar terlebih dahulu.'
                });
                return;
            }

            // Tampilkan loading indicator jika file besar
            const isLargeFile = file.size > 2 * 1024 * 1024; // > 2MB
            if (isLargeFile) {
                Swal.fire({
                    title: 'Memproses gambar...',
                    text: 'Sedang mengoptimalkan ukuran gambar, harap tunggu...',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }

            // Resize gambar jika terlalu besar sebelum ditampilkan di cropper
            // Max dimensi 2000x2000 untuk performa cropper yang lebih baik
            const maxDimension = 2000;
            const resizeQuality = 0.85; // Quality untuk resize awal

            // Gunakan helper untuk resize sebelum crop
            if (!window.ImageUploadHelper || !window.ImageUploadHelper.resizeImageBeforeCrop) {
                if (isLargeFile) {
                    Swal.close();
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'ImageUploadHelper tidak ditemukan. Pastikan image-upload-helper.js sudah di-include.'
                });
                return;
            }

            window.ImageUploadHelper.resizeImageBeforeCrop(file, maxDimension, maxDimension, resizeQuality, function(processedFile) {
                selectedFileProfilUpdate = processedFile;

                // Tutup loading jika ada
                if (isLargeFile) {
                    Swal.close();
                }

                // Gunakan helper untuk memastikan Cropper.js sudah dimuat
                if (!window.ImageUploadHelper || !window.ImageUploadHelper.ensureCropperLoaded) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'ImageUploadHelper tidak ditemukan. Pastikan image-upload-helper.js sudah di-include.'
                    });
                    return;
                }

                window.ImageUploadHelper.ensureCropperLoaded(function() {
                    const imageElement = document.getElementById('imageToCropProfilUpdate');

                    if (cropperProfilUpdate) {
                        cropperProfilUpdate.destroy();
                        cropperProfilUpdate = null;
                    }

                    // Baca file yang sudah di-resize sebagai data URL
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const finalImageUrl = e.target.result;
                        initializeCropperProfilUpdate(finalImageUrl);
                    };
                    reader.readAsDataURL(processedFile);
                });
            });
        } else if (imageUrl) {
            // Jika menggunakan URL yang sudah ada, langsung gunakan
            // Gunakan helper untuk memastikan Cropper.js sudah dimuat
            if (!window.ImageUploadHelper || !window.ImageUploadHelper.ensureCropperLoaded) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'ImageUploadHelper tidak ditemukan. Pastikan image-upload-helper.js sudah di-include.'
                });
                return;
            }

            window.ImageUploadHelper.ensureCropperLoaded(function() {
                initializeCropperProfilUpdate(imageUrl);
            });
        }
    }

    // Fungsi untuk inisialisasi cropper
    function initializeCropperProfilUpdate(imageUrl) {
        const imageElement = document.getElementById('imageToCropProfilUpdate');
        window.originalAturSantriPhotoUrl = imageUrl;

        if (window.PasFotoEditor && typeof window.PasFotoEditor.clearCache === 'function') {
            window.PasFotoEditor.clearCache();
        }
        if (window.pasFotoStudioAturSantri && typeof window.pasFotoStudioAturSantri.reset === 'function') {
            window.pasFotoStudioAturSantri.reset(false);
        }

        imageElement.src = imageUrl;

        $('#modalCropPhotoProfilUpdate').off('shown.bs.modal');
        $('#modalCropPhotoProfilUpdate').modal('show');

        $('#modalCropPhotoProfilUpdate').on('shown.bs.modal', function() {
            if (cropperProfilUpdate) {
                cropperProfilUpdate.destroy();
                cropperProfilUpdate = null;
            }

            const currentSrc = imageElement.src;
            imageElement.src = '';
            imageElement.src = currentSrc;

            imageElement.onload = function() {
                imageElement.onload = null;
                setTimeout(function() {
                    if (typeof Cropper === 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Library Cropper.js belum dimuat. Silakan refresh halaman.'
                        });
                        return;
                    }

                    if (!imageElement.src || imageElement.offsetWidth === 0) {
                        return;
                    }

                    if (cropperProfilUpdate) {
                        cropperProfilUpdate.destroy();
                        cropperProfilUpdate = null;
                    }

                    try {
                        cropperProfilUpdate = new Cropper(imageElement, {
                            aspectRatio: 3 / 4,
                            viewMode: 1,
                            dragMode: 'move',
                            autoCropArea: (window._aturFromCameraOpts && window._aturFromCameraOpts.fromCamera) ? 1.0 : 0.8,
                            restore: false,
                            guides: true,
                            center: true,
                            highlight: false,
                            cropBoxMovable: true,
                            cropBoxResizable: true,
                            toggleDragModeOnDblclick: false,
                            responsive: true,
                            minCropBoxWidth: 150,
                            minCropBoxHeight: 200,
                            ready: function() {
                                console.log('Cropper Profil Update initialized successfully');
                                if (window._aturFromCameraOpts && window._aturFromCameraOpts.keepSilhouette) {
                                    $('#pasFotoStudioAturSantri .pf-guide-toggle').prop('checked', true);
                                }
                                window._aturFromCameraOpts = null;
                                if (window.pasFotoStudioAturSantri && typeof window.pasFotoStudioAturSantri.applyPreview === 'function') {
                                    window.pasFotoStudioAturSantri.applyPreview();
                                }
                            }
                        });
                    } catch (error) {
                        console.error('Error initializing cropper:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menginisialisasi cropper: ' + error.message
                        });
                    }
                }, 500);
            };

            if (imageElement.complete) {
                imageElement.onload();
            } else {
                imageElement.addEventListener('load', imageElement.onload, {
                    once: true
                });
            }
        });
    }

    // Fungsi untuk upload cropped photo
    function uploadCroppedPhotoProfilUpdate() {
        if (!cropperProfilUpdate) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Cropper belum diinisialisasi'
            });
            return;
        }

        // Tampilkan loading
        Swal.fire({
            title: 'Memproses foto...',
            text: 'Sedang memotong dan mengoptimalkan foto profil...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Dimensi target untuk foto profil (300x400 dengan rasio 3:4)
        const targetWidth = 300;
        const targetHeight = 400;

        const rawCanvas = cropperProfilUpdate.getCroppedCanvas({
            width: targetWidth,
            height: targetHeight,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high',
        });

        if (!rawCanvas) {
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gagal membuat canvas'
            });
            return;
        }

        const canvas = (window.pasFotoStudioAturSantri && typeof window.pasFotoStudioAturSantri.applyToCanvas === 'function')
            ? window.pasFotoStudioAturSantri.applyToCanvas(rawCanvas)
            : rawCanvas;

        // Cek apakah helper tersedia
        if (!window.ImageUploadHelper || !window.ImageUploadHelper.resizeImageFile) {
            Swal.close();
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'ImageUploadHelper tidak ditemukan. Pastikan image-upload-helper.js sudah di-include.'
            });
            return;
        }

        // Convert canvas ke blob dulu, lalu ke File untuk digunakan dengan helper
        canvas.toBlob(function(initialBlob) {
            if (!initialBlob) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal mengkonversi canvas ke blob'
                });
                return;
            }

            // Convert blob ke File untuk digunakan dengan helper
            const fileName = selectedFileProfilUpdate ? selectedFileProfilUpdate.name.replace(/\.[^/.]+$/, '') : 'photo';
            const initialFile = new File([initialBlob], fileName + '.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            // Gunakan helper untuk resize dan optimize dengan adaptive quality
            // Target: maksimal 500KB dengan dimensi sudah sesuai (300x400)
            window.ImageUploadHelper.resizeImageFile(initialFile, {
                maxWidth: targetWidth,
                maxHeight: targetHeight,
                quality: 0.85,
                maxFileSize: 500 * 1024 // 500KB
            }).then(function(optimizedFile) {
                const formData = new FormData();
                formData.append('photo', optimizedFile, 'photo.jpg');
                // Gunakan ID dari currentViewPhotoData jika ada, jika tidak gunakan dari input hidden
                const idSantri = currentViewPhotoData.idSantri || $('#updatePhotoIdSantri').val();
                const idSantriBaru = currentViewPhotoData.idSantriBaru || $('#updatePhotoIdSantriBaru').val();
                formData.append('idSantri', idSantri);
                formData.append('idSantriBaru', idSantriBaru);

                fetch('<?= base_url('backend/santri/updatePhotoProfil') ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Foto berhasil dioptimalkan!',
                                text: (data.message || 'Foto profil berhasil diupdate') + ' Ukuran: ' + (optimizedFile.size / (1024 * 1024)).toFixed(2) + ' MB',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            throw new Error(data.message || 'Gagal mengupload foto');
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'Terjadi kesalahan saat mengupload foto'
                        });
                    })
                    .finally(() => {
                        $('#modalCropPhotoProfilUpdate').modal('hide');
                        $('#modalUpdatePhotoProfil').modal('hide');
                        $('#modalViewPhotoProfil').modal('hide');
                        if (cropperProfilUpdate) {
                            cropperProfilUpdate.destroy();
                            cropperProfilUpdate = null;
                        }
                        // Reset currentViewPhotoData
                        currentViewPhotoData = {
                            idSantri: null,
                            idSantriBaru: null,
                            photoUrl: null,
                            namaSantri: null
                        };
                    });
            }).catch(function(error) {
                Swal.close();
                console.error('Error optimizing image:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal mengoptimalkan gambar: ' + (error.message || 'Unknown error')
                });
            });
        }, 'image/jpeg', 0.95); // Quality awal tinggi untuk canvas to blob
    }

    // Fungsi ensureCropperLoaded sudah diganti dengan window.ImageUploadHelper.ensureCropperLoaded
    // Fungsi ini dihapus karena sudah menggunakan helper

    // Event listeners untuk tombol di modal view photo
    $(document).ready(function() {
        // Tombol Edit Foto dari modal view
        const btnEditPhotoFromView = document.getElementById('btnEditPhotoFromView');
        if (btnEditPhotoFromView) {
            btnEditPhotoFromView.addEventListener('click', function() {
                if (currentViewPhotoData.photoUrl && currentViewPhotoData.photoUrl.trim() !== '') {
                    // Set ID untuk update
                    $('#updatePhotoIdSantri').val(currentViewPhotoData.idSantri);
                    $('#updatePhotoIdSantriBaru').val(currentViewPhotoData.idSantriBaru);
                    // Tutup modal view dan buka modal crop dengan foto yang sudah ada
                    $('#modalViewPhotoProfil').modal('hide');
                    showCropModalProfilUpdate(null, currentViewPhotoData.photoUrl);
                }
            });
        }

        // Tombol Upload Foto Baru dari modal view
        const btnUploadNewPhoto = document.getElementById('btnUploadNewPhoto');
        if (btnUploadNewPhoto) {
            btnUploadNewPhoto.addEventListener('click', function() {
                // Set ID untuk update
                $('#updatePhotoIdSantri').val(currentViewPhotoData.idSantri);
                $('#updatePhotoIdSantriBaru').val(currentViewPhotoData.idSantriBaru);
                // Tutup modal view dan buka modal update photo
                $('#modalViewPhotoProfil').modal('hide');
                openUpdatePhotoModal(currentViewPhotoData.idSantri, currentViewPhotoData.idSantriBaru);
            });
        }

        // Tombol Ambil Foto dari modal view
        const btnTakeNewPhoto = document.getElementById('btnTakeNewPhoto');
        if (btnTakeNewPhoto) {
            btnTakeNewPhoto.addEventListener('click', function() {
                // Set ID untuk update
                $('#updatePhotoIdSantri').val(currentViewPhotoData.idSantri);
                $('#updatePhotoIdSantriBaru').val(currentViewPhotoData.idSantriBaru);
                // Tutup modal view dan buka kamera
                $('#modalViewPhotoProfil').modal('hide');
                openCameraUpdate();
            });
        }

        // Event listeners untuk tombol crop dan kontrol
        const btnCrop = document.getElementById('btnCropPhotoProfilUpdate');
        if (btnCrop) {
            btnCrop.addEventListener('click', uploadCroppedPhotoProfilUpdate);
        }

        // Event listener untuk tombol Zoom In
        const btnZoomIn = document.getElementById('btnZoomInUpdate');
        if (btnZoomIn) {
            btnZoomIn.addEventListener('click', function() {
                if (cropperProfilUpdate) {
                    cropperProfilUpdate.zoom(0.1);
                }
            });
        }

        // Event listener untuk tombol Zoom Out
        const btnZoomOut = document.getElementById('btnZoomOutUpdate');
        if (btnZoomOut) {
            btnZoomOut.addEventListener('click', function() {
                if (cropperProfilUpdate) {
                    cropperProfilUpdate.zoom(-0.1);
                }
            });
        }

        // Event listener untuk tombol Move/Geser
        const btnMove = document.getElementById('btnMoveUpdate');
        if (btnMove) {
            btnMove.addEventListener('click', function() {
                if (cropperProfilUpdate) {
                    const currentDragMode = cropperProfilUpdate.options.dragMode;
                    if (currentDragMode === 'move') {
                        cropperProfilUpdate.setDragMode('none');
                        btnMove.classList.remove('active');
                    } else {
                        cropperProfilUpdate.setDragMode('move');
                        btnMove.classList.add('active');
                    }
                }
            });
        }

        // Event listener untuk tombol Reset
        const btnReset = document.getElementById('btnResetUpdate');
        if (btnReset) {
            btnReset.addEventListener('click', function() {
                if (cropperProfilUpdate) {
                    cropperProfilUpdate.reset();
                    if (btnMove) {
                        btnMove.classList.remove('active');
                    }
                }
            });
        }

        if (window.PasFotoEditor && typeof window.PasFotoEditor.mountStudio === 'function') {
            window.pasFotoStudioAturSantri = window.PasFotoEditor.mountStudio({
                container: '#pasFotoStudioAturSantri',
                modalSelector: '#modalCropPhotoProfilUpdate',
                getCropper: function() { return cropperProfilUpdate; },
                getOriginalSource: function() { return window.originalAturSantriPhotoUrl || ''; }
            });
        }

        // Cleanup cropper saat modal ditutup
        $('#modalCropPhotoProfilUpdate').on('hidden.bs.modal', function() {
            if (cropperProfilUpdate) {
                cropperProfilUpdate.destroy();
                cropperProfilUpdate = null;
            }
            if (window.PasFotoEditor && typeof window.PasFotoEditor.clearCache === 'function') {
                window.PasFotoEditor.clearCache();
            }
            if (window.pasFotoStudioAturSantri && typeof window.pasFotoStudioAturSantri.reset === 'function') {
                window.pasFotoStudioAturSantri.reset(false);
            }
            if (btnMove) {
                btnMove.classList.remove('active');
            }
        });
    });

    // Toggle icon chevron untuk petunjuk crop
    $('#petunjukCropProfilUpdate').on('show.bs.collapse', function () {
        $('#iconPetunjukCropProfilUpdate').removeClass('fa-chevron-down').addClass('fa-chevron-up');
    });
    $('#petunjukCropProfilUpdate').on('hide.bs.collapse', function () {
        $('#iconPetunjukCropProfilUpdate').removeClass('fa-chevron-up').addClass('fa-chevron-down');
    });
    /* ===== End Region: Update Photo Profil ===== */

    // Initialize DataTable for #tblTpq
    const table = initializeDataTableUmum("#tblAturSantri", true, true, {
        columnDefs: [
            <?php if (in_groups('Admin') || in_groups('Operator')): ?> {
                    targets: 0,
                    orderable: true,
                    type: 'num'
                },
            <?php endif; ?> {
                targets: <?= (in_groups('Admin') || in_groups('Operator')) ? 1 : 0 ?>,
                orderable: true,
                type: 'num'
            }
        ]
    });

    // Tambahkan event handler untuk perubahan status
    $('#tblAturSantri').on('change', 'input[type="checkbox"]', function() {
        table.column(0).draw();
    });

    $('#tblAturSantri').on('change', '.status-select', function() {
        table.column(<?= (in_groups('Admin') || in_groups('Operator')) ? 1 : 0 ?>).draw();
    });

    //initializeDataTableWithFilter("#tblAturSantri", true, true, ["excel", "pdf", "print", "colvis"]);

    // Variabel global untuk menyimpan IdSantri yang dipilih
    let selectedSantriId = null;
    let selectedSantriName = null;

    // Fungsi untuk menampilkan modal pilihan edit
    function showEditOptions(IdSantri, NamaSantri) {
        selectedSantriId = IdSantri;
        selectedSantriName = NamaSantri;

        console.log('showEditOptions called with:', {
            IdSantri,
            NamaSantri
        });
        console.log('selectedSantriId set to:', selectedSantriId);
        console.log('selectedSantriName set to:', selectedSantriName);

        // Update modal title dengan nama santri (menggunakan textContent untuk aman dari XSS dan tanda petik)
        const modalLabel = document.getElementById('editOptionsModalLabel');
        modalLabel.textContent = 'Pilih Aksi - ' + NamaSantri;

        // Tampilkan modal
        $('#editOptionsModal').modal('show');
    }

    // Fungsi untuk edit data santri (tombol 1)
    function editSantriData() {
        if (selectedSantriId) {
            window.location.href = '<?= base_url('backend/santri/editSantri/') ?>' + selectedSantriId;
        }
    }

    // Fungsi untuk ubah kelas santri (tombol 2)
    function ubahKelasSantri() {
        if (selectedSantriId) {
            window.location.href = '<?= base_url('backend/santri/ubahKelas/') ?>' + selectedSantriId;
        }
    }

    // Fungsi untuk ubah TPQ santri (tombol 4)
    function ubahTpqSantri() {
        if (selectedSantriId) {
            // Tampilkan konfirmasi sebelum pindah ke halaman ubah TPQ
            // Escape HTML untuk mencegah XSS dan menangani tanda petik
            const escapedName = $('<div>').text(selectedSantriName).html();
            Swal.fire({
                title: 'Konfirmasi Pindah TPQ',
                html: `Apakah Anda yakin ingin memindahkan santri <strong>${escapedName}</strong> ke TPQ lain?<br><br>
                       <small class="text-muted">Aksi ini akan mengubah status Active menjadi 0 pada TPQ saat ini.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Pindahkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '<?= base_url('backend/santri/ubahTpq/') ?>' + selectedSantriId;
                }
            });
        }
    }

    // Fungsi untuk menampilkan detail santri dari modal
    function showDetailSantriFromModal() {
        if (selectedSantriId) {
            // Tutup modal edit options terlebih dahulu
            $('#editOptionsModal').modal('hide');
            // Tampilkan detail santri
            showDetailSantri(selectedSantriId);
        }
    }

    // Fungsi untuk menghapus santri dari modal (dengan Cek Relasi Aman / Danger)
    function deleteSantriFromModal() {
        if (selectedSantriId) {
            $('#editOptionsModal').modal('hide');
            openDeleteSantriSafetyPopup(selectedSantriId, selectedSantriName, true);
        } else {
            Swal.fire({
                title: 'Error!',
                text: 'ID Santri tidak ditemukan',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        }
    }

    // Fungsi untuk menangani klik pada button disabled
    function handleDisabledButton(buttonType) {
        Swal.fire({
            title: 'Akses Terbatas',
            html: `<div class="text-left">
                    <p><strong>Fitur ini hanya tersedia untuk Admin dan Operator.</strong></p>
                    <ul class="text-left">
                        <li><strong>Admin:</strong> Dapat mengelola semua data santri</li>
                        <li><strong>Operator:</strong> Dapat mengelola data santri</li>
                        <li><strong>Guru:</strong> Hanya dapat melihat dan mengedit data santri</li>
                    </ul>
                    <p class="mt-3 text-muted">Silakan hubungi administrator untuk akses lebih lanjut.</p>
                   </div>`,
            icon: 'info',
            confirmButtonText: 'OK',
            confirmButtonColor: '#3085d6'
        });
    }

    // Event handler untuk button disabled
    $(document).ready(function() {
        // Handler untuk button Ubah Kelas disabled
        $('button[onclick="ubahKelasSantri()"]:disabled').on('click', function(e) {
            e.preventDefault();
            handleDisabledButton('ubahKelas');
        });

        // Handler untuk button Ubah TPQ disabled
        $('button[onclick="ubahTpqSantri()"]:disabled').on('click', function(e) {
            e.preventDefault();
            handleDisabledButton('ubahTpq');
        });

        // Handler untuk button Hapus Santri disabled
        $('button[onclick="deleteSantriFromModal()"]:disabled').on('click', function(e) {
            e.preventDefault();
            handleDisabledButton('hapusSantri');
        });

    });
</script>
<?= $this->endSection(); ?>