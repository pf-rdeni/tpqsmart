<?php

namespace App\Controllers;

use App\Controllers\Backend\Administrasi\SuratKeluar;
use App\Models\Administrasi\SuratLampiranModel;
use App\Models\Administrasi\SuratModel;
use App\Models\Administrasi\SuratPenerimaModel;
use App\Models\Administrasi\SuratTemplateModel;
use Mpdf\Mpdf;

class PublicSuratReview extends BaseController
{
    protected SuratModel $suratModel;
    protected SuratPenerimaModel $penerimaModel;
    protected SuratLampiranModel $lampiranModel;
    protected SuratTemplateModel $templateModel;

    public function __construct()
    {
        $this->suratModel    = new SuratModel();
        $this->penerimaModel = new SuratPenerimaModel();
        $this->lampiranModel = new SuratLampiranModel();
        $this->templateModel = new SuratTemplateModel();
    }

    /**
     * Halaman review & persetujuan draft surat publik (berbasis token)
     */
    public function index(string $token = '')
    {
        $validation = $this->validateToken($token);
        if (!$validation['valid']) {
            return view('public/surat_review', [
                'valid'        => false,
                'errorTitle'   => $validation['title'],
                'errorMessage' => $validation['message'],
            ]);
        }

        $surat = $validation['surat'];

        // Cek proteksi PIN opsional
        if (!empty($surat['ReviewPin']) && !session()->get('review_pin_ok_' . $token)) {
            return view('public/surat_review', [
                'valid'       => true,
                'requirePin'  => true,
                'token'       => $token,
                'surat'       => $surat,
            ]);
        }

        $sk = new SuratKeluar();
        $sk->initController($this->request, $this->response, $this->logger);

        $penerima     = $this->penerimaModel->where('IdSurat', $surat['Id'])->findAll();
        $lampiranList = $this->lampiranModel->getBySurat((int) $surat['Id']);
        $template     = !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null;

        $penerimaIdx = 0;
        if (count($penerima) > 1) {
            $reqIdx = (int) ($this->request->getGet('penerima') ?? 0);
            $penerimaIdx = max(0, min(count($penerima) - 1, $reqIdx));
        }

        $viewData                 = $sk->prepareSuratViewData($surat, $penerima[$penerimaIdx] ?? null, $template);
        $viewData['lampiranList'] = $lampiranList;
        $viewData['isPreview']    = true;
        $viewData['isPdf']        = false;

        $previewHtml = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);
        $defaultApprover = function_exists('resolveHighestApprover')
            ? resolveHighestApprover($viewData['renderedSigners'] ?? [], $viewData['ttd1'] ?? null, $viewData['ttd2'] ?? null)
            : ['nama' => '', 'jabatan' => ''];

