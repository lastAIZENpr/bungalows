<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Annulation des réservations : pénalités par paliers et seuils haute saison (R13/R14). */
final class Annulation
{
    /**
     * R13/R14 : les seuils sont doublés si la nuit d'arrivée est de haute saison.
     */
    public static function tauxPenalite(int $joursAvant, bool $hauteSaison): int
    {
        $facteur = $hauteSaison ? 2 : 1;
        if ($joursAvant >= 14 * $facteur) {
            return 0;
        }
        if ($joursAvant >= 7 * $facteur) {
            return 30;
        }
        if ($joursAvant >= 2 * $facteur) {
            return 70;
        }
        return 100;
    }

    /** R13 : pénalité arrondie à l'ariary le plus proche, 0,5 vers le haut. */
    public static function penalite(int $net, int $taux): int
    {
        return intdiv($net * $taux + 50, 100);
    }

    /**
     * Annule la réservation à la date simulée.
     * Retourne ['refus' => texte] ou les montants calculés et la réservation.
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $st = $db->prepare('SELECT * FROM reservation WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        if ($r === false) {
            return ['refus' => "Réservation n° $id inconnue."];
        }
        if ($r['statut'] === 'ANNULEE') {
            return ['refus' => "La réservation n° $id est déjà annulée."];
        }
        if ($jour >= $r['depart']) {
            return ['refus' => "Annulation impossible : séjour terminé (départ {$r['depart']})."];
        }

        $jours = Dates::ecartJours($jour, $r['arrivee']);
        $hauteSaison = Tarif::saison($r['arrivee']) === 150;
        $taux = self::tauxPenalite($jours, $hauteSaison);
        $penalite = self::penalite((int) $r['net'], $taux);
        $verse = (int) $r['verse'];
        $remboursement = max(0, $verse - $penalite);
        $reste = max(0, $penalite - $verse);

        $up = $db->prepare(
            "UPDATE reservation SET statut = 'ANNULEE', penalite = ?, remboursement = ?, annulee_le = ? WHERE id = ?"
        );
        $up->execute([$penalite, $remboursement, $jour, $id]);

        return [
            'reservation' => $r,
            'jours' => $jours,
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste' => $reste,
        ];
    }
}
