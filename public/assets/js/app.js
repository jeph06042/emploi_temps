(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Menu latéral (mobile)
  const sidebar = $('#sidebar'), overlay = $('#sidebar-overlay');
  const toggleSidebar = (open) => {
    if (!sidebar) return;
    sidebar.classList.toggle('-translate-x-full', !open);
    overlay?.classList.toggle('hidden', !open);
    $('#sidebar-toggle')?.setAttribute('aria-expanded', String(open));
  };
  $('#sidebar-toggle')?.addEventListener('click', () => toggleSidebar(sidebar.classList.contains('-translate-x-full')));
  overlay?.addEventListener('click', () => toggleSidebar(false));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { toggleSidebar(false); closeMenus(); } });

  // Menus déroulants (utilisateur, espaces)
  const closeMenus = () => $$('[data-menu-panel]').forEach((p) => p.classList.add('hidden'));
  $$('[data-menu]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.stopPropagation();
      const panel = $(`[data-menu-panel="${btn.dataset.menu}"]`);
      const wasHidden = panel.classList.contains('hidden');
      closeMenus();
      panel.classList.toggle('hidden', !wasHidden);
      btn.setAttribute('aria-expanded', String(wasHidden));
    });
  });
  document.addEventListener('click', closeMenus);

  // Afficher / masquer un mot de passe
  $$('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.querySelector('i').className = `fa-solid ${show ? 'fa-eye-slash' : 'fa-eye'}`;
      btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });
  });

  // Messages flash : fermeture manuelle, disparition automatique des succès
  $$('[data-flash]').forEach((el) => {
    $('[data-flash-close]', el)?.addEventListener('click', () => el.remove());
    if (el.dataset.flash === 'success') setTimeout(() => el.remove(), 6000);
  });

  // Fenêtre de confirmation pour les opérations sensibles : <form data-confirm="Message">
  const dialog = $('#confirm-dialog');
  if (dialog) {
    let pending = null;
    $$('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        pending = form;
        $('#confirm-message', dialog).textContent = form.dataset.confirm;
        $('#confirm-ok', dialog).textContent = form.dataset.confirmLabel || 'Confirmer';
        dialog.showModal();
      });
    });
    $('#confirm-ok', dialog).addEventListener('click', () => {
      if (pending) { pending.dataset.confirmed = '1'; dialog.close(); pending.requestSubmit(); }
    });
    $('#confirm-cancel', dialog).addEventListener('click', () => { pending = null; dialog.close(); });
  }

  // Validation côté client (le serveur revalide toujours)
  $$('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      let ok = true;
      $$('[required]', form).forEach((field) => {
        if (field.closest('[data-depends].hidden')) return;
        const empty = field.value.trim() === '';
        field.setAttribute('aria-invalid', String(empty));
        field.classList.toggle('border-rose-400', empty);
        $(`[data-error-for="${field.id}"]`, form)?.classList.toggle('hidden', !empty);
        if (empty) ok = false;
      });
      const nouveau = $('#nouveau', form), conf = $('#confirmation', form);
      if (nouveau && conf && nouveau.value !== conf.value) {
        ok = false;
        $('[data-error-for="confirmation"]', form).textContent = 'La confirmation ne correspond pas.';
        $('[data-error-for="confirmation"]', form).classList.remove('hidden');
      }
      if (!ok) { e.preventDefault(); $$('[aria-invalid="true"]', form)[0]?.focus(); }
    });
  });

  // Indicateur de robustesse du nouveau mot de passe
  const meter = $('#pwd-meter');
  $('#nouveau')?.addEventListener('input', (e) => {
    const v = e.target.value;
    const score = [v.length >= 10, /[a-z]/.test(v), /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
    const colors = ['bg-slate-200', 'bg-rose-400', 'bg-rose-400', 'bg-gold-400', 'bg-emerald-400', 'bg-emerald-500'];
    meter.className = `h-1.5 rounded-full transition-all ${colors[score]}`;
    meter.style.width = `${score * 20}%`;
  });

  // Champs conditionnels : <div data-depends="champ" [data-depends-value="v"]>
  const evaluer = (box) => {
    const cible = document.querySelector(`[name="${box.dataset.depends}"]`);
    if (!cible) return;
    const attendu = box.dataset.dependsValue;
    const actif = attendu === undefined ? (cible.type === 'checkbox' ? cible.checked : cible.value !== '') : cible.value === attendu;
    box.classList.toggle('hidden', !actif);
  };
  const boites = $$('[data-depends]');
  boites.forEach((box) => {
    evaluer(box);
    document.querySelector(`[name="${box.dataset.depends}"]`)?.addEventListener('change', () => boites.forEach(evaluer));
  });

  // Copier une valeur dans le presse-papiers
  $$('[data-copy]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        const html = btn.innerHTML;
        btn.textContent = 'Copié';
        setTimeout(() => { btn.innerHTML = html; }, 1500);
      } catch { btn.textContent = 'Copie impossible'; }
    });
  });

  // Impression d'un emploi du temps
  $$('[data-print]').forEach((btn) => btn.addEventListener('click', () => window.print()));

  // Programmation : le créneau type pré-remplit les heures (valeur « 07:30|11:30 »)
  const creneau = $('#f_id_creneau');
  creneau?.addEventListener('change', () => {
    const [debut, fin] = creneau.value.split('|');
    if (debut && fin) { $('#f_heure_debut').value = debut; $('#f_heure_fin').value = fin; }
  });

    // Cloche : compteur de notifications non lues, rafraîchi chaque minute (onglet visible uniquement)
  const cloche = $('#notif-bell'), pastille = $('#notif-badge');
  if (cloche && pastille) {
    let minuteur = null;
    const majCompteur = async () => {
      if (document.hidden) return;
      try {
        const rep = await fetch(cloche.dataset.notifUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (!rep.ok || rep.redirected) { clearInterval(minuteur); return; }   // session expirée : on arrête d'interroger
        const { non_lues: n } = await rep.json();
        pastille.textContent = n > 99 ? '99+' : String(n);
        pastille.classList.toggle('hidden', n === 0);
        cloche.setAttribute('aria-label', `Notifications (${n} non lue(s))`);
      } catch { /* réseau indisponible : on réessaiera */ }
    };
    minuteur = setInterval(majCompteur, 60000);
    document.addEventListener('visibilitychange', majCompteur);
  }
})();



