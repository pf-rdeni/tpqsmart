<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="card card-primary card-outline shadow-sm h-100">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-key mr-2 text-primary"></i>Pengaturan Panjang HashKey Munaqosah
                        </h3>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">
                            Atur panjang karakter <strong>HashKey</strong> (kode unik pada URL cek status &amp; QR Code Kartu Ujian Munaqosah). Pengaturan ini disimpan di <strong>Tools Setting</strong> (<code>tbl_tools</code>) dan hanya dapat diubah oleh <strong>Admin</strong>.
                        </p>

                        <form id="formSettingHasKey">
                            <div class="form-group">
                                <label for="inputHasKeyLength" class="font-weight-bold">Panjang Karakter HashKey</label>
                                <div class="input-group" style="max-width: 240px;">
                                    <input type="number" id="inputHasKeyLength" name="hasKeyLength" class="form-control" min="6" max="32" value="<?= (int)$hasKeyLength ?>" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text">Karakter</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    Rentang yang diperbolehkan: <strong>6 – 32 karakter</strong> (rekomendasi: <strong>10</strong> karakter alfanumerik aman tanpa simbol).
                                </small>
                            </div>

                            <button type="submit" class="btn btn-primary font-weight-bold" id="btnSaveHasKeySetting">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan Panjang
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card card-warning card-outline shadow-sm h-100">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">
                            <i class="fas fa-sync-alt mr-2 text-warning"></i>Migrasi Aman HashKey Peserta
                        </h3>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <p class="text-muted small">
                            Menyesuaikan seluruh <code>HasKey</code> peserta yang panjangnya belum sesuai (atau masih kosong) ke panjang aktif (<strong><?= (int)$hasKeyLength ?> karakter</strong>). Key lama otomatis disimpan ke <code>OldHasKey</code> sehingga QR Code &amp; link WhatsApp lama tetap dapat digunakan.
                        </p>

                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <div class="border rounded p-2 bg-light">
                                    <div class="small text-muted">Total Peserta</div>
                                    <div class="h5 font-weight-bold mb-0"><?= (int)$totalPeserta ?></div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2 bg-light">
                                    <div class="small text-success">Sudah <?= (int)$hasKeyLength ?> Kar.</div>
                                    <div class="h5 font-weight-bold text-success mb-0"><?= (int)$totalSesuai ?></div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="border rounded p-2 bg-light">
                                    <div class="small text-warning">Perlu Migrasi</div>
                                    <div class="h5 font-weight-bold text-warning mb-0"><?= (int)$totalPerluMigrasi ?></div>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-warning font-weight-bold mt-auto" id="btnMigrateHasKey">
                            <i class="fas fa-shield-alt mr-1"></i> Migrasi Aman ke <?= (int)$hasKeyLength ?> Karakter
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
$(document).ready(function() {
    $('#formSettingHasKey').on('submit', function(e) {
        e.preventDefault();
        const len = parseInt($('#inputHasKeyLength').val() || '10', 10);
        if (isNaN(len) || len < 6 || len > 32) {
            Swal.fire('Validasi', 'Panjang HashKey harus antara 6 sampai 32 karakter.', 'warning');
            return;
        }

        Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        $.post('<?= base_url('backend/tools/save-pengaturan-haskey') ?>', {
            hasKeyLength: len
        }, function(res) {
            Swal.close();
            if (res && res.success) {
                Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal menyimpan pengaturan.', 'error');
            }
        }, 'json').fail(function() {
            Swal.close();
            Swal.fire('Error', 'Terjadi kesalahan saat menyimpan pengaturan.', 'error');
        });
    });

    $('#btnMigrateHasKey').on('click', function() {
        Swal.fire({
            title: 'Jalankan Migrasi Aman?',
            html: 'Seluruh HashKey yang panjangnya belum <strong><?= (int)$hasKeyLength ?> karakter</strong> akan diganti ke format baru, dan key lama disimpan di <code>OldHasKey</code> agar QR/link lama tetap berfungsi.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#f39c12',
            confirmButtonText: 'Ya, Migrasikan Sekarang',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            Swal.fire({ title: 'Memigrasikan HashKey...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.post('<?= base_url('backend/munaqosah/migrate-haskey-10') ?>', {}, function(res) {
                Swal.close();
                if (res && res.success) {
                    Swal.fire('Selesai', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', (res && res.message) ? res.message : 'Gagal migrasi HashKey.', 'error');
                }
            }, 'json').fail(function() {
                Swal.close();
                Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            });
        });
    });
});
</script>
<?= $this->endSection(); ?>
