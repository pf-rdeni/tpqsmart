<?php

namespace App\Controllers;

use App\Controllers\Backend\Administrasi\SuratKeluar;
use App\Models\Administrasi\SuratLampiranModel;
use App\Models\Administrasi\SuratModel;
use App\Models\Administrasi\SuratPenerimaModel;
use App\Models\Administrasi\SuratTemplateModel;
use Mpdf\Mpdf;

class PublicSuratView extends BaseController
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
     * Halaman surat resmi khusus untuk penerima individu berbasis AccessToken
     */
    public function index(string $token = '')
    {
        if (empty($token) || !ctype_alnum($token)) {
            return view('public/surat_lihat', [
                'valid'        => false,
                'errorTitle'   => 'Link Tidak Valid',
                'errorMessage' => 'Format link surat tidak valid.',
            ]);
        }

        $penerima = $this->penerimaModel->findByAccessToken($token);
        $surat    = $penerima ? $this->suratModel->find($penerima['IdSurat']) : null;

        if (!$penerima || !$surat) {
            return view('public/surat_lihat', [
                'valid'        => false,
                'errorTitle'   => 'Surat Tidak Ditemukan',
                'errorMessage' => 'Link surat tidak ditemukan atau sudah tidak berlaku.',
            ]);
        }

        $status = $surat['Status'] ?? '';
        if ($status === 'Draft') {
            return view('public/surat_lihat', [
                'valid'        => false,
                'bannerType'   => 'warning',
                'errorTitle'   => 'SURAT MASIH BERSTATUS DRAFT',
                'errorMessage' => 'Dokumen ini masih dalam tahap penyusunan dan belum dirilis secara resmi.',
            ]);
        }

        if ($status === 'Dibatalkan') {
            return view('public/surat_lihat', [
                'valid'        => false,
                'bannerType'   => 'danger',
                'errorTitle'   => 'SURAT DIBATALKAN / DITARIK',
                'errorMessage' => 'PERINGATAN: Surat ini telah dibatalkan atau ditarik kembali oleh penerbit dan tidak berlaku lagi.',
            ]);
        }

        if ($status === 'Diarsipkan') {
            return view('public/surat_lihat', [
                'valid'        => false,
                'bannerType'   => 'secondary',
                'errorTitle'   => 'SURAT SUDAH DIARSIPKAN',
                'errorMessage' => 'Surat ini sudah diarsipkan dan tidak lagi dapat dilihat secara publik. Silakan hubungi pengelola jika memerlukan dokumen ini.',
            ]);
        }

        // Catat tracking buka link
        $this->penerimaModel->update($penerima['Id'], [
            'OpenedAt'  => $penerima['OpenedAt'] ?: date('Y-m-d H:i:s'),
            'OpenCount' => ((int) ($penerima['OpenCount'] ?? 0)) + 1,
        ]);

        $sk = new SuratKeluar();
        $sk->initController($this->request, $this->response, $this->logger);

        $lampiranList = $this->lampiranModel->getBySurat((int) $surat['Id']);
        $template     = !empty($surat['IdTemplate']) ? $this->templateModel->find($surat['IdTemplate']) : null;

        $viewData                 = $sk->prepareSuratViewData($surat, $penerima, $template);
        $viewData['lampiranList'] = $lampiranList;
        $viewData['isPreview']    = true;
        $viewData['isPdf']        = false;

        $previewHtml = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);

        return view('public/surat_lihat', [
            'valid'        => true,
            'token'        => $token,
            'surat'        => $surat,
            'penerima'     => $penerima,
            'tpq'          => $viewData['tpq'] ?? null,
            'lampiranList' => $lampiranList,
            'previewHtml'  => $previewHtml,
        ]);
    }

    /**
     * Unduh PDF pribadi khusus untuk penerima pemilik token
     */
    public function downloadPdf(string $token = '')
    {
        if (empty($token) || !ctype_alnum($token)) {
            return $this->response->setStatusCode(404)->setBody('Link tidak valid.');
        }

        $penerima = $this->penerimaModel->findByAccessToken($token);
        $surat    = $penerima ? $this->suratModel->find($penerima['IdSurat']) : null;

        if (!$penerima || !$surat || ($surat['Status'] ?? '') !== 'Final') {
            return $this->response->setStatusCode(403)->setBody('Dokumen tidak tersedia.');
        }

        $sk = new SuratKeluar();
        $sk->initController($this->request, $this->response, $this->logger);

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

        $viewData          = $sk->prepareSuratViewData($surat, $penerima, $template);
        $viewData['isPdf'] = true;
        if (!empty($viewData['hasQrSignature'])) {
            $mpdf->SetHTMLFooter($sk->buildQrFooterHtml());
        }

        $html = view('backend/administrasi/surat_keluar/pdf/surat_template_pdf', $viewData);
        $mpdf->WriteHTML($html);
        $sk->appendLampiranToMpdf($mpdf, $lampiranList, $viewData['template'] ?? ($template ?? []));

        $cleanNomor = preg_replace('/[^A-Za-z0-9\-]/', '-', $surat['NomorSurat'] ?: 'SURAT');
        $cleanNama  = preg_replace('/[^A-Za-z0-9]/', '', $penerima['NamaPenerima'] ?: 'DOKUMEN');
        $filename   = date('Y-m-d') . '_' . $cleanNomor . '_' . $cleanNama . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($mpdf->Output($filename, 'S'));
    }

    /**
     * Serve file font TTF langsung dari vendor/mpdf/mpdf/ttfonts tanpa duplikasi di public/
     */
    public function font(string $filename = '')
    {
        $allowed = [
            'FreeSerif.ttf',
            'FreeSerifBold.ttf',
            'FreeSerifItalic.ttf',
            'FreeSerifBoldItalic.ttf',
            'FreeSans.ttf',
            'FreeSansBold.ttf',
            'FreeSansOblique.ttf',
            'FreeSansBoldOblique.ttf',
            'DejaVuSerifCondensed.ttf',
            'DejaVuSerifCondensed-Bold.ttf',
            'DejaVuSerifCondensed-Italic.ttf',
            'DejaVuSerifCondensed-BoldItalic.ttf',
            'DejaVuSans.ttf',
            'DejaVuSans-Bold.ttf',
            'DejaVuSans-Oblique.ttf',
            'DejaVuSans-BoldOblique.ttf',
            'DejaVuSansCondensed.ttf',
            'DejaVuSansCondensed-Bold.ttf',
            'DejaVuSansCondensed-Oblique.ttf',
            'DejaVuSansCondensed-BoldOblique.ttf',
        ];

        $cleanName = basename($filename);
        if (!in_array($cleanName, $allowed, true)) {
            return $this->response->setStatusCode(404);
        }

        $path = ROOTPATH . 'vendor/mpdf/mpdf/ttfonts/' . $cleanName;
        if (!is_file($path)) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', 'font/ttf')
            ->setHeader('Cache-Control', 'public, max-age=31536000')
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setBody(file_get_contents($path));
    }
}
