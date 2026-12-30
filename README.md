# QDT County website: WordPress version

A model website for a fictional rural county in Virginia. It shows the work of a county website contract: the design, the content, a content management system (CMS) for staff, accessibility, hosting and backups. This version uses WordPress with the block editor and a block theme.

> This is a demonstration site for a fictional county. It is not the website of a government. QDT County is not a real place. All the people, meetings, documents and numbers are invented.

## Live demo

<https://quantdt.github.io/qdt-county-wordpress/>

The site is under construction. The first release is planned for January 2027.

## What it shows

- **Landscape and tasks:** The home page has a short landscape image with a search box, and the top tasks as icons. The next meetings, news and notices are also on the first screen. The design uses patterns from small county websites that won national awards.
- **Block theme:** A WordPress block theme with locked patterns. Editors add content in approved blocks, and they cannot change the headings, colors or page structure. No page builder.
- **Content types:** Departments, meetings, documents, events, jobs, news, alerts and staff contacts.
- **Try the editor:** WordPress Playground runs the site in the browser of the visitor. The visitor can add a news item, post an agenda and add an event, with no account.
- **Staff can reverse their own errors:** Revisions, a trash for pages and files, and an activity log.
- **Static copy:** A crawler makes the static copy that GitHub Pages shows. A county can use the same crawler for a standby site.
- **Search:** Each query must pass checks for attack patterns before the site acts on it.
- **Standards:** Automatic accessibility checks (WCAG 2 AA, with axe and HTML_CodeSniffer) in each build, a software bill of materials (SBOM) and a secret scan. The documents use ASD-STE100 Simplified Technical English.

## Shared brand and content

The brand of QDT County and the sample content are in the Hugo version of the site ([qdt-county-hugo](https://github.com/quantdt/qdt-county-hugo)). The build of this site gets a tagged version of these files, for example `shared-v1`.

## Data sources

None. All the content is invented for a fictional county.

## Stack

WordPress, the WordPress Playground CLI, PHP, Python (the crawler and the import), Pagefind, GitHub Actions and GitHub Pages.

| Folder | Contents |
| --- | --- |
| `theme/qdt-county/` | The block theme: templates, parts, styles and the generated `theme.json` |
| `plugin/qdt-county-core/` | Content types and fields, the FOIA dates, the search guard, the security settings, the QDT blocks and the importer |
| `playground/` | The blueprint of the build, and the blueprint of **Try the editor** |
| `tools/` | The build, the theme generator, the import builder, the crawler and the tests |
| `tests/` | Lists of attack entries and normal entries for the search guard |

To build the static copy on your computer:

1. Install Node.js 24, Python 3.12 and Git. On Windows, use Git Bash.
2. Run `npm ci` and `python -m pip install -r requirements.txt`.
3. Run `bash tools/build.sh`. The build starts WordPress, imports the shared content, crawls the site into `_site` and makes the search index.
4. Serve the folder `_site` at the path `/qdt-county-wordpress/`.

Each build also runs the attack tests of the search guard. The build stops if the guard accepts an attack entry or refuses a normal entry.

## Updates

The workflow builds the static copy at each change and each night. The nightly build keeps the lists of the next meetings current.

## License

Apache 2.0. See `LICENSE` and `NOTICE`.
