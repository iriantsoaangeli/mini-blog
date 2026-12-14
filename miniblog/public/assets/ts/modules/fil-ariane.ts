// Fil d'Ariane : construit depuis l'URL et inséré en haut de <main class="page">.
// Le dernier maillon reprend le <h1> de la page (le serveur l'a déjà rendu).
// Les textes viennent du serveur : attributs data-fil-* de <main> (common/layout.php).
// Pages absentes de la liste (accueil, landing) : pas de fil.

const PAGES: RegExp[] = [
    /^\/publication\/\d+$/,
    /^\/user\/\d+$/,
    /^\/password\/forgot$/,
    /^\/profil$/,
    /^\/admin$/,
    /^\/admin\/corbeille$/,
];

// Lien « Accueil » : si on vient du fil, on garde ses filtres (?filtre=…&tri=…)
function lienAccueil(): string {
    try {
        const precedente = new URL(document.referrer);
        if (precedente.origin === location.origin && precedente.pathname === '/') {
            return '/' + precedente.search;
        }
    } catch {
        // pas de page précédente
    }
    return '/';
}

function maillon(libelle: string, href?: string): HTMLLIElement {
    const li = document.createElement('li');
    const element = document.createElement(href ? 'a' : 'span');
    element.textContent = libelle;
    if (href) {
        (element as HTMLAnchorElement).href = href;
    } else {
        element.setAttribute('aria-current', 'page');
    }
    li.append(element);
    return li;
}

export function initFilAriane(): void {
    const main = document.querySelector<HTMLElement>('main.page');
    const chemin = location.pathname.replace(/\/+$/, '') || '/';
    if (!main || !PAGES.some((motif) => motif.test(chemin))) return;

    const h1 = main.querySelector('h1')?.textContent?.trim() ?? '';
    // Le <h1> d'une publication est le nom de l'auteur : « Publication de <auteur> »
    const titre = chemin.startsWith('/publication/')
        ? (main.dataset.filPublication ?? '%s').replace('%s', () => h1)
        : h1;

    const nav = document.createElement('nav');
    nav.className = 'fil-ariane capitales';
    nav.setAttribute('aria-label', main.dataset.filTitre ?? '');

    const liste = document.createElement('ol');
    liste.append(maillon(main.dataset.filAccueil ?? '', lienAccueil()), maillon(titre));
    nav.append(liste);

    main.prepend(nav);
}
