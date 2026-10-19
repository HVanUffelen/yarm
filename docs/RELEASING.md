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
4. Run the [installation checks](installation/validation.md) on a clean
   checkout of that commit, with SQLite, MySQL, and Docker. Don't tag a commit
   whose checks fail.
5. Create and push the matching `vX.Y.Z` tag.

The tag pipeline checks that the matching changelog heading and comparison
links exist and then creates the GitLab Release. The pipeline uses the tag
itself for the release name, so no current-version field needs to be maintained
elsewhere. Once the project has a CI runner, the tag pipeline also runs the
Ubuntu installation checks for the tagged release, and creates the GitLab
Release only when they pass.

The release pipeline only handles stable semantic-version tags. Other tags do
not create GitLab Releases.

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
