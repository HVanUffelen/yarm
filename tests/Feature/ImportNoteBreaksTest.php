<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Services\ImportConversionService;

class ImportNoteBreaksTest extends TestCase
{
    public function test_marc_note_html_breaks_become_newlines_before_legacy_text_conversion(): void
    {
        $marc = <<<'XML'
<collection xmlns="http://www.loc.gov/MARC21/slim"><record>
<leader>00000nam a2200000 i 4500</leader>
<datafield tag="245" ind1=" " ind2=" "><subfield code="a">Note break test</subfield></datafield>
<datafield tag="500" ind1=" " ind2=" "><subfield code="a">First &lt;br&gt;&lt;br&gt;Second&lt;BR /&gt;Third&lt;br/&gt;Fourth &amp; final.</subfield></datafield>
</record></collection>
XML;
        $conversion = app(ImportConversionService::class);
        $items = $conversion->mods2Yarm($conversion->marc2Mods($marc, 'BNTL'), 'MARC', $marc);
        $notes = $items[1]['notes'];
        $this->assertStringContainsString("First \n\nSecond\nThird\nFourth & final", $notes);
        $this->assertStringNotContainsString('-br>', $notes);
        $this->assertStringNotContainsString('<br', strtolower($notes));
        $this->assertSame('Note break test', $items[1]['title']);
    }

    public function test_direct_mods_notes_support_encoded_and_cdata_breaks_without_losing_existing_newlines(): void
    {
        $mods = <<<'XML'
<modsCollection xmlns="http://www.loc.gov/mods/v3"><mods>
<typeOfResource>text</typeOfResource><titleInfo><title>MODS notes</title></titleInfo>
<note>Encoded&lt;br&gt;break</note>
<note><![CDATA[CDATA<br />break
existing line]]></note>
</mods></modsCollection>
XML;
        $items = app(ImportConversionService::class)->mods2Yarm($mods, 'MODS XML');
        $this->assertStringContainsString("Encoded\nbreak", $items[1]['notes']);
        $this->assertStringContainsString("CDATA\nbreak\nexisting line", $items[1]['notes']);
    }
}
