<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Tarif;
use Bungalows\Validation;
use Bungalows\Annulation;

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

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $d = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $erreurs = Validation::erreursDates($d['arrivee'], $d['depart'], $jour);
    if ($erreurs === []) {
        $erreurs = array_merge(
            Validation::erreursCapacite($db, $d),
            Validation::erreursDureeAdulte($d)
        );
    }
    $resultat = null;
    if ($erreurs === []) {
        $nuits = Dates::nuits($d['arrivee'], $d['depart']);
        $refus = Tarif::erreurSejourMinimal($nuits);
        if ($refus !== null) {
            $erreurs[] = $refus;
        } else {
            $st = $db->prepare('SELECT prix_base FROM bungalow WHERE id = ?');
            $st->execute([$d['id_bungalow']]);
            $prixBase = (int) $st->fetchColumn();
            $resultat = [
                'lignes' => [
                    ['Nuits', (string) count($nuits)],
                    ['Sous-total', Tarif::sousTotal($prixBase, $nuits)],
                ],
                'detail' => Tarif::detailNuits($prixBase, $nuits),
            ];
        }
    }
    page([
        'saisie' => $d,
        'resultat' => $erreurs !== [] ? ['erreurs' => $erreurs] : $resultat,
        'message' => $resultat !== null ? ['type' => 'ok', 'texte' => 'Demande acceptable : remises, taxe et acompte à venir (personne B).'] : null,
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $r = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    if (isset($r['refus'])) {
        page(['message' => ['type' => 'erreur', 'texte' => $r['refus']]]);
        return;
    }
    page([
        'resultat' => [
            'lignes' => [
                ['Jours avant l\'arrivée', (string) $r['jours']],
                ['Pénalité (' . $r['taux'] . ' %)', $r['penalite']],
                ['Remboursement', $r['remboursement']],
                ['Reste dû', $r['reste']],
            ],
        ],
        'message' => ['type' => 'ok', 'texte' => "Réservation n° $id annulée."],
    ]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation

Flight::start();
