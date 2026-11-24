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
        try {
            $response = app(\Yarm\Yarm\Services\SafeRemoteFetcher::class)->head($url);
            $type = strtolower(trim(explode(';', $response['headers']['content-type'] ?? '')[0]));
            if ($response['status'] >= 200 && $response['status'] < 300) {
                return match ($type) {
                    'application/pdf','application/msword','text/html' => 'Content-Type: '.$type,
                    'text/xml','application/xml','application/tei+xml' => 'Content-Type: txt/xml',
                    'text/plain' => 'Content-Type: txt/plain', default => false,
                };
            }
        } catch (\Throwable) {}
        return false;
    }

    private static function checkIfPdfIsReadable($pdf)
    {
        return ReadableParserController::checkIfPDFIsReadable($pdf) !== false;
    }

    private static function makeLinksForLinks($URLRecord, $id)
    {
        $html = '';
        foreach ($URLRecord['Links'] as $entry) {
            if (!auth()->user()) continue;
            $value = (string) ($entry['Value'][0] ?? '');
            $display = self::displayDataForLink((string) ($entry['Comment'][0] ?? ''), $value);
            $label = e($display['text']);
            $suffix = e($display['remark']).' ('.e((string) ($entry['License'][0] ?? '')).')';
            $url = app(\Yarm\Yarm\Services\BibliographicDisplayData::class)->safeUrl($value);
            if ($url === null) {
                $html .= '<li><span>'.$label.'</span>'.$suffix.'</li>';
                continue;
            }
            $href = e($url);
            $shelf = '';
            $extension = strtolower(pathinfo(parse_url($value, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
            if (in_array($extension, ['txt','doc','docx','pdf','odt','xml'], true)) {
                $readable = self::checkURLIsVAlid($value) !== false;
                $shelf = '<a id="add-to-bookshelf" data-refid="'.(int) $id.'" data-name="'.e($display['text'])
                    .'" data-identifierid="'.(int) ($entry['identifierId'][0] ?? 0).'" href="#">'
                    .'<i title="'.($readable ? 'Add to bookshelf' : 'Not readable').'" class="fa fa-book" style="color:'
                    .($readable ? 'seagreen' : 'red').'"></i></a> ';
            }
            $html .= '<li><a href="'.$href.'"><i title="Download" class="fa fa-download" style="color:steelblue"></i></a> '
                .$shelf.'<a href="'.$href.'" target="_blank" rel="noopener noreferrer">'.$label.'</a>'.$suffix.'</li>';
        }
        return $html;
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

    private static function storedFileMarkup($data, $id, ?string $color = null, bool $readable = true): string
    {
        $name = (string) $data['name'];
        $comment = empty($data['comment']) ? '' : ' ('.$data['comment'].')';
        $url = url('/'.strtolower(config('yarm.sys_name')).'/downloadFile/').'?'
            .http_build_query(['name'=>$name], '', '&', PHP_QUERY_RFC3986);
        $html = '<a href="'.e($url).'"><i title="Download" class="fa fa-download" style="color:steelblue"></i></a> ';
        if ($color !== null && app(ExtensionRegistry::class)->enabled('reading-list')) {
            $icon = '<i title="'.($readable ? 'Add to bookshelf' : 'Not readable').'" class="fa fa-book" style="color:'.$color.'"></i>';
            $html .= $readable
                ? '<a id="add-to-bookshelf" data-refid="'.(int) $id.'" data-name="'.e($name).'" data-id="'.(int) $data['id'].'" href="#">'.$icon.'</a> '
                : '<span>'.$icon.'</span> ';
        }
        return $html.'<i style="color:black">('.e($name.$comment).')</i>';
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
            $fileToBookshelfYes = self::storedFileMarkup($data, $id, 'seagreen');
            $fileToBookshelfUnchecked = self::storedFileMarkup($data, $id, 'orange');
            $fileToBookshelfNo = self::storedFileMarkup($data, $id, 'red', false);
            $pdfToBookshelfYes = $fileToBookshelfYes;
            $pdfToBookshelfUnchecked = $fileToBookshelfUnchecked;
            $pdfToBookshelfNo = $fileToBookshelfNo;
            $fileSimpleDownload = self::storedFileMarkup($data, $id);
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
                $data['Identifiers'] .= "<li><span class='font-weight-bold'>" . e($identifier['Type'][0]) . " = </span>" . e($identifier['Value'][0]) . "</li>";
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
