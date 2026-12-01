<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\License;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Role;
use Yarm\Yarm\Models\Style;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Yarm\Yarm\Services\ExtensionRegistry;
use Yarm\Yarm\Contracts\SearchIndex;
use Yarm\Yarm\Services\CitationStyleRegistry;
use Yarm\Yarm\Services\ReferenceDataResolver;

//should be present for the bookshelf package

/**
 * Class FileController
 * @package Yarm\Yarm\Http\Controllers
 */
class FileController extends Controller
{
    public static function uploadsStorage(): FilesystemAdapter
    {
        $disk = Storage::disk(self::getUploadsDisk());

        if (self::shouldUseLegacyUploadsRoot($disk)) {
            return Storage::build([
                'driver' => 'local',
                'root' => storage_path('app'),
                'throw' => false,
            ]);
        }

        return $disk;
    }

    private static function shouldUseLegacyUploadsRoot(FilesystemAdapter $disk): bool
    {
        if (self::getUploadsDisk() !== 'local') {
            return false;
        }

        $diskRoot = rtrim($disk->path(''), '/\\');
        $legacyRoot = rtrim(storage_path('app'), '/\\');
        $privateRoot = $legacyRoot . DIRECTORY_SEPARATOR . 'private';
        $uploadsRoot = $legacyRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, self::getUploadsRoot());

