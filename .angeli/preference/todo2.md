## Choix de langue et preference 

- [ ] Creer la table *UserPreference* avec une colonne theme , langue
- [ ] Creer la classe *UserPreferenceModel*
  - [ ] fonction `getPreferences(int idUser):?array`
- [ ] Toute reference a `getTheme` ser aremplacee par get preference 
- [ ] $theme est remplace par $preference['theme']
- [ ] Creer la classe utilitaire *LangDispenser*
  - [ ] Pour chaque texte  de l'ui creer un get
- [ ] Modifier *routes.php* 
  - [ ] Mettre LangDispenser dans les requets
- [ ] Dans les views 
  - [ ] Remplacer chaque nomenclature par son get respectif 
- [ ] Modifier *header.php* ajouter choix de langue qui marchera comme le theme 