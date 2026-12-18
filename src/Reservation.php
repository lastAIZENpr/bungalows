<?php

namespace Bungalows;


class Reservation
{
    public function getReservations(): array
    {
        $stmt = Base::ouvrir()->query('SELECT * FROM reservations');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isdisponible(string $arrivee, string $depart, int $idbungalow, ?int $idexclude = null): bool
    {
        $sql = 'SELECT 1 FROM reservation WHERE arrivee < :depart AND depart > :arrivee AND id_bungalow = :id_bungalow';

        $params = [
            'id_bungalow' => $idbungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];

        if ($idexclude !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $idexclude;
        }

        $sql .= ' LIMIT 1';

        $stmt = Base::ouvrir()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() === false;
    }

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

}