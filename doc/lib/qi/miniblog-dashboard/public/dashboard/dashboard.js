/* =========================================================
   Miniblog — Tableau de bord « Original » (TypeScript, sans dépendance)
   Lit les données JSON écrites par la vue PHP dans
   <script type="application/json" id="db-data"> et dessine :
   - les mini-courbes des 4 cartes,
   - le calendrier des publications (26 semaines),
   - le graphique « À quelle heure écrit-on ? ».
   Compilation : npx tsc   (voir tsconfig.json) → public/dashboard/dashboard.js
   ========================================================= */
const SVG = 'http://www.w3.org/2000/svg';
const MOIS_COURT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MOIS_LONG = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const JOURS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
/* ---------- Petits outils ---------- */
function el(tag, cls, text) {
    const e = document.createElement(tag);
    if (cls)
        e.className = cls;
    if (text !== undefined)
        e.textContent = text;
    return e;
}
function svg(tag, attrs) {
    const e = document.createElementNS(SVG, tag);
    for (const [k, v] of Object.entries(attrs))
        e.setAttribute(k, String(v));
    return e;
}
function parseDay(s) {
    const [y, m, d] = s.slice(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d);
}
function parseDateTime(s) {
    const [day, time = '00:00:00'] = s.split(' ');
    const d = parseDay(day);
    const [h, mi, se] = time.split(':').map(Number);
    d.setHours(h || 0, mi || 0, se || 0, 0);
    return d;
}
function key(d) {
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
function plural(n, word) {
    return `${n} ${word}${n > 1 ? 's' : ''}`;
}
/** Barre aux coins supérieurs arrondis, posée sur la ligne de base */
function barPath(x, w, top, base, r = 4) {
    const rr = Math.min(r, base - top, w / 2);
    return `M${x} ${base} L${x} ${top + rr} Q${x} ${top} ${x + rr} ${top} L${x + w - rr} ${top} Q${x + w} ${top} ${x + w} ${top + rr} L${x + w} ${base} Z`;
}
/* ---------- 1. Mini-courbes des cartes ---------- */
export function drawSparklines(root, kpis) {
    root.querySelectorAll('[data-spark]').forEach((box) => {
        const k = kpis[Number(box.dataset.spark)];
        const s = k?.series ?? [];
        box.replaceChildren();
        if (s.length < 2)
            return;
        const max = Math.max(...s), min = Math.min(...s);
        const pts = s.map((v, i) => [2 + (i * 92) / (s.length - 1), 28 - (24 * (v - min)) / (max - min || 1)]);
        box.append(svg('path', {
            d: pts.map((p, i) => `${i ? 'L' : 'M'}${p[0].toFixed(1)} ${p[1].toFixed(1)}`).join(' '),
            fill: 'none', stroke: 'var(--db-gold)', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
        }), svg('circle', { cx: pts[pts.length - 1][0], cy: pts[pts.length - 1][1], r: 3, fill: 'var(--db-gold)' }));
    });
}
/* ---------- 2. Calendrier des publications ---------- */
export function drawCalendar(root, data) {
    const grid = root.querySelector('[data-calendar]');
    const caption = root.querySelector('[data-calendar-caption]');
    const totalOut = root.querySelector('[data-calendar-total]');
    if (!grid)
        return;
    const weeks = data.weeks ?? 26;
    const today = parseDay(data.today);
    const rangeStart = parseDateTime(data.range.start);
    const rangeEnd = parseDateTime(data.range.end);
    // le calendrier se termine avec la semaine du dernier jour de la période
    const last = parseDay(data.calendar.end);
    const monday = new Date(last);
    monday.setDate(last.getDate() - ((last.getDay() + 6) % 7));
    const start = new Date(monday);
    start.setDate(monday.getDate() - (weeks - 1) * 7);
    const days = [];
    for (let i = 0; i < weeks * 7; i++) {
        const d = new Date(start);
        d.setDate(start.getDate() + i);
        const next = new Date(d);
        next.setDate(d.getDate() + 1);
        days.push({ d, v: d > today ? null : (data.calendar.days[key(d)] ?? 0), sel: d < rangeEnd && next > rangeStart });
    }
    const values = days.filter((o) => o.v !== null).map((o) => o.v);
    const max = Math.max(0, ...values);
    const total = days.filter((o) => o.sel && o.v !== null).reduce((a, o) => a + o.v, 0);
    // niveaux relatifs au maximum : marche aussi pour un petit blog
    const level = (v) => (v === 0 || max === 0 ? 0 : Math.min(4, Math.ceil((v / max) * 4)));
    grid.style.setProperty('--weeks', String(weeks));
    grid.replaceChildren(el('span'));
    for (let w = 0; w < weeks; w++) {
        const m = days[w * 7].d.getMonth();
        const prev = w ? days[(w - 1) * 7].d.getMonth() : -1;
        grid.append(el('span', 'db-cal__month', m !== prev ? MOIS_COURT[m] : ''));
    }
    const rowLabels = ['Lun.', '', 'Mer.', '', 'Ven.', '', 'Dim.'];
    const defaultCaption = max === 0
        ? 'Aucune publication sur ces semaines.'
        : 'Survolez une case pour voir le détail du jour.';
    const say = (t) => { if (caption)
        caption.textContent = t; };
    for (let r = 0; r < 7; r++) {
        grid.append(el('span', 'db-cal__day-label', rowLabels[r]));
        for (let w = 0; w < weeks; w++) {
            const o = days[w * 7 + r];
            const cell = el('div', 'db-cal__cell');
            if (o.v === null) {
                cell.classList.add('is-future');
            }
            else {
                const label = `${JOURS[r]} ${o.d.getDate()} ${MOIS_LONG[o.d.getMonth()]} : ${plural(o.v, 'publication')}`;
                cell.dataset.level = String(level(o.v));
                if (!o.sel)
                    cell.classList.add('is-out');
                cell.title = label;
                cell.addEventListener('mouseenter', () => say(label));
            }
            grid.append(cell);
        }
    }
    grid.addEventListener('mouseleave', () => say(defaultCaption));
    grid.setAttribute('role', 'img');
    grid.setAttribute('aria-label', `Calendrier des publications sur ${weeks} semaines : ${plural(total, 'article')}.`);
    say(defaultCaption);
    if (totalOut)
        totalOut.textContent = plural(total, 'article');
    // sur petit écran, on montre d'abord la fin (la période choisie)
    const scroller = grid.parentElement;
    if (scroller && scroller.scrollWidth > scroller.clientWidth)
        scroller.scrollLeft = scroller.scrollWidth;
}
/* ---------- 3. À quelle heure écrit-on ? ---------- */
export function drawHours(root, hours) {
    const box = root.querySelector('[data-hours]');
    const caption = root.querySelector('[data-hours-caption]');
    if (!box)
        return;
    const H = Array.from({ length: 24 }, (_, i) => hours[i] ?? 0);
    const L = 40, R = 996, T = 14, B = 190;
    const peakVal = Math.max(...H);
    const peak = H.indexOf(peakVal);
    // graduation "ronde" de l'axe
    const step = peakVal <= 4 ? 1 : peakVal <= 10 ? 2 : peakVal <= 25 ? 5 : peakVal <= 50 ? 10 : Math.ceil(peakVal / 50) * 10;
    const max = Math.max(step, Math.ceil(peakVal / step) * step);
    const y = (v) => B - ((B - T) * v) / max;
    const slot = (R - L) / 24, bw = slot - 6;
    const defaultCaption = peakVal === 0
        ? 'Aucune publication sur cette période.'
        : `Le pic se situe à ${peak} h (${plural(peakVal, 'publication')}). Survolez une barre pour le détail.`;
    const say = (t) => { if (caption)
        caption.textContent = t; };
    box.replaceChildren();
    box.setAttribute('viewBox', '0 0 1000 220');
    for (let v = 0; v <= max; v += step) {
        box.append(svg('line', { class: 'db-grid', x1: L, x2: R, y1: y(v), y2: y(v) }));
        const t = svg('text', { x: L - 8, y: y(v) + 4, 'text-anchor': 'end' });
        t.textContent = String(v);
        box.append(t);
    }
    H.forEach((v, i) => {
        const x = L + i * slot + 3;
        const bar = svg('path', { class: `db-bar${i === peak && v > 0 ? ' is-peak' : ''}`, d: v ? barPath(x, bw, y(v), B) : '' });
        const hit = svg('rect', { x: L + i * slot, y: T - 4, width: slot, height: B - T + 30, fill: 'transparent' });
        hit.addEventListener('mouseenter', () => {
            bar.classList.add('is-active');
            say(`Entre ${i} h et ${i + 1} h : ${plural(v, 'publication')}`);
        });
        hit.addEventListener('mouseleave', () => { bar.classList.remove('is-active'); say(defaultCaption); });
        box.append(bar);
        if (i % 3 === 0) {
            const t = svg('text', { x: x + bw / 2, y: 212, 'text-anchor': 'middle' });
            t.textContent = `${i} h`;
            box.append(t);
        }
        box.append(hit);
    });
    box.setAttribute('aria-label', peakVal === 0 ? 'Aucune publication par heure pour le moment' : `Publications par heure, pic à ${peak} h`);
    say(defaultCaption);
}
/* ---------- Point d'entrée ---------- */
export function initDashboard(root = document.querySelector('[data-dashboard]')) {
    if (!root)
        return;
    const raw = root.querySelector('script[type="application/json"]#db-data')?.textContent;
    if (!raw)
        return;
    const data = JSON.parse(raw);
    drawSparklines(root, data.kpis);
    drawCalendar(root, data);
    drawHours(root, data.hours);
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initDashboard());
}
else {
    initDashboard();
}
