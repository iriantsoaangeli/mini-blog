// L'ordre compte : on fixe le thème avant de charger la librairie
import '../modules/demon-sword-init.js';
import '../../lib/demon-sword/demon-sword.js';   // balise <ds-icon>

type Cote = 'login' | 'signup';

const duel = document.querySelector<HTMLElement>('[data-duel]');

/**
 * Affiche une face. La face cachée et son panneau ne sont plus atteignables au clavier.
 * Si .duel porte data-url-login / data-url-signup, l'adresse suit
 * (un rafraîchissement rouvre la bonne face).
 */
function montrer(cote: Cote, focus = false): void {
    if (!duel) return;
    duel.dataset.cote = cote;

    const autre: Cote = cote === 'login' ? 'signup' : 'login';
    duel.querySelector<HTMLElement>(`[data-face="${cote}"]`)!.inert = false;
    duel.querySelector<HTMLElement>(`[data-face="${autre}"]`)!.inert = true;
    duel.querySelector<HTMLElement>(`[data-panneau="vers-${autre}"]`)!.inert = false;
    duel.querySelector<HTMLElement>(`[data-panneau="vers-${cote}"]`)!.inert = true;

    const url = duel.dataset[cote === 'login' ? 'urlLogin' : 'urlSignup'];
    if (url && location.pathname !== url) history.replaceState(null, '', url);

    if (focus) {
        duel.querySelector<HTMLInputElement>(`[data-face="${cote}"] input:not([type="hidden"])`)
            ?.focus({ preventScroll: true });
    }
}

if (duel) {
    montrer(duel.dataset.cote === 'signup' ? 'signup' : 'login');

    // Boutons / liens qui changent de face (sans JS, un lien <a href="/signup"> marche quand même)
    document.querySelectorAll<HTMLElement>('[data-montrer]').forEach((bouton) => {
        bouton.addEventListener('click', (event) => {
            event.preventDefault();
            montrer(bouton.dataset.montrer === 'signup' ? 'signup' : 'login', true);
            if (!duel.contains(bouton)) duel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
}

// Afficher / masquer le mot de passe : <button data-voir-mdp aria-controls="id-du-champ">
document.querySelectorAll<HTMLButtonElement>('[data-voir-mdp]').forEach((bouton) => {
    const champ = document.getElementById(bouton.getAttribute('aria-controls') ?? '') as HTMLInputElement | null;
    if (!champ) return;
    bouton.addEventListener('click', () => {
        const visible = champ.type === 'text';
        champ.type = visible ? 'password' : 'text';
        bouton.textContent = visible ? 'Afficher' : 'Masquer';
        bouton.setAttribute('aria-pressed', String(!visible));
    });
});

// Comptes de test : <button data-remplir data-email="..." data-password="...">
document.querySelectorAll<HTMLButtonElement>('[data-remplir]').forEach((bouton) => {
    bouton.addEventListener('click', () => {
        const face = duel?.querySelector<HTMLElement>('[data-face="login"]');
        if (!face) return;
        montrer('login');
        face.querySelector<HTMLInputElement>('input[name="email"]')!.value = bouton.dataset.email ?? '';
        face.querySelector<HTMLInputElement>('input[name="password"]')!.value = bouton.dataset.password ?? '';
        face.querySelector<HTMLButtonElement>('button[type="submit"]')?.focus({ preventScroll: true });
        duel!.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});

// Lien « Compte de test » du haut : ouvre le <details> du bas et y descend
const blocTests = document.querySelector<HTMLDetailsElement>('#comptes-test');

document.querySelectorAll<HTMLElement>('[data-ouvrir-tests]').forEach((lien) => {
    lien.addEventListener('click', (event) => {
        if (!blocTests) return;
        event.preventDefault();
        blocTests.open = true;
        blocTests.scrollIntoView({ behavior: 'smooth', block: 'start' });
        blocTests.querySelector<HTMLButtonElement>('.compte-test')?.focus({ preventScroll: true });
    });
});
