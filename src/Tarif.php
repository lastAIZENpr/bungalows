<?php
declare(strict_types=1);

namespace Bungalows;

/** Tarification des nuits : saisons (R5), week-end (R6), séjour minimal (R7) — personne A, niveau 2. */
final class Tarif
{
    /**
     * R5 : coefficient de saison d'une nuit, en pourcentage : 100, 120 ou 150.
     * Haute : 15/07→15/09 et 15/12→05/01 ; moyenne : 01/05→14/07 et 16/09→30/11 ; basse : le reste.
     * Bornes incluses. La comparaison se fait en (mois, jour) car la haute saison
     * de fin d'année enjambe le 1er janvier : deux plages reliées par « ou ».
     */
    public static function saison(string $nuit): int
    {
        $mj = (int) substr($nuit, 5, 2) * 100 + (int) substr($nuit, 8, 2);
        if (($mj >= 715 && $mj <= 915) || $mj >= 1215 || $mj <= 105) {
            return 150;
        }
        if (($mj >= 501 && $mj <= 714) || ($mj >= 916 && $mj <= 1130)) {
            return 120;
        }
        return 100;
    }
}
