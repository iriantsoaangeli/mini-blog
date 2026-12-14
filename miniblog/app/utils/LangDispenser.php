<?php

namespace app\utils;

/**
 * Textes de l'interface dans une langue : $lang->get('header.profil')
 * Un fichier app/lang/<code>.php par langue, tous avec les mêmes clés.
 */
class LangDispenser
{
    private const DOSSIER = __DIR__ . '/../lang/';

    private string $langue;
    private array $textes;

    public function __construct(string $langue)
    {
        $this->langue = $langue;
        $this->textes = require self::DOSSIER . $langue . '.php';
    }

    public static function existe(string $langue): bool
    {
        return is_file(self::DOSSIER . $langue . '.php');
    }

    /**
     * $valeurs remplacent les %s / %d du texte, dans l'ordre.
     * Une clé oubliée lève une exception : mieux vaut le voir que d'afficher un texte vide.
     */
    public function get(string $cle, string|int ...$valeurs): string
    {
        $texte = $this->lire($cle);
        return $valeurs ? sprintf($texte, ...$valeurs) : $texte;
    }

    /** Textes qui vont ensemble, ex. liste('date.mois') : 12 noms, index 0 = janvier */
    public function liste(string $cle): array
    {
        return $this->lire($cle);
    }

    /** « 1 publication », « 3 publications » : clés <cle>.un et <cle>.plusieurs. Zéro est au singulier en français seulement. */
    public function pluriel(int $n, string $cle): string
    {
        $singulier = $n === 1 || ($n === 0 && $this->langue === 'fr');
        return $this->get($cle . ($singulier ? '.un' : '.plusieurs'), $n);
    }

    /** Tous les textes d'un préfixe, sans ce préfixe : sert à les donner au TypeScript */
    public function groupe(string $prefixe): array
    {
        $groupe = [];
        foreach ($this->textes as $cle => $texte) {
            if (str_starts_with($cle, $prefixe)) {
                $groupe[substr($cle, strlen($prefixe))] = $texte;
            }
        }
        return $groupe;
    }

    private function lire(string $cle): string|array
    {
        return $this->textes[$cle]
            ?? throw new \InvalidArgumentException("Texte « {$cle} » absent de app/lang/{$this->langue}.php");
    }
}
