# Demon Sword UI

Thème sombre **Bloodshot Demon King** / thème clair **Blue Moon Sword Master**, avec boutons, icônes liées au thème, interrupteur animé, et deux styles globaux activables : **neumorphisme** et **glassmorphisme** (`false` par défaut).

## Fichiers
- `demon-sword.css` : thèmes, boutons, cartes, pastilles d'icônes, interrupteur, styles néo/verre
- `demon-sword.js` : API + web components `<ds-theme-toggle>` et `<ds-icon>`
- `demo.html` : page d'exemple (ouvre-la via un serveur local, ex. `npx serve`)

## Intégration

### HTML / PHP (CodeIgniter, FlightPHP…)
```html
<link rel="stylesheet" href="/demon-sword/demon-sword.css">
<script type="module" src="/demon-sword/demon-sword.js"></script>

<ds-theme-toggle></ds-theme-toggle>
<button class="ds-btn ds-btn--primary"><ds-icon name="aura"></ds-icon> Invoquer</button>
```

### Vue (Vite / Ionic Vue)
```js
// main.js
import './demon-sword/demon-sword.css';
import { initTheme } from './demon-sword/demon-sword.js';
initTheme({ neumorphism: false, glassmorphism: true });
```
```js
// vite.config.js : déclarer les balises ds-* comme web components
vue({ template: { compilerOptions: { isCustomElement: tag => tag.startsWith('ds-') } } })
```

### React
```jsx
import './demon-sword/demon-sword.css';
import { toggleTheme, setStyle } from './demon-sword/demon-sword.js';

<ds-theme-toggle />
<button className="ds-btn ds-btn--primary" onClick={() => setStyle({ glassmorphism: true })}>Verre</button>
```

## Styles globaux : neumorphisme / glassmorphisme
Ces options changent l'apparence de **tous** les composants (cartes, boutons, pastilles, interrupteur). Elles valent `false` par défaut.

**Par HTML** (sans JS) :
```html
<html data-theme="demon" data-neu="false" data-glass="true">
```

**Par JS** :
```js
setStyle({ neumorphism: true });                       // active le néo
setStyle({ glassmorphism: true, neumorphism: false }); // verre seul
getStyle();  // { neumorphism: false, glassmorphism: true }
```
Les deux peuvent être actifs ensemble (verre + ombres douces).
Pour bien voir le verre, il faut quelque chose derrière : mets la classe `ds-backdrop` sur `<body>` ou sur un conteneur.

## API complète
```js
import {
  THEMES, initTheme, setTheme, toggleTheme, getTheme,
  setStyle, getStyle, onThemeChange, icon, icons, themedIcons
} from './demon-sword.js';

initTheme({ defaultTheme: 'demon', neumorphism: false, glassmorphism: false });
setTheme('sword');           // 'demon' | 'sword'
toggleTheme();               // renvoie le nouveau thème
const off = onThemeChange(({ theme, neumorphism, glassmorphism }) => { /* ... */ });
el.innerHTML = icon('emblem');  // SVG en chaîne (suit le thème actuel)
```
Le choix du thème et des styles est enregistré dans le navigateur. Priorité au démarrage : options de `initTheme` > attributs `data-*` du `<html>` > choix enregistré > défaut.

## Composants
| Classe | Rôle |
|---|---|
| `ds-btn` | base des boutons |
| `ds-btn--primary` / `--accent` / `--ghost` / `--soft` | variantes |
| `ds-btn--icon` | bouton carré/rond pour une seule icône |
| `ds-btn--sm` / `--lg` | tailles |
| `ds-card` | carte / conteneur |
| `ds-badge` / `ds-badge--lg` | pastille d'icône (hexagone côté démon, cercle côté épée) |
| `ds-backdrop` | fond décoratif (utile pour le verre) |

Position de l'icône dans un bouton : mets `<ds-icon>` **avant** le texte pour une icône en tête, **après** pour une icône en fin (elle glisse au survol, idéal pour `arrow`).

## Icônes
**Liées au thème** (changent toutes seules) :

| Nom | Demon King | Sword Master |
|---|---|---|
| `emblem` | demon-crown | sword |
| `celestial` | blood-moon | blue-moon |
| `aura` | hellfire | slash |
| `guard` | fang-skull | moon-shield |
| `sigil` | bloodshot-eye | crossed-swords |

**Fixes** : `demon-crown`, `bloodshot-eye`, `blood-moon`, `hellfire`, `fang-skull`, `sword`, `crossed-swords`, `blue-moon`, `moon-shield`, `slash`, `sparkle`, `arrow`, `check`, `close`, `plus`.

Taille personnalisée : `<ds-icon name="sword" size="2rem"></ds-icon>`.

## Éviter le flash au chargement
À mettre dans le `<head>`, avant le CSS :
```html
<script>try{var d=document.documentElement,s=JSON.parse(localStorage.getItem('ds-style')||'{}');d.dataset.theme=localStorage.getItem('ds-theme')||(matchMedia('(prefers-color-scheme: light)').matches?'sword':'demon');d.dataset.neu=!!s.neumorphism;d.dataset.glass=!!s.glassmorphism}catch(e){}</script>
```

