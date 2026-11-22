# Package verification record template

Every release of an optional package that is published or prepared for
publication gets a verification record (see stage 2 of the
[release workflow](release-workflow.md#2-verify)). Copy the template below and
fill in every field.

Don't put credentials, private hostnames, personal data, or database contents
into a record that will be public. If a detail is missing, write "Not
recorded" instead of leaving it out.

````markdown
# <yarm/package> <vX.Y.Z>: verification record

## Release

| Field | Value |
| --- | --- |
| Package and version | `yarm/<package>` `<vX.Y.Z>` |
| Previous release | `<vX.Y.W>` or "First release" |
| Source used for the installation | <prepared repository URL (stage 2); Packagist (stage 4)> |
| YARM Core versions tested | `<lowest allowed>` and `<current>` |
| Coordinated release | <Core version released first, or "None"> |
| Package owner | <name> |
| Verifier | <name> |
| Reviewer | <name> |
| Date | <YYYY-MM-DD> |

## Environment

| Item | Version |
| --- | --- |
| Operating system | <for example Ubuntu 24.04> |
| Installation method | <for example the Docker guide> |
| PHP | <version> |
| Laravel | <version> |
| Database | <for example MySQL 8.4.11> |
| External services | <versions, or "None"> |

## Checklist evidence

| Area | Result | Evidence |
| --- | --- | --- |
| Ownership | <Done / Open> | <owner, agreement> |
| Licence | | |
| Private data (files and history) | | <commands run; matches by category, file, and count (never the sensitive text itself); decision for each category> |
| Institution-specific code | | |
| Dependencies | | <`composer validate --strict` output> |
| Compatibility | | <constraint, tested Core versions> |
| Reference data | | |
| README | | |
| Changelog | | |
| Tests | | <developer guide checks, test output> |
| Security | | <review, `composer audit` output> |
| Version | | <version and reason> |

## Clean installation

| Step | Command or action | Result |
| --- | --- | --- |
| Install YARM Core | <guide and version> | <for example login page loads> |
| Install the package | `composer require yarm/<package>` | <output summary> |
| <README step> | <command> | <result> |
| Main workflow: <name> | <steps, user and role> | <result> |
| Update from `<previous>` | <commands> | <data and configuration kept> |
| Removal | <commands> | <YARM works without the package; what stays behind> |
| Installation from Packagist (stage 4) | `composer require yarm/<package>` without a `repositories` entry | <result> |

## Not tested

- <Everything the README describes that wasn't tried, with the reason.>

## Problems found

| Problem | Fixed in | Follow-up |
| --- | --- | --- |
| <description> | <commit or "Not fixed"> | <work item, or "None"> |

## Approval

Approved by <reviewer> on <date> in <link to the merge request or work item>.
````
