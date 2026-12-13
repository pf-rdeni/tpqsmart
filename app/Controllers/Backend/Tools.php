<?php

namespace App\Controllers\Backend;

use App\Controllers\BaseController;
use App\Models\ToolsModel;
use App\Models\HelpFunctionModel;

class Tools extends BaseController
{
    protected $toolsModel;
    protected $helpFunction;

    public function __construct()
    {
        $this->toolsModel = new ToolsModel();
        $this->helpFunction = new HelpFunctionModel();
    }

    public function index()
    {
        // Ambil IdTpq dari session
        $idTpq = session()->get('IdTpq');

        // Get configuration data based on IdTpq
        // If IdTpq exists and not 0, show default template + IdTpq data
        // If IdTpq = 0 or null (admin), show all
        $tools = $this->toolsModel->getByTpq($idTpq);

        // Get list TPQ untuk dropdown
        $listTpq = $this->helpFunction->getDataTpq(false); // false = ambil semua TPQ

        $data = [
            'page_title' => 'Tools Setting',
            'tools' => $tools,
            'idTpq' => $idTpq,
            'listTpq' => $listTpq
        ];

        return view('backend/tools/index', $data);
    }

    public function create()
    {
        $data = [
            'page_title' => 'Tambah Tools Setting'
        ];

        return view('backend/tools/create', $data);
    }

