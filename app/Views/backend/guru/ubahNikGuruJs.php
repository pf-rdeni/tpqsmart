<?php if (function_exists('in_groups') && in_groups('Admin')): ?>
<script>
window.openUbahNikPopup = function(oldNik, onSuccessCb) {
    if (!oldNik) return;

    Swal.fire({
        title: 'Memeriksa Data Terkait...',
        text: 'Mengecek tabel yang menggunakan NIK ' + oldNik,
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('<?= base_url('backend/guru/preview-ubah-nik/') ?>' + encodeURIComponent(oldNik), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(res => {
        if (!res.success) {
            Swal.fire('Gagal', res.message || 'Gagal memuat data.', 'error');
            return;
        }

        const rows = res.relatedTables || [];
        let tableHtml = '';
        if (rows.length === 0) {
            tableHtml = '<div class="alert alert-info py-2 px-3 mb-2 small text-left">Hanya terdapat di <strong>tbl_guru</strong> (belum ada relasi di tabel lain).</div>';
        } else {
            tableHtml = '<div class="alert alert-warning py-2 px-3 mb-2 text-left" style="max-height:190px;overflow:auto;">'
                + '<div class="font-weight-bold small mb-1"><i class="fas fa-database mr-1"></i> Tabel Terdampak yang Akan Ikut Diperbarui (' + res.totalRelated + ' data di ' + rows.length + ' tabel):</div>'
                + '<ul class="mb-0 pl-3 small">'
                + rows.map(t => '<li><strong>' + $('<div>').text(t.label).html() + '</strong> (<code>' + $('<div>').text(t.table).html() + '</code>): <strong>' + t.count + '</strong> data</li>').join('')
                + '</ul></div>';
        }

        Swal.fire({
            title: 'Ubah NIK Guru (Admin)',
            icon: 'warning',
            width: 560,
            html: '<div class="text-left">'
                + '<div class="small text-muted mb-2">Guru: <strong>' + $('<div>').text(res.nama || '-').html() + '</strong><br>NIK Lama: <code>' + $('<div>').text(res.oldNik).html() + '</code></div>'
                + tableHtml
                + '<div class="form-group mb-1 mt-2">'
                + '<label class="small font-weight-bold mb-1">Masukkan NIK Baru (16 digit angka) <span class="text-danger">*</span></label>'
                + '<input type="text" id="swalInputNewNik" class="form-control" maxlength="16" inputmode="numeric" placeholder="Contoh: 2101151508760001">'
                + '<small class="text-muted">Seluruh data di tabel di atas akan otomatis disinkronkan ke NIK baru.</small>'
                + '</div></div>',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-exchange-alt mr-1"></i> Simpan &amp; Ubah di Semua Tabel',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#d97706',
            reverseButtons: true,
            didOpen: () => {
                const inp = document.getElementById('swalInputNewNik');
                if (inp) {
                    inp.addEventListener('input', function() {
                        this.value = this.value.replace(/\D+/g, '').slice(0, 16);
                    });
                    inp.focus();
                }
            },
            preConfirm: () => {
                const val = (document.getElementById('swalInputNewNik')?.value || '').trim();
                if (!/^[1-9]\d{15}$/.test(val)) {
                    Swal.showValidationMessage('NIK baru harus 16 digit angka dan tidak boleh diawali angka 0.');
                    return false;
                }
                if (val === res.oldNik) {
                    Swal.showValidationMessage('NIK baru tidak boleh sama dengan NIK lama.');
                    return false;
                }
                return val;
            }
        }).then(result => {
            if (!result.isConfirmed || !result.value) return;

            Swal.fire({
                title: 'Memperbarui NIK...',
                text: 'Menyinkronkan seluruh tabel terkait, mohon tunggu.',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            $.post('<?= base_url('backend/guru/ubah-nik') ?>', {
                old_nik: res.oldNik,
                new_nik: result.value
            }, function(upd) {
                if (!upd.success) {
                    Swal.fire('Gagal', upd.message || 'Gagal mengubah NIK.', 'error');
                    return;
                }
                const affList = (upd.affected || []).map(a => '<li><strong>' + $('<div>').text(a.label).html() + '</strong> (<code>' + $('<div>').text(a.table).html() + '</code>): <strong>' + a.count + '</strong> baris</li>').join('');
                Swal.fire({
                    icon: 'success',
                    title: 'NIK Berhasil Diubah!',
                    html: '<div class="text-left small"><p class="mb-2">' + $('<div>').text(upd.message).html() + '</p>'
                        + '<div class="alert alert-success py-2 px-3 mb-0"><ul class="mb-0 pl-3">' + affList + '</ul></div></div>',
                    confirmButtonText: 'OK'
                }).then(() => {
                    if (typeof onSuccessCb === 'function') {
                        onSuccessCb(upd.new_nik);
                    } else {
                        window.location.reload();
                    }
                });
            }, 'json').fail(xhr => {
                Swal.fire('Error', xhr.responseJSON?.message || 'Terjadi kesalahan saat mengubah NIK.', 'error');
            });
        });
    })
    .catch(() => {
        Swal.fire('Error', 'Gagal memeriksa tabel terkait.', 'error');
    });
};
</script>
<?php endif; ?>
