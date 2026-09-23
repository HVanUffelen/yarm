<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\Identifier_type;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yarm\Yarm\Services\ExtensionRegistry;

class DownloadController extends Controller
{
    /**
     * @param $url
     * @return bool|mixed
     */
    public static function checkURLIsVAlid($url)
    {
        $file_headers = @get_headers($url);
        $InvalidHeaders = array('404', '403', '500');

        //Todo add types for jpeg etc...

        $Types = array('Content-Type: application/pdf', 'Content-Type: txt/xml', 'Content-Type: application/msword', 'Content-Type: text/html', 'Content-Type: txt/plain');
        foreach ($InvalidHeaders as $HeaderVal) {
            if (strstr($file_headers[0], $HeaderVal)) {
                $exists = false;
                return $exists;
            }
        }
        foreach ($Types as $application) {
            if (array_search($application, $file_headers) !== false) {
                $Type = $application;
                return $Type;
            }
        }
    }

    private static function checkIfPdfIsReadable($pdf)
    {
        $parser = new \Smalot\PdfParser\Parser();
        $document = $parser->parseFile($pdf);
        $text = $document->getText();

        if ($text != '')
            return true;
        else
            return false;
    }

    private static function makeLinksForLinks($URLRecord, $id)
    {
        $linksData = '';
        $Extensions = ['txt', 'doc', 'docx', 'pdf', 'odt', 'xml'];
        foreach ($URLRecord['Links'] as $links) {
            $display = self::displayDataForLink((string) ($links['Comment'][0] ?? ''), (string) ($links['Value'][0] ?? ''));
            $comment = $display['text'];
            $remark = $display['remark'];
            if ($links['License'][0] != '')
                $license = $links['License'][0];
            else
                $license = '';
            $LinkToBookshelfYes = "<li><a href=" . $links['Value'][0] . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . "'" . $comment . "'" . " data-identifierid=" . $links['identifierId'][0] . " href='#'><i data-toggle='tooltip' title='Add to bookshelf' class=\"fa fa-book\" style=\"color:seagreen\"></i></a> <a href=\"" . $links['Value'][0] . "\" target = \"_blank\">" . $comment . "</a>" . $remark . " (" . $license . ")</li>";
            //$LinkToBookshelfUnchecked = "<li><a href=" . $links['Value'][0] . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . "'" . $comment . "'" . " data-identifierid=" . $links['identifierId'][0] . " href='#'><i data-toggle='tooltip' title='Add to bookshelf' class=\"fa fa-book\" style=\"color:seagreen\"></i></a> <a href=\"" . $links['Value'][0] . "\" target = \"_blank\">" . $comment . "</a> (" . $license . ")</li>";
            $LinkToBookshelfNo = "<li><a href=" . $links['Value'][0] . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . "'" . $comment . "'" . " data-identifierid=" . $links['identifierId'][0] . " href='#'><i data-toggle='tooltip' title='Not readable' class=\"fa fa - book\" style=\"color:red\"></i></a> <a href=\"" . $links['Value'][0] . "\" target = \"_blank\">" . $comment . "</a>" . $remark . " (" . $license . ")</li>";
            $LinkOnlyDownload = "<li><a href=" . $links['Value'][0] . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a>  <a href=\"" . $links['Value'][0] . "\" target = \"_blank\">" . $comment . "</a>" . $remark . " (" . $license . ")</li>";
            if (Auth()->user()) {
                if (array_search(pathinfo($links['Value'][0], PATHINFO_EXTENSION), $Extensions) !== false) {
                    try {
                        $type = self::checkURLIsVAlid($links['Value'][0]);
                        if ($type !== false) {
                            //don't check pdf here (to much time)
//                            if ($type = "Content-Type: application/pdf") {
//                                if (self::checkIfPdfIsReadable ($links['Value'][0]))
                            $linksData .= $LinkToBookshelfYes;
//                                } else {
//                                  $Links .= $LinkToBookshelfNo;
                            //                            }
                            //}
                        } else {
                            $linksData .= $LinkToBookshelfNo;
                        }
                    } catch (\Throwable $e) {
                        $linksData .= $LinkToBookshelfNo;
                    }
                    //break;
                } else {
                    $linksData .= $LinkOnlyDownload;
                }
            }
        }
        return $linksData;
    }

    private static function displayDataForLink(string $comment, string $value): array
    {
        $comment = trim($comment);
        if ($comment === '') {
            return ['text' => $value, 'remark' => ''];
        }

        $genericComments = array_map(
            static fn ($label) => strtolower(trim((string) $label)),
            (array) config('yarm-import.identifier_display.link_comments_as_url', [])
        );

        if (in_array(strtolower($comment), $genericComments, true)) {
            return ['text' => $value, 'remark' => ''];
        }

        $remarkComments = array_map(
            static fn ($label) => strtolower(trim((string) $label)),
            (array) config('yarm-import.identifier_display.link_comments_as_url_with_remark', [])
        );

        return in_array(strtolower($comment), $remarkComments, true)
            ? ['text' => $value, 'remark' => ' (' . $comment . ')']
            : ['text' => $comment, 'remark' => ''];
    }

