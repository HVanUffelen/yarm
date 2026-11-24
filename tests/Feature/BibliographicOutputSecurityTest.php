<?php

namespace Yarm\Yarm\Tests\Feature;

use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Services\BibliographicDisplayData;

class BibliographicOutputSecurityTest extends TestCase
{
    public static function styles(): array
    {
        return array_map(fn ($style) => [$style], ['yarm', 'apa', 'apatr', 'mla', 'zootaxa']);
    }

    #[DataProvider('styles')]
    public function test_citation_styles_escape_imported_text_and_links(string $style): void
    {
        $data = array_fill_keys(['author', 'author_full', 'author_withLifedata', 'corporate',
            'editor', 'editor_full', 'editor_withLifedata', 'title', 'subtitle', 'series_title',
            'series_volume', 'series_issue', 'container', 'volume', 'issue', 'issue_title', 'pages',
            'publisher', 'place', 'edition', 'comments_on_year', 'comments_on_publication',
            'comments_on_translation', 'comments_on_illustrations', 'language_target',
            'physical_description', 'translator', 'illustrator', 'preface_postface'], '');
        $data = array_replace($data, ['type' => 'Website', 'year' => '2000', 'id' => 123,
            'primarytxt' => 'true', 'status_id' => 1, 'titleNoDot' => false, 'usePp' => false,
            'specialRoles' => [], 'showNoTypes' => [], 'types' => ['Website'], 'url' => ['javascript:alert(1)', 'https://example.org/?a=1&b=2'],
            'doi' => [], 'author' => 'Smith & Jones, Alice', 'author_full' => 'Smith & Jones, Alice',
            'author_withLifedata' => 'Smith & Jones, Alice',
            'title' => '<img src=x onerror=alert(1)> "Title" & more']);
        $ref = Mockery::mock(Ref::class)->makePartial();
        $ref->shouldReceive('prepareDataForCitation')->once()->andReturn($data);
        $html = view('yarm::ydbviews.styles.format_as_'.$style, [
            'ref' => $ref, 'cachedRoles' => collect(), 'export' => true,
        ])->render();
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertStringContainsString('&amp;', $html);
    }

    public function test_list_formatting_does_not_split_html_entities_or_change_source(): void
    {
        $service = new BibliographicDisplayData;
        $source = ['author' => 'Smith & Jones, Alice; Other, Bob', 'title' => '<img src=x>'];
        $escaped = $service->escape($source);
        $this->assertSame(['Smith &amp; Jones, Alice', ' Other, Bob'], $service->splitList($escaped['author']));
        $this->assertSame('<img src=x>', $source['title']);
        $this->assertSame('&lt;img src=x&gt;', $escaped['title']);
    }

    public function test_url_export_partial_emits_only_safe_escaped_links(): void
    {
        $data = (new BibliographicDisplayData)->escape([
            'url' => ['javascript:alert(1)', 'https://example.org/?a=1&b=2'],
        ]);
        $html = view('yarm::ydbviews.styles.inc.yarm.url', [
            'data' => $data, 'export' => true, 'space' => ' ', 'semicolonSpace' => '; ',
        ])->render();
        $this->assertStringContainsString('href="https://example.org/?a=1&amp;b=2"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_shared_list_partial_does_not_require_a_new_caller_variable(): void
    {
        $html = view('yarm::ydbviews.styles.inc.yarm.place_publisher', [
            'data' => ['place' => 'A & B; C', 'publisher' => ''], 'space' => ' ', 'and' => ' & ',
        ])->render();
        $this->assertStringContainsString('A &amp; B', $html);
        $this->assertStringContainsString('C', $html);
    }
}
