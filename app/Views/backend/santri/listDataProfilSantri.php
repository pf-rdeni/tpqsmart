<?= $this->extend('backend/template/template'); ?>
<?= $this->section('content'); ?>
<div class="col-12">
    <!-- Card Informasi Alur Proses -->
    <div class="card card-info collapsed-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i> Panduan Alur Proses Profil Data Santri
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
                            <strong>Pilih Kelas:</strong> Gunakan tab di atas untuk memilih kelas yang ingin dikelola. Setiap tab menampilkan santri dari kelas yang berbeda. Tab aktif akan tersimpan otomatis, sehingga saat refresh halaman, tab yang terakhir dipilih akan tetap aktif.
                        </li>
                        <li class="mb-2">
                            <strong>Lihat Daftar Santri:</strong> Tabel menampilkan daftar santri per kelas dengan informasi lengkap:
                            <ul class="mt-2">
                                <li><strong>No:</strong> Nomor urut santri</li>
                                <li><strong>Aksi:</strong> Tombol untuk mencetak profil individual</li>
                                <li><strong>ID Santri:</strong> Identitas unik santri</li>
                                <li><strong>Nama:</strong> Nama lengkap santri</li>
                                <li><strong>NIK:</strong> Nomor Induk Kependudukan</li>
                                <li><strong>Jenis Kelamin:</strong> Jenis kelamin santri</li>
                                <li><strong>Tempat, Tgl Lahir:</strong> Tempat dan tanggal lahir</li>
                                <li><strong>Alamat:</strong> Alamat lengkap santri</li>
                                <li><strong>No HP / Email:</strong> Kontak santri</li>
                                <li><strong>Nama Ayah/Ibu:</strong> Nama orang tua</li>
                                <li><strong>Pekerjaan Ayah/Ibu:</strong> Pekerjaan orang tua</li>
                                <li><strong>No HP Ayah/Ibu:</strong> Kontak orang tua</li>
                                <li><strong>TPQ:</strong> Nama TPQ</li>
                                <li><strong>Kelas:</strong> Nama kelas</li>
                            </ul>
                            Tabel dapat di-scroll horizontal jika kolom banyak.
                        </li>
                        <li class="mb-2">
                            <strong>Search & Sort:</strong> Gunakan search box DataTable untuk mencari santri berdasarkan nama atau Id Santri.
                            Data dapat diurutkan dengan mengklik header kolom.
                        </li>
                        <li class="mb-2">
                            <strong>Card Tanda Tangan QR:</strong>
                            <ul class="mt-2">
                                <li>Card ini menampilkan statistik tanda tangan untuk setiap kelas (Sudah TTD / Belum TTD)</li>
                                <li><strong>Untuk Kepala Sekolah:</strong> Dapat mengklik tombol <span class="badge badge-warning"><i class="fas fa-signature"></i> Tanda Tangan Semua</span> untuk menandatangani semua profil santri dalam kelas tersebut secara bulk.</li>
                                <li>Tombol akan berubah menjadi <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Batalkan TTD QR</span> jika semua profil sudah ditandatangani.</li>
                                <li><strong>Untuk User Lain:</strong> Card tetap terlihat untuk melihat statistik, namun tombol akan terkunci dengan informasi bahwa hanya Kepala Sekolah yang dapat melakukan tanda tangan.</li>
                            </ul>
                            <small class="text-muted">Catatan: Tanda tangan dilakukan secara bulk untuk semua santri dalam kelas. Setiap profil yang ditandatangani akan memiliki QR code yang dapat divalidasi.</small>
                        </li>
                        <li class="mb-2">
                            <strong>Card Cetak Semua Profil:</strong>
                            <ul class="mt-2">
                                <li>Card ini menampilkan informasi tentang pencetakan profil untuk kelas yang dipilih</li>
                                <li>Menampilkan status apakah profil akan dicetak <strong>dengan tandatangan QR</strong> (jika sudah ditandatangani) atau <strong>tanpa tandatangan QR</strong> (jika belum ditandatangani)</li>
                                <li>Klik tombol <span class="badge badge-warning"><i class="fas fa-print"></i> Cetak Semua Profil</span> untuk mencetak semua profil santri dalam kelas tersebut dalam satu file PDF</li>
                            </ul>
                        </li>
                        <li class="mb-2">
                            <strong>Print Profil:</strong>
                            <ul class="mt-2">
                                <li><strong>Print Individual:</strong> Klik tombol <span class="badge badge-primary"><i class="fas fa-print"></i> Print</span> pada kolom "Aksi" untuk mencetak profil santri individual dalam format PDF. Profil akan dicetak dengan QR code jika sudah ditandatangani.</li>
                                <li><strong>Print All Profil:</strong> Klik tombol <span class="badge badge-warning"><i class="fas fa-print"></i> Cetak Semua Profil</span> di card untuk mencetak semua profil santri dalam kelas tersebut dalam satu file PDF dengan page break otomatis.</li>
                            </ul>
                        </li>
                    </ol>

                    <div class="alert alert-info mb-0">
                        <h5 class="alert-heading"><i class="fas fa-lightbulb"></i> Tips:</h5>
                        <ul class="mb-0">
                            <li>Halaman ini menampilkan <strong>profil lengkap</strong> santri yang dikelompokkan per kelas menggunakan tab. Setiap kelas memiliki tab sendiri.</li>
                            <li>Data ditampilkan berdasarkan <strong>TPQ</strong> dan <strong>Kelas</strong> yang sesuai dengan akses user Anda.</li>
                            <li>Tabel menampilkan informasi lengkap: <strong>No, Aksi, ID Santri, Nama, NIK, Jenis Kelamin, Tempat/Tgl Lahir, Alamat, No HP/Email, Data Orang Tua, TPQ, dan Kelas</strong>.</li>
                            <li>Gunakan fitur <strong>pagination</strong> di DataTable untuk navigasi halaman jika data banyak (default: 25 data per halaman).</li>
                            <li>Tab aktif akan tersimpan di localStorage, sehingga saat refresh halaman, tab yang terakhir dipilih akan tetap aktif.</li>
                            <li>Card <strong>Tanda Tangan QR</strong> dan <strong>Cetak Semua Profil</strong> menggunakan layout setengah lebar (col-md-6) dan berdampingan.</li>
                            <li>Card statistik menampilkan informasi real-time tentang status tanda tangan untuk setiap kelas.</li>
                            <li>QR code di PDF dapat diklik dan akan mengarah ke halaman validasi tanda tangan digital.</li>
                            <li>Profil yang sudah ditandatangani akan memiliki QR code di PDF, sedangkan yang belum ditandatangani tidak akan memiliki QR code.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Profil Data Santri</h3>
        </div>
        <div class="card-body">
            <!-- Tab Navigation -->
            <?php if (!empty($dataKelasObject)): ?>
                <div class="card card-primary card-tabs">
                    <div class="card-header p-0 pt-1">
                        <ul class="nav nav-tabs flex-wrap justify-content-start justify-content-md-between" id="kelasTab" role="tablist">
                            <?php foreach ($dataKelasObject as $index => $kelas) : ?>
                                <li class="nav-item flex-fill mx-1 my-md-0 my-1">
                                    <a class="nav-link border-white text-center <?= $index === 0 ? 'active' : '' ?>"
                                        id="tab-<?= $kelas->IdKelas ?>"
                                        data-toggle="tab"
                                        href="#kelas-<?= $kelas->IdKelas ?>"
                                        role="tab"
                                        aria-controls="kelas-<?= $kelas->IdKelas ?>"
                                        aria-selected="<?= $index === 0 ? 'true' : 'false' ?>">
                                        <?= esc($kelas->NamaKelas) ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <br>
                    <div class="card-body">
                        <div class="tab-content" id="kelasTabContent">
                            <?php foreach ($dataKelasObject as $index => $kelas) : ?>
                                <div class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>"
                                    id="kelas-<?= $kelas->IdKelas ?>"
                                    role="tabpanel"
                                    aria-labelledby="tab-<?= $kelas->IdKelas ?>">
                                    <div class="table-responsive">
                                        <div class="mb-3">
                                            <div class="row">
                                                <?php
                                                // Cek status tanda tangan bulk untuk kelas ini
                                                $bulkStatus = $bulkSignatureStatus[$kelas->IdKelas] ?? null;
                                                $allSignedKepsek = $bulkStatus && $bulkStatus['all_signed_kepsek'];
                                                $totalSantri = $bulkStatus['total'] ?? 0;
                                                $ttdKepsek = $bulkStatus['ttd_kepsek'] ?? 0;
                                                $belumTtdKepsek = $bulkStatus['belum_ttd_kepsek'] ?? 0;
                                                ?>

                                                <div class="col-md-6 mb-3">
                                                    <div class="info-box <?= $allSignedKepsek ? 'bg-gradient-success' : 'bg-gradient-info' ?> shadow-sm">
                                                        <span class="info-box-icon">
                                                            <i class="fas fa-qrcode"></i>
                                                        </span>
                                                        <div class="info-box-content">
                                                            <span class="info-box-text">
                                                                <?= $allSignedKepsek ? 'Batalkan TTD QR' : 'Tanda Tangan QR' ?>
                                                                <br><small>Kepala Sekolah - Kelas <?= esc($kelas->NamaKelas) ?></small>
                                                            </span>
                                                            <div class="row mt-2">
                                                                <div class="col-6">
                                                                    <div class="text-center">
                                                                        <span class="info-box-number" style="font-size: 1.5rem;"><?= $ttdKepsek ?></span>
                                                                        <small>Sudah TTD</small>
                                                                    </div>
                                                                </div>
                                                                <div class="col-6">
                                                                    <div class="text-center">
                                                                        <span class="info-box-number" style="font-size: 1.5rem;"><?= $belumTtdKepsek ?></span>
                                                                        <small>Belum TTD</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="mt-2">
                                                                <?php if (!$isKepalaSekolah): ?>
                                                                    <button type="button" class="btn btn-secondary btn-sm btn-block" disabled>
                                                                        <i class="fas fa-lock"></i> Tanda Tangan Terkunci
                                                                    </button>
                                                                    <div class="mt-2">
                                                                        <small class="text-muted">
                                                                            <i class="fas fa-info-circle"></i> Hanya Kepala Sekolah yang dapat melakukan tanda tangan QR
                                                                        </small>
                                                                    </div>
                                                                <?php elseif ($allSignedKepsek): ?>
                                                                    <button type="button" class="btn btn-danger btn-sm btn-block btn-cancel-ttd-kepsek-profil"
                                                                        data-tpq="<?= $currentIdTpq ?>"
                                                                        data-kelas="<?= $kelas->IdKelas ?>">
                                                                        <i class="fas fa-times-circle"></i> Batalkan TTD QR
                                                                    </button>
                                                                    <div class="mt-2">
                                                                        <small>Info: Untuk membatalkan tanda tangan semua profil, silahkan klik tombol <span class="badge badge-danger"><i class="fas fa-times-circle"></i> Batalkan TTD</span> di card</small>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <button type="button" class="btn btn-warning btn-sm btn-block btn-ttd-bulk-kepsek-profil"
                                                                        data-tpq="<?= $currentIdTpq ?>"
                                                                        data-kelas="<?= $kelas->IdKelas ?>">
                                                                        <i class="fas fa-signature"></i> Tanda Tangan Semua
                                                                    </button>
                                                                    <div class="mt-2">
                                                                        <small>Info: Untuk menandatangani semua profil, silahkan klik tombol <span class="badge badge-warning"><i class="fas fa-signature"></i> Tanda Tangan Semua</span> di card</small>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-md-6 mb-3">
                                                    <div class="info-box bg-gradient-primary shadow-sm">
                                                        <span class="info-box-icon">
                                                            <i class="fas fa-print"></i>
                                                        </span>
                                                        <div class="info-box-content">
                                                            <span class="info-box-text">
                                                                Cetak Semua Profil
                                                                <br><small>Kelas <?= esc($kelas->NamaKelas) ?></small>
                                                            </span>
                                                            <div class="mt-2">
                                                                <?php if ($allSignedKepsek): ?>
                                                                    <div class="alert alert-success py-2 mb-2" style="font-size: 0.85rem;">
                                                                        <i class="fas fa-check-circle"></i> <strong>Akan dicetak dengan tandatangan QR</strong>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <div class="alert alert-warning py-2 mb-2" style="font-size: 0.85rem;">
                                                                        <i class="fas fa-exclamation-triangle"></i> <strong>Akan dicetak tanpa tandatangan QR</strong>
                                                                    </div>
                                                                <?php endif; ?>
                                                                <button type="button"
                                                                    class="btn btn-warning btn-sm btn-block btn-print-all-profil"
                                                                    data-tpq="<?= $currentIdTpq ?>"
                                                                    data-kelas="<?= $kelas->IdKelas ?>">
                                                                    <i class="fas fa-print"></i> Cetak Semua Profil
                                                                </button>
                                                            </div>
                                                            <div class="mt-2">
                                                                <small>Info: Untuk mencetak semua profil santri dalam kelas ini, silahkan klik tombol <span class="badge badge-warning"><i class="fas fa-print"></i> Cetak Semua Profil</span> di card. atau klik tombol <span class="badge badge-primary"><i class="fas fa-print"></i> Print</span> pada kolom Aksi untuk mencetak profil individual.</small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <table class="table table-hover table-profil-modern dt-responsive mb-0" id="tableSantri-<?= $kelas->IdKelas ?>">
                                            <thead>
                                                <tr>
                                                    <th class="text-center">No</th>
                                                    <th class="text-center">Foto</th>
                                                    <th>Santri</th>
                                                    <th>Alamat &amp; Kontak</th>
                                                    <th>Orang Tua</th>
                                                    <th>Akademik</th>
                                                    <th class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $no = 1;
                                                $kelasSantri = $santriPerKelas[$kelas->IdKelas] ?? [];
                                                foreach ($kelasSantri as $santri) :
                                                    // Format tanggal lahir (contoh: 2 Juli 2024)
                                                    $bulanIndo = [
                                                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                                                    ];
                                                    $tanggalLahir = '-';
                                                    if (!empty($santri['TanggalLahirSantri'])) {
                                                        try {
                                                            $dateObj = new \DateTime($santri['TanggalLahirSantri']);
                                                            $tanggalLahir = $dateObj->format('j') . ' ' . ($bulanIndo[(int)$dateObj->format('n')] ?? $dateObj->format('F')) . ' ' . $dateObj->format('Y');
                                                        } catch (\Exception $e) {
                                                            $tanggalLahir = $santri['TanggalLahirSantri'];
                                                        }
                                                    }

                                                    $tempatTglLahir = '';
                                                    if (!empty($santri['TempatLahirSantri'])) {
                                                        $tempatTglLahir = ucwords(strtolower($santri['TempatLahirSantri']));
                                                    }
                                                    if (!empty($tempatTglLahir) && $tanggalLahir !== '-') {
                                                        $tempatTglLahir .= ', ' . $tanggalLahir;
                                                    } elseif ($tanggalLahir !== '-') {
                                                        $tempatTglLahir = $tanggalLahir;
                                                    }
                                                    if (empty($tempatTglLahir)) {
                                                        $tempatTglLahir = '-';
                                                    }

                                                    // Format alamat
                                                    $alamatParts = [];
                                                    if (!empty($santri['AlamatSantri'])) {
                                                        $alamatParts[] = $santri['AlamatSantri'];
                                                    }
                                                    if (!empty($santri['RtSantri'])) {
                                                        $alamatParts[] = 'RT ' . $santri['RtSantri'];
                                                    }
                                                    if (!empty($santri['RwSantri'])) {
                                                        $alamatParts[] = 'RW ' . $santri['RwSantri'];
                                                    }
                                                    if (!empty($santri['KelurahanDesaSantri'])) {
                                                        $alamatParts[] = $santri['KelurahanDesaSantri'];
                                                    }
                                                    if (!empty($santri['KecamatanSantri'])) {
                                                        $alamatParts[] = $santri['KecamatanSantri'];
                                                    }
                                                    if (!empty($santri['KabupatenKotaSantri'])) {
                                                        $alamatParts[] = $santri['KabupatenKotaSantri'];
                                                    }
                                                    if (!empty($santri['ProvinsiSantri'])) {
                                                        $alamatParts[] = $santri['ProvinsiSantri'];
                                                    }
                                                    $alamatLengkap = !empty($alamatParts) ? implode(', ', $alamatParts) : '-';

                                                    // Format No HP / Email
                                                    $noHpEmail = [];
                                                    if (!empty($santri['NoHpSantri'])) {
                                                        $noHpEmail[] = $santri['NoHpSantri'];
                                                    }
                                                    if (!empty($santri['EmailSantri'])) {
                                                        $noHpEmail[] = $santri['EmailSantri'];
                                                    }
                                                    $noHpEmailStr = !empty($noHpEmail) ? implode(' · ', $noHpEmail) : '';

                                                    // Jenis kelamin badge
                                                    $jkRaw = strtolower(trim((string)($santri['JenisKelamin'] ?? '')));
                                                    $isPerempuan = (strpos($jkRaw, 'p') === 0 || strpos($jkRaw, 'perempuan') !== false || strpos($jkRaw, 'wanita') !== false);
                                                    $isLaki = (!$isPerempuan && $jkRaw !== '');

                                                    // Data orang tua
                                                    $namaAyah = !empty($santri['NamaAyah']) ? ucwords(strtolower($santri['NamaAyah'])) : '-';
                                                    $namaIbu = !empty($santri['NamaIbu']) ? ucwords(strtolower($santri['NamaIbu'])) : '-';
                                                    $pekAyah = trim((string)($santri['PekerjaanUtamaAyah'] ?? ''));
                                                    $pekIbu = trim((string)($santri['PekerjaanUtamaIbu'] ?? ''));
                                                    $hpAyah = trim((string)($santri['NoHpAyah'] ?? ''));
                                                    $hpIbu = trim((string)($santri['NoHpIbu'] ?? ''));

                                                    // Siapkan inisial 2 huruf (nama depan + nama belakang) untuk fallback avatar
                                                    $namaRaw = trim((string)($santri['NamaSantri'] ?? ''));
                                                    $kataNama = $namaRaw !== '' ? preg_split('/\s+/', $namaRaw) : [];
                                                    if (count($kataNama) >= 2) {
                                                        $inisial = strtoupper(mb_substr($kataNama[0], 0, 1) . mb_substr(end($kataNama), 0, 1));
                                                    } elseif (count($kataNama) === 1 && $kataNama[0] !== '') {
                                                        $inisial = strtoupper(mb_substr($kataNama[0], 0, 2));
                                                    } else {
                                                        $inisial = 'SN';
                                                    }

                                                    // Warna avatar konsisten berdasarkan IdSantri
                                                    $avatarPalette = ['#2563eb', '#059669', '#0891b2', '#7c3aed', '#db2777', '#ea580c', '#0d9488', '#4f46e5'];
                                                    $avatarBg = $avatarPalette[abs(crc32((string)($santri['IdSantri'] ?? $namaRaw))) % count($avatarPalette)];

                                                    // Cek foto profil (prioritaskan thumbnail kecil)
                                                    $photoFile = $santri['PhotoProfil'] ?? '';
                                                    $thumbUrl = '';
                                                    $fullPhotoUrl = '';
                                                    if (!empty($photoFile)) {
                                                        $thumbDisk = FCPATH . 'uploads/santri/thumbnails/thumb_' . $photoFile;
                                                        $fullDisk = FCPATH . 'uploads/santri/' . $photoFile;
                                                        if (file_exists($thumbDisk)) {
                                                            $thumbUrl = base_url('uploads/santri/thumbnails/thumb_' . $photoFile);
                                                            $fullPhotoUrl = file_exists($fullDisk) ? base_url('uploads/santri/' . $photoFile) : $thumbUrl;
                                                        } elseif (file_exists($fullDisk)) {
                                                            $thumbUrl = base_url('uploads/santri/' . $photoFile);
                                                            $fullPhotoUrl = $thumbUrl;
                                                        }
                                                    }

                                                    $tahunAjaranLabel = isset($santri['IdTahunAjaran']) && !empty($santri['IdTahunAjaran'])
                                                        ? convertTahunAjaran($santri['IdTahunAjaran'])
                                                        : '-';
                                                ?>
                                                    <tr>
                                                        <td class="text-center align-middle text-muted font-weight-semibold"><?= $no++ ?></td>
                                                        <td class="text-center align-middle">
                                                            <div class="santri-photo-cell d-inline-flex align-items-center justify-content-center"
                                                                ondblclick="openEditFotoModal(this)"
                                                                title="Double click untuk lihat / ganti foto"
                                                                data-id="<?= esc($santri['id'] ?? '') ?>"
                                                                data-id-santri="<?= esc($santri['IdSantri'] ?? '') ?>"
                                                                data-nama="<?= esc(ucwords(strtolower($namaRaw ?: '-'))) ?>"
                                                                data-photo-url="<?= esc($fullPhotoUrl) ?>"
                                                                data-initials="<?= esc($inisial) ?>"
                                                                data-bg="<?= esc($avatarBg) ?>"
                                                                style="cursor: pointer;">
                                                                <?php if ($thumbUrl !== ''): ?>
                                                                    <img src="<?= esc($thumbUrl) ?>"
                                                                        alt="<?= esc($inisial) ?>"
                                                                        loading="lazy"
                                                                        class="santri-thumb-34"
                                                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                                                                    <span class="santri-avatar-34" style="display: none; background-color: <?= esc($avatarBg) ?>;">
                                                                        <?= esc($inisial) ?>
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="santri-avatar-34" style="display: inline-flex; background-color: <?= esc($avatarBg) ?>;">
                                                                        <?= esc($inisial) ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle">
                                                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                                                <span class="santri-name-title"><?= esc(ucwords(strtolower($namaRaw ?: '-'))) ?></span>
                                                                <?php if ($isLaki): ?>
                                                                    <span class="pill-soft pill-blue" title="Laki-laki"><i class="fas fa-mars mr-1"></i>L</span>
                                                                <?php elseif ($isPerempuan): ?>
                                                                    <span class="pill-soft pill-pink" title="Perempuan"><i class="fas fa-venus mr-1"></i>P</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="santri-meta-line mt-1">
                                                                <span class="pill-id"><?= esc($santri['IdSantri'] ?? '-') ?></span>
                                                                <?php if (!empty($santri['NikSantri'])): ?>
                                                                    <span class="ml-1 text-muted">NIK: <?= esc($santri['NikSantri']) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="santri-meta-line text-muted mt-1">
                                                                <i class="far fa-calendar-alt mr-1 text-secondary"></i><?= esc($tempatTglLahir) ?>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle">
                                                            <div class="alamat-clamp" title="<?= esc($alamatLengkap) ?>">
                                                                <i class="fas fa-map-marker-alt mr-1 text-danger" style="font-size: 11px;"></i><?= esc($alamatLengkap) ?>
                                                            </div>
                                                            <?php if ($noHpEmailStr !== ''): ?>
                                                                <div class="santri-meta-line text-muted mt-1">
                                                                    <i class="fas fa-phone-alt mr-1 text-success" style="font-size: 10px;"></i><?= esc($noHpEmailStr) ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="align-middle">
                                                            <div class="ortu-line">
                                                                <span class="ortu-label">Ayah:</span>
                                                                <span class="font-weight-medium text-dark"><?= esc($namaAyah) ?></span>
                                                                <?php if ($pekAyah !== ''): ?>
                                                                    <span class="text-muted">(<?= esc($pekAyah) ?>)</span>
                                                                <?php endif; ?>
                                                                <?php if ($hpAyah !== ''): ?>
                                                                    <span class="text-muted ml-1"><i class="fas fa-phone-alt" style="font-size: 9px;"></i> <?= esc($hpAyah) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="ortu-line mt-1">
                                                                <span class="ortu-label">Ibu:</span>
                                                                <span class="font-weight-medium text-dark"><?= esc($namaIbu) ?></span>
                                                                <?php if ($pekIbu !== ''): ?>
                                                                    <span class="text-muted">(<?= esc($pekIbu) ?>)</span>
                                                                <?php endif; ?>
                                                                <?php if ($hpIbu !== ''): ?>
                                                                    <span class="text-muted ml-1"><i class="fas fa-phone-alt" style="font-size: 9px;"></i> <?= esc($hpIbu) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle">
                                                            <div class="d-flex flex-wrap" style="gap: 4px;">
                                                                <span class="pill-soft pill-emerald"><?= esc($santri['NamaKelas'] ?? '-') ?></span>
                                                                <span class="pill-soft pill-indigo"><?= esc($tahunAjaranLabel) ?></span>
                                                            </div>
                                                            <div class="santri-meta-line text-muted mt-1">
                                                                <i class="fas fa-mosque mr-1 text-secondary" style="font-size: 10px;"></i><?= esc($santri['NamaTpq'] ?? '-') ?>
                                                            </div>
                                                        </td>
                                                        <td class="text-center align-middle" style="white-space: nowrap;">
                                                            <a href="<?= base_url('backend/santri/generatePDFprofilSantriRaport/' . $santri['IdSantri']); ?>"
                                                                target="_blank"
                                                                class="btn btn-primary btn-xs btn-aksi-modern"
                                                                title="Cetak Profil Santri">
                                                                <i class="fas fa-print"></i><span class="d-none d-md-inline ml-1">Print</span>
                                                            </a>
                                                            <button type="button"
                                                                class="btn btn-outline-secondary btn-xs btn-aksi-modern ml-1"
                                                                title="Lihat / Ganti Foto Profil"
                                                                onclick="openEditFotoModal($('.santri-photo-cell[data-id=\'<?= esc($santri['id'] ?? '') ?>\']')[0])">
                                                                <i class="fas fa-camera"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Tidak ada data santri untuk ditampilkan.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Lihat & Ganti Foto Profil Santri -->
