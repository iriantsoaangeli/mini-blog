## Gestion d'erreur 
- [x] Creer la classe *Reponse*
  - [x] format standard v1 (data et success)
  - [x] passage a HttpException (une exception + code http)
    - [x] creer la classe HttpException
  - [x] utiliser HttpException dans Reponse
    - [x] depuisException: son code sinon 500
  - [ ] ajouter estApi (reconnaissant route api) dans Reponse
  - [ ] correction local
- [ ] Creer la page d'erreur `404` mba atao bogoss

# Implementation de l'api 
- [ ] Ecrire API.md
  - [ ] Ecrire chaque route pour chaque table dans la mesure de ce que les regles metier permettent 
  - [ ] Precier le versionnement 
  - [ ] Donner type de retour typique en json 
  - [ ] Type de json attendus 
  - [ ] Liste de code d'erreur et de causes possibles 
- [ ] Setup de l'API 
  - [ ] Creer le fichier api/routes 
  - [ ] Ajouter ce fichier a public/index.php