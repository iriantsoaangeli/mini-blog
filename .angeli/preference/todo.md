## Sprint  1
- [x] unifier le CSS ?
- [x] Creer la table `themes:id,libelle`
  - [x]  Dark , Light  
- [x] Changer la table user 
  - [x] Ajouter la colonne theme
- [x] *UserService* 
  - [x] `getTheme(int id):string` , default claire si il ne trouve pas le nom du fichier specifie 
  - [x] `setTheme(string):void` ; Appelle `Flight::view->set()`
- [x] *UserModel* 
    - [x] `getTheme():string`
- [x] Modifier *layout.php*
  - [x] remplacer le path de theme par `/assets/css/theme/ $theme`
- [x] Modifier *AuthService.php*
  - [x] Modifier la fonction `login` pour appeler `setTheme`

## Sprint 2 
- [ ] Creer la classe *ThemeModel*
  - [ ] Fonction `getAll`
- [ ] Modifier *UserService*
  - [ ] Fonction `ChangeTheme(int)`
- [ ] Modifier *UserController*
  - [ ] Fonction `ChangeTheme(int)` qui redirige vers l'indexe 
- [ ] Modifier *routes.php*
  - [ ] Appel de `UserService.getTheme` sur chaque theme de `ThemeModel.getAll` , retirer si on a default
  - [ ] Mette la liste de theme dans `$themes`
  - [ ]  Creer la route `changeTheme/:id`
- [ ] Modifier le **header**
  - [ ] Ajouter `selection:theme`: qui utilise la liste de theme 