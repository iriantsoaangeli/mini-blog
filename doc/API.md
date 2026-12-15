# API miniblog — v1

Contrat de l'API JSON de miniblog. Les routes `/api/v1` décrites ici **ne sont pas encore déclarées** dans `app/config/routes.php` ; la colonne « Contrôleur » du §8 indique, pour chaque route, si la méthode sait déjà répondre en JSON (`$isJson = true`) ou reste à brancher.

---

## 1. Généralités

| Point | Règle |
|---|---|
| Adresse de base | `/api/v1` |
| Format | Corps envoyés et reçus en JSON, UTF-8. Envoyer `Content-Type: application/json` avec un corps |
| Authentification | Session du site (cookie `PHPSESSID`), ouverte par `POST /api/v1/login` |
| Jeton CSRF | En-tête `X-CSRF-Token` sur **toutes** les requêtes sauf `POST /login` ; le jeton est donné par la réponse du login |
| Dates | Chaînes `"AAAA-MM-JJ HH:MM:SS"`, en **UTC** (`datetime('now')` de SQLite) |
| Identifiants | Entiers dans le chemin (`/publications/12`) ; tout autre format → 404 |
| Langue des messages d'erreur | Celle des préférences du user connecté (fr, en, de), français pour un visiteur |

### Versionnement

- La version est dans l'URL : `/api/v1/...`.
- Un changement **compatible** (nouveau champ dans une réponse, nouveau paramètre facultatif, nouvelle route) reste en v1.
- Un changement **cassant** (champ renommé ou retiré, type changé, enveloppe de réponse modifiée, code de statut changé) ouvre une `/api/v2`. La v1 continue de fonctionner pendant la transition.
- Une version en fin de vie le signale dans chaque réponse par les en-têtes `Deprecation` (date de dépréciation), `Sunset` (date de retrait) et `Link: <...>; rel="successor-version"`.
- Une version inconnue (`/api/v9/...`) → `404`.

### Pagination et filtres (listes de publications)

