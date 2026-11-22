# Terms and data model

**For:** everyone who uses YARM.

This page explains the words YARM uses and how the parts of a record fit
together. The other pages use these terms.

## Record

A **record** (also called a reference or dataset) describes one publication or
work: a book, a chapter, an article, a film, a website, and so on. Every
record has a number, its **ID**, which YARM assigns when the record is saved.

A record needs at least a **Title**, a **Year**, and a **Type**. Everything
else is optional.

| Part | Meaning |
| --- | --- |
| **Type** | The kind of publication, for example Book Whole, Book Chapter, Journal Article, Movie. The form shows only the fields that fit the type. |
| **People** | Authors, translators, editors, illustrators, and other people, each with a role (see [Names and roles](#names-and-roles)). |
| **Title**, **Subtitle** | The title of the work. |
| **Year** | The year of publication, as a number. |
| **Container** | The publication the record is part of, for example the journal of an article or the book of a chapter. |
| **Place**, **Publisher**, **Edition** | Publication details. **Edition** is a number. |
| **Target**, **Source** | Languages: **Target** is the language of this publication, **Source** the language of the original. For a work that is not a translation, both are the same. |
| **Title Original**, **Year** (original) | The original title and year of a translation. |
| **Keywords** | Subject terms that describe the content. |
| **Genre** | A subject category, for example Biography or Arts. |
| **Library**: **Primary**, **Literature** | **Primary** marks a translation or adaptation (shown as "Library: Primary"); without it, the record is a reception document ("Library: Secondary"). **Literature** marks works of art and literature (shown as "Art"; otherwise "Non-Art"). |
| **Groups** | The projects or collections the record belongs to (see [Groups](#groups)). |
| **Status** | The review state of the record (see [Statuses](#statuses)). |
| **Files** | Attached files, each with a licence. |
| **Identifiers** | ISBN, DOI, URL, and other identifiers, each with a type and a licence. |
| **Notes** | Free text for further information. |

## Names and roles

People are stored once as **names** and linked to records. The same person
can be the author of one record and the translator of another. When you type a
name on the record form, YARM suggests names that already exist. Choose an
existing name instead of typing a new spelling, so that all records of a
person stay together.

The **role** says what the person did: Author, Translator, Editor,
Illustrator, Contributor, Corporate Author, Preface/Postface, and, for films,
music, and stage works, Actor, Composer, Director, Producer, and Text writer.

## Groups

A **group** is a project or collection, for example "Project A". A record can
belong to several groups, and a user can be a member of several groups.

Groups are used to:

- find records: **Show** > **Records Group(s)**;
- decide who may change a record: users with a *group records* role may change
  the records of their groups (see [Roles](#roles)).

Administrators create groups and add users to them (see
[Users and groups](admin-users.md)).

## Statuses

| Status | Meaning |
| --- | --- |
| **Checked** | Reviewed. New records get this status unless you choose another one. |
| **Imported** | Created by an import and not reviewed yet. |
| **Updated by importer** | Changed by a later import. |
| **Auto-checked** | Checked automatically. |
| **Denied** | Rejected. Only administrators see these records in lists and search results. |

Websites that show YARM data (the Website role) only see records with the
status Checked.

## Roles

Every user has one **role**. The role decides what the user can do.

| Role | Add and import records | Change and delete records | Export |
| --- | --- | --- | --- |
| Admin | Yes | All records | Yes |
| Author/Editor (all records) | Yes | All records | Yes |
| Author/Editor (own records) | Yes | Own records | Yes |
| Author/Editor (group records) | Yes | Own and group records | Yes |
| Editor (all records) | No | All records | Yes |
| Editor (own records) | No | Own records | Yes |
| Editor (group records) | No | Own and group records | Yes |
| Website | No | No | Yes, Checked records only |
| Guest | No | No | No |

- **Own records** are the records the user created.
- **Group records** are records that belong to one of the user's groups and
  were created by a member of that group.
- Only **Admin** sees the **Admin** menu and records with the status Denied.
- **Guest** is the role of new accounts. A Guest can't work in YARM until an
  administrator gives the account another role (see
  [First login](first-login.md)).

Every role except Guest and Website can change its own settings (see
[Change your settings](first-login.md#change-your-settings)).

## Controlled values

Lists such as types, statuses, languages, genres, licences, identifier types,
and roles are **controlled values**: you choose from them on the forms instead
of typing. Administrators maintain them (see
[Controlled values](admin-tables.md)).

## Related topics

- [Records](records.md)
- [Search and browse](search.md)
- [Users and groups](admin-users.md)