    public function store()
    {
        $rules = [
            'IdTpq' => 'required|numeric',
            'SettingKey' => 'required|min_length[3]',
            'SettingValue' => 'required',
            'SettingType' => 'required',
            'Description' => 'permit_empty'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->toolsModel->insert([
            'IdTpq' => $this->request->getPost('IdTpq'),
            'SettingKey' => $this->request->getPost('SettingKey'),
            'SettingValue' => $this->request->getPost('SettingValue'),
            'SettingType' => $this->request->getPost('SettingType'),
            'Description' => $this->request->getPost('Description')
        ]);

        return redirect()->to('/backend/tools')->with('message', 'Tools Setting berhasil ditambahkan');
    }

    public function edit($id)
    {
        $data = [
            'page_title' => 'Edit Tools Setting',
            'tool' => $this->toolsModel->find($id)
        ];

        return view('backend/tools/edit', $data);
    }

    public function update($id)
    {
        $rules = [
            'IdTpq' => 'required|numeric',
            'SettingKey' => 'required|min_length[3]',
            'SettingValue' => 'required',
            'SettingType' => 'required',
            'Description' => 'permit_empty'
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->toolsModel->update($id, [
            'IdTpq' => $this->request->getPost('IdTpq'),
            'SettingKey' => $this->request->getPost('SettingKey'),
            'SettingValue' => $this->request->getPost('SettingValue'),
            'SettingType' => $this->request->getPost('SettingType'),
            'Description' => $this->request->getPost('Description')
        ]);

        return redirect()->to('/backend/tools')->with('message', 'Tools Setting berhasil diperbarui');
    }

    public function delete($id)
    {
        $this->toolsModel->delete($id);
        return redirect()->to('/backend/tools')->with('message', 'Tools Setting berhasil dihapus');
    }

    /**
     * Save tools setting (AJAX)
     */
    public function saveTools()
    {
        try {
            $rules = [
                'IdTpq' => 'required',
                'SettingKey' => 'required|min_length[3]',
                'SettingValue' => 'required',
                'SettingType' => 'required|in_list[number,text,boolean,json]',
                'Description' => 'permit_empty'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            // Check if combination IdTpq + SettingKey already exists
            $existing = $this->toolsModel
                ->where('IdTpq', $this->request->getPost('IdTpq'))
                ->where('SettingKey', $this->request->getPost('SettingKey'))
                ->first();

            if ($existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Konfigurasi dengan IdTpq dan SettingKey tersebut sudah ada',
                    'duplicate' => true
                ]);
            }

            $data = [
                'IdTpq' => $this->request->getPost('IdTpq'),
                'SettingKey' => $this->request->getPost('SettingKey'),
                'SettingValue' => $this->request->getPost('SettingValue'),
                'SettingType' => $this->request->getPost('SettingType'),
                'Description' => $this->request->getPost('Description') ?? ''
            ];

            if ($this->toolsModel->save($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data tools setting berhasil disimpan'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan data',
                    'errors' => $this->toolsModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in saveTools: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update tools setting (AJAX)
     */
    public function updateTools($id)
    {
        try {
            // Check if record exists
            $existing = $this->toolsModel->find($id);
            if (!$existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tools setting tidak ditemukan'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq));
            $isOperator = in_groups('Operator');

            // Validasi permission: Operator hanya bisa edit setting untuk TPQ mereka sendiri
            if ($isOperator && !$isAdmin) {
                if ($existing['IdTpq'] !== $sessionIdTpq || $existing['IdTpq'] === 'default') {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda hanya dapat mengubah setting untuk TPQ Anda sendiri'
                    ]);
                }
            }

            $rules = [
                'SettingKey' => $isAdmin ? 'required|min_length[3]' : 'required',
                'SettingValue' => 'required',
                'SettingType' => 'required|in_list[number,text,boolean,json]',
                'Description' => 'permit_empty'
            ];

            if (!$this->validate($rules)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $this->validator->getErrors()
                ]);
            }

            $newSettingKey = $this->request->getPost('SettingKey');
            $settingValue = $this->request->getPost('SettingValue');
            $settingType = $this->request->getPost('SettingType');
            $description = $this->request->getPost('Description') ?? '';

            if (!$isAdmin && $newSettingKey !== $existing['SettingKey']) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengubah Setting Key'
                ]);
            }

            if ($isAdmin && $newSettingKey !== $existing['SettingKey']) {
                $duplicate = $this->toolsModel
                    ->where('IdTpq', $existing['IdTpq'])
                    ->where('SettingKey', $newSettingKey)
                    ->where('id !=', $id)
                    ->first();

                if ($duplicate) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Setting Key tersebut sudah digunakan untuk ID TPQ yang sama'
                    ]);
                }
            }

            if (!$isAdmin && $settingType !== $existing['SettingType']) {
                $settingType = $existing['SettingType'];
            }

            $data = [
                'SettingValue' => $settingValue,
                'SettingType' => $settingType,
                'Description' => $description
            ];

            if ($isAdmin) {
                $data['SettingKey'] = $newSettingKey;
            }

            if ($this->toolsModel->update($id, $data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data tools setting berhasil diupdate'
                ]);
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengupdate data',
                'errors' => $this->toolsModel->errors()
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in updateTools: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Duplicate tools setting (AJAX)
     */
    public function duplicateTools()
    {
        try {
            $sourceId = $this->request->getPost('source_id');
            $targetIdTpq = $this->request->getPost('IdTpq');
            $requestedSettingKey = $this->request->getPost('SettingKey');
            $settingValue = $this->request->getPost('SettingValue');
            $description = $this->request->getPost('Description') ?? '';

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq));

            // Validate input
            if (empty($sourceId)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Source ID tidak boleh kosong'
                ]);
            }

            if (empty($targetIdTpq)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'ID TPQ tujuan harus diisi'
                ]);
            }

            // Prevent duplicating to 'default'
            if ($targetIdTpq === 'default') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Tidak dapat menduplikasi ke "default". Gunakan ID TPQ lain atau "0" untuk admin.'
                ]);
            }

            // Get source configuration
            $source = $this->toolsModel->find($sourceId);
            if (!$source) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tools setting sumber tidak ditemukan'
                ]);
            }

            // Verify source is from 'default'
            if ($source['IdTpq'] !== 'default') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Hanya konfigurasi dengan IdTpq = "default" yang dapat diduplikasi'
                ]);
            }

            if (!$isAdmin && $requestedSettingKey !== $source['SettingKey']) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin untuk mengubah Setting Key'
                ]);
            }

            $requestedSettingKey = $requestedSettingKey ?: $source['SettingKey'];

            if ($isAdmin) {
                $requestedSettingKey = trim($requestedSettingKey);
                if ($requestedSettingKey === '') {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Setting Key tidak boleh kosong'
                    ]);
                }
            } else {
                $requestedSettingKey = $source['SettingKey'];
            }

            // Check if configuration already exists for target IdTpq + SettingKey
            $existing = $this->toolsModel
                ->where('IdTpq', $targetIdTpq)
                ->where('SettingKey', $requestedSettingKey)
                ->first();

            if ($existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Konfigurasi dengan IdTpq "' . $targetIdTpq . '" dan SettingKey "' . $requestedSettingKey . '" sudah ada. Silakan edit konfigurasi yang sudah ada.',
                    'duplicate' => true,
                    'existing_id' => $existing['id']
                ]);
            }

            // Create new configuration
            $data = [
                'IdTpq' => $targetIdTpq,
                'SettingKey' => $requestedSettingKey,
                'SettingValue' => !empty($settingValue) ? $settingValue : $source['SettingValue'],
                'SettingType' => $source['SettingType'],
                'Description' => !empty($description) ? $description : $source['Description']
            ];

            if ($this->toolsModel->save($data)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Konfigurasi berhasil diduplikasi ke IdTpq "' . $targetIdTpq . '"'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menduplikasi data',
                    'errors' => $this->toolsModel->errors()
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Error in duplicateTools: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete tools setting (AJAX)
     */
    public function deleteTools($id)
    {
        try {
            // Check if record exists
            $existing = $this->toolsModel->find($id);
            if (!$existing) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Data tools setting tidak ditemukan'
                ]);
            }

            $sessionIdTpq = session()->get('IdTpq');
            $isAdmin = ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq));
            $isOperator = in_groups('Operator');

            // Validasi permission: Operator hanya bisa delete setting untuk TPQ mereka sendiri
            if ($isOperator && !$isAdmin) {
                if ($existing['IdTpq'] !== $sessionIdTpq || $existing['IdTpq'] === 'default') {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Anda hanya dapat menghapus setting untuk TPQ Anda sendiri'
                    ]);
                }
            }

            if ($this->toolsModel->delete($id)) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Data tools setting berhasil dihapus'
                ]);
            }

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menghapus data'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in deleteTools: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Cek apakah user adalah Admin atau Operator.
     */
    private function isAdminOrOperator(): bool
    {
        $activeRole = session()->get('active_role');
        if (in_array($activeRole, ['admin', 'operator'], true)) {
            return true;
        }
        return in_groups('Admin') || in_groups('Operator');
    }

    /**
     * Halaman pengaturan penentuan rangking (Admin/Operator bisa ubah; Guru/Wali Kelas read-only).
     */
    public function pengaturanRangking()
    {
        $canEdit = $this->isAdminOrOperator();
        $activeRole = session()->get('active_role');
        $isGuru = in_array($activeRole, ['guru', 'wali_kelas'], true) || in_groups('Guru');

        if (!$canEdit && !$isGuru) {
            return redirect()->to(base_url('backend/dashboard'))->with('error', 'Akses ditolak.');
        }

        $isReadOnly = !$canEdit;
        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin = $canEdit && ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq) || in_groups('Admin'));
        $listTpq = $this->helpFunction->getDataTpq(false);

        $selectedIdTpq = $sessionIdTpq;
        if ($isAdmin) {
            $reqTpq = $this->request->getGet('id_tpq');
            if (!empty($reqTpq)) {
                $selectedIdTpq = $reqTpq;
            } elseif (empty($selectedIdTpq) && !empty($listTpq)) {
                $firstTpq = $listTpq[0];
                $selectedIdTpq = is_array($firstTpq) ? ($firstTpq['IdTpq'] ?? '') : ($firstTpq->IdTpq ?? '');
            }
        }

        $db = db_connect();
        $idTahunAjaran = session()->get('IdTahunAjaran') ?: $this->helpFunction->getTahunAjaranSaatIni();

        // Ambil daftar kelas aktif TPQ (kecuali Alumni IdKelas = 10)
        $kelasRows = [];
        if (!empty($selectedIdTpq)) {
            $kelasRows = $db->table('tbl_kelas_santri ks')
                ->select('ks.IdKelas, k.NamaKelas')
                ->join('tbl_kelas k', 'k.IdKelas = ks.IdKelas', 'inner')
                ->where('ks.IdTpq', $selectedIdTpq)
                ->where('ks.IdTahunAjaran', $idTahunAjaran)
                ->where('ks.IdKelas !=', 10)
                ->groupBy('ks.IdKelas, k.NamaKelas')
                ->orderBy('ks.IdKelas', 'ASC')
                ->get()->getResultArray();
        }
        if (empty($kelasRows)) {
            $kelasRows = $db->table('tbl_kelas')
                ->select('IdKelas, NamaKelas')
                ->where('IdKelas !=', 10)
                ->orderBy('IdKelas', 'ASC')
                ->get()->getResultArray();
        }

        // Konversi nama kelas ke MDA jika TPQ memiliki pengaturan MDA di tbl_tools
        $hasMda = false;
        if (!empty($selectedIdTpq)) {
            $hasMda = $this->toolsModel->getSettingAsBoolStrict((string)$selectedIdTpq, 'MDA_S1_ApakahMemilikiLembagaMDATA', false);
            if ($hasMda) {
                foreach ($kelasRows as &$kr) {
                    $mdaCheck = $this->helpFunction->checkMdaKelasMapping($selectedIdTpq, $kr['NamaKelas']);
                    if (!empty($mdaCheck['mappedMdaKelas'])) {
                        $kr['NamaKelas'] = $this->helpFunction->convertKelasToMda($kr['NamaKelas'], $mdaCheck['mappedMdaKelas']);
                    }
                }
                unset($kr);
            }
        }

        $activeKelasIds = array_values(array_unique(array_map('intval', array_column($kelasRows, 'IdKelas'))));

        // Ambil daftar materi per kelas untuk TPQ ini (dibatasi ke kelas aktif agar rasio X/Y kelas akurat)
        $materiMap = [];
        if (!empty($selectedIdTpq) && !empty($activeKelasIds)) {
            $materiKelasRows = $db->table('tbl_kelas_materi_pelajaran kmp')
                ->select('kmp.IdMateri, kmp.IdKelas, m.NamaMateri, m.Kategori, MIN(kmp.UrutanMateri) as Urutan')
                ->join('tbl_materi_pelajaran m', 'm.IdMateri = kmp.IdMateri', 'inner')
                ->where('kmp.IdTpq', $selectedIdTpq)
                ->whereIn('kmp.IdKelas', $activeKelasIds)
                ->groupBy('kmp.IdMateri, kmp.IdKelas, m.NamaMateri, m.Kategori')
                ->orderBy('Urutan', 'ASC')
                ->orderBy('m.NamaMateri', 'ASC')
                ->get()->getResultArray();

            foreach ($materiKelasRows as $mr) {
                $mId = (string)$mr['IdMateri'];
                if (!isset($materiMap[$mId])) {
                    $materiMap[$mId] = [
                        'IdMateri' => $mId,
                        'NamaMateri' => $mr['NamaMateri'],
                        'Kategori' => $mr['Kategori'] ?? '',
                        'kelas_ids' => [],
                    ];
                }
                $materiMap[$mId]['kelas_ids'][] = (int)$mr['IdKelas'];
            }
        }

        $rankingService = new \App\Libraries\RankingService($db, $this->toolsModel);
        $config = $rankingService->getConfig($selectedIdTpq);
        $hasExistingRow = !empty($selectedIdTpq) && !empty($this->toolsModel->where([
            'IdTpq' => $selectedIdTpq,
            'SettingKey' => \App\Libraries\RankingService::SETTING_KEY,
        ])->first());

        return view('backend/tools/pengaturanRangking', [
            'page_title' => 'Pengaturan Penentuan Rangking',
            'isAdmin' => $isAdmin,
            'isReadOnly' => $isReadOnly,
            'listTpq' => $listTpq,
            'selectedIdTpq' => $selectedIdTpq,
            'kelasList' => $kelasRows,
            'materiList' => array_values($materiMap),
            'config' => $config,
            'hasExistingRow' => $hasExistingRow,
        ]);
    }

    /**
     * Simpan pengaturan penentuan rangking ke tbl_tools (JSON).
     */
    public function savePengaturanRangking()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.'
            ]);
        }

        if (!$this->isAdminOrOperator()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin dan Operator yang dapat mengubah pengaturan ini.'
            ]);
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin = ($sessionIdTpq === '0' || $sessionIdTpq === 0 || empty($sessionIdTpq) || in_groups('Admin'));
        $targetIdTpq = $isAdmin ? ($payload['id_tpq'] ?? $sessionIdTpq) : $sessionIdTpq;

        if (empty($targetIdTpq)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'IdTpq harus dipilih terlebih dahulu.'
            ]);
        }

        $rawConfig = $payload['config'] ?? [];
        if (!is_array($rawConfig)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Format konfigurasi tidak valid.'
            ]);
        }

        $rankingService = new \App\Libraries\RankingService(null, $this->toolsModel);
        $normalized = $rankingService->normalizeConfig($rawConfig);
        $jsonValue = json_encode($normalized, JSON_UNESCAPED_UNICODE);

        try {
            $existing = $this->toolsModel->where([
                'IdTpq' => $targetIdTpq,
                'SettingKey' => \App\Libraries\RankingService::SETTING_KEY,
            ])->first();

            $saveData = [
                'IdTpq' => (string)$targetIdTpq,
                'SettingKey' => \App\Libraries\RankingService::SETTING_KEY,
                'SettingValue' => $jsonValue,
                'SettingType' => 'json',
                'Description' => 'Pengaturan tie-breaker penentuan rangking santri (nilai materi bertingkat & absensi)',
            ];

            if ($existing) {
                $this->toolsModel->update($existing['id'], $saveData);
            } else {
                $this->toolsModel->insert($saveData);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Pengaturan penentuan rangking berhasil disimpan.',
                'config' => $normalized,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Error in savePengaturanRangking: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal menyimpan pengaturan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Halaman Pengaturan HashKey Munaqosah (Khusus Admin)
     */
    public function pengaturanHasKey()
    {
        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin') && (empty($sessionIdTpq) || $sessionIdTpq == 0);
        if (!$isAdmin) {
            return redirect()->to('/backend')->with('error', 'Hanya Admin yang dapat mengakses pengaturan HashKey.');
        }

        $hasKeyLength = $this->toolsModel->getSettingAsInt('0', 'MunaqosahHasKeyLength', 10);
        $hasKeyLength = max(6, min(32, $hasKeyLength));

        $db = \Config\Database::connect();
        $totalPeserta = (int)$db->table('tbl_munaqosah_peserta')->countAllResults();
        $totalSesuai  = (int)$db->table('tbl_munaqosah_peserta')
            ->where('CHAR_LENGTH(HasKey) =', $hasKeyLength)
            ->countAllResults();
        $totalPerluMigrasi = (int)$db->table('tbl_munaqosah_peserta')
            ->groupStart()
                ->where('HasKey IS NULL', null, false)
                ->orWhere('HasKey', '')
                ->orWhere('CHAR_LENGTH(HasKey) !=', $hasKeyLength)
            ->groupEnd()
            ->countAllResults();

        return view('backend/tools/pengaturanHasKey', [
            'page_title'         => 'Pengaturan HashKey Munaqosah',
            'hasKeyLength'       => $hasKeyLength,
            'totalPeserta'       => $totalPeserta,
            'totalSesuai'        => $totalSesuai,
            'totalPerluMigrasi'  => $totalPerluMigrasi,
        ]);
    }

    /**
     * Simpan pengaturan panjang HashKey Munaqosah ke tbl_tools (Khusus Admin)
     */
    public function savePengaturanHasKey()
    {
        $sessionIdTpq = session()->get('IdTpq');
        $isAdmin = in_groups('Admin') && (empty($sessionIdTpq) || $sessionIdTpq == 0);
        if (!$isAdmin) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Hanya Admin yang dapat mengubah pengaturan ini.'
            ]);
        }

        $length = (int)($this->request->getPost('hasKeyLength') ?? 10);
        if ($length < 6 || $length > 32) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Panjang HashKey harus antara 6 sampai 32 karakter.'
            ]);
        }

        $existing = $this->toolsModel->where([
            'IdTpq'      => '0',
            'SettingKey' => 'MunaqosahHasKeyLength',
        ])->first();

        $saveData = [
            'IdTpq'        => '0',
            'SettingKey'   => 'MunaqosahHasKeyLength',
            'SettingValue' => (string)$length,
            'SettingType'  => 'number',
            'Description'  => 'Panjang karakter HasKey peserta Munaqosah (6-32 karakter)',
        ];

        if ($existing) {
            $this->toolsModel->update($existing['id'], $saveData);
        } else {
            $this->toolsModel->insert($saveData);
        }

        return $this->response->setJSON([
            'success' => true,
            'length'  => $length,
            'message' => "Panjang HashKey berhasil disimpan menjadi {$length} karakter."
        ]);
    }
}