| Paramètre | Valeurs | Défaut | Valeur hors liste |
|---|---|---|---|
| `page` | entier ≥ 1 | 1 | `0`, `abc` → 1 ; au-delà de la dernière page → dernière page |
| `parPage` | 3, 5, 10 | 5 | → 5 |
| `tri` | `asc`, `desc` (par date de publication) | `desc` | → `desc` |
| `filtre` | `periode-1`, `periode-7`, `periode-30`, `periode-365` (jours) ou `user-{id}` | aucun | ignoré |
| `q` | texte recherché, 100 caractères max (coupé au-delà) | aucun | — |
| `dans` | `contenu` (texte des publications) ou `user` (nom de l'auteur) | `contenu` | → `contenu` |

Objet `pagination` renvoyé avec chaque liste :

```json
{ "page": 1, "pages": 12, "parPage": 5, "total": 58 }
```

---

## 2. Authentification

### `POST /api/v1/login`

Pas de jeton CSRF (c'est cette route qui le donne).

Corps attendu :

```json
{ "email": "rakoto@miniblog.local", "password": "********" }
```

Réponse `200` :

```json
{
  "user": { "id": 2, "username": "rakoto", "email": "rakoto@miniblog.local", "activite_id": 1, "role_id": 2,
            "date_creation": "2025-01-01 09:00:00", "date_derniere_connexion": "2026-12-15 11:40:00", "email_certifie": 0 },
  "csrf": "81856a90a2458e33fbcbb602d08e580ec99a68e754d3c779a479bd782d4ead58"
}
```

Le cookie de session est posé dans la même réponse. Le client garde le cookie **et** le jeton ; le jeton accompagne ensuite chaque requête dans `X-CSRF-Token`.

| Code | Cause |
|---|---|
| 400 | Corps absent ou pas en JSON |
| 401 | Email ou mot de passe incorrect |
| 403 | Compte suspendu |
| 429 | Trop d'échecs : plus de 5 en 1 minute pour ce couple (email, IP), bloqué 15 minutes |

### `POST /api/v1/logout`

Ferme la session et invalide le jeton CSRF. Réponse `204`, sans corps.

---

## 3. Publications

Tables : `publication`, `statut_publication` (historique des statuts).

Règles métier :
- Lecture réservée aux connectés.
- Une publication supprimée, ou dont l'auteur est suspendu, est introuvable (`404`) sauf pour l'admin.
- Texte : 1 à 1000 caractères après suppression des espaces de début et de fin.
- Seul l'**auteur** modifie ; l'**auteur ou l'admin** supprime.
- Suppression = changement de statut (`status_id` 2), avec une ligne d'historique ; `admin_id` est rempli quand c'est l'admin qui supprime. La suppression définitive est réservée à la corbeille (§3.6).
- L'image jointe n'est pas gérée par l'API (formulaire du site uniquement).

### 3.1 `GET /api/v1/publications` — fil

Paramètres : ceux du §1 (pagination et filtres). Seules les publications visibles (statut publié, auteur actif) sont listées.

Réponse `200` :

```json
{
  "publications": [
    { "id": 1385, "user_id": 166, "texte": "Magnifique", "date_publication": "2026-12-11 12:27:28",
      "status_id": 1, "fichier": null, "username": "narovana" }
  ],
  "pagination": { "page": 1, "pages": 443, "parPage": 3, "total": 1327 }
}
```

### 3.2 `GET /api/v1/publications/{id}` — détail

Réponse `200` :

```json
{
  "post": { "id": 1386, "user_id": 2, "texte": "essai json", "date_publication": "2026-12-15 11:40:00",
            "status_id": 1, "fichier": null, "username": "rakoto", "activite_id": 1 },
  "commentaires": [
    { "id": 539, "publication_id": 1386, "user_id": 2, "content": "com json",
      "date_commentaire": "2026-12-15 11:40:00", "status_id": 1, "username": "rakoto", "peutSupprimer": true }
  ],
  "peutSupprimer": true,
  "peutModifier": true,
  "historique": []
}
```

- `peutSupprimer`, `peutModifier` : droits du user connecté.
- `historique` : rempli pour l'admin seulement, du plus récent au plus ancien :
  `[{ "date_changement": "2026-12-15 11:40:00", "ancien": "publié", "admin": null }]` (`admin` : nom de l'admin, `null` si c'est l'auteur).
- `commentaires` : seulement les commentaires publiés d'auteurs actifs.

### 3.3 `POST /api/v1/publications` — publier

Corps attendu : `{ "texte": "Bonjour à tous" }`

Réponse `201` : la publication créée (même forme que `post` au §3.2).

### 3.4 `PUT /api/v1/publications/{id}` — modifier le texte

Corps attendu : `{ "texte": "Nouveau texte" }`

Réponse `200` : la publication modifiée.

### 3.5 `DELETE /api/v1/publications/{id}` — supprimer

Réponse `204`, sans corps.

### 3.6 Corbeille (admin)

| Route | Effet | Succès |
|---|---|---|
| `GET /api/v1/corbeille?page=&parPage=` | Publications supprimées, avec date de suppression | `200` `{ "publications": [...], "pagination": {...} }` |
| `POST /api/v1/corbeille/{id}/restaurer` | Repasse la publication en statut publié (ligne d'historique) | `200` publication |
| `DELETE /api/v1/corbeille/{id}` | Suppression définitive, seulement si déjà dans la corbeille : la ligne, son historique (cascade) et l'image ; l'action est journalisée dans `app/log/corbeille.log` | `204` |

Éléments d'une liste de corbeille : `{ "id", "texte", "date_publication", "username", "supprimee_le" }`.

---

## 4. Commentaires

Tables : `comment`, `comment_statut` (historique des statuts).

Règles métier :
- Contenu : 1 à 500 caractères après suppression des espaces de début et de fin.
- On ne commente qu'une publication visible (publiée, auteur actif).
- Pas de modification d'un commentaire (aucune fonction dans le modèle).
- **Auteur ou admin** supprime ; suppression = changement de statut, avec historique.

### 4.1 `POST /api/v1/publications/{id}/commentaires` — commenter

Corps attendu : `{ "contenu": "Bien vu !" }`

Réponse `201` :

```json
{ "id": 539, "publication_id": 1386, "user_id": 2, "content": "Bien vu !",
  "date_commentaire": "2026-12-15 11:40:00", "status_id": 1 }
```

À noter : le corps envoyé s'appelle `contenu`, le champ renvoyé `content` (nom de la colonne).

La liste des commentaires d'une publication est dans son détail (§3.2).

### 4.2 `DELETE /api/v1/commentaires/{id}` — supprimer

Réponse `204`, sans corps.

### 4.3 `GET /api/v1/commentaires/{id}/historique` — historique des statuts (admin)

Réponse `200` :

```json
[ { "id": 12, "comment_id": 539, "date_changement": "2026-12-15 11:41:00", "ancien_status": 1, "admin_id": 1, "libelle": "publié" } ]
```

---

## 5. Utilisateurs

Tables : `user`, `user_activite` (historique suspension / réactivation).

Règles métier :
- Aucun champ `password` dans aucune réponse.
- Pas de suppression de compte : un compte est **suspendu** (`activite_id` 2) ou **réactivé** (`activite_id` 1), par l'admin uniquement, jamais sur son propre compte.
- Un compte suspendu ne peut plus se connecter ; sa session en cours est fermée à la requête suivante.
- L'espace d'un user n'est visible que par lui-même et par l'admin.
- Le rôle n'est jamais modifiable par l'API.

### 5.1 `GET /api/v1/users/{id}` — espace d'un user

Paramètres : `page`, `parPage`, `tri`, `filtre` (`periode-N` seulement) du §1.

Réponse `200` :

```json
{
  "user": { "id": 2, "username": "rakoto", "email": "rakoto@miniblog.local", "activite_id": 1, "role_id": 2,
            "date_creation": "2025-01-01 09:00:00", "date_derniere_connexion": "2026-12-15 11:40:00", "email_certifie": 0 },
  "publications": [ { "id": 1124, "user_id": 2, "texte": "petite pause, il fait beau.", "date_publication": "...",
                      "status_id": 1, "fichier": null } ],
  "pagination": { "page": 1, "pages": 4, "parPage": 5, "total": 20 },
  "historique": [ { "date_changement": "2026-12-15 11:40:00", "ancien": "actif", "admin": "admin" } ]
}
```

`historique` est rempli pour l'admin seulement (`ancien` : état avant le changement ; `admin` : qui l'a fait).

### 5.2 `GET /api/v1/users` — liste des comptes (admin)

Paramètres : `page`, `parPage`. Les comptes admin ne sont pas listés.

Réponse `200` :

```json
{
  "users": [ { "id": 2, "username": "rakoto", "email": "rakoto@miniblog.local", "date_creation": "2025-01-01 09:00:00",
               "activite_id": 1, "activite": "actif", "nb_publications": 20 } ],
  "pagination": { "page": 1, "pages": 33, "parPage": 5, "total": 165 }
}
```

### 5.3 `POST /api/v1/users/{id}/suspendre` et `POST /api/v1/users/{id}/reactiver` (admin)

Pas de corps. Réponse `200` : le user après changement (même forme que `user` au §5.1).

---

## 6. Préférences, thèmes, langues

Tables : `user_preference` ; `themes` et `langues` en **lecture seule**.

Règles métier : seuls les thèmes dont le fichier CSS existe et les langues dont le fichier de textes existe peuvent être choisis. Les préférences s'appliquent dès la réponse suivante (session).

| Route | Effet | Succès |
|---|---|---|
| `GET /api/v1/preferences` | Préférences du user connecté | `200` `{ "theme": "sombre", "langue": "fr" }` |
| `PUT /api/v1/preferences/theme/{id}` | Change le thème | `200` préférences |
| `PUT /api/v1/preferences/langue/{id}` | Change la langue | `200` préférences |
| `GET /api/v1/themes` | Thèmes disponibles | `200` `[{ "id": 2, "nom": "sombre" }]` |
| `GET /api/v1/langues` | Langues disponibles | `200` `[{ "id": 1, "code": "fr", "nom": "Français" }]` |

Un user qui n'a rien choisi reçoit les valeurs par défaut : `{ "theme": "clair", "langue": "fr" }`.

---

## 7. Erreurs

Toute erreur renvoie le code HTTP et un corps :

```json
{ "erreur": "Le texte doit contenir entre 1 et 1000 caractères." }
```

Le message vient des fichiers `app/lang/` (langue du user) ; c'est le **code HTTP** qui porte la cause, le message est pour l'affichage.

| Code | Sens | Causes possibles |
|---|---|---|
| 200 | Succès avec corps | Lecture, modification, suspension / réactivation, préférences, login |
| 201 | Créé | Publication, commentaire |
| 204 | Succès sans corps | Suppression, logout |
| 400 | Requête invalide | Corps absent ou JSON mal formé ; texte vide ou > 1000 caractères ; commentaire vide ou > 500 caractères |
| 401 | Non connecté | Pas de cookie de session, session expirée (2 h d'inactivité), mauvais identifiants au login |
| 403 | Interdit | Jeton CSRF absent ou faux ; compte suspendu ; route admin sans être admin ; modifier la publication d'un autre ; supprimer la publication ou le commentaire d'un autre (sans être admin) ; voir l'espace d'un autre (sans être admin) ; se suspendre soi-même |
| 404 | Introuvable | Id inexistant ; publication supprimée ou d'un auteur suspendu (non-admin) ; publication ou commentaire déjà supprimé ; thème ou langue indisponible ; route ou version inconnue |
| 405 | Verbe non permis | Ex. `PATCH /publications/1` ; l'en-tête `Allow` liste les verbes acceptés |
| 429 | Trop de tentatives | Login : plus de 5 échecs en 1 minute → bloqué 15 minutes |
| 500 | Erreur serveur | Erreur inattendue ; le détail est dans le log (Tracy), jamais dans la réponse |

---

## 8. Correspondance routes → contrôleurs

« Prêt » : la méthode a déjà `bool $isJson = false` et renvoie le JSON décrit ici. « À brancher » : la fonction existe dans le modèle ou le service, il manque la méthode de contrôleur ou sa sortie JSON.

| Route | Contrôleur | État |
|---|---|---|
| `POST /login`, `POST /logout` | `AuthController::login` / `logout` | À brancher (réponse JSON + jeton) |
| `GET /publications` | `PublicationController::accueil` | Prêt |
| `GET /publications/{id}` | `PublicationController::detail` | Prêt |
| `POST /publications` | `PublicationController::publier` | Prêt |
| `PUT /publications/{id}` | `PublicationController::modifier` | Prêt |
| `DELETE /publications/{id}` | `PublicationController::supprimer` | Prêt |
| `GET /corbeille`, `POST /corbeille/{id}/restaurer`, `DELETE /corbeille/{id}` | `DashboardController::corbeille` / `restaurer` / `supprimerDefinitivement` | À brancher |
| `POST /publications/{id}/commentaires` | `CommentController::commenter` | Prêt |
| `DELETE /commentaires/{id}` | `CommentController::supprimer` | Prêt |
| `GET /commentaires/{id}/historique` | `CommentService::historiqueStatut` | À brancher (pas de méthode de contrôleur) |
| `GET /users/{id}` | `UserController::espace` | Prêt |
| `GET /users` | `UserModel::listerPourAdmin` + `compter` | À brancher (seulement dans `DashboardController::index`) |
| `POST /users/{id}/suspendre`, `/reactiver` | `UserController::suspendre` / `reactiver` | Prêt |
| `GET /preferences` | `UserService::getPreferences` | À brancher (pas de méthode de contrôleur) |
| `PUT /preferences/theme/{id}`, `/langue/{id}` | `UserController::changeTheme` / `changeLangue` | Prêt |
| `GET /themes`, `GET /langues` | `UserService::getThemesDisponibles` / `getLanguesDisponibles` | À brancher |

Écarts entre l'état actuel des contrôleurs et ce contrat :
- **Erreurs** : en mode `$isJson`, les contrôleurs renvoient encore la page d'erreur HTML (`afficherErreur`, `notFound`, redirection `/login`). Le format du §7 reste à mettre en place.
- **CSRF** : `csrfValide()` lit le champ `csrf` du corps ; l'API le lira dans l'en-tête `X-CSRF-Token` (groupe de middleware API, cf. todo).
- **Login** : les messages d'échec de `AuthService` sont écrits en dur en français, pas dans `app/lang/`.

---

## 9. Hors v1

- **Inscription** (`UserModel::creer`) : la règle « jeton CSRF partout sauf login » bloquerait un visiteur, qui n'a pas encore de jeton. À trancher avant de l'ouvrir dans l'API (exception comme le login, ou inscription réservée au site).
- **Mot de passe, email, certification** : formulaires du site uniquement (liens envoyés par mail).
- **Image jointe** à une publication.
- **Tableau de bord admin** (indicateurs, graphiques).
