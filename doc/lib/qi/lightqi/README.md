# Lightqi UI

Style **éditorial de luxe**, clair : fond ivoire, noir encre, filets or champagne, titres en
Playfair Display, texte en Inter. Beaucoup d'air, champs soulignés, liens qui se soulignent au survol.
C'est le design d'origine de miniblog (avant Demon Sword).

## Fichiers
- `lightqi.css` : variables, base, en-tête, boutons, champs, filtres en pilules, posts, messages, formulaires, zone d'écriture, commentaires, bandeau admin
- `lightqi.js` : confirmation avant suppression, filtres envoyés au changement, fermeture des messages
- `demo.html` : page d'exemple (ouvre-la via un serveur local, ex. `npx serve` ou `php -S localhost:8000`)
- `lightqi-auth.css` / `.js` + `demo-auth.html` : connexion / inscription à **deux faces** avec volet (voir plus bas)
- `lightqi-auth-slider.css` / `.js` + `demo-auth-slider.html` : connexion / inscription en **onglets** (voir plus bas)

## Intégration

### HTML / PHP (CodeIgniter, FlightPHP…)
```html
<link rel="stylesheet" href="/lightqi/lightqi.css">
<script type="module" src="/lightqi/lightqi.js"></script>

<body>
  <header class="entete">…</header>
  <main class="page">
    <h1 class="page__titre">Titre</h1>
    …
  </main>
</body>
```
Les polices Google sont importées en haut de `lightqi.css`. Si tu les charges déjà avec un `<link>`, retire la ligne `@import`.

### Vue (Vite / Ionic Vue) · React
```js
import './lightqi/lightqi.css';
import './lightqi/lightqi.js';          // active tout
```
Pour choisir ce qui s'active, mets `data-lq-manual` sur `<html>` puis :
```js
import { initConfirmation, initFiltres, initMessages, initLightqi } from './lightqi/lightqi.js';
initConfirmation();
```
Chaque fonction ne s'active qu'une fois, même si tu l'appelles deux fois.

## Personnaliser
Tout est dans le bloc `:root` en haut de `lightqi.css` :

| Variable | Rôle | Défaut |
|---|---|---|
| `--couleur-fond` | fond de page | `#FAF7F2` ivoire |
| `--couleur-texte` | texte, boutons pleins | `#1A1A1A` noir encre |
| `--couleur-secondaire` | dates, libellés | `#8A8178` taupe |
| `--couleur-accent` | liens, focus, filets | `#B89B5E` or champagne |
| `--couleur-danger` | suppression, erreurs | `#A4473B` |
| `--couleur-succes` | messages de succès | `#5E7A55` |
| `--couleur-filet` / `--couleur-ombre` | traits, ombres | |
| `--police-titre` / `--police-texte` | polices | Playfair Display / Inter |
| `--taille-titre-page`, `--taille-corps-post` | tailles | |
| `--largeur-contenu` | largeur de `.page` | `680px` |
| `--espace-xs` … `--espace-xl` | espacements | `.5rem` … `4rem` |
| `--rayon` | coins | `4px` |
| `--duree`, `--duree-apparition`, `--courbe` | animations | `250ms`, `500ms`, `ease-out` |

Une palette différente sur une seule zone : redéfinis les variables sur un conteneur
(`.ma-zone { --couleur-accent: #3d7bd9; }`), tout ce qui est dedans suit.

## Composants

### Mise en page
| Classe | Rôle |
|---|---|
| `entete`, `entete__logo`, `entete__nav`, `entete__lien`, `entete__form` | en-tête ; `entete__form` aligne un logout en `<form method="post">` |
| `page`, `page__titre` | contenu centré ; grand titre suivi d'un filet doré |
| `section__titre` | titre de section |
| `capitales` | petites capitales espacées (auteurs, dates, libellés) |
| `visuellement-cache` | texte pour lecteurs d'écran seulement |

### Boutons et liens
| Classe | Rôle |
|---|---|
| `bouton` | bouton plein noir, or au survol ; `:disabled` = envoi en cours |
| `bouton--contour` | contour (Annuler, Réactiver) |
| `bouton--danger` | action lourde (Suspendre) |
| `lien-discret` | lien taupe (Retour, Joindre un fichier) ; accepte un `<svg>` |
| `lien-supprimer` dans `form-supprimer` | « delete? », rouge au survol |
| `lien-modifier` | « edit », or au survol |
| `actions` | rangée `edit · delete?` |
| `etat` / `etat--danger` | pastille d'état (texte + couleur, jamais la couleur seule) |

### Champs et formulaires
| Classe | Rôle |
|---|---|
| `champ` | input / textarea soulignés, or au focus |
| `champ--erreur` | trait rouge |
| `formulaire`, `formulaire__groupe`, `formulaire__libelle`, `formulaire__erreur` | formulaire en grille, une erreur sous chaque champ |
| `formulaire__actions`, `formulaire__liens` | bouton + liens secondaires |
| `filtres`, `filtres__libelle`, `pilule-select` | filtre en pilule |
| `pilule`, `pilule__radio`, `pilule__texte` | boutons radio en pilules (asc / desc) |

