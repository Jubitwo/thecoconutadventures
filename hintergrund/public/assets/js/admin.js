/* Verwaltung: Menü sortieren, Aktivitäten, Farben, Logo, Link kopieren. */
(() => {
  'use strict';
  const base = document.body.dataset.base;

  const pages = document.getElementById('pages');
  if (pages) {
    const save = async () => {
      const f = document.getElementById('sort');
      f.elements.order.value = [...pages.querySelectorAll('li:not(.fixed)')].map(l => l.dataset.id).join(',');
      try {
        const r = await fetch(location.href, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json' } });
        if (!r.ok) throw new Error();
      } catch { f.submit(); }
    };
    window.Sortable?.create(pages, { handle: '.grip', filter: '.fixed', draggable: 'li:not(.fixed)', animation: 150, onEnd: save });
    pages.addEventListener('click', e => {
      const b = e.target.closest('[data-move]');
      if (!b) return;
      const li = b.closest('li');
      const to = b.dataset.move === '-1' ? li.previousElementSibling : li.nextElementSibling;
      if (!to || to.classList.contains('fixed')) return;
      b.dataset.move === '-1' ? to.before(li) : to.after(li);
      b.focus();
      save();
    });
  }

  document.querySelector('[data-copy]')?.addEventListener('click', async e => {
    const i = e.target.parentElement.querySelector('input');
    i.select();
    try { await navigator.clipboard.writeText(i.value); e.target.textContent = 'Kopiert'; } catch { e.target.textContent = 'Markiert, bitte kopieren'; }
  });

  const d = document.getElementById('design');
  if (!d) return;
  let dirty = false;
  d.addEventListener('input', () => { dirty = true; });
  d.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
  d.querySelectorAll('[data-pal]').forEach(b => b.addEventListener('click', () => {
    const [a, s] = b.dataset.pal.split(',');
    d.elements['s[colors][accent]'].value = a.toLowerCase();
    d.elements['s[colors][sign]'].value = s.toLowerCase();
    dirty = true;
  }));

  const acts = d.querySelector('.acts');
  let n = acts.children.length;
  window.Sortable?.create(acts, { handle: '.grip', animation: 150, onEnd: () => { dirty = true; } });
  d.querySelector('[data-add]').addEventListener('click', () => {
    acts.insertAdjacentHTML('beforeend', document.getElementById('act').innerHTML.replaceAll('__N__', 'n' + n++));
    acts.lastElementChild.querySelector('input:not([type=hidden])').focus();
    dirty = true;
  });
  acts.addEventListener('click', e => { if (e.target.closest('[data-remove]')) { e.target.closest('li').remove(); dirty = true; } });

  const logo = d.querySelector('.logo'), field = d.elements['s[logo]'], mark = logo.querySelector('.mark');
  logo.querySelector('input[type=file]').addEventListener('change', async e => {
    const f = e.target.files[0];
    if (!f) return;
    const fd = new FormData();
    fd.append('kind', 'image'); fd.append('file', f);
    try {
      const r = await fetch(`${base}/api/upload`, { method: 'POST', body: fd, headers: { 'X-CSRF': logo.dataset.csrf } });
      const j = await r.json();
      if (!r.ok) throw new Error(j.error);
      field.value = j.id;
      const img = new Image();
      img.src = j.thumb; img.alt = '';
      mark.replaceChildren(img);
      dirty = true;
    } catch (x) { window.alert(x.message || 'Das Logo ließ sich nicht hochladen.'); }
    e.target.value = '';
  });
  d.querySelector('[data-logo-reset]').addEventListener('click', () => { field.value = ''; mark.textContent = 'Kokosnuss'; dirty = true; });
})();
