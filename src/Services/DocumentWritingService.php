<?php

namespace Yarm\Yarm\Services;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Html;
use RuntimeException;

/** Shared final writers; callers own citation formatting and source conversion. */
class DocumentWritingService
{
    public function fromHtml(string $body, string $format, bool $browser = false, array $trustedResourceRoots = [], ?string $sourceBase = null)
    {
        $policy = app(DocumentResourcePolicy::class);
        $prepared = $policy->prepare($body, $trustedResourceRoots, $sourceBase);
        try { return $this->writePrepared($prepared['body'], $format, $browser); }
        finally { $policy->release($prepared); }
    }

    private function writePrepared(string $body, string $format, bool $browser)
    {
        if ($format === 'pdf') {
            return $this->pdf($body);
        }
        [$writerType, $filename, $mime] = match ($format) {
            'word' => ['Word2007', 'word_export.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'odt' => ['ODText', 'odt_export.odt', 'application/vnd.oasis.opendocument.text'],
            'html' => ['HTML', 'html_export.html', 'text/html; charset=UTF-8'],
            default => throw new RuntimeException('Unsupported document export format.'),
        };
        $word = new PhpWord;
        $body = preg_replace('/&(?!#?[A-Za-z0-9]+;)/u', '&amp;', str_replace("\t", '', $body)) ?? $body;
        $body = preg_replace('/<br\s*>/i', '<br />', $body) ?? $body;
        Html::addHtml($word->addSection(), $body);
        Settings::setOutputEscapingEnabled(true);
        $temporary = tempnam(sys_get_temp_dir(), 'yarm_document_');
        if ($temporary === false) {
            throw new RuntimeException('Cannot create document output.');
        }
        try {
            IOFactory::createWriter($word, $writerType)->save($temporary);
            $bytes = file_get_contents($temporary);
            if ($bytes === false) {
                throw new RuntimeException('Cannot read document output.');
            }

            $headers = [
                'Content-Type' => $mime,
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];
            if (! $browser) {
                $headers += [
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                    'Content-Description' => 'File Transfer',
                    'Content-Transfer-Encoding' => 'binary',
                ];
            }

            return response($bytes, 200, $headers);
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function pdf(string $body)
    {
        // TCPDF 7 no longer ships generated font data in its Composer archive.
        if (!defined('K_PATH_FONTS')) {
            define('K_PATH_FONTS', dirname(__DIR__).'/resources/pdf-fonts/');
        }
        $pdf = new \TCPDF;
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        $pdf->setFontSubsetting(true);
        $pdf->SetFont('dejavusans', '', 11, '', true);
        $pdf->AddPage();
        $pdf->writeHTMLCell(0, 0, '', '', '<html>'.$body.'</html>', 0, 1, 0, true, '', true);

        return response($pdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pdf_export.pdf"',
        ]);
    }
}
