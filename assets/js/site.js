/* Öffentliche Seiten: Menü, Rückfragen, Bildbetrachter, GPX-Karte. */
(() => {
  'use strict';
  const base = document.body.dataset.base;

  const nav = document.getElementById('nav');
  const navBtn = document.querySelector('.nav-btn');
  const setNav = open => { nav.classList.toggle('open', open); navBtn.setAttribute('aria-expanded', open); };
  navBtn?.addEventListener('click', () => setNav(!nav.classList.contains('open')));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && nav?.classList.contains('open')) { setNav(false); navBtn.focus(); } });

  // Abgelaufene Banner ausblenden, auch wenn die Seite seitdem nicht neu gespeichert wurde.
  const banner = document.querySelector('[data-until]'), n = new Date();
  if (banner && banner.dataset.until < `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, '0')}-${String(n.getDate()).padStart(2, '0')}`) banner.remove();

  /* ---------- Touren filtern ---------- */
  const filter = document.getElementById('filter');
  if (filter) {
    const wrap = document.querySelector('.cards'), all = [...wrap.children], chips = [...document.querySelectorAll('[data-act]')], el = filter.elements;
    const start = new URLSearchParams(location.search);
    let act = chips.some(c => c.dataset.act === start.get('aktivitaet')) ? start.get('aktivitaet') : '';
    for (const k of ['q', 'anspruch', 'jahreszeit', 'sort']) if (start.get(k)) el[k].value = start.get(k);
    el.hund.checked = start.get('hund') === '1';
    const run = push => {
      const q = el.q.value.trim().toLowerCase(), v = { aktivitaet: act, q, anspruch: el.anspruch.value, jahreszeit: el.jahreszeit.value, sort: el.sort.value, hund: el.hund.checked ? '1' : '' };
      const list = all.filter(c => (!act || c.dataset.a === act) && (!v.anspruch || c.dataset.d === v.anspruch) && (!v.jahreszeit || c.dataset.s.split(' ').includes(v.jahreszeit)) && (!v.hund || ['ja', 'bedingt'].includes(c.dataset.h)) && (!q || c.textContent.toLowerCase().includes(q)));
      const by = { kurz: (a, b) => (a.dataset.km || Infinity) - (b.dataset.km || Infinity), hoch: (a, b) => (b.dataset.up || 0) - (a.dataset.up || 0) }[v.sort];
      if (by) list.sort(by);
      wrap.replaceChildren(...list);
      chips.forEach(c => { if (c.dataset.act === act) c.setAttribute('aria-current', 'true'); else c.removeAttribute('aria-current'); });
      document.getElementById('anzahl').textContent = `${list.length} ${list.length === 1 ? 'Tour' : 'Touren'}`;
      document.getElementById('leer').hidden = list.length > 0;
      if (push) { const u = new URLSearchParams(Object.entries(v).filter(x => x[1])).toString(); history.replaceState(null, '', u ? `?${u}` : location.pathname); }
    };
    filter.addEventListener('input', () => run(true));
    filter.addEventListener('submit', e => e.preventDefault());
    chips.forEach(c => c.addEventListener('click', () => { act = c.dataset.act; run(true); }));
    document.getElementById('alle').addEventListener('click', () => { filter.reset(); act = ''; run(true); });
    run(false);
  }

  /* ---------- Bildbetrachter ---------- */
  const icon = p => `<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="${p}"/></svg>`;
  let box, list = [], at = 0, opener;
  const show = i => {
    at = (i + list.length) % list.length;
    const a = list[at], img = box.querySelector('img');
    img.src = a.href;
    img.alt = a.querySelector('img')?.alt || '';
    box.querySelector('p').textContent = a.closest('figure')?.querySelector('figcaption')?.textContent || '';
    box.querySelectorAll('.lb-p,.lb-n').forEach(b => { b.hidden = list.length < 2; });
  };
  const build = () => {
    box = document.createElement('dialog');
    box.className = 'lb';
    box.setAttribute('aria-label', 'Bild groß ansehen');
    box.innerHTML = `<button class="lb-x" aria-label="Schließen">${icon('m5 5 14 14M19 5 5 19')}</button><button class="lb-p" aria-label="Voriges Bild">${icon('m15 4-8 8 8 8')}</button><button class="lb-n" aria-label="Nächstes Bild">${icon('m9 4 8 8-8 8')}</button><img alt=""><p></p>`;
    document.body.append(box);
    box.addEventListener('click', e => { if (e.target === box || e.target.closest('.lb-x')) box.close(); else if (e.target.closest('.lb-p')) show(at - 1); else if (e.target.closest('.lb-n')) show(at + 1); });
    box.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') show(at - 1); if (e.key === 'ArrowRight') show(at + 1); });
    box.addEventListener('close', () => opener?.focus());
    let x0 = null;
    box.addEventListener('touchstart', e => { x0 = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
    box.addEventListener('touchend', e => { if (x0 === null) return; const d = e.changedTouches[0].clientX - x0; if (Math.abs(d) > 60) show(at + (d < 0 ? 1 : -1)); }, { passive: true });
  };
  document.addEventListener('click', e => {
    const a = e.target.closest('a.zoom');
    if (!a || e.metaKey || e.ctrlKey || !window.HTMLDialogElement) return;
    e.preventDefault();
    if (!box) build();
    opener = a;
    list = [...document.querySelectorAll('a.zoom')];
    show(list.indexOf(a));
    box.showModal();
  });

  /* ---------- GPX ---------- */
  const rad = Math.PI / 180;
  const dist = (a, b) => { const h = Math.sin((b[0] - a[0]) * rad / 2) ** 2 + Math.cos(a[0] * rad) * Math.cos(b[0] * rad) * Math.sin((b[1] - a[1]) * rad / 2) ** 2; return 12742000 * Math.asin(Math.min(1, Math.sqrt(h))); };
  const de = (n, d = 0) => n.toLocaleString('de-DE', { minimumFractionDigits: d, maximumFractionDigits: d });
  let leaflet;
  const loadLeaflet = () => leaflet ??= new Promise((ok, no) => {
    const css = document.createElement('link');
    css.rel = 'stylesheet'; css.href = `${base}/assets/vendor/leaflet/leaflet.css`;
    const js = document.createElement('script');
    js.src = `${base}/assets/vendor/leaflet/leaflet.js`;
    js.onload = () => ok(window.L);
    js.onerror = () => { leaflet = null; no(new Error('Leaflet')); };
    document.head.append(css, js);
  });

  document.querySelectorAll('.gpx').forEach(el => {
    const g = JSON.parse(el.dataset.gpx);
    const pts = [];
    let m = 0;
    g.segs.forEach(s => s.forEach((p, i) => { if (i) m += dist(s[i - 1], p); pts.push([p[0], p[1], p[2], m]); }));
    const total = m;
    const map = el.querySelector('.gpx-map');
    const prof = el.querySelector('.profile');
    const read = el.querySelector('.gpx-read');
    let marker = null;

    // Position auf der Strecke bei x Metern, zwischen den Punkten gemittelt.
    const at = x => {
      let lo = 0, hi = pts.length - 1;
      while (hi - lo > 1) { const mid = (lo + hi) >> 1; if (pts[mid][3] <= x) lo = mid; else hi = mid; }
      const a = pts[lo], b = pts[hi], t = b[3] > a[3] ? Math.max(0, Math.min(1, (x - a[3]) / (b[3] - a[3]))) : 0;
      return [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] === null || b[2] === null ? null : a[2] + (b[2] - a[2]) * t];
    };

    if (prof) {
      const line = prof.querySelector('.trk'), cur = prof.querySelector('.cur'), pos = prof.querySelector('.pos');
      const shape = map.querySelector('.shape');
      const lat = pts.map(p => p[0]), lon = pts.map(p => p[1]);
      const min = a => a.reduce((x, y) => Math.min(x, y)), max = a => a.reduce((x, y) => Math.max(x, y));
      const [la0, la1, lo0, lo1] = [min(lat), max(lat), min(lon), max(lon)];
      const k = Math.cos((la0 + la1) / 2 * rad), w = Math.max((lo1 - lo0) * k, 1e-6), h = Math.max(la1 - la0, 1e-6), f = Math.min(560 / w, 300 / h);
      const len = line.getTotalLength();
      const yAt = x => { let a = 0, b = len; for (let i = 0; i < 18; i++) { const c = (a + b) / 2; if (line.getPointAtLength(c).x < x) a = c; else b = c; } return line.getPointAtLength((a + b) / 2).y; };
      const move = e => {
        const r = prof.getBoundingClientRect();
        const x = Math.max(52, Math.min(788, (e.clientX - r.left) / r.width * 800));
        const p = at((x - 52) / 736 * total);
        cur.setAttribute('d', `M${x} 14V200`);
        pos.setAttribute('cx', x); pos.setAttribute('cy', yAt(x));
        read.textContent = `Kilometer ${de((x - 52) / 736 * total / 1000, 1)}` + (p[2] === null ? '' : `, ${de(p[2])} m Höhe`);
        const sp = shape.querySelector('.pos');
        sp.setAttribute('cx', (640 - w * f) / 2 + (p[1] - lo0) * k * f); sp.setAttribute('cy', (380 - h * f) / 2 + (la1 - p[0]) * f);
        marker?.setLatLng([p[0], p[1]]).setStyle({ opacity: 1, fillOpacity: 1 });
      };
      prof.addEventListener('pointermove', move);
      prof.addEventListener('pointerdown', move);
    }

    el.querySelector('.gpx-load')?.addEventListener('click', async ev => {
      const btn = ev.currentTarget;
      btn.disabled = true;
      let L;
      try { L = await loadLeaflet(); } catch { btn.disabled = false; el.querySelector('.gpx-ask p').textContent = 'Die Karte ließ sich nicht laden. Prüfe deine Internetverbindung und versuche es noch einmal.'; return; }
      const css = getComputedStyle(document.documentElement);
      const color = css.getPropertyValue('--accent').trim();
      map.querySelectorAll('.shape,.gpx-ask').forEach(n => { n.style.display = 'none'; });
      map.classList.add('live');
      const div = document.createElement('div');
      div.style.cssText = 'position:absolute;inset:0';
      map.append(div);
      const view = L.map(div, { scrollWheelZoom: false, attributionControl: true });
      view.attributionControl.setPrefix('<a href="https://leafletjs.com" rel="noopener">Leaflet</a>');
      const osm = '© <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a>-Mitwirkende';
      const topo = L.tileLayer('https://tile.opentopomap.org/{z}/{x}/{y}.png', { maxZoom: 17, attribution: `Kartendaten: ${osm}, SRTM | Darstellung: © <a href="https://opentopomap.org" rel="noopener">OpenTopoMap</a> (CC-BY-SA)` }).addTo(view);
      const street = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: osm });
      L.control.layers({ 'Topografisch': topo, 'OpenStreetMap': street }).addTo(view);
      L.control.scale({ imperial: false }).addTo(view);
      const lines = g.segs.map(s => s.map(p => [p[0], p[1]]));
      L.polyline(lines, { color: '#fff', weight: 9, opacity: .85 }).addTo(view);
      const track = L.polyline(lines, { color, weight: 5 }).addTo(view);
      const dot = (p, fill, text) => L.circleMarker([p[0], p[1]], { radius: 8, color: '#14201D', weight: 2.5, fillColor: fill, fillOpacity: 1 }).bindTooltip(text).addTo(view);
      dot(pts[pts.length - 1], '#fff', 'Ziel');
      dot(pts[0], css.getPropertyValue('--sign').trim(), 'Start');
      // Namen kommen aus fremden Dateien und werden als reiner Text eingesetzt.
      g.wpts.forEach(p => { const n = document.createElement('span'); n.textContent = p[2] || 'Wegpunkt'; L.circleMarker([p[0], p[1]], { radius: 6, color: '#14201D', weight: 2, fillColor: '#fff', fillOpacity: 1 }).bindTooltip(n).addTo(view); });
      marker = L.circleMarker(track.getBounds().getCenter(), { radius: 8, color: '#fff', weight: 3, fillColor: color, opacity: 0, fillOpacity: 0, interactive: false }).addTo(view);
      view.fitBounds(track.getBounds(), { padding: [28, 28] });
      view.on('click', () => view.scrollWheelZoom.enable());
      view.on('mouseout', () => view.scrollWheelZoom.disable());
    });
  });
})();
