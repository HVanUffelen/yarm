<?php

namespace Yarm\Yarm\Services;

use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

/** Presentation and safe manual editing of the existing mixed-content field. */
class PersonInformation
{
    public const BIO_START = '[YARM_EDITOR_BIOGRAPHY_START]';
    public const BIO_END = '[YARM_EDITOR_BIOGRAPHY_END]';

    public function split(?string $information): array
    {
        $information = (string) $information;
        $gnd = null;
        $biography = null;
        $technical = [];
        $valid = substr_count($information, GndPersonEnrichment::START) === substr_count($information, GndPersonEnrichment::END)
            && substr_count($information, GndPersonEnrichment::START) <= 1;
        $manual = preg_replace_callback('/\[YARM_GND_PERSON_START\](.*?)\[YARM_GND_PERSON_END\]/su', function ($m) use (&$gnd, &$technical, &$valid) {
            $technical[] = $m[0];
            $gnd = json_decode(trim($m[1]), true);
            if (!is_array($gnd)) $valid = false;
            else {
                try { $gnd=GndPersonEvidence::expand($gnd); }
                catch (\Throwable) { $valid=false; $gnd=null; }
            }
            return '';
        }, $information);
        if (str_contains($information, GndPersonEnrichment::START) && $gnd === null) $valid = false;
        $bioCount = substr_count($information, self::BIO_START);
        if ($bioCount !== substr_count($information, self::BIO_END) || $bioCount > 1) $valid = false;
        $manual = preg_replace_callback('/\[YARM_EDITOR_BIOGRAPHY_START\](.*?)\[YARM_EDITOR_BIOGRAPHY_END\]/su', function ($m) use (&$biography, &$technical, &$valid) {
            $technical[] = $m[0];
            $biography = json_decode(trim($m[1]), true);
            if (!is_array($biography) || !is_string($biography['text'] ?? null) || !is_string($biography['source'] ?? null)) $valid = false;
            return '';
        }, $manual ?? $information);
        if ($bioCount && $biography === null) $valid = false;
        // Recognize only known machine-generated lines; leave other editorial text alone.
        $manual = preg_replace_callback('/^\[YARM VIAF checked v1 name [0-9]+ viaf [0-9]+ at [^\r\n]+\]\r?$|^\[[0-9]{4}-[0-9]{2}-[0-9]{2}[^\r\n]*?\] (?:Data (?:created|updated|skipped) on |YARM deferred VIAF retry )[^\r\n]*\r?$/m', function ($m) use (&$technical) {
            $technical[] = $m[0];
            return '';
        }, $manual ?? $information);
        return ['manual' => trim($manual ?? $information), 'gnd' => $gnd, 'biography' => $biography, 'technical' => $technical, 'editable' => $valid];
    }

    public function replaceManual(?string $existing, ?string $manual): string
    {
        $parts = $this->split($existing);
        $submitted = $this->split($manual);
        if (!$parts['editable'] || !$submitted['editable'] || $submitted['technical'] !== []) {
            throw ValidationException::withMessages(['information' => 'Managed authority data cannot be edited as manual notes.']);
        }
        return implode("\n", array_filter([trim((string) $manual), ...$parts['technical']], fn ($v) => $v !== ''));
    }

    /** Legacy forms may submit plain notes or an older full-field copy. */
    public function editorValue(?string $existing, ?string $submitted, bool $manualOnly = false): ?string
    {
        if ($manualOnly) return $this->replaceManual($existing, $submitted);
        $current = $this->split($existing);
        if (!$current['editable']) {
            throw ValidationException::withMessages(['information' => 'Stored authority data needs repair before editing.']);
        }
        if ($current['technical'] === []) return $submitted;
        $incoming = $this->split($submitted);
        if (!$incoming['editable']) {
            throw ValidationException::withMessages(['information' => 'Submitted authority data is malformed.']);
        }
        return $this->replaceManual($existing, $incoming['manual']);
    }

    public function html(?string $information, bool $showManual = true): string
    {
        return view('yarm::ydbviews.names.inc.information', ['parts' => $this->split($information), 'showManual' => $showManual])->render();
    }

    public function editorFields(?string $information): array
    {
        $parts = $this->split($information);
        return [
            'biography_text' => $parts['biography']['text'] ?? '',
            'biography_source' => $parts['biography']['source'] ?? '',
            'biography_accessed_at' => $parts['biography']['accessed_at'] ?? '',
        ];
    }

    public function saveEditor(?string $existing, Request $request): ?string
    {
        $value = $request->exists('information')
            ? $this->editorValue($existing, $request->input('information'), $request->boolean('information_manual_only'))
            : $existing;
        if ($request->hasAny(['biography_text', 'biography_source', 'biography_accessed_at'])) {
            $data = $request->validate([
                'biography_text' => ['nullable', 'string', 'required_with:biography_source,biography_accessed_at'],
                'biography_source' => ['nullable', 'string', 'required_with:biography_text'],
                'biography_accessed_at' => ['nullable', 'date_format:Y-m-d'],
            ]);
            $parts = $this->split($value);
            if (!$parts['editable']) throw ValidationException::withMessages(['information' => 'Stored authority data needs repair before editing.']);
            $technical = array_values(array_filter($parts['technical'], fn($block) => !str_starts_with($block, self::BIO_START)));
            $text = trim((string) ($data['biography_text'] ?? ''));
            $source = trim((string) ($data['biography_source'] ?? ''));
            foreach ([self::BIO_START, self::BIO_END, GndPersonEnrichment::START, GndPersonEnrichment::END] as $marker) {
                if (str_contains($text.$source, $marker)) throw ValidationException::withMessages(['biography_text' => 'Reserved authority-data markers cannot be entered in a biography.']);
            }
            if ($text !== '' && $source === '') throw ValidationException::withMessages(['biography_source' => 'Please provide the biography source.']);
            if ($text === '' && ($source !== '' || !empty($data['biography_accessed_at']))) throw ValidationException::withMessages(['biography_text' => 'Please provide the biography text.']);
            if ($text !== '') {
                $payload = ['version'=>1, 'status'=>'editor_supplied', 'text'=>$text, 'source'=>$source,
                    'accessed_at'=>$data['biography_accessed_at'] ?? null];
                $technical[] = self::BIO_START."\n".json_encode($payload, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)."\n".self::BIO_END;
            }
            $value = implode("\n", array_filter([$parts['manual'], ...$technical], fn($v) => $v !== ''));
        }
        if (strlen((string) $value) > 65535) throw ValidationException::withMessages(['information' => 'The combined information exceeds the 65,535-byte storage limit. Shorten the biography or notes.']);
        return $value;
    }

    /** Public description retains readable editorial biography and attribution. */
    public function publicDescription(?string $information): string
    {
        $description = preg_replace('/\[YARM_GND_PERSON_START\].*?\[YARM_GND_PERSON_END\]/su', '', (string) $information);
        return trim(preg_replace_callback('/\[YARM_EDITOR_BIOGRAPHY_START\](.*?)\[YARM_EDITOR_BIOGRAPHY_END\]/su', function ($m) {
            $bio = json_decode(trim($m[1]), true);
            if (!is_array($bio) || !is_string($bio['text'] ?? null) || !is_string($bio['source'] ?? null)) return '';
            return $bio['text']."\nSource: ".$bio['source'].(!empty($bio['accessed_at']) ? "\nAccessed: ".$bio['accessed_at'] : '');
        }, $description ?? '') ?? '');
    }
}
