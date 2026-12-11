## Verification de mail 

- [x] ajouter les dependance 
  - [x] PHP MAiler
- [ ] Creer CertifierController 
  - [ ]  Fonction genUrl() : genere un lien temporaire qui donnera le token 
- [ ] Creer  CertifierService 
  - [ ] createToken(int user,double minutes)

- [ ] Modifier UserModel
  - [ ] Ajouter une fonction verifyEmail(string token , int id) throws credentialsException

- [ ] Modifier les routes 
  - [ ] routes vers le lien temporaire 