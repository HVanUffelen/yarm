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
MARC21slim-to-MODS 3.7 stylesheet. Its revision history and local YARM changes
are retained in the file. The Library of Congress makes its transformation
stylesheets available for download and reuse; attribution is retained here.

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
schema. Its embedded attribution and revision history are retained.
`xlink.xsd` identifies itself as the METS XLink Schema v2, November 15, 2004,
and its LOC source URL, retained in the MODS import, is
https://www.loc.gov/standards/xlink/xlink.xsd. That URL returned HTTP 404 during
the 24 November 2026 review. It is not the current W3C XLink
schema; its provenance must not be conflated with that different document.
`xml.xsd` is the W3C XML namespace schema, whose internal version references
are retained. Upstream sources are https://www.loc.gov/standards/mods/ and
https://www.w3.org/2001/xml.xsd.

These upstream schema files are not relicensed as original YARM MIT code.

The XML namespace schema matches https://www.w3.org/2001/xml.xsd as retrieved
on 24 November 2026, apart from line endings and trailing whitespace.
Copyright 2009 World Wide Web Consortium. The W3C document redistribution
notice is retained in `licenses/W3C-Document-License-2023.html`; see
https://www.w3.org/copyright/document-license-2023/ and
https://www.w3.org/copyright/intellectual-rights/.

The MODS and METS XLink fixtures retain their upstream attribution. A specific
redistribution license was not identified in those files or the reviewed LOC
standards pages. This inventory records their provenance without asserting
an unverified MIT license or a blanket rights clearance from LOC hosting.

## Translation and image provenance

The YARM maintainer confirmed on 24 November 2026 that they created the
translations and that the project images were created by assistants during
YARM development. This records their reported project provenance; the
Laravel-derived language scaffolding described above retains its upstream
notice. Retain any embedded third-party attribution.
