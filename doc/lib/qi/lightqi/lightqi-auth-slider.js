/* =========================================================
   Lightqi UI — Connexion / Inscription en carrousel (module JS)
   .onglets-auth[data-auth-onglets] (lightqi-auth-slider.css)
   - clic sur un onglet ou un [data-montrer]
   - flèches ← → sur les onglets
   - glisser au doigt sur mobile
   - la hauteur suit le formulaire affiché
   Mêmes attributs que la carte à deux faces : data-cote, data-face,
   data-montrer, data-url-login / data-url-signup, data-voir-mdp.
   Tout s'active à l'import, sauf si <html data-lq-manual>.
   ========================================================= */
import { blocs, lireCote, appliquerCote, initClics, initVoirMdp } from './lightqi-auth.js';

const hasDOM = typeof document !== 'undefined';

function preparerOnglets(bloc) {
  if (blocs.has(bloc)) return;

  const fenetre = bloc.querySelector('.onglets-auth__fenetre');
  const faces = {
    login: bloc.querySelector('[data-face="login"]'),
    signup: bloc.querySelector('[data-face="signup"]'),
  };
  const onglets = [...bloc.querySelectorAll('[role="tab"][data-montrer]')];

  // La fenêtre prend la hauteur du formulaire affiché
  const ajusterHauteur = () => {
    const face = faces[lireCote(bloc.dataset.cote)];
    if (fenetre && face) fenetre.style.height = `${face.offsetHeight}px`;
  };

  const montrer = (cote, focus = false) => {
    const autre = cote === 'login' ? 'signup' : 'login';
    faces[cote].inert = false;
    faces[autre].inert = true;
    onglets.forEach((onglet) => {
      const actif = onglet.dataset.montrer === cote;
      onglet.setAttribute('aria-selected', String(actif));
      onglet.tabIndex = actif ? 0 : -1;
    });
    appliquerCote(bloc, cote, focus);
    ajusterHauteur();
  };
  blocs.set(bloc, montrer);

  if (typeof ResizeObserver !== 'undefined') {
    const observateur = new ResizeObserver(ajusterHauteur);
    Object.values(faces).forEach((face) => observateur.observe(face));
  }

  // Flèches du clavier sur les onglets
  bloc.querySelector('[role="tablist"]')?.addEventListener('keydown', (event) => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    const cote = event.key === 'ArrowRight' ? 'signup' : 'login';
    montrer(cote);
    onglets.find((o) => o.dataset.montrer === cote)?.focus();
  });

  // Glisser au doigt
  let departX = null;
  let departY = 0;
  fenetre?.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'mouse') return;
    departX = event.clientX;
    departY = event.clientY;
  });
  fenetre?.addEventListener('pointerup', (event) => {
    if (departX === null) return;
    const dx = event.clientX - departX;
    const dy = event.clientY - departY;
    departX = null;
    if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) montrer(dx < 0 ? 'signup' : 'login');
  });
  fenetre?.addEventListener('pointercancel', () => { departX = null; });

  montrer(lireCote(bloc.dataset.cote));
}

/** Active les cartes .onglets-auth[data-auth-onglets] présentes dans la page */
export function initAuthOnglets() {
  if (!hasDOM) return;
  document.querySelectorAll('[data-auth-onglets]').forEach(preparerOnglets);
  initClics();
  initVoirMdp();
}

if (hasDOM && !document.documentElement.hasAttribute('data-lq-manual')) initAuthOnglets();
