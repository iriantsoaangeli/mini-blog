# TODO — miniblog

Stack : Flight PHP + SQLite + session PHP. Site local uniquement (pas d'envoi d'e-mail).
Sources : `sujet.md`, `afaire/` (maquettes, schéma, metier.md).
Légende : `[ ]` à faire · `[x]` fait · `(?)` à confirmer.

## Décisions prises

| Sujet | Décision |
|---|---|
| Commentaires | Gardés |
| Pièce jointe | Non : « Joindre un fichier » n'est pas codé (la maquette reste telle quelle) |
| Maquettes | Figées : on ne les modifie plus, les écrans manquants sont codés directement |
| Statuts publication / commentaire | `publié`, `supprimé` (pas de modération a priori) |
| Activité utilisateur | = statut du compte (`actif`, `supprimé`) |
| Filtre des listes | Par date ou par utilisateur, tri asc/desc |
| Admin | Supprime n'importe quel user (et publication), accède aux espaces perso de tous |
| E-mails | Aucun envoi (site local) |
| Tableau de bord | Liste des users + liste des publications |
| Authentification | Session PHP |
| Modification d'une publication | Pas pour l'instant |
| Mot de passe oublié | Bouton présent, mène à une page « To be continued » |
| Vérification d'e-mail | Non (impossible en local) → justifiée dans le rapport |
| Limite de tentatives | Couple (email, IP) en clé primaire ; plus de 5 tentatives en 1 minute → bloqué |
| Recherche | Zone de recherche sur les publications, au choix par utilisateur ou par contenu |
| Comptes supprimés | L'admin les voit dans sa liste et peut les réactiver (aussi depuis l'espace du user) |
| KPI tableau de bord | Nb users · nb users connectés dans les dernières 24 h · nb users suspendus |
| Alerte tableau de bord | Tous les users sont suspendus |
| Préférences / notifications | Non → justifiées dans le rapport |

---

## 0. Mise en place

- [x] `file_path` SQLite dans `config.php` (et `config_sample.php`) → `db/miniblog.sqlite`
- [x] Script `database/schema.sql` : `role`, `activite`, `statut`, `user`, `user_activite`, `publication`, `statut_publication`, `comment`, `comment_statut`
- [x] Script `database/seed.sql` : rôles (`admin`, `user`), statuts (`publié`, `supprimé`), activités (`actif`, `supprimé`), un admin de test
- [x] `PRAGMA foreign_keys = ON` à la connexion (`services.php`)
- [x] Charger `schema.sql` + `seed.sql` dans `db/miniblog.sqlite`
- [ ] Config session (cookie `httponly`, durée de vie, `session_regenerate_id` au login) ; secrets hors du code (`config.php` non versionné)
- [ ] Supprimer `ApiExampleController`, la route `/hello-world` et `welcome.php`
- [ ] Layout commun : header « miniblog » + menu selon le rôle (invité : Login, Sign up · user : Accueil, Mon espace, Profil, Logout · admin : + Tableau de bord, Corbeille) + fil d'Ariane

### Transversal (toutes les pages)
- [ ] `AuthMiddleware` (connecté) et `AdminMiddleware` (admin) ; droits vérifiés côté serveur, rôle lu en session/base
- [ ] Jeton CSRF sur tous les formulaires POST + bouton désactivé à l'envoi
- [ ] Validation serveur, erreur précise sous chaque champ, saisie conservée après erreur
- [ ] Confirmation avant toute suppression
- [ ] Messages flash succès / erreur (affichés une fois, fermables), icône + texte
- [ ] Tracy désactivé hors dev : jamais d'erreur technique brute

