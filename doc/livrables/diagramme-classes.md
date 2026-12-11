# miniblog — Diagramme de classes et découpage en modules

Architecture en couches (FlightPHP) :
**route → middleware → contrôleur → service (si règle métier ou transaction) → modèle → table**.

- Un **modèle** contient le SQL d'une table et rien d'autre.
- Un **service** décide (règles métier) et regroupe ce qui doit être fait « tout ou rien » (transactions).
- Un **contrôleur** lit la requête, vérifie les droits et le jeton CSRF, puis affiche une vue ou redirige.
- Les **middlewares** vérifient la connexion et le rôle **avant** le contrôleur (côté serveur, jamais côté client).

## Modules

| Module | Routes | Contrôleur | Services | Modèles |
|---|---|---|---|---|
| Authentification | `/login`, `/signup`, `/logout`, `/password/forgot` | AuthController | AuthService | UserModel, LoginTentativeModel |
| Publications | `/`, `/publication…` | PublicationController | PublicationService | PublicationModel, StatutPublicationModel, CommentModel |
| Commentaires | `/publication/ID/commentaire`, `/commentaire/ID/supprimer` | CommentController | CommentService | CommentModel, StatutCommentModel |
| Utilisateurs | `/user/ID`, `/profil…`, `/user/ID/suspendre`, `/user/ID/reactiver` | UserController | — | UserModel, UserActiviteModel, PublicationModel |
| Certification de l'e-mail | `/certifier/envoyer`, `/certifier/<uuid>` | CertifierController | CertifierService, MailService | TokenModel, UserModel |
| Administration | `/admin`, `/admin/corbeille…` | DashboardController | DashboardService, PublicationService | UserModel, PublicationModel, StatutPublicationModel, UserActiviteModel |
| Transverse | toutes | BaseController | — | — (utilitaires : Format, Periode, Upload, ToucheurDeSession) |

Protection des routes (`app/config/routes.php`) :

| Groupe | Middleware | Routes |
|---|---|---|
| Public | aucun | `/` (landing ou fil), `/login`, `/signup`, `/logout`, `/password/forgot` |
| Connecté | AuthMiddleware | publications, commentaires, espace, profil, certification de l'e-mail |
| Admin | AdminMiddleware | suspendre / réactiver, tableau de bord, corbeille |

## Diagramme de classes

