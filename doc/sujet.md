# Sujet de projet : les besoins fondamentaux d'une application

*D'après le cours « Les besoins fondamentaux d'une application », Rojo RABENANAHARY, ITUniversity.*

## 1. Contexte

Presque toutes les applications de gestion partagent les mêmes **dix besoins fondamentaux** : authentification, autorisation, navigation, liste, détail, formulaire, suppression, tableau de bord, profil et paramètres, retour utilisateur.

Le but de ce projet est de les concevoir puis de les réaliser correctement, en évitant les erreurs les plus fréquentes.

## 2. Objectif

Concevoir et développer une application web **dont le domaine métier est au choix** (gestion de stock, bibliothèque, réservations, etc.). Elle doit couvrir les dix besoins décrits plus bas.

Pour chaque besoin, l'application doit :

- proposer les **éléments typiques** attendus ;
- **éviter les pièges** listés.

## 3. Démarche imposée

1. **Maquettes** : dessiner tous les écrans de l'application.
2. **Liste des fonctionnalités** : en tirer une todo (une ligne par fonctionnalité), rattachée à chaque écran.
3. **MCD** : faire le dictionnaire des données à partir des écrans, puis le Modèle Conceptuel des Données.
4. **Conception** : passer du MCD aux classes, puis au découpage en modules.
5. **Réalisation** : développer l'application.

## 4. Exigences par besoin

### Besoin 1 : Authentification

*Toute application commence par savoir qui est devant l'écran.*

**Éléments attendus**

-  Inscription
-  Connexion et déconnexion
-  Mot de passe oublié
-  Session ou jeton (JWT)
-  Vérification de l'adresse e-mail

**Pièges à éviter**

-  Mot de passe stocké en clair en base
-  Jeton sans date d'expiration
-  Message d'erreur trop précis (« e-mail inconnu »)
-  Aucune limite de tentatives
-  Secret JWT écrit dans le code

### Besoin 2 : Autorisation

*Être connecté ne donne pas tous les droits.*

**Éléments attendus**

-  Rôles (admin, utilisateur)
-  Pages protégées
-  Routes d'API protégées
-  Droits par action
-  Propriété des données

**Pièges à éviter**

-  Contrôle fait uniquement côté interface
-  Rôle envoyé par le client
-  Route d'API oubliée
-  Accès aux données d'autrui en changeant l'id
-  Trop de rôles à maintenir

### Besoin 3 : Navigation

*L'utilisateur doit toujours savoir où il est et comment repartir.*

**Éléments attendus**

-  Menu principal
-  Routes (une adresse par écran)
-  Fil d'Ariane
-  Page d'accueil
-  Page 404

**Pièges à éviter**

-  Même menu pour tous les rôles
-  Aucun retour arrière possible
-  Liens morts
-  État perdu au rafraîchissement
-  Trop de niveaux à traverser

### Besoin 4 : Liste

*Une liste inutilisable rend l'application inutilisable.*

**Éléments attendus**

-  Tableau ou cartes
-  Tri par colonne
-  Recherche
-  Filtres
-  Pagination

**Pièges à éviter**

-  Tout charger d'un seul coup
-  Recherche lancée à chaque frappe, sans délai
-  Tri limité à la page courante
-  Liste vide sans message
-  Filtres perdus au retour

### Besoin 5 : Détail

*Le détail relie un élément à tout son contexte.*

**Éléments attendus**

-  Informations principales
-  Données liées
-  Historique
-  Actions possibles
-  Retour vers la liste

**Pièges à éviter**

-  Identifiant inexistant non géré
-  Requêtes multiples pour une seule page (N+1)
-  Données sensibles exposées
-  Actions visibles sans en avoir le droit
-  Lien impossible à partager

### Besoin 6 : Formulaire

*Un formulaire transforme une intention en données fiables.*

**Éléments attendus**

-  Champs typés
-  Validation
-  Messages d'erreur
-  Valeurs par défaut
-  Boutons Annuler et Enregistrer

**Pièges à éviter**

-  Validation côté client seulement
-  Message d'erreur vague
-  Double envoi du formulaire
-  Saisie perdue après une erreur
-  Trop de champs d'un coup

### Besoin 7 : Suppression

*Supprimer est l'action la plus difficile à rattraper.*

**Éléments attendus**

-  Confirmation
-  Suppression logique
-  Suppression définitive
-  Corbeille
-  Journal de l'action

**Pièges à éviter**

-  Aucune confirmation
-  Données liées orphelines
-  Cascade mal maîtrisée
-  Suppression sans contrôle de droit
-  Restauration impossible

### Besoin 8 : Tableau de bord

*Un tableau de bord répond en un coup d'œil aux questions du métier.*

**Éléments attendus**

-  Indicateurs clés
-  Graphiques
-  Choix de la période
-  Alertes
-  Raccourcis vers les actions

**Pièges à éviter**

-  Trop d'indicateurs
-  Chiffres sans date ni source
-  Calculs lourds à chaque ouverture
-  Graphique inadapté aux données
-  Totaux différents de ceux des listes

### Besoin 9 : Profil et paramètres

*L'utilisateur garde la main sur son compte.*

**Éléments attendus**

-  Informations personnelles
-  Changement de mot de passe
-  Préférences
-  Langue
-  Notifications

**Pièges à éviter**

-  Mot de passe changé sans vérifier l'ancien
-  Rôle modifiable depuis le profil
-  Préférences perdues à la déconnexion
-  E-mail modifié sans vérification
-  Paramètres éparpillés

### Besoin 10 : Retour utilisateur

*Sans retour, l'utilisateur doute de chaque clic.*

**Éléments attendus**

-  Message de succès
-  Message d'erreur
-  Indicateur de chargement
-  État « liste vide »
-  Notifications

**Pièges à éviter**

-  Erreur technique affichée telle quelle
-  Chargement sans fin
-  Message qui disparaît trop vite
-  Couleur seule pour signaler un état
-  Aucun retour après une action

## 5. Questions de réflexion

Répondre brièvement à chaque question dans le rapport.

1. Pourquoi ne jamais stocker un mot de passe en clair ?
2. Masquer un bouton suffit-il à protéger une action ?
3. Que voit un visiteur qui tape une adresse inexistante ?
4. Que se passe-t-il avec 100 000 lignes à afficher ?
5. Quelles données liées afficher sans ralentir la page ?
6. Qui valide en dernier : le client ou le serveur ?
7. Faut-il vraiment effacer la ligne en base ?
8. Quels trois chiffres le directeur veut-il voir en premier ?
9. Quelles modifications exigent de retaper le mot de passe ?
10. Comment l'utilisateur sait-il qu'une action a réussi ?

Pour conclure : quel besoin est le plus souvent oublié, et quel piège avez-vous déjà rencontré dans vos projets ?

## 6. Livrables

- Les maquettes des écrans
- La liste des fonctionnalités (todo)
- Le dictionnaire des données et le MCD
- Le diagramme de classes et le découpage en modules
- Le code source de l'application
- Un court rapport avec les réponses aux questions de réflexion, et les cases ci-dessus cochées pour montrer ce qui est fait