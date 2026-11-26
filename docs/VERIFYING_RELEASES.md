# Verifying releases

Create a verification record for every significant Core release and every
coordinated release that introduces a new package API or changes installation,
configuration, database, or deployment behavior. Keep exact release versions
in the record; evergreen guides should continue to use supported version
ranges or unversioned commands.

Each record must state:

- test date and tested Core and optional-package versions;
- operating system, PHP, Laravel, database, and installation method;
- focused and broader automated checks that were run;
- migration, seeder, administrator, asset, startup, and web smoke-test results
  that apply to the release;
- database-safety measures and before/after evidence for any established
  installation inspected during verification;
- known limitations and follow-up work; and
- links to the release, changelog, and relevant work items.

Do not place credentials, private URLs, personal data, or database contents in
a public verification record. Record missing environment details explicitly
instead of inferring them later.

Add the newest record directly below the template. If the release has a work
item or merge request, link the record from there too.
Records follow this template for releases made after it was added. Earlier
releases are described in the [changelog](../CHANGELOG.md) and the
[clean-install test record](requirements.md#clean-install-test-record).
Optional packages use the
[package verification record](packages/verification-record-template.md).
[Releasing YARM core](RELEASING.md) describes when a record is needed and who
writes it.

## Record template

Copy the block, replace every `<...>`, and write "not tested" or "not
captured" instead of leaving a field out.

```markdown
## YYYY-MM-DD: YARM Core vX.Y.Z

### Versions

- Core: `yarm/yarm X.Y.Z`
- Optional packages released together, with their Core constraint:
  `<yarm/package X.Y.Z, requires yarm/yarm ^X.Y.Z>`, or "none"
- Deployment order: <Core first, then the packages>, or "not applicable"

### Environment

- Operating system: <for example Ubuntu 24.04>
- PHP: <8.4.x>
- Laravel: <12.x>
- Database: <SQLite / MySQL 8.4.x>
- Installation method: <Ubuntu guide / Docker guide / Windows (WSL2) guide /
  existing application updated with the update guide>

### Checks

| Check | Result |
| --- | --- |
| Automated tests (name the suites that were run) | <passed / failed, counts> |
| Installation checks in the pipeline | <passed / failed, pipeline link, or not available> |
| Migrations and seeders on a new database | <passed / not tested> |
| Update of an existing installation | <passed / not tested> |
| Sign-in, create and find a reference | <passed / not tested> |
| Reference data at non-default IDs, if the release touches reference data | <passed / not relevant> |
| Package constraints require this Core release, if packages were released | <checked / not relevant> |
| Documentation checklist in [Releasing](RELEASING.md#documentation-in-a-release) | <done> |

### Result

<Released / released with limitations / not released>, and why.

### Limitations and follow-up

- <What was not tested, known problems, follow-up work items>

### Responsible

- Release manager: <GitLab username>
- Documentation maintainer: <GitLab username>
- Package maintainer: <GitLab username>, or "not applicable"

Or: "recorded in <work item or merge request link>".

Release: [YARM Core vX.Y.Z](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/vX.Y.Z)

Related work items: <links>
```
