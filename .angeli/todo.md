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
  - [ ]  Modifier la table user 
    - [ ] Ajouter une colonne verified bool ss
