<?php

namespace Yarm\Yarm\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;
use RuntimeException;
use Yarm\Yarm\Http\Controllers\FileController;
use ZipArchive;

/** Build a self-contained text/image EPUB using the installation's EPUB template. */
class EpubExportService
{
    private const XHTML = 'http://www.w3.org/1999/xhtml';

    private const OPF = 'http://www.idpf.org/2007/opf';

    public function export(string $html, ?string $sourceFile = null)
    {
        $template = app_path('Includes/epub/yarm.epub');
        $cover = app_path('Includes/epub/'.strtolower(config('yarm.sys_name')).'_cover4epub.png');
        if (! is_readable($template) || ! is_readable($cover)) {
            return false;
        }
        $input = new ZipArchive;
        if ($input->open($template) !== true) {
            throw new RuntimeException('Cannot read EPUB template.');
        }
        $temporary = tempnam(sys_get_temp_dir(), 'yarm_epub_');
        if ($temporary === false) {
            $input->close();
            throw new RuntimeException('Cannot create EPUB output.');
        }
        chmod($temporary, 0600);
        $output = new ZipArchive;
        $opened = false;
        try {
            $opf = $this->xml($input->getFromName('OEBPS/content.opf'));
            $xp = new DOMXPath($opf);
            $xp->registerNamespace('opf', self::OPF);
            $manifest = $xp->query('/opf:package/opf:manifest')->item(0);
            if (! $manifest) {
                throw new RuntimeException('EPUB template has no manifest.');
            }
            $document = $this->html($html);
            $title = trim($document->getElementsByTagNameNS(self::XHTML, 'title')->item(0)->textContent);
            $identifier = 'urn:uuid:'.Str::uuid();
            $xp->registerNamespace('dc', 'http://purl.org/dc/elements/1.1/');
            $this->setText($xp, '/opf:package/opf:metadata/dc:title', $title);
            $identifierNode = null;
            foreach ($xp->query('/opf:package/opf:metadata/dc:identifier') as $node) {
                if ($node->getAttribute('id') === $opf->documentElement->getAttribute('unique-identifier')) {
                    $identifierNode = $node;
                    break;
                }
            }
            if (! $identifierNode) {
                throw new RuntimeException('EPUB template identifier is incomplete.');
            }
            $identifierNode->textContent = $identifier;
            $language = $document->documentElement->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'lang') ?: 'en';
            $this->setText($xp, '/opf:package/opf:metadata/dc:language', $language);
            $assets = [];
            $totalBytes = 0;
            foreach ($document->getElementsByTagNameNS(self::XHTML, 'img') as $image) {
                $src = $image->getAttribute('src');
                [$bytes, $mime, $extension] = $this->image($src, $sourceFile);
                $hash = hash('sha256', $bytes);
                $id = 'asset-'.$hash;
                $entry = 'Images/'.$id.'.'.$extension;
                if (! isset($assets[$entry])) {
                    $totalBytes += strlen($bytes);
                    if ($totalBytes > 32 * 1024 * 1024 || count($assets) >= 200) {
                        throw new RuntimeException('EPUB images exceed the export limit.');
                    }
                    $assets[$entry] = $bytes;
                    $item = $opf->createElementNS(self::OPF, 'item');
                    $item->setAttribute('id', $id);
                    $item->setAttribute('href', $entry);
                    $item->setAttribute('media-type', $mime);
                    $manifest->appendChild($item);
                }
                $image->setAttribute('src', '../'.$entry);
                if (! $image->hasAttribute('alt')) {
                    $image->setAttribute('alt', '');
                }
            }
            $coverId = $xp->evaluate('string(/opf:package/opf:metadata/opf:meta[@name="cover"]/@content)');
            $coverEntry = null;
            foreach ($xp->query('/opf:package/opf:manifest/opf:item') as $item) {
                if ($item->getAttribute('id') === $coverId) {
                    $coverEntry = 'OEBPS/'.$item->getAttribute('href');
                }
            }
            if (! $coverEntry || $input->locateName($coverEntry) === false) {
                throw new RuntimeException('EPUB template cover is missing.');
            }
            $ncx = $this->xml($input->getFromName('OEBPS/toc.ncx'));
            $nx = new DOMXPath($ncx);
            $nx->registerNamespace('ncx', 'http://www.daisy.org/z3986/2005/ncx/');
            $this->setText($nx, '/ncx:ncx/ncx:docTitle/ncx:text', $title);
            foreach ($nx->query('/ncx:ncx/ncx:head/ncx:meta[@name="dtb:uid"]') as $meta) {
                $meta->setAttribute('content', $identifier);
            }
            if ($output->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Cannot write EPUB output.');
            }
            $opened = true;
            $this->add($output, 'mimetype', 'application/epub+zip');
            $output->setCompressionName('mimetype', ZipArchive::CM_STORE);
            for ($i = 0; $i < $input->numFiles; $i++) {
                $name = $input->getNameIndex($i);
                if ($name === 'mimetype') {
                    continue;
                }
                $bytes = match ($name) {
                    'OEBPS/content.opf' => $opf->saveXML(),
                    'OEBPS/toc.ncx' => $ncx->saveXML(),
                    'OEBPS/Text/Section0001.xhtml' => $document->saveXML(),
                    $coverEntry => file_get_contents($cover),
                    default => $input->getFromIndex($i),
                };
                $this->add($output, $name, $bytes);
            }
            foreach ($assets as $name => $bytes) {
                $this->add($output, 'OEBPS/'.$name, $bytes);
            }
            if (! $output->close()) {
                throw new RuntimeException('Cannot finish EPUB output.');
            }
            $opened = false;
            $bytes = file_get_contents($temporary);

            return response($bytes, 200, [
                'Content-Type' => 'application/epub+zip',
                'Content-Disposition' => 'attachment; filename="'.strtoupper(config('yarm.sys_name')).'_Export.epub"',
                'Content-Length' => strlen($bytes),
            ]);
        } finally {
            $input->close();
            if ($opened) {
                try {
                    $output->close();
                } catch (\Throwable) {
                }
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function add(ZipArchive $zip, string $name, mixed $bytes): void
    {
        if (! is_string($bytes) || ! $zip->addFromString($name, $bytes)) {
            throw new RuntimeException('Cannot package EPUB resource.');
        }
    }

    private function xml(mixed $xml): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new DOMDocument;
            if (! is_string($xml) || ! $doc->loadXML($xml, LIBXML_NONET)) {
                throw new RuntimeException('Invalid EPUB template XML.');
            }
            if ($doc->doctype) {
                $doc->removeChild($doc->doctype);
            }

            return $doc;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function setText(DOMXPath $xp, string $query, string $text): void
    {
        $node = $xp->query($query)->item(0);
        if (! $node) {
            throw new RuntimeException('EPUB template metadata is incomplete.');
        }
        $node->textContent = $text;
    }

    private function html(string $html): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $source = new DOMDocument;
            if (! $source->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET)) {
                throw new RuntimeException('Invalid EPUB HTML.');
            }
            $body = $source->getElementsByTagName('body')->item(0);
            if (! $body) {
                throw new RuntimeException('EPUB has no body.');
            }
            $doc = new DOMDocument('1.0', 'UTF-8');
            $root = $doc->createElementNS(self::XHTML, 'html');
            $doc->appendChild($root);
            $lang = $source->documentElement->getAttribute('lang') ?: $source->documentElement->getAttribute('xml:lang') ?: 'en';
            $root->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:lang', $lang);
            $head = $doc->createElementNS(self::XHTML, 'head');
            $root->appendChild($head);
            $title = trim($source->getElementsByTagName('title')->item(0)?->textContent ?? '') ?: strtoupper(config('yarm.sys_name')).' Export';
            $titleNode = $doc->createElementNS(self::XHTML, 'title');
            $titleNode->appendChild($doc->createTextNode($title));
            $head->appendChild($titleNode);
            $newBody = $doc->createElementNS(self::XHTML, 'body');
            $root->appendChild($newBody);
            foreach ($body->childNodes as $child) {
                $this->copyHtml($child, $doc, $newBody);
            }

            return $doc;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function copyHtml(DOMNode $node, DOMDocument $doc, DOMElement $parent): void
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            if ($parent->localName === 'body' && trim($node->textContent) !== '') {
                $paragraph = $doc->createElementNS(self::XHTML, 'p');
                $parent->appendChild($paragraph);
                $parent = $paragraph;
            }
            $parent->appendChild($doc->createTextNode($node->textContent));

            return;
        }
        if (! $node instanceof DOMElement || in_array(strtolower($node->tagName), ['script', 'iframe', 'object', 'embed', 'form', 'link', 'meta'], true)) {
            return;
        }
        $name = strtolower($node->localName);
        if (in_array($name, ['article', 'aside', 'main', 'section', 'header', 'footer', 'nav', 'figure', 'figcaption'], true)) {
            $name = 'div';
        }
        if ($parent->localName === 'body' && ! in_array($name, ['address', 'blockquote', 'div', 'dl', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'ol', 'p', 'pre', 'table', 'ul'], true)) {
            $paragraph = $doc->createElementNS(self::XHTML, 'p');
            $parent->appendChild($paragraph);
            $parent = $paragraph;
        }
        $copy = $doc->createElementNS(self::XHTML, $name);
        $parent->appendChild($copy);
        foreach ($node->attributes as $attribute) {
            if (in_array($attribute->name, ['xmlns', 'srcset'], true) || str_starts_with(strtolower($attribute->name), 'on')) {
                continue;
            }
            if ($name === 'a' && $attribute->name === 'href' && ! preg_match('~^(?:#|https?://|mailto:)~i', $attribute->value)) {
                continue;
            }
            $copy->setAttribute($attribute->name, $attribute->value);
        }
        foreach ($node->childNodes as $child) {
            $this->copyHtml($child, $doc, $copy);
        }
    }

    private function image(string $src, ?string $sourceFile): array
    {
        if (preg_match('~^data:image/(png|jpeg|gif);base64,([A-Za-z0-9+/=\r\n]+)$~D', $src, $match)) {
            $bytes = base64_decode($match[2], true);
        } else {
            if (! $sourceFile || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $src)) {
                throw new RuntimeException('EPUB images must be local to the source document.');
            }
            $source = strtolower(pathinfo($sourceFile, PATHINFO_EXTENSION)) === 'zip'
                ? 'unzipped/'.pathinfo($sourceFile, PATHINFO_FILENAME).'/tei.xml' : $sourceFile;
            $base = realpath(dirname(FileController::getUploadsStoragePath($source)));
            $path = rawurldecode(parse_url($src, PHP_URL_PATH) ?: '');
            $path = realpath(($base ?: '').'/'.$path);
            if (! $base || ! $path || ! str_starts_with($path, $base.DIRECTORY_SEPARATOR) || ! is_readable($path) || filesize($path) > 16 * 1024 * 1024) {
                throw new RuntimeException('An EPUB image is missing or outside the source directory.');
            }
            $bytes = file_get_contents($path);
        }
        if (! is_string($bytes) || strlen($bytes) > 16 * 1024 * 1024) {
            throw new RuntimeException('Invalid EPUB image.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $extension = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif'][$mime] ?? null;
        if (! $extension || @getimagesizefromstring($bytes) === false) {
            throw new RuntimeException('EPUB images must be valid PNG, JPEG or GIF.');
        }

        return [$bytes, $mime, $extension];
    }
}
