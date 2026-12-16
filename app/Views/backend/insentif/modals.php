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
                                <option value="<?= esc($tpq['IdTpq']) ?>"><?= esc($tpq['NamaTpq']) ?></option>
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
                <a href="#" target="_blank" id="previewBerkasOpenTab" class="btn btn-primary btn-sm">
                    <i class="fas fa-external-link-alt"></i> Buka di Tab Baru
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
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
