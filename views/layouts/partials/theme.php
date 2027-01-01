<?php
/**
 * Design system global (V2) : chargé une seule fois par head.php, pour toutes les pages.
 * Contient les composants .ui-* (ex-partials/ui.php), le layout .app-*, la page de connexion .auth-*.
 * Aucune recompilation Tailwind n'est nécessaire pour ces classes.
 */
?>
<script>
  /* Avant le premier affichage : évite le clignotement du menu réduit et active les animations « au défilement ». */
  (function () {
    var r = document.documentElement;
    r.classList.add('js');
    try { if (localStorage.getItem('edt.side') === '1') { r.classList.add('side-collapsed'); } } catch (e) {}
    try { r.setAttribute('data-theme', localStorage.getItem('edt.theme') === 'dark' ? 'dark' : 'light'); } catch (e) { r.setAttribute('data-theme', 'light'); }
  })();
</script>
<style>

  :root { --ui-navy: #16285a; --ui-gold: #facc15; --ui-green: #10b981; --ui-rose: #f43f5e; --ui-ink: #0f1f4d; --ui-muted: #64748b; --ui-line: rgba(148, 163, 184, .3); --ui-surface: #fff; --ui-surface-2: #f8fafc; --ui-bg: #eef2f9; --ui-field: #fff; --ui-edge: #cbd5e1; }
  body { overflow-x: hidden; }
  [hidden] { display: none !important; }

  /* ===== Bandeau d'en-tête ===== */
  .ui-hero { position: relative; overflow: hidden; isolation: isolate; margin-bottom: 1.5rem; padding: 1.25rem; border-radius: 1.25rem; color: #fff; background: #16285a; }
  @media (min-width: 640px) { .ui-hero { padding: 2rem; } }
  .ui-hero-kicker { margin: 0; font-size: .875rem; font-weight: 700; color: #fde047; }
  .ui-hero h2 { margin: .3rem 0 0; font-size: 1.4rem; font-weight: 800; line-height: 1.2; }
  @media (min-width: 640px) { .ui-hero h2 { font-size: 1.7rem; } }
  .ui-hero-text { margin: .6rem 0 0; max-width: 46rem; font-size: .92rem; line-height: 1.5; color: #cbd5e1; }
  .ui-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
  .ui-chip i, .dx-chip i, .dp-chip i { font-size: .72rem; opacity: .75; }
  .ui-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .8rem; border-radius: 999px; font-size: .75rem; font-weight: 600; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .2); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }

  /* ===== Cartes ===== */
  .ui-card { position: relative; background: #fff; border: 1px solid var(--ui-line); border-radius: 1.1rem; padding: 1.1rem; margin-bottom: 1.25rem; overflow: hidden; min-width: 0; box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 28px -16px rgba(15, 23, 42, .18); }
  .ui-card.danger { border-color: #fda4af; }
  .ui-card.lift { transition: transform .25s ease, box-shadow .25s ease; }
  .ui-card.lift:hover { transform: translateY(-3px); box-shadow: 0 2px 4px rgba(15, 23, 42, .05), 0 22px 40px -18px rgba(15, 23, 42, .28); }
  @media (min-width: 640px) { .ui-card { padding: 1.5rem 1.6rem; } }
  .ui-head { display: flex; align-items: flex-start; gap: .8rem; margin-bottom: 1.1rem; }
  .ui-head > div { min-width: 0; flex: 1; }
  .ui-badge { flex-shrink: 0; width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: .75rem; color: #fff; font-size: .82rem; background: #16285a; box-shadow: 0 6px 12px -8px rgba(22, 40, 90, .4); }
  .ui-badge i, .ui-stat .ui-badge i { opacity: .82; }
  .ui-badge.gold { background: #facc15; color: #16285a; box-shadow: 0 6px 12px -8px rgba(245, 158, 11, .45); }
  .ui-badge.green { background: #059669; box-shadow: 0 6px 12px -8px rgba(5, 150, 105, .45); }
  .ui-badge.rose { background: #be123c; box-shadow: 0 6px 12px -8px rgba(190, 18, 60, .4); }
  .ui-title { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--ui-ink); line-height: 1.25; }
  .ui-sub { margin: .2rem 0 0; font-size: .85rem; color: var(--ui-muted); line-height: 1.45; }
  .ui-section-title { display: flex; align-items: center; gap: .6rem; margin: 2rem 0 1rem; font-size: 1.05rem; font-weight: 800; color: var(--ui-ink); }
  .ui-section-title::before { content: ""; width: .3rem; height: 1.2rem; border-radius: 4px; background: #facc15; }
  .ui-section-title::after { content: ""; flex: 1; height: 1px; background: rgba(148, 163, 184, .5); }
  .ui-stats > * { transition: transform .25s ease, box-shadow .25s ease; }
  .ui-stats > *:hover { transform: translateY(-4px); box-shadow: 0 18px 36px -16px rgba(15, 23, 42, .35); }

  /* ===== Formulaires ===== */
  .ui-form { display: grid; gap: 1.1rem; }
  .ui-grid { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 640px) { .ui-grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ui-span2 { grid-column: span 2; } }
  @media (min-width: 768px) { .ui-grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .ui-field { display: block; min-width: 0; }
  .ui-label { display: block; margin-bottom: .35rem; font-size: .85rem; font-weight: 700; color: var(--ui-ink); }
  .ui-input { display: block; width: 100%; min-width: 0; background: #fff; color: #0f172a; font: inherit; font-size: 1rem; line-height: 1.4; padding: .72rem .9rem; border: 1px solid #cbd5e1; border-radius: .75rem; transition: border-color .2s, box-shadow .2s; }
  .ui-input::placeholder { color: #94a3b8; }
  .ui-input:focus { outline: none; border-color: #e0a800; box-shadow: 0 0 0 4px rgba(250, 204, 21, .28); }
  .ui-input.has-error { border-color: #fb7185; }
  textarea.ui-input { resize: vertical; min-height: 6rem; }
  .ui-hint { margin: .35rem 0 0; font-size: .78rem; color: var(--ui-muted); }
  .ui-err { margin: .35rem 0 0; font-size: .8rem; font-weight: 600; color: #e11d48; }
  .ui-block { min-width: 0; margin: 0; padding: 1.1rem; border: 1px solid var(--ui-line); border-radius: 1rem; background: #fcfdff; transition: opacity .2s; }
  .ui-block legend { padding: 0 .55rem; font-size: .95rem; font-weight: 800; color: var(--ui-ink); }
  .ui-block:disabled { opacity: .5; }
  .ui-note { margin: 0 0 .8rem; font-size: .8rem; font-weight: 700; color: #b45309; background: #fef3c7; padding: .45rem .8rem; border-radius: .6rem; }

  /* Cases à cocher en cartes */
  .ui-checks { display: grid; gap: .6rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 640px) { .ui-checks { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (min-width: 1100px) { .ui-checks.three { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .ui-check { position: relative; display: block; min-width: 0; cursor: pointer; }
  .ui-sr { position: absolute; opacity: 0; pointer-events: none; }
  .ui-check-body { display: flex; align-items: center; gap: .7rem; padding: .65rem .85rem; border: 1.5px solid #e2e8f0; border-radius: .85rem; background: #fff; font-size: .92rem; font-weight: 600; color: var(--ui-ink); transition: border-color .2s, background .2s, box-shadow .2s, transform .2s; }
  .ui-check:hover .ui-check-body { border-color: #cbd5e1; transform: translateY(-1px); }
  .ui-sr:focus-visible + .ui-check-body { outline: 3px solid rgba(250, 204, 21, .6); outline-offset: 2px; }
  .ui-sr:checked + .ui-check-body { border-color: #e0a800; background: #fffbeb; box-shadow: 0 8px 20px -12px rgba(224, 168, 0, .7); }
  .ui-check-txt { flex: 1; min-width: 0; overflow-wrap: anywhere; }
  .ui-tick { flex-shrink: 0; width: 1.45rem; height: 1.45rem; display: grid; place-items: center; border-radius: 50%; border: 2px solid #cbd5e1; color: transparent; font-size: .68rem; transition: all .2s; }
  .ui-sr:checked + .ui-check-body .ui-tick { background: var(--ui-green); border-color: var(--ui-green); color: #fff; transform: scale(1.08); }

  /* ===== Boutons ===== */
  .ui-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; padding: .75rem 1.25rem; border: 1px solid transparent; border-radius: .85rem; font: inherit; font-size: .92rem; font-weight: 800; color: #fff; text-decoration: none; cursor: pointer; line-height: 1.2; background: #16285a; box-shadow: 0 12px 24px -12px rgba(22, 40, 90, .8); transition: transform .2s, box-shadow .2s, opacity .2s, background .2s; }
  .ui-btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 18px 30px -12px rgba(22, 40, 90, .85); }
  .ui-btn:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
  .ui-btn.gold { background: #facc15; color: #16285a; box-shadow: 0 12px 24px -12px rgba(245, 158, 11, .8); }
  .ui-btn.green { background: #059669; box-shadow: 0 12px 24px -12px rgba(5, 150, 105, .8); }
  .ui-btn.ghost { background: #fff; color: var(--ui-ink); border-color: #cbd5e1; box-shadow: none; }
  .ui-btn.danger { background: #fff; color: #be123c; border-color: #fecdd3; box-shadow: none; }
  .ui-btn.danger:hover:not(:disabled) { background: #fff1f2; }
  .ui-btn.sm { padding: .5rem .85rem; font-size: .82rem; border-radius: .7rem; }
  .ui-actions, .ui-toolbar { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; }
  .ui-toolbar form, .ui-actions form { margin: 0; }
  @media (max-width: 639px) {
    .ui-toolbar > *, .ui-toolbar form { flex: 1 1 100%; }
    .ui-toolbar .ui-btn { width: 100%; }
    .ui-actions .ui-btn:not(.sm) { width: 100%; }
  }
  .ui-link { font-weight: 700; color: #1d4ed8; text-decoration: none; }
  .ui-link:hover { text-decoration: underline; }

  /* ===== Pastilles, alertes ===== */
  .ui-pill { display: inline-block; padding: .22rem .7rem; border-radius: 999px; font-size: .75rem; font-weight: 800; white-space: nowrap; }
  .ui-pill.ok { background: #d1fae5; color: #047857; }
  .ui-pill.wait { background: #fef3c7; color: #b45309; }
  .ui-pill.off { background: #ffe4e6; color: #be123c; }
  .ui-pill.mute { background: #e2e8f0; color: #475569; }
  .ui-alert { display: flex; gap: .7rem; align-items: flex-start; padding: .85rem 1rem; border-radius: .9rem; font-size: .9rem; line-height: 1.5; margin-bottom: 1rem; }
  .ui-alert i { margin-top: .2rem; }
  .ui-alert.ok { color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; }
  .ui-alert.warn { color: #92400e; background: #fffbeb; border: 1px solid #fde68a; }
  .ui-alert.err { color: #9f1239; background: #fff1f2; border: 1px solid #fecdd3; }
  .ui-alert.info { color: #1e3a8a; background: #eff6ff; border: 1px solid #bfdbfe; }
  .ui-list { margin: .4rem 0 .9rem; padding-left: 1.3rem; font-size: .9rem; line-height: 1.6; }
  .ui-list.err { color: #9f1239; } .ui-list.warn { color: #92400e; }
  .ui-empty { display: grid; place-items: center; height: 100%; min-height: 6rem; text-align: center; padding: 1rem; font-size: .88rem; color: var(--ui-muted); border: 2px dashed rgba(148, 163, 184, .45); border-radius: .9rem; background: rgba(241, 245, 249, .6); }

  /* ===== Tableaux -> cartes sur mobile ===== */
  .ui-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
  .ui-table th { padding: .75rem .9rem; text-align: left; font-size: .72rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: var(--ui-muted); background: #f8fafc; border-bottom: 1px solid var(--ui-line); }
  .ui-table td { padding: .9rem; border-bottom: 1px solid rgba(148, 163, 184, .2); vertical-align: middle; color: #334155; }
  .ui-table tbody tr:hover { background: #fafcff; }
  .ui-table td.main { font-weight: 700; color: var(--ui-ink); }
  .ui-table td small { display: block; font-weight: 500; color: var(--ui-muted); }
  .ui-table td.actions { white-space: nowrap; }
  .ui-table td.actions form { display: inline; margin-left: .6rem; }
  @media (max-width: 719px) {
    .ui-table thead { display: none; }
    .ui-table, .ui-table tbody, .ui-table tr, .ui-table td { display: block; width: 100%; }
    .ui-table tr { margin-bottom: .8rem; border: 1px solid var(--ui-line); border-radius: .9rem; background: #fff; overflow: hidden; }
    .ui-table td { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: .65rem .9rem; border-bottom: 1px dashed rgba(148, 163, 184, .3); text-align: right; }
    .ui-table td:last-child { border-bottom: 0; }
    .ui-table td::before { content: attr(data-label); flex-shrink: 0; font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--ui-muted); text-align: left; }
    .ui-table td.main { display: block; background: #f8fafc; text-align: left; }
    .ui-table td.main::before { display: none; }
    .ui-table td.actions { justify-content: flex-end; }
  }
  .ui-vide { padding: 2rem 1rem; text-align: center; color: var(--ui-muted); font-size: .92rem; }

  /* ===== Actions rapides ===== */
  .ui-actions-grid { display: grid; gap: .9rem; grid-template-columns: minmax(0, 1fr); margin-top: 1.5rem; margin-bottom: 1.5rem; }
  @media (min-width: 720px) { .ui-actions-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .ui-action { display: flex; align-items: center; gap: .9rem; padding: 1rem 1.1rem; border-radius: 1rem; text-decoration: none; border: 1px solid var(--ui-line); background: #fff; color: var(--ui-ink); transition: transform .25s, box-shadow .25s; box-shadow: 0 12px 28px -18px rgba(15, 23, 42, .25); }
  .ui-action:hover { transform: translateY(-3px); box-shadow: 0 22px 40px -18px rgba(15, 23, 42, .35); }
  .ui-action .ui-badge { width: 2.5rem; height: 2.5rem; font-size: .92rem; }
  .ui-action strong { display: block; font-size: .98rem; font-weight: 800; }
  .ui-action span.t { display: block; margin-top: .1rem; font-size: .8rem; color: var(--ui-muted); }
  .ui-action > i.go { margin-left: auto; font-size: .8rem; opacity: .7; color: #94a3b8; transition: transform .2s; }
  .ui-action:hover > i.go { transform: translateX(4px); color: var(--ui-navy); }
  .ui-action.primary { color: #fff; border-color: transparent; background: #16285a; }
  .ui-action.primary span.t { color: #cbd5e1; }
  .ui-action.primary .ui-badge { background: #facc15; color: #16285a; }
  .ui-action.primary > i.go { color: #fde047; }

  /* ===== Statistiques de l'éditeur ===== */
  .ui-mini { display: grid; gap: .75rem; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 1.1rem; padding-top: 1.1rem; border-top: 1px solid rgba(148, 163, 184, .25); }
  @media (max-width: 479px) { .ui-mini { grid-template-columns: minmax(0, 1fr); } }
  .ui-mini > div { padding: .75rem .9rem; border-radius: .9rem; background: #f8fafc; border: 1px solid var(--ui-line); }
  .ui-mini span { display: block; font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--ui-muted); }
  .ui-mini strong { display: block; margin-top: .15rem; font-size: 1.15rem; font-weight: 800; color: var(--ui-ink); overflow-wrap: anywhere; }
  .ui-progress { height: .45rem; margin-top: .5rem; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
  .ui-progress > span { display: block; height: 100%; border-radius: inherit; background: #10b981; }

  /* ===== Graphiques ===== */
  .ui-charts { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 900px) { .ui-charts.two { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; } }
  .ui-charts .ui-card { margin-bottom: 0; }
  .ui-canvas { position: relative; width: 100%; height: 14rem; }
  @media (min-width: 640px) { .ui-canvas { height: 16rem; } }
  .ui-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; text-align: center; }
  .ui-center strong { font-size: 1.9rem; font-weight: 800; line-height: 1; color: var(--ui-ink); }
  .ui-center span { margin-top: .25rem; font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--ui-muted); }
  .ui-legend { list-style: none; margin: .9rem 0 0; padding: 0; display: grid; gap: .45rem; }
  .ui-legend li { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-size: .82rem; color: #334155; }
  .ui-legend li > span:first-child { display: flex; align-items: center; gap: .5rem; min-width: 0; }
  .ui-legend i { width: .7rem; height: .7rem; border-radius: 50%; flex-shrink: 0; }
  .ui-legend b { white-space: nowrap; font-weight: 800; color: var(--ui-ink); }

  /* ===== Apparition ===== */
  .ui-reveal { opacity: 0; transform: translateY(14px); animation: uiUp .8s cubic-bezier(.22, 1, .36, 1) forwards; animation-delay: calc(var(--i, 0) * 80ms); }
  @keyframes uiUp { 0% { opacity: 0; transform: translateY(28px) scale(.985); } 55% { opacity: 1; transform: translateY(-6px) scale(1); } 100% { opacity: 1; transform: none; } }
  @media (prefers-reduced-motion: reduce) {
    .ui-reveal { opacity: 1; transform: none; animation: none; }
    .ui-btn, .ui-card.lift, .ui-check-body, .ui-action, .ui-stats > * { transition: none; }
  }

  /* =====================================================================
     V2 — Design system global (chargé par head.php, aucune recompilation Tailwind)
     ===================================================================== */
  :root { --ui-ring: 0 0 0 4px rgba(250, 204, 21, .28); --ui-glass: rgba(255, 255, 255, .74); }
  html { scroll-behavior: smooth; }
  html:not(.js) [data-reveal] { opacity: 1; transform: none; }
  ::selection { background: rgba(250, 204, 21, .45); color: #0f1d3a; }

  /* ===== Fond ambiant ===== */
  body.app-body { background: #eef2f9; min-height: 100vh; }

  /* ===== Menu latéral ===== */
  .app-side { background-color: #16294f; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='44' height='44'%3E%3Cpath d='M44 0H0V44' fill='none' stroke='white' stroke-opacity='.07' stroke-width='1'/%3E%3C/svg%3E"); background-size: 44px 44px; border-right: 1px solid rgba(255, 255, 255, .06);
    box-shadow: 20px 0 50px -30px rgba(10, 20, 40, .45); transition: transform .2s ease, width .25s ease; }
  .app-side > * { position: relative; z-index: 1; }
  .app-brand { display: flex; align-items: center; gap: .85rem; padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, .08); text-decoration: none; }
  .app-brand img { width: 2.6rem; height: 2.6rem; filter: drop-shadow(0 0 10px rgba(250, 204, 21, .28)); transition: transform .4s cubic-bezier(.2, .9, .3, 1.4); }
  .app-brand:hover img { transform: rotate(-8deg) scale(1.08); }
  .app-brand-text strong { display: block; font-size: 1rem; font-weight: 800; color: #fff; line-height: 1.15; }
  .app-brand-text span { display: block; margin-top: .15rem; font-size: .72rem; font-weight: 600; color: #eecb54; }
  .app-sec { padding: 1.4rem 1.5rem .5rem; font-size: .68rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #86a1cf; }
  .app-sub { padding: .9rem .9rem .3rem; list-style: none; font-size: .68rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #5a7bb8; }
  .app-link { position: relative; overflow: hidden; display: flex; align-items: center; gap: .8rem; padding: .5rem .65rem; border-radius: .9rem; font-size: .9rem; font-weight: 600; color: #d9e2f1; text-decoration: none; transition: background .2s, color .2s, transform .2s; }
  .app-link:hover { background: rgba(255, 255, 255, .09); color: #fff; transform: translateX(3px); }
  .app-ico { width: 1.95rem; height: 1.95rem; display: grid; place-items: center; flex-shrink: 0; border-radius: .65rem; font-size: .8rem; background: rgba(255, 255, 255, .05); transition: background .2s, color .2s; }
  .app-ico i { opacity: .7; transition: opacity .2s; }
  .app-link:hover .app-ico i, .app-link[aria-current="page"] .app-ico i { opacity: 1; }
  .app-link:hover .app-ico { background: rgba(250, 204, 21, .12); color: #fde047; }
  .app-label { flex: 1; min-width: 0; }
  .app-link[aria-current="page"] { color: #0f1d3a; background: rgba(245, 197, 24, .86); box-shadow: 0 10px 22px -12px rgba(250, 204, 21, .45); transform: none; }
  .app-link[aria-current="page"] .app-ico { background: rgba(15, 29, 58, .12); color: #0f1d3a; }
  .app-link.is-off { cursor: not-allowed; color: #5a7bb8; }
  .app-link.is-off:hover { background: none; transform: none; color: #5a7bb8; }
  .app-pill { padding: .15rem .45rem; border-radius: 6px; font-size: .62rem; font-weight: 800; background: rgba(255, 255, 255, .09); color: #86a1cf; }
  .app-collapse { display: none; margin: .5rem .75rem 1rem; padding: .6rem; border: 0; border-radius: .8rem; align-items: center; justify-content: center; gap: .6rem; font: inherit; font-size: .8rem; font-weight: 700; color: #b3c5e3; background: rgba(255, 255, 255, .06); cursor: pointer; transition: background .2s, color .2s; }
  .app-collapse:hover { background: rgba(255, 255, 255, .12); color: #fff; }
  .app-collapse i { transition: transform .25s; }
  @media (min-width: 1024px) {
    .app-collapse { display: flex; }
    html.side-collapsed .app-side { width: 5.4rem; }
    html.side-collapsed .app-label, html.side-collapsed .app-brand-text, html.side-collapsed .app-sec, html.side-collapsed .app-sub, html.side-collapsed .app-pill, html.side-collapsed .app-collapse span { display: none; }
    html.side-collapsed .app-link { justify-content: center; padding: .45rem; }
    html.side-collapsed .app-brand { justify-content: center; padding-left: 0; padding-right: 0; }
    html.side-collapsed .app-collapse i { transform: rotate(180deg); }
  }

  /* ===== Barre supérieure ===== */
  .app-bar { background: var(--ui-glass); -webkit-backdrop-filter: saturate(1.6) blur(14px); backdrop-filter: saturate(1.6) blur(14px); border-bottom: 1px solid rgba(148, 163, 184, .25); box-shadow: 0 8px 30px -22px rgba(15, 23, 42, .4); }
  .app-progress { position: absolute; left: 0; right: 0; bottom: -1px; height: 2px; transform-origin: 0 50%; transform: scaleX(0); background: #facc15; pointer-events: none; }
  .app-title { margin: 0; font-size: 1.05rem; font-weight: 800; color: #0f1d3a; }
  .app-iconbtn { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-width: 2.6rem; height: 2.6rem; padding: 0 .75rem; border: 1px solid transparent; border-radius: .85rem; background: transparent; font: inherit; font-size: .85rem; font-weight: 700; color: #16294f; cursor: pointer; text-decoration: none; transition: background .2s, border-color .2s, transform .2s; }
  .app-iconbtn > i { font-size: .95rem; opacity: .8; }
  .app-iconbtn:hover > i { opacity: 1; }
  .app-iconbtn:hover { background: #fff; border-color: rgba(148, 163, 184, .4); transform: translateY(-1px); }
  .app-search { gap: .6rem; padding: 0 .55rem 0 .85rem; color: #64748b; background: rgba(241, 245, 249, .85); border-color: rgba(148, 163, 184, .35); }
  .app-search span { display: none; }
  .app-search kbd { display: none; }
  @media (min-width: 768px) { .app-search { min-width: 14rem; justify-content: flex-start; } .app-search span { display: inline; flex: 1; text-align: left; font-weight: 600; } .app-search kbd { display: inline-block; } }
  kbd.ui-kbd, .app-search kbd { padding: .15rem .45rem; border-radius: .45rem; font: inherit; font-size: .68rem; font-weight: 800; color: #475569; background: #fff; border: 1px solid #cbd5e1; box-shadow: 0 1px 0 #cbd5e1; }
  .app-badge { position: absolute; right: -2px; top: -2px; min-width: 1.15rem; padding: 0 .3rem; border-radius: 999px; font-size: .68rem; font-weight: 800; line-height: 1.15rem; text-align: center; color: #0f1d3a; background: #facc15; box-shadow: 0 0 0 2px #fff, 0 6px 14px -4px rgba(245, 158, 11, .45); animation: uiPulse 2.4s infinite; }
  .app-avatar { width: 2.4rem; height: 2.4rem; display: grid; place-items: center; border-radius: 50%; font-size: .9rem; font-weight: 800; color: #fde047; background: #16294f; box-shadow: 0 0 0 2px #fff, 0 0 0 4px rgba(250, 204, 21, .32), 0 8px 18px -8px rgba(22, 41, 79, .5); }
  .app-pop { border: 1px solid rgba(148, 163, 184, .3); border-radius: 1rem; background: #fff; box-shadow: 0 24px 50px -18px rgba(15, 23, 42, .4); animation: uiPop .18s ease; transform-origin: top right; }
  .app-pop a, .app-pop button { transition: background .15s, transform .15s; }
  .app-pop a:hover { transform: translateX(2px); }
  /* Entrée flottante : chaque bloc de la page monte en douceur, l'un après l'autre */
  .app-wrap > :not([data-reveal]):not(.ui-reveal):not(.dx-reveal):not(.dp):not(.ui-flash) { animation: uiUp .8s cubic-bezier(.22, 1, .36, 1) both; }
  .app-wrap > :nth-child(2) { animation-delay: 60ms; } .app-wrap > :nth-child(3) { animation-delay: 120ms; } .app-wrap > :nth-child(4) { animation-delay: 180ms; }
  .app-foot { background: transparent; border-top: 1px solid rgba(148, 163, 184, .25); }

  /* ===== Fenêtres (confirmation, recherche) ===== */
  dialog.app-dialog { border: 0; border-radius: 1.4rem; background: #fff; box-shadow: 0 40px 80px -20px rgba(10, 20, 40, .55); color: #0f172a; }
  dialog.app-dialog::backdrop { background: rgba(10, 20, 40, .55); -webkit-backdrop-filter: blur(5px); backdrop-filter: blur(5px); }
  dialog.app-dialog[open] { animation: uiPop .22s cubic-bezier(.2, .9, .3, 1.2); }
  .cmdk { width: min(94vw, 34rem); margin-top: 12vh; overflow: hidden; }
  .cmdk-field { display: flex; align-items: center; gap: .75rem; padding: 1rem 1.15rem; border-bottom: 1px solid rgba(148, 163, 184, .3); color: #64748b; }
  .cmdk-field input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font: inherit; font-size: 1rem; color: #0f172a; }
  .cmdk-list { margin: 0; padding: .5rem; list-style: none; max-height: 52vh; overflow-y: auto; }
  .cmdk-item { display: flex; align-items: center; gap: .8rem; padding: .65rem .75rem; border-radius: .8rem; font-size: .92rem; font-weight: 600; color: #0f1d3a; text-decoration: none; cursor: pointer; }
  .cmdk-item .app-ico { background: #eef2f9; color: #2b4880; }
  .cmdk-item .app-ico i { opacity: .85; }
  .cmdk-item.is-on { background: #fffbeb; }
  .cmdk-item.is-on .app-ico { background: #facc15; color: #0f1d3a; }
  .cmdk-item small { margin-left: auto; font-size: .7rem; font-weight: 700; color: #94a3b8; }
  .cmdk-none { padding: 1.6rem 1rem; text-align: center; font-size: .88rem; color: #64748b; }
  .cmdk-foot { display: flex; flex-wrap: wrap; gap: .9rem; padding: .65rem 1rem; border-top: 1px solid rgba(148, 163, 184, .3); background: #f8fafc; font-size: .72rem; color: #64748b; }

  /* ===== Messages flash ===== */
  .ui-flash { position: relative; overflow: hidden; display: flex; align-items: flex-start; gap: .8rem; margin-bottom: 1rem; padding: .85rem 1rem; border-radius: 1rem; font-size: .9rem; line-height: 1.5; background: #fff; border: 1px solid var(--ui-line); box-shadow: 0 14px 30px -20px rgba(15, 23, 42, .4); animation: uiDrop .45s cubic-bezier(.2, .9, .3, 1.2) both; transition: opacity .35s, transform .35s; }
  .ui-flash.is-leaving { opacity: 0; transform: translateY(-8px); }
  .ui-flash > i.ic { flex-shrink: 0; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: .65rem; font-size: .9rem; }
  .ui-flash p { flex: 1; margin: .3rem 0 0; min-width: 0; }
  .ui-flash button { flex-shrink: 0; width: 2rem; height: 2rem; border: 0; border-radius: .6rem; background: transparent; color: inherit; opacity: .55; cursor: pointer; transition: opacity .2s, background .2s; }
  .ui-flash button:hover { opacity: 1; background: rgba(15, 23, 42, .06); }
  .ui-flash::after { content: ""; position: absolute; left: 0; bottom: 0; height: 3px; width: 100%; transform-origin: 0 50%; background: currentColor; opacity: .35; animation: uiCountdown 7s linear forwards; }
  .ui-flash[data-flash="error"]::after, .ui-flash[data-flash="warning"]::after { display: none; }
  .ui-flash[data-flash="success"] { color: #047857; background: #ecfdf5; border-color: #a7f3d0; }
  .ui-flash[data-flash="success"] > i.ic { background: #d1fae5; }
  .ui-flash[data-flash="error"] { color: #9f1239; background: #fff1f2; border-color: #fecdd3; }
  .ui-flash[data-flash="error"] > i.ic { background: #ffe4e6; }
  .ui-flash[data-flash="warning"] { color: #92400e; background: #fffbeb; border-color: #fde68a; }
  .ui-flash[data-flash="warning"] > i.ic { background: #fef3c7; }
  .ui-flash[data-flash="info"] { color: #1e3a8a; background: #eff6ff; border-color: #bfdbfe; }
  .ui-flash[data-flash="info"] > i.ic { background: #dbeafe; }
  .ui-flash p, .ui-flash strong { color: #0f172a; }

  /* ===== Texte doré (uni) ===== */
  .ui-shine-text { color: #facc15; }
  .ui-hero h2 .em { color: #fde047; }
  .ui-hero { background: #16285a; box-shadow: 0 30px 60px -34px rgba(15, 29, 58, .75); }
  .ui-hero-row { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; }
  .ui-hero-clock { padding: .6rem 1rem; border-radius: 1rem; text-align: right; background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .18); -webkit-backdrop-filter: blur(8px); backdrop-filter: blur(8px); }
  .ui-hero-clock strong { display: block; font-size: 1.5rem; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
  .ui-hero-clock span { font-size: .72rem; font-weight: 700; color: #fde047; letter-spacing: .04em; text-transform: uppercase; }
  .ui-btn { position: relative; overflow: hidden; }
  .ui-btn:focus-visible, .ui-action:focus-visible, .ui-stat:focus-visible, .app-link:focus-visible, .ui-chipbtn:focus-visible, .ui-icobtn:focus-visible { outline: 3px solid rgba(250, 204, 21, .75); outline-offset: 2px; }
  .ui-btn .rip { position: absolute; border-radius: 50%; transform: scale(0); background: rgba(255, 255, 255, .45); animation: uiRipple .6s ease-out forwards; pointer-events: none; }
  .ui-btn.is-loading { pointer-events: none; opacity: .85; }
  .ui-btn.is-loading i { animation: uiSpin .8s linear infinite; }
  [data-reveal] { opacity: 0; transform: translateY(14px); }
  [data-reveal].is-in { opacity: 1; transform: none; animation: uiReveal .8s cubic-bezier(.22, 1, .36, 1) backwards; animation-delay: calc(var(--i, 0) * 60ms); }

  /* ===== Tuiles de statistiques ===== */
  .ui-stat { position: relative; overflow: hidden; display: flex; align-items: center; gap: 1rem; min-width: 0; padding: 1.15rem 1.2rem; border-radius: 1.1rem; color: inherit; text-decoration: none; background: #fff; border: 1px solid var(--ui-line); box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 14px 30px -20px rgba(15, 23, 42, .3); transition: transform .25s, box-shadow .25s, border-color .25s; }
  .ui-stat { border-left: 4px solid var(--ui-navy); }
  .ui-stat.green { border-left-color: var(--ui-green); } .ui-stat.gold { border-left-color: var(--ui-gold); } .ui-stat.rose { border-left-color: var(--ui-rose); }
  .ui-stat:hover { transform: translateY(-4px); border-top-color: rgba(224, 168, 0, .55); border-right-color: rgba(224, 168, 0, .55); border-bottom-color: rgba(224, 168, 0, .55); box-shadow: 0 22px 40px -20px rgba(15, 23, 42, .4); }
  .ui-stat-body { min-width: 0; }
  .ui-stat-label { display: block; font-size: .78rem; font-weight: 700; line-height: 1.3; color: var(--ui-muted); }
  .ui-stat-value { display: block; margin-top: .15rem; font-size: 1.9rem; font-weight: 800; line-height: 1.1; color: var(--ui-ink); font-variant-numeric: tabular-nums; }
  .ui-stat-text { display: block; margin-top: .2rem; font-size: 1.02rem; font-weight: 800; line-height: 1.25; color: var(--ui-ink); }
  .ui-grid-stats { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); margin-bottom: 1.25rem; }
  @media (min-width: 560px) { .ui-grid-stats.c2, .ui-grid-stats.c3 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (min-width: 900px) { .ui-grid-stats.c3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  @media (min-width: 1100px) { .ui-grid-stats.c4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
  @media (min-width: 640px) and (max-width: 1099px) { .ui-grid-stats.c4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

  /* ===== Barre d'outils, recherche, puces de filtre ===== */
  .ui-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: 1rem; }
  .ui-search { position: relative; flex: 1 1 15rem; min-width: 0; }
  .ui-search > i { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
  .ui-search input { display: block; width: 100%; padding: .72rem 2.4rem .72rem 2.5rem; border: 1px solid #cbd5e1; border-radius: .9rem; background: rgba(255, 255, 255, .95); font: inherit; font-size: 1rem; color: #0f172a; transition: border-color .2s, box-shadow .2s; }
  .ui-search input:focus { outline: none; border-color: #e0a800; box-shadow: var(--ui-ring); }
  .ui-search button { position: absolute; right: .4rem; top: 50%; transform: translateY(-50%); width: 2rem; height: 2rem; border: 0; border-radius: .6rem; background: transparent; color: #94a3b8; cursor: pointer; }
  .ui-search button:hover { background: #f1f5f9; color: #475569; }
  .ui-chips-bar { display: flex; flex-wrap: wrap; gap: .45rem; }
  .ui-chipbtn { padding: .45rem .9rem; border: 1px solid #cbd5e1; border-radius: 999px; background: #fff; font: inherit; font-size: .8rem; font-weight: 700; color: #334155; cursor: pointer; transition: all .2s; }
  .ui-chipbtn:hover { border-color: #e0a800; transform: translateY(-1px); }
  .ui-chipbtn.is-on { color: #0f1d3a; border-color: transparent; background: #f5c518; box-shadow: 0 10px 20px -12px rgba(224, 168, 0, .9); }
  .ui-count { font-size: .8rem; font-weight: 700; color: var(--ui-muted); }
  @media (max-width: 639px) { .ui-chips-bar { flex-wrap: nowrap; overflow-x: auto; margin: 0 -.25rem; padding: .15rem .25rem .4rem; scrollbar-width: none; } .ui-chips-bar::-webkit-scrollbar { display: none; } .ui-chipbtn { flex-shrink: 0; } }

  /* ===== Cartes de table ===== */
  .ui-card.flush { padding: 0; }
  .ui-card.flush > .ui-card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--ui-line); }
  .ui-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .ui-table tbody tr { transition: background .15s; }
  .ui-table thead th { position: sticky; top: 0; z-index: 1; }
  .ui-table td.num, .ui-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
  .ui-table tr.is-hidden { display: none; }
  .ui-table tr.is-today { background: rgba(250, 204, 21, .16); }
  .ui-table tr.is-today td:first-child { box-shadow: inset 3px 0 0 #facc15; }
  .ui-code { display: inline-block; padding: .2rem .55rem; border-radius: .5rem; font-size: .78rem; font-weight: 800; letter-spacing: .02em; color: #1f3666; background: #eef2f9; }
  .ui-icobtn { display: inline-flex; align-items: center; gap: .4rem; padding: .4rem .7rem; border: 0; border-radius: .65rem; background: transparent; font: inherit; font-size: .78rem; font-weight: 800; text-decoration: none; cursor: pointer; transition: background .15s, transform .15s; color: #2b4880; }
  .ui-icobtn:hover { background: #eef2f9; transform: translateY(-1px); }
  .ui-icobtn.rose { color: #be123c; } .ui-icobtn.rose:hover { background: #fff1f2; }
  .ui-icobtn.green { color: #047857; } .ui-icobtn.green:hover { background: #ecfdf5; }
  .ui-icobtn.gold { color: #a77616; } .ui-icobtn.gold:hover { background: #fffbeb; }
  .ui-pill.navy { background: #e1e8f5; color: #1f3666; }
  .ui-pill.gold { background: #fef3c7; color: #a77616; }
  .ui-pill.green { background: #d1fae5; color: #047857; }
  .ui-pill.rose { background: #ffe4e6; color: #be123c; }
  .ui-pill.slate { background: #e2e8f0; color: #475569; }
  .ui-pills { display: flex; flex-wrap: wrap; gap: .3rem; }
  .ui-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .9rem 1.25rem; border-top: 1px solid var(--ui-line); font-size: .85rem; color: var(--ui-muted); }
  .ui-pager ul { display: flex; align-items: center; gap: .3rem; margin: 0; padding: 0; list-style: none; }
  .ui-pager a { display: grid; place-items: center; min-width: 2.2rem; height: 2.2rem; padding: 0 .5rem; border-radius: .7rem; font-weight: 800; color: #2b4880; text-decoration: none; transition: background .15s; }
  .ui-pager a:hover { background: #eef2f9; }
  .ui-pager a[aria-current="page"] { color: #fff; background: #16285a; box-shadow: 0 8px 16px -8px rgba(22, 40, 90, .8); }

  /* ===== États vides ===== */
  .ui-void { display: grid; justify-items: center; gap: .35rem; padding: 3rem 1.25rem; text-align: center; color: var(--ui-muted); font-size: .92rem; }
  .ui-void .ic { width: 3.6rem; height: 3.6rem; display: grid; place-items: center; margin-bottom: .5rem; border-radius: 1.1rem; font-size: 1.25rem; opacity: .85; color: #3a5c9c; background: #eef2f9; box-shadow: inset 0 0 0 1px rgba(148, 163, 184, .35), 0 14px 26px -16px rgba(22, 40, 90, .5); animation: uiFloatY 4s ease-in-out infinite; }
  .ui-void strong { font-size: 1rem; color: var(--ui-ink); }
  .ui-void[hidden] { display: none; }

  /* ===== Cartes de cours / séance ===== */
  .ui-cards { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 640px) { .ui-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (min-width: 1100px) { .ui-cards { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .ui-course { position: relative; overflow: hidden; display: flex; flex-direction: column; gap: .75rem; min-width: 0; padding: 1.15rem; border-radius: 1.1rem; background: #fff; border: 1px solid var(--ui-line); box-shadow: 0 14px 30px -22px rgba(15, 23, 42, .35); transition: transform .25s, box-shadow .25s; }
  .ui-course:hover { transform: translateY(-4px); box-shadow: 0 24px 40px -22px rgba(15, 23, 42, .45); }
  .ui-course::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: #16285a; }
  .ui-course h3 { margin: 0; font-size: 1rem; font-weight: 800; line-height: 1.3; color: var(--ui-ink); overflow-wrap: anywhere; }
  .ui-course .meta { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: auto; }
  .ui-course .vol { display: flex; align-items: center; justify-content: space-between; gap: .75rem; font-size: .78rem; font-weight: 700; color: var(--ui-muted); }
  .ui-course .vol b { font-size: 1.15rem; color: var(--ui-ink); }
  .ui-course.is-hidden { display: none; }

  /* ===== Prochaine séance ===== */
  .ui-next { position: relative; overflow: hidden; isolation: isolate; display: flex; flex-wrap: wrap; align-items: center; gap: 1rem 1.5rem; margin-bottom: 1.25rem; padding: 1.15rem 1.35rem; border-radius: 1.2rem; color: #0f1d3a; background: #fdefb5; box-shadow: 0 24px 44px -26px rgba(224, 168, 0, .5); }
  .ui-next .k { font-size: .7rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #845815; }
  .ui-next h3 { margin: .15rem 0 0; font-size: 1.15rem; font-weight: 800; line-height: 1.25; }
  .ui-next .when { margin-left: auto; text-align: right; font-weight: 800; font-variant-numeric: tabular-nums; }
  .ui-next .when small { display: block; font-size: .75rem; font-weight: 700; color: #845815; }
  @media (max-width: 559px) { .ui-next .when { margin-left: 0; text-align: left; } }

  /* ===== Notifications ===== */
  .ui-tabs { display: inline-flex; flex-wrap: wrap; gap: .25rem; padding: .3rem; border-radius: 1rem; background: rgba(255, 255, 255, .85); border: 1px solid var(--ui-line); box-shadow: 0 10px 24px -18px rgba(15, 23, 42, .4); }
  .ui-tabs a { padding: .5rem 1rem; border-radius: .75rem; font-size: .85rem; font-weight: 800; color: #2b4880; text-decoration: none; transition: background .2s; }
  .ui-tabs a:hover { background: #eef2f9; }
  .ui-tabs a[aria-current="page"] { color: #fff; background: #16285a; box-shadow: 0 10px 20px -12px rgba(22, 40, 90, .9); }
  .ui-feed { display: grid; gap: .8rem; margin: 0; padding: 0; list-style: none; }
  .ui-notif { position: relative; overflow: hidden; display: flex; align-items: flex-start; gap: 1rem; padding: 1rem 1.1rem; border-radius: 1.1rem; background: #fff; border: 1px solid var(--ui-line); box-shadow: 0 12px 26px -20px rgba(15, 23, 42, .35); transition: transform .2s, box-shadow .2s; }
  .ui-notif:hover { transform: translateY(-2px); }
  .ui-notif.unread { border-color: #f5e08f; background: #fffdf3; }
  .ui-notif.unread::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: #facc15; }
  .ui-notif .ic { flex-shrink: 0; width: 2.5rem; height: 2.5rem; display: grid; place-items: center; border-radius: .85rem; font-size: .88rem; opacity: .9; }
  .ui-notif .ic.green { background: #d1fae5; color: #047857; }
  .ui-notif .ic.gold { background: #fef3c7; color: #a77616; }
  .ui-notif .ic.navy { background: #e1e8f5; color: #1f3666; }
  .ui-notif .ic.slate { background: #e2e8f0; color: #475569; }
  .ui-notif-body { flex: 1; min-width: 0; }
  .ui-notif h3, .ui-notif .ttl { margin: 0; font-size: .95rem; font-weight: 800; color: var(--ui-ink); }
  .ui-notif p { margin: .3rem 0 0; font-size: .88rem; line-height: 1.5; color: #475569; overflow-wrap: anywhere; }
  .ui-notif time, .ui-notif .when { display: block; margin-top: .4rem; font-size: .75rem; color: #94a3b8; }
  .ui-notif-act { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .4rem; flex-shrink: 0; }
  .ui-notif-act form { margin: 0; }
  .ui-linkbtn { padding: 0; border: 0; background: none; font: inherit; font-weight: 800; color: var(--ui-ink); text-align: left; cursor: pointer; }
  .ui-linkbtn:hover { text-decoration: underline; text-underline-offset: 3px; }
  @media (max-width: 639px) { .ui-notif { flex-wrap: wrap; } .ui-notif-act { width: 100%; justify-content: flex-start; padding-left: 3.8rem; } }
  .ui-sep { margin: 0 .35rem; color: #cbd5e1; }
  .ui-jour { display: flex; align-items: center; gap: .7rem; margin-top: .4rem; font-size: .82rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--ui-muted); }
  .ui-jour::after { content: ""; flex: 1; height: 1px; background: var(--ui-line); }

  /* ===== Contrôles de formulaire génériques (Form::champs, filtres, pages sans classes ui-*) ===== */
  .ui-formwrap :is(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="submit"]):not([type="file"]), select, textarea) { width: 100%; min-width: 0; padding: .72rem .9rem; border: 1px solid #cbd5e1; border-radius: .8rem; background-color: #fff; font: inherit; font-size: 1rem; line-height: 1.4; color: #0f172a; box-shadow: none; transition: border-color .2s, box-shadow .2s; }
  .ui-formwrap select { appearance: none; -webkit-appearance: none; padding-right: 2.4rem; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2364748b'%3E%3Cpath d='M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right .8rem center; background-size: 1.1rem; }
  .ui-formwrap :is(input, select, textarea):focus { outline: none; border-color: #e0a800; box-shadow: var(--ui-ring); }
  .ui-formwrap :is(input, select, textarea)::placeholder { color: #94a3b8; }
  .ui-formwrap label { font-weight: 700; color: #0f1f4d; }
  .ui-formwrap input[type="checkbox"], .ui-formwrap input[type="radio"] { accent-color: #16285a; width: 1.1rem; height: 1.1rem; }
  .ui-formwrap [data-error-for] { font-weight: 600; }
  .ui-formactions { position: sticky; bottom: 0; z-index: 5; display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .75rem; margin: 2rem -1.1rem -1.1rem; padding: 1rem 1.1rem; border-top: 1px solid var(--ui-line); background: var(--ui-glass); -webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); }
  @media (min-width: 640px) { .ui-formactions { margin: 2rem -1.6rem -1.5rem; padding: 1rem 1.6rem; } }
  @media (max-width: 479px) { .ui-formactions .ui-btn { flex: 1 1 100%; } }
  .ui-pwmeter { height: .4rem; margin-top: .5rem; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
  .ui-hint-caps { display: flex; align-items: center; gap: .4rem; margin: .35rem 0 0; font-size: .78rem; font-weight: 700; color: #b45309; }
  .ui-hint-caps[hidden] { display: none; }
  .ui-iconfield { position: relative; }
  .ui-iconfield > i.lead { position: absolute; left: .95rem; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; transition: color .2s; }
  .ui-iconfield:focus-within > i.lead { color: #c9971c; }
  .ui-iconfield .ui-input { padding-left: 2.6rem; }
  .ui-iconfield .eye { position: absolute; right: .35rem; top: 50%; transform: translateY(-50%); width: 2.4rem; height: 2.4rem; border: 0; border-radius: .7rem; background: transparent; color: #94a3b8; cursor: pointer; transition: color .2s, background .2s; }
  .ui-iconfield .eye:hover { color: #16285a; background: #f1f5f9; }
  .ui-iconfield .ui-input.pr { padding-right: 3rem; }

  /* ===== Choix de plage (disponibilités) ===== */
  .ui-seg { display: grid; gap: .6rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 560px) { .ui-seg { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .ui-seg label { position: relative; cursor: pointer; }
  .ui-seg input { position: absolute; opacity: 0; pointer-events: none; }
  .ui-seg .b { display: flex; flex-direction: column; gap: .15rem; padding: .8rem .95rem; border: 1.5px solid #e2e8f0; border-radius: .95rem; background: #fff; transition: all .2s; }
  .ui-seg .b strong { font-size: .92rem; font-weight: 800; color: var(--ui-ink); }
  .ui-seg .b span { font-size: .78rem; color: var(--ui-muted); font-variant-numeric: tabular-nums; }
  .ui-seg label:hover .b { transform: translateY(-1px); border-color: #cbd5e1; }
  .ui-seg input:focus-visible + .b { outline: 3px solid rgba(250, 204, 21, .6); outline-offset: 2px; }
  .ui-seg input:checked + .b { border-color: #e0a800; background: #fffbeb; box-shadow: 0 10px 22px -14px rgba(224, 168, 0, .8); }
  .ui-toggle { display: inline-grid; grid-template-columns: 1fr 1fr; gap: .25rem; padding: .25rem; border-radius: .95rem; background: #e9eef7; }
  .ui-toggle label { position: relative; cursor: pointer; }
  .ui-toggle input { position: absolute; opacity: 0; pointer-events: none; }
  .ui-toggle span { display: block; padding: .6rem 1.1rem; border-radius: .75rem; text-align: center; font-size: .88rem; font-weight: 800; color: #475569; transition: all .2s; white-space: nowrap; }
  .ui-toggle input:checked + span.ok { color: #fff; background: #059669; box-shadow: 0 10px 18px -10px rgba(5, 150, 105, .9); }
  .ui-toggle input:checked + span.no { color: #fff; background: #be123c; box-shadow: 0 10px 18px -10px rgba(190, 18, 60, .9); }
  .ui-toggle input:focus-visible + span { outline: 3px solid rgba(250, 204, 21, .6); outline-offset: 2px; }

  /* ===== Liste de plages / créneaux ===== */
  .ui-rows { margin: 0; padding: 0; list-style: none; }
  .ui-rows > li { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .95rem 1.25rem; border-bottom: 1px solid rgba(148, 163, 184, .22); transition: background .15s; }
  .ui-rows > li:last-child { border-bottom: 0; }
  .ui-rows > li:hover { background: #fafcff; }
  .ui-rows .t { font-weight: 800; color: var(--ui-ink); }
  .ui-rows .s { font-size: .85rem; color: #64748b; }
  .ui-rows form { margin: 0; }

  /* ===== Emploi du temps en grille / agenda ===== */
  .ui-gridtable { width: 100%; min-width: 760px; table-layout: fixed; border-collapse: separate; border-spacing: 0; text-align: center; font-size: .85rem; }
  .ui-gridtable th { padding: .8rem .5rem; font-size: .72rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #475569; background: #f8fafc; border-bottom: 1px solid var(--ui-line); border-right: 1px solid rgba(148, 163, 184, .2); }
  .ui-gridtable th.is-today { color: #0f1d3a; background: #fef3c7; box-shadow: inset 0 -3px 0 #facc15; }
  .ui-gridtable td { padding: .5rem; vertical-align: top; border-bottom: 1px solid rgba(148, 163, 184, .2); border-right: 1px solid rgba(148, 163, 184, .2); }
  .ui-gridtable td.h { width: 11%; padding: .8rem .5rem; white-space: nowrap; font-size: .75rem; font-weight: 800; color: #1f3666; background: #f8fafc; }
  .ui-gridtable td.is-today { background: rgba(254, 243, 199, .3); }
  .ui-slot { --c: #3b4fa0; --bg: #eef2fb; position: relative; margin-bottom: .5rem; padding: .55rem .65rem .55rem .85rem; border-radius: .8rem; background: var(--bg); text-align: left; font-size: .75rem; line-height: 1.4; color: #334155; transition: transform .2s, box-shadow .2s; }
  .ui-slot:last-child { margin-bottom: 0; }
  .ui-slot::before { content: ""; position: absolute; left: 0; top: .5rem; bottom: .5rem; width: 3px; border-radius: 3px; background: var(--c); }
  .ui-slot:hover { transform: translateY(-2px) scale(1.015); box-shadow: 0 14px 24px -14px var(--c); z-index: 1; }
  .ui-slot b { display: block; color: var(--c); font-weight: 800; }
  .ui-slot em { color: #64748b; }
  .ui-slot.c1 { --c: #059669; --bg: #ecfdf5; } .ui-slot.c2 { --c: #b45309; --bg: #fffbeb; } .ui-slot.c3 { --c: #be123c; --bg: #fff1f2; }
  .ui-slot.c4 { --c: #7c3aed; --bg: #f5f3ff; } .ui-slot.c5 { --c: #0e7490; --bg: #ecfeff; }
  .ui-gridhead { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: 1.1rem 1.25rem; border-bottom: 1px solid var(--ui-line); }
  .ui-gridhead h3 { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--ui-ink); }
  .ui-gridhead p { margin: .15rem 0 0; font-size: .78rem; color: var(--ui-muted); }
  .ui-agenda { display: none; padding: .85rem; }
  .ui-agenda h4 { display: flex; align-items: center; gap: .5rem; margin: 1rem 0 .5rem; font-size: .78rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #475569; }
  .ui-agenda h4:first-child { margin-top: 0; }
  .ui-agenda h4.is-today { color: #845815; }
  .ui-agenda h4.is-today::after { content: "Aujourd'hui"; padding: .1rem .5rem; border-radius: 999px; font-size: .62rem; background: #facc15; color: #0f1d3a; letter-spacing: .02em; }
  .ui-agenda .time { display: block; margin-bottom: .15rem; font-size: .72rem; font-weight: 800; color: #475569; font-variant-numeric: tabular-nums; }
  @media (max-width: 719px) { .ui-agenda { display: block; } .ui-gridwrap { display: none; } }
  @media print { .ui-agenda { display: none !important; } .ui-gridwrap { display: block !important; } body.app-body::before { display: none; } .ui-card, .ui-hero { box-shadow: none; } }

  /* ===== Connexion & pages sans menu ===== */
  .auth-wrap { display: grid; min-height: 100vh; }
  @media (min-width: 1024px) { .auth-wrap { grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); } }
  .auth-art { position: relative; isolation: isolate; overflow: hidden; display: none; flex-direction: column; justify-content: space-between; padding: 3.5rem; color: #fff; background: #16294f; }
  @media (min-width: 1024px) { .auth-art { display: flex; } }
  .auth-art h1 { margin: 0; font-size: 2.5rem; font-weight: 800; line-height: 1.12; }
  .auth-points { display: grid; gap: .8rem; margin: 2rem 0 0; padding: 0; list-style: none; }
  .auth-points li { display: flex; align-items: center; gap: .85rem; font-size: .92rem; font-weight: 600; color: #d9e2f1; }
  .auth-points .ic { width: 2.4rem; height: 2.4rem; display: grid; place-items: center; flex-shrink: 0; border-radius: .8rem; color: #fde047; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .16); }
  .auth-mock { position: absolute; right: 2.5rem; bottom: 7.5rem; width: 15rem; display: grid; gap: .55rem; pointer-events: none; }
  .auth-mock div { padding: .7rem .85rem; border-radius: .9rem; font-size: .72rem; font-weight: 700; line-height: 1.35; color: #e9eef7; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .18); -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); box-shadow: 0 18px 30px -18px rgba(0, 0, 0, .6); animation: uiFloatY 6s ease-in-out infinite; }
  .auth-mock div:nth-child(2) { margin-left: 1.5rem; animation-delay: -2s; }
  .auth-mock div:nth-child(3) { margin-left: .5rem; animation-delay: -4s; }
  .auth-mock small { display: block; font-weight: 600; color: #eecb54; }
  @media (max-width: 1279px) { .auth-mock { display: none; } }
  .auth-panel { display: flex; align-items: center; justify-content: center; padding: 3rem 1.25rem; }
  .auth-card { width: 100%; max-width: 28rem; }
  .auth-form { padding: 1.5rem; border-radius: 1.4rem; background: rgba(255, 255, 255, .88); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border: 1px solid rgba(255, 255, 255, .9); box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 30px 60px -30px rgba(15, 29, 58, .45); animation: uiUp .6s cubic-bezier(.2, .7, .2, 1) both; }
  @media (min-width: 640px) { .auth-form { padding: 2rem; } }
  .auth-logo { display: flex; align-items: center; gap: .8rem; margin-bottom: 2rem; }
  .auth-logo img { width: 2.8rem; height: 2.8rem; filter: drop-shadow(0 0 12px rgba(250, 204, 21, .5)); }
  @media (min-width: 1024px) { .auth-logo { display: none; } }
  .ui-center-page { display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 1.5rem; }
  .ui-err-card { position: relative; overflow: hidden; width: 100%; max-width: 30rem; padding: 2.5rem 1.75rem; border-radius: 1.6rem; text-align: center; background: rgba(255, 255, 255, .9); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border: 1px solid rgba(255, 255, 255, .9); box-shadow: 0 30px 60px -30px rgba(15, 29, 58, .5); animation: uiUp .6s cubic-bezier(.2, .7, .2, 1) both; }
  .ui-err-ico { position: relative; display: grid; place-items: center; width: 4.5rem; height: 4.5rem; margin: 0 auto 1.25rem; border-radius: 1.4rem; font-size: 1.8rem; color: #fde047; background: #16294f; box-shadow: 0 20px 34px -16px rgba(22, 41, 79, .8); animation: uiFloatY 4s ease-in-out infinite; }
  .ui-err-code { margin: 0; font-size: 4.2rem; font-weight: 800; line-height: 1; letter-spacing: -.03em; }
  .ui-err-card h1 { margin: .5rem 0 0; font-size: 1.4rem; font-weight: 800; color: var(--ui-ink); }
  .ui-err-card p.d { margin: .6rem 0 0; font-size: .95rem; line-height: 1.55; color: #475569; }
  .ui-err-card .ui-btn { margin-top: 1.5rem; }

  /* ===== Animations ===== */
  @keyframes uiReveal { 0% { opacity: 0; transform: translateY(28px) scale(.985); } 55% { opacity: 1; transform: translateY(-6px) scale(1); } 100% { opacity: 1; transform: none; } }
  @keyframes uiPop { from { opacity: 0; transform: translateY(-6px) scale(.97); } to { opacity: 1; transform: none; } }
  @keyframes uiDrop { from { opacity: 0; transform: translateY(-12px) scale(.98); } to { opacity: 1; transform: none; } }
  @keyframes uiCountdown { to { transform: scaleX(0); } }
  @keyframes uiRipple { to { transform: scale(4); opacity: 0; } }
  @keyframes uiSpin { to { transform: rotate(360deg); } }
  @keyframes uiPulse { 0%, 100% { box-shadow: 0 0 0 2px #fff, 0 0 0 0 rgba(250, 204, 21, .6); } 50% { box-shadow: 0 0 0 2px #fff, 0 0 0 7px rgba(250, 204, 21, 0); } }
  @keyframes uiFloatY { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }

  /* ===== Confort tactile & accessibilité ===== */
  @media (hover: none) { .ui-card.lift:hover, .ui-stat:hover, .ui-course:hover, .ui-action:hover, .ui-notif:hover, .ui-slot:hover { transform: none; } }
  @media (pointer: coarse) { .ui-btn, .ui-chipbtn, .ui-icobtn, .app-iconbtn, .app-link { min-height: 2.75rem; } }
  @media (max-width: 479px) { .ui-hero-clock { text-align: left; width: 100%; } .ui-title { font-size: 1rem; } }
  @media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto; }
    .app-wrap > * { animation: none; }
    [data-reveal], [data-reveal].is-in { opacity: 1; transform: none; animation: none; }
    .ui-shine-text, .ui-hero h2 .em, .app-link[aria-current="page"]::after, .ui-next::after, .ui-void .ic, .ui-err-ico, .auth-art::before, .auth-art::after, .auth-mock div, .app-badge, .ui-flash, .ui-flash::after, .app-main, .auth-form, .ui-err-card { animation: none; }
    .app-side { transition: none; }
  }

  /* ===== Ajustements de structure ===== */
  .app-wrap { width: 100%; max-width: 1400px; margin: 0 auto; }
  @media (min-width: 1024px) { #sidebar-toggle { display: none; } }
  .ui-card.open { overflow: visible; }
  .ui-card.open .ui-formactions { border-radius: 0 0 1.1rem 1.1rem; }
  .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

  /* =====================================================================
     Bascule de thème, éléments communs aux deux thèmes
     ===================================================================== */
  html[data-theme="light"] { color-scheme: light; }
  [data-theme-toggle] .ico-sun { display: none; color: #facc15; }
  [data-theme-toggle] .ico-moon { color: #3a5c9c; }
  [data-theme-toggle] > i { transition: transform .4s cubic-bezier(.22, 1, .36, 1); }
  [data-theme-toggle]:hover > i { transform: rotate(-18deg) scale(1.1); }
  .theme-fab { position: fixed; top: 1rem; right: 1rem; z-index: 60; width: 2.6rem; padding: 0; background: var(--ui-surface); border: 1px solid var(--ui-line); box-shadow: 0 10px 24px -14px rgba(15, 23, 42, .5); }
  html.theme-anim *, html.theme-anim *::before, html.theme-anim *::after { transition: background-color .35s ease, color .35s ease, border-color .35s ease, box-shadow .35s ease !important; }
  .ui-codebox { margin: .4rem 0 0; max-height: 10rem; overflow: auto; padding: .6rem; border-radius: .7rem; background: var(--ui-surface-2); font-size: .7rem; line-height: 1.4; color: #334155; text-align: left; }
  .ui-cred { border-color: #f5e08f; background: #fffbeb; }
  .ui-cred-row { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .7rem .9rem; border: 1px solid #f5e08f; border-radius: .9rem; background: #fff; }
  .ui-cred-val { margin: .1rem 0 0; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 1rem; font-weight: 800; color: #0f1f4d; overflow-wrap: anywhere; }
  .ui-err-code { color: #16285a; }
  @media (prefers-reduced-motion: reduce) { html.theme-anim *, html.theme-anim *::before, html.theme-anim *::after { transition: none !important; } [data-theme-toggle] > i { transition: none; } }

  /* =====================================================================
     THÈME SOMBRE (écran uniquement : l'impression reste claire)
     ===================================================================== */
  @media screen {
  html[data-theme="dark"] {
    color-scheme: dark;
    --ui-ink: #e6edf9; --ui-muted: #9aabc4; --ui-line: rgba(148, 163, 184, .2);
    --ui-surface: #111b30; --ui-surface-2: #16233c; --ui-bg: #0b1324; --ui-field: #0d1628; --ui-edge: #2a3b5a;
    --ui-glass: rgba(11, 19, 36, .8); --ui-ring: 0 0 0 4px rgba(250, 204, 21, .22);
  }
  html[data-theme="dark"] .dp { --ink: #e6edf9; --muted: #9aabc4; --line: rgba(148, 163, 184, .2); --navy: #2b4aa3; }
  html[data-theme="dark"] [data-theme-toggle] .ico-sun { display: inline-block; }
  html[data-theme="dark"] [data-theme-toggle] .ico-moon { display: none; }
  html[data-theme="dark"] body.app-body { background: var(--ui-bg); color: #dbe4f3; }
  html[data-theme="dark"] ::selection { background: rgba(250, 204, 21, .35); color: #fff; }
  html[data-theme="dark"] .theme-fab { box-shadow: 0 10px 24px -14px rgba(0, 0, 0, .8); }

  /* Menu latéral */
  html[data-theme="dark"] .app-side { background-color: #0a1326; border-right-color: rgba(255, 255, 255, .05); box-shadow: 20px 0 50px -30px rgba(0, 0, 0, .7); }
  html[data-theme="dark"] .app-avatar { box-shadow: 0 0 0 2px var(--ui-bg), 0 0 0 4px rgba(250, 204, 21, .32), 0 8px 18px -8px rgba(0, 0, 0, .6); }
  html[data-theme="dark"] .app-badge { box-shadow: 0 0 0 2px var(--ui-bg), 0 6px 14px -4px rgba(245, 158, 11, .45); animation-name: uiPulseDark; }
  @keyframes uiPulseDark { 0%, 100% { box-shadow: 0 0 0 2px #0b1324, 0 0 0 0 rgba(250, 204, 21, .6); } 50% { box-shadow: 0 0 0 2px #0b1324, 0 0 0 7px rgba(250, 204, 21, 0); } }

  /* Barre supérieure, recherche, fenêtres */
  html[data-theme="dark"] .app-title { color: var(--ui-ink); }
  html[data-theme="dark"] .app-iconbtn { color: #e6edf9; }
  html[data-theme="dark"] .app-iconbtn:hover { background: rgba(255, 255, 255, .07); border-color: var(--ui-line); }
  html[data-theme="dark"] .app-search { background: rgba(30, 41, 59, .6); border-color: rgba(148, 163, 184, .25); color: var(--ui-muted); }
  html[data-theme="dark"] :is(kbd.ui-kbd, .app-search kbd) { background: var(--ui-surface-2); color: var(--ui-muted); border-color: var(--ui-edge); box-shadow: none; }
  html[data-theme="dark"] .app-foot { border-top-color: var(--ui-line); }
  html[data-theme="dark"] dialog.app-dialog { color: var(--ui-ink); }
  html[data-theme="dark"] dialog.app-dialog::backdrop { background: rgba(2, 6, 16, .7); }
  html[data-theme="dark"] .cmdk-field { color: var(--ui-muted); }
  html[data-theme="dark"] .cmdk-field input { color: var(--ui-ink); }
  html[data-theme="dark"] .cmdk-item { color: var(--ui-ink); }
  html[data-theme="dark"] .cmdk-item .app-ico { background: var(--ui-surface-2); color: #9cc2ff; }
  html[data-theme="dark"] .cmdk-item.is-on { background: rgba(250, 204, 21, .1); }
  html[data-theme="dark"] .cmdk-item.is-on .app-ico { background: #facc15; color: #0f1d3a; }
  html[data-theme="dark"] :is(.cmdk-none, .cmdk-foot, .cmdk-item small) { color: var(--ui-muted); }

  /* Surfaces */
  html[data-theme="dark"] :is(.ui-card, .ui-course, .ui-notif, .ui-action:not(.primary), .ui-check-body, .ui-seg .b, .ui-btn.ghost, .ui-btn.danger, .ui-chipbtn, .app-pop, dialog.app-dialog, .dx-card, .dp-card, .dp-pers-body, .dp-btn.ghost, .ui-tabs, .ui-codebox-none) { background: var(--ui-surface); border-color: var(--ui-line); }
  html[data-theme="dark"] .ui-stat { background: var(--ui-surface); border-top-color: var(--ui-line); border-right-color: var(--ui-line); border-bottom-color: var(--ui-line); }
  html[data-theme="dark"] .ui-card.danger { border-color: rgba(244, 63, 94, .5); }
  html[data-theme="dark"] .ui-card.ui-cred { background: rgba(250, 204, 21, .07); border-color: rgba(250, 204, 21, .35); }
  html[data-theme="dark"] .ui-cred-row { background: var(--ui-surface); border-color: rgba(250, 204, 21, .3); }
  html[data-theme="dark"] .ui-cred-val { color: var(--ui-ink); }
  html[data-theme="dark"] :is(.ui-block, .ui-table th, .ui-table td.main, .ui-mini > div, .ui-gridtable th, .ui-gridtable td.h, .cmdk-foot, .dp-all, .dp-sum, .dp-table th, .dp-table td.main, .ui-codebox, .ui-void .ic) { background: var(--ui-surface-2); }
  html[data-theme="dark"] :is(.ui-table th, .ui-gridtable th, .ui-gridtable td.h, .dp-table th, .dp-all, .dp-sum, .ui-mini > div, .ui-block) { border-color: var(--ui-line); }
  html[data-theme="dark"] .ui-void .ic { color: #7aa8ff; }
  html[data-theme="dark"] :is(.ui-empty, .dx-empty, .dp-empty) { background: rgba(148, 163, 184, .06); border-color: rgba(148, 163, 184, .3); }
  html[data-theme="dark"] :is(.ui-progress, .ui-pwmeter, .dp-progress) { background: rgba(148, 163, 184, .25); }
  html[data-theme="dark"] .ui-toggle { background: var(--ui-field); }
  html[data-theme="dark"] .ui-table tr { background: var(--ui-surface); }
  html[data-theme="dark"] .dp-table tr { background: var(--ui-surface); }
  html[data-theme="dark"] :is(.ui-table tbody tr:hover, .dp-table tbody tr:hover, .ui-rows > li:hover) { background: rgba(255, 255, 255, .03); }
  html[data-theme="dark"] .ui-gridtable td.is-today { background: rgba(250, 204, 21, .06); }
  html[data-theme="dark"] .ui-gridtable th.is-today { background: rgba(250, 204, 21, .16); color: #fde68a; }
  html[data-theme="dark"] .ui-agenda h4.is-today { color: #fcd34d; }

  /* Champs de formulaire */
  html[data-theme="dark"] :is(.ui-input, .ui-search input, .dp-input, .ui-formwrap input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="submit"]):not([type="file"]), .ui-formwrap select, .ui-formwrap textarea) { background-color: var(--ui-field) !important; color: var(--ui-ink) !important; border-color: var(--ui-edge) !important; }
  html[data-theme="dark"] :is(.ui-input:focus, .ui-search input:focus, .dp-input:focus, .ui-formwrap input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="submit"]):not([type="file"]):focus, .ui-formwrap select:focus, .ui-formwrap textarea:focus) { border-color: #e0a800 !important; }
  html[data-theme="dark"] .ui-input.has-error { border-color: #fb7185 !important; }
  html[data-theme="dark"] :is(.ui-input, .dp-input, .ui-formwrap input, .ui-formwrap textarea)::placeholder { color: #6b7d99; }
  html[data-theme="dark"] :is(.ui-check:hover .ui-check-body, .ui-seg label:hover .b, .dp-pers:hover .dp-pers-body) { border-color: #3b4f73; }
  html[data-theme="dark"] :is(.ui-sr:checked + .ui-check-body, .ui-seg input:checked + .b, .dp-sr:checked + .dp-pers-body) { background: rgba(250, 204, 21, .1); border-color: #e0a800; }
  html[data-theme="dark"] .ui-iconfield .eye:hover { background: rgba(255, 255, 255, .07); color: var(--ui-ink); }
  html[data-theme="dark"] .ui-search button:hover { background: rgba(255, 255, 255, .07); color: var(--ui-ink); }
  html[data-theme="dark"] .ui-err { color: #fb7185; }
  html[data-theme="dark"] .ui-hint-caps { color: #fbbf24; }
  html[data-theme="dark"] .ui-formwrap label { color: var(--ui-ink); }

  /* Textes */
  html[data-theme="dark"] :is(.dx-section-title, .dx-card-title, .dx-center strong, .dx-legend b) { color: var(--ui-ink); }
  html[data-theme="dark"] :is(.dx-card-sub, .dx-center span, .ui-rows .s, .ui-agenda h4, .ui-agenda .time, .ui-gridtable th) { color: var(--ui-muted); }
  html[data-theme="dark"] :is(.ui-table td, .ui-legend li, .dx-legend li, .dp-table td, .ui-slot, .ui-chipbtn, .ui-notif p, .ui-err-card p.d, .ui-toggle span) { color: #c3cfe2; }
  html[data-theme="dark"] .ui-gridtable td.h { color: #9cc2ff; }
  html[data-theme="dark"] :is(.ui-link, .ui-tabs a, .ui-pager a, .ui-icobtn) { color: #9cc2ff; }
  html[data-theme="dark"] .ui-icobtn.rose { color: #fda4af; } html[data-theme="dark"] .ui-icobtn.green { color: #6ee7b7; } html[data-theme="dark"] .ui-icobtn.gold { color: #fcd34d; }
  html[data-theme="dark"] :is(.ui-icobtn:hover, .ui-tabs a:hover, .ui-pager a:hover) { background: rgba(148, 163, 184, .14); }
  html[data-theme="dark"] .ui-icobtn.rose:hover { background: rgba(244, 63, 94, .14); }
  html[data-theme="dark"] .ui-icobtn.green:hover { background: rgba(16, 185, 129, .14); }
  html[data-theme="dark"] .ui-icobtn.gold:hover { background: rgba(250, 204, 21, .12); }
  html[data-theme="dark"] .ui-sep { color: #3b4f73; }
  html[data-theme="dark"] .ui-err-code { color: #fde047; }
  html[data-theme="dark"] .auth-card h2 { color: var(--ui-ink) !important; }

  /* Boutons, badges, onglets actifs : bleu un peu plus clair pour rester lisible */
  html[data-theme="dark"] .ui-btn:not(.gold):not(.green):not(.ghost):not(.danger) { background: #2b4aa3; }
  html[data-theme="dark"] .ui-btn.danger:hover:not(:disabled) { background: rgba(244, 63, 94, .14); }
  html[data-theme="dark"] .ui-badge:not(.gold):not(.green):not(.rose) { background: #2b4aa3; }
  html[data-theme="dark"] .dx-badge:not(.gold):not(.green) { background: #2b4aa3; }
  html[data-theme="dark"] :is(.ui-pager a[aria-current="page"], .ui-tabs a[aria-current="page"]) { background: #2b4aa3; color: #fff; }
  html[data-theme="dark"] .ui-chipbtn.is-on { background: #f5c518; color: #0f1d3a; border-color: transparent; }
  html[data-theme="dark"] .ui-action.primary { border-color: rgba(148, 163, 184, .2); }

  /* Notifications, prochaine séance */
  html[data-theme="dark"] .ui-notif.unread { background: rgba(250, 204, 21, .06); border-color: rgba(250, 204, 21, .35); }
  html[data-theme="dark"] .ui-next { background: rgba(250, 204, 21, .1); color: #fde68a; box-shadow: none; border: 1px solid rgba(250, 204, 21, .3); }
  html[data-theme="dark"] :is(.ui-next .k, .ui-next .when small) { color: #fcd34d; }

  /* Créneaux de la grille */
  html[data-theme="dark"] .ui-slot { --c: #8aa4ff; --bg: rgba(138, 164, 255, .12); }
  html[data-theme="dark"] .ui-slot.c1 { --c: #34d399; --bg: rgba(52, 211, 153, .12); }
  html[data-theme="dark"] .ui-slot.c2 { --c: #fbbf24; --bg: rgba(251, 191, 36, .12); }
  html[data-theme="dark"] .ui-slot.c3 { --c: #fb7185; --bg: rgba(251, 113, 133, .12); }
  html[data-theme="dark"] .ui-slot.c4 { --c: #a78bfa; --bg: rgba(167, 139, 250, .12); }
  html[data-theme="dark"] .ui-slot.c5 { --c: #22d3ee; --bg: rgba(34, 211, 238, .12); }
  html[data-theme="dark"] .ui-slot em { color: var(--ui-muted); }

  /* Pastilles, alertes, messages flash */
  html[data-theme="dark"] :is(.ui-pill.ok, .ui-pill.green, .dp-pill.ok, .ui-notif .ic.green, .ui-alert.ok, .ui-flash[data-flash="success"] > i.ic) { background: rgba(16, 185, 129, .16); color: #6ee7b7; }
  html[data-theme="dark"] :is(.ui-pill.wait, .ui-pill.gold, .dp-pill.wait, .ui-notif .ic.gold, .ui-alert.warn, .ui-note, .dp-pers-warn, .ui-flash[data-flash="warning"] > i.ic) { background: rgba(250, 204, 21, .14); color: #fcd34d; }
  html[data-theme="dark"] :is(.ui-pill.off, .ui-pill.rose, .dp-pill.late, .dp-pill.off, .ui-alert.err, .ui-flash[data-flash="error"] > i.ic) { background: rgba(244, 63, 94, .16); color: #fda4af; }
  html[data-theme="dark"] :is(.ui-alert.info, .dp-note, .ui-pill.navy, .ui-notif .ic.navy, .ui-flash[data-flash="info"] > i.ic, .ui-code, .dp-resultbar .dp-mini) { background: rgba(96, 165, 250, .14); color: #9cc2ff; }
  html[data-theme="dark"] :is(.ui-pill.mute, .ui-pill.slate, .ui-notif .ic.slate, .dp-mini) { background: rgba(148, 163, 184, .16); color: #cbd5e1; }
  html[data-theme="dark"] .ui-alert.ok { border-color: rgba(16, 185, 129, .35); }
  html[data-theme="dark"] .ui-alert.warn { border-color: rgba(250, 204, 21, .35); }
  html[data-theme="dark"] .ui-alert.err { border-color: rgba(244, 63, 94, .4); }
  html[data-theme="dark"] .ui-alert.info, html[data-theme="dark"] .dp-note { border-color: rgba(96, 165, 250, .35); }
  html[data-theme="dark"] .ui-list.err { color: #fda4af; } html[data-theme="dark"] .ui-list.warn { color: #fcd34d; }
  html[data-theme="dark"] .ui-flash { background: var(--ui-surface); border-color: var(--ui-line); }
  html[data-theme="dark"] .ui-flash[data-flash="success"] { background: rgba(16, 185, 129, .12); border-color: rgba(16, 185, 129, .35); color: #6ee7b7; }
  html[data-theme="dark"] .ui-flash[data-flash="error"] { background: rgba(244, 63, 94, .12); border-color: rgba(244, 63, 94, .4); color: #fda4af; }
  html[data-theme="dark"] .ui-flash[data-flash="warning"] { background: rgba(250, 204, 21, .1); border-color: rgba(250, 204, 21, .35); color: #fcd34d; }
  html[data-theme="dark"] .ui-flash[data-flash="info"] { background: rgba(96, 165, 250, .1); border-color: rgba(96, 165, 250, .35); color: #9cc2ff; }
  html[data-theme="dark"] :is(.ui-flash p, .ui-flash strong) { color: var(--ui-ink); }
  html[data-theme="dark"] .ui-flash button:hover { background: rgba(255, 255, 255, .08); }

  /* Connexion et pages d'erreur */
  html[data-theme="dark"] :is(.auth-form, .ui-err-card) { background: rgba(17, 27, 48, .9); border-color: rgba(148, 163, 184, .2); box-shadow: 0 30px 60px -30px rgba(0, 0, 0, .8); }

  /* Utilitaires Tailwind utilisés dans les vues */
  html[data-theme="dark"] :is(.text-slate-800, .text-slate-700) { color: #dbe4f3; }
  html[data-theme="dark"] .text-slate-600 { color: #c3cfe2; }
  html[data-theme="dark"] :is(.text-slate-500, .text-slate-400) { color: #94a3b8; }
  html[data-theme="dark"] :is(.text-navy-900, .text-navy-700, .text-navy-600) { color: #e6edf9; }
  html[data-theme="dark"] .text-navy-500 { color: #93b4ff; }
  html[data-theme="dark"] :is(.text-gold-700, .hover\:text-gold-600:hover) { color: #fcd34d; }
  html[data-theme="dark"] .text-emerald-700 { color: #6ee7b7; }
  html[data-theme="dark"] .text-rose-700 { color: #fda4af; }
  html[data-theme="dark"] .bg-white { background-color: var(--ui-surface); }
  html[data-theme="dark"] :is(.border-slate-200, .border-slate-300) { border-color: var(--ui-line); }
  html[data-theme="dark"] .border-gold-300 { border-color: rgba(250, 204, 21, .4); }
  html[data-theme="dark"] .bg-gold-50 { background-color: rgba(250, 204, 21, .1); }
  html[data-theme="dark"] .bg-emerald-50 { background-color: rgba(16, 185, 129, .12); }
  html[data-theme="dark"] :is(.hover\:bg-navy-50:hover, .hover\:bg-slate-50:hover) { background-color: rgba(148, 163, 184, .12); }
  html[data-theme="dark"] .hover\:bg-rose-50:hover { background-color: rgba(244, 63, 94, .14); }
  }

</style>

<style>
  /* Listes : police agrandie */
  .ui-table { font-size: 1.04rem; }
  .ui-table th { font-size: .85rem; }
  .ui-table .ui-icobtn { font-size: .92rem; }
  .ui-table .ui-pill { font-size: .86rem; }
  /* Notifications : même lisibilité dans tous les espaces */
  .ui-notif h3, .ui-notif .ttl, .ui-linkbtn { font-size: 1.04rem; }
  .ui-notif p { font-size: .97rem; }
</style>