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
- [x] Creer la classe *ThemeModel*
  - [x] Fonction `getAll`
- [x] Modifier *UserService*
  - [x] Fonction `ChangeTheme(int)`
- [x] Modifier *UserController*
  - [x] Fonction `ChangeTheme(int)` qui redirige vers l'indexe 
- [x] Modifier *routes.php*
  - [x] Appel de `UserService.getTheme` sur chaque theme de `ThemeModel.getAll` , retirer si on a default
  - [x] Mette la liste de theme dans `$themes`
  - [x]  Creer la route `changeTheme/:id`
- [x] Modifier le **header**
  - [x] Ajouter `selection:theme`: qui utilise la liste de theme 