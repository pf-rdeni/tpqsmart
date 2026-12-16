<!-- ==================== MODAL BUAT / EDIT LIST ==================== -->
<div class="modal fade" id="modalFormList" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formList" class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalFormListTitle">Buat Daftar Insentif Baru</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="listId">
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label>Nama Daftar Insentif <span class="text-danger">*</span></label>
                        <input type="text" name="NamaList" id="listNamaList" class="form-control"
                               placeholder="Misal: Insentif Kabupaten Bintan 2026" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Tahun Anggaran <span class="text-danger">*</span></label>
                        <input type="text" name="TahunAnggaran" id="listTahunAnggaran" class="form-control"
                               value="<?= date('Y') ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Level Program <span class="text-danger">*</span></label>
                        <select name="Level" id="listLevel" class="form-control">
                            <option value="kabupaten">Kabupaten / Kota</option>
                            <option value="provinsi">Provinsi</option>
                            <option value="lainnya">Lainnya / Khusus</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Provinsi</label>
                        <input type="text" name="Provinsi" id="listProvinsi" class="form-control" list="datalistProvinsi"
                               placeholder="KEPULAUAN RIAU">
                        <datalist id="datalistProvinsi">
                            <?php foreach ($wilayah['provinsi'] ?? [] as $p): ?>
                                <option value="<?= esc($p) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-4 form-group" id="wrapListKabupaten">
                        <label>Kabupaten / Kota</label>
                        <input type="text" name="Kabupaten" id="listKabupaten" class="form-control" list="datalistKabupaten"
                               placeholder="BINTAN">
                        <datalist id="datalistKabupaten">
                            <?php foreach ($wilayah['kabupaten'] ?? [] as $k): ?>
                                <option value="<?= esc($k) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Status Daftar</label>
                        <select name="Status" id="listStatus" class="form-control">
                            <option value="aktif">Aktif</option>
                            <option value="draft">Draft</option>
                            <option value="arsip">Arsip (Disembunyikan dari Tab)</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Urutan Tab</label>
                        <input type="number" name="Urutan" id="listUrutan" class="form-control" value="0">
                    </div>
                    <div class="col-md-5 form-group d-flex align-items-end">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" name="CekBerkas" id="listCekBerkas" value="1" checked>
                            <label class="custom-control-label" for="listCekBerkas">
                                Tampilkan Cek Kelengkapan Berkas
                            </label>
                        </div>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label>Keterangan</label>
                    <textarea name="Keterangan" id="listKeterangan" class="form-control" rows="2"
                              placeholder="Catatan program atau sumber dana insentif..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL DUPLIKASI LIST ==================== -->
