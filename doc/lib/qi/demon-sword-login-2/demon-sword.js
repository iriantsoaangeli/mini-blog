/* =========================================================
   Demon Sword UI — module JS (ES module, sans dépendance)
   - Thème    : initTheme, setTheme, toggleTheme, getTheme, onThemeChange
   - Styles   : setStyle({ neumorphism, glassmorphism }), getStyle()
   - Icônes   : icons, icon(name)
   - Balises  : <ds-theme-toggle>, <ds-icon name="sword">
   ========================================================= */

export const THEMES = Object.freeze({ DARK: 'demon', LIGHT: 'sword' });
const KEY_THEME = 'ds-theme';
const KEY_STYLE = 'ds-style';
const EVENT = 'ds-themechange';
const hasDOM = typeof document !== 'undefined';

const read = (k) => { try { return localStorage.getItem(k); } catch { return null; } };
const write = (k, v) => { try { localStorage.setItem(k, v); } catch { /* indisponible */ } };
const emit = () => document.dispatchEvent(new CustomEvent(EVENT, {
  detail: { theme: getTheme(), ...getStyle() },
}));

/* ---------------- THÈME ---------------- */

/** 'demon' (sombre) ou 'sword' (clair) */
export function getTheme() {
  if (!hasDOM) return THEMES.DARK;
  return document.documentElement.dataset.theme === THEMES.LIGHT ? THEMES.LIGHT : THEMES.DARK;
}

export function setTheme(theme, { persist = true } = {}) {
  if (!Object.values(THEMES).includes(theme)) {
    throw new Error(`Thème inconnu : "${theme}". Utilise "demon" ou "sword".`);
  }
  if (!hasDOM) return;
  const root = document.documentElement;
  root.dataset.theme = theme;
  root.classList.add('ds-root');
  if (persist) write(KEY_THEME, theme);
  emit();
}

export function toggleTheme() {
  const next = getTheme() === THEMES.DARK ? THEMES.LIGHT : THEMES.DARK;
  setTheme(next);
  return next;
}

/* ---------------- STYLES (néo / verre) ---------------- */

/** Renvoie { neumorphism: bool, glassmorphism: bool } */
export function getStyle() {
  if (!hasDOM) return { neumorphism: false, glassmorphism: false };
  const d = document.documentElement.dataset;
  return { neumorphism: d.neu === 'true', glassmorphism: d.glass === 'true' };
}

/**
 * Active / désactive les styles globaux. Les clés absentes ne changent pas.
 * setStyle({ glassmorphism: true })
 * setStyle({ neumorphism: true, glassmorphism: false })
 */
export function setStyle(options = {}, { persist = true } = {}) {
  if (!hasDOM) return;
  const next = { ...getStyle(), ...options };
  const d = document.documentElement.dataset;
  d.neu = String(!!next.neumorphism);
  d.glass = String(!!next.glassmorphism);
  if (persist) write(KEY_STYLE, JSON.stringify(next));
  emit();
}

/**
 * Initialisation. Priorité : options passées > choix enregistré > valeurs par défaut.
 * initTheme({ defaultTheme: 'sword', neumorphism: false, glassmorphism: false })
 */
export function initTheme({ defaultTheme, neumorphism, glassmorphism } = {}) {
  if (!hasDOM) return THEMES.DARK;
  const saved = read(KEY_THEME);
  const prefersLight = window.matchMedia?.('(prefers-color-scheme: light)').matches;
  const theme = Object.values(THEMES).includes(saved)
    ? saved
    : defaultTheme || (prefersLight ? THEMES.LIGHT : THEMES.DARK);

  let savedStyle = {};
  try { savedStyle = JSON.parse(read(KEY_STYLE) || '{}') || {}; } catch { savedStyle = {}; }
  const d = document.documentElement.dataset;
  const style = {
    neumorphism: neumorphism ?? (d.neu ? d.neu === 'true' : savedStyle.neumorphism ?? false),
    glassmorphism: glassmorphism ?? (d.glass ? d.glass === 'true' : savedStyle.glassmorphism ?? false),
  };

  setStyle(style, { persist: false });
  setTheme(theme, { persist: false });
  return theme;
}

/** callback({ theme, neumorphism, glassmorphism }). Renvoie une fonction de désabonnement. */
export function onThemeChange(callback) {
  if (!hasDOM) return () => {};
  const handler = (e) => callback(e.detail);
  document.addEventListener(EVENT, handler);
  return () => document.removeEventListener(EVENT, handler);
}

/* ---------------- ICÔNES ----------------
   Grille 24×24, trait 1.6, coins arrondis, currentColor.               */
const S = 'fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"';
const svg = (body) => `<svg viewBox="0 0 24 24" ${S} aria-hidden="true">${body}</svg>`;
const F = 'fill="currentColor" stroke="none"';

