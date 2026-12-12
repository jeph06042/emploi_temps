<?php /** Interactions globales (V2) : chargé en fin de <body> par app.php et guest.php. */ ?>
<!-- Statistiques de visite EthioDeploy (visiteurs, pages vues) -->
<script defer src="https://ethiodeploy.com/beacon.js" data-project="emploi-temps"></script>
<script>
(function () {
  'use strict';
  var d = document, root = d.documentElement;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function $(s, c) { return (c || d).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
  function norm(t) { return String(t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function store(k, v) { try { if (v === undefined) { return localStorage.getItem(k); } localStorage.setItem(k, v); } catch (e) { return null; } }

  /* 0. Thème clair / sombre (choix mémorisé) */
  var themeBtns = $$('[data-theme-toggle]');
  function currentTheme() { return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }
  function syncThemeBtns() {
    var dark = currentTheme() === 'dark', label = dark ? 'Passer au thème clair' : 'Passer au thème sombre';
    themeBtns.forEach(function (b) {
      b.setAttribute('aria-pressed', dark ? 'true' : 'false');
      b.setAttribute('title', label);
      b.setAttribute('aria-label', label);
    });
  }
  themeBtns.forEach(function (b) {
    b.addEventListener('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      if (!reduce) { root.classList.add('theme-anim'); setTimeout(function () { root.classList.remove('theme-anim'); }, 450); }
      root.setAttribute('data-theme', next);
      store('edt.theme', next);
      syncThemeBtns();
      window.dispatchEvent(new CustomEvent('edt:theme', { detail: next }));
    });
  });
  syncThemeBtns();

  /* 1. Menu latéral réductible (ordinateur) */
  var collapse = $('[data-side-collapse]');
  if (collapse) {
    var sync = function () {
      var on = root.classList.contains('side-collapsed');
      collapse.setAttribute('aria-pressed', on ? 'true' : 'false');
      collapse.setAttribute('title', on ? 'Agrandir le menu' : 'Réduire le menu');
    };
    collapse.addEventListener('click', function () {
      root.classList.toggle('side-collapsed');
      store('edt.side', root.classList.contains('side-collapsed') ? '1' : '0');
      sync();
    });
    sync();
  }

  /* 2. Progression du défilement */
  var bar = $('#scroll-progress');
  if (bar) {
    var ticking = false;
    var update = function () {
      var h = root.scrollHeight - root.clientHeight;
      bar.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, root.scrollTop / h) : 0) + ')';
      ticking = false;
    };
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
    update();
  }

  /* 3. Apparition au défilement */
  var reveals = $$('[data-reveal]');
  if (reveals.length) {
    if ('IntersectionObserver' in window && !reduce) {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
      reveals.forEach(function (el) { io.observe(el); });
    } else {
      reveals.forEach(function (el) { el.classList.add('is-in'); });
    }
  }

  /* 4. Compteurs animés */
  $$('[data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10);
    if (isNaN(target) || reduce) { return; }
    var run = function () {
      var t0 = null, dur = 900;
      var step = function (t) {
        if (t0 === null) { t0 = t; }
        var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * e).toLocaleString('fr-FR');
        if (p < 1) { requestAnimationFrame(step); }
      };
      requestAnimationFrame(step);
    };
    el.textContent = '0';
    if ('IntersectionObserver' in window) {
      var o = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { o.disconnect(); run(); } });
      o.observe(el);
    } else { run(); }
  });

  /* 6. Effet d'onde sur les boutons */
  d.addEventListener('pointerdown', function (ev) {
    var b = ev.target.closest && ev.target.closest('.ui-btn');
    if (!b || reduce || b.disabled) { return; }
    var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height) / 4;
    var span = d.createElement('span');
    span.className = 'rip';
    span.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (ev.clientX - r.left - s / 2) + 'px;top:' + (ev.clientY - r.top - s / 2) + 'px';
    b.appendChild(span);
    setTimeout(function () { if (span.parentNode) { span.parentNode.removeChild(span); } }, 650);
  });

  /* 7. Filtres en direct (recherche + puces) : <div data-filter-scope> */
  $$('[data-filter-scope]').forEach(function (scope) {
    var input = $('[data-filter-input]', scope), clear = $('[data-filter-clear]', scope);
    var chips = $$('[data-filter-chip]', scope), rows = $$('[data-filter-row]', scope);
    var count = $('[data-filter-count]', scope), none = $('[data-filter-empty]', scope);
    var active = {};
    var apply = function () {
      var q = norm(input ? input.value : ''), shown = 0;
      rows.forEach(function (row) {
        var ok = !q || norm(row.textContent).indexOf(q) !== -1;
        Object.keys(active).forEach(function (k) {
          if (ok && active[k] !== '' && row.getAttribute('data-' + k) !== active[k]) { ok = false; }
        });
        row.classList.toggle('is-hidden', !ok);
        if (ok) { shown++; }
      });
      if (count) { count.textContent = shown + ' / ' + rows.length; }
      if (none) { none.hidden = shown !== 0 || rows.length === 0; }
      if (clear) { clear.hidden = !q; }
    };
    if (input) { input.addEventListener('input', apply); }
    if (clear) { clear.addEventListener('click', function () { input.value = ''; input.focus(); apply(); }); }
    chips.forEach(function (c) {
      c.addEventListener('click', function () {
        var k = c.getAttribute('data-filter-chip');
        chips.filter(function (x) { return x.getAttribute('data-filter-chip') === k; }).forEach(function (x) { x.classList.remove('is-on'); x.setAttribute('aria-pressed', 'false'); });
        c.classList.add('is-on'); c.setAttribute('aria-pressed', 'true');
        active[k] = c.getAttribute('data-value') || '';
        apply();
      });
    });
    apply();
  });

  /* 8. Formulaires : état « chargement » à l'envoi */
  $$('form[data-loading]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      setTimeout(function () {
        if (ev.defaultPrevented) { return; }
        var b = $('button[type="submit"]', f);
        if (!b) { return; }
        b.classList.add('is-loading');
        var i = $('i', b);
        if (i) { i.className = 'fa-solid fa-spinner'; }
      }, 0);
    });
  });

  /* 9. Alerte « Verr. Maj » sur les mots de passe */
  $$('input[type="password"]').forEach(function (inp) {
    var hint = inp.closest('[data-field]') ? $('[data-caps]', inp.closest('[data-field]')) : null;
    if (!hint) { return; }
    var chk = function (e) { if (e.getModifierState) { hint.hidden = !e.getModifierState('CapsLock'); } };
    inp.addEventListener('keyup', chk); inp.addEventListener('keydown', chk);
    inp.addEventListener('blur', function () { hint.hidden = true; });
  });

  /* 10. Messages flash : disparition automatique des confirmations */
  $$('.ui-flash[data-flash="success"], .ui-flash[data-flash="info"]').forEach(function (el) {
    setTimeout(function () {
      el.classList.add('is-leaving');
      setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 400);
    }, 7000);
  });

  /* 11. Horloge du bandeau */
  $$('[data-clock]').forEach(function (el) {
    var tick = function () {
      var n = new Date();
      el.textContent = ('0' + n.getHours()).slice(-2) + ':' + ('0' + n.getMinutes()).slice(-2);
    };
    tick(); setInterval(tick, 20000);
  });

  /* 12. Recherche rapide (Ctrl/Cmd + K) */
  var dlg = $('#cmdk');
  if (dlg && typeof dlg.showModal === 'function') {
    var input = $('input', dlg), list = $('.cmdk-list', dlg), none = $('.cmdk-none', dlg);
    var items = [], cur = 0;
    var collect = function () {
      var seen = {};
      items = [];
      $$('#sidebar a[href], [data-menu-panel] a[href]').forEach(function (a) {
        var href = a.getAttribute('href'), lab = $('.app-label', a), txt = (lab ? lab.textContent : a.textContent).replace(/\s+/g, ' ').trim();
        if (!href || href.charAt(0) === '#' || seen[href] || !txt) { return; }
        seen[href] = 1;
        var ic = $('i', a);
        items.push({ href: href, label: txt, icon: ic ? ic.className.replace(/\bw-5\b|\btext-center\b|\btext-\S+/g, '').trim() : 'fa-solid fa-arrow-right', ctx: a.closest('#sidebar') ? 'Menu' : 'Compte' });
      });
    };
    var paint = function () {
      var q = norm(input.value), n = 0;
      list.innerHTML = '';
      items.forEach(function (it) {
        if (q && norm(it.label).indexOf(q) === -1) { return; }
        var li = d.createElement('li'), a = d.createElement('a');
        a.className = 'cmdk-item'; a.href = it.href; a.setAttribute('data-i', n);
        a.innerHTML = '<span class="app-ico"><i class="' + it.icon + '" aria-hidden="true"></i></span><span></span><small></small>';
        a.children[1].textContent = it.label; a.children[2].textContent = it.ctx;
        li.appendChild(a); list.appendChild(li); n++;
      });
      none.hidden = n !== 0;
      cur = 0; mark();
    };
    var mark = function () {
      $$('.cmdk-item', list).forEach(function (a, i) {
        a.classList.toggle('is-on', i === cur);
        if (i === cur && a.scrollIntoView) { a.scrollIntoView({ block: 'nearest' }); }
      });
    };
    var open = function () { collect(); input.value = ''; paint(); dlg.showModal(); input.focus(); };
    $$('[data-cmdk-open]').forEach(function (b) { b.addEventListener('click', open); });
    d.addEventListener('keydown', function (e) {
      var tag = (e.target.tagName || '').toLowerCase();
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); if (dlg.open) { dlg.close(); } else { open(); } }
      else if (e.key === '/' && !dlg.open && tag !== 'input' && tag !== 'textarea' && tag !== 'select' && !e.target.isContentEditable) { e.preventDefault(); open(); }
    });
    input.addEventListener('input', paint);
    input.addEventListener('keydown', function (e) {
      var n = $$('.cmdk-item', list).length;
      if (e.key === 'ArrowDown') { e.preventDefault(); if (n) { cur = (cur + 1) % n; mark(); } }
      else if (e.key === 'ArrowUp') { e.preventDefault(); if (n) { cur = (cur - 1 + n) % n; mark(); } }
      else if (e.key === 'Enter') { var a = $$('.cmdk-item', list)[cur]; if (a) { e.preventDefault(); window.location.href = a.href; } }
    });
    list.addEventListener('mousemove', function (e) {
      var a = e.target.closest('.cmdk-item');
      if (a) { var i = parseInt(a.getAttribute('data-i'), 10); if (i !== cur) { cur = i; mark(); } }
    });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
  } else {
    $$('[data-cmdk-open]').forEach(function (b) { b.hidden = true; });
  }
})();
</script>
