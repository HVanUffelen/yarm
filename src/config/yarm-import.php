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
    // Source profiles may contribute ordered source_library_id_patterns under
    // their own duplicate_check key. Core contains no catalog-specific IDs.
    'duplicate_check' => [
        'empty_edition_matches_first_edition' => true,
        'source_library_id_patterns' => [],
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
                'Gedicht' => 'Poetry',
                'Mundartdichtung' => 'Poetry',
                'Drama' => 'Drama',
                'Lied' => 'Music',
                'Libretto' => 'Music',
                'Essay' => 'Essays',
                '*' => 'Prose',
            ],
        ],
    ],
];