export const icons = {
  /* —— Demon King —— */
  'demon-crown': svg(`
    <path d="M5.5 3.5C4 6.5 4.8 9.6 8 11.5"/><path d="M18.5 3.5C20 6.5 19.2 9.6 16 11.5"/>
    <path d="M6.5 11.5h11l-1.2 7.5H7.7l-1.2-7.5Z"/>
    <path d="M9.5 11.5 12 8l2.5 3.5"/>
    <path d="M12 13.6l1.3 1.6-1.3 1.6-1.3-1.6Z" ${F}/>`),
  'bloodshot-eye': svg(`
    <path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/>
    <ellipse cx="12" cy="12" rx="1.5" ry="3.8" ${F}/>
    <path d="M5.3 10.4 7 11.1M5.6 13.9l1.6-.6M18.7 10.4l-1.7.7M18.4 13.9l-1.6-.6" stroke-width="1.2"/>`),
  'blood-moon': svg(`
    <circle cx="11" cy="10.5" r="7"/>
    <path d="M8 8.5a1.2 1.2 0 1 0 0 .1M13.5 13a.9.9 0 1 0 0 .1" stroke-width="1.3"/>
    <path d="M18.5 15.2s-2 2.4-2 3.7a2 2 0 0 0 4 0c0-1.3-2-3.7-2-3.7Z" ${F}/>`),
  'hellfire': svg(`
    <path d="M12 2.5c.6 3.4 4.8 5.3 4.8 10.2a4.8 4.8 0 0 1-9.6 0c0-2.4 1.3-3.7 2-5.2.7 1.4 1.4 2 2.4 2.1C11.3 7 10.6 5 12 2.5Z"/>
    <path d="M12 21.5a2.3 2.3 0 0 1-2.3-2.3c0-1.5 1.2-2.2 2.3-3.8 1.1 1.6 2.3 2.3 2.3 3.8A2.3 2.3 0 0 1 12 21.5Z" ${F}/>`),
  'fang-skull': svg(`
    <path d="M5 11a7 7 0 1 1 14 0c0 2.3-1.1 3.7-2.5 4.6V19H7.5v-3.4C6.1 14.7 5 13.3 5 11Z"/>
    <path d="M8.6 10.5l2 1.2-2 .9Z M15.4 10.5l-2 1.2 2 .9Z" ${F}/>
    <path d="M10 19v-1.7M14 19v-1.7"/>`),

  /* —— Blue Moon Sword Master —— */
  'sword': svg(`
    <path d="M20.5 3.5h-3.2L8.8 12l3.2 3.2 8.5-8.5Z"/>
    <path d="M6.3 11.8l5.9 5.9"/><path d="M9 15 4.5 19.5"/>
    <circle cx="3.9" cy="20.1" r="1" ${F}/>`),
  'crossed-swords': svg(`
    <path d="M20.5 3.5h-2.8L10 11.2M3.5 3.5h2.8L14 11.2"/>
    <path d="M7.4 13.6 4 17M16.6 13.6 20 17"/>
    <path d="M5.5 12.5l3 3M18.5 12.5l-3 3"/>
    <circle cx="3.5" cy="17.5" r="1" ${F}/><circle cx="20.5" cy="17.5" r="1" ${F}/>`),
  'blue-moon': svg(`
    <path d="M14.5 3.2A8.8 8.8 0 1 0 20.8 15 7 7 0 0 1 14.5 3.2Z"/>
    <path d="M18 4.5l.55 1.45L20 6.5l-1.45.55L18 8.5l-.55-1.45L16 6.5l1.45-.55Z" ${F}/>`),
  'moon-shield': svg(`
    <path d="M12 2.8 19 5.6v5.6c0 4.4-2.9 7.9-7 9.9-4.1-2-7-5.5-7-9.9V5.6l7-2.8Z"/>
    <path d="M13.3 8a3.6 3.6 0 1 0 2.4 5.6A3 3 0 0 1 13.3 8Z" ${F}/>`),
  'slash': svg(`
    <path d="M4 20C8 14 13 9 20.5 3.5"/>
    <path d="M7 20.5c3.2-3.8 7-7.3 12-10.5" stroke-width="1.1" opacity=".6"/>
    <path d="M3.5 16c2.8-3.5 6.2-7 10.5-10" stroke-width="1.1" opacity=".6"/>`),

  /* —— Génériques —— */
  'sparkle': svg(`<path d="M12 3l1.7 5.6L19.5 10l-5.8 1.6L12 17.5l-1.7-5.9L4.5 10l5.8-1.4Z" ${F}/>`),
  'arrow': svg(`<path d="M5 12h14M13.5 6.5 19 12l-5.5 5.5"/>`),
  'check': svg(`<path d="M5 12.5l4.5 4.5L19 7.5"/>`),
  'close': svg(`<path d="M6 6l12 12M18 6 6 18"/>`),
  'plus': svg(`<path d="M12 5v14M5 12h14"/>`),
  'mail': svg(`<rect x="3" y="5.5" width="18" height="13" rx="2.5"/><path d="M3.8 7.2 12 13l8.2-5.8"/>`),
  'lock': svg(`<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7.8a4 4 0 0 1 8 0v2.7"/><circle cx="12" cy="15.5" r="1.3" ${F}/>`),
  'user': svg(`<circle cx="12" cy="8.2" r="4"/><path d="M4.5 20.5c1-3.8 4-5.7 7.5-5.7s6.5 1.9 7.5 5.7"/>`),
  'eye': svg(`<path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.8"/>`),
  'eye-off': svg(`<path d="M10.6 6.1A9.8 9.8 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-2.6 3.3M6.3 7.8C3.9 9.5 2.5 12 2.5 12S6 18 12 18c1.8 0 3.3-.5 4.6-1.2"/><path d="M9.9 9.9a2.8 2.8 0 0 0 4 4M3.5 3.5l17 17"/>`),
};

