<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href=<?php echo base_url('/') ?> class="brand-link">
        <?php
        // Ambil logo lembaga dari database
        $logoUrl = base_url('/template/backend/dist/img/AdminLTELogo.png'); // Default logo
        $namaTpq = 'FKPQ'; // Default nama

        $idTpq = session()->get('IdTpq');
        if (!empty($idTpq)) {
            $tpqModel = new \App\Models\TpqModel();
            $tpqData = $tpqModel->GetData($idTpq);

            if (!empty($tpqData) && !empty($tpqData[0]['LogoLembaga'])) {
                // Gunakan logo lembaga jika ada
                $logoUrl = base_url('uploads/logo/' . $tpqData[0]['LogoLembaga']);
            }

            // Ambil nama TPQ jika ada
            if (!empty($tpqData) && !empty($tpqData[0]['NamaTpq'])) {
                $namaTpq = $tpqData[0]['NamaTpq'];
            }
        }
        ?>
        <img src="<?= $logoUrl ?>" alt="Logo Lembaga"
            class="brand-image img-circle elevation-3"
            style="opacity: .8; object-fit: cover;"
            onerror="this.src='<?= base_url('/template/backend/dist/img/AdminLTELogo.png') ?>'">
        <span class="brand-text font-weight-light"><?= esc($namaTpq) ?></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image">
                <?php
                // Ambil foto profil user yang sedang login
                $userImage = null;
                $hasValidImage = false;

                if (function_exists('user') && user()) {
                    $userModel = new \App\Models\UserModel();
                    $userId = null;
                    if (function_exists('user_id')) {
                        $userId = user_id();
                    } else {
                        $userId = user()->id ?? null;
                    }
                    if ($userId) {
                        $userData = $userModel->getUser($userId);
                        $userImage = $userData['user_image'] ?? null;

                        // Cek apakah file benar-benar ada dan bukan default.svg
                        if (!empty($userImage) && $userImage !== 'default.svg') {
                            $imagePath = FCPATH . 'uploads/profil/user/' . $userImage;
                            if (file_exists($imagePath)) {
                                $hasValidImage = true;
                            }
                        }
                    }
                }
                ?>
                <?php if ($hasValidImage): ?>
                    <img src="<?= base_url('uploads/profil/user/' . $userImage) ?>"
                        class="img-circle elevation-2" alt="User Image"
                        style="width: 40px; height: 40px; object-fit: cover;"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <i class="fas fa-user-circle elevation-2"
                        style="display: none; font-size: 40px; color: #6c757d; width: 40px; height: 40px; line-height: 40px; text-align: center;"></i>
                <?php else: ?>
                    <i class="fas fa-user-circle elevation-2"
                        style="font-size: 40px; color: #6c757d; width: 40px; height: 40px; line-height: 40px; text-align: center;"></i>
                <?php endif; ?>
            </div>
            <div class="info">
                <?php if (in_groups('Juri')): ?>
                    <a href=<?php echo base_url('backend/munaqosah/input-nilai-juri') ?> class="d-block"><?= user()->username; ?></a>
                <?php elseif (in_groups('Panitia')): ?>
                    <a href=<?php echo base_url('backend/munaqosah/dashboard-munaqosah') ?> class="d-block"><?= user()->username; ?></a>
                <?php elseif (in_groups('PanitiaUndianPemenang')): ?>
                    <a href=<?php echo base_url('backend/luckydraw/dashboard/pemenang') ?> class="d-block"><?= user()->username; ?></a>
                <?php elseif (in_groups('PanitiaUndianVerifikasi')): ?>
                    <a href=<?php echo base_url('backend/luckydraw/dashboard/verifikasi') ?> class="d-block"><?= user()->username; ?></a>
                <?php else: ?>
                    <a href=<?php echo base_url('backend/pages/profil') ?> class="d-block"><?= user()->fullname; ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        // Ambil active_role dari session untuk menentukan menu yang ditampilkan
        $activeRole = session()->get('active_role');
        $availableRoles = session()->get('available_roles') ?? [];

        // Cek apakah sedang di halaman Munaqosah (untuk menyembunyikan menu operator)
        $currentUri = current_url(true);
        $uriString = uri_string();
        $request = \Config\Services::request();
        $dashboardParam = $request->getGet('dashboard');
        $isMunaqosahPage = (
            strpos($uriString, 'munaqosah') !== false ||
            strpos($currentUri->getPath(), 'munaqosah') !== false ||
            $dashboardParam === 'munaqosah'
        );

        // Cek apakah sedang di halaman Perlombaan (untuk menyembunyikan menu default)
        $isPerlombaanPage = (
            strpos($uriString, 'perlombaan') !== false ||
            strpos($currentUri->getPath(), 'perlombaan') !== false ||
            $dashboardParam === 'perlombaan'
        );

        // Cek apakah sedang di halaman MyAuth (untuk menyembunyikan menu lain)
        $isMyAuthPage = (
            strpos($uriString, 'backend/auth') !== false ||
            strpos($currentUri->getPath(), 'backend/auth') !== false ||
            $dashboardParam === 'myauth'
        );

        // Cek apakah sedang di halaman Sertifikasi
        $isSertifikasiPage = (
            strpos($uriString, 'sertifikasi') !== false ||
            strpos($currentUri->getPath(), 'sertifikasi') !== false ||
            $dashboardParam === 'sertifikasi'
        );

        // Cek apakah sedang di halaman Lucky Draw
        $isLuckydrawPage = (
            strpos($uriString, 'luckydraw') !== false ||
            strpos($currentUri->getPath(), 'luckydraw') !== false ||
            $dashboardParam === 'luckydraw' ||
            in_groups('PanitiaUndianPemenang') ||
            in_groups('PanitiaUndianVerifikasi')
        );

        // Cek apakah user memiliki peran operator
        $hasOperatorRole = ($activeRole === 'operator' || (empty($activeRole) && in_groups('Operator')));

        // Untuk Operator: menu default (Kelembagaan, Guru, Santri, dll) dan menu Munaqosah selalu muncul bersamaan
        // Dashboard utama adalah Default, tapi menu Munaqosah juga tersedia di sidebar
        $isActiveOperator = $hasOperatorRole && !$isMyAuthPage && !$isSertifikasiPage && !$isLuckydrawPage;

        // Cek apakah user memiliki peran guru (dari active_role atau available_roles)
        // Peran guru bisa dari: 'guru', 'wali_kelas', atau 'kepala_tpq' (kepala TPQ juga memiliki akses menu guru)
        $hasGuruRole = in_array('guru', $availableRoles) || in_groups('Guru');
        $isActiveGuru = (
            $activeRole === 'guru' ||
            $activeRole === 'wali_kelas' ||
            $activeRole === 'kepala_tpq' ||
            (empty($activeRole) && $hasGuruRole && !in_groups('Operator') && !in_groups('Sekretaris') && !in_groups('Sekretaris FKPQ'))
        );

        $isActiveKepalaTpq   = ($activeRole === 'kepala_tpq');
        $isSekretarisLembaga = ($activeRole === 'sekretaris_lembaga' || (empty($activeRole) && in_groups('Sekretaris') && !in_groups('Admin') && !in_groups('Operator')));
        $isSekretarisFkpq    = ($activeRole === 'sekretaris_fkpq' || (empty($activeRole) && in_groups('Sekretaris FKPQ') && !in_groups('Admin')));
        $isSekretaris        = ($isSekretarisLembaga || $isSekretarisFkpq);

        // Admin: semua menu modul tampil sekaligus (tanpa selector dashboard).
        // Peran lain dinonaktifkan agar tidak ada menu ganda.
        $isAdminMenu = in_groups('Admin') && !$isSekretaris;
        if ($isAdminMenu) {
            $hasOperatorRole   = false;
            $isActiveOperator  = false;
            $isActiveGuru      = false;
            $isActiveKepalaTpq = false;
        }

        // Atribut link utama modul: Admin klik label -> halaman dashboard modul, klik panah -> buka sub menu
        $dashLink = function (string $path, string $match) use ($isAdminMenu) {
            if (!$isAdminMenu) {
                return 'href="#"';
            }
            $url = base_url($path);
            return 'href="' . esc($url) . '" data-dash-url="' . esc($url) . '" data-dash-match="' . esc($match) . '"';
        };

        // Penampung HTML tiap blok menu, dirender sesuai urutan di akhir sidebar
        $sidebarMenus = [];
        ?>
        <?php if ($isActiveGuru || $isActiveOperator || $isSekretaris): ?>
            <?php
            // Cek dan set tahun ajaran jika belum ada di session
            $helpFunctionModel = new \App\Models\HelpFunctionModel();
            $idTahunAjaranList = session()->get('IdTahunAjaranList');
            $idTahunAjaran = session()->get('IdTahunAjaran');
            $tahunAjaranSaatIni = $helpFunctionModel->getTahunAjaranSaatIni();

            // Jika IdTahunAjaranList null atau kosong, set ke tahun ajaran saat ini
            if (empty($idTahunAjaranList) || !is_array($idTahunAjaranList)) {
                $idTahunAjaranList = [$tahunAjaranSaatIni];
                session()->set('IdTahunAjaranList', $idTahunAjaranList);
            }

            // Jika IdTahunAjaran null, set ke tahun ajaran saat ini
            if ($idTahunAjaran == null) {
                $idTahunAjaran = $tahunAjaranSaatIni;
                session()->set('IdTahunAjaran', $idTahunAjaran);
            }

            // Pastikan tahun ajaran saat ini ada di list
            if (!in_array($tahunAjaranSaatIni, $idTahunAjaranList)) {
                $idTahunAjaranList[] = $tahunAjaranSaatIni;
                session()->set('IdTahunAjaranList', $idTahunAjaranList);
            }
            ?>
            <div class="info">
                <select class="form-control" id="tahunAjaranSelect">
                    <?php foreach ($idTahunAjaranList as $ta): ?>
                        <option value="<?= $ta; ?>" <?= ($ta == $idTahunAjaran) ? 'selected' : ''; ?>>
                            <?= convertTahunAjaran($ta); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>


        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item">
                    <?php 
                    // Tentukan URL dashboard berdasarkan halaman yang aktif
                    $dashboardUrl = base_url('/');
                    if ($isAdminMenu) {
                        $dashboardUrl = base_url('backend/dashboard/admin');
                    } elseif ($isPerlombaanPage) {
                        $dashboardUrl = base_url('backend/perlombaan/dashboard');
                    } elseif ($isMunaqosahPage) {
                        $dashboardUrl = base_url('backend/munaqosah/dashboard-munaqosah');
                    } elseif ($isSertifikasiPage) {
                        $dashboardUrl = base_url('backend/sertifikasi/dashboard-admin');
                    } elseif ($isMyAuthPage) {
                        $dashboardUrl = base_url('backend/auth');
                    } elseif ($isLuckydrawPage) {
                        if (in_groups('PanitiaUndianPemenang')) {
                            $dashboardUrl = base_url('backend/luckydraw/dashboard/pemenang');
                        } elseif (in_groups('PanitiaUndianVerifikasi')) {
                            $dashboardUrl = base_url('backend/luckydraw/dashboard/verifikasi');
                        } else {
                            $dashboardUrl = base_url('backend/luckydraw/dashboard/admin');
                        }
                    }
                    ?>
                    <a href="<?php echo $dashboardUrl ?>" class="nav-link">
                        <i class="nav-icon 	fas fa-tachometer-alt"></i>
                        <p> Dashboard</p>
                    </a>
                </li>
                <?php ob_start(); ?>
                <!-- Jadwal Sholat & Al-Qur'an -->
                <?php if ($isAdminMenu): ?>
                    <li class="nav-item no-hover">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-mosque"></i>
                            <p>
                                Sholat & Al-Qur'an
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/jadwal-sholat') ?> class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Jadwal Sholat</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/surah') ?> class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Surah Al-Qur'an</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/ayah') ?> class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Cari Ayat</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/quran/search') ?> class="nav-link">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Pencarian Al-Qur'an</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['sholat'] = ob_get_clean(); ?>
                
                <?php ob_start(); ?>
                <!-- Start Menu Sertifikasi -->
                <?php if (!$isSekretaris && (in_groups('JuriSertifikasi') || in_groups('Admin') || in_groups('PanitiaSertifikasi')) && ($isSertifikasiPage || $isAdminMenu)): ?>
                    <!-- Sertifikasi -->
                    <li class="nav-item no-hover">
                        <a <?= $dashLink('backend/sertifikasi/dashboard-admin', '/backend/sertifikasi') ?> class="nav-link">
                            <i class="nav-icon fas fa-certificate"></i>
                            <p>
                                Sertifikasi
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <?php if (in_groups('JuriSertifikasi')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/dashboard') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Dashboard</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/inputNilaiSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Input Nilai Sertifikasi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/nilaiPesertaSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Nilai Peserta</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('PanitiaSertifikasi')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/dashboardPanitiaSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Dashboard</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/listPesertaSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>List Peserta Sertifikasi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/listNilaiSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>List Nilai Sertifikasi</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/listPesertaSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>List Peserta Sertifikasi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/listNilaiSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>List Nilai Sertifikasi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/sertifikasi/listJuriSertifikasi') ?> class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Data Juri Sertifikasi</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['sertifikasi'] = ob_get_clean(); ?>
                
                <?php ob_start(); ?>
                <!-- Start Menu Munaqosah -->
                <?php if ((in_groups('Admin') || in_groups('Juri') || in_groups('Panitia') || $hasOperatorRole || $isSekretaris) && ($isMunaqosahPage || $hasOperatorRole || $isSekretaris || $isAdminMenu)): ?>
                    <!-- Munaqosah -->
                    <li class="nav-item no-hover">
                        <a <?= $dashLink('backend/munaqosah/dashboard-munaqosah', '/backend/munaqosah') ?> class="nav-link">
                            <i class="nav-icon fas fa-graduation-cap"></i>
                            <p>
                                Munaqosah
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href="<?php echo base_url('backend/munaqosah/panduan') ?>" class="nav-link">
                                    <i class="fas fa-question-circle nav-icon text-warning"></i>
                                    <p>Panduan Penggunaan</p>
                                </a>
                            </li>
                            <?php if (in_groups('Juri')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/dashboard-munaqosah') ?> class="nav-link">
                                <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/input-nilai-juri') ?> class="nav-link">
                                        <i class="fas fa-edit nav-icon text-warning"></i>
                                        <p>Input Nilai Juri</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/data-nilai-juri') ?> class="nav-link">
                                        <i class="fas fa-database nav-icon text-warning"></i>
                                        <p>Data Nilai Juri</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/monitoring-antrian-peserta-ruangan-juri') ?> class="nav-link" target="_blank">
                                        <i class="fas fa-users nav-icon text-warning"></i>
                                        <p>Antrian Peserta</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/dashboard-monitoring') ?> class="nav-link">
                                        <i class="fas fa-desktop nav-icon text-warning"></i>
                                        <p>Dashboard Monitoring</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/dashboard-munaqosah') ?> class="nav-link">
                                        <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/kategori-materi') ?> class="nav-link">
                                        <i class="fas fa-layer-group nav-icon text-warning"></i>
                                        <p>Kategori Materi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/list-kategori-kesalahan') ?> class="nav-link">
                                        <i class="fas fa-exclamation-triangle nav-icon text-warning"></i>
                                        <p>Kategori Kesalahan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/grup-materi-ujian') ?> class="nav-link">
                                        <i class="fas fa-object-group nav-icon text-warning"></i>
                                        <p>Grup Materi Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/materi') ?> class="nav-link">
                                        <i class="fas fa-book-open nav-icon text-warning"></i>
                                        <p>Materi Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/bobot') ?> class="nav-link">
                                        <i class="fas fa-balance-scale nav-icon text-warning"></i>
                                        <p>Bobot Nilai</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/jadwal-peserta-ujian') ?> class="nav-link">
                                        <i class="fas fa-calendar-alt nav-icon text-warning"></i>
                                        <p>Jadwal Peserta Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/export-hasil-munaqosah') ?> class="nav-link">
                                        <i class="fas fa-file-export nav-icon text-warning"></i>
                                        <p>Export Hasil Munaqosah</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($hasOperatorRole): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/dashboard-munaqosah') ?> class="nav-link">
                                        <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/jadwal-peserta-ujian?type=pra-munaqosah') ?> class="nav-link">
                                        <i class="fas fa-calendar-check nav-icon text-warning"></i>
                                        <p>Jadwal Peserta Ujian</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || $hasOperatorRole): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/monitoring') ?> class="nav-link">
                                        <i class="fas fa-chart-bar nav-icon text-warning"></i>
                                        <p>Monitoring Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/monitoring-penilaian-juri-pasangan') ?> class="nav-link">
                                        <i class="fas fa-users-cog nav-icon text-warning"></i>
                                        <p>Cek Nilai Pasangan Juri</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/kelulusan') ?> class="nav-link">
                                        <i class="fas fa-graduation-cap nav-icon text-warning"></i>
                                        <p>Nilai Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/kelulusan-simple') ?> class="nav-link">
                                        <i class="fas fa-check-circle nav-icon text-warning"></i>
                                        <p>Kelulusan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#" class="nav-link">
                                        <i class="fas fa-chart-line nav-icon text-warning"></i>
                                        <p>
                                            Statistik Hasil
                                            <i class="right fas fa-angle-left"></i>
                                        </p>
                                    </a>
                                    <ul class="nav nav-treeview" style="display: none;">
                                        <li class="nav-item">
                                            <a href=<?php echo base_url('backend/munaqosah/statistik-hasil') ?> class="nav-link">
                                                <i class="fas fa-chart-bar nav-icon text-info"></i>
                                                <p>Statistik Nilai</p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href=<?php echo base_url('backend/munaqosah/statistik-catatan-juri') ?> class="nav-link">
                                                <i class="fas fa-clipboard-list nav-icon text-info"></i>
                                                <p>Analisis Catatan Juri</p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href=<?php echo base_url('backend/munaqosah/presentasi-hasil') ?> class="nav-link">
                                                <i class="fas fa-tv nav-icon text-info"></i>
                                                <p>Presentasi Hasil</p>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/list-konfigurasi-munaqosah') ?> class="nav-link">
                                        <i class="fas fa-cog nav-icon text-warning"></i>
                                        <p>Konfigurasi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/iklan') ?> class="nav-link">
                                        <i class="fas fa-images nav-icon text-warning"></i>
                                        <p>Kelola Iklan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/juri') ?> class="nav-link">
                                        <i class="fas fa-user-tie nav-icon text-warning"></i>
                                        <p>Data Juri dan Panitia</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/administrasi') ?> class="nav-link">
                                        <i class="fas fa-print nav-icon text-warning"></i>
                                        <p>Administrasi Ujian</p>
                                    </a>
                                </li>
                                <?php if (!in_groups('Juri')): ?>
                                    <li class="nav-item">
                                        <a href=<?php echo base_url('backend/munaqosah/peserta') ?> class="nav-link">
                                            <i class="fas fa-list-alt nav-icon text-warning"></i>
                                            <p>Daftar Peserta</p>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ((in_groups('Panitia') || $isSekretaris) && !in_groups('Juri')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/dashboard-munaqosah') ?> class="nav-link">
                                        <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/peserta?type=munaqosah&tpq=0') ?> class="nav-link">
                                        <i class="fas fa-users nav-icon text-warning"></i>
                                        <p>Daftar Peserta</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/registrasi-peserta?type=munaqosah&tpq=0') ?> class="nav-link">
                                        <i class="fas fa-id-card nav-icon text-warning"></i>
                                        <p>Aktivasi &amp; Kartu Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/jadwal-peserta-ujian?type=munaqosah&tpq=0') ?> class="nav-link">
                                        <i class="fas fa-calendar-alt nav-icon text-warning"></i>
                                        <p>Jadwal Peserta Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/antrian?type=munaqosah&tpq=0') ?> class="nav-link">
                                        <i class="fas fa-stream nav-icon text-warning"></i>
                                        <p>Antrian Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/dashboard-monitoring?type=munaqosah&tpq=0') ?> class="nav-link">
                                        <i class="fas fa-desktop nav-icon text-warning"></i>
                                        <p>Dashboard Monitoring</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/administrasi') ?> class="nav-link">
                                        <i class="fas fa-print nav-icon text-warning"></i>
                                        <p>Administrasi Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/monitoring?type=munaqosah&tpq=0') ?> class="nav-link">
                                        <i class="fas fa-chart-line nav-icon text-warning"></i>
                                        <p>Monitoring Munaqosah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/iklan') ?> class="nav-link">
                                        <i class="fas fa-images nav-icon text-warning"></i>
                                        <p>Kelola Iklan</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ((in_groups('Panitia') || in_groups('Admin') || $isActiveOperator || $isSekretaris) && !in_groups('Juri')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/registrasi-peserta') ?> class="nav-link">
                                        <i class="fas fa-id-card nav-icon text-warning"></i>
                                        <p>Aktivasi &amp; Kartu Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/munaqosah/antrian') ?> class="nav-link">
                                        <i class="fas fa-stream nav-icon text-warning"></i>
                                        <p>Antrian Ujian</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['munaqosah'] = ob_get_clean(); ?>

                <!-- Start Logic Access Ujian MDTA -->
                <?php
                $idTpqSession = session()->get('IdTpq');
                $isAdminUser  = in_groups('Admin') && (empty($idTpqSession) || (string)$idTpqSession === '0');

                // Cek presisi per IdTpq dari DB tanpa fallback default
                $hasMdaSetting = false;
                if (!empty($idTpqSession) && (string)$idTpqSession !== '0') {
                    $toolsModel    = new \App\Models\ToolsModel();
                    $hasMdaSetting = $toolsModel->getSettingAsBoolStrict((string)$idTpqSession, 'MDA_S1_ApakahMemilikiLembagaMDATA', false);
                }
                session()->set('MDA_S1_ApakahMemilikiLembagaMDATA', $hasMdaSetting);

                $canAccessUjianMdta = $isAdminUser || (!empty($idTpqSession) && (string)$idTpqSession !== '0' && $hasMdaSetting);
                ?>




                <?php ob_start(); ?>
                <!-- Start Menu Perlombaan -->
                <?php 
                // Cek apakah user adalah Juri Lomba
                $isJuriLomba = in_groups('JuriLomba');
                ?>
                <?php if (!$isSekretaris && (($isPerlombaanPage && (in_groups('Admin') || in_groups('Operator'))) || $isAdminMenu || $isJuriLomba)): ?>
                    <!-- Perlombaan -->
                    <li class="nav-item no-hover">
                        <a <?= $dashLink('backend/perlombaan/dashboard', '/backend/perlombaan') ?> class="nav-link">
                            <i class="nav-icon fas fa-trophy"></i>
                            <p>
                                Perlombaan
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/panduan') ?>" class="nav-link">
                                        <i class="fas fa-question-circle nav-icon text-warning"></i>
                                        <p>Panduan Penggunaan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/dashboard') ?>" class="nav-link">
                                        <i class="fas fa-chart-line nav-icon text-warning"></i>
                                        <p>Dashboard Perlombaan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan') ?>" class="nav-link">
                                        <i class="fas fa-list nav-icon text-warning"></i>
                                        <p>Daftar Lomba</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/setJuri') ?>" class="nav-link">
                                        <i class="fas fa-user-cog nav-icon text-warning"></i>
                                        <p>Setting Juri</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/template-sertifikat') ?>" class="nav-link">
                                        <i class="fas fa-certificate nav-icon text-warning"></i>
                                        <p>Template Sertifikat</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/peringkat') ?>" class="nav-link">
                                        <i class="fas fa-medal nav-icon text-warning"></i>
                                        <p>Peringkat</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Operator') || in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/pendaftaran') ?>" class="nav-link">
                                        <i class="fas fa-user-plus nav-icon text-warning"></i>
                                        <p>Pendaftaran Peserta</p>
                                    </a>
                                </li>

                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/pengundian') ?>" class="nav-link">
                                        <i class="fas fa-random nav-icon text-warning"></i>
                                        <p>Pengundian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/monitorNilai') ?>" class="nav-link">
                                        <i class="fas fa-chart-bar nav-icon text-warning"></i>
                                        <p>Monitor Nilai</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($isJuriLomba): ?>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/dashboardLombaJuri') ?>" class="nav-link">
                                        <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Juri</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/inputNilaiJuri') ?>" class="nav-link">
                                        <i class="fas fa-edit nav-icon text-warning"></i>
                                        <p>Input Nilai</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?php echo base_url('backend/perlombaan/dataNilaiJuri') ?>" class="nav-link">
                                        <i class="fas fa-database nav-icon text-warning"></i>
                                        <p>Data Nilai</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['perlombaan'] = ob_get_clean(); ?>



                <?php ob_start(); ?>
                <!-- Start Menu Kelembagaan, Data Guru, Data Santri, Raport, Extra -->
                <?php if ($isAdminMenu || $isActiveOperator || $isActiveKepalaTpq || $isSekretaris): ?>
                    <?php if (!$isSekretaris): ?>
                    <!--  Kelembagaan -->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-building"></i>
                            <p>
                                Kelembagaan
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;"> <!-- none; or block -->
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/tpq/show') ?> class="nav-link">
                                        <i class="fas fa-mosque nav-icon text-warning"></i>
                                        <p> List TPQ</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/mda/show') ?> class="nav-link">
                                        <i class="fas fa-school nav-icon text-warning"></i>
                                        <p> List MDA</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/fkpq/show') ?> class="nav-link">
                                        <i class="fas fa-users-cog nav-icon text-warning"></i>
                                        <p> List FKPQ</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/fkdt/show') ?> class="nav-link">
                                        <i class="fas fa-hands-helping nav-icon text-warning"></i>
                                        <p> List FKDT</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if ($isActiveOperator): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/tpq/profilLembaga') ?> class="nav-link">
                                        <i class="fas fa-id-card nav-icon text-warning"></i>
                                        <p>Profil Lembaga</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/strukturlembaga') ?> class="nav-link">
                                        <i class="fas fa-sitemap nav-icon text-warning"></i>
                                        <p>Struktur Lembaga</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/tpq/showSaranaLembaga') ?> class="nav-link">
                                        <i class="fas fa-warehouse nav-icon text-warning"></i>
                                        <p>Sarana Lembaga</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>
                    <!--  Data Guru -->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon 	fas fa-user"></i>
                            <p> Guru
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;"> <!-- none; or block -->
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/guru/show') ?> class="nav-link">
                                    <i class="fas fa-chalkboard-teacher nav-icon text-warning"></i>
                                    <p>Daftar Guru</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/insentif') ?> class="nav-link">
                                        <i class="fas fa-money-bill-wave nav-icon text-warning"></i>
                                        <p>Peserta Insentif</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/insentif/pembagian') ?> class="nav-link">
                                        <i class="fas fa-calculator nav-icon text-success"></i>
                                        <p>Pembagian &amp; Kuota</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/guru/showBerkasLampiran') ?> class="nav-link">
                                    <i class="fas fa-folder-open nav-icon text-warning"></i>
                                    <p>Berkas Lampiran</p>
                                </a>
                            </li>
                            <?php if (in_groups(['Admin', 'Kepala Sekolah']) || $isActiveOperator || $isActiveKepalaTpq || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/guru/validasiDataGuru') ?> class="nav-link">
                                        <i class="fas fa-user-check nav-icon text-warning"></i>
                                        <p>Validasi Data Guru</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/guru/validasiMandiriAdmin') ?> class="nav-link">
                                        <i class="fas fa-sliders-h nav-icon text-info"></i>
                                        <p>Validasi Publik</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/kegiatan-absensi') ?> class="nav-link">
                                    <i class="fas fa-calendar-check nav-icon text-warning"></i>
                                    <p>Absensi Guru</p>
                                </a>
                            </li>
                            <?php if (in_groups(['Admin', 'Kepala Sekolah']) || $isActiveOperator || $isActiveKepalaTpq || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/guru/statistik-presensi') ?> class="nav-link">
                                        <i class="fas fa-map-marked-alt nav-icon text-warning"></i>
                                        <p>Statistik Presensi</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || $isActiveOperator || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/guruKelas/show') ?> class="nav-link">
                                        <i class="fas fa-cogs nav-icon text-warning"></i>
                                        <p>Setting Guru Kelas</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <!--  Data Santri -->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon 	fas fa-user-gear"></i>
                            <p>
                                Santri
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;"> <!-- none; or block -->
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/createEmisStep') ?> class="nav-link">
                                    <i class="fas fa-user-plus nav-icon text-warning"></i>
                                    <p>Santri Baru</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin') || $isActiveOperator || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/kelas/showSantriKelasBaru') ?> class="nav-link">
                                        <i class="fas fa-clipboard-check nav-icon text-warning"></i>
                                        <p>Registrasi Santri Baru</p>
                                    </a>
                            </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || $isActiveOperator || $isSekretaris): ?>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/verifikasiDataSantri') ?> class="nav-link">
                                    <i class="fas fa-check-double nav-icon text-warning"></i>
                                    <p>Verifikasi Data Santri</p>
                                </a>
                            </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/showAturSantriBaru') ?> class="nav-link">
                                    <i class="fas fa-user-edit nav-icon text-warning"></i>
                                    <p>Ubah Santri</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/dashboardEmis') ?> class="nav-link">
                                    <i class="fas fa-file-alt nav-icon text-warning"></i>
                                    <p>Data EMIS</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/showSantriBaruPerkelasTpq') ?> class="nav-link">
                                    <i class="fas fa-users nav-icon text-warning"></i>
                                    <p>Santri Per Kelas</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/statistikAbsensi') ?> class="nav-link">
                                    <i class="fas fa-chart-line nav-icon text-warning"></i>
                                    <p>Statistik Presensi</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin') || $isActiveOperator || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/absensi/ubahAbsensi') ?> class="nav-link">
                                        <i class="fas fa-calendar-times nav-icon text-warning"></i>
                                        <p>Ubah / Batal Absensi</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || $isActiveOperator || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/kelas/showListSantriPerKelas') ?> class="nav-link">
                                        <i class="fas fa-level-up-alt nav-icon text-warning"></i>
                                        <p>Kenaikan Kelas</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || $isActiveOperator || $isSekretaris): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/absensi/link') ?> class="nav-link">
                                        <i class="fas fa-link nav-icon text-warning"></i>
                                        <p>Link Absensi Public</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <!-- Menu Ujian MDTA (UMBK) -->
                    <?php if (!$isSekretaris && !empty($canAccessUjianMdta) && (in_groups('Admin') || $hasOperatorRole || $isActiveGuru) && ($isAdminMenu || (!$isMyAuthPage && !$isSertifikasiPage && !$isLuckydrawPage && !$isPerlombaanPage))): ?>
                        <li class="nav-item <?= ($menu_open ?? '') == 'ujian-mdta' ? 'menu-open' : '' ?>">
                            <a href="#" class="nav-link <?= ($menu_open ?? '') == 'ujian-mdta' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-laptop-code"></i>
                                <p>
                                    Ujian MDTA
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview" style="display: <?= ($menu_open ?? '') == 'ujian-mdta' ? 'block' : 'none' ?>;">
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-dashboard' ? 'active' : '' ?>">
                                        <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/paket') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-paket' ? 'active' : '' ?>">
                                        <i class="fas fa-layer-group nav-icon text-warning"></i>
                                        <p>Paket & Bank Soal</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/jadwal') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-jadwal' ? 'active' : '' ?>">
                                        <i class="fas fa-calendar-alt nav-icon text-warning"></i>
                                        <p>Jadwal Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/laporan-hasil') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-laporan' ? 'active' : '' ?>">
                                        <i class="fas fa-file-invoice nav-icon text-warning"></i>
                                        <p>Laporan Hasil Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/buku-nilai') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-buku-nilai' ? 'active' : '' ?>">
                                        <i class="fas fa-book-open nav-icon text-warning"></i>
                                        <p>Buku Nilai (Leger)</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <!--  Raport Santri-->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-book"></i>
                            <p>
                                Nilai Raport
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;"> <!-- none; or block -->
                            <li class="nav-item">
                                <a href="<?= base_url('backend/nilai/showDetailNilaiSantriPerKelas') ?>" class="nav-link">
                                    <i class="fas fa-list-ol nav-icon text-warning"></i>
                                    <p>Detail Nilai</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/nilai/showRanking') ?>" class="nav-link">
                                    <i class="fas fa-sort-numeric-down nav-icon text-warning"></i>
                                    <p>Rangking</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin') || $isActiveOperator): ?>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/tools/pengaturan-rangking') ?>" class="nav-link">
                                        <i class="fas fa-trophy nav-icon text-warning"></i>
                                        <p>Pengaturan Rangking</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/rapor/index') ?> class="nav-link">
                                    <i class="fas fa-file-invoice nav-icon text-warning"></i>
                                    <p>Cetak Rapor</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/rapor/serah-terima') ?> class="nav-link">
                                    <i class="fas fa-handshake nav-icon text-warning"></i>
                                    <p>Serah Terima</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/showProfilSantri') ?> class="nav-link">
                                    <i class="fas fa-address-card nav-icon text-warning"></i>
                                    <p>Cetak Profil</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/showNamePlate') ?> class="nav-link">
                                    <i class="fas fa-id-badge nav-icon text-warning"></i>
                                    <p>Cetak Name Plate</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/rapor/kriteriaCatatanRapor') ?> class="nav-link">
                                    <i class="fas fa-clipboard nav-icon text-warning"></i>
                                    <p>Kriteria Catatan</p>
                                </a>
                            </li>
                            <?php
                            // Cek apakah setting MappingWaliKelas aktif
                            // Menu ini muncul untuk:
                            // 1. Admin atau Operator (muncul jika setting aktif)
                            // 2. Guru/Wali Kelas (hanya muncul jika setting aktif DAN user adalah Wali Kelas)
                            $toolsModel = new \App\Models\ToolsModel();
                            $idTpq = session()->get('IdTpq');
                            $idGuru = session()->get('IdGuru');
                            $mappingEnabled = false;
                            $isWaliKelas = false;
                            $showMappingMenu = false;

                            // Cek apakah user adalah Admin, Operator, atau Sekretaris
                            $isAdmin = in_groups('Admin');
                            $isOperator = in_groups('Operator');

                            // Untuk Admin, Operator, atau Sekretaris, cek setting dan tampilkan menu jika aktif
                            if (($isAdmin || $isOperator || $isSekretaris) && !empty($idTpq)) {
                                $mappingEnabled = $toolsModel->getSetting($idTpq, 'MappingWaliKelas');
                                if ($mappingEnabled) {
                                    $showMappingMenu = true;
                                }
                            }
                            // Jika bukan Admin/Operator, cek apakah user adalah Wali Kelas
                            elseif (!empty($idGuru) && !empty($idTpq)) {
                                $mappingEnabled = $toolsModel->getSetting($idTpq, 'MappingWaliKelas');

                                if ($mappingEnabled) {
                                    $helpFunctionModel = new \App\Models\HelpFunctionModel();
                                    $idTahunAjaran = session()->get('IdTahunAjaran');
                                    if (empty($idTahunAjaran)) {
                                        $idTahunAjaran = $helpFunctionModel->getTahunAjaranSaatIni();
                                    }

                                    // Cek apakah user adalah Wali Kelas
                                    $guruKelasData = $helpFunctionModel->getDataGuruKelas(
                                        IdGuru: $idGuru,
                                        IdTpq: $idTpq,
                                        IdTahunAjaran: $idTahunAjaran
                                    );

                                    foreach ($guruKelasData as $gk) {
                                        $gkArray = is_object($gk) ? (array)$gk : $gk;
                                        if (($gkArray['NamaJabatan'] ?? '') === 'Wali Kelas') {
                                            $isWaliKelas = true;
                                            break;
                                        }
                                    }

                                    if ($isWaliKelas) {
                                        $showMappingMenu = true;
                                    }
                                }
                            }
                            ?>
                            <?php if ($showMappingMenu): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/rapor/settingMappingWaliKelas') ?> class="nav-link">
                                        <i class="fas fa-user-friends nav-icon text-warning"></i>
                                        <p>Mapping Wali Kelas</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>

                    </li>
                    <?php if (in_groups('Admin') || $isActiveOperator || $isActiveKepalaTpq): ?>
                        <!-- Penghargaan -->
                        <li class="nav-item no-hover">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-award"></i>
                                <p>
                                    Penghargaan
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview" style="display: none;">
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/dashboard') ?>" class="nav-link">
                                        <i class="fas fa-tachometer-alt nav-icon text-info"></i>
                                        <p>Dashboard</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/jenis') ?>" class="nav-link">
                                        <i class="fas fa-tags nav-icon text-info"></i>
                                        <p>Jenis Penghargaan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/kriteria') ?>" class="nav-link">
                                        <i class="fas fa-sliders-h nav-icon text-info"></i>
                                        <p>Kriteria & Threshold</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/jenjang') ?>" class="nav-link">
                                        <i class="fas fa-layer-group nav-icon text-info"></i>
                                        <p>Jenjang Kelas</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/ttd-config') ?>" class="nav-link">
                                        <i class="fas fa-signature nav-icon text-info"></i>
                                        <p>Setting TTD</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/template') ?>" class="nav-link">
                                        <i class="fas fa-palette nav-icon text-info"></i>
                                        <p>Template Desain</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/generate') ?>" class="nav-link">
                                        <i class="fas fa-magic nav-icon text-success"></i>
                                        <p>Generate Penghargaan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/sertifikat') ?>" class="nav-link">
                                        <i class="fas fa-certificate nav-icon text-success"></i>
                                        <p>Daftar Sertifikat</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/laporan') ?>" class="nav-link">
                                        <i class="fas fa-chart-pie nav-icon text-info"></i>
                                        <p>Laporan & Rekap</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/setting') ?>" class="nav-link">
                                        <i class="fas fa-cog nav-icon text-secondary"></i>
                                        <p>Setting Global</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if (!$isSekretaris): ?>
                    <!-- Extra -->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-cogs"></i>
                            <p>
                                Extra
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;"> <!-- none; or block -->
                            <li class="=nav-item">
                                <a href=<?php echo base_url('backend/extra/showDownload') ?> class="nav-link">
                                    <i class="fas fa-download nav-icon text-warning"></i>
                                    <p>Download</p>
                                </a>
                            </li>
                            <li class="=nav-item">
                                <a href=<?php echo base_url('backend/extra/showArtikel') ?> class="nav-link">
                                    <i class="fas fa-newspaper nav-icon text-warning"></i>
                                    <p>Artikel</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/qr/index') ?> class="nav-link">
                                    <i class="fas fa-qrcode nav-icon text-warning"></i>
                                    <p>QR</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin') || in_groups('Operator')): ?>
                                <li class="nav-item">
                                    <a href="#" class="nav-link">
                                        <i class="fas fa-book nav-icon text-warning"></i>
                                        <p>
                                            Dokumentasi
                                            <i class="right fas fa-angle-left"></i>
                                        </p>
                                    </a>
                                    <ul class="nav nav-treeview" style="display: none;">
                                        <li class="nav-item">
                                            <a href="#" class="nav-link">
                                                <i class="far fa-circle nav-icon"></i>
                                                <p>
                                                    Data Santri
                                                    <i class="right fas fa-angle-left"></i>
                                                </p>
                                            </a>
                                            <ul class="nav nav-treeview" style="display: none;">
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/santri-verifikasi') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Verifikasi Data</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/santri-naik-kelas') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Naik Kelas</p>
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li class="nav-item">
                                            <a href="#" class="nav-link">
                                                <i class="far fa-circle nav-icon"></i>
                                                <p>
                                                    Guru
                                                    <i class="right fas fa-angle-left"></i>
                                                </p>
                                            </a>
                                            <ul class="nav nav-treeview" style="display: none;">
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/guru-berkas-lampiran') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Berkas Lampiran</p>
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li class="nav-item">
                                            <a href="#" class="nav-link">
                                                <i class="far fa-circle nav-icon"></i>
                                                <p>
                                                    Absensi
                                                    <i class="right fas fa-angle-left"></i>
                                                </p>
                                            </a>
                                            <ul class="nav nav-treeview" style="display: none;">
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/absensi-guru') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Proses Absensi Guru</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/membuat-absensi') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Proses Membuat Absensi</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/absensi-santri-public') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Proses Absensi Santri</p>
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li class="nav-item">
                                            <a href="#" class="nav-link">
                                                <i class="far fa-circle nav-icon"></i>
                                                <p>
                                                    Perlombaan
                                                    <i class="right fas fa-angle-left"></i>
                                                </p>
                                            </a>
                                            <ul class="nav nav-treeview" style="display: none;">
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/perlombaan') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Alur Utama</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/perlombaan/setup') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Setup</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/perlombaan/pelaksanaan') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Pelaksanaan</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/perlombaan/juri') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Halaman Juri</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/perlombaan/sertifikat') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Sertifikat</p>
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li class="nav-item">
                                            <a href="#" class="nav-link">
                                                <i class="far fa-circle nav-icon"></i>
                                                <p>
                                                    Munaqosah
                                                    <i class="right fas fa-angle-left"></i>
                                                </p>
                                            </a>
                                            <ul class="nav nav-treeview" style="display: none;">
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/munaqosah') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Alur Utama</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/munaqosah/setup') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Setup</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/munaqosah/registrasi') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Registrasi & Antrian</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/munaqosah/penilaian') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Penilaian</p>
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a href="<?= base_url('backend/dokumentasi/munaqosah/kelulusan-public') ?>" class="nav-link">
                                                        <i class="far fa-dot-circle nav-icon"></i>
                                                        <p>Cek Kelulusan</p>
                                                    </a>
                                                </li>
                                            </ul>
                                        </li>
                                        <li class="nav-item">
                                            <a href="<?= base_url('backend/dokumentasi/luckydraw') ?>" class="nav-link <?= (isset($menu_active) && $menu_active == 'luckydraw-doc') ? 'active' : ''; ?>">
                                                <i class="far fa-circle nav-icon text-warning"></i>
                                                <p>Lucky Draw</p>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>
                <?php endif; ?>
                <?php $sidebarMenus['kelembagaan'] = ob_get_clean(); ?>

                <?php ob_start(); ?>
                <!-- Start Menu Administrasi Surat -->
                <?php 
                $showAdministrasiMenu = $isAdminMenu || (in_groups('Admin') || $isActiveOperator || $isActiveKepalaTpq || $isSekretaris)
                    && !$isMyAuthPage && !$isSertifikasiPage 
                    && !$isMunaqosahPage && !$isPerlombaanPage && !$isLuckydrawPage;
                ?>
                <?php if ($showAdministrasiMenu): ?>
                    <li class="nav-item no-hover">
                        <a <?= $dashLink('backend/administrasi', '/backend/administrasi') ?> class="nav-link">
                            <i class="nav-icon fas fa-envelope-open-text"></i>
                            <p>
                                Administrasi Surat
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi') ?>" class="nav-link">
                                    <i class="fas fa-tachometer-alt nav-icon text-primary"></i>
                                    <p>Dashboard Surat</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/surat-keluar/buat') ?>" class="nav-link">
                                    <i class="fas fa-paper-plane nav-icon text-warning"></i>
                                    <p>Buat Surat Keluar</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/surat-keluar') ?>" class="nav-link">
                                    <i class="fas fa-archive nav-icon text-success"></i>
                                    <p>Arsip Surat Keluar</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/surat-masuk') ?>" class="nav-link">
                                    <i class="fas fa-inbox nav-icon text-info"></i>
                                    <p>Surat Masuk & Disposisi</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/laporan') ?>" class="nav-link">
                                    <i class="fas fa-file-excel nav-icon text-success"></i>
                                    <p>Laporan & Rekap</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/template') ?>" class="nav-link">
                                    <i class="fas fa-file-invoice nav-icon text-primary"></i>
                                    <p>Template Surat</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/tujuan') ?>" class="nav-link">
                                    <i class="fas fa-address-book nav-icon text-success"></i>
                                    <p>Database Tujuan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/administrasi/kop-custom') ?>" class="nav-link">
                                    <i class="fas fa-stamp nav-icon text-info"></i>
                                    <p>Kop Kepanitiaan</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/administrasi/kategori') ?>" class="nav-link">
                                        <i class="fas fa-tags nav-icon text-secondary"></i>
                                        <p>Kategori Surat</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/administrasi/penomoran') ?>" class="nav-link">
                                        <i class="fas fa-sort-numeric-down nav-icon text-warning"></i>
                                        <p>Format Penomoran</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['surat'] = ob_get_clean(); ?>

                <?php ob_start(); ?>
                <!-- Start Menu Survey -->
                <?php 
                // Survey tersedia untuk Admin DAN Operator (Bukan Sekretaris)
                $showSurveyMenu = $isAdminMenu || !$isSekretaris && (in_groups('Admin') || $isActiveOperator) 
                    && !$isMyAuthPage && !$isSertifikasiPage 
                    && !$isMunaqosahPage && !$isPerlombaanPage && !$isLuckydrawPage;
                ?>
                <?php if ($showSurveyMenu): ?>
                    <li class="nav-item no-hover">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-poll"></i>
                            <p>
                                Survey
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href="<?= base_url('backend/survey') ?>" class="nav-link">
                                    <i class="fas fa-list nav-icon text-info"></i>
                                    <p>Daftar Survey</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/survey/create') ?>" class="nav-link">
                                    <i class="fas fa-plus-circle nav-icon text-info"></i>
                                    <p>Buat Survey Baru</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['survey'] = ob_get_clean(); ?>

                <?php ob_start(); ?>
                <!-- Start Menu MyAuth -->
                <?php if ($isAdminMenu): ?>
                    <!--  MyAuth Management -->
                    <li class="nav-item no-hover">
                        <a <?= $dashLink('backend/auth', '/backend/auth') ?> class="nav-link">
                            <i class="nav-icon fas fa-shield-alt"></i>
                            <p>
                                MyAuth
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth') ?> class="nav-link">
                                    <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                    <p>Dashboard</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth/users') ?> class="nav-link">
                                    <i class="fas fa-users nav-icon text-warning"></i>
                                    <p>Manajemen User</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth/groups') ?> class="nav-link">
                                    <i class="fas fa-layer-group nav-icon text-warning"></i>
                                    <p>Manajemen Group</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth/permissions') ?> class="nav-link">
                                    <i class="fas fa-key nav-icon text-warning"></i>
                                    <p>Manajemen Permission</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth/loginAttempts') ?> class="nav-link">
                                    <i class="fas fa-history nav-icon text-warning"></i>
                                    <p>Riwayat Login</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth/passwordResets') ?> class="nav-link">
                                    <i class="fas fa-unlock-alt nav-icon text-warning"></i>
                                    <p>Token Reset Password</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/auth/onlineUsers') ?> class="nav-link">
                                    <i class="fas fa-user-clock nav-icon text-warning"></i>
                                    <p>User Online</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php $sidebarMenus['myauth'] = ob_get_clean(); ?>

                <?php ob_start(); ?>
                <!-- TV Digital Menu -->
                <?php if (!$isSekretaris && ($isAdminMenu || $isActiveOperator)): ?>
                    <li class="nav-item <?= ($menu_open ?? '') == 'tv-digital' ? 'menu-open' : '' ?>">
                        <a href="#" class="nav-link <?= ($menu_open ?? '') == 'tv-digital' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-tv"></i>
                            <p>
                                TV Digital
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: <?= ($menu_open ?? '') == 'tv-digital' ? 'block' : 'none' ?>;">
                            <li class="nav-item">
                                <a href="<?= base_url('backend/tv-digital') ?>" class="nav-link <?= ($menu_active ?? '') == 'tv-digital-pengaturan' ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Pengaturan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/tv-digital/galeri') ?>" class="nav-link <?= ($menu_active ?? '') == 'tv-digital-galeri' ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Galeri Kegiatan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/tv-digital/agenda') ?>" class="nav-link <?= ($menu_active ?? '') == 'tv-digital-agenda' ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Agenda</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php $sidebarMenus['tv'] = ob_get_clean(); ob_start(); ?>
                <!-- Start Menu Setting -->
                <?php if (!$isSekretaris && ($isAdminMenu || $isActiveOperator)): ?>
                    <!--  General Setting -->
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-tools"></i>
                            <p>
                                Setting
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;"> <!-- none; or block -->
                            <li class="=nav-item">
                                <a href=<?php echo base_url('backend/materiPelajaran/showMateriPelajaran') ?> class="nav-link">
                                    <i class="fas fa-book nav-icon text-warning"></i>
                                    <p>Daftar Materi</p>
                                </a>
                            </li>
                            <li class="=nav-item">
                                <a href=<?php echo base_url('backend/kelasMateriPelajaran/showMateriKelas') ?> class="nav-link">
                                    <i class="fas fa-chalkboard nav-icon text-warning"></i>
                                    <p>Materi Kelas</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/user/index') ?> class="nav-link">
                                    <i class="fas fa-user-cog nav-icon text-warning"></i>
                                    <p>Daftar Akun</p>
                                </a>
                            </li>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/user/authGroup') ?> class="nav-link">
                                        <i class="fas fa-users-cog nav-icon text-warning"></i>
                                        <p>Auth Group</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/tools/index') ?> class="nav-link">
                                        <i class="fas fa-sliders-h nav-icon text-warning"></i>
                                        <p>Pengaturan Umum</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/tools/pengaturan-haskey') ?> class="nav-link">
                                        <i class="fas fa-key nav-icon text-warning"></i>
                                        <p>HashKey Munaqosah</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin') || $isActiveOperator): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/raporGroupKategori/index') ?> class="nav-link">
                                        <i class="fas fa-tags nav-icon text-warning"></i>
                                        <p>Nama Group</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/nilai/resetNilaiIndex') ?> class="nav-link">
                                        <i class="fas fa-undo nav-icon text-warning"></i>
                                        <p>Reset Nilai</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/logviewer') ?> class="nav-link">
                                        <i class="fas fa-file-alt nav-icon text-warning"></i>
                                        <p>Log Viewer</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/kelas/showCheckDuplikasiKelasSantri') ?> class="nav-link">
                                        <i class="fas fa-broom nav-icon text-warning"></i>
                                        <p>Normalisasi Data</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>

                <?php $sidebarMenus['setting'] = ob_get_clean(); ob_start(); ?>
                <!-- Kesiswaan Untuk Login Guru-->
                <?php if (!$isSekretaris && $isActiveGuru && !$isMyAuthPage && !$isSertifikasiPage && !$isMunaqosahPage && !$isPerlombaanPage && !$isActiveKepalaTpq): ?>
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-users"></i>
                            <p>
                                Kesiswaan
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/createEmisStep') ?> class="nav-link">
                                    <i class="fas fa-user-plus nav-icon text-warning"></i>
                                    <p>Input Data Santri</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/showProfilSantri') ?> class="nav-link">
                                    <i class="fas fa-id-card nav-icon text-warning"></i>
                                    <p>Profil Data Santri</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <!-- Absensi -->
                    <li class="nav-item no-hover">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-file-signature"></i>
                            <p>
                                Absensi
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/absensi/index') ?> class="nav-link">
                                    <i class="fas fa-check-double nav-icon text-warning"></i>
                                    <p>Kehadiran</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/absensi/ubahAbsensi') ?> class="nav-link">
                                    <i class="fas fa-edit nav-icon text-warning"></i>
                                    <p>Ubah Absensi</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/santri/statistikAbsensi') ?> class="nav-link">
                                    <i class="fas fa-chart-pie nav-icon text-warning"></i>
                                    <p>Statistik</p>
                                </a>
                            </li>
                            </li>
                        </ul>
                    </li>
                    <!-- Keuangan -->
                    <li class="nav-item no-hover">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>
                                Keuangan
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/tabungan/showPerkelas') ?> class="nav-link">
                                    <i class="fas fa-piggy-bank nav-icon text-warning"></i>
                                    <p>Tabungan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href=<?php echo base_url('backend/iuranBulanan/showPerKelas') ?> class="nav-link">
                                    <i class="fas fa-money-check-alt nav-icon text-warning"></i>
                                    <p>Iuran Bulanan</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <!-- Penilaian -->
                    <?php if ($isActiveGuru || $isActiveOperator || in_groups('Operator')): ?>
                        <li class="nav-item no-hover">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fas fa-award"></i>
                                <p>
                                    Penilaian
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview" style="display: none;">
                                <?php
                                $IdGuru = session()->get('IdGuru');
                                $encrypter = \Config\Services::encrypter();
                                $encryptedIdGuru = null;
                                if ($IdGuru)
                                    $encryptedIdGuru = bin2hex($encrypter->encrypt($IdGuru));; ?>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/prestasi/showPerKelas') ?> class="nav-link">
                                        <i class="fas fa-star nav-icon text-warning"></i>
                                        <p>Prestasi</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/nilai/showSantriPerKelas') ?>" class="nav-link">
                                        <i class="fas fa-pen nav-icon text-warning"></i>
                                        <p>Input Nilai</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/nilai/showDetailNilaiSantriPerKelas') ?>" class="nav-link">
                                        <i class="fas fa-list-ol nav-icon text-warning"></i>
                                        <p>Detail Nilai</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/nilai/showRanking') ?>" class="nav-link">
                                        <i class="fas fa-sort-numeric-down nav-icon text-warning"></i>
                                        <p>Rangking Kelas</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/tools/pengaturan-rangking') ?>" class="nav-link">
                                        <i class="fas fa-trophy nav-icon text-warning"></i>
                                        <p>Pengaturan Rangking</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#" class="nav-link no-hover">
                                        <i class="fas fa-file-invoice nav-icon text-warning"></i>
                                        <p>Rapor
                                            <i class="right fas fa-angle-left"></i>
                                        </p>
                                    </a>
                                    <ul class="nav nav-treeview" style="display: none;">
                                        <li class="nav-item">
                                            <a href=<?php echo base_url('backend/rapor/index') ?> class="nav-link">
                                                <i class="fas fa-print nav-icon text-warning"></i>
                                                <p>Cetak Nilai</p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href=<?php echo base_url('backend/santri/showProfilSantri') ?> class="nav-link">
                                                <i class="fas fa-address-card nav-icon text-warning"></i>
                                                <p>Cetak Profil Rapor</p>
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a href=<?php echo base_url('backend/santri/showNamePlate') ?> class="nav-link">
                                                <i class="fas fa-id-badge nav-icon text-warning"></i>
                                                <p>Cetak Name Plate</p>
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/rapor/serah-terima') ?> class="nav-link">
                                        <i class="fas fa-handshake nav-icon text-warning"></i>
                                        <p>Serah Terima</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href=<?php echo base_url('backend/rapor/kriteriaCatatanRapor') ?> class="nav-link">
                                        <i class="fas fa-clipboard-check nav-icon text-warning"></i>
                                        <p>Kriteria Catatan</p>
                                    </a>
                                </li>
                                <?php
                                // Cek apakah setting MappingWaliKelas aktif untuk Guru
                                // Menu ini muncul hanya jika setting aktif DAN user adalah Wali Kelas
                                if (!isset($toolsModel)) {
                                    $toolsModel = new \App\Models\ToolsModel();
                                }
                                $idTpqGuru = session()->get('IdTpq');
                                $idGuruGuru = session()->get('IdGuru');
                                $mappingEnabledGuru = false;
                                $isWaliKelasGuru = false;
                                $showMappingMenuGuru = false;

                                if (!empty($idTpqGuru) && !empty($idGuruGuru)) {
                                    $mappingEnabledGuru = $toolsModel->getSetting($idTpqGuru, 'MappingWaliKelas');

                                    if ($mappingEnabledGuru) {
                                        if (!isset($helpFunctionModel)) {
                                            $helpFunctionModel = new \App\Models\HelpFunctionModel();
                                        }
                                        $idTahunAjaranGuru = session()->get('IdTahunAjaran');
                                        if (empty($idTahunAjaranGuru)) {
                                            $idTahunAjaranGuru = $helpFunctionModel->getTahunAjaranSaatIni();
                                        }

                                        // Cek apakah user adalah Wali Kelas
                                        $guruKelasDataGuru = $helpFunctionModel->getDataGuruKelas(
                                            IdGuru: $idGuruGuru,
                                            IdTpq: $idTpqGuru,
                                            IdTahunAjaran: $idTahunAjaranGuru
                                        );

                                        foreach ($guruKelasDataGuru as $gk) {
                                            $gkArray = is_object($gk) ? (array)$gk : $gk;
                                            if (($gkArray['NamaJabatan'] ?? '') === 'Wali Kelas') {
                                                $isWaliKelasGuru = true;
                                                break;
                                            }
                                        }

                                        if ($isWaliKelasGuru) {
                                            $showMappingMenuGuru = true;
                                        }
                                    }
                                }
                                ?>
                                <?php if ($showMappingMenuGuru): ?>
                                    <li class="nav-item">
                                        <a href=<?php echo base_url('backend/rapor/settingMappingWaliKelas') ?> class="nav-link">
                                            <i class="fas fa-user-friends nav-icon text-warning"></i>
                                            <p>Mapping Wali Kelas</p>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </li>
                        <!-- Penghargaan (Untuk Guru) -->
                        <li class="nav-item no-hover">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-award"></i>
                                <p>
                                    Penghargaan
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview" style="display: none;">
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/dashboard') ?>" class="nav-link">
                                        <i class="fas fa-tachometer-alt nav-icon text-info"></i>
                                        <p>Dashboard</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/generate') ?>" class="nav-link">
                                        <i class="fas fa-magic nav-icon text-success"></i>
                                        <p>Generate Kelas</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/penghargaan/sertifikat') ?>" class="nav-link">
                                        <i class="fas fa-certificate nav-icon text-success"></i>
                                        <p>Sertifikat Kelas Saya</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <!-- Menu Ujian MDTA (Untuk Guru) -->
                    <?php if (!empty($canAccessUjianMdta) && $isActiveGuru && !$isMyAuthPage && !$isSertifikasiPage && !$isLuckydrawPage && !$isPerlombaanPage): ?>
                        <li class="nav-item <?= ($menu_open ?? '') == 'ujian-mdta' ? 'menu-open' : '' ?>">
                            <a href="#" class="nav-link <?= ($menu_open ?? '') == 'ujian-mdta' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-laptop-code"></i>
                                <p>
                                    Ujian MDTA
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview" style="display: <?= ($menu_open ?? '') == 'ujian-mdta' ? 'block' : 'none' ?>;">
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-dashboard' ? 'active' : '' ?>">
                                        <i class="fas fa-tachometer-alt nav-icon text-warning"></i>
                                        <p>Dashboard Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/paket') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-paket' ? 'active' : '' ?>">
                                        <i class="fas fa-layer-group nav-icon text-warning"></i>
                                        <p>Paket & Bank Soal</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/jadwal') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-jadwal' ? 'active' : '' ?>">
                                        <i class="fas fa-calendar-alt nav-icon text-warning"></i>
                                        <p>Jadwal Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/laporan-hasil') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-laporan' ? 'active' : '' ?>">
                                        <i class="fas fa-file-invoice nav-icon text-warning"></i>
                                        <p>Laporan Hasil Ujian</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/ujian-mdta/buku-nilai') ?>" class="nav-link <?= ($menu_active ?? '') == 'ujian-mdta-buku-nilai' ? 'active' : '' ?>">
                                        <i class="fas fa-book-open nav-icon text-warning"></i>
                                        <p>Buku Nilai (Leger)</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>

                <?php $sidebarMenus['guru'] = ob_get_clean(); ob_start(); ?>
                <!-- Start Santri -->
                <?php if (!$isSekretaris && in_groups('Santri') && !$isSertifikasiPage && !$isMunaqosahPage && !$isPerlombaanPage): ?>
                    <!-- Kesantrian -->
                    <li class="nav-item no-hover">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-users"></i>
                            <p>
                                Kesantrian
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: block;">
                            <li class="nav-item">
                                <a href="<?= base_url('backend/santri/detailProfilSantri') ?>" class="nav-link">
                                    <i class="fas fa-id-card nav-icon text-warning"></i>
                                    <p>Detail Profil</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/absensi/showAbsensiSantri') ?>" class="nav-link">
                                    <i class="fas fa-calendar-check nav-icon text-warning"></i>
                                    <p>Detail Absensi</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/prestasi/showPrestasiSantri') ?>" class="nav-link">
                                    <i class="fas fa-trophy nav-icon text-warning"></i>
                                    <p>Detail Prestasi</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/nilai/showNilaiProfilDetail') ?>" class="nav-link">
                                    <i class="fas fa-chart-bar nav-icon text-warning"></i>
                                    <p>Detail Nilai</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/tabungan/showTabunganSantri') ?>" class="nav-link">
                                    <i class="fas fa-piggy-bank nav-icon text-warning"></i>
                                    <p>Detail Tabungan</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/santri/showKontakSantri') ?>" class="nav-link">
                                    <i class="fas fa-phone nav-icon text-warning"></i>
                                    <p>Kontak Santri</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= base_url('backend/penghargaan/portal-santri') ?>" class="nav-link">
                                    <i class="fas fa-award nav-icon text-success"></i>
                                    <p>Penghargaan Saya</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
                <!-- End Santri -->

                <?php $sidebarMenus['santri'] = ob_get_clean(); ob_start(); ?>
                <!-- Start Menu Lucky Draw -->
                <?php
                // Tampilkan menu Lucky Draw:
                // - Selalu untuk PanitiaUndianPemenang & PanitiaUndianVerifikasi
                // - Untuk Admin hanya saat berada di halaman luckydraw
                $showLuckydrawMenu = !$isSekretaris && (in_groups('PanitiaUndianPemenang')
                                  || in_groups('PanitiaUndianVerifikasi')
                                  || $isAdminMenu);
                ?>
                <?php if ($showLuckydrawMenu): ?>
                    <li class="nav-item no-hover">
                        <a <?= $dashLink('backend/luckydraw/dashboard/admin', '/backend/luckydraw') ?> class="nav-link">
                            <i class="nav-icon fas fa-gift"></i>
                            <p>
                                Lucky Draw
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview" style="display: none;">
                            <?php if (in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/kegiatan') ?>" class="nav-link">
                                        <i class="fas fa-calendar-alt nav-icon text-warning"></i>
                                        <p>Manajemen Kegiatan</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/panitia') ?>" class="nav-link">
                                        <i class="fas fa-users-cog nav-icon text-warning"></i>
                                        <p>Manajemen Panitia</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/undian/control-reset') ?>" class="nav-link">
                                        <i class="fas fa-sliders-h nav-icon text-danger"></i>
                                        <p class="text-danger" style="font-weight: 600;">Control Reset</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('PanitiaUndianPemenang') || in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/undian') ?>" class="nav-link">
                                        <i class="fas fa-trophy nav-icon text-warning"></i>
                                        <p>Input Pemenang</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/barang') ?>" class="nav-link">
                                        <i class="fas fa-gift nav-icon text-warning"></i>
                                        <p>Data Barang Hadiah</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('PanitiaUndianVerifikasi') || in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/undian/verifikasi') ?>" class="nav-link">
                                        <i class="fas fa-check-double nav-icon text-warning"></i>
                                        <p>Verifikasi Serah Terima</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (in_groups('PanitiaUndianPemenang') || in_groups('PanitiaUndianVerifikasi') || in_groups('Admin')): ?>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/luckydraw/undian/semua') ?>" class="nav-link">
                                        <i class="fas fa-history nav-icon text-warning"></i>
                                        <p>Semua Pemenang</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="<?= base_url('backend/dokumentasi/luckydraw') ?>" class="nav-link <?= (isset($menu_active) && $menu_active == 'luckydraw-doc') ? 'active' : ''; ?>">
                                        <i class="fas fa-book nav-icon text-info"></i>
                                        <p>Dokumentasi</p>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
                <!-- End Menu Lucky Draw -->


                <?php
                $sidebarMenus['luckydraw'] = ob_get_clean();
                // Urutan menu: Admin memakai urutan khusus, peran lain mengikuti urutan lama
                $sidebarOrder = $isAdminMenu
                    ? ['surat', 'sholat', 'munaqosah', 'perlombaan', 'sertifikasi', 'luckydraw', 'kelembagaan', 'survey', 'myauth', 'tv', 'setting', 'guru', 'santri']
                    : ['sholat', 'sertifikasi', 'munaqosah', 'perlombaan', 'kelembagaan', 'surat', 'survey', 'myauth', 'tv', 'setting', 'guru', 'santri', 'luckydraw'];
                foreach ($sidebarOrder as $sidebarKey) {
                    echo $sidebarMenus[$sidebarKey] ?? '';
                }
                ?>
                <!-- Logout -->

                <li class="nav-item">
                    <a href=<?php echo base_url('logout') ?> class="nav-link">
                        <i class="nav-icon fas fa-sign-out-alt"></i>
                        <p> Logout</p>
                    </a>
                </li>
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>

<?php if ($isAdminMenu): ?>
    <style>
        /* Area klik panah sub menu dibuat lebih besar agar terpisah dari klik label */
        .main-sidebar .nav-link[data-dash-url]>p>i.right {
            top: 0;
            right: 0;
            padding: .7rem 1rem;
        }
    </style>
    <script>
        (function() {
            // Menu modul Admin: klik label -> halaman dashboard modul, klik panah -> buka/tutup sub menu
            document.addEventListener('click', function(e) {
                var link = e.target.closest('.main-sidebar a.nav-link[data-dash-url]');
                if (!link || e.target.closest('i.right')) return;
                if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
                e.preventDefault();
                e.stopImmediatePropagation();
                window.location.href = link.getAttribute('data-dash-url');
            }, true);

            // Buka otomatis menu yang sedang aktif, sisanya tertutup
            document.addEventListener('DOMContentLoaded', function() {
                var path = window.location.pathname.replace(/\/+$/, '');

                function openParents(link) {
                    link.classList.add('active');
                    var el = link.parentElement;
                    while (el && !el.classList.contains('nav-sidebar')) {
                        if (el.matches('li.nav-item')) {
                            var sub = el.querySelector(':scope > .nav-treeview');
                            if (sub) {
                                el.classList.add('menu-open');
                                sub.style.display = 'block';
                                var parentLink = el.querySelector(':scope > a.nav-link');
                                if (parentLink) parentLink.classList.add('active');
                            }
                        }
                        el = el.parentElement;
                    }
                }

                document.querySelectorAll('.main-sidebar .nav-sidebar a.nav-link[href]').forEach(function(a) {
                    var href = a.getAttribute('href');
                    if (!href || href === '#') return;
                    var matchPart = a.getAttribute('data-dash-match');
                    var isMatch = false;
                    if (matchPart) {
                        isMatch = path.indexOf(matchPart) !== -1;
                    } else {
                        try {
                            isMatch = new URL(a.href, window.location.origin).pathname.replace(/\/+$/, '') === path;
                        } catch (err) {}
                    }
                    if (isMatch) openParents(a);
                });
            });
        })();
    </script>
<?php endif; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tahunAjaranSelect = document.getElementById('tahunAjaranSelect');

        if (tahunAjaranSelect) {
            tahunAjaranSelect.addEventListener('change', function() {
                const selectedTahunAjaran = this.value;

                // Tampilkan loading
                this.disabled = true;
                this.style.opacity = '0.6';

                // Kirim request ke server untuk update session
                fetch('<?= base_url('dashboard/updateTahunAjaranDanKelas') ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            tahunAjaran: selectedTahunAjaran
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Tampilkan informasi kelas yang tersedia
                            if (data.kelasCount > 0) {
                                console.log('Tahun ajaran berhasil diubah. Tersedia ' + data.kelasCount + ' kelas.');
                                // Refresh halaman setelah session berhasil diupdate
                                window.location.reload();
                            } else {
                                alert('Tahun ajaran berhasil diubah, namun tidak ada kelas yang tersedia untuk tahun ajaran ini.');
                                window.location.reload();
                            }
                        } else {
                            // Jika gagal, kembalikan ke nilai sebelumnya
                            this.value = '<?= session()->get('IdTahunAjaran') ?? '' ?>';
                            alert('Gagal mengubah tahun ajaran: ' + (data.message || 'Terjadi kesalahan'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        // Jika error, kembalikan ke nilai sebelumnya
                        this.value = '<?= session()->get('IdTahunAjaran') ?? '' ?>';
                        alert('Terjadi kesalahan saat mengubah tahun ajaran');
                    })
                    .finally(() => {
                        // Enable select kembali
                        this.disabled = false;
                        this.style.opacity = '1';
                    });
            });
        }
    });
</script>