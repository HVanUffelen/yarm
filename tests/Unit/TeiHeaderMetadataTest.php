<?php
namespace Yarm\Yarm\Tests\Unit;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;
use Yarm\Yarm\Http\Controllers\FileController;
use Yarm\Yarm\Services\TeiHeaderMetadataService as Metadata;

class TeiHeaderMetadataTest extends TestCase
{
    private function doc(string $xml): DOMDocument
    {
        $doc = new DOMDocument();
        $this->assertTrue($doc->loadXML($xml, LIBXML_NONET));
        return $doc;
    }

    public function test_file_licence_replaces_both_legacy_and_current_embedded_rights_without_changing_other_metadata(): void
    {
        $xml = '<m:modsCollection xmlns:m="http://www.loc.gov/mods/v3"><m:mods ID="record"><m:titleInfo><m:title>A &amp; B</m:title></m:titleInfo><m:accesscondition type="use and reproduction">All rights reserved</m:accesscondition><m:accessCondition type="use and reproduction">Old licence</m:accessCondition><m:accessCondition type="restriction on access">Reading room only</m:accessCondition></m:mods></m:modsCollection>';
        foreach (['http://creativecommons.org/licenses/by/4.0/', 'All rights reserved', 'Custom A & B'] as $licence) {
            $doc = $this->doc(Metadata::withFileLicence($xml, $licence));
            $xp = new DOMXPath($doc);
            $xp->registerNamespace('m', 'http://www.loc.gov/mods/v3');
            $this->assertSame(1, $xp->query('//m:accessCondition[@type="use and reproduction"]')->length);
            $this->assertSame(0, $xp->query('//m:accesscondition')->length);
            $this->assertSame($licence, $xp->evaluate('string(//m:accessCondition[@type="use and reproduction"])'));
            $this->assertSame('Reading room only', $xp->evaluate('string(//m:accessCondition[@type="restriction on access"])'));
            $this->assertSame('A & B', $xp->evaluate('string(//m:title)'));
            $this->assertSame('record', $xp->evaluate('string(//m:mods/@ID)'));
        }
    }

    public function test_rights_are_added_when_the_stylesheet_emits_none(): void
    {
        $doc = $this->doc(Metadata::withFileLicence('<mods xmlns="http://www.loc.gov/mods/v3"><titleInfo><title>Current</title></titleInfo></mods>', 'All rights reserved'));
        $this->assertSame('All rights reserved', $doc->getElementsByTagNameNS('http://www.loc.gov/mods/v3', 'accessCondition')->item(0)->textContent);
    }

    public function test_equivalence_ignores_prefixes_and_indentation_but_preserves_namespaces_attributes_and_values(): void
    {
        $a = $this->doc('<mods xmlns="urn:mods"><title lang="en">A &amp; B</title></mods>');
        $b = $this->doc("<m:mods xmlns:m=\"urn:mods\">\n <m:title lang=\"en\">A &amp; B</m:title>\n</m:mods>");
        $this->assertTrue(Metadata::equivalent($a->documentElement, $b->documentElement));
        $this->assertSame(Metadata::semanticHash($a->documentElement), Metadata::semanticHash($b->documentElement));
        foreach (['<mods xmlns="urn:other"><title lang="en">A &amp; B</title></mods>', '<mods xmlns="urn:mods"><title lang="de">A &amp; B</title></mods>', '<mods xmlns="urn:mods"><title lang="en">Different</title></mods>'] as $xml) {
            $this->assertFalse(Metadata::equivalent($a->documentElement, $this->doc($xml)->documentElement));
        }
    }

    public function test_replacement_keeps_revision_conversion_and_profile_evidence_and_text_idempotently(): void
    {
        $original = '<TEI xmlns="http://www.tei-c.org/ns/1.0"><teiHeader><fileDesc><titleStmt><title>Old</title></titleStmt></fileDesc><encodingDesc><appInfo><application xml:id="docxtotei" ident="TEI_fromDOCX" version="2.15.0"><label>DOCX to TEI</label></application></appInfo></encodingDesc><profileDesc><langUsage><language ident="de">German</language></langUsage></profileDesc><revisionDesc><listChange><change><name>StudentIn</name><date>2017-11-03</date></change></listChange></revisionDesc></teiHeader><text><front><p>Front</p></front><body><p>Unchanged &amp; exact text</p></body><back><p>Back</p></back></text></TEI>';
        $header = '<teiHeader><fileDesc><titleStmt><title>Current</title></titleStmt></fileDesc><encodingDesc><projectDesc><p>DLBT</p></projectDesc></encodingDesc></teiHeader>';
        $method = new \ReflectionMethod(FileController::class, 'putNewTeiHeaderinFile');
        $updated = $method->invoke(null, $original, $header, false);
        $again = $method->invoke(null, $updated, $header, false);
        $before = $this->doc($original);
        $after = $this->doc($updated);
        foreach (['revisionDesc', 'profileDesc', 'appInfo', 'text'] as $name) {
            $this->assertTrue(Metadata::equivalent($before->getElementsByTagName($name)->item(0), $after->getElementsByTagName($name)->item(0)), $name);
        }
        $this->assertSame('Current', $after->getElementsByTagName('title')->item(0)->textContent);
        $this->assertSame('DLBT', $after->getElementsByTagName('projectDesc')->item(0)->textContent);
        $this->assertTrue(Metadata::equivalent($after->documentElement, $this->doc($again)->documentElement));
    }

    public function test_conflicting_template_history_is_rejected(): void
    {
        $a = $this->doc('<teiHeader><revisionDesc><change>Historical</change></revisionDesc></teiHeader>');
        $b = $this->doc('<teiHeader><revisionDesc><change>Different</change></revisionDesc></teiHeader>');
        $this->expectException(\RuntimeException::class);
        Metadata::preserveEvidence($a->documentElement, $b->documentElement);
    }

    public function test_invalid_embedded_metadata_is_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        Metadata::withFileLicence('<broken>', 'CC BY 4.0');
    }
}
