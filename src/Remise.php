<?php

namespace Bungalows;

class Remise
{
    public function remise(string $arrive, string $depart): string{
        $ecart = Dates::ecartJours($depart, $arrive);

        if($ecart >= 14){
            return 'remise 15%';
        }
        if($ecart >= 7){
            return 'remise 10%';
        }
        return 'remise 0%';
    }

    public function fidelityremise(string $email, string $arrivee, string $depart, string $jour): string
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5);
            if (($moisJour >= '07-15' && $moisJour <= '09-15')
                || $moisJour >= '12-15'
                || $moisJour <= '01-05') {
                return 'remise fidélité 0%';
            }
        }

        $stmt = Base::ouvrir()->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
               AND statut = 'CONFIRMEE'
               AND depart <= :jour"
        );
        $stmt->execute(['email' => $email, 'jour' => $jour]);
        $count = (int) $stmt->fetchColumn();

        if($count >= 5){
            return 'remise fidélité 8%';
        }

        if($count >= 2){
            return 'remise 5%';
        }
        return 'remise fidélité 0%';
    }
}