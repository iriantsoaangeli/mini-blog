# Miniblog 


## Dependances 
- `PHP 8`
- `sqlite3`

## Installation 

### Initialiser la base 

- Creer un fichier miniblog.sqlite **vide** dans app/db  
  **Si vous voulez modifier le nom du fichier ou le chemin aller dans `miniblog/app/config/config.php`**

- Lancer la commande: `sqlite3 miniblog/db/miniblog.sqlite < database/schema.sql`   

- Donnees test :  `sqlite3 miniblog/db/miniblog.sqlite < miniblog/database/seed.sql` 

## Lancer l'application

- Aller dans `miniblog/public/`

- Lancer la commande  `php -S localhost:8000`  
**Vous pouvez changer le port si vous voulez**

## User tests :

**Ces users sont pour tester et non pour la production , les mot de passes sont pourris**

| username | Mail                 | Mot de passe |
| -------- | -------------------- | ------------ |
| admin    | admin@miniblog.local | admin123     |