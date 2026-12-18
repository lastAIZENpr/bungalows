<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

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

    /**
     * R3 : capacité du bungalow.
     * À appeler seulement quand les dates sont valides.
     * $d : la demande (id_bungalow, arrivee, depart, adultes, enfants).
     */
    public static function erreursCapacite(PDO $db, array $d): array
    {
        $st = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $st->execute([$d['id_bungalow']]);
        $b = $st->fetch();
        if ($b === false) {
            return ["Bungalow n° {$d['id_bungalow']} inexistant."];
        }
        $erreurs = [];
        if ($d['enfants'] < 0) {
            $erreurs[] = "Nombre d'enfants négatif : demande absurde.";
        }
        $places = $d['adultes'] + intdiv($d['enfants'] + 1, 2);
        if ($places > (int) $b['capacite']) {
            $erreurs[] = "Capacité dépassée : $places place(s) occupée(s) pour {$b['capacite']} disponible(s) ({$b['nom']}).";
        }
        return $erreurs;
    }

    /**
     * R4 : durée maximale (30 nuits) et au moins un adulte.
     * À appeler seulement quand les dates sont valides.
     * $d : la demande (arrivee, depart, adultes).
     */
    public static function erreursDureeAdulte(array $d): array
    {
        $erreurs = [];
        $nuits = count(Dates::nuits($d['arrivee'], $d['depart']));
        if ($nuits > 30) {
            $erreurs[] = "Séjour de $nuits nuits : 30 nuits au maximum.";
        }
        if ($d['adultes'] < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }
        return $erreurs;
    }
}
