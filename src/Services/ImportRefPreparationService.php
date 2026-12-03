<?php

namespace Yarm\Yarm\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Yarm\Yarm\Models\Genre;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Models\Ref;
use Yarm\Yarm\Models\Type;
use Yarm\Yarm\Support\Locale;

class ImportRefPreparationService
{
    public function __construct(private ImportProfileService $importProfileService)
    {
    }

    public function setRefAndData(array $importData, string $source): array
    {
        // Bibliographic note segmentation must never split managed evidence.
        $managedNotes = [];
        if (is_string($importData['notes'] ?? null)) {
            $importData['notes'] = preg_replace_callback('/\[YARM_([A-Z_]+)_START\].*?\[YARM_\1_END\]/su',
                function ($block) use (&$managedNotes) {
                    // Preserve the existing HTML-validation boundary as well.
                    $managedNotes[] = $this->normalizeImportedNotes($block[0]);
                    return '';
                }, $importData['notes']) ?? $importData['notes'];
        }
        $ref = new Ref;
        $profile = $this->importProfileService->profileForSource((string) $source);
        $deferLanguages = in_array('publication_language_review', (array) data_get($profile, 'post_import_language_repair.methods', []), true);
        if ($deferLanguages) {
            // A source-specific reviewer owns publication-language decisions.
            // Keep raw evidence in the original import payload for that step.
            unset($importData['languageTarget'], $importData['languageOriginal']);
        }
        $auditNotes = [];
        $classificationData = $importData;
        if ($managedNotes !== []) {
            $classificationData['notes'] = trim((string) ($importData['notes'] ?? '')."\n\n".implode("\n\n", $managedNotes));
        }
        $classification = $this->importProfileService->marcClassification($classificationData, $source);
        // Translation evidence does not settle primary/secondary classification.
        $translationClassificationReview = $deferLanguages && !array_key_exists('primarytxt', $importData)
            && (!empty($importData['marc_translation_evidence']) || !empty($importData['translator']));
        if ($translationClassificationReview) {
            $classification['clear_genre'] = true;
            $classification['review_required'] = true;
            $auditNotes[] = 'Classification review required (MARC 340$a): translation evidence retained; primary/secondary status and genre remain unreviewed.';
        }
        $classification = app(ExtensionRegistry::class)->apply('import.classification', $classification, $classificationData, $profile);
        $mappedType = $classification['type'];
        $importData['import_classification_review_required'] = $classification['review_required'];
        $importData['import_clear_genre'] = $classification['clear_genre'];
        if ($classification['note'] !== null) {
            $auditNotes[] = $classification['note'];
        }
        if ($mappedType !== null) {
            if (!app(ReferenceDataResolver::class)->typeId($mappedType)) {
                throw new \UnexpectedValueException('Configured MARC 340$a type not found: ' . $mappedType);
            }
            $importData['TYPE'] = $mappedType;
            if ($classification['note'] === null) {
                $auditNotes[] = 'Record type set to ' . $mappedType . ' from MARC 340$a.';
            }
        }
        $importData = $this->appendConfiguredImportNotes($importData, $profile);
        $data = new Request();
        $data->merge($importData);
        $ref = $this->fillRefImportedData($data, $ref, $profile, $auditNotes);
        $source = $this->importProfileService->sourceLibraryForSource((string) $source);

        if (isset($profile['default_status']) || isset($profile['default_status_id'])) {
            $ref->status_id = app(ReferenceDataResolver::class)->statusId(
                $profile['default_status'] ?? $profile['default_status_id']
            );
        }

        if (empty($ref->year)) {
            $ref->year = 0;
            if (trim((string) $ref->comments_on_year) === '') {
                $ref->comments_on_year = 's.a.';
                $auditNotes[] = 'Missing year set to s.a.';
            } else {
                $auditNotes[] = 'Unresolved publication year retained in comments; numeric year left unknown.';
            }
        }

        $preparationKey = (string) ($profile['preparation_profile'] ?? $profile['key']);
        $preparationProfile = $preparationKey === (string) $profile['key']
            ? $profile
            : $this->importProfileService->profileByKey($preparationKey);

        [$ref, $source] = $this->prepareRefUsingProfile(
            $ref,
            $importData,
            $source,
            $preparationProfile
        );
        $preserveExplicitGenre = isset($classification['evidence']) && !empty($importData['genre']);
        if ($classification['clear_genre'] && !$preserveExplicitGenre && (!$translationClassificationReview || empty($importData['genre']))) {
            $ref->genre_id = null;
        }

        $ref = $this->moveConfiguredPhysicalDescriptionSegmentsToNotes($ref, $profile);
        $ref = $this->moveConfiguredPhysicalDescriptionPages($ref, $profile);
        $ref = $this->moveConfiguredNoteSegmentsToSections($ref, $profile);
        $ref = $this->moveConfiguredNotesToPhysicalDescription($ref, $profile);
        $this->applyConfiguredTitleSubtitleSplit($ref, $profile, $auditNotes);
        if (app(ImportWebsiteContainerService::class)->apply($ref, $importData, $profile)) {
            $auditNotes[] = 'Missing website container filled from website title or URL.';
        }
        if (!$deferLanguages) {
            $ref = $this->checkAndLook4Languages($ref, $importData, $preparationProfile, $auditNotes);
        }
        $source = $this->appendMarcRecordIdentifierToSource($source, $importData, $profile);

        if (!empty($source)) {
            $sourceLibrary = trim((string) ($ref->source_library ?? ''));
            $ref->source_library = strpos($sourceLibrary, $source) !== false
                ? $sourceLibrary
                : trim($sourceLibrary . ' ' . $source);
        }

        foreach ((array) ($importData['marc_translation_evidence'] ?? []) as $evidence) {
            $evidence = trim((string) $evidence);
            if ($evidence !== '') {
                $auditNotes[] = 'Accepted as translation from MARC evidence: ' . $evidence . '.';
            }
        }

        $candidateEvidence = trim((string) ($importData['translation_candidate_evidence'] ?? ''));
        if ($candidateEvidence !== '') {
            $auditNotes[] = 'Accepted as translation from extension evidence: ' . $candidateEvidence . '.';
        }

        if ($managedNotes !== []) {
            $ref->notes = trim((string) $ref->notes."\n\n".implode("\n\n", $managedNotes));
        }
        if (data_get($profile, 'marc_510_citations.preserve_in_notes', false)) {
            $ref->notes = app(ImportSourceCitationService::class)->appendToNotes((string) $ref->notes, $importData, (string) $profile['key']);
        }
        if (is_array($classification['evidence'] ?? null)) {
            $ref->notes = trim((string) $ref->notes)."\n\n[YARM_CLASSIFICATION_START]\n"
                .json_encode($classification['evidence'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
                ."\n[YARM_CLASSIFICATION_END]";
        }
        $this->appendImporterAuditNotesToRef($ref, $auditNotes);

        $author = (isset($data->author) && strpos($data->author, ' **nameId') !== false)
            ? explode(' **nameId', $data->author)[0]
            : $data->author;

        $ref->setAttribute('import_hash_author', $author);
        $ref->hash = $ref->hash($author);

        return [$ref, $data];
    }

    private function appendMarcRecordIdentifierToSource(string $source, array $importData, array $profile): string
    {
        $config = $profile['marc_record_identifier'] ?? [];
        if (!is_array($config) || ($config['append_to_source_library'] ?? false) !== true) {
            return $source;
        }

        $identifier = trim((string) ($importData['marc_record_identifier'] ?? ''));
        if ($identifier === '') {
            return $source;
        }

        $identifierSource = trim((string) ($importData['marc_record_identifier_source'] ?? ''));
        $sourceId = $identifierSource !== ''
            ? $identifierSource . '-' . $identifier
            : $identifier;

        if (strpos($source, '(' . $sourceId . ')') !== false) {
            return $source;
        }

        return trim($source . ' (' . $sourceId . ')');
    }

    private function fillRefImportedData(Request $request, Ref $ref, array $profile, array &$auditNotes): Ref
    {
        $nameColumns = $ref->list_names_columns('refs');

        foreach ($nameColumns as $name) {
            if (!in_array($name, ['created_at', 'updated_at', 'user_id'], true)) {
                if ($name === 'type_id') {
                    $ref[$name] = app(ReferenceDataResolver::class)->typeId($request->input('TYPE'))
                        ?? app(ReferenceDataResolver::class)->typeId('Book Whole');
                } elseif ($name === 'genre_id' && $request->input('genre') !== null) {
                    if (count(Genre::where('name', $request->input('genre'))->get()) > 0) {
                        $ref[$name] = Genre::where('name', $request->input('genre'))->first()['id'];
                    }
                } elseif ($name === 'language_target_id' && $request->input('languageTarget') !== null) {
                    $languageId = $this->languageIdFromResolvedValue((string) $request->input('languageTarget'), $profile, $auditNotes);
                    if ($languageId !== null) {
                        $ref[$name] = $languageId;
                        $auditNotes[] = 'Target language set to ' . $this->languageName($languageId) . ' from ' . $this->importedTargetLanguageSource($request) . '.';
                    } elseif (trim((string) $request->input('languageTarget')) !== '') {
                        $auditNotes[] = $this->unresolvedLanguageRemark((string) $request->input('languageTarget'), 'Target', $this->importedTargetLanguageSource($request));
                    }
                } elseif ($name === 'language_source_id' && $request->input('languageOriginal') !== null) {
                    $originalValues=array_values(array_unique(array_filter(array_map('trim',explode(';',(string)$request->input('languageOriginal'))))));
                    if(count($originalValues)>1){
                        $ref[$name]=null;
                        $auditNotes[]='Multiple original languages supplied: '.implode('; ',$originalValues).'. Original language left unresolved; please review the source and component-language scope.';
                        continue;
                    }
                    $languageId = $this->languageIdFromResolvedValue((string) $request->input('languageOriginal'), $profile, $auditNotes);
                    if ($languageId !== null) {
                        $ref[$name] = $languageId;
                        $source = $this->importedOriginalLanguageSource($request);
                        $auditNotes[] = 'Original language set to ' . $this->languageName($languageId) . ' from ' . $source . '.';
                    } elseif (trim((string) $request->input('languageOriginal')) !== '') {
                        $auditNotes[] = $this->unresolvedLanguageRemark((string) $request->input('languageOriginal'), 'Original', $this->importedOriginalLanguageSource($request));
                    }
                } elseif ($name === 'modifier_id') {
                    $ref['user_id'] = Auth::id();
                    $ref[$name] = Auth::id();
                } elseif ($name === 'year') {
                    $this->fillYear($request, $ref, $name);
                } elseif ($request->input($name) != null) {
                    $value = $request->input($name);
                    if (is_string($value) && in_array($name, ['title', 'orig_title', 'subtitle', 'container', 'issue_title'], true)) {
                        $value = $this->normalizeImportedText($value);
                    } elseif ($name === 'notes' && is_string($value)) {
                        $value = $this->normalizeImportedNotes(
                            $value,
                            (bool) ($profile['allow_external_markdown_images'] ?? false)
                        );
                    }
                    $ref[$name] = $value;
                }
            }
        }

        if (!isset($request->primarytxt)) {
            $ref['primarytxt'] = 'false';
        }
        if (!isset($request->literature)) {
            $ref['literature'] = 'false';
        }

        $ref['status_id'] = app(ReferenceDataResolver::class)->statusId('Imported');
        $this->applyConfiguredTitleSubtitleSplit($ref, $profile, $auditNotes);
        return $ref;
    }

    private function applyConfiguredTitleSubtitleSplit(Ref $ref, array $profile, array &$auditNotes): void
    {
        $config = (array) ($profile['title_subtitle_split'] ?? []);
        if (($config['enabled'] ?? false) !== true) {
            return;
        }

        $delimiter = (string) ($config['delimiter'] ?? ':');
        if ($delimiter === '') {
            return;
        }

        $title = trim((string) ($ref->title ?? ''));
        $subtitle = trim((string) ($ref->subtitle ?? ''));
        if ($title === '' || (($config['only_when_subtitle_empty'] ?? true) && $subtitle !== '')) {
            return;
        }

        if (!str_contains($title, $delimiter)) {
            return;
        }

        [$mainTitle, $splitSubtitle] = array_map('trim', explode($delimiter, $title, 2));
        $minTitleLength = max(0, (int) ($config['min_title_length'] ?? 2));
        $minSubtitleLength = max(0, (int) ($config['min_subtitle_length'] ?? 2));

        if (mb_strlen($mainTitle) < $minTitleLength || mb_strlen($splitSubtitle) < $minSubtitleLength) {
            return;
        }

        $ref->title = $this->normalizeImportedText($mainTitle);
        $ref->subtitle = $this->normalizeImportedText($splitSubtitle);
        $auditNotes[] = 'Split imported title at "' . $delimiter . '" into title and subtitle.';
    }

    private function fillYear(Request $request, Ref $ref, string $name): void
    {
        $printed = trim((string) $request->input($name, ''));
        if ($printed === '') return;
        if (preg_match('/^-?[0-9]{1,4}$/D', $printed)) {
            $ref[$name] = (int) $printed;
            return;
        }
        $ref['comments_on_year'] = $printed;
        $ref[$name] = 0;
        if (preg_match('/^(?:(?:Anno\s*,?|[IJ]m\s+Ja(?:h)?r)\s+)?([MDCLXVI][MDCLXVI.\s]*)$/iuD', trim($printed,'[]'), $roman)) {
            $digits = strtoupper(preg_replace('/[.\s]+/u','',$roman[1]));
            // Historical additive four is bounded to the units position.
            // Do not admit arbitrary noncanonical subtraction/repetition.
            if (str_ends_with($digits,'IIII')) $digits=substr($digits,0,-4).'IV';
            if (preg_match('/^M{0,3}(CM|CD|D?C{0,3})(XC|XL|L?X{0,3})(IX|IV|V?I{0,3})$/D',$digits)) {
                $values=['M'=>1000,'D'=>500,'C'=>100,'L'=>50,'X'=>10,'V'=>5,'I'=>1];$year=0;
                foreach(str_split($digits) as $i=>$digit) {
                    $value=$values[$digit];$next=$values[$digits[$i+1]??'']??0;
                    $year += $value < $next ? -$value : $value;
                }
                $ref[$name]=$year;
                return;
            }
        }
        // Use the first year for a closed range while retaining its full text.
        // Brackets mark supplied dates and do not belong in the range comment.
        $closedRange = trim($printed);
        if (str_starts_with($closedRange, '[') && str_ends_with($closedRange, ']')) $closedRange = trim(substr($closedRange, 1, -1));
        if (preg_match('/^([0-9]{4})\s*([-\x{2013}\x{2014}])\s*([0-9]{4})$/uD', $closedRange, $range)
            && (int) $range[1] <= (int) $range[3]) {
            $ref[$name] = (int) $range[1];
            $ref['comments_on_year'] = $closedRange;
            return;
        }
        preg_match_all('/\[\s*([0-9]{4})\s*\]/u', $printed, $brackets);
        $supplied = array_values(array_unique($brackets[1]));
        if (count($supplied) === 1) {
            $ref[$name] = (int) $supplied[0];
            return;
        }
        $range = trim($printed, "[]()? \t\r\n");
        if (preg_match('/^([0-9]{4})\s*[-\x{2013}\x{2014}\/]\s*([0-9]{4})$/uD', $range, $matches)) {
            if ($matches[2] === $matches[1]) $ref[$name] = (int) $matches[1];
            return;
        }
        preg_match_all('/(?<![0-9])([0-9]{4})(?![0-9])/u', $printed, $matches);
        $years = array_values(array_unique($matches[1]));
        if (count($years) === 1) $ref[$name] = (int) $years[0];
    }

    private function prepareRefUsingProfile(Ref $ref, array $importData, string $source, array $profile): array
    {
        if (!$this->applyDefaultSecondaryGenre($ref, $importData, $source)) {
            $this->applyConfiguredGenreMap($ref, $importData, $profile);
        }

        $seriesDelimiter = (string) ($profile['series_title_volume_delimiter'] ?? '');
        $seriesTitle = (string) ($ref->series_title ?? '');
        if ($seriesDelimiter !== '' && str_contains($seriesTitle, $seriesDelimiter)) {
            [$ref->series_title, $ref->series_volume] = array_map(
                'trim',
                explode($seriesDelimiter, $seriesTitle, 2)
            );
        }

        if (array_key_exists('primarytxt', $profile)) {
            $ref->primarytxt = (string) $profile['primarytxt'];
        }

        $falseKeywords = (array) ($profile['literature_false_keywords'] ?? []);
        if ($falseKeywords !== []) {
            $keywordsText = $this->normalizeImportedKeywords($importData['keywords'] ?? null);
            $ref->literature = $this->containsAnyKeyword($keywordsText, $falseKeywords) ? 'false' : 'true';
        } elseif (array_key_exists('literature', $profile)) {
            $ref->literature = (string) $profile['literature'];
        }

        $signatureMarker = (string) ($profile['append_signature_marker'] ?? '');
        $signature = (string) ($ref->signature ?? '');
        if ($signatureMarker !== '' && str_contains($signature, $signatureMarker)) {
            $source .= ' (' . $signature . ')';
            $ref->signature = '';
        }

        return [$ref, $source];
    }

    private function normalizeImportedKeywords(mixed $keywords): string
    {
        if (is_array($keywords)) {
            $keywords = implode(';', array_filter(array_map(
                static fn ($value) => is_scalar($value) ? trim((string) $value) : '',
                $keywords
            )));
        }

        return is_scalar($keywords) ? trim((string) $keywords) : '';
    }

    private function normalizeImportedText(string $value): string
    {
        $value = $this->normalizeImportedInlineMarkers($value);
        $value = str_replace("\t", ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value);

        return trim($value ?? '');
    }

    private function normalizeImportedInlineMarkers(string $value): string
    {
        $value = preg_replace('/\[\s*\[([^\]]+)\]\]/u', '$1', $value);
        $value = preg_replace('/\[\[([^\]]+)\]\]/u', '$1', $value);
        $value = preg_replace('/<<([^>]+)>>/u', '$1', $value);

        return $value ?? '';
    }

    private function appendConfiguredImportNotes(array $importData, array $profile): array
    {
        $importData = $this->formatConfiguredImportNoteSections($importData, $profile);
        $preserveRelatorRoles = $profile['preserve_relator_roles_in_notes'] ?? [];
        $relatorLabels = (array) config('yarm-import.marc_relator_role_labels', []);
        $relatorLabels = array_merge($relatorLabels, (array) ($profile['marc_relator_role_labels'] ?? []));
        if (is_array($preserveRelatorRoles)) {
            $relatorLabels = array_merge($preserveRelatorRoles, $relatorLabels);
        }

        if (empty($preserveRelatorRoles) || empty($importData['marc_relator_roles']) || !is_array($importData['marc_relator_roles'])) {
            return $importData;
        }

        $preserveAllRelatorRoles = $preserveRelatorRoles === true
            || (is_array($preserveRelatorRoles) && ($preserveRelatorRoles['*'] ?? false) === true);
        $notes = [];
        foreach ($importData['marc_relator_roles'] as $relatorRole) {
            if (!is_array($relatorRole)) {
                continue;
            }

            $code = trim((string) ($relatorRole['code'] ?? ''));
            if ($code === '' || (!$preserveAllRelatorRoles && !array_key_exists($code, $relatorLabels))) {
                continue;
            }

            $name = trim((string) ($relatorRole['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $label = trim((string) ($relatorRole['label'] ?? ''));
            if ($label === '' && array_key_exists($code, $relatorLabels)) {
                $label = trim((string) $relatorLabels[$code]);
            }
            if ($label === '') {
                $label = $code;
            }

            if (in_array($code, (array) config('yarm-import.marc_relator_roles_skip_in_notes', []), true)) {
                continue;
            }

            // MARC name qualifiers use angle brackets (e.g. <<de>> or
            // <I, Witwe>). This is a plain-text credit, never note markup.
            $notes[] = '- ' . ucfirst($label) . ': ' . str_replace(['<', '>'], ['&lt;', '&gt;'], $name);
        }

        if ($notes === []) {
            return $importData;
        }

        $heading = (string) config('yarm-import.marc_contributor_note_heading', 'Additional information on contributors');
        $importData['notes'] = $this->appendMarkdownSectionsToNotes(
            (string) ($importData['notes'] ?? ''),
            [$heading => array_values(array_unique($notes))]
        );

        return $importData;
    }

    private function moveConfiguredPhysicalDescriptionSegmentsToNotes(Ref $ref, array $profile): Ref
    {
        $sectionConfig = array_merge(
            (array) config('yarm-import.physical_description_note_sections', []),
            (array) ($profile['physical_description_note_sections'] ?? [])
        );

        $physicalDescription = trim((string) ($ref->physical_description ?? ''));
        if ($sectionConfig === [] || $physicalDescription === '') {
            return $ref;
        }

        $physicalSegments = [];
        $noteSections = [];
        foreach (array_filter(array_map('trim', explode(';', $physicalDescription))) as $segment) {
            $matched = false;
            foreach ($sectionConfig as $sectionTitle => $prefixes) {
                foreach ((array) $prefixes as $prefix) {
                    $prefix = trim((string) $prefix);
                    if ($prefix === '') {
                        continue;
                    }

                    $position = mb_stripos($segment, $prefix);
                    if ($position === false) {
                        continue;
                    }

                    $before = trim(mb_substr($segment, 0, $position));
                    if ($before !== '') {
                        $physicalSegments[] = $before;
                    }

                    $noteText = trim(mb_substr($segment, $position + mb_strlen($prefix)));
                    [$noteText, $trailingPhysical, $trailingNotes] = $this->extractTrailingPhysicalDescriptionFromNote($noteText);
                    $noteText = trim($prefix . ' ' . $noteText);
                    $noteText = preg_replace('/\s+:/u', ':', $this->normalizeImportedText($noteText));
                    if ($noteText !== '') {
                        $noteSections[(string) $sectionTitle][] = '- ' . $noteText;
                    }
                    foreach ($trailingNotes as $trailingNote) {
                        $noteSections[(string) $sectionTitle][] = '- ' . $trailingNote;
                    }
                    $physicalSegments = array_merge($physicalSegments, $trailingPhysical);
                    $matched = true;
                    break 2;
                }
            }

            if (!$matched) {
                $physicalSegments[] = $segment;
            }
        }

        if ($noteSections === []) {
            return $ref;
        }

        $ref->physical_description = implode('; ', array_values(array_unique(array_filter($physicalSegments))));
        $ref->notes = $this->appendMarkdownSectionsToNotes((string) ($ref->notes ?? ''), $noteSections);

        return $ref;
    }

    private function extractTrailingPhysicalDescriptionFromNote(string $noteText): array
    {
        $physicalSegments = [];
        $noteSegments = [];

        if (preg_match('/\bIn\s+Fraktur\b/iu', $noteText, $match, PREG_OFFSET_CAPTURE)) {
            $physicalSegments[] = $match[0][0];
            $after = trim(substr($noteText, $match[0][1] + strlen($match[0][0])));
            if ($after !== '') {
                $noteSegments[] = $this->normalizeImportedText($after);
            }
            $noteText = trim(substr($noteText, 0, $match[0][1]));
        }

        return [$noteText, $physicalSegments, $noteSegments];
    }

    private function appendMarkdownSectionsToNotes(string $notes, array $sections): string
    {
        $notes = trim($notes);
        $blocks = $notes !== ''
            ? preg_split("/\n{2,}/u", str_replace(["\r\n", "\r"], "\n", $notes)) ?: []
            : [];

        foreach ($blocks as $index => $block) {
            $blocks[$index] = trim((string) $block);
        }

        foreach ($sections as $sectionTitle => $sectionNotes) {
            $sectionNotes = array_values(array_unique($sectionNotes));
            $sectionHeading = '**' . $sectionTitle . '**';
            $merged = false;

            foreach ($blocks as $index => $block) {
                if (str_starts_with((string) $block, $sectionHeading)) {
                    $existingNotes = array_filter(array_map(
                        static fn ($line) => trim((string) $line),
                        array_slice(explode("\n", (string) $block), 1)
                    ));
                    $blocks[$index] = $sectionHeading . "\n" . implode("\n", array_values(array_unique(array_merge($existingNotes, $sectionNotes))));
                    $merged = true;
                    break;
                }
            }

            if (!$merged) {
                $blocks[] = $sectionHeading . "\n" . implode("\n", $sectionNotes);
            }
        }

        return implode("\n\n", array_values(array_filter($blocks)));
    }

    private function formatConfiguredImportNoteSections(array $importData, array $profile): array
    {
        $sectionConfig = array_merge(
            (array) config('yarm-import.marc_note_sections', []),
            (array) ($profile['marc_note_sections'] ?? [])
        );

        if ($sectionConfig === [] || trim((string) ($importData['notes'] ?? '')) === '') {
            return $importData;
        }

        $keptNotes = [];
        $sections = [];
        foreach ($this->splitImportedNoteSegments((string) $importData['notes']) as $segment) {
            $matched = false;
            foreach ($sectionConfig as $sectionTitle => $prefixes) {
                foreach ((array) $prefixes as $prefix) {
                    $prefix = trim((string) $prefix);
                    if ($prefix !== '' && str_starts_with($segment, $prefix)) {
                        $sections[(string) $sectionTitle][] = '- ' . $segment;
                        $matched = true;
                        break 2;
                    }
                }
            }

            if (!$matched) {
                $keptNotes[] = $segment;
            }
        }

        if ($sections === []) {
            return $importData;
        }

        $noteBlocks = [];
        $keptNotes = array_values(array_unique($keptNotes));
        if ($keptNotes !== []) {
            $noteBlocks[] = implode(' - ', $keptNotes);
        }

        foreach ($sections as $sectionTitle => $sectionNotes) {
            $noteBlocks[] = '**' . $sectionTitle . "**\n" . implode("\n", array_values(array_unique($sectionNotes)));
        }

        $importData['notes'] = implode("\n\n", $noteBlocks);

        return $importData;
    }

    private function splitImportedNoteSegments(string $notes): array
    {
        return array_values(array_filter(array_map(
            static fn ($segment) => trim((string) $segment),
            // A spaced hyphen inside a numeric range belongs to its text.
            // The converter's labelled contents field is a separate note even
            // when it follows another MODS note with a semicolon separator.
            preg_split('/(?<=\d)\h+-\h+(?=\d)(*SKIP)(*F)|\h+-\h+|;\h*(?=TableOfContents:)|\r\n|\r|\n/u', $notes) ?: []
        )));
    }

    private function moveConfiguredPhysicalDescriptionPages(Ref $ref, array $profile): Ref
    {
        $patterns = array_values(array_filter(array_map(
            static fn ($pattern) => trim((string) $pattern),
            (array) ($profile['physical_description_page_patterns'] ?? [])
        )));
        $physicalDescription = trim((string) ($ref->physical_description ?? ''));
        if ($patterns === [] || $physicalDescription === '') {
            return $ref;
        }

        $physicalSegments = [];
        $pageSegments = [];
        foreach (array_filter(array_map('trim', explode(';', $physicalDescription))) as $segment) {
            $isPageSegment = false;
            foreach ($patterns as $pattern) {
                if (@preg_match($pattern, '') === false) {
                    continue;
                }

                if (preg_match($pattern, $segment) === 1) {
                    $isPageSegment = true;
                    break;
                }
            }

            if ($isPageSegment) {
                $pageSegments[] = $this->normalizeImportedPageSegment($segment);
                continue;
            }

            $physicalSegments[] = $segment;
        }

        if ($pageSegments === []) {
            return $ref;
        }

        $existingPages = trim((string) ($ref->pages ?? ''));
        $pages = $existingPages !== ''
            ? array_merge([$existingPages], $pageSegments)
            : $pageSegments;
        $ref->pages = implode('; ', array_values(array_unique($pages)));
        $ref->physical_description = implode('; ', array_values(array_unique($physicalSegments)));

        return $ref;
    }

    private function normalizeImportedPageSegment(string $segment): string
    {
        $segment = $this->normalizeImportedText($segment);
        $segment = preg_replace('/^(?:S\.|P\.|p\.|pp\.)\s*/u', '', $segment);
        $segment = preg_replace('/\s*(?:S\.|P\.|p\.|pp\.)$/u', '', $segment ?? '');

        return trim($segment ?? '');
    }

    private function moveConfiguredNoteSegmentsToSections(Ref $ref, array $profile): Ref
    {
        $sectionConfig = array_merge(
            (array) config('yarm-import.physical_description_note_sections', []),
            (array) ($profile['physical_description_note_sections'] ?? [])
        );
        $notes = trim((string) ($ref->notes ?? ''));
        if ($sectionConfig === [] || $notes === '') {
            return $ref;
        }

        $keptNotes = [];
        $noteSections = [];
        $physicalSegments = [];
        $noteBlocks = preg_split("/\n{2,}/u", str_replace(["\r\n", "\r"], "\n", $notes)) ?: [];

        foreach ($noteBlocks as $noteBlock) {
            $noteBlock = trim($noteBlock);
            if ($noteBlock === '') {
                continue;
            }

            if (str_starts_with($noteBlock, '**')) {
                $keptNotes[] = $noteBlock;
                continue;
            }

            foreach ($this->splitImportedNoteSegments($noteBlock) as $segment) {
                $matched = false;
                foreach ($sectionConfig as $sectionTitle => $prefixes) {
                    foreach ((array) $prefixes as $prefix) {
                        $prefix = trim((string) $prefix);
                        if ($prefix === '') {
                            continue;
                        }

                        $position = mb_stripos($segment, $prefix);
                        if ($position === false) {
                            continue;
                        }

                        $before = trim(mb_substr($segment, 0, $position));
                        if ($before !== '') {
                            $keptNotes[] = $before;
                        }

                        $noteText = trim(mb_substr($segment, $position + mb_strlen($prefix)));
                        [$noteText, $trailingPhysical, $trailingNotes] = $this->extractTrailingPhysicalDescriptionFromNote($noteText);
                        $noteText = trim($prefix . ' ' . $noteText);
                        $noteText = preg_replace('/\s+:/u', ':', $this->normalizeImportedText($noteText));
                        if ($noteText !== '') {
                            $noteSections[(string) $sectionTitle][] = '- ' . $noteText;
                        }
                        foreach ($trailingNotes as $trailingNote) {
                            $noteSections[(string) $sectionTitle][] = '- ' . $trailingNote;
                        }
                        $physicalSegments = array_merge($physicalSegments, $trailingPhysical);
                        $matched = true;
                        break 2;
                    }
                }

                if (!$matched) {
                    $keptNotes[] = $segment;
                }
            }
        }

        if ($noteSections === [] && $physicalSegments === []) {
            return $ref;
        }

        $ref->notes = $this->appendMarkdownSectionsToNotes($this->joinImportedNoteSegments(array_values(array_unique($keptNotes))), $noteSections);
        $existingPhysicalDescription = trim((string) ($ref->physical_description ?? ''));
        $physicalDescriptionParts = $existingPhysicalDescription !== ''
            ? [$existingPhysicalDescription]
            : [];
        $physicalDescriptionParts = array_merge($physicalDescriptionParts, array_values(array_unique(array_filter($physicalSegments))));
        $ref->physical_description = implode('; ', array_values(array_unique(array_filter($physicalDescriptionParts))));

        return $ref;
    }

    private function moveConfiguredNotesToPhysicalDescription(Ref $ref, array $profile): Ref
    {
        $keywords = array_filter(array_map(
            static fn ($keyword) => mb_strtolower(trim((string) $keyword)),
            (array) ($profile['move_note_segments_to_physical_description'] ?? [])
        ));

        if ($keywords === [] || trim((string) ($ref->notes ?? '')) === '') {
            return $ref;
        }

        $keptNotes = [];
        $physicalNotes = [];
        $noteBlocks = preg_split("/\n{2,}/u", str_replace(["\r\n", "\r"], "\n", (string) $ref->notes)) ?: [];

        foreach ($noteBlocks as $noteBlock) {
            $noteBlock = trim($noteBlock);
            if ($noteBlock === '') {
                continue;
            }

            if (str_starts_with($noteBlock, '**')) {
                $keptNotes[] = $noteBlock;
                continue;
            }

            foreach ($this->splitImportedNoteSegments($noteBlock) as $segment) {
                $normalizedSegment = mb_strtolower($segment);
                $moveToPhysical = false;
                foreach ($keywords as $keyword) {
                    if ($keyword !== '' && str_contains($normalizedSegment, $keyword)) {
                        $moveToPhysical = true;
                        break;
                    }
                }

                if ($moveToPhysical) {
                    $physicalNotes[] = $segment;
                } else {
                    $keptNotes[] = $segment;
                }
            }
        }

        if ($physicalNotes === []) {
            return $ref;
        }

        $ref->notes = $this->joinImportedNoteSegments(array_values(array_unique($keptNotes)));
        $existingPhysicalDescription = trim((string) ($ref->physical_description ?? ''));
        $physicalDescriptionParts = $existingPhysicalDescription !== ''
            ? [$existingPhysicalDescription]
            : [];
        $physicalDescriptionParts = array_merge($physicalDescriptionParts, array_values(array_unique($physicalNotes)));
        $ref->physical_description = implode('; ', array_values(array_unique($physicalDescriptionParts)));

        return $ref;
    }

    private function joinImportedNoteSegments(array $segments): string
    {
        $containsMarkdownBlock = count(array_filter(
            $segments,
            static fn ($segment) => str_contains((string) $segment, "\n") || str_starts_with(trim((string) $segment), '**')
        )) > 0;

        return implode($containsMarkdownBlock ? "\n\n" : ' - ', $segments);
    }

    private function normalizeImportedNotes(string $value, bool $allowExternalMarkdownImages = false): string
    {
        // Descriptive cleanup must not rewrite JSON escapes or archived bytes.
        // Restore blocks before validation so this is not an HTML-validation bypass.
        $blocks = [];
        $prefix = 'YARMNOTE'.hash('sha256', $value).'BLOCK';
        $value = preg_replace_callback('/\[YARM_([A-Z0-9_]+)_START\].*?\[YARM_\1_END\]/su',
            static function ($match) use (&$blocks, $prefix) {
                $token = $prefix.count($blocks).'END';
                $blocks[$token] = $match[0];
                return $token;
            }, $value) ?? $value;
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = str_replace('\n', "\n", $value);
        $value = preg_replace("/\n{3,}/u", "\n\n", $value);
        $value = preg_replace('/[ \t]+/u', ' ', $value);
        $value = preg_replace("/ *\n */u", "\n", $value);
        $value = $this->normalizeImportedInlineMarkers($value);
        // Historical catalogue name qualifiers are plain text, not HTML.
        // Escape this bounded ordinal form without changing archived evidence
        // or weakening validation of actual tags.
        $value = preg_replace_callback('/<([IVXLCDM]+\.,\s*[^<>\r\n]+)>/u',
            static fn ($match) => '&lt;'.$match[1].'&gt;', $value);
        $value = trim($value);

        $value = strtr($value, $blocks);

        if (!$allowExternalMarkdownImages && \Yarm\Yarm\Http\Controllers\ValidationController::hasExternalNoteImage($value)) {
            throw new \InvalidArgumentException(__('Download of images from external sites with markdown is not allowed'));
        }

        $validationValue = str_replace('[\\<', '#pbOpen ', $value);
        $validator = Validator::make(['notes' => $validationValue], ['notes' => 'not_regex:/<[^>]*/']);

        if ($validator->fails()) {
            throw new \InvalidArgumentException(preg_replace('/[0-9]+/', '', $validator->getMessageBag()->toArray()['notes'][0]));
        }

        return $value;
    }

    private function applyDefaultSecondaryGenre($ref, array $importData, string $source = ''): bool
    {
        if (!empty($importData['import_classification_review_required']) || !empty($importData['import_clear_genre'])) {
            return false;
        }
        if (!empty($ref->genre_id) || ($ref->primarytxt ?? 'false') === 'true') {
            return false;
        }

        $profile = $this->importProfileService->profileForSource((string) ($importData['source_library'] ?? $source));
        $rule = $profile['default_secondary_genre'] ?? null;
        if (!is_array($rule)) {
            return false;
        }

        if (isset($rule['marc_340_types'])) {
            $allowed = array_map('strtolower', (array) $rule['marc_340_types']);
            $values = array_filter(array_map(static fn ($value): string => strtolower(trim((string) $value)), (array) ($importData['marc_340_types'] ?? [])));
            if ($values === [] || array_diff($values, $allowed) !== []) {
                return false;
            }
        }

        $type = strtolower(trim((string) ($importData['TYPE'] ?? '')));
        $types = array_map('strtolower', (array) ($rule['types'] ?? []));
        if (!in_array($type, $types, true)) {
            return false;
        }

        $essaysGenre = Genre::where('name', (string) ($rule['genre'] ?? ''))->first();
        if ($essaysGenre !== null) {
            $ref->genre_id = $essaysGenre->id;
            return true;
        }

        return false;
    }

    private function applyConfiguredGenreMap(Ref $ref, array $importData, array $profile): void
    {
        if (empty($importData['genre'])) {
            return;
        }

        $genres = $this->importedGenreTerms($importData['genre']);
        $genres = $this->filterIgnoredGenreTerms($genres, $profile);
        if ($genres === []) {
            return;
        }

        if ($this->applyConditionalConfiguredGenreMap($ref, $genres, $importData, $profile)) {
            return;
        }

        $map = (array) ($profile['genre_map'] ?? []);
        if ($map === []) {
            return;
        }

        foreach ($genres as $genre) {
            if (array_key_exists($genre, $map)) {
                $ref->genre_id = app(ReferenceDataResolver::class)->genreId($map[$genre]);
                return;
            }
        }

        if (array_key_exists('*', $map)) {
            $ref->genre_id = app(ReferenceDataResolver::class)->genreId($map['*']);
        }
    }

    private function importedGenreTerms(mixed $genres): array
    {
        if (is_array($genres)) {
            $genres = implode(';', array_filter(array_map(
                static fn ($value) => is_scalar($value) ? trim((string) $value) : '',
                $genres
            )));
        }

        if (!is_scalar($genres)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn ($genre) => trim((string) $genre),
            explode(';', (string) $genres)
        )));
    }

    private function filterIgnoredGenreTerms(array $genres, array $profile): array
    {
        $ignoredTerms = array_filter(array_map(
            static fn ($genre) => mb_strtolower(trim((string) $genre)),
            (array) ($profile['ignored_genre_terms'] ?? [])
        ));

        if ($ignoredTerms === []) {
            return $genres;
        }

        return array_values(array_filter($genres, static function ($genre) use ($ignoredTerms) {
            return !in_array(mb_strtolower(trim((string) $genre)), $ignoredTerms, true);
        }));
    }

    private function applyConditionalConfiguredGenreMap(Ref $ref, array $genres, array $importData, array $profile): bool
    {
        $conditionalMap = (array) ($profile['conditional_genre_map'] ?? []);
        if ($conditionalMap === []) {
            return false;
        }

        foreach ($genres as $genre) {
            foreach ((array) ($conditionalMap[$genre] ?? []) as $rule) {
                if (!is_array($rule) || (!array_key_exists('genre', $rule) && !array_key_exists('genre_id', $rule))) {
                    continue;
                }

                if ($this->configuredGenreConditionMatches((array) ($rule['contains'] ?? []), $importData)) {
                    $ref->genre_id = app(ReferenceDataResolver::class)->genreId(
                        $rule['genre'] ?? $rule['genre_id'] ?? null
                    );
                    return true;
                }
            }
        }

        return false;
    }

    private function configuredGenreConditionMatches(array $contains, array $importData): bool
    {
        if ($contains === []) {
            return true;
        }

        foreach ($contains as $field => $needles) {
            $haystack = mb_strtolower((string) ($importData[(string) $field] ?? ''));
            foreach ((array) $needles as $needle) {
                $needle = mb_strtolower(trim((string) $needle));
                if ($needle !== '' && str_contains($haystack, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function containsAnyKeyword(string $keywordsText, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ((string) $needle !== '' && strpos($keywordsText, (string) $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    private function checkAndLook4Languages($ref, $importData, array $profile, array &$auditNotes)
    {
        if (!empty($importData['languageTarget'])) {
            $languagesTarget = explode('; ', $importData['languageTarget']);
            if (count($languagesTarget) > 1 && empty($ref['language_target_id'])) {
                $languageId = $this->languageIdFromResolvedValue((string) $languagesTarget[0], $profile, $auditNotes);
                if ($languageId !== null) {
                    $ref['language_target_id'] = $languageId;
                    $auditNotes[] = 'Target language set to ' . $this->languageName($languageId) . ' from first imported target language.';
                }
            }
        }

        $sourceLanguageHints = (array) ($profile['source_language_hints'] ?? []);
        $multipleOriginals=count(array_unique(array_filter(array_map('trim',explode(';',(string)($importData['languageOriginal']??''))))))>1;
        if (($sourceLanguageHints['enabled'] ?? false) && !$multipleOriginals) {
            $nameLanguageForms = $this->sourceLanguageHintForms($sourceLanguageHints);
            $patterns = (array) ($sourceLanguageHints['patterns'] ?? ['aus dem {form}', 'aus der {form}', 'aus d. {form}']);
            $directFields = (array) ($sourceLanguageHints['direct_fields'] ?? []);

            if ($nameLanguageForms !== [] && empty($ref['language_source_id'])) {
                foreach ($nameLanguageForms as $nameLanguageForm) {
                    if ($nameLanguageForm['language'] === '') {
                        continue;
                    }

                    $matchedPattern = $this->matchesSourceLanguageHint($importData, $nameLanguageForm, $patterns);
                    $matchedDirectField = !$matchedPattern
                        && $this->matchesDirectSourceLanguageField($importData, $nameLanguageForm, $directFields);

                    if ($matchedPattern || $matchedDirectField) {
                        $languageId = $this->languageIdFromResolvedValue($nameLanguageForm['language'], $profile, $auditNotes);
                        if ($languageId !== null) {
                            $ref['language_source_id'] = $languageId;
                            $auditNotes[] = 'Original language set to ' . $this->languageName($languageId)
                                . ($matchedPattern ? ' from configured source-language hint.' : ' from configured direct source-language field.');
                        }
                        break;
                    }
                }
            }
        }

        $ref = $this->applyMarcTitleLanguageMarker($ref, $importData, $profile, $auditNotes);

        return $ref;
    }

    private function applyMarcTitleLanguageMarker($ref, array $importData, array $profile, array &$auditNotes)
    {
        $enabled = (bool) ($profile['title_language_markers_enabled'] ?? false);
        $markerMap = (array) ($profile['title_language_marker_map'] ?? []);
        $markers = (array) ($importData['marc_title_language_markers'] ?? []);
        if ((!$enabled && $markerMap === []) || $markers === []) {
            return $ref;
        }

        foreach ($markers as $marker) {
            $languageName = Locale::languageNameFromMarker((string) $marker, $markerMap);
            if ($languageName === null) {
                continue;
            }

            $languageId = $this->languageIdFromResolvedValue($languageName, $profile, $auditNotes);
            if ($languageId !== null) {
                if (empty($ref['language_target_id'])) {
                    $ref['language_target_id'] = $languageId;
                    $auditNotes[] = 'Target language set to ' . $this->languageName($languageId) . ' from original-title language marker "' . (string) $marker . '".';
                }

                $beforeOriginalTitle = (string) ($ref['orig_title'] ?? '');
                $ref = $this->removeMarcTitleLanguageMarkerFromOriginalTitle($ref, (string) $marker);
                if ($beforeOriginalTitle !== (string) ($ref['orig_title'] ?? '')) {
                    $auditNotes[] = 'Removed original-title language marker "' . (string) $marker . '".';
                }
                break;
            }
        }

        return $ref;
    }

    private function removeMarcTitleLanguageMarkerFromOriginalTitle($ref, string $marker)
    {
        $originalTitle = trim((string) ($ref['orig_title'] ?? ''));
        if ($originalTitle === '') {
            return $ref;
        }

        $marker = trim($this->normalizeImportedInlineMarkers($marker));
        if ($marker === '') {
            return $ref;
        }

        $variants = array_values(array_unique(array_filter([
            $marker,
            rtrim($marker, '.'),
        ], static fn ($value) => trim((string) $value) !== '')));

        foreach ($variants as $variant) {
            $originalTitle = preg_replace(
                '/(?:\s*[\[\(]\s*)?' . preg_quote($variant, '/') . '(?:\s*[\]\)])?\s*$/iu',
                '',
                $originalTitle
            ) ?? $originalTitle;
        }

        $ref['orig_title'] = $this->normalizeImportedText($originalTitle);

        return $ref;
    }

    private function sourceLanguageHintForms(array $sourceLanguageHints): array
    {
        $forms = [];

        foreach (Locale::sourceLanguageForms() as $form => $language) {
            $this->appendSourceLanguageHintForm($forms, (string) $language, (string) $form);
        }

        foreach ((array) ($sourceLanguageHints['languages'] ?? []) as $nameLanguageForm) {
            $nameLanguageForm = $this->normalizeSourceLanguageHintForm((array) $nameLanguageForm);
            foreach (['code', 'abbr', 'full'] as $key) {
                $this->appendSourceLanguageHintForm($forms, $nameLanguageForm['language'], $nameLanguageForm[$key]);
            }
        }

        foreach ((array) ($sourceLanguageHints['extra_forms'] ?? []) as $form => $language) {
            $this->appendSourceLanguageHintForm($forms, (string) $language, (string) $form);
        }

        return array_values($forms);
    }

    private function appendSourceLanguageHintForm(array &$forms, string $language, string $form): void
    {
        $language = trim($language);
        $form = mb_strtolower(trim($form));
        $form = rtrim($form, '.');

        if ($language === '' || $form === '') {
            return;
        }

        $forms[$language . "\0" . $form] = [
            'language' => $language,
            'form' => $form,
        ];
    }

    private function normalizeSourceLanguageHintForm(array $nameLanguageForm): array
    {
        return [
            'language' => (string) ($nameLanguageForm['language'] ?? $nameLanguageForm[0] ?? ''),
            'code' => (string) ($nameLanguageForm['code'] ?? $nameLanguageForm[1] ?? ''),
            'abbr' => (string) ($nameLanguageForm['abbr'] ?? $nameLanguageForm[2] ?? ''),
            'full' => (string) ($nameLanguageForm['full'] ?? $nameLanguageForm[3] ?? ''),
        ];
    }

    private function matchesSourceLanguageHint(array $importData, array $nameLanguageForm, array $patterns): bool
    {
        $haystack = mb_strtolower($importData['marc_record_language_hint_text'] ?? (
            (string) ($importData['notes'] ?? '') . ' '
            . (string) ($importData['title'] ?? '') . ' '
            . (string) ($importData['subtitle'] ?? '')
        ));
        $replacements = [
            '{abbr}' => (string) ($nameLanguageForm['form'] ?? ''),
            '{full}' => (string) ($nameLanguageForm['form'] ?? ''),
            '{form}' => (string) ($nameLanguageForm['form'] ?? ''),
        ];

        foreach ($patterns as $pattern) {
            if ($replacements['{form}'] === '') {
                continue;
            }

            $needle = str_replace(array_keys($replacements), array_values($replacements), (string) $pattern);
            if (trim($needle) !== '' && preg_match('/(?<![\p{L}\p{N}])'.preg_quote(mb_strtolower($needle),'/').'(?![\p{L}\p{N}])/u', $haystack) === 1) {
                return true;
            }
        }

        return false;
    }

    private function matchesDirectSourceLanguageField(array $importData, array $nameLanguageForm, array $fields): bool
    {
        $form = mb_strtolower(trim((string) ($nameLanguageForm['form'] ?? '')));
        if ($form === '' || $fields === []) {
            return false;
        }

        if (mb_strlen($form) < 4) {
            return false;
        }

        $resolved = Locale::resolveLanguage($form);
        if ($resolved === null) {
            return false;
        }

        $resolvedName = mb_strtolower(trim((string) ($resolved['name'] ?? '')));
        if ($resolvedName !== '' && $form === $resolvedName) {
            return false;
        }

        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($form, '/') . '(?![\p{L}\p{N}])/iu';
        foreach ($fields as $field) {
            $value = mb_strtolower((string) ($importData[(string) $field] ?? ''));
            if ($value !== '' && preg_match($pattern, $value) === 1) {
                return true;
            }
        }

        return false;
    }

    private function unresolvedLanguageRemark(string $value, string $kind, string $source): string
    {
        $value = trim(explode(';', $value, 2)[0]);
        return $kind . ' language unresolved: imported value "' . $value . '" from ' . $source
            . ' could not be matched to the language vocabulary. Please review and assign an appropriate language; no more specific language was inferred.';
    }

    private function languageIdFromResolvedValue(string $value, array $profile = [], ?array &$auditNotes = null): ?int
    {
        // MARC may supply several languages; the single stored field uses the
        // first exact source value. Never fuzzy-match the entire joined list.
        $value = trim(explode(';', $value, 2)[0]);
        if ($value === '') {
            return null;
        }

        foreach (['name','code'] as $column) {
            $exact = Language::query()->where($column, $value)->value('id');
            if ($exact !== null) return (int) $exact;
        }
        $resolved = Locale::resolveLanguage($value);
        $candidates = [];
        if ($resolved !== null) {
            $candidates[] = ['name', (string) ($resolved['name'] ?? '')];
            $candidates[] = ['code', (string) ($resolved['iso_639_2'] ?? '')];
            $candidates[] = ['code', (string) ($resolved['iso_639_1'] ?? '')];
        }

        $candidates[] = ['name', $value];
        $candidates[] = ['code', $value];

        foreach ($candidates as [$column, $candidate]) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }

            $languageId = Language::query()->where($column, $candidate)->value('id');
            if ($languageId !== null) {
                return (int) $languageId;
            }
        }

        if ($resolved !== null) {
            return $this->createMissingLanguageFromControlledLocale($resolved, $profile, $auditNotes);
        }

        return null;
    }

    private function createMissingLanguageFromControlledLocale(array $resolved, array $profile, ?array &$auditNotes): ?int
    {
        $config = (array) ($profile['auto_create_missing_languages'] ?? []);
        if (!($config['enabled'] ?? false)) {
            return null;
        }

        if (($resolved['matched_by'] ?? '') !== 'controlled_registry') {
            return null;
        }

        $name = trim((string) ($resolved['name'] ?? ''));
        $code = trim((string) ($resolved['iso_639_2'] ?? ''));
        if ($name === '' || $code === '') {
            return null;
        }

        $enabled = (bool) ($config['enabled_in_ui'] ?? false) ? 'true' : 'false';
        $language = Language::query()->create([
            'name' => $name,
            'code' => $code,
            'enabled' => $enabled,
        ]);

        if (is_array($auditNotes)) {
            $auditNotes[] = 'Created missing language ' . $name . ' (' . $code . ') from controlled Locale registry.';
        }

        return (int) $language->id;
    }

    private function languageName(int $languageId): string
    {
        return (string) (Language::query()->where('id', $languageId)->value('name') ?? ('language #' . $languageId));
    }

    private function importedOriginalLanguageSource(Request $request): string
    {
        $evidence = (array) $request->input('marc_translation_evidence', []);
        return in_array('041$h', $evidence, true)
            ? 'MARC 041$h'
            : 'imported language field';
    }

    private function importedTargetLanguageSource(Request $request): string
    {
        return (string) $request->input('marc_target_language_source', 'imported language field');
    }

    private function appendImporterAuditNotesToRef(Ref $ref, array $auditNotes): void
    {
        $auditNotes = array_values(array_unique(array_filter(array_map(
            static fn ($note): string => trim((string) $note),
            $auditNotes
        ))));

        if ($auditNotes === []) {
            return;
        }

        $items = implode("\n", array_map(
            static fn ($note): string => '- ' . $note,
            $auditNotes
        ));

        $block = ImportNoteService::START_MARKER . "\n"
            . "Importer preparation actions during import\n"
            . $items . "\n"
            . ImportNoteService::END_MARKER;

        $notes = trim((string) ($ref->notes ?? ''));
        $ref->notes = trim($notes . ($notes !== '' ? "\n\n" : '') . $block);
    }

}
