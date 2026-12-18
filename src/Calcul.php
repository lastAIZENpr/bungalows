<?php
declare(strict_types=1);

namespace Bungalows;

final class Calcul
{
    public static function prixNuit(int $prixBase, int $pourcentageSaison, int $pourcentageWeekEnd): int
    {
        self::valeursPositives($prixBase, $pourcentageSaison, $pourcentageWeekEnd);
        $montant = self::multiplierSansDepassement($prixBase, $pourcentageSaison);
        $montant = self::multiplierSansDepassement($montant, $pourcentageWeekEnd);

        return self::arrondir($montant, 10_000);
    }

    /** Additionne les prix des nuits. */
    public static function sousTotal(array $prixNuits): int
    {
        $sousTotal = 0;
        foreach ($prixNuits as $prix) {
            if (!is_int($prix) || $prix < 0) {
                throw new \InvalidArgumentException('Chaque prix de nuit doit être un entier positif ou nul.');
            }
            if ($sousTotal > PHP_INT_MAX - $prix) {
                throw new \OverflowException('Le sous-total dépasse la capacité des entiers.');
            }
            $sousTotal += $prix;
        }

        return $sousTotal;
    }

    public static function pourcentageArrondi(int $montant, int $pourcentage): int
    {
        if ($montant < 0 || $pourcentage < 0) {
            throw new \InvalidArgumentException('Le montant et le pourcentage doivent être positifs ou nuls.');
        }

        return self::arrondir(self::multiplierSansDepassement($montant, $pourcentage), 100);
    }

    public static function montantRemise(int $sousTotal, int $pourcentage): int
    {
        return self::pourcentageArrondi($sousTotal, $pourcentage);
    }

    public static function netApresRemise(int $sousTotal, int $pourcentage): int
    {
        if ($pourcentage > 100) {
            throw new \InvalidArgumentException('Le pourcentage de remise ne peut pas dépasser 100.');
        }

        return $sousTotal - self::montantRemise($sousTotal, $pourcentage);
    }

    public static function taxeSejour(int $adultes, int $nombreNuits): int
    {
        self::valeursPositives($adultes, $nombreNuits);

        return self::multiplierSansDepassement($adultes, min($nombreNuits, 7) * 2_000);
    }

    public static function totalAvecTaxe(int $net, int $taxe): int
    {
        self::valeursPositives($net, $taxe);
        if ($net > PHP_INT_MAX - $taxe) {
            throw new \OverflowException('Le total dépasse la capacité des entiers.');
        }

        return $net + $taxe;
    }

    public static function acompte(int $net, int $joursAvantArrivee): int
    {
        self::valeursPositives($net);
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $trentePourcent = self::multiplierSansDepassement($net, 30);
        $milliers = intdiv($trentePourcent, 100_000);
        if ($trentePourcent % 100_000 !== 0) {
            $milliers++;
        }

        return min($net, self::multiplierSansDepassement($milliers, 1_000));
    }

    private static function arrondir(int $numerateur, int $diviseur): int
    {
        $moitie = intdiv($diviseur, 2);
        if ($numerateur > PHP_INT_MAX - $moitie) {
            throw new \OverflowException('Le calcul dépasse la capacité des entiers.');
        }

        return intdiv($numerateur + $moitie, $diviseur);
    }

    private static function multiplierSansDepassement(int $valeur, int $coefficient): int
    {
        if ($valeur < 0 || $coefficient < 0) {
            throw new \InvalidArgumentException('Les valeurs du calcul doivent être positives ou nulles.');
        }
        if ($coefficient > 0 && $valeur > intdiv(PHP_INT_MAX, $coefficient)) {
            throw new \OverflowException('Le calcul dépasse la capacité des entiers.');
        }

        return $valeur * $coefficient;
    }

    private static function valeursPositives(int ...$valeurs): void
    {
        foreach ($valeurs as $valeur) {
            if ($valeur < 0) {
                throw new \InvalidArgumentException('Les valeurs du calcul doivent être positives ou nulles.');
            }
        }
    }
}
