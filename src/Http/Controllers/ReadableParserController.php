<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReadableParserController extends Controller
{
    /**
     * Check if pdf is readable
     * @param $file
     * @return bool|string
     */
    public static function checkIfPDFIsReadable($file)
    {
        if (!is_string($file)) { return false; }
        $temporary = null;
        try {
            if (preg_match('~^https?://~i', $file)) {
                $response = app(\Yarm\Yarm\Services\SafeRemoteFetcher::class)->get($file, 32 * 1024 * 1024);
                if ($response['status'] < 200 || $response['status'] >= 300 || !str_starts_with($response['body'], '%PDF-')) { return false; }
                $temporary = tempnam(sys_get_temp_dir(), 'yarm_pdf_read_');
                if ($temporary === false || file_put_contents($temporary, $response['body']) === false) { return false; }
                $file = $temporary;
            } elseif (preg_match('/^[a-z][a-z0-9+.-]*:/i', $file)) { return false; }
            $local = realpath($file);
            return $local && is_file($local) ? self::parseLocalPdf($local) : false;
        } catch (\Throwable) { return false; }
        finally { if (is_string($temporary) && is_file($temporary)) { unlink($temporary); } }
    }

    private static function parseLocalPdf(string $file)
    {
        if (class_exists(\Spatie\PdfToText\Pdf::class)) {
            try {
                $text = \Spatie\PdfToText\Pdf::getText($file);

                if (trim((string) $text) !== '') {
                    return $text;
                }
            } catch (\Throwable $e) {
                // Fall back to the PHP parser below when pdftotext is unavailable or fails.
            }
        }

        try {
            $parser = new \Smalot\PdfParser\Parser();
            $document = $parser->parseFile($file);
            $text = $document->getText();

            return trim((string) $text) !== '' ? $text : false;
        } catch (\Throwable $e) {
            return false;
        }
    }

}
