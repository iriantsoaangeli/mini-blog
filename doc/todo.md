# TODO — miniblog

Stack : Flight PHP + SQLite + session PHP. Site local uniquement (pas d'envoi d'e-mail).
Sources : `sujet.md`, `app.md`, `afaire/` (maquettes, schéma, metier.md).
Légende : `[ ]` à faire · `[x]` fait · `(?)` à confirmer.

## Décisions prises

| Sujet | Décision |
|---|---|
| Commentaires | Gardés |
| Pièce jointe | Non : retirer « Joindre un fichier » de la maquette |
| Statuts publication / commentaire | `publié`, `supprimé` (pas de modération a priori) |
| Activité utilisateur | = statut du compte (`actif`, `supprimé`) |
| Filtre des listes | Par date ou par utilisateur, tri asc/desc |
| Admin | Supprime n'importe quel user (et publication), accède aux espaces perso de tous |
| E-mails | Aucun envoi (site local) |
| Tableau de bord | Liste des users + liste des publications |
| Authentification | Session PHP |
| Modification d'une publication | Pas pour l'instant |

---

## 0. Mise en place

- [x] `file_path` SQLite dans `config.php` (et `config_sample.php`) → `db/miniblog.sqlite`
- [x] Script `database/schema.sql` : `role`, `activite`, `statut`, `user`, `user_activite`, `publication`, `statut_publication`, `comment`, `comment_statut`
- [x] Script `database/seed.sql` : rôles (`admin`, `user`), statuts (`publié`, `supprimé`), activités (`actif`, `supprimé`), un admin de test
- [x] `PRAGMA foreign_keys = ON` à la connexion (`services.php`)
- [x] Charger `schema.sql` + `seed.sql` dans `db/miniblog.sqlite`
- [ ] Config session (cookie `httponly`, durée de vie, `session_regenerate_id` au login) ; secrets hors du code (`config.php` non versionné)
- [ ] Supprimer `ApiExampleController`, la route `/hello-world` et `welcome.php`
- [ ] Layout commun : header « miniblog » + menu selon le rôle

### Corrections du schéma (schema.png)
- [x] `user.password` : `varchar(50)` → `varchar(255)` (hash bcrypt = 60 caractères)
- [x] `user.email` et `user.username` : `UNIQUE`
- [x] `comment` : ajouter `user_id` (auteur affiché sur la maquette) et `date_commentaire`
- [x] `user` : ajouter `date_creation` (utile pour le tableau de bord)
- [x] Table `login_tentative` : les tentatives de connexion sont gardées en base

---

## 1. Écrans (maquettes existantes)

### `index` — `/` (fil d'actualité)
- [ ] Mettre à jour la maquette : retirer « Joindre un fichier »
- [ ] Formulaire « Share your thoughts » (connecté seulement) : textarea + send
- [ ] Liste des publications `publié` en cartes : auteur, texte, date
- [ ] « IT'S YOU !!! » à la place du nom sur ses propres publications
- [ ] « delete? » visible pour l'auteur ou l'admin
- [ ] Filtre : par date (période) ou par utilisateur + tri asc/desc
- [ ] Pagination côté serveur
- [ ] Message « Aucune publication » si liste vide
- [ ] Filtre/tri/page dans l'URL (`?user=3&du=...&au=...&tri=desc&page=2`)
- [ ] Clic sur une carte → détail ; clic sur un auteur → son espace (admin) (?)

### `detailPost` — `/publication/@id`
- [ ] Auteur, texte, date
- [ ] Commentaires `publié` (auteur + contenu + date)
- [ ] Formulaire d'ajout de commentaire (connecté seulement)
- [ ] « delete? » sur un commentaire pour son auteur ou l'admin
- [ ] Retour vers la liste (en gardant les filtres)
- [ ] 404 si id inexistant ou publication supprimée (sauf admin ?) (?)
- [ ] Une seule requête avec jointures (pas de N+1)

