# Package README template

Copy the template below into the package's `README.md` and replace every
`<…>`. Keep all sections; write "None" or "Not applicable" instead of deleting
one. Write for the people who install and use the package, in plain language.
Readers know YARM, but not the package's code.

Before publishing, the [release workflow](release-workflow.md) checks that the
README matches what was verified on a clean installation.

````markdown
# <Package name> for YARM

<One or two sentences: what the package adds to YARM, in user language. For
example: "Adds a bookshelf where users collect references and share them as
reading lists.">

## Who needs it

<Which installations and which users benefit. Also say who doesn't need it.>

## What it adds

<The features a user or administrator sees: menu items, pages, buttons, fields,
export formats, commands. Name them with the labels shown in the interface.>

## Requirements

| Requirement | Version |
| --- | --- |
| YARM Core (`yarm/yarm`) | `<constraint from composer.json, for example ^0.8.8>` |
| PHP | `^8.4` |
| Other YARM packages | `<for example yarm/bookshelf ^0.3, or None>` |
| External services or tools | `<for example Elasticsearch with its version, or None>` |

## Installation

Run these commands in the YARM application folder.

1. Install the package:

   ```bash
   composer require yarm/<package>
   ```

2. <Publish files, if needed, for example `php artisan yarm:install`.>
3. <Run the migrations, if the package has any: `php artisan migrate`.>
4. <Seed data, if needed, with the exact command. Say that it's safe to run
   again.>
5. <Data the package needs that the installer doesn't create, with the exact
   steps, for example "Create the group Tieck in Admin > Tables > Groups".>
6. <Clear the caches: `php artisan optimize:clear`.>

**Created by the installation:** <every file, database row, group, style, or
other value the installation adds. The Removal section uses this list.>

**Check:** <what the administrator sees when the installation worked, for
example a new menu item.>

## Configuration

| Setting (`.env`) | Default | Meaning |
| --- | --- | --- |
| `<SETTING>` | `<default>` | <what it does> |

<Say which settings are required and which have safe defaults. Never put real
hostnames, credentials, or institution-specific values in examples.>

## Permissions

<Which YARM roles or permissions can use which feature, and what users without
them see. If the package adds no permission checks of its own, say that it
follows the permissions of YARM Core.>

## Using the package

<The normal workflows as numbered steps with interface labels in bold, each
with the expected result. Link to YARM's user documentation where a step uses
a Core feature.>

## Interactions with other packages

<Packages it needs, packages it works with, and known conflicts. Write "None"
if there are none.>

## Upgrading

<What to do when updating the package: `composer update yarm/<package>`,
migrations, republished files, configuration changes. Point to the changelog
for version-specific steps.>

## Removal

1. <Undo configuration and data steps, for example switch users to another
   citation style or roll back the package migrations, in the right order.>
2. Remove the package:

   ```bash
   composer remove yarm/<package>
   php artisan optimize:clear
   ```

3. <What to do with everything in "Created by the installation": remove it,
   with the exact command or menu path, or keep it and say why.>

**Check:** YARM still starts and works without the package.

## Limitations

<Known limitations, unsupported setups, and features that are not finished.>

## Support

Report problems in the issue tracker of this repository: <link>. Include the
versions of YARM Core and of this package.

## Security

Don't report security problems in the public issue tracker. <How to report
them: the YARM security contact, or the package owner's address.>

## Licence

<Licence name>, see [LICENSE](LICENSE). Bundled third-party components are
listed in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
````
