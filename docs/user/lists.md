# Result lists

**For:** everyone who works with search results and the **Show** menu.

**Who can do this:** every role except Guest can use result lists. Exporting
and adding records to groups need the permissions described in each task.

## What a list entry shows

Each record in a result list shows its citation, formatted in your **View
Style** (see [Change your settings](first-login.md#change-your-settings)), and
these controls:

| Control | What it does |
| --- | --- |
| Checkbox | Selects the record for **Export selected** and the group actions |
| Eye icon | Opens the record's **Reference details** |
| Pencil icon | Opens the edit page (only if you may change the record) |
| **Identifiers: …, Files: …** | Shows the record's identifiers and file download links |
| Group names | The groups the record belongs to, in capitals |
| Status | Shown in red when it is not **Checked**, for example **Imported** |

![A list entry with its group, an ISBN, and a file download link](images/lists-entry-expanded.png)

## Select records

1. Tick the checkbox of each record you want, or use **Select for further
   action** in the sidebar:
   - **Select all on page** and **Unselect all on page** tick or clear the
     records on the current page.
   - **All records** applies the next action to all records of the list,
     **Individual records** to the ticked records only.

The selection is used by **Export selected** (see
[Import and export](import-export.md#export-records)) and **Show selected in
group(s)** below.

## Add records to a group or remove them

### Before you start

- The installation uses groups, and you are a member of the group. The
  **Group** list only shows your own groups.

### Steps

1. Tick the records in the list (at most 250 at a time), with **Individual
   records** selected.
2. In the sidebar box **Show selected in group(s) (max. 250)**, choose **Add**
   or **Remove**.
3. Choose the **Group**. Always choose a group before the next step: without
   one, YARM exports the ticked records as a file instead (see the note
   below).
4. Click **Add/Remove**.

![The sidebar with Select for further action, Export selected, and Show selected in group(s)](images/lists-sidebar.png)

### Result

YARM shows **Group added/removed**. The group name appears on, or disappears
from, the records in the list.

If no record is ticked, YARM shows **Error: No items selected!**

> **Note:** In YARM `v0.8.16`, clicking **Add/Remove** without choosing a group
> downloads the ticked records in the **Export to** format instead of showing
> an error. If that happens, choose the group and click **Add/Remove** again.

## Open files

1. Click the button below the record, for example **Identifiers: 1, Files: 1**.
2. Under **Only (visible) for yarm-editors**, click the download icon or the
   file name.

This part is only shown to users whose role may see editor files.

## Related topics

- [Search and browse](search.md)
- [Import and export](import-export.md)
- [Records](records.md)
