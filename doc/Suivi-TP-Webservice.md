# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé                         | Statut  | Temps passé (min) | Commit (hash court) |
| ------ | -------------------------------- | ------- | ----------------- | ------------------- |
| 0      | Préparation                      | Fait    | 1h                | a283dd3             |
| 1      | Isoler le modèle                 | À faire |                   |                     |
| 2      | Première route API v1            | À faire |                   |                     |
| 3      | Codes HTTP et erreurs JSON       | Fait    |                   | af022ee             |
| 4      | POST, PUT, DELETE                | À faire |                   |                     |
| 5      | Validation et format d'erreur v1 | À faire |                   |                     |
| 6      | Pourquoi versionner (exercice)   | À faire |                   |                     |
| 7      | Version 2                        | À faire |                   |                     |
| 8      | Dépréciation de la v1            | À faire |                   |                     |
| 9      | Documentation                    | À faire |                   |                     |
| 10     | Facultatif                       | À faire |                   |                     |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
```

### Partie 3 — 404 JSON

```
$ curl -i localhost:8099/api/v1/commandes
HTTP/1.1 404 Not Found
Content-Type: application/json

{"erreur":{"code":404,"message":"Ressource introuvable"}}
```

Le site garde sa page HTML : `curl -i localhost:8099/nimportequoi` → `404`, `Content-type: text/html`, page « 404 · miniblog ».

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| #   | Changement                                       | Compatible ou cassant | Justification (1 phrase) |
| --- | ------------------------------------------------ | --------------------- | ------------------------ |
| 1   | Ajouter le champ `email`                         |                       |                          |
| 2   | Renommer `date_cmd` en `date_commande`           |                       |                          |
| 3   | Passer `montant` à un objet `{valeur, devise}`   |                       |                          |
| 4   | Ajouter le paramètre facultatif `?statut=`       |                       |                          |
| 5   | Entourer la liste d'un objet `{ "data": [...] }` |                       |                          |
| 6   | Renvoyer 404 au lieu d'une liste vide            |                       |                          |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé              | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
| ------------------------ | ----------------------------------------------- | --------------------------- |
| Liste                    |                                                 |                             |
| Un élément               |                                                 |                             |
| Élément inexistant (404) |                                                 |                             |
| Création                 |                                                 |                             |
| Validation (400)         |                                                 |                             |
| Suppression              |                                                 |                             |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
| ------ | ---------- | --------------------------------------------- |
| 3      | Flight n'a qu'un seul gestionnaire `notFound` / `methodNotFound` / `error` pour tout le site : impossible d'en avoir un pour l'API et un pour les pages HTML | Un seul gestionnaire qui regarde l'URL : `Reponse::estApi()` (`/api/…` → JSON, sinon page HTML) |
| 3      | En local, `flight.handle_errors` est désactivé (Tracy affiche sa page rouge) : `map('error')` n'est jamais appelé, une `HttpException` de l'API sortait en HTML | Pour `/api/` en local, un `set_exception_handler` placé devant Tracy : `HttpException` → JSON, les autres exceptions restent à Tracy |
|        |            |                                               |
|        |            |                                               |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
| ------ | ------------- | ------------------------- | --------------------------------------------------- | ---------------------------------------- |
| 3      | Claude Code   | Guide puis code d'une classe `Reponse` (réponses JSON) et d'une `HttpException`, erreurs en JSON sous `/api/` | Adaptée : test `estApi()` déplacé de `routes.php` vers `Reponse`, correctif du mode local ajouté | `php -l`, script appelant chaque méthode, `curl` en mode local et production |
|        |               |                           |                                                     |                                          |
|        |               |                           |                                                     |                                          |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
| ------ | -------------------------------- | -------------------------------------- |
|        |                                  |                                        |
|        |                                  |                                        |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