### `userspace` — `/user/@id` (ou `/mon-espace` pour soi)
- [ ] Titre « {username}'s space »
- [ ] Ses publications + filtre par date + tri asc/desc + pagination
- [ ] « delete? » avec confirmation
- [ ] Accès : le propriétaire **ou l'admin** ; sinon 403
- [ ] Historique d'activité du compte (visible admin) (?)

---

## 2. Écrans manquants (à maquetter puis coder)

- [ ] Connexion `/login`
- [ ] Inscription `/signup`
- [ ] Profil et paramètres `/profil`
- [ ] Tableau de bord admin `/admin` : liste des users + liste des publications
- [ ] Corbeille `/admin/corbeille` : publications/comptes supprimés, restaurer ou supprimer définitivement
- [ ] Page 404 (et 403)

---

## 3. Couche Model (`app/Model/`) — d'après metier.md

- [ ] `ReferentielModel` : listerRoles, listerActivites, listerStatuts
- [ ] `UserModel` : trouverParId, trouverParEmail, creer, lister (paginé), modifierActivite
- [ ] `UserActiviteModel` : ajouter, listerParUser
- [ ] `PublicationModel` : trouverParId, lister (filtre date/user, tri, pagination), compter, listerParUser, creer, modifierStatut, supprimerDefinitivement
- [ ] `StatutPublicationModel` : ajouter, listerParPublication
- [ ] `CommentModel` : trouverParId, listerParPublication, creer, modifierStatut
- [ ] `CommentStatutModel` : ajouter, listerParComment
- [ ] Requêtes préparées partout

### Corrections de metier.md
- [ ] Retirer `UserModel.checkUser` : bcrypt est salé, on ne peut pas comparer deux hash. `AuthService.login` fait `trouverParEmail` + `password_verify`
- [ ] `UserService.creerUser` : une seule signature (PHP ne surcharge pas), reçoit le mot de passe en clair et le hashe
- [ ] `CommentModel.creer` / `CommentService.commenter` : ajouter le paramètre `userId`
- [ ] Transactions dans les services (changement de statut + historique = atomique)

---

## 4. Couche Service (`app/Service/`)

- [ ] `AuthService` : register, login (refusé si compte `supprimé`), logout, limite de tentatives
- [ ] `UserService` : creerUser, changerActivite (+ historique), historiqueActivite, supprimerUser (logique, réservé admin), changerMotDePasse (ancien exigé)
- [ ] `PublicationService` : publier, changerStatut (+ historique), historiqueStatut, supprimer, restaurer, supprimerDefinitivement
- [ ] `CommentService` : commenter, changerStatut (+ historique), historiqueStatut
- [ ] Que deviennent les publications d'un user supprimé ? masquées avec lui (?)

---

## 5. Exigences du sujet (10 besoins)

