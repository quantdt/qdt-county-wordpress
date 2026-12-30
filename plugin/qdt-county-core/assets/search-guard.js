/*
 * The search guard for the static copy of the site, with the same rules as
 * includes/search-guard.php. The static search runs in the browser with a
 * static index (Pagefind), so it has no database. The guard keeps the page and
 * the analytics clean: the page never shows a refused entry again.
 */
(function () {
  'use strict';

  var MAX_CHARS = 100;
  var MAX_WORDS = 12;
  var RULES = [
    ['control-characters', /[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/],
    ['database-command', /\b(union(\s+all)?\s+select|select\s.+\sfrom|insert\s+into|update\s+\w+\s+set|delete\s+from|drop\s+(table|database)|alter\s+table|truncate\s+table|information_schema|xp_cmdshell|waitfor\s+delay|into\s+outfile|load_file\s*\(|sleep\s*\(|benchmark\s*\()/],
    ['database-logic', /(['"`]\s*(or|and)\s+['"`\d])|(\bor\s+\d+\s*=\s*\d+)|(--\s*$)|(\/\*)|(;\s*(select|drop|insert|update|delete|shutdown)\b)/],
    ['markup-or-script', /(<\s*\/?\s*[a-z!?])|(javascript\s*:)|(vbscript\s*:)|(data\s*:\s*text\/html)|(\bon[a-z]+\s*=)/],
    ['path-or-command', /(\.\.[\/\\])|([\/\\]etc[\/\\]passwd)|(\$\()|(`)|(\|\s*(sh|bash|curl|wget|nc)\b)|(&&)|(\|\|)/],
    ['template-marker', /(\{\{|\}\}|\$\{|<%|%>)/]
  ];

  function normalize(q) {
    q = String(q || '');
    for (var i = 0; i < 2; i++) {
      try { q = decodeURIComponent(q); } catch (e) { /* keep the text as it is */ }
    }
    var t = document.createElement('textarea');
    t.innerHTML = q.replace(/</g, '&lt;');
    q = t.value;
    if (q.normalize) { q = q.normalize('NFKC'); }
    return q.replace(/\s+/g, ' ').trim().toLowerCase();
  }

  /* Returns '' for an acceptable entry, or the name of the rule that refused it. */
  function check(raw) {
    var q = normalize(raw);
    if (!q) { return ''; }
    if (q.length > MAX_CHARS) { return 'too-long'; }
    if (q.split(' ').length > MAX_WORDS) { return 'too-many-words'; }
    for (var i = 0; i < RULES.length; i++) {
      if (RULES[i][1].test(q)) { return RULES[i][0]; }
    }
    var special = (q.match(/[^\p{L}\p{N}\s\-'&#.,]/gu) || []).length;
    if (special > 3 && special / q.length > 0.2) { return 'special-characters'; }
    return '';
  }

  window.qdtSearchGuard = { check: check, normalize: normalize };
})();
