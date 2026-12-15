## Choses a verifeir 

- [ ] Verifier que les crud des models suivant marchent 
  - [ ] *UserModel*
  - [ ] *UserActiviteModel*
  - [ ] *StatutCommentModel*
  - [ ] *StatutPublicationModel*
  - [ ] *PublicationModel*
  - [ ] *CommentModel*
  - [ ] *UserPreferenceModel*  
  - [ ] *TokenModel*  ajouter et creer seulement 
***Ne pas toucher : `LangueModel`,`ThemeModel`***


## Ajouter les crud aux controller 

- [ ] *UserController*
  - [ ] UserModel
  - [ ] UserPreference
  - [ ] UserActiviteModel : PAS DE CREER NI DE DELETE 
- [ ] *PublicationController*
  - [ ] PublicationModel  
  - [ ] StatutPublicationModel
- [ ] *CommentController*
  - [ ] CommentModel
  - [ ] StatutCommentModel


## Gestion d'erreur 
- [ ] Creer la classe *Reponse*
- [ ] Creer la page d'erreur `404` mba atao bogoss


## Implemntation de l'api
- [ ] Ecrire API.md
  - [ ] Ecrire chaque route pour chaque table dans la mesure de ce que les regles metier permettent 
  - [ ] Precier le veersionnement 
  - [ ] Donner type de retour typique en json 
  - [ ] Liste de code d'erreur et de causes possibles 