### Corrections du schéma (schema.png)
- [x] `user.password` : `varchar(50)` → `varchar(255)` (hash bcrypt = 60 caractères)
- [x] `user.email` et `user.username` : `UNIQUE`
- [x] `comment` : ajouter `user_id` (auteur affiché sur la maquette) et `date_commentaire`
- [x] `user` : ajouter `date_creation` (utile pour le tableau de bord)
- [x] Table `login_tentative` : les tentatives de connexion sont gardées en base
- [ ] `login_tentative` : clé primaire (`email`, `ip`) + `nb_tentatives` + `date_premiere_tentative` (au lieu d'une ligne par essai)
- [ ] `user` : ajouter `date_derniere_connexion` (KPI « connectés dans les dernières 24 h »)

---

## 1. Écrans (maquettes existantes)

### `index` — `/` (fil d'actualité)
- [ ] Formulaire « Share your thoughts » (connecté seulement) : textarea + send
- [ ] Liste des publications `publié` en cartes : auteur, texte, date
- [ ] « IT'S YOU !!! » à la place du nom sur ses propres publications
- [ ] « delete? » visible pour l'auteur ou l'admin
- [ ] Filtre : par date (période) ou par utilisateur + tri asc/desc
- [ ] Zone de recherche : champ texte + choix « utilisateur » ou « contenu » ; lancée au clic (pas à chaque frappe) ; dans l'URL (`?q=...&dans=contenu`) ; combinable avec filtre, tri et pagination
- [ ] Pagination :
  - [ ] 10 publications par page (?) — `LIMIT/OFFSET` en SQL, jamais tout charger
  - [ ] Numéro de page dans l'URL (`?page=2`), cumulé avec filtre et tri
  - [ ] Liens « Précédent » / « Suivant » + numéros de page + « page X sur Y »
  - [ ] « Précédent » désactivé sur la page 1, « Suivant » sur la dernière
  - [ ] Nombre total compté avec les mêmes filtres que la liste (`PublicationModel.compter`)
  - [ ] Page invalide (`?page=0`, `?page=abc`, page trop grande) → ramenée à une page valide
  - [ ] Changer de filtre, de recherche ou de tri revient à la page 1
- [ ] Message « Aucune publication » si liste vide
- [ ] Filtre/recherche/tri/page dans l'URL (`?q=...&dans=user&du=...&au=...&tri=desc&page=2`)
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
- [ ] Admin : bouton « Suspendre » / « Réactiver » le compte selon son état

---

## 2. Écrans sans maquette (codés directement)

### `login` — `/login` (GET affiche, POST envoie)
- [ ] Champs : email (`type="email"`), mot de passe (`type="password"`)
- [ ] Bouton « Se connecter » + lien vers l'inscription + lien « Mot de passe oublié ? »
- [ ] Vérification serveur : `trouverParEmail` + `password_verify`
- [ ] Refus si le compte est `supprimé`
- [ ] Message générique « Email ou mot de passe incorrect » (jamais « email inconnu »)
- [ ] Email conservé dans le champ après une erreur (pas le mot de passe)
- [ ] Tentative ratée : incrémenter `nb_tentatives` du couple (email, IP) ; remise à zéro si la première tentative date de plus d'1 minute
- [ ] Plus de 5 tentatives en 1 minute → connexion refusée avec un message « Trop de tentatives, réessayez plus tard » ; durée du blocage (?)
- [ ] Succès : supprimer la ligne du couple (email, IP) et mettre à jour `date_derniere_connexion`
- [ ] Succès : `session_regenerate_id`, user en session, redirection vers `/` + message « Connecté »
- [ ] Déjà connecté → redirection vers `/`
- [ ] Jeton CSRF + bouton désactivé à l'envoi

### `inscription` — `/signup` (GET affiche, POST envoie)
- [ ] Champs : username, email, mot de passe, confirmation du mot de passe
- [ ] Bouton « S'inscrire » + lien vers la connexion
- [ ] Validation serveur : champs obligatoires, email valide, username et email non déjà pris, mot de passe ≥ 8 caractères (?), confirmation identique
- [ ] Erreur précise sous chaque champ ; username et email conservés après une erreur
- [ ] Rôle forcé à `user` et activité à `actif` côté serveur (jamais lus depuis le formulaire)
- [ ] Mot de passe hashé avec `password_hash`
- [ ] Succès : connexion automatique (?) ou redirection vers `/login` + message « Compte créé »
- [ ] Déjà connecté → redirection vers `/`
- [ ] Jeton CSRF + bouton désactivé à l'envoi

### Autres écrans
- [ ] Profil et paramètres `/profil` : username, email, changement de mot de passe (ancien exigé), changement d'e-mail (mot de passe exigé), rôle non modifiable
- [ ] Tableau de bord admin `/admin` :
  - [ ] KPI : nombre de users · users connectés dans les dernières 24 h · users suspendus (avec la date du calcul)
  - [ ] Alerte visible si tous les users sont suspendus
  - [ ] Liste des users, suspendus compris (username, email, date, statut, nb publications, lien vers son espace) + bouton « Suspendre » ou « Réactiver »
  - [ ] Liste des publications (auteur, extrait, date, statut, supprimer)
  - [ ] Filtre par période
- [ ] Mot de passe oublié `/password/forgot` : page « To be continued » + lien retour vers la connexion
- [ ] Corbeille `/admin/corbeille` : publications supprimées, restaurer ou supprimer définitivement
- [ ] Page 404 (et 403)

---

## 3. Couche Model (`app/Model/`) — d'après metier.md

- [ ] `ReferentielModel` : listerRoles, listerActivites, listerStatuts
- [ ] `UserModel` : trouverParId, trouverParEmail, creer, lister (paginé, suspendus compris), modifierActivite, majDerniereConnexion, compter, compterConnectesDepuis(24 h), compterParActivite
- [ ] `LoginTentativeModel` : trouver(email, ip), incrementer, reinitialiser, supprimer
- [ ] `UserActiviteModel` : ajouter, listerParUser
- [ ] `PublicationModel` : trouverParId, lister (filtre date/user, recherche user ou contenu, tri, pagination), compter, listerParUser, creer, modifierStatut, supprimerDefinitivement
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

- [ ] `AuthService` : register, login (refusé si compte suspendu), logout, limite de tentatives (5 / minute par couple email-IP)
- [ ] `UserService` : creerUser, changerActivite (+ historique), historiqueActivite, suspendreUser / reactiverUser (réservé admin, + historique), changerMotDePasse (ancien exigé)
- [ ] `DashboardService` : kpi(), alerteTousSuspendus()
- [ ] `PublicationService` : publier, changerStatut (+ historique), historiqueStatut, supprimer, restaurer, supprimerDefinitivement
- [ ] `CommentService` : commenter, changerStatut (+ historique), historiqueStatut
- [ ] Que deviennent les publications d'un user supprimé ? masquées avec lui (?)

---

## 5. Exigences du sujet non remplies

### Encore à trancher
- [ ] Besoin 8 — Graphiques. Options : a) publications par jour · b) justifier
- [ ] Besoin 8 — Raccourcis vers les actions. Options : a) liens vers corbeille / espace d'un user · b) suffisant tel quel
- [ ] Besoin 9 — Langue (choisir la langue d'affichage du site, ex. FR/EN). Options : a) FR/EN en base · b) justifier

### À justifier dans le rapport
- [ ] Besoin 1 — Mot de passe oublié : seulement le bouton et une page « To be continued »
- [ ] Besoin 1 — Vérification de l'adresse e-mail : impossible en local, pas d'envoi d'e-mail
- [ ] Besoin 9 — Piège « e-mail modifié sans vérification » : même raison, seul le mot de passe est exigé
- [ ] Besoin 9 — Préférences et notifications : non retenues
- [ ] Besoin 10 — Notifications : non retenues
- [ ] Démarche — Maquettes de tous les écrans : 3 maquettes figées

---

## 6. Livrables

- [x] Maquettes (3 écrans, figées)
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
- [ ] « Suspendu » = l'activité `supprimé` actuelle (renommer en `suspendu`), ou un 3ᵉ état distinct ?
- [ ] Combien de temps dure le blocage après 5 tentatives ratées (ex. 1 minute, 15 minutes) ?
- [ ] Faut-il un vrai MCD Merise ? Date de rendu et format du rapport ?
