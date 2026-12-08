/* =========================================================
   Demon Sword UI — <ds-auth> : connexion / inscription à double panneau
   Nécessite demon-sword.js (importé ici) + demon-sword.css + demon-sword-auth.css

   <ds-auth mode="login"></ds-auth>
   Attributs :
     mode            "login" | "register"           (défaut : login)
     action-login    URL -> envoi classique en POST  (sinon : événement ds-login)
     action-register URL -> envoi classique en POST  (sinon : événement ds-register)
     forgot-href     lien "Mot de passe oublié ?"     (sinon : événement ds-forgot)
     csrf-name / csrf-value  champ caché CSRF (CodeIgniter, Laravel…)
     toggle          affiche l'interrupteur de thème dans le voile
   Méthodes : setMode(m), toggleMode(), setLoading(bool), setError(msg), reset()
   Événements : ds-login, ds-register, ds-forgot, ds-modechange
   ========================================================= */
import './demon-sword.js';

const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[c]));

let uid = 0;

function passwordScore(pw) {
  if (!pw) return 0;
  let s = 0;
  if (pw.length >= 8) s++;
  if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) s++;
  if (/\d/.test(pw)) s++;
  if (/[^A-Za-z0-9]/.test(pw) || pw.length >= 14) s++;
  return Math.max(1, s);
}

const field = ({ id, icon, type, name, label, autocomplete, minlength, eye }) => `
  <label class="ds-field" for="${id}">
    <ds-icon name="${icon}"></ds-icon>
    <input id="${id}" type="${type}" name="${name}" placeholder=" " autocomplete="${autocomplete}"
           required ${minlength ? `minlength="${minlength}"` : ''}>
    <span class="ds-field__label">${label}</span>
    ${eye ? `<button type="button" class="ds-field__eye" data-eye="${id}" aria-label="Afficher le mot de passe"><ds-icon name="eye"></ds-icon></button>` : ''}
  </label>`;


/* ---------- Formulaires partagés par toutes les variantes ---------- */
export function loginFormHTML(n, csrf = '', forgot = null) {
  return `
        <form data-form="login" novalidate>
          ${csrf}
          ${field({ id: `ds-l-mail-${n}`, icon: 'mail', type: 'email', name: 'email', label: 'Adresse e-mail', autocomplete: 'email' })}
          ${field({ id: `ds-l-pw-${n}`, icon: 'lock', type: 'password', name: 'password', label: 'Mot de passe', autocomplete: 'current-password', eye: true })}
          <div class="ds-auth__row">
            <label><input type="checkbox" name="remember" value="1"> Se souvenir de moi</label>
            ${forgot
              ? `<a class="ds-link" href="${esc(forgot)}">Mot de passe oublié ?</a>`
              : `<button type="button" class="ds-link" data-forgot>Mot de passe oublié ?</button>`}
          </div>
          <p class="ds-auth__error" role="alert" data-error></p>
          <button type="submit" class="ds-btn ds-btn--primary ds-btn--block">Se connecter<ds-icon name="arrow"></ds-icon></button>
        </form>`;
}

export function registerFormHTML(n, csrf = '') {
  return `
        <form data-form="register" novalidate>
          ${csrf}
          ${field({ id: `ds-r-name-${n}`, icon: 'user', type: 'text', name: 'name', label: 'Nom', autocomplete: 'name' })}
          ${field({ id: `ds-r-mail-${n}`, icon: 'mail', type: 'email', name: 'email', label: 'Adresse e-mail', autocomplete: 'email' })}
          ${field({ id: `ds-r-pw-${n}`, icon: 'lock', type: 'password', name: 'password', label: 'Mot de passe', autocomplete: 'new-password', minlength: 8, eye: true })}
          <div class="ds-meter" data-meter aria-hidden="true"><i></i><i></i><i></i><i></i></div>
          ${field({ id: `ds-r-pw2-${n}`, icon: 'lock', type: 'password', name: 'password_confirm', label: 'Confirmer le mot de passe', autocomplete: 'new-password', eye: true })}
          <p class="ds-auth__error" role="alert" data-error></p>
          <button type="submit" class="ds-btn ds-btn--primary ds-btn--block">Créer mon compte<ds-icon name="arrow"></ds-icon></button>
        </form>`;
}

