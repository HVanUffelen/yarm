<?php

namespace Yarm\Yarm\Tests\Unit;

use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\ImportWebsiteContainerService;
use Yarm\Yarm\Services\ReferenceDataResolver;

class ImportWebsiteContainerServiceTest extends TestCase
{
    public function test_website_container_uses_title_then_url_and_preserves_existing_container(): void
    {
        $this->mock(ReferenceDataResolver::class, fn($mock) => $mock->shouldReceive('typeId')->withArgs(fn($name)=>in_array($name,['Webpage','Website'],true))->andReturn(9));
        $service = new ImportWebsiteContainerService;
        $profile = ['website_container_fallback'=>true];
        $ref = new Ref;$ref->type_id=9;$ref->title='Website title';
        $this->assertTrue($service->apply($ref, ['identifier'=>['url'=>['Url: https://example.org/site']]], $profile));
        $this->assertSame('Website title', $ref->container);
        $ref->title='';$ref->container=' ';
        $this->assertTrue($service->apply($ref, ['identifier'=>['url'=>['Url: https://example.org/site; https://example.org/other']]], $profile));
        $this->assertSame('https://example.org/site', $ref->container);
        $ref->container='Existing host title';
        $this->assertFalse($service->apply($ref, [], $profile));
        $this->assertSame('Existing host title', $ref->container);
    }

    public function test_other_profiles_other_types_and_missing_evidence_are_unchanged(): void
    {
        $this->mock(ReferenceDataResolver::class, fn($mock) => $mock->shouldReceive('typeId')->withArgs(fn($name)=>in_array($name,['Webpage','Website'],true))->andReturn(9));
        $service = new ImportWebsiteContainerService;
        $ref = new Ref;$ref->type_id=9;$ref->title='Website title';
        $this->assertFalse($service->apply($ref, [], []));
        $ref->type_id=8;
        $this->assertFalse($service->apply($ref, [], ['website_container_fallback'=>true]));
        $ref->type_id=9;$ref->title='';
        $this->assertFalse($service->apply($ref, [], ['website_container_fallback'=>true]));
        $this->assertNull($ref->container);
    }
}
