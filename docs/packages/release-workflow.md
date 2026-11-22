# Publishing an optional package

This is the process for making an optional YARM package public, for example
`yarm/tieck` or `yarm/bookshelf`. Use it for every package, and for every
later release of a package that is already public.

## Publication policy

This workflow defines how a package is checked and published. It doesn't
authorize publishing any package:

- No optional package is made public before YARM Core is public.
- Publishing a package needs a separate maintainer decision for that package
  (see [Maintainer decisions](../project-status.md#maintainer-decisions)).
- Until then, packages keep their private releases, and stages 1 and 2 can be
  used as a readiness check. For a readiness check, use the existing private
  repository instead of preparing a new one.

## Stages

The workflow has five stages. A package is only marked public when an
installation from Packagist has been verified at the end of stage 4.

1. [Prepare](#1-prepare): work through the checklist and prepare the future
   public repository, still private.
2. [Verify](#2-verify): install a release candidate on a clean installation
   and record the result.
3. [Review](#3-review): the reviewer checks the evidence.
4. [Publish](#4-publish): make the repository public, register it on
   Packagist, and install it from there once more.
5. [After publishing](#5-after-publishing): update the YARM Core docs.

## Roles

Every release names a person for each role in its verification record. One
person can't be owner and reviewer of the same release.

| Role | Responsible for |
| --- | --- |
| **Package owner** | The package's code and documentation, the checklist in stage 1, and fixing what the review finds. Answers security reports for the package. |
| **Verifier** | The clean installation in stage 2 and the verification record. Can be the owner. |
| **Reviewer** | Checking the evidence in stage 3 and approving the release. A YARM Core maintainer, not the owner. |
| **Publisher** | Preparing the repository in stage 1, tagging the release candidate in stage 2, and making the repository public and registering it on Packagist in stage 4. Needs maintainer rights on the repository and the Packagist vendor `yarm`. |

## 1. Prepare

Work through the checklist in the package repository. Record the evidence in
the verification record (see
[Verification record template](verification-record-template.md)): a short
result, the command output, or a link to a commit.

### Checklist

| Area | Check | Evidence |
| --- | --- | --- |
| **Ownership** | A package owner is named and agrees to maintain the package and answer security reports. | Owner's name in the record. |
| **Licence** | `LICENSE` exists and matches `license` in `composer.json`. Every bundled third-party file (JavaScript, CSS, fonts, images, binaries) is allowed to be redistributed, and its licence and source are listed in `THIRD_PARTY_NOTICES.md`. | File list; notices file. |
| **Private data** | No credentials, default passwords, API keys, private hostnames or IP addresses, personal email addresses in code or configuration, institution-specific URLs as defaults, or real personal or bibliographic data in fixtures, screenshots, and images. This applies to the **whole Git history**, not only the current files (see [Check for private data](#check-for-private-data)). | Search commands; matches by category, file, and count; decision for each category. |
| **Institution-specific code** | Features for one institution (hosts, workflows, user names) are configurable with neutral defaults, or the package stays private. | Result of the review. |
| **Dependencies** | `composer validate --strict` passes. The PHP requirement matches YARM Core (`^8.4`). `composer.json` has no `repositories` entries pointing to private servers. Every required package is public. | Command output. |
| **Compatibility** | The `yarm/yarm` constraint starts at the lowest Core release that has every Core API the package uses, and the package was tested with that release and the current one (see [Core compatibility](#core-compatibility)). | Constraint; tested Core versions. |
| **Reference data** | No production code relies on numeric IDs of seeded reference data. Statuses, types, languages, roles, and the other values are found by name, code, or slug (see [Reference data](../REFERENCE_DATA.md)). | Search result; review note. |
| **README** | `README.md` follows the [package README template](README-template.md): what the package adds, who needs it, installation, configuration, permissions, workflows, interactions, upgrades, removal, limitations, support, and security. Written for administrators and users, not only for developers. The Core and PHP versions it names match `composer.json`. | Link to the README. |
| **Changelog** | `CHANGELOG.md` follows Keep a Changelog, has an entry for the release, and its compare links point to the public repository. | Link to the entry. |
| **Tests** | The package checks of the [developer guide](../DEVELOPER_GUIDE.md#testing-a-package) pass: provider discovered, installers and seeders idempotent, views enforce permissions, migrations work on an empty database and on the previous release, removal leaves YARM usable. Automated tests run if the package has them. | Results; test output. |
| **Security** | Routes and views check authentication and permissions like Core does. No secrets in published configuration or browser assets. `composer audit` reports no open advisories for the package's dependencies. | Review note; command output. |
| **Version** | The version follows Semantic Versioning (see [Version numbers](#version-numbers)). | Version and reason. |

### Check for private data

Run these commands in the package folder. Both searches use the same pattern:
hosts, IP addresses, email addresses, and words like password or token.

```bash
P='[a-z0-9.-]+\.(ac\.at|univie|phaidra\.org)|([0-9]{1,3}\.){3}[0-9]{1,3}|[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}|password|passwd|secret|token|api[_-]?key'

# Current files
grep -rniIE "$P" --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=.git .

# Every line that was ever added or removed in the Git history
# (context lines of the diffs are left out, so each change counts once)
git log --all -p --no-color | grep -E '^[+-]' | grep -vE '^(\+\+\+|---) ' | grep -niIE "$P"

# Images and PDFs, which the searches can't read: open and check each one
find . -path ./vendor -prune -o -type f \( -iname '*.png' -o -iname '*.jpg' -o -iname '*.jpeg' -o -iname '*.gif' -o -iname '*.pdf' \) -print
```

The searches only help the manual review; they don't prove that no private
data is left. They miss what the pattern doesn't cover, for example names,
internal paths, or data in other formats, and they find harmless things, for
example repository links or a version number that looks like an IP address.
Review every match and decide:

- **Harmless or public**, for example a link to the package's own repository
  or an `@example.org` address in a test: no action, or update the link to the
  public repository.
- **Private, only in the current files**: remove or replace it in a new
  commit.
- **Private, in the history** (for example a password or a personal address
  that was committed once): publish from a new repository with a fresh history
  (one initial commit of the cleaned files). Removing a file in a new commit
  doesn't remove it from the history. A match in the history alone doesn't
  mean the history must be rewritten; only private data does.

In the verification record, describe the matches by category, file, and
count, with your decision. Never copy credentials or other sensitive matches
into the record.

### Prepare the public repository

Create the repository the package will be published from, and keep it
**private** until stage 4. Fill it from the existing repository, or with a
fresh history if the private-data check requires it. Make sure
`composer.json` (`homepage`, `support`) and `CHANGELOG.md` link to it.

### Core compatibility

- When the package starts using a new Core API, raise its minimum `yarm/yarm`
  constraint before the release.
- Release and tag Core before the packages that need it, and record the order
  (see [Coordinated releases](../package-matrix.md#coordinated-releases)).
- Test the package with the lowest Core release its constraint allows and with
  the current one.
- Reject new production code that assumes seeded numeric IDs have a portable
  meaning.

### Version numbers

Packages use Semantic Versioning. While a package is below `1.0.0`:

- a change that can break installations or other packages (removed or renamed
  configuration, routes, views, extension points, or database columns) raises
  the minor version, for example `0.4.2` to `0.5.0`;
- new features and fixes that don't break anything raise the patch version,
  for example `0.4.2` to `0.4.3`.

Raising the minimum Core or PHP version is allowed in a patch release, as in
earlier releases. Always name it in the changelog, because installations on
older versions can't update.

Tags have the form `vX.Y.Z`. Once a tag is public, it is never moved or
deleted.

## 2. Verify

Tag the release candidate (`vX.Y.Z`) in the prepared repository, which is
still private. Then install the package on a clean installation, exactly as
its README says, and record every step in the
[verification record](verification-record-template.md). If the verification
fails, fix the package, delete the tag, and tag again: the tag isn't public
yet.

1. Install YARM Core with an installation guide, for example the
   [Docker guide](../installation/docker.md).
2. Install the package from the prepared repository, not from a local copy.
   The repository is still private, so Composer asks for credentials with read
   access. In the application folder (with Docker, through
   `docker compose exec php`):

   ```bash
   composer config repositories.<package> vcs <prepared-repository-url>
   composer require yarm/<package>
   ```
3. Follow the package README: installation, configuration, migrations,
   assets, permissions.
4. Run the package's main workflows as described in its README, with a
   non-admin user where the README says users need a role.
5. Update from the previous release, if there is one, and check that data and
   configuration are kept.
6. Remove the package as its README describes and check that YARM still works.
   Note what stays behind (published files, database rows, groups), and make
   sure the README says what to do with it.

If a step needs something the README doesn't mention, for example a group
that must exist or a command for removal, the verification fails: fix the
README and verify again.

Only steps that were actually carried out count. Write steps that weren't
tested into the record under **Not tested**.

## 3. Review

The reviewer checks:

- every checklist item has evidence;
- the verification record shows the installation from the prepared
  repository, the workflows, the update, and the removal;
- the private-data review covered the Git history;
- the README matches what the verification did.

The reviewer approves in the merge request or work item of the release.
Without the approval, the package isn't published.

## 4. Publish

Only start this stage when YARM Core is public and the maintainers have
decided to publish this package (see [Publication policy](#publication-policy)).
A positive review alone doesn't allow publishing.

1. Make the prepared repository public. Turn on issues for bug reports, and
   protect the default branch and tags.
2. Register the package on Packagist under the vendor `yarm` and enable
   automatic updates from the repository.
3. Install the package once more on a clean installation, now from Packagist
   without a `repositories` entry:

   ```bash
   composer require yarm/<package>
   ```

   Record the result in the verification record. If it fails, the package
   isn't marked public; fix it with a new patch version.

## 5. After publishing

- Update [Optional packages](../package-matrix.md): the repository link,
  "Published" status, licence, Core constraint, and a link to the
  verification record.
- Add the verification record to [Release verification](../RELEASE_VERIFICATION.md)
  or link it from there.
- Mention the package in the Core release notes if it was released together
  with Core.

A package is listed as public in the YARM Core documentation only when its
verification record shows a successful installation from Packagist (stage 4,
step 3).

## Related documents

- [Package README template](README-template.md)
- [Verification record template](verification-record-template.md)
- [Developer guide](../DEVELOPER_GUIDE.md) (internal): how packages connect to
  Core
- [Optional packages](../package-matrix.md)
- [Releasing YARM Core](../RELEASING.md)
