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

## Tested setup

The procedures were carried out in the web browser on YARM `v0.8.16`, on a
fresh installation from the [Docker guide](../installation/docker.md) with
the default settings (login required, groups and file uploads on, no
Elasticsearch, no optional packages) and sample records. The screenshots come
from that installation.