class DsAuth extends HTMLElement {
  static get observedAttributes() { return ['mode']; }

  get mode() { return this.getAttribute('mode') === 'register' ? 'register' : 'login'; }
  set mode(v) { this.setAttribute('mode', v === 'register' ? 'register' : 'login'); }

  connectedCallback() {
    if (this._ready) return;
    this._ready = true;
    this.render();
    this.bind();
    this.apply(false);
  }

  attributeChangedCallback(_n, oldV, newV) {
    if (this._ready && oldV !== newV) this.apply(true);
  }

  /** Construit le HTML commun puis appelle template() propre à chaque variante */
  render() {
    const n = ++uid;
    const csrf = this.getAttribute('csrf-name')
      ? `<input type="hidden" name="${esc(this.getAttribute('csrf-name'))}" value="${esc(this.getAttribute('csrf-value'))}">`
      : '';
    const forgot = this.getAttribute('forgot-href');
    const parts = {
      n,
      toggle: this.hasAttribute('toggle') ? '<ds-theme-toggle></ds-theme-toggle>' : '',
      loginForm: loginFormHTML(n, csrf, forgot),
      registerForm: registerFormHTML(n, csrf),
    };
    this.innerHTML = this.template(parts);

    this._root = this.firstElementChild;
    this._forms = {
      login: this.querySelector('[data-form="login"]'),
      register: this.querySelector('[data-form="register"]'),
    };
    this._panes = {
      login: this.querySelector('[data-pane="login"]'),
      register: this.querySelector('[data-pane="register"]'),
    };
  }

  /** Variante classique : deux panneaux + voile coulissant */
  template({ n, toggle, loginForm, registerForm }) {
    return `
    <div class="ds-auth">
      <section class="ds-auth__pane ds-auth__pane--login" data-pane="login" aria-labelledby="ds-l-t-${n}">
        <h2 class="ds-auth__title" id="ds-l-t-${n}">Connexion</h2>
        <p class="ds-auth__sub">Reprends ta place dans ton royaume.</p>
        ${loginForm}
        <p class="ds-auth__switch">Pas encore de compte ? <button type="button" class="ds-link" data-goto="register">S'inscrire</button></p>
      </section>

      <section class="ds-auth__pane ds-auth__pane--register" data-pane="register" aria-labelledby="ds-r-t-${n}">
        <h2 class="ds-auth__title" id="ds-r-t-${n}">Inscription</h2>
        <p class="ds-auth__sub">Prête serment et forge ton nom.</p>
        ${registerForm}
        <p class="ds-auth__switch">Déjà un compte ? <button type="button" class="ds-link" data-goto="login">Se connecter</button></p>
      </section>

      <aside class="ds-auth__veil">
        ${toggle ? `<div class="ds-auth__veil-top">${toggle}</div>` : ''}
        <div class="ds-auth__veil-side ds-auth__veil-side--to-register">
          <span class="ds-badge ds-badge--lg"><ds-icon name="emblem"></ds-icon></span>
          <h3>Nouveau venu ?</h3>
          <p>Rejoins l'ordre et commence ton ascension.</p>
          <button type="button" class="ds-btn ds-btn--ghost" data-goto="register">Créer un compte<ds-icon name="arrow"></ds-icon></button>
        </div>
        <div class="ds-auth__veil-side ds-auth__veil-side--to-login">
          <span class="ds-badge ds-badge--lg"><ds-icon name="sigil"></ds-icon></span>
          <h3>Déjà des nôtres ?</h3>
          <p>Ton trône t'attend. Connecte-toi pour reprendre le combat.</p>
          <button type="button" class="ds-btn ds-btn--ghost" data-goto="login"><ds-icon name="arrow" style="transform:scaleX(-1)"></ds-icon>Se connecter</button>
        </div>
      </aside>
    </div>`;
  }