<div class="modal fade" id="modalDuplicateList" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form id="formDuplicateList" class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Duplikasi Daftar Insentif</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="dupSourceId">
                <div class="form-group">
                    <label>Nama Daftar Baru <span class="text-danger">*</span></label>
                    <input type="text" name="NamaList" id="dupNamaList" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Tahun Anggaran Baru</label>
                    <input type="text" name="TahunAnggaran" id="dupTahunAnggaran" class="form-control" required>
                </div>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" name="CopyPeserta" id="dupCopyPeserta" value="1" checked>
                    <label class="custom-control-label" for="dupCopyPeserta">
                        Salin seluruh peserta beserta kategori status &amp; peran ke list baru
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info"><i class="fas fa-copy"></i> Duplikasi</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL PILIH & TAMBAH GURU ==================== -->
<div class="modal fade" id="modalTambahGuru" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus mr-1"></i> Pilih Guru untuk Dimasukkan ke List</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row mb-2">
                    <div class="col-md-2 form-group mb-2">
                        <label class="small mb-1">Provinsi</label>
                        <select id="candProvinsi" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            <?php foreach ($wilayah['provinsi'] ?? [] as $p): ?>
                                <option value="<?= esc($p) ?>"><?= esc($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-2">
                        <label class="small mb-1">Kabupaten</label>
                        <select id="candKabupaten" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            <?php foreach ($wilayah['kabupaten'] ?? [] as $k): ?>
                                <option value="<?= esc($k) ?>"><?= esc($k) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-2">
                        <label class="small mb-1">Kelurahan/Desa</label>
                        <select id="candKelurahan" class="form-control form-control-sm">
                            <option value="">Semua</option>
                            <?php foreach ($wilayah['kelurahan'] ?? [] as $kl): ?>
                                <option value="<?= esc($kl) ?>"><?= esc($kl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-2">
                        <label class="small mb-1">Lembaga TPQ</label>
                        <select id="candTpq" class="form-control form-control-sm">
                            <option value="">Semua TPQ</option>
                            <?php foreach ($tpqList ?? [] as $tpq): ?>
                                <option value="<?= esc($tpq['IdTpq']) ?>"><?= esc(toTitleCase($tpq['NamaTpq'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-2">
                        <label class="small mb-1">Cari NIK / Nama Guru</label>
                        <input type="text" id="candSearch" class="form-control form-control-sm" placeholder="Ketik nama atau NIK...">
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 bg-light p-2 rounded">
                    <div class="d-flex flex-wrap" style="gap: 14px;">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="candOnlyUnassigned" checked>
                            <label class="custom-control-label small" for="candOnlyUnassigned">Sembunyikan yang sudah masuk list ini</label>
                        </div>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="candIncludeInactive">
                            <label class="custom-control-label small" for="candIncludeInactive">Tampilkan guru non-aktif</label>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <select id="candDefaultStatus" class="form-control form-control-sm" style="width: auto;">
                            <option value="">Status Default (Otomatis)</option>
                            <?php foreach ($kategoriStatusActive as $ks): ?>
                                <option value="<?= (int) $ks['id'] ?>"><?= esc($ks['Nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="candDefaultPeran" class="form-control form-control-sm" style="width: auto;">
                            <option value="">Peran Default (Ikuti Data Guru)</option>
                            <?php foreach ($kategoriPeranActive as $kp): ?>
                                <option value="<?= (int) $kp['id'] ?>"><?= esc($kp['Nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="table-responsive" style="max-height: 370px; overflow-y: auto;">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th width="36" class="text-center"><input type="checkbox" id="candCheckAll"></th>
                                <th>NIK / Nama Guru</th>
                                <th>Lembaga TPQ</th>
                                <th>Wilayah</th>
                                <th class="text-center">Peran Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody id="candTableBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="text-muted small" id="candSelectedInfo">0 dipilih</span>
                <div>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-success" id="btnSubmitTambahGuru">
                        <i class="fas fa-plus-circle"></i> Tambahkan Guru Terpilih
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL KELOLA KATEGORI DINAMIS ==================== -->
<div class="modal fade" id="modalKelolaKategori" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-tags mr-1"></i> Kelola Kategori Peserta Dinamis</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formKategori" class="border rounded p-2 mb-3 bg-light">
                    <input type="hidden" name="id" id="katId">
                    <div class="row align-items-end">
                        <div class="col-md-4 form-group mb-1">
                            <label class="small mb-1">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="Nama" id="katNama" class="form-control form-control-sm"
                                   placeholder="Misal: Honorer / Imam Masjid" required>
                        </div>
                        <div class="col-md-3 form-group mb-1">
                            <label class="small mb-1">Grup</label>
                            <select name="Grup" id="katGrup" class="form-control form-control-sm">
                                <option value="peran">Peran / Kategori</option>
                                <option value="status_kepegawaian">Status Kepegawaian</option>
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-1">
                            <label class="small mb-1">Warna Badge</label>
                            <select name="Warna" id="katWarna" class="form-control form-control-sm">
                                <option value="primary">Biru (Primary)</option>
                                <option value="success">Hijau (Success)</option>
                                <option value="info">Cyan (Info)</option>
                                <option value="warning">Kuning (Warning)</option>
                                <option value="danger">Merah (Danger)</option>
                                <option value="dark">Gelap (Dark)</option>
                                <option value="secondary">Abu (Secondary)</option>
                            </select>
                        </div>
                        <div class="col-md-1 form-group mb-1">
                            <label class="small mb-1">Urut</label>
                            <input type="number" name="Urutan" id="katUrutan" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-2 form-group mb-1">
                            <button type="submit" class="btn btn-sm btn-info btn-block"><i class="fas fa-save"></i> Simpan</button>
                            <button type="button" id="btnCancelEditKategori" class="btn btn-xs btn-link btn-block p-0" style="display:none;">Batal Edit</button>
                        </div>
                    </div>
                </form>

                <?php foreach (['status_kepegawaian' => 'Grup Status Kepegawaian', 'peran' => 'Grup Peran / Kategori Insentif'] as $gKey => $gLabel): ?>
                    <h6 class="font-weight-bold mb-1"><?= $gLabel ?></h6>
                    <table class="table table-bordered table-sm mb-3">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama</th>
                                <th width="90" class="text-center">Badge</th>
                                <th width="70" class="text-center">Urut</th>
                                <th width="90" class="text-center">Status</th>
                                <th width="130" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kategoriAllGrouped[$gKey] ?? [] as $k): ?>
                                <tr>
                                    <td><?= esc($k['Nama']) ?></td>
                                    <td class="text-center"><span class="badge badge-<?= esc($k['Warna']) ?>"><?= esc($k['Warna']) ?></span></td>
                                    <td class="text-center"><?= (int) $k['Urutan'] ?></td>
                                    <td class="text-center">
                                        <span class="badge <?= (int) $k['Aktif'] === 1 ? 'badge-success' : 'badge-secondary' ?>">
                                            <?= (int) $k['Aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-warning btn-edit-kategori"
                                                data-kat="<?= esc(json_encode($k), 'attr') ?>"><i class="fas fa-edit"></i></button>
                                        <button type="button" class="btn btn-xs btn-secondary btn-toggle-kategori"
                                                data-id="<?= (int) $k['id'] ?>" title="Aktif/Nonaktifkan"><i class="fas fa-power-off"></i></button>
                                        <?php if ((int) ($k['IsDefault'] ?? 0) === 0): ?>
                                            <button type="button" class="btn btn-xs btn-danger btn-delete-kategori"
                                                    data-id="<?= (int) $k['id'] ?>"><i class="fas fa-trash"></i></button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL MASTER BERKAS ==================== -->
<div class="modal fade" id="modalMasterBerkas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <h5 class="modal-title"><i class="fas fa-file-alt mr-1"></i> Kelola Master Berkas Persyaratan</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formMasterBerkas" class="border rounded p-2 mb-3 bg-light">
                    <input type="hidden" name="id" id="bmId">
                    <div class="row align-items-end">
                        <div class="col-md-3 form-group mb-1">
                            <label class="small mb-1">Label Kolom <span class="text-danger">*</span></label>
                            <input type="text" name="NamaBerkas" id="bmNamaBerkas" class="form-control form-control-sm" placeholder="Misal: SK Mengajar" required>
                        </div>
                        <div class="col-md-3 form-group mb-1">
                            <label class="small mb-1">Map NamaBerkas</label>
                            <input type="text" name="MapNamaBerkas" id="bmMapNamaBerkas" class="form-control form-control-sm" placeholder="Sama dgn tbl_guru_berkas">
                        </div>
                        <div class="col-md-2 form-group mb-1">
                            <label class="small mb-1">Map DataBerkas</label>
                            <input type="text" name="MapDataBerkas" id="bmMapDataBerkas" class="form-control form-control-sm" placeholder="Opsional (BPR/BRK)">
                        </div>
                        <div class="col-md-2 form-group mb-1">
                            <label class="small mb-1">Keterangan</label>
                            <input type="text" name="Keterangan" id="bmKeterangan" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-1 form-group mb-1">
                            <label class="small mb-1">Urut</label>
                            <input type="number" name="Urutan" id="bmUrutan" class="form-control form-control-sm" value="0">
                        </div>
                        <div class="col-md-1 form-group mb-1">
                            <button type="submit" class="btn btn-sm btn-primary btn-block" title="Simpan"><i class="fas fa-save"></i></button>
                            <button type="button" id="btnCancelEditBm" class="btn btn-xs btn-link p-0" style="display:none;">Batal</button>
                        </div>
                    </div>
                </form>

                <table class="table table-bordered table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Label Berkas</th>
                            <th>Mapping <code>tbl_guru_berkas</code></th>
                            <th>Status</th>
                            <th width="120" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($berkasMasterAll ?? [] as $bm): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($bm['NamaBerkas']) ?></strong>
                                    <?php if (!empty($bm['Keterangan'])): ?>
                                        <br><small class="text-muted"><?= esc($bm['Keterangan']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?= esc($bm['MapNamaBerkas']) ?></code>
                                    <?= !empty($bm['MapDataBerkas']) ? ' / <code>' . esc($bm['MapDataBerkas']) . '</code>' : '' ?>
                                </td>
                                <td>
                                    <span class="badge <?= (int) $bm['Aktif'] === 1 ? 'badge-success' : 'badge-secondary' ?>">
                                        <?= (int) $bm['Aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-warning btn-edit-bm"
                                            data-bm="<?= esc(json_encode($bm), 'attr') ?>"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-xs btn-secondary btn-toggle-bm"
                                            data-id="<?= (int) $bm['id'] ?>"><i class="fas fa-power-off"></i></button>
                                    <?php if ((int) ($bm['IsDefault'] ?? 0) === 0): ?>
                                        <button type="button" class="btn btn-xs btn-danger btn-delete-bm"
                                                data-id="<?= (int) $bm['id'] ?>"><i class="fas fa-trash"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL EDIT REKENING ==================== -->
<div class="modal fade" id="modalEditRekening" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">Ubah No. Rekening</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rekIdGuru">
                <p class="font-weight-bold mb-2" id="rekNamaGuru"></p>
                <div class="form-group">
                    <label class="small">No. Rekening BPR (11 digit)</label>
                    <input type="text" id="rekNoBpr" class="form-control form-control-sm" maxlength="11">
                </div>
                <div class="form-group mb-0">
                    <label class="small">No. Rekening BRK (10 digit)</label>
                    <input type="text" id="rekNoBrk" class="form-control form-control-sm" maxlength="10">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm" id="btnSaveRekening">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL PREVIEW BERKAS ==================== -->
<div class="modal fade" id="modalPreviewBerkas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewBerkasTitle">Pratinjau Berkas</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-center" id="previewBerkasBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-warning btn-sm" id="btnEditFromPreview" style="display:none;">
                    <i class="fas fa-edit"></i> Edit / Ganti Berkas
                </button>
                <a href="#" target="_blank" id="previewBerkasOpenTab" class="btn btn-primary btn-sm">
                    <i class="fas fa-external-link-alt"></i> Buka di Tab Baru
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL UPLOAD / EDIT / CROP BERKAS INLINE ==================== -->
<div class="modal fade" id="modalUploadEditBerkas" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title" id="uploadEditModalTitle">
                    <i class="fas fa-cloud-upload-alt mr-1"></i> Upload / Edit Berkas
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center border rounded p-2 mb-2 bg-light" style="gap: 8px;">
                    <div>
                        <strong id="ueGuruNama">-</strong>
                        <span class="text-muted small ml-1">(<span id="ueGuruNik">-</span>)</span>
                        <span class="badge badge-info ml-2" id="ueBerkasLabel">-</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <div id="wrapInlineNoRek" class="input-group input-group-sm" style="display:none; width: 280px;">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold" id="inlineNoRekLabel">No. Rek</span>
                            </div>
                            <input type="text" id="inlineNoRekInput" class="form-control" placeholder="Opsional: isi no rekening">
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-danger" id="btnDeleteCurrentBerkas" style="display:none;">
                            <i class="fas fa-trash"></i> Hapus Berkas
                        </button>
                    </div>
                </div>

                <div class="row align-items-center mb-2" style="row-gap: 6px;">
                    <div class="col-md-5">
                        <div class="custom-file custom-file-sm">
                            <input type="file" class="custom-file-input" id="ueFileInput" accept="image/jpeg,image/png,image/webp,application/pdf">
                            <label class="custom-file-label small" for="ueFileInput" id="ueFileLabel">Pilih file JPG / PNG / PDF (Maks. 25MB) atau Ctrl+V...</label>
                        </div>
                    </div>
                    <div class="col-md-7 text-md-right">
                        <div class="btn-group btn-group-sm mr-1 mb-1">
                            <button type="button" class="btn btn-outline-secondary" id="btnRatioDefault" title="Rasio sesuai standar jenis berkas">Rasio Standar</button>
                            <button type="button" class="btn btn-outline-secondary" id="btnRatioSwap" title="Tukar Portrait / Landscape"><i class="fas fa-exchange-alt"></i> Putar Rasio</button>
                            <button type="button" class="btn btn-outline-secondary" id="btnRatioFree">Bebas</button>
                        </div>
                        <div class="btn-group btn-group-sm mb-1">
                            <button type="button" class="btn btn-outline-primary" id="btnCropRotLeft" title="Putar Kiri 90°"><i class="fas fa-undo"></i></button>
                            <button type="button" class="btn btn-outline-primary" id="btnCropRotRight" title="Putar Kanan 90°"><i class="fas fa-redo"></i></button>
                            <button type="button" class="btn btn-outline-secondary" id="btnCropReset" title="Reset Area Crop"><i class="fas fa-sync-alt"></i></button>
                            <button type="button" class="btn btn-outline-info" id="btnReloadCurrentImg" style="display:none;" title="Muat Ulang Gambar Tersimpan"><i class="fas fa-image"></i> Gambar Lama</button>
                        </div>
                    </div>
                </div>

                <div class="border rounded d-flex align-items-center justify-content-center position-relative"
                     style="height: 55vh; min-height: 300px; background: #1e1e1e; overflow: hidden;">
                    <img id="insentifCropImage" src="" alt="Crop Preview" style="max-width: 100%; max-height: 100%; display: none;">
                    <div id="insentifCropPlaceholder" class="text-center text-light p-4">
                        <i class="fas fa-cloud-upload-alt fa-3x mb-2 text-secondary"></i>
                        <p class="mb-1">Pilih file <strong>JPG / PNG / PDF</strong> di atas atau tempel gambar (<strong>Ctrl+V</strong>).</p>
                        <small class="text-muted">Gambar akan di-crop sesuai rasio dokumen dan langsung memperbarui tabel tanpa pindah halaman.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <small class="text-muted">Format simpan: JPEG terkompresi rapi di <code>tbl_guru_berkas</code>.</small>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnSaveInlineBerkas" disabled>
                        <i class="fas fa-save"></i> Simpan &amp; Upload Berkas
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL PRINT BULK PDF / ZIP PER LIST ==================== -->
<?php if ($activeList !== null): ?>
<div class="modal fade" id="modalPrintBulkList" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-print mr-1"></i> Print Bulk PDF / ZIP — <?= esc($activeList['NamaList']) ?></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Dokumen yang Akan Dicetak:</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="blkAsn" name="bulkListFileTypes[]" value="asn" checked>
                        <label class="form-check-label" for="blkAsn">Surat Pernyataan Tidak Berstatus ASN</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="blkIns" name="bulkListFileTypes[]" value="insentif" checked>
                        <label class="form-check-label" for="blkIns">Surat Pernyataan Tidak Sedang Menerima Insentif</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="blkRek" name="bulkListFileTypes[]" value="rekomendasi" checked>
                        <label class="form-check-label" for="blkRek">Surat Rekomendasi (otomatis hanya untuk Guru Ngaji)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="blkLamp" name="bulkListFileTypes[]" value="lampiran" checked>
                        <label class="form-check-label" for="blkLamp">Lampiran Berkas Guru</label>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small">Filter Status Kepegawaian</label>
                        <select id="bulkListKatStatus" class="form-control form-control-sm">
                            <option value="">Semua Status</option>
                            <?php foreach ($kategoriStatusActive as $ks): ?>
                                <option value="<?= (int) $ks['id'] ?>"><?= esc($ks['Nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small">Filter Peran / Kategori</label>
                        <select id="bulkListKatPeran" class="form-control form-control-sm">
                            <option value="">Semua Peran</option>
                            <?php foreach ($kategoriPeranActive as $kp): ?>
                                <option value="<?= (int) $kp['id'] ?>"><?= esc($kp['Nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small">Filter TPQ (opsional, bisa pilih lebih dari satu)</label>
                    <select id="bulkListFilterTpq" class="form-control select2" multiple="multiple" style="width: 100%;">
                        <?php foreach ($pesertaSummary['byTpq'] ?? [] as $tpqOpt): ?>
                            <option value="<?= esc($tpqOpt['IdTpq']) ?>"><?= esc($tpqOpt['NamaTpq']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small">Profil Pengaturan Surat (Nomor &amp; Tahun Usulan)</label>
                    <select id="bulkListSuratPreset" class="form-control form-control-sm">
                        <?php foreach (($suratConfig['presets'] ?? []) as $pId => $pRow): ?>
                            <?php $rp = $resolvedPresets[$pId] ?? $pRow; ?>
                            <option value="<?= esc($pId) ?>" <?= ($activeSuratPresetId ?? '') === $pId ? 'selected' : '' ?>>
                                <?= esc($pRow['nama_preset']) ?> — No: <?= esc($rp['nomor_surat'] ?? '') ?> (Usulan <?= esc($rp['tahun_usulan'] ?? '') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small">Mode Warna / Skala Cetak Lampiran</label>
                    <select id="bulkListScaleMode" class="form-control form-control-sm">
                        <option value="">Ikuti Setting Per Berkas (Default)</option>
                        <option value="color">Paksa Semua: Berwarna (Asli / Color)</option>
                        <option value="grayscale">Paksa Semua: Grayscale Halus (Abu-abu Standar)</option>
                        <option value="bw_soft">Paksa Semua: B&amp;W Jelas (Kontras Ringan - Aman Foto KTP)</option>
                        <option value="bw_medium">Paksa Semua: B&amp;W Tegas (Kontras Sedang - Rekening/KK)</option>
                        <option value="bw_high">Paksa Semua: B&amp;W Tajam (Kontras Tinggi / Fotokopi)</option>
                    </select>
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="bulkListOnlyComplete" value="1">
                    <label class="form-check-label" for="bulkListOnlyComplete">
                        Hanya cetak peserta yang <strong>Berkas Lengkap (Ready Semua)</strong>
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="bulkListSingleZip" value="1">
                    <label class="form-check-label" for="bulkListSingleZip">
                        Gabungkan semua guru dalam satu folder ZIP (tidak dipisah per TPQ)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSubmitPrintBulkList">
                    <i class="fas fa-download"></i> Proses &amp; Unduh ZIP
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ==================== MODAL SETTING SURAT & NOMOR DINAMIS ==================== -->
<div class="modal fade" id="modalSettingSurat" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fas fa-envelope-open-text mr-1"></i> Pengaturan Dinamis Surat Rekomendasi &amp; Surat Pernyataan</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <?php
                $activeListId    = !empty($activeList['id']) ? (int) $activeList['id'] : 0;
                $presetsAll      = $suratConfig['presets'] ?? [];
                $defaultPresetId = $suratConfig['default_preset_id'] ?? '';
                $activeEditId    = ($activeSuratPresetId ?? '') ?: $defaultPresetId;
                $editPreset      = $presetsAll[$activeEditId] ?? (reset($presetsAll) ?: []);
                $sampleGuruId    = !empty($pesertaRows) ? ($pesertaRows[0]['IdGuru'] ?? '') : '';
                ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 6px;">
                    <h6 class="font-weight-bold mb-0">Daftar Profil Surat Tersimpan</h6>
                    <button type="button" class="btn btn-xs btn-primary" id="btnNewSuratPreset">
                        <i class="fas fa-plus"></i> Buat Profil Surat Baru
                    </button>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm mb-0 small">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Profil</th>
                                <th>Preview Nomor Surat</th>
                                <th class="text-center">Tahun Usulan</th>
                                <th>Tujuan Surat</th>
                                <th width="145" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($presetsAll as $pId => $pRow): ?>
                                <?php $rp = $resolvedPresets[$pId] ?? $pRow; ?>
                                <tr>
                                    <td>
                                        <strong><?= esc($pRow['nama_preset']) ?></strong>
                                        <?php if ($defaultPresetId === $pId): ?>
                                            <span class="badge badge-success ml-1">Default</span>
                                        <?php endif; ?>
                                        <?php if (($activeSuratPresetId ?? '') === $pId): ?>
                                            <span class="badge badge-info ml-1">Dipakai List Ini</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?= esc($rp['nomor_surat'] ?? $pRow['nomor_surat']) ?></code></td>
                                    <td class="text-center"><strong><?= esc($rp['tahun_usulan'] ?? $pRow['tahun_usulan']) ?></strong></td>
                                    <td><?= esc($pRow['tujuan_jabatan']) ?> (<?= esc($pRow['tujuan_wilayah']) ?>)</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-warning btn-edit-surat-preset"
                                                data-preset="<?= esc(json_encode($pRow), 'attr') ?>" title="Edit di Form Bawah">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($defaultPresetId !== $pId): ?>
                                            <button type="button" class="btn btn-xs btn-outline-success btn-default-surat-preset"
                                                    data-id="<?= esc($pId) ?>" title="Jadikan Default Global">
                                                <i class="fas fa-star"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (count($presetsAll) > 1): ?>
                                            <button type="button" class="btn btn-xs btn-danger btn-delete-surat-preset"
                                                    data-id="<?= esc($pId) ?>" title="Hapus Profil">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form id="formSuratPreset" class="border rounded p-3 bg-light">
                    <input type="hidden" name="id" id="spId" value="<?= esc($editPreset['id'] ?? '') ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 6px;">
                        <strong class="text-primary">Editor Profil Surat</strong>
                        <div>
                            <button type="button" class="btn btn-xs btn-outline-primary" id="btnTplSuratKab">Isi Template Kabupaten</button>
                            <button type="button" class="btn btn-xs btn-outline-indigo" id="btnTplSuratProv">Isi Template Provinsi</button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nama Profil Surat <span class="text-danger">*</span></label>
                            <input type="text" name="nama_preset" id="spNamaPreset" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['nama_preset'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-5 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nomor Surat Rekomendasi <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_surat" id="spNomorSurat" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['nomor_surat'] ?? '') ?>" required>
                            <div class="mt-1">
                                <span class="small text-muted">Sisipkan variabel otomatis:</span>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-add-token" data-token="{BULAN_ROMAWI}">+{BULAN_ROMAWI}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-add-token" data-token="{TAHUN}">+{TAHUN}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-add-token" data-token="{TAHUN_USULAN}">+{TAHUN_USULAN}</button>
                            </div>
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Tahun Usulan</label>
                            <?php
                            $curTu = (string) ($editPreset['tahun_usulan'] ?? '{TAHUN_LIST}');
                            $isTokenTu = in_array($curTu, ['{TAHUN_LIST}', '{TAHUN_SEKARANG}', '{TAHUN_DEPAN}'], true);
                            ?>
                            <select id="spTahunMode" class="form-control form-control-sm mb-1">
                                <option value="{TAHUN_LIST}" <?= $curTu === '{TAHUN_LIST}' ? 'selected' : '' ?>>Otomatis Tahun List ({TAHUN_LIST})</option>
                                <option value="{TAHUN_SEKARANG}" <?= $curTu === '{TAHUN_SEKARANG}' ? 'selected' : '' ?>>Tahun Sekarang ({TAHUN_SEKARANG})</option>
                                <option value="{TAHUN_DEPAN}" <?= $curTu === '{TAHUN_DEPAN}' ? 'selected' : '' ?>>Tahun Depan ({TAHUN_DEPAN})</option>
                                <option value="manual" <?= !$isTokenTu ? 'selected' : '' ?>>Pilih / Ketik Tahun Manual</option>
                            </select>
                            <input type="text" name="tahun_usulan" id="spTahunManual" class="form-control form-control-sm"
                                   list="datalistTahunUsulan" value="<?= esc($curTu) ?>" <?= $isTokenTu ? 'readonly' : '' ?>>
                            <datalist id="datalistTahunUsulan">
                                <?php for ($y = (int) date('Y') - 1; $y <= (int) date('Y') + 5; $y++): ?>
                                    <option value="<?= $y ?>">
                                <?php endfor; ?>
                            </datalist>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Perihal Surat</label>
                            <input type="text" name="perihal" id="spPerihal" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['perihal'] ?? 'Rekomendasi Guru TPQ') ?>">
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Kepada Yth. (Jabatan)</label>
                            <input type="text" name="tujuan_jabatan" id="spTujuanJabatan" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['tujuan_jabatan'] ?? '') ?>" placeholder="Misal: Bupati Bintan">
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">c.q. (Opsional)</label>
                            <input type="text" name="tujuan_cq" id="spTujuanCq" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['tujuan_cq'] ?? '') ?>" placeholder="Bagian KESRA">
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Wilayah / Tempat Tujuan</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="tujuan_wilayah" id="spTujuanWilayah" class="form-control"
                                       value="<?= esc($editPreset['tujuan_wilayah'] ?? '') ?>" placeholder="Kabupaten Bintan">
                                <input type="text" name="tujuan_tempat" id="spTujuanTempat" class="form-control" style="max-width: 85px;"
                                       value="<?= esc($editPreset['tujuan_tempat'] ?? 'Tempat') ?>" placeholder="Tempat">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nama Program Usulan di Isi Surat Rekomendasi</label>
                            <input type="text" name="program_usulan" id="spProgramUsulan" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['program_usulan'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Instansi Pengembalian Dana (Surat Pernyataan Insentif)</label>
                            <input type="text" name="instansi_kas_daerah" id="spInstansiKas" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['instansi_kas_daerah'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Tempat Tanda Tangan</label>
                            <input type="text" name="tempat_surat" id="spTempatSurat" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['tempat_surat'] ?? 'Seri Kuala Lobam') ?>">
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Mode Tanggal Surat</label>
                            <?php $curModeTgl = ($editPreset['mode_tanggal'] ?? 'auto') === 'custom' ? 'custom' : 'auto'; ?>
                            <select name="mode_tanggal" id="spModeTanggal" class="form-control form-control-sm">
                                <option value="auto" <?= $curModeTgl === 'auto' ? 'selected' : '' ?>>Otomatis Tanggal Saat Cetak</option>
                                <option value="custom" <?= $curModeTgl === 'custom' ? 'selected' : '' ?>>Tanggal Tetap (Pilih Manual)</option>
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-2" id="wrapSpTanggalCustom" style="<?= $curModeTgl === 'custom' ? '' : 'display:none;' ?>">
                            <label class="small font-weight-bold mb-1">Tanggal Tetap</label>
                            <input type="date" name="tanggal_custom" id="spTanggalCustom" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['tanggal_custom'] ?? date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-2 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Jabatan TTD</label>
                            <input type="text" name="jabatan_ttd" id="spJabatanTtd" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['jabatan_ttd'] ?? 'Ketua FKPQ') ?>">
                        </div>
                        <div class="col-md-2 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nama TTD (Kosong = FKPQ)</label>
                            <input type="text" name="nama_ttd" id="spNamaTtd" class="form-control form-control-sm"
                                   value="<?= esc($editPreset['nama_ttd'] ?? '') ?>"
                                   placeholder="<?= esc($fkpqRow['KetuaFkpq'] ?? 'Sudarno') ?>">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 pt-2 border-top" style="gap: 8px;">
                        <div class="d-flex flex-wrap" style="gap: 14px;">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" name="set_as_default" id="spSetDefault" value="1">
                                <label class="custom-control-label small" for="spSetDefault">Jadikan Default Global</label>
                            </div>
                            <?php if ($activeListId > 0): ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" name="assign_id_list" id="spAssignList" value="<?= $activeListId ?>" checked>
                                    <label class="custom-control-label small" for="spAssignList">Langsung pakai untuk list ini</label>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex" style="gap: 6px;">
                            <button type="button" class="btn btn-sm btn-outline-info" id="btnPreviewSuratRekom" data-sample-guru="<?= esc($sampleGuruId) ?>">
                                <i class="fas fa-eye"></i> Tes Preview Rekomendasi
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-save"></i> Simpan Profil Surat
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Setting Dinamis Format & Kolom Export Excel -->
<div class="modal fade" id="modalSettingExcel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-table"></i> Setting Dinamis Export Excel Peserta Insentif</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 8px;">
                    <span class="small text-muted">
                        Atur profil kolom Excel sesuai kebutuhan topik/instansi (misal: Tanda Terima BPR &amp; TMT, atau Rekap Lengkap Matriks Berkas).
                    </span>
                    <button type="button" class="btn btn-success btn-xs" id="btnExcelNewPreset">
                        <i class="fas fa-plus"></i> Profil Export Baru
                    </button>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                        <thead class="thead-light">
                            <tr>
                                <th>Nama Profil Format Excel</th>
                                <th class="text-center">Jumlah Kolom</th>
                                <th class="text-center">Tinggi Baris</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 190px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $defaultExcelId = $excelConfig['default_preset_id'] ?? ''; ?>
                            <?php foreach (($excelConfig['presets'] ?? []) as $epId => $ep): ?>
                                <tr>
                                    <td class="font-weight-bold"><?= esc($ep['name']) ?></td>
                                    <td class="text-center"><?= count($ep['columns'] ?? []) ?> kolom</td>
                                    <td class="text-center"><?= (int) ($ep['row_height_px'] ?? 24) ?> px</td>
                                    <td class="text-center">
                                        <?php if ($epId === $defaultExcelId): ?>
                                            <span class="badge badge-success">Default Global</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Tersedia</span>
                                        <?php endif; ?>
                                        <?php if (($activeExcelPresetId ?? '') === $epId): ?>
                                            <span class="badge badge-info">Dipakai List Ini</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-edit-excel-preset" data-id="<?= esc($epId) ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if ($epId !== $defaultExcelId): ?>
                                            <button type="button" class="btn btn-xs btn-outline-success btn-default-excel-preset" data-id="<?= esc($epId) ?>">
                                                Default
                                            </button>
                                        <?php endif; ?>
                                        <?php if (count($excelConfig['presets'] ?? []) > 1): ?>
                                            <button type="button" class="btn btn-xs btn-outline-danger btn-delete-excel-preset" data-id="<?= esc($epId) ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form id="formExcelPreset" class="border rounded p-3 bg-light">
                    <input type="hidden" id="epId" value="">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 8px;">
                        <h6 class="font-weight-bold text-success mb-0" id="epFormTitle">Edit Profil Export Excel</h6>
                        <div class="d-flex" style="gap: 6px;">
                            <button type="button" class="btn btn-xs btn-outline-primary" id="btnExcelColSelectAll">Pilih Semua</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnExcelColClearAll">Kosongkan</button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Nama Profil Format Excel</label>
                            <input type="text" id="epName" class="form-control form-control-sm" required placeholder="Misal: Format Tanda Terima BPR">
                        </div>
                        <div class="col-md-3 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Format Tanggal (TMT / TTL)</label>
                            <select id="epDateFormat" class="form-control form-control-sm">
                                <?php foreach (($excelDateFormats ?? ['d F Y' => '02 Januari 2025']) as $dfKey => $dfLabel): ?>
                                    <option value="<?= esc($dfKey) ?>"><?= esc($dfLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-2">
                            <label class="small font-weight-bold mb-1">Tinggi Baris (px)</label>
                            <input type="number" id="epRowHeight" class="form-control form-control-sm" min="18" max="80" value="36">
                        </div>
                        <div class="col-md-3 form-group mb-2 d-flex align-items-end" style="gap: 10px;">
                            <div class="custom-control custom-checkbox mb-1">
                                <input type="checkbox" class="custom-control-input" id="epShowHeaderTitle" checked>
                                <label class="custom-control-label small" for="epShowHeaderTitle">Judul List</label>
                            </div>
                            <div class="custom-control custom-checkbox mb-1">
                                <input type="checkbox" class="custom-control-input" id="epSetDefault">
                                <label class="custom-control-label small" for="epSetDefault">Default</label>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 310px; overflow-y: auto; background: #fff;">
                        <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-center" style="width: 45px;">Pakai</th>
                                    <th>Kolom Data</th>
                                    <th style="width: 230px;">Label Header di Excel</th>
                                    <th style="width: 280px;">Kombinasi Field Tambahan</th>
                                    <th class="text-center" style="width: 80px;">Urutan</th>
                                </tr>
                            </thead>
                            <tbody id="excelColumnsBuilderBody"></tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap mt-3" style="gap: 8px;">
                        <span class="small text-muted">
                            Gunakan tombol <i class="fas fa-arrow-up"></i> / <i class="fas fa-arrow-down"></i> untuk mengatur urutan kolom di Excel.
                        </span>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <button type="button" class="btn btn-sm btn-primary" id="btnPreviewExcelInline">
                                <i class="fas fa-eye"></i> Preview Langsung
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info" id="btnTestExcelExport">
                                <i class="fas fa-file-excel"></i> Tes Download Excel
                            </button>
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="fas fa-save"></i> Simpan Profil Excel
                            </button>
                        </div>
                    </div>
                </form>

                <div id="excelPreviewWrapper" class="mt-3 border rounded p-2 bg-white" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-weight-bold small text-primary">
                            <i class="fas fa-table"></i> Preview Hasil Tabel Excel
                            <span id="excelPreviewMeta" class="text-muted font-weight-normal ml-1"></span>
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btnCloseExcelPreview">
                            <i class="fas fa-times"></i> Tutup Preview
                        </button>
                    </div>
                    <style>
                        #excelPreviewContainer .excel-preview-table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
                        #excelPreviewContainer .excel-preview-table th,
                        #excelPreviewContainer .excel-preview-table td { border: 1px solid #333; padding: 5px 7px; vertical-align: middle; white-space: nowrap; }
                        #excelPreviewContainer .excel-preview-table th { background-color: #1f4e78; color: #ffffff; text-align: center; font-weight: bold; }
                        #excelPreviewContainer .excel-preview-table td.center { text-align: center; }
                        #excelPreviewContainer .excel-preview-table td.left { text-align: left; }
                        #excelPreviewContainer .excel-preview-table td.ttd-cell { min-width: 145px; }
                        #excelPreviewContainer .excel-preview-table td.ready { color: #155724; background-color: #d4edda; font-weight: bold; }
                        #excelPreviewContainer .excel-preview-table td.missing { color: #721c24; background-color: #f8d7da; font-weight: bold; }
                    </style>
                    <div id="excelPreviewContainer" class="table-responsive" style="max-height: 320px; overflow: auto;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Aksi per Peserta -->
<div class="modal fade" id="modalAksiPeserta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-bolt text-primary"></i> Aksi: <span id="aksiPesertaNama"></span></h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body p-2">
                <div class="small text-muted px-2 mb-1">Cetak Dokumen</div>
                <button type="button" class="btn btn-info btn-block btn-sm text-left aksi-pop-btn" data-target=".btn-print-all"><i class="fas fa-file-pdf fa-fw"></i> Cetak Semua Dokumen (1 PDF)</button>
                <button type="button" class="btn btn-outline-primary btn-block btn-sm text-left aksi-pop-btn" data-target='a[href*="printSuratPernyataanAsn"]'><i class="fas fa-file-alt fa-fw"></i> Surat Pernyataan ASN</button>
                <button type="button" class="btn btn-outline-secondary btn-block btn-sm text-left aksi-pop-btn" data-target='a[href*="printSuratPernyataanInsentif"]'><i class="fas fa-file-alt fa-fw"></i> Surat Pernyataan Insentif</button>
                <button type="button" class="btn btn-outline-success btn-block btn-sm text-left aksi-pop-btn" data-target='a[href*="printSuratRekomendasi"]'><i class="fas fa-file-signature fa-fw"></i> Surat Rekomendasi</button>
                <button type="button" class="btn btn-outline-warning btn-block btn-sm text-left aksi-pop-btn" data-target=".btn-lampiran"><i class="fas fa-paperclip fa-fw"></i> Lampiran Berkas</button>
                <div class="small text-muted px-2 mt-2 mb-1">Data &amp; Peserta</div>
                <button type="button" class="btn btn-outline-dark btn-block btn-sm text-left aksi-pop-rek" data-focus="BPR"><i class="fas fa-pen fa-fw"></i> Edit No. Rekening BPR</button>
                <button type="button" class="btn btn-outline-dark btn-block btn-sm text-left aksi-pop-rek" data-focus="BRK"><i class="fas fa-pen fa-fw"></i> Edit No. Rekening BRK</button>
                <button type="button" class="btn btn-outline-danger btn-block btn-sm text-left aksi-pop-btn" data-target=".btn-remove-peserta"><i class="fas fa-user-minus fa-fw"></i> Keluarkan dari List</button>
            </div>
        </div>
    </div>
</div>