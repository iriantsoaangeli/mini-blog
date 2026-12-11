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

## Mails (certification d'email)

Les mails partent par Gmail. L'expéditeur est fixé dans `MailService::EXPEDITEUR`.

1. Sur le compte Google de l'expéditeur : activer la validation en 2 étapes, puis créer un mot de passe d'application sur https://myaccount.google.com/apppasswords
2. Lancer depuis `miniblog/public/` :

```bash
SMTP_HOST=smtp.gmail.com SMTP_PASS='mot-de-passe-application' php -S localhost:8000
```

**Ne jamais mettre le mot de passe dans le code.**

Le gabarit des mails est `app/views/mails/mail.php`.

## User tests :

**Ces users sont pour tester et non pour la production , les mot de passes sont pourris**

| username | Mail                 | Mot de passe |
| -------- | -------------------- | ------------ |
| admin    | admin@miniblog.local | admin123     |