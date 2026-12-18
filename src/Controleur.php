<?php
declare(strict_types=1);

namespace Bungalows;

final class Controleur
{
    public function accueil(): void
    {
        $this->page();
    }

    public function devis(): void
    {
        $demande = $this->demande();
        $jour = $this->jourDuFormulaire();
        $devis = $this->preparerDevis($demande, $jour, true);

        if ($devis['erreurs'] !== []) {
            \Flight::response()->status(
                in_array('Bungalow indisponible sur ces dates.', $devis['erreurs'], true) ? 409 : 422
            );
            $this->page([
                'saisie' => $demande,
                'jour' => $jour,
                'resultat' => $devis + ['reservable' => false],
                'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est pas possible.'],
            ]);
            return;
        }

        $this->page([
            'saisie' => $demande,
            'jour' => $jour,
            'resultat' => $devis + ['reservable' => true],
            'message' => ['type' => 'ok', 'texte' => 'Le devis est calculé et le bungalow est disponible.'],
        ]);
    }

    public function reserver(): void
    {
        $demande = $this->demande();
        $jour = $this->jourDuFormulaire();
        $devis = $this->preparerDevis($demande, $jour, false);

        if ($devis['erreurs'] !== []) {
            \Flight::response()->status(422);
            $this->page([
                'saisie' => $demande,
                'jour' => $jour,
                'resultat' => $devis + ['reservable' => false],
                'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est pas possible.'],
            ]);
            return;
        }

        $reservation = new Reservation(Base::ouvrir());
        $id = $reservation->reserver(
            $demande,
            $devis['net'],
            $devis['taxe'],
            $devis['acompte'],
            $jour
        );

        if ($id === null) {
            \Flight::response()->status(409);
            $this->page([
                'saisie' => $demande,
                'jour' => $jour,
                'resultat' => [
                    'erreurs' => ['Bungalow indisponible sur ces dates.'],
                    'lignes' => [],
                    'detail' => [],
                    'reservable' => false,
                ],
                'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est pas possible.'],
            ]);
            return;
        }

        $devis['lignes'][] = ['Numéro de réservation', $id];
        $this->page([
            'saisie' => $demande,
            'jour' => $jour,
            'resultat' => $devis + ['reservable' => false],
            'message' => ['type' => 'ok', 'texte' => 'Réservation confirmée. L’acompte a été enregistré.'],
        ]);
    }

    public function annuler(string $id): void
    {
        $jour = $this->jourDuFormulaire();
        $resultat = Annulation::annuler(Base::ouvrir(), (int) $id, $jour);

        if (isset($resultat['refus'])) {
            \Flight::response()->status(422);
            $this->page([
                'jour' => $jour,
                'message' => ['type' => 'erreur', 'texte' => $resultat['refus']],
            ]);
            return;
        }

        $this->page([
            'jour' => $jour,
            'resultat' => [
                'lignes' => [
                    ['Jours avant l\'arrivée', (string) $resultat['jours']],
                    ['Pénalité (' . $resultat['taux'] . ' %)', $resultat['penalite']],
                    ['Remboursement', $resultat['remboursement']],
                    ['Reste dû', $resultat['reste']],
                ],
            ],
            'message' => ['type' => 'ok', 'texte' => "Réservation n° $id annulée."],
        ]);
    }

    private function page(array $extra = []): void
    {
        $db = Base::ouvrir();
        \Flight::render('accueil', $extra + [
            'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
            'reservations' => $db->query(
                'SELECT r.*, b.nom AS bungalow FROM reservation r
                 JOIN bungalow b ON b.id = r.id_bungalow
                 ORDER BY r.arrivee, r.id'
            )->fetchAll(),
            'jour' => $this->jourDuFormulaire(),
            'saisie' => [],
            'resultat' => null,
            'message' => null,
        ]);
    }

    private function demande(): array
    {
        $donnees = \Flight::request()->data;
        return [
            'id_bungalow' => (int) $donnees->id_bungalow,
            'nom_client' => trim((string) $donnees->nom_client),
            'email' => trim((string) $donnees->email),
            'arrivee' => (string) $donnees->arrivee,
            'depart' => (string) $donnees->depart,
            'adultes' => (int) $donnees->adultes,
            'enfants' => (int) $donnees->enfants,
        ];
    }

    private function jourDuFormulaire(): string
    {
        $requete = \Flight::request();
        $jour = (string) ($requete->data->jour ?: $requete->query->jour);
        return $jour !== '' ? $jour : date('Y-m-d');
    }

    /**
     * Valide la demande et calcule le devis. La disponibilité est revérifiée
     * par Reservation::reserver() sous verrou au moment de l'enregistrement.
     */
    private function preparerDevis(array $demande, string $jour, bool $verifierDisponibilite): array
    {
        $db = Base::ouvrir();
        $bungalowStmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $bungalowStmt->execute(['id' => $demande['id_bungalow']]);
        $bungalow = $bungalowStmt->fetch();
        $erreurs = [];

        if (Dates::lire($demande['arrivee']) === null || Dates::lire($demande['depart']) === null) {
            return [
                'erreurs' => ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'],
                'detail' => [],
                'lignes' => [],
            ];
        }
        if (Dates::lire($jour) === null) {
            return [
                'erreurs' => ['La date du jour doit être une vraie date au format AAAA-MM-JJ.'],
                'detail' => [],
                'lignes' => [],
            ];
        }

        if ($bungalow === false) {
            $erreurs[] = 'Bungalow inexistant.';
        }
        if ($demande['arrivee'] < $jour) {
            $erreurs[] = 'La date d’arrivée ne peut pas être dans le passé.';
        }
        if ($demande['depart'] <= $demande['arrivee']) {
            $erreurs[] = 'La date de départ doit être strictement après l’arrivée.';
        }

        $nuits = $demande['depart'] > $demande['arrivee']
            ? Dates::ecartJours($demande['arrivee'], $demande['depart'])
            : 0;
        if ($nuits > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }
        if ($demande['adultes'] < 1) {
            $erreurs[] = 'Le séjour doit compter au moins un adulte.';
        }
        if ($demande['enfants'] < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }
        if ($bungalow !== false
            && $demande['adultes'] + intdiv(max(0, $demande['enfants']) + 1, 2) > (int) $bungalow['capacite']) {
            $erreurs[] = 'La capacité du bungalow est dépassée.';
        }

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'detail' => [], 'lignes' => []];
        }

        $nuitsDemandees = Dates::nuits($demande['arrivee'], $demande['depart']);
        $minimumNuits = $this->minimumNuits($nuitsDemandees);
        if ($nuits < $minimumNuits) {
            $erreurs[] = "Le séjour doit durer au moins $minimumNuits nuit(s) pour cette période.";
        }

        $reservation = new Reservation($db);
        if ($verifierDisponibilite
            && !$reservation->verification($demande['arrivee'], $demande['depart'], $demande['id_bungalow'])) {
            $erreurs[] = 'Bungalow indisponible sur ces dates.';
        }

        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'detail' => [], 'lignes' => []];
        }

        $detail = [];
        $prixBase = (int) $bungalow['prix_base'];
        foreach ($nuitsDemandees as $nuit) {
            $pourcentageSaison = $this->pourcentageSaisonNuit($nuit);
            $jourSemaine = (int) Dates::lire($nuit)->format('N');
            $pourcentageWeekEnd = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
            $detail[] = [
                $nuit,
                $prixBase,
                $pourcentageSaison,
                $pourcentageWeekEnd,
                Calcul::prixNuit($prixBase, $pourcentageSaison, $pourcentageWeekEnd),
            ];
        }

        $sousTotal = Calcul::sousTotal(array_column($detail, 4));
        $remise = (new Remise())->remiseapplicable(
            $demande['email'],
            $demande['arrivee'],
            $demande['depart'],
            $jour
        );
        preg_match('/(\d+)\s*%/', $remise, $matches);
        $pourcentageRemise = isset($matches[1]) ? (int) $matches[1] : 0;
        $montantRemise = Calcul::montantRemise($sousTotal, $pourcentageRemise);
        $net = $sousTotal - $montantRemise;
        $taxe = Calcul::taxeSejour($demande['adultes'], $nuits);
        $total = Calcul::totalAvecTaxe($net, $taxe);
        $joursAvantArrivee = Dates::ecartJours($jour, $demande['arrivee']);
        $acompte = Calcul::acompte($net, $joursAvantArrivee);

        return [
            'erreurs' => [],
            'detail' => $detail,
            'lignes' => [
                ['Nombre de nuits', "$nuits nuit(s)"],
                ['Séjour', $demande['arrivee'] . ' → ' . $demande['depart']],
                ['Sous-total des nuits', $sousTotal],
                ['Remise applicable', "$remise : " . number_format($montantRemise, 0, ',', ' ') . ' Ar'],
                ['Net après remise', $net],
                ['Taxe de séjour (à payer sur place)', $taxe],
                ['Total', $total],
                ['Acompte à verser en ligne', $acompte],
            ],
            'net' => $net,
            'taxe' => $taxe,
            'acompte' => $acompte,
        ];
    }

    private function minimumNuits(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                return 5;
            }
            if ($this->pourcentageSaisonNuit($nuit) === 150) {
                $minimum = 3;
            }
        }

        return $minimum;
    }

    private function pourcentageSaisonNuit(string $nuit): int
    {
        return Tarif::saison($nuit);
    }
}
