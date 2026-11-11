<?php

return static function (string $root): void {
    mkdir($root.'/Includes/epub', 0700, true);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a4ioAAAAASUVORK5CYII=');
    $zip = new ZipArchive;
    if ($zip->open($root.'/Includes/epub/yarm.epub', ZipArchive::CREATE) !== true) {
        throw new RuntimeException('Cannot create fixture.');
    }
    $zip->addFromString('mimetype', 'application/epub+zip');
    $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
    $zip->addFromString('META-INF/container.xml', '<?xml version="1.0"?><container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>');
    $zip->addFromString('OEBPS/content.opf', '<?xml version="1.0"?><package version="2.0" unique-identifier="book-id" xmlns="http://www.idpf.org/2007/opf"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:identifier id="book-id">old-id</dc:identifier><dc:title>Old title</dc:title><dc:language>en</dc:language><meta name="cover" content="cover"/></metadata><manifest><item id="section" href="Text/Section0001.xhtml" media-type="application/xhtml+xml"/><item id="ncx" href="toc.ncx" media-type="application/x-dtbncx+xml"/><item id="cover" href="Images/cover4epub.png" media-type="image/png"/></manifest><spine toc="ncx"><itemref idref="section"/></spine></package>');
    $zip->addFromString('OEBPS/toc.ncx', '<?xml version="1.0"?><ncx version="2005-1" xmlns="http://www.daisy.org/z3986/2005/ncx/"><head><meta name="dtb:uid" content="old-id"/></head><docTitle><text>Old title</text></docTitle><navMap><navPoint id="start" playOrder="1"><navLabel><text>Start</text></navLabel><content src="Text/Section0001.xhtml"/></navPoint></navMap></ncx>');
    $zip->addFromString('OEBPS/Text/Section0001.xhtml', '<html xmlns="http://www.w3.org/1999/xhtml"><head><title>Old title</title></head><body><p>Placeholder</p></body></html>');
    $zip->addFromString('OEBPS/Images/cover4epub.png', $png);
    $zip->close();
    file_put_contents($root.'/Includes/epub/yarm_cover4epub.png', $png);
};
