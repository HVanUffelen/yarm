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

## 2026-11-30: coordinated Core 0.8.67/0.8.68 and Catalog Import 0.8.7

### Versions and scope

- Core 0.8.67: security and browser/accessibility integration checkpoint.
- Core 0.8.68: project keyword extraction and extension hook.
- Catalog Import 0.8.7: keyword adapter, requires Core ^0.8.68.
- Core 0.8.68 conflicts with Catalog Import <0.8.7. Publish both compatible
  packages before updating an installation; do not deploy only one half.
- Changelog preparation was dated 26 November. Publication status is determined
  by the linked tags/releases, not inferred from this preparation record.

### Environment and evidence

Local automated checks used Linux PHP 8.4 containers, Laravel 12.73 and isolated
SQLite/MySQL 8.4 databases. A fresh Laravel application installed Core using
public Composer dependencies only. Independent fresh-install acceptance used
Laravel 12.74, SQLite and synthetic test data. These environment results are
distinct; they are not claims about every supported platform.

| Check | Result |
| --- | --- |
| Final standalone Core suite | 637 tests, 3,609 assertions; 11 explicit optional-package/fixture skips; no failures |
| Final populated isolated Core/Catalog suite | 743 tests, 4,625 assertions; no skips/failures |
| Independent fresh-install retest before final integration | Core security 621 passed/14 skipped; extraction 622 passed/14 skipped; no failures |
| Keyword parity | Independent comparison of 6,000 combinations unchanged |
| Composer compatibility | Old/new incompatible pairs rejected; coordinated pair and standalone Core accepted |
| Browser checks | Escaped stored markup, dynamic action labels and bounded link handling pass |
| Accessibility | Independent Chrome accessibility-tree review of 13 admin tables; static and dynamic action names verified |
| VIAF pacing | Fake-clock sequential pacing, Retry-After and bounded retries pass; live provider not tested |
| Frontend assets | Production Webpack build succeeds from integrated source |
| Installation CI | MySQL/SQLite installation jobs pass on reviewed Core integration and extraction branches |
| Docker installation CI | Optional manual job not run for this final integration |
| Composer manifests | Both validate; release preparation introduces changelog/documentation changes only |

### Safety, result and limitations

All remediation testing used synthetic or isolated test data. Existing databases
were not reset or restored. Production role permissions and records were not
reseeded or rewritten. Existing installations require a reviewed role-key repair
only if affected; see the update guide. No production deployment or GitHub
publication is authorized by this record.

Result: prepared for coordinated private release following review and tag CI.
Tag pipelines and actual releases provide the final publication evidence.
Live VIAF, full production upload coverage, optional packages beyond the tested
combination, external-effect atomic rollback and extension-wide concurrency
remain outside the completed verification. Secret-scanned filtered-history
export checks are separate from code/install verification.

### Responsibility and review links

Release preparation: vanuffh7, with independent code/browser/install review by
Ledjet. The maintainer authorized completion of the record during the reviewer’s
absence; this does not imply a new independent review of the record itself.

- [Core security review !38](https://gitlab.phaidra.org/dlbt/yarmvl12/-/merge_requests/38)
- [Core extraction review !39](https://gitlab.phaidra.org/dlbt/yarmvl12/-/merge_requests/39)
- [Core release preparation !45](https://gitlab.phaidra.org/dlbt/yarmvl12/-/merge_requests/45)
- [Catalog adapter review !2](https://gitlab.phaidra.org/dlbt/yarmcatalogimport/-/merge_requests/2)
- [Catalog release preparation !3](https://gitlab.phaidra.org/dlbt/yarmcatalogimport/-/merge_requests/3)
- Release targets: [Core 0.8.67](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/v0.8.67),
  [Core 0.8.68](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/v0.8.68),
  [Catalog Import 0.8.7](https://gitlab.phaidra.org/dlbt/yarmcatalogimport/-/releases/v0.8.7).
