<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use PDF;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Redirect;
use Response;
use Yarm\Yarm\Http\Controllers\Api\ApiBaseController;
use Yarm\Yarm\Http\Controllers\SQLRelated\AddWhereController;
use Yarm\Yarm\Http\Controllers\SQLRelated\JoinController;
use Yarm\Yarm\Http\Controllers\SQLRelated\SortController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Group;
use Yarm\Yarm\Models\Group_ref;
use Yarm\Yarm\Models\License;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Services\ExportQueryWorkflowService;
use Yarm\Yarm\Services\ExportRequestWorkflowService;
use Yarm\Yarm\Services\CitationStyleRegistry;
use ZipArchive;


class ExportController extends Controller
{
    /**
     * ExportController constructor.
     */

    public function __construct()
    {
        //$this->middleware('can:export-ref')->only('export', 'buildCustomExport');
        $this->middleware('can:export-ref')->only('exportAs'); //Todo change permission to can:convert
        $this->middleware('can:download-file')->only('downloadFile');
    }

    /**
     * @param $array
     * @param $xml
     * @return mixed
     */
    public static function array_to_xml($array, &$xml)
    {
        //Make list with roles for Fields with multiple entries
        $fields = Role::orderBy('name')->pluck('name')->toArray();

        foreach ($array as $key => $value) {
            if (is_array($value) && in_array($key, ['keywords', 'url', 'doi'], true)) {
                foreach ($value as $item) {
                    if (is_scalar($item) && (string) $item !== '') {
                        $xml->addChild($key, htmlspecialchars((string) $item, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                    }
                }
                continue;
            }
            if (is_array($value)) {
                if (!is_numeric($key)) {
                    $subnode = $xml->addChild("$key");
                    self::array_to_xml($value, $subnode);
                } else {
                    $subnode = $xml->addChild("DataSet");
                    self::array_to_xml($value, $subnode);
                }
            } else {
                if (!empty($value) and !is_null($value) and !is_numeric($key))
                    //Fields with multiple entries
                    if (in_array($key, $fields) or $key == 'keyword') {
                        $werte = explode("; ", $value);
                        foreach ($werte as $wert) {
                            $xml->addChild("$key", htmlspecialchars("$wert"));
                        }
                    } else {
                        $xml->addChild("$key", htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                    }
            }
        }
        return $xml;
    }

    private function buildAndExport2Excel($resultArray, $type)
    {
        $keys = array("actor","author","choreographer","composer","corporate","director","editor","illustrator","preface_postface","producer","translator","txtwriter","type","geoPlace","language_target","language_source","genre","keywords","url","id","abstract","comments_on_illustrations","comments_on_publication","comments_on_preface_postface","comments_on_translation","comments_on_year","container","edition","issue","issue_title","literature","pages","physical_description","place","primarytxt","publisher","notes","title","subtitle","orig_title","year","year_original_title","volume","volume_numeric","series_editor","series_issue","series_title","series_volume","signature","series_volume_numeric","source_library","location");
        $coordinates = array("A", "B", "C", "D", "E", "F", "G", "H", "I", "J", "K", "L", "M", "N", "O", "P", "Q", "R", "S", "T", "U", "V", "W", "X", "Y", "Z", "AA", "AB", "AC", "AD", "AE", "AF", "AG", "AH", "AI", "AJ", "AK", "AL", "AM", "AN", "AO", "AP", "AQ", "AR", "AS", "AT", "AU", "AV", "AW", "AX", "AY", "AZ", "BA", "BB", "BC", "BD", "BE", "BF", "BG", "BH", "BI", "BJ", "BK", "BL", "BM", "BN", "BO", "BP", "BQ", "BR", "BS", "BT", "BU", "BV", "BW", "BX", "BY", "BZ");

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $i = 0;
        while ($i < count($keys)) {
            $sheet->setCellValue($coordinates[$i] . '1', $keys[$i]);
            $i++;
        }

        $i = 0;
        $rows = 2;
        foreach ($resultArray as $Details) {
            $ref = $Details->prepareDataSet(false, false);
            $i = 0;
            foreach ($ref as $key => $refDetails) {
                if (in_array($key, $keys)) {
                    if (is_array($refDetails)) {
                        $val = '';
                        foreach ($refDetails as $key2 => $value2) {
                            if ($key2 == 0)
                                $val = $value2;
                            else
                                $val .= ', ' . $value2;
                        }
                        $refDetails = $val;
                    }
                    $sheet->setCellValue($coordinates[$i] . $rows, $refDetails);
                    $i++;
                }
            }
            $rows++;
        }

        $writer = new Xlsx($spreadsheet);

        list($file, $name, $header) = $this->makeNameFileHeader($type);
        return $this->sendToOutput($writer, $file, $name, $header);
    }

    /**
     * @param $resultArray
     * @param $type
     * @throws \PhpOffice\PhpWord\Exception\Exception
     * @throws \Throwable
     */
    private function buildAndExportDiffFormats($resultArray, $type, $formatCitation = 'yarm', $browser = false)
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();

        $section = $phpWord->addSection();

        foreach ($resultArray as $record) {
            if (!empty($record->attributesToArray())) {
                $YarmId = "#YARM-ID = " . $record->id . "#";
                $record = $this->makeAndReformatRecord($record, $type, $formatCitation);
                if ($type == 'html') {
                    \PhpOffice\PhpWord\Shared\Html::addHtml($section, self::sanitizeHtmlForPhpWord('<div style="display:none;">' . $YarmId . '</div>'));
                }
                \PhpOffice\PhpWord\Shared\Html::addHtml($section, self::sanitizeHtmlForPhpWord($record .'<p style="margin-top:10px"></p>'));


            } // unless the buffer is empty...
        }

        list($file, $name, $header) = $this->makeNameFileHeader($type);
        return $this->sendToOutput($phpWord, $file, $name, $header, $browser);
    }

    /**
     * @param $phpWord
     * @param $file
     * @param $name
     * @param $header
     * @throws \PhpOffice\PhpWord\Exception\Exception
     */
    private function sendToOutput($content, $file, $name, $header, $browser = false)
    {
        if ($file != 'excel_export.xlsx') {
            \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);
            $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($content, $name);
        } else
            $objWriter = $content;

        $tmpFile = tempnam(sys_get_temp_dir(), 'yarm_export_');
        $objWriter->save($tmpFile);
        $output = file_get_contents($tmpFile);
        unlink($tmpFile);

        $headers = [
            'Content-Type' => str_replace('Content-Type: ', '', $header),
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        if ($browser == true) {
            return response($output, 200, $headers);
        }

        $headers['Content-Description'] = 'File Transfer';
        $headers['Content-Disposition'] = 'attachment; filename="' . $file . '"';
        $headers['Content-Transfer-Encoding'] = 'binary';

        return response($output, 200, $headers);
    }

    /**
     * @param $type
     * @return string[]
     */
    private function makeNameFileHeader($type)
    {
        if ($type == 'html') {
            $file = 'html_export.html';
            $name = 'HTML';
            $header = 'Content-Type: text/html; charset=UTF-8';
        }
        if ($type == 'word') {
            $file = 'word_export.docx';
            $name = 'Word2007';
            $header = 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        }

        if ($type == 'odt') {
            $file = 'odt_export.odt';
            $name = 'ODText';
            $header = 'Content-Type: application/vnd.oasis.opendocument.text';
        }

        if ($type == 'excel') {
            $file = 'excel_export.xlsx';
            $name = 'ExcelXlsx';
            $header = 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            //$header = 'Content-Type: application/vnd.ms-excel';
        }

        return [$file, $name, $header];
    }

    /**
     * @param $record
     * @param $type
     * @return mixed|string|string[]|null
     * @throws \Throwable
     */
    public function makeAndReformatRecord($record, $type, $formatCitation)
    {
        $data['ref'] = $record;
        $data['export'] = true;

        $view = app(CitationStyleRegistry::class)->resolve($formatCitation);
        $record = self::reformatBladeExport(view($view, $data)->render());
        $record = '<p>' . $record . '</p>';

        if ($type == 'word' or $type == 'odt') {
            $record = trim(preg_replace('/\s+/', ' ', $record));

            //ToDo use format record for <cite>
            $record = str_replace('<cite>', '<em>', $record);
            $record = str_replace('</cite>', '</em>', $record);
            $record = str_replace('<span class="font-weight-bold">', '<b>', $record);
            $record = str_replace('<span class="font-weight-bold" style="color:orangered; font-size:10px">', '<b>', $record);
            $record = str_replace('</span>', '</b>', $record);
            $record = str_replace(['<p>', '</p>'], '', $record);
            $record = str_replace(['<br>'], '<br />', $record);
            $record = '<p>' . $record . '</p>';
        } else {
            $record = str_replace('<cite>', '<i>', $record);
            $record = str_replace('</cite>', '</i>', $record);
            $record = str_replace('<span class="font-weight-bold">', '<b>', $record);
            $record = str_replace('</span>', '</b>', $record);
            $record = str_replace('<div class="citeInfo">', '<br/>', $record);
            $record = str_replace('<div class="citeInfo">', '', $record);
            $record = str_replace(['<div class="citation">', '</div>'], '', $record);
            $record = str_replace(['<div class="citeTitle">', '</div>'], '', $record);
            $record = str_replace(['<div>'], ' ', $record);
            if ($formatCitation == 'yarm') {
                $record = $record . "<p style='line-height: 2%'> </p>";
            }

        }

        return $record;

    }


    /**
     * @param $resultArray
     * @return mixed
     * @throws \Throwable
     */
    private function buildAndExportPdf($resultArray, $formatCitation)
    {
        PDF::SetDefaultMonospacedFont('PDF_FONT_MONOSPACED');
        PDF::SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        PDF::SetHeaderMargin(PDF_MARGIN_HEADER);
        PDF::SetFooterMargin(PDF_MARGIN_FOOTER);
        PDF::SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        PDF::setImageScale(PDF_IMAGE_SCALE_RATIO);
        PDF::setFontSubsetting(true);
        PDF::SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        PDF::SetFont('dejavusans', '', 11, '', true);
        PDF::AddPage();
        //PDF::setTextShadow(array('enabled' => true, 'depth_w' => 0.2, 'depth_h' => 0.2, 'color' => array(196, 196, 196), 'opacity' => 1, 'blend_mode' => 'Normal'));

        // LOOP OVER EACH RECORD:
        foreach ($resultArray as $record) {
            if (!empty($record->attributesToArray())) // unless the record buffer is empty...
                $record = self::makeAndReformatRecord($record, 'pdf', $formatCitation);
            // Print out the current record:
            //PDF::writeHTMLCell(0, 0, '', '', $record . "\n", 0, 1, 0, true, '', true);
            PDF::writeHTML($record, true, false, true, false, '');
        }
        //Output
        return PDF::Output('pdf_export.pdf', 'I');
    }

    /**
     * @param $request
     * @param $searchIn
     * @return array
     */
    private function buildIdsArrayAndSearchIn($request, $searchIn)
    {
        return app(ExportQueryWorkflowService::class)->buildIdsArrayAndSearchIn(
            $request,
            $searchIn,
            fn ($incomingRequest) => $this->makeArray4SelectedData($incomingRequest)
        );
    }

    public function changeRequest4PhaidraUploader($request, $requestAttributes)
    {
        $ref_id = File::where('id', '=', $request['FileId'])->first()->ref_id;
        if ($ref_id != null) {
            $requestAttributes[1] = 'search=' . $ref_id;
            $requestAttributes[] = 'field=id';
            $requestAttributes[] = 'criterium=equal';
            $request['export_as'] = 'mods';
            return [$requestAttributes, $request];
        } else
            return false;
    }

    /**
     * Compatibility redirect for authenticated browser bookmarks.
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function redirectLegacyCustomExport(Request $request)
    {
        $query = $request->server->get('QUERY_STRING', '');
        return redirect(url('/api/buildCustomExport') . ($query !== '' ? '?' . $query : ''));
    }

    public function buildCustomExport(Request $request, $requestUri = null)
    {
        if ($request->is('api/*')) {
            $request->validate(['group' => 'prohibited', 'groupaction' => 'prohibited', 'Submit_addremove_groups' => 'prohibited']);
        }
        if ($request->input('export_as') === 'csv') {
            return ApiBaseController::sendError('CSV export is not supported.', '', 422);
        }
        //set_time_limit(300);
        //Request uri
        if ($requestUri == null)
            $requestUri = $request->getRequestUri();

        //Valid export formats the user can choose
        $validExportFormatsArray = ['mods', 'csv', 'bibtex', 'endnote', 'isi', 'ris', 'pdf', 'word', 'html', 'odt', 'json'];

        //check if we have (all) attributes
        try {
            //Make separate attributes from url
            $requestAttributes = explode('&', urldecode(explode('?', $requestUri)[1]));

            if (isset($request['PhaidraUploader']) && strtolower($request['PhaidraUploader']) == 'yes')
                list($requestAttributes, $request) = self::changeRequest4PhaidraUploader($request, $requestAttributes);

            $parsedRequest = app(ExportRequestWorkflowService::class)->parseCustomExportRequest(
                explode('?', $requestUri)[0] . '?' . implode('&', $requestAttributes),
                $validExportFormatsArray
            );
            $searchAttributes = $parsedRequest['search_attributes'];
            $exportCriteria = $parsedRequest['export_criteria'];

        } catch (\Throwable $e) {
            //Todo lang
            if (request()->path() == 'api/buildCustomExport') {
                return ApiBaseController::sendError('Wrong or missing attributes in URL.', '', 422);
            } else {
                //Redirect when something went wrong
                $error_message['error_message'] = __('Wrong or missing attributes in url.');

                return view('yarm::errors.api_error')->with($error_message);
            }
        }

        //Put searchAttributes in request
        $request->merge($searchAttributes);
        $request->merge($exportCriteria);
        if ($request->is('api/*')) {
            $validationRequest = new Request($searchAttributes);
            app(\Yarm\Yarm\Services\ApiSearchValidation::class)->validate($validationRequest);
        }
        if ($request['export_as'] === 'csv') {
            return ApiBaseController::sendError('CSV export is not supported.', '', 422);
        }

        //set $request['view']
        $request['view'] = 'API';

        return $this->export($request);
    }

    /**
     * @param $resultArray
     * @return false|string
     */
    public function buildModsCollection($resultArray, $phaidraUploader, $fileId, $format)
    {
        $exportArray = array();        // array for individually exported records

        foreach ($resultArray as $record) {
            if (!empty($record->attributesToArray())) // unless the record buffer is empty...
                $record = app(\Yarm\Yarm\Services\ModsExportDatasetService::class)->prepare($record);
            $record['updated_at'] = $record['updated_at']->format('M d Y');

            //for phaidraUploader use license of file, else xslt will enter 'All rights reserved'
            if ($phaidraUploader !== false) {
                $record['file_license'] = License::where('id', '=', File::where('id', '=', $fileId)->first()->license_id)->first()->name;
            }

            array_push($exportArray, $record); // ...add it to an array of exports
        }

        $xml = new \SimpleXMLElement("<?xml version='1.0' encoding='UTF-8'?><Collection></Collection>");

        $xml = $this->Array_to_xml($exportArray, $xml);
        //convert to xml string
        $xml = $xml->asXML();
        //decode
        $xsl = dirname(__DIR__, 2) . '/Includes/xsl/dforms2mods.xsl';
        $xmlversion1 = simplexml_load_string($xml);

        //if ($_REQUEST['user'] == 'PhaidraUploader')
        //$modsCollectionString = throughXsl($xmlversion1, $xsl,"STD", "PhaidraUploader");
        //else

        $modsCollectionString = $this->throughXsl($xmlversion1, $xsl, "YARM", "");
        return $modsCollectionString;
    }

    /**
     * Used in Blades to check if user has permission to download
     * @param $name
     * @return bool
     */
    private function checkIfUserHasPermission($name)
    {
        //check if user has permission to download (no permission for users with role Website)

        if (auth()->user()) {
            if (auth()->user()?->hasRole('Website')) {
                $file = file::where('name', '=', $name)->first();
                if ($file->r4phaidra != 0)
                    return true;
                else
                    return false;
            } else
                if (auth()->user()?->can('download-file'))
                    return true;
                else
                    return false;
        } else
            return false;
    }


    /**
     * @param $file
     * @param $exportFormat
     * @return string
     */
    public static function convertTxtToHtml($file, $exportFormat)
    {
        if ($exportFormat == 'epub') {
            $content_start =
                ""
                . "<!DOCTYPE html PUBLIC \"-//W3C//DTD XHTML 1.1//EN\"\n"
                . "    \"http://www.w3.org/TR/xhtml11/DTD/xhtml11.dtd\">\n"
                . "<html xmlns=\"http://www.w3.org/1999/xhtml\">\n"
                . "<head>"
                . "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />\n"
                //. "<link rel=\"stylesheet\" type=\"text/css\" href=\"styles.css\" />\n"
                . "<title>" . strtoupper(config('yarm.sys_name')) . "Epub</title>\n"
                . "</head>\n"
                . "<body>\n"
                . "<p>";
            $contentEnd = "</p></body>\n"
                . "</html>\n";
        } else {
            $content_start = "<body>\n";
            $contentEnd = "</body>\n";
        }
        //Todo check for better Format-function!!
        $htmlFile = $content_start . str_replace("####", "<br />", str_replace("<br />\n", "", str_replace("<br />\n<br />", "####", nl2br($file)))) . $contentEnd;
        $htmlFile = str_replace("<br />", "<br>", $htmlFile);
        return $htmlFile;
    }

    private static function normalizeTextToUtf8($text)
    {
        if ($text === null || $text === '') {
            return $text;
        }

        if (mb_check_encoding($text, 'UTF-8')) {
            return iconv('UTF-8', 'UTF-8//IGNORE', $text);
        }

        $detectedEncoding = mb_detect_encoding(
            $text,
            ['Windows-1252', 'ISO-8859-1', 'ISO-8859-15', 'UTF-8'],
            true
        );

        $sourceEncoding = $detectedEncoding ?: 'Windows-1252';
        $normalized = mb_convert_encoding($text, 'UTF-8', $sourceEncoding);

        return iconv('UTF-8', 'UTF-8//IGNORE', $normalized);
    }

    /**
     * @param $file
     * @param $cfileName
     * @param $cfileFormat
     * @param $cHeader
     * @throws \PhpOffice\PhpWord\Exception\Exception
     */
    private function addHtmlAndSend($file, $cfileName, $cfileFormat, $cHeader)
    {
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();
        $file = str_replace("\t", "", $file);
        //$file = str_replace("<(","",$file);
        \PhpOffice\PhpWord\Shared\Html::addHtml($section, self::sanitizeHtmlForPhpWord($file));
        return $this->sendToOutput($phpWord, $cfileName, $cfileFormat, $cHeader);
    }

    public static function createHtmlBodyFromZippedFile($fileName, $name)
    {
        $htmlFile = app(\Yarm\Yarm\Services\ExtensionRegistry::class)
            ->first('document.xml-to-html', $fileName) ?? 'Wrong Format';
        if ($htmlFile !== 'Wrong Format' && $htmlFile !== 'File not found') {
            //cutBodyText from htmlFile
            if (strpos($htmlFile, 'media/') !== false) {
                $fullPathImages = FileController::getUploadsStoragePath('unzipped/' . $name . '/media/');
                $htmlFile = str_replace('media/', $fullPathImages, $htmlFile);
            }
            $startBodyTag = strpos($htmlFile, '<body class="simple" id="TOP">');
            $startTEIBack = strpos($htmlFile, '<!--TEI back-->');
            $htmlBody = substr($htmlFile, $startBodyTag, $startTEIBack - $startBodyTag) . '</body>';
            return $htmlBody;
        } else {
            return $htmlFile;
        }

    }

    public static function createHtmlFile4Epub($htmlBody)
    {

        $cfileFormat = 'HTML';
        $phpWord = new \PhpOffice\PhpWord\PhpWord();
        $section = $phpWord->addSection();
        \PhpOffice\PhpWord\Shared\Html::addHtml($section, self::sanitizeHtmlForPhpWord($htmlBody));
        $tmpfile = tempnam($fileToConvert = FileController::getUploadsStoragePath('unzipped/temp/'), 'phpxltmp');
        $objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, $cfileFormat);
        $objWriter->save($tmpfile);
        $htmlFile = file_get_contents($tmpfile);
        unlink($tmpfile);

        return $htmlFile;
    }

    private static function sanitizeHtmlForPhpWord(string $html): string
    {
        $html = preg_replace('/&(?!#?[A-Za-z0-9]+;)/u', '&amp;', $html) ?? $html;

        return preg_replace('/<br\s*>/i', '<br />', $html) ?? $html;
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function exportAs(Request $request)
    {

        $fileToConvert = $request['file'];
        //Todo validation

        //check format

        if ($request['fileFormat'] == 'TEI-xml') {
            try {
                $converted = app(\Yarm\Yarm\Services\ExtensionRegistry::class)
                    ->first('document.convert-tei', $request, $fileToConvert);
                if ($converted === null) {
                    return redirect()->back()->withInput()->with('alert-danger', 'Error: wrong Format');
                }
                [$htmlBody, $htmlFile] = $converted;
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()
                    ->with('alert-danger', 'Error: Conversion failed!');
            }

        } else if ($request['fileFormat'] == 'pdf') {
            try {
                if (FileController::uploadsStorage()->exists(FileController::getUploadsPath($fileToConvert))) {
                    $pdfFile = FileController::getUploadsStoragePath($fileToConvert);
                    $htmFile = ReadableParserController::checkIfPDFIsReadable($pdfFile);
                    if ($htmFile != false) {
                        $htmFile = self::normalizeTextToUtf8($htmFile);
                        $htmlFile = $this->convertTxtToHtml($htmFile, $request['convFormat']);
                        $htmlBody = '';
                    } else {
                        return redirect()->back()->withInput()
                            ->with('alert-danger', 'Error: File not readable!');
                    }
                } else {
                    //Todo Lang
                    return redirect()->back()->withInput()
                        ->with('alert-danger', 'Error: File not found!');
                }
            } catch (\Throwable $e) {
                return redirect()->back()->withInput()
                    ->with('alert-danger', 'Error: Conversion failed!');
            }

        } else if ($request['fileFormat'] == 'zip') {
            $converted = app(\Yarm\Yarm\Services\ExtensionRegistry::class)
                ->first('document.convert-archive', $request, $fileToConvert);
            if ($converted === null) {
                return redirect()->back()->withInput()->with('alert-danger', 'Error: wrong Format');
            }
            [$htmlFile, $htmlBody] = $converted;

        } else if ($request['fileFormat'] == 'txt') {
            try {
                if (FileController::uploadsStorage()->exists(FileController::getUploadsPath($fileToConvert))) {
                    $txtFile = FileController::uploadsStorage()->get(FileController::getUploadsPath($fileToConvert));
                    $txtFile = str_replace("\r\n\r\n\r\n", "\r\n", $txtFile);
                    $txtFile = self::normalizeTextToUtf8($txtFile);
                    try {
                        $htmlFile = $this->convertTxtToHtml($txtFile, $request['convFormat']);
                        $htmlBody = $htmlFile;
                    } catch (\Exception $e) {
                        return redirect()->back()->withInput()
                            ->with('alert-danger', 'Error: conversion failed!');
                    }
                } else {
                    return redirect()->back()->withInput()
                        ->with('alert-danger', 'Error: File not found!');
                }
            } catch
            (\Exception $e) {
                return redirect()->back()->withInput()
                    ->with('alert-danger', 'Error: Conversion failed!');
            }

        } elseif ($request['fileFormat'] == 'html') {
            try {
                if (FileController::uploadsStorage()->exists(FileController::getUploadsPath($fileToConvert))) {
                    $htmlFile = FileController::uploadsStorage()->get(FileController::getUploadsPath($fileToConvert));
                    $htmlBody = substr($htmlFile, strpos($htmlFile, "<body>", 0), strpos(substr($htmlFile, strpos($htmlFile, "<body>", 0)), "</body>") + 7);
                }
            } catch
            (\Exception $e) {
                return redirect()->back()->withInput()
                    ->with('alert-danger', 'Error: File not found');
            }
        } else {
            return redirect()->back()->withInput()
                ->with('alert-danger', 'Error: wrong Format');
        }

        switch ($request['convFormat']) {
            case 'epub':
                try {
                    $htmlFile = mb_convert_encoding($htmlFile, 'UTF-8', mb_list_encodings());
                    $epub = $this->exportHtmlAsEpub($htmlFile);
                    if ($epub === false) {
                        return redirect()->back()->withInput()
                            ->with('alert-danger', 'Error: Conversion to Epub failed!');
                    }
                    return $epub;
                } catch (\Throwable $e) {
                    return redirect()->back()->withInput()
                        ->with('alert-danger', 'Error: Conversion to Epub failed!');
                }
            case 'html':
                try {
                    $cfileName = 'html_export.html';
                    $cfileFormat = 'HTML';
                    $cHeader = 'Content-Type: application/text/html';
                    $htmlBody = mb_convert_encoding($htmlBody, 'UTF-8', mb_list_encodings());
                    $htmlBody = str_replace("<br>", "<br/>", $htmlBody);
                    return $this->addHtmlAndSend($htmlBody, $cfileName, $cfileFormat, $cHeader);
                } catch (\Throwable $e) {
                    return redirect()->back()->withInput()
                        ->with('alert-danger', 'Error: Conversion to html failed!');
                }
            case 'odt':
                try {
                    $cfileName = 'odt_export.odt';
                    $cfileFormat = 'ODText';
                    $cHeader = 'Content-Type: application/vnd.oasis.opendocument.text';
                    //ToDo create error-message if necessary
                    return $this->addHtmlAndSend($htmlBody, $cfileName, $cfileFormat, $cHeader);
                } catch (\Throwable $e) {
                    return redirect()->back()->withInput()
                        ->with('alert-danger', 'Error: Conversion to Odt failed! (Invalid HTML?)');
                }
            case 'pdf':
                try {
                    $htmlBody = mb_convert_encoding($htmlBody, 'UTF-8', mb_list_encodings());
                    $this->exportHtmlAsPdf("<html>" . $htmlBody . "</html>");
                    exit;
                } catch (\Throwable $e) {
                    return redirect()->back()->withInput()
                        ->with('alert-danger', 'Error: Conversion to Pdf failed!');
                }
            case 'word':
                try {
                    $cfileName = 'word_export.docx';
                    $cfileFormat = 'Word2007';
                    $cHeader = 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                    $htmlBody = mb_convert_encoding($htmlBody, 'UTF-8', mb_list_encodings());
                    $htmlBody = str_replace("<br>", "<br/>", $htmlBody);
                    return $this->addHtmlAndSend($htmlBody, $cfileName, $cfileFormat, $cHeader);
                } catch (\Throwable $e) {
                    return redirect()->back()->withInput()
                        ->with('alert-danger', __('Error: Conversion to Word failed! (Invalid HTML?)'));
                }
            default :
                return redirect()->back()->withInput()
                    ->with('alert-danger', __('Downloading/Converting failed!'));
        }

    }

    /**
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\RedirectResponse
     */
    //Todo Lang
    //Todo clear error message
    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function downloadFile(Request $request)
    {
        if (auth()->user()?->isWebsite()) {
            $file = File::where('name', (string) $request['name'])->first();
            abort_unless($file && File::isDownloadableByWebsite($file), 403);
        }

        //strpos(strtolower($name), 'http'
        if (FileController::uploadsStorage()->exists(FileController::getUploadsPath($request['name']))) {
            return FileController::uploadsStorage()->download(FileController::getUploadsPath($request['name']));
        } else
            return redirect()->back()->withErrors([__('File not found!')]);
    }

    public static function reformatBladeExport($view)
    {
        $reformattedView = str_replace(array("]  "), "] ", $view);
        $reformattedView = str_replace(array("\n\r", "\n", "\r", "\t", "  "), '', $reformattedView);
        $reformattedView = str_replace(array("  ", "&nbsp;"), " ", $reformattedView);
        $reformattedView = str_replace(array(". .", " ."), ".", $reformattedView);
        $reformattedView = str_replace(array(".. ", ". , "), ". ", $reformattedView);
        $reformattedView = str_replace(array("[["), "[", $reformattedView);
        $reformattedView = str_replace(array("]]"), "]", $reformattedView);
        //$reformattedView = str_replace(array("</cite> ."), "</cite>.", $reformattedView);
        return $reformattedView;

        // return $view;
    }

    public function addRemoveGroupsToRef($resultArray, $group, $action)
    {
        foreach ($resultArray as $item) {
            $id = $item['id'];
            $groupId = Group::where('name', '=', $group)->pluck('id')->first();
            $group_ref_id = Group_ref::where('ref_id', '=', $id)
                ->where('group_id', '=', $groupId)
                ->pluck('id')->first();
            if (!isset($group_ref_id) && $action == 'add') {
                $data4group = new Group_ref();
                $data4group->group_id = $groupId;
                $data4group->ref_id = $id;
                $data4group->save();
            } elseif (isset($group_ref_id) && $action == 'remove') {
                $data4group = Group_ref::find($group_ref_id);
                $data4group->delete();
            }
        }
    }

    private function checkOnAddGroup($request, $resultArray = null)
    {
        $result = 200;

        if (!is_string($request['group']) || trim($request['group']) === '') {
            return trans('Error: Please choose a group to add or remove!', [], Session::get('userLanguage'));
        }
        if (!in_array($request['groupaction'], ['add', 'remove'], true)) {
            return __('Please choose whether to add records to or remove records from the group.');
        }
        if ($request['group'] != '') {
            if ($request['selected'] == 'all') {
                $result = trans('Error: Add group to all refs not allowed!', [], Session::get('userLanguage'));

            } else if (count(array_filter($request->input(), function ($key) {
                    return strpos($key, 'chkbox') !== FALSE;
                }, ARRAY_FILTER_USE_KEY)) == 0) {
                //Todo Language
                $result = trans('Error: Please select an item!', [], Session::get('userLanguage'));
            } else if ($resultArray !== null && count($resultArray) === 0) {
                $result = trans('Error: Please select an item!', [], Session::get('userLanguage'));
            } else if ($resultArray !== null && count($resultArray) > config('yarm.maximum_add_remove_groups', 250)) {
                //Todo Lang
                $result = trans('Error: Add/Remove - Maximum ' . config('yarm.maximum_add_remove_groups', 250) . ' items allowed!!', [], Session::get('userLanguage'));
            }
        }
        return $result;
    }

    /**
     * @param Request $request
     * @return \Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\RedirectResponse|\Illuminate\Http\Response
     * @throws \PhpOffice\PhpWord\Exception\Exception
     * @throws \Throwable
     */
    public function export(Request $request)
    {
        // Submit intent comes from the clicked button, not shared group fields
        // or translated button text. Empty values from older buttons still count.
        $groupRequest = $request->exists('Submit_addremove_groups');
        if ($groupRequest) {
            $groupCheck = $this->checkOnAddGroup($request);
            if ($groupCheck !== 200) return back()->with('alert-danger', $groupCheck);
        }

        $resultArray = $this->searchData($request);
        if ($request->is('api/*') && $resultArray !== false) {
            $allowedIds = app(\Yarm\Yarm\Services\ApiRecordAccess::class)
                ->scope(\Yarm\Yarm\Models\Ref::query())->whereIn('refs.id', $resultArray->pluck('id'))->pluck('refs.id')->all();
            $resultArray = $resultArray->whereIn('id', $allowedIds)->values();
        }
        if ($request->is('api/*') && ($resultArray === false || count($resultArray) === 0)) {
            return ApiBaseController::sendError('No records matched the export request.', '', 404);
        }

//        \Log::debug('loaded?', [$resultArray]);


        //Return error when nothing is selected
        if ($resultArray === false) {
            //Todo lang
            return back()->with('alert-danger', trans('Error: No items selected!', [], Session::get('userLanguage')));
        }

        //Check if user wan't to add group and has selected a group - else return back
        if ($groupRequest) {
            $checkOnGroup = $this->checkOnAddGroup($request, $resultArray);
            if ($checkOnGroup !== 200) return back()->with('alert-danger', $checkOnGroup);
            try {
                $this->addRemoveGroupsToRef($resultArray, $request['group'], $request['groupaction']);
                return back()->with('success', $request['groupaction'] === 'add'
                    ? __('Selected records added to group.') : __('Selected records removed from group.'));
            } catch (\Throwable $e) {
                report($e);
                return back()->with('alert-danger', __('Unable to update group. Please try again.'));
            }
        }

        $resultArray = $resultArray->map(fn ($record) => app(\Yarm\Yarm\Services\ImportNoteService::class)->prepareForExport($record));


        //if no add/remove Groups continue
        //todo refactor - extra method for Groups


        if ($request['export_as'] != 'pdf' and $request['export_as'] != 'json' and $request['export_as'] != 'word' and $request['export_as'] != 'html' and $request['export_as'] != 'odt') {
            if (isset($request['PhaidraUploader']) && isset ($request['FileId']) && $request['PhaidraUploader'] == 'Yes')
                $modsCollection = $this->buildModsCollection($resultArray, $request['PhaidraUploader'], $request['FileId'], $request['export_as']);
            else
                $modsCollection = $this->buildModsCollection($resultArray, false, false, $request['export_as']);

        }

        if ($request['export_as'] == 'mods') {
            return Response($modsCollection, '200')
                ->withHeaders([
                    'Content-Type' => 'application/xml',
                    'Content-Disposition' => 'attachment; filename="modsxml_export.xml"'
                ]);
        }

        /*       //not in use at the moment (10.2020)
               if ($request['export_as'] == 'csv') {
                   $collection = $this->ModsToDiffFormats($modsCollection, 'CSV');
                   return Response($collection, '200')
                       ->withHeaders([
                           'Content-Type' => 'application/csv',
                           'Content-Disposition' => 'attachment; filename="csv_export.csv'
                       ]);
               }*/

        if ($request['export_as'] == 'bibtex') {
            $collection = $this->ModsToDiffFormats($modsCollection, 'BTX');
            return Response($collection, '200')
                ->withHeaders([
                    'Content-Type' => 'application/text/plain',
                    'Content-Disposition' => 'attachment; filename="bibtex_export.bib'
                ]);
        }

        if ($request['export_as'] == 'endnote') {
            $collection = $this->ModsToDiffFormats($modsCollection, 'ENW');
            return Response($collection, '200')->withHeaders([
                'Content-Type' => 'application/text/plain',
                'Content-Disposition' => 'attachment; filename="endnote_export.enw'
            ]);
        }

        if ($request['export_as'] == 'isi') {
            $collection = $this->ModsToDiffFormats($modsCollection, 'ISI');
            return Response($collection, '200')
                ->withHeaders([
                    'Content-Type' => 'application/text/plain',
                    'Content-Disposition' => 'attachment; filename="isi_export.txt'
                ]);
        }

        if ($request['export_as'] == 'ris') {
            $collection = $this->ModsToDiffFormats($modsCollection, 'RIS');
            return Response($collection, '200')
                ->withHeaders([
                    'Content-Type' => 'application/text/plain',
                    'Content-Disposition' => 'attachment; filename="ris_export.ris'
                ]);
        }


        //Todo use config and .env to set standardFormat (maybe options??)
        if (isset($request['cit_format']))
            $formatCitation = $request['cit_format'];
        else
            $formatCitation = 'YARM';

        if ($request['export_as'] == 'pdf') {
            return $this->buildAndExportPdf($resultArray, $formatCitation);
        }

        if ($request['export_as'] == 'word') {
            return $this->buildAndExportDiffFormats($resultArray, 'word', $formatCitation);
        }

        if ($request['export_as'] == 'html') {
            if ($request['output'] == 'browser') {
                return $this->buildAndExportDiffFormats($resultArray, 'html', $formatCitation, true);
            } else {
                return $this->buildAndExportDiffFormats($resultArray, 'html', $formatCitation);
            }

        }

        if ($request['export_as'] == 'odt') {
            return $this->buildAndExportDiffFormats($resultArray, 'odt', $formatCitation);
        }

        if ($request['export_as'] == 'excel') {
            return $this->buildAndExport2Excel($resultArray, 'excel');
        }

        if ($request['export_as'] == 'json') {
            $exportRecord = [];
            $errors = [];
            if (!is_iterable($resultArray)) {
                return back()->with('alert-danger', trans('Error: Export data invalid!', [], Session::get('userLanguage')));
            }

            foreach ($resultArray as $record) {


                if (!empty($record->attributesToArray())) {

                    //json_flag = true returns VIAF_ID etc.
                    //todo use parameter in Request (api)?
                    //f.i. don't show ..

                    $preparedRecord = $record->prepareDataset(true, false);
                    unset($preparedRecord['types']);
                    unset($preparedRecord['specialRoles']);
                    unset($preparedRecord['showNoTypes']);
                    unset($preparedRecord['groups']);

                    //create citation
                    if (isset($request['style']) && $request['style'] != '')
                        $preparedRecord['HTMLCIT'] = $this->makeAndReformatRecord($record, 'html', $request['style']);
                    else
                        $preparedRecord['HTMLCIT'] = $this->makeAndReformatRecord($record, 'html', 'yarm');

                    //check on json_encode errors
                    $json_string = json_encode($preparedRecord, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $error = json_last_error();
                    if ($error > 0) {
                        $errors[] = ['RecordID: ' . $preparedRecord['id'], 'Error: ' . $error];
                    } else {
                        $exportRecord[] = $preparedRecord;
                    }
                } // unless the buffer is empty!!
            }

            $payload = empty($errors) ? $exportRecord : $errors;

            return response()->json(
                $payload,
                200,
                [],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        return redirect()->back()->with('alert-danger', trans('Error: Unsupported export format!', [], Session::get('userLanguage')));
    }

    /**
     * @param $request
     * @param $roles
     * @param $queryLib
     * @return bool
     */
    private
    function exportDataSearchRequest($request, $roles, $queryLib)
    {
        return app(ExportQueryWorkflowService::class)->exportDataSearchRequest(
            $request,
            $roles,
            $queryLib,
            fn ($incomingRequest, $searchIn) => $this->buildIdsArrayAndSearchIn($incomingRequest, $searchIn)
        );

    }

    /**
     * @param $request
     * @return mixed
     */
    private
    function exportDataApiRequest($request, $roles, $queryLib)
    {
        return app(ExportRequestWorkflowService::class)->exportDataApiRequest($request, $roles, $queryLib);
    }

    /**
     * @param $file
     */
    public
    function exportHtmlAsEpub($file)
    {

        //replace <br> in $file;
        $file = str_replace("<br>", "<br />", $file);

        $zipBase = app_path('Includes/epub/') . "yarm.epub";
        $zipName = FileController::getUploadsStoragePath("TempEpub" . rand(1, 100) . ".epub");

        //set picture for cover
        //Todo use acronym for name picture from .env!
        $picture = app_path('Includes/epub/') . strtolower(config('yarm.sys_name')) . "_cover4epub.png";

        copy($zipBase, $zipName);

        if (file_exists($zipBase) && file_exists($picture)) {

            $zip = new ZipArchive;
            $zip->open($zipName);
            $zip->addFromString('OEBPS/Text/Section0001.xhtml', $file);
            $zip->addFile($picture, 'OEBPS/images/cover4epub.png');
            //$error = $zip->getStatusString();
            $zip->close();
            $output = file_get_contents($zipName);
            unlink($zipName);

            return response($output, 200, [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename=' . strtoupper(config('yarm.sys_name')) . '_Export.epub',
                'Content-Length' => strlen($output),
            ]);

        } else
            return false;
    }

    /**
     * @param $file
     */
    public
    static function exportHtmlAsPdf($file)
    {

        PDF::SetDefaultMonospacedFont('PDF_FONT_MONOSPACED');
        PDF::SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        PDF::SetHeaderMargin(PDF_MARGIN_HEADER);
        PDF::SetFooterMargin(PDF_MARGIN_FOOTER);
        PDF::SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        PDF::setImageScale(PDF_IMAGE_SCALE_RATIO);
        PDF::setFontSubsetting(true);
        PDF::SetFont('dejavusans', '', 11, '', true);
        PDF::AddPage();

        //PDF::setTextShadow(array('enabled' => true, 'depth_w' => 0.2, 'depth_h' => 0.2, 'color' => array(196, 196, 196), 'opacity' => 1, 'blend_mode' => 'Normal'));
        PDF::writeHTMLCell(0, 0, '', '', $file . "\n", 0, 1, 0, true, '', true);

        //Output

        PDF::Output('pdf_export.pdf', 'I');
    }


    /**
     * @param $request
     * @return array
     */
    public
    function makeArray4SelectedData($request)
    {
        //For selected data with checkboxes

        $idsArray = null;

        $requestParameters = $request->all();

        //Foreach checked checkbox fill idsArray
        foreach (array_keys($requestParameters) as $keyParameter) {
            if (strpos($keyParameter, 'chkbox') !== false) {
                $idsArray[] = $requestParameters[$keyParameter];
            }
        }
        return $idsArray;
    }

    /**
     * @param $source
     * @param $para
     * @return false|string
     */
    private
    function ModsToDiffFormats($source, $para)
    {
        $xslt = dirname(__DIR__, 2) . '/Includes/xsl/mods2dforms.xsl';
        $xml = simplexml_load_string($source);
        $sourceText = $this->throughXsl($xml, $xslt, $para);
        return $sourceText;
    }

    /**
     * @param $request
     * @return bool
     */
    private
    function searchData($request)
    {
        return app(ExportQueryWorkflowService::class)->searchData(
            $request,
            fn ($incomingRequest) => $this->showSelectedData($incomingRequest),
            fn ($incomingRequest, $roles, $queryLib) => $this->exportDataApiRequest($incomingRequest, $roles, $queryLib),
            fn ($incomingRequest, $roles, $queryLib) => $this->exportDataSearchRequest($incomingRequest, $roles, $queryLib)
        );
    }

    /**
     * @param $request
     * @return mixed
     */
    private
    function showSelectedData($request)
    {
        //$paginationValue = PaginationController::getPaginationItemCount();
        $value = $request['type'];
        //$selected = $value;

        $roles = Role::roles();

        if (!isset($request['sort1'])) {
            $request = SortController::makeSortorderArray($request);
        }

        $query = JoinController::buildJoints($roles, $request);

        if (($request['selected'] ?? null) === 'checked') {
            $idsArray = $this->makeArray4SelectedData($request);

            if (empty($idsArray)) {
                return false;
            }
        }

        if (isset($idsArray))
            $query->whereIn('refs.id', $idsArray);

        $query = RefListViewController::cFSDBuildWhere($value, $query, $request);

        $query = SortController::addSortCriteria($query, $request, 'ListView', '');
        //$query = RefListViewController::cFSDBuildOrderBy($value, $query);

        $data = $query->distinct()->take(config('yarm.maximum_export', 1000))->get();
        return $data;
    }

    /**
     * @param $xmlversion1
     * @param $xslname
     * @param string $para
     * @param string $para2
     * @return false|string
     */
    public
    static function throughXsl($xmlversion1, $xslname, $para = "", $para2 = "")
    {
        $parameter = array(
            "otp" => $para,
            "usr" => $para2,
        );

        $xsl = new \DOMDocument;

        $xsl->load($xslname, LIBXML_NOCDATA);
        $proc = new \XSLTProcessor;
        $proc->importStylesheet($xsl);

        $proc->setParameter('', $parameter);

        // The legacy dforms stylesheet generates XML as text. Escape source text
        // once for that output layer, without changing the caller's document.
        if (str_contains($xslname, 'dforms2mods')) {
            $sourceDocument = new \DOMDocument;
            $sourceDocument->loadXML($xmlversion1->asXML(), LIBXML_NONET);
            $xpath = new \DOMXPath($sourceDocument);
            foreach ($xpath->query('//text()') as $text) {
                $text->nodeValue = htmlspecialchars($text->nodeValue, ENT_XML1 | ENT_NOQUOTES, 'UTF-8');
            }
            $xmlversion1 = simplexml_load_string($sourceDocument->saveXML(), \SimpleXMLElement::class, LIBXML_NONET);
        }

        $sourceText = $proc->transformToXml($xmlversion1);
        //replace '<<' and '>>' with '' (<< and >> SOS and ST not allowed in YARM)
        $sourceText = str_replace(["<<", ">>", "\u{0098}", "\u{009c}"], '', $sourceText);

        if (strpos($xslname, 'dforms2mods') == false
            and strpos($xslname, 'marc2Mods') == false) {
            $sourceText = str_replace(["<", ".>",], '-', $sourceText);
        }

        return $sourceText;
    }

    public
    function downloadNotImported()
    {
        $data = Session::get('notImportedArray');
        $sourceFormat = Session::get('notImportedArrayFormat');
        if (trim($data) != "")
            return self::exportDataToDiffFormatsWithoutConversion($data, $sourceFormat);
        return back()->with('alert-danger', __('Not Found') . '!');

    }

    public
    static function exportDataToDiffFormatsWithoutConversion($data, $format)
    {
        $format_extensions = ['mods xml' => 'xml', 'bibtex' => 'bib', 'endnote' => 'enw', 'isi' => 'txt', 'ris' => 'ris', 'marc' => 'mrcx', 'txt' => 'txt', 'text' => 'txt'];
        $format = strtolower(trim($format));
        $extension = $format_extensions[$format] ?? 'txt';
        return Response($data, '200')
            ->withHeaders([
                'Content-Type' => 'application/text/plain',
                'Content-Disposition' => 'attachment; filename="' . $format . '_not_imported.' . $extension
            ]);

    }
}
