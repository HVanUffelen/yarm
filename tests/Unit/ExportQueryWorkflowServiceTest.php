<?php

namespace Yarm\Yarm\Tests\Unit;

use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Services\ExportQueryWorkflowService;

class ExportQueryWorkflowServiceTest extends TestCase
{
    public function test_individual_record_selection_takes_precedence_over_the_export_view(): void
    {
        $request = Request::create('/export', 'GET', [
            'selected' => 'checked',
            'view' => 'search',
            'chkbox0' => '42',
        ]);

        $result = (new ExportQueryWorkflowService())->searchData(
            $request,
            fn (Request $incomingRequest) => ['selected' => $incomingRequest->input('chkbox0')],
            fn () => $this->fail('The API export must not run for an individual selection.'),
            fn () => $this->fail('The stored search export must not run for an individual selection.'),
        );

        $this->assertSame(['selected' => '42'], $result);
    }
}
