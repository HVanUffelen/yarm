# Third-party notices

YARM core redistributes the following third-party components.

## Browser bundle

`src/public/js/app.js` is generated from `src/resources/js` with the locked
dependencies in `src/root/package-lock.json`. It includes Axios, Bootstrap,
jQuery, jQuery UI, jQuery Validation, Lodash, noUiSlider, Popper.js, Select2,
Select2 Bootstrap Theme, Wikibase SDK, Querystring ES3, and their bundled
runtime dependencies. These components are distributed under permissive
licenses recorded in their package metadata. Copyright and license notices
preserved by the production build are in
`src/public/js/app.js.LICENSE.txt`.

The generated JavaScript and CSS can be reproduced with:

```bash
cd src/root
npm ci
npm run production
```

## Bootstrap 3 Typeahead

`src/resources/js/bootstrap/bootstrap-3-typeahead.js` identifies itself as v4.0.2
from https://github.com/bassjobsen/Bootstrap-3-Typeahead, Copyright 2014 Bass
Jobsen, originally written by @mdo and @fat. It is distributed under Apache-2.0;
the full license is in `licenses/Apache-2.0.txt`. YARM modifies suggestion
highlighting to render stored labels through text nodes. The source retains its
upstream copyright/license header and records the local modification.

## Nunito

The WOFF2 files in `src/public/fonts/nunito` are subsets of the Nunito font
from Google Fonts. Nunito is Copyright 2014 The Nunito Project Authors and is
distributed under the SIL Open Font License 1.1. The full license is in
`licenses/Nunito-OFL-1.1.txt`.

## Library of Congress MARC/MODS conversion

`src/Includes/xsl/marc2Mods.xsl` is based on the Library of Congress
MARC21slim-to-MODS 3.7 stylesheet, revision 1.140 (17 July 2020),
https://www.loc.gov/standards/mods/v3/MARC21slim2MODS3-7.xsl. Its revision
history and local YARM changes are retained in the file.
`src/Includes/xsl/marc2ModsUtils.xsl` contains the `chopPunctuation`,
`chopPunctuationFront` and `subfieldSelect` templates adapted from the Library
of Congress MARC21slimUtils.xsl,
https://www.loc.gov/standards/marcxml/xslt/MARC21slimUtils.xsl, so the
conversion does not load stylesheets from a remote server. The rights statement
for Library of Congress files is under "Schema test fixtures" below.

## Laravel authentication scaffolding

The authentication scaffolding adapted in `src/Traits/AuthenticatesUsers4Yarm.php`,
`ConfirmsPasswords4Yarm.php`, `RedirectsUsers4Yarm.php`, `RegistersUsers4Yarm.php`,
`ResetsPasswords4Yarm.php`, `SendsPasswordResetEmails4Yarm.php`,
`ThrottlesLogins4Yarm.php` and `VerifiesEmails4Yarm.php` derives from Laravel
authentication scaffolding maintained in laravel/framework and laravel/ui.
Laravel's upstream copyright is Taylor Otwell; its MIT notice is retained in
`licenses/Laravel-UI-MIT.txt`. YARM-specific adaptations remain in these files.

The English authentication/password/pagination/validation language scaffolding
also follows Laravel's upstream language files. The same upstream MIT notice
applies to those Laravel-derived portions.

## Schema test fixtures

`tests/fixtures/mods-schema/mods-3-8.xsd` is the Library of Congress MODS 3.8
schema. Its embedded attribution and revision history are retained. It matches
https://www.loc.gov/standards/mods/v3/mods-3-8.xsd as retrieved on
2 December 2026, apart from line endings and trailing whitespace.

`xlink.xsd` is the METS XLink Schema v2 (15 November 2004) that the MODS schema
imports. It matches https://www.loc.gov/standards/mets/xlink.xsd as retrieved
on 2 December 2026, apart from line endings and trailing whitespace. The import
location in the MODS schema, http://www.loc.gov/standards/xlink/xlink.xsd,
serves the same file over HTTP; its HTTPS form returns HTTP 404. It is not the
W3C XLink schema.

`xml.xsd` is the W3C XML namespace schema, whose internal version references
are retained.

These upstream schema files are not relicensed as original YARM MIT code.

The XML namespace schema matches https://www.w3.org/2001/xml.xsd as retrieved
on 24 November 2026, apart from line endings and trailing whitespace.
Copyright 2009 World Wide Web Consortium. The W3C document redistribution
notice is retained in `licenses/W3C-Document-License-2023.html`; see
https://www.w3.org/copyright/document-license-2023/ and
https://www.w3.org/copyright/intellectual-rights/.

The Library of Congress states that works produced by its employees in the
course of their duties are in the public domain in the United States, that
unless otherwise indicated it has no objection to the international use and
reuse of these works on loc.gov, and that they are available worldwide under
CC0 1.0 Universal:
https://www.loc.gov/legal/security-copyright-and-privacy/understanding-copyright/
(retrieved 2 December 2026). The MODS and METS XLink schemas and the Library of
Congress stylesheets contain no other rights statement. MODS is maintained by
the Network Development and MARC Standards Office of the Library of Congress
with input from users, and METS by the METS Board in collaboration with that
office; the files do not state which parts were written by Library staff.
Like the schema fixtures, the Library of Congress stylesheets are not
relicensed as original YARM MIT code, and their upstream attribution is
retained.

## Translation and image provenance

The YARM maintainer confirmed on 24 November 2026 that they created the
translations and that the project images were created by assistants during
YARM development. This records their reported project provenance; the
Laravel-derived language scaffolding described above retains its upstream
notice. Retain any embedded third-party attribution.
