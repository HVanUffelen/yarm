# YARM website plan

This page describes the public YARM website: who it is for, which pages it
has, where its content comes from, and who maintains it. The website runs on
the University of Vienna's TYPO3 system and uses the university's website
template.

## Audiences

| Visitor | What they want | Path |
| --- | --- | --- |
| Evaluators | Find out whether YARM fits their project | Home → Features → FAQ |
| Administrators | Install and run YARM | Home → Get YARM → installation guide |
| Users | Learn to work with YARM | Documentation → user guide and tutorial |
| Package consumers and developers | Add packages, connect other systems | Get YARM → packages; Documentation → HTTP API |
| Contributors | Report issues, send changes | About and contact → contributing |

## Site map

The main menu has at most five items, as the university template asks for.
Home is not a menu item: visitors reach it through the site name above the
page. The menu therefore has four items now (Features, Get YARM, FAQ, About
and contact) and five once Documentation is added.

Built, not yet public:

- **Home**: the headline "YARM: manage references together", three cards
  under "Why YARM" that lead to Features, Get YARM, and the FAQ, and the
  sections "Who YARM is for" and "How it works"
- **Features**: the feature list and three screenshots
- **Get YARM**: what you need, the ways to install, SQLite or MySQL, and the
  optional services (queue worker and scheduler), plus a contact address until
  the code is public
- **FAQ**: nine questions and answers
- **About and contact**: the university, the contact person, reporting a
  problem, security reporting, and the license

When the code is public:

- **Get YARM** adds the download (latest release), the quick start
  (`composer require yarm/yarm` from Packagist), links to the Ubuntu, Docker,
  and Windows/WSL2 guides, the update and removal guides, and optional
  packages once any of them are public. For now, only Core will be published
  (see [Package matrix](package-matrix.md)).
- A new menu item, **Documentation**, links to the user guide, the tutorial,
  the administration and configuration guides, and the HTTP API.
- **About and contact** adds contributing (once the process is decided),
  support, and links to the license and the changelog.

All links go to the public Core repository and to Packagist. Until those
exist, the website has no links to the private repository.

## Content sources

The Git repository is the source for all technical content. The website links
to it and doesn't copy it, so there are no two versions that drift apart.

| Content | Source | On the website | Owner |
| --- | --- | --- | --- |
| Installation guides | [Ubuntu](installation/ubuntu.md), [Docker](installation/docker.md), [Windows](installation/windows.md), [Updating](installation/update.md), [Removing](installation/uninstall.md) | Link | Repository |
| User guide and tutorial | [Using YARM](user/README.md), [Tutorial](user/tutorial.md) | Link | Repository |
| HTTP API | [API.md](API.md), [openapi.yaml](openapi.yaml) | Link | Repository |
| Requirements | [README](../README.md), [Requirements](requirements.md) | Short summary and link | Repository |
| Releases and download | Latest release of the public repository, Packagist | Link, no version number | Release manager |
| Changelog | [CHANGELOG.md](../CHANGELOG.md) | Link | Release manager |
| Optional packages | [Package matrix](package-matrix.md) | Only packages that are public | Repository |
| Security, contributing, support | [README](../README.md) | Short text and link | Repository |
| License | [LICENSE](../LICENSE) (MIT) | Short text and link | Repository |
| Overview, features, FAQ | Written for the website in TYPO3 | Text on the page | Website editor |

Repository content is reviewed in merge requests, like the code. When it
changes, the website editor only updates the links and short summaries.

## Keeping release and package information current

- The website never names a version number. Download links point to the
  latest-release link or to Packagist, so they stay current by themselves.
- After each release, the documentation maintainer checks the website and the
  download links (see [After a release](RELEASING.md#after-a-release)).
- A package appears on the website only after it is public and listed as
  public in the [Package matrix](package-matrix.md).

## Responsibilities

| Task | Who |
| --- | --- |
| Content and updates in TYPO3 (website editor) | Ledjet Lushka |
| Review and approval before anything goes public | Herbert Van Uffelen |
| Releases, changelog, and the website check after a release | The release manager and documentation maintainer (see [Roles](RELEASING.md#roles)) |
| Hosting, HTTPS, backups, and TYPO3 updates | The University of Vienna's TYPO3 team |

Pages are prepared hidden in TYPO3 and made visible only after approval. There
is no separate deployment step.

## Quality

- **Accessibility:** the university template meets at least WCAG level AA
  when its content elements are used correctly. Headings follow the order H1,
  H2, H3. Every image has alternative text and a copyright note. Before
  launch, the pages are checked on desktop and mobile layouts and with
  keyboard navigation.
- **Search:** each page gets a title and a description for search engines.
  The FAQ is marked up as structured FAQ data.
- **Screenshots** show invented test data only.

## Domain and launch

- **Address:** the proposed public address is `yarm-repo.univie.ac.at`. The
  TYPO3 team is responsible for HTTPS (see
  [Responsibilities](#responsibilities)).
- **Redirects:** none are needed yet, because no page has been public.
- **Launch:** the pages are made visible after approval. The download and
  documentation parts follow when the code is public.
