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

    public function fidelityremise(string $email): string{
        $terme = trim((string) $email);
        $termeEchappe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $terme);
        $stmt = Base::ouvrir()->prepare('SELECT COUNT(*) FROM reservation WHERE email LIKE :email AND statut = "confirmée"');
        $stmt->execute(['email' => "%$termeEchappe%"]);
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