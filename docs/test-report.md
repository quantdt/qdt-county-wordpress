# Test report: QDT County website, WordPress version

- **Date:** December 30, 2026
- **Site:** <https://quantdt.github.io/qdt-county-wordpress/>
- **Scope:** the live site on GitHub Pages, after the release. QDT County is a fictional county.

## Accessibility (WCAG 2 AA)

pa11y-ci 5.0.0 with two engines, axe and HTML_CodeSniffer, examined each page of the live site. It also examined the home page and the meetings page at a width of 320 pixels.

| Check | Result |
| --- | --- |
| Pages and screen sizes | 167 (165 pages, and 2 pages at 320 pixels) |
| Errors | 0 |

The automatic checks help the manual review. They do not replace it. The editor in WordPress Playground is the WordPress dashboard. The checks do not examine it.

## Keyboard tests

| Test | Result |
| --- | --- |
| The first Tab goes to the skip link, and the link is visible | Pass |
| After the skip link, the next Tab goes into the main content | Pass |
| Each of the first 25 Tab stops of the home page shows a focus outline | Pass |
| Enter on the menu button opens the menu, and Tab goes into it | Pass |
| Escape closes the menu, and the focus goes back to the button | Pass |
| Type "trash" in the search box and press Enter: the search page shows results | Pass (5 results) |
| Arrow Down in the document filter shows one type of document | Pass |

## Speed on a slow 4G connection

The test used a phone screen (412 by 823 pixels) and a slow 4G connection (150 ms delay, 1.6 Mbit/s). The CPU was 4 times slower, and the cache was off. Each value is the median of 3 loads.

| Page | Largest Contentful Paint | Data | Requests |
| --- | --- | --- | --- |
| `/` | 1.4 s | 109 KB | 12 |
| `/meetings/` | 1.0 s | 92 KB | 10 |
| `/documents/` | 1.0 s | 93 KB | 10 |
| `/news/` | 1.1 s | 93 KB | 10 |

The target is less than 2.5 seconds. Each page meets it.

## Attack tests of the search

The test opened the search page of the live site with each entry in `tests/attack-entries.txt` (32 entries) and `tests/normal-entries.txt` (12 entries).

| Test | Result |
| --- | --- |
| The search refuses each attack entry, and the page shows a short message | 32 of 32 |
| No script runs from an entry (no dialog, no inline script, no event attribute) | Pass |
| The search accepts each normal entry | 12 of 12 (11 with results) |
| Content Security Policy violations during the tests | 0 |

## Other checks of the build

- Each build stops on a PHP message in a page, or on a page that links to the source code. It also stops on a failed attack test of the PHP search guard.
- **Try the editor** opened in WordPress Playground in Edge, with the demonstration department author as the user.

## How to run the tests again

```text
node tools/live_tests.js --site https://quantdt.github.io/qdt-county-wordpress/ --kind <hugo|wordpress> --out live-report.json
```

The script is in the `qdt-county-hugo` repository. It needs Node.js and the path of Chrome or Edge in `CHROME_PATH`.
