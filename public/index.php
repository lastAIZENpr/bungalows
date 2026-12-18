<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

\Flight::set('flight.views.path', __DIR__ . '/../app/views');

$controleur = new Bungalows\Controleur();

\Flight::route('GET /', [$controleur, 'accueil']);
\Flight::route('POST /devis', [$controleur, 'devis']);
\Flight::route('POST /reserver', [$controleur, 'reserver']);
\Flight::route('POST /annuler/@id', [$controleur, 'annuler']);

\Flight::start();
