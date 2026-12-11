# Verification de mail 

- [ ] ajouter les dependance 
  - [ ] PHP MAiler
- [ ] Creer CertifierController 
  - [ ]  Fonction genUrl() : genere un lien temporaire qui donnera le token 
- [ ] Creer  CertifierService 
  - [ ] createToken()

- [ ] Modifier UserModel
  - [ ] Ajouter une fonction verifyEmail(string token , int id) throws credentialsException
