<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Http\Controllers\ExportController;

class ApiRefModsService
{
    public function convertToMods($ref, $fileId)
    {
        $exportArray = [];

        $record = app(ModsExportDatasetService::class)->prepareForFile($ref, (int) $fileId);
        $record['updated_at'] = ($record['updated_at'] ?? null)?->format('M d Y') ?? '';
        $exportArray[] = $record;

        $xml = new \SimpleXMLElement("<?xml version='1.0' encoding='UTF-8'?><Collection></Collection>");
        $xml = ExportController::Array_to_xml($exportArray, $xml);
        $xml = $xml->asXML();

        $xsl = dirname(__DIR__) . '/Includes/xsl/dforms2mods.xsl';
        $xmlversion1 = simplexml_load_string($xml);

        return ExportController::throughXsl($xmlversion1, $xsl, "YARM", "");
    }
}
