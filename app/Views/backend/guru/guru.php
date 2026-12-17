<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<?php
// Default values untuk variabel
$isAdmin = $isAdmin ?? false;
$isOperator = $isOperator ?? false;
$sessionIdTpq = $sessionIdTpq ?? null;
?>
<div class="col-12">
    <div class="card">
        <div class="card-header">
            <div class="row mb-2">
                <div class="col-sm-12 float-sm-left">
                    <a href="<?= base_url('backend/guru/create') ?>" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Guru</a>
                </div>
            </div>
            <h3 class="card-title">Pengajar di TPQ yang ada di Kecamatan Seri Kuala Lobam</h3>
        </div>
        <!-- /.card-header -->
        <div class="card-body">
            <?php if ($isAdmin || $isOperator): ?>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="filterTpq" class="form-label">Filter TPQ</label>
                        <select id="filterTpq" class="form-control form-control-sm" <?= $isOperator ? 'disabled' : 'multiple="multiple"' ?>>
                            <?php if (!empty($tpq)) : foreach ($tpq as $dataTpq): ?>
                                    <option value="<?= esc($dataTpq['IdTpq']) ?>" <?= ($isOperator && $sessionIdTpq == $dataTpq['IdTpq']) ? 'selected' : '' ?>>
                                        <?= esc($dataTpq['NamaTpq']) ?> - <?= esc($dataTpq['KelurahanDesa'] ?? '-') ?>
                                    </option>
                            <?php endforeach;
                            endif; ?>
                        </select>
                    </div>
                </div>
            <?php endif; ?>
            <table id="tabelGuru" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Aksi</th>
                        <th>NIK / Nama</th>
                        <th>Jenis Kelamin</th>
                        <th>TTL</th>
                        <th>Alamat Lengkap</th>
                        <th>Mulai Bertugas</th>
                        <th>No Rekening</th>
                        <th>No HP</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($guru as $dataGuru) : ?>
                        <tr data-idtpq="<?= esc($dataGuru['IdTpq'] ?? '') ?>">
                            <td>
                                <a href="javascript:void(0)" onclick="editGuru('<?= $dataGuru['IdGuru'] ?>')" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                                <a href="javascript:void(0)" onclick="deleteGuru('<?= $dataGuru['IdGuru'] ?>', '<?= addslashes(formatNamaGuru($dataGuru['Nama'])) ?>')" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></a>
                            </td>
                            <td>
                                <?= $dataGuru['IdGuru'] ?><br>
                                <strong><?= formatNamaGuru($dataGuru['Nama']) ?></strong>
                            </td>
                            <td><?= toTitleCase($dataGuru['JenisKelamin']) ?></td>
                            <td><?= toTitleCase($dataGuru['TempatLahir']) . ", " . (!empty($dataGuru['TanggalLahir']) ? formatTanggalIndonesia($dataGuru['TanggalLahir'], 'd F Y') : '-') ?></td>
                            <td><?= toTitleCase($dataGuru['Alamat']) . ", RT " . $dataGuru['Rt'] . " / RW " . $dataGuru['Rw'] . ", " . toTitleCase($dataGuru['KelurahanDesa']) ?></td>
                            <td><?= !empty($dataGuru['TanggalMulaiTugas']) ? formatTanggalIndonesia($dataGuru['TanggalMulaiTugas'], 'd F Y') : '-' ?></td>
                            <td>
                                <small>
                                    <strong>Rek</strong> BPR: <?= !empty($dataGuru['NoRekBpr']) ? $dataGuru['NoRekBpr'] : '-' ?><br>
                                    <strong>Rek</strong> BRK: <?= !empty($dataGuru['NoRekRiauKepri']) ? $dataGuru['NoRekRiauKepri'] : '-' ?>
                                </small>
                            </td>
                            <td><?= $dataGuru['NoHp'] ?? '-' ?></td>
                            <td><?= $dataGuru['Status'] == 1 ? 'Aktif' : 'Tidak Aktif' ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Aksi</th>
                        <th>NIK / Nama</th>
                        <th>Jenis Kelamin</th>
                        <th>TTL</th>
                        <th>Alamat Lengkap</th>
                        <th>Mulai Bertugas</th>
                        <th>No Rekening</th>
                        <th>No HP</th>
                        <th>Status</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <!-- /.card-body -->
    </div>
    <!-- /.card -->
</div>

