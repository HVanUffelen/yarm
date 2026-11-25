# Import and export

**For:** users who bring records into YARM or take them out.

**Who can do this:** importing needs Admin or an Author/Editor role. Exporting
is possible for every role except Guest (see [Roles](concepts.md#roles)).

## Import records

YARM imports records in these formats and detects the format automatically:
RIS (Reference Manager), BibTeX, Endnote (tagged text), MODS XML, MARC21 XML,
and ISI Web of Science.

### Before you start

- The records are in one of the formats above, as a file or as text you can
  copy.
- At most 100 records per import; administrators can import more. Split
  larger files into parts of at most 100 records: YARM doesn't warn when a
  file has more.

### Steps

1. Click **Import** in the menu.
2. Paste the records into **Records**, or click **Browse** next to **Choose
   file** and choose the file. Use only one of the two.
3. Optional: enter where the records come from in **Source of Data**.
4. Optional: to import only some of the records, enter them in **Import
   records**, for example `10` for the tenth record or `2-8` for records 2 to
   8. Leave it empty to import all.
5. Click **Import**.

   ![The Import form with pasted RIS records and a Source of Data](images/import-form.png)

6. If **Source of Data** is empty, YARM doesn't import yet. It shows **No
   source of data was entered.** Click **Continue standard import** to import
   without a source, or **Add source** to enter one first.

   ![The warning No source of data was entered, with Continue standard import and Add source](images/import-no-source-warning.png)

### Result

YARM shows a summary, for example:

> - Total datasets: 2 - 2 Datasets imported - No Dataset updated - No Dataset
>   already in DB

![The import summary](images/import-result.png)

If you import a single record, YARM opens its edit page instead, so you can
check it right away.

Imported records get the status **Imported**. Find them with **Show** >
**Today** and check them.

Records that already exist are not imported again. YARM then shows **No new
records were imported** and lists them as **already in DB** with their IDs.

| Message | Meaning |
| --- | --- |
| **Error: unknown Format!** | YARM didn't recognize the format. Check the file. |
| **Pay attention! Import records either by ' pasting the records ' or by ' adding the file '** | You pasted text and chose a file. Use only one. |
| **… datasets failed to import. Successfully committed records were retained.** | These records couldn't be saved, for example because a note contains an image from another website. The other records were imported. |

Large imports can run in the background if your administrator has set this
up. The import page then offers **Process import in background** and lists
**Recent background imports** with their progress.

## Export records

### Before you start

You have a result list, for example from **Search** or **Show**.

### Steps

1. Tick the records you want, or choose **All records** under **Select for
   further action** (see [Select records](lists.md#select-records)). At most
   1,000 records can be exported at once.
2. In the sidebar box **Export selected**, choose the **Citation format**, for
   example **Standard**.
3. Under **Export to**, choose the file format: **BIBTEX**, **ENDNOTE**,
   **HTML**, **ISI**, **MODS**, **ODT**, **PDF**, **RIS**, or **WORD**.
4. Click **Export records**.

### Result

The browser downloads the file, for example `ris_export.ris`.

If no record is ticked, YARM shows **Error: No items selected!**

**ENDNOTE** exports Endnote tagged text. Endnote XML isn't offered.

## Related topics

- [Result lists](lists.md)
- [Duplicates](duplicates.md)
- [Importer reference](../../README_IMPORTER.md) (field mapping, import
  profiles, background imports)
