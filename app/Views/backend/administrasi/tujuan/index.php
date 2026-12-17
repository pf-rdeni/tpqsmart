<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid">

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap">
                    <h3 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-address-book text-success mr-2"></i>Database Tujuan Surat
                    </h3>
                    <div class="card-tools ml-auto">
                        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalAddTujuan">
                            <i class="fas fa-user-plus mr-1"></i> Tambah Tujuan
                        </button>
                    </div>
                </div>

                <!-- Nav Tabs Kategori Filter -->
                <div class="card-body pb-0">
                    <ul class="nav nav-pills" id="filterTujuanTabs">
                        <li class="nav-item">
                            <a class="nav-link active filter-tab" href="javascript:void(0)" data-filter="">Semua Kategori</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link filter-tab" href="javascript:void(0)" data-filter="Pejabat Pemerintah">Pejabat Pemerintah</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link filter-tab" href="javascript:void(0)" data-filter="Lembaga">Lembaga</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link filter-tab" href="javascript:void(0)" data-filter="Internal">Internal</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link filter-tab" href="javascript:void(0)" data-filter="Perorangan">Perorangan</a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <table class="table table-bordered table-striped table-hover" id="tableTujuan">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">No</th>
                                <th>Nama Tujuan</th>
                                <th>Kategori</th>
                                <th>Jabatan</th>
                                <th>Instansi</th>
                                <th>Alamat / Kota</th>
                                <th>Kontak</th>
                                <th style="width: 100px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($tujuan as $t): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <strong><?= esc($t['NamaTujuan']) ?></strong>
                                        <?php if (($t['JenisKelamin'] ?? '') === 'L'): ?>
                                            <span class="badge badge-primary ml-1" title="Laki-laki (Otomatis sapaan Bapak)">Bapak</span>
                                        <?php elseif (($t['JenisKelamin'] ?? '') === 'P'): ?>
                                            <span class="badge badge-pink ml-1" style="background:#e83e8c;color:#fff;" title="Perempuan (Otomatis sapaan Ibu)">Ibu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?= esc($t['KategoriTujuan']) ?></span>
                                    </td>
                                    <td><?= esc($t['Jabatan'] ?: '-') ?></td>
                                    <td><?= esc($t['Instansi'] ?: '-') ?></td>
                                    <td>
                                        <?= esc($t['Alamat'] ?: '') ?>
                                        <?= !empty($t['Kota']) ? '<br><small class="text-muted"><i class="fas fa-map-marker-alt"></i> ' . esc($t['Kota']) . '</small>' : '' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($t['NoHp'])): ?>
                                            <div><i class="fas fa-phone-alt text-success fa-xs mr-1"></i><?= esc($t['NoHp']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($t['Email'])): ?>
                                            <div><i class="fas fa-envelope text-primary fa-xs mr-1"></i><?= esc($t['Email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-warning btn-xs btn-edit-tujuan"
                                                data-id="<?= $t['Id'] ?>"
                                                data-nama="<?= esc($t['NamaTujuan']) ?>"
                                                data-jk="<?= esc($t['JenisKelamin'] ?? '') ?>"
                                                data-kategori="<?= esc($t['KategoriTujuan']) ?>"
                                                data-jabatan="<?= esc($t['Jabatan']) ?>"
                                                data-instansi="<?= esc($t['Instansi']) ?>"
                                                data-alamat="<?= esc($t['Alamat']) ?>"
                                                data-kota="<?= esc($t['Kota']) ?>"
                                                data-nohp="<?= esc($t['NoHp']) ?>"
                                                data-email="<?= esc($t['Email']) ?>"
                                                data-idtpq="<?= esc($t['IdTpq']) ?>"
                                                title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-danger btn-xs btn-delete-tujuan"
                                                data-id="<?= $t['Id'] ?>"
                                                data-nama="<?= esc($t['NamaTujuan']) ?>"
                                                title="Hapus">
                                            <i class="fas fa-trash"></i>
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

<!-- Modal Add Tujuan -->
<div class="modal fade" id="modalAddTujuan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus mr-2"></i>Tambah Tujuan Surat</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formAddTujuan">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label>Nama Tujuan / Pejabat <span class="text-danger">*</span></label>
                            <input type="text" name="NamaTujuan" class="form-control" placeholder="Contoh: Sudarno, S.Pd" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Jenis Kelamin</label>
                            <select name="JenisKelamin" class="form-control">
                                <option value="">-- Umum (Bapak/Ibu) --</option>
                                <option value="L">Laki-laki (Bapak)</option>
                                <option value="P">Perempuan (Ibu)</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Kategori Tujuan <span class="text-danger">*</span></label>
                            <select name="KategoriTujuan" class="form-control" required>
                                <option value="Pejabat Pemerintah">Pejabat Pemerintah</option>
                                <option value="Lembaga">Lembaga</option>
                                <option value="Internal">Internal</option>
                                <option value="Perorangan" selected>Perorangan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Jabatan</label>
                            <input type="text" name="Jabatan" class="form-control" placeholder="Contoh: Kepala Bagian KESRA">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Instansi / Lembaga</label>
                            <input type="text" name="Instansi" class="form-control" placeholder="Contoh: Kantor Bupati Bintan">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Alamat Lengkap</label>
                            <textarea name="Alamat" class="form-control" rows="2" placeholder="Jalan, No, RT/RW..."></textarea>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Kota / Kabupaten</label>
                            <input type="text" name="Kota" class="form-control" placeholder="Contoh: Bintan">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>No. Handphone / WhatsApp</label>
                            <input type="text" name="NoHp" class="form-control" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Email</label>
                            <input type="email" name="Email" class="form-control" placeholder="nama@email.com">
                        </div>
                    </div>
                    <?php if ($isAdmin): ?>
                        <div class="form-group">
                            <label>Terikat TPQ Tertentu (Kosongkan jika Umum / Global)</label>
                            <select name="IdTpq" class="form-control">
                                <option value="">-- Umum / Semua Lembaga --</option>
                                <?php foreach ($listTpq as $tpq): ?>
                                    <option value="<?= $tpq['IdTpq'] ?>"><?= esc($tpq['NamaTpq']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success font-weight-bold" id="btnSaveAddTujuan">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Tujuan -->
<div class="modal fade" id="modalEditTujuan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-2"></i>Edit Tujuan Surat</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditTujuan">
                <input type="hidden" name="id" id="editTujuanId">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label>Nama Tujuan / Pejabat <span class="text-danger">*</span></label>
                            <input type="text" name="NamaTujuan" id="editTujuanNama" class="form-control" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Jenis Kelamin</label>
                            <select name="JenisKelamin" id="editTujuanJk" class="form-control">
                                <option value="">-- Umum (Bapak/Ibu) --</option>
                                <option value="L">Laki-laki (Bapak)</option>
                                <option value="P">Perempuan (Ibu)</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Kategori Tujuan <span class="text-danger">*</span></label>
                            <select name="KategoriTujuan" id="editTujuanKategori" class="form-control" required>
                                <option value="Pejabat Pemerintah">Pejabat Pemerintah</option>
                                <option value="Lembaga">Lembaga</option>
                                <option value="Internal">Internal</option>
                                <option value="Perorangan">Perorangan</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Jabatan</label>
                            <input type="text" name="Jabatan" id="editTujuanJabatan" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Instansi / Lembaga</label>
                            <input type="text" name="Instansi" id="editTujuanInstansi" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Alamat Lengkap</label>
                            <textarea name="Alamat" id="editTujuanAlamat" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Kota / Kabupaten</label>
                            <input type="text" name="Kota" id="editTujuanKota" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>No. Handphone / WhatsApp</label>
                            <input type="text" name="NoHp" id="editTujuanNoHp" class="form-control">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Email</label>
                            <input type="email" name="Email" id="editTujuanEmail" class="form-control">
                        </div>
                    </div>
                    <?php if ($isAdmin): ?>
                        <div class="form-group">
                            <label>Terikat TPQ Tertentu (Kosongkan jika Umum / Global)</label>
                            <select name="IdTpq" id="editTujuanIdTpq" class="form-control">
                                <option value="">-- Umum / Semua Lembaga --</option>
                                <?php foreach ($listTpq as $tpq): ?>
                                    <option value="<?= $tpq['IdTpq'] ?>"><?= esc($tpq['NamaTpq']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning font-weight-bold" id="btnSaveEditTujuan">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const FILTER_STORAGE_KEY = 'tpqsmart_tujuan_filter_kategori_v1';
    let dtTujuan = null;
    let editingRowNode = null;

    function escTujuanHtml(str) {
        return $('<div>').text(String(str ?? '')).html();
    }

    function buildNamaTujuanCellHtml(nama, jk) {
        let html = '<strong>' + escTujuanHtml(nama) + '</strong>';
        if (jk === 'L') {
            html += ' <span class="badge badge-primary ml-1" title="Laki-laki (Otomatis sapaan Bapak)">Bapak</span>';
        } else if (jk === 'P') {
            html += ' <span class="badge badge-pink ml-1" style="background:#e83e8c;color:#fff;" title="Perempuan (Otomatis sapaan Ibu)">Ibu</span>';
        }
        return html;
    }

    function buildAlamatKotaCellHtml(alamat, kota) {
        let html = escTujuanHtml(alamat || '');
        if (kota) {
            html += '<br><small class="text-muted"><i class="fas fa-map-marker-alt"></i> ' + escTujuanHtml(kota) + '</small>';
        }
        return html;
    }

    function buildKontakCellHtml(noHp, email) {
        let html = '';
        if (noHp) {
            html += '<div><i class="fas fa-phone-alt text-success fa-xs mr-1"></i>' + escTujuanHtml(noHp) + '</div>';
        }
        if (email) {
            html += '<div><i class="fas fa-envelope text-primary fa-xs mr-1"></i>' + escTujuanHtml(email) + '</div>';
        }
        return html;
    }

    function buildAksiCellHtml(d) {
        return '<button type="button" class="btn btn-warning btn-xs btn-edit-tujuan"'
            + ' data-id="' + escTujuanHtml(d.id) + '"'
            + ' data-nama="' + escTujuanHtml(d.nama) + '"'
            + ' data-jk="' + escTujuanHtml(d.jk) + '"'
            + ' data-kategori="' + escTujuanHtml(d.kategori) + '"'
            + ' data-jabatan="' + escTujuanHtml(d.jabatan) + '"'
            + ' data-instansi="' + escTujuanHtml(d.instansi) + '"'
            + ' data-alamat="' + escTujuanHtml(d.alamat) + '"'
            + ' data-kota="' + escTujuanHtml(d.kota) + '"'
            + ' data-nohp="' + escTujuanHtml(d.nohp) + '"'
            + ' data-email="' + escTujuanHtml(d.email) + '"'
            + ' data-idtpq="' + escTujuanHtml(d.idtpq) + '"'
            + ' title="Edit"><i class="fas fa-edit"></i></button> '
            + '<button type="button" class="btn btn-danger btn-xs btn-delete-tujuan"'
            + ' data-id="' + escTujuanHtml(d.id) + '"'
            + ' data-nama="' + escTujuanHtml(d.nama) + '"'
            + ' title="Hapus"><i class="fas fa-trash"></i></button>';
    }

    function applyKategoriFilter(filterVal, saveToStorage) {
        const val = String(filterVal ?? '');
        $('.filter-tab').removeClass('active');
        const $targetTab = $('.filter-tab').filter(function() {
            return String($(this).attr('data-filter') ?? '') === val;
        }).first();
        if ($targetTab.length) {
            $targetTab.addClass('active');
        } else {
            $('.filter-tab').first().addClass('active');
        }
        if (saveToStorage) {
            try { localStorage.setItem(FILTER_STORAGE_KEY, val); } catch (e) {}
        }
        if (dtTujuan) {
            dtTujuan.column(2).search(val).draw();
        }
    }

    if ($.fn.DataTable) {
        dtTujuan = $('#tableTujuan').DataTable({
            responsive: true,
            stateSave: true,
            stateDuration: 0,
            language: { url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json' }
        });

        // Filter tab category + simpan ke localStorage
        $('.filter-tab').on('click', function() {
            const filterVal = $(this).attr('data-filter') || '';
            applyKategoriFilter(filterVal, true);
        });

        // Pulihkan filter tab terakhir dari localStorage (tanpa menimpa search & pageLength dari stateSave)
        try {
            const savedFilter = localStorage.getItem(FILTER_STORAGE_KEY);
            if (savedFilter !== null) {
                $('.filter-tab').removeClass('active');
                const $targetTab = $('.filter-tab').filter(function() {
                    return String($(this).attr('data-filter') ?? '') === savedFilter;
                }).first();
                ($targetTab.length ? $targetTab : $('.filter-tab').first()).addClass('active');
                if (dtTujuan.column(2).search() !== savedFilter) {
                    dtTujuan.column(2).search(savedFilter).draw(false);
                }
            }
        } catch (e) {}
    }

    // Submit Add Tujuan
    $('#formAddTujuan').on('submit', function(e) {
        e.preventDefault();
        $('#btnSaveAddTujuan').prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: '<?= base_url('backend/administrasi/tujuan/store') ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                } else {
                    let errMsg = res.message;
                    if (res.errors) {
                        errMsg += '<br>' + Object.values(res.errors).join('<br>');
                    }
                    Swal.fire('Gagal', errMsg, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            },
            complete: function() {
                $('#btnSaveAddTujuan').prop('disabled', false).text('Simpan');
            }
        });
    });

    // Populate Edit Modal (delegated untuk kompatibilitas pagination & responsive DataTables)
    $(document).on('click', '.btn-edit-tujuan', function() {
        const $btn = $(this);
        let $tr = $btn.closest('tr');
        if ($tr.hasClass('child')) {
            $tr = $tr.prev();
        }
        editingRowNode = $tr.length ? $tr[0] : null;

        $('#editTujuanId').val($btn.attr('data-id') || '');
        $('#editTujuanNama').val($btn.attr('data-nama') || '');
        $('#editTujuanJk').val($btn.attr('data-jk') || '');
        $('#editTujuanKategori').val($btn.attr('data-kategori') || '');
        $('#editTujuanJabatan').val($btn.attr('data-jabatan') || '');
        $('#editTujuanInstansi').val($btn.attr('data-instansi') || '');
        $('#editTujuanAlamat').val($btn.attr('data-alamat') || '');
        $('#editTujuanKota').val($btn.attr('data-kota') || '');
        $('#editTujuanNoHp').val($btn.attr('data-nohp') || '');
        $('#editTujuanEmail').val($btn.attr('data-email') || '');
        $('#editTujuanIdTpq').val($btn.attr('data-idtpq') || '');
        $('#modalEditTujuan').modal('show');
    });

    // Submit Edit Tujuan (tanpa refresh halaman)
    $('#formEditTujuan').on('submit', function(e) {
        e.preventDefault();
        const id = $('#editTujuanId').val();
        const updated = {
            id: id,
            nama: ($('#editTujuanNama').val() || '').trim(),
            jk: $('#editTujuanJk').val() || '',
            kategori: $('#editTujuanKategori').val() || '',
            jabatan: ($('#editTujuanJabatan').val() || '').trim(),
            instansi: ($('#editTujuanInstansi').val() || '').trim(),
            alamat: ($('#editTujuanAlamat').val() || '').trim(),
            kota: ($('#editTujuanKota').val() || '').trim(),
            nohp: ($('#editTujuanNoHp').val() || '').trim(),
            email: ($('#editTujuanEmail').val() || '').trim(),
            idtpq: $('#editTujuanIdTpq').length ? ($('#editTujuanIdTpq').val() || '') : ''
        };

        $('#btnSaveEditTujuan').prop('disabled', true).text('Memperbarui...');

        $.ajax({
            url: '<?= base_url('backend/administrasi/tujuan/update') ?>/' + id,
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    $('#modalEditTujuan').modal('hide');

                    if (dtTujuan && editingRowNode) {
                        const rowApi = dtTujuan.row(editingRowNode);
                        const existingData = rowApi.data();
                        const noVal = Array.isArray(existingData) ? existingData[0] : $(editingRowNode).find('td:first').text();
                        rowApi.data([
                            noVal,
                            buildNamaTujuanCellHtml(updated.nama, updated.jk),
                            '<span class="badge badge-info">' + escTujuanHtml(updated.kategori) + '</span>',
                            escTujuanHtml(updated.jabatan || '-'),
                            escTujuanHtml(updated.instansi || '-'),
                            buildAlamatKotaCellHtml(updated.alamat, updated.kota),
                            buildKontakCellHtml(updated.nohp, updated.email),
                            buildAksiCellHtml(updated)
                        ]).draw(false);
                    } else if (editingRowNode) {
                        const $tds = $(editingRowNode).find('td');
                        $tds.eq(1).html(buildNamaTujuanCellHtml(updated.nama, updated.jk));
                        $tds.eq(2).html('<span class="badge badge-info">' + escTujuanHtml(updated.kategori) + '</span>');
                        $tds.eq(3).text(updated.jabatan || '-');
                        $tds.eq(4).text(updated.instansi || '-');
                        $tds.eq(5).html(buildAlamatKotaCellHtml(updated.alamat, updated.kota));
                        $tds.eq(6).html(buildKontakCellHtml(updated.nohp, updated.email));
                        $tds.eq(7).html(buildAksiCellHtml(updated));
                    }

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: res.message || 'Data tujuan berhasil diperbarui',
                        showConfirmButton: false,
                        timer: 1800
                    });
                } else {
                    let errMsg = res.message;
                    if (res.errors) {
                        errMsg += '<br>' + Object.values(res.errors).join('<br>');
                    }
                    Swal.fire('Gagal', errMsg, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            },
            complete: function() {
                $('#btnSaveEditTujuan').prop('disabled', false).text('Perbarui');
            }
        });
    });

    // Delete Tujuan (delegated + hapus baris langsung tanpa reload)
    $(document).on('click', '.btn-delete-tujuan', function() {
        const $btn = $(this);
        const id = $btn.attr('data-id');
        const nama = $btn.attr('data-nama') || '';
        let $tr = $btn.closest('tr');
        if ($tr.hasClass('child')) {
            $tr = $tr.prev();
        }
        Swal.fire({
            title: 'Hapus Tujuan Surat?',
            text: 'Data tujuan "' + nama + '" akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('<?= base_url('backend/administrasi/tujuan/delete') ?>/' + id, function(res) {
                    if (res.success) {
                        if (dtTujuan && $tr.length) {
                            dtTujuan.row($tr[0]).remove().draw(false);
                        } else if ($tr.length) {
                            $tr.remove();
                        }
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: res.message || 'Data tujuan dihapus',
                            showConfirmButton: false,
                            timer: 1800
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }, 'json');
            }
        });
    });
});
</script>

<?= $this->endSection(); ?>