### Contenu
| Classe | Rôle |
|---|---|
| `posts`, `post` | liste de blocs éditoriaux, apparition en cascade, levée au survol |
| `post__auteur` (`--moi`) | auteur ; `--moi` en or (« IT's YOU !!! ») |
| `post__lien` | lien qui couvre tout le bloc (les boutons du pied restent cliquables) |
| `post__texte`, `post__pied`, `post__date`, `post__image` | |
| `post--seul` | post sur sa page détail (non cliquable, texte plus grand) |
| `vide` | message « liste vide » en italique |
| `message` + `--succes` / `--erreur`, `message__texte`, `message__fermer` | message avec filet à gauche, fermable |
| `partage`, `partage__pied`, `partage__erreur`, `partage__actions` | zone d'écriture (textarea + envoyer) |
| `partage__joindre` (`--actif`), `partage__fichier`, `partage__fichier-nom` | « Joindre un fichier » : `<label>` qui contient un `<input type="file">` caché |
| `commentaires`, `commentaires__titre`, `commentaires__liste` | bloc commentaires |
| `commentaire`, `commentaire__auteur`, `commentaire__texte`, `commentaire__pied`, `commentaire__date` | commentaire décalé avec filet doré |
| `commentaire-form`, `commentaire-form__pied`, `commentaire-form__erreur` | ajout d'un commentaire |
| `espace__admin` | bandeau admin (état + Suspendre / Réactiver) |
| `detail__retour` | lien Retour au-dessus du titre |

## Comportements JS
| Balisage | Effet |
|---|---|
| `<form data-confirm="Supprimer ?">` | demande confirmation ; puis désactive les boutons (pas de double envoi) |
| tout `<form>` envoyé | ses boutons sont désactivés juste après l'envoi |
| `<form data-auto-submit>` | s'envoie quand un `<select>` ou un radio change |
| `<button class="message__fermer">` | retire le `.message` parent |

## Exemple : une carte de post
```html
<ul class="posts">
  <li class="post">
    <a class="post__auteur capitales" href="/?filtre=user-2">rakoto</a>
    <a class="post__lien" href="/publication/1"><p class="post__texte">Bonjour</p></a>
    <div class="post__pied">
      <time class="post__date capitales" datetime="2025-01-01">1 janvier 2025</time>
      <form class="form-supprimer" method="post" action="/publication/1/supprimer" data-confirm="Supprimer ?">
        <button class="lien-supprimer" type="submit">delete?</button>
      </form>
    </div>
  </li>
</ul>
```

## Accessibilité et mouvement
- Focus visible partout (filet or).
- `prefers-reduced-motion` : animations et transitions coupées.
- Moins de 600 px de large : en-tête et marges resserrés.

---

# Connexion / Inscription

Deux variantes, mêmes attributs, même JS de base. Contrairement à `<ds-auth>` de Demon Sword,
**le HTML est écrit dans la page** (rendu par PHP) :
- tes noms de champs restent les tiens (`username`, `confirmation`…) ;
- les erreurs par champ (`formulaire__erreur`) et la saisie gardée après une erreur marchent ;
- sans JS, tout marche encore : `data-cote` ouvre la bonne face, les liens `href="/signup"` changent de page.

Les champs sont les `.champ` soulignés de `lightqi.css`, les envois des `<form method="post">` classiques.

## Variante 1 : deux faces + volet (`auth`)
Connexion à gauche, Inscription à droite, un volet noir encre glisse sur la face inactive
(même principe que l'`auth-slider` de Gestion Med). Moins de 760 px : une face à la fois,
le volet devient un bandeau sous le formulaire.

```html
<link rel="stylesheet" href="/lightqi/lightqi.css">
<link rel="stylesheet" href="/lightqi/lightqi-auth.css">
<script type="module" src="/lightqi/lightqi-auth.js"></script>
```

Structure (voir `demo-auth.html` pour le détail des formulaires) :
```html
<div class="auth" data-auth data-cote="<?= $cote ?>" data-url-login="/login" data-url-signup="/signup">
  <section class="auth__face" data-face="login">  <h2 class="auth__titre">Connexion</h2>   <form class="formulaire">…</form> </section>
  <section class="auth__face" data-face="signup"> <h2 class="auth__titre">Inscription</h2> <form class="formulaire">…</form> </section>
  <div class="auth__volet">
    <div class="auth__panneau" data-panneau="vers-signup">
      <span class="auth__panneau-surtitre capitales">Nouveau ?</span>
      <p class="auth__panneau-titre">Pas encore de compte ?</p>
      <p>…</p>
      <a class="bouton" href="/signup" data-montrer="signup">Créer un compte</a>
    </div>
    <div class="auth__panneau" data-panneau="vers-login">… data-montrer="login" …</div>
  </div>
</div>
```

Réglages en haut de `lightqi-auth.css` : `--auth-hauteur`, `--auth-largeur`, `--auth-padding`,
`--auth-largeur-form`, `--auth-fond`, `--auth-volet-fond`, `--auth-volet-texte`, `--auth-volet-accent`,
`--auth-duree`, `--auth-courbe`, `--auth-decalage`.

## Variante 2 : onglets (`onglets-auth`)
Une carte compacte : bandeau noir encre dont le titre change, onglets soulignés d'un filet or qui glisse,
formulaires qui défilent. La hauteur suit le formulaire affiché. Flèches ← → sur les onglets, glisser au doigt sur mobile.

```html
<link rel="stylesheet" href="/lightqi/lightqi.css">
<link rel="stylesheet" href="/lightqi/lightqi-auth.css">          <!-- .mdp, bouton pleine largeur -->
<link rel="stylesheet" href="/lightqi/lightqi-auth-slider.css">
<script type="module" src="/lightqi/lightqi-auth-slider.js"></script>  <!-- importe lightqi-auth.js tout seul -->
```

Structure (voir `demo-auth-slider.html`) :
```html
<div class="onglets-auth" data-auth-onglets data-cote="login">
  <header class="onglets-auth__tete">
    <span class="onglets-auth__surtitre capitales">miniblog</span>
    <div class="onglets-auth__echange">
      <h1 class="onglets-auth__titre" data-pour="login">Bon retour parmi nous</h1>
      <h1 class="onglets-auth__titre" data-pour="signup">Rejoins la lecture</h1>
    </div>
  </header>
  <div class="onglets-auth__corps">
    <div class="onglets-auth__onglets" role="tablist">
      <span class="onglets-auth__filet" aria-hidden="true"></span>
      <button class="onglets-auth__onglet" type="button" role="tab" id="onglet-login" aria-controls="face-login" data-montrer="login">Connexion</button>
      <button class="onglets-auth__onglet" type="button" role="tab" id="onglet-signup" aria-controls="face-signup" data-montrer="signup">Inscription</button>
    </div>
    <div class="onglets-auth__fenetre"><div class="onglets-auth__rail">
      <section class="onglets-auth__volet" data-face="login"  role="tabpanel" id="face-login"  aria-labelledby="onglet-login"><form class="formulaire">…</form></section>
      <section class="onglets-auth__volet" data-face="signup" role="tabpanel" id="face-signup" aria-labelledby="onglet-signup"><form class="formulaire">…</form></section>
    </div></div>
    <div class="onglets-auth__echange onglets-auth__pied">
      <p data-pour="login">Pas encore de compte ? <button class="onglets-auth__lien" type="button" data-montrer="signup">S'inscrire</button></p>
      <p data-pour="signup">Déjà un compte ? <button class="onglets-auth__lien" type="button" data-montrer="login">Se connecter</button></p>
    </div>
  </div>
</div>
```

Réglages en haut de `lightqi-auth-slider.css` : `--oa-largeur`, `--oa-fond`, `--oa-tete-fond`,
`--oa-tete-texte`, `--oa-accent`, `--oa-padding`, `--oa-duree`, `--oa-courbe`.

## Attributs (les deux variantes)
| Attribut | Où | Effet |
|---|---|---|
| `data-auth` / `data-auth-onglets` | la carte | active le script |
| `data-cote="login"` / `"signup"` | la carte | face ouverte au chargement (choisie par le serveur) |
| `data-url-login` / `data-url-signup` | la carte | l'adresse suit la face (F5 rouvre la même) ; à retirer si tu n'en veux pas |
| `data-face="login"` / `"signup"` | les deux formulaires | |
| `data-panneau="vers-signup"` / `"vers-login"` | panneaux du volet (variante 1) | |
| `data-pour="login"` / `"signup"` | textes dans `.onglets-auth__echange` (variante 2) | texte affiché selon la face |
| `data-montrer="login"` / `"signup"` | n'importe quel lien/bouton | change de face ; hors de la carte : la première carte de la page, ou `data-cible="#id"` |
| `data-voir-mdp` + `aria-controls="id"` | bouton `.mdp__voir` dans un `.mdp` | afficher / masquer le mot de passe (`data-texte-afficher`, `data-texte-masquer` pour changer les mots) |

## JS
```js
import { montrerCote } from './lightqi/lightqi-auth.js';
montrerCote(document.querySelector('.auth'), 'signup');   // change de face depuis ton code

document.addEventListener('lq-cotechange', (e) => console.log(e.detail.cote));  // 'login' | 'signup'
```
La face cachée reçoit `inert` : on ne peut pas l'atteindre au clavier.
Avec `<html data-lq-manual>`, rien ne s'active seul : appelle `initAuth()` ou `initAuthOnglets()`.