  bind() {
    this.addEventListener('click', (e) => {
      const go = e.target.closest('[data-goto]');
      if (go) { this.setMode(go.dataset.goto); return; }

      const eye = e.target.closest('[data-eye]');
      if (eye) {
        const input = this.querySelector(`#${CSS.escape(eye.dataset.eye)}`);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        eye.querySelector('ds-icon').setAttribute('name', show ? 'eye-off' : 'eye');
        eye.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        return;
      }

      if (e.target.closest('[data-forgot]')) {
        const email = this._forms.login.elements.email.value;
        this.dispatchEvent(new CustomEvent('ds-forgot', { bubbles: true, composed: true, detail: { email } }));
      }
    });

    const reg = this._forms.register;
    const meter = this.querySelector('[data-meter]');
    reg.elements.password.addEventListener('input', (e) => {
      if (meter) meter.dataset.score = passwordScore(e.target.value);
    });

    for (const [type, form] of Object.entries(this._forms)) {
      form.addEventListener('input', () => this.setError(''));
      form.addEventListener('submit', (e) => this.onSubmit(e, type, form));
    }
  }

  onSubmit(e, type, form) {
    const el = form.elements;
    if (type === 'register') {
      el.password_confirm.setCustomValidity(
        el.password_confirm.value && el.password_confirm.value !== el.password.value
          ? 'Les mots de passe ne correspondent pas.' : '',
      );
    }

    const invalid = [...el].find((i) => i.willValidate && !i.checkValidity());
    if (invalid) {
      e.preventDefault();
      this.setError(this.messageFor(invalid));
      invalid.focus();
      return;
    }

    const action = this.getAttribute(`action-${type}`);
    if (action) {                       // envoi classique au serveur (PHP, etc.)
      form.action = action;
      form.method = 'post';
      this.setLoading(true);
      return;
    }

    e.preventDefault();                 // sinon : à toi de gérer en JS
    const data = Object.fromEntries(new FormData(form));
    if (type === 'login') data.remember = data.remember === '1';
    if (type === 'register') delete data.password_confirm;
    this.dispatchEvent(new CustomEvent(`ds-${type}`, { bubbles: true, composed: true, detail: data }));
  }

  messageFor(input) {
    const v = input.validity;
    if (v.valueMissing) return 'Merci de remplir tous les champs.';
    if (v.typeMismatch) return 'Adresse e-mail invalide.';
    if (v.tooShort) return `Au moins ${input.minLength} caractères pour le mot de passe.`;
    return input.validationMessage;
  }

  apply(notify) {
    const m = this.mode;
    if (!this._root) return;
    this._root.dataset.mode = m;
    this._panes.login.inert = m !== 'login';
    this._panes.register.inert = m !== 'register';
    this.setError('');
    this.setLoading(false);
    if (notify) {
      this.dispatchEvent(new CustomEvent('ds-modechange', { bubbles: true, composed: true, detail: { mode: m } }));
    }
  }

  /* ---------- API publique ---------- */
  setMode(m) { this.mode = m; }
  toggleMode() { this.mode = this.mode === 'login' ? 'register' : 'login'; return this.mode; }

  setLoading(on) {
    const btn = this._forms?.[this.mode]?.querySelector('[type="submit"]');
    if (btn) btn.dataset.loading = String(!!on);
  }

  setError(msg) {
    const p = this._forms?.[this.mode]?.querySelector('[data-error]');
    if (p) p.textContent = msg || '';
    if (msg) this.setLoading(false);
  }

  reset() {
    Object.values(this._forms).forEach((f) => f.reset());
    const meter = this.querySelector('[data-meter]');
    if (meter) meter.dataset.score = '0';
    this.setError('');
    this.setLoading(false);
  }
}

if (typeof customElements !== 'undefined' && !customElements.get('ds-auth')) {
  customElements.define('ds-auth', DsAuth);
}

export { DsAuth, esc, passwordScore };
