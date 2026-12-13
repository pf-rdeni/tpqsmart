<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <!-- Card Informasi Alur Proses -->
            <div class="col-12">
                <div class="card card-info collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-info-circle"></i> Panduan Alur Proses Jadwal Peserta Ujian Munaqosah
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
                                        <strong>Filter Data Jadwal:</strong>
                                        <ul class="mt-2">
                                            <li>Pilih <strong>Tahun Ajaran</strong> yang ingin dilihat jadwalnya</li>
                                            <li>Pilih <strong>Type Ujian</strong> (Munaqosah/Pra-Munaqosah) - otomatis terisi untuk Operator/Panitia</li>
                                            <li>Klik tombol <span class="badge badge-primary"><i class="fas fa-sync-alt"></i> Muat</span> untuk memuat data jadwal</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2">
                                        <strong>Tambah Jadwal Baru:</strong>
                                        <ul class="mt-2">
                                            <li>Isi form input jadwal di bagian atas (background kuning):
                                                <ul>
                                                    <li><strong>Tahun Ajaran:</strong> Otomatis terisi, tidak dapat diubah</li>
                                                    <li><strong>Type Ujian:</strong> Pilih Munaqosah atau Pra-Munaqosah (otomatis terisi untuk Operator/Panitia)</li>
                                                    <li><strong>Tanggal:</strong> Pilih tanggal ujian</li>
                                                    <li><strong>Jam:</strong> Pilih waktu ujian</li>
                                                    <li><strong>IdTpq-NamaTpq:</strong> Pilih TPQ yang akan mengikuti ujian</li>
                                                    <li><strong>Group:</strong> Pilih grup peserta (Group 1-8)</li>
                                                </ul>
                                            </li>
                                            <li>Klik tombol <span class="badge badge-success"><i class="fas fa-plus"></i> Add</span> untuk menambahkan jadwal</li>
                                            <li>Jadwal baru akan muncul di tabel</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2">
                                        <strong>Lihat Tabel Jadwal:</strong>
                                        <ul class="mt-2">
                                            <li>Tabel menampilkan semua jadwal dengan informasi:
                                                <ul>
                                                    <li><strong>Group:</strong> Grup peserta ujian</li>
                                                    <li><strong>Tanggal:</strong> Tanggal pelaksanaan ujian</li>
                                                    <li><strong>Waktu:</strong> Jam pelaksanaan ujian</li>
                                                    <li><strong>Nama TPQ:</strong> Nama TPQ yang mengikuti ujian</li>
                                                    <li><strong>Desa/Kelurahan:</strong> Lokasi TPQ</li>
                                                    <li><strong>Jumlah:</strong> Jumlah peserta dalam grup tersebut</li>
                                                </ul>
                                            </li>
                                        </ul>
                                    </li>
                                    <li class="mb-2">
                                        <strong>Edit Jadwal:</strong>
                                        <ul class="mt-2">
                                            <li>Klik tombol <span class="badge badge-warning"><i class="fas fa-edit"></i></span> pada baris jadwal yang ingin diedit</li>
                                            <li>Modal edit akan muncul dengan form yang dapat diubah</li>
                                            <li>Ubah data yang diperlukan (Group, Tanggal, Jam, TPQ, Type Ujian)</li>
                                            <li>Klik <strong>Simpan</strong> untuk menyimpan perubahan</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2">
                                        <strong>Hapus Jadwal:</strong>
                                        <ul class="mt-2">
                                            <li>Klik tombol <span class="badge badge-danger"><i class="fas fa-trash"></i></span> pada baris jadwal yang ingin dihapus</li>
                                            <li>Konfirmasi penghapusan di popup yang muncul</li>
                                        </ul>
                                    </li>
                                    <li class="mb-2">
                                        <strong>Print PDF Jadwal:</strong>
                                        <ul class="mt-2">
                                            <li>Klik tombol <span class="badge badge-danger"><i class="fas fa-file-pdf"></i> Print PDF</span> untuk mencetak jadwal ke PDF</li>
                                            <li>PDF akan menampilkan semua jadwal sesuai filter yang dipilih</li>
                                        </ul>
                                    </li>
                                </ol>

                                <div class="alert alert-info mb-0">
                                    <h5 class="alert-heading"><i class="fas fa-lightbulb"></i> Tips:</h5>
                                    <ul class="mb-0">
                                        <li><strong>Filter Berdasarkan Role:</strong>
                                            <ul>
                                                <li><strong>Admin:</strong> Dapat memilih semua Type Ujian dan TPQ</li>
                                                <li><strong>Operator/Panitia TPQ:</strong> Hanya melihat Pra-Munaqosah, Type Ujian otomatis terisi dan tidak dapat diubah</li>
                                            </ul>
                                        </li>
                                        <li><strong>Group Peserta:</strong> Gunakan grup untuk mengelompokkan peserta dari TPQ yang sama atau berbeda</li>
                                        <li><strong>Jadwal Per TPQ:</strong> Setiap TPQ dapat memiliki jadwal berbeda sesuai kebutuhan</li>
                                        <li><strong>Edit Jadwal:</strong> Pastikan mengubah jadwal jika ada perubahan waktu atau lokasi ujian</li>
                                        <li><strong>Print PDF:</strong> Gunakan fitur print PDF untuk distribusi jadwal ke peserta atau panitia</li>
                                        <li><strong>Validasi Data:</strong> Pastikan semua field diisi sebelum menambahkan jadwal baru</li>
                                        <li><strong>Jumlah Peserta:</strong> Kolom "Jumlah" menampilkan total peserta dalam grup tersebut</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Jadwal Peserta Ujian Munaqosah</h3>
                        <div class="d-flex">
                            <div class="mr-2">
                                <label class="mb-0 small">Tahun Ajaran</label>
                                <select id="filterTahunAjaran" class="form-control form-control-sm">
                                    <?php
                                    $tahunAjaranOptions = !empty($listTahunAjaran) ? $listTahunAjaran : [$current_tahun_ajaran];
                                    foreach ($tahunAjaranOptions as $ta):
                                        $taLabel = preg_match('/^\d{8}$/', (string)$ta)
                                            ? 'T.A ' . substr($ta, 0, 4) . '/' . substr($ta, 4, 4)
                                            : 'T.A ' . $ta;
                                    ?>
                                        <option value="<?= esc($ta) ?>" <?= ($ta == $current_tahun_ajaran) ? 'selected' : '' ?>>
                                            <?= esc($taLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mr-2">
                                <label class="mb-0 small">Type Ujian</label>
                                <?php
                                // Gunakan variabel dari controller
                                $isPanitiaTpq = isset($is_panitia_tpq) ? $is_panitia_tpq : false;
                                $isOperatorTpq = isset($is_operator_tpq) ? $is_operator_tpq : false;
                                ?>
                                <?php if ($isPanitiaTpq || $isOperatorTpq): ?>
                                    <!-- Jika panitia TPQ atau operator TPQ, disable dan set ke pra-munaqosah -->
                                    <input type="hidden" id="filterTypeUjian" value="pra-munaqosah">
                                    <select class="form-control form-control-sm" disabled style="background-color: #e9ecef; cursor: not-allowed;">
                                        <option value="pra-munaqosah" selected>Pra-Munaqosah</option>
                                    </select>
                                <?php else: ?>
                                    <select id="filterTypeUjian" class="form-control form-control-sm">
                                        <?php if ($isAdmin): ?>
                                            <option value="munaqosah">Munaqosah</option>
                                        <?php endif; ?>
                                        <option value="pra-munaqosah">Pra-Munaqosah</option>
                                    </select>
                                <?php endif; ?>
                            </div>
                            <div class="align-self-end">
                                <button id="btnReload" class="btn btn-sm btn-primary"><i class="fas fa-sync-alt"></i> Muat</button>
                                <button id="btnOpenGenerateJadwal" class="btn btn-sm btn-warning ml-2 font-weight-bold"><i class="fas fa-bolt"></i> Generate Jadwal</button>
                                <button id="btnPrintPdf" class="btn btn-sm btn-danger ml-2"><i class="fas fa-file-pdf"></i> Print PDF</button>
                                <button id="btnExportGambar" class="btn btn-sm btn-success ml-2"><i class="fas fa-image"></i> Export Gambar 9:16</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Form Input Jadwal -->
                        <div class="row mb-3" style="background-color: #ffc107; padding: 10px; border-radius: 5px;">
                            <div class="col-md-1">
                                <label class="mb-0 small">TahunAjaran</label>
                                <input type="text" id="inputTahunAjaran" class="form-control form-control-sm" value="<?= esc($current_tahun_ajaran) ?>" readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="mb-0 small">TypeUjian</label>
                                <?php if ($isPanitiaTpq || $isOperatorTpq): ?>
                                    <!-- Jika panitia TPQ atau operator TPQ, disable dan set ke pra-munaqosah -->
                                    <input type="hidden" id="inputTypeUjian" value="pra-munaqosah">
                                    <select class="form-control form-control-sm" disabled style="background-color: #e9ecef; cursor: not-allowed;">
                                        <option value="pra-munaqosah" selected>Pra-Munaqosah</option>
                                    </select>
                                <?php else: ?>
                                    <select id="inputTypeUjian" class="form-control form-control-sm" <?= !$isAdmin ? 'disabled' : '' ?>>
                                        <?php if ($isAdmin): ?>
                                            <option value="munaqosah" selected>Munaqosah</option>
                                            <option value="pra-munaqosah">Pra-Munaqosah</option>
                                        <?php else: ?>
                                            <option value="pra-munaqosah" selected>Pra-Munaqosah</option>
                                        <?php endif; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-2">
                                <label class="mb-0 small">Tanggal</label>
                                <input type="date" id="inputTanggal" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-1">
                                <label class="mb-0 small">Jam</label>
                                <input type="time" id="inputJam" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="mb-0 small">IdTpq-NamaTpq</label>
                                <select id="inputIdTpq" class="form-control form-control-sm">
                                    <option value="">Pilih TPQ</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="mb-0 small">Group</label>
                                <select id="inputGroupPeserta" class="form-control form-control-sm">
                                    <?php
                                    $groupStart = isset($groupStart) ? $groupStart : 1;
                                    $groupEnd = isset($groupEnd) ? $groupEnd : 8;
                                    for ($i = $groupStart; $i <= $groupEnd; $i++): ?>
                                        <option value="Group <?= $i ?>">Group <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="align-self-end ml-2">
                                <button id="btnAddJadwal" class="btn btn-sm btn-success"><i class="fas fa-plus"></i> Add</button>
                            </div>
                        </div>

                        <!-- Tabel Jadwal -->
                        <div class="table-responsive">
                            <table id="tblJadwal" class="table table-bordered" style="width:100%">
                                <thead style="background-color: #28a745; color: white;">
                                    <tr>
                                        <th style="text-align: center;">Group</th>
                                        <th style="text-align: center;">Tanggal</th>
                                        <th style="text-align: center;">Waktu</th>
                                        <th style="text-align: left;">Nama TPQ</th>
                                        <th style="text-align: left;">Desa/Kelurahan</th>
                                        <th style="text-align: center;">Jumlah</th>
                                        <th style="text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyJadwal">
                                    <!-- Data akan diisi via JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Edit Jadwal -->
<div class="modal fade" id="modalEditJadwal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Jadwal</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formEditJadwal">
                    <input type="hidden" id="editId">
                    <div class="form-group">
                        <label>Group</label>
                        <select id="editGroupPeserta" class="form-control">
                            <?php
                            $groupStart = isset($groupStart) ? $groupStart : 1;
                            $groupEnd = isset($groupEnd) ? $groupEnd : 8;
                            for ($i = $groupStart; $i <= $groupEnd; $i++): ?>
                                <option value="Group <?= $i ?>">Group <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div id="editTargetExistingAlert" class="alert alert-info small py-2" style="display: none;"></div>
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="date" id="editTanggal" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Jam</label>
                        <input type="time" id="editJam" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>TPQ</label>
                        <select id="editIdTpq" class="form-control" disabled style="background-color: #e9ecef; cursor: not-allowed;">
                            <option value="">Pilih TPQ</option>
                            <?php if (!empty($tpqDropdown)) : foreach ($tpqDropdown as $tpq): ?>
                                    <option value="<?= esc($tpq['IdTpq']) ?>"><?= esc($tpq['NamaTpq']) ?></option>
                            <?php endforeach;
                            endif; ?>
                        </select>
                    </div>
                    <?php if ($isPanitiaTpq || $isOperatorTpq): ?>
                        <!-- Jika panitia TPQ atau operator TPQ, disable dan set ke pra-munaqosah -->
                        <input type="hidden" id="editTypeUjian" value="pra-munaqosah">
                        <div class="form-group">
                            <label>Type Ujian</label>
                            <select class="form-control" disabled style="background-color: #e9ecef; cursor: not-allowed;">
                                <option value="pra-munaqosah" selected>Pra-Munaqosah</option>
                            </select>
                        </div>
                    <?php elseif ($isAdmin): ?>
                        <div class="form-group">
                            <label>Type Ujian</label>
                            <select id="editTypeUjian" class="form-control">
                                <option value="pra-munaqosah">Pra-Munaqosah</option>
                                <option value="munaqosah">Munaqosah</option>
                            </select>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnUpdateJadwal">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pindah / Edit Grup Massal -->
<div class="modal fade" id="modalMoveGroup" tabindex="-1" role="dialog" aria-labelledby="modalMoveGroupLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalMoveGroupLabel">
                    <i class="fas fa-exchange-alt mr-2"></i>Pindah / Edit Grup
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="moveSourceGroup">
                <input type="hidden" id="moveSourceTanggal">
                <input type="hidden" id="moveSourceJam">

                <div class="alert alert-light border mb-3">
                    <div class="small text-muted">Grup Asal</div>
                    <div class="font-weight-bold" id="moveSourceInfo">-</div>
                </div>

                <div class="form-group">
                    <label for="moveTargetGroup">Pilih Grup Tujuan</label>
                    <select id="moveTargetGroup" class="form-control"></select>
                </div>

                <div id="moveTargetExistingAlert" class="alert alert-info small py-2" style="display: none;"></div>

                <div class="row">
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label for="moveTargetTanggal">Tanggal</label>
                            <input type="date" id="moveTargetTanggal" class="form-control">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label for="moveTargetJam">Jam</label>
                            <input type="time" id="moveTargetJam" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnConfirmMoveGroup">
                    <i class="fas fa-check mr-1"></i> Pindahkan Semua TPQ
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->include('backend/Munaqosah/_modalExportGambar'); ?>
<?= $this->include('backend/Munaqosah/modalGenerateJadwal'); ?>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    $(document).ready(function() {
        const currentTahunAjaran = '<?= esc($current_tahun_ajaran) ?>';
        const isAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
        const isPanitiaTpq = <?= isset($is_panitia_tpq) && $is_panitia_tpq ? 'true' : 'false' ?>;
        const panitiaIdTpq = <?= isset($panitia_id_tpq) && $panitia_id_tpq ? $panitia_id_tpq : 'null' ?>;
        const isOperatorTpq = <?= isset($is_operator_tpq) && $is_operator_tpq ? 'true' : 'false' ?>;
        const operatorIdTpq = <?= isset($operator_id_tpq) && $operator_id_tpq ? $operator_id_tpq : 'null' ?>;

        // Konfigurasi grup dari database (default: start=1, end=8)
        const groupStart = <?= isset($groupStart) ? (int)$groupStart : 1 ?>;
        const groupEnd = <?= isset($groupEnd) ? (int)$groupEnd : 8 ?>;

        // Generate array grup berdasarkan konfigurasi
        const allGroups = [];
        for (let i = groupStart; i <= groupEnd; i++) {
            allGroups.push(`Group ${i}`);
        }

        // Variabel global untuk menyimpan data jadwal (untuk optimasi, tidak perlu request ke server setiap kali)
        let jadwalDataCache = [];

        // Load tanggal terakhir dari localStorage
        const lastTanggal = localStorage.getItem('jadwalLastTanggal');
        if (lastTanggal) {
            $('#inputTanggal').val(lastTanggal);
        }

        // Load jam terakhir dari localStorage
        const lastJam = localStorage.getItem('jadwalLastJam');
        if (lastJam) {
            $('#inputJam').val(lastJam);
        }

        // Load TPQ dari peserta saat filter berubah
        function loadTpqFromPeserta() {
            const tahunAjaran = $('#filterTahunAjaran').val() || currentTahunAjaran;
            // Jika panitia TPQ atau operator TPQ, selalu gunakan pra-munaqosah
            const typeUjian = (isPanitiaTpq || isOperatorTpq) ? 'pra-munaqosah' : ($('#inputTypeUjian').val() || $('#filterTypeUjian').val());

            $.get('<?= base_url("backend/munaqosah/get-tpq-from-peserta") ?>', {
                tahunAjaran: tahunAjaran,
                typeUjian: typeUjian
            }, function(response) {
                if (response.success) {
                    const select = $('#inputIdTpq');
                    select.empty().append('<option value="">Pilih TPQ</option>');

                    response.data.forEach(function(item) {
                        // Jika panitia TPQ atau operator TPQ, hanya tampilkan TPQ mereka
                        if (isPanitiaTpq && panitiaIdTpq && item.IdTpq != panitiaIdTpq) {
                            return; // Skip TPQ yang bukan milik panitia
                        }
                        if (isOperatorTpq && operatorIdTpq && item.IdTpq != operatorIdTpq) {
                            return; // Skip TPQ yang bukan milik operator
                        }
                        select.append(`<option value="${item.IdTpq}" data-nama="${item.NamaTpq}">${item.IdTpq}-${item.NamaTpq}</option>`);
                    });

                    // Jika panitia TPQ atau operator TPQ dan hanya ada satu TPQ, auto-select
                    if (isPanitiaTpq && panitiaIdTpq && response.data.length === 1) {
                        select.val(panitiaIdTpq);
                    }
                    if (isOperatorTpq && operatorIdTpq && response.data.length === 1) {
                        select.val(operatorIdTpq);
                    }
                }
            }, 'json');
        }

        // Fungsi helper untuk menghitung grup tersedia berdasarkan data lokal
        function calculateAvailableGroups(jadwalData, tanggal, typeUjian) {
            // Menggunakan allGroups yang sudah didefinisikan di scope global

            // Filter data berdasarkan typeUjian
            let filteredData = jadwalData;
            if (typeUjian) {
                filteredData = jadwalData.filter(function(group) {
                    return group.rows && group.rows.length > 0 && group.rows[0].TypeUjian === typeUjian;
                });
            }

            // Ambil semua grup yang sudah digunakan di semua tanggal
            const usedGroupsAll = [];
            filteredData.forEach(function(group) {
                if (group.rows && group.rows.length > 0) {
                    group.rows.forEach(function(row) {
                        if (row.GroupPeserta && !usedGroupsAll.includes(row.GroupPeserta)) {
                            usedGroupsAll.push(row.GroupPeserta);
                        }
                    });
                }
            });

            // Grup yang belum digunakan di semua tanggal
            const unusedGroupsAll = allGroups.filter(function(group) {
                return !usedGroupsAll.includes(group);
            });

            // Jika tanggal tidak dipilih, return semua grup
            if (!tanggal) {
                return {
                    availableGroups: allGroups,
                    groupsInTanggal: [],
                    usedGroupsAll: usedGroupsAll
                };
            }

            // Cari grup yang ada di tanggal tersebut
            const groupsInTanggal = [];
            filteredData.forEach(function(group) {
                if (group.Tanggal === tanggal && group.rows && group.rows.length > 0) {
                    group.rows.forEach(function(row) {
                        if (row.GroupPeserta && !groupsInTanggal.includes(row.GroupPeserta)) {
                            groupsInTanggal.push(row.GroupPeserta);
                        }
                    });
                }
            });

            // Jika tanggal sudah ada di tabel
            if (groupsInTanggal.length > 0) {
                // Tampilkan grup yang ada di tanggal tersebut + grup yang belum digunakan di semua tanggal
                const availableGroups = [...groupsInTanggal, ...unusedGroupsAll];
                // Sort untuk konsistensi
                availableGroups.sort();

                return {
                    availableGroups: availableGroups,
                    groupsInTanggal: groupsInTanggal,
                    usedGroupsAll: usedGroupsAll,
                    tanggalExists: true
                };
            } else {
                // Tanggal belum ada, hanya tampilkan grup yang belum digunakan di semua tanggal
                return {
                    availableGroups: unusedGroupsAll,
                    groupsInTanggal: [],
                    usedGroupsAll: usedGroupsAll,
                    tanggalExists: false
                };
            }
        }

        // Flag untuk mencegah loop saat load jadwal
        let isJadwalLoading = false;
        let jadwalDataLoaded = false; // Flag untuk menandai bahwa data sudah pernah di-load

        // Load grup yang tersedia berdasarkan tanggal (menggunakan data lokal, tidak request ke server)
        function loadAvailableGroups() {
            const tanggal = $('#inputTanggal').val();
            const typeUjian = $('#inputTypeUjian').val();

            const select = $('#inputGroupPeserta');
            const currentValue = select.val();
            select.empty();

            // Jika data jadwal belum ada di cache, tampilkan semua grup (fallback)
            // Tapi jangan load jadwal lagi jika sedang loading atau sudah pernah load
            if (!jadwalDataCache || jadwalDataCache.length === 0) {
                allGroups.forEach(function(group) {
                    select.append(`<option value="${group}">${group}</option>`);
                });
                // Hanya coba load jadwal jika belum pernah load dan tidak sedang loading
                if (!isJadwalLoading && !jadwalDataLoaded && ($('#filterTahunAjaran').val() || currentTahunAjaran)) {
                    // Set flag untuk mencegah loop
                    isJadwalLoading = true;
                    jadwalDataLoaded = true; // Set flag bahwa data sudah pernah di-load
                    loadJadwal();
                }
                return;
            }

            // Hitung grup tersedia berdasarkan data lokal
            const result = calculateAvailableGroups(jadwalDataCache, tanggal, typeUjian);

            // Tampilkan grup yang tersedia
            if (result.availableGroups && result.availableGroups.length > 0) {
                result.availableGroups.forEach(function(group) {
                    select.append(`<option value="${group}">${group}</option>`);
                });
            } else {
                // Jika tidak ada grup tersedia, tampilkan semua grup (fallback)
                allGroups.forEach(function(group) {
                    select.append(`<option value="${group}">${group}</option>`);
                });
            }

            // Jika nilai sebelumnya masih ada di dropdown, set kembali
            if (currentValue && select.find(`option[value="${currentValue}"]`).length > 0) {
                select.val(currentValue);
            } else {
                // Set ke grup pertama yang tersedia
                const firstOption = select.find('option:first').val();
                if (firstOption) {
                    select.val(firstOption);
                }
            }
        }

        // Load jadwal
        function loadJadwal() {
            const tahunAjaran = $('#filterTahunAjaran').val() || currentTahunAjaran;
            // Jika panitia TPQ atau operator TPQ, selalu gunakan pra-munaqosah
            const typeUjian = (isPanitiaTpq || isOperatorTpq) ? 'pra-munaqosah' : $('#filterTypeUjian').val();

            // Set flag loading
            isJadwalLoading = true;

            Swal.fire({
                title: 'Memuat...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.get('<?= base_url("backend/munaqosah/get-jadwal-peserta-ujian") ?>', {
                tahunAjaran: tahunAjaran,
                typeUjian: typeUjian
            }, function(response) {
                // Selalu tutup loading
                Swal.close();
                isJadwalLoading = false;

                if (response && response.success) {
                    // Simpan data jadwal ke cache untuk optimasi (bisa berupa array kosong)
                    jadwalDataCache = response.data || [];
                    window.jadwalDataCache = jadwalDataCache;

                    // Set flag bahwa data sudah pernah di-load
                    jadwalDataLoaded = true;

                    // Render tabel
                    renderTable(response.data || [], response.grandTotal || 0);

                    // Update grup yang tersedia setelah data di-load
                    // Tapi hanya jika cache tidak kosong, atau jika kosong tapi sudah di-set sebelumnya
                    if (jadwalDataCache.length > 0) {
                        loadAvailableGroups();
                    } else {
                        // Jika data kosong, update grup tanpa memanggil loadJadwal lagi
                        const select = $('#inputGroupPeserta');
                        const currentValue = select.val();
                        select.empty();
                        allGroups.forEach(function(group) {
                            select.append(`<option value="${group}">${group}</option>`);
                        });
                        if (currentValue && select.find(`option[value="${currentValue}"]`).length > 0) {
                            select.val(currentValue);
                        } else {
                            const firstOption = select.find('option:first').val();
                            if (firstOption) {
                                select.val(firstOption);
                            }
                        }
                    }
                } else {
                    // Jika response tidak valid, set cache kosong
                    jadwalDataCache = [];
                    window.jadwalDataCache = [];
                    jadwalDataLoaded = true; // Set flag bahwa sudah pernah load (meskipun gagal)
                    renderTable([], 0);

                    // Update grup tanpa memanggil loadJadwal lagi
                    const select = $('#inputGroupPeserta');
                    select.empty();
                    allGroups.forEach(function(group) {
                        select.append(`<option value="${group}">${group}</option>`);
                    });

                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: response && response.message ? response.message : 'Tidak ada data jadwal'
                    });
                }
            }, 'json').fail(function(xhr, status, error) {
                // Selalu tutup loading dan reset flag
                Swal.close();
                isJadwalLoading = false;
                jadwalDataLoaded = true; // Set flag bahwa sudah pernah load (meskipun gagal)

                // Set cache kosong untuk mencegah loop
                jadwalDataCache = [];
                window.jadwalDataCache = [];
                renderTable([], 0);

                // Update grup tanpa memanggil loadJadwal lagi
                const select = $('#inputGroupPeserta');
                select.empty();
                allGroups.forEach(function(group) {
                    select.append(`<option value="${group}">${group}</option>`);
                });

                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal memuat jadwal: ' + (error || 'Terjadi kesalahan pada server')
                });
            });
        }

        // Render tabel dengan grouping, Sub, Sub Total, dan Grand Total
        function renderTable(data, grandTotal) {
            const tbody = $('#tbodyJadwal');
            tbody.empty();

            if (!data || data.length === 0) {
                tbody.append('<tr><td colspan="7" class="text-center">Tidak ada data</td></tr>');
                return;
            }

            let prevTanggal = null;
            let prevJam = null;
            let prevJamTime = null;
            let subtotalPagi = 0; // Subtotal untuk jam < 13:00
            let subtotalSiang = 0; // Subtotal untuk jam >= 13:00
            let subtotalPerTanggal = 0; // Subtotal untuk satu tanggal
            let allSubTotal = []; // Array untuk menyimpan Sub Total per tanggal
            let grandTotalCalc = 0;

            data.forEach(function(group, groupIndex) {
                if (!group.rows || group.rows.length === 0) return;

                const currentTanggal = group.Tanggal;
                const currentJam = group.Jam;
                const currentJamTime = currentJam ? parseInt(currentJam.split(':')[0]) : 0;

                // Jika tanggal berubah, hitung Sub Total untuk tanggal sebelumnya
                if (prevTanggal !== null && prevTanggal !== currentTanggal) {
                    // Tambahkan Sub untuk jam < 13:00 jika ada
                    if (subtotalPagi > 0) {
                        tbody.append(`<tr style="background-color: #ffc107;">
                        <td colspan="5" style="text-align: right; font-weight: bold;">Sub</td>
                        <td style="text-align: center; font-weight: bold;">${subtotalPagi}</td>
                        <td></td>
                    </tr>`);
                        subtotalPerTanggal += subtotalPagi;
                    }
                    // Tambahkan Sub untuk jam >= 13:00 jika ada
                    if (subtotalSiang > 0) {
                        tbody.append(`<tr style="background-color: #ffc107;">
                        <td colspan="5" style="text-align: right; font-weight: bold;">Sub</td>
                        <td style="text-align: center; font-weight: bold;">${subtotalSiang}</td>
                        <td></td>
                    </tr>`);
                        subtotalPerTanggal += subtotalSiang;
                    }
                    // Tambahkan Sub Total untuk tanggal sebelumnya
                    if (subtotalPerTanggal > 0) {
                        tbody.append(`<tr style="background-color: #90EE90;">
                        <td colspan="5" style="text-align: right; font-weight: bold;">Sub Total</td>
                        <td style="text-align: center; font-weight: bold;">${subtotalPerTanggal}</td>
                        <td></td>
                    </tr>`);
                        allSubTotal.push(subtotalPerTanggal);
                        grandTotalCalc += subtotalPerTanggal;
                    }
                    // Reset untuk tanggal baru
                    subtotalPagi = 0;
                    subtotalSiang = 0;
                    subtotalPerTanggal = 0;
                }

                // Jika jam berubah dalam tanggal yang sama
                if (prevTanggal === currentTanggal && prevJam !== currentJam) {
                    // Jika jam sebelumnya < 13:00 dan sekarang >= 13:00, atau sebaliknya
                    if (prevJamTime !== null) {
                        if (prevJamTime < 13 && currentJamTime >= 13) {
                            // Akhiri Sub untuk pagi
                            if (subtotalPagi > 0) {
                                tbody.append(`<tr style="background-color: #ffc107;">
                                <td colspan="5" style="text-align: right; font-weight: bold;">Sub</td>
                                <td style="text-align: center; font-weight: bold;">${subtotalPagi}</td>
                                <td></td>
                            </tr>`);
                                subtotalPerTanggal += subtotalPagi;
                                subtotalPagi = 0;
                            }
                        } else if (prevJamTime >= 13 && currentJamTime < 13) {
                            // Akhiri Sub untuk siang
                            if (subtotalSiang > 0) {
                                tbody.append(`<tr style="background-color: #ffc107;">
                                <td colspan="5" style="text-align: right; font-weight: bold;">Sub</td>
                                <td style="text-align: center; font-weight: bold;">${subtotalSiang}</td>
                                <td></td>
                            </tr>`);
                                subtotalPerTanggal += subtotalSiang;
                                subtotalSiang = 0;
                            }
                        }
                    }
                }

                // Format tanggal
                const tanggalObj = new Date(currentTanggal + 'T00:00:00');
                const options = {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                };
                const tanggalFormatted = tanggalObj.toLocaleDateString('id-ID', options);

                // Format jam
                const jamFormatted = currentJam ? `Jam ${currentJam} s/d Selesai` : '-';

                // Render rows untuk group ini
                group.rows.forEach(function(row, rowIndex) {
                    let html = '';

                    if (rowIndex === 0) {
                        // Row pertama dengan rowspan
                        html = `<tr>
                        <td rowspan="${group.rows.length}" style="text-align: center; vertical-align: middle;">
                            <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold btn-edit-group"
                                data-group="${group.GroupPeserta}"
                                data-tanggal="${group.Tanggal}"
                                data-jam="${group.Jam}"
                                data-count="${group.rows.length}"
                                title="Klik untuk memindahkan semua TPQ di grup ini ke grup lain">
                                ${row.GroupPeserta} <i class="fas fa-exchange-alt ml-1 small"></i>
                            </button>
                        </td>
                        <td rowspan="${group.rows.length}" style="text-align: center; vertical-align: middle;">${tanggalFormatted}</td>
                        <td rowspan="${group.rows.length}" style="text-align: center; vertical-align: middle;">${jamFormatted}</td>
                        <td style="text-align: left;">${row.NamaTpq || '-'}</td>
                        <td style="text-align: left;">${row.KelurahanDesa || '-'}</td>
                        <td style="text-align: center;">${row.Jumlah || 0}</td>
                        <td style="text-align: center;">
                            <button class="btn btn-sm btn-warning btn-edit" data-id="${row.id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${row.id}" data-namatpq="${row.NamaTpq || ''}">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>`;
                    } else {
                        // Row berikutnya tanpa kolom group, tanggal, jam
                        html = `<tr>
                        <td style="text-align: left;">${row.NamaTpq || '-'}</td>
                        <td style="text-align: left;">${row.KelurahanDesa || '-'}</td>
                        <td style="text-align: center;">${row.Jumlah || 0}</td>
                        <td style="text-align: center;">
                            <button class="btn btn-sm btn-warning btn-edit" data-id="${row.id}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-sm btn-danger btn-delete" data-id="${row.id}" data-namatpq="${row.NamaTpq || ''}">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>`;
                    }

                    tbody.append(html);

                    // Tambahkan ke subtotal berdasarkan jam
                    const jumlah = parseInt(row.Jumlah || 0);
                    if (currentJamTime < 13) {
                        subtotalPagi += jumlah;
                    } else {
                        subtotalSiang += jumlah;
                    }
                });

                prevTanggal = currentTanggal;
                prevJam = currentJam;
                prevJamTime = currentJamTime;
            });

            // Tambahkan Sub untuk tanggal terakhir
            if (data.length > 0) {
                // Tambahkan Sub untuk jam < 13:00 jika ada
                if (subtotalPagi > 0) {
                    tbody.append(`<tr style="background-color: #ffc107;">
                    <td colspan="5" style="text-align: right; font-weight: bold;">Sub</td>
                    <td style="text-align: center; font-weight: bold;">${subtotalPagi}</td>
                    <td></td>
                </tr>`);
                    subtotalPerTanggal += subtotalPagi;
                }
                // Tambahkan Sub untuk jam >= 13:00 jika ada
                if (subtotalSiang > 0) {
                    tbody.append(`<tr style="background-color: #ffc107;">
                    <td colspan="5" style="text-align: right; font-weight: bold;">Sub</td>
                    <td style="text-align: center; font-weight: bold;">${subtotalSiang}</td>
                    <td></td>
                </tr>`);
                    subtotalPerTanggal += subtotalSiang;
                }
                // Tambahkan Sub Total untuk tanggal terakhir
                if (subtotalPerTanggal > 0) {
                    tbody.append(`<tr style="background-color: #90EE90;">
                    <td colspan="5" style="text-align: right; font-weight: bold;">Sub Total</td>
                    <td style="text-align: center; font-weight: bold;">${subtotalPerTanggal}</td>
                    <td></td>
                </tr>`);
                    allSubTotal.push(subtotalPerTanggal);
                    grandTotalCalc += subtotalPerTanggal;
                }
            }

            // Tambahkan Grand Total
            tbody.append(`<tr style="background-color:rgb(244, 247, 244);">
            <td colspan="5" style="text-align: right; font-weight: bold;">Grand Total</td>
            <td style="text-align: center; font-weight: bold;">${grandTotalCalc}</td>
            <td></td>
        </tr>`);
        }

        // Add jadwal
        $('#btnAddJadwal').click(function() {
            const data = {
                GroupPeserta: $('#inputGroupPeserta').val(),
                Tanggal: $('#inputTanggal').val(),
                Jam: $('#inputJam').val(),
                IdTpq: $('#inputIdTpq').val(),
                IdTahunAjaran: $('#inputTahunAjaran').val(),
                // Jika panitia TPQ atau operator TPQ, selalu gunakan pra-munaqosah
                TypeUjian: (isPanitiaTpq || isOperatorTpq) ? 'pra-munaqosah' : $('#inputTypeUjian').val()
            };

            if (!data.Tanggal || !data.Jam || !data.IdTpq) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Mohon lengkapi semua field yang wajib diisi'
                });
                return;
            }

            Swal.fire({
                title: 'Menyimpan...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.post('<?= base_url("backend/munaqosah/save-jadwal-peserta-ujian") ?>', data, function(response) {
                Swal.close();
                if (response.success) {
                    // Simpan tanggal dan jam terakhir ke localStorage
                    localStorage.setItem('jadwalLastTanggal', data.Tanggal);
                    localStorage.setItem('jadwalLastJam', data.Jam);

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message || 'Jadwal berhasil disimpan',
                        timer: 2000, // Auto close setelah 2 detik
                        showConfirmButton: false,
                        timerProgressBar: true
                    }).then(() => {
                        // Reset form kecuali tanggal dan jam
                        $('#inputIdTpq').val('');
                        // Reload TPQ dropdown untuk update list
                        loadTpqFromPeserta();
                        // Reload jadwal (akan update cache dan grup secara otomatis)
                        loadJadwal();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message || 'Gagal menyimpan jadwal'
                    });
                }
            }, 'json').fail(function() {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal menyimpan jadwal'
                });
            });
        });

        // Edit jadwal
        $(document).on('click', '.btn-edit', function() {
            const id = $(this).data('id');

            // Ambil data jadwal
            $.get('<?= base_url("backend/munaqosah/get-jadwal-peserta-ujian") ?>', {
                tahunAjaran: $('#filterTahunAjaran').val() || currentTahunAjaran,
                // Jika panitia TPQ atau operator TPQ, selalu gunakan pra-munaqosah
                typeUjian: (isPanitiaTpq || isOperatorTpq) ? 'pra-munaqosah' : $('#filterTypeUjian').val()
            }, function(response) {
                if (response.success) {
                    let jadwalData = null;
                    response.data.forEach(function(group) {
                        if (group.rows) {
                            group.rows.forEach(function(row) {
                                if (row.id == id) {
                                    jadwalData = row;
                                }
                            });
                        }
                    });

                    if (jadwalData) {
                        $('#editId').val(jadwalData.id);
                        $('#editGroupPeserta').val(jadwalData.GroupPeserta);
                        $('#editTanggal').val(jadwalData.Tanggal).prop('readonly', false);
                        $('#editJam').val(jadwalData.Jam).prop('readonly', false);
                        $('#editIdTpq').val(jadwalData.IdTpq);
                        $('#editTargetExistingAlert').hide();
                        $('#modalEditJadwal').data('orig-group', jadwalData.GroupPeserta);
                        $('#modalEditJadwal').data('orig-tanggal', jadwalData.Tanggal);
                        $('#modalEditJadwal').data('orig-jam', jadwalData.Jam);

                        // Update label opsi Group di modal edit agar terlihat mana yang sudah ada jadwal
                        $('#editGroupPeserta option').each(function() {
                            const grpVal = $(this).val();
                            const existing = (response.data || []).find(g => g.GroupPeserta === grpVal && g.rows && g.rows.some(r => String(r.id) !== String(jadwalData.id)));
                            if (existing) {
                                $(this).text(`${grpVal} (Sudah ada jadwal: ${existing.Tanggal} • ${existing.Jam})`);
                            } else {
                                $(this).text(`${grpVal}${grpVal === jadwalData.GroupPeserta ? ' (Grup saat ini)' : ' (Kosong)'}`);
                            }
                        });

                        if (isPanitiaTpq || isOperatorTpq) {
                            // Panitia TPQ atau operator TPQ selalu pra-munaqosah
                            $('#editTypeUjian').val('pra-munaqosah');
                        } else if (isAdmin) {
                            $('#editTypeUjian').val(jadwalData.TypeUjian);
                        }
                        $('#modalEditJadwal').modal('show');
                    }
                }
            }, 'json');
        });

        // Deteksi otomatis tanggal & jam saat ganti Group di modal Edit individual
        $('#editGroupPeserta').change(function() {
            const targetGroup = $(this).val();
            const currentEditId = $('#editId').val();
            const origGroup = $('#modalEditJadwal').data('orig-group');
            const origTanggal = $('#modalEditJadwal').data('orig-tanggal');
            const origJam = $('#modalEditJadwal').data('orig-jam');

            if (targetGroup === origGroup) {
                $('#editTargetExistingAlert').hide();
                $('#editTanggal').val(origTanggal).prop('readonly', false);
                $('#editJam').val(origJam).prop('readonly', false);
                return;
            }

            const existingTarget = (jadwalDataCache || []).find(g =>
                g.GroupPeserta === targetGroup &&
                g.rows &&
                g.rows.some(r => String(r.id) !== String(currentEditId))
            );

            if (existingTarget) {
                const tglObj = new Date(existingTarget.Tanggal + 'T00:00:00');
                const tglFmt = tglObj.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                $('#editTargetExistingAlert')
                    .html(`<i class="fas fa-info-circle mr-1"></i> <strong>${targetGroup}</strong> sudah memiliki jadwal (<strong>${tglFmt}</strong>, Jam <strong>${existingTarget.Jam}</strong>). Tanggal &amp; Jam otomatis disesuaikan.`)
                    .show();
                $('#editTanggal').val(existingTarget.Tanggal).prop('readonly', true);
                $('#editJam').val(existingTarget.Jam).prop('readonly', true);
            } else {
                $('#editTargetExistingAlert').hide();
                $('#editTanggal').val(origTanggal).prop('readonly', false);
                $('#editJam').val(origJam).prop('readonly', false);
            }
        });

        // Update jadwal
        $('#btnUpdateJadwal').click(function() {
            const id = $('#editId').val();
            const data = {
                GroupPeserta: $('#editGroupPeserta').val(),
                Tanggal: $('#editTanggal').val(),
                Jam: $('#editJam').val(),
                IdTpq: $('#editIdTpq').val()
            };

            if (isPanitiaTpq || isOperatorTpq) {
                // Panitia TPQ atau operator TPQ selalu pra-munaqosah
                data.TypeUjian = 'pra-munaqosah';
            } else if (isAdmin) {
                data.TypeUjian = $('#editTypeUjian').val();
            }

            Swal.fire({
                title: 'Mengupdate...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.post(`<?= base_url("backend/munaqosah/update-jadwal-peserta-ujian") ?>/${id}`, data, function(response) {
                Swal.close();
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message || 'Jadwal berhasil diupdate'
                    }).then(() => {
                        $('#modalEditJadwal').modal('hide');
                        // Reload jadwal (akan update cache dan grup secara otomatis)
                        loadJadwal();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message || 'Gagal mengupdate jadwal'
                    });
                }
            }, 'json').fail(function() {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal mengupdate jadwal'
                });
            });
        });

        // Delete jadwal
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            const namaTpq = $(this).data('namatpq') || 'jadwal ini';

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: `Hapus jadwal untuk TPQ ${namaTpq}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menghapus...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    $.get(`<?= base_url("backend/munaqosah/delete-jadwal-peserta-ujian") ?>/${id}`, function(response) {
                        Swal.close();
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message || 'Jadwal berhasil dihapus'
                            }).then(() => {
                                // Reload TPQ dropdown untuk update list (TPQ yang dihapus bisa muncul lagi)
                                loadTpqFromPeserta();
                                // Reload jadwal (akan update cache dan grup secara otomatis)
                                loadJadwal();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message || 'Gagal menghapus jadwal'
                            });
                        }
                    }, 'json').fail(function() {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal menghapus jadwal'
                        });
                    });
                }
            });
        });

        // Klik kolom Group untuk pindah/edit grup massal
        function updateMoveGroupTargetDetails() {
            const targetGroup = $('#moveTargetGroup').val();
            const sourceTanggal = $('#moveSourceTanggal').val();
            const sourceJam = $('#moveSourceJam').val();
            const existingTarget = (jadwalDataCache || []).find(g => g.GroupPeserta === targetGroup && g.rows && g.rows.length > 0);

            if (existingTarget) {
                const tglObj = new Date(existingTarget.Tanggal + 'T00:00:00');
                const tglFmt = tglObj.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                $('#moveTargetExistingAlert')
                    .html(`<i class="fas fa-info-circle mr-1"></i> <strong>${targetGroup}</strong> sudah memiliki jadwal (<strong>${tglFmt}</strong>, Jam <strong>${existingTarget.Jam}</strong>). Semua TPQ akan otomatis mengikuti tanggal & jam grup ini.`)
                    .show();
                $('#moveTargetTanggal').val(existingTarget.Tanggal).prop('readonly', true);
                $('#moveTargetJam').val(existingTarget.Jam).prop('readonly', true);
            } else {
                $('#moveTargetExistingAlert').hide();
                $('#moveTargetTanggal').val(sourceTanggal).prop('readonly', false);
                $('#moveTargetJam').val(sourceJam).prop('readonly', false);
            }
        }

        $(document).on('click', '.btn-edit-group', function() {
            const sourceGroup = $(this).data('group');
            const sourceTanggal = $(this).data('tanggal');
            const sourceJam = $(this).data('jam');
            const countTpq = $(this).data('count');

            $('#moveSourceGroup').val(sourceGroup);
            $('#moveSourceTanggal').val(sourceTanggal);
            $('#moveSourceJam').val(sourceJam);

            const tglObj = new Date(sourceTanggal + 'T00:00:00');
            const tglFmt = tglObj.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            $('#moveSourceInfo').text(`${sourceGroup} (${countTpq} TPQ • ${tglFmt}, Jam ${sourceJam || '-'})`);

            const select = $('#moveTargetGroup');
            select.empty();
            allGroups.forEach(function(grp) {
                if (grp === sourceGroup) return;
                const existing = (jadwalDataCache || []).find(g => g.GroupPeserta === grp && g.rows && g.rows.length > 0);
                const statusText = existing ? ` (Sudah ada jadwal: ${existing.Tanggal} • ${existing.Jam})` : ' (Kosong)';
                select.append(`<option value="${grp}">${grp}${statusText}</option>`);
            });

            updateMoveGroupTargetDetails();
            $('#modalMoveGroup').modal('show');
        });

        $('#moveTargetGroup').change(function() {
            updateMoveGroupTargetDetails();
        });

        $('#btnConfirmMoveGroup').click(function() {
            const tahunAjaran = $('#filterTahunAjaran').val() || currentTahunAjaran;
            const typeUjian = (isPanitiaTpq || isOperatorTpq) ? 'pra-munaqosah' : $('#filterTypeUjian').val();
            const sourceGroup = $('#moveSourceGroup').val();
            const sourceTanggal = $('#moveSourceTanggal').val();
            const sourceJam = $('#moveSourceJam').val();
            const targetGroup = $('#moveTargetGroup').val();
            const targetTanggal = $('#moveTargetTanggal').val();
            const targetJam = $('#moveTargetJam').val();

            if (!targetGroup || !targetTanggal || !targetJam) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Belum Lengkap',
                    text: 'Pilih grup tujuan, tanggal, dan jam terlebih dahulu.'
                });
                return;
            }

            Swal.fire({
                title: 'Memindahkan grup...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.post('<?= base_url("backend/munaqosah/move-group-jadwal-peserta-ujian") ?>', {
                tahunAjaran: tahunAjaran,
                typeUjian: typeUjian,
                sourceGroup: sourceGroup,
                sourceTanggal: sourceTanggal,
                sourceJam: sourceJam,
                targetGroup: targetGroup,
                targetTanggal: targetTanggal,
                targetJam: targetJam
            }, function(response) {
                Swal.close();
                if (response && response.success) {
                    $('#modalMoveGroup').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: response.message
                    });
                    loadJadwal();
                    loadAvailableGroups();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: (response && response.message) ? response.message : 'Gagal memindahkan grup'
                    });
                }
            }, 'json').fail(function() {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal menghubungi server saat memindahkan grup'
                });
            });
        });

        // Print PDF
        $('#btnPrintPdf').click(function() {
            const tahunAjaran = $('#filterTahunAjaran').val() || currentTahunAjaran;
            // Jika panitia TPQ atau operator TPQ, selalu gunakan pra-munaqosah
            const typeUjian = (isPanitiaTpq || isOperatorTpq) ? 'pra-munaqosah' : $('#filterTypeUjian').val();

            const url = '<?= base_url("backend/munaqosah/print-jadwal-peserta") ?>' +
                '?tahunAjaran=' + encodeURIComponent(tahunAjaran) +
                '&typeUjian=' + encodeURIComponent(typeUjian);

            // Buka di tab baru untuk print PDF
            window.open(url, '_blank');
        });

        // Event handlers
        $('#btnReload').click(function() {
            loadTpqFromPeserta();
            loadJadwal();
        });

        // Jika panitia TPQ atau operator TPQ, set filter TypeUjian ke pra-munaqosah dan jangan biarkan diubah
        if (isPanitiaTpq || isOperatorTpq) {
            $('#filterTypeUjian').val('pra-munaqosah');
            $('#inputTypeUjian').val('pra-munaqosah');
        }

        $('#filterTypeUjian').change(function() {
            // Jika panitia TPQ atau operator TPQ, jangan biarkan mengubah TypeUjian
            if (isPanitiaTpq || isOperatorTpq) {
                $(this).val('pra-munaqosah');
                return;
            }
            loadTpqFromPeserta();
            loadJadwal();
        });

        // Event handler untuk input TypeUjian - update TPQ dropdown saat type ujian berubah
        $('#inputTypeUjian').change(function() {
            // Jika panitia TPQ atau operator TPQ, jangan biarkan mengubah TypeUjian
            if (isPanitiaTpq || isOperatorTpq) {
                $(this).val('pra-munaqosah');
                return;
            }
            loadTpqFromPeserta();
            loadAvailableGroups();
        });

        // Update TPQ dropdown saat tahun ajaran berubah
        $('#filterTahunAjaran').change(function() {
            loadTpqFromPeserta();
            loadJadwal();
        });

        // Event handler untuk dropdown Group - cek tanggal saat diklik
        $('#inputGroupPeserta').on('focus click', function() {
            loadAvailableGroups();
        });

        // Event handler untuk input Tanggal - update grup saat tanggal berubah
        $('#inputTanggal').change(function() {
            loadAvailableGroups();
        });

        // Load initial data
        // Jika panitia TPQ atau operator TPQ, pastikan TypeUjian sudah di-set ke pra-munaqosah sebelum load data
        if (isPanitiaTpq || isOperatorTpq) {
            $('#filterTypeUjian').val('pra-munaqosah');
            $('#inputTypeUjian').val('pra-munaqosah');
        }
        loadTpqFromPeserta();
        // Hanya load jadwal sekali di awal, jangan panggil loadAvailableGroups() karena akan dipanggil di loadJadwal()
        loadJadwal();
        loadAvailableGroups(); // Load grup saat pertama kali
    });
</script>
<?= $this->include('backend/Munaqosah/_modalExportGambar'); ?>
<?= $this->include('backend/Munaqosah/modalGenerateJadwal'); ?>
<?= $this->endSection(); ?>