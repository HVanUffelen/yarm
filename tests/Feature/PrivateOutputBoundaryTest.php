<?php

namespace Yarm\Yarm\Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class PrivateOutputBoundaryTest extends TestCase
{
    public function test_summary_supports_citation_styles_and_legacy_spaces_without_allowing_attributes(): void
    {
        $html=app(\Yarm\Yarm\Services\SearchSummaryHtml::class)->render(
            '&nbsp1. <span class="text-uppercase">Title</span><span class="font-italic">Book</span><span class="text-uppercase" onclick="alert(1)">Bad</span>');
        $this->assertStringContainsString("\u{00A0}1.", $html);
        $this->assertStringContainsString('<span class="text-uppercase">Title</span>', $html);
        $this->assertStringContainsString('<span class="font-italic">Book</span>', $html);
        $this->assertStringNotContainsString('<span class="text-uppercase" onclick', $html);
    }

    public function test_import_flash_allows_only_plain_breaks_and_escapes_markup(): void
    {
        session()->put('success', 'Imported<br>Count<br /><img src=x onerror=alert(1)><br onclick=x>Bad');
        $html=view('yarm::ydbviews.messages.messages')->render();
        $this->assertStringContainsString("Imported<br />\nCount", $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<br onclick', $html);
        $this->assertStringNotContainsString('&lt;br&gt;', $html);
    }
    public function test_summary_preserves_fixed_formatting_but_renders_injected_html_as_text(): void
    {
        $html=app(\Yarm\Yarm\Services\SearchSummaryHtml::class)->render(
            '<span class="font-weight-bold">Selected:</span><br><img src=x onerror=alert(1)><span onclick=alert(1)>X</span>');
        $this->assertStringContainsString('<span class="font-weight-bold">Selected:</span><br>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<span onclick', $html);
        $this->assertStringContainsString('&lt;img', $html);
    }

    public function test_flash_messages_do_not_render_request_derived_html(): void
    {
        session()->put('alert-danger','Invalid <img src=x onerror=alert(1)> parameter');
        session()->put('success','<script>alert(1)</script>');
        $html=view('yarm::ydbviews.messages.messages')->render();
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;img', $html);
    }

    public function test_api_rejects_html_in_other_fields_without_a_notes_property(): void
    {
        $controller=app(\Yarm\Yarm\Http\Controllers\Api\ApiRefController::class);
        $method=new \ReflectionMethod($controller,'validateRequest');
        foreach ([['title'=>'<img src=x onerror=alert(1)>'],['title'=>'<b>Bad</b>','notes'=>'Plain notes']] as $fields) {
            $request=Request::create('/api/ref','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],json_encode($fields));
            $this->assertFalse($method->invoke($controller,$request)[0]);
        }
        $request=Request::create('/api/ref','POST',[],[],[],['CONTENT_TYPE'=>'application/json'],json_encode(['title'=>'Normal & literal title']));
        $this->assertTrue($method->invoke($controller,$request)[0]);
    }

    public function test_api_scope_cannot_be_bypassed_by_an_existing_top_level_or(): void
    {
        config(['database.default'=>'api_or_fixture','database.connections.api_or_fixture'=>
            ['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
        \Illuminate\Support\Facades\DB::connection()->getSchemaBuilder()->create('refs',function($t){
            $t->id();$t->string('title');$t->integer('status_id');
        });
        \Illuminate\Support\Facades\DB::table('refs')->insert([
            ['id'=>1,'title'=>'PUBLIC','status_id'=>1],['id'=>2,'title'=>'SECRET','status_id'=>2]]);
        $resolver=\Mockery::mock(\Yarm\Yarm\Services\ReferenceDataResolver::class);
        $resolver->shouldReceive('statusId')->with('Checked')->andReturn(1);
        $this->app->instance(\Yarm\Yarm\Services\ReferenceDataResolver::class,$resolver);
        $query=\Yarm\Yarm\Models\Ref::query()->where('refs.title','SECRET')->orWhere('refs.title','PUBLIC');
        $rows=app(\Yarm\Yarm\Services\ApiRecordAccess::class)->scope($query)->pluck('refs.id')->all();
        $this->assertSame([1],$rows);
    }

    public function test_invalid_search_redirect_does_not_serialize_request_headers(): void
    {
        $request=Request::create('/yarm/search','GET',[
            'field0'=>['year'],'search0'=>['not-a-year'],'criterium0'=>['LIKE']]);
        $request->headers->set('Cookie','session=PRIVATE_COOKIE_SENTINEL');
        $request->headers->set('Authorization','Bearer PRIVATE_AUTH_SENTINEL');
        $request->setLaravelSession(app('session')->driver());
        $response=app(\Yarm\Yarm\Services\SearchWorkflowService::class)->search($request);
        $this->assertSame(302,$response->getStatusCode());
        $this->assertStringNotContainsString('PRIVATE_', $response->headers->get('Location'));
        $this->assertNull(parse_url($response->headers->get('Location'),PHP_URL_QUERY));
        $this->assertSame(['not-a-year'],session('searchKeys.search0'));
    }
}
