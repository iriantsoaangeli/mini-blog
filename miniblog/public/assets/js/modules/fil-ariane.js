// Fil d'Ariane : construit depuis l'URL et inséré en haut de <main class="page">.
// Le dernier maillon reprend le <h1> de la page (le serveur l'a déjà rendu).
// Pages absentes de la liste (accueil, landing) : pas de fil.
const PAGES = [
    { motif: /^\/publication\/\d+$/, libelle: (titre) => `Publication de ${titre}` },
    { motif: /^\/user\/\d+$/, libelle: (titre) => titre },
    { motif: /^\/password\/forgot$/, libelle: () => 'Mot de passe oublié' },
    { motif: /^\/profil$/, libelle: () => 'Profil' },
    { motif: /^\/admin$/, libelle: () => 'Tableau de bord' },
    { motif: /^\/admin\/corbeille$/, libelle: () => 'Corbeille' },
];
// Lien « Accueil » : si on vient du fil, on garde ses filtres (?filtre=…&tri=…)
function lienAccueil() {
    try {
        const precedente = new URL(document.referrer);
        if (precedente.origin === location.origin && precedente.pathname === '/') {
            return '/' + precedente.search;
        }
    }
    catch {
        // pas de page précédente
    }
    return '/';
}
function maillon(libelle, href) {
    const li = document.createElement('li');
    const element = document.createElement(href ? 'a' : 'span');
    element.textContent = libelle;
    if (href) {
        element.href = href;
    }
    else {
        element.setAttribute('aria-current', 'page');
    }
    li.append(element);
    return li;
}
export function initFilAriane() {
    const main = document.querySelector('main.page');
    const chemin = location.pathname.replace(/\/+$/, '') || '/';
    const page = PAGES.find((p) => p.motif.test(chemin));
    if (!main || !page)
        return;
    const titre = main.querySelector('h1')?.textContent?.trim() ?? '';
    const nav = document.createElement('nav');
    nav.className = 'fil-ariane capitales';
    nav.setAttribute('aria-label', "Fil d'Ariane");
    const liste = document.createElement('ol');
    liste.append(maillon('Accueil', lienAccueil()), maillon(page.libelle(titre)));
    nav.append(liste);
    main.prepend(nav);
}