/**
 * Icônes qui changent selon le thème : <ds-icon name="emblem">
 * [démon, épée]
 */
export const themedIcons = {
  emblem:    ['demon-crown',   'sword'],
  celestial: ['blood-moon',    'blue-moon'],
  aura:      ['hellfire',      'slash'],
  guard:     ['fang-skull',    'moon-shield'],
  sigil:     ['bloodshot-eye', 'crossed-swords'],
};

/** Résout un nom (fixe ou lié au thème) et renvoie le SVG en chaîne */
export function icon(name, theme = getTheme()) {
  const pair = themedIcons[name];
  const real = pair ? pair[theme === THEMES.LIGHT ? 1 : 0] : name;
  const s = icons[real];
  if (!s) {
    const all = [...Object.keys(icons), ...Object.keys(themedIcons)].join(', ');
    throw new Error(`Icône inconnue : "${name}". Disponibles : ${all}`);
  }
  return s;
}

/* ---------------- WEB COMPONENTS ---------------- */
if (hasDOM && typeof customElements !== 'undefined') {
  class DsIcon extends HTMLElement {
    static get observedAttributes() { return ['name', 'size']; }
    connectedCallback() {
      this.render(false);
      if (themedIcons[this.getAttribute('name')]) {
        this._off = onThemeChange(() => this.render(true));
      }
    }
    disconnectedCallback() { this._off?.(); this._off = null; }
    attributeChangedCallback() { if (this.isConnected) this.render(false); }
    render(animate) {
      const name = this.getAttribute('name') || 'sparkle';
      const next = icon(name);
      if (next === this._last) return;           // rien à changer
      this._last = next;
      this.innerHTML = next;
      const size = this.getAttribute('size');
      const el = this.querySelector('svg');
      if (el && size) { el.style.width = size; el.style.height = size; }
      if (animate) this.setAttribute('data-swap', ''); else this.removeAttribute('data-swap');
    }
  }

  class DsThemeToggle extends HTMLElement {
    connectedCallback() {
      if (!document.documentElement.dataset.theme) initTheme();
      this.innerHTML = `
        <button type="button" class="ds-toggle" role="switch">
          <span class="ds-toggle__sky ds-toggle__sky--demon"></span>
          <span class="ds-toggle__sky ds-toggle__sky--sword"></span>
          <span class="ds-toggle__knob">
            <span class="ds-toggle__demon">${icons['bloodshot-eye']}</span>
            <span class="ds-toggle__sword">${icons['sword']}</span>
          </span>
        </button>`;
      this._btn = this.querySelector('button');
      this._btn.addEventListener('click', () => toggleTheme());
      this._off = onThemeChange(() => this.sync());
      this.sync();
    }
    disconnectedCallback() { this._off?.(); }
    sync() {
      const light = getTheme() === THEMES.LIGHT;
      this._btn.setAttribute('aria-checked', String(light));
      this._btn.setAttribute('aria-label', light
        ? 'Passer au thème Bloodshot Demon King (sombre)'
        : 'Passer au thème Blue Moon Sword Master (clair)');
    }
  }

  // Initialiser avant d'enregistrer les balises pour que les icônes naissent dans le bon thème
  if (!document.documentElement.dataset.theme) initTheme();

  if (!customElements.get('ds-icon')) customElements.define('ds-icon', DsIcon);
  if (!customElements.get('ds-theme-toggle')) customElements.define('ds-theme-toggle', DsThemeToggle);
}
