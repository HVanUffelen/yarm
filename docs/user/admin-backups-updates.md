# Backups and updates

**Administrators only.** These tasks are done on the server, not in the web
interface. They need access to the server or the Docker host.

**For:** administrators who run a YARM installation.

The detailed, tested procedures are in the installation documentation. This
page tells you which one to use.

## Back up YARM

A complete backup contains the database, the uploaded files, the `.env` file,
and the application folder. Back up before every update and on a regular
schedule.

| Installation | Procedure |
| --- | --- |
| Ubuntu server | [Update: 2. Back up](../installation/update.md#2-back-up) |
| Docker | [Docker guide: Backups](../installation/docker.md#backups) |
| What to include, and testing restores | [Administration: Backups](../ADMINISTRATION.md#backups) |

## Restore a backup

| Installation | Procedure |
| --- | --- |
| Docker | [Docker guide: Restore](../installation/docker.md#restore) |
| After a failed update | [Update: Roll back](../installation/update.md#roll-back) |

## Update YARM

Follow [Updating YARM](../installation/update.md). It puts YARM into
maintenance mode, backs up, updates, and checks the result. Read the release
notes of the new version first: some releases need manual changes.

After an update, log in and check:

1. The footer at the bottom of every page shows the new version, for example
   `YARM (YARM v0.8.16 - Laravel 12.69.3)`.
2. **Search** finds records, and a record opens with the eye icon.
3. If you use imports, a small test import works.

## Related topics

- [Administration](../ADMINISTRATION.md)
- [Troubleshooting](../troubleshooting.md)
- [Uninstalling YARM](../installation/uninstall.md)
