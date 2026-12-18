<?php

namespace Bungalows;

use PDO;
use Throwable;

class Reservation
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Base::ouvrir();
    }

    public function getReservations(): array
    {
        $stmt = $this->db->query('SELECT * FROM reservation');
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

        $stmt = $this->db->prepare($sql);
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
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() === false;
    }

    public function verification(string $arrivee, string $depart, int $idbungalow, ?int $idexclude = null): bool
    {
        return $this->isdisponible($arrivee, $depart, $idbungalow, $idexclude)
            && $this->isdipsofermeture($arrivee, $depart, $idbungalow);
    }

    /**
     * Vérifie la disponibilité puis enregistre dans le même verrou SQLite.
     * Retourne l'identifiant créé, ou null si le bungalow est déjà pris/fermé.
     */
    public function reserver(array $demande, int $net, int $taxe, int $verse, string $jour): ?int
    {
        $transactionOuverte = false;

        try {
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            if (!$this->verification(
                $demande['arrivee'],
                $demande['depart'],
                $demande['id_bungalow']
            )) {
                $this->db->exec('ROLLBACK');
                $transactionOuverte = false;
                return null;
            }

            $stmt = $this->db->prepare(
                "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                 VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
            );
            $stmt->execute([
                'id_bungalow' => $demande['id_bungalow'],
                'nom_client' => $demande['nom_client'],
                'email' => $demande['email'],
                'arrivee' => $demande['arrivee'],
                'depart' => $demande['depart'],
                'adultes' => $demande['adultes'],
                'enfants' => $demande['enfants'],
                'net' => $net,
                'taxe' => $taxe,
                'verse' => $verse,
                'cree_le' => $jour,
            ]);

            $id = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');
            $transactionOuverte = false;

            return $id;
        } catch (Throwable $erreur) {
            if ($transactionOuverte) {
                try {
                    $this->db->exec('ROLLBACK');
                } catch (Throwable $erreurRollback) {
                    throw new \RuntimeException(
                        'Échec de la réservation et du rollback : ' . $erreurRollback->getMessage(),
                        0,
                        $erreur
                    );
                }
            }
            throw $erreur;
        }
    }
}