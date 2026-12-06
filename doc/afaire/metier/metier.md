CONCEPTION - classes
Notation UML :  + public
                méthode(paramètre : Type) : TypeRetour
                ?Type = peut être null

Rangement Flight PHP :
  app/Model/    -> les Model (accès à la base, une classe par table)
  app/Service/  -> les Service (règles métier, utilisent les Model)

---
### Model  (app/Model/) : acces base

ReferentielModel            (tables role, activite, statut)
  + listerRoles() : array
  + listerActivites() : array
  + listerStatuts() : array

UserModel                   (table user)
  + trouverParId(id : int) : ?User
  + trouverParEmail(email : String) : ?User
  + creer(username : String, hash : String, email : String, roleId : int) : User
  + checkUser(mail : string , password : string ): ?User 
  + modifierActivite(userId : int, activiteId : int) : void

UserActiviteModel           (table user_activite)
  + ajouter(userId : int, ancienneActiviteId : int) : void
  + listerParUser(userId : int) : array

PublicationModel            (table publication)
  + trouverParId(id : int) : ?Publication
  + lister() : array
  + listerParUser(userId : int) : array
  + creer(userId : int, texte : String, statutId : int) : Publication
  + modifierStatut(id : int, statutId : int) : void

StatutPublicationModel      (table statut_publication)
  + ajouter(publicationId : int, ancienStatutId : int, adminId : ?int) : void
  + listerParPublication(publicationId : int) : array

CommentModel                (table comment)
  + trouverParId(id : int) : ?Comment
  + listerParPublication(publicationId : int) : array
  + creer(publicationId : int, contenu : String, statutId : int) : Comment
  + modifierStatut(id : int, statutId : int) : void

CommentStatutModel          (table comment_statut)
  + ajouter(commentId : int, ancienStatutId : int, adminId : ?int) : void
  + listerParComment(commentId : int) : array


###  SERVICE  (app/Service/) : logique metier

UserService
  utilise : UserModel, UserActiviteModel
  + changerActivite(userId : int, nouvelleActiviteId : int) : void
      -> enregistre l'ancienne activité dans l'historique, puis modifie
  + historiqueActivite(userId : int) : array
  + creerUser(username : String, hash : String, email : String,roleId : int) : User 
  + creerUser(username : String String, email : String,  roleId : int) : User 
  + getUsers(page : number ): ?User[]
    

AuthService 
    utilise : UserModel
  + login(mail : string , password : string ): ?User -> Hash le mot de passe et appel UserModel.checkUser(mail,password)
  + logout(): void -> efface toute la session



PublicationService
  utilise : PublicationModel, StatutPublicationModel
  + publier(userId : int, texte : String, statutId : int) : Publication
  + changerStatut(publicationId : int, nouveauStatutId : int, adminId : ?int) : void
      -> enregistre l'ancien statut dans l'historique, puis modifie
  + historiqueStatut(publicationId : int) : array
  + getPublications(page : number) : ?Publication[sss]

CommentService
  utilise : CommentModel, CommentStatutModel
  + commenter(publicationId : int, contenu : String, statutId : int) : Comment
  + changerStatut(commentId : int, nouveauStatutId : int, adminId : ?int) : void
      -> enregistre l'ancien statut dans l'historique, puis modifie
  + historiqueStatut(commentId : int) : array