    private static function listAndUnzipFilesFromServer($id)
    {
        $Files = '';
        $files = auth()->user()?->isWebsite()
            ? File::getWebsiteVisibleFiles($id)
            : File::getFiles($id);

        foreach ($files as $data) {
            if ($data['comment'])
                $comment = " (" . $data['comment'] . ")";
            else
                $comment = '';
            $fileExtension = strtolower(pathinfo($data['name'], PATHINFO_EXTENSION));
            $storedReadable = strtolower((string) ($data['readable'] ?? ''));
            $fileToBookshelfYes = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i class=\"fa fa-download\" style=\"color:steelblue\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
            $fileToBookshelfUnchecked = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i class=\"fa fa-download\" style=\"color:steelblue\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
            $fileToBookshelfNo = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
            $pdfToBookshelfYes = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
            $pdfToBookshelfUnchecked = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
            $pdfToBookshelfNo = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";

            if (app(ExtensionRegistry::class)->enabled('reading-list')) {
                $fileToBookshelfYes = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . $data['name'] . " data-id=" . $data['id'] . " href='#'><i class=\"fa fa-book\" style=\"color:seagreen\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
                $fileToBookshelfUnchecked = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . $data['name'] . " data-id=" . $data['id'] . " href='#'><i class=\"fa fa-book\" style=\"color:orange\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
                $fileToBookshelfNo = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a href='#'><i data-toggle='tooltip' title='Not readable' class=\"fa fa-book\" style=\"color:red\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
                $pdfToBookshelfYes = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . $data['name'] . " data-id=" . $data['id'] . " href='#'><i data-toggle='tooltip' title='Readable PDF' class=\"fa fa-book\" style=\"color:seagreen\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
                $pdfToBookshelfUnchecked = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <a id='add-to-bookshelf' data-refid =" . $id . " data-name=" . $data['name'] . " data-id=" . $data['id'] . " href='#'><i data-toggle='tooltip' title='PDF not checked' class=\"fa fa-book\" style=\"color:orange\"></i></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";
                $pdfToBookshelfNo = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a> <span><i data-toggle='tooltip' title='PDF not readable' class=\"fa fa-book\" style=\"color:red\"></i></span>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")</i>";

            }
            $fileSimpleDownload = "<a href= " . url('/') . "/" .strtolower(config('yarm.sys_name')) .  "/downloadFile/?name=" . urlencode($data['name']) . "><i data-toggle='tooltip' title='Download' class=\"fa fa-download\" style=\"color:steelblue\"></i></a><a href='#'></a>&nbsp;&nbsp;&nbsp;<i style=\"color:black\">(" . $data['name'] . $comment . ")<\>";
            $Files .= "\n\t\t\t<div class=\"  . 'file_name' . \"  style =\"color:steelblue;\">";

            if (FileController::uploadsStorage()->exists(FileController::getUploadsPath($data['name']))) {
                if (strpos($data['name'], '.zip') !== false) {
                    if (strpos($data['comment'], 'TIFF') !== false) {
                        $Files .= $fileToBookshelfNo;
                    } else {
                        $rendered = app(ExtensionRegistry::class)->apply(
                            'document.render-archive',
                            '',
                            $data,
                            $fileToBookshelfYes,
                            $fileToBookshelfNo
                        );
                        $Files .= $rendered !== '' ? $rendered : $fileToBookshelfYes;
                    }
                } else if ($fileExtension === 'pdf') {
                    if (stripos((string) ($data['comment'] ?? ''), '(NR)') !== false) {
                        $Files .= $pdfToBookshelfNo;
                    } else if ($storedReadable === 'yes') {
                        $Files .= $pdfToBookshelfYes;
                    } else if ($storedReadable === 'no') {
                        $Files .= $pdfToBookshelfNo;
                    } else {
                        $Files .= $pdfToBookshelfUnchecked;
                    }
                } else if (in_array(pathinfo($data['name'], PATHINFO_EXTENSION), ['txt','xml','htm','html'])) {
                    //Todo there is still no conversion for .docx .odt
                    //['docx','odt', 'doc']
                    $Files .= $fileToBookshelfYes;
                } else {
                    $Files .= $fileSimpleDownload;
                }
            } else {
                //File is in Filetable but not on server
                //ToDo: delete file from Filetable. Wanted??
                $Files .= $fileToBookshelfNo;
            }
        }
        return $Files;
    }

    /**
     * @param $URLRecord
     * @param $id
     * @return array
     */
    public static function buildLinksInfoRecord($URLRecord, $id)
    {

        $data = array(
            "Links" => '',
            "Identifiers" => '',
            "Files" => ''
        );

        if (isset($URLRecord['Links'])) {
            $data['Links'] = self::makeLinksForLinks($URLRecord, $id);
        }

        if (isset($URLRecord['Identifiers'])) {
            foreach ($URLRecord['Identifiers'] as $identifier) {
                $data['Identifiers'] .= "<li><span class='font-weight-bold'>" . $identifier['Type'][0] . " = </span>" . $identifier['Value'][0] . "</li>";
            }
        }

        $data = app(ExtensionRegistry::class)->apply('repository.download-links', $data, $URLRecord, (int) $id);

        //List files from server for authors/editors...
        $files = Auth()->user()?->isWebsite()
            ? File::getWebsiteVisibleFiles($id)
            : File::getFiles($id);

        if (Auth()->user() and $files->count() > 0 and $FilesReady = TRUE)
            $data['Files'] = self::listAndUnzipFilesFromServer($id);

        return $data;
    }

}
