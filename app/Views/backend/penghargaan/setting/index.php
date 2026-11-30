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
            <h3 class="card-title font-weight-bold"><i class="fas fa-cog text-primary mr-2"></i>Pengaturan Global Modul Penghargaan</h3>
        </div>
        <form action="<?= base_url('backend/penghargaan/setting/save') ?>" method="post">
            <?= csrf_field() ?>
            <div class="card-body">
                <!-- Informasi Proses, Cara Penggunaan & Contoh (Default Collapse) -->
                <div class="card border-info mb-3">
                    <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between" style="cursor: pointer;" data-toggle="collapse" data-target="#guideSettingCollapse" aria-expanded="false" aria-controls="guideSettingCollapse">
                        <span class="text-sm font-weight-bold text-info">
                            <i class="fas fa-info-circle mr-1"></i> Panduan Proses, Cara Penggunaan &amp; Contoh Pengaturan Global
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-info ml-auto">
                            <i class="fas fa-chevron-down mr-1"></i> Detail
                        </button>
                    </div>
                    <div id="guideSettingCollapse" class="collapse">
                        <div class="card-body py-2 px-3 text-sm bg-white">
                            <p class="mb-1"><strong>Alur Proses &amp; Cara Penggunaan:</strong></p>
                            <ol class="pl-3 mb-2">
                                <li>Pengaturan di halaman ini berfungsi sebagai <strong>nilai bawaan (default)</strong> saat melakukan <em>Generate Penghargaan</em>.</li>
                                <li>Jika pada menu <strong>Kriteria &amp; Bobot</strong> Anda membuat aturan khusus untuk jenis penghargaan tertentu, maka aturan khusus tersebut akan menimpa (<em>override</em>) nilai default ini.</li>
                                <li>Pastikan <strong>Bobot Nilai Default + Bobot Kehadiran Default = 100%</strong> sebelum menyimpan.</li>
                            </ol>

                            <p class="mb-1"><strong>Detail Maksud Setiap Pengaturan &amp; Contoh:</strong></p>
                            <ul class="pl-3 mb-0">
                                <li class="mb-1">
                                    <strong>Bobot Nilai Default (%) &amp; Bobot Kehadiran Default (%):</strong>
                                    Menentukan porsi pengaruh nilai akademik dan persentase kehadiran dalam menghitung <strong>Skor Gabungan</strong> (terutama untuk penghargaan kategori <em>Gabungan</em> seperti <em>Santri Teladan</em>).
                                    <br><span class="text-muted"><em>Contoh:</em> Bobot Nilai <code>70%</code> &amp; Bobot Kehadiran <code>30%</code>. Jika santri mendapat Nilai Rata-rata <code>90</code> dan Kehadiran <code>100%</code>, maka Skor Gabungan = <code>(90 &times; 70%) + (100 &times; 30%) = 63 + 30 = 93,00</code>.</span>
                                </li>
                                <li class="mb-1">
                                    <strong>Threshold Kehadiran Sempurna (%):</strong>
                                    Batas minimal persentase kehadiran agar santri lolos sebagai penerima penghargaan <em>Kehadiran Sempurna (HAD-01)</em> apabila tidak diatur khusus di menu Kriteria.
                                    <br><span class="text-muted"><em>Contoh:</em> Diisi <code>100</code> berarti santri harus hadir 100% (tanpa absen). Jika diisi <code>95</code>, santri dengan kehadiran &ge; 95% sudah memenuhi syarat.</span>
                                </li>
                                <li class="mb-1">
                                    <strong>Jumlah Pemenang Default:</strong>
                                    Kuota maksimal penerima yang diambil per kelas/jenjang/TPQ saat generate.
                                    <br><span class="text-muted"><em>Contoh:</em> Isi <code>1</code> untuk Juara 1 saja, <code>3</code> untuk Top 3 (Juara 1, 2, 3), atau <code>0</code> untuk mengambil semua santri yang memenuhi syarat tanpa batas kuota.</span>
                                </li>
                                <li class="mb-1">
                                    <strong>Momen Aktif Default:</strong>
                                    Menentukan pilihan momen yang otomatis terpilih saat membuka form <em>Generate Penghargaan</em>.
                                </li>
                                <li class="mb-1">
                                    <strong>Format Nomor Seri Sertifikat:</strong>
                                    Pola penomoran otomatis untuk setiap sertifikat yang diterbitkan.
                                    <br><span class="text-muted"><em>Contoh:</em> <code>TPQ/SNRT/{TAHUN}/{NO}</code> menghasilkan nomor seperti <code>TPQ/SNRT/2026/0001-a1b2</code>.</span>
                                </li>
                                <li class="mb-1">
                                    <strong>Wilayah / Tempat Penetapan Sertifikat:</strong>
                                    Nama daerah yang dicetak bersama tanggal penetapan di sertifikat (jika kosong, otomatis mengambil Kelurahan/Desa dari profil TPQ).
                                </li>
                                <li>
                                    <strong>Juara Lembaga Dikelompokkan Per Jenjang:</strong>
                                    Mengaktifkan pengelompokan juara tingkat lembaga berdasarkan jenjang kelas yang diatur di menu <em>Jenjang Kelas</em>.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Bobot Nilai Default (%)</label>
                        <input type="number" name="BobotNilaiDefault" class="form-control" min="0" max="100" value="<?= esc($setting['BobotNilaiDefault']) ?>" required>
                        <small class="text-muted">Total Bobot Nilai + Bobot Kehadiran harus 100%. Digunakan untuk menghitung Skor Gabungan.</small>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Bobot Kehadiran Default (%)</label>
                        <input type="number" name="BobotHadirDefault" class="form-control" min="0" max="100" value="<?= esc($setting['BobotHadirDefault']) ?>" required>
                        <small class="text-muted">Porsi pengaruh persentase kehadiran pada Skor Gabungan (misal: 30%).</small>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Threshold Kehadiran Sempurna (%)</label>
                        <input type="number" name="ThresholdHadirSempurna" class="form-control" min="1" max="100" value="<?= esc($setting['ThresholdHadirSempurna']) ?>" required>
                        <small class="text-muted">Batas minimal hadir untuk kategori <em>Kehadiran Sempurna</em> (misal: 100% atau 95%).</small>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Jumlah Pemenang Default</label>
                        <input type="number" name="JumlahPemenangDefault" class="form-control" min="0" max="50" value="<?= esc($setting['JumlahPemenangDefault']) ?>" required>
                        <small class="text-muted">Isi 1 untuk Juara 1 saja, 3 untuk Top 3, atau 0 untuk semua yang memenuhi syarat.</small>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Momen Aktif Default</label>
                        <select name="MomenAktif" class="form-control">
                            <option value="ganjil" <?= $setting['MomenAktif'] === 'ganjil' ? 'selected' : '' ?>>Semester Ganjil</option>
                            <option value="genap" <?= $setting['MomenAktif'] === 'genap' ? 'selected' : '' ?>>Semester Genap</option>
                            <option value="kenaikan" <?= $setting['MomenAktif'] === 'kenaikan' ? 'selected' : '' ?>>Kenaikan Kelas</option>
                            <option value="kapansaja" <?= $setting['MomenAktif'] === 'kapansaja' ? 'selected' : '' ?>>Kapan Saja</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Format Nomor Seri Sertifikat</label>
                        <input type="text" name="FormatNomorSeri" class="form-control" value="<?= esc($setting['FormatNomorSeri']) ?>" required>
                        <small class="text-muted">Variabel tersedia: <code>{TAHUN}</code>, <code>{KODE_TPQ}</code>, <code>{SEM}</code>, <code>{BULAN}</code>, <code>{NO}</code></small>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Wilayah / Tempat Penetapan Sertifikat (Opsional)</label>
                        <input type="text" name="WilayahSertifikat" class="form-control" value="<?= esc($setting['WilayahSertifikat'] ?? '') ?>" placeholder="Kosongkan untuk otomatis pakai Kelurahan/Desa TPQ">
                        <small class="text-muted">Contoh: <code>Tanjunguban</code> atau <code>Bintan Utara</code>. Tampil sebagai: <em>Wilayah, 20 Desember 2026</em>.</small>
                    </div>
                    <div class="col-md-12 form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="IsGroupByJenjang" name="IsGroupByJenjang" value="1" <?= !empty($setting['IsGroupByJenjang']) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="IsGroupByJenjang">Juara Lembaga Dikelompokkan Per Jenjang</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white text-right">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>
