<?php

namespace Yarm\Yarm\Services;

use Yarm\Yarm\Models\Ref;

class ImportWebsiteContainerService
{
    public function apply(Ref $ref, array $data, array $profile): bool
    {
        if (!(bool) ($profile['website_container_fallback'] ?? false)
            || trim((string) $ref->container) !== ''
            || !in_array((int) $ref->type_id, array_filter([
                app(ReferenceDataResolver::class)->typeId('Webpage'),
                app(ReferenceDataResolver::class)->typeId('Website'),
            ]), true)) {
            return false;
        }

        $container = trim((string) $ref->title);
        if ($container === '') {
            foreach (array_merge((array) ($data['identifier']['url'] ?? []), (array) ($data['url'] ?? [])) as $url) {
                if (is_string($url) && preg_match('~(?:https?://|ftp://|www\.)[^\s;<>]+~iu', $url, $match)) {
                    $container = $match[0];
                    break;
                }
            }
        }
        if ($container === '') return false;

        $ref->container = $container;
        return true;
    }
}
