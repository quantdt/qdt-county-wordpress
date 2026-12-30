# QDT showcase template

This repository is the template for all Quantitative Data Technologies (QDT) showcase repositories. Each showcase is a demo that uses public data from the U.S. government. The code, the data pipeline and the documents of a showcase are in one public repository.

> Built by QDT with public data. Not affiliated with or endorsed by any government agency.

## Make a new showcase from this template

1. On GitHub, select **Use this template**, then select **Create a new repository**.
2. Set the owner to `quantdt` and the visibility to **Public**.
3. Give the repository a short, simple name. The name is part of the demo address: `https://quantdt.github.io/<name>/`.
4. In the settings of the new repository, make these changes:
   - **Pages:** Set **Source** to **GitHub Actions**.
   - **Environments:** Make an environment with the name `data`. Under **Deployment branches and tags**, select **Selected branches and tags**, and add `main`. Add the API keys of the showcase as **environment secrets**, not as repository secrets.
   - **Actions > General > Actions permissions:** Select **Allow quantdt, and select non-quantdt, actions and reusable workflows**. Then select **Allow actions created by GitHub**. In the text box, add `r-lib/actions/*, anchore/sbom-action@*`.
   - **Actions > General > Approval for running fork pull request workflows from contributors:** Select **Require approval for all external contributors**.
   - **Actions > General > Workflow permissions:** Select **Read repository contents and packages permissions**.
   - **Advanced Security:** Make sure that secret scanning, push protection and private vulnerability reporting are on. If one of them is off, select **Enable** next to it.
