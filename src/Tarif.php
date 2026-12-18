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

    /** R6 : les nuits du vendredi et du samedi sont majorées de 20 %. */
    public static function estWeekend(string $nuit): bool
    {
        $jour = (int) Dates::lire($nuit)->format('N');
        return $jour === 5 || $jour === 6;
    }

    /** R6 : prix d'une nuit, saison et week-end multipliés, arrondi à l'ariary. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $weekend = self::estWeekend($nuit) ? 120 : 100;
        return intdiv($prixBase * self::saison($nuit) * $weekend + 5000, 10000);
    }

    /** Détail nuit par nuit pour l'affichage : [[nuit, prix], ...]. */
    public static function detailNuits(int $prixBase, array $nuits): array
    {
        $detail = [];
        foreach ($nuits as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    /** Sous-total des nuits, avant remises. */
    public static function sousTotal(int $prixBase, array $nuits): int
    {
        $total = 0;
        foreach ($nuits as $nuit) {
            $total += self::prixNuit($prixBase, $nuit);
        }
        return $total;
    }

    /**
     * R7 : minimum 5 nuits autour de Noël, sinon 3 nuits en haute saison,
     * sinon 1 nuit.
     */
    public static function nuitsMinimales(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            $mj = (int) substr($nuit, 5, 2) * 100 + (int) substr($nuit, 8, 2);
            if ($mj >= 1224 || $mj <= 101) {
                return 5;
            }
            if (self::saison($nuit) === 150) {
                $minimum = 3;
            }
        }
        return $minimum;
    }

    /** R7 : retourne le refus si la durée est inférieure au minimum exigé. */
    public static function erreurSejourMinimal(array $nuits): ?string
    {
        $minimum = self::nuitsMinimales($nuits);
        $nombre = count($nuits);
        if ($nombre >= $minimum) {
            return null;
        }
        $motif = $minimum === 5
            ? 'une nuit tombe entre le 24/12 et le 01/01'
            : 'une nuit est de haute saison';
        return "Séjour trop court : $nombre nuit(s), $minimum nuits minimum ($motif).";
    }
}
