## Choses a verifier 

- [ ] Verifier que les crud des models suivant marchent 
  - [ ] *UserModel*
    - [ ] Creer , lister , findById ,changer activite *PAS DE DELETE*
  - [ ] *UserActiviteModel*:  ***PAS D"UPDATE***
    - [ ] listerParUser (id) Rien d'autre 
  - [ ] *StatutCommentModel*
    - [ ] lister , listerParUser
  - [ ] *StatutPublicationModel*
    - [ ] Lister , listerParuser 
  - [ ] *PublicationModel*
    - [ ] Modifier ,creer , supprimer , lister , lister par user 
  - [ ] *CommentModel*
    - [ ] Modifier ,creer , supprimer , lister , lister par user 
  - [ ] *UserPreferenceModel*  
    - [ ] getByUser , setPreference(int user )
***Ne pas toucher : `LangueModel`,`ThemeModel`***


## Ajouter les crud aux controller 

grossomodo , pour chaque crud dans le model , il y a des fonctions correspondantes dans le controller 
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

## Implemntation de l'api
- [ ] Ecrire API.md
  - [ ] Ecrire chaque route pour chaque table dans la mesure de ce que les regles metier permettent 
  - [ ] Precier le veersionnement 
  - [ ] Donner type de retour typique en json 
  - [ ] Type de json attendus 
  - [ ] Liste de code d'erreur et de causes possibles 


- [ ] Securite de l'api 
  - [ ] Login par api qui attend un json 
  - [ ] Creer nouveau group middlewear : API 
    - [ ] Verifier token csrf a chaque entree sauf login 
    - [ ] Distribution de token csrf apres login reussi 
    - [ ] Degager le token apres logout 