        return view('public/surat_review', [
            'valid'           => true,
            'requirePin'      => false,
            'token'           => $token,
            'surat'           => $surat,
            'tpq'             => $viewData['tpq'] ?? null,
            'penerima'        => $penerima,
            'penerimaIdx'     => $penerimaIdx,
            'lampiranList'    => $lampiranList,
            'previewHtml'     => $previewHtml,
            'defaultApprover' => $defaultApprover,
        ]);
    }

    /**
     * Verifikasi PIN opsional untuk membuka halaman review
     */
    public function verifyPin(string $token = '')
    {
        $validation = $this->validateToken($token);
        if (!$validation['valid']) {
            return $this->response->setJSON(['success' => false, 'message' => $validation['message']]);
        }

        $surat = $validation['surat'];
        $pin   = trim((string) $this->request->getPost('pin'));

        if (empty($surat['ReviewPin']) || password_verify($pin, $surat['ReviewPin'])) {
            session()->set('review_pin_ok_' . $token, true);
            return $this->response->setJSON(['success' => true]);
        }

        return $this->response->setJSON(['success' => false, 'message' => 'Kode PIN tidak sesuai.']);
    }

    /**
     * Proses persetujuan (Release Final) atau permintaan revisi
     */
    public function submit(string $token = '')
    {
        $validation = $this->validateToken($token);
        if (!$validation['valid']) {
            return $this->response->setJSON(['success' => false, 'message' => $validation['message']]);
        }

        $surat = $validation['surat'];

        if (!empty($surat['ReviewPin']) && !session()->get('review_pin_ok_' . $token)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Sesi PIN belum terverifikasi. Silakan muat ulang halaman.']);
        }

        if (($surat['Status'] ?? '') !== 'Draft') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Surat ini sudah berstatus "' . ($surat['Status'] ?? '-') . '" dan tidak dapat diproses ulang.',
            ]);
        }

        $action     = trim((string) $this->request->getPost('action'));
        $reviewedBy = trim((string) $this->request->getPost('reviewed_by'));
        $catatan    = trim((string) $this->request->getPost('catatan'));

        if ($reviewedBy === '' && $action === 'approve') {
            $skTmp = new SuratKeluar();
            $skTmp->initController($this->request, $this->response, $this->logger);
            $vdTmp = $skTmp->prepareSuratViewData($surat, null, !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null);
            $autoApp = function_exists('resolveHighestApprover')
                ? resolveHighestApprover($vdTmp['renderedSigners'] ?? [], $vdTmp['ttd1'] ?? null, $vdTmp['ttd2'] ?? null)
                : ['nama' => '', 'jabatan' => ''];
            $reviewedBy = $autoApp['nama'] ?? '';
        }

        if ($reviewedBy === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Mohon isi nama penyetuju / reviewer.']);
        }

        if (!in_array($action, ['approve', 'revise'], true)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Aksi tidak valid.']);
        }

        if ($action === 'revise' && $catatan === '') {
            return $this->response->setJSON(['success' => false, 'message' => 'Mohon tuliskan catatan revisi agar pembuat surat mengetahui bagian yang perlu diperbaiki.']);
        }

        $now = date('Y-m-d H:i:s');
        if ($action === 'approve') {
            $this->suratModel->update($surat['Id'], [
                'Status'        => 'Final',
                'ReviewStatus'  => 'Disetujui',
                'ReviewedBy'    => $reviewedBy,
                'ReviewedAt'    => $now,
                'ReviewCatatan' => $catatan !== '' ? $catatan : 'Disetujui melalui link review publik.',
            ]);

            $sk = new SuratKeluar();
            $sk->initController($this->request, $this->response, $this->logger);
            $sk->activateSignerTokensForFinal((int) $surat['Id']);

            return $this->response->setJSON([
                'success' => true,
                'action'  => 'approve',
                'message' => 'Surat berhasil disetujui dan resmi dirilis dengan status Final (watermark DRAFT dihapus).',
            ]);
        }

        $this->suratModel->update($surat['Id'], [
            'Status'        => 'Draft',
            'ReviewStatus'  => 'Revisi',
            'ReviewedBy'    => $reviewedBy,
            'ReviewedAt'    => $now,
            'ReviewCatatan' => $catatan,
        ]);

        return $this->response->setJSON([
            'success' => true,
            'action'  => 'revise',
            'message' => 'Catatan revisi berhasil dikirim ke pembuat surat. Status surat tetap Draft.',
        ]);
    }

    /**
     * Unduh / lihat versi PDF dari link review publik
     */
    public function downloadPdf(string $token = '')
    {
        $validation = $this->validateToken($token);
        if (!$validation['valid']) {
            return $this->response->setStatusCode(403)->setBody($validation['message']);
        }

        $surat = $validation['surat'];
        if (!empty($surat['ReviewPin']) && !session()->get('review_pin_ok_' . $token)) {
            return $this->response->setStatusCode(403)->setBody('PIN belum diverifikasi.');
        }

        $sk = new SuratKeluar();
        $sk->initController($this->request, $this->response, $this->logger);

        $penerima     = $this->penerimaModel->where('IdSurat', $surat['Id'])->findAll();
        $lampiranList = $this->lampiranModel->getBySurat((int) $surat['Id']);
        $template     = !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null;

        $ukuran    = !empty($surat['UkuranKertas']) ? $surat['UkuranKertas'] : ($template['UkuranKertas'] ?? 'A4');
        $orientRaw = !empty($surat['Orientasi']) ? $surat['Orientasi'] : ($template['Orientasi'] ?? 'Portrait');
        $orientasi = strtolower($orientRaw) === 'landscape' ? 'L' : 'P';
        $mAtas     = (isset($surat['MarginAtas']) && $surat['MarginAtas'] !== '' && $surat['MarginAtas'] !== null) ? (float) $surat['MarginAtas'] : (!empty($template['MarginAtas']) ? (float) $template['MarginAtas'] : 20);
        $mBawah    = (isset($surat['MarginBawah']) && $surat['MarginBawah'] !== '' && $surat['MarginBawah'] !== null) ? (float) $surat['MarginBawah'] : (!empty($template['MarginBawah']) ? (float) $template['MarginBawah'] : 20);
        $mKiri     = (isset($surat['MarginKiri']) && $surat['MarginKiri'] !== '' && $surat['MarginKiri'] !== null) ? (float) $surat['MarginKiri'] : (!empty($template['MarginKiri']) ? (float) $template['MarginKiri'] : 25);
        $mKanan    = (isset($surat['MarginKanan']) && $surat['MarginKanan'] !== '' && $surat['MarginKanan'] !== null) ? (float) $surat['MarginKanan'] : (!empty($template['MarginKanan']) ? (float) $template['MarginKanan'] : 15);

        $fontFamily = !empty($surat['FontFamily']) ? $surat['FontFamily'] : ($template['FontFamily'] ?? 'Times New Roman');

        $mpdf = new Mpdf([
            'mode'          => 'utf-8',
            'format'        => $sk->resolveMpdfPaperFormat($ukuran),
            'orientation'   => $orientasi,
            'default_font'  => $sk->resolveMpdfDefaultFont($fontFamily),
            'margin_top'    => $mAtas,
            'margin_bottom' => $mBawah,
            'margin_left'   => $mKiri,
            'margin_right'  => $mKanan,
            'margin_footer' => 5,
        ]);
        $sk->applyMpdfWatermark($mpdf, $surat['Status'] ?? 'Final');

        $penerimaIdx = 0;
        if (count($penerima) > 1) {
            $reqIdx = (int) ($this->request->getGet('penerima') ?? 0);
            $penerimaIdx = max(0, min(count($penerima) - 1, $reqIdx));
        }

        $viewData          = $sk->prepareSuratViewData($surat, $penerima[$penerimaIdx] ?? null, $template);
        $viewData['isPdf'] = true;
        if (!empty($viewData['hasQrSignature'])) {
            $mpdf->SetHTMLFooter($sk->buildQrFooterHtml());
        }

        $html = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);
        $mpdf->WriteHTML($html);
        $sk->appendLampiranToMpdf($mpdf, $lampiranList, $viewData['template'] ?? ($template ?? []));

        $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '-', $surat['NomorSurat'] ?: 'DRAFT-SURAT');
        $filename   = date('Y-m-d') . '_' . $cleanNomor . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($mpdf->Output($filename, 'S'));
    }

    /**
     * Validasi token review surat
     */
    private function validateToken(string $token): array
    {
        if (empty($token) || !ctype_alnum($token)) {
            return [
                'valid'   => false,
                'title'   => 'Link Tidak Valid',
                'message' => 'Format link review surat tidak valid.',
            ];
        }

        $surat = $this->suratModel->findByReviewToken($token);
        if (!$surat) {
            return [
                'valid'   => false,
                'title'   => 'Link Tidak Ditemukan',
                'message' => 'Link review surat tidak ditemukan atau sudah dinonaktifkan oleh pengirim.',
            ];
        }

        if (!empty($surat['ReviewTokenExpiredAt']) && strtotime($surat['ReviewTokenExpiredAt']) < time()) {
            return [
                'valid'   => false,
                'title'   => 'Link Kedaluwarsa',
                'message' => 'Masa berlaku link review ini telah berakhir pada ' . date('d/m/Y H:i', strtotime($surat['ReviewTokenExpiredAt'])) . '. Silakan minta link baru kepada pengirim.',
            ];
        }

        if (($surat['Status'] ?? '') === 'Diarsipkan') {
            return [
                'valid'   => false,
                'title'   => 'Surat Sudah Diarsipkan',
                'message' => 'Surat ini sudah diarsipkan dan tidak lagi dapat dilihat secara publik. Silakan hubungi pengelola jika memerlukan dokumen ini.',
            ];
        }

        return [
            'valid' => true,
            'surat' => $surat,
        ];
    }
}
