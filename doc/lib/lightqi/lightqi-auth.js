/* =========================================================
   Lightqi UI — Connexion / Inscription (module JS, sans dépendance)
   - .auth[data-auth]            : deux faces + volet (lightqi-auth.css)
   - [data-montrer="login|signup"] : change de face (lien, bouton…)
   - [data-voir-mdp aria-controls] : afficher / masquer un mot de passe
   Le HTML est rendu par le serveur : sans JS, les liens <a href="/signup">
   marchent toujours et data-cote ouvre la bonne face.
   Tout s'active à l'import, sauf si <html data-lq-manual>.
   ========================================================= */

const hasDOM = typeof document !== 'undefined';

/** Bloc -> fonction montrer(cote, focus). Partagé avec lightqi-auth-slider.js */
export const blocs = new WeakMap();
const SELECTEUR_BLOC = '[data-auth], [data-auth-onglets]';

/** 'login' ou 'signup' (toute autre valeur = 'login') */
export const lireCote = (valeur) => (valeur === 'signup' ? 'signup' : 'login');

/**
 * Commun aux deux variantes : data-cote, focus, adresse.
 * Si le bloc porte data-url-login / data-url-signup, l'adresse suit
 * (un rafraîchissement rouvre la même face).
 */
export function appliquerCote(bloc, cote, focus = false) {
  bloc.dataset.cote = cote;
  const url = bloc.dataset[cote === 'login' ? 'urlLogin' : 'urlSignup'];
  if (url && location.pathname !== url) history.replaceState(null, '', url);
  if (focus) {
    bloc.querySelector(`[data-face="${cote}"] input:not([type="hidden"])`)?.focus({ preventScroll: true });
  }
  bloc.dispatchEvent(new CustomEvent('lq-cotechange', { bubbles: true, detail: { cote } }));
}

/** Prépare une carte .auth à deux faces */
function preparerAuth(bloc) {
  if (blocs.has(bloc)) return;
  const montrer = (cote, focus = false) => {
    const autre = cote === 'login' ? 'signup' : 'login';
    // La face cachée et son panneau ne sont plus atteignables au clavier
    bloc.querySelector(`[data-face="${cote}"]`).inert = false;
    bloc.querySelector(`[data-face="${autre}"]`).inert = true;
    bloc.querySelector(`[data-panneau="vers-${autre}"]`).inert = false;
    bloc.querySelector(`[data-panneau="vers-${cote}"]`).inert = true;
    appliquerCote(bloc, cote, focus);
  };
  blocs.set(bloc, montrer);
  montrer(lireCote(bloc.dataset.cote));
}

/**
 * Change la face d'un bloc depuis le code.
 * montrerCote(document.querySelector('.auth'), 'signup')
 */
export function montrerCote(bloc, cote, focus = false) {
  blocs.get(bloc)?.(lireCote(cote), focus);
}

let clicsPrets = false;
/** Un seul écouteur pour tous les [data-montrer] de la page */
export function initClics() {
  if (!hasDOM || clicsPrets) return;
  clicsPrets = true;
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const bouton = event.target.closest('[data-montrer]');
    if (!bouton) return;
    // Bouton dans un bloc -> ce bloc ; sinon data-cible="#id" ; sinon le premier bloc de la page
    const bloc = bouton.closest(SELECTEUR_BLOC)
      ?? document.querySelector(bouton.dataset.cible || SELECTEUR_BLOC);
    const montrer = bloc && blocs.get(bloc);
    if (!montrer) return;
    event.preventDefault();
    montrer(lireCote(bouton.dataset.montrer), true);
    if (!bloc.contains(bouton)) bloc.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
}

let mdpPret = false;
/** <button data-voir-mdp aria-controls="id-du-champ">Afficher</button> */
export function initVoirMdp() {
  if (!hasDOM || mdpPret) return;
  mdpPret = true;
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const bouton = event.target.closest('[data-voir-mdp]');
    if (!bouton) return;
    const champ = document.getElementById(bouton.getAttribute('aria-controls') || '');
    if (!champ) return;
    const visible = champ.type === 'text';
    champ.type = visible ? 'password' : 'text';
    bouton.textContent = visible ? (bouton.dataset.texteAfficher || 'Afficher') : (bouton.dataset.texteMasquer || 'Masquer');
    bouton.setAttribute('aria-pressed', String(!visible));
  });
}

/** Active les cartes .auth[data-auth] présentes dans la page */
export function initAuth() {
  if (!hasDOM) return;
  document.querySelectorAll('[data-auth]').forEach(preparerAuth);
  initClics();
  initVoirMdp();
}

if (hasDOM && !document.documentElement.hasAttribute('data-lq-manual')) initAuth();
