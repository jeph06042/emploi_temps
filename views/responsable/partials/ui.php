<?php
/**
 * Styles partagés de l'interface EDT (aucune recompilation Tailwind nécessaire).
 * À inclure en haut d'une vue :  require_once VIEW_PATH . '/partials/ui.php';
 */
?>
<style>
  :root { --ui-navy: #16285a; --ui-gold: #facc15; --ui-green: #10b981; --ui-rose: #f43f5e; --ui-ink: #0f1f4d; --ui-muted: #64748b; --ui-line: rgba(148, 163, 184, .3); }
  body { overflow-x: hidden; }
  [hidden] { display: none !important; }

  /* ===== Bandeau d'en-tête ===== */
  .ui-hero { position: relative; overflow: hidden; isolation: isolate; margin-bottom: 1.5rem; padding: 1.25rem; border-radius: 1.25rem; color: #fff; background: linear-gradient(135deg, #16285a, #1d3573); }
  @media (min-width: 640px) { .ui-hero { padding: 2rem; } }
  .ui-hero::before, .ui-hero::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; pointer-events: none; }
  .ui-hero::before { width: 360px; height: 360px; right: -110px; top: -160px; background: radial-gradient(circle, rgba(250, 204, 21, .42), transparent 65%); animation: uiFloat 9s ease-in-out infinite; }
  .ui-hero::after { width: 300px; height: 300px; left: -120px; bottom: -180px; background: radial-gradient(circle, rgba(99, 102, 241, .45), transparent 65%); animation: uiFloat 11s ease-in-out infinite reverse; }
  .ui-hero-kicker { margin: 0; font-size: .875rem; font-weight: 700; color: #fde047; }
  .ui-hero h2 { margin: .3rem 0 0; font-size: 1.4rem; font-weight: 800; line-height: 1.2; }
  @media (min-width: 640px) { .ui-hero h2 { font-size: 1.7rem; } }
  .ui-hero-text { margin: .6rem 0 0; max-width: 46rem; font-size: .92rem; line-height: 1.5; color: #cbd5e1; }
  .ui-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
  .ui-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .8rem; border-radius: 999px; font-size: .75rem; font-weight: 600; background: rgba(255, 255, 255, .1); border: 1px solid rgba(255, 255, 255, .2); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }

  /* ===== Cartes ===== */
  .ui-card { position: relative; background: #fff; border: 1px solid var(--ui-line); border-radius: 1.1rem; padding: 1.1rem; margin-bottom: 1.25rem; overflow: hidden; min-width: 0; box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 28px -16px rgba(15, 23, 42, .18); }
  .ui-card::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px; background: linear-gradient(90deg, #16285a, #facc15, #10b981); }
  .ui-card.danger { border-color: #fda4af; }
  .ui-card.danger::before { background: linear-gradient(90deg, #be123c, #f43f5e); }
  .ui-card.lift { transition: transform .25s ease, box-shadow .25s ease; }
  .ui-card.lift:hover { transform: translateY(-3px); box-shadow: 0 2px 4px rgba(15, 23, 42, .05), 0 22px 40px -18px rgba(15, 23, 42, .28); }
  @media (min-width: 640px) { .ui-card { padding: 1.5rem 1.6rem; } }
  .ui-head { display: flex; align-items: flex-start; gap: .8rem; margin-bottom: 1.1rem; }
  .ui-head > div { min-width: 0; flex: 1; }
  .ui-badge { flex-shrink: 0; width: 2.5rem; height: 2.5rem; display: grid; place-items: center; border-radius: .85rem; color: #fff; font-size: 1rem; background: linear-gradient(135deg, #16285a, #3b4fa0); box-shadow: 0 8px 16px -8px rgba(22, 40, 90, .7); }
  .ui-badge.gold { background: linear-gradient(135deg, #f59e0b, #facc15); color: #16285a; box-shadow: 0 8px 16px -8px rgba(245, 158, 11, .8); }
  .ui-badge.green { background: linear-gradient(135deg, #059669, #34d399); box-shadow: 0 8px 16px -8px rgba(5, 150, 105, .8); }
  .ui-badge.rose { background: linear-gradient(135deg, #be123c, #fb7185); box-shadow: 0 8px 16px -8px rgba(190, 18, 60, .7); }
  .ui-title { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--ui-ink); line-height: 1.25; }
  .ui-sub { margin: .2rem 0 0; font-size: .85rem; color: var(--ui-muted); line-height: 1.45; }
  .ui-section-title { display: flex; align-items: center; gap: .6rem; margin: 2rem 0 1rem; font-size: 1.05rem; font-weight: 800; color: var(--ui-ink); }
  .ui-section-title::before { content: ""; width: .3rem; height: 1.2rem; border-radius: 4px; background: linear-gradient(180deg, #facc15, #d97706); }
  .ui-section-title::after { content: ""; flex: 1; height: 1px; background: linear-gradient(90deg, rgba(148, 163, 184, .5), transparent); }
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
  .ui-sr:checked + .ui-check-body { border-color: #e0a800; background: linear-gradient(135deg, #fffbeb, #fff); box-shadow: 0 8px 20px -12px rgba(224, 168, 0, .7); }
  .ui-check-txt { flex: 1; min-width: 0; overflow-wrap: anywhere; }
  .ui-tick { flex-shrink: 0; width: 1.45rem; height: 1.45rem; display: grid; place-items: center; border-radius: 50%; border: 2px solid #cbd5e1; color: transparent; font-size: .68rem; transition: all .2s; }
  .ui-sr:checked + .ui-check-body .ui-tick { background: var(--ui-green); border-color: var(--ui-green); color: #fff; transform: scale(1.08); }

  /* ===== Boutons ===== */
  .ui-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; padding: .75rem 1.25rem; border: 1px solid transparent; border-radius: .85rem; font: inherit; font-size: .92rem; font-weight: 800; color: #fff; text-decoration: none; cursor: pointer; line-height: 1.2; background: linear-gradient(135deg, #16285a, #2c4aa3); box-shadow: 0 12px 24px -12px rgba(22, 40, 90, .8); transition: transform .2s, box-shadow .2s, opacity .2s, background .2s; }
  .ui-btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 18px 30px -12px rgba(22, 40, 90, .85); }
  .ui-btn:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
  .ui-btn.gold { background: linear-gradient(135deg, #f59e0b, #facc15); color: #16285a; box-shadow: 0 12px 24px -12px rgba(245, 158, 11, .8); }
  .ui-btn.green { background: linear-gradient(135deg, #059669, #10b981); box-shadow: 0 12px 24px -12px rgba(5, 150, 105, .8); }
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
  .ui-actions-grid { display: grid; gap: .9rem; grid-template-columns: minmax(0, 1fr); margin-top: 1.5rem; }
  @media (min-width: 720px) { .ui-actions-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .ui-action { display: flex; align-items: center; gap: .9rem; padding: 1rem 1.1rem; border-radius: 1rem; text-decoration: none; border: 1px solid var(--ui-line); background: #fff; color: var(--ui-ink); transition: transform .25s, box-shadow .25s; box-shadow: 0 12px 28px -18px rgba(15, 23, 42, .25); }
  .ui-action:hover { transform: translateY(-3px); box-shadow: 0 22px 40px -18px rgba(15, 23, 42, .35); }
  .ui-action .ui-badge { width: 2.8rem; height: 2.8rem; font-size: 1.1rem; }
  .ui-action strong { display: block; font-size: .98rem; font-weight: 800; }
  .ui-action span.t { display: block; margin-top: .1rem; font-size: .8rem; color: var(--ui-muted); }
  .ui-action > i.go { margin-left: auto; color: #94a3b8; transition: transform .2s; }
  .ui-action:hover > i.go { transform: translateX(4px); color: var(--ui-navy); }
  .ui-action.primary { color: #fff; border-color: transparent; background: linear-gradient(135deg, #16285a, #2c4aa3); }
  .ui-action.primary span.t { color: #cbd5e1; }
  .ui-action.primary .ui-badge { background: linear-gradient(135deg, #f59e0b, #facc15); color: #16285a; }
  .ui-action.primary > i.go { color: #fde047; }

  /* ===== Statistiques de l'éditeur ===== */
  .ui-mini { display: grid; gap: .75rem; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 1.1rem; padding-top: 1.1rem; border-top: 1px solid rgba(148, 163, 184, .25); }
  @media (max-width: 479px) { .ui-mini { grid-template-columns: minmax(0, 1fr); } }
  .ui-mini > div { padding: .75rem .9rem; border-radius: .9rem; background: #f8fafc; border: 1px solid var(--ui-line); }
  .ui-mini span { display: block; font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--ui-muted); }
  .ui-mini strong { display: block; margin-top: .15rem; font-size: 1.15rem; font-weight: 800; color: var(--ui-ink); overflow-wrap: anywhere; }
  .ui-progress { height: .45rem; margin-top: .5rem; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
  .ui-progress > span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, #f59e0b, #10b981); }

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
  .ui-reveal { opacity: 0; transform: translateY(14px); animation: uiUp .6s cubic-bezier(.2, .7, .2, 1) forwards; animation-delay: calc(var(--i, 0) * 80ms); }
  @keyframes uiUp { to { opacity: 1; transform: none; } }
  @keyframes uiFloat { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(-18px, 14px); } }
  @media (prefers-reduced-motion: reduce) {
    .ui-reveal { opacity: 1; transform: none; animation: none; }
    .ui-hero::before, .ui-hero::after { animation: none; }
    .ui-btn, .ui-card.lift, .ui-check-body, .ui-action, .ui-stats > * { transition: none; }
  }
</style>
