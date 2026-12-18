<?php
declare(strict_types=1);

namespace Bungalows;

final class Calcul
{
    public static function pourcentageArrondi(int $montant, int $pourcentage): int
    {
        if ($montant < 0 || $pourcentage < 0) {
            throw new \InvalidArgumentException('Le montant et le pourcentage doivent être positifs ou nuls.');
        }

        if ($pourcentage > 0 && $montant > intdiv(PHP_INT_MAX - 50, $pourcentage)) {
            throw new \OverflowException('Le calcul dépasse la capacité des entiers.');
        }

        return intdiv($montant * $pourcentage + 50, 100);
    }
}
