<?php
namespace Yarm\Yarm\Tests\Unit;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportEditionNormalizer;

class ImportEditionNormalizerTest extends TestCase
{
    public function test_text_editions_are_preserved_without_guessing_numbers(): void
    {
        foreach (['New ed','Limitierte Erstausg','2nd revised edition','2147483648'] as $value) {
            $ref=new Ref;$ref->edition=$value;$ref->notes='Original note';
            $normalizer=new ImportEditionNormalizer;$normalizer->apply($ref);
            $this->assertNull($ref->edition);
            $this->assertStringContainsString('Edition statement: '.$value,$ref->notes);
            $before=$ref->notes;$normalizer->apply($ref);$this->assertSame($before,$ref->notes);
        }
        $ref=new Ref;$ref->edition='2';(new ImportEditionNormalizer)->apply($ref);
        $this->assertSame(2,$ref->edition);
    }
}
