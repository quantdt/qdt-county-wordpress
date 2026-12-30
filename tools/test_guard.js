// Tests the search guard of the static site (plugin assets/search-guard.js) with
// the lists in tests/. Usage: node tools/test_guard.js. Exit status 1 if a test fails.
'use strict';
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = path.resolve(__dirname, '..');
const entities = { '&lt;': '<', '&gt;': '>', '&amp;': '&', '&quot;': '"', '&#39;': "'", '&apos;': "'" };
const sandbox = {
  window: {},
  document: {
    createElement: () => ({
      set innerHTML(v) { this.v = v.replace(/&(lt|gt|amp|quot|#39|apos);/g, (m) => entities[m]); },
      get value() { return this.v; }
    })
  }
};
vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(path.join(root, 'plugin/qdt-county-core/assets/search-guard.js'), 'utf8'), sandbox);
const guard = sandbox.window.qdtSearchGuard;

function lines(file) {
  return fs.readFileSync(path.join(root, 'tests', file), 'utf8').split(/\r?\n/).filter((l) => l && !l.startsWith('#'));
}
let failed = 0;
for (const q of lines('attack-entries.txt')) {
  if (!guard.check(q)) { failed++; console.log(`::error::The guard accepted an attack entry: ${JSON.stringify(q)}`); }
}
for (const q of lines('normal-entries.txt')) {
  const rule = guard.check(q);
  if (rule) { failed++; console.log(`::error::The guard refused a normal entry (${rule}): ${JSON.stringify(q)}`); }
}
console.log(`Search guard (browser): ${failed} failures.`);
process.exit(failed ? 1 : 0);
