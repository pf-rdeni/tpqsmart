<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

/*
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
// The Auto Routing (Legacy) is very dangerous. It is easy to create vulnerable apps
// where controller filters or CSRF protection are bypassed.
// If you don't want to define all routes, please use the Auto Routing (Improved).
// Set `$autoRoutesImproved` to true in `app/Config/Feature.php` and set the following to true.
$routes->setAutoRoute(true);

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// Override Myth Auth routes untuk menggunakan custom AuthController
// Route ini harus didefinisikan SEBELUM Myth Auth routes dimuat agar memiliki prioritas lebih tinggi
$routes->get('login', 'AuthController::login', ['as' => 'login']);
$routes->post('login', 'AuthController::attemptLogin');

// Route untuk serve JavaScript helpers dari app/Helpers/js/ (public access)
$routes->get('helpers/js/(:segment)', 'Helpers::js/$1/public');
// Route untuk serve CSS helpers dari app/Helpers/css/ (public access)
$routes->get('helpers/css/(:segment)', 'Helpers::css/$1/public');

$routes->get('/', 'Dashboard::index');
$routes->get('backend/dashboard/select-role', 'Dashboard::selectRole');
$routes->post('backend/dashboard/switch-role', 'Dashboard::switchRole');
$routes->get('backend/dashboard/guru', 'Dashboard::dashboardGuru');
$routes->get('backend/dashboard/operator', 'Dashboard::dashboardOperator');
$routes->get('backend/dashboard/kepala-tpq', 'Dashboard::dashboardKepalaTpq');
$routes->get('backend/dashboard/admin', 'Dashboard::dashboardAdmin');
$routes->get('backend/dashboard/santri', 'Dashboard::dashboardSantri');
$routes->get('backend/dashboard/getMateriPerSantri', 'Dashboard::getMateriPerSantri');
$routes->get('backend/dashboard/getStatistikGuruAjax', 'Dashboard::getStatistikGuruAjax');
$routes->get('backend/dashboard/getStatistikSantriAjax', 'Dashboard::getStatistikSantriAjax');
$routes->post('dashboard/updateTahunAjaranDanKelas', 'Dashboard::updateTahunAjaranDanKelas');
$routes->get('backend/user/getUserGroups/(:num)', 'Backend\User::getUserGroups/$1');
$routes->post('backend/user/updateUserGroups', 'Backend\User::updateUserGroups');
//$routes->get('/', 'Backend\Pages::index');
//$routes->get('/', 'Frontend\Home::index');
$routes->get('program', 'Frontend\Program::index');
$routes->get('kontak', 'Frontend\Kontak::index');

// === TV Digital (Public - No Login) ===
$routes->get('tv/(:segment)', 'Frontend\TvDigitalPublic::index/$1');
$routes->get('tv/api/data/(:segment)', 'Frontend\TvDigitalPublic::getData/$1');
$routes->get('tv/api/absensi-santri/(:segment)', 'Frontend\TvDigitalPublic::getAbsensiSantri/$1');
$routes->get('tv/api/absensi-guru/(:segment)', 'Frontend\TvDigitalPublic::getAbsensiGuru/$1');
$routes->get('tv/api/galeri/(:segment)', 'Frontend\TvDigitalPublic::getGaleri/$1');
$routes->get('tv/api/agenda/(:segment)', 'Frontend\TvDigitalPublic::getAgenda/$1');
$routes->get('tv/api/ulang-tahun/(:segment)', 'Frontend\TvDigitalPublic::getUlangTahun/$1');

// Routes untuk pendaftaran santri menggunakan controller SantriPendaftaran
// Public routes (tanpa login)
$routes->get('pendaftaran', 'SantriPendaftaran::createEmisStep/public');
$routes->post('pendaftaran/save', 'SantriPendaftaran::save/public');
$routes->get('pendaftaran/success/(:segment)', 'SantriPendaftaran::showSuccessEmisStep/$1/public');
$routes->get('pendaftaran/getNikSantri/(:segment)', 'SantriPendaftaran::getNikSantri/$1');
$routes->get('pendaftaran/checkMdaStatus/(:any)', 'SantriPendaftaran::checkMdaStatus/$1');
$routes->get('pendaftaran/generatePDFSantriBaru/(:segment)', 'SantriPendaftaran::generatePDFSantriBaru/$1');

// Public Validasi Data Guru Mandiri (tanpa login)
$routes->get('validasi-guru', 'PublicValidasiGuru::index');
$routes->post('validasi-guru/cek-identitas', 'PublicValidasiGuru::cekIdentitas');
$routes->post('validasi-guru/konfirmasi', 'PublicValidasiGuru::konfirmasiIdentitas');
$routes->post('validasi-guru/simpan', 'PublicValidasiGuru::simpanValidasi');
$routes->post('validasi-guru/upload-lampiran', 'PublicValidasiGuru::uploadLampiran');
$routes->get('validasi-guru/progres-detail', 'PublicValidasiGuru::progresDetail');
$routes->get('validasi-guru/wilayah/(:segment)', 'PublicValidasiGuru::wilayah/$1');
$routes->get('validasi-guru/wilayah/(:segment)/(:segment)', 'PublicValidasiGuru::wilayah/$1/$2');

// Routes untuk cek status munaqosah (public access)
// Route baru (simplified)
$routes->get('cek-status', 'Frontend\StatusUjianMunaqosah::index');
$routes->get('cek-status/(:segment)', 'Frontend\StatusUjianMunaqosah::index/$1');
// Route lama (backward compatibility)
$routes->get('munaqosah/cek-status', 'Frontend\StatusUjianMunaqosah::index');
$routes->get('munaqosah/cek-status/(:segment)', 'Frontend\StatusUjianMunaqosah::index/$1');
$routes->post('munaqosah/verify-hashkey', 'Frontend\StatusUjianMunaqosah::verifyHashKey');

// Routes untuk cek status rapor (public access)
$routes->get('cek-status-rapor', 'Frontend\StatusRapor::index');
$routes->get('cek-status-rapor/(:segment)', 'Frontend\StatusRapor::index/$1');
$routes->get('munaqosah/konfirmasi-data', 'Frontend\StatusUjianMunaqosah::konfirmasiData');
$routes->post('munaqosah/process-konfirmasi', 'Frontend\StatusUjianMunaqosah::processKonfirmasi');
$routes->post('munaqosah/verifikasi-data', 'Frontend\StatusUjianMunaqosah::verifikasiData');
$routes->get('munaqosah/status-proses', 'Frontend\StatusUjianMunaqosah::statusProses');
$routes->get('munaqosah/kelulusan', 'Frontend\StatusUjianMunaqosah::kelulusan');
$routes->get('munaqosah/generate-surat-kelulusan', 'Frontend\StatusUjianMunaqosah::generateSuratKelulusan');
$routes->get('munaqosah/generate-nilai-kelulusan', 'Frontend\StatusUjianMunaqosah::generateNilaiKelulusan');

// Admin routes (dengan login)
$routes->get('backend/santri', 'SantriPendaftaran::createEmisStep/admin');
$routes->post('backend/santri/save', 'SantriPendaftaran::save/admin');
$routes->get('backend/santri/showSuccessEmisStep/(:segment)', 'SantriPendaftaran::showSuccessEmisStep/$1/admin');
$routes->get('backend/santri/getNikSantri/(:segment)', 'SantriPendaftaran::getNikSantri/$1');
$routes->get('backend/santri/checkMdaStatus/(:any)', 'Backend\Santri::checkMdaStatus/$1');
$routes->get('backend/santri/generatePDFSantriBaru/(:segment)', 'SantriPendaftaran::generatePDFSantriBaru/$1');
//Table Tpq
$routes->get('backend/tpq/tpq', 'Tpq::create');
$routes->delete('backend/tpq/(:num)', 'Tpq::delete/$1');
$routes->get('backend/tpq/profilLembaga', 'Backend\Tpq::profilLembaga');
$routes->get('backend/tpq/printProfilLembaga', 'Backend\Tpq::printProfilLembaga');
$routes->get('backend/tpq/edit/(:segment)', 'Backend\Tpq::edit/$1');
$routes->post('backend/tpq/update/(:segment)', 'Backend\Tpq::update/$1');
$routes->post('backend/tpq/uploadLogo', 'Backend\Tpq::uploadLogo');
$routes->post('backend/tpq/uploadKop', 'Backend\Tpq::uploadKop');

// Routes untuk MDA
$routes->get('backend/mda/show', 'Backend\Mda::show');
$routes->get('backend/mda/create', 'Backend\Mda::create');
$routes->post('backend/mda/save', 'Backend\Mda::save');
$routes->get('backend/mda/edit/(:segment)', 'Backend\Mda::edit/$1');
$routes->post('backend/mda/update/(:segment)', 'Backend\Mda::update/$1');
$routes->post('backend/mda/delete/(:num)', 'Backend\Mda::delete/$1');
$routes->get('backend/mda/printProfilLembaga', 'Backend\Mda::printProfilLembaga');
$routes->post('backend/mda/uploadLogo', 'Backend\Mda::uploadLogo');
$routes->post('backend/mda/uploadKop', 'Backend\Mda::uploadKop');

// Routes untuk FKPQ
$routes->get('backend/fkpq/show', 'Backend\Fkpq::show');
$routes->get('backend/fkpq/create', 'Backend\Fkpq::create');
$routes->post('backend/fkpq/save', 'Backend\Fkpq::save');
$routes->get('backend/fkpq/edit/(:segment)', 'Backend\Fkpq::edit/$1');
$routes->post('backend/fkpq/update/(:segment)', 'Backend\Fkpq::update/$1');
$routes->get('backend/fkpq/delete/(:segment)', 'Backend\Fkpq::delete/$1');
$routes->get('backend/fkpq/profil-lembaga/(:segment)', 'Backend\Fkpq::profilLembaga/$1');
$routes->post('backend/fkpq/upload-logo', 'Backend\Fkpq::uploadLogo');
$routes->post('backend/fkpq/upload-kop', 'Backend\Fkpq::uploadKop');
$routes->get('backend/fkpq/print-profil-lembaga/(:segment)', 'Backend\Fkpq::printProfilLembaga/$1');

// Routes untuk FKDT
$routes->get('backend/fkdt/show', 'Backend\Fkdt::show');
$routes->get('backend/fkdt/create', 'Backend\Fkdt::create');
$routes->post('backend/fkdt/save', 'Backend\Fkdt::save');
$routes->get('backend/fkdt/edit/(:segment)', 'Backend\Fkdt::edit/$1');
$routes->post('backend/fkdt/update/(:segment)', 'Backend\Fkdt::update/$1');
$routes->get('backend/fkdt/delete/(:segment)', 'Backend\Fkdt::delete/$1');
$routes->get('backend/fkdt/profil-lembaga/(:segment)', 'Backend\Fkdt::profilLembaga/$1');
$routes->post('backend/fkdt/upload-logo', 'Backend\Fkdt::uploadLogo');
$routes->post('backend/fkdt/upload-kop', 'Backend\Fkdt::uploadKop');
$routes->get('backend/fkdt/print-profil-lembaga/(:segment)', 'Backend\Fkdt::printProfilLembaga/$1');

//Table Nilai
$routes->get('nilai/showDetail/(:num)/(:num)', 'Nilai::showDetail/$1/$2');
$routes->get('backend/nilai/showNilaiProfilDetail', 'Backend\Nilai::showNilaiProfilDetail');
$routes->get('backend/nilai/showNilaiProfilDetail/(:any)', 'Backend\Nilai::showNilaiProfilDetail/$1');
$routes->get('backend/nilai/showRanking', 'Backend\Nilai::showRanking');
$routes->get('backend/nilai/showRanking/(:segment)', 'Backend\Nilai::showRanking/$1');

//Table Kelas
$routes->get('kelas', 'Kelas::index');             // List all records (Read)
$routes->get('backend/kelas/create', 'Kelas::create');     // Show form to create a new record (Create)
$routes->post('backend/kelas/store', 'Kelas::store');      // Store new record in database (Create)
$routes->get('backend/kelas/edit/(:num)', 'Kelas::edit/$1');  // Show form to edit a specific record (Read/Update)
$routes->post('backend/kelas/update/(:num)', 'Kelas::update/$1');  // Update a specific record in database (Update)
$routes->get('kelas/delete/(:num)', 'Kelas::delete/$1');  // Delete a specific record from database (Delete)
$routes->get('backend/kelas/showListSantriPerKelas/(:any)', 'Backend\Kelas::showListSantriPerKelas/$1');
$routes->get('backend/kelas/updateNaikKelas/(:num)/(:num)', 'Backend\Kelas::updateNaikKelas/$1/$2');
$routes->post('backend/kelas/updateNaikKelas/(:num)/(:num)', 'Backend\Kelas::updateNaikKelas/$1/$2');
$routes->get('backend/kelas/getSantriListAjax/(:num)/(:num)', 'Backend\Kelas::getSantriListAjax/$1/$2');
$routes->get('backend/kelas/showSantriPerKelas/(:any)', 'Backend\Kelas::showSantriPerKelas/$1');
$routes->get('backend/kelas/showCheckDuplikasiKelasSantri', 'Backend\Kelas::showCheckDuplikasiKelasSantri');
$routes->post('backend/kelas/checkDuplikasiKelasSantri', 'Backend\Kelas::checkDuplikasiKelasSantri');
$routes->post('backend/kelas/normalisasiDuplikasiKelasSantri', 'Backend\Kelas::normalisasiDuplikasiKelasSantri');
$routes->post('backend/kelas/checkNilaiTanpaKelasSantri', 'Backend\Kelas::checkNilaiTanpaKelasSantri');
$routes->post('backend/kelas/normalisasiNilaiTanpaKelasSantri', 'Backend\Kelas::normalisasiNilaiTanpaKelasSantri');
$routes->post('backend/kelas/checkSantriAktifTanpaKelas', 'Backend\Kelas::checkSantriAktifTanpaKelas');
$routes->post('backend/kelas/updateSantriAktifTanpaKelas', 'Backend\Kelas::updateSantriAktifTanpaKelas');
$routes->post('backend/kelas/checkSantriKelasTidakSesuai', 'Backend\Kelas::checkSantriKelasTidakSesuai');
$routes->post('backend/kelas/updateSantriKelasTidakSesuai', 'Backend\Kelas::updateSantriKelasTidakSesuai');
// Kenaikan Kelas Manual
$routes->get('backend/kelas/showNaikKelasManual', 'Backend\Kelas::showNaikKelasManual');
$routes->post('backend/kelas/prosesNaikKelasManual', 'Backend\Kelas::prosesNaikKelasManual');
$routes->post('backend/kelas/checkSinkronisasiIdKelas', 'Backend\Kelas::checkSinkronisasiIdKelas');
$routes->post('backend/kelas/prosesSinkronisasiIdKelas', 'Backend\Kelas::prosesSinkronisasiIdKelas');
$routes->get('backend/santri/showSuccessEmisStep/(:segment)', 'Backend\Santri::showSuccessEmisStep/$1');
$routes->get('backend/santri/statistikAbsensi', 'Backend\Santri::statistikAbsensi');
$routes->get('backend/santri/getStatistikAbsensiAjax', 'Backend\Santri::getStatistikAbsensiAjax');
$routes->get('backend/santri/getRiwayatSantriAbsensiAjax/(:segment)', 'Backend\Santri::getRiwayatSantriAbsensiAjax/$1');
$routes->post('backend/santri/checkNormalisasiNilai', 'Backend\Santri::checkNormalisasiNilai');
$routes->post('backend/santri/normalisasiNilai', 'Backend\Santri::normalisasiNilai');

// EMIS 4.0 Auto-Fill API & Transfer Routes
$routes->get('backend/santri/dashboardEmis', 'Backend\Santri::dashboardEmis');
$routes->match(['get', 'post'], 'backend/santri/getDashboardEmisAjax', 'Backend\Santri::getDashboardEmisAjax');
$routes->post('backend/santri/resolveKonflikEmisAjax', 'Backend\Santri::resolveKonflikEmisAjax');
$routes->get('backend/santri/showSantriEmis', 'Backend\Santri::showSantriEmis');
$routes->get('backend/santri/getSantriEmisJson/(:segment)', 'Backend\Santri::getSantriEmisJson/$1');
$routes->match(['get', 'post'], 'backend/santri/getListSantriEmisAjax', 'Backend\Santri::getListSantriEmisAjax');
$routes->post('backend/santri/updateStatusEmisAjax', 'Backend\Santri::updateStatusEmisAjax');
$routes->post('backend/santri/updateStatusAlamatEmisAjax', 'Backend\Santri::updateStatusAlamatEmisAjax');
$routes->post('backend/santri/resetStatusEmisAjax', 'Backend\Santri::resetStatusEmisAjax');
$routes->get('backend/santri/downloadExtensionEmis', 'Backend\Santri::downloadExtensionEmis');
$routes->get('download-extension-emis', 'Backend\Santri::downloadExtensionEmis');

//Tabel Materi
$routes->get('materipelajaran', 'MateriPelajaran::index');
$routes->get('materipelajaran/create', 'MateriPelajaran::create');
$routes->post('materipelajaran/store', 'MateriPelajaran::store');
$routes->get('materipelajaran/edit/(:num)', 'MateriPelajaran::edit/$1');
$routes->post('materipelajaran/update/(:num)', 'MateriPelajaran::update/$1');
$routes->get('materipelajaran/delete/(:num)', 'MateriPelajaran::delete/$1');

//Tabel kelas Materi Pelajaran
$routes->get('kelasMateriPelajaran', 'KelasMateriPelajaran::index');
$routes->get('kelasMateriPelajaran/create', 'KelasMateriPelajaran::create');
$routes->post('kelasMateriPelajaran/store', 'KelasMateriPelajaran::store');
$routes->get('kelasMateriPelajaran/edit/(:num)', 'KelasMateriPelajaran::edit/$1');
$routes->post('kelasMateriPelajaran/update/(:num)', 'KelasMateriPelajaran::update/$1');
$routes->get('kelasMateriPelajaran/delete/(:num)', 'KelasMateriPelajaran::delete/$1');
$routes->get('kelasMateriPelajaran/kelasMateriPelajaranModel/(:segment)/(:segment)', 'KelasMateriPelajaran::kelasMateriPelajaranModel/$1/$2');

//Table tbl_guru_kelas
$routes->get('GuruKelas/show','GuruKelas::show');
$routes->get('GuruKelas/create', 'GuruKelas::create');
$routes->post('GuruKelas/store', 'GuruKelas::store');
$routes->get('edit/(:num)', 'GuruKelas::edit/$1');
$routes->post('update/(:num)', 'GuruKelas::update/$1');
$routes->get('backend/GuruKelas/delete/(:num)', 'Backend\GuruKelas::delete/$1');
$routes->get('backend/GuruKelas/getDataByTahunAjaran', 'Backend\GuruKelas::getDataByTahunAjaran');
$routes->get('backend/GuruKelas/getFilterOptions', 'Backend\GuruKelas::getFilterOptions');

//Table tbl_struktur_lembaga
$routes->get('backend/strukturlembaga', 'Backend\StrukturLembaga::index');
$routes->get('backend/strukturlembaga/create', 'Backend\StrukturLembaga::create');
$routes->post('backend/strukturlembaga/store', 'Backend\StrukturLembaga::store');
$routes->get('backend/strukturlembaga/edit/(:num)', 'Backend\StrukturLembaga::edit/$1');
$routes->post('backend/strukturlembaga/update/(:num)', 'Backend\StrukturLembaga::update/$1');
$routes->get('backend/strukturlembaga/delete/(:num)', 'Backend\StrukturLembaga::delete/$1');

$routes->group('backend', ['namespace' => 'App\Controllers\Backend'], function ($routes) {
    // Routes Ujian MDTA
    $routes->get('ujian-mdta/paket', 'UjianMdta::daftarPaket');
    $routes->get('ujian-mdta/paket/arsip', 'UjianMdta::arsipPaket');
    $routes->get('ujian-mdta/paket/create', 'UjianMdta::createPaket');
    $routes->post('ujian-mdta/paket/save', 'UjianMdta::savePaket');
    $routes->get('ujian-mdta/paket/edit/(:num)', 'UjianMdta::editPaket/$1');
    $routes->post('ujian-mdta/paket/update/(:num)', 'UjianMdta::updatePaket/$1');
    $routes->get('ujian-mdta/paket/preview/(:num)', 'UjianMdta::previewPaket/$1');
    $routes->get('ujian-mdta/paket/export-pdf/(:num)', 'UjianMdta::exportPaketPdf/$1');
    $routes->get('ujian-mdta/paket/export-word/(:num)', 'UjianMdta::exportPaketWord/$1');
    $routes->post('ujian-mdta/paket/duplikasi/(:num)', 'UjianMdta::duplikasiPaket/$1');
    $routes->post('ujian-mdta/paket/arsipkan/(:num)', 'UjianMdta::arsipkanPaket/$1');
    $routes->post('ujian-mdta/paket/delete/(:num)', 'UjianMdta::deletePaket/$1');

    $routes->get('ujian-mdta/paket/(:num)/soal', 'UjianMdta::daftarSoal/$1');
    $routes->get('ujian-mdta/paket/(:num)/soal/create', 'UjianMdta::createSoal/$1');
    $routes->post('ujian-mdta/paket/(:num)/soal/save', 'UjianMdta::saveSoal/$1');
    $routes->get('ujian-mdta/soal/edit/(:num)', 'UjianMdta::editSoal/$1');
    $routes->post('ujian-mdta/soal/update/(:num)', 'UjianMdta::updateSoal/$1');
    $routes->post('ujian-mdta/soal/delete/(:num)', 'UjianMdta::deleteSoal/$1');
    $routes->post('ujian-mdta/soal/upload-gambar', 'UjianMdta::uploadGambarSoal');
    $routes->post('ujian-mdta/soal/upload-audio', 'UjianMdta::uploadAudioSoal');

    $routes->get('ujian-mdta/jadwal', 'UjianMdta::daftarJadwal');
    $routes->get('ujian-mdta/jadwal/create', 'UjianMdta::createJadwal');
    $routes->post('ujian-mdta/jadwal/save', 'UjianMdta::saveJadwal');
    $routes->get('ujian-mdta/jadwal/edit/(:num)', 'UjianMdta::editJadwal/$1');
    $routes->post('ujian-mdta/jadwal/update/(:num)', 'UjianMdta::updateJadwal/$1');
    $routes->post('ujian-mdta/jadwal/delete/(:num)', 'UjianMdta::deleteJadwal/$1');
    $routes->post('ujian-mdta/jadwal/archive/(:num)', 'UjianMdta::archiveJadwal/$1');

    $routes->post('ujian-mdta/jadwal/delete-remedial/(:num)/(:num)', 'UjianMdta::deleteRemedialSubrow/$1/$2');

    // Manual & Hybrid Exam (Print Soal & Verifikasi Jawaban)
    $routes->get('ujian-mdta/jadwal/cetak-manual/(:num)', 'UjianMdta::cetakSoalManual/$1');
    $routes->get('ujian-mdta/jadwal/verifikasi-manual/(:num)', 'UjianMdta::verifikasiJawabanManual/$1');
    $routes->get('ujian-mdta/jadwal/input-nilai-manual/(:num)', 'UjianMdta::inputNilaiManual/$1');
    $routes->post('ujian-mdta/jadwal/simpan-nilai-manual-bulk', 'UjianMdta::simpanNilaiManualBulk');
    $routes->get('ujian-mdta/jadwal/get-form-jawaban-santri/(:num)/(:num)', 'UjianMdta::getFormJawabanSantriAjax/$1/$2');
    $routes->post('ujian-mdta/jadwal/simpan-jawaban-manual', 'UjianMdta::simpanJawabanManual');
    $routes->post('ujian-mdta/jadwal/upload-foto-ljk', 'UjianMdta::uploadFotoLjkAjax');

    // Buku Nilai & Pembobotan Raport MDTA
    $routes->get('ujian-mdta/buku-nilai', 'UjianMdta::bukuNilaiKelas');
    $routes->get('ujian-mdta/buku-nilai/(:segment)', 'UjianMdta::bukuNilaiKelas/$1');
    $routes->get('ujian-mdta/buku-nilai/detail-santri/(:segment)/(:segment)', 'UjianMdta::bukuNilaiDetailSantriAjax/$1/$2');
    $routes->post('ujian-mdta/simpan-bobot-raport', 'UjianMdta::simpanBobotRaport');

    $routes->get('ujianMdta/buku-nilai', 'UjianMdta::bukuNilaiKelas');
    $routes->get('ujianMdta/buku-nilai/(:segment)', 'UjianMdta::bukuNilaiKelas/$1');
    $routes->get('ujianMdta/buku-nilai/detail-santri/(:segment)/(:segment)', 'UjianMdta::bukuNilaiDetailSantriAjax/$1/$2');
    $routes->post('ujianMdta/simpan-bobot-raport', 'UjianMdta::simpanBobotRaport');
    $routes->get('ujian-mdta/jadwal/monitor/(:num)', 'UjianMdta::monitorUjian/$1');
    $routes->get('ujian-mdta/jadwal/monitor/(:num)/(:num)', 'UjianMdta::monitorUjian/$1/$2');
    $routes->get('ujian-mdta/jadwal/get-monitor-ajax/(:num)', 'UjianMdta::getMonitorDataAjax/$1');
    $routes->get('ujian-mdta/jadwal/get-monitor-ajax/(:num)/(:num)', 'UjianMdta::getMonitorDataAjax/$1/$2');
    $routes->get('ujian-mdta/jadwal/sesi/(:num)', 'UjianMdta::daftarSesi/$1');
    $routes->get('ujian-mdta/jadwal/sesi/(:num)/create', 'UjianMdta::createSesi/$1');
    $routes->post('ujian-mdta/jadwal/sesi/(:num)/save', 'UjianMdta::saveSesi/$1');
    $routes->get('ujian-mdta/sesi/edit/(:num)', 'UjianMdta::editSesi/$1');
    $routes->post('ujian-mdta/sesi/update/(:num)', 'UjianMdta::updateSesi/$1');
    $routes->post('ujian-mdta/sesi/delete/(:num)', 'UjianMdta::deleteSesi/$1');

    $routes->get('ujian-mdta/nilai', 'UjianMdta::daftarNilai');
    $routes->get('ujian-mdta/nilai/detail/(:num)', 'UjianMdta::detailNilai/$1');
    $routes->post('ujian-mdta/nilai/simpan-koreksi-esai/(:num)', 'UjianMdta::simpanKoreksiEsai/$1');
    $routes->get('ujian-mdta/laporan/export-pdf/(:num)', 'UjianMdta::exportLaporan/$1');

    // Laporan Hasil Ujian MDTA Routes (Gambar 1, 2, 3)
    $routes->get('ujian-mdta/laporan-hasil', 'UjianMdta::laporanHasil');
    $routes->get('ujian-mdta/rekap-materi', 'UjianMdta::rekapMateriExcel');
    $routes->get('ujian-mdta/rekap-sesi', 'UjianMdta::rekapSesiExcel');
    $routes->get('ujian-mdta/laporan/presensi/(:num)', 'UjianMdta::cetakPresensi/$1');
    $routes->get('ujian-mdta/laporan/presensi-excel/(:num)', 'UjianMdta::cetakPresensiExcel/$1');
    $routes->get('ujian-mdta/laporan/berita-acara/(:num)', 'UjianMdta::cetakBeritaAcara/$1');
    $routes->get('ujian-mdta/laporan/analisis-soal/(:num)', 'UjianMdta::analisisButirSoal/$1');
    $routes->get('ujian-mdta/laporan/rekap-jawaban/(:num)', 'UjianMdta::rekapJawaban/$1');


    // Log Viewer Routes
    $routes->get('logviewer', 'LogViewer::index');
    $routes->post('logviewer/getLogContentByDate', 'LogViewer::getLogContentByDate');
    $routes->get('logviewer/download', 'LogViewer::download');
    $routes->post('logviewer/cleanup', 'LogViewer::cleanup');

    // TV Digital / Signage Routes
    $routes->get('tv-digital', 'TvDigital::index');
    $routes->post('tv-digital/create-link', 'TvDigital::createLink');
    $routes->post('tv-digital/update-link/(:num)', 'TvDigital::updateLink/$1');
    $routes->post('tv-digital/delete-link/(:num)', 'TvDigital::deleteLink/$1');
    $routes->post('tv-digital/save-config', 'TvDigital::saveConfig');
    $routes->get('tv-digital/galeri', 'TvDigital::galeriIndex');
    $routes->post('tv-digital/upload-galeri', 'TvDigital::uploadGaleri');
    $routes->post('tv-digital/delete-galeri/(:num)', 'TvDigital::deleteGaleri/$1');
    $routes->post('tv-digital/update-galeri/(:num)', 'TvDigital::updateGaleri/$1');
    $routes->get('tv-digital/agenda', 'TvDigital::agendaIndex');
    $routes->post('tv-digital/save-agenda', 'TvDigital::saveAgenda');
    $routes->post('tv-digital/update-agenda/(:num)', 'TvDigital::updateAgenda/$1');
    $routes->post('tv-digital/delete-agenda/(:num)', 'TvDigital::deleteAgenda/$1');
    $routes->get('tv-digital/preview/(:num)', 'TvDigital::previewTvDigital/$1');

    // Routes untuk Kriteria Catatan Raport (harus didefinisikan SEBELUM route umum)
    $routes->get('rapor/kriteriaCatatanRapor', 'Rapor::kriteriaCatatanRapor');
    $routes->post('rapor/saveKriteriaCatatanRapor', 'Rapor::saveKriteriaCatatanRapor');
    $routes->post('rapor/getKriteriaCatatanRapor', 'Rapor::getKriteriaCatatanRapor');
    $routes->post('rapor/updateKriteriaCatatanRapor/(:num)', 'Rapor::updateKriteriaCatatanRapor/$1');
    $routes->post('rapor/deleteKriteriaCatatanRapor/(:num)', 'Rapor::deleteKriteriaCatatanRapor/$1');
    $routes->post('rapor/duplicateKriteriaCatatanRapor', 'Rapor::duplicateKriteriaCatatanRapor');
    $routes->post('rapor/saveSkalaNilaiHuruf', 'Rapor::saveSkalaNilaiHuruf');
    $routes->post('rapor/saveInputHurufSettings', 'Rapor::saveInputHurufSettings');
    $routes->post('rapor/duplicateSkalaFromDefault', 'Rapor::duplicateSkalaFromDefault');

    // Routes untuk Catatan dan Absensi Rapor
    $routes->post('rapor/getCatatanAbsensi', 'Rapor::getCatatanAbsensi');
    $routes->post('rapor/saveAbsensi', 'Rapor::saveAbsensi');
    $routes->post('rapor/saveCatatan', 'Rapor::saveCatatan');
    $routes->post('rapor/getCatatanDefaultByNilai', 'Rapor::getCatatanDefaultByNilai');
    $routes->post('rapor/getAbsensiFromTable', 'Rapor::getAbsensiFromTable');
    $routes->post('rapor/bulkSaveAbsensi', 'Rapor::bulkSaveAbsensi');
    $routes->post('rapor/bulkSaveCatatan', 'Rapor::bulkSaveCatatan');

    // Routes untuk Mapping Wali Kelas
    $routes->get('rapor/settingMappingWaliKelas', 'Rapor::settingMappingWaliKelas');
    $routes->get('rapor/settingMappingWaliKelas/(:num)', 'Rapor::settingMappingWaliKelas/$1');
    $routes->post('rapor/saveMappingWaliKelas', 'Rapor::saveMappingWaliKelas');
    $routes->post('rapor/deleteMappingWaliKelas', 'Rapor::deleteMappingWaliKelas');

    // Routes untuk Serah Terima Rapor
    $routes->get('rapor/serah-terima', 'Rapor::serahTerimaRapor');
    $routes->get('rapor/serah-terima/(:segment)', 'Rapor::serahTerimaRapor/$1');
    $routes->post('rapor/getSerahTerimaData', 'Rapor::getSerahTerimaData');
    $routes->post('rapor/saveSerahTerima', 'Rapor::saveSerahTerima');
    $routes->post('rapor/deleteSerahTerima', 'Rapor::deleteSerahTerima');

    // Routes untuk Group Kategori Rapor
    $routes->get('raporGroupKategori', 'RaporGroupKategori::index');
    $routes->get('raporGroupKategori/index', 'RaporGroupKategori::index');
    $routes->post('raporGroupKategori/save', 'RaporGroupKategori::save');
    $routes->post('raporGroupKategori/update/(:num)', 'RaporGroupKategori::update/$1');
    $routes->post('raporGroupKategori/delete/(:num)', 'RaporGroupKategori::delete/$1');
    $routes->post('raporGroupKategori/saveSetting', 'RaporGroupKategori::saveSetting');

    // Routes untuk Rapor (route umum harus setelah route spesifik)
    $routes->get('rapor', 'Rapor::index');
    $routes->get('rapor/index', 'Rapor::index');
    // Route untuk semester Ganjil dan Genap
    $routes->get('rapor/Ganjil', 'Rapor::index/Ganjil');
    $routes->get('rapor/Genap', 'Rapor::index/Genap');
    // Route umum untuk segment lainnya (kecuali yang sudah didefinisikan di atas)
    $routes->get('rapor/(:segment)', 'Rapor::index/$1');
    $routes->get('rapor/getSantriByKelas/(:num)', 'Rapor::getSantriByKelas/$1');
    $routes->get('rapor/previewRapor/(:num)', 'Rapor::previewRapor/$1');
    $routes->get('rapor/printPdf/(:num)/(:segment)', 'Rapor::printPdf/$1/$2');
    $routes->get('rapor/printPdfBulk/(:num)/(:segment)', 'Rapor::printPdfBulk/$1/$2');

    // Absensi Routes
    $routes->get('absensi', 'Absensi::index');
    $routes->post('absensi/simpanAbsensi', 'Absensi::simpanAbsensi');
    $routes->get('absensi/getSantriByKelasDanTanggal', 'Absensi::getSantriByKelasDanTanggal');
    $routes->get('absensi/statistikKehadiran', 'Absensi::statistikKehadiran');
    $routes->get('absensi/getStatistikData', 'Absensi::getStatistikData');
    $routes->get('absensi/getStatistikPerSemester', 'Absensi::getStatistikPerSemester');
    $routes->get('absensi/getListSantriStatistik', 'Absensi::getListSantriStatistik');
    $routes->get('absensi/getKehadiranPerKelasPerHari', 'Absensi::getKehadiranPerKelasPerHari');
    $routes->get('absensi/deteksiAbsensiSantriKosong', 'Absensi::deteksiAbsensiSantriKosong');
    $routes->post('absensi/perbaikiAbsensiKosong', 'Absensi::perbaikiAbsensiKosong');

    // QR Routes
    $routes->get('qr', 'Qr::index');
    $routes->get('qr/generate', 'Qr::generate');
    $routes->post('qr/generate', 'Qr::generate');
    $routes->get('qr/print', 'Qr::print');

    // Profil Santri
    $routes->get('santri/showProfilSantri', 'Santri::showProfilSantri');
    $routes->get('santri/detailProfilSantri', 'Santri::detailProfilSantri');
    $routes->get('santri/generatePDFprofilSantriRaport/(:segment)', 'Santri::generatePDFprofilSantriRaport/$1');
    $routes->get('santri/generatePDFAllProfilSantri', 'Santri::generatePDFAllProfilSantri');
    $routes->post('santri/ttdBulkKepsekProfil', 'Santri::ttdBulkKepsekProfil');
    $routes->post('santri/cancelBulkKepsekProfil', 'Santri::cancelBulkKepsekProfil');

    // Name Plate & Cetak Pas Foto Santri
    $routes->get('santri/showNamePlate', 'Santri::showNamePlate');
    $routes->get('santri/generatePDFNamePlate/(:segment)', 'Santri::generatePDFNamePlate/$1');
    $routes->get('santri/generatePDFAllNamePlate', 'Santri::generatePDFAllNamePlate');
    $routes->post('santri/generatePDFSelectedNamePlate', 'Santri::generatePDFSelectedNamePlate');
    $routes->get('santri/generatePDFPasFoto/(:segment)', 'Santri::generatePDFPasFoto/$1');
    $routes->get('santri/generatePDFAllPasFoto', 'Santri::generatePDFAllPasFoto');
    $routes->post('santri/generatePDFSelectedPasFoto', 'Santri::generatePDFSelectedPasFoto');
    $routes->get('santri/verifikasiDataSantri', 'Santri::verifikasiDataSantri');
    $routes->get('santri/perbandinganDataSantri/(:segment)', 'Santri::perbandinganDataSantri/$1');
    $routes->post('santri/processVerifikasi', 'Santri::processVerifikasi');
    $routes->post('santri/updateDataSantri', 'Santri::updateDataSantri');
    $routes->post('santri/updateFileKk', 'Santri::updateFileKk');
    $routes->post('santri/uploadNewKk', 'Santri::uploadNewKk');
    $routes->post('santri/checkNikUnique', 'Santri::checkNikUnique');
    $routes->get('santri/check-delete-safety/(:segment)', 'Santri::checkDeleteSafety/$1');
    $routes->post('santri/nonaktifkan/(:segment)', 'Santri::nonaktifkan/$1');

    // Data Peserta MDT
    $routes->get('santri/dataPesertaMdt', 'Santri::showDataPesertaMdt');

    // Munaqosah Routes
    $routes->get('munaqosah/nilai', 'Munaqosah::nilai');
    $routes->get('munaqosah/input-nilai', 'Munaqosah::inputNilai');
    $routes->post('munaqosah/save-nilai', 'Munaqosah::saveNilai');
    $routes->get('munaqosah/edit-nilai/(:num)', 'Munaqosah::editNilai/$1');
    $routes->post('munaqosah/update-nilai/(:num)', 'Munaqosah::updateNilai/$1');
    $routes->get('munaqosah/delete-nilai/(:num)', 'Munaqosah::deleteNilai/$1');

    $routes->get('munaqosah/antrian', 'Munaqosah::antrian');
    $routes->get('munaqosah/monitoring-status-antrian', 'Munaqosah::monitoringStatusAntrian');
    $routes->get('munaqosah/get-monitoring-status-antrian-ajax', 'Munaqosah::getMonitoringStatusAntrianAjax');
    $routes->get('munaqosah/iklan', 'Munaqosah::kelolaIklan');
    $routes->get('munaqosah/get-iklan-list-ajax', 'Munaqosah::getIklanListAjax');
    $routes->get('munaqosah/get-iklan-version-ajax', 'Munaqosah::getIklanVersionAjax');
    $routes->post('munaqosah/upload-iklan-ajax', 'Munaqosah::uploadIklanAjax');
    $routes->post('munaqosah/delete-iklan-ajax', 'Munaqosah::deleteIklanAjax');
    $routes->post('munaqosah/toggle-iklan-status-ajax', 'Munaqosah::toggleIklanStatusAjax');
    $routes->post('munaqosah/reorder-iklan-ajax', 'Munaqosah::reorderIklanAjax');
    $routes->post('munaqosah/update-iklan-settings-ajax', 'Munaqosah::updateIklanSettingsAjax');
    $routes->get('munaqosah/get-antrian-ajax', 'Munaqosah::getAntrianAjax');
    $routes->get('munaqosah/monitoring-antrian-peserta-ruangan-juri', 'Munaqosah::monitoringAntrianPesertaRuanganJuri');
    $routes->get('munaqosah/check-status-antrian-juri', 'Munaqosah::checkStatusAntrianJuri');
    $routes->get('munaqosah/get-next-peserta-from-antrian', 'Munaqosah::getNextPesertaFromAntrian');
    $routes->get('munaqosah/input-registrasi-antrian', 'Munaqosah::inputRegistrasiAntrian');
    $routes->post('munaqosah/register-antrian-ajax', 'Munaqosah::registerAntrianAjax');
    $routes->post('munaqosah/auto-assign-room-ajax/(:num)', 'Munaqosah::autoAssignRoomAjax/$1');
    $routes->post('munaqosah/update-status-antrian-ajax/(:num)', 'Munaqosah::updateStatusAntrianAjax/$1');
    $routes->post('munaqosah/update-status-antrian/(:num)', 'Munaqosah::updateStatusAntrian/$1');
    $routes->get('munaqosah/delete-antrian/(:num)', 'Munaqosah::deleteAntrian/$1');

    $routes->get('munaqosah/bobot', 'Munaqosah::bobotNilai');
    $routes->post('munaqosah/save-bobot', 'Munaqosah::saveBobotNilai');
    $routes->post('munaqosah/update-bobot/(:num)', 'Munaqosah::updateBobotNilai/$1');
    $routes->post('munaqosah/delete-bobot/(:num)', 'Munaqosah::deleteBobotNilai/$1');

    $routes->get('munaqosah/peserta', 'Munaqosah::pesertaMunaqosah');
    $routes->post('munaqosah/save-peserta', 'Munaqosah::savePesertaMunaqosah');
    $routes->post('munaqosah/save-peserta-multiple', 'Munaqosah::savePesertaMunaqosahMultiple');
    $routes->post('munaqosah/konfirmasi-perbaikan-peserta', 'Munaqosah::konfirmasiPerbaikanPeserta');
    $routes->post('munaqosah/batalkan-peserta', 'Munaqosah::batalkanPeserta');
    $routes->post('munaqosah/aktifkan-peserta', 'Munaqosah::aktifkanPeserta');
    $routes->get('munaqosah/check-data-terkait/(:num)', 'Munaqosah::checkDataTerkait/$1');
    $routes->delete('munaqosah/delete-peserta/(:num)', 'Munaqosah::deletePesertaMunaqosah/$1');
    $routes->delete('munaqosah/delete-peserta-by-santri/(:num)', 'Munaqosah::deletePesertaBySantri/$1');

    // Routes untuk registrasi peserta munaqosah
    $routes->get('munaqosah/registrasi-peserta', 'Munaqosah::registrasiPesertaMunaqosah');
    $routes->get('munaqosah/get-santri-for-registrasi', 'Munaqosah::getSantriForRegistrasi');
    $routes->get('munaqosah/get-list-tpq-with-peserta', 'Munaqosah::getListTpqWithPeserta');
    $routes->post('munaqosah/print-kartu-ujian-per-tpq', 'Munaqosah::printKartuUjianPerTpq');
    $routes->post('munaqosah/process-registrasi-peserta', 'Munaqosah::processRegistrasiPeserta');
    $routes->post('munaqosah/print-kartu-ujian', 'Munaqosah::printKartuUjian');

    // Routes untuk edit peserta munaqosah
    $routes->post('munaqosah/get-detail-santri', 'Munaqosah::getDetailSantri');
    $routes->post('munaqosah/update-santri', 'Munaqosah::updateSantri');

    // Routes untuk input nilai juri
    $routes->get('munaqosah/input-nilai-juri', 'Munaqosah::inputNilaiJuri');
    $routes->get('munaqosah/data-nilai-juri', 'Munaqosah::dataNilaiJuri');
    $routes->post('munaqosah/get-data-nilai-juri', 'Munaqosah::getDataNilaiJuri');
    $routes->post('munaqosah/get-detail-nilai', 'Munaqosah::getDetailNilai');
    $routes->post('munaqosah/update-nilai', 'Munaqosah::updateNilai');
    $routes->post('munaqosah/verify-edit-nilai-credentials', 'Munaqosah::verifyEditNilaiCredentials');
    $routes->post('munaqosah/get-peserta-for-edit-nilai', 'Munaqosah::getPesertaForEditNilai');
    $routes->post('munaqosah/update-nilai-with-reason', 'Munaqosah::updateNilaiWithReason');
    $routes->get('munaqosah/get-current-tahun-ajaran', 'Munaqosah::getCurrentTahunAjaran');
    $routes->post('munaqosah/getAyahByMateri', 'Munaqosah::getAyahByMateri');
    $routes->get('munaqosah/getAyahByMateri', 'Munaqosah::getAyahByMateri');
    $routes->post('munaqosah/cek-peserta', 'Munaqosah::cekPeserta');
    $routes->post('munaqosah/simpan-nilai-juri', 'Munaqosah::simpanNilaiJuri');
    $routes->post('munaqosah/verify-admin-credentials', 'Munaqosah::verifyAdminCredentials');

    // Monitoring Munaqosah
    $routes->get('munaqosah/dashboard-munaqosah', 'Munaqosah::dashboardMunaqosah');
    $routes->get('munaqosah/monitoring', 'Munaqosah::monitoringMunaqosah');
    $routes->get('munaqosah/monitoring-data', 'Munaqosah::getMonitoringData');
    $routes->get('munaqosah/dashboard-monitoring', 'Munaqosah::dashboardMonitoring');
    $routes->get('munaqosah/monitoring-penilaian-juri-pasangan', 'Munaqosah::monitoringPenilaianJuriPasangan');
    $routes->get('munaqosah/monitoring-penilaian-juri-pasangan-data', 'Munaqosah::getMonitoringPenilaianJuriPasanganData');
    $routes->post('munaqosah/delete-nilai-penilaian-juri-pasangan', 'Munaqosah::deleteNilaiPenilaianJuriPasangan');
    $routes->get('munaqosah/get-statistik-group-peserta', 'Munaqosah::getStatistikGroupPeserta');
    $routes->get('munaqosah/get-statistik-per-group-materi', 'Munaqosah::getStatistikPerGroupMateri');
    $routes->get('munaqosah/get-statistik-penilaian-per-juri', 'Munaqosah::getStatistikPenilaianPerJuri');
    $routes->get('munaqosah/get-statistik-penilaian-per-grup-materi-ruangan', 'Munaqosah::getStatistikPenilaianPerGrupMateriRuangan');
    $routes->get('munaqosah/kelulusan', 'Munaqosah::kelulusanUjian');
    $routes->get('munaqosah/kelulusan-simple', 'Munaqosah::kelulusanSimple');
    $routes->get('munaqosah/kelulusan-data', 'Munaqosah::getKelulusanData');
    $routes->get('munaqosah/statistik-hasil', 'Munaqosah::statistikHasil');
    $routes->get('munaqosah/statistik-hasil-data', 'Munaqosah::getStatistikHasilData');
    $routes->get('munaqosah/presentasi-hasil', 'Munaqosah::presentasiHasil');
    $routes->match(['GET', 'POST'], 'munaqosah/presentasi-hasil/data', 'Munaqosah::getStatistikHasilData');
    $routes->get('munaqosah/presentasi-slideshow', 'Munaqosah::presentasiSlideshow');
    $routes->get('munaqosah/statistik-hasil-detail', 'Munaqosah::statistikHasilDetail');
    $routes->get('munaqosah/statistik-hasil-detail-data', 'Munaqosah::getStatistikHasilDetailData');
    $routes->get('munaqosah/statistik-catatan-juri', 'Munaqosah::statistikCatatanJuri');
    $routes->get('munaqosah/statistik-catatan-juri-data', 'Munaqosah::getStatistikCatatanJuriData');
    $routes->get('munaqosah/kelulusan-peserta', 'Munaqosah::kelulusanPesertaUjian');
    $routes->get('munaqosah/export-hasil-munaqosah', 'Munaqosah::exportHasilMunaqosah');
    $routes->get('munaqosah/export-hasil-munaqosah-data', 'Munaqosah::getExportHasilMunaqosahData');
    $routes->get('munaqosah/printKelulusanPesertaUjian', 'Munaqosah::printKelulusanPesertaUjian');

    $routes->get('munaqosah/materi', 'Munaqosah::materiMunaqosah');
    $routes->post('munaqosah/save-materi', 'Munaqosah::saveMateriMunaqosah');
    $routes->post('munaqosah/save-materi-batch', 'Munaqosah::saveMateriBatch');
    $routes->post('munaqosah/save-materi-batch-confirm', 'Munaqosah::saveMateriBatchWithConfirmation');

    // Grup Materi Ujian routes
    $routes->get('munaqosah/grup-materi-ujian', 'Munaqosah::grupMateriUjian');
    $routes->post('munaqosah/save-grup-materi-ujian', 'Munaqosah::saveIdGrupMateriUjian');
    $routes->post('munaqosah/update-grup-materi-ujian/(:num)', 'Munaqosah::updateIdGrupMateriUjian/$1');
    $routes->post('munaqosah/delete-grup-materi-ujian/(:num)', 'Munaqosah::deleteIdGrupMateriUjian/$1');
    $routes->get('munaqosah/get-grup-materi-aktif', 'Munaqosah::getGrupMateriAktif');
    $routes->get('munaqosah/get-next-id-grup-materi-ujian', 'Munaqosah::getNextIdGrupMateriUjian');
    $routes->post('munaqosah/update-materi/(:num)', 'Munaqosah::updateMateriMunaqosah/$1');
    $routes->post('munaqosah/update-status-materi/(:num)', 'Munaqosah::updateStatusMateri/$1');
    $routes->post('munaqosah/update-grup-materi/(:num)', 'Munaqosah::updateGrupMateri/$1');
    $routes->post('munaqosah/save-bobot-batch', 'Munaqosah::saveBobotBatch');
    $routes->post('munaqosah/delete-bobot-by-tahun', 'Munaqosah::deleteBobotByTahun');
    $routes->get('munaqosah/get-default-bobot', 'Munaqosah::getDefaultBobot');
    $routes->get('munaqosah/get-bobot-by-tahun/(:any)', 'Munaqosah::getBobotByTahun/$1');
    $routes->get('munaqosah/get-tahun-ajaran-options', 'Munaqosah::getTahunAjaranOptions');
    $routes->post('munaqosah/duplicate-bobot-data', 'Munaqosah::duplicateBobotData');
    $routes->post('munaqosah/duplicate-default-bobot', 'Munaqosah::duplicateDefaultBobot');
    $routes->post('munaqosah/delete-materi/(:num)', 'Munaqosah::deleteMateriMunaqosah/$1');

    // API Routes
    $routes->get('munaqosah/api/santri/(:num)/(:num)', 'Munaqosah::getSantriData/$1/$2');
    $routes->get('munaqosah/api/tpq', 'Munaqosah::getTpqData');
    $routes->get('munaqosah/api/guru', 'Munaqosah::getGuruData');
    $routes->get('munaqosah/api/materi', 'Munaqosah::getMateriData');
    $routes->get('munaqosah/api/statistik', 'Munaqosah::getStatistikData');
    $routes->get('munaqosah/api/nilai/(:segment)', 'Munaqosah::getNilaiByPeserta/$1');
    $routes->get('munaqosah/api/antrian/(:segment)', 'Munaqosah::getAntrianByStatus/$1');
    $routes->get('munaqosah/api/bobot/(:segment)', 'Munaqosah::getBobotByTahunAjaran/$1');
    $routes->get('munaqosah/api/peserta/(:segment)', 'Munaqosah::getPesertaByTpq/$1');

    // Juri Munaqosah Routes
    $routes->post('munaqosah/print-info-juri', 'Munaqosah::printInfoJuri');
    $routes->post('munaqosah/print-all-info-juri', 'Munaqosah::printAllInfoJuri');
    $routes->get('munaqosah/juri', 'Munaqosah::listUserJuriMunaqosah');
    $routes->get('munaqosah/get-juri-data', 'Munaqosah::getJuriData');
    $routes->get('munaqosah/get-grup-materi-ujian', 'Munaqosah::getGrupMateriUjian');
    $routes->get('munaqosah/get-tpq-data-juri', 'Munaqosah::getTpqDataForJuri');
    $routes->post('munaqosah/generate-username-juri', 'Munaqosah::generateUsernameJuri');
    $routes->post('munaqosah/save-juri', 'Munaqosah::saveJuri');
    $routes->post('munaqosah/update-room-juri/(:num)', 'Munaqosah::updateRoomJuri/$1');
    $routes->post('munaqosah/updateRoomJuri/(:num)', 'Munaqosah::updateRoomJuri/$1');
    $routes->post('munaqosah/delete-juri/(:num)', 'Munaqosah::deleteJuri/$1');
    $routes->post('munaqosah/update-password-juri/(:num)', 'Munaqosah::updatePasswordJuri/$1');
    $routes->post('munaqosah/update-nama-juri/(:num)', 'Munaqosah::updateNamaJuri/$1');

    // Administrasi Pelaksanaan Munaqosah Routes
    $routes->get('munaqosah/administrasi', 'Munaqosah::administrasiPelaksanaan');
    $routes->match(['GET', 'POST'], 'munaqosah/print-label-ruangan', 'Munaqosah::printLabelRuangan');
    $routes->match(['GET', 'POST'], 'munaqosah/print-lembar-imla', 'Munaqosah::printLembarImla');
    $routes->match(['GET', 'POST'], 'munaqosah/print-klasifikasi-nilai', 'Munaqosah::printKlasifikasiNilai');
    $routes->match(['GET', 'POST'], 'munaqosah/print-rekap-ruangan-juri', 'Munaqosah::printRekapRuanganJuri');
    $routes->match(['GET', 'POST'], 'munaqosah/print-absensi-peserta', 'Munaqosah::printAbsensiPeserta');
    $routes->match(['GET', 'POST'], 'munaqosah/print-label-antrian', 'Munaqosah::printLabelAntrian');
    $routes->match(['GET', 'POST'], 'munaqosah/print-list-peserta-jadwal', 'Munaqosah::printListPesertaJadwal');
    $routes->match(['GET', 'POST'], 'munaqosah/print-rekap-serah-terima-kartu', 'Munaqosah::printRekapSerahTerimaKartu');
    $routes->match(['GET', 'POST'], 'munaqosah/print-kartu-ujian-jadwal', 'Munaqosah::printKartuUjianJadwal');

    // Panitia Munaqosah Routes
    $routes->post('munaqosah/generate-username-panitia', 'Munaqosah::generateUsernamePanitia');
    $routes->post('munaqosah/save-panitia', 'Munaqosah::savePanitia');
    $routes->post('munaqosah/update-room-panitia/(:num)', 'Munaqosah::updateRoomPanitia/$1');
    $routes->post('munaqosah/delete-panitia/(:num)', 'Munaqosah::deletePanitia/$1');
    $routes->post('munaqosah/update-password-panitia/(:num)', 'Munaqosah::updatePasswordPanitia/$1');

    // Kategori Materi Routes
    $routes->get('kategori-materi', 'KategoriMateri::index');
    $routes->get('kategori-materi/get-kategori-materi', 'KategoriMateri::getKategoriMateri');
    $routes->post('kategori-materi/saveKategoriMateri', 'KategoriMateri::saveKategoriMateri');
    $routes->post('kategori-materi/updateKategoriMateri/(:num)', 'KategoriMateri::updateKategoriMateri/$1');
    $routes->delete('kategori-materi/deleteKategoriMateri/(:num)', 'KategoriMateri::deleteKategoriMateri/$1');
    $routes->get('kategori-materi/get-kategori-materi-dropdown', 'KategoriMateri::getKategoriMateriForDropdown');

    // Kelas Materi Pelajaran Routes
    $routes->get('kelasMateriPelajaran/getStatistik', 'KelasMateriPelajaran::getStatistik');
    $routes->post('kelasMateriPelajaran/checkUrutanMateri', 'KelasMateriPelajaran::checkUrutanMateri');

    // Kategori Kesalahan Routes
    $routes->get('munaqosah/list-kategori-kesalahan', 'Munaqosah::listKategoriKesalahan');
    $routes->get('munaqosah/get-kategori-kesalahan', 'Munaqosah::getKategoriKesalahan');
    $routes->get('munaqosah/get-kategori-materi-dropdown', 'KategoriMateri::getKategoriMateriForDropdown');
    $routes->post('munaqosah/save-kategori-kesalahan', 'Munaqosah::saveKategoriKesalahan');
    $routes->post('munaqosah/update-kategori-kesalahan/(:num)', 'Munaqosah::updateKategoriKesalahan/$1');
    $routes->delete('munaqosah/delete-kategori-kesalahan/(:num)', 'Munaqosah::deleteKategoriKesalahan/$1');
    $routes->get('munaqosah/get-error-categories-by-kategori', 'Munaqosah::getErrorCategoriesByKategori');

    // Konfigurasi Munaqosah Routes
    $routes->get('munaqosah/list-konfigurasi-munaqosah', 'Munaqosah::listKonfigurasiMunaqosah');
    $routes->post('munaqosah/save-konfigurasi', 'Munaqosah::saveKonfigurasi');
    $routes->post('munaqosah/update-konfigurasi/(:num)', 'Munaqosah::updateKonfigurasi/$1');
    $routes->post('munaqosah/duplicate-konfigurasi', 'Munaqosah::duplicateKonfigurasi');
    $routes->post('munaqosah/delete-konfigurasi/(:num)', 'Munaqosah::deleteKonfigurasi/$1');
    $routes->post('munaqosah/toggle-aktive-tombol-kelulusan', 'Munaqosah::toggleAktiveTombolKelulusan');

    // Tools Setting Routes
    $routes->post('tools/save-tools', 'Tools::saveTools');
    $routes->post('tools/update-tools/(:num)', 'Tools::updateTools/$1');
    $routes->post('tools/duplicate-tools', 'Tools::duplicateTools');
    $routes->post('tools/delete-tools/(:num)', 'Tools::deleteTools/$1');
    $routes->get('tools/pengaturan-rangking', 'Tools::pengaturanRangking');
    $routes->post('tools/save-pengaturan-rangking', 'Tools::savePengaturanRangking');
    $routes->get('tools/pengaturan-haskey', 'Tools::pengaturanHasKey');
    $routes->post('tools/save-pengaturan-haskey', 'Tools::savePengaturanHasKey');

    // Extra Routes (Download Kustomisasi)
    $routes->get('extra/showDownload', 'Extra::showDownload');
    $routes->post('extra/previewDownload', 'Extra::previewDownload');

    // Jadwal Peserta Ujian Routes
    $routes->get('munaqosah/jadwal-peserta-ujian', 'Munaqosah::jadwalPesertaUjian');
    $routes->get('munaqosah/get-jadwal-peserta-ujian', 'Munaqosah::getJadwalPesertaUjian');
    $routes->post('munaqosah/save-jadwal-peserta-ujian', 'Munaqosah::saveJadwalPesertaUjian');
    $routes->post('munaqosah/update-jadwal-peserta-ujian/(:num)', 'Munaqosah::updateJadwalPesertaUjian/$1');
    $routes->post('munaqosah/move-group-jadwal-peserta-ujian', 'Munaqosah::moveGroupJadwalPesertaUjian');
    $routes->get('munaqosah/get-tpq-peserta-for-generate', 'Munaqosah::getTpqPesertaForGenerate');
    $routes->post('munaqosah/save-generated-jadwal', 'Munaqosah::saveGeneratedJadwal');
    $routes->match(['GET', 'POST'], 'munaqosah/migrate-haskey-10', 'Munaqosah::migrateHasKeyTo10Chars');
    $routes->get('munaqosah/delete-jadwal-peserta-ujian/(:num)', 'Munaqosah::deleteJadwalPesertaUjian/$1');
    $routes->get('munaqosah/get-tpq-from-peserta', 'Munaqosah::getTpqFromPeserta');
    $routes->get('munaqosah/print-jadwal-peserta', 'Munaqosah::printJadwalPeserta');
    $routes->get('munaqosah/printInstruksiVerifikasi/(:num)', 'Munaqosah::printInstruksiVerifikasi/$1');
    $routes->get('munaqosah/printInstruksiVerifikasiAll', 'Munaqosah::printInstruksiVerifikasiAll');

    // API Routes untuk data master
    $routes->get('backend/tpq/get-all', 'Tpq::getAll');

    // Reset Nilai Routes
    $routes->get('nilai/resetNilaiIndex', 'ResetNilaiIndex::index');
    $routes->get('nilai/resetNilai', 'ResetNilai::index');
    $routes->get('resetNilai', 'ResetNilai::index');
    $routes->post('resetNilai/getCount', 'ResetNilai::getCount');
    $routes->post('resetNilai/reset', 'ResetNilai::reset');

    // Reset Nilai Munaqosah Routes
    $routes->get('nilai/resetNilaiMunaqosah', 'ResetNilaiMunaqosah::index');
    $routes->post('nilai/resetNilaiMunaqosah/getCount', 'ResetNilaiMunaqosah::getCount');
    $routes->post('nilai/resetNilaiMunaqosah/delete', 'ResetNilaiMunaqosah::reset');

    // Reset Nilai Sertifikasi Routes
    $routes->get('nilai/resetNilaiSertifikasi', 'ResetNilaiSertifikasi::index');
    $routes->post('nilai/resetNilaiSertifikasi/getCount', 'ResetNilaiSertifikasi::getCount');
    $routes->post('nilai/resetNilaiSertifikasi/delete', 'ResetNilaiSertifikasi::delete');

    // Sertifikasi Routes
    $routes->get('sertifikasi/dashboard', 'Sertifikasi::dashboard');
    $routes->get('sertifikasi/dashboard-admin', 'Sertifikasi::dashboardAdmin');
    $routes->get('sertifikasi/dashboardPanitiaSertifikasi', 'Sertifikasi::dashboardPanitiaSertifikasi');
    $routes->get('sertifikasi/inputNilaiSertifikasi', 'Sertifikasi::inputNilaiSertifikasi');
    $routes->get('sertifikasi/nilaiPesertaSertifikasi', 'Sertifikasi::nilaiPesertaSertifikasi');
    $routes->get('sertifikasi/listPesertaSertifikasi', 'Sertifikasi::listPesertaSertifikasi');
    $routes->get('sertifikasi/getNextNoPeserta', 'Sertifikasi::getNextNoPeserta');
    $routes->post('sertifikasi/storePesertaSertifikasi', 'Sertifikasi::storePesertaSertifikasi');
    $routes->get('sertifikasi/listNilaiSertifikasi', 'Sertifikasi::listNilaiSertifikasi');
    $routes->get('sertifikasi/listJuriSertifikasi', 'Sertifikasi::listJuriSertifikasi');
    $routes->get('sertifikasi/createJuriSertifikasi', 'Sertifikasi::createJuriSertifikasi');
    $routes->get('sertifikasi/editJuriSertifikasi/(:num)', 'Sertifikasi::editJuriSertifikasi/$1');
    $routes->post('sertifikasi/cekPeserta', 'Sertifikasi::cekPeserta');
    $routes->post('sertifikasi/simpanNilai', 'Sertifikasi::simpanNilai');
    $routes->post('sertifikasi/updateNilai', 'Sertifikasi::updateNilai');
    $routes->post('sertifikasi/restoreNilai', 'Sertifikasi::restoreNilai');
    $routes->post('sertifikasi/getCatatan', 'Sertifikasi::getCatatan');
    $routes->get('sertifikasi/getCatatan', 'Sertifikasi::getCatatan');
    $routes->post('sertifikasi/generateNextUsernameJuri', 'Sertifikasi::generateNextUsernameJuri');
    $routes->post('sertifikasi/storeJuriSertifikasi', 'Sertifikasi::storeJuriSertifikasi');
    $routes->post('sertifikasi/updateJuriSertifikasi/(:num)', 'Sertifikasi::updateJuriSertifikasi/$1');
    $routes->post('sertifikasi/deleteJuriSertifikasi/(:num)', 'Sertifikasi::deleteJuriSertifikasi/$1');

    // Profile Routes
    $routes->get('pages/profil', 'Pages::profil');
    $routes->post('pages/updateProfil', 'Pages::updateProfil');
    $routes->post('pages/resetPassword', 'Pages::resetPassword');
    $routes->post('pages/uploadPhotoProfil', 'Pages::uploadPhotoProfil');

    // Search Routes
    $routes->get('search', 'Search::index');
    $routes->get('search/index', 'Search::index');

    // MyAuth Management Routes (Admin only)
    $routes->get('auth', 'Auth::index');
    $routes->get('auth/users', 'Auth::users');
    $routes->get('auth/groups', 'Auth::groups');
    $routes->get('auth/permissions', 'Auth::permissions');
    $routes->get('auth/loginAttempts', 'Auth::loginAttempts');
    $routes->get('auth/passwordResets', 'Auth::passwordResets');
    $routes->get('auth/onlineUsers', 'Auth::onlineUsers');
    $routes->get('auth/frequentLoginUsers', 'Auth::frequentLoginUsers');
    $routes->get('auth/getUser/(:num)', 'Auth::getUser/$1');
    $routes->get('auth/getGroup/(:num)', 'Auth::getGroup/$1');
    $routes->post('auth/updateUserGroups', 'Auth::updateUserGroups');
    $routes->post('auth/resetPassword', 'Auth::resetPassword');
    $routes->post('auth/createGroup', 'Auth::createGroup');
    $routes->post('auth/updateGroup', 'Auth::updateGroup');
    $routes->get('auth/deleteGroup/(:num)', 'Auth::deleteGroup/$1');
    $routes->post('auth/updateGroupPermissions', 'Auth::updateGroupPermissions');
    $routes->post('auth/createPermission', 'Auth::createPermission');
    $routes->post('auth/updatePermission', 'Auth::updatePermission');
    $routes->get('auth/deletePermission/(:num)', 'Auth::deletePermission/$1');

    // Islamic API Routes (Jadwal Sholat & Al-Qur'an)
    $routes->get('jadwal-sholat', 'IslamicController::jadwalSholatByCity');
    $routes->get('jadwal-sholat/(:segment)', 'IslamicController::jadwalSholatByCity/$1');
    $routes->get('jadwal-sholat/(:segment)/(:segment)', 'IslamicController::jadwalSholatByCoordinate/$1/$2');
    $routes->get('surah', 'IslamicController::surah');
    $routes->get('surah/(:num)', 'IslamicController::surah/$1');
    $routes->get('surah/(:num)/(:num)/(:num)', 'IslamicController::ayah/$1/$2/$3'); // Range ayat: surah/start/end
    $routes->get('surah/(:num)/(:num)', 'IslamicController::ayah/$1/$2'); // Single ayat
    $routes->get('ayah', 'IslamicController::ayah');
    $routes->get('quran/search', 'IslamicController::searchQuran');
});

$routes->get('signature/validateSignature/(:segment)', 'Frontend\\Signature::validateSignature/$1');
$routes->get('signature/santri/(:num)', 'Frontend\\Signature::getSignaturesBySantri/$1');
$routes->get('signature/guru/(:num)', 'Frontend\\Signature::getSignaturesByGuru/$1');
$routes->get('signature/tpq/(:num)', 'Frontend\\Signature::getSignaturesByTpq/$1');

// Certificate Template Routes
$routes->group('backend/perlombaan', ['namespace' => 'App\Controllers\Backend'], function ($routes) {
    $routes->get('template-sertifikat', 'Perlombaan::templateSertifikat');
    $routes->get('template-sertifikat/(:num)', 'Perlombaan::templateSertifikat/$1');
    $routes->post('upload-template', 'Perlombaan::uploadTemplate');
    $routes->post('delete-template/(:num)', 'Perlombaan::deleteTemplate/$1');
    $routes->post('update-template', 'Perlombaan::updateTemplate');
    $routes->get('configure-fields/(:num)', 'Perlombaan::configureFields/$1');
    $routes->post('save-field-config', 'Perlombaan::saveFieldConfig');
    $routes->post('delete-field/(:num)', 'Perlombaan::deleteField/$1');
    $routes->get('get-available-fields', 'Perlombaan::getAvailableFields');
    $routes->get('download-sertifikat/(:num)', 'Perlombaan::downloadSertifikat/$1');
    $routes->get('preview-sertifikat/(:num)', 'Perlombaan::previewCertificate/$1');
    $routes->post('batch-download-sertifikat', 'Perlombaan::batchDownloadSertifikat');
    $routes->get('check-certificate-template/(:num)', 'Perlombaan::checkCertificateTemplate/$1');
    $routes->post('uploadSignatureImage', 'Perlombaan::uploadSignatureImage');
});

// Public Teacher Attendance Routes
$routes->get('presensi/(:segment)', 'AbsensiGuru::index/$1');
$routes->post('presensi/hadir', 'AbsensiGuru::hadir');

// Public Student Attendance (Link)
$routes->get('absensi/haskey/logout/(:segment)', 'Frontend\AbsensiSantri::logout/$1');
$routes->get('absensi/haskey/getTanggalBelumAbsen', 'Frontend\AbsensiSantri::getTanggalBelumAbsen');
$routes->get('absensi/haskey/(:segment)', 'Frontend\AbsensiSantri::index/$1');
$routes->post('absensi/haskey/simpan', 'Frontend\AbsensiSantri::simpanAbsensi');
$routes->post('absensi/haskey/update', 'Frontend\AbsensiSantri::updateSingleAbsensi');

// Admin/Operator Activity/Event Routes
$routes->group('backend', ['namespace' => 'App\Controllers\Backend'], function ($routes) {
    // Guru Statistik Presensi
    $routes->get('guru/statistik-presensi', 'Guru::statistikPresensi');
    
    // Guru Ubah Absensi
    $routes->get('guru/ubah-absensi', 'Guru::ubahAbsensi');
    $routes->get('guru/search-guru', 'Guru::searchGuru');
    $routes->get('guru/get-absensi-data', 'Guru::getAbsensiGuruData');
    $routes->get('guru/get-dates-by-kegiatan', 'Guru::getDatesByKegiatan');
    $routes->get('guru/get-schedule-list', 'Guru::getScheduleList');
    $routes->get('guru/get-bulk-absensi-data', 'Guru::getBulkAbsensiData');
    $routes->post('guru/update-absensi', 'Guru::updateAbsensiGuru');

    // Guru Lampiran Custom Settings (Admin Only)
    $routes->post('guru/save-lampiran-setting', 'Guru::saveLampiranSetting');
    $routes->post('guru/toggle-lampiran-setting', 'Guru::toggleLampiranSetting');
    $routes->post('guru/delete-lampiran-setting', 'Guru::deleteLampiranSetting');
    $routes->post('guru/save-lampiran-print-config', 'Guru::saveLampiranPrintConfig');
    $routes->get('guru/check-delete-safety/(:segment)', 'Guru::checkDeleteSafety/$1');
    $routes->post('guru/nonaktifkan/(:segment)', 'Guru::nonaktifkan/$1');
    $routes->get('guru/validasiDataGuru', 'Guru::validasiDataGuru');
    $routes->get('guru/perbandinganDataGuru/(:segment)', 'Guru::perbandinganDataGuru/$1');
    $routes->post('guru/saveValidasiGuru', 'Guru::saveValidasiGuru');
    $routes->post('guru/restoreValidasiMandiri', 'Guru::restoreValidasiMandiri');
    $routes->get('guru/validasiMandiriAdmin', 'Guru::validasiMandiriAdmin');
    $routes->post('guru/saveValidasiMandiriConfig', 'Guru::saveValidasiMandiriConfig');
    $routes->post('guru/resetValidasiMandiri', 'Guru::resetValidasiMandiri');
    $routes->get('guru/preview-ubah-nik/(:segment)', 'Guru::previewUbahNik/$1');
    $routes->post('guru/ubah-nik', 'Guru::ubahNik');
    $routes->get('wilayah/provinces', 'Wilayah::provinces');
    $routes->get('wilayah/regencies/(:segment)', 'Wilayah::regencies/$1');
    $routes->get('wilayah/districts/(:segment)', 'Wilayah::districts/$1');
    $routes->get('wilayah/villages/(:segment)', 'Wilayah::villages/$1');

    // Daftar Peserta Insentif Dinamis (Admin Only)
    $routes->get('insentif', 'InsentifPeserta::index');
    $routes->get('insentif/pembagian', 'InsentifPembagian::index');
    $routes->post('insentif/pembagian/save-kuota', 'InsentifPembagian::saveKuota');
    $routes->post('insentif/pembagian/copy-kuota', 'InsentifPembagian::copyKuotaTahun');
    $routes->post('insentif/pembagian/save-periode', 'InsentifPembagian::savePeriode');
    $routes->post('insentif/pembagian/toggle-settlement', 'InsentifPembagian::toggleSettlement');
    $routes->post('insentif/pembagian/delete-periode', 'InsentifPembagian::deletePeriode');
    $routes->get('insentif/pembagian/export-excel', 'InsentifPembagian::exportExcel');
    $routes->post('insentif/save-list', 'InsentifPeserta::saveList');
    $routes->post('insentif/duplicate-list/(:num)', 'InsentifPeserta::duplicateList/$1');
    $routes->post('insentif/delete-list/(:num)', 'InsentifPeserta::deleteList/$1');
    $routes->get('insentif/guru-candidates', 'InsentifPeserta::guruCandidates');
    $routes->post('insentif/add-peserta', 'InsentifPeserta::addPeserta');
    $routes->post('insentif/update-peserta-kategori', 'InsentifPeserta::updatePesertaKategori');
    $routes->post('insentif/remove-peserta', 'InsentifPeserta::removePeserta');
    $routes->post('insentif/save-berkas-setting', 'InsentifPeserta::saveBerkasSetting');
    $routes->post('insentif/save-berkas-master', 'InsentifPeserta::saveBerkasMaster');
    $routes->post('insentif/toggle-berkas-master', 'InsentifPeserta::toggleBerkasMaster');
    $routes->post('insentif/delete-berkas-master', 'InsentifPeserta::deleteBerkasMaster');
    $routes->post('insentif/sync-berkas-master', 'InsentifPeserta::syncBerkasMaster');
    $routes->post('insentif/save-kategori', 'InsentifPeserta::saveKategori');
    $routes->post('insentif/toggle-kategori', 'InsentifPeserta::toggleKategori');
    $routes->post('insentif/delete-kategori', 'InsentifPeserta::deleteKategori');
    $routes->get('insentif/export-excel/(:num)', 'InsentifPeserta::exportExcel/$1');
    $routes->get('insentif/export-pdf/(:num)', 'InsentifPeserta::exportPdf/$1');
    $routes->post('insentif/save-surat-preset', 'InsentifPeserta::saveSuratPreset');
    $routes->post('insentif/delete-surat-preset', 'InsentifPeserta::deleteSuratPreset');
    $routes->post('insentif/set-default-surat-preset', 'InsentifPeserta::setDefaultSuratPreset');
    $routes->post('insentif/set-list-surat-preset', 'InsentifPeserta::setListSuratPreset');
    $routes->post('insentif/save-excel-preset', 'InsentifPeserta::saveExcelPreset');
    $routes->post('insentif/delete-excel-preset', 'InsentifPeserta::deleteExcelPreset');
    $routes->post('insentif/set-default-excel-preset', 'InsentifPeserta::setDefaultExcelPreset');
    $routes->post('insentif/set-list-excel-preset', 'InsentifPeserta::setListExcelPreset');
    $routes->post('insentif/preview-excel', 'InsentifPeserta::previewExcel');
    $routes->get('insentif/coverage', 'InsentifPeserta::coverage');
    $routes->post('insentif/set-guru-status-peg', 'InsentifPeserta::setGuruStatusPeg');
    
    // Absensi Link Management
    $routes->get('absensi/link', 'Absensi::linkIndex');
    $routes->get('absensi/link/new', 'Absensi::linkNew');
    $routes->post('absensi/link/create', 'Absensi::linkCreate');
    $routes->get('absensi/link/edit/(:num)', 'Absensi::linkEdit/$1');
    $routes->post('absensi/link/update/(:num)', 'Absensi::linkUpdate/$1');
    $routes->get('absensi/link/delete/(:num)', 'Absensi::linkDelete/$1');
    $routes->get('absensi/link/regenerate/(:num)', 'Absensi::linkRegenerate/$1');
    
    $routes->resource('kegiatan-absensi', ['controller' => 'KegiatanAbsensi']);
    $routes->post('kegiatan-absensi/active/(:num)', 'KegiatanAbsensi::setActive/$1');

    // Documentation Routes
    $routes->get('dokumentasi/absensi-guru', 'Dokumentasi::alurAbsensiGuru');
    $routes->get('dokumentasi/membuat-absensi', 'Dokumentasi::prosesMembuatAbsensi');
    
    // Dokumentasi Perlombaan
    $routes->get('dokumentasi/perlombaan', 'Dokumentasi::perlombaan');
    $routes->get('dokumentasi/perlombaan/setup', 'Dokumentasi::perlombaanSetup');
    $routes->get('dokumentasi/perlombaan/pelaksanaan', 'Dokumentasi::perlombaanPelaksanaan');
    $routes->get('dokumentasi/perlombaan/juri', 'Dokumentasi::perlombaanJuri');
    // Dokumentasi Munaqosah
    $routes->get('dokumentasi/munaqosah', 'Dokumentasi::munaqosah');
    $routes->get('dokumentasi/munaqosah/setup', 'Dokumentasi::munaqosahSetup');
    $routes->get('dokumentasi/munaqosah/registrasi', 'Dokumentasi::munaqosahRegistrasi');
    $routes->get('dokumentasi/munaqosah/penilaian', 'Dokumentasi::munaqosahPenilaian');
    $routes->get('dokumentasi/munaqosah/kelulusan-public', 'Dokumentasi::munaqosahKelulusan');
    $routes->get('dokumentasi/absensi-santri-public', 'Dokumentasi::absensiSantriPublic');
    $routes->get('dokumentasi/santri-verifikasi', 'Dokumentasi::santriVerifikasi');
    $routes->get('dokumentasi/santri-naik-kelas', 'Dokumentasi::santriNaikKelas');
    // Dokumentasi Guru
    $routes->get('dokumentasi/guru-berkas-lampiran', 'Dokumentasi::guruBerkasLampiran');
    // Dokumentasi Lucky Draw
    $routes->get('dokumentasi/luckydraw', 'Dokumentasi::luckydraw');
});

// Lucky Draw Routes
// Frontend
$routes->get('luckydraw', 'Frontend\Luckydraw::index');
$routes->get('luckydraw/pilih', 'Frontend\Luckydraw::pilih');
$routes->get('luckydraw/pilih/set/(:num)', 'Frontend\Luckydraw::set/$1');
$routes->post('luckydraw/search', 'Frontend\Luckydraw::search');
$routes->get('luckydraw/list', 'Frontend\Luckydraw::list');

// Backend
$routes->group('backend/luckydraw', ['namespace' => 'App\Controllers\Backend\Luckydraw'], function ($routes) {
    // Pilih Kegiatan
    $routes->get('pilih', 'PilihKegiatan::index');
    $routes->get('pilih/set/(:num)', 'PilihKegiatan::set/$1');

    // Manajemen Kegiatan (Admin)
    $routes->get('kegiatan', 'LuckydrawKegiatan::index');
    $routes->get('kegiatan/create', 'LuckydrawKegiatan::create');
    $routes->post('kegiatan/store', 'LuckydrawKegiatan::store');
    $routes->post('kegiatan/updateStatus', 'LuckydrawKegiatan::updateStatus');
    $routes->get('kegiatan/edit/(:num)', 'LuckydrawKegiatan::edit/$1');
    $routes->post('kegiatan/update/(:num)', 'LuckydrawKegiatan::update/$1');
    $routes->post('kegiatan/delete/(:num)', 'LuckydrawKegiatan::delete/$1');

    // Manajemen Panitia (Admin)
    $routes->get('panitia', 'LuckydrawPanitia::index');
    $routes->get('panitia/create', 'LuckydrawPanitia::create');
    $routes->post('panitia/store', 'LuckydrawPanitia::store');
    $routes->get('panitia/edit/(:num)', 'LuckydrawPanitia::edit/$1');
    $routes->post('panitia/update/(:num)', 'LuckydrawPanitia::update/$1');
    $routes->post('panitia/delete/(:num)', 'LuckydrawPanitia::delete/$1');
});

$routes->group('backend/luckydraw', ['namespace' => 'App\Controllers\Backend\Luckydraw', 'filter' => 'luckydrawKegiatan'], function ($routes) {
    // Barang
    $routes->get('barang', 'LuckydrawBarang::index');
    $routes->post('barang/store', 'LuckydrawBarang::store');
    $routes->post('barang/update/(:num)', 'LuckydrawBarang::update/$1');
    $routes->get('barang/delete/(:num)', 'LuckydrawBarang::delete/$1');

    // Undian / Pemenang
    $routes->get('undian', 'LuckydrawUndian::index');
    $routes->post('undian/store', 'LuckydrawUndian::store');
    $routes->get('undian/verifikasi', 'LuckydrawUndian::verifikasi');
    $routes->post('undian/serah-terima', 'LuckydrawUndian::prosesSerahTerima');
    $routes->get('undian/semua', 'LuckydrawUndian::semuaPemenang');
    $routes->get('undian/control-reset', 'LuckydrawUndian::controlReset');
    $routes->post('undian/proses-reset', 'LuckydrawUndian::prosesReset');
    $routes->get('undian/get-barang-by-kegiatan/(:num)', 'LuckydrawUndian::getBarangByKegiatan/$1');
    $routes->get('undian/export-pdf', 'LuckydrawUndian::exportPdf');

    // Dashboard Panitia Lucky Draw
    $routes->get('dashboard/pemenang', 'LuckydrawUndian::dashboardPemenang');
    $routes->get('dashboard/verifikasi', 'LuckydrawUndian::dashboardVerifikasi');
    $routes->get('dashboard/admin', 'LuckydrawUndian::dashboardAdmin');
});
// ==========================================
// Survey Routes
// ==========================================

// Public Survey Routes (tanpa login)
$routes->get('survey/(:segment)/terima-kasih', 'Frontend\SurveyPublic::thankYou/$1');
$routes->get('survey/(:segment)/hasil', 'Frontend\SurveyPublic::results/$1');
$routes->get('survey/(:segment)/filling-status-data', 'Frontend\SurveyPublic::getPublicFillingStatusData/$1');
$routes->post('survey/submit', 'Frontend\SurveyPublic::submit');
$routes->post('survey/api/master', 'Frontend\SurveyPublic::getMasterData');
$routes->post('survey/api/upload', 'Frontend\SurveyPublic::uploadFile');
$routes->post('survey/api/check-duplicate', 'Frontend\SurveyPublic::checkDuplicate');
$routes->get('survey/(:segment)', 'Frontend\SurveyPublic::index/$1');

// Backend Survey Routes (Admin + Operator)
$routes->group('backend/survey', ['namespace' => 'App\Controllers\Backend\Survey'], function ($routes) {
    // Dashboard & CRUD
    $routes->get('/', 'Survey::index');
    $routes->get('create', 'Survey::create');
    $routes->post('store', 'Survey::store');
    $routes->get('edit/(:num)', 'Survey::edit/$1');
    $routes->post('update/(:num)', 'Survey::update/$1');
    $routes->post('delete/(:num)', 'Survey::delete/$1');
    $routes->post('duplicate/(:num)', 'Survey::duplicate/$1');
    $routes->post('toggle-status', 'Survey::toggleStatus');
    $routes->get('preview/(:num)', 'Survey::preview/$1');
    $routes->get('settings/(:num)', 'Survey::settings/$1');
    $routes->post('save-settings/(:num)', 'Survey::saveSettings/$1');

    // Form Builder API (AJAX)
    $routes->get('builder/data/(:num)', 'SurveyBuilder::getFormData/$1');
    $routes->post('builder/save-section', 'SurveyBuilder::saveSection');
    $routes->post('builder/delete-section/(:num)', 'SurveyBuilder::deleteSection/$1');
    $routes->post('builder/save-question', 'SurveyBuilder::saveQuestion');
    $routes->post('builder/delete-question/(:num)', 'SurveyBuilder::deleteQuestion/$1');
    $routes->post('builder/duplicate-question/(:num)', 'SurveyBuilder::duplicateQuestion/$1');
    $routes->post('builder/reorder', 'SurveyBuilder::reorderItems');
    $routes->post('builder/save-options', 'SurveyBuilder::saveOptions');
    $routes->post('builder/upload-image', 'SurveyBuilder::uploadImage');
    $routes->get('builder/master-tpq', 'SurveyBuilder::getMasterTpq');
    $routes->get('builder/master-guru/(:segment)', 'SurveyBuilder::getMasterGuru/$1');
    $routes->get('builder/master-santri/(:segment)', 'SurveyBuilder::getMasterSantri/$1');

    // Results
    $routes->get('results/(:num)', 'SurveyResult::index/$1');
    $routes->get('results/summary/(:num)', 'SurveyResult::summary/$1');
    $routes->get('results/responses/(:num)', 'SurveyResult::responses/$1');
    $routes->get('results/view-response/(:num)', 'SurveyResult::viewResponse/$1');
    $routes->get('results/edit-response/(:num)', 'SurveyResult::editResponse/$1');
    $routes->post('results/update-response/(:num)', 'SurveyResult::updateResponse/$1');
    $routes->post('results/delete-response/(:num)', 'SurveyResult::deleteResponse/$1');
    $routes->post('results/reset-responses/(:num)', 'SurveyResult::resetResponses/$1');
    $routes->get('results/export-excel/(:num)', 'SurveyResult::exportExcel/$1');
    $routes->get('results/export-pdf/(:num)', 'SurveyResult::exportPdf/$1');
    $routes->get('results/chart-data/(:num)', 'SurveyResult::getChartData/$1');
    $routes->get('results/dynamic-table/(:num)', 'SurveyResult::dynamicTable/$1');
    
    // Filling Status & Public Result Settings
    $routes->get('results/filling-status/(:num)', 'SurveyResult::fillingStatus/$1');
    $routes->get('results/filling-status-data/(:num)', 'SurveyResult::getFillingStatusData/$1');
    $routes->get('results/public-settings/(:num)', 'SurveyResult::publicResultSettings/$1');
    $routes->post('results/save-public-settings/(:num)', 'SurveyResult::savePublicResultSettings/$1');
});

// ===========================================================
// UJIAN MDTA — Phase 2: Paket Soal & Bank Soal
// ===========================================================
$routes->get('backend/ujian-mdta', 'Backend\UjianMdta::index');

// Paket Soal
$routes->get('backend/ujian-mdta/paket', 'Backend\UjianMdta::daftarPaket');
$routes->get('backend/ujian-mdta/paket/arsip', 'Backend\UjianMdta::arsipPaket');
$routes->get('backend/ujian-mdta/paket/create', 'Backend\UjianMdta::createPaket');
$routes->post('backend/ujian-mdta/paket/save', 'Backend\UjianMdta::savePaket');
$routes->get('backend/ujian-mdta/paket/edit/(:num)', 'Backend\UjianMdta::editPaket/$1');
$routes->post('backend/ujian-mdta/paket/update/(:num)', 'Backend\UjianMdta::updatePaket/$1');
$routes->post('backend/ujian-mdta/paket/delete/(:num)', 'Backend\UjianMdta::deletePaket/$1');
$routes->post('backend/ujian-mdta/paket/duplikasi/(:num)', 'Backend\UjianMdta::duplikasiPaket/$1');
$routes->post('backend/ujian-mdta/paket/arsipkan/(:num)', 'Backend\UjianMdta::arsipkanPaket/$1');
$routes->post('backend/ujian-mdta/paket/restore/(:num)', 'Backend\UjianMdta::restorePaket/$1');
$routes->get('backend/ujian-mdta/paket/preview/(:num)', 'Backend\UjianMdta::previewPaket/$1');

// Soal dalam Paket
$routes->get('backend/ujian-mdta/paket/(:num)/soal', 'Backend\UjianMdta::daftarSoal/$1');
$routes->get('backend/ujian-mdta/paket/(:num)/soal/create', 'Backend\UjianMdta::createSoal/$1');
$routes->post('backend/ujian-mdta/paket/(:num)/soal/save', 'Backend\UjianMdta::saveSoal/$1');
$routes->get('backend/ujian-mdta/soal/edit/(:num)', 'Backend\UjianMdta::editSoal/$1');
$routes->post('backend/ujian-mdta/soal/update/(:num)', 'Backend\UjianMdta::updateSoal/$1');
$routes->post('backend/ujian-mdta/soal/delete/(:num)', 'Backend\UjianMdta::deleteSoal/$1');
$routes->get('backend/ujian-mdta/soal/duplikasi/(:num)', 'Backend\UjianMdta::duplikasiSoal/$1');
$routes->post('backend/ujian-mdta/soal/duplikasi/(:num)', 'Backend\UjianMdta::duplikasiSoal/$1');
$routes->post('backend/ujian-mdta/paket/(:num)/soal/kosongkan', 'Backend\UjianMdta::kosongkanSoal/$1');
$routes->post('backend/ujian-mdta/soal/upload-gambar', 'Backend\UjianMdta::uploadGambarSoal');
$routes->post('backend/ujian-mdta/soal/upload-audio', 'Backend\UjianMdta::uploadAudioSoal');

// AJAX helpers
$routes->get('backend/ujian-mdta/ajax/kelas-options', 'Backend\UjianMdta::getKelasOptions');
$routes->get('backend/ujian-mdta/ajax/paket-options', 'Backend\UjianMdta::getPaketOptions');

// ===========================================================
// UJIAN MDTA — Phase 3: Jadwal Ujian
// ===========================================================
$routes->get('backend/ujian-mdta/jadwal', 'Backend\UjianMdta::daftarJadwal');
$routes->get('backend/ujian-mdta/jadwal/create', 'Backend\UjianMdta::createJadwal');
$routes->post('backend/ujian-mdta/jadwal/save', 'Backend\UjianMdta::saveJadwal');
$routes->get('backend/ujian-mdta/jadwal/edit/(:num)', 'Backend\UjianMdta::editJadwal/$1');
$routes->post('backend/ujian-mdta/jadwal/update/(:num)', 'Backend\UjianMdta::updateJadwal/$1');
$routes->post('backend/ujian-mdta/jadwal/delete/(:num)', 'Backend\UjianMdta::deleteJadwal/$1');
$routes->post('backend/ujian-mdta/jadwal/aktivasi/(:num)', 'Backend\UjianMdta::aktivasiJadwal/$1');
$routes->get('backend/ujian-mdta/jadwal/remedial/(:num)', 'Backend\UjianMdta::createJadwalRemedial/$1');
$routes->post('backend/ujian-mdta/jadwal/remedial/save/(:num)', 'Backend\UjianMdta::saveJadwalRemedial/$1');

// ===========================================================
// UJIAN MDTA — Phase 5: Laporan & Monitor
// ===========================================================
$routes->get('backend/ujian-mdta/jadwal/monitor/(:num)', 'Backend\UjianMdta::monitorUjian/$1');
$routes->get('backend/ujian-mdta/jadwal/getMonitorDataAjax/(:num)', 'Backend\UjianMdta::getMonitorDataAjax/$1');
$routes->post('backend/ujian-mdta/jadwal/tambahWaktuSesi/(:num)', 'Backend\UjianMdta::tambahWaktuSesi/$1');
$routes->post('backend/ujian-mdta/jadwal/pauseSesi/(:num)', 'Backend\UjianMdta::pauseSesi/$1');
$routes->post('backend/ujian-mdta/jadwal/resumeSesi/(:num)', 'Backend\UjianMdta::resumeSesi/$1');
$routes->post('backend/ujian-mdta/jadwal/stopSesi/(:num)', 'Backend\UjianMdta::stopSesi/$1');
$routes->post('backend/ujian-mdta/jadwal/resetSesiIndividual/(:num)', 'Backend\UjianMdta::resetSesiIndividual/$1');
$routes->post('backend/ujian-mdta/jadwal/tambahWaktuSemua/(:num)', 'Backend\UjianMdta::tambahWaktuSemua/$1');
$routes->post('backend/ujian-mdta/jadwal/pauseSemua/(:num)', 'Backend\UjianMdta::pauseSemua/$1');
$routes->post('backend/ujian-mdta/jadwal/resumeSemua/(:num)', 'Backend\UjianMdta::resumeSemua/$1');
$routes->post('backend/ujian-mdta/jadwal/stopSemua/(:num)', 'Backend\UjianMdta::stopSemua/$1');
$routes->post('backend/ujian-mdta/jadwal/resetSemuaMonitor/(:num)', 'Backend\UjianMdta::resetSemuaMonitor/$1');
$routes->get('backend/ujian-mdta/laporan/(:num)', 'Backend\UjianMdta::laporanNilai/$1');
$routes->get('backend/ujian-mdta/laporan/export/(:num)', 'Backend\UjianMdta::exportLaporan/$1');
$routes->post('backend/ujian-mdta/laporan/reset-santri/(:num)/(:segment)', 'Backend\UjianMdta::resetSesiSantri/$1/$2');
$routes->post('backend/ujian-mdta/laporan/reset-semua/(:num)', 'Backend\UjianMdta::resetSemuaSesi/$1');

// ===========================================================
// UJIAN MDTA — Phase 4: CBT Santri
// ===========================================================
$routes->get('backend/ujian-mdta/santri', 'Backend\UjianMdtaSantri::daftarUjian');
$routes->post('backend/ujian-mdta/santri/mulai/(:num)', 'Backend\UjianMdtaSantri::mulaiUjian/$1');
$routes->get('backend/ujian-mdta/santri/ujian/(:segment)', 'Backend\UjianMdtaSantri::lembarUjian/$1');
$routes->post('backend/ujian-mdta/santri/jawaban/(:segment)', 'Backend\UjianMdtaSantri::simpanJawaban/$1');
$routes->post('backend/ujian-mdta/santri/ragu/(:segment)', 'Backend\UjianMdtaSantri::simpanRagu/$1');
$routes->get('backend/ujian-mdta/santri/cek-status/(:segment)', 'Backend\UjianMdtaSantri::cekStatusSesi/$1');
$routes->post('backend/ujian-mdta/santri/selesai/(:segment)', 'Backend\UjianMdtaSantri::selesaikanUjian/$1');
$routes->get('backend/ujian-mdta/santri/hasil/(:segment)', 'Backend\UjianMdtaSantri::hasilUjian/$1');
$routes->get('backend/ujian-mdta/santri/cek-waktu/(:segment)', 'Backend\UjianMdtaSantri::cekWaktu/$1');

// Route Penilaian & Koreksi Esai oleh Pengawas
$routes->get('backend/ujian-mdta/jadwal/getDetailJawabanEsai/(:num)', 'Backend\UjianMdta::getDetailJawabanEsai/$1');
$routes->get('backend/ujianMdta/jadwal/getDetailJawabanEsai/(:num)', 'Backend\UjianMdta::getDetailJawabanEsai/$1');
$routes->post('backend/ujian-mdta/jadwal/simpanPenilaianEsai/(:num)', 'Backend\UjianMdta::simpanPenilaianEsai/$1');
$routes->post('backend/ujianMdta/jadwal/simpanPenilaianEsai/(:num)', 'Backend\UjianMdta::simpanPenilaianEsai/$1');

// Route Aktivasi Remedial oleh Pengawas
$routes->post('backend/ujian-mdta/jadwal/aktifkanRemedialSesi/(:num)', 'Backend\UjianMdta::aktifkanRemedialSesi/$1');
$routes->post('backend/ujianMdta/jadwal/aktifkanRemedialSesi/(:num)', 'Backend\UjianMdta::aktifkanRemedialSesi/$1');
$routes->post('backend/ujian-mdta/jadwal/aktifkanRemedialSemua/(:num)', 'Backend\UjianMdta::aktifkanRemedialSemua/$1');
$routes->post('backend/ujianMdta/jadwal/aktifkanRemedialSemua/(:num)', 'Backend\UjianMdta::aktifkanRemedialSemua/$1');
$routes->post('backend/ujian-mdta/jadwal/aktifkanRemedialJadwal/(:num)', 'Backend\UjianMdta::aktifkanRemedialJadwal/$1');
$routes->post('backend/ujianMdta/jadwal/aktifkanRemedialJadwal/(:num)', 'Backend\UjianMdta::aktifkanRemedialJadwal/$1');
$routes->post('backend/ujian-mdta/jadwal/resetAndEdit/(:num)', 'Backend\UjianMdta::resetAndEditJadwal/$1');
$routes->post('backend/ujianMdta/jadwal/resetAndEdit/(:num)', 'Backend\UjianMdta::resetAndEditJadwal/$1');

// Integrasi copy nilai ke raport (Phase 5)
$routes->post('backend/nilai/copy-ujian-mdta', 'Backend\Nilai::copyNilaiUjianMdta');
$routes->post('backend/nilai/copy-ujian-mdta-bulk-kelas', 'Backend\Nilai::copyNilaiUjianMdtaBulkKelas');
$routes->match(['GET', 'POST'], 'backend/nilai/get-mdta-status-info', 'Backend\Nilai::getMdtaStatusInfo');



// ===========================================================
// ADMINISTRASI SURAT — FASE 1
// ===========================================================
// Dashboard
$routes->get('backend/administrasi', 'Backend\Administrasi\AdministrasiDashboard::index');

// Kategori Surat
$routes->get('backend/administrasi/kategori', 'Backend\Administrasi\SuratKategori::index');
$routes->post('backend/administrasi/kategori/store', 'Backend\Administrasi\SuratKategori::store');
$routes->post('backend/administrasi/kategori/update/(:num)', 'Backend\Administrasi\SuratKategori::update/$1');
$routes->post('backend/administrasi/kategori/delete/(:num)', 'Backend\Administrasi\SuratKategori::delete/$1');
$routes->post('backend/administrasi/kategori/toggle/(:num)', 'Backend\Administrasi\SuratKategori::toggleActive/$1');

// Tujuan Surat
$routes->get('backend/administrasi/tujuan', 'Backend\Administrasi\SuratTujuan::index');
$routes->post('backend/administrasi/tujuan/store', 'Backend\Administrasi\SuratTujuan::store');
$routes->post('backend/administrasi/tujuan/update/(:num)', 'Backend\Administrasi\SuratTujuan::update/$1');
$routes->post('backend/administrasi/tujuan/delete/(:num)', 'Backend\Administrasi\SuratTujuan::delete/$1');
$routes->get('backend/administrasi/tujuan/list/(:segment)', 'Backend\Administrasi\SuratTujuan::getByKategori/$1');

// Penomoran
$routes->get('backend/administrasi/penomoran', 'Backend\Administrasi\SuratPenomoran::index');
$routes->post('backend/administrasi/penomoran/save', 'Backend\Administrasi\SuratPenomoran::save');
$routes->post('backend/administrasi/penomoran/preview', 'Backend\Administrasi\SuratPenomoran::previewNomor');
$routes->post('backend/administrasi/penomoran/reset/(:num)', 'Backend\Administrasi\SuratPenomoran::resetCounter/$1');

// Kop Kepanitiaan
$routes->get('backend/administrasi/kop-custom', 'Backend\Administrasi\SuratKopCustom::index');
$routes->post('backend/administrasi/kop-custom/store', 'Backend\Administrasi\SuratKopCustom::store');
$routes->post('backend/administrasi/kop-custom/update/(:num)', 'Backend\Administrasi\SuratKopCustom::update/$1');
$routes->post('backend/administrasi/kop-custom/delete/(:num)', 'Backend\Administrasi\SuratKopCustom::delete/$1');
$routes->post('backend/administrasi/kop-custom/toggle/(:num)', 'Backend\Administrasi\SuratKopCustom::toggleActive/$1');

// Template Surat
$routes->get('backend/administrasi/template', 'Backend\Administrasi\SuratTemplate::index');
$routes->get('backend/administrasi/template/create', 'Backend\Administrasi\SuratTemplate::create');
$routes->post('backend/administrasi/template/store', 'Backend\Administrasi\SuratTemplate::store');
$routes->get('backend/administrasi/template/edit/(:num)', 'Backend\Administrasi\SuratTemplate::edit/$1');
$routes->post('backend/administrasi/template/update/(:num)', 'Backend\Administrasi\SuratTemplate::update/$1');
$routes->post('backend/administrasi/template/delete/(:num)', 'Backend\Administrasi\SuratTemplate::delete/$1');
$routes->post('backend/administrasi/template/toggle/(:num)', 'Backend\Administrasi\SuratTemplate::toggleActive/$1');
$routes->get('backend/administrasi/template/duplicate/(:num)', 'Backend\Administrasi\SuratTemplate::duplicate/$1');
$routes->post('backend/administrasi/template/set-default/(:num)', 'Backend\Administrasi\SuratTemplate::setDefault/$1');

// Surat Keluar (Fase 2 & Fase 4)
$routes->get('backend/administrasi/surat-keluar', 'Backend\Administrasi\SuratKeluar::index');
$routes->get('backend/administrasi/surat-keluar/buat', 'Backend\Administrasi\SuratKeluar::buat');
$routes->get('backend/administrasi/surat-keluar/edit/(:num)', 'Backend\Administrasi\SuratKeluar::edit/$1');
$routes->get('backend/administrasi/surat-keluar/duplikat/(:num)', 'Backend\Administrasi\SuratKeluar::duplikat/$1');
$routes->get('backend/administrasi/surat-keluar/ajax-template/(:num)', 'Backend\Administrasi\SuratKeluar::ajaxGetTemplate/$1');
$routes->get('backend/administrasi/surat-keluar/ajax-recipients', 'Backend\Administrasi\SuratKeluar::ajaxGetRecipients');
$routes->post('backend/administrasi/surat-keluar/ajax-generate-nomor', 'Backend\Administrasi\SuratKeluar::ajaxGenerateNomor');
$routes->post('backend/administrasi/surat-keluar/ajax-preview-html', 'Backend\Administrasi\SuratKeluar::ajaxPreviewHtml');
$routes->post('backend/administrasi/surat-keluar/ajax-upload-lampiran', 'Backend\Administrasi\SuratKeluar::ajaxUploadLampiran');
$routes->post('backend/administrasi/surat-keluar/ajax-generate-lampiran-jadwal', 'Backend\Administrasi\SuratKeluar::ajaxGenerateLampiranJadwal');
$routes->post('backend/administrasi/surat-keluar/simpan', 'Backend\Administrasi\SuratKeluar::simpan');
$routes->get('backend/administrasi/surat-keluar/cetak/(:num)', 'Backend\Administrasi\SuratKeluar::cetakPdf/$1');
$routes->get('backend/administrasi/surat-keluar/cetak-zip/(:num)', 'Backend\Administrasi\SuratKeluar::cetakZip/$1');
$routes->post('backend/administrasi/surat-keluar/delete/(:num)', 'Backend\Administrasi\SuratKeluar::delete/$1');
$routes->post('backend/administrasi/surat-keluar/ubah-status/(:num)', 'Backend\Administrasi\SuratKeluar::ubahStatus/$1');
$routes->post('backend/administrasi/surat-keluar/review-link/(:num)', 'Backend\Administrasi\SuratKeluar::generateReviewLink/$1');
$routes->post('backend/administrasi/surat-keluar/review-revoke/(:num)', 'Backend\Administrasi\SuratKeluar::revokeReviewLink/$1');
$routes->get('backend/administrasi/surat-keluar/penerima-links/(:num)', 'Backend\Administrasi\SuratKeluar::ajaxGetPenerimaLinks/$1');
$routes->post('backend/administrasi/surat-keluar/mark-sent/(:num)', 'Backend\Administrasi\SuratKeluar::ajaxMarkPenerimaSent/$1');
$routes->post('backend/administrasi/surat-keluar/ajax-add-penerima/(:num)', 'Backend\Administrasi\SuratKeluar::ajaxAddPenerima/$1');
$routes->post('backend/administrasi/surat-keluar/ajax-remove-penerima/(:num)', 'Backend\Administrasi\SuratKeluar::ajaxRemovePenerima/$1');

// Laporan Rekapitulasi & Ekspor Excel (Fase 4)
$routes->get('backend/administrasi/laporan', 'Backend\Administrasi\SuratLaporan::index');
$routes->get('backend/administrasi/laporan/ajax-data', 'Backend\Administrasi\SuratLaporan::ajaxData');
$routes->get('backend/administrasi/laporan/export-excel', 'Backend\Administrasi\SuratLaporan::exportExcel');
$routes->post('backend/administrasi/laporan/export-excel', 'Backend\Administrasi\SuratLaporan::exportExcel');

// Surat Masuk & Disposisi (Fase 3)
$routes->get('backend/administrasi/surat-masuk', 'Backend\Administrasi\SuratMasuk::index');
$routes->get('backend/administrasi/surat-masuk/create', 'Backend\Administrasi\SuratMasuk::create');
$routes->post('backend/administrasi/surat-masuk/store', 'Backend\Administrasi\SuratMasuk::store');
$routes->get('backend/administrasi/surat-masuk/detail/(:num)', 'Backend\Administrasi\SuratMasuk::detail/$1');
$routes->post('backend/administrasi/surat-masuk/disposisi/store', 'Backend\Administrasi\SuratMasuk::tambahDisposisi');
$routes->post('backend/administrasi/surat-masuk/disposisi/update-status/(:num)', 'Backend\Administrasi\SuratMasuk::updateStatusDisposisi/$1');
$routes->get('backend/administrasi/surat-masuk/cetak-disposisi/(:num)', 'Backend\Administrasi\SuratMasuk::cetakDisposisi/$1');
$routes->post('backend/administrasi/surat-masuk/delete/(:num)', 'Backend\Administrasi\SuratMasuk::delete/$1');

// Validasi Keaslian Surat Publik (Fase 3) & Token 10 Karakter Bersih
$routes->get('signature/verify/(:segment)', 'Backend\Signature::verifyToken/$1');
$routes->get('signature/v/(:segment)', 'Backend\Signature::verifyToken/$1');
$routes->get('signature/verifikasi/(:segment)', 'Backend\Signature::verifikasi/$1');
$routes->get('signature/validateSurat/(:num)', 'Backend\Signature::validateSurat/$1');

// ============================================================
// MODUL SERTIFIKAT & PENGHARGAAN DINAMIS
// ============================================================
$routes->get('backend/penghargaan/dashboard', 'Backend\Penghargaan\PenghargaanDashboard::index');
$routes->get('backend/penghargaan/setting', 'Backend\Penghargaan\PenghargaanDashboard::setting');
$routes->post('backend/penghargaan/setting/save', 'Backend\Penghargaan\PenghargaanDashboard::saveSetting');

// Jenis Penghargaan
$routes->get('backend/penghargaan/jenis', 'Backend\Penghargaan\PenghargaanJenis::index');
$routes->post('backend/penghargaan/jenis/store', 'Backend\Penghargaan\PenghargaanJenis::store');
$routes->post('backend/penghargaan/jenis/update/(:num)', 'Backend\Penghargaan\PenghargaanJenis::update/$1');
$routes->post('backend/penghargaan/jenis/toggle/(:num)', 'Backend\Penghargaan\PenghargaanJenis::toggleActive/$1');
$routes->post('backend/penghargaan/jenis/delete/(:num)', 'Backend\Penghargaan\PenghargaanJenis::delete/$1');

// Kriteria & Threshold
$routes->get('backend/penghargaan/kriteria', 'Backend\Penghargaan\PenghargaanKriteria::index');
$routes->post('backend/penghargaan/kriteria/save', 'Backend\Penghargaan\PenghargaanKriteria::save');

// Jenjang Kelas
$routes->get('backend/penghargaan/jenjang', 'Backend\Penghargaan\PenghargaanJenjang::index');
$routes->post('backend/penghargaan/jenjang/store', 'Backend\Penghargaan\PenghargaanJenjang::store');
$routes->post('backend/penghargaan/jenjang/delete/(:num)', 'Backend\Penghargaan\PenghargaanJenjang::delete/$1');

// Generate Penghargaan (Phase 3)
$routes->get('backend/penghargaan/generate', 'Backend\Penghargaan\PenghargaanGenerate::index');
$routes->post('backend/penghargaan/generate/preview', 'Backend\Penghargaan\PenghargaanGenerate::preview');
$routes->post('backend/penghargaan/generate/store', 'Backend\Penghargaan\PenghargaanGenerate::store');

// Setting TTD Penandatangan (Phase 4)
$routes->get('backend/penghargaan/ttd-config', 'Backend\Penghargaan\PenghargaanTtdConfig::index');
$routes->get('backend/penghargaan/ttd-config/form/(:num)', 'Backend\Penghargaan\PenghargaanTtdConfig::form/$1');
$routes->post('backend/penghargaan/ttd-config/save/(:num)', 'Backend\Penghargaan\PenghargaanTtdConfig::save/$1');

// Template Desain Sertifikat (Phase 5)
$routes->get('backend/penghargaan/template', 'Backend\Penghargaan\PenghargaanTemplate::index');
$routes->post('backend/penghargaan/template/store', 'Backend\Penghargaan\PenghargaanTemplate::store');
$routes->get('backend/penghargaan/template/editor/(:num)', 'Backend\Penghargaan\PenghargaanTemplate::editor/$1');
$routes->post('backend/penghargaan/template/save-fields/(:num)', 'Backend\Penghargaan\PenghargaanTemplate::saveFields/$1');
$routes->get('backend/penghargaan/template/preview/(:num)', 'Backend\Penghargaan\PenghargaanTemplate::preview/$1');
$routes->post('backend/penghargaan/template/duplicate/(:num)', 'Backend\Penghargaan\PenghargaanTemplate::duplicate/$1');
$routes->post('backend/penghargaan/template/select/(:num)', 'Backend\Penghargaan\PenghargaanTemplate::select/$1');
$routes->post('backend/penghargaan/template/delete/(:num)', 'Backend\Penghargaan\PenghargaanTemplate::delete/$1');

// Daftar, Release & Cetak Sertifikat (Phase 6)
$routes->get('backend/penghargaan/sertifikat', 'Backend\Penghargaan\PenghargaanSertifikat::index');
$routes->get('backend/penghargaan/sertifikat/detail/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::detail/$1');
$routes->post('backend/penghargaan/sertifikat/set-template/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::setTemplate/$1');
$routes->post('backend/penghargaan/sertifikat/set-tanggal/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::setTanggal/$1');
$routes->post('backend/penghargaan/sertifikat/release/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::release/$1');
$routes->post('backend/penghargaan/sertifikat/cancel/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::cancel/$1');
$routes->post('backend/penghargaan/sertifikat/reactivate/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::reactivate/$1');
$routes->post('backend/penghargaan/sertifikat/delete/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::delete/$1');
$routes->get('backend/penghargaan/sertifikat/cetak/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::cetakIndividual/$1');
$routes->get('backend/penghargaan/sertifikat/cetak-bulk/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::cetakBulk/$1');
$routes->get('backend/penghargaan/sertifikat/cetak-zip/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::cetakZip/$1');

// Portal Santri (Phase 6)
$routes->get('backend/penghargaan/portal-santri', 'Backend\Penghargaan\PenghargaanSertifikat::portalSantri');
$routes->get('backend/penghargaan/portal-santri/preview/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::portalPreview/$1');
$routes->get('backend/penghargaan/portal-santri/download/(:num)', 'Backend\Penghargaan\PenghargaanSertifikat::portalDownload/$1');

// Laporan, Rekap & Audit (Phase 7)
$routes->get('backend/penghargaan/laporan', 'Backend\Penghargaan\PenghargaanLaporan::index');
$routes->get('backend/penghargaan/laporan/export-csv', 'Backend\Penghargaan\PenghargaanLaporan::exportCsv');
$routes->get('backend/penghargaan/laporan/export-pdf', 'Backend\Penghargaan\PenghargaanLaporan::exportPdf');

// Public Draft Surat Review (Tanpa Login, Token-Based)
$routes->get('surat/review/(:alphanum)', 'PublicSuratReview::index/$1');
$routes->post('surat/review/(:alphanum)/submit', 'PublicSuratReview::submit/$1');
$routes->post('surat/review/(:alphanum)/verify-pin', 'PublicSuratReview::verifyPin/$1');
$routes->get('surat/review/(:alphanum)/pdf', 'PublicSuratReview::downloadPdf/$1');

// Public Penerima Surat (Tanpa Login, Token-Based Per Individu)
$routes->get('surat/lihat/(:alphanum)', 'PublicSuratView::index/$1');
$routes->get('surat/lihat/(:alphanum)/pdf', 'PublicSuratView::downloadPdf/$1');
$routes->get('assets/fonts/surat/(:segment)', 'PublicSuratView::font/$1');

$routes->get('logout', 'Dashboard::logout');

/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (is_file(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
