<?php

namespace Yarm\Yarm\Tests\Feature;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\ExportController;

class ExcelExportSecurityTest extends TestCase
{
    public static function cellValues(): array
    {
        return [
            'formula' => ['=1+1', '=1+1', DataType::TYPE_STRING],
            'hyperlink formula' => ['=HYPERLINK("https://example.test/","source")', '=HYPERLINK("https://example.test/","source")', DataType::TYPE_STRING],
            'equals only' => ['=', '=', DataType::TYPE_STRING],
            'plus prefix' => ['+1+1', '+1+1', DataType::TYPE_STRING],
            'minus prefix' => ['-1+1', '-1+1', DataType::TYPE_STRING],
            'at prefix' => ['@SUM(A1:A2)', '@SUM(A1:A2)', DataType::TYPE_STRING],
            'tab prefix' => ["\t=1+1", "\t=1+1", DataType::TYPE_STRING],
            'newline prefix' => ["\n=1+1", "\n=1+1", DataType::TYPE_STRING],
            'leading zero identifier' => ['001234', '001234', DataType::TYPE_STRING],
            'numeric text' => ['2026', '2026', DataType::TYPE_STRING],
            'negative numeric text' => ['-42', '-42', DataType::TYPE_STRING],
            'boolean text' => ['TRUE', 'TRUE', DataType::TYPE_STRING],
            'Unicode' => ['Über den Text — 日本語', 'Über den Text — 日本語', DataType::TYPE_STRING],
            'array formula' => [['=1+1', 'second'], '=1+1, second', DataType::TYPE_STRING],
            'array Unicode' => [['Müller', 'Émile'], 'Müller, Émile', DataType::TYPE_STRING],
            'native integer' => [2026, 2026, DataType::TYPE_NUMERIC],
            'native decimal' => [12.5, 12.5, DataType::TYPE_NUMERIC],
            'native boolean' => [true, true, DataType::TYPE_BOOL],
            'native false' => [false, false, DataType::TYPE_BOOL],
            'null' => [null, null, DataType::TYPE_NULL],
        ];
    }

    #[DataProvider('cellValues')]
    public function test_generated_xlsx_preserves_data_without_creating_formulas(mixed $input, mixed $expected, string $type): void
    {
        $record = new class($input) {
            public function __construct(private mixed $value) {}
            public function prepareDataSet(...$arguments): array { return ['title' => $this->value]; }
        };
        $method = new \ReflectionMethod(ExportController::class, 'buildAndExport2Excel');
        $response = $method->invoke(new ExportController, [$record], 'excel');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="excel_export.xlsx"', $response->headers->get('Content-Disposition'));
        $temporary = tempnam(sys_get_temp_dir(), 'yarm_excel_security_');
        try {
            file_put_contents($temporary, $response->getContent());
            $book = IOFactory::load($temporary);
            $cell = $book->getActiveSheet()->getCell('A2');
            $this->assertSame($type, $cell->getDataType());
            $this->assertSame($expected, $cell->getValue());
            $this->assertFalse($cell->isFormula());
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($temporary));
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            $document = new \DOMDocument;
            $this->assertTrue($document->loadXML($xml, LIBXML_NONET));
            $this->assertSame(0, $document->getElementsByTagName('f')->length);
            $book->disconnectWorksheets();
        } finally {
            unlink($temporary);
        }
    }
}
