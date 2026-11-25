# Records

**For:** users who catalogue publications.

**Who can do this:** adding records needs a role that can add records
(Admin or one of the Author/Editor roles). Changing, copying, and deleting
needs a role that may change the record: all records, own records, or group
records (see [Roles](concepts.md#roles)).

## Add a record

### Before you start

You know at least the title, the year, and the type of the publication.

### Steps

1. Click **Add** in the menu. The page **Add data** opens.
2. Choose the **Type**, for example **Book Whole**. The form shows the fields
   that fit this type.
3. Enter the people: in the **Author** row, type the surname. If YARM suggests
   the person, choose the suggestion; otherwise enter the **First name** too.
   Click the green **+** to add another person with the same role. Other roles
   such as **Translator**, **Editor**, and **Illustrator** have their own rows.
4. Enter the **Title** and the **Year** (a number, for example `2019`). Both
   are required.
5. Choose the languages: **Target** is the language of this publication,
   **Source** the language of the original. For a publication that is not a
   translation, choose the same language twice.
6. Fill in the other fields you know, for example **Place**, **Publisher**,
   **Edition**, **Container**, **Keywords**, and **Genre**. Leave fields empty
   that the source doesn't tell you. Enter **Edition** as a whole number, for
   example `2` for the second edition: with text such as `2nd edition`, YARM
   shows **Edition must be a whole number, for example 2.** and **Your entered
   data has been restored. Please reselect any files you intended to
   upload.** Your entries are still in the form; correct the edition, choose
   any files again, and save.
7. Check **Groups** and **Status**. Your default group is already selected,
   and the status is **Checked**.

   ![The upper part of the Add data form, filled in](images/records-add-form.png)

8. Optional: add files and identifiers (see [Add files](#add-files) and
   [Add identifiers](#add-identifiers)).
9. Click **Save Record**.

If **Target** or **Source** is missing, YARM shows a **Warning** and the
button says **Save anyway**. Choose the languages, or click **Save anyway** to
save without them.

### Result

YARM shows **New Dataset created (ID = …)** and the record's **Reference
details**. The ID is the record's number.

![Reference details of the new record](images/records-details.png)

## View a record

### Steps

1. Find the record, for example with **Search** or **Show** (see
   [Search and browse](search.md)).
2. Click the eye icon next to the record.

### Result

The page **Reference details** shows all fields of the record, its groups,
and who created and last changed it (**Created at**, **Updated at**). The
buttons **Edit** and **Delete** appear if you may change the record. **Go back
to list** returns to the result list.

## Change a record

### Before you start

Your role may change this record.

### Steps

1. Open the record and click **Edit**, or click the pencil icon next to the
   record in a result list. The page **Edit reference** opens.
2. Change the fields.
3. Click **Save Record**.

### Result

YARM shows **Data ID … updated!** and the record's details.

## Copy a record

Use a copy as the starting point for a similar record, for example another
edition.

### Steps

1. Open the record and click **Edit**.
2. Click **Copy Record**.

### Result

YARM saves a copy and opens its edit page with the message **This is a copy of
ref: …!** The copy has a new ID. Change what differs and click **Save
Record**.

## Delete a record

Deleting can't be undone. If a record is wrong but should stay traceable, set
its **Status** to **Denied** instead.

### Before you start

Your role may delete this record. If the record belongs to groups, you must be
a member of all of them (administrators can always delete).

### Steps

1. Open the record and click **Delete**, or click **Delete Record** on its edit
   page.
2. YARM asks **Do you really want to delete this reference?** Click
   **Delete**.

   ![The Delete window](images/records-delete-dialog.png)

### Result

YARM shows **ID = … succesfully deleted!** Names that no other record uses are
removed too.

## Add files

### Before you start

File uploads are switched on in the installation, and the file type is
allowed (by default PDF, JPG, PNG, DOCX, RTF, DOC, TXT, ZIP, XML, HTML, MP3,
MP4, and some others).

### Steps

1. On the add or edit page, go to the box **Files**.
2. Click **Browse** and choose the file.
3. Choose the licence, for example **CC BY 4.0**. Without a choice, the
   licence is **All rights reserved**.
4. Optional: enter **Comments**.
5. For more files, click **Add file**.
6. Click **Save Record**.

![The Files box with a chosen file and the licence CC BY 4.0](images/records-files-identifiers.png)

### Result

In result lists, the record shows a button such as **Identifiers: 1, Files:
1**. Click it to see the identifiers and the file download links (see
[Open files](lists.md#open-files)).

## Add identifiers

### Steps

1. On the add or edit page, go to the box **Identifiers**.
2. Choose the identifier type, for example **ISBN**, **DOI**, or **url**.
3. Enter the value in **Identifier / URL** and choose the licence.
4. For more identifiers, click **Add identifier**.
5. Click **Save Record**.

### Result

In result lists, the record shows a button such as **Identifiers: 1**. Click
it to see the identifiers.

## Edit the details of a person

If the installation uses VIAF, a pencil icon appears next to each person on
the form. It opens **Add/Edit name**, where you can add authority IDs (VIAF,
WIKIDATA, ISNI, GND, ORCID), alternative names, gender, birth and death year,
and other information. **Search VIAF records by name & first_name** looks the
person up in VIAF. Click **Submit** to save.

A person can be linked to several records. You can only change a person if you
may change all of these records. A person without records can be changed by
everyone who may add or change records.

Lookups in VIAF are limited to 20 per minute for each user.

## Related topics

- [Terms and data model](concepts.md)
- [Duplicates](duplicates.md)
- [Result lists](lists.md)
