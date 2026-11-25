<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;

class AdminActionLabelsTest extends TestCase
{
    public function test_admin_and_user_links_have_translated_escaped_action_names(): void
    {
        app('translator')->addLines(['*.Edit' => 'Edit "record"', '*.Delete' => 'Delete record', '*.Disable user' => 'Disable account'], 'en');
        app()->setLocale('en');
        foreach (['admin_tables.inc.tableData_inc' => 'Delete record', 'user.inc.tableDataUser_inc' => 'Disable account'] as $template => $delete) {
            $html = view('yarm::ydbviews.'.$template, [
                'TblColNames' => [], 'TblModel' => 'user',
                'TblData_values' => (object) ['id' => 7, 'enabled' => 'true'],
            ])->render();
            $document = new \DOMDocument();
            @$document->loadHTML($html);
            $links = $document->getElementsByTagName('a');
            $this->assertSame('Edit "record"', $links->item(0)->getAttribute('aria-label'));
            $this->assertSame($delete, $links->item(1)->getAttribute('aria-label'));
            $this->assertSame('7', $links->item(0)->getAttribute('data-id'));
        }
    }
}