5. Delete `.github/workflows/template-selftest.yml` and the `tests/` folder. They test only the template.
6. In `.github/workflows/site.yml`, set `install-command`, `build-command` and the schedule.
7. If the showcase uses API keys to load data, do the steps in the `load-data` example in `site.yml`.
8. In `.env.example`, write the names of the keys that the showcase uses.
9. In `.github/dependabot.yml`, add the package ecosystems that the showcase uses.
10. In `code.json` and `manifest.yml`, replace the placeholders `SHOWCASE_NAME`, `REPOSITORY` and `YYYY-MM-DD`.
11. If the showcase has no web app, delete `manifest.yml`.
12. In `.ste.toml`, add the technical names of the showcase. Remove the `tests/ste/fail.*` line.
13. On your computer, run `pip install pre-commit` one time.
14. In the new clone, run `pre-commit install`. Gitleaks and the STE check then examine each commit.
15. Write a new README in STE. Use the [README layout for a showcase](#readme-layout-for-a-showcase) and [STYLE.md](STYLE.md).

## Workflows on GitHub Actions

| Workflow | When it runs | What it does |
| --- | --- | --- |
| `site.yml` | At each push to `main` and each pull request, each night, and when you start it | It calls `reusable-pages.yml`. This workflow installs the dependencies, builds the site, and checks accessibility. Then it deploys the site to GitHub Pages. For a pull request, it builds and checks the site, but it does not deploy it. |
| `sbom.yml` | At each push to `main` and each published release, and when you start it | It calls `reusable-sbom.yml`. This workflow writes a CycloneDX SBOM as a workflow artifact, and attaches the SBOM to the release. |
| `secret-scan.yml` | At each push and each pull request, each week, and when you start it | It calls `reusable-secret-scan.yml`. This workflow uses gitleaks to scan the full git history. |
| `docs-style.yml` | At each push and each pull request, and when you start it | It runs the STE check on the Markdown and HTML files. See [STYLE.md](STYLE.md). |
| `template-selftest.yml` | Only in the template repository | It runs `reusable-pages.yml` on a test site of two pages, but it does not deploy the site. It also makes sure that the secret checks and the STE check find the errors in the test files. |

The showcase repositories call the reusable workflows and actions in this repository (`quantdt/showcase-template/...@main`). When you correct an error here, each showcase gets the correction on its next run.

### Inputs of `reusable-pages.yml`

| Input | Default | Function |
| --- | --- | --- |
| `build-command` | None. You must set it. | The command that builds the finished static site into `site-dir` |
| `site-dir` | `_site` | The folder that holds the finished site. It must contain `index.html`. |
| `install-command` | Empty | The command that installs the dependencies before the build |
| `python-version` | `3.12` | The Python version to install. If it is empty, the workflow does not install Python. |
| `r-version` | Empty | The R version to install, for example `release`. If it is empty, the workflow does not install R. |
| `node-version` | `24` | The Node.js version to install. The accessibility check uses Node.js. |
| `data-artifact` | Empty | An artifact from an earlier job, for example `load-data`. The workflow downloads it before the build. |
| `data-dir` | `data` | The folder for `data-artifact` |
| `a11y-max-pages` | `50` | The maximum number of pages to check. The workflow selects pages at equal intervals, and always includes `index.html`. If the value is `0`, the workflow does not do the check. |
| `a11y-viewports` | `320x800` | The screen sizes for an additional check of `a11y-viewport-pages`, for example `320x800 640x720`. If the value is empty, the workflow does not do this check. |
| `a11y-viewport-pages` | `index.html` | The pages to check again at each screen size. Give each path relative to `site-dir`. |
| `base-path` | Empty | The path at the start of each link of the site, for example `/county-trends/` for a GitHub Pages project site. The accessibility check serves the site at this path, so that the styles and the links load as they do on GitHub Pages. |
| `deploy` | `true` | If the value is `true`, the workflow deploys the site to GitHub Pages after the checks pass. |

### Accessibility check

Each build serves the finished site on the runner, and runs [pa11y-ci](https://github.com/pa11y/pa11y-ci) on it. pa11y-ci uses two engines, axe and HTML_CodeSniffer, and tests the pages to WCAG 2 AA. If it finds an error, the build fails, and the workflow does not deploy the site.

Some axe results have the mark "needs review". axe sets this mark when it cannot calculate a result, for example the contrast of SVG text. axe does not count these results as violations, so the check shows them as warnings, and they do not stop the build.

These automatic checks help the manual DHS Trusted Tester review. They do not replace it. The manual review must also examine the results that need review.

## Keep the API keys private

The live demos do not use API keys. Only the scheduled data load uses keys, and the published site shows stored data. These controls keep the keys private:

| Risk | Control |
| --- | --- |
| A key goes into a commit | Git ignores `.env`. On your computer, gitleaks scans each commit (`.pre-commit-config.yaml`). In CI, gitleaks scans each push (`secret-scan.yml`). `.gitleaks.toml` adds rules for federal data API keys, because GitHub push protection does not find these keys. |
| The wrong code reads a key | The keys are in the `data` environment, and only `main` can use this environment. Only the `load-data` job gets the keys, and it names each key. The build job and the deploy job get no keys. A pull request never gets secrets. The workflows pin each third-party action to a full commit ID, and Dependabot updates the pins. |
| A key goes into the data or the site | After the data load, the `leak-check` action searches the data for the exact value of each key. It also searches for the URL-encoded value. If it finds a key, it stops the job before the job uploads the data. Before the deploy, gitleaks scans the built site. |
| A key shows in a log | The logs of a public repository are public. GitHub hides a secret only when the log shows the secret exactly as stored. For this reason, the data loaders never print request URLs, and do not write HTTP debug logs. If an API accepts a key in a request header, send the key in the header. If not, remove the key from each URL that a log or a file records. |
| A key goes to the browser | Do not put a key in a static site, a Shinylive app or JavaScript that runs in the browser, because each user can read it. If a hosted app must have a key while it runs, set the key in the settings of the host. Never put it in the repository or in `manifest.yml`. |

If a key leaks, **revoke it with its issuer first**. Then replace the secret, and remove the key from the files. When you change the git history, GitHub can still have copies of the old commits.

## Rules for all showcases

- **Store, then serve.** A page does not send a request to a government API each time a person opens it. A scheduled job loads the data, and the demo reads the stored copy.
- **No secrets in git.** API keys are only in GitHub Actions secrets. Give each job only the secrets that it must have.
- **Identity.** Do not use the USWDS banner "An official website of the United States government". Do not use the .gov lock notice, the USWDS identifier, or a seal or logo of an agency. Show the notice above on each page.
- **Accessibility.** Make each page to WCAG 2.1 AA and Section 508.
- **No built output in git.** The workflow deploys each site to GitHub Pages as an Actions artifact. Commit only data outputs that are small and that do not change frequently.
- **STE.** Write all documents in STE. See [STYLE.md](STYLE.md).
- **Modern design, little scrolling.** Show the main information on the first screen. Put the details in tabs, in sections that open and close, or on separate pages. Do not make long pages with one narrow column of text.
- **Links to a live demo.** A link to a live demo opens in a new browser tab. Add the hidden text "(opens in a new tab)" for screen readers, and an icon that shows the new tab.
- **No links to the source code.** A demo site does not link to its GitHub repository, to files in the repository, or to the logs of its Actions runs. The demo must operate without access to the repository. Add a test that stops the build if a page links to github.com. The README can link to files in the repository.

## README layout for a showcase

1. **Title,** and the problem that the showcase solves, in one sentence.
2. **Live demo:** the link to the demo.
3. **What it shows:** the methods, and the standards that it agrees with, for example USWDS, Section 508 and SBOM.
4. **Data sources:** the links, and the attribution notices that the sources ask for.
5. **Stack:** the tools, and how to run the showcase on your computer.
6. **Data updates:** the scheduled job, and when it runs.
7. **License:** Apache 2.0. See `LICENSE` and `NOTICE`.

## Contents of this template

| File | Function |
| --- | --- |
| `.github/workflows/` | The reusable workflows and the caller workflows in the tables above |
| `.github/actions/setup-gitleaks/` | Installs a fixed version of gitleaks, and examines its checksum |
| `.github/actions/leak-check/` | Fails if a file contains the value of a secret |
| `.github/actions/ste-check/` | Checks Markdown and HTML files against the STE rules |
| `.github/dependabot.yml` | Looks for new versions of GitHub Actions each week |
| `.gitleaks.toml`, `.pre-commit-config.yaml` | The rules for the secret scan, and the checks that run on each commit |
| `.ste.toml` | The technical names for the STE check, and the files that it does not read |
| `.env.example` | The names of the keys that the showcase uses, without values |
| `STYLE.md` | The writing rules (STE) |
| `tests/` | Test files for the template self-test. They are not a page layout. |
| `LICENSE`, `NOTICE` | The Apache License 2.0, and the QDT copyright notice |
| `SECURITY.md` | How to tell QDT about a vulnerability |
| `code.json` | Data about the code, for lists of public code |
| `manifest.yml` | A Cloud Foundry manifest. An agency can use it to deploy the app on cloud.gov. |
| `.gitignore`, `.gitattributes` | Keep secrets, environments and built sites out of git |

The page layout (USWDS) is not in this template at this time.

## License

Copyright 2026 Quantitative Data Technologies. Licensed under the [Apache License, Version 2.0](LICENSE).
