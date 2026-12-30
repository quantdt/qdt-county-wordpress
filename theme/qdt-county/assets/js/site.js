/*
 * QDT County site script: the main menu, the document filter and the static search.
 * No inline scripts: the Content Security Policy allows scripts from the site only.
 */
(function () {
  'use strict';

  /* Main menu: a disclosure button for each group, and a Menu button on small screens. */
  function closeAll(except) {
    document.querySelectorAll('.qdt-menu-button[aria-expanded="true"]').forEach(function (b) {
      if (b !== except) {
        b.setAttribute('aria-expanded', 'false');
        var sub = document.getElementById(b.getAttribute('aria-controls'));
        if (sub) { sub.hidden = true; }
      }
    });
  }
  document.querySelectorAll('.qdt-menu-button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') === 'true';
      closeAll(btn);
      btn.setAttribute('aria-expanded', String(!open));
      var sub = document.getElementById(btn.getAttribute('aria-controls'));
      if (sub) { sub.hidden = open; }
    });
  });
  var toggle = document.querySelector('.qdt-nav-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      document.documentElement.classList.toggle('qdt-menu-open', !open);
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var openBtn = document.querySelector('.qdt-menu-button[aria-expanded="true"]');
      closeAll(null);
      if (openBtn) { openBtn.focus(); }
    }
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.qdt-nav')) { closeAll(null); }
  });

  /* Document filter: show the rows of one type of document. */
  document.querySelectorAll('[data-qdt-filter]').forEach(function (box) {
    var select = box.querySelector('select');
    var count = box.querySelector('[data-qdt-count]');
    var table = box.parentNode.querySelector('[data-qdt-rows]');
    if (!select || !table) { return; }
    function apply() {
      var n = 0;
      table.querySelectorAll('tbody tr').forEach(function (tr) {
        var show = !select.value || tr.getAttribute('data-type') === select.value;
        tr.hidden = !show;
        if (show) { n++; }
      });
      if (count) { count.textContent = n + (n === 1 ? ' document' : ' documents'); }
    }
    select.addEventListener('change', apply);
    apply();
  });

  /* Static search (the static copy of the site): Pagefind runs in the browser. */
  var results = document.getElementById('qdt-search-results');
  if (results) {
    var params = new URLSearchParams(window.location.search);
    var q = params.get('q') || '';
    var input = document.getElementById('qdt-page-search');
    var refused = document.querySelector('.qdt-static-search .qdt-search-refused');
    if (q && window.qdtSearchGuard && window.qdtSearchGuard.check(q)) {
      if (refused) { refused.hidden = false; }
      return;
    }
    if (input) { input.value = q; }
    if (!q) { return; }
    var base = results.getAttribute('data-pagefind-base');
    import(base + 'pagefind.js').then(function (pagefind) {
      return pagefind.search(q);
    }).then(function (search) {
      return Promise.all(search.results.slice(0, 20).map(function (r) { return r.data(); }));
    }).then(function (items) {
      results.textContent = '';
      var h = document.createElement('h2');
      h.textContent = items.length + (items.length === 1 ? ' result' : ' results');
      results.appendChild(h);
      var ul = document.createElement('ul');
      ul.className = 'qdt-results';
      items.forEach(function (it) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = it.url;
        a.textContent = (it.meta && it.meta.title) || it.url;
        var p = document.createElement('p');
        p.textContent = (it.excerpt || '').replace(/<[^>]*>/g, '');
        li.appendChild(a);
        li.appendChild(p);
        ul.appendChild(li);
      });
      results.appendChild(ul);
    }).catch(function () {
      results.textContent = 'The search is not available at this time.';
    });
  }
})();
