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
