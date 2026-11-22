# Releasing YARM core

Git tags and GitLab Releases are the source of truth for published YARM core
versions. General documentation must not state that a particular patch version
is the latest release. The README badge and the permanent latest-release link
show that information dynamically.

## Prepare a release

1. Move the relevant entries below `Unreleased` in `CHANGELOG.md` into a new
   heading in the form `## [X.Y.Z] - YYYY-MM-DD`.
2. Add the new comparison-link definition at the bottom of the changelog and
   make `[Unreleased]` compare from the new tag to `master`.
3. Commit the release preparation.
4. Check that the pipeline of that commit passed: it runs the Ubuntu
   [installation checks](installation/validation.md) with SQLite and MySQL.
   Run the Docker check by hand on a clean checkout of the commit. Don't tag a
   commit whose checks fail.
5. Create and push the matching `vX.Y.Z` tag.

The tag pipeline checks that the matching changelog heading and comparison
links exist, runs the Ubuntu installation checks for the tagged release, and
creates the GitLab Release only when they pass. The pipeline uses the tag
itself for the release name, so no current-version field needs to be maintained
elsewhere.

The release pipeline only handles stable semantic-version tags. Other tags do
not create GitLab Releases.

## Roles

| Role | Responsible for |
| --- | --- |
| Release manager (Core maintainer) | Prepares and tags the release, decides whether it is significant, approves documentation merge requests |
| Documentation maintainer | Goes through the documentation checklist, writes the verification record, checks the website and download links after the release |
| Package maintainer | The package's README and changelog, its row in [Optional packages](package-matrix.md), and the steps in [Publishing an optional package](packages/release-workflow.md) |

One person can hold several roles. Who did each part is recorded in the
release's verification record, work item, or merge request. Not every release
has its own merge request, so one of these is enough.

## Documentation in a release

A change that users or administrators see or have to act on is documented in
the same release, not later. Before the tag is created, check:

| What | Check |
| --- | --- |
| Commands | Every command the release adds or changes in an installation, update, or configuration guide was run as written |
| Links | The links in changed pages open the intended page or section |
| Screenshots | Screenshots of changed pages or labels in [Using YARM](user/README.md) are retaken, with invented test data only |
| Version references | Exact versions appear only where the statement is tied to that release (see [Writing version references](#writing-version-references)); `grep -rnE '[0-9]+\.[0-9]+\.[0-9]+' README.md docs` lists them |
| Changes for users | Pages with a "Changes in vX.Y.Z" section get a new one when their behavior changes |
| New packages | A package that becomes public is added to [Optional packages](package-matrix.md) in the same release (see [Publishing an optional package](packages/release-workflow.md#5-after-publishing)) |
| Support questions | A question asked more than once since the last release is answered in [Troubleshooting](troubleshooting.md) or the guide it belongs to |
| Verification record | A significant release has a record in [Release verification](RELEASE_VERIFICATION.md) |

## After a release

Once the GitLab Release exists, check:

1. The [latest-release link](https://gitlab.phaidra.org/dlbt/yarmvl12/-/releases/permalink/latest)
   and the README badge show the new version, and the release's changelog
   comparison link opens.
2. Once YARM is on Packagist, [Packagist](https://packagist.org/packages/yarm/yarm)
   lists the new version.
3. Once YARM has a project website (TYPO3): the release information, the list
   of public packages (it matches [Optional packages](package-matrix.md)), and
   the download links. Links point to the latest-release link or to Packagist,
   not to a fixed version.
4. Each download link reaches its page. A redirect to a sign-in or search page
   still returns HTTP 200, so compare the final address too:

   ```bash
   curl -sL -o /dev/null -w '%{http_code} %{url_effective}\n' <link>
   ```

   The final address must be the release, package, or repository page, not
   `.../users/sign_in` or `.../search/?q=...`.

Problems found here are fixed on the website or in a follow-up merge request
and noted in the verification record.

## Writing version references

Use an unversioned install command in evergreen installation documentation:

```bash
composer require yarm/yarm
```

Use a compatibility constraint when a document describes a supported release
series:

```json
{
    "require": {
        "yarm/yarm": "^0.8"
    }
}
```

Use an exact version only when the statement is intentionally tied to that
release, such as a changelog entry, a version-specific upgrade instruction, or
a historical test report.
