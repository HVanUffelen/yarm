<?php
namespace Yarm\Yarm\Services;

use DOMDocument;
use DOMElement;
use RuntimeException;
use Yarm\Yarm\Http\Controllers\FileController;

/** Remove implicit fetches; only stage bounded raster bytes from approved sources. */
class DocumentResourcePolicy
{
    public function prepare(string $html, array $trustedRoots = [], ?string $base = null, bool $inline = false, bool $strictImages = false): array
    {
        if (strlen($html) > 8 * 1024 * 1024) { throw new RuntimeException('Document HTML exceeds its limit.'); }
        $roots = [];
        foreach ($trustedRoots as $root) {
            $real = is_string($root) ? realpath($root) : false;
            if (!$real || !is_dir($real) || dirname($real) === $real) { throw new RuntimeException('Invalid trusted document root.'); }
            $roots[] = $real;
        }
        $prepared = ['directory' => null, 'files' => [], 'body' => '', 'html' => ''];
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = new DOMDocument;
            if (!$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) { throw new RuntimeException('Invalid document HTML.'); }
            $body = $doc->getElementsByTagName('body')->item(0);
            if (!$body) { throw new RuntimeException('Document has no body.'); }
            $title = mb_substr($doc->getElementsByTagName('title')->item(0)?->textContent ?? '', 0, 2000);
            $lang = $doc->documentElement->getAttribute('lang') ?: $doc->documentElement->getAttribute('xml:lang');
            $nodes = 0; $images = 0; $imageBytes = 0;
            $walk = function ($node, int $depth) use (&$walk, &$nodes, &$images, &$imageBytes, &$prepared, $roots, $base, $inline, $strictImages, $doc): void {
                if (++$nodes > 100000 || $depth > 128) { throw new RuntimeException('Document structure exceeds its limit.'); }
                if (!$node instanceof DOMElement) { return; }
                $tag = strtolower($node->tagName);
                if (in_array($tag, ['script','style','link','base','meta','iframe','frame','object','embed','svg','math','video','audio','source','form','input','button','textarea','tcpdf'], true)) {
                    $node->parentNode?->removeChild($node); return;
                }
                $allowed = ['body','p','div','span','h1','h2','h3','h4','h5','h6','b','strong','i','em','u','s','del','br','hr','sub','sup','pre','code',
                    'blockquote','ul','ol','li','table','thead','tbody','tfoot','tr','td','th','caption','a','img'];
                $src = $tag === 'img' ? $node->getAttribute('src') : '';
                foreach (iterator_to_array($node->attributes) as $attr) {
                    $name = strtolower($attr->name); $value = $attr->value; $keep = false;
                    if (in_array($name, ['title','alt'], true)) { $keep = strlen($value) <= 2000; }
                    elseif ($name === 'style') { $node->setAttribute('style', $this->style($value)); $keep = true; }
                    elseif ($name === 'href' && $tag === 'a') { $keep = (bool) preg_match('~^(?:https?://|mailto:|#|/(?!/))[^\x00-\x20\\\\]*$~iD', $value); }
                    elseif (in_array($name, ['width','height','cellpadding','cellspacing','border','colspan','rowspan','start'], true)) { $keep = (bool) preg_match('/^[0-9]{1,4}%?$/D', $value); }
                    elseif ($name === 'align') { $keep = in_array(strtolower($value), ['left','right','center','justify'], true); }
                    if (!$keep) { $node->removeAttribute($attr->name); }
                }
                if ($tag === 'img') {
                    if (++$images > 32) { throw new RuntimeException('Document image limit exceeded.'); }
                    $bytes = $this->imageBytes($src, $roots, $base);
                    $info = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
                    $mime = $info['mime'] ?? ''; $extension = ['image/png' => 'png','image/jpeg' => 'jpg','image/gif' => 'gif'][$mime] ?? null;
                    if (!$info || !$extension || $info[0] * $info[1] > 16000000) {
                        if ($strictImages) { throw new RuntimeException('Document image is unsupported or outside its permitted resources.'); }
                        $node->parentNode?->removeChild($node); return;
                    }
                    $imageBytes += strlen($bytes);
                    if ($imageBytes > 32 * 1024 * 1024) { throw new RuntimeException('Document images exceed their limit.'); }
                    if ($inline) { $node->setAttribute('src', 'data:'.$mime.';base64,'.base64_encode($bytes)); }
                    else {
                        if ($prepared['directory'] === null) {
                            $prepared['directory'] = sys_get_temp_dir().'/yarm_render_'.bin2hex(random_bytes(16));
                            if (!mkdir($prepared['directory'], 0700)) { throw new RuntimeException('Cannot stage document images.'); }
                        }
                        $file = $prepared['directory'].'/image-'.$images.'.'.$extension;
                        $prepared['files'][] = $file;
                        if (file_put_contents($file, $bytes) === false) { throw new RuntimeException('Cannot stage document image.'); }
                        $node->setAttribute('src', $file);
                    }
                }
                foreach (iterator_to_array($node->childNodes) as $child) { $walk($child, $depth + 1); }
                if (!in_array($tag, $allowed, true)) {
                    while ($node->firstChild) { $node->parentNode->insertBefore($node->firstChild, $node); }
                    $node->parentNode?->removeChild($node);
                }
            };
            $walk($body, 0);
            $prepared['body'] = $doc->saveXML($body);
            $prepared['html'] = '<html'.(preg_match('/^[a-z0-9-]{1,35}$/iD', $lang) ? ' lang="'.htmlspecialchars($lang, ENT_QUOTES, 'UTF-8').'"' : '').'><head><title>'
                .htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</title></head>'.$prepared['body'].'</html>';
            return $prepared;
        } catch (\Throwable $e) { $this->release($prepared); throw $e; }
        finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    }

    public function release(array $prepared): void
    {
        foreach ($prepared['files'] ?? [] as $file) { if (is_file($file)) { unlink($file); } }
        if (is_string($prepared['directory'] ?? null) && is_dir($prepared['directory'])) { rmdir($prepared['directory']); }
    }

    private function imageBytes(string $src, array $roots, ?string $base): ?string
    {
        if (preg_match('~^data:image/(?:png|jpeg|gif);base64,([a-z0-9+/=\r\n]+)$~iD', $src, $match)) {
            if (strlen($match[1]) > 12 * 1024 * 1024) { return null; }
            $bytes = base64_decode($match[1], true);
            return is_string($bytes) && strlen($bytes) <= 8 * 1024 * 1024 ? $bytes : null;
        }
        // No renderer is allowed to fetch URLs or open PHP stream wrappers.
        if ($src === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $src)) { return null; }
        $decoded = rawurldecode($src);
        if (str_contains($decoded, "\0")) { return null; }
        $candidate = str_starts_with($decoded, '/') ? $decoded : (($base ?: ($roots[0] ?? '')).'/'.$decoded);
        $path = realpath($candidate);
        if (!$path || !is_file($path) || filesize($path) > 8 * 1024 * 1024) { return null; }
        $allowed = false;
        foreach ($roots as $root) { if (str_starts_with($path, $root.DIRECTORY_SEPARATOR)) { $allowed = true; break; } }
        if (!$allowed && auth()->user() && !auth()->user()->isWebsite()) {
            $uploads = realpath(FileController::getUploadsStoragePath(''));
            if ($uploads && str_starts_with($path, $uploads.DIRECTORY_SEPARATOR)) {
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($path, strlen($uploads) + 1));
                $allowed = app(StoredFileAccess::class)->files($relative, request())->exists();
            }
        }
        return $allowed ? file_get_contents($path) : null;
    }

    private function style(string $style): string
    {
        $safe = [];
        foreach (explode(';', $style) as $rule) {
            if (!str_contains($rule, ':')) { continue; }
            [$property, $value] = array_map('trim', explode(':', $rule, 2)); $property = strtolower($property); $value = strtolower($value);
            $ok = match ($property) {
                'color','background-color','border-color' => (bool) preg_match('/^(?:#[0-9a-f]{3,8}|[a-z]{1,20}|rgba?\([0-9., %]+\))$/D', $value),
                'font-size','width','height','margin','margin-left','margin-right','margin-top','margin-bottom','padding','border-width' => (bool) preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?(?:px|pt|em|%)?$/D', $value),
                'font-family' => in_array($value, ['arial','helvetica','times','times new roman','courier','serif','sans-serif','monospace','dejavusans'], true),
                'font-weight' => in_array($value, ['normal','bold','100','200','300','400','500','600','700','800','900'], true),
                'font-style' => in_array($value, ['normal','italic','oblique'], true),
                'text-align' => in_array($value, ['left','right','center','justify'], true),
                'text-decoration' => in_array($value, ['none','underline','line-through'], true),
                'border-style' => in_array($value, ['none','solid','dashed','dotted'], true), default => false,
            };
            if ($ok) { $safe[] = $property.':'.$value; }
        }
        return implode(';', $safe);
    }
}
