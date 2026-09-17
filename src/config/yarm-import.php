<?php

return [
    // Import engine formats. These are not source profiles; they define which
    // input formats the YARM importer accepts and which ones must first be
    // converted from tagged formats to MODS.
    'formats' => [
        'accepted' => ['RIS', 'ISI', 'Endnote', 'BibTeX', 'MARC', 'MODS XML'],
        'convert_to_mods' => ['RIS', 'ISI', 'Endnote', 'BibTeX'],
    ],

    // Link comments that are source-format labels, not useful display text.
    // When a URL identifier has one of these comments, the link list shows
    // the URL itself as link text.
    'identifier_display' => [
        'link_comments_as_url' => [
            'electronic resource',
        ],
        'link_comments_as_url_with_remark' => [
            'Volltext',
        ],
    ],

    // Shared MARC relator code labels used when source profiles preserve
    // non-standard contributor roles in notes.
    'marc_relator_role_labels' => [
        'adp' => 'adapter',
        'aft' => 'author of afterword, colophon, etc.',
        'ann' => 'annotator',
        'arr' => 'arranger',
        'art' => 'artist',
        'aut' => 'author',
        'cmm' => 'commentator',
        'cmp' => 'composer',
        'cns' => 'censor',
        'com' => 'compiler',
        'cre' => 'creator',
        'ctb' => 'contributor',
        'ctg' => 'cartographer',
        'cwt' => 'commentator for written text',
        'dbp' => 'distribution place',
        'dst' => 'distributor',
        'dte' => 'dedicatee',
        'dto' => 'dedicator',
        'edc' => 'editor of compilation',
        'edt' => 'editor',
        'egr' => 'engraver',
        'etd' => 'thesis advisor',
        'evp' => 'event place',
        'hnr' => 'honoree',
        'ill' => 'illustrator',
        'isb' => 'issuing body',
        'lbt' => 'librettist',
        'ltg' => 'lithographer',
        'lyr' => 'lyricist',
        'mfp' => 'manufacture place',
        'oth' => 'other',
        'pbl' => 'publisher',
        'pht' => 'photographer',
        'pr' => 'printer',
        'prt' => 'printer',
        'pup' => 'publication place',
        'rcp' => 'recipient',
        'trc' => 'transcriber',
        'trl' => 'translator',
        'uvp' => 'university place',
        'wac' => 'writer of added commentary',
        'wat' => 'writer of added text',
        'win' => 'writer of introduction',
        'wpr' => 'writer of preface',
        'wst' => 'writer of supplementary textual content',
    ],

    // Generated MARC/MODS note prefixes that should be grouped into Markdown
    // sections. Source-provided bibliographic notes remain unchanged.
    'marc_note_sections' => [
        'Publication and manufacture details' => [
            'Additional publisher/printer:',
        ],
    ],
    'physical_description_note_sections' => [
        'Additional information on contributors' => [
            'Statement of responsibility:',
            'Statement of responsibility :',
        ],
    ],
    'marc_contributor_note_heading' => 'Additional information on contributors',
    // Do not duplicate roles that YARM has first-class contributor fields for.
    'marc_relator_roles_skip_in_notes' => ['aut', 'edt', 'ill', 'trl'],

    // Duplicate checking for imports.
    //
    // empty_edition_matches_first_edition:
    // When enabled, an imported record without an edition is also checked
    // against the hash variant for edition 1. This helps catch sources that
    // omit "first edition" while YARM stores it explicitly as edition 1.
    //
    // source_library_id_patterns:
    // Ordered pattern groups used to extract stable external IDs from
    // source_library. Each group is only tried when source_library contains
    // the configured marker, then its regex patterns are evaluated in order.
    // Extracted IDs are compared in addition to the normal YARM hash.
    'duplicate_check' => [
        'empty_edition_matches_first_edition' => true,
        'source_library_id_patterns' => [
            [
                'contains' => 'ID_NLF =',
                'patterns' => [
                    '/\(ID_NLF = (.*?)\)/',
                    '/ID_NLF = (.*?\w+$)/',
                ],
            ],
            [
                'contains' => '(AT-OBV',
                'patterns' => [
                    '/AC.*\b/',
                ],
            ],
            [
                'contains' => 'BNTL (',
                // If the stable BNTL MARC 001/003 source ID matches, skip
                // weaker hash/title duplicate checks for the import decision.
                'stop_on_match' => true,
                'patterns' => [
                    '/BNTL \((.*?)\)/',
                ],
            ],
        ],
    ],
    'translation_groups' => [
        'sources' => [
            /*
             * Example:
             * 'Some source label' => [
             *     '*' => 'GroupForAllImportedTranslations',
             *     'German' => 'DLde',
             * ],
             */
        ],
    ],
    'profiles' => [
        'BNTL' => [
            'aliases' => ['bntl'],
            'source_library' => 'Data imported from Database BNTL',
            'group' => 'BNTL',
            'keyword_import' => true,
            'preserve_relator_roles_in_notes' => true,
            'title_subtitle_split' => [
                // BNTL exports often store "Title: subtitle" entirely in
                // MARC 245$a, without a separate 245$b subtitle field.
                'enabled' => true,
                'delimiter' => ':',
                'only_when_subtitle_empty' => true,
                'min_title_length' => 2,
                'min_subtitle_length' => 2,
            ],
            'name_authority_enrichment' => [
                // BNTL MARC exports usually do not include person authority
                // identifiers. Allow the shared authority service to enrich
                // names when VIAF/Wikidata returns an unambiguous match.
                'enabled' => true,
                'fallback_search_by_name' => true,
            ],
            'physical_description_page_patterns' => [
                '/^(?:S\.|P\.|p\.|pp\.)?\s*[ivxlcdmIVXLCDM]+\s*,\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
                '/^(?:S\.|P\.|p\.|pp\.)?\s*\d+\s*(?:-|\x{2013})\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
                '/^(?:S\.|P\.|p\.|pp\.)?\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
            ],
            'marc_record_identifier' => [
                // For MARC imports, append recordInfo/recordIdentifier from
                // controlfield 001 to source_library for stable source IDs.
                // If controlfield 003 exists it is stored as "{003}-{001}".
                'append_to_source_library' => true,
            ],
            'post_import_language_repair' => [
                // BNTL imports are secondary literature; the detected title
                // language is used as both source and target language.
                'enabled' => true,
                'methods' => ['title'],
                // Only fill empty language fields unless the source profile
                // explicitly allows replacing importer-provided values.
                'only_missing' => true,
                'apply_title_detection' => true,
                // Optional ES language codes whitelist, for example ['nl', 'de'].
                // Empty means all mapped ES language codes may be used.
                'apply_safe_codes' => [],
                // Safety thresholds for ES lang_ident_model_1 title detection.
                // The best prediction must meet min_probability and exceed the
                // runner-up by min_gap before language IDs are written.
                'min_length' => 12,
                'min_probability' => 0.95,
                'min_gap' => 0.20,
                // Applied when source and target language are both present after
                // import repair; status 5 is the standard Auto-checked status.
                'status_when_language_complete_id' => 5,
                'status_when_language_complete_name' => 'Auto-checked',
            ],
            'default_secondary_genre' => [
                'types' => ['journal article', 'book whole', 'book chapter'],
                'genre' => 'Essays',
            ],
        ],
        'JMM' => [
            'aliases' => ['jmm'],
            'source_library' => 'Data imported/adapted with Database Jack Mc Martin',
            'keyword_import' => true,
            'primarytxt' => 'true',
            'literature' => 'true',
            'update_existing_by_title' => true,
            'link_translation_group_on_update' => true,
            'genre_map' => [
                'Poetry' => 23,
                'Prose' => 26,
                'Children\'s literature' => 5,
                '*' => 26,
            ],
        ],
        'NLF' => [
            'aliases' => ['nlf'],
            'source_library' => 'Data imported from Database Nederlands Letterenfonds',
            'keyword_import' => true,
            'primarytxt' => 'true',
            'literature_false_keywords' => ['Non-fictie'],
            'genre_map' => [
                'Poetry' => 23,
                'Prose' => 26,
                'Child and Youth Literature' => 5,
                'Drama' => 6,
            ],
        ],
        'DNB' => [
            'aliases' => ['dnb'],
            'source_library' => 'Data imported from Deutsche Nationalbibliothek',
            'keyword_import' => false,
            'preparation_profile' => 'NLF',
            'allow_external_markdown_images' => true,
            'preserve_relator_roles_in_notes' => true,
            'name_authority_enrichment' => [
                // Fill VIAF, ISNI, GND, ORCID, Wikidata and basic authority
                // metadata after imported names are stored. Imported GND/ISNI/
                // ORCID/Wikidata identifiers are used first; if none exist,
                // DNB may fall back to an unambiguous VIAF/Wikidata name match.
                'enabled' => true,
                'fallback_search_by_name' => true,
            ],
            'identifier_handling' => [
                'download_cover_for_isbn' => true,
                'download_files_for_url' => true,
                'url_value_prefixes' => [
                    'Inhaltstext: ' => 'Summary',
                    'Inhaltsverzeichnis: ' => 'Table of Content',
                    'electronic resource: ' => '',
                ],
                'file_download_url_rules' => [
                    [
                        'contains' => 'deposit.dnb.de',
                        'extension' => 'html',
                        'comment' => 'Summary (downloaded from DNB)',
                    ],
                    [
                        'contains' => 'd-nb.info',
                        'extension' => 'pdf',
                        'comment' => 'Table of Content (downloaded from DNB)',
                    ],
                ],
                'cover_url' => 'https://portal.dnb.de/opac/mvb/cover?isbn={isbn}',
                'cover_comment' => 'Cover downloaded from DNB',
            ],
            'physical_description_page_patterns' => [
                '/^(?:S\.|P\.|p\.|pp\.)?\s*[ivxlcdmIVXLCDM]+\s*,\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
                '/^(?:S\.|P\.|p\.|pp\.)?\s*\d+\s*(?:-|\x{2013})\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
                '/^(?:S\.|P\.|p\.|pp\.)?\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
            ],
        ],
        'UBW' => [
            'aliases' => ['ubw'],
            'source_library' => 'Data imported from Vienna University Library',
            'keyword_import' => false,
            'skip_duplicate_check' => false,
            'default_status_id' => 2,
            'primarytxt' => 'true',
            'group' => 'UBW',
            'append_signature_marker' => 'AC',
            'preserve_relator_roles_in_notes' => true,
            'name_authority_enrichment' => [
                // Use imported GND/ISNI/ORCID/Wikidata identifiers to fill
                // VIAF and related authority data. If VIAF source-id lookup is
                // blocked, the service may search by name only when the
                // candidate record contains the same imported identifier.
                'enabled' => true,
                'fallback_search_by_name' => false,
            ],
            'move_note_segments_to_physical_description' => [
                'fraktur',
            ],
            'physical_description_page_patterns' => [
                '/^(?:S\.|P\.|p\.|pp\.)?\s*[ivxlcdmIVXLCDM]+\s*,\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
                '/^(?:S\.|P\.|p\.|pp\.)?\s*\d+\s*(?:-|\x{2013})\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
                '/^(?:S\.|P\.|p\.|pp\.)?\s*\d+\s*(?:S\.|P\.|p\.|pp\.)?$/u',
            ],
            'identifier_type_aliases' => [
                'vd17' => 'AC',
                'vd18' => 'AC',
            ],
            'translation_filter' => [
                'enabled' => true,
                // UBW exports may contain source-language editions that are
                // not translations. Prefer MARC 041 first indicator 1 or
                // 041$h. Free-text translation notes and translator relators
                // may also indicate translations in older RAK records.
                'require_marc_translation_evidence' => true,
                // MARC 130/240 $l is a language label for a uniform title.
                // It can help fill the target language, but by itself it does
                // not prove that the record is a translation.
                'accept_title_language_markers' => false,
                // Accept MARC 130/240 $l as translation evidence only when
                // the converted original/uniform title and imported title are
                // both present and differ, e.g. 240$a Genesis $l dt. with
                // 245$a Die Genesis.
                'accept_title_language_markers_when_titles_differ' => true,
                'accept_translator_relator' => true,
                'accept_multiple_language_codes' => true,
                'accept_marc_translation_notes' => true,
                'accept_added_entry_language' => true,
                // Broad free-text checks over all converted fields are left
                // to the iConTxt candidate model by default. Enable this only
                // when a profile has a mature deterministic phrase list.
                'accept_textual_evidence_patterns' => false,
                'textual_evidence_patterns' => [
                    '/\b(?:übers\.?|uebers\.?|übersetzt|uebersetzt|übertr\.?|uebertr\.?)\b/iu',
                    '/\bdt\.\s+von\b/iu',
                    '/\btrad\.\s+(?:di|en|par)\b/iu',
                    '/\btraduit(?:e|s|es)?\s+d(?:e|u|es|\'|’)/iu',
                    '/\b(?:translated|transl\.)\s+from\b/iu',
                    '/\bvertaald\s+uit\b/iu',
                    '/\bvertaling\s+uit\b/iu',
                ],
            ],
            'icontxt_translation_candidate' => [
                // Optional pre-import fallback for MARC records where the
                // deterministic translation filter cannot decide. If the
                // model accepts the record, source/target languages returned
                // here are copied into languageOriginal/languageTarget before
                // normal persistence.
                'enabled' => true,
                'min_confidence' => 0.85,
                'prompt' => 'You receive structured fields extracted by an import process for one MARC bibliographic record.
This is not a formatted citation. Use only the provided extracted fields.

Decide whether the record is a translation or translation-related record that should be imported into a bibliography of translations.

Return:

* isTranslation: true only when the imported fields contain explicit translation evidence.
* sourceLanguage: language of the original work, as an English language name, or null.
* targetLanguage: language of the imported translation, as an English language name, or null.
* confidence: 0.0 to 1.0.
* evidenceFields and evidence: the exact imported fields used.

Explicit evidence includes translation phrases, translator responsibility, language notes that describe a translated text, MARC language metadata, or original-title notes that clearly identify a translation relationship.

Do not accept a record based only on:

* author nationality
* publisher location
* personal names
* subject matter
* script alone
* title or originalTitle language alone
* MARC 130/240 language markers alone
* commentary, explanation, or critical edition wording without translation evidence

For sourceLanguage only, when explicit translation evidence is already present, you may use established original-language knowledge for well-known classical/ancient authors. Examples: Herodotus, Thucydides, Plato, Aristotle, Homer, Sophocles, Euripides, Aeschylus, Xenophon, and Bacchylides => Greek (ancient); Cicero, Virgil, Ovid, Horace, Livy, Tacitus, Seneca, Caesar, and Pliny/Plinius => Latin. Do not use modern author nationality this way.

If the record is not clearly a translation, return isTranslation=false and null languages.
',
            ],
            // MARC 130/240 $l values are used as a fallback for the target
            // language and for removing the marker from the uniform title
            // when the language can be stored. Generic German cataloguing
            // abbreviations such as
            // "dt.", "franz.", "engl.", and "niederländ." are resolved in
            // Yarm\Yarm\Support\Locale; this profile map keeps only UBW
            // source-specific composite markers.
            'title_language_markers_enabled' => true,
            'auto_create_missing_languages' => [
                // Only creates languages resolved from the controlled
                // Locale registry with an ISO-639-2 code. Created languages
                // stay hidden from UI language selectors unless explicitly
                // enabled later.
                'enabled' => true,
                'enabled_in_ui' => false,
            ],
            'title_language_marker_map' => [
                'dt., neuhochdt.' => 'German',
                'griech., neugriech.' => 'Greek',
                'äth. u. port.' => 'Ethiopic and Portuguese',
            ],
            'post_import_language_repair' => [
                'enabled' => true,
                'methods' => ['source_from_original_title', 'target_from_title'],
                'only_missing' => true,
                // Notes-based source language detection runs before save.
                // If it leaves source language empty, use ES language
                // identification on the imported original title as fallback.
                'apply_original_title_detection' => true,
                // If earlier deterministic matching accidentally set source
                // and target to the same language, a safe original-title
                // detection may correct the source language.
                'replace_source_when_same_as_target' => true,
                // Short imported titles can be ambiguous. For target language,
                // include imported responsibility/notes as extra ES context.
                'apply_target_title_detection' => true,
                'target_title_include_notes' => true,
                'apply_safe_codes' => [],
                'original_title_min_length' => 4,
                'original_title_min_probability' => 0.95,
                'original_title_min_gap' => 0.20,
                'target_title_min_length' => 4,
                'target_title_min_probability' => 0.995,
                'target_title_min_gap' => 0.20,
                'status_when_language_complete_id' => 5,
                'status_when_language_complete_name' => 'Auto-checked',
            ],
            'icontxt_metadata_repair' => [
                // Optional fallback that reuses the iConTxt detail-view AI
                // extraction schema after import. It only runs when iConTxt
                // is installed and the deterministic/ES language repair still
                // leaves configured fields empty.
                'enabled' => true,
                'only_missing' => true,
                'run_without_missing_languages' => false,
                'min_confidence' => 0.75,
                'fields' => [
                    'language_source',
                    'language_target',
                ],
                // Deterministic source-language fallback used after explicit
                // translation evidence was found. This avoids model variance
                // for well-known classical authors where the original
                // language is stable.
                'classical_author_source_language_fallback' => [
                    'enabled' => true,
                    'requires_translation_evidence' => true,
                    'translation_evidence_patterns' => [
                        '/\b(?:übers\.?|uebers\.?|übersetzt|uebersetzt|übertr\.?|uebertr\.?)\b/iu',
                        '/\btranslated\b/iu',
                        '/\btransl\.\b/iu',
                        '/\btrad\.\b/iu',
                        '/\btraduit(?:e|s|es)?\b/iu',
                        '/\bvertaald\b/iu',
                        '/\bvertaling\b/iu',
                    ],
                    'authors' => [
                        'Greek (ancient)' => [
                            'Aeschylus',
                            'Aelianus',
                            'Aeschines',
                            'Anacreon',
                            'Aristotle',
                            'Aristoteles',
                            'Aristophanes',
                            'Arrianus',
                            'Bacchylides',
                            'Callimachus',
                            'Cassius',
                            'Demosthenes',
                            'Euripides',
                            'Heliodorus',
                            'Herodotus',
                            'Herodianus',
                            'Hesiodus',
                            'Homer',
                            'Homerus',
                            'Hyperides',
                            'Isaeus',
                            'Longus',
                            'Lycurgus',
                            'Lysias',
                            'Parthenius',
                            'Philostratus',
                            'Plato',
                            'Plutarchus',
                            'Polybius',
                            'Polyaenus',
                            'Sextus',
                            'Strabo',
                            'Sophocles',
                            'Theocritus',
                            'Thucydides',
                            'Xenophon',
                        ],
                        'Latin' => [
                            'Augustinus',
                            'Caesar',
                            'Catullus',
                            'Cicero',
                            'Claudianus',
                            'Eutropius',
                            'Horace',
                            'Lactantius',
                            'Livy',
                            'Livius',
                            'Ovid',
                            'Ovidius',
                            'Persius',
                            'Phaedrus',
                            'Plautus',
                            'Plinius',
                            'Pliny',
                            'Quintilianus',
                            'Sallustius',
                            'Seneca',
                            'Tacitus',
                            'Tertullianus',
                            'Tibullus',
                            'Virgil',
                        ],
                    ],
                ],
                'prompt' => 'You receive structured fields extracted by an import process for one bibliographic record.
This is not a formatted citation. Use only the provided extracted fields.
Determine the sourceLanguage and targetLanguage of a translated work only when the fields contain explicit evidence.
Return English language names only (for example: "French", "German", "English"). Do not return ISO codes, abbreviations, multiple languages, or language families.
Set confidence from 0.0 to 1.0 based on the explicitness of the imported evidence. Use high confidence only for direct metadata or note evidence.

Explicit evidence includes:

* phrases such as "translated from French", "English translation", "traduit de l\'allemand", etc.
* language labels attached to notes or explicit translation metadata
* metadata fields that directly identify a language
* title and originalTitle fields only when another field explicitly indicates a translation relationship

Do not infer language from:

* author nationality
* publisher location
* personal names
* subject matter
* script alone
* title or originalTitle language alone
* MARC 130/240 language markers alone

Language determination rules:

* sourceLanguage = language of the original work.
* targetLanguage = language of the imported translation.

When originalTitle is present:

* Prefer the language of originalTitle as sourceLanguage.

When title is present:

* Prefer the language of title as targetLanguage.

When multiple languages are explicitly present:

* sourceLanguage remains the language of the original work.
* targetLanguage must be a single language.
* If multiple target languages are listed, use the first language listed.
* Never return arrays or combined values such as "English/French" or "English, German".

When originalTitle and title are both present:

* If their languages differ and the fields indicate a translation relationship, use:

  * language of originalTitle → sourceLanguage
  * language of title → targetLanguage

If the language of originalTitle and title is identical:

* Do not assume the record represents a translation unless another field explicitly indicates a translation relationship.

If evidence is missing, ambiguous, or conflicting:

* Return null for the affected field.

Examples:

originalTitle: "Le Petit Prince"
title: "The Little Prince"
→ sourceLanguage = French
→ targetLanguage = English

notes: "Translated from Russian into English and German"
→ sourceLanguage = Russian
→ targetLanguage = English

notes: "French and Dutch translation"
→ targetLanguage = French

title: "English/French edition"
→ targetLanguage = English

In the evidence field, briefly explain the reasoning and name the exact imported field(s) used.
',
                'status_when_language_complete_id' => 5,
                'status_when_language_complete_name' => 'Auto-checked',
            ],
            'source_language_hints' => [
                'enabled' => true,
                // Direct controlled-language alias detection is limited to
                // fields that usually describe the text language itself.
                // This catches cases like subtitle "arabische Erzählungen"
                // without treating geographic manuscript notes as languages.
                'direct_fields' => ['subtitle'],
                'patterns' => [
                    'aus dem {form}',
                    'aus der {form}',
                    'aus d. {form}',
                    'translated from the {form}',
                    'translated from {form}',
                    'transl. from the {form}',
                    'transl. from {form}',
                    'traduit de l\'{form}',
                    'traduite de l\'{form}',
                    'traduits de l\'{form}',
                    'traduites de l\'{form}',
                    'traduit du {form}',
                    'traduite du {form}',
                    'traduits du {form}',
                    'traduites du {form}',
                    'traduit de la {form}',
                    'traduite de la {form}',
                    'traduits de la {form}',
                    'traduites de la {form}',
                    'vertaald uit het {form}',
                    'vertaald uit de {form}',
                    'vertaling uit het {form}',
                    'vertaling uit de {form}',
                ],
            ],
            'ignored_genre_terms' => [
                'Hochschulschrift',
                'Monografische Reihe',
                'Reihe',
                'Zeitschrift',
            ],
            'conditional_genre_map' => [
                'Reisebericht' => [
                    [
                        'contains' => [
                            'notes' => ['Travelogues'],
                        ],
                        'genre_id' => 9,
                    ],
                ],
            ],
            'genre_map' => [
                'Gedicht' => 23,
                'Epos' => 23,
                'Mundartdichtung' => 23,
                'Drama' => 6,
                'Lied' => 17,
                'Libretto' => 17,
                'Partitur' => 17,
                'Essay' => 8,
                'Aufsatzsammlung' => 8,
                'Kommentar' => 8,
                'Biografie' => 3,
                'Wörterbuch' => 13,
                'Quelle' => 10,
                'Rede' => 24,
                'Anleitung' => 25,
                'Roman' => 26,
                'Erzählung' => 26,
                'Novelle' => 26,
                'Fabel' => 26,
                'Märchen' => 26,
                'Fiktionale Darstellung' => 26,
                'Anthologie' => 26,
                'Briefsammlung' => 26,
                'Tagebuch' => 26,
                'Reisebericht' => 26,
                '*' => 26,
            ],
        ],
        'general' => [
            'keyword_import' => true,
            'genre_map' => [
                'Gedicht' => 23,
                'Mundartdichtung' => 23,
                'Drama' => 6,
                'Lied' => 17,
                'Libretto' => 17,
                'Essay' => 8,
                '*' => 26,
            ],
        ],
    ],
];
