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
        $sql = 'SELECT 1 FROM reservation WHERE arrivee < :depart AND depart > :arrivee AND id_bungalow = :id_bungalow AND statut = "CONFIRMEE"';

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

    public function isdipsofermeture(string $arrivee, string $depart, int $idbungalow): bool
    {
        $sql = 'SELECT 1 FROM fermeture WHERE id_bungalow = :id_bungalow AND debut < :depart AND fin > :arrivee LIMIT 1';
        $params = [
            'id_bungalow' => $idbungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ];
        $stmt = Base::ouvrir()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() === false;
    }

    public function verification(string $arrivee, string $depart, int $idbungalow, ?int $idexclude = null): bool
    {
        return $this->isdisponible($arrivee, $depart, $idbungalow, $idexclude)
            && $this->isdipsofermeture($arrivee, $depart, $idbungalow);
    }

}