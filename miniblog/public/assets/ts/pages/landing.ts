// Carte à deux faces Lightqi (.auth[data-auth]) : style dans assets/lib/lightqi/lightqi-auth.css
type Cote = 'login' | 'signup';

const carte = document.querySelector<HTMLElement>('[data-auth]');

/**
 * Affiche une face. La face cachée et son panneau ne sont plus atteignables au clavier.
 * Si .auth porte data-url-login / data-url-signup, l'adresse suit
 * (un rafraîchissement rouvre la bonne face).
 */
function montrer(cote: Cote, focus = false): void {
    if (!carte) return;
    carte.dataset.cote = cote;

    const autre: Cote = cote === 'login' ? 'signup' : 'login';
    carte.querySelector<HTMLElement>(`[data-face="${cote}"]`)!.inert = false;
    carte.querySelector<HTMLElement>(`[data-face="${autre}"]`)!.inert = true;
    carte.querySelector<HTMLElement>(`[data-panneau="vers-${autre}"]`)!.inert = false;
    carte.querySelector<HTMLElement>(`[data-panneau="vers-${cote}"]`)!.inert = true;

    const url = carte.dataset[cote === 'login' ? 'urlLogin' : 'urlSignup'];
    if (url && location.pathname !== url) history.replaceState(null, '', url);

    document.querySelectorAll<HTMLElement>('.entete__lien[data-montrer]').forEach((lien) => {
        if (lien.dataset.montrer === cote) lien.setAttribute('aria-current', 'page');
        else lien.removeAttribute('aria-current');
    });
    
    if (focus) {
        carte.querySelector<HTMLInputElement>(`[data-face="${cote}"] input:not([type="hidden"])`)
            ?.focus({ preventScroll: true });
    }
}

if (carte) {
    montrer(carte.dataset.cote === 'signup' ? 'signup' : 'login');

    // Boutons / liens qui changent de face (sans JS, un lien <a href="/signup"> marche quand même)
    document.querySelectorAll<HTMLElement>('[data-montrer]').forEach((bouton) => {
        bouton.addEventListener('click', (event) => {
            event.preventDefault();
            montrer(bouton.dataset.montrer === 'signup' ? 'signup' : 'login', true);
            if (!carte.contains(bouton)) carte.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
}

// Afficher / masquer le mot de passe : partials/voir-mdp.php (<button data-voir-mdp aria-controls="id">)
document.querySelectorAll<HTMLButtonElement>('[data-voir-mdp]').forEach((bouton) => {
    const champ = document.getElementById(bouton.getAttribute('aria-controls') ?? '') as HTMLInputElement | null;
    if (!champ) return;
    bouton.addEventListener('click', () => {
        const visible = champ.type === 'text';
        champ.type = visible ? 'password' : 'text';
        // On ne touche pas au contenu (l'icône SVG) : seulement l'état et le libellé
        const libelle = visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe';
        bouton.setAttribute('aria-pressed', String(!visible));
        bouton.setAttribute('aria-label', libelle);
        bouton.title = libelle;
    });
});

// Comptes de test : <button data-remplir data-email="..." data-password="...">
document.querySelectorAll<HTMLButtonElement>('[data-remplir]').forEach((bouton) => {
    bouton.addEventListener('click', () => {
        const face = carte?.querySelector<HTMLElement>('[data-face="login"]');
        if (!face) return;
        montrer('login');
        face.querySelector<HTMLInputElement>('input[name="email"]')!.value = bouton.dataset.email ?? '';
        face.querySelector<HTMLInputElement>('input[name="password"]')!.value = bouton.dataset.password ?? '';
        face.querySelector<HTMLButtonElement>('button[type="submit"]')?.focus({ preventScroll: true });
        carte!.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
});
