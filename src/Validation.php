<?php
declare(strict_types=1);

namespace Bungalows;

/** Validation de la demande de séjour : règles R1, R3, R4 (personne A, niveau 1). */
final class Validation
{
    /**
     * R1 : refus portant sur les dates. Ils s'affichent seuls, avant tout autre contrôle.
     * $jour : date du jour simulée, passée en paramètre (format AAAA-MM-JJ).
     * Retourne la liste des refus (vide si les dates sont acceptables).
     */
    public static function erreursDates(string $arrivee, string $depart, string $jour): array
    {
        $erreurs = [];
        if (Dates::lire($arrivee) === null) {
            $erreurs[] = "Date d'arrivée invalide : « $arrivee » (format AAAA-MM-JJ, vraie date attendue).";
        }
        if (Dates::lire($depart) === null) {
            $erreurs[] = "Date de départ invalide : « $depart » (format AAAA-MM-JJ, vraie date attendue).";
        }
        if ($erreurs !== []) {
            return $erreurs;
        }
        if ($arrivee < $jour) {
            $erreurs[] = "Arrivée $arrivee dans le passé (date du jour : $jour).";
        }
        if ($depart <= $arrivee) {
            $erreurs[] = "Le départ $depart n'est pas strictement après l'arrivée $arrivee.";
        }
        return $erreurs;
    }
}