```mermaid
classDiagram
    direction LR

    class BaseController {
        #Engine app
        #userConnecte() array
        #estAdmin() bool
        #estAuteurOuAdmin(auteurId) bool
        #csrfValide() bool
        #flash(type, texte)
        #lireFiltres() array
        #lireParPage(variable) int
        #paginer(total, page, parPage) array
        #afficher(vue, donnees, titre, css, ts)
        #afficherErreur(code, message)
        +afficherLanding(cote, donnees)
    }
    class AuthController {
        +formLogin()
        +login()
        +formInscription()
        +inscrire()
        +logout()
        +motDePasseOublie()
        +afficherLogin(erreur, email)
        +afficherInscription(erreurs, valeurs)
    }
    class PublicationController {
        +accueil()
        +publier()
        +detail(id)
        +supprimer(id)
        +formModifier(id)
        +modifier(id)
        +afficherDetail(post, erreurCom, ancienCom)
    }
    class CommentController {
        +commenter(id)
        +supprimer(id)
        +service() CommentService
    }
    class UserController {
        +espace(id)
        +suspendre(id)
        +reactiver(id)
        +profil()
        +changerMotDePasse()
        +changerEmail()
    }
    class DashboardController {
        +index()
        +corbeille()
        +restaurer(id)
        +supprimerDefinitivement(id)
    }
    BaseController <|-- AuthController
    BaseController <|-- PublicationController
    BaseController <|-- CommentController
    BaseController <|-- UserController
    BaseController <|-- DashboardController
    class CertifierController {
        +sendEmail()
        +certifierEmail(token)
    }
    BaseController <|-- CertifierController

    class AuthMiddleware {
        +before(params)
    }
    class AdminMiddleware {
        +before(params)
    }
    AuthMiddleware <|-- AdminMiddleware

    class AuthService {
        +login(email, password, ip)
        +signin(username, email, mdp, ip)
        +logout()
    }
    class PublicationService {
        +changerStatut(id, statut, adminId)
        +historiqueStatut(id) array
        +getPublications() array
    }
    class CommentService {
        +commenter(publicationId, userId, contenu)
        +changerStatut(id, statut, adminId)
    }
    class CertifierService {
        +genToken() string
        +createToken(userId, token, minutes)
        +envoyerEmailCertification(email, token)
        +verify(token, id) bool
        +verifierPasDejaCertifie(id)
        +certifier(token, id)
    }
    class MailService {
        +rendre(vue, donnees) string
    }
    class UserService {
        +creerUser(username, email, password)
        +changerActivite(userId, activiteId, adminId)
        +historiqueActivite(userId) array
        +getUsers() array
    }
    class DashboardService {
        +kpi() array
        +alerteTousSuspendus(kpi) bool
        +cartes(periode) array
        +calendrier(periode, semaines) array
        +heures(periode) array
    }

    class UserModel {
        +trouverParId(id)
        +trouverParEmail(email)
        +creer(...)
        +checkUser(email, password)
        +modifierActivite(id, activite, adminId)
        +modifierMotDePasse(id, hash)
        +modifierEmail(id, email)
        +marquerEmailCertifie(id)
        +majDerniereConnexion(id)
        +compter()
        +compterParActivite(a)
        +compterInscritsAvant(date)
        +compterInscritsParTranche(debut, fin, unite, decalage)
        +compterConnectesParTranche(debut, fin, unite, decalage)
        +listerPourAdmin(page, parPage)
    }
    class LoginTentativeModel {
        +estBloque(email, ip)
        +enregistrerEchec(email, ip)
        +supprimer(email, ip)
        +getBloc() int
    }
    class UserActiviteModel {
        +listerParUser(userId)
        +compterChangementsDepuis(ancien, date)
        +compterChangementsParTranche(ancien, debut, fin, unite, decalage)
    }
    class PublicationModel {
        +trouverParId(id)
        +lister(..., page, parPage)
        +compter(...)
        +listerParUser(..., page, parPage)
        +compterParUser(...)
        +creer(userId, texte, fichier)
        +modifierTexte(id, texte)
        +modifierStatut(id, statut)
        +listerPourAdmin(jours, page, tri, parPage)
        +compterPourAdmin(jours)
        +compterEntre(debut, fin)
        +compterParTranche(debut, fin, unite, decalage)
        +compterParHeure(debut, fin, decalage)
        +listerSupprimees(page, parPage)
        +compteSupprimees()
        +supprimerDefinitivement(id)
    }
    class StatutPublicationModel {
        +ajouter(id, ancien, adminId)
        +listerParPublication(id)
    }
    class CommentModel {
        +trouverParId(id)
        +listerParPublication(id)
        +creer(...)
        +modifierStatut(id, statut)
    }
    class StatutCommentModel {
        +ajouter(id, ancien, adminId)
        +listerParComment(id)
    }
    class TokenModel {
        +createToken(userId, token, expiration)
        +getToken(token, id) array
    }
    class ReferentielModel {
        +listerRoles() array
        +listerActivites() array
        +listerStatuts() array
    }

    AuthController --> AuthService
    AuthService --> UserModel
    AuthService --> LoginTentativeModel
    PublicationController --> PublicationService
    PublicationController --> PublicationModel
    PublicationController --> CommentModel
    PublicationService --> PublicationModel
    PublicationService --> StatutPublicationModel
    CommentController --> CommentService
    CommentService --> CommentModel
    CommentService --> StatutCommentModel
    UserController --> UserModel
    UserController --> UserActiviteModel
    UserController --> PublicationModel
    DashboardController --> DashboardService
    DashboardController --> PublicationService
    DashboardService --> UserModel
    DashboardService --> PublicationModel
    DashboardService --> UserActiviteModel
    DashboardController --> Periode
    AuthMiddleware --> UserModel
    CertifierController --> CertifierService
    CertifierService --> MailService
    CertifierService --> TokenModel
    CertifierService --> UserModel
    UserService --> UserModel
    UserService --> UserActiviteModel
```

> `UserService` existe mais aucun contrôleur ne l'appelle encore.

## Modèles → tables

| Modèle | Table(s) |
|---|---|
| UserModel | `user` (+ écrit `user_activite` dans la transaction de `modifierActivite`) |
| UserActiviteModel | `user_activite` (lecture) |
| LoginTentativeModel | `login_tentative` |
| PublicationModel | `publication` |
| StatutPublicationModel | `statut_publication` |
| CommentModel | `comment` |
| StatutCommentModel | `comment_statut` |
| TokenModel | `tokens` |
| ReferentielModel | `role`, `activite`, `statut` |

## Utilitaires (`app/utils/`)

| Classe | Rôle |
|---|---|
| Format | `date()` : date SQL (UTC) → « 8 décembre 2026 » à l'heure locale |
| Periode | période du tableau de bord lue dans l'URL (`?periode=…&mode=…&decalage=…`) ; `enUtc()` : date locale → UTC pour un `WHERE` |
| Upload | `image()` : vérifie le type réel et la taille, enregistre sous un nom aléatoire |
| ToucheurDeSession | démarre / détruit la session |

## Exceptions métier (`app/services/exceptions/`)

Lancées surtout par les services (et par `ToucheurDeSession`), attrapées par les contrôleurs pour afficher un message.

| Exception | Lancée quand |
|---|---|
| CompteSuspenduException | connexion à un compte suspendu |
| CredentialsException | email ou mot de passe incorrect, ou inscription refusée |
| TropDeTentativesException | trop d'échecs de connexion (voir `login_tentative`) |
| SessionException | la session ne peut pas être démarrée ou détruite |
| EmailDejaCertifieException | demande de certification alors que l'e-mail est déjà certifié |
| TokenInvalideException | lien de certification inconnu, expiré ou d'un autre user |
