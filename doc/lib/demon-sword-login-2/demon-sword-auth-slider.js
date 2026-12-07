/* =========================================================
   Demon Sword UI — <ds-auth-slider> : connexion / inscription en carrousel
   Une seule carte, onglets avec indicateur glissant, formulaires qui défilent.
   Mêmes attributs, méthodes et événements que <ds-auth> :
     mode, action-login, action-register, forgot-href, csrf-name, csrf-value, toggle
     setMode(), toggleMode(), setLoading(), setError(), reset()
     ds-login, ds-register, ds-forgot, ds-modechange
   Fichiers requis : demon-sword.css, demon-sword-auth.css, demon-sword-auth-slider.css
   ========================================================= */
import { DsAuth } from './demon-sword-auth.js';

class DsAuthSlider extends DsAuth {
  template({ n, toggle, loginForm, registerForm }) {
    return `
    <div class="ds-slider">
      <header class="ds-slider__head">
        ${toggle ? `<div class="ds-slider__toggle">${toggle}</div>` : ''}
        <span class="ds-badge ds-badge--lg"><ds-icon name="emblem"></ds-icon></span>
        <div class="ds-slider__swap">
          <h2 class="ds-slider__title" data-for="login">Bon retour parmi nous</h2>
          <h2 class="ds-slider__title" data-for="register">Rejoins l'ordre</h2>
        </div>
        <div class="ds-slider__swap">
          <p class="ds-slider__sub" data-for="login">Reprends ta place dans ton royaume.</p>
          <p class="ds-slider__sub" data-for="register">Prête serment et forge ton nom.</p>
        </div>
      </header>

      <div class="ds-slider__body">
        <div class="ds-tabs" role="tablist" aria-label="Choix du formulaire">
          <span class="ds-tabs__ink" aria-hidden="true"></span>
          <button type="button" role="tab" id="ds-s-tl-${n}" aria-controls="ds-s-pl-${n}" data-goto="login">
            <ds-icon name="sigil"></ds-icon>Connexion
          </button>
          <button type="button" role="tab" id="ds-s-tr-${n}" aria-controls="ds-s-pr-${n}" data-goto="register">
            <ds-icon name="aura"></ds-icon>Inscription
          </button>
        </div>

        <div class="ds-slider__viewport">
          <div class="ds-slider__track">
            <section class="ds-slider__slide" data-pane="login" role="tabpanel" id="ds-s-pl-${n}" aria-labelledby="ds-s-tl-${n}">
              ${loginForm}
            </section>
            <section class="ds-slider__slide" data-pane="register" role="tabpanel" id="ds-s-pr-${n}" aria-labelledby="ds-s-tr-${n}">
              ${registerForm}
            </section>
          </div>
        </div>

        <div class="ds-slider__swap ds-slider__foot">
          <p data-for="login">Pas encore de compte ? <button type="button" class="ds-link" data-goto="register">S'inscrire</button></p>
          <p data-for="register">Déjà un compte ? <button type="button" class="ds-link" data-goto="login">Se connecter</button></p>
        </div>
      </div>
    </div>`;
  }

  connectedCallback() {
    const first = !this._ready;
    super.connectedCallback();
    if (!first) return;

    this._viewport = this.querySelector('.ds-slider__viewport');

    // La hauteur suit le formulaire affiché (le formulaire d'inscription est plus long)
    if (typeof ResizeObserver !== 'undefined') {
      this._ro = new ResizeObserver(() => this.fitHeight());
      Object.values(this._panes).forEach((p) => this._ro.observe(p));
    }
    this.fitHeight();

    // Flèches du clavier sur les onglets
    this.querySelector('.ds-tabs').addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      this.setMode(e.key === 'ArrowRight' ? 'register' : 'login');
      this.querySelector(`.ds-tabs [data-goto="${this.mode}"]`).focus();
    });

    // Glisser au doigt pour changer de formulaire
    let startX = null;
    let startY = 0;
    this._viewport.addEventListener('pointerdown', (e) => {
      if (e.pointerType === 'mouse') return;
      startX = e.clientX;
      startY = e.clientY;
    });
    this._viewport.addEventListener('pointerup', (e) => {
      if (startX === null) return;
      const dx = e.clientX - startX;
      const dy = e.clientY - startY;
      startX = null;
      if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) {
        this.setMode(dx < 0 ? 'register' : 'login');
      }
    });
    this._viewport.addEventListener('pointercancel', () => { startX = null; });
  }

  disconnectedCallback() {
    this._ro?.disconnect();
  }

  apply(notify) {
    super.apply(notify);
    if (!this._root) return;
    this.querySelectorAll('.ds-tabs [role="tab"]').forEach((t) => {
      const on = t.dataset.goto === this.mode;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
    });
    this.fitHeight();
  }

  fitHeight() {
    const pane = this._panes?.[this.mode];
    if (this._viewport && pane) this._viewport.style.height = `${pane.offsetHeight}px`;
  }
}

if (typeof customElements !== 'undefined' && !customElements.get('ds-auth-slider')) {
  customElements.define('ds-auth-slider', DsAuthSlider);
}

export { DsAuthSlider };
