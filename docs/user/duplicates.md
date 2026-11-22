# Duplicates

**For:** users who keep the data clean.

**Who can do this:** every role that may change records. You can only merge
two records if you may change both.

A duplicate is a second record of the same publication, for example after an
import or when two people catalogued the same book.

## Show possible duplicates

### Steps

1. Click **Home**, then **Edit** in **My Account & Settings**.
2. Under **Show duplicates**, choose:
   - **Yes (adv.)**: compares title, year, publisher, container, and edition.
   - **Yes (quick)**: compares type, target language, title, year, and
     container. It's faster, but only finds records where these fields are
     exactly the same. A missing container counts as the same on both records.
3. Click **Save changes**.

### Result

In result lists, a record with a possible duplicate shows a small red box with
the duplicate's ID, below the record's own ID. The hint is **possible
duplicate**.

![A list entry with ID 8 and a red box 10 for its possible duplicate](images/duplicates-badge.png)

Duplicates are also checked during an import: records that already exist are
not imported again (see [Import records](import-export.md#import-records)).

## Compare and merge two records

### Before you start

**Show duplicates** is switched on, and a record in your list shows a red box
with another ID.

### Steps

1. Click the red box. The two records open side by side, with the note **These
   datasets seems to be identical**.

   ![Two records side by side, with arrows next to differing fields and the tool icons on the right edge](images/duplicates-compare.png)

2. Compare the two records. Where a value differs, an arrow (→ or ←) next to
   the field copies it to the other record. The icons on the right edge go back
   to the list (**go to previous page**), undo all changes (**reset page**), or
   undo the last change (**undo last action**).
3. Decide:
   - **Keep record left** or **Keep record right** keeps one record and deletes
     the other. Files, identifiers, groups, and relations of both records are
     kept on the remaining record.
   - **Keep both records as none duplicates** keeps both and stops showing them
     as duplicates.

### Result

YARM shows **Changes successfully saved** and returns to the list. After
**Keep both records as none duplicates**, the two records no longer show each
other as duplicates.

## Related topics

- [Records](records.md)
- [Import and export](import-export.md)
- [Result lists](lists.md)
