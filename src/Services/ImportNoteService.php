<?php

namespace Yarm\Yarm\Services;

use Illuminate\Support\Facades\DB;
use Yarm\Yarm\Models\Ref;

class ImportNoteService
{
    public const START_MARKER = '[YARM_IMPORTER_NOTE_START]';
    public const END_MARKER = '[YARM_IMPORTER_NOTE_END]';
    public const LEGACY_AUTO_CHECK_FAILURE_PREFIX = 'Auto-check failed:';

    public function editingParts(string $notes): array
    {
        $blocks=[];
        $manual=preg_replace_callback('/\[YARM_IMPORTER_NOTE_START\].*?\[YARM_IMPORTER_NOTE_END\]/su',
            static function(array $match)use(&$blocks){$blocks[]=$match[0];return '';},$notes);
        $valid=$manual!==null && count($blocks)===substr_count($notes,self::START_MARKER)
            && count($blocks)===substr_count($notes,self::END_MARKER);
        return ['manual'=>$valid?trim($manual):'', 'blocks'=>$valid?$blocks:[$notes], 'editable'=>$valid];
    }

    public function replaceManual(string $existing, string $manual): string
    {
        $parts=$this->editingParts($existing);
        if(!$parts['editable'] || str_contains($manual,self::START_MARKER) || str_contains($manual,self::END_MARKER)){
            throw \Illuminate\Validation\ValidationException::withMessages(['notes'=>__('Managed import evidence cannot be edited as bibliographic notes.')]);
        }
        return implode("\n\n",array_filter([trim($manual),...$parts['blocks']],static fn($value)=>$value!==''));
    }

    public function readableBlocks(array $blocks): array
    {
        $result=[];
        foreach($blocks as $block){
            $body=trim(str_replace([self::START_MARKER,self::END_MARKER],'',$block));
            $metadata=null;
            if(preg_match('/```json\s*(.*?)\s*```/su',$body,$match)){
                $metadata=json_decode($match[1],true);
                if(is_array($metadata))$body=trim(str_replace($match[0],'',$body));
            }
            $sections=[];
            foreach((array)($metadata['import_information']??[]) as $section){
                if(!is_array($section))continue;
                $sections[]=['heading'=>is_string($section['heading']??null)?$section['heading']:__('Import details'),
                    'text'=>is_string($section['text']??null)?$section['text']:'',
                    'source'=>is_string($section['data']['source']??null)?$section['data']['source']:'',
                    'record_id'=>is_string($section['data']['record_id']??null)?$section['data']['record_id']:'',
                    'xml'=>is_string($section['data']['original_record']['xml']??null)?$section['data']['original_record']['xml']:''];
            }
            $result[]=['summary'=>$body,'sections'=>$sections,
                'technical'=>is_array($metadata)?json_encode($metadata,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE):$block];
        }
        return $result;
    }

    public function forEditing(string $notes): string
    {
        // Decode JSON structurally: replacing escape sequences in arbitrary text
        // would corrupt literal backslashes and invalidate copied evidence.
        return preg_replace_callback(
            '/\[YARM_IMPORTER_NOTE_START\](.*?)\[YARM_IMPORTER_NOTE_END\]/su',
            static function (array $block): string {
                return preg_replace_callback('/```json\s*(.*?)\s*```/su', static function (array $json): string {
                    try {
                        $value = json_decode($json[1], false, 512, JSON_THROW_ON_ERROR);
                        return "```json\n".json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)."\n```";
                    } catch (\JsonException) {
                        return $json[0];
                    }
                }, $block[0]) ?? $block[0];
            },
            $notes,
        ) ?? $notes;
    }

    public function appendImporterChangeNote(Ref $ref, array $changes, string $source = 'Importer'): bool
    {
        $changes = array_values(array_filter(array_map(
            static fn ($change): string => trim((string) $change),
            $changes
        )));

        if ($changes === []) {
            return false;
        }

        $ref = $ref->fresh() ?? $ref;
        $notes = trim((string) ($ref->notes ?? ''));
        $block = $this->buildImporterNoteBlock($changes, $source);
        $updatedNotes = trim($notes . ($notes !== '' ? "\n\n" : '') . $block);

        Ref::query()->where('id', $ref->id)->update([
            'notes' => $updatedNotes,
            'updated_at' => now(),
        ]);

        return true;
    }

    public function removeImporterNotes(string $notes): string
    {
        $notes=app(ExtensionRegistry::class)->apply('import.notes-display-normalize',$notes);
        $pattern = '/' . preg_quote(self::START_MARKER, '/') . '.*?' . preg_quote(self::END_MARKER, '/') . '\s*/su';
        $cleaned = preg_replace($pattern, '', str_replace(["\r\n", "\r"], "\n", $notes)) ?? $notes;
        $cleaned = $this->removeLegacyAutoCheckFailureNotes($cleaned);
        $cleaned = preg_replace("/\n{3,}/u", "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    public function prepareForExport(Ref $ref): Ref
    {
        $export = clone $ref;
        $notes = (string) ($ref->notes ?? '');
        $notes=app(ExtensionRegistry::class)->apply('import.notes-display-normalize',$notes);
        if (str_contains($notes, self::START_MARKER) || str_contains($notes, self::LEGACY_AUTO_CHECK_FAILURE_PREFIX)) {
            $export->notes = $this->removeImporterNotes($notes);
        }
        return $export;
    }

    public function cleanupForStatuses(array $statusIds, bool $dryRun = true, int $limit = 0): array
    {
        $statusIds = array_values(array_unique(array_filter(array_map('intval', $statusIds))));
        if ($statusIds === []) {
            return ['matched' => 0, 'changed' => 0];
        }

        $query = Ref::query()
            ->select(['id', 'notes', 'status_id'])
            ->whereIn('status_id', $statusIds)
            ->where(function ($query): void {
                $query
                    ->where('notes', 'like', '%' . self::START_MARKER . '%')
                    ->orWhere('notes', 'like', '%' . self::LEGACY_AUTO_CHECK_FAILURE_PREFIX . '%');
            })
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $matched = 0;
        $changed = 0;

        foreach ($query->get() as $ref) {
            $matched++;
            // Import evidence and reassessment baselines are persistent metadata.
            // Display/export may hide them, but status cleanup must retain them.
            if (str_contains((string) $ref->notes, '"import_information"')) {
                continue;
            }
            $cleaned = $this->removeImporterNotes((string) $ref->notes);
            if ($cleaned === (string) $ref->notes) {
                continue;
            }

            $changed++;
            if (!$dryRun) {
                DB::table('refs')->where('id', $ref->id)->update([
                    'notes' => $cleaned,
                    'updated_at' => now(),
                ]);
            }
        }

        return ['matched' => $matched, 'changed' => $changed];
    }

    private function removeLegacyAutoCheckFailureNotes(string $notes): string
    {
        if (!str_contains($notes, self::LEGACY_AUTO_CHECK_FAILURE_PREFIX)) {
            return $notes;
        }

        $lines = preg_split('/\R{2,}|\R/u', $notes) ?: [];
        $lines = array_values(array_filter(array_map('trim', $lines), static function (string $line): bool {
            return $line !== '' && !str_starts_with($line, self::LEGACY_AUTO_CHECK_FAILURE_PREFIX);
        }));

        return implode("\n\n", $lines);
    }

    private function buildImporterNoteBlock(array $changes, string $source): string
    {
        $items = implode("\n", array_map(
            static fn ($change): string => '- ' . $change,
            $changes
        ));

        return self::START_MARKER . "\n"
            . $source . " actions during import\n"
            . $items . "\n"
            . self::END_MARKER;
    }
}
