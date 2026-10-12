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
     Use this setting to find duplicates of books.
   - **Yes (quick)**: compares type, target language, title, year, and
     container. It's faster, but only finds records that have a **Container**,
     for example articles and chapters.
3. Click **Save changes**.

### Result

In result lists, a record with a possible duplicate shows the duplicate's ID
as a small badge, with the hint **possible duplicate**.

Duplicates are also checked during an import: records that already exist are
not imported again (see [Import records](import-export.md#import-records)).

## Compare and merge two records

### Before you start

**Show duplicates** is switched on, and a record in your list shows a badge.

### Steps

1. Click the badge. The two records open side by side, with the note **These
   datasets seems to be identical**.
2. Compare the two records. To take over a value from one side, click its
   **copy to ->** or **<- copy to** button. **undo last action** and **reset
   page** undo your changes.
3. Decide:
   - **Keep record left** or **Keep record right** keeps one record and deletes
     the other. Files, identifiers, groups, and relations of both records are
     kept on the remaining record.
   - **Keep both records as none duplicates** keeps both and stops showing them
     as duplicates.

### Result

YARM shows **Changes successfully saved** and returns to the list.

## Mark records as not duplicates on the form

On the edit page of a record, the box **Possible duplicates** has the field
**Exclude the following ID's**. Enter the IDs of records that are not
duplicates of this one, separated by `; `, and click **Save Record**.

## Related topics

- [Records](records.md)
- [Import and export](import-export.md)
- [Result lists](lists.md)
