# YARM PDF fonts

These are DejaVu Sans and DejaVu Sans Mono in regular, bold, oblique, and
bold oblique styles. The font definitions and compressed font data were
generated from the DejaVu family in Tecnick's tc-font-mirror 2.5.0 using
`util/bulk_convert.php` from tc-lib-pdf-font 4.13.0. The enclosed license
and original font notice apply.

TCPDF 7 uses these assets for YARM citation exports. Keeping them in the
package lets Composer installations generate PDFs without a separate font
download or build step.

The `core` directory contains the standard PDF font metrics converted by
the same tool from the same mirror version. Its license and source notice
are included separately.
