<?php

namespace Yarm\Yarm\Services;

class SearchSummaryHtml
{
    public function render(string $value): string
    {
        // Only the fixed presentation tags used by search summaries are markup.
        // All attributes beyond this exact span class, links and other tags are text.
        $value = preg_replace('/&nbsp(?![a-zA-Z;])/', '&nbsp;', $value);
        $pattern = '~(<br\s*/?>|<span\s+class=[\'"](?:font-weight-bold|text-uppercase|font-italic)[\'"]\s*>|</span>|</?(?:b|strong|i|em)>)~i';
        $parts = preg_split($pattern, $value, -1, PREG_SPLIT_DELIM_CAPTURE);
        return implode('', array_map(static function ($part) use ($pattern) {
            return preg_match('~^'.substr($pattern, 1, -2).'$~i', $part)
                ? $part : e(html_entity_decode($part, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }, $parts));
    }
}