<!-- Modal Edit Guru -->
<div class="modal fade" id="editGuruModal" tabindex="-1" role="dialog" aria-labelledby="editGuruModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editGuruModalLabel">Edit Data Guru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editGuruForm" action="<?= base_url('backend/guru/update') ?>" method="POST">
                    <input type="hidden" id="edit_IdGuru" name="IdGuru">
                    <input type="hidden" id="edit_TempatTugas" name="TempatTugas">
                    <div id="edit_TempatTugasError" class="invalid-feedback"></div>

                    <ul class="nav nav-tabs mb-3" id="editGuruTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="edit-tab-pokok" data-toggle="tab" href="#editTabPokok" role="tab">
                                <i class="fas fa-id-card mr-1"></i> Data Pokok
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="edit-tab-opsional" data-toggle="tab" href="#editTabOpsional" role="tab">
                                <i class="fas fa-sliders-h mr-1"></i> Data Opsional
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content" id="editGuruTabsContent">
                    <div class="tab-pane fade show active" id="editTabPokok" role="tabpanel">
                    <div class="row">
                        <div class="col-md-4 mb-3 text-center">
                            <label class="d-block font-weight-bold">Foto Profil (3:4)</label>
                            <img id="editPreviewPhotoProfil" src="/images/no-photo.jpg" alt="Preview Photo"
                                class="img-thumbnail mx-auto d-block" style="width: 100%; max-width: 165px; height: 220px; object-fit: cover;">
                            <div class="mt-2 d-flex justify-content-center" style="gap: 6px;">
                                <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('editPhotoProfilInput').click()">
                                    <i class="fas fa-upload"></i> Upload
                                </button>
                                <button type="button" class="btn btn-sm btn-success" onclick="GuruFotoProfil.openCamera('editPreviewPhotoProfil', 'editFotoProfilCropped')">
                                    <i class="fas fa-camera"></i> Kamera
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="GuruFotoProfil.editCurrent('editPreviewPhotoProfil', 'editFotoProfilCropped')" title="Edit / Crop Ulang">
                                    <i class="fas fa-crop-alt"></i>
                                </button>
                            </div>
                            <small class="text-muted d-block mt-1">Rasio 3:4 (Pas Foto Studio)</small>
                            <input type="file" id="editPhotoProfilInput" accept=".jpg,.jpeg,.png,.webp,image/*" style="display:none;"
                                onchange="GuruFotoProfil.openFromFile(this, 'editPreviewPhotoProfil', 'editFotoProfilCropped')">
                            <input type="hidden" name="foto_profil_cropped" id="editFotoProfilCropped" value="">
                        </div>
                        <div class="col-md-8">
                    <div class="form-group">
                        <label for="edit_Status">Status</label>
                        <select class="form-control" id="edit_Status" name="Status" required>
                            <option value="">Pilih Status</option>
                            <option value="1">Aktif</option>
                            <option value="0">Tidak Aktif</option>
                        </select>
                        <div id="edit_StatusError" class="invalid-feedback"></div>
                    </div>

                    <div class="form-group">
                        <label for="edit_IdTpq">TPQ</label>
                        <select class="form-control" id="edit_IdTpq" name="IdTpq" required <?= session()->get('IdTpq') ? 'disabled' : '' ?>>
                            <option value="">Pilih TPQ</option>
                            <?php foreach ($tpq as $dataTpq): ?>
                                <option value="<?= $dataTpq['IdTpq'] ?>" data-nama="<?= $dataTpq['NamaTpq'] ?>">
                                    <?= $dataTpq['NamaTpq'] ?> - <?= $dataTpq['KelurahanDesa'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="edit_IdTpqError" class="invalid-feedback"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_NIK">NIK</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="edit_NIK" name="NIK" required pattern="[0-9]{16}" placeholder="Contoh: 1234567890123456" maxlength="16" disabled>
                                    <?php if (function_exists('in_groups') && in_groups('Admin')): ?>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-warning font-weight-bold" onclick="openUbahNikPopup(document.getElementById('edit_IdGuru').value)" title="Ubah NIK Guru di seluruh tabel">
                                            <i class="fas fa-exchange-alt"></i> Ubah
                                        </button>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div id="edit_NIKError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_NoHp">No Handphone</label>
                                <input type="text" class="form-control" id="edit_NoHp" name="NoHp" required pattern="^[0-9]{10,13}$" placeholder="Contoh: 081234567890">
                                <div id="edit_NoHpError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit_TanggalMulaiTugas">Tanggal Mulai Tugas</label>
                                <input type="date" class="form-control" id="edit_TanggalMulaiTugas" name="TanggalMulaiTugas" required>
                                <div id="edit_TanggalMulaiTugasError" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                        </div><!-- /.col-md-8 -->
                    </div><!-- /.row -->

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_GelarDepan">Gelar Depan</label>
                                <input type="text" class="form-control" id="edit_GelarDepan" name="GelarDepan" placeholder="Contoh: dr., Dr., Prof.">
                                <div id="edit_GelarDepanError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_Nama">Nama Lengkap</label>
                                <input type="text" class="form-control" id="edit_Nama" name="Nama" required>
                                <div id="edit_NamaError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_GelarBelakang">Gelar Belakang</label>
                                <input type="text" class="form-control" id="edit_GelarBelakang" name="GelarBelakang" placeholder="Contoh: S.Pd, S.Kom, M.Pd">
                                <div id="edit_GelarBelakangError" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_JenisKelamin">Jenis Kelamin</label>
                                <select class="form-control" id="edit_JenisKelamin" name="JenisKelamin" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                                <div id="edit_JenisKelaminError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_TempatLahir">Tempat Lahir</label>
                                <input type="text" class="form-control" id="edit_TempatLahir" name="TempatLahir" required>
                                <div id="edit_TempatLahirError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_TanggalLahir">Tanggal Lahir</label>
                                <input type="date" class="form-control" id="edit_TanggalLahir" name="TanggalLahir" required>
                                <div id="edit_TanggalLahirError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_PendidikanTerakhir">Pendidikan Terakhir</label>
                                <select class="form-control" id="edit_PendidikanTerakhir" name="PendidikanTerakhir" required>
                                    <option value="">Pilih Pendidikan</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="SMA">SMA</option>
                                    <option value="D1">D1</option>
                                    <option value="D2">D2</option>
                                    <option value="D3">D3</option>
                                    <option value="D4">D4</option>
                                    <option value="S1">S1</option>
                                    <option value="S2">S2</option>
                                    <option value="S3">S3</option>
                                </select>
                                <div id="edit_PendidikanTerakhirError" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_Alamat">Alamat</label>
                        <textarea class="form-control" id="edit_Alamat" name="Alamat" rows="3" required></textarea>
                        <div id="edit_AlamatError" class="invalid-feedback"></div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_Rt">RT</label>
                                <input type="text" class="form-control" id="edit_Rt" name="Rt" required>
                                <div id="edit_RtError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_Rw">RW</label>
                                <input type="text" class="form-control" id="edit_Rw" name="Rw" required>
                                <div id="edit_RwError" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_Provinsi">Provinsi</label>
                                <select class="form-control" id="edit_Provinsi" name="Provinsi"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_Kabupaten">Kabupaten / Kota</label>
                                <select class="form-control" id="edit_Kabupaten" name="Kabupaten"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_Kecamatan">Kecamatan</label>
                                <select class="form-control" id="edit_Kecamatan" name="Kecamatan"></select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit_KelurahanDesa">Kelurahan/Desa</label>
                                <select class="form-control" id="edit_KelurahanDesa" name="KelurahanDesa" required>
                                    <option value="">Pilih Kelurahan/Desa</option>
                                </select>
                                <div id="edit_KelurahanDesaError" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_NoRekBpr">Rekening BPR Insentif Kabupaten</label>
                                <input type="text" class="form-control" id="edit_NoRekBpr" name="NoRekBpr" placeholder="Nomor Rekening BPR (Optional)">
                                <div id="edit_NoRekBprError" class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="edit_NoRekRiauKepri">Rekening BRK Insentif Provinsi</label>
                                <input type="text" class="form-control" id="edit_NoRekRiauKepri" name="NoRekRiauKepri" placeholder="Nomor Rekening BRK (Optional)">
                                <div id="edit_NoRekRiauKepriError" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                    </div><!-- /#editTabPokok -->

                    <div class="tab-pane fade" id="editTabOpsional" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_Npwp">NPWP</label>
                                    <input type="text" class="form-control" id="edit_Npwp" name="Npwp" placeholder="Nomor NPWP (Opsional)">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_NoSk">No. SK Pengangkatan</label>
                                    <input type="text" class="form-control" id="edit_NoSk" name="NoSk" placeholder="Nomor SK (Opsional)">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_Profesi">Profesi / Pekerjaan Utama</label>
                                    <select class="form-control" id="edit_Profesi" name="Profesi">
                                        <option value="">-- Pilih Profesi --</option>
                                        <?php foreach (\App\Models\GuruModel::PROFESI_OPTIONS as $opt): ?>
                                            <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_Jabatan">Jabatan di Lembaga</label>
                                    <select class="form-control" id="edit_Jabatan" name="Jabatan">
                                        <option value="">-- Pilih Jabatan --</option>
                                        <?php foreach (\App\Models\GuruModel::JABATAN_OPTIONS as $opt): ?>
                                            <option value="<?= esc($opt) ?>"><?= esc($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="edit_AlamatTugas">Alamat Tempat Tugas</label>
                            <textarea class="form-control" id="edit_AlamatTugas" name="AlamatTugas" rows="2" placeholder="Alamat lengkap tempat bertugas (Opsional)"></textarea>
                        </div>
                    </div><!-- /#editTabOpsional -->
                    </div><!-- /.tab-content -->
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="updateGuru()">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<?= $this->include('backend/guru/wilayahCascadingJs'); ?>
<?= $this->include('backend/guru/fotoProfilCropperJs'); ?>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script>
    function executeDeleteGuruPermanent(IdGuru) {
        Swal.fire({
            title: 'Menghapus...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('<?= base_url('backend/guru/delete/') ?>' + encodeURIComponent(IdGuru), {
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
                        text: data.message || 'Data guru berhasil dihapus.',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Gagal menghapus data guru.');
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

    function executeNonaktifkanGuru(IdGuru) {
        Swal.fire({
            title: 'Menonaktifkan Guru...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('<?= base_url('backend/guru/nonaktifkan/') ?>' + encodeURIComponent(IdGuru), {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Guru Dinonaktifkan!',
                        text: data.message || 'Status guru diubah menjadi Tidak Aktif. Data histori tetap aman.',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Gagal menonaktifkan guru.');
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat menonaktifkan guru.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    function deleteGuru(IdGuru, namaGuru) {
        Swal.fire({
            title: 'Memeriksa Keterkaitan Data...',
            text: 'Mengecek penggunaan ID Guru pada tabel histori lainnya.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('<?= base_url('backend/guru/check-delete-safety/') ?>' + encodeURIComponent(IdGuru), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(res => {
                if (!res.success) {
                    throw new Error(res.message || 'Gagal memeriksa keterkaitan data guru.');
                }

                const escHtml = (s) => $('<div>').text(String(s ?? '')).html();
                const displayNama = res.guru?.Nama || namaGuru;
                const isAktif = res.guru?.isAktif !== false;
                const related = Array.isArray(res.relatedTables) ? res.relatedTables : [];

                if (res.isSafe) {
                    // STATUS AMAN: belum ada relasi di tabel lain
                    Swal.fire({
                        title: 'Konfirmasi Hapus Data Guru',
                        icon: 'success',
                        html: `
                            <div class="mb-2">
                                <span class="badge badge-success px-3 py-1" style="font-size: 0.9rem;">
                                    <i class="fas fa-shield-alt mr-1"></i> STATUS: AMAN DIHAPUS
                                </span>
                            </div>
                            <p class="mb-2">
                                Guru <strong>${escHtml(displayNama)}</strong> (ID: <code>${escHtml(IdGuru)}</code>) belum memiliki keterkaitan data pada tabel histori lainnya (<strong>0 relasi</strong>).
                            </p>
                            <div class="alert alert-light border text-left small mb-0">
                                <i class="fas fa-info-circle text-success mr-1"></i>
                                Penghapusan permanen <strong>aman dilakukan</strong> karena tidak akan menghilangkan data histori penilaian, absensi, berkas, maupun insentif.
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus Permanen',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            executeDeleteGuruPermanent(IdGuru);
                        }
                    });
                    return;
                }

                // STATUS DANGER: sudah ada relasi di tabel lain
                let listHtml = '<ul class="list-group list-group-flush text-left small border rounded mb-2" style="max-height: 170px; overflow-y: auto;">';
                related.forEach(item => {
                    listHtml += `<li class="list-group-item py-1 px-2 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-database text-danger mr-1"></i> ${escHtml(item.label)}</span>
                        <span class="badge badge-danger badge-pill">${escHtml(item.count)} data</span>
                    </li>`;
                });
                listHtml += '</ul>';

                if (!res.isAdmin) {
                    // NON-ADMIN (LEMBAGA): Blokir hapus permanen, arahkan ke Nonaktifkan Guru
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
                                Guru <strong>${escHtml(displayNama)}</strong> (ID: <code>${escHtml(IdGuru)}</code>) sudah digunakan pada
                                <strong>${escHtml(res.totalRelated)} data</strong> di <strong>${related.length} tabel histori</strong>:
                            </p>
                            ${listHtml}
                            <div class="alert alert-warning text-left small mb-0">
                                <strong>Informasi untuk Admin Lembaga:</strong><br>
                                Untuk mencegah hilangnya data histori, Lembaga <strong>tidak diizinkan menghapus permanen</strong> guru yang sudah memiliki riwayat data.
                                ${isAktif
                                    ? 'Silakan gunakan opsi <strong>Nonaktifkan Guru</strong> di bawah ini, atau hubungi <strong>Admin Utama</strong> jika memang perlu dihapus permanen.'
                                    : 'Guru ini sudah berstatus <strong>Tidak Aktif</strong>. Hubungi <strong>Admin Utama</strong> jika memang perlu dihapus permanen.'}
                            </div>
                        `,
                        showConfirmButton: isAktif,
                        confirmButtonColor: '#f39c12',
                        confirmButtonText: '<i class="fas fa-user-slash mr-1"></i> Nonaktifkan Guru',
                        showCancelButton: true,
                        cancelButtonColor: '#6c757d',
                        cancelButtonText: isAktif ? 'Batal' : 'Tutup'
                    }).then((result) => {
                        if (result.isConfirmed && isAktif) {
                            executeNonaktifkanGuru(IdGuru);
                        }
                    });
                } else {
                    // ADMIN UTAMA: Tampilkan peringatan DANGER + opsi Nonaktifkan atau Hapus Permanen
                    Swal.fire({
                        title: 'Peringatan Hapus Guru (Admin)',
                        icon: 'warning',
                        width: 560,
                        html: `
                            <div class="mb-2">
                                <span class="badge badge-danger px-3 py-1" style="font-size: 0.9rem;">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> STATUS: DANGER (${escHtml(res.totalRelated)} DATA TERKAIT)
                                </span>
                            </div>
                            <p class="small mb-2">
                                Guru <strong>${escHtml(displayNama)}</strong> (ID: <code>${escHtml(IdGuru)}</code>) masih tercatat pada
                                <strong>${related.length} tabel histori</strong> berikut:
                            </p>
                            ${listHtml}
                            <div class="alert alert-danger text-left small mb-0">
                                Menghapus permanen dapat membuat data histori kehilangan referensi guru. Disarankan memilih <strong>Nonaktifkan Saja</strong> kecuali benar-benar diperlukan.
                            </div>
                        `,
                        showCancelButton: true,
                        showDenyButton: isAktif,
                        confirmButtonColor: '#d33',
                        denyButtonColor: '#f39c12',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fas fa-trash mr-1"></i> Tetap Hapus Permanen',
                        denyButtonText: '<i class="fas fa-user-slash mr-1"></i> Nonaktifkan Saja',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            executeDeleteGuruPermanent(IdGuru);
                        } else if (result.isDenied) {
                            executeNonaktifkanGuru(IdGuru);
                        }
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat memeriksa data guru.',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    let wilayahEditCtrl = null;

    function setSelectCaseInsensitive(selectEl, rawVal) {
        if (!selectEl) return;
        Array.from(selectEl.options).forEach(opt => {
            if (opt.dataset.customOption === '1') opt.remove();
        });
        const val = String(rawVal || '').trim();
        if (!val) {
            selectEl.value = '';
            return;
        }
        const upper = val.toUpperCase();
        for (let i = 0; i < selectEl.options.length; i++) {
            if (selectEl.options[i].value.toUpperCase() === upper) {
                selectEl.selectedIndex = i;
                return;
            }
        }
        const opt = document.createElement('option');
        opt.value = val;
        opt.textContent = val;
        opt.dataset.customOption = '1';
        selectEl.appendChild(opt);
        selectEl.value = val;
    }

    function editGuru(id) {
        // Ambil data guru dari server
        fetch('<?= base_url('backend/guru/getData/') ?>' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const guru = data.data;

                    // Reset form terlebih dahulu
                    document.getElementById('editGuruForm').reset();
                    $('#edit-tab-pokok').tab('show');
                    document.getElementById('editFotoProfilCropped').value = '';
                    document.getElementById('editPreviewPhotoProfil').src = guru.LinkPhoto
                        ? ('<?= base_url('uploads/profil/user/') ?>' + guru.LinkPhoto)
                        : '/images/no-photo.jpg';
                    document.getElementById('edit_Npwp').value = guru.Npwp || '';
                    document.getElementById('edit_NoSk').value = guru.NoSk || '';
                    setSelectCaseInsensitive(document.getElementById('edit_Profesi'), guru.Profesi || '');
                    setSelectCaseInsensitive(document.getElementById('edit_Jabatan'), guru.Jabatan || '');
                    document.getElementById('edit_AlamatTugas').value = guru.AlamatTugas || '';

                    // Isi form dengan data guru
                    document.getElementById('edit_IdGuru').value = guru.IdGuru;

                    // Set TPQ
                    const tpqSelect = document.getElementById('edit_IdTpq');
                    for (let i = 0; i < tpqSelect.options.length; i++) {
                        if (tpqSelect.options[i].value === guru.IdTpq) {
                            tpqSelect.selectedIndex = i;
                            break;
                        }
                    }
                    // untuk status
                    const statusSelect = document.getElementById('edit_Status');
                    for (let i = 0; i < statusSelect.options.length; i++) {
                        if (statusSelect.options[i].value === guru.Status) {
                            statusSelect.selectedIndex = i;
                            break;
                        }
                    }
                    document.getElementById('edit_NIK').value = guru.IdGuru;
                    document.getElementById('edit_NoHp').value = guru.NoHp;
                    document.getElementById('edit_TanggalMulaiTugas').value = guru.TanggalMulaiTugas;
                    document.getElementById('edit_GelarDepan').value = guru.GelarDepan || '';

                    // Format nama dengan kapital
                    const namaInput = document.getElementById('edit_Nama');
                    namaInput.value = guru.Nama;
                    formatKapital(namaInput);

                    document.getElementById('edit_GelarBelakang').value = guru.GelarBelakang || '';

                    // Set Jenis Kelamin
                    const jenisKelaminSelect = document.getElementById('edit_JenisKelamin');
                    for (let i = 0; i < jenisKelaminSelect.options.length; i++) {
                        if (jenisKelaminSelect.options[i].value.toUpperCase() === guru.JenisKelamin.toUpperCase()) {
                            jenisKelaminSelect.selectedIndex = i;
                            break;
                        }
                    }

                    // Format tempat lahir dengan kapital
                    const tempatLahirInput = document.getElementById('edit_TempatLahir');
                    tempatLahirInput.value = guru.TempatLahir;
                    formatKapital(tempatLahirInput);

                    document.getElementById('edit_TanggalLahir').value = guru.TanggalLahir;

                    // Set Pendidikan Terakhir
                    const pendidikanSelect = document.getElementById('edit_PendidikanTerakhir');
                    let pendidikanValue = guru.PendidikanTerakhir;

                    // Konversi nilai pendidikan
                    if (pendidikanValue.includes('/')) {
                        // Hapus "/SEDERAJAT" dan spasi di sekitar "/"
                        pendidikanValue = pendidikanValue.split('/')[0].trim().toUpperCase();
                    } else {
                        pendidikanValue = pendidikanValue.toUpperCase();
                    }

                    // Konversi nilai khusus
                    if (pendidikanValue === 'SETARATA') {
                        pendidikanValue = 'S1';
                    } else if (pendidikanValue === 'DIPLOMA') {
                        pendidikanValue = 'D3';
                    }

                    for (let i = 0; i < pendidikanSelect.options.length; i++) {
                        if (pendidikanSelect.options[i].value.toUpperCase() === pendidikanValue) {
                            pendidikanSelect.selectedIndex = i;
                            break;
                        }
                    }

                    // Format alamat dengan kapital
                    const alamatInput = document.getElementById('edit_Alamat');
                    alamatInput.value = guru.Alamat;
                    formatKapital(alamatInput);

                    document.getElementById('edit_Rt').value = guru.Rt;
                    document.getElementById('edit_Rw').value = guru.Rw;

                    if (wilayahEditCtrl) {
                        wilayahEditCtrl.setValues(
                            guru.Provinsi || 'Kepulauan Riau',
                            guru.Kabupaten || 'Kabupaten Bintan',
                            guru.Kecamatan || '',
                            guru.KelurahanDesa || ''
                        );
                    } else {
                        const kelurahanSelect = document.getElementById('edit_KelurahanDesa');
                        for (let i = 0; i < kelurahanSelect.options.length; i++) {
                            if (kelurahanSelect.options[i].value.toUpperCase() === (guru.KelurahanDesa || '').toUpperCase()) {
                                kelurahanSelect.selectedIndex = i;
                                break;
                            }
                        }
                    }

                    document.getElementById('edit_TempatTugas').value = guru.TempatTugas;
                    document.getElementById('edit_NoRekBpr').value = guru.NoRekBpr || '';
                    document.getElementById('edit_NoRekRiauKepri').value = guru.NoRekRiauKepri || '';

                    // Tampilkan modal
                    $('#editGuruModal').modal('show');
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message || 'Gagal mengambil data guru',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Error!',
                    text: 'Terjadi kesalahan saat mengambil data guru',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    function updateGuru() {
        const form = document.getElementById('editGuruForm');
        const formData = new FormData(form);

        // Tambahkan IdTpq dari session jika select disabled
        const tpqSelect = document.getElementById('edit_IdTpq');
        if (tpqSelect.disabled) {
            formData.set('IdTpq', '<?= session()->get('IdTpq') ?>');
        }

        fetch('<?= base_url('backend/guru/update') ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: data.message || 'Data guru berhasil diperbarui',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    // Tampilkan error validasi jika ada
                    if (data.errors) {
                        let errorMessage = data.message || 'Validasi gagal:\n';
                        // Mapping nama field dari backend ke frontend
                        const fieldMapping = {
                            'IdGuru': 'NIK', // NIK adalah field yang ditampilkan, tapi backend menggunakan IdGuru
                            'TempatTugas': 'TempatTugas'
                        };

                        for (const field in data.errors) {
                            errorMessage += `- ${data.errors[field]}\n`;
                            // Tampilkan error di field yang sesuai
                            const mappedField = fieldMapping[field] || field;
                            const errorElement = document.getElementById('edit_' + mappedField + 'Error');
                            const inputElement = document.getElementById('edit_' + mappedField);

                            // Jika tidak ditemukan dengan mapping, coba langsung dengan nama field
                            if (!errorElement || !inputElement) {
                                const directErrorElement = document.getElementById('edit_' + field + 'Error');
                                const directInputElement = document.getElementById('edit_' + field);
                                if (directErrorElement && directInputElement) {
                                    directErrorElement.textContent = data.errors[field];
                                    directErrorElement.style.display = 'block';
                                    directInputElement.classList.add('is-invalid');
                                }
                            } else {
                                errorElement.textContent = data.errors[field];
                                errorElement.style.display = 'block';
                                inputElement.classList.add('is-invalid');
                            }
                        }
                        Swal.fire({
                            title: 'Validasi Gagal!',
                            text: errorMessage,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    } else {
                        throw new Error(data.message || 'Gagal memperbarui data guru');
                    }
                }
            })
            .catch(error => {
                Swal.fire({
                    title: 'Gagal!',
                    text: error.message || 'Terjadi kesalahan saat memperbarui data',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            });
    }

    // Fungsi validasi nomor (NIK/KK)
    function validasiNomorKkNik(inputId) {
        const input = document.getElementById(inputId);
        if (!input) return;

        const errorElement = document.getElementById(inputId + 'Error');
        if (!errorElement) {
            console.error(`Error element for ${inputId} not found`);
            return;
        }

        function validasiNomor(input) {
            const nilai = input.value.replace(/\D/g, '');
            const pola = /^[1-9]\d{15}$/;
            const docTypeLabel = 'NIK';

            if (nilai === '') {
                tampilkanError(`${docTypeLabel} harus diisi.`);
                return false;
            }

            if (!pola.test(nilai)) {
                tampilkanError(`${docTypeLabel} harus 16 digit dan tidak boleh diawali dengan angka 0.`);
                return false;
            }

            if (nilai === '0000000000000000') {
                tampilkanError(`${docTypeLabel} tidak boleh semua angka 0.`);
                return false;
            }

            sembunyikanError();
            return true;
        }

        function tampilkanError(pesan) {
            errorElement.textContent = pesan;
            errorElement.style.display = 'block';
            input.classList.add('is-invalid');
        }

        function sembunyikanError() {
            errorElement.style.display = 'none';
            input.classList.remove('is-invalid');
        }

        input.addEventListener('input', function(e) {
            let nilai = e.target.value.replace(/\D/g, '');
            // Batasi maksimal 16 digit
            if (nilai.length > 16) {
                nilai = nilai.slice(0, 16);
            }
            e.target.value = nilai;
            validasiNomor(this);
        });

        input.addEventListener('blur', function() {
            if (validasiNomor(this)) {
                const nikValue = this.value;

                // Cek ke database jika validasi format berhasil
                $.ajax({
                    url: '<?= base_url('backend/guru/validateNik') ?>',
                    type: 'POST',
                    data: {
                        IdGuru: nikValue
                    },
                    beforeSend: function() {
                        // Tampilkan loading indicator jika diperlukan
                        input.classList.add('is-loading');
                    },
                    success: function(response) {
                        input.classList.remove('is-loading');

                        // Cek apakah format valid
                        if (response.valid === false) {
                            tampilkanError(response.message || 'Format NIK tidak valid');
                            return;
                        }

                        // Cek apakah NIK sudah terdaftar
                        if (response.exists) {
                            const errorMsg = `NIK ${response.data.IdGuru} sudah terdaftar atas nama ${response.data.Nama} di ${response.data.TempatTugas}!`;
                            tampilkanError(errorMsg);

                            // Tampilkan popup SweetAlert
                            Swal.fire({
                                title: 'NIK Sudah Terdaftar!',
                                html: `<div style="text-align: left;">
                                        <p><strong>NIK:</strong> ${response.data.IdGuru}</p>
                                        <p><strong>Nama:</strong> ${response.data.Nama}</p>
                                        <p><strong>TPQ:</strong> ${response.data.TempatTugas || '-'}</p>
                                       </div>`,
                                icon: 'warning',
                                confirmButtonText: 'OK',
                                confirmButtonColor: '#3085d6',
                                allowOutsideClick: false
                            });
                        } else {
                            // NIK belum terdaftar, sembunyikan error
                            sembunyikanError();
                        }
                    },
                    error: function(xhr, status, error) {
                        input.classList.remove('is-loading');
                        console.error('Error checking NIK:', error);

                        // Tampilkan error di field
                        tampilkanError('Terjadi kesalahan saat mengecek NIK. Silakan coba lagi.');

                        // Tampilkan popup error
                        Swal.fire({
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat mengecek NIK. Silakan coba lagi.',
                            icon: 'error',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#3085d6'
                        });
                    }
                });
            }
        });
    }

    // Fungsi validasi RT/RW
    function validasiRtRw() {
        const rtInput = document.getElementById('edit_Rt');
        const rwInput = document.getElementById('edit_Rw');
        const rtError = document.getElementById('edit_RtError');
        const rwError = document.getElementById('edit_RwError');

        function validasiNomor(input, errorElement, label) {
            const nilai = input.value.replace(/\D/g, '');
            input.value = nilai;

            if (nilai === '') {
                tampilkanError(`${label} harus diisi.`);
                return false;
            }

            if (nilai === '0') {
                tampilkanError(`${label} tidak boleh 0.`);
                return false;
            }

            if (parseInt(nilai) > 999) {
                tampilkanError(`${label} tidak boleh lebih dari 999.`);
                input.value = nilai.slice(0, 3);
                return false;
            }

            function tampilkanError(pesan) {
                errorElement.textContent = pesan;
                errorElement.style.display = 'block';
                input.classList.add('is-invalid');
            }

            function sembunyikanError() {
                errorElement.style.display = 'none';
                input.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        rtInput.addEventListener('input', function(e) {
            validasiNomor(this, rtError, 'RT');
        });

        rtInput.addEventListener('blur', function() {
            validasiNomor(this, rtError, 'RT');
        });

        rwInput.addEventListener('input', function(e) {
            validasiNomor(this, rwError, 'RW');
        });

        rwInput.addEventListener('blur', function() {
            validasiNomor(this, rwError, 'RW');
        });
    }

    // Fungsi validasi TPQ
    function validasiTpq() {
        const tpqSelect = document.getElementById('edit_IdTpq');
        const tpqError = document.getElementById('edit_IdTpqError');

        function validasiTpq() {
            const nilai = tpqSelect.value;

            if (nilai === '') {
                tampilkanError('TPQ harus dipilih.');
                return false;
            }

            function tampilkanError(pesan) {
                tpqError.textContent = pesan;
                tpqError.style.display = 'block';
                tpqSelect.classList.add('is-invalid');
            }

            function sembunyikanError() {
                tpqError.style.display = 'none';
                tpqSelect.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        tpqSelect.addEventListener('change', function() {
            validasiTpq();
        });

        tpqSelect.addEventListener('blur', function() {
            validasiTpq();
        });
    }

    // Fungsi validasi gelar depan
    function validasiGelarDepan() {
        const gelarDepanInput = document.getElementById('edit_GelarDepan');
        const gelarDepanError = document.getElementById('edit_GelarDepanError');

        function validasiGelarDepan() {
            const nilai = gelarDepanInput.value.trim();

            if (nilai === '') {
                sembunyikanError();
                return true;
            }

            const pola = /^(dr\.|Dr\.|Prof\.)$/;

            if (!pola.test(nilai)) {
                tampilkanError('Format gelar depan tidak valid. Contoh: dr., Dr., Prof.');
                return false;
            }

            function tampilkanError(pesan) {
                gelarDepanError.textContent = pesan;
                gelarDepanError.style.display = 'block';
                gelarDepanInput.classList.add('is-invalid');
            }

            function sembunyikanError() {
                gelarDepanError.style.display = 'none';
                gelarDepanInput.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        gelarDepanInput.addEventListener('input', function() {
            validasiGelarDepan();
        });

        gelarDepanInput.addEventListener('blur', function() {
            validasiGelarDepan();
        });
    }

    // Fungsi validasi gelar belakang
    function validasiGelarBelakang() {
        const gelarBelakangInput = document.getElementById('edit_GelarBelakang');
        const gelarBelakangError = document.getElementById('edit_GelarBelakangError');

        function validasiGelarBelakang() {
            const nilai = gelarBelakangInput.value.trim();

            if (nilai === '') {
                sembunyikanError();
                return true;
            }

            const pola = /^[A-Z]\.([A-Za-z]+\.?)+$/;

            if (!pola.test(nilai)) {
                tampilkanError('Format gelar belakang tidak valid. Contoh: S.Pd, S.Kom, M.Pd');
                return false;
            }

            function tampilkanError(pesan) {
                gelarBelakangError.textContent = pesan;
                gelarBelakangError.style.display = 'block';
                gelarBelakangInput.classList.add('is-invalid');
            }

            function sembunyikanError() {
                gelarBelakangError.style.display = 'none';
                gelarBelakangInput.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        gelarBelakangInput.addEventListener('input', function() {
            validasiGelarBelakang();
        });

        gelarBelakangInput.addEventListener('blur', function() {
            validasiGelarBelakang();
        });
    }

    // Fungsi untuk mengatur Kelurahan/Desa berdasarkan TPQ
    function setKelurahanDesa() {
        const tpqSelect = document.getElementById('edit_IdTpq');
        const kelurahanSelect = document.getElementById('edit_KelurahanDesa');

        tpqSelect.addEventListener('change', function() {
            const selectedTpq = this.options[this.selectedIndex].text;
            const parts = selectedTpq.split('-');
            if (parts.length > 1) {
                const kelurahan = parts[1].trim();
                let found = false;
                for (let i = 0; i < kelurahanSelect.options.length; i++) {
                    const option = kelurahanSelect.options[i];
                    if (option.value.toLowerCase() === kelurahan.toLowerCase()) {
                        kelurahanSelect.value = option.value;
                        found = true;
                        break;
                    }
                }
            }
        });

        if (tpqSelect.value) {
            const selectedTpq = tpqSelect.options[tpqSelect.selectedIndex];
            const parts = selectedTpq.text.split('-');
            if (parts.length > 1) {
                const kelurahan = parts[1].trim();
                let found = false;
                for (let i = 0; i < kelurahanSelect.options.length; i++) {
                    const option = kelurahanSelect.options[i];
                    if (option.value.toLowerCase() === kelurahan.toLowerCase()) {
                        kelurahanSelect.value = option.value;
                        found = true;
                        break;
                    }
                }
            }
        }
    }

    // Fungsi untuk memformat huruf kapital di awal kata
    function formatKapital(input) {
        // Pisahkan input menjadi kata-kata
        const words = input.value.split(' ');

        // Format setiap kata
        const formattedWords = words.map(word => {
            // Jika kata kosong, kembalikan kosong
            if (!word.trim()) return word;

            // Ubah huruf pertama menjadi kapital dan sisanya kecil
            return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
        });

        // Gabungkan kembali dengan spasi
        input.value = formattedWords.join(' ');
    }

    // Fungsi untuk validasi input dengan huruf kapital
    function validasiKapital() {
        const inputs = ['edit_Nama', 'edit_TempatLahir', 'edit_KelurahanDesa', 'edit_Alamat'];

        inputs.forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                // Format saat input berubah
                input.addEventListener('input', function() {
                    formatKapital(this);
                });

                // Format saat input kehilangan fokus
                input.addEventListener('blur', function() {
                    formatKapital(this);
                });

                // Format saat nilai diisi secara programatik
                const originalValue = input.value;
                if (originalValue) {
                    input.value = originalValue;
                    formatKapital(input);
                }
            }
        });
    }

    // Fungsi validasi nomor handphone
    function validasiNoHp() {
        const noHpInput = document.getElementById('edit_NoHp');
        const noHpError = document.getElementById('edit_NoHpError');

        function validasiNoHp() {
            const nilai = noHpInput.value.replace(/\D/g, '');
            noHpInput.value = nilai;

            if (nilai === '') {
                tampilkanError('Nomor handphone harus diisi.');
                return false;
            }

            if (nilai.length < 10 || nilai.length > 13) {
                tampilkanError('Nomor handphone harus 10-13 digit.');
                return false;
            }

            if (!nilai.startsWith('0')) {
                tampilkanError('Nomor handphone harus diawali dengan angka 0.');
                return false;
            }

            const operator = nilai.substring(0, 4);
            const validOperators = ['0811', '0812', '0813', '0814', '0815', '0816', '0817', '0818', '0819', '0821', '0822', '0823', '0828', '0831', '0832', '0833', '0838', '0852', '0853', '0855', '0856', '0857', '0858', '0859', '0877', '0878', '0879', '0881', '0882', '0883', '0884', '0885', '0886', '0887', '0888', '0889', '0895', '0896', '0897', '0898', '0899', '0907', '0908', '0909', '0911', '0912', '0913', '0914', '0915', '0916', '0917', '0918', '0919', '0921', '0922', '0923', '0924', '0925', '0926', '0927', '0928', '0929', '0931', '0932', '0933', '0934', '0935', '0936', '0937', '0938', '0939', '0941', '0942', '0943', '0944', '0945', '0946', '0947', '0948', '0949', '0951', '0952', '0953', '0954', '0955', '0956', '0957', '0958', '0959', '0961', '0962', '0963', '0964', '0965', '0966', '0967', '0968', '0969', '0971', '0972', '0973', '0974', '0975', '0976', '0977', '0978', '0979', '0981', '0982', '0983', '0984', '0985', '0986', '0987', '0988', '0989', '0991', '0992', '0993', '0994', '0995', '0996', '0997', '0998', '0999'];

            if (!validOperators.includes(operator)) {
                tampilkanError('Nomor handphone tidak valid. Pastikan menggunakan operator yang benar.');
                return false;
            }

            function tampilkanError(pesan) {
                noHpError.textContent = pesan;
                noHpError.style.display = 'block';
                noHpInput.classList.add('is-invalid');
            }

            function sembunyikanError() {
                noHpError.style.display = 'none';
                noHpInput.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        noHpInput.addEventListener('input', function() {
            validasiNoHp();
        });

        noHpInput.addEventListener('blur', function() {
            validasiNoHp();
        });
    }

    // Fungsi untuk mengatur TempatTugas berdasarkan TPQ yang dipilih
    function setTempatTugas() {
        const tpqSelect = document.getElementById('edit_IdTpq');
        const tempatTugasInput = document.getElementById('edit_TempatTugas');

        tpqSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                tempatTugasInput.value = selectedOption.getAttribute('data-nama');
            } else {
                tempatTugasInput.value = '';
            }
        });

        if (tpqSelect.value) {
            const selectedOption = tpqSelect.options[tpqSelect.selectedIndex];
            tempatTugasInput.value = selectedOption.getAttribute('data-nama');
        }
    }

    // Fungsi validasi nomor rekening BPR (maksimal 11 digit angka)
    function validasiNoRekBpr() {
        const noRekBprInput = document.getElementById('edit_NoRekBpr');
        const noRekBprError = document.getElementById('edit_NoRekBprError');

        if (!noRekBprInput || !noRekBprError) return;

        function validasiNoRek(input) {
            const nilai = input.value.replace(/\D/g, ''); // Hapus karakter non-digit
            input.value = nilai;

            // Jika kosong, tidak perlu validasi (optional)
            if (nilai === '') {
                sembunyikanError();
                return true;
            }

            // Validasi harus angka
            if (!/^\d+$/.test(nilai)) {
                tampilkanError('Nomor rekening BPR harus berupa angka.');
                return false;
            }

            // Validasi maksimal 11 digit
            if (nilai.length > 11) {
                tampilkanError('Nomor rekening BPR maksimal 11 digit.');
                input.value = nilai.slice(0, 11);
                return false;
            }

            function tampilkanError(pesan) {
                noRekBprError.textContent = pesan;
                noRekBprError.style.display = 'block';
                input.classList.add('is-invalid');
            }

            function sembunyikanError() {
                noRekBprError.style.display = 'none';
                input.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        noRekBprInput.addEventListener('input', function() {
            validasiNoRek(this);
        });

        noRekBprInput.addEventListener('blur', function() {
            validasiNoRek(this);
        });
    }

    // Fungsi validasi nomor rekening BRK (maksimal 10 digit angka)
    function validasiNoRekRiauKepri() {
        const noRekRiauKepriInput = document.getElementById('edit_NoRekRiauKepri');
        const noRekRiauKepriError = document.getElementById('edit_NoRekRiauKepriError');

        if (!noRekRiauKepriInput || !noRekRiauKepriError) return;

        function validasiNoRek(input) {
            const nilai = input.value.replace(/\D/g, ''); // Hapus karakter non-digit
            input.value = nilai;

            // Jika kosong, tidak perlu validasi (optional)
            if (nilai === '') {
                sembunyikanError();
                return true;
            }

            // Validasi harus angka
            if (!/^\d+$/.test(nilai)) {
                tampilkanError('Nomor rekening BRK harus berupa angka.');
                return false;
            }

            // Validasi maksimal 10 digit
            if (nilai.length > 10) {
                tampilkanError('Nomor rekening BRK maksimal 10 digit.');
                input.value = nilai.slice(0, 10);
                return false;
            }

            function tampilkanError(pesan) {
                noRekRiauKepriError.textContent = pesan;
                noRekRiauKepriError.style.display = 'block';
                input.classList.add('is-invalid');
            }

            function sembunyikanError() {
                noRekRiauKepriError.style.display = 'none';
                input.classList.remove('is-invalid');
            }

            sembunyikanError();
            return true;
        }

        noRekRiauKepriInput.addEventListener('input', function() {
            validasiNoRek(this);
        });

        noRekRiauKepriInput.addEventListener('blur', function() {
            validasiNoRek(this);
        });
    }

    // Inisialisasi validasi saat dokumen siap
    document.addEventListener('DOMContentLoaded', function() {
        validasiNomorKkNik('edit_NoHp');
        validasiRtRw();
        validasiTpq();
        validasiGelarDepan();
        validasiGelarBelakang();
        setKelurahanDesa();
        validasiKapital();
        validasiNoHp();
        setTempatTugas();
        validasiNoRekBpr();
        validasiNoRekRiauKepri();

        if (typeof window.initWilayahCascading === 'function') {
            wilayahEditCtrl = window.initWilayahCascading({
                baseUrl: '<?= rtrim(base_url(), '/') ?>',
                provSel: '#edit_Provinsi',
                kabSel:  '#edit_Kabupaten',
                kecSel:  '#edit_Kecamatan',
                kelSel:  '#edit_KelurahanDesa'
            });
        }
    });

    const table = initializeDataTableScrollX("#tabelGuru", [], {
        "pageLength": 25,
        "lengthChange": true
    });

    <?php if ($isAdmin || $isOperator): ?>
    // Filter TPQ dengan Select2
    const filterTpq = $('#filterTpq');
    let customFilterFunction = null;
    const filterStorageKey = 'guru_filter_tpq';
    const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
    const sessionIdTpq = '<?= $sessionIdTpq ?? '' ?>';

    // Inisialisasi Select2 untuk filter TPQ
    if (isAdmin) {
        // Admin: multiple select dengan Select2
        filterTpq.select2({
            placeholder: 'Pilih TPQ (bisa pilih beberapa)...',
            allowClear: true,
            width: '100%',
            theme: 'bootstrap4',
            language: 'id',
            closeOnSelect: false // Tidak menutup dropdown saat memilih (untuk multiple selection)
        });
    } else {
        // Operator: single select, disabled, sudah di-set ke TPQ mereka
        filterTpq.select2({
            placeholder: 'TPQ',
            allowClear: false,
            width: '100%',
            theme: 'bootstrap4',
            language: 'id',
            disabled: true
        });
    }

    // Fungsi untuk menyimpan filter TPQ ke localStorage (hanya untuk Admin)
    function saveFilterTpq() {
        if (isAdmin) {
            const selectedTpq = filterTpq.val() || [];
            // Simpan sebagai JSON array
            localStorage.setItem(filterStorageKey, JSON.stringify(selectedTpq));
        }
    }

    // Fungsi untuk memuat filter TPQ dari localStorage (hanya untuk Admin)
    function loadFilterTpq() {
        if (isAdmin) {
            try {
                const savedTpqStr = localStorage.getItem(filterStorageKey);
                if (savedTpqStr !== null && savedTpqStr !== '') {
                    let savedTpq = [];
                    try {
                        // Coba parse sebagai JSON array
                        savedTpq = JSON.parse(savedTpqStr);
                        if (!Array.isArray(savedTpq)) {
                            // Jika bukan array, coba sebagai single value (backward compatibility)
                            savedTpq = savedTpqStr ? [savedTpqStr] : [];
                        }
                    } catch (e) {
                        // Jika parse gagal, anggap sebagai single value (backward compatibility)
                        savedTpq = savedTpqStr ? [savedTpqStr] : [];
                    }

                    if (savedTpq.length > 0) {
                        // Validasi bahwa semua option ada
                        const validValues = [];
                        savedTpq.forEach(function(value) {
                            const optionExists = filterTpq.find('option[value="' + value + '"]').length > 0;
                            if (optionExists) {
                                validValues.push(value);
                            }
                        });

                        if (validValues.length > 0) {
                            filterTpq.val(validValues).trigger('change.select2');
                            // Trigger change event untuk menerapkan filter setelah Select2 siap
                            setTimeout(function() {
                                filterTpq.trigger('change');
                            }, 100);
                        }
                    }
                }
            } catch (e) {
                console.error('Error loading filter TPQ from localStorage:', e);
            }
        } else {
            // Untuk Operator, selalu set ke TPQ sendiri dan terapkan filter
            if (sessionIdTpq) {
                filterTpq.val(sessionIdTpq).trigger('change.select2');
                setTimeout(function() {
                    filterTpq.trigger('change');
                }, 100);
            }
        }
    }

    // Load filter saat halaman dimuat (setelah Select2 siap)
    setTimeout(function() {
        loadFilterTpq();
    }, 200);

    filterTpq.on('change', function() {
        // Untuk Operator, selalu set filter TPQ ke TPQ sendiri
        if (!isAdmin && sessionIdTpq) {
            filterTpq.val(sessionIdTpq);
        }

        const selectedTpq = $(this).val() || [];

        // Simpan filter ke localStorage (hanya untuk Admin)
        if (isAdmin) {
            saveFilterTpq();
        }

        // Hapus custom filter function yang lama jika ada
        if (customFilterFunction !== null) {
            const searchFunctions = $.fn.dataTable.ext.search;
            for (let i = searchFunctions.length - 1; i >= 0; i--) {
                if (searchFunctions[i] === customFilterFunction) {
                    searchFunctions.splice(i, 1);
                    break;
                }
            }
            customFilterFunction = null;
        }

        // Jika ada filter yang dipilih
        if (selectedTpq.length > 0) {
            // Pastikan selectedTpq adalah array
            const selectedTpqArray = Array.isArray(selectedTpq) ? selectedTpq : [selectedTpq];

            customFilterFunction = function(settings, data, dataIndex) {
                if (!settings || !settings.nTable || settings.nTable.id !== 'tabelGuru') {
                    return true;
                }

                try {
                    const row = table.row(dataIndex).node();
                    if (!row) {
                        return true;
                    }

                    const rowIdTpq = $(row).attr('data-idtpq') || '';
                    // Cek apakah rowIdTpq ada dalam array selectedTpqArray
                    return selectedTpqArray.indexOf(rowIdTpq) !== -1;
                } catch (e) {
                    console.error('Error in custom filter:', e);
                    return true;
                }
            };

            $.fn.dataTable.ext.search.push(customFilterFunction);
        }

        table.draw();
    });
    <?php endif; ?>
</script>
<?= $this->include('backend/guru/wilayahCascadingJs'); ?>
<?= $this->include('backend/guru/ubahNikGuruJs'); ?>
<?= $this->endSection(); ?>