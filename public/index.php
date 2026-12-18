<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Calcul;
use Bungalows\Dates;
use Bungalows\Reservation;
use Bungalows\Remise;
use Bungalows\Validation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

function pourcentageSaisonNuit(string $nuit): int
{
    $moisJour = substr($nuit, 5);
    if (($moisJour >= '07-15' && $moisJour <= '09-15')
        || $moisJour >= '12-15'
        || $moisJour <= '01-05') {
        return 150;
    }

    if (($moisJour >= '05-01' && $moisJour <= '07-14')
        || ($moisJour >= '09-16' && $moisJour <= '11-30')) {
        return 120;
    }

    return 100;
}

Flight::route('GET /', fn () => page());
Flight::route('POST /devis', fn () => traiterdevis());

function traiterdevis(): void
{
    $data = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $bungalowStmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
    $bungalowStmt->execute(['id' => $data['id_bungalow']]);
    $bungalow = $bungalowStmt->fetch();
    $erreurs = [];

    if (Dates::lire($data['arrivee']) === null
        || Dates::lire($data['depart']) === null
        || Dates::lire($jour) === null) {
        Flight::response()->status(422);
        page([
            'saisie' => $data,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est pas possible.'],
        ]);
        return;
    }

    if ($bungalow === false) {
        $erreurs[] = 'Bungalow inexistant.';
    }
    if ($data['arrivee'] < $jour) {
        $erreurs[] = 'La date d’arrivée ne peut pas être dans le passé.';
    }
    if ($data['depart'] <= $data['arrivee']) {
        $erreurs[] = 'La date de départ doit être strictement après l’arrivée.';
    }

    $nuits = $data['depart'] > $data['arrivee']
        ? Dates::ecartJours($data['arrivee'], $data['depart'])
        : 0;
    if ($nuits > 30) {
        $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
    }
    if ($data['adultes'] < 1) {
        $erreurs[] = 'Le séjour doit compter au moins un adulte.';
    }
    if ($data['enfants'] < 0) {
        $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
    }
    if ($bungalow !== false
        && $data['adultes'] + intdiv(max(0, $data['enfants']) + 1, 2) > (int) $bungalow['capacite']) {
        $erreurs[] = 'La capacité du bungalow est dépassée.';
    }

    if ($erreurs !== []) {
        Flight::response()->status(422);
        page([
            'saisie' => $data,
            'jour' => $jour,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est pas possible.'],
        ]);
        return;
    }

    $minimumNuits = 1;
    foreach (Dates::nuits($data['arrivee'], $data['depart']) as $nuit) {
        $moisJour = substr($nuit, 5);
        if ($moisJour >= '12-24' || $moisJour <= '01-01') {
            $minimumNuits = 5;
            break;
        }
        if (pourcentageSaisonNuit($nuit) === 150) {
            $minimumNuits = 3;
        }
    }
    if ($nuits < $minimumNuits) {
        $erreurs[] = "Le séjour doit durer au moins $minimumNuits nuit(s) pour cette période.";
    }

    $resamodel = new Reservation();
    if (!$resamodel->verification($data['arrivee'], $data['depart'], $data['id_bungalow'])) {
        $erreurs[] = 'Bungalow indisponible sur ces dates.';
    }

    if ($erreurs !== []) {
        Flight::response()->status(409);
        page([
            'saisie' => $data,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
            'message' => ['type' => 'erreur', 'texte' => 'La réservation n’est pas possible.'],
        ]);
        return;
    }

    $detail = [];
    foreach (Dates::nuits($data['arrivee'], $data['depart']) as $nuit) {
        $pourcentageSaison = pourcentageSaisonNuit($nuit);
        $jourSemaine = (int) Dates::lire($nuit)->format('N');
        $pourcentageWeekEnd = ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
        $detail[] = [
            $nuit,
            (int) $bungalow['prix_base'],
            $pourcentageSaison,
            $pourcentageWeekEnd,
            Calcul::prixNuit((int) $bungalow['prix_base'], $pourcentageSaison, $pourcentageWeekEnd),
        ];
    }

    $sousTotal = Calcul::sousTotal(array_column($detail, 4));
    $remisemodel = new Remise();
    $remise = $remisemodel->remiseapplicable(
        $data['email'],
        $data['arrivee'],
        $data['depart'],
        $jour
    );
    preg_match('/(\d+)\s*%/', $remise, $matches);
    $pourcentageRemise = isset($matches[1]) ? (int) $matches[1] : 0;
    $montantRemise = Calcul::montantRemise($sousTotal, $pourcentageRemise);
    $net = $sousTotal - $montantRemise;
    $taxe = Calcul::taxeSejour($data['adultes'], $nuits);
    $total = Calcul::totalAvecTaxe($net, $taxe);
    $joursAvantArrivee = Dates::ecartJours($jour, $data['arrivee']);
    $acompte = Calcul::acompte($net, $joursAvantArrivee);

    page([
        'saisie' => $data,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', "$nuits nuit(s)"],
                ['Séjour', $data['arrivee'] . ' → ' . $data['depart']],
                ['Sous-total des nuits', $sousTotal],
                ['Remise applicable', "$remise : " . number_format($montantRemise, 0, ',', ' ') . ' Ar'],
                ['Net après remise', $net],
                ['Taxe de séjour (à payer sur place)', $taxe],
                ['Total', $total],
                ['Acompte à verser en ligne', $acompte],
            ],
            'detail' => $detail,
            'reservable' => true,
        ],
        'message' => ['type' => 'ok', 'texte' => 'Le devis est calculé et le bungalow est disponible.'],
    ]);
}
Flight::route('POST /devis', function () {
    $d = demande();
    $jour = jourDuFormulaire();
    $erreurs = Validation::erreursDates($d['arrivee'], $d['depart'], $jour);
    if ($erreurs === []) {
        $erreurs = Validation::erreursCapacite(Base::ouvrir(), $d);
    }
    if ($erreurs === []) {
        $erreurs = Validation::erreursDureeAdulte($d);
    }
    page([
        'saisie' => $d,
        'resultat' => $erreurs !== [] ? ['erreurs' => $erreurs] : null,
        'message' => $erreurs !== [] ? null : ['type' => 'ok', 'texte' => 'Demande valide (contrôle de disponibilité à venir).'],
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation

Flight::start();