### Besoin 1 — Authentification
- [ ] Inscription
- [ ] Connexion / déconnexion
- [ ] Session PHP avec expiration
- [ ] ~~Mot de passe oublié~~ — hors périmètre (pas d'e-mail, site local) → justifier dans le rapport
- [ ] ~~Vérification de l'e-mail~~ — hors périmètre (idem)
- [ ] Piège : mot de passe hashé (`password_hash`)
- [ ] Piège : message générique « identifiants incorrects »
- [ ] Piège : limite de tentatives — règle à décider (nombre d'essais, durée de blocage, par e-mail et/ou IP) (?)
- [ ] Piège : secret hors du code

### Besoin 2 — Autorisation
- [ ] Rôles `admin` / `user`
- [ ] `AuthMiddleware` (connecté) et `AdminMiddleware` (admin)
- [ ] Droits : supprimer publication/commentaire = auteur ou admin ; supprimer un user = admin ; voir un espace perso = propriétaire ou admin
- [ ] Contrôles côté serveur (pas seulement bouton masqué)
- [ ] Rôle lu en base/session, jamais envoyé par le client
- [ ] Toutes les routes POST protégées (+ jeton CSRF)

### Besoin 3 — Navigation
- [ ] Menu invité : Login, Sign up
- [ ] Menu user : Accueil, Mon espace, Profil, Logout
- [ ] Menu admin : + Tableau de bord, Corbeille
- [ ] Une route par écran
- [ ] Fil d'Ariane
- [ ] Page 404 (`Flight::map('notFound')`)

### Besoin 4 — Liste
- [ ] Cartes de publications ; tableaux pour le tableau de bord
- [ ] Tri asc/desc par date, en SQL
- [ ] Filtres par date et par utilisateur
- [ ] Recherche (filtre user via liste déroulante ou champ, pas de recherche à chaque frappe)
- [ ] Pagination `LIMIT/OFFSET`
- [ ] Message liste vide
- [ ] Filtres conservés dans l'URL

### Besoin 5 — Détail
- [ ] Infos + commentaires + historique des statuts (admin) + actions + retour
- [ ] 404 si id inexistant
- [ ] Pas de N+1
- [ ] Jamais d'email/password exposés
- [ ] URL partageable

### Besoin 6 — Formulaire
- [ ] Champs typés (`email`, `password`, `textarea maxlength`)
- [ ] Validation serveur (+ client en bonus)
- [ ] Erreurs précises par champ
- [ ] Saisie conservée après erreur
- [ ] Anti double envoi (bouton désactivé + CSRF)
- [ ] Boutons Annuler / Enregistrer

### Besoin 7 — Suppression
- [ ] Confirmation avant toute suppression
- [ ] Suppression logique (statut `supprimé` / activité `supprimé`)
- [ ] Corbeille (admin) + restauration
- [ ] Suppression définitive : commentaires et historiques liés gérés (pas d'orphelins)
- [ ] Journal : `statut_publication`, `comment_statut`, `user_activite` (avec `admin_id`)
- [ ] Contrôle de droit côté serveur

### Besoin 8 — Tableau de bord (admin)
- [ ] Liste des users (username, email, date, statut du compte, nb publications) + action supprimer + lien vers leur espace
- [ ] Liste des publications (auteur, extrait, date, statut) + action supprimer
- [ ] Indicateurs en tête : nb users, nb publications, nb commentaires (?)
- [ ] Choix de la période (filtre date)
- [ ] Mêmes requêtes que les listes → totaux cohérents ; date du calcul affichée
- [ ] ~~Graphiques / alertes~~ — non retenus (?)

### Besoin 9 — Profil et paramètres
- [ ] Infos personnelles (username, email)
- [ ] Changement de mot de passe (ancien exigé)
- [ ] Changement d'e-mail (mot de passe exigé, pas de vérif par mail)
- [ ] Rôle non modifiable depuis le profil
- [ ] Préférences / langue / notifications (?)
- [ ] Tout sur `/profil`

### Besoin 10 — Retour utilisateur
- [ ] Messages flash succès / erreur (session, affichés une fois, fermables)
- [ ] Indicateur de chargement sur les boutons
- [ ] État « liste vide »
- [ ] Pas d'erreur technique brute (Tracy désactivé hors dev)
- [ ] Icône + texte, pas seulement la couleur

---

## 6. Livrables

- [ ] Maquettes complètes (3 faites, à corriger + ~6 manquantes)
- [ ] Cette todo, rattachée aux écrans
- [ ] Dictionnaire des données
- [ ] MCD (le schéma actuel ressemble à un MPD) (?)
- [ ] Diagramme de classes + découpage en modules
- [ ] Code source
- [ ] Rapport : 10 questions de réflexion + conclusion + cases cochées + justification des éléments hors périmètre

---

## Questions encore ouvertes

- [ ] Que deviennent les publications et commentaires d'un user supprimé : masqués, ou toujours visibles ?
- [ ] Une publication supprimée : 404 pour tout le monde, ou toujours visible pour l'admin ?
- [ ] Un user `supprimé` peut-il être restauré par l'admin ?
- [ ] Préférences / langue / notifications du profil : on les fait (même minimal) ou on les justifie hors périmètre ?
- [ ] Graphique et alertes du tableau de bord : on en met un simple, ou rien ?
- [ ] Faut-il un vrai MCD Merise ? Date de rendu et format du rapport ?
