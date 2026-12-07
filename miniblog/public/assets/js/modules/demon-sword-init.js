"use strict";
var _a;
/**
 * À importer AVANT la librairie demon-sword.
 * Sans data-theme sur <html>, la librairie lance initTheme(), qui ajoute la
 * classe .ds-root (transitions de 0,9 s sur TOUS les éléments du site).
 * On fixe le thème nous-mêmes : la librairie ne touche alors plus à <html>.
 * Les couleurs réelles des deux faces viennent de .palette-demon / .palette-sword
 * (voir assets/css/pages/landing.css).
 */
(_a = document.documentElement.dataset).theme ?? (_a.theme = 'demon');
