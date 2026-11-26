# Using YARM

These pages explain how to work with YARM in the web browser, task by task.
They are written for people who catalogue and search references, and for
administrators who manage accounts and controlled values. You don't need to
know how YARM is programmed.

For installing and running YARM on a server, see the
[installation guides](../installation/). For the HTTP API, see
[HTTP API](../API.md).

## Pages

New to YARM? Start with the [tutorial](tutorial.md): in about 20 minutes you
import two books, add a translation, find all three, and export them.

| Page | Tasks | For |
| --- | --- | --- |
| [Tutorial: your first records](tutorial.md) | One complete workflow from first login to an exported file | New users |
| [Terms and data model](concepts.md) | What records, names, groups, statuses, and the other parts of a record mean | Everyone |
| [First login](first-login.md) | Register, verify your email address, log in, change your password and settings | Everyone |
| [Records](records.md) | Add, view, edit, copy, and delete records; names, files, identifiers, groups | Users who catalogue |
| [Search and browse](search.md) | Search, filter, sort, and use the **Show** menu | Everyone |
| [Result lists](lists.md) | Select records, add them to groups, open files and details | Everyone |
| [Import and export](import-export.md) | Import RIS, BibTeX, and other formats; export records | Users who catalogue |
| [Duplicates](duplicates.md) | Find and merge duplicate records | Users who catalogue |
| [Users and groups](admin-users.md) | Approve new users, assign roles and groups, disable accounts | **Administrators only** |
| [Controlled values](admin-tables.md) | Maintain types, statuses, languages, genres, and the other lists | **Administrators only** |
| [Backups and updates](admin-backups-updates.md) | Where to find the backup, update, and restore procedures | **Administrators only** |

## How the pages are organized

Each task has the same parts:

- **Before you start**: what you need first, for example a role or a record.
- **Steps**: numbered steps with the labels you see on the screen, in
  **bold**.
- **Result**: what you see when the task worked.

At the top of each page, **Who can do this** lists the roles that can do the
tasks (see [Roles](concepts.md#roles)). At the end, **Related topics** links to
other pages. Tasks that only administrators can do are marked
**Administrators only**.

What you see depends on your role and on the installation's settings. If a
menu or button described here is missing, ask your administrator which role
you have.

## Changes in v0.8.17

These pages describe YARM from `v0.8.18` (see also
[Changes in v0.8.18](#changes-in-v0818)). Before `v0.8.17`, YARM behaved
differently here:

| Area | v0.8.16 | From v0.8.17 |
| --- | --- | --- |
| Verification email | Not sent at registration; users had to click **click here to request another** | Sent at registration, once the User model enables verification (see [Email verification](admin-users.md#email-verification)) |
| Search without login or without a verified email | A search address opened directly showed results | Login and a verified email address are required |
| Group box in result lists | **Show selected in group(s)** with **Add**, **Remove**, and **Add/Remove**; **Add/Remove** without a group downloaded an export | **Add/remove records in a group** with **Add to group**, **Remove from group**, and **Apply group change**; without a group, an error message |
| Export button | **Save/Export** | **Export records** |
| Endnote XML export | Offered, but ended with **Error: Unsupported export format!** | Not offered; **ENDNOTE** exports tagged text |
| Exported notes | RIS exports contained YARM's internal importer notes | Importer notes are left out of exports |
| Edition | Text showed a database error | **Edition must be a whole number, for example 2.** |
| Quick duplicates | Didn't find records without a container | A missing container counts as the same |
| Disabled account at login | **The selected email is invalid.** | **Your account is disabled. Please contact an administrator.** |

## Changes in v0.8.18

| Area | v0.8.17 | From v0.8.18 |
| --- | --- | --- |
| **Add data** form after an error, for example text in **Edition** | The form was empty again, so the record had to be entered again | The entries stay in the form, with **Your entered data has been restored. Please reselect any files you intended to upload.** |

`v0.8.19` doesn't change what these pages describe.

## Changes in v0.8.67

| Area | From v0.8.67 |
| --- | --- |
| Groups in result lists | You can only add or remove records that you may change (see [Add records to a group or remove them](lists.md#add-records-to-a-group-or-remove-them)) |
| Details of a person | You can only change a person if you may change all records the person is linked to (see [Edit the details of a person](records.md#edit-the-details-of-a-person)) |
| VIAF lookups in forms | At most 20 per minute for each user |

## Tested setup

The procedures were carried out in the web browser on YARM `v0.8.16`, on a
fresh installation from the [Docker guide](../installation/docker.md) with
the default settings (login required, groups and file uploads on, no
Elasticsearch, no optional packages) and sample records.

The installation was then updated to `v0.8.17` with the
[update guide](../installation/update.md), and every procedure affected by the
changes above was carried out again: registration with the verification
email, search access, login messages, Edition, export, the group box,
duplicates, and exported notes. The screenshots that show changed parts of the
interface were taken again on `v0.8.17`.

On 14 October 2026 it was updated to `v0.8.19` the same way. Adding a record
with text in **Edition** and a chosen file was done again: the form kept the
entries, the file had to be chosen again, and saving after correcting the
edition created the record once, with the file. HTML export from a
result list still downloads a file, and the footer shows the new version.