<div class="modal fade" id="modalEditFotoSantri" tabindex="-1" role="dialog" aria-labelledby="modalEditFotoSantriLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalEditFotoSantriLabel">
                    <i class="fas fa-camera mr-1"></i> Foto Profil Santri
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditFotoSantri" enctype="multipart/form-data">
                <input type="hidden" id="fotoSantriPkId" name="idSantri">
                <input type="hidden" id="fotoSantriId" name="idSantriBaru">
                <div class="modal-body text-center">
                    <h6 class="font-weight-bold mb-1" id="fotoSantriNama">-</h6>
                    <small class="text-muted d-block mb-3">ID Santri: <span id="fotoSantriIdLabel">-</span></small>

                    <div id="fotoPreviewWrap" class="mb-3 d-flex justify-content-center">
                        <img id="fotoPreviewImg" src="" alt="Foto Profil" style="display: none; width: 150px; height: 200px; object-fit: cover; border-radius: 8px; border: 2px solid #dee2e6;">
                        <div id="fotoPreviewAvatar" style="display: none; width: 150px; height: 200px; border-radius: 8px; color: #fff; font-weight: 700; font-size: 46px; align-items: center; justify-content: center;">
                            --
                        </div>
                    </div>

                    <div id="kameraSantriWrap" class="mb-3" style="display: none;">
                        <div class="d-flex justify-content-center">
                            <div style="position: relative; width: 210px; height: 280px; border-radius: 8px; overflow: hidden; border: 2px solid #2563eb; background: #0f172a;">
                                <video id="kameraSantriVideo" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover;"></video>
                                <div id="kameraSiluetOverlay" style="display: none; position: absolute; inset: 0; pointer-events: none;"></div>
                            </div>
                        </div>
                        <div class="mt-2 d-flex justify-content-center">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="toggleSiluetKamera">
                                <label class="custom-control-label text-muted" style="font-size: 0.78rem; cursor: pointer;" for="toggleSiluetKamera">
                                    Tampilkan Siluet Wajah 3x4
                                </label>
                            </div>
                        </div>
                        <div class="mt-2 d-flex justify-content-center flex-wrap" style="gap: 6px;">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnSwitchKameraSantri" title="Ganti Kamera Depan / Belakang">
                                <i class="fas fa-sync-alt mr-1"></i> Putar Kamera
                            </button>
                            <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btnAmbilFotoKamera">
                                <i class="fas fa-camera mr-1"></i> Ambil Foto
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" id="btnTutupKameraSantri">
                                <i class="fas fa-times mr-1"></i> Tutup
                            </button>
                        </div>
                    </div>

                    <div id="fotoUploadInputWrap" class="form-group text-left">
                        <label for="inputGantiFotoSantri" class="font-weight-bold text-sm">Pilih Foto Baru atau Ambil dari Kamera:</label>
                        <div class="d-flex flex-column flex-sm-row align-items-sm-center" style="gap: 8px;">
                            <input type="file" class="form-control-file" id="inputGantiFotoSantri" name="photo" accept="image/*">
                            <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" id="btnBukaKameraSantri">
                                <i class="fas fa-camera mr-1"></i> Buka Kamera
                            </button>
                        </div>
                        <input type="file" id="inputKameraFallback" accept="image/*" capture="user" style="display: none;">
                        <small class="form-text text-muted">Setelah memilih atau mengambil foto, Anda dapat mengatur background, kecerahan, dan crop 3x4.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-info btn-sm font-weight-bold" id="btnBukaCropSantri" style="display: none;">
                        <i class="fas fa-crop-alt mr-1"></i> Crop &amp; Sesuaikan 3x4
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Studio Pas Foto & Crop Profil (3x4) -->
<div class="modal fade" id="modalCropPhotoProfilUpdate" tabindex="-1" role="dialog" aria-labelledby="modalCropPhotoProfilUpdateLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title" id="modalCropPhotoProfilUpdateLabel">
                    <i class="fas fa-crop-alt mr-1"></i> Studio Pas Foto Profil (Rasio 3x4)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Kolom Kiri: Area Crop 3x4 -->
                    <div class="col-lg-7 mb-3 mb-lg-0">
                        <div class="img-container-crop" style="max-height: 460px; overflow: hidden; border-radius: 6px; border: 1px solid #e2e8f0;">
                            <img id="imageToCropProfilUpdate" src="" alt="Preview" style="max-width: 100%; display: block;">
                        </div>
                        <div class="text-center mt-2">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-primary" id="btnZoomInUpdate" title="Zoom In">
                                    <i class="fas fa-search-plus"></i> Zoom In
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnZoomOutUpdate" title="Zoom Out">
                                    <i class="fas fa-search-minus"></i> Zoom Out
                                </button>
                                <button type="button" class="btn btn-outline-primary" id="btnMoveUpdate" title="Geser Gambar">
                                    <i class="fas fa-arrows-alt"></i> Geser
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="btnResetUpdate" title="Reset Posisi Crop">
                                    <i class="fas fa-redo"></i> Reset Crop
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Panel Background & Penyesuaian Cahaya -->
                    <div class="col-lg-5">
                        <div class="pas-foto-panel p-3 rounded border bg-light h-100">
                            <!-- Bagian 1: Ganti Background -->
                            <div class="mb-3">
                                <label class="font-weight-bold text-dark d-block mb-2" style="font-size: 0.85rem;">
                                    <i class="fas fa-fill-drip text-primary mr-1"></i> Ganti Background Pas Foto
                                </label>
                                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;" id="pasFotoBgSwatches">
                                    <button type="button" class="btn btn-sm btn-outline-secondary pas-foto-bg-btn active" data-bg="original">
                                        Asli
                                    </button>
                                    <button type="button" class="btn btn-sm pas-foto-bg-btn" data-bg="#db1514" style="background-color: #db1514; color: #fff; border-color: #b91c1c;">
                                        Merah
                                    </button>
                                    <button type="button" class="btn btn-sm pas-foto-bg-btn" data-bg="#0b5ed7" style="background-color: #0b5ed7; color: #fff; border-color: #0a58ca;">
                                        Biru
                                    </button>
                                    <button type="button" class="btn btn-sm pas-foto-bg-btn" data-bg="#ffffff" style="background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1;">
                                        Putih
                                    </button>
                                    <label class="mb-0 d-inline-flex align-items-center px-2 py-1 rounded border bg-white" style="cursor: pointer; font-size: 0.78rem;" title="Pilih warna background bebas">
                                        <input type="color" id="pasFotoCustomBgColor" value="#db1514" style="width: 22px; height: 22px; border: none; padding: 0; background: transparent; cursor: pointer;">
                                        <span class="ml-1 text-muted">Custom</span>
                                    </label>
                                </div>

                                <div id="pasFotoBgLoading" class="mt-2" style="display: none;">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.78rem;">
                                        <span class="text-primary font-weight-bold" id="pasFotoBgProgressText"><i class="fas fa-spinner fa-spin mr-1"></i> Memproses...</span>
                                        <span class="text-primary font-weight-bold" id="pasFotoBgProgressPct">0%</span>
                                    </div>
                                    <div class="progress" style="height: 8px; border-radius: 999px;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="pasFotoBgProgressBar" role="progressbar" style="width: 0%;"></div>
                                    </div>
                                </div>

                                <small class="d-block text-muted mt-2" style="font-size: 0.76rem; line-height: 1.35;">
                                    <i class="fas fa-lightbulb text-warning mr-1"></i>
                                    <strong>Tips:</strong> Jika hasil background kurang sesuai, usahakan memakai foto dengan latar satu warna (seperti dinding polos).
                                </small>

                                <div id="pasFotoEdgeWrap" class="mt-2" style="display: none;">
                                    <div class="d-flex justify-content-between" style="font-size: 0.78rem;">
                                        <span class="text-muted">Haluskan Tepi (Jilbab / Kopiah)</span>
                                        <span class="font-weight-bold" id="valEdgeSoftness">1.5 px</span>
                                    </div>
                                    <input type="range" class="custom-range" id="sliderEdgeSoftness" min="0" max="4" step="0.5" value="1.5">
                                </div>
                            </div>

                            <hr class="my-2">

                            <!-- Bagian 2: Penyesuaian Cahaya & Warna -->
                            <div class="mb-3">
                                <label class="font-weight-bold text-dark d-block mb-2" style="font-size: 0.85rem;">
                                    <i class="fas fa-sliders-h text-primary mr-1"></i> Atur Cahaya &amp; Warna
                                </label>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between" style="font-size: 0.8rem;">
                                        <span>Kecerahan (Brightness)</span>
                                        <span class="font-weight-bold" id="valBrightness">100%</span>
                                    </div>
                                    <input type="range" class="custom-range pas-foto-filter-slider" id="sliderBrightness" min="50" max="150" step="1" value="100">
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between" style="font-size: 0.8rem;">
                                        <span>Kontras (Contrast)</span>
                                        <span class="font-weight-bold" id="valContrast">100%</span>
                                    </div>
                                    <input type="range" class="custom-range pas-foto-filter-slider" id="sliderContrast" min="50" max="150" step="1" value="100">
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between" style="font-size: 0.8rem;">
                                        <span>Saturasi Warna</span>
                                        <span class="font-weight-bold" id="valSaturate">100%</span>
                                    </div>
                                    <input type="range" class="custom-range pas-foto-filter-slider" id="sliderSaturate" min="50" max="150" step="1" value="100">
                                </div>
                                <div class="custom-control custom-checkbox mt-2">
                                    <input type="checkbox" class="custom-control-input" id="toggleSiluetWajah">
                                    <label class="custom-control-label text-muted" style="font-size: 0.8rem; cursor: pointer;" for="toggleSiluetWajah">
                                        Tampilkan Panduan Siluet Wajah 3x4
                                    </label>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-secondary btn-sm btn-block" id="btnResetPasFotoFilter">
                                <i class="fas fa-undo mr-1"></i> Reset Background &amp; Cahaya
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnCropPhotoProfilUpdate">
                    <i class="fas fa-check mr-1"></i> Simpan Foto
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script src="<?= base_url('helpers/js/image-upload-helper.js') ?>"></script>
<script src="<?= base_url('helpers/js/pas-foto-editor.js') ?>"></script>
<style>
    .pas-foto-bg-btn.active {
        box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2563eb;
        font-weight: 700;
    }

    .img-container-crop {
        width: 100%;
        min-height: 340px;
        max-height: 460px;
        background-color: #f4f4f4;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    #modalCropPhotoProfilUpdate .modal-body {
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
    }

    @media (max-width: 767.98px) {
        #modalCropPhotoProfilUpdate .modal-dialog {
            margin: 8px;
            max-width: calc(100% - 16px);
            height: calc(100vh - 16px);
            height: calc(100dvh - 16px);
            max-height: calc(100vh - 16px);
            max-height: calc(100dvh - 16px);
        }

        #modalCropPhotoProfilUpdate .modal-content {
            height: 100%;
            max-height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #modalCropPhotoProfilUpdate .modal-header,
        #modalCropPhotoProfilUpdate .modal-footer {
            flex: 0 0 auto;
            background-color: #fff;
            z-index: 10;
        }

        #modalCropPhotoProfilUpdate .modal-header {
            background-color: #007bff;
        }

        #modalCropPhotoProfilUpdate .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
        }

        #modalCropPhotoProfilUpdate .img-container-crop {
            min-height: 210px !important;
            max-height: 260px !important;
        }
    }

    .img-container-crop>img {
        max-width: 100%;
        max-height: 100%;
    }

    .cropper-wrap-box,
    .cropper-canvas,
    .cropper-drag-box,
    .cropper-crop-box,
    .cropper-modal {
        direction: ltr !important;
    }

    /* Modern compact table styling */
    .table-profil-modern {
        border-collapse: separate;
        border-spacing: 0;
        width: 100% !important;
        font-size: 0.875rem;
    }

    .table-profil-modern thead th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-top: 1px solid #e2e8f0;
        border-bottom: 2px solid #e2e8f0;
        padding: 11px 10px;
        vertical-align: middle;
    }

    .table-profil-modern tbody tr {
        transition: background-color 0.15s ease;
    }

    .table-profil-modern tbody tr:hover {
        background-color: #f8fafc;
    }

    .table-profil-modern tbody td {
        padding: 11px 10px;
        border-top: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .santri-thumb-34 {
        width: 36px;
        height: 48px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .santri-avatar-34 {
        width: 36px;
        height: 48px;
        border-radius: 6px;
        color: #fff;
        font-weight: 700;
        font-size: 13px;
        align-items: center;
        justify-content: center;
        user-select: none;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }

    .santri-photo-cell:hover .santri-thumb-34,
    .santri-photo-cell:hover .santri-avatar-34 {
        transform: scale(1.06);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.16);
    }

    .santri-name-title {
        font-weight: 700;
        color: #0f172a;
        font-size: 0.92rem;
        line-height: 1.25;
    }

    .santri-meta-line {
        font-size: 0.77rem;
        line-height: 1.35;
    }

    .ortu-line {
        font-size: 0.8rem;
        line-height: 1.35;
    }

    .ortu-label {
        display: inline-block;
        min-width: 36px;
        font-size: 0.73rem;
        font-weight: 600;
        color: #64748b;
    }

    .alamat-clamp {
        font-size: 0.8rem;
        color: #334155;
        line-height: 1.35;
        max-width: 260px;
        white-space: normal;
        word-break: break-word;
    }

    .pill-id {
        display: inline-block;
        padding: 1px 6px;
        border-radius: 4px;
        background-color: #f1f5f9;
        color: #334155;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.72rem;
        font-weight: 600;
    }

    .pill-soft {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 0.71rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .pill-blue {
        background-color: #e0f2fe;
        color: #0369a1;
    }

    .pill-pink {
        background-color: #fce7f3;
        color: #be185d;
    }

    .pill-emerald {
        background-color: #ecfdf5;
        color: #047857;
    }

    .pill-indigo {
        background-color: #eef2ff;
        color: #4338ca;
    }

    .btn-aksi-modern {
        border-radius: 6px;
        padding: 4px 9px;
        font-size: 0.78rem;
        font-weight: 600;
    }

    /* Mobile-friendly DataTables Responsive & zero horizontal scroll */
    @media (max-width: 767.98px) {
        .table-profil-modern thead th,
        .table-profil-modern tbody td {
            padding: 8px 6px;
            white-space: normal;
            word-break: break-word;
        }

        .santri-thumb-34,
        .santri-avatar-34 {
            width: 32px;
            height: 42px;
            font-size: 11px;
        }

        .santri-name-title {
            font-size: 0.85rem;
        }

        .btn-aksi-modern {
            padding: 4px 7px;
            font-size: 0.75rem;
        }

        .dataTables_wrapper .dataTables_filter input {
            width: 100%;
            max-width: 220px;
        }
    }

    table.table-profil-modern tr.child ul.dtr-details {
        display: block;
        width: 100%;
        padding: 4px 0;
        margin: 0;
    }

    table.table-profil-modern tr.child ul.dtr-details > li {
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 8px 6px;
        border-bottom: 1px solid #f1f5f9;
    }

    table.table-profil-modern tr.child ul.dtr-details > li:last-child {
        border-bottom: none;
    }

    table.table-profil-modern tr.child span.dtr-title {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
        min-width: auto;
    }

    table.table-profil-modern tr.child span.dtr-data {
        font-size: 0.82rem;
    }

    table.table-profil-modern tr.child .alamat-clamp {
        max-width: 100%;
        -webkit-line-clamp: unset;
        display: block;
        overflow: visible;
    }

    @media (hover: none) {
        #santriPhotoHoverPreview {
            display: none !important;
        }
    }
</style>
<script>
    // Initialize DataTable untuk setiap kelas dengan prioritas responsif mobile
    <?php if (!empty($dataKelasObject)): ?>
        <?php foreach ($dataKelasObject as $kelas): ?>
            initializeDataTableUmum("#tableSantri-<?= $kelas->IdKelas ?>", true, true, [], {
                columnDefs: [
                    { targets: 0, responsivePriority: 1 },
                    { targets: 1, responsivePriority: 2, orderable: false, searchable: false },
                    { targets: 2, responsivePriority: 1 },
                    { targets: 6, responsivePriority: 3, orderable: false, searchable: false },
                    { targets: 5, responsivePriority: 4 },
                    { targets: 3, responsivePriority: 5 },
                    { targets: 4, responsivePriority: 6 }
                ]
            });
        <?php endforeach; ?>
    <?php endif; ?>

    // Simpan tab aktif ke localStorage saat tab diklik & hitung ulang responsif DataTable
    $('#kelasTab a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
        const targetTab = $(e.target).attr('href'); // e.g., #kelas-123
        const storageKey = 'profil_santri_active_tab_<?= $currentIdTpq ?>';
        localStorage.setItem(storageKey, targetTab);
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
    });

    // Pulihkan tab aktif dari localStorage saat halaman dimuat
    const storageKey = 'profil_santri_active_tab_<?= $currentIdTpq ?>';
    const savedTab = localStorage.getItem(storageKey);
    if (savedTab) {
        // Cek apakah tab yang disimpan masih ada di halaman
        const tabExists = $(savedTab).length > 0;
        if (tabExists) {
            // Aktifkan tab yang disimpan
            const tabLink = $('#kelasTab a[href="' + savedTab + '"]');
            if (tabLink.length > 0) {
                tabLink.tab('show');
            }
        }
    }

    // Handle tanda tangan bulk kepala sekolah untuk profil santri
    $(document).on('click', '.btn-ttd-bulk-kepsek-profil', function() {
        const IdTpq = $(this).data('tpq');
        const IdKelas = $(this).data('kelas');
        const btn = $(this);

        // Hitung jumlah santri dari tabel kelas yang sesuai
        const tableId = '#tableSantri-' + IdKelas;
        const jumlahSantri = $(tableId + ' tbody tr').length;

        Swal.fire({
            title: 'Konfirmasi Tanda Tangan Kepala Sekolah',
            html: '<div class="text-left">' +
                '<p><strong>Jenis Dokumen:</strong> Profil Santri</p>' +
                '<p><strong>Jumlah Profil:</strong> ' + jumlahSantri + ' profil</p>' +
                '<p class="mt-3">Apakah Anda yakin ingin menandatangani semua profil santri dalam filter ini sebagai Kepala Sekolah?</p>' +
                '</div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Tandatangani',
            cancelButtonText: 'Batal',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch('<?= base_url('backend/santri/ttdBulkKepsekProfil') ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            filterIdTpq: IdTpq,
                            filterIdKelas: IdKelas
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Error!',
                                text: data.message,
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat memproses tanda tangan',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    });
            },
            allowOutsideClick: () => !Swal.isLoading()
        });
    });

    // Handle cancel tanda tangan bulk kepala sekolah untuk profil santri
    $(document).on('click', '.btn-cancel-ttd-kepsek-profil', function() {
        const IdTpq = $(this).data('tpq');
        const IdKelas = $(this).data('kelas');
        const btn = $(this);

        // Hitung jumlah santri dari tabel kelas yang sesuai
        const tableId = '#tableSantri-' + IdKelas;
        const jumlahSantri = $(tableId + ' tbody tr').length;

        Swal.fire({
            title: 'Konfirmasi Batalkan Tanda Tangan Kepala Sekolah',
            html: '<div class="text-left">' +
                '<p><strong>Jenis Dokumen:</strong> Profil Santri</p>' +
                '<p><strong>Jumlah Profil:</strong> ' + jumlahSantri + ' profil</p>' +
                '<p class="mt-3 text-danger"><strong>Peringatan:</strong> Tanda tangan yang sudah dibuat akan dihapus dari database dan tidak dapat dikembalikan.</p>' +
                '<p class="mt-2">Apakah Anda yakin ingin membatalkan semua tanda tangan kepala sekolah untuk profil santri ini?</p>' +
                '</div>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Tidak',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch('<?= base_url('backend/santri/cancelBulkKepsekProfil') ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            filterIdTpq: IdTpq,
                            filterIdKelas: IdKelas
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Error!',
                                text: data.message,
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Terjadi kesalahan saat memproses pembatalan tanda tangan',
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    });
            },
            allowOutsideClick: () => !Swal.isLoading()
        });
    });

    // Handle print all profil per kelas
    $(document).on('click', '.btn-print-all-profil', function() {
        const IdTpq = $(this).data('tpq');
        const IdKelas = $(this).data('kelas');

        // Hitung jumlah santri dari tabel kelas yang sesuai
        const tableId = '#tableSantri-' + IdKelas;
        const jumlahSantri = $(tableId + ' tbody tr').length;

        if (jumlahSantri === 0) {
            Swal.fire({
                title: 'Peringatan!',
                text: 'Tidak ada profil santri untuk dicetak',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
            return;
        }

        // Build URL dengan parameter filter
        let url = '<?= base_url('backend/santri/generatePDFAllProfilSantri') ?>?';
        url += 'filterIdTpq=' + encodeURIComponent(IdTpq) + '&';
        url += 'filterIdKelas=' + encodeURIComponent(IdKelas);

        // Show loading indicator
        Swal.fire({
            title: 'Memproses...',
            text: 'Sedang membuat PDF untuk semua profil santri kelas ini',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        // Open in new window
        const printWindow = window.open(url, '_blank');

        // Check if window was blocked
        if (!printWindow || printWindow.closed || typeof printWindow.closed == 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Popup Diblokir',
                text: 'Silakan izinkan popup untuk membuka PDF. Atau klik tombol Print All Profil lagi setelah mengizinkan popup.',
                confirmButtonText: 'OK'
            });
        } else {
            // Close loading after a delay
            setTimeout(() => {
                Swal.close();
            }, 2000);
        }
    });

    let cropperProfilUpdate = null;
    let currentCropSourceUrl = '';

    function openEditFotoModal(el) {
        stopSantriCamera();
        const $el = $(el);
        const pkId = $el.data('id');
        const idSantri = $el.data('id-santri');
        const nama = $el.data('nama') || '-';
        const photoUrl = $el.data('photo-url') || '';
        const initials = $el.data('initials') || 'SN';
        const bg = $el.data('bg') || '#007bff';

        $('#fotoSantriPkId').val(pkId);
        $('#fotoSantriId').val(idSantri);
        $('#fotoSantriNama').text(nama);
        $('#fotoSantriIdLabel').text(idSantri);
        $('#inputGantiFotoSantri').val('');
        $('#inputKameraFallback').val('');
        currentCropSourceUrl = photoUrl;

        if (photoUrl) {
            $('#fotoPreviewImg').attr('src', photoUrl).show();
            $('#fotoPreviewAvatar').hide();
            $('#btnBukaCropSantri').show();
        } else {
            $('#fotoPreviewImg').hide().attr('src', '');
            $('#fotoPreviewAvatar').text(initials).css('background-color', bg).css('display', 'flex');
            $('#btnBukaCropSantri').hide();
        }

        $('#modalEditFotoSantri').modal('show');
    }

    let originalCropSourceUrl = '';
    const pasFotoState = {
        bgColor: 'original',
        edgeSoftness: 1.5,
        brightness: 100,
        contrast: 100,
        saturate: 100
    };

    function applyCropperFilterPreview() {
        const filterStr = 'brightness(' + pasFotoState.brightness + '%) contrast(' + pasFotoState.contrast + '%) saturate(' + pasFotoState.saturate + '%)';
        $('#modalCropPhotoProfilUpdate .cropper-canvas img, #modalCropPhotoProfilUpdate .cropper-view-box img').css('filter', filterStr);
        if (window.PasFotoEditor && typeof window.PasFotoEditor.injectCropGuide === 'function') {
            window.PasFotoEditor.injectCropGuide('#modalCropPhotoProfilUpdate', $('#toggleSiluetWajah').is(':checked'));
        }
    }

    function resetPasFotoControls(restoreOriginalImage) {
        pasFotoState.bgColor = 'original';
        pasFotoState.edgeSoftness = 1.5;
        pasFotoState.brightness = 100;
        pasFotoState.contrast = 100;
        pasFotoState.saturate = 100;

        $('#sliderBrightness').val(100);
        $('#valBrightness').text('100%');
        $('#sliderContrast').val(100);
        $('#valContrast').text('100%');
        $('#sliderSaturate').val(100);
        $('#valSaturate').text('100%');
        $('#sliderEdgeSoftness').val(1.5);
        $('#valEdgeSoftness').text('1.5 px');
        $('#pasFotoEdgeWrap').hide();
        $('#pasFotoBgLoading').hide();
        $('.pas-foto-bg-btn').removeClass('active');
        $('.pas-foto-bg-btn[data-bg="original"]').addClass('active');
        $('#toggleSiluetWajah').prop('checked', false);

        if (restoreOriginalImage && cropperProfilUpdate && originalCropSourceUrl) {
            if (window.PasFotoEditor && typeof window.PasFotoEditor.replaceKeepingPosition === 'function') {
                window.PasFotoEditor.replaceKeepingPosition(cropperProfilUpdate, originalCropSourceUrl, applyCropperFilterPreview);
            } else {
                cropperProfilUpdate.replace(originalCropSourceUrl);
                applyCropperFilterPreview();
            }
        } else {
            applyCropperFilterPreview();
        }
    }

    async function applyPasFotoBackground(bgColor) {
        if (!originalCropSourceUrl || !cropperProfilUpdate) return;

        if (bgColor === 'original') {
            pasFotoState.bgColor = 'original';
            $('#pasFotoEdgeWrap').hide();
            if (window.PasFotoEditor && typeof window.PasFotoEditor.replaceKeepingPosition === 'function') {
                window.PasFotoEditor.replaceKeepingPosition(cropperProfilUpdate, originalCropSourceUrl, applyCropperFilterPreview);
            } else {
                cropperProfilUpdate.replace(originalCropSourceUrl);
                setTimeout(applyCropperFilterPreview, 120);
            }
            return;
        }

        if (typeof window.PasFotoEditor === 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Helper Tidak Tersedia',
                text: 'Helper pengubah background belum dimuat. Fitur crop 3x4 dan pengaturan cahaya tetap dapat digunakan.'
            });
            return;
        }

        $('#pasFotoBgProgressBar').css('width', '5%');
        $('#pasFotoBgProgressPct').text('5%');
        $('#pasFotoBgProgressText').html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyiapkan AI...');
        $('#pasFotoBgLoading').show();
        $('.pas-foto-bg-btn, #pasFotoCustomBgColor, #btnCropPhotoProfilUpdate').prop('disabled', true);

        try {
            const newDataUrl = await window.PasFotoEditor.replaceBackground(originalCropSourceUrl, bgColor, {
                edgeSoftness: pasFotoState.edgeSoftness,
                onProgress: function(pct, label) {
                    $('#pasFotoBgProgressBar').css('width', pct + '%');
                    $('#pasFotoBgProgressPct').text(pct + '%');
                    $('#pasFotoBgProgressText').html('<i class="fas fa-spinner fa-spin mr-1"></i> ' + (label || 'Memproses...'));
                }
            });
            pasFotoState.bgColor = bgColor;
            $('#pasFotoEdgeWrap').show();
            window.PasFotoEditor.replaceKeepingPosition(cropperProfilUpdate, newDataUrl, applyCropperFilterPreview);
        } catch (err) {
            console.error('PasFotoEditor error:', err);
            Swal.fire({
                icon: 'warning',
                title: 'Gagal Memproses Background',
                text: 'Model AI CDN gagal dimuat atau koneksi terganggu. Anda tetap bisa menggunakan crop 3x4 dan pengatur kecerahan.'
            });
            $('.pas-foto-bg-btn').removeClass('active');
            $('.pas-foto-bg-btn[data-bg="' + pasFotoState.bgColor + '"]').addClass('active');
        } finally {
            $('#pasFotoBgLoading').hide();
            $('.pas-foto-bg-btn, #pasFotoCustomBgColor, #btnCropPhotoProfilUpdate').prop('disabled', false);
        }
    }

    function openCropModalProfilUpdate(imageUrl) {
        if (!imageUrl) return;
        currentCropSourceUrl = imageUrl;
        originalCropSourceUrl = imageUrl;
        if (window.PasFotoEditor && typeof window.PasFotoEditor.clearCache === 'function') {
            window.PasFotoEditor.clearCache();
        }
        resetPasFotoControls(false);
        $('#modalEditFotoSantri').modal('hide');
        $('#modalCropPhotoProfilUpdate').modal('show');

        setTimeout(function() {
            initializeCropperProfilUpdate(imageUrl);
        }, 300);
    }

    function initializeCropperProfilUpdate(imageUrl) {
        const imageElement = document.getElementById('imageToCropProfilUpdate');
        if (!imageElement) return;

        if (cropperProfilUpdate) {
            cropperProfilUpdate.destroy();
            cropperProfilUpdate = null;
        }

        imageElement.onload = function() {
            imageElement.onload = null;
            if (typeof Cropper === 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Cropper library tidak ditemukan. Silakan refresh halaman.'
                });
                return;
            }

            try {
                cropperProfilUpdate = new Cropper(imageElement, {
                    aspectRatio: 3 / 4,
                    viewMode: 1,
                    dragMode: 'move',
                    autoCropArea: 0.8,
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
                        applyCropperFilterPreview();
                    }
                });
            } catch (error) {
                console.error('Error initializing Cropper:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal menginisialisasi cropper: ' + error.message
                });
            }
        };

        imageElement.src = imageUrl;
    }

    function updateSantriPhotoInDom(pkId, photoName) {
        const cacheBuster = '?t=' + Date.now();
        const encodedName = encodeURIComponent(photoName);
        const fullUrl = '<?= base_url('uploads/santri/') ?>' + encodedName + cacheBuster;
        const thumbUrl = '<?= base_url('uploads/santri/thumbnails/thumb_') ?>' + encodedName + cacheBuster;

        $('.santri-photo-cell').filter(function() {
            return String($(this).data('id')) === String(pkId);
        }).each(function() {
            const $cell = $(this);
            const initials = $cell.data('initials') || 'SN';
            $cell.attr('data-photo-url', fullUrl).data('photo-url', fullUrl);

            let $img = $cell.find('img').first();
            const $avatar = $cell.find('span').first();

            if ($img.length === 0) {
                $img = $('<img>', {
                    alt: initials,
                    loading: 'lazy',
                    class: 'santri-thumb-34'
                });
                $cell.prepend($img);
            }

            $img.off('error').on('error', function() {
                if (this.dataset.fallbackTried !== '1') {
                    this.dataset.fallbackTried = '1';
                    this.src = fullUrl;
                } else {
                    $(this).hide();
                    $avatar.css('display', 'inline-flex');
                }
            });

            $img.removeAttr('data-fallback-tried').attr('src', thumbUrl).show();
            $avatar.hide();
        });
    }

    function uploadCroppedPhotoProfilUpdate() {
        if (!cropperProfilUpdate) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Cropper belum diinisialisasi'
            });
            return;
        }

        const pkId = $('#fotoSantriPkId').val();
        const idSantri = $('#fotoSantriId').val();
        if (!pkId || !idSantri) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'ID Santri tidak ditemukan'
            });
            return;
        }

        const btnCrop = $('#btnCropPhotoProfilUpdate');
        btnCrop.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Mengupload...');

        const rawCanvas = cropperProfilUpdate.getCroppedCanvas({
            width: 300,
            height: 400,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high'
        });

        if (!rawCanvas) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Gagal memproses gambar'
            });
            btnCrop.prop('disabled', false).html('<i class="fas fa-check mr-1"></i> Simpan Foto');
            return;
        }

        const canvas = (window.PasFotoEditor && typeof window.PasFotoEditor.applyFiltersToCanvas === 'function')
            ? window.PasFotoEditor.applyFiltersToCanvas(rawCanvas, pasFotoState)
            : rawCanvas;

        canvas.toBlob(function(blob) {
            if (!blob) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Gagal mengonversi gambar'
                });
                btnCrop.prop('disabled', false).html('<i class="fas fa-check"></i> Simpan Foto');
                return;
            }

            const fileName = 'photo_' + idSantri + '.jpg';
            const initialFile = new File([blob], fileName, {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            const sendUpload = function(finalFile) {
                const formData = new FormData();
                formData.append('photo', finalFile);
                formData.append('idSantri', pkId);
                formData.append('idSantriBaru', idSantri);

                fetch('<?= base_url('backend/santri/updatePhotoProfil') ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (data.photoName) {
                                updateSantriPhotoInDom(pkId, data.photoName);
                            }
                            $('#modalCropPhotoProfilUpdate').modal('hide');
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: data.message || 'Foto profil berhasil diupdate',
                                timer: 1500,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: data.message || 'Gagal mengupload foto profil'
                            });
                            btnCrop.prop('disabled', false).html('<i class="fas fa-check"></i> Simpan Foto');
                        }
                    })
                    .catch(() => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Terjadi kesalahan saat mengupload foto'
                        });
                        btnCrop.prop('disabled', false).html('<i class="fas fa-check"></i> Simpan Foto');
                    });
            };

            if (typeof window.ImageUploadHelper !== 'undefined' && typeof window.ImageUploadHelper.resizeImageFile === 'function') {
                window.ImageUploadHelper.resizeImageFile(initialFile, {
                    maxWidth: 300,
                    maxHeight: 400,
                    quality: 0.85,
                    maxFileSize: 500 * 1024
                })
                .then(optimizedFile => sendUpload(optimizedFile))
                .catch(() => sendUpload(initialFile));
            } else {
                sendUpload(initialFile);
            }
        }, 'image/jpeg', 0.9);
    }

    let kameraStream = null;
    let kameraFacingMode = 'user';

    function stopSantriCamera() {
        if (kameraStream) {
            kameraStream.getTracks().forEach(function(track) {
                track.stop();
            });
            kameraStream = null;
        }
        const video = document.getElementById('kameraSantriVideo');
        if (video) {
            video.srcObject = null;
        }
        $('#kameraSantriWrap').hide();
        $('#fotoPreviewWrap').addClass('d-flex').show();
        $('#fotoUploadInputWrap').show();
    }

    async function startSantriCamera() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            // Fallback ke kamera bawaan perangkat (mobile) jika getUserMedia tidak tersedia (mis. non-HTTPS)
            $('#inputKameraFallback').click();
            return;
        }

        if (kameraStream) {
            kameraStream.getTracks().forEach(function(track) {
                track.stop();
            });
            kameraStream = null;
        }

        try {
            kameraStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: kameraFacingMode,
                    width: { ideal: 1280 },
                    height: { ideal: 960 }
                },
                audio: false
            });

            const video = document.getElementById('kameraSantriVideo');
            if (video) {
                video.srcObject = kameraStream;
                video.style.transform = (kameraFacingMode === 'user') ? 'scaleX(-1)' : 'none';
            }
            $('#fotoPreviewWrap').removeClass('d-flex').hide();
            $('#fotoUploadInputWrap').hide();
            $('#kameraSantriWrap').show();
        } catch (err) {
            console.warn('getUserMedia gagal, mencoba input kamera native:', err);
            if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Izin Kamera Ditolak',
                    text: 'Silakan izinkan akses kamera di browser atau pilih foto dari galeri/file.'
                });
            } else {
                $('#inputKameraFallback').click();
            }
        }
    }

    function captureSantriCamera() {
        const video = document.getElementById('kameraSantriVideo');
        if (!video || !video.videoWidth || !video.videoHeight) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');

        if (kameraFacingMode === 'user') {
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
        }
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
        stopSantriCamera();
        $('#fotoPreviewAvatar').hide();
        $('#fotoPreviewImg').attr('src', dataUrl).show();
        $('#btnBukaCropSantri').show();
        openCropModalProfilUpdate(dataUrl);
    }

    function handleSelectedPhotoFile(file, inputEl) {
        if (!file) {
            return;
        }

        if (!file.type.match('image.*')) {
            Swal.fire({
                icon: 'error',
                title: 'Format Tidak Didukung',
                text: 'File harus berupa gambar (JPG, PNG, dll)'
            });
            $(inputEl).val('');
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'Ukuran File Terlalu Besar',
                text: 'Ukuran file maksimal 10MB'
            });
            $(inputEl).val('');
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            $('#fotoPreviewAvatar').hide();
            $('#fotoPreviewImg').attr('src', e.target.result).show();
            $('#btnBukaCropSantri').show();
            openCropModalProfilUpdate(e.target.result);
        };
        reader.readAsDataURL(file);
    }

    $('#inputGantiFotoSantri, #inputKameraFallback').on('change', function() {
        const file = this.files && this.files[0];
        handleSelectedPhotoFile(file, this);
    });

    $('#btnBukaKameraSantri').on('click', function() {
        startSantriCamera();
    });

    $('#btnSwitchKameraSantri').on('click', function() {
        kameraFacingMode = (kameraFacingMode === 'user') ? 'environment' : 'user';
        startSantriCamera();
    });

    $('#btnAmbilFotoKamera').on('click', function() {
        captureSantriCamera();
    });

    $('#btnTutupKameraSantri').on('click', function() {
        stopSantriCamera();
    });

    $('#modalEditFotoSantri').on('hidden.bs.modal', function() {
        stopSantriCamera();
    });

    $('#btnBukaCropSantri').on('click', function() {
        if (currentCropSourceUrl) {
            openCropModalProfilUpdate(currentCropSourceUrl);
        }
    });

    $('#btnCropPhotoProfilUpdate').on('click', function() {
        uploadCroppedPhotoProfilUpdate();
    });

    $('#btnZoomInUpdate').on('click', function() {
        if (cropperProfilUpdate) {
            cropperProfilUpdate.zoom(0.1);
        }
    });

    $('#btnZoomOutUpdate').on('click', function() {
        if (cropperProfilUpdate) {
            cropperProfilUpdate.zoom(-0.1);
        }
    });

    $('#btnMoveUpdate').on('click', function() {
        if (cropperProfilUpdate) {
            const currentDragMode = cropperProfilUpdate.options.dragMode;
            if (currentDragMode === 'move') {
                cropperProfilUpdate.setDragMode('none');
                $(this).removeClass('active');
            } else {
                cropperProfilUpdate.setDragMode('move');
                $(this).addClass('active');
            }
        }
    });

    $('#btnResetUpdate').on('click', function() {
        if (cropperProfilUpdate) {
            cropperProfilUpdate.reset();
            $('#btnMoveUpdate').removeClass('active');
        }
    });

    $('.pas-foto-bg-btn').on('click', function() {
        const bg = $(this).data('bg');
        $('.pas-foto-bg-btn').removeClass('active');
        $(this).addClass('active');
        applyPasFotoBackground(bg);
    });

    $('#pasFotoCustomBgColor').on('change', function() {
        const customColor = $(this).val();
        $('.pas-foto-bg-btn').removeClass('active');
        applyPasFotoBackground(customColor);
    });

    let edgeSoftnessTimer = null;
    $('#sliderEdgeSoftness').on('input', function() {
        const val = parseFloat($(this).val());
        pasFotoState.edgeSoftness = val;
        $('#valEdgeSoftness').text(val.toFixed(1) + ' px');

        if (pasFotoState.bgColor !== 'original') {
            clearTimeout(edgeSoftnessTimer);
            edgeSoftnessTimer = setTimeout(function() {
                applyPasFotoBackground(pasFotoState.bgColor);
            }, 180);
        }
    });

    $('#sliderBrightness').on('input', function() {
        pasFotoState.brightness = parseInt($(this).val(), 10) || 100;
        $('#valBrightness').text(pasFotoState.brightness + '%');
        applyCropperFilterPreview();
    });

    $('#sliderContrast').on('input', function() {
        pasFotoState.contrast = parseInt($(this).val(), 10) || 100;
        $('#valContrast').text(pasFotoState.contrast + '%');
        applyCropperFilterPreview();
    });

    $('#sliderSaturate').on('input', function() {
        pasFotoState.saturate = parseInt($(this).val(), 10) || 100;
        $('#valSaturate').text(pasFotoState.saturate + '%');
        applyCropperFilterPreview();
    });

    $('#toggleSiluetWajah').on('change', function() {
        if (window.PasFotoEditor && typeof window.PasFotoEditor.injectCropGuide === 'function') {
            window.PasFotoEditor.injectCropGuide('#modalCropPhotoProfilUpdate', $(this).is(':checked'));
        }
    });

    if (window.PasFotoEditor && typeof window.PasFotoEditor.getSilhouetteSvg === 'function') {
        $('#kameraSiluetOverlay').html(window.PasFotoEditor.getSilhouetteSvg());
    }

    $('#toggleSiluetKamera').on('change', function() {
        $('#kameraSiluetOverlay').toggle($(this).is(':checked'));
    });

    $('#btnResetPasFotoFilter').on('click', function() {
        resetPasFotoControls(true);
    });

    $('#modalCropPhotoProfilUpdate').on('shown.bs.modal', function() {
        $('body').addClass('modal-open');
    });

    $('#modalCropPhotoProfilUpdate').on('hidden.bs.modal', function() {
        if (cropperProfilUpdate) {
            cropperProfilUpdate.destroy();
            cropperProfilUpdate = null;
        }
        if (window.PasFotoEditor && typeof window.PasFotoEditor.clearCache === 'function') {
            window.PasFotoEditor.clearCache();
        }
        resetPasFotoControls(false);
        $('#btnMoveUpdate').removeClass('active');
        $('#btnCropPhotoProfilUpdate').prop('disabled', false).html('<i class="fas fa-check mr-1"></i> Simpan Foto');
    });

    // Hover preview gambar besar (rasio 3x4) saat mouseover di kolom Foto
    const $photoHoverPreview = $(
        '<div id="santriPhotoHoverPreview" style="display:none; position:fixed; z-index:9999; pointer-events:none; background:#fff; padding:6px; border-radius:8px; box-shadow:0 8px 24px rgba(0,0,0,0.22); border:1px solid #dee2e6; text-align:center;">' +
            '<img id="santriHoverImg" src="" alt="" style="display:none; width:150px; height:200px; object-fit:cover; border-radius:6px;">' +
            '<div id="santriHoverAvatar" style="display:none; width:150px; height:200px; border-radius:6px; color:#fff; font-weight:700; font-size:48px; align-items:center; justify-content:center;"></div>' +
            '<div id="santriHoverNama" style="margin-top:5px; font-size:12px; font-weight:600; color:#333; max-width:150px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"></div>' +
        '</div>'
    ).appendTo('body');

    function positionPhotoHoverPreview(e) {
        const offset = 16;
        const previewW = $photoHoverPreview.outerWidth() || 164;
        const previewH = $photoHoverPreview.outerHeight() || 235;
        let left = e.clientX + offset;
        let top = e.clientY - Math.round(previewH / 2);

        if (left + previewW > window.innerWidth - 10) {
            left = e.clientX - previewW - offset;
        }
        if (top < 10) {
            top = 10;
        } else if (top + previewH > window.innerHeight - 10) {
            top = window.innerHeight - previewH - 10;
        }

        $photoHoverPreview.css({ left: left + 'px', top: top + 'px' });
    }

    $(document).on('mouseenter', '.santri-photo-cell', function(e) {
        const $el = $(this);
        const photoUrl = $el.data('photo-url') || '';
        const nama = $el.data('nama') || '-';
        const initials = $el.data('initials') || 'SN';
        const bg = $el.data('bg') || '#007bff';

        $('#santriHoverNama').text(nama);
        if (photoUrl) {
            $('#santriHoverImg').attr('src', photoUrl).show();
            $('#santriHoverAvatar').hide();
        } else {
            $('#santriHoverImg').hide().attr('src', '');
            $('#santriHoverAvatar').text(initials).css('background-color', bg).css('display', 'flex');
        }

        $photoHoverPreview.show();
        positionPhotoHoverPreview(e);
    }).on('mousemove', '.santri-photo-cell', function(e) {
        positionPhotoHoverPreview(e);
    }).on('mouseleave mousedown', '.santri-photo-cell', function() {
        $photoHoverPreview.hide();
    });
</script>
<?= $this->endSection(); ?>