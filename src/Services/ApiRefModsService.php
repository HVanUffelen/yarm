<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Http\Controllers\ExportController;
use Yarm\Yarm\Models\File;
use Yarm\Yarm\Models\License;

class ApiRefModsService
{
    public function convertToMods($ref, $fileId)
    {
        $exportArray = [];

        $record = app(ImportNoteService::class)->prepareForExport($ref)->prepareDataset(false, false);
        $record['updated_at'] = $record['updated_at']->format('M d Y');
        $record['file_license'] = License::where('id', '=', File::where('id', '=', $fileId)->first()->license_id)->first()->name;
        $exportArray[] = $record;

        $xml = new \SimpleXMLElement("<?xml version='1.0' encoding='UTF-8'?><Collection></Collection>");
        $xml = ExportController::Array_to_xml($exportArray, $xml);
        $xml = $xml->asXML();

        $xsl = app_path('Includes/xsl/dforms2mods.xsl');
        $xmlversion1 = simplexml_load_string($xml);

        return ExportController::throughXsl($xmlversion1, $xsl, "YARM", "");
    }
}
