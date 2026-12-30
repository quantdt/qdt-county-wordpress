# Test input without errors

This file is test input for the template self-test. The STE check must find no errors and no warnings in it.

1. Open the **Settings** tab of the repository.
2. Make sure that secret scanning is on.
3. Run this command:

   ```
   don't; e.g. set up the checks, which are deployed by the workflow
   ```

The check does not read text between backticks, for example `don't; e.g. utilize`. It also does not read a code block.

The check counts a web address as one word: https://quantdt.github.io/showcase-template/.
