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