        return $diskRoot === $privateRoot && is_dir($uploadsRoot);
    }

    public static function getUploadsRoot(): string
    {
        return trim(config('yarm.uploads_root', 'YARMDBUploads'), '/\\');
    }

    public static function getUploadsDisk(): string
    {
        $configuredDisk = config('yarm.uploads_disk', config('yarm.storage_disk', 'local'));

        return array_key_exists($configuredDisk, config('filesystems.disks', []))
            ? $configuredDisk
            : config('yarm.storage_disk', 'local');
    }

    public static function getUploadsPath(string $path = ''): string
    {
        $path = ltrim($path, '/\\');
        $configuredDisk = config('yarm.uploads_disk', config('yarm.storage_disk', 'local'));

        if (self::getUploadsDisk() === $configuredDisk && self::getUploadsDisk() !== config('yarm.storage_disk', 'local')) {
            return $path;
        }

        return $path === '' ? self::getUploadsRoot() : self::getUploadsRoot() . '/' . $path;
    }

    public static function getUploadsStoragePath(string $path = ''): string
    {
        $resolvedPath = self::uploadsStorage()->path(self::getUploadsPath($path));

        if ($resolvedPath !== '') {
            return $resolvedPath;
        }

        $relativePath = trim(self::getUploadsRoot() . '/' . ltrim($path, '/\\'), '/\\');

        return storage_path('app/' . $relativePath);
    }

    public static function getUploadsUnusedPath(string $path = ''): string
    {
        $unusedRoot = self::getUploadsRoot() . '_Unused';
        $path = ltrim($path, '/\\');

        return $path === '' ? $unusedRoot : $unusedRoot . '/' . $path;
    }

    /**
     * FileController constructor.
     */
    public function __construct()
    {
        $this->middleware('auth')->except('show', 'addDropDownData');
        $this->middleware('can:create-ref')->only('store', 'createFilename', 'addFileToSTorage');
        $this->middleware('can:edit-ref')->only('edit', 'addFileToSTorage');
        $this->middleware('can:update-ref')->only('update', 'addFileToSTorage');
        $this->middleware('can:delete-ref')->only('destroy', 'deleteFileInTableAndStorage');
        //ToDo we don't use this permission, isn't?
        //$this->middleware('can:upload-file')->only('store');
    }

    /**
     * @param $author
     * @param $file
     * @param $fileName
     * @param $fileId
     */
    public static function addFileToStorage($file, $fileName, $fileId)
    {
        $teiFlag = false;
        app(\Yarm\Yarm\Services\StoredFileAccess::class)->validatePath(new Request(['name' => $fileName]), 'name');
        if (strtolower($file->getClientOriginalExtension()) === 'zip') {
            $reader = app(\Yarm\Yarm\Services\SafeZipArchive::class);
            try {
                $archive = $reader->open($file->getPathname());
                try { $reader->inspect($archive); } finally { $archive->close(); }
            } catch (\Throwable) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => __('Unsafe or oversized ZIP archive.')]);
            }
        }

        try {

            if (strpos($fileName, '/') !== false)
                self::checkIfDirectoryAlreadyExists($fileName);
            self::uploadsStorage()->put(self::getUploadsPath($fileName), $file->get());

        } catch (\Throwable $e) {
            return back()->with('alert-danger', 'Error FileController - addFileToStorage: ' . $e->getMessage());
        }

        //Change TEI-Header if tei.xml
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension == 'xml' or $extension == 'zip') {
            try {
                $teiFlag = self::addNewTeiHeader($extension, $file, $fileName, $fileId);
            } catch (\Throwable $e) {
                return back()->with('alert-danger', 'Error Files 2: ' . $e->getMessage());
            }

        }

        //update table files
        $dataFiles = File::find($fileId);
        if ($dataFiles) {
            $dataFiles['readable'] = self::determineReadableState($fileName);
        }
        if ($teiFlag == true)
            $dataFiles['tei'] = 1;
        try {
            $dataFiles->timestamps = true;
            $success = $dataFiles->save();
        } catch (\Throwable $e) {
            return back()->with('alert-danger', 'Error Files 3: ' . $e->getMessage());
        }
    }

    private static function determineReadableState(string $fileName): string
    {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            $text = ReadableParserController::checkIfPDFIsReadable(self::getUploadsStoragePath($fileName));

            return trim((string) $text) !== '' ? 'yes' : 'no';
        }

        if (in_array($extension, ['txt', 'xml', 'htm', 'html'], true)) {
            return 'yes';
        }

        return 'unchecked';
    }

    /**
     * @param $extension
     * @param $file
     * @param $fileName
     * @param $fileId
     * @return bool
     */
    private static function addNewTeiHeader($extension, $file, $fileName, $fileId)
    {


        if ($extension == 'xml') {
            if (self::checkIfTEI($file)) {
                $header = self::createNewTEIHeader($fileId);
                if (!is_string($header) || trim($header) === '') { return true; }
                $newTEIFile = self::putNewTeiHeaderinFile($file, $header, true);
                self::uploadsStorage()->put(self::getUploadsPath($fileName), $newTEIFile);
                return true;

            }
        } else if ($extension == 'zip') {
            $reader = app(\Yarm\Yarm\Services\SafeZipArchive::class);
            $zip = $reader->open(self::getUploadsStoragePath($fileName), true);
            try {
                $reader->inspect($zip);
                if ($zip->locateName('tei.xml') !== false) {
                    $header = self::createNewTEIHeader($fileId);
                    if (!is_string($header) || trim($header) === '') { return true; }
                    $newTEIFile = self::putNewTeiHeaderinFile(self::getTeiFromZip($fileName, $zip), $header, false);

                    $zip->deleteName('tei.xml');
                    $zip->addFromString('tei.xml', $newTEIFile);
                    return true;
                }
            } finally { $zip->close(); }

        }
    }

    public function imageLink(Request $request)
    {
        $access = app(\Yarm\Yarm\Services\StoredFileAccess::class);
        $path = $access->validatePath($request, 'filename');
        if (!$request->user() || $request->user()->isWebsite()) {
            abort_if(File::query()->where('name', $path)->get()->contains(
                fn ($file) => File::isCoverFile($file) && !File::isPublicCoverNoteAllowed($file)
            ), 403);
        }
        $visibleFile = $access->files($path, $request)->exists();
        $registered = File::query()->where('name', $path)->exists();
        // A note link must not make a registered file from an inaccessible
        // record readable. Standalone note attachments have no files row.
        $allowed = !$request->user()?->isWebsite() && $visibleFile;
        abort_unless($allowed || ((!$registered || $visibleFile) && $this->isPublishedInVisibleNotes($path, $request)), 403);

        try {
            $file = self::uploadsStorage()->get(self::getUploadsPath($path));

            $type = (new \finfo(FILEINFO_MIME_TYPE))->buffer($file);
            abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/avif'], true), 404);

            $response = Response::make($file, 200);
            $response->header("Content-Type", $type);
            $response->header('Cache-Control', 'private, no-store');
            $response->header('X-Content-Type-Options', 'nosniff');
            return $response;
        } catch (\Throwable $e) {
            abort(404);
        }
    }

    public function thumbnailLink(Request $request)
    {
        $access = app(\Yarm\Yarm\Services\StoredFileAccess::class);
        $path = $access->validatePath($request, 'filename');
        $fileRecord = File::query()
            ->where('name', $path)
            ->whereHas('ref', function ($query) use ($request) {
                $query->where('status_id', app(ReferenceDataResolver::class)->statusId('Checked'));
                app(\Yarm\Yarm\Services\StoredFileAccess::class)->scopeRecords($query, $request);
            })
            ->first();

        if (!$fileRecord || !$this->isCoverImage($fileRecord)
            || ((!$request->user() || $request->user()->isWebsite())
                && !File::isPublicCoverAllowed($fileRecord))) {
            abort(404);
        }

        try {
            $storagePath = self::getUploadsPath($path);
            abort_if(self::uploadsStorage()->size($storagePath) > 8 * 1024 * 1024, 404);
            $stream = self::uploadsStorage()->readStream($storagePath);
            abort_unless(is_resource($stream), 404);
            try {
                $contents = stream_get_contents($stream, 8 * 1024 * 1024 + 1);
            } finally {
                fclose($stream);
            }
            abort_unless(is_string($contents) && strlen($contents) <= 8 * 1024 * 1024, 404);
            $dimensions = @getimagesizefromstring($contents);
            abort_unless($dimensions && $dimensions[0] > 0 && $dimensions[1] > 0
                && $dimensions[0] * $dimensions[1] <= 16000000, 404);
            $source = imagecreatefromstring($contents);

            if ($source === false) {
                abort(404);
            }

            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(1, 130 / $width, 150 / $height);
            $thumbnailWidth = max(1, (int) round($width * $scale));
            $thumbnailHeight = max(1, (int) round($height * $scale));
            $thumbnail = imagecreatetruecolor($thumbnailWidth, $thumbnailHeight);
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            if ($extension === 'png') {
                imagealphablending($thumbnail, false);
                imagesavealpha($thumbnail, true);
                $transparent = imagecolorallocatealpha($thumbnail, 0, 0, 0, 127);
                imagefill($thumbnail, 0, 0, $transparent);
            } else {
                $white = imagecolorallocate($thumbnail, 255, 255, 255);
                imagefill($thumbnail, 0, 0, $white);
            }

            imagecopyresampled(
                $thumbnail,
                $source,
                0,
                0,
                0,
                0,
                $thumbnailWidth,
                $thumbnailHeight,
                $width,
                $height
            );

            ob_start();
            if ($extension === 'png') {
                imagepng($thumbnail, null, 7);
                $type = 'image/png';
            } else {
                imagejpeg($thumbnail, null, 82);
                $type = 'image/jpeg';
            }
            $thumbnailContents = ob_get_clean();
            imagedestroy($source);
            imagedestroy($thumbnail);

            return Response::make($thumbnailContents, 200, [
                'Content-Type' => $type,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable $e) {
            abort(404);
        }
    }

    private function isPublishedInVisibleNotes(string $path, Request $request): bool
    {
        if ($path === '') {
            return false;
        }

        $imagePath = '/' . strtolower(config('yarm.sys_name')) . '/image?filename=';
        $encodedPath = implode('/', array_map('rawurlencode', explode('/', str_replace('\\', '/', $path))));
        $relativeUrls = [$imagePath . $path, $imagePath . $encodedPath];
        $absolutePrefix = rtrim(config('app.url'), ' /');
        $acceptedUrls = array_values(array_unique(array_merge(
            $relativeUrls,
            array_map(static fn ($url) => $absolutePrefix . $url, $relativeUrls)
        )));

        $query = Ref::query()
            ->select(['id', 'notes'])
            ->whereNotNull('notes')
            ->where('notes', 'like', '%/image?filename=%');

        app(\Yarm\Yarm\Services\StoredFileAccess::class)->scopeRecords($query, $request);

        return $query->cursor()->contains(function ($ref) use ($acceptedUrls) {
            $notes = (string) $ref->notes;

            foreach ($acceptedUrls as $url) {
                if (preg_match('~' . preg_quote($url, '~') . '(?=[\\s)"\'<>]|$)~u', $notes) === 1) {
                    return true;
                }
            }

            return false;
        });
    }

    private function isCoverImage(File $file): bool
    {
        $name = strtolower((string) $file->name);
        return (str_ends_with($name, '.jpg') || str_ends_with($name, '.jpeg') || str_ends_with($name, '.png'))
            && File::isCoverFile($file)
            && !str_contains(strtolower((string) $file->comment), 'covernf');
    }

    /**
     * @param $fileName
     */
    public static function checkIfDirectoryAlreadyExists($fileName)
    {
        $pathInfo = pathinfo($fileName);
        $dir = $pathInfo['dirname'];
        if (!self::uploadsStorage()->exists(self::getUploadsPath($dir))) {
            self::uploadsStorage()->makeDirectory(self::getUploadsPath($dir));
        }
    }

    /**
     * @param $TEIData
     * @return false|string|string[]
     */
    private static function changeTEIHeader($TEIData)
    {
        $Template = self::teiHeaderTemplate();
        if ($Template !== null) {
            $TEITemplate = file_get_contents($Template);
            for ($i = 0; $i < count($TEIData[0]); $i++) {
                $value=(string)$TEIData[0][$i]['Value'];
                if ($TEIData[0][$i]['Name'] !== 'TEIXenodata') {
                    $value=htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                }
                $TEITemplate = str_replace('###' . $TEIData[0][$i]['Name'] . '###', $value, $TEITemplate);
            }

            return $TEITemplate;
        }
    }

    private static function teiHeaderTemplate(): ?string
    {
        $path = app(ExtensionRegistry::class)->first('document.xml-header-template');
        return is_string($path) && is_file($path) && is_readable($path) ? $path : null;
    }

    /**
     * @param $file
     * @return bool
     */
    private static function checkIfTEI($file)
    {
        return strpos(self::xmlFileContents($file), 'teiHeader') !== false;
    }

    /** Never call get() on an Eloquent file: it would query the entire files table. */
    private static function xmlFileContents($file): string
    {
        if ($file instanceof File) {
            $contents = self::uploadsStorage()->get(self::getUploadsPath($file->name));
        } elseif ($file instanceof \Symfony\Component\HttpFoundation\File\File) {
            $contents = file_get_contents($file->getPathname());
        } else {
            throw new \InvalidArgumentException('Expected an uploaded or stored XML file.');
        }
        if (!is_string($contents)) { throw new \RuntimeException('Cannot read the selected XML file.'); }
        return $contents;
    }

    /** Refresh format metadata without rewriting an existing file or its header. */
    private static function refreshStoredXmlType(File $file): void
    {
        if (strtolower(pathinfo($file->name, PATHINFO_EXTENSION)) !== 'xml') {
            return;
        }
        if (self::uploadsStorage()->exists(self::getUploadsPath($file->name))) {
            $file->tei = self::checkIfTEI($file) ? 1 : 0;
        }
    }

    private static function refreshStoredXmlHeader(File $file): void
    {
        if((int)$file->tei===1
            && strtolower(pathinfo($file->name,PATHINFO_EXTENSION))==='xml'
            && self::uploadsStorage()->exists(self::getUploadsPath($file->name))) {
            self::addNewTeiHeader('xml',$file,$file->name,$file->id);
        }
    }

    /**
     * @param $author
     * @param $file_id
     * @param $id
     * @param $extension
     * @return string
     */
    public static function createFilename($author, $file_id, $id, $extension)
    {
        $extension = strtolower((string) $extension);
        if (!preg_match('/^[a-z0-9]{1,12}$/D', $extension)) { throw new \InvalidArgumentException('Invalid file extension.'); }
        $author = trim(mb_substr(preg_replace('/[^\p{L}\p{N}_.]/u', '', (string) $author) ?? '', 0, 80), '.');
        if ($author) {
            $author = rtrim(str_replace([' ', '[', ']', '-', '(', ')'], '', $author), '.');
            $fileName = mb_strtolower($author, 'UTF-8') . '/' . $id . '_' . $file_id . '_' . $author . '.' . $extension;
        } else
            $fileName = '_noauthor/' . $id . '_' . $file_id . '_.' . $extension;

        //change specials to normal chars
        $name = iconv('utf-8', 'ascii//TRANSLIT', $fileName);
        return $fileName;

    }

    /**
     * @param $fileId
     * @return false|string|string[]
     */
    private static function createNewTEIHeader($fileId)
    {
        // Keep original metadata when this installation has no replacement template.
        $template=self::teiHeaderTemplate();
        if ($template===null) { return null; }
        $contents=file_get_contents($template);
        if(trim($contents)==='') { return null; }
        // A literal header template does not require reference metadata rendering.
        if(!str_contains($contents,'###')) { return $contents; }
        $file = File::findOrFail($fileId);
        $record = Ref::findOrFail($file->ref_id);
        $TEIData = self::generateData4NewTEIHeader($record, $file);
        $newTEIHeader = self::changeTEIHeader($TEIData);
        return $newTEIHeader;

    }

    /**
     * @param $file
     * @return RedirectResponse|true
     */
    public static function deleteFileInTableAndStorage($file)
    {
        $fileAndPath = self::getUploadsPath($file->name);
        try {
            self::uploadsStorage()->delete($fileAndPath);
        } catch (\Throwable $e) {
            return back()->with('alert-danger', 'Error Files 4: ' . 'Can\'t delete file in storage');
        }

        //delete files in table files
        $data = File::find($file->id);
        if ($data !== null) {
            try {
                $success = $data->delete();
            } catch (\Throwable $e) {
                return back()->with('alert-danger', 'Error Files 5: ' . 'Can\'t delete file in table');
            }
        }

        //delete file from Bookshelf

        try {
            app(ExtensionRegistry::class)->first('reading-list.remove-file', (int) $file->id);
        } catch (\Throwable $e) {
            return back()->with('alert-danger', 'Error: ' . 'Can\'t remove file from reading list');
        }

        //delete file from ElasticSearch (if Package is present)
        $searchIndex = app(SearchIndex::class);
        if ($searchIndex->available()) {
            try {
                $searchIndex->removeFile($file);
            } catch (\Throwable $e) {
                self::sendMailOnError('FileController - deleteFileInTableAndStorage - ', 'Error saving File to Elasticsearch!', $e, $file->id);
                return back()->with('alert-danger', 'Error: ' . 'Can\'t delete file in ES (' . $e->getMessage() . ')');
            }
        }
        return true; //everything went fine
    }

    /**
     * @param $record
     * @return array
     * @throws \Throwable
     */
    private static function generateData4NewTEIHeader($record, File $file)
    {
        $TEIArray = array();
        // generate Xenodata
        $prepared = $record->prepareDataset(false, false);
        $licence = License::find($file->license_id);
        if (!$licence) {
            throw new \RuntimeException('Selected file licence was not found; original file was not changed.');
        }
        $fileLicence = $licence->link ?: $licence->name;
        $TEIXenoDataMods = \Yarm\Yarm\Services\TeiHeaderMetadataService::withFileLicence(
            self::makeXenoDataset($prepared), $fileLicence
        );
        //cut xml-header
        $TEIXenoDataMods = preg_replace('/^\s*<\?xml[^?]*\?>\s*/', '', $TEIXenoDataMods);
        $TEIXenoDataMods = str_replace("\n\n", "\n\t", $TEIXenoDataMods);

        $data['ref'] = $record;
        $citationView = app(CitationStyleRegistry::class)->resolve(Style::getNameStyle());
        $title = trim(preg_replace('/\s+/', ' ', html_entity_decode(
            strip_tags(ExportController::reformatBladeExport(view($citationView, $data)->render())),
            ENT_QUOTES | ENT_HTML5, 'UTF-8'
        )));


        $TEIArray[] = array(
            array("Name" => "TEITitle", "Value" => $title),
            array("Name" => "TEIAuthor", "Value" => $prepared['author'] ?? ''),
            array("Name" => "TEICreationDate", "Value" => $TEICreationDate = $record['created_at']),
            array("Name" => "TEILicence", "Value" => $fileLicence),
            array("Name" => "TEIIdentifier", "Value" => strtoupper(config('yarm.sys_name')) . "_Upload"),
            array("Name" => "TEIXenodata", "Value" => $TEIXenoDataMods),
        );
        return $TEIArray;
    }


    /**
     * @param $file
     * @param $zip
     * @return string
     */
    private static function getTeiFromZip($fileName, $zip)
    {
        $reader = app(\Yarm\Yarm\Services\SafeZipArchive::class);
        $entries = $reader->inspect($zip);
        return $reader->read($zip, 'tei.xml', $entries['tei.xml']);
    }

    /**
     * @param $record
     * @return false|string
     */
    private static function makeXenoDataset(array $record)
    {
        $record['updated_at'] = $record['updated_at']->format('M d Y');
        $record = array($record);

        $xml = new \SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><Collection></Collection>");

        $xml = ExportController::Array_to_xml($record, $xml);

        $xml = $xml->asXML();

        $xsl = app_path('Includes/xsl/dforms2mods.xsl');
        $xmlversion1 = simplexml_load_string($xml);

        $modsCollectionString = ExportController::throughXsl($xmlversion1, $xsl, "YARM", "");
        return $modsCollectionString;
    }

    /**
     * @param $file
     * @param $newTeiHeader
     * @param $getContent
     * @return string
     */
    private static function putNewTeiHeaderinFile($file, $newTeiHeader, $getContent)
    {

        if ($getContent == true)
            $TEIFile = self::xmlFileContents($file);
        else
            $TEIFile = $file;

        $previous=libxml_use_internal_errors(true);
        try {
            $document=new \DOMDocument(); $document->preserveWhiteSpace=true;
            $headerDocument=new \DOMDocument();
            if(!$document->loadXML($TEIFile,LIBXML_NONET) || $document->doctype
                || $document->documentElement->localName!=='TEI'
                || !$headerDocument->loadXML('<TEI xmlns="http://www.tei-c.org/ns/1.0">'.$newTeiHeader.'</TEI>',LIBXML_NONET)) {
                throw new \RuntimeException('Invalid TEI or replacement header; original file was not changed.');
            }
            $old=(new \DOMXPath($document))->query('/*[local-name()="TEI"]/*[local-name()="teiHeader"]');
            $new=(new \DOMXPath($headerDocument))->query('/*/*');
            if($old->length!==1 || $new->length!==1 || $new->item(0)->localName!=='teiHeader') {
                throw new \RuntimeException('Expected one TEI header; original file was not changed.');
            }
            \Yarm\Yarm\Services\TeiHeaderMetadataService::preserveEvidence($old->item(0), $new->item(0));
            $old->item(0)->parentNode->replaceChild($document->importNode($new->item(0),true),$old->item(0));
            return $document->saveXML();
        } finally {
            libxml_clear_errors(); libxml_use_internal_errors($previous);
        }

    }

    public static function updateFileData($request, $id)
    {
        $file = file::find($request->f_id[$id]);
        $file->license_id = $request->f_licenses[$id];
        $file->comment = $request->f_comment[$id];
        self::refreshStoredXmlType($file);
        if(app(\Yarm\Yarm\Services\FileFormPersistenceService::class)->save($file, $request, $id)) {
            self::refreshStoredXmlHeader($file);
        }
    }

    /**
     * @param Request $request
     * @param $dataSet
     */
    public static function store(Request $request, $dataSet)
    {

        $filesArray = $request['f_id'];

        for ($i = 0; $i < count($request['f_id']); $i++) {
            $fid = $request['f_id'][$i];

            if (is_null($fid) and isset($request->file[$i]) and !is_null($request->file[$i])) {

                //add file to table and store
                $extension = $request->file[$i]->getClientOriginalExtension();
                $author = (isset($request->input(['author_surname'])[0]) ? $request->input(['author_surname'])[0] : '');
                $id = $dataSet['id'];

                $allowedfileExtension = explode(',', config('yarm.upload_filetypes', "pdf,jpg,jpeg,png,docx,rtf,doc,txt,zip,xml,html,htm,mp3,mp4,mp2,wmv"));
                $check = in_array(strtolower($extension), $allowedfileExtension);

                if ($check) {
                    $newFile = new file;
                    $newFile['ref_id'] = $id;

                    if ($request->input('f_comment')[$i] == null)
                        $fcomment = '';
                    else
                        $fcomment = $request->input('f_comment')[$i];

                    $newFile['comment'] = $fcomment;

                    $newFile['license_id'] = $request->input('f_licenses')[$i];
                    try {
                        $success = app(\Yarm\Yarm\Services\FileFormPersistenceService::class)->save($newFile, $request, $i);
                        if ($success) {
                            $file_id = $newFile->id;
                            $filesArray[$i] = strval($file_id);
                            $fileName = FileController::createFilename($author, $newFile->id, $id, $extension);
                            //update name
                            $newFile['name'] = $fileName;
                            $newFile->timestamps = true;
                            $saving_success = $newFile->save();
                            //                            //save to storage
                            //                            FileController::addFileToStorage($request->file[$i], $fileName, $file_id);
                            //                            //add file to Elasticsearch
                            //                            app(SearchIndex::class)->indexFile($newFile);

                        }
                        //toDo Lang
                    } catch (\Throwable $e) {
                        self::sendMailOnError('Error 1a - FileController', 'Error saving File!', $e, $file_id);
                        return back()->with('alert-danger', 'Error 1 adding file to storage! File id =  ' . $file_id);
                    }

                    if ($saving_success === true) {
                        try {
                            //save to storage
                            FileController::addFileToStorage($request->file[$i], $fileName, $file_id);
                        } catch (\Throwable $e) {
                            self::sendMailOnError('Error 1b - FileController', 'Error adding file to storage! !', $e, $file_id);
                            return back()->with('alert-danger', 'Error 1 adding file to storage! File id =  ' . $file_id);
                        }
                    }

                    //add file to Elasticsearch
                    $searchIndex = app(SearchIndex::class);
                    if ($searchIndex->available()) {
                        if (!$newFile->id or $newFile->id == 0) {
                            self::sendMailOnError('Error 1c - FileController', 'No fileId!', '', '0');
                            return back()->with('Error 1c - FileController', 'No fileId!', '', '0');
                        }
                        $errorEs = Null;
                        try {

                            //load roles to session if session key roles is no present! = Necessary if user store File to ES before sessions has key roles
                            $sessionRoles = Role::roles();

                            $searchIndex->indexFile($newFile);
                        } catch (\Throwable $e) {
                            self::sendMailOnError("Error 1d - Store File to Elasticsearch", $errorEs, $e, $newFile->id);
                            return back()->with($errorEs);
                        }
                    }

                } else {
                    return back()->with('alert-danger', 'Upload not allowed!');
                }


            } else {
                $file = $dataSet->files()->where('id', $fid)->first();


                if (!is_null($file)) {
                    $file->comment = $request['f_comment'][$i];
                    $file->license_id = License::where('id', $request['f_licenses'][$i])->first()['id'];

                    try {
                        $file->timestamps = true;
                        self::refreshStoredXmlType($file);
                        app(\Yarm\Yarm\Services\FileFormPersistenceService::class)->save($file, $request, $i);
                    } catch (\Throwable $e) {
                        return back()->with('alert-danger', 'Error saving file to table! File id =  ' . $file['id']);

                    }
                }
            }
        }

        //Todo here we store eventually a second time, new files are already stored!!!
        /*if (app(SearchIndex::class)->available()) {
            try {
                $success = app(SearchIndex::class)->available();
            } catch (\Throwable $e) {
                self::sendMailOnError('FileController - store - ', 'Error saving File to Elasticsearch!', $e, $id);
                return back()->with('alert-danger', ' Error saving file to Elasticsearch. File id =  ' . $id . '(' . $e->getMessage() . ') Please contact the Administor');
            }
        }*/

        //Todo make different functions!!
        //delete files not present anymore (in table and storage) - combine with ESearch??
        //changeTEI-Header if necessary!!
        foreach ($dataSet->files as $file) {
            $ext = pathinfo($file->name, PATHINFO_EXTENSION);
            if (!in_array($file->id, $filesArray)) {
                try {
                    FileController::deleteFileInTableAndStorage($file);
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', 'Error deleting file from Storage. File id =  ' . $file->id);
                }

            } else if ($ext == 'zip' || $ext == 'xml' || $file->tei == 1) {
                try {
                    self::addNewTeiHeader($ext, $file, $file->name, $file->id);
                } catch (\Throwable $e) {
                    return back()->with('alert-danger', 'Error Files 7: ' . $e->getMessage());
                }
            }
        }
    }

    public static function sendMailOnError($function, $error, $e, $id)
    {
        $administrator = config('yarm.sys_administrator');
        if (!is_string($administrator) || trim($administrator) === '') {
            return;
        }

        Mail::raw($function . $error . '(' . $e . ')', function ($m) use ($administrator, $id, $error) {
            $m->to($administrator)->subject($error . '! Id =' . $id);
        });
    }

    /** Delete downloaded/unzipped items (Shelfbooks from server is Book is deleted from table
     * @param $book
     */
    public
    static function deleteDownloadedZippedShelfBooksFromServer($book)
    {
        // Retained compatibility hook. Shelf metadata is not authority to delete
        // shared or legacy storage directories. Cache retention/GC is separate.
    }

}
