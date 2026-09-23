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

The other branding, icon, and EPUB cover assets retained in this package are
YARM project assets covered by the package's MIT license.
