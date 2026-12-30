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

WordPress, the WordPress Playground CLI, PHP, Python (the crawler and the import), GitHub Actions and GitHub Pages.

The steps to run the site on your computer come with the first release.

## Updates

The workflow builds the static copy at each change and each night. The nightly build keeps the lists of the next meetings current.

## License

Apache 2.0. See `LICENSE` and `NOTICE`.