## Personnaliser
- Couleurs, dégradés, `--ds-radius`, `--ds-font` : variables `--ds-*` en haut du CSS.
- Vitesse de l'interrupteur : `--_dur` dans `.ds-toggle` (1.1s par défaut).

---

# Connexion / Inscription : `<ds-auth>`

Carte à deux panneaux : **Connexion** à gauche, **Inscription** à droite. Un voile coloré glisse de l'un à l'autre. Le composant suit le thème (démon/épée) et les styles néo/verre. Sur un petit écran (moins de 700 px de large), le voile devient un bandeau en haut et les formulaires s'empilent.

## Fichiers en plus
- `demon-sword-auth.css` (à charger **après** `demon-sword.css`)
- `demon-sword-auth.js` (importe `demon-sword.js` tout seul)
- `demo-auth.html`

## Intégration
```html
<link rel="stylesheet" href="/demon-sword/demon-sword.css">
<link rel="stylesheet" href="/demon-sword/demon-sword-auth.css">
<script type="module" src="/demon-sword/demon-sword-auth.js"></script>

<ds-auth mode="login" toggle></ds-auth>
```

### Option A — envoi classique vers PHP (CodeIgniter, FlightPHP…)
```php
<ds-auth mode="login"
  action-login="<?= site_url('auth/login') ?>"
  action-register="<?= site_url('auth/register') ?>"
  forgot-href="<?= site_url('auth/forgot') ?>"
  csrf-name="<?= csrf_token() ?>" csrf-value="<?= csrf_hash() ?>">
</ds-auth>
```
Les formulaires partent en `POST`. Champs reçus :
- connexion : `email`, `password`, `remember` (vaut `1` si coché)
- inscription : `name`, `email`, `password`, `password_confirm`

### Option B — en JS (fetch, Firebase, API…)
Sans `action-*`, le composant n'envoie rien lui-même et émet un événement :
```js
const auth = document.querySelector('ds-auth');

auth.addEventListener('ds-login', async (e) => {
  const { email, password, remember } = e.detail;
  auth.setLoading(true);
  try { await monApi.login(email, password); }
  catch (err) { auth.setError('Identifiants incorrects.'); }
});

auth.addEventListener('ds-register', async (e) => {
  const { name, email, password } = e.detail;   // la confirmation est déjà vérifiée
  /* ... */
});

auth.addEventListener('ds-forgot', (e) => console.log('Oubli pour', e.detail.email));
auth.addEventListener('ds-modechange', (e) => console.log(e.detail.mode)); // 'login' | 'register'
```

## Attributs
| Attribut | Rôle |
|---|---|
| `mode` | `login` (défaut) ou `register` ; le changer anime la bascule |
| `action-login` / `action-register` | URL d'envoi classique en POST |
| `forgot-href` | lien « Mot de passe oublié ? » (sinon : événement `ds-forgot`) |
| `csrf-name` / `csrf-value` | ajoute un champ caché CSRF dans les deux formulaires |
| `toggle` | affiche l'interrupteur de thème dans le voile |

## Méthodes
`setMode('register')`, `toggleMode()`, `setLoading(true|false)`, `setError('message')`, `reset()`.

## Déjà inclus
Validation (champs requis, e-mail, 8 caractères minimum, confirmation identique), messages d'erreur en français, bouton œil pour afficher le mot de passe, jauge de force du mot de passe, état de chargement avec spinner, et le panneau caché ne peut pas recevoir le focus clavier.

## Vitesse de la bascule
Variable `--_dur` dans `.ds-auth` (0.95s par défaut).

---

# Variante carrousel : `<ds-auth-slider>`

Une seule carte, plus compacte. En haut, un bandeau thématisé dont le bas a une pointe de lame côté démon et un arc de lune côté épée. Le titre change avec le formulaire. Dessous, des **onglets Connexion / Inscription** avec un indicateur qui glisse, puis les deux formulaires qui **défilent horizontalement**. La hauteur de la carte s'adapte au formulaire affiché.

Pour changer de formulaire, on peut cliquer sur un onglet, utiliser les flèches ← → du clavier sur les onglets, ou glisser au doigt sur mobile.

## Fichiers en plus
- `demon-sword-auth-slider.css` (à charger **après** `demon-sword.css` et `demon-sword-auth.css`)
- `demon-sword-auth-slider.js` (importe tout seul les autres modules)
- `demo-auth-slider.html`

## Intégration
```html
<link rel="stylesheet" href="/demon-sword/demon-sword.css">
<link rel="stylesheet" href="/demon-sword/demon-sword-auth.css">
<link rel="stylesheet" href="/demon-sword/demon-sword-auth-slider.css">
<script type="module" src="/demon-sword/demon-sword-auth-slider.js"></script>

<ds-auth-slider mode="login" toggle></ds-auth-slider>
```

Il accepte **exactement les mêmes attributs, méthodes et événements** que `<ds-auth>` (`action-login`, `csrf-name`, `ds-login`, `setError()`…). Les deux variantes utilisent les mêmes formulaires, donc ton code PHP ou JS ne change pas : il suffit de changer la balise.

Vitesse de l'animation : variable `--_dur` dans `.ds-slider` (0.9s par défaut).
