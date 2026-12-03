<?php
namespace Yarm\Yarm\Services;

class BulkImportAdapter
{
    public function import(string $xml, string $source, string $sourceId): array
    {
        return app(\Yarm\Yarm\Http\Controllers\ImportController::class)->importBulkMarcRecord($xml, $source, $sourceId);
    }
}
