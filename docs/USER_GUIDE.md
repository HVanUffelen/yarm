# YARM user guide

The exact menus and buttons you see depend on your role, system configuration, and installed optional packages.

## Sign in and set your preferences

Open the YARM application URL and sign in with the account supplied by an administrator. From your user settings, choose the preferences available on the installation, including interface language, default sort order, export format, citation view, records per page, autocomplete, duplicate display, and a default group.

These preferences change how you work with records; they do not alter the bibliographic data itself.

## Browse and search

The home page lists references in citation form. Use sorting, paging, and any group or field filters shown in the sidebar to narrow the list. Open a citation to see the complete reference, related people, identifiers, files, and related records.

Use the simple search for a quick text query. Advanced search lets you combine field-specific criteria. A refined search applies further criteria to the current result set. Search availability can differ when an installation uses an optional full-text search service.

Selected results can be exported or, with the appropriate permission, assigned to or removed from groups.

## Create a reference

1. Choose **Create reference**.
2. Select the bibliographic type.
3. Enter the title and the citation fields relevant to that type.
4. Add people and choose each person's role, such as author, editor, or translator.
5. Add languages, groups, keywords, and identifiers when applicable.
6. Add a file and its license when uploads are enabled.
7. Add relationships to other references when parent-child relationships are enabled.
8. Save the record and review its citation display.

Title, year, container, volume, issue, edition, publisher, place, pages, notes, and language fields describe different parts of the publication. Fill only fields supported by the source; do not infer missing facts merely to complete the form.

Names are shared authority records. Search for an existing person before creating a new name. This prevents variant spellings from fragmenting that person's bibliography. Users with the relevant permission can add or update name metadata.

Groups organize records for a collection, project, import source, or review task. Keywords describe content. Identifiers should be stored with the correct identifier type so they can be searched and checked consistently.

## Edit or delete a reference

Open the reference and choose **Edit**. Check the whole record before saving because changes to relationships, names, identifiers, groups, or files may affect other workflows.

Deletion is permission-controlled and removes the YARM reference. Treat attached files and relationships as part of that decision. If a record is incorrect but must remain traceable, use the installation's review status or group workflow instead of deleting it.

## Record relationships

When enabled, YARM can connect a record to parent or child records. Installations can use these links for relationships such as translations, adaptations, publications, anthologies, or primary and secondary literature. Choose the relationship that describes the source evidence. A link between records does not make all their bibliographic fields identical.

## Files

When uploads are enabled, attach a file from the reference form and select the correct license. The accepted extensions and storage location are configured by the administrator. Access to download or view a file can depend on authentication, permissions, and its license.

YARM can record whether a PDF appears to contain readable text. This supports later full-text or accessibility workflows but does not replace a manual quality check.

## Import records

Users with import permission can open **Import**, select a supported source format or profile, upload the input, and review the result. Imports may run immediately or in the background.

YARM checks incoming records for likely duplicates. A record may be stored, skipped, or presented for review depending on its identifiers, citation hash, the selected profile, and permissions. Review the import summary and download the skipped-record report when one is provided.

For field mappings, duplicate behavior, profiles, and background execution, see the [importer reference](../README_IMPORTER.md).

## Export records

Select records from the list or search results and choose the desired export action and format. The administrator controls the maximum number of records in one export. Available formats depend on the seeded format table and any installed extensions.

Check an exported sample before using it in another system. Citation-oriented output, structured bibliographic output, and document output serve different purposes and may not contain the same level of detail.

## Duplicate and bulk review

Depending on your role, YARM can show quick or advanced duplicate information. Compare names, title, container, year, edition, and identifiers before deciding whether records describe the same publication.

The optional `yarm/catalog-import` package lets authorized administrators
review records marked as **Auto-checked** and promote selected or filtered
records to **Checked**. See the package's
[bulk-review guide](https://gitlab.phaidra.org/dlbt/yarmcatalogimport/-/blob/master/BULK_REVIEW.md)
for the current workflow and filtering rules. General deletion of selected
records remains a YARM Core action.

## Languages

Changing the interface language changes labels and messages. It does not translate bibliographic content. Source and target language fields describe the referenced work or publication and should use the controlled language values supplied by the installation.
