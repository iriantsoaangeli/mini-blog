## Verification de mail 

- [x] ajouter les dependance 
  - [x] PHP MAiler
- [ ] Creer CertifierController 
  - [ ]  Fonction checkUrl() 
- [ ] Creer  CertifierService 
  - [ ] createToken(int user,double minutes)

- [ ] Modifier UserModel
  - [ ] Ajouter une fonction verifyEmail(string token , int id) throws credentialsException

- [ ] Modifier les routes 
  - [ ] routes vers le lien temporaire 
- [ ] Modifier la base 
  - [ ]  Creer une table token 
    - [ ]  Id de l'user 
    - [ ]  duree de vie 
    - [ ]  Le token 
    - [ ]  dateCreation


## EFA